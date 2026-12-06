<?php

namespace App\Services;

use App\Models\HistoryPrediksi;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\StudentRiskAssessment;
use App\Models\TracerPengguna;
use App\Models\TracerStudy;
use Illuminate\Support\Facades\DB;

/**
 * Mengumpulkan seluruh ringkasan data untuk Dashboard Admin
 * (Tracer Study, Evaluasi Atasan, Peringatan Dini Akademik, Prediksi AI, Bursa Kerja).
 */
class AdminDashboardService
{
    public function tracerSummary(int $countAlumni): array
    {
        $totalTracer = TracerStudy::count();

        return [
            'total' => $totalTracer,
            'completion_rate' => $countAlumni > 0 ? round(($totalTracer / $countAlumni) * 100, 1) : 0,
            'recent' => TracerStudy::latest('updated_at')
                ->take(5)
                ->get(['id', 'alumni_id', 'nama', 'nim', 'status_pekerjaan', 'updated_at']),
        ];
    }

    public function supervisorSummary(): array
    {
        $total = TracerPengguna::count();
        $completed = TracerPengguna::where('status_pengisian', 'completed')->count();

        return [
            'total' => $total,
            'completed' => $completed,
            'pending' => $total - $completed,
            'rate' => $total > 0 ? round(($completed / $total) * 100, 1) : 0,
        ];
    }

    public function academicRiskSummary(): array
    {
        $byLevel = StudentRiskAssessment::select('risk_level', DB::raw('COUNT(*) as total'))
            ->groupBy('risk_level')
            ->pluck('total', 'risk_level');

        return [
            'total' => (int) $byLevel->sum(),
            'high' => (int) ($byLevel['HIGH'] ?? 0),
            'medium' => (int) ($byLevel['MEDIUM'] ?? 0),
            'low' => (int) ($byLevel['LOW'] ?? 0),
            'pending_review' => StudentRiskAssessment::where('review_status', 'PENDING')->count(),
            'referred' => StudentRiskAssessment::where('review_status', 'REFERRED')->count(),
            'attention' => StudentRiskAssessment::with('alumni:id,nama_lengkap,nim')
                ->where(fn ($q) => $q->whereIn('risk_level', ['HIGH', 'MEDIUM'])
                    ->orWhereIn('review_status', ['PENDING', 'REFERRED']))
                ->orderByRaw("FIELD(risk_level, 'HIGH', 'MEDIUM', 'LOW')")
                ->latest('updated_at')
                ->take(5)
                ->get(),
        ];
    }

    public function careerSummary(): array
    {
        return [
            'active_loker' => JobVacancy::whereIn('status', ['approved', 'active'])->count(),
            'pending_loker' => JobVacancy::where('status', 'pending')->count(),
            'applications' => JobApplication::count(),
            'new_applications' => JobApplication::where('status', 'applied')->count(),
            'predictions' => HistoryPrediksi::count(),
        ];
    }
}
