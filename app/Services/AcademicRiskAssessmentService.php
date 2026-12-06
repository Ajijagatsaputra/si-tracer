<?php

namespace App\Services;

use App\Models\AcademicRiskRule;
use App\Models\StudentRiskAssessment;

class AcademicRiskAssessmentService
{
    public function __construct(
        protected TranscriptParserService $transcriptParser,
        protected AcademicRiskAiService $aiService,
    ) {}

    /**
     * Evaluasi capaian akademik mahasiswa berdasarkan konfigurasi aturan institusi (AcademicRiskRule).
     */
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
        $excludedLeave = ($statusConfig['exclude_leave_from_active_semesters'] ?? true) ? $leaveCount : 0;
        $activeSemester = max(0, $semester - $excludedLeave);

        $exactTarget = $checkpoints[(string) $activeSemester] ?? null;
        $progressTarget = $exactTarget;
        if ($exactTarget === null && ($low['progress_target_strategy'] ?? 'most_recent_checkpoint') === 'most_recent_checkpoint') {
            $eligible = array_filter($checkpoints, fn ($k) => ctype_digit((string) $k) && (int) $k <= $activeSemester, ARRAY_FILTER_USE_KEY);
            if ($eligible) {
                $maxKey = max(array_map('intval', array_keys($eligible)));
                $progressTarget = $eligible[(string) $maxKey];
            }
        }

        $gpa = (float) ($input['ipk'] ?? 0);
        $ips = (float) ($input['ips'] ?? $gpa);
        $credits = (float) ($input['sks_lulus'] ?? 0);
        $deCount = (int) ($input['mk_wajib_d_e_count'] ?? 0);

        $failedCheckpoint = $exactTarget !== null && (
            $credits < (float) $exactTarget || $gpa < (float) ($checkpoints['minimum_gpa'] ?? $graduation['minimum_gpa'] ?? INF)
        );
        $inactiveStatuses = [$statusConfig['inactive'] ?? 'MANGKIR', $statusConfig['nonactive'] ?? 'NONAKTIF'];
        $inactiveCount = in_array($status, $inactiveStatuses, true) ? (int) ($input['consecutive_inactive_semesters'] ?? 1) : 0;

        $indicators = [];
        $reasons = [];
        $highHit = false;

        if ($gpa < (float) ($high['gpa_below'] ?? INF)) {
            $highHit = true;
            $indicators[] = 'IPK di Bawah Standar Minimal';
            $reasons[] = "IPK saat ini ({$gpa}) berada di bawah ambang batas minimal kelulusan.";
        }
        if ($failedCheckpoint && ($high['failed_checkpoint'] ?? false)) {
            $highHit = true;
            $indicators[] = 'Tidak Memenuhi Evaluasi Checkpoint';
            $reasons[] = "Capaian SKS ({$credits} SKS) atau IPK di bawah target evaluasi semester {$activeSemester} (minimal {$exactTarget} SKS).";
        }

        $lateRange = $high['active_semesters'] ?? [PHP_INT_MAX, -1];
        if ($activeSemester >= $lateRange[0] && $activeSemester <= $lateRange[1] && (float) ($input['sisa_sks_non_skripsi'] ?? 0) > (float) ($high['remaining_non_thesis_credits_above'] ?? INF)) {
            $highHit = true;
            $indicators[] = 'Semester Akhir dengan Sisa SKS Tinggi';
            $reasons[] = 'Memasuki semester lanjut dengan sisa beban SKS non-skripsi yang masih tinggi.';
        }

        $maxSem = (int) ($graduation['max_active_semesters'] ?? PHP_INT_MAX);
        if (($high['active_semesters_over_max'] ?? true) && $activeSemester > $maxSem) {
            $highHit = true;
            $indicators[] = 'Melampaui Batas Masa Studi';
            $reasons[] = "Semester aktif ({$activeSemester}) melebihi batas maksimum masa studi ({$maxSem} semester).";
        }

