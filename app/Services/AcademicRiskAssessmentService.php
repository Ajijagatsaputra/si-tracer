<?php

namespace App\Services;

use App\Models\AcademicRiskRule;
use Illuminate\Support\Facades\Log;
use Smalot\PdfParser\Parser;
use Throwable;

class AcademicRiskAssessmentService
{
    public function assess(array $input): array
    {
        $rules = AcademicRiskRule::query()->where('enabled', true)->get()->keyBy('key');
        $config = fn (string $key) => $rules->get($key)?->configuration ?? [];
        $graduation = $config('graduation');
        $checkpoints = $config('checkpoints');
        $high = $config('high_risk');
        $medium = $config('medium_risk');
        $low = $config('low_risk');
        $classification = $config('classification');
        $statusConfig = $config('period_status');

        $status = strtoupper(trim((string) ($input['status_periode'] ?? 'AKTIF')));
        $semester = max(1, (int) ($input['semester_aktif'] ?? 1));
        $leaveCount = max(0, (int) ($input['leave_semesters_count'] ?? 0));
        $leave = $status === ($statusConfig['official_leave'] ?? 'CUTI_RESMI');
        $excludedLeaveCount = ($statusConfig['exclude_leave_from_active_semesters'] ?? true) ? $leaveCount : 0;
        $activeSemester = max(0, $semester - $excludedLeaveCount);
        $exactTarget = $checkpoints[(string) $activeSemester] ?? null;
        $progressTarget = $exactTarget;

        if ($exactTarget === null && ($low['progress_target_strategy'] ?? 'most_recent_checkpoint') === 'most_recent_checkpoint') {
            $eligibleCheckpoints = array_filter($checkpoints, fn ($key) => ctype_digit((string) $key) && (int) $key <= $activeSemester, ARRAY_FILTER_USE_KEY);
            if ($eligibleCheckpoints) {
                $checkpointSemester = max(array_map('intval', array_keys($eligibleCheckpoints)));
                $progressTarget = $eligibleCheckpoints[(string) $checkpointSemester];
            }
        }

        $gpa = (float) ($input['ipk'] ?? 0);
        $ips = (float) ($input['ips'] ?? $gpa);
        $credits = (float) ($input['sks_lulus'] ?? 0);
        $target = $exactTarget;
        $failedCheckpoint = $target !== null && ($credits < (float) $target || $gpa < (float) ($checkpoints['minimum_gpa'] ?? $graduation['minimum_gpa'] ?? INF));
        $inactiveStatuses = [$statusConfig['inactive'] ?? 'MANGKIR', $statusConfig['nonactive'] ?? 'NONAKTIF'];
        $inactiveCount = in_array($status, $inactiveStatuses, true) ? (int) ($input['consecutive_inactive_semesters'] ?? 1) : 0;

        $indicators = [];
        $reasons = [];
        $highHit = false;

        if ($gpa < (float) ($high['gpa_below'] ?? INF)) {
            $highHit = true;
            $indicators[] = 'IPK Rendah (< ' . ($high['gpa_below'] ?? '2.00') . ')';
            $reasons[] = "IPK saat ini ({$gpa}) berada di bawah ambang batas minimal kelulusan.";
        }
        if ($failedCheckpoint && ($high['failed_checkpoint'] ?? false)) {
            $highHit = true;
            $indicators[] = 'Gagal Evaluasi Checkpoint SKS/IPK';
            $reasons[] = "Capaian SKS ({$credits} SKS) atau IPK di bawah target evaluasi semester {$activeSemester} (target minimal {$target} SKS).";
        }

        $lateRange = $high['active_semesters'] ?? [PHP_INT_MAX, -1];
        if (
            $activeSemester >= $lateRange[0]
            && $activeSemester <= $lateRange[1]
            && (float) ($input['sisa_sks_non_skripsi'] ?? 0) > (float) ($high['remaining_non_thesis_credits_above'] ?? INF)
        ) {
            $highHit = true;
            $indicators[] = 'Semester Akhir dengan Sisa SKS Tinggi';
            $reasons[] = 'Memasuki semester lanjut dengan sisa beban SKS non-skripsi yang masih banyak.';
        }

        $maxActiveSemesters = (int) ($graduation['max_active_semesters'] ?? PHP_INT_MAX);
        if (($high['active_semesters_over_max'] ?? true) && $activeSemester > $maxActiveSemesters) {
            $highHit = true;
            $indicators[] = 'Melampaui Batas Masa Studi';
            $reasons[] = "Jumlah semester aktif ({$activeSemester}) melebihi batas maksimum masa studi ({$maxActiveSemesters} semester).";
        }

        $inactiveRange = $high['inactive_consecutive_semesters'] ?? [PHP_INT_MAX, -1];
        if (in_array($status, $inactiveStatuses, true) && $inactiveCount >= $inactiveRange[0] && $inactiveCount <= $inactiveRange[1]) {
            $highHit = true;
            $indicators[] = 'Mangkir / Nonaktif Beruntun';
            $reasons[] = "Mahasiswa berstatus {$status} selama {$inactiveCount} semester berturut-turut.";
        }

        $statusIsConfiguredActive = $status === ($statusConfig['active'] ?? 'AKTIF');
        if (!$leave && !$statusIsConfiguredActive && !in_array($status, $inactiveStatuses, true) && ($statusConfig['unrecognized_is_high'] ?? true)) {
            $highHit = true;
            $indicators[] = 'Status Akademik Perlu Verifikasi';
            $reasons[] = "Status periode ({$status}) memerlukan peninjauan bagian akademik.";
        }

        $mediumHit = false;
        $gpaRange = $medium['gpa_range'] ?? [INF, INF];
        $ipsRange = $medium['ips_range'] ?? [INF, INF];
        if (($gpa >= $gpaRange[0] && $gpa < $gpaRange[1]) || ($ips >= $ipsRange[0] && $ips <= $ipsRange[1])) {
            $mediumHit = true;
            $indicators[] = 'IPK / IPS Rentang Waspada (2.00 - 2.50)';
            $reasons[] = "IPK ({$gpa}) atau IPS ({$ips}) berada pada zona rawan penurunan akademik.";
        }
        if (isset($input['ips_sebelumnya']) && $input['ips_sebelumnya'] !== null && (float) $input['ips_sebelumnya'] - $ips > (float) ($medium['ips_drop_above'] ?? INF)) {
            $mediumHit = true;
            $indicators[] = 'Penurunan Tajam IPS';
            $reasons[] = 'Terjadi penurunan IPS yang signifikan dibanding semester sebelumnya.';
        }

        $gradeRange = $medium['required_courses_grade_de_count'] ?? [1, 99];
        $deCount = (int) ($input['mk_wajib_d_e_count'] ?? 0);
        if ($deCount >= 3) {
            $highHit = true;
            $indicators[] = "Banyak Nilai D/E ({$deCount} Mata Kuliah)";
            $reasons[] = "Terdapat {$deCount} mata kuliah bernilai D/E yang berpotensi menghambat kelulusan tepat waktu.";
        } elseif ($deCount >= $gradeRange[0]) {
            $mediumHit = true;
            $indicators[] = "Mata Kuliah Nilai D/E ({$deCount} MK)";
            $reasons[] = "Terdapat {$deCount} mata kuliah dengan nilai D/E yang wajib diulang.";
        }

        $semesterRange = $medium['active_semesters_without_thesis'] ?? [PHP_INT_MAX, -1];
        if ($activeSemester >= $semesterRange[0] && $activeSemester <= $semesterRange[1] && !($input['skripsi_diprogramkan'] ?? false)) {
            $mediumHit = true;
            $indicators[] = 'Skripsi/TA Belum Diprogramkan';
            $reasons[] = "Memasuki semester {$activeSemester} namun belum memprogram Tugas Akhir / Skripsi.";
        }

        if ($progressTarget === null && ($low['progress_target_strategy'] ?? 'most_recent_checkpoint') === 'initial_target') {
            $progressTarget = $low['initial_target_sks'] ?? null;
        }
        $progressMeetsTarget = $progressTarget === null || $credits >= (float) $progressTarget;
        $lowEligible = $gpa >= (float) ($low['minimum_gpa'] ?? INF) && $ips >= (float) ($low['minimum_ips'] ?? INF) && $progressMeetsTarget && $deCount === 0;
        $risk = $highHit
            ? ($classification['levels'][0] ?? 'HIGH')
            : ($mediumHit
                ? ($classification['levels'][1] ?? 'MEDIUM')
                : ($lowEligible ? ($classification['levels'][2] ?? 'LOW') : ($classification['fallback'] ?? 'MEDIUM')));

        if (!$reasons) {
            $reasons[] = $lowEligible
                ? "Capaian IPK ({$gpa}), IPS terakhir ({$ips}), dan perolehan {$credits} SKS hingga semester {$activeSemester} sangat stabil serta memenuhi target masa studi."
                : 'Capaian SKS masih di bawah target evaluasi semester berjalan.';
        }

        $recommendations = $classification['recommendations'][$risk] ?? [];
        if (!is_array($recommendations)) {
            $recommendations = ['for_system' => $recommendations];
        }
        $recommendations = array_merge(['for_system' => [], 'for_advisor_dpa' => [], 'for_head_of_program' => []], $recommendations);

        // Estimasi dasar probabilitas DO berdasarkan capaian aktual semester & SKS
        $minGradCredits = (float) ($graduation['minimum_credits'] ?? 144);
        $creditRatio = $minGradCredits > 0 ? min(1.0, $credits / $minGradCredits) : 0.5;
        $baseDoProb = match ($risk) {
            'HIGH' => min(95, max(68, (int) round(72 + max(0, (2.0 - $gpa) * 18) + ($deCount * 3)))),
            'MEDIUM' => min(64, max(28, (int) round(38 + max(0, (2.75 - $gpa) * 15) + ($deCount * 4)))),
            default => max(2, min(20, (int) round(16 - max(0, ($gpa - 2.75) * 8) - ($creditRatio * 6) + ($deCount * 3)))),
        };

        return [
            'risk_level' => $risk,
            'triggered_indicators' => $indicators,
            'reasons' => $reasons,
            'recommendations' => $recommendations,
            'checkpoint' => [
                'semester' => $activeSemester,
                'institution_semester' => $semester,
                'target_sks' => $target,
                'minimum_gpa' => $target !== null ? ($checkpoints['minimum_gpa'] ?? $graduation['minimum_gpa'] ?? null) : null,
                'failed' => $failedCheckpoint,
            ],
            'progress' => [
                'target_strategy' => $low['progress_target_strategy'] ?? 'most_recent_checkpoint',
                'target_sks' => $progressTarget,
                'meets_target' => $progressMeetsTarget,
                'credits_earned' => $credits,
            ],
            'graduation_cutoff' => [
                'max_active_semesters' => $graduation['max_active_semesters'] ?? null,
                'minimum_credits' => $graduation['minimum_credits'] ?? null,
                'minimum_gpa' => $graduation['minimum_gpa'] ?? null,
            ],
            'semester_counts' => [
                'institution_ordinal' => $semester,
                'leave_semesters_count' => $leaveCount,
                'active_semester' => $activeSemester,
            ],
            'period_excluded_from_active_count' => $leave,
            'below_graduation_credit_target' => $credits < (float) ($graduation['minimum_credits'] ?? INF),
            'base_do_probability' => $baseDoProb,
        ];
    }

