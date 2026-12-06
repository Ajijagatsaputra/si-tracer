<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Smalot\PdfParser\Parser;
use Throwable;

class TranscriptParserService
{
    private const GRADE_MAP = [
        'AB' => 'A-', 'BA' => 'A-',
        'BC' => 'B-', 'CB' => 'B-',
        'CD' => 'C-', 'DC' => 'C-',
        'DE' => 'D',  'ED' => 'D',
    ];

    private const GRADE_POINTS = [
        'A' => 4.00, 'A-' => 3.75,
        'B+' => 3.50, 'B' => 3.00, 'B-' => 2.75,
        'C+' => 2.50, 'C' => 2.00, 'C-' => 1.75,
        'D' => 1.00, 'E' => 0.00,
    ];

    /**
     * Ekstrak teks dari PDF dengan prioritas menjaga keutuhan baris tabel transkrip SIAKAD.
     */
    public function extractText(string $filePath): string
    {
        $text = '';

        try {
            $parser = new Parser();
            $text = (string) $parser->parseFile($filePath)->getText();
        } catch (Throwable $e) {
            Log::warning('TranscriptParser Smalot gagal: ' . $e->getMessage());
        }

        if (trim($text) === '' && class_exists(\Spatie\PdfToText\Pdf::class)) {
            try {
                $pdf = new \Spatie\PdfToText\Pdf();
                if (method_exists($pdf, 'setOptions')) {
                    $pdf->setOptions(['-layout']);
                }
                $text = (string) $pdf->getText($filePath);
            } catch (Throwable $e) {
                Log::info('TranscriptParser pdftotext gagal: ' . $e->getMessage());
            }
        }

        return trim($text);
    }

    /**
     * Parse teks Transkrip Sementara SIAKAD / KHS menjadi struktur metrik akademik yang tervalidasi.
     */
    public function parseTranscript(string $text, string $fileName = ''): array
    {
        $header = $this->parseHeaderMetadata($text, $fileName);
        $summary = $this->parseFooterSummary($text);
        $courses = $this->parseCourseRows($text);

        $sksLulus = $this->resolveTrueCredits($courses, $summary);
        $ipk = $summary['ipk'] ?? ($courses['calc_sks'] > 0 ? round($courses['calc_bobot'] / $courses['calc_sks'], 2) : 2.75);

        $semesterAktif = $courses['max_graded_sem'] > 0
            ? $courses['max_graded_sem']
            : ($summary['explicit_sem'] ?? max(1, min(14, (int) round($sksLulus / 20))));

        $ipsTerakhir = $ipk;
        $lastSemBucket = $courses['sem_buckets'][$semesterAktif] ?? null;
        if ($lastSemBucket && $lastSemBucket['sks'] > 0) {
            $ipsTerakhir = round($lastSemBucket['bobot'] / $lastSemBucket['sks'], 2);
        }

        $tahunMasuk = $header['tahun_masuk'] ?? $this->inferEntryYear($header['nim'], $semesterAktif);
        $skripsiProgrammed = $courses['has_skripsi'] || $courses['has_proposal_kp'] || $sksLulus >= 120;

        return [
            'nim' => $header['nim'],
            'nama_lengkap' => $header['nama'],
            'prodi' => $header['prodi'],
            'tahun_masuk' => $tahunMasuk,
            'semester_aktif' => $semesterAktif,
            'leave_semesters_count' => 0,
            'sks_lulus' => $sksLulus,
            'sisa_sks_non_skripsi' => $courses['has_skripsi'] ? 0 : max(0, 138 - $sksLulus),
            'ipk' => $ipk,
            'ips' => $ipsTerakhir,
            'mk_wajib_d_e_count' => $courses['de_count'],
            'mk_nilai_c_count' => $courses['c_count'],
            'daftar_mk_d_e' => $courses['de_names'],
            'total_mk_terbaca' => $courses['mk_count'] ?: null,
            'proposal_atau_kp_lulus' => $courses['has_proposal_kp'],
            'skripsi_diprogramkan' => $skripsiProgrammed,
            'status_periode' => 'AKTIF',
        ];
    }