        $inactiveRange = $high['inactive_consecutive_semesters'] ?? [PHP_INT_MAX, -1];
        if (in_array($status, $inactiveStatuses, true) && $inactiveCount >= $inactiveRange[0] && $inactiveCount <= $inactiveRange[1]) {
            $highHit = true;
            $indicators[] = 'Status Mangkir / Nonaktif';
            $reasons[] = "Mahasiswa tercatat {$status} selama {$inactiveCount} semester berturut-turut.";
        }

        $mediumHit = false;
        $gpaRange = $medium['gpa_range'] ?? [INF, INF];
        $ipsRange = $medium['ips_range'] ?? [INF, INF];
        if (($gpa >= $gpaRange[0] && $gpa < $gpaRange[1]) || ($ips >= $ipsRange[0] && $ips <= $ipsRange[1])) {
            $mediumHit = true;
            $indicators[] = 'IPK / IPS Zona Waspada (2.00 - 2.50)';
            $reasons[] = "IPK ({$gpa}) atau IPS ({$ips}) berada pada rentang risiko sedang.";
        }
        if (isset($input['ips_sebelumnya']) && $input['ips_sebelumnya'] !== null && ((float) $input['ips_sebelumnya'] - $ips) > (float) ($medium['ips_drop_above'] ?? INF)) {
            $mediumHit = true;
            $indicators[] = 'Penurunan IPS Signifikan';
            $reasons[] = 'Terjadi penurunan IPS melampaui batas toleransi dibanding semester sebelumnya.';
        }

        if ($deCount >= 3) {
            $highHit = true;
            $indicators[] = "Akumulasi Nilai D/E ({$deCount} MK)";
            $reasons[] = "Terdapat {$deCount} mata kuliah bernilai D/E yang menghambat kelulusan.";
        } elseif ($deCount >= 1) {
            $mediumHit = true;
            $indicators[] = "Mata Kuliah Nilai D/E ({$deCount} MK)";
            $reasons[] = "Terdapat {$deCount} mata kuliah bernilai D/E yang wajib diperbaiki.";
        }

        $semNoThesis = $medium['active_semesters_without_thesis'] ?? [PHP_INT_MAX, -1];
        if ($activeSemester >= $semNoThesis[0] && $activeSemester <= $semNoThesis[1] && !($input['skripsi_diprogramkan'] ?? false)) {
            $mediumHit = true;
            $indicators[] = 'Tugas Akhir Belum Diprogramkan';
            $reasons[] = "Memasuki semester {$activeSemester} namun belum memprogram Skripsi / Tugas Akhir.";
        }

        $meetsTarget = $progressTarget === null || $credits >= (float) $progressTarget;
        $lowEligible = $gpa >= (float) ($low['minimum_gpa'] ?? INF) && $ips >= (float) ($low['minimum_ips'] ?? INF) && $meetsTarget && $deCount === 0;
        $risk = $highHit ? ($classification['levels'][0] ?? 'HIGH') : ($mediumHit ? ($classification['levels'][1] ?? 'MEDIUM') : ($lowEligible ? ($classification['levels'][2] ?? 'LOW') : 'MEDIUM'));

        if (!$reasons) {
            $reasons[] = $lowEligible
                ? "Capaian IPK ({$gpa}), IPS ({$ips}), dan {$credits} SKS hingga semester {$activeSemester} memenuhi target masa studi."
                : 'Capaian SKS masih di bawah target evaluasi semester berjalan.';
        }

        $recs = $classification['recommendations'][$risk] ?? [];
        $recommendations = array_merge(
            ['for_system' => [], 'for_advisor_dpa' => [], 'for_head_of_program' => []],
            is_array($recs) ? $recs : ['for_system' => [$recs]]
        );