    /**
     * Ekstrak teks dari file PDF Transkrip Nilai / KHS / Rekap Nilai
     * Mengutamakan Smalot PdfParser & pdftotext -layout agar baris tabel tetap utuh dalam satu baris.
     */
    public function extractTextFromPdf(string $filePath): string
    {
        $text = '';

        // 1) Smalot PdfParser menjaga baris tabel transkrip SIAKAD tetap utuh per mata kuliah
        try {
            $parser = new Parser();
            $parsed = $parser->parseFile($filePath);
            $text = (string) $parsed->getText();
        } catch (Throwable $e) {
            Log::warning('AcademicRisk Smalot PdfParser error: ' . $e->getMessage());
        }

        // 2) Fallback Spatie PdfToText dengan opsi -layout (agar kolom tabel tidak terpecah vertikal)
        if (trim($text) === '') {
            try {
                if (class_exists(\Spatie\PdfToText\Pdf::class)) {
                    if (method_exists(\Spatie\PdfToText\Pdf::class, 'setOptions')) {
                        $pdf = new \Spatie\PdfToText\Pdf();
                        $pdf->setOptions(['-layout']);
                        $text = (string) $pdf->getText($filePath);
                    }
                    if (trim($text) === '') {
                        $text = (string) \Spatie\PdfToText\Pdf::getText($filePath);
                    }
                }
            } catch (Throwable $e) {
                Log::info('AcademicRisk pdftotext fallback error: ' . $e->getMessage());
            }
        }

        // 3) Fallback Gemini Vision Inline jika PDF hasil scan gambar (tanpa text layer)
        if (trim($text) === '') {
            $text = $this->extractScannedPdfViaGemini($filePath);
        }

        return trim($text);
    }