    private function parseHeaderMetadata(string $text, string $fileName): array
    {
        $nim = '0';
        if (preg_match('/(?:NIM|NPM|No\.?\s*Pokok|Nomor\s*Induk)\s*[:\-]?\s*([A-Z]{0,4}\d{6,12})/i', $text, $m)) {
            $nim = strtoupper(trim($m[1]));
        } elseif (preg_match('/\b([A-Z]{0,3}(?:1[7-9]|2[0-6])09\d{4}|\d{8})\b/', $text, $m)) {
            $nim = strtoupper(trim($m[1]));
        }

        $nama = 'Mahasiswa Transkrip';
        if (preg_match('/\bNama(?:\s+Mahasiswa|\s+Lengkap)?\s*[:\-]\s*([^\n\r\t]+)/i', $text, $m)) {
            $candidate = trim((string) preg_replace('/\s+(NIM|NPM|Program|Tempat|Tanggal|Tahun|Jenjang).*$/i', '', $m[1]));
            if ($candidate !== '' && mb_strlen($candidate) <= 80) {
                $nama = $candidate;
            }
        } elseif ($fileName !== '') {
            $nama = ucwords(str_replace(['_', '-'], ' ', pathinfo($fileName, PATHINFO_FILENAME)));
        }

        $jenjang = '';
        if (preg_match('/Jenjang(?:\s+Pendidikan)?\s*[:\-]\s*([^\n\r\t]+)/i', $text, $jm)) {
            $jenjang = trim((string) preg_replace('/\s+(Nama|Tempat|Tahun).*$/i', '', $jm[1]));
        }

        $prodi = 'D IV Teknik Informatika';
        if (preg_match('/Program\s+Studi\s*[:\-]\s*([^\n\r\t]+)/i', $text, $pm)) {
            $rawProdi = trim((string) preg_replace('/\s*\(Akun\s+Lama\)/i', '', $pm[1]));
            $rawProdi = trim((string) preg_replace('/\s+(NIM|Jenjang|Program).*$/i', '', $rawProdi));
            if ($rawProdi !== '') {
                $isD4 = stripos($jenjang, 'Diploma 4') !== false || stripos($jenjang, 'D4') !== false || stripos($jenjang, 'D IV') !== false;
                $prodi = ($isD4 && stripos($rawProdi, 'D IV') === false && stripos($rawProdi, 'D4') === false)
                    ? 'D IV ' . $rawProdi
                    : $rawProdi;
            }
        }

        $tahunMasuk = preg_match('/Tahun\s+Masuk\s*[:\-]\s*(20\d{2}|19\d{2})/i', $text, $tm) ? $tm[1] : null;

        return compact('nim', 'nama', 'prodi', 'tahunMasuk') + ['tahun_masuk' => $tahunMasuk];
    }

    private function parseFooterSummary(string $text): array
    {
        $ipk = preg_match('/(?:IPK|Inde[kx]\s+Prestasi\s+Kumulatif(?:\s*\(IPK\))?)\s*[:\-=]?\s*([0-4][.,]\d{1,2})/i', $text, $im)
            ? (float) str_replace(',', '.', $im[1])
            : null;
        $mutu = preg_match('/Jumlah\s+Mutu\s*[:\-=]?\s*(\d+(?:[.,]\d+)?)/i', $text, $mm)
            ? (float) str_replace(',', '.', $mm[1])
            : null;
        $sks = preg_match('/(?:Jumlah\s+SKS\s+Yang\s+lulus|Total\s+SKS\s+Lulus|SKS\s+Kumulatif|Total\s+SKS)\s*[:\-=]?\s*(\d{1,3})/i', $text, $sm)
            ? (int) $sm[1]
            : null;
        $explicitSem = preg_match('/\bSemester\s*[:\-]\s*([1-9]|1[0-4])\b/i', $text, $semM)
            ? (int) $semM[1]
            : null;

        return ['ipk' => $ipk, 'mutu' => $mutu, 'sks' => $sks, 'explicit_sem' => $explicitSem];
    }