        $creditRatio = min(1.0, $credits / max(1.0, (float) ($graduation['minimum_credits'] ?? 144)));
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
            'checkpoint' => ['semester' => $activeSemester, 'institution_semester' => $semester, 'target_sks' => $exactTarget, 'failed' => $failedCheckpoint],
            'progress' => ['target_sks' => $progressTarget, 'meets_target' => $meetsTarget, 'credits_earned' => $credits],
            'graduation_cutoff' => ['max_active_semesters' => $graduation['max_active_semesters'] ?? 14, 'minimum_credits' => $graduation['minimum_credits'] ?? 144, 'minimum_gpa' => $graduation['minimum_gpa'] ?? 2.0],
            'base_do_probability' => $baseDoProb,
        ];
    }

    public function parseAndPredictFromPdf(string $filePath, string $originalName = ''): array
    {
        $text = $this->transcriptParser->extractText($filePath);
        if ($text === '') {
            return [];
        }
        $structured = $this->transcriptParser->parseTranscript($text, $originalName);
        return $this->aiService->analyzeTranscriptStudent($structured, $text, $originalName);
    }

    public function enrichBatch(array $preparedBatch): array
    {
        return $this->aiService->analyzeBatch($preparedBatch);
    }

    public function normalizePrediction(?array $rawAi, array $ruleAssessment, array $input): array
    {
        return $this->aiService->normalizePrediction($rawAi, $ruleAssessment, $input);
    }

    /**
     * Siapkan tautan tindak lanjut langsung (WhatsApp & Email) berisi ringkasan SKS/IPK + Catatan Prodi/DPA.
     */
    public static function buildFollowUpLinks(StudentRiskAssessment $assessment): array
    {
        $alumni = $assessment->alumni;
        $inputs = $assessment->period_inputs ?? [];
        $ai = data_get($assessment->rule_results, 'ai_prediction', []);
        $nama = $alumni->nama_lengkap ?? 'Mahasiswa';
        $nim = $inputs['nim_asli'] ?? ($alumni->nim ?? '-');
        $sem = $inputs['semester_aktif'] ?? '-';
        $sks = $inputs['sks_lulus'] ?? '-';
        $ipk = isset($inputs['ipk']) ? number_format((float) $inputs['ipk'], 2) : '-';
        $verdict = $ai['do_status'] ?? $assessment->risk_level;
        $note = trim((string) $assessment->reviewer_notes) ?: 'Mohon menjadwalkan konsultasi akademik bersama Dosen Pembimbing Akademik (DPA).';

        $message = "Yth. Saudara/i *{$nama}* (NIM: {$nim}),\n\n"
            . "Berikut penyampaian hasil *Evaluasi & Pembinaan Akademik* Program Studi Teknik Informatika Universitas Harkat Negeri pada Periode *{$assessment->period_key}*:\n"
            . "• Semester Evaluasi: Semester {$sem}\n"
            . "• Capaian Studi: {$sks}/144 SKS | IPK: {$ipk}\n"
            . "• Status Evaluasi: *{$verdict}*\n\n"
            . "*Arahan / Catatan Dosen Wali & Prodi:*\n\"{$note}\"\n\n"
            . "Silakan login ke Portal Akademik/Tracer untuk konfirmasi tindak lanjut bimbingan. Terima kasih.";

        $rawPhone = preg_replace('/\D+/', '', (string) ($inputs['contact_wa'] ?? $alumni?->no_hp ?? ''));
        if (str_starts_with($rawPhone, '0')) {
            $rawPhone = '62' . substr($rawPhone, 1);
        }

        $waUrl = $rawPhone !== ''
            ? 'https://wa.me/' . $rawPhone . '?text=' . rawurlencode($message)
            : 'https://wa.me/?text=' . rawurlencode($message);

        $email = trim((string) ($inputs['contact_email'] ?? $alumni?->users?->email ?? ''));
        $subject = rawurlencode("Panggilan Evaluasi & Pembinaan Akademik - {$nama} ({$nim})");
        $body = rawurlencode(str_replace('*', '', $message));
        $mailtoUrl = "mailto:{$email}?subject={$subject}&body={$body}";

        return [
            'wa_url' => $waUrl,
            'has_phone' => $rawPhone !== '',
            'mailto_url' => $mailtoUrl,
            'email' => $email,
            'has_email' => $email !== '',
        ];
    }
}