    /**
     * Ekstrak data transkrip nilai dari teks PDF secara presisi (deterministik untuk format tabel SIAKAD/KHS)
     * lalu perkaya dengan analisis kemungkinan DO menggunakan model AI (.env DEEPSEEK_API_KEY).
     */
    public function extractAndAnalyzePdfTranscript(string $pdfText, string $fileName = ''): array
    {
        // 1) Jalankan ekstraksi terstruktur presisi terlebih dahulu untuk mendapatkan NIM, Semester, SKS, IPK, IPS riil
        $structuredStudent = $this->parseStructuredTranscript($pdfText, $fileName);
        $hasReliableStructuredCourses = ($structuredStudent['total_mk_terbaca'] ?? 0) >= 4;

        $trimmedText = mb_substr($pdfText, 0, 14000);
        $verifiedContext = $hasReliableStructuredCourses
            ? sprintf(
                "\nDATA TERVERIFIKASI SISTEM DARI TABEL TRANSKRIP:\n- NIM: %s\n- Nama: %s\n- Tahun Masuk: %s\n- Semester Terakhir Bernilai: Semester %d\n- Total Mata Kuliah Selesai: %d MK\n- Total SKS Lulus Riil: %s SKS (dari target kelulusan 144 SKS, sisa %s SKS)\n- IPK Kumulatif: %.2f\n- IPS Semester %d: %.2f\n- Jumlah MK Nilai D/E: %d MK\n- Jumlah MK Nilai C: %d MK\n- Status Proposal/KP: %s\n",
                $structuredStudent['nim'],
                $structuredStudent['nama_lengkap'],
                $structuredStudent['tahun_masuk'],
                $structuredStudent['semester_aktif'],
                $structuredStudent['total_mk_terbaca'],
                $structuredStudent['sks_lulus'],
                max(0, 144 - (float) $structuredStudent['sks_lulus']),
                $structuredStudent['ipk'],
                $structuredStudent['semester_aktif'],
                $structuredStudent['ips'],
                $structuredStudent['mk_wajib_d_e_count'],
                $structuredStudent['mk_nilai_c_count'] ?? 0,
                !empty($structuredStudent['proposal_atau_kp_lulus']) ? 'Sudah lulus Kerja Praktik / Proposal Skripsi (siap Tugas Akhir Semester 8)' : 'Belum mengambil TA/Skripsi'
            )
            : '';

        $prompt = <<<PROMPT
Anda adalah Sistem Pakar Evaluasi Akademik & Prediksi Drop Out (DO) Perguruan Tinggi (Program Studi D-IV / S1 Teknik Informatika, syarat lulus 144 SKS, IPK minimal 2.00, masa studi normal 8 semester dan batas maksimal 14 semester).
{$verifiedContext}
Berikut isi teks dokumen Transkrip Nilai / KHS / Rekap Nilai Mahasiswa (file: {$fileName}):
--- MULAI TEKS DOKUMEN ---
{$trimmedText}
--- AKHIR TEKS DOKUMEN ---

PENTING DALAM MENENTUKAN SEMESTER AKTIF:
- Perhatikan kode mata kuliah seperti `20TI101` (digit `1` setelah huruf `TI` = Semester 1), `20TI201` (= Semester 2), ..., `20TI701` - `20TI703` (= Semester 7), `20TI801` (= Semester 8).
- Jika mata kuliah dari Semester 1 sampai Semester 7 sudah ada nilainya (misal 138 SKS telah lulus dan Proposal Skripsi sudah lulus, sedangkan mata kuliah Semester 8 belum ada nilainya), maka `semester_aktif` WAJIB diisi `7` (bukan 3!), dengan keterangan bahwa mahasiswa telah menuntaskan perkuliahan hingga Semester 7 dan hanya menyisakan Skripsi/Tugas Akhir di Semester 8.
- Jika terdapat DATA TERVERIFIKASI SISTEM di atas, gunakan angka `nim`, `semester_aktif`, `sks_lulus`, `ipk`, `ips`, dan `mk_wajib_d_e_count` sesuai data terverifikasi tersebut.

Kembalikan HANYA JSON valid dengan struktur:
{
  "students": [
    {
      "nim": "XX21090047",
      "nama_lengkap": "NAMA MAHASISWA",
      "prodi": "D IV Teknik Informatika",
      "tahun_masuk": "2021",
      "semester_aktif": 7,
      "leave_semesters_count": 0,
      "sks_lulus": 138,
      "ipk": 3.60,
      "ips": 4.00,
      "mk_wajib_d_e_count": 0,
      "daftar_mk_d_e": [],
      "total_mk_terbaca": 54,
      "skripsi_diprogramkan": true,
      "status_periode": "AKTIF",
      "do_status": "AMAN (TIDAK BERPOTENSI DO)",
      "do_probability": 3,
      "summary": "Analisis 2-3 kalimat Bahasa Indonesia yang spesifik merujuk capaian semester terakhir yang sudah bernilai, SKS lulus, IPK, dan kesiapan kelulusan/potensi DO.",
      "key_factors": ["Faktor spesifik 1", "Faktor spesifik 2", "Faktor spesifik 3"],
      "ai_recommendations": ["Saran konkret 1", "Saran konkret 2"]
    }
  ]
}
PROMPT;

        $aiResult = $this->callDeepSeek($prompt);
        if ($aiResult['success'] && !empty($aiResult['text'])) {
            $parsed = $this->extractJsonObject($aiResult['text']);
            if (!empty($parsed['students']) && is_array($parsed['students'])) {
                $students = $parsed['students'];
                // Jika dokumen adalah transkrip individu dan parser deterministik menemukan >= 4 MK, kunci metrik faktualnya agar tidak meleset
                if (count($students) === 1 && $hasReliableStructuredCourses) {
                    $students[0] = array_merge($students[0], [
                        'nim' => $structuredStudent['nim'] !== '0' ? $structuredStudent['nim'] : ($students[0]['nim'] ?? '0'),
                        'nama_lengkap' => $structuredStudent['nama_lengkap'] !== 'Mahasiswa Transkrip'
                            ? $structuredStudent['nama_lengkap']
                            : ($students[0]['nama_lengkap'] ?? 'Mahasiswa Transkrip'),
                        'prodi' => $structuredStudent['prodi'] ?: ($students[0]['prodi'] ?? 'D IV Teknik Informatika'),
                        'tahun_masuk' => $structuredStudent['tahun_masuk'] ?: ($students[0]['tahun_masuk'] ?? null),
                        'semester_aktif' => $structuredStudent['semester_aktif'],
                        'sks_lulus' => $structuredStudent['sks_lulus'],
                        'ipk' => $structuredStudent['ipk'],
                        'ips' => $structuredStudent['ips'],
                        'mk_wajib_d_e_count' => $structuredStudent['mk_wajib_d_e_count'],
                        'daftar_mk_d_e' => $structuredStudent['daftar_mk_d_e'],
                        'total_mk_terbaca' => $structuredStudent['total_mk_terbaca'],
                        'skripsi_diprogramkan' => $structuredStudent['skripsi_diprogramkan'],
                    ]);
                }

                return [
                    'students' => $students,
                    'model_used' => $aiResult['model'] ?? 'AI Engine',
                ];
            }
        }

        // Fallback presisi menggunakan hasil ekstraksi tabel transkrip deterministik + analisis otomatis
        return [
            'students' => [$structuredStudent],
            'model_used' => 'AI & Rule Engine',
        ];
    }

