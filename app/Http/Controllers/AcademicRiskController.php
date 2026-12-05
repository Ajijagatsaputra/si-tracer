<?php

namespace App\Http\Controllers;

use App\Models\Alumni;
use App\Models\StudentRiskAssessment;
use App\Services\AcademicRiskAssessmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

class AcademicRiskController extends Controller
{
    public function index(Request $request)
    {
        $query = StudentRiskAssessment::with(['alumni', 'reviewer'])->latest('updated_at');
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
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Data impor tidak valid.', 'errors' => $validator->errors()], 422);
            }
            return back()->withErrors($validator)->withInput();
        }

        $periodKey = trim($request->string('period_key')->toString());
        $uploadedFile = $request->file('file');
        $extension = strtolower((string) $uploadedFile->getClientOriginalExtension());

        if ($extension === 'pdf') {
            return $this->handlePdfImport($request, $service, $uploadedFile, $periodKey);
        }

        return $this->handleSpreadsheetImport($request, $service, $uploadedFile, $periodKey);
    }

    /**
     * Impor & Prediksi Risiko DO dari PDF Transkrip Nilai / KHS menggunakan DeepSeek AI
     */
    private function handlePdfImport(Request $request, AcademicRiskAssessmentService $service, $uploadedFile, string $periodKey)
    {
        $realPath = $uploadedFile->getRealPath();
        $originalName = $uploadedFile->getClientOriginalName();

        $pdfText = $service->extractTextFromPdf($realPath);
        if ($pdfText === '') {
            $msg = 'Teks pada file PDF tidak dapat dibaca. Pastikan file Transkrip Nilai / KHS tidak terproteksi password atau rusak.';
            return $request->expectsJson()
                ? response()->json(['message' => $msg], 422)
                : back()->with('error', $msg)->withInput();
        }

        $extracted = $service->extractAndAnalyzePdfTranscript($pdfText, $originalName);
        $students = $extracted['students'] ?? [];
        $modelUsed = $extracted['model_used'] ?? config('services.deepseek.model', 'DeepSeek AI');

        if (empty($students)) {
            $msg = 'Data nilai akademik tidak ditemukan di dalam dokumen PDF.';
            return $request->expectsJson()
                ? response()->json(['message' => $msg], 422)
                : back()->with('error', $msg)->withInput();
        }

        $processed = 0;
        $results = [];

        foreach ($students as $studentData) {
            $rawNim = trim((string) ($studentData['nim'] ?? ''));
            $nama = trim((string) ($studentData['nama_lengkap'] ?? 'Mahasiswa Transkrip'));
            $alumni = $this->resolveOrCreateStudentRecord($rawNim, $nama, $studentData);

            $sksLulus = max(0, (float) ($studentData['sks_lulus'] ?? 0));
            $semesterAktif = max(1, (int) ($studentData['semester_aktif'] ?? max(1, ceil($sksLulus / 20))));
            $ipk = max(0.0, min(4.0, (float) ($studentData['ipk'] ?? 0)));
            $ips = max(0.0, min(4.0, (float) ($studentData['ips'] ?? $ipk)));
            $deCount = max(0, (int) ($studentData['mk_wajib_d_e_count'] ?? 0));
            $sisaSksNonSkripsi = isset($studentData['sisa_sks_non_skripsi'])
                ? max(0, (float) $studentData['sisa_sks_non_skripsi'])
                : max(0, 138 - $sksLulus);

            $input = [
                'source_type' => 'PDF Transkrip',
                'source_file' => $originalName,
                'nim_asli' => $rawNim !== '' && $rawNim !== '0' ? $rawNim : (string) $alumni->nim,
                'semester_aktif' => $semesterAktif,
                'leave_semesters_count' => max(0, (int) ($studentData['leave_semesters_count'] ?? 0)),
                'sks_lulus' => $sksLulus,
                'ipk' => $ipk,
                'ips' => $ips,
                'status_periode' => strtoupper(trim((string) ($studentData['status_periode'] ?? 'AKTIF'))),
                'mk_wajib_d_e_count' => $deCount,
                'skripsi_diprogramkan' => filter_var($studentData['skripsi_diprogramkan'] ?? ($sksLulus >= 120), FILTER_VALIDATE_BOOLEAN),
                'sisa_sks_non_skripsi' => $sisaSksNonSkripsi,
            ];

            $ruleAssessment = $service->assess($input);
            $aiPrediction = $service->normalizeAiPrediction($studentData, $ruleAssessment, $input, $modelUsed);

            // Selaraskan risk_level jika DeepSeek mendeteksi potensi DO tinggi dari transkrip
            $finalRiskLevel = $ruleAssessment['risk_level'];
            if ($aiPrediction['do_probability'] >= 65 && $finalRiskLevel !== 'HIGH') {
                $finalRiskLevel = 'HIGH';
            } elseif ($aiPrediction['do_probability'] >= 35 && $finalRiskLevel === 'LOW') {
                $finalRiskLevel = 'MEDIUM';
            }
            $ruleAssessment['risk_level'] = $finalRiskLevel;
            $ruleAssessment['ai_prediction'] = $aiPrediction;

            DB::transaction(function () use ($alumni, $periodKey, $input, $finalRiskLevel, $ruleAssessment) {
                StudentRiskAssessment::updateOrCreate(
                    ['alumni_id' => $alumni->id, 'period_key' => $periodKey],
                    [
                        'period_inputs' => $input,
                        'risk_level' => $finalRiskLevel,
                        'rule_results' => $ruleAssessment,
                    ]
                );
            });

            $results[] = [
                'nim' => $alumni->nim,
                'nama' => $alumni->nama_lengkap,
                'risk_level' => $finalRiskLevel,
                'ai_prediction' => $aiPrediction,
            ];
            $processed++;
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Transkrip PDF berhasil dianalisis ({$processed} mahasiswa dinilai).",
                'period_key' => $periodKey,
                'processed' => $processed,
                'assessments' => $results,
            ]);
        }

        return redirect()
            ->route('admin.prediksi.academic-risk.index', ['period_key' => $periodKey])
            ->with('success', "Berhasil mengekstrak transkrip nilai PDF & memprediksi kemungkinan DO ({$processed} mahasiswa dinilai).");
    }

    /**
     * Impor & Prediksi Risiko DO dari CSV / Excel menggunakan Rule Engine + DeepSeek AI
     */
    private function handleSpreadsheetImport(Request $request, AcademicRiskAssessmentService $service, $uploadedFile, string $periodKey)
    {
        try {
            $sheet = IOFactory::load($uploadedFile->getRealPath())->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, false);
        } catch (Throwable $e) {
            $msg = 'File CSV/XLSX tidak dapat dibaca: ' . $e->getMessage();
            return $request->expectsJson() ? response()->json(['message' => $msg], 422) : back()->with('error', $msg);
        }

        if (count($rows) < 2) {
            $msg = 'File CSV/Excel harus memiliki baris header dan minimal 1 baris data mahasiswa.';
            return $request->expectsJson() ? response()->json(['message' => $msg], 422) : back()->with('error', $msg);
        }

        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), array_shift($rows));
        $required = ['nim', 'semester_aktif', 'leave_semesters_count', 'sks_lulus', 'ipk', 'ips', 'status_periode'];
        $missing = array_values(array_diff($required, $headers));
        if ($missing) {
            $msg = 'Kolom wajib tidak lengkap. Kolom yang kurang: ' . implode(', ', $missing);
            return $request->expectsJson()
                ? response()->json(['message' => $msg, 'missing_columns' => $missing], 422)
                : back()->with('error', $msg);
        }

        $preparedBatch = [];
        $errors = [];

        foreach ($rows as $index => $values) {
            if (count(array_filter($values, fn ($v) => $v !== null && trim((string) $v) !== '')) === 0) {
                continue;
            }
            $row = array_combine($headers, array_pad(array_slice($values, 0, count($headers)), count($headers), null));
            $line = $index + 2;

            $validator = validator($row, [
                'nim' => ['required'],
                'semester_aktif' => ['required', 'integer', 'min:1'],
                'leave_semesters_count' => ['required', 'integer', 'min:0'],
                'sks_lulus' => ['required', 'numeric', 'min:0'],
                'ipk' => ['required', 'numeric', 'between:0,4'],
                'ips' => ['required', 'numeric', 'between:0,4'],
                'ips_sebelumnya' => ['nullable', 'numeric', 'between:0,4'],
                'semester_cuti' => ['nullable', 'integer', 'min:0'],
                'consecutive_inactive_semesters' => ['nullable', 'integer', 'min:0'],
                'skripsi_diprogramkan' => ['nullable'],
                'status_periode' => ['required', 'string', 'max:100'],
                'mk_wajib_d_e_count' => ['nullable', 'integer', 'min:0'],
                'sisa_sks_non_skripsi' => ['nullable', 'numeric', 'min:0'],
            ]);

            if ($validator->fails()) {
                $errors[] = "Baris {$line} (NIM " . ($row['nim'] ?? '-') . '): ' . implode(', ', $validator->errors()->all());
                continue;
            }

            $rawNim = trim((string) $row['nim']);
            $nama = trim((string) ($row['nama'] ?? $row['nama_lengkap'] ?? ''));
            $alumni = $this->resolveOrCreateStudentRecord($rawNim, $nama ?: ('Mahasiswa ' . $rawNim), $row);

            $input = array_intersect_key($row, array_flip([
                'semester_aktif', 'leave_semesters_count', 'sks_lulus', 'ipk', 'ips',
                'status_periode', 'semester_cuti', 'ips_sebelumnya', 'mk_wajib_d_e_count',
                'skripsi_diprogramkan', 'sisa_sks_non_skripsi', 'consecutive_inactive_semesters',
            ]));
            $input['skripsi_diprogramkan'] = filter_var($input['skripsi_diprogramkan'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $input['source_type'] = 'CSV / Excel';
            $input['source_file'] = $uploadedFile->getClientOriginalName();
            $input['nim_asli'] = $rawNim;

            $ruleAssessment = $service->assess($input);

            $preparedBatch[$line] = [
                'alumni' => $alumni,
                'nim' => $rawNim,
                'nama' => $alumni->nama_lengkap,
                'input' => $input,
                'assessment' => $ruleAssessment,
            ];
        }

        if (empty($preparedBatch)) {
            $errMsg = 'Tidak ada baris valid yang dapat diproses. ' . implode(' | ', array_slice($errors, 0, 3));
            return $request->expectsJson()
                ? response()->json(['message' => $errMsg, 'errors' => $errors], 422)
                : back()->with('error', $errMsg);
        }

        // Prediksi kemungkinan DO untuk seluruh baris sekaligus menggunakan DeepSeek AI
        $aiPredictions = $service->enrichAssessmentsWithDeepSeek($preparedBatch);

        $success = 0;
        $results = [];

        foreach ($preparedBatch as $line => $item) {
            $alumni = $item['alumni'];
            $input = $item['input'];
            $assessment = $item['assessment'];
            $aiPred = $aiPredictions[$line] ?? $service->normalizeAiPrediction(null, $assessment, $input, 'Rule Engine');

            $assessment['ai_prediction'] = $aiPred;

            DB::transaction(function () use ($alumni, $periodKey, $input, $assessment) {
                StudentRiskAssessment::updateOrCreate(
                    ['alumni_id' => $alumni->id, 'period_key' => $periodKey],
                    [
                        'period_inputs' => $input,
                        'risk_level' => $assessment['risk_level'],
                        'rule_results' => $assessment,
                    ]
                );
            });

            $results[] = [
                'nim' => $item['nim'],
                'nama' => $alumni->nama_lengkap,
                'risk_level' => $assessment['risk_level'],
                'ai_prediction' => $aiPred,
            ];
            $success++;
        }

        $summaryMsg = "Impor & prediksi AI selesai: {$success} mahasiswa berhasil dianalisis untuk periode {$periodKey}."
            . (count($errors) > 0 ? ' (' . count($errors) . ' baris dilewati).' : '');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $summaryMsg,
                'period_key' => $periodKey,
                'processed' => $success,
                'error_count' => count($errors),
                'errors' => $errors,
                'assessments' => $results,
            ]);
        }

        return redirect()
            ->route('admin.prediksi.academic-risk.index', ['period_key' => $periodKey])
            ->with('success', $summaryMsg);
    }

    public function review(Request $request, StudentRiskAssessment $assessment)
    {
        $validator = validator($request->all(), [
            'review_status' => ['required', 'in:PENDING,REVIEWED,REFERRED,CLOSED'],
            'reviewer_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Data tinjauan tidak valid.', 'errors' => $validator->errors()], 422);
            }
            return back()->withErrors($validator)->withInput();
        }

        $assessment->update($validator->validated() + [
            'reviewer_id' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json($assessment->load(['alumni', 'reviewer']));
        }
        return back()->with('success', 'Tinjauan tindak lanjut mahasiswa berhasil disimpan.');
    }

    public function destroy(StudentRiskAssessment $assessment)
    {
        $assessment->delete();
        return back()->with('success', 'Data penilaian risiko akademik berhasil dihapus.');
    }

    /**
     * Temukan data mahasiswa berdasarkan NIM, atau buat entri mahasiswa aktif baru secara otomatis
     * agar impor Transkrip PDF / CSV mahasiswa aktif tidak gagal ketika NIM belum terdaftar di tabel alumni.
     */
    private function resolveOrCreateStudentRecord(string $rawNim, string $nama, array $meta = []): Alumni
    {
        $digits = preg_replace('/\D+/', '', $rawNim);
        if ($digits === '' || $digits === '0') {
            $digits = (string) (24000000 + (abs(crc32(strtolower($nama ?: uniqid()))) % 899999));
        }
        // Pastikan muat pada kolom INT MySQL (maks 2147483647)
        if (strlen($digits) > 9) {
            $digits = substr($digits, 0, 9);
        }
        $numericNim = (int) $digits;

        $existing = Alumni::where('nim', $numericNim)->first();
        // Jika belum ketemu berdasarkan NIM baru (mis. sebelumnya tercatat dengan NIM hash sementara), cocokkan berdasarkan nama lengkap mahasiswa aktif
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
            if ($nama !== '' && $nama !== 'Mahasiswa Transkrip' && str_starts_with($existing->nama_lengkap, 'Mahasiswa ')) {
                $existing->update(['nama_lengkap' => strtoupper($nama)]);
            }
            return $existing;
        }

        $tahunMasuk = (string) ($meta['tahun_masuk'] ?? '');
        if (!preg_match('/^\d{4}$/', $tahunMasuk)) {
            $prefix = substr((string) $numericNim, 0, 2);
            $tahunMasuk = in_array($prefix, ['18', '19', '20', '21', '22', '23', '24', '25', '26'], true)
                ? '20' . $prefix
                : (string) now()->year;
        }

        return Alumni::create([
            'id_users' => null,
            'nim' => $numericNim,
            'nama_lengkap' => strtoupper($nama ?: ('MAHASISWA ' . $numericNim)),
            'prodi' => (string) ($meta['prodi'] ?? 'D IV Teknik Informatika'),
            'alamat' => null,
            'no_hp' => null,
            'kelas' => (string) ($meta['kelas'] ?? 'Reguler'),
            'jalur' => (string) ($meta['jalur'] ?? 'Reguler'),
            'tahun_masuk' => $tahunMasuk,
            'tahun_lulus' => null,
            'status_mahasiswa' => 'Aktif',
        ]);
    }
}