    private function parseCourseRows(string $text): array
    {
        $calcSks = 0;
        $calcBobot = 0.0;
        $deCount = 0;
        $cCount = 0;
        $mkCount = 0;
        $maxGradedSem = 0;
        $deNames = [];
        $semBuckets = [];
        $hasProposalKp = false;
        $hasSkripsi = false;
        $sectionSem = null;

        foreach (preg_split('/\r\n|\r|\n/', $text) as $rawLine) {
            $line = trim((string) preg_replace('/\s+/', ' ', $rawLine));
            if ($line === '' || preg_match('/^(NO\s+KODE|KETERANGAN|Jumlah\s+SKS|Index\s+Prestasi|Transkrip\s+http)/i', $line)) {
                continue;
            }
            if (preg_match('/^SEMESTER\s+([1-9]|1[0-4])\b/i', $line, $secM)) {
                $sectionSem = (int) $secM[1];
                continue;
            }

            $kode = $mkName = $grade = null;
            $sks = 0;
            $sem = $sectionSem;

            if (preg_match('/^\d+\s+([A-Z0-9\-]{4,12})\s+(.+?)\s+([A-E][\+\-]?|AB|BC|CD|DE|[\-\*])\s+\d[.,]\d{2}\s+([1-8])(?:[.,]0)?\s+\d+(?:[.,]\d+)?$/i', $line, $m)) {
                [$kode, $mkName, $rawG, $sks] = [strtoupper($m[1]), trim($m[2]), strtoupper($m[3]), (int) $m[4]];
                $grade = in_array($rawG, ['-', '*'], true) ? null : (self::GRADE_MAP[$rawG] ?? $rawG);
            } elseif (preg_match('/^\d+\s+([A-Z0-9\-]{4,12})\s+(.+?)\s+(?:(\d)\s+)?([1-8])(?:[.,]0)?\s+([A-E][\+\-]?|AB|BC|CD|DE)(?:\s+[\d.,]+)?$/i', $line, $m)) {
                [$kode, $mkName, $sks, $rawG] = [strtoupper($m[1]), trim($m[2]), (int) $m[4], strtoupper($m[5])];
                $sem = !empty($m[3]) ? (int) $m[3] : $sem;
                $grade = self::GRADE_MAP[$rawG] ?? $rawG;
            }

            if ($kode && $sem === null && preg_match('/^(?:\d{2})?[A-Z]{2,4}([1-8])\d{2}[A-Z]?$/i', $kode, $km)) {
                $sem = (int) $km[1];
            }

            if (!$mkName || !$grade || !isset(self::GRADE_POINTS[$grade]) || $sks <= 0) {
                continue;
            }

            $bobot = $sks * self::GRADE_POINTS[$grade];
            $calcSks += $sks;
            $calcBobot += $bobot;
            $mkCount++;

            if ($sem && $sem >= 1 && $sem <= 14) {
                $maxGradedSem = max($maxGradedSem, $sem);
                $semBuckets[$sem]['sks'] = ($semBuckets[$sem]['sks'] ?? 0) + $sks;
                $semBuckets[$sem]['bobot'] = ($semBuckets[$sem]['bobot'] ?? 0.0) + $bobot;
            }

            if ($grade === 'D' || $grade === 'E') {
                $deCount++;
                if (count($deNames) < 6) {
                    $deNames[] = "{$mkName} ({$grade})";
                }
            } elseif (str_starts_with($grade, 'C')) {
                $cCount++;
            }

            if (preg_match('/\b(PROPOSAL\s+SKRIPSI|PROPOSAL\s+TUGAS\s+AKHIR|KERJA\s+PRAKTIK)\b/i', $mkName)) {
                $hasProposalKp = true;
            }
            if (preg_match('/^(SKRIPSI|TUGAS\s+AKHIR)$/i', $mkName)) {
                $hasSkripsi = true;
            }
        }

        return [
            'calc_sks' => $calcSks,
            'calc_bobot' => $calcBobot,
            'de_count' => $deCount,
            'c_count' => $cCount,
            'mk_count' => $mkCount,
            'max_graded_sem' => $maxGradedSem,
            'de_names' => $deNames,
            'sem_buckets' => $semBuckets,
            'has_proposal_kp' => $hasProposalKp,
            'has_skripsi' => $hasSkripsi,
        ];
    }

    private function resolveTrueCredits(array $courses, array $summary): int
    {
        if ($courses['mk_count'] >= 4 && $courses['calc_sks'] > 0) {
            return ($summary['sks'] !== null && abs($summary['sks'] - $courses['calc_sks']) <= 6)
                ? $summary['sks']
                : $courses['calc_sks'];
        }
        if ($summary['sks'] !== null && $summary['ipk'] && $summary['mutu']) {
            $implied = (int) round($summary['mutu'] / $summary['ipk']);
            return ($implied > 0 && abs($summary['sks'] - ($implied * 2)) <= 4) ? $implied : $summary['sks'];
        }
        return $summary['sks'] ?? ($courses['calc_sks'] > 0 ? $courses['calc_sks'] : 60);
    }

    private function inferEntryYear(string $nim, int $semester): string
    {
        $digits = preg_replace('/\D+/', '', $nim);
        $prefix = strlen($digits) >= 6 ? substr($digits, 0, 2) : '';
        return in_array($prefix, ['18', '19', '20', '21', '22', '23', '24', '25', '26'], true)
            ? '20' . $prefix
            : (string) (now()->year - max(1, (int) ceil($semester / 2)));
    }
}