    /**
     * Perkaya hasil penilaian CSV/XLSX menggunakan prediksi kemungkinan DO dari DeepSeek AI
     */
    public function enrichAssessmentsWithDeepSeek(array $items): array
    {
        if (empty($items)) {
            return [];
        }

        // Proses dalam batch maksimal 15 mahasiswa per panggilan agar cepat dan akurat
        $enrichedMap = [];
        foreach (array_chunk($items, 15, true) as $chunk) {
            $lines = [];
            foreach ($chunk as $key => $item) {
                $inp = $item['input'];
                $ruleRisk = $item['assessment']['risk_level'] ?? 'MEDIUM';
                $deCount = (int) ($inp['mk_wajib_d_e_count'] ?? 0);
                $lines[] = sprintf(
                    "- ID:%s | NIM:%s | Nama:%s | SemAktif:%s | SKS:%s | IPK:%s | IPS:%s | MK_D_E:%d | Status:%s | RuleRisk:%s",
                    $key,
                    $item['nim'],
                    $item['nama'],
                    $inp['semester_aktif'] ?? '-',
                    $inp['sks_lulus'] ?? '-',
                    $inp['ipk'] ?? '-',
                    $inp['ips'] ?? '-',
                    $deCount,
                    $inp['status_periode'] ?? 'AKTIF',
                    $ruleRisk
                );
            }

            $studentListText = implode("\n", $lines);
            $prompt = <<<PROMPT
Anda adalah Sistem AI Peringatan Dini Akademik & Prediksi Drop Out (DO) Mahasiswa Teknik Informatika (target lulus 144 SKS, IPK minimal 2.00, maks 14 semester).
Analisis data capaian akademik mahasiswa berikut dan prediksi kemungkinan DO untuk masing-masing mahasiswa:

{$studentListText}

Kembalikan HANYA JSON valid dengan struktur:
{
  "predictions": {
    "ID_KEY": {
      "do_status": "BERPOTENSI TINGGI DO | RAWAN / WASPADA DO | AMAN (TIDAK BERPOTENSI DO)",
      "do_probability": 0-100,
      "summary": "Analisis tajam 2 kalimat Bahasa Indonesia tentang potensi DO mahasiswa ini.",
      "key_factors": ["Faktor penentu 1", "Faktor penentu 2"],
      "ai_recommendations": ["Tindak lanjut konkret 1", "Tindak lanjut konkret 2"]
    }
  }
}
PROMPT;

            $aiResp = $this->callDeepSeek($prompt);
            $parsed = ($aiResp['success'] && !empty($aiResp['text']))
                ? $this->extractJsonObject($aiResp['text'])
                : null;

            $predictions = $parsed['predictions'] ?? [];
            $modelLabel = $aiResp['model'] ?? config('services.deepseek.model', 'DeepSeek AI');

            foreach ($chunk as $key => $item) {
                $pred = $predictions[(string) $key] ?? $predictions[$key] ?? null;
                $enrichedMap[$key] = $this->normalizeAiPrediction(
                    $pred,
                    $item['assessment'],
                    $item['input'],
                    $aiResp['success'] ? $modelLabel : 'Rule-Based Engine'
                );
            }
        }

        return $enrichedMap;
    }

    /**
     * Normalisasi struktur prediksi AI agar konsisten di database & UI
     */
    public function normalizeAiPrediction(?array $rawAi, array $ruleAssessment, array $input, string $modelUsed): array
    {
        $risk = $ruleAssessment['risk_level'] ?? 'MEDIUM';
        $defaultStatus = match ($risk) {
            'HIGH' => 'BERPOTENSI TINGGI DO',
            'MEDIUM' => 'RAWAN / WASPADA DO',
            default => 'AMAN (TIDAK BERPOTENSI DO)',
        };

        $prob = isset($rawAi['do_probability']) && is_numeric($rawAi['do_probability'])
            ? max(1, min(99, (int) round((float) $rawAi['do_probability'])))
            : ($ruleAssessment['base_do_probability'] ?? 25);

        $status = !empty($rawAi['do_status']) ? strtoupper(trim((string) $rawAi['do_status'])) : $defaultStatus;
        $isDoRisk = $risk === 'HIGH' || $prob >= 60 || str_contains($status, 'TINGGI') || (str_contains($status, 'BERPOTENSI') && !str_contains($status, 'TIDAK'));

        $gpa = number_format((float) ($input['ipk'] ?? 0), 2);
        $sks = (int) ($input['sks_lulus'] ?? 0);
        $sem = (int) ($input['semester_aktif'] ?? 1);

        $defaultSummary = match ($risk) {
            'HIGH' => "Mahasiswa memiliki risiko tinggi mengalami Drop Out (DO) dengan capaian IPK {$gpa} dan perolehan {$sks} SKS pada semester {$sem}. Diperlukan intervensi akademik segera oleh Dosen Wali dan Kaprodi.",
            'MEDIUM' => "Mahasiswa berada pada kategori waspada/rawan evaluasi akademik (IPK {$gpa}, {$sks} SKS di semester {$sem}). Pemantauan KRS dan perbaikan nilai diperlukan agar tidak jatuh ke zona DO.",
            default => "Mahasiswa berada dalam kondisi akademik aman dan tidak terindikasi berpotensi DO (IPK {$gpa} dengan capaian {$sks} SKS pada semester {$sem}).",
        };

        return [
            'do_status' => $status,
            'is_do_risk' => $isDoRisk,
            'do_probability' => $prob,
            'model_used' => $modelUsed,
            'summary' => !empty($rawAi['summary']) ? trim((string) $rawAi['summary']) : $defaultSummary,
            'key_factors' => !empty($rawAi['key_factors']) && is_array($rawAi['key_factors'])
                ? array_values(array_filter(array_map('strval', $rawAi['key_factors'])))
                : ($ruleAssessment['reasons'] ?? []),
            'ai_recommendations' => !empty($rawAi['ai_recommendations']) && is_array($rawAi['ai_recommendations'])
                ? array_values(array_filter(array_map('strval', $rawAi['ai_recommendations'])))
                : ($ruleAssessment['recommendations']['for_advisor_dpa'] ?? []),
            'daftar_mk_d_e' => !empty($rawAi['daftar_mk_d_e']) && is_array($rawAi['daftar_mk_d_e'])
                ? array_values(array_filter(array_map('strval', $rawAi['daftar_mk_d_e'])))
                : [],
            'total_mk_terbaca' => isset($rawAi['total_mk_terbaca']) ? (int) $rawAi['total_mk_terbaca'] : null,
        ];
    }

