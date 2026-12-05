<?php

namespace Database\Seeders;

use App\Models\AcademicRiskRule;
use Illuminate\Database\Seeder;

class AcademicRiskRuleSeeder extends Seeder
{
    public function run(): void
    {
        $rules = [
            ['key' => 'classification', 'name' => 'Klasifikasi risiko', 'configuration' => [
                'levels' => ['HIGH', 'MEDIUM', 'LOW'], 'fallback' => 'MEDIUM',
                'recommendations' => [
                    'HIGH' => ['for_system' => ['Prioritaskan tindak lanjut risiko tinggi.'], 'for_advisor_dpa' => ['Panggil mahasiswa dan keluarga untuk membahas risiko akademik.', 'Susun rencana percepatan studi yang terukur.', 'Pertimbangkan SP-2/SP-3 atau opsi pengunduran diri secara terhormat sesuai kebijakan dan hasil telaah manusia.'], 'for_head_of_program' => ['Koordinasikan pemanggilan mahasiswa/keluarga, rencana percepatan, dan tindak lanjut formal sesuai kebijakan.']],
                    'MEDIUM' => ['for_system' => ['Jadwalkan pemantauan berkala.'], 'for_advisor_dpa' => ['Terbitkan SP-1 bila sesuai kebijakan.', 'Lakukan konseling sebelum pengisian KRS.', 'Ulangi mata kuliah wajib bernilai D/E dan batasi pengambilan SKS baru.'], 'for_head_of_program' => ['Tinjau progres pada evaluasi program studi dan dukung rencana akademik mahasiswa.']],
                    'LOW' => ['for_system' => ['Lanjutkan pemantauan rutin.'], 'for_advisor_dpa' => ['Pertahankan kinerja akademik dan komunikasi.', 'Maksimalkan beban studi sesuai ketentuan 22-24 SKS.'], 'for_head_of_program' => ['Catat progres sesuai target dan dukung pemeliharaan beban studi optimal.']],
                ],
            ]],
            ['key' => 'graduation', 'name' => 'Batas kelulusan', 'configuration' => ['max_active_semesters' => 14, 'minimum_credits' => 144, 'minimum_gpa' => 2.0, 'minimum_credits_is_completion_info_only' => true]],
            ['key' => 'checkpoints', 'name' => 'Target SKS per semester', 'configuration' => ['2' => 20, '4' => 48, '8' => 96, 'minimum_gpa' => 2.0]],
            ['key' => 'high_risk', 'name' => 'Kondisi risiko tinggi', 'configuration' => ['gpa_below' => 2.0, 'failed_checkpoint' => true, 'active_semesters' => [12, 14], 'active_semesters_over_max' => true, 'remaining_non_thesis_credits_above' => 12, 'inactive_consecutive_semesters' => [1, 2]]],
            ['key' => 'medium_risk', 'name' => 'Kondisi risiko sedang', 'configuration' => ['gpa_range' => [2.0, 2.5], 'ips_range' => [2.0, 2.49], 'ips_drop_above' => 0.5, 'required_courses_grade_de_count' => [1, 2], 'active_semesters_without_thesis' => [9, 11]]],
            ['key' => 'low_risk', 'name' => 'Kondisi risiko rendah', 'configuration' => ['minimum_gpa' => 2.5, 'minimum_ips' => 2.5, 'progress_meets_target' => true, 'progress_target_strategy' => 'most_recent_checkpoint']],
            ['key' => 'period_status', 'name' => 'Status periode', 'configuration' => ['active' => 'AKTIF', 'inactive' => 'MANGKIR', 'official_leave' => 'CUTI_RESMI', 'nonactive' => 'NONAKTIF', 'unrecognized_is_high' => true, 'exclude_leave_from_active_semesters' => true]],
        ];

        foreach ($rules as $rule) {
            AcademicRiskRule::updateOrCreate(['key' => $rule['key']], $rule + ['enabled' => true]);
        }
    }
}
