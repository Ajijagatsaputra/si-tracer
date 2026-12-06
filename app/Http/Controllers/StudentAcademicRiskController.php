<?php

namespace App\Http\Controllers;

use App\Models\Alumni;
use App\Models\StudentRiskAssessment;
use App\Services\AcademicRiskAssessmentService;
use Illuminate\Http\Request;

class StudentAcademicRiskController extends Controller
{
    /**
     * Halaman Evaluasi & Pembinaan Akademik di Portal Mahasiswa.
     */
    public function index(Request $request)
    {
        $alumni = $this->resolveLoggedInStudent($request);
        $assessments = $alumni
            ? StudentRiskAssessment::with(['alumni', 'reviewer'])
                ->where('alumni_id', $alumni->id)
                ->latest('updated_at')
                ->get()
            : collect();

        return view('alumni.academic-risk', compact('alumni', 'assessments'));
    }

    /**
     * Cek Mandiri Transkrip PDF oleh Mahasiswa dari portalnya sendiri.
     */
    public function selfCheck(Request $request, AcademicRiskAssessmentService $service)
    {
        $request->validate([
            'period_key' => ['required', 'string', 'max:100'],
            'file' => ['required', 'file', 'mimes:pdf', 'max:15360'],
        ], [
            'file.mimes' => 'Silakan unggah dokumen Transkrip Sementara / KHS dalam format PDF.',
        ]);

        $alumni = $this->resolveLoggedInStudent($request);
        if (!$alumni) {
            return back()->with('error', 'Profil mahasiswa Anda belum terdaftar. Silakan lengkapi menu Profil terlebih dahulu.');
        }

        $file = $request->file('file');
        $students = $service->parseAndPredictFromPdf($file->getRealPath(), $file->getClientOriginalName());
        if (empty($students)) {
            return back()->with('error', 'Teks transkrip PDF tidak dapat dibaca. Pastikan file PDF tidak terproteksi password.');
        }

        $st = $students[0];
        $sks = max(0, (float) ($st['sks_lulus'] ?? 0));
        $sem = max(1, (int) ($st['semester_aktif'] ?? max(1, ceil($sks / 20))));
        $ipk = max(0.0, min(4.0, (float) ($st['ipk'] ?? 0)));
        $ips = max(0.0, min(4.0, (float) ($st['ips'] ?? $ipk)));
        $rawNim = trim((string) ($st['nim'] ?? ''));

        $input = [
            'source_type' => 'PDF Cek Mandiri',
            'source_file' => $file->getClientOriginalName(),
            'nim_asli' => ($rawNim !== '' && $rawNim !== '0') ? $rawNim : (string) $alumni->nim,
            'semester_aktif' => $sem,
            'leave_semesters_count' => 0,
            'sks_lulus' => $sks,
            'ipk' => $ipk,
            'ips' => $ips,
            'status_periode' => 'AKTIF',
            'mk_wajib_d_e_count' => max(0, (int) ($st['mk_wajib_d_e_count'] ?? 0)),
            'daftar_mk_d_e' => $st['daftar_mk_d_e'] ?? [],
            'total_mk_terbaca' => $st['total_mk_terbaca'] ?? null,
            'skripsi_diprogramkan' => filter_var($st['skripsi_diprogramkan'] ?? ($sks >= 120), FILTER_VALIDATE_BOOLEAN),
            'sisa_sks_non_skripsi' => max(0, 138 - $sks),
        ];

        $ruleRes = $service->assess($input);
        $aiPred = $service->normalizePrediction($st, $ruleRes, $input);
        $ruleRes['ai_prediction'] = $aiPred;

        $periodKey = trim($request->string('period_key')->toString());
        $existing = StudentRiskAssessment::where('alumni_id', $alumni->id)->where('period_key', $periodKey)->first();
        if ($existing && !empty($existing->rule_results['student_acknowledgment'])) {
            $ruleRes['student_acknowledgment'] = $existing->rule_results['student_acknowledgment'];
        }

        StudentRiskAssessment::updateOrCreate(
            ['alumni_id' => $alumni->id, 'period_key' => $periodKey],
            ['period_inputs' => $input, 'risk_level' => $ruleRes['risk_level'], 'rule_results' => $ruleRes]
        );

        return back()->with('success', 'Transkrip Anda berhasil dianalisis dan disimpan pada riwayat evaluasi akademik.');
    }

    /**
     * Konfirmasi Mahasiswa bahwa arahan/catatan Dosen Wali & Prodi telah dibaca dan siap ditindaklanjuti.
     */
    public function acknowledge(Request $request, StudentRiskAssessment $assessment)
    {
        $alumni = $this->resolveLoggedInStudent($request);
        if (!$alumni || (int) $assessment->alumni_id !== (int) $alumni->id) {
            abort(403, 'Anda tidak memiliki akses pada data evaluasi ini.');
        }

        $request->validate([
            'student_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $results = $assessment->rule_results ?? [];
        $results['student_acknowledgment'] = [
            'acknowledged' => true,
            'acknowledged_at' => now()->toDateTimeString(),
            'student_note' => trim((string) $request->input('student_note', 'Siap melaksanakan arahan bimbingan akademik.')),
        ];

        $assessment->update(['rule_results' => $results]);

        return back()->with('success', 'Konfirmasi kesiapan bimbingan berhasil dikirim ke Program Studi / Dosen Wali.');
    }

    /**
     * Cetak lembar evaluasi akademik dari sisi mahasiswa.
     */
    public function printLetter(Request $request, StudentRiskAssessment $assessment)
    {
        $alumni = $this->resolveLoggedInStudent($request);
        if (!$alumni || (int) $assessment->alumni_id !== (int) $alumni->id) {
            abort(403);
        }

        $assessment->load(['alumni.users', 'reviewer']);
        return view('admin.prediksi.academic-risk-print', compact('assessment'));
    }

    private function resolveLoggedInStudent(Request $request): ?Alumni
    {
        $user = $request->user();
        if (!$user) {
            return null;
        }
        return $user->alumni ?? Alumni::where('id_users', $user->id)->first();
    }
}