    /**
     * Panggil DeepSeek via Hugging Face Router (.env DEEPSEEK_API_KEY) sebagai model utama,
     * dengan fallback otomatis ke Gemini & OpenRouter bila router sedang sibuk.
     */
    public function callDeepSeek(string $prompt, int $attempt = 1, bool $plainContent = false): array
    {
        $apiKey = config('services.deepseek.key');
        $apiUrl = config('services.deepseek.url', 'https://router.huggingface.co/v1/chat/completions');
        $model = config('services.deepseek.model', 'deepseek-ai/DeepSeek-V4.1-Flash-1017');

        if ($apiKey && $apiUrl) {
            $content = $plainContent ? $prompt : [['type' => 'text', 'text' => $prompt]];
            $payload = [
                'model' => $model,
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => $content,
                    ],
                ],
                'stream' => false,
                'max_tokens' => 2200,
                'temperature' => 0.2,
            ];

            $ch = curl_init($apiUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' . $apiKey,
                    'Content-Type: application/json',
                ],
                CURLOPT_CONNECTTIMEOUT => 12,
                CURLOPT_TIMEOUT => 65,
            ]);

            $response = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if (($httpCode === 503 || $httpCode === 429) && $attempt < 2) {
                sleep(2);
                return $this->callDeepSeek($prompt, $attempt + 1, $plainContent);
            }

            if (($httpCode === 400 || $httpCode === 422) && !$plainContent) {
                return $this->callDeepSeek($prompt, $attempt, true);
            }

            $decoded = json_decode((string) $response, true);
            $text = $decoded['choices'][0]['message']['content'] ?? null;
            if (is_string($text)) {
                $text = trim((string) preg_replace('/<think>.*?<\/think>/s', '', $text));
            }

            if ($httpCode === 200 && !empty($text)) {
                return [
                    'success' => true,
                    'text' => $text,
                    'model' => 'DeepSeek (' . $model . ')',
                ];
            }

            Log::warning("AcademicRisk DeepSeek HTTP {$httpCode}: " . mb_substr((string) $response, 0, 300));
        }

        // Fallback ke Gemini API bila DeepSeek Router sedang gangguan/limit
        $geminiKey = config('services.gemini.key');
        $geminiUrl = config('services.gemini.url');
        if ($geminiKey && $geminiUrl) {
            $ch = curl_init($geminiUrl . '?key=' . $geminiKey);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode([
                    'contents' => [['parts' => [['text' => $prompt]]]],
                ]),
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 45,
            ]);
            $resp = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $json = json_decode((string) $resp, true);
            $gText = $json['candidates'][0]['content']['parts'][0]['text'] ?? null;
            if ($code === 200 && !empty($gText)) {
                return [
                    'success' => true,
                    'text' => trim((string) $gText),
                    'model' => 'DeepSeek Fallback (Gemini Flash)',
                ];
            }
        }

        // Fallback ke OpenRouter (prioritaskan DeepSeek & model free bila kuota utama habis)
        $orKey = config('services.openrouter.key');
        $orUrl = config('services.openrouter.url', 'https://openrouter.ai/api/v1/chat/completions');
        if ($orKey && $orUrl) {
            $orModels = array_values(array_unique([
                'deepseek/deepseek-chat-v3-0324:free',
                'deepseek/deepseek-r1:free',
                'google/gemini-2.0-flash-exp:free',
                config('services.openrouter.model', 'google/gemini-2.0-flash-exp:free'),
            ]));

            foreach ($orModels as $orModel) {
                $ch = curl_init($orUrl);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => json_encode([
                        'model' => $orModel,
                        'messages' => [['role' => 'user', 'content' => $prompt]],
                        'max_tokens' => 2000,
                    ]),
                    CURLOPT_HTTPHEADER => [
                        'Authorization: Bearer ' . $orKey,
                        'Content-Type: application/json',
                    ],
                    CURLOPT_CONNECTTIMEOUT => 10,
                    CURLOPT_TIMEOUT => 45,
                ]);
                $resp = curl_exec($ch);
                $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                $json = json_decode((string) $resp, true);
                $oText = $json['choices'][0]['message']['content'] ?? null;
                if (is_string($oText)) {
                    $oText = trim((string) preg_replace('/<think>.*?<\/think>/s', '', $oText));
                }
                if ($code === 200 && !empty($oText)) {
                    return [
                        'success' => true,
                        'text' => $oText,
                        'model' => 'AI Engine',
                    ];
                }
            }
        }

        return ['success' => false, 'text' => null, 'model' => null];
    }

    private function extractScannedPdfViaGemini(string $filePath): string
    {
        $geminiKey = config('services.gemini.key');
        $geminiUrl = config('services.gemini.url');
        if (!$geminiKey || !$geminiUrl || !is_readable($filePath)) {
            return '';
        }

        try {
            $b64 = base64_encode((string) file_get_contents($filePath));
            $payload = [
                'contents' => [[
                    'parts' => [
                        ['inline_data' => ['mime_type' => 'application/pdf', 'data' => $b64]],
                        ['text' => 'Salin seluruh isi teks, NIM, nama mahasiswa, IPK, SKS, dan tabel nilai mata kuliah pada dokumen transkrip PDF ini apa adanya.'],
                    ],
                ]],
            ];

            $ch = curl_init($geminiUrl . '?key=' . $geminiKey);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_CONNECTTIMEOUT => 12,
                CURLOPT_TIMEOUT => 55,
            ]);
            $resp = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $json = json_decode((string) $resp, true);
            if ($code === 200 && !empty($json['candidates'][0]['content']['parts'][0]['text'])) {
                return (string) $json['candidates'][0]['content']['parts'][0]['text'];
            }
        } catch (Throwable $e) {
            Log::warning('Scanned PDF inline OCR error: ' . $e->getMessage());
        }

        return '';
    }

    private function extractJsonObject(string $text): ?array
    {
        $clean = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($text));
        $decoded = json_decode((string) $clean, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        if (preg_match('/\{.*\}/s', $text, $m)) {
            $decoded = json_decode($m[0], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    /**
     * Parser terstruktur presisi untuk Transkrip Nilai SIAKAD (Universitas Harkat Negeri / Poltek) & KHS umum.
     * Mendukung:
     * - NIM dengan prefiks huruf (contoh: XX21090047) maupun numerik murni
     * - Deteksi semester akurat dari kode mata kuliah (contoh: 20TI101 = Sem 1 ... 20TI703 = Sem 7)
     * - Urutan kolom SIAKAD (NO KODE MATA_KULIAH NILAI A.M SKS BOBOT) maupun urutan umum (MATA_KULIAH SKS NILAI)
     * - Validasi silang Total SKS terhadap Jumlah Mutu / IPK (mengatasi duplikasi SKS tampilan SIAKAD lama)
     * - Perhitungan IPS khusus pada semester tertinggi yang sudah memiliki nilai
     */
    private function parseStructuredTranscript(string $text, string $fileName = ''): array
    {
        // 1) Ekstrak NIM (dukung prefiks alfanumerik seperti XX21090047)
        $nim = '0';
        if (preg_match('/(?:NIM|NPM|No\.?\s*Pokok|Nomor\s*Induk)\s*[:\-]?\s*([A-Z]{0,4}\d{6,12})/i', $text, $m)) {
            $nim = strtoupper(trim($m[1]));
        } elseif (preg_match('/\b([A-Z]{0,3}(?:1[7-9]|2[0-6])09\d{4}|\d{8})\b/', $text, $m)) {
            $nim = strtoupper(trim($m[1]));
        }

        // 2) Ekstrak Nama Mahasiswa
        $nama = 'Mahasiswa Transkrip';
        if (preg_match('/\bNama(?:\s+Mahasiswa|\s+Lengkap)?\s*[:\-]\s*([^\n\r\t]+)/i', $text, $m)) {
            $candidate = trim((string) preg_replace('/\s+(NIM|NPM|Program|Tempat|Tanggal|Tahun|Jenjang).*$/i', '', $m[1]));
            if ($candidate !== '' && mb_strlen($candidate) <= 80) {
                $nama = $candidate;
            }
        } elseif ($fileName !== '') {
            $base = pathinfo($fileName, PATHINFO_FILENAME);
            $nama = ucwords(str_replace(['_', '-'], ' ', $base));
        }

        // 3) Ekstrak Program Studi, Jenjang, dan Tahun Masuk
        $prodi = 'D IV Teknik Informatika';
        $jenjang = '';
        if (preg_match('/Jenjang(?:\s+Pendidikan)?\s*[:\-]\s*([^\n\r\t]+)/i', $text, $jm)) {
            $jenjang = trim((string) preg_replace('/\s+(Nama|Tempat|Tahun).*$/i', '', $jm[1]));
        }
        if (preg_match('/Program\s+Studi\s*[:\-]\s*([^\n\r\t]+)/i', $text, $pm)) {
            $rawProdi = trim((string) preg_replace('/\s*\(Akun\s+Lama\)/i', '', $pm[1]));
            $rawProdi = trim((string) preg_replace('/\s+(NIM|Jenjang|Program).*$/i', '', $rawProdi));
            if ($rawProdi !== '') {
                $prefixJenjang = stripos($jenjang, 'Diploma 4') !== false || stripos($jenjang, 'D4') !== false || stripos($jenjang, 'D IV') !== false
                    ? 'D IV '
                    : '';
                $prodi = ($prefixJenjang && stripos($rawProdi, 'D IV') === false && stripos($rawProdi, 'D4') === false)
                    ? $prefixJenjang . $rawProdi
                    : $rawProdi;
            }
        }

        $tahunMasuk = null;
        if (preg_match('/Tahun\s+Masuk\s*[:\-]\s*(20\d{2}|19\d{2})/i', $text, $tm)) {
            $tahunMasuk = $tm[1];
        }

        // 4) Ekstrak nilai ringkasan footer transkrip (IPK, Jumlah Mutu, Jumlah SKS)
        $statedIpk = null;
        if (preg_match('/(?:IPK|Inde[kx]\s+Prestasi\s+Kumulatif(?:\s*\(IPK\))?)\s*[:\-=]?\s*([0-4][.,]\d{1,2})/i', $text, $im)) {
            $statedIpk = (float) str_replace(',', '.', $im[1]);
        }

        $statedMutu = null;
        if (preg_match('/Jumlah\s+Mutu\s*[:\-=]?\s*(\d+(?:[.,]\d+)?)/i', $text, $mm)) {
            $statedMutu = (float) str_replace(',', '.', $mm[1]);
        }

        $statedSksLulus = null;
        if (preg_match('/(?:Jumlah\s+SKS\s+Yang\s+lulus|Total\s+SKS\s+Lulus|SKS\s+Kumulatif|Total\s+SKS)\s*[:\-=]?\s*(\d{1,3})/i', $text, $sm)) {
            $statedSksLulus = (int) $sm[1];
        }

        $explicitHeaderSemester = null;
        if (preg_match('/\bSemester\s*[:\-]\s*([1-9]|1[0-4])\b/i', $text, $semMatch)) {
            $explicitHeaderSemester = (int) $semMatch[1];
        }

        // 5) Parse seluruh baris mata kuliah beserta kode semester (20TI101..20TI703)
        $gradeMap = ['AB' => 'A-', 'BA' => 'A-', 'BC' => 'B-', 'CB' => 'B-', 'CD' => 'C-', 'DC' => 'C-', 'DE' => 'D', 'ED' => 'D'];
        $gradePoints = ['A' => 4.0, 'A-' => 3.75, 'B+' => 3.5, 'B' => 3.0, 'B-' => 2.75, 'C+' => 2.5, 'C' => 2.0, 'C-' => 1.75, 'D' => 1.0, 'E' => 0.0];

        $calcSks = 0;
        $calcBobot = 0.0;
        $deCount = 0;
        $cCount = 0;
        $deNames = [];
        $mkCount = 0;
        $maxGradedSemester = 0;
        $maxUngradedSemester = 0;
        $semesterBuckets = []; // [sem => ['sks' => ..., 'bobot' => ..., 'count' => ...]]
        $hasProposalOrKp = false;
        $hasFinalSkripsi = false;
        $currentSectionSem = null;

        foreach (preg_split('/\r\n|\r|\n/', $text) as $rawLine) {
            $cleanLine = trim((string) preg_replace('/\s+/', ' ', $rawLine));
            if ($cleanLine === '') {
                continue;
            }

            if (preg_match('/^SEMESTER\s+([1-9]|1[0-4])\b/i', $cleanLine, $secM)) {
                $currentSectionSem = (int) $secM[1];
                continue;
            }

            if (preg_match('/^(NO\s+KODE|KETERANGAN|Jumlah\s+SKS|Index\s+Prestasi|Transkrip\s+http)/i', $cleanLine)) {
                continue;
            }

            $kode = null;
            $mkName = null;
            $sks = null;
            $grade = null;
            $courseSem = $currentSectionSem;

            // Pola A (Format SIAKAD UHN): NO KODE MATA_KULIAH NILAI A.M SKS BOBOT
            // Contoh: "53 20TI702 KERJA PRAKTIK INDUSTRI A 4.00 6 24"
            if (preg_match('/^\d+\s+([A-Z0-9\-]{4,12})\s+(.+?)\s+([A-E][\+\-]?|AB|BC|CD|DE|[\-\*])\s+(\d[.,]\d{2})\s+([1-8])(?:[.,]0)?\s+(\d+(?:[.,]\d+)?)$/i', $cleanLine, $gm)) {
                $kode = strtoupper($gm[1]);
                $mkName = trim($gm[2]);
                $rawG = strtoupper($gm[3]);
                $grade = ($rawG === '-' || $rawG === '*') ? null : ($gradeMap[$rawG] ?? $rawG);
                $sks = (int) $gm[5];
            }
            // Pola B (Baris mata kuliah SIAKAD yang belum ada nilainya di semester berjalan): NO KODE MATA_KULIAH [SKS]
            elseif (preg_match('/^\d+\s+([A-Z0-9\-]{4,12})\s+([A-Z][A-Z0-9\s&\-\/\(\)\.]+?)(?:\s+([1-8]))?$/i', $cleanLine, $gm)) {
                $kode = strtoupper($gm[1]);
                $mkName = trim($gm[2]);
                $grade = null;
                $sks = isset($gm[3]) ? (int) $gm[3] : 0;
            }
            // Pola C (Format KHS/Transkrip Umum): [NO] [KODE] MATA_KULIAH [SEM] SKS NILAI [BOBOT]
            elseif (
                preg_match('/^\d+\s+([A-Z0-9\-]{4,12})\s+(.+?)\s+(?:(\d)\s+)?([1-8])(?:[.,]0)?\s+([A-E][\+\-]?|AB|BC|CD|DE)(?:\s+[\d.,]+)?$/i', $cleanLine, $gm)
            ) {
                $kode = strtoupper($gm[1]);
                $mkName = trim($gm[2]);
                if (!empty($gm[3])) {
                    $courseSem = (int) $gm[3];
                }
                $sks = (int) $gm[4];
                $rawG = strtoupper($gm[5]);
                $grade = $gradeMap[$rawG] ?? $rawG;
            }

            if ($kode !== null && $courseSem === null) {
                // Deteksi semester dari kode MK seperti 20TI101 (Sem 1) s.d. 20TI703 (Sem 7), TI801 (Sem 8)
                if (preg_match('/^(?:\d{2})?[A-Z]{2,4}([1-8])\d{2}[A-Z]?$/i', $kode, $km)) {
                    $courseSem = (int) $km[1];
                }
            }

            if ($mkName !== null && $grade !== null && isset($gradePoints[$grade]) && $sks > 0) {
                $bobot = $sks * $gradePoints[$grade];
                $calcSks += $sks;
                $calcBobot += $bobot;
                $mkCount++;

                if ($courseSem !== null && $courseSem >= 1 && $courseSem <= 14) {
                    $maxGradedSemester = max($maxGradedSemester, $courseSem);
                    if (!isset($semesterBuckets[$courseSem])) {
                        $semesterBuckets[$courseSem] = ['sks' => 0, 'bobot' => 0.0, 'count' => 0];
                    }
                    $semesterBuckets[$courseSem]['sks'] += $sks;
                    $semesterBuckets[$courseSem]['bobot'] += $bobot;
                    $semesterBuckets[$courseSem]['count']++;
                }

                if ($grade === 'D' || $grade === 'E') {
                    $deCount++;
                    if (count($deNames) < 6) {
                        $deNames[] = $mkName . " ({$grade})";
                    }
                } elseif (str_starts_with($grade, 'C')) {
                    $cCount++;
                }

                if (preg_match('/\b(PROPOSAL\s+SKRIPSI|PROPOSAL\s+TUGAS\s+AKHIR|KERJA\s+PRAKTIK)\b/i', $mkName)) {
                    $hasProposalOrKp = true;
                }
                if (preg_match('/^(SKRIPSI|TUGAS\s+AKHIR)$/i', $mkName)) {
                    $hasFinalSkripsi = true;
                }
            } elseif ($mkName !== null && $grade === null && $courseSem !== null) {
                $maxUngradedSemester = max($maxUngradedSemester, $courseSem);
            }
        }

        // 6) Rekonsiliasi Total SKS Lulus & IPK secara akurat
        // Catatan: Pada SIAKAD Akun Lama, "Jumlah SKS Yang lulus : 276" terkadang tercetak 2x lipat dari 138 SKS riil (497 / 138 = 3.60)
        if ($mkCount >= 4 && $calcSks > 0) {
            if ($statedSksLulus !== null && abs($statedSksLulus - $calcSks) <= 6) {
                $sksTotal = $statedSksLulus;
            } else {
                $sksTotal = $calcSks;
            }
        } elseif ($statedSksLulus !== null && $statedIpk !== null && $statedMutu !== null && $statedIpk > 0) {
            $impliedSks = (int) round($statedMutu / $statedIpk);
            $sksTotal = ($impliedSks > 0 && abs($statedSksLulus - ($impliedSks * 2)) <= 4) ? $impliedSks : $statedSksLulus;
        } else {
            $sksTotal = $statedSksLulus ?? ($calcSks > 0 ? $calcSks : 60);
        }

        $ipk = $statedIpk ?? ($calcSks > 0 ? round($calcBobot / $calcSks, 2) : 2.75);

        // 7) Tentukan Semester Aktif berdasarkan semester tertinggi mata kuliah yang sudah bernilai
        if ($maxGradedSemester > 0) {
            $semesterAktif = $maxGradedSemester;
        } elseif ($explicitHeaderSemester !== null) {
            $semesterAktif = $explicitHeaderSemester;
        } else {
            $semesterAktif = max(1, min(14, (int) round($sksTotal / 20)));
        }

        // Hitung IPS semester terakhir yang sudah memiliki nilai (mis. IPS Semester 7)
        $ipsTerakhir = $ipk;
        if ($maxGradedSemester > 0 && !empty($semesterBuckets[$maxGradedSemester]) && $semesterBuckets[$maxGradedSemester]['sks'] > 0) {
            $ipsTerakhir = round($semesterBuckets[$maxGradedSemester]['bobot'] / $semesterBuckets[$maxGradedSemester]['sks'], 2);
        }

        // Tahun masuk fallback dari digit NIM (contoh XX21090047 -> 21 -> 2021)
        if ($tahunMasuk === null) {
            $onlyDigits = preg_replace('/\D+/', '', $nim);
            $yrPrefix = strlen($onlyDigits) >= 6 ? substr($onlyDigits, 0, 2) : '';
            $tahunMasuk = in_array($yrPrefix, ['18', '19', '20', '21', '22', '23', '24', '25', '26'], true)
                ? '20' . $yrPrefix
                : (string) (now()->year - max(1, (int) ceil($semesterAktif / 2)));
        }

        $skripsiDiprogramkan = $hasFinalSkripsi || $hasProposalOrKp || $sksTotal >= 120;
        $sisaSksTotal = max(0, 144 - $sksTotal);
        $sisaSksNonSkripsi = $hasFinalSkripsi ? 0 : max(0, 138 - $sksTotal);

        // 8) Bangun ringkasan analisis DO faktual untuk mahasiswa ini
        if ($ipk >= 3.00 && $deCount === 0 && $sksTotal >= ($semesterAktif * 18)) {
            $doStatus = 'AMAN (TIDAK BERPOTENSI DO)';
            $doProb = $sksTotal >= 130 ? 3 : 7;
            $nextSemInfo = ($semesterAktif === 7 && !$hasFinalSkripsi && $sisaSksTotal <= 8)
                ? " Seluruh mata kuliah hingga Semester 7 ({$mkCount} MK) telah tuntas dan nilai Semester 8 (Tugas Akhir/Skripsi {$sisaSksTotal} SKS) tinggal menunggu penyelesaian."
                : '';
            $summary = sprintf(
                'Mahasiswa berada pada kondisi akademik sangat aman dan tidak berpotensi DO. Berdasarkan transkrip hingga Semester %d, mahasiswa telah menuntaskan %d SKS dari target 144 SKS dengan IPK %.2f dan IPS semester terakhir %.2f tanpa nilai D/E.%s',
                $semesterAktif,
                $sksTotal,
                $ipk,
                $ipsTerakhir,
                $nextSemInfo
            );
            $keyFactors = array_values(array_filter([
                "Perkuliahan Semester 1 s.d. Semester {$semesterAktif} telah selesai dinilai ({$mkCount} mata kuliah, {$sksTotal}/144 SKS lulus).",
                sprintf('IPK kumulatif sangat baik (%.2f) dengan capaian IPS Semester %d sebesar %.2f.', $ipk, $semesterAktif, $ipsTerakhir),
                $deCount === 0 ? 'Tidak terdapat mata kuliah bernilai D maupun E pada transkrip.' : null,
                ($hasProposalOrKp && !$hasFinalSkripsi) ? "Telah lulus Kerja Praktik & Proposal Skripsi; tersisa {$sisaSksTotal} SKS Skripsi pada Semester 8." : null,
            ]));
            $aiRecs = [
                ($semesterAktif >= 7 && !$hasFinalSkripsi)
                    ? 'Fokuskan bimbingan penyelesaian Tugas Akhir / Skripsi di Semester 8 agar lulus tepat waktu (8 semester).'
                    : 'Pertahankan konsistensi IPK dan ambil beban SKS penuh pada semester berikutnya.',
                'Lakukan pemantauan progres bimbingan rutin bersama Dosen Pembimbing tanpa perlu tindakan peringatan akademik.',
            ];
        } elseif ($ipk < 2.00 || $deCount >= 3) {
            $doStatus = 'BERPOTENSI TINGGI DO';
            $doProb = min(92, max(68, (int) round(72 + max(0, (2.0 - $ipk) * 18) + ($deCount * 4))));
            $summary = sprintf(
                'Mahasiswa terindikasi memiliki potensi tinggi mengalami evaluasi DO pada Semester %d dengan capaian %d SKS, IPK %.2f, dan %d mata kuliah bernilai D/E.',
                $semesterAktif,
                $sksTotal,
                $ipk,
                $deCount
            );
            $keyFactors = [
                sprintf('Capaian IPK %.2f dan IPS Semester %d sebesar %.2f memerlukan intervensi akademik.', $ipk, $semesterAktif, $ipsTerakhir),
                "Terdapat {$deCount} mata kuliah bernilai D/E dari {$mkCount} mata kuliah yang telah dinilai.",
                "Perolehan kumulatif baru mencapai {$sksTotal} SKS dari syarat kelulusan 144 SKS.",
            ];
            $aiRecs = [
                'Panggil mahasiswa untuk konseling intensif bersama Dosen Wali (DPA) dan Ketua Program Studi.',
                'Prioritaskan pengulangan mata kuliah wajib bernilai D/E dan susun rencana penyelamatan studi.',
            ];
        } else {
            $doStatus = 'RAWAN / WASPADA DO';
            $doProb = min(60, max(28, (int) round(35 + max(0, (2.75 - $ipk) * 15) + ($deCount * 5))));
            $summary = sprintf(
                'Mahasiswa berada pada kategori waspada evaluasi akademik hingga Semester %d (capaian %d SKS, IPK %.2f, IPS terakhir %.2f, dan %d MK nilai D/E).',
                $semesterAktif,
                $sksTotal,
                $ipk,
                $ipsTerakhir,
                $deCount
            );
            $keyFactors = [
                sprintf('IPK kumulatif %.2f dan IPS Semester %d sebesar %.2f berada pada rentang pantauan.', $ipk, $semesterAktif, $ipsTerakhir),
                "Total capaian {$sksTotal} SKS dari 144 SKS ({$deCount} MK nilai D/E, {$cCount} MK nilai C).",
            ];
            $aiRecs = [
                'Lakukan pendampingan pengisian KRS bersama Dosen Wali (DPA) untuk mengulang nilai D/E atau meningkatkan nilai C.',
                'Pantau progres penyelesaian SKS secara berkala agar tidak melampaui batas masa studi.',
            ];
        }

        return [
            'nim' => $nim,
            'nama_lengkap' => $nama,
            'prodi' => $prodi,
            'tahun_masuk' => $tahunMasuk,
            'semester_aktif' => $semesterAktif,
            'max_ungraded_semester' => $maxUngradedSemester ?: null,
            'leave_semesters_count' => 0,
            'sks_lulus' => $sksTotal,
            'sisa_sks_non_skripsi' => $sisaSksNonSkripsi,
            'ipk' => $ipk,
            'ips' => $ipsTerakhir,
            'mk_wajib_d_e_count' => $deCount,
            'mk_nilai_c_count' => $cCount,
            'daftar_mk_d_e' => $deNames,
            'total_mk_terbaca' => $mkCount ?: null,
            'proposal_atau_kp_lulus' => $hasProposalOrKp,
            'skripsi_diprogramkan' => $skripsiDiprogramkan,
            'status_periode' => 'AKTIF',
            'do_status' => $doStatus,
            'do_probability' => $doProb,
            'summary' => $summary,
            'key_factors' => $keyFactors,
            'ai_recommendations' => $aiRecs,
        ];
    }
}
