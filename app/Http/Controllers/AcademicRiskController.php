<?php

namespace App\Http\Controllers;

use App\Mail\AcademicRiskNotificationMail;
use App\Models\Alumni;
use App\Models\StudentRiskAssessment;
use App\Services\AcademicRiskAssessmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

class AcademicRiskController extends Controller
{
    public function index(Request $request)
    {
        $query = StudentRiskAssessment::with(['alumni.users', 'reviewer'])->latest('updated_at');

        if ($request->filled('period_key')) {
            $query->where('period_key', $request->string('period_key'));
        }
        if ($request->filled('risk_level')) {
            $query->where('risk_level', $request->string('risk_level'));
        }
        if ($request->filled('review_status')) {
            $query->where('review_status', $request->string('review_status'));
        }

        $assessments = (clone $query)->paginate(25)->withQueryString();
        $summary = StudentRiskAssessment::query()
            ->selectRaw("COUNT(*) as total, COALESCE(SUM(risk_level = 'LOW'), 0) as low, COALESCE(SUM(risk_level = 'MEDIUM'), 0) as medium, COALESCE(SUM(risk_level = 'HIGH'), 0) as high")
            ->first();
        $periods = StudentRiskAssessment::query()->distinct()->orderByDesc('period_key')->pluck('period_key');

        return view('admin.prediksi.academic-risk', compact('assessments', 'summary', 'periods'));
    }

    public function import(Request $request, AcademicRiskAssessmentService $service)
    {
        $validator = validator($request->all(), [
            'period_key' => ['required', 'string', 'max:100'],
            'file' => ['required', 'file', 'mimes:pdf,csv,txt,xlsx,xls', 'max:15360'],
        ], [
            'file.mimes' => 'Format file harus berupa PDF (Transkrip Nilai/KHS), CSV, atau Excel (XLSX/XLS).',
            'file.max' => 'Ukuran file maksimal 15 MB.',
        ]);

        if ($validator->fails()) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Data impor tidak valid.', 'errors' => $validator->errors()], 422)
                : back()->withErrors($validator)->withInput();
        }

        $periodKey = trim($request->string('period_key')->toString());
        $file = $request->file('file');
        $ext = strtolower((string) $file->getClientOriginalExtension());

        return $ext === 'pdf'
            ? $this->importPdf($request, $service, $file, $periodKey)
            : $this->importSpreadsheet($request, $service, $file, $periodKey);
    }

    public function review(Request $request, StudentRiskAssessment $assessment)
    {
        $validator = validator($request->all(), [
            'review_status' => ['required', 'in:PENDING,REVIEWED,REFERRED,CLOSED'],
            'reviewer_notes' => ['nullable', 'string', 'max:5000'],
            'contact_wa' => ['nullable', 'string', 'max:30'],
        ]);

        if ($validator->fails()) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Data tinjauan tidak valid.', 'errors' => $validator->errors()], 422)
                : back()->withErrors($validator)->withInput();
        }

        $inputs = $assessment->period_inputs ?? [];
        if ($request->filled('contact_wa')) {
            $phone = trim($request->string('contact_wa')->toString());
            $inputs['contact_wa'] = $phone;
            if ($assessment->alumni && empty($assessment->alumni->no_hp)) {
                $assessment->alumni->update(['no_hp' => $phone]);
            }
        }

        $assessment->update([
            'review_status' => $request->string('review_status')->toString(),
            'reviewer_notes' => $request->input('reviewer_notes'),
            'period_inputs' => $inputs,
            'reviewer_id' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return $request->expectsJson()
            ? response()->json($assessment->load(['alumni', 'reviewer']))
            : back()->with('success', 'Tinjauan & catatan pembinaan mahasiswa berhasil disimpan.');
    }

    /**
     * Kirim notifikasi hasil evaluasi & catatan pembinaan akademik melalui SMTP (.env MAIL_*).
     */
    public function sendEmail(Request $request, StudentRiskAssessment $assessment)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:200'],
            'message_note' => ['nullable', 'string', 'max:5000'],
        ], [
            'email.required' => 'Alamat email tujuan wajib diisi.',
            'email.email' => 'Format alamat email tujuan tidak valid.',
        ]);

        $assessment->load(['alumni.users', 'reviewer']);
        $recipientEmail = trim($validated['email']);
        $subject = trim($validated['subject']);
        $suppliedNote = trim((string) ($validated['message_note'] ?? ''));
        $note = $suppliedNote ?: trim((string) $assessment->reviewer_notes) ?: 'Mohon segera menjadwalkan konsultasi akademik bersama Dosen Pembimbing Akademik (DPA).';

        try {
            Mail::to($recipientEmail)->send(new AcademicRiskNotificationMail(
                $assessment,
                $note,
                $subject,
                url('/evaluasi-akademik')
            ));

            $inputs = $assessment->period_inputs ?? [];
            $inputs['contact_email'] = $recipientEmail;

            $results = $assessment->rule_results ?? [];
            $results['last_email_sent'] = [
                'to' => $recipientEmail,
                'sent_at' => now()->toDateTimeString(),
                'by' => $request->user()->username ?? $request->user()->email,
            ];

            $assessment->update([
                'period_inputs' => $inputs,
                'rule_results' => $results,
                'reviewer_notes' => $suppliedNote !== '' ? $suppliedNote : $assessment->reviewer_notes,
                'reviewer_id' => $request->user()->id,
                'reviewed_at' => $assessment->reviewed_at ?? now(),
            ]);

            return back()->with('success', "Email evaluasi & arahan pembinaan berhasil dikirim ke {$recipientEmail}.");
        } catch (Throwable $e) {
            Log::error('Gagal mengirim email evaluasi akademik: ' . $e->getMessage(), [
                'assessment_id' => $assessment->id,
                'email' => $recipientEmail,
            ]);

            return back()->with('error', "Gagal mengirim email ke {$recipientEmail}: " . $e->getMessage());
        }
    }

    /**
     * Cetak Lembar Evaluasi & Panggilan Pembinaan Akademik resmi ber-kop Universitas Harkat Negeri.
     */
    public function printLetter(StudentRiskAssessment $assessment)
    {
        $assessment->load(['alumni.users', 'reviewer']);
        return view('admin.prediksi.academic-risk-print', compact('assessment'));
    }

    public function destroy(StudentRiskAssessment $assessment)
    {
        $assessment->delete();
        return back()->with('success', 'Data penilaian risiko akademik berhasil dihapus.');
    }

    private function importPdf(Request $request, AcademicRiskAssessmentService $service, $file, string $periodKey)
    {
        $students = $service->parseAndPredictFromPdf($file->getRealPath(), $file->getClientOriginalName());
        if (empty($students)) {
            $msg = 'Teks transkrip PDF tidak dapat dibaca. Pastikan dokumen tidak terproteksi password atau rusak.';
            return $request->expectsJson() ? response()->json(['message' => $msg], 422) : back()->with('error', $msg);
        }

        $processed = 0;
        $results = [];

        foreach ($students as $st) {
            $rawNim = trim((string) ($st['nim'] ?? ''));
            $nama = trim((string) ($st['nama_lengkap'] ?? 'Mahasiswa Transkrip'));
            $alumni = $this->resolveOrCreateStudent($rawNim, $nama, $st);

            $sks = max(0, (float) ($st['sks_lulus'] ?? 0));
            $sem = max(1, (int) ($st['semester_aktif'] ?? max(1, ceil($sks / 20))));
            $ipk = max(0.0, min(4.0, (float) ($st['ipk'] ?? 0)));
            $ips = max(0.0, min(4.0, (float) ($st['ips'] ?? $ipk)));

            $input = [
                'source_type' => 'PDF Transkrip',
                'source_file' => $file->getClientOriginalName(),
                'nim_asli' => ($rawNim !== '' && $rawNim !== '0') ? $rawNim : (string) $alumni->nim,
                'semester_aktif' => $sem,
                'leave_semesters_count' => max(0, (int) ($st['leave_semesters_count'] ?? 0)),
                'sks_lulus' => $sks,
                'ipk' => $ipk,
                'ips' => $ips,
                'status_periode' => strtoupper(trim((string) ($st['status_periode'] ?? 'AKTIF'))),
                'mk_wajib_d_e_count' => max(0, (int) ($st['mk_wajib_d_e_count'] ?? 0)),
                'daftar_mk_d_e' => $st['daftar_mk_d_e'] ?? [],
                'total_mk_terbaca' => $st['total_mk_terbaca'] ?? null,
                'skripsi_diprogramkan' => filter_var($st['skripsi_diprogramkan'] ?? ($sks >= 120), FILTER_VALIDATE_BOOLEAN),
                'sisa_sks_non_skripsi' => isset($st['sisa_sks_non_skripsi']) ? max(0, (float) $st['sisa_sks_non_skripsi']) : max(0, 138 - $sks),
            ];

            $ruleRes = $service->assess($input);
            $aiPred = $service->normalizePrediction($st, $ruleRes, $input);

            $finalRisk = $ruleRes['risk_level'];
            if ($aiPred['do_probability'] >= 65 && $finalRisk !== 'HIGH') {
                $finalRisk = 'HIGH';
            } elseif ($aiPred['do_probability'] >= 35 && $finalRisk === 'LOW') {
                $finalRisk = 'MEDIUM';
            }
            $ruleRes['risk_level'] = $finalRisk;
            $ruleRes['ai_prediction'] = $aiPred;

            $this->persistAssessment($alumni->id, $periodKey, $input, $finalRisk, $ruleRes);
            $results[] = ['nim' => $input['nim_asli'], 'nama' => $alumni->nama_lengkap, 'risk_level' => $finalRisk, 'ai_prediction' => $aiPred];
            $processed++;
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => "Transkrip PDF berhasil dianalisis ({$processed} mahasiswa dinilai).", 'processed' => $processed, 'assessments' => $results]);
        }

        return redirect()
            ->route('admin.prediksi.academic-risk.index', ['period_key' => $periodKey])
            ->with('success', "Berhasil mengekstrak transkrip nilai PDF & memprediksi kemungkinan DO ({$processed} mahasiswa dinilai).");
    }

    private function importSpreadsheet(Request $request, AcademicRiskAssessmentService $service, $file, string $periodKey)
    {
        try {
            $rows = IOFactory::load($file->getRealPath())->getActiveSheet()->toArray(null, true, true, false);
        } catch (Throwable $e) {
            $msg = 'File CSV/XLSX tidak dapat dibaca: ' . $e->getMessage();
            return $request->expectsJson() ? response()->json(['message' => $msg], 422) : back()->with('error', $msg);
        }

        if (count($rows) < 2) {
            $msg = 'File CSV/Excel harus memiliki header dan minimal 1 baris data mahasiswa.';
            return $request->expectsJson() ? response()->json(['message' => $msg], 422) : back()->with('error', $msg);
        }

        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), array_shift($rows));
        $required = ['nim', 'semester_aktif', 'leave_semesters_count', 'sks_lulus', 'ipk', 'ips', 'status_periode'];
        $missing = array_values(array_diff($required, $headers));
        if ($missing) {
            $msg = 'Kolom wajib tidak lengkap. Kurang: ' . implode(', ', $missing);
            return $request->expectsJson() ? response()->json(['message' => $msg, 'missing_columns' => $missing], 422) : back()->with('error', $msg);
        }

        $batch = [];
        $errors = [];

        foreach ($rows as $idx => $values) {
            if (count(array_filter($values, fn ($v) => $v !== null && trim((string) $v) !== '')) === 0) {
                continue;
            }
            $row = array_combine($headers, array_pad(array_slice($values, 0, count($headers)), count($headers), null));
            $line = $idx + 2;

            $v = validator($row, [
                'nim' => ['required'], 'semester_aktif' => ['required', 'integer', 'min:1'],
                'leave_semesters_count' => ['required', 'integer', 'min:0'], 'sks_lulus' => ['required', 'numeric', 'min:0'],
                'ipk' => ['required', 'numeric', 'between:0,4'], 'ips' => ['required', 'numeric', 'between:0,4'],
                'status_periode' => ['required', 'string', 'max:100'],
            ]);
            if ($v->fails()) {
                $errors[] = "Baris {$line}: " . implode(', ', $v->errors()->all());
                continue;
            }

            $rawNim = trim((string) $row['nim']);
            $nama = trim((string) ($row['nama'] ?? $row['nama_lengkap'] ?? ''));
            $alumni = $this->resolveOrCreateStudent($rawNim, $nama ?: ('Mahasiswa ' . $rawNim), $row);

            $input = array_intersect_key($row, array_flip([
                'semester_aktif', 'leave_semesters_count', 'sks_lulus', 'ipk', 'ips',
                'status_periode', 'semester_cuti', 'ips_sebelumnya', 'mk_wajib_d_e_count',
                'skripsi_diprogramkan', 'sisa_sks_non_skripsi', 'consecutive_inactive_semesters',
            ]));
            $input['skripsi_diprogramkan'] = filter_var($input['skripsi_diprogramkan'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $input['source_type'] = 'CSV / Excel';
            $input['source_file'] = $file->getClientOriginalName();
            $input['nim_asli'] = $rawNim;

            $batch[$line] = ['alumni' => $alumni, 'nim' => $rawNim, 'nama' => $alumni->nama_lengkap, 'input' => $input, 'assessment' => $service->assess($input)];
        }

        if (empty($batch)) {
            $errMsg = 'Tidak ada baris valid yang dapat diproses. ' . implode(' | ', array_slice($errors, 0, 3));
            return $request->expectsJson() ? response()->json(['message' => $errMsg], 422) : back()->with('error', $errMsg);
        }

        $aiMap = $service->enrichBatch($batch);
        $success = 0;

        foreach ($batch as $line => $item) {
            $res = $item['assessment'];
            $res['ai_prediction'] = $aiMap[$line] ?? $service->normalizePrediction(null, $res, $item['input']);
            $this->persistAssessment($item['alumni']->id, $periodKey, $item['input'], $res['risk_level'], $res);
            $success++;
        }

        $msg = "Impor & prediksi selesai: {$success} mahasiswa dianalisis untuk periode {$periodKey}." . ($errors ? ' (' . count($errors) . ' baris dilewati).' : '');
        return $request->expectsJson()
            ? response()->json(['message' => $msg, 'processed' => $success, 'error_count' => count($errors)])
            : redirect()->route('admin.prediksi.academic-risk.index', ['period_key' => $periodKey])->with('success', $msg);
    }

    private function persistAssessment(int $alumniId, string $periodKey, array $input, string $riskLevel, array $ruleResults): void
    {
        DB::transaction(function () use ($alumniId, $periodKey, $input, $riskLevel, $ruleResults) {
            $existing = StudentRiskAssessment::where('alumni_id', $alumniId)->where('period_key', $periodKey)->first();
            if ($existing) {
                if (!empty($existing->period_inputs['contact_wa']) && empty($input['contact_wa'])) {
                    $input['contact_wa'] = $existing->period_inputs['contact_wa'];
                }
                if (!empty($existing->rule_results['student_acknowledgment'])) {
                    $ruleResults['student_acknowledgment'] = $existing->rule_results['student_acknowledgment'];
                }
            }
            StudentRiskAssessment::updateOrCreate(
                ['alumni_id' => $alumniId, 'period_key' => $periodKey],
                ['period_inputs' => $input, 'risk_level' => $riskLevel, 'rule_results' => $ruleResults]
            );
        });
    }

    public function resolveOrCreateStudent(string $rawNim, string $nama, array $meta = []): Alumni
    {
        $digits = preg_replace('/\D+/', '', $rawNim);
        if ($digits === '' || $digits === '0') {
            $digits = (string) (24000000 + (abs(crc32(strtolower($nama ?: uniqid()))) % 899999));
        }
        $numericNim = (int) substr($digits, 0, 9);

        $existing = Alumni::where('nim', $numericNim)->first();
        if (!$existing && $nama !== '' && $nama !== 'Mahasiswa Transkrip') {
            $byName = Alumni::whereRaw('UPPER(nama_lengkap) = ?', [strtoupper($nama)])
                ->where('status_mahasiswa', 'Aktif')
                ->where('nim', '>=', 24000000)
                ->first();
            if ($byName) {
                $byName->update(['nim' => $numericNim]);
                $existing = $byName;
            }
        }
        if ($existing) {
            return $existing;
        }

        $yr = (string) ($meta['tahun_masuk'] ?? '');
        if (!preg_match('/^\d{4}$/', $yr)) {
            $p = substr((string) $numericNim, 0, 2);
            $yr = in_array($p, ['18', '19', '20', '21', '22', '23', '24', '25', '26'], true) ? '20' . $p : (string) now()->year;
        }

        return Alumni::create([
            'id_users' => null, 'nim' => $numericNim, 'nama_lengkap' => strtoupper($nama ?: ('MAHASISWA ' . $numericNim)),
            'prodi' => (string) ($meta['prodi'] ?? 'D IV Teknik Informatika'), 'kelas' => 'Reguler', 'jalur' => 'Reguler',
            'tahun_masuk' => $yr, 'tahun_lulus' => null, 'status_mahasiswa' => 'Aktif',
        ]);
    }
}
