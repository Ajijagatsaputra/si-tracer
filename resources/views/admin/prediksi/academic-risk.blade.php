@extends('layouts.admin')

@section('styles')
<style>
    .risk-advisory-banner {
        background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
        border: 1px solid #fde68a;
        border-left: 4px solid #f59e0b;
        border-radius: 12px;
        padding: 13px 18px;
        color: #92400e;
        font-size: 0.83rem;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .risk-stat-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 18px 20px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
        height: 100%;
    }

    .risk-stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
    }

    .risk-stat-card.st-all::before { background: #2563eb; }
    .risk-stat-card.st-low::before { background: #10b981; }
    .risk-stat-card.st-med::before { background: #f59e0b; }
    .risk-stat-card.st-high::before { background: #ef4444; }

    .risk-stat-icon {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.88rem;
    }

    .risk-stat-icon.ic-blue { background: #eff6ff; color: #2563eb; }
    .risk-stat-icon.ic-green { background: #dcfce7; color: #15803d; }
    .risk-stat-icon.ic-amber { background: #fef3c7; color: #b45309; }
    .risk-stat-icon.ic-red { background: #fee2e2; color: #dc2626; }

    /* Soft Pill Badges (Kompatibel penuh tanpa bergantung bg-opacity) */
    .risk-soft-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 700;
        line-height: 1.2;
    }

    .risk-soft-pill.pill-slate {
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #cbd5e1;
    }

    .risk-soft-pill.pill-pdf {
        background: #fef2f2;
        color: #dc2626;
        border: 1px solid #fecaca;
    }

    .risk-soft-pill.pill-csv {
        background: #ecfdf5;
        color: #059669;
        border: 1px solid #a7f3d0;
    }

    .risk-soft-pill.pill-blue {
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
    }

    .risk-soft-pill.pill-amber {
        background: #fffbeb;
        color: #b45309;
        border: 1px solid #fde68a;
    }

    .risk-upload-zone {
        border: 1.5px dashed #cbd5e1;
        border-radius: 12px;
        background: #f8fafc;
        padding: 16px 18px;
        transition: all 0.2s ease;
    }

    .risk-upload-zone:hover {
        border-color: #2563eb;
        background: #eff6ff;
    }

    .risk-format-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        height: 100%;
    }

    .risk-student-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 20px 22px;
        margin-bottom: 16px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
        transition: border-color 0.2s ease;
    }

    .risk-student-card.level-HIGH { border-left: 4px solid #ef4444; }
    .risk-student-card.level-MEDIUM { border-left: 4px solid #f59e0b; }
    .risk-student-card.level-LOW { border-left: 4px solid #10b981; }

    .do-verdict-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 13px;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 800;
        letter-spacing: 0.03em;
        text-transform: uppercase;
    }

    .do-verdict-badge.verdict-high {
        background: #fee2e2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }

    .do-verdict-badge.verdict-medium {
        background: #fef3c7;
        color: #b45309;
        border: 1px solid #fde68a;
    }

    .do-verdict-badge.verdict-low {
        background: #dcfce7;
        color: #15803d;
        border: 1px solid #bbf7d0;
    }

    .risk-metric-chip {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 8px 12px;
        min-width: 110px;
    }

    .risk-metric-chip .lbl {
        font-size: 0.67rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        font-weight: 700;
    }

    .risk-metric-chip .val {
        font-size: 0.92rem;
        font-weight: 800;
        color: #0f172a;
    }

    .analysis-insight-box {
        background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%);
        border: 1px solid #dbeafe;
        border-radius: 12px;
        padding: 15px 18px;
        margin-top: 14px;
    }

    /* Fullscreen Loading Overlay */
    .ai-loading-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.65);
        backdrop-filter: blur(4px);
        z-index: 2050;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 1rem;
    }

    .ai-loading-backdrop.show {
        display: flex;
    }

    .ai-loading-card {
        background: #ffffff;
        border-radius: 18px;
        padding: 28px 32px;
        max-width: 430px;
        width: 100%;
        text-align: center;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
    }

    #page-container.dark-mode .risk-stat-card,
    #page-container.dark-mode .risk-student-card,
    #page-container.dark-mode .risk-format-box {
        background: #1e293b !important;
        border-color: rgba(255, 255, 255, 0.08) !important;
    }

    #page-container.dark-mode .risk-metric-chip,
    #page-container.dark-mode .analysis-insight-box {
        background: #0f172a !important;
        border-color: rgba(255, 255, 255, 0.1) !important;
    }

    #page-container.dark-mode .risk-metric-chip .val {
        color: #f8fafc !important;
    }
</style>
@endsection

@section('content')
<div class="akila-page-wrap">
    <!-- Breadcrumb -->
    <div class="akila-breadcrumb">
        <a href="{{ route('admin.dashboard') }}"><i class="fa fa-home me-1"></i> Home</a>
        <span class="sep">&rsaquo;</span>
        <span>Fitur AI</span>
        <span class="sep">&rsaquo;</span>
        <span class="active">Peringatan Dini Akademik &amp; Prediksi DO</span>
    </div>

    <!-- Flash Alerts -->
    @if (session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 d-flex align-items-center justify-content-between mb-3">
            <div class="d-flex align-items-center gap-2">
                <i class="fa fa-check-circle fs-5"></i>
                <span class="small fw-semibold">
                    {{ is_array(session('success')) ? (session('success.message') ?? 'Impor penilaian berhasil.') : session('success') }}
                </span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('error') || $errors->any())
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-3">
            <div class="d-flex align-items-start gap-2">
                <i class="fa fa-exclamation-circle mt-1"></i>
                <div class="small">
                    @if (session('error'))
                        <div class="fw-semibold">
                            {{ is_array(session('error')) ? (session('error.message') ?? 'Terjadi kesalahan saat memproses file.') : session('error') }}
                        </div>
                    @endif
                    @foreach ($errors->all() as $err)
                        <div>{{ $err }}</div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <!-- Advisory Banner -->
    <div class="risk-advisory-banner mb-4">
        <i class="fa fa-exclamation-triangle fs-5 text-warning flex-shrink-0"></i>
        <div>
            <strong>Informasi Advisory Akademik:</strong> Hasil deteksi dan analisis prediksi kemungkinan <em>Drop Out (DO)</em> ini merupakan bahan pertimbangan awal bagi Dosen Wali (DPA) &amp; Kaprodi, bukan keputusan DO otomatis.
        </div>
    </div>

    <!-- 4 Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="risk-stat-card st-all">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold">Total Mahasiswa Dinilai</span>
                    <span class="risk-stat-icon ic-blue"><i class="fa fa-users"></i></span>
                </div>
                <div class="fs-2 fw-bold text-dark">{{ $summary->total ?? 0 }}</div>
                <div class="text-muted" style="font-size: 0.74rem;">Seluruh periode evaluasi</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="risk-stat-card st-low">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold">Aman / Tidak DO</span>
                    <span class="risk-stat-icon ic-green"><i class="fa fa-shield-alt"></i></span>
                </div>
                <div class="fs-2 fw-bold text-success">{{ $summary->low ?? 0 }}</div>
                <div class="text-muted" style="font-size: 0.74rem;">Risiko Rendah (LOW)</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="risk-stat-card st-med">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold">Rawan / Waspada DO</span>
                    <span class="risk-stat-icon ic-amber"><i class="fa fa-exclamation-circle"></i></span>
                </div>
                <div class="fs-2 fw-bold text-warning">{{ $summary->medium ?? 0 }}</div>
                <div class="text-muted" style="font-size: 0.74rem;">Risiko Sedang (MEDIUM)</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="risk-stat-card st-high">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold">Berpotensi Tinggi DO</span>
                    <span class="risk-stat-icon ic-red"><i class="fa fa-exclamation-triangle"></i></span>
                </div>
                <div class="fs-2 fw-bold text-danger">{{ $summary->high ?? 0 }}</div>
                <div class="text-muted" style="font-size: 0.74rem;">Risiko Tinggi (HIGH)</div>
            </div>
        </div>
    </div>

    <!-- Upload & AI Prediction Card -->
    <div class="akila-list-card mb-4">
        <div class="akila-card-header mb-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <h1 class="akila-title mb-0">Impor Nilai / Transkrip &amp; Prediksi DO</h1>
                    <span class="risk-soft-pill pill-blue">
                        <i class="fa fa-brain"></i> Deteksi Dini Otomatis
                    </span>
                </div>
                <p class="akila-subtitle mb-0">
                    Unggah <strong>PDF Transkrip Nilai / KHS</strong> atau file rekap <strong>CSV / Excel</strong> untuk memprediksi apakah mahasiswa berpotensi mengalami <em>Drop Out (DO)</em> atau tidak.
                </p>
            </div>
            <div class="akila-header-actions">
                <button type="button" class="btn-akila-outline" onclick="downloadCsvTemplate()">
                    <i class="fa fa-download text-success"></i> Template CSV
                </button>
                <a href="{{ route('admin.prediksi.data') }}" class="btn-akila-outline">
                    <i class="fa fa-database text-primary"></i> Data Prediksi Karier
                </a>
            </div>
        </div>

        <!-- Panduan 2 Format Upload -->
        <div class="row g-3 mb-3">
            <div class="col-lg-6">
                <div class="risk-format-box">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="risk-soft-pill pill-pdf"><i class="fa fa-file-pdf"></i> Opsi 1: PDF Transkrip Nilai / KHS</span>
                        <span class="risk-soft-pill pill-blue">Ekstraksi Otomatis</span>
                    </div>
                    <p class="text-muted small mb-0">
                        Unggah langsung dokumen <strong>Transkrip Nilai Sementara / KHS (.pdf)</strong> mahasiswa. Sistem akan membaca NIM, nama, perolehan SKS, IPK, serta nilai D/E secara otomatis dan menyimpulkan potensi DO mahasiswa tersebut.
                    </p>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="risk-format-box">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="risk-soft-pill pill-csv"><i class="fa fa-file-excel"></i> Opsi 2: Rekap Massal CSV / XLSX</span>
                        <span class="risk-soft-pill pill-slate">Multi-Mahasiswa</span>
                    </div>
                    <p class="text-muted small mb-1">Header kolom wajib untuk impor tabel massal:</p>
                    <code class="d-block px-2 py-1 rounded bg-white border text-dark" style="font-size: 0.73rem;">nim,semester_aktif,leave_semesters_count,sks_lulus,ipk,ips,status_periode</code>
                </div>
            </div>
        </div>

        <!-- Upload Form -->
        <form id="academicRiskImportForm" method="POST" action="{{ route('admin.prediksi.academic-risk.import') }}" enctype="multipart/form-data" class="risk-upload-zone">
            @csrf
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-dark mb-1" for="period_key">Periode Akademik</label>
                    <input class="form-control" id="period_key" name="period_key" required maxlength="100"
                        value="{{ old('period_key', request('period_key', '2026/2027-Ganjil')) }}"
                        placeholder="2026/2027-Ganjil">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold text-dark mb-1" for="file">
                        File Transkrip PDF / CSV / Excel <span class="text-muted fw-normal">(maks. 15 MB)</span>
                    </label>
                    <input class="form-control" type="file" id="file" name="file" accept=".pdf,.csv,.txt,.xlsx,.xls" required>
                </div>
                <div class="col-md-3">
                    <button id="btnSubmitRiskImport" class="btn btn-primary w-100 fw-semibold py-2" type="submit">
                        <i class="fa fa-brain me-1"></i> Impor &amp; Prediksi DO
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Filter Bar -->
    <div class="akila-list-card mb-4 py-3">
        <form method="GET" action="{{ route('admin.prediksi.academic-risk.index') }}" class="row g-2 align-items-end">
            <div class="col-sm-4 col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Periode</label>
                <select class="form-select form-select-sm" name="period_key">
                    <option value="">Semua Periode</option>
                    @foreach ($periods as $period)
                        <option value="{{ $period }}" @selected(request('period_key') === $period)>{{ $period }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-4 col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Tingkat Risiko DO</label>
                <select class="form-select form-select-sm" name="risk_level">
                    <option value="">Semua Tingkat</option>
                    @foreach (['HIGH' => 'Tinggi (Berpotensi DO)', 'MEDIUM' => 'Sedang (Rawan DO)', 'LOW' => 'Rendah (Aman)'] as $v => $label)
                        <option value="{{ $v }}" @selected(request('risk_level') === $v)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-4 col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Status Tinjauan DPA/Prodi</label>
                <select class="form-select form-select-sm" name="review_status">
                    <option value="">Semua Status</option>
                    @foreach (['PENDING' => 'Menunggu Tinjauan', 'REVIEWED' => 'Sudah Ditinjau', 'REFERRED' => 'Dirujuk Pembinaan', 'CLOSED' => 'Selesai'] as $v => $label)
                        <option value="{{ $v }}" @selected(request('review_status') === $v)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-12 col-md-3 d-flex gap-2">
                <button class="btn btn-sm btn-dark fw-semibold flex-grow-1" type="submit">
                    <i class="fa fa-filter me-1"></i> Terapkan
                </button>
                @if (request()->hasAny(['period_key', 'risk_level', 'review_status']))
                    <a href="{{ route('admin.prediksi.academic-risk.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Daftar Hasil Prediksi Mahasiswa -->
    @forelse ($assessments as $assessment)
        @php
            $details = $assessment->rule_results ?? [];
            $inputs = $assessment->period_inputs ?? [];
            $ai = data_get($details, 'ai_prediction', []);
            $prob = (int) ($ai['do_probability'] ?? data_get($details, 'base_do_probability', ($assessment->risk_level === 'HIGH' ? 78 : ($assessment->risk_level === 'MEDIUM' ? 42 : 10))));
            $doStatusText = $ai['do_status'] ?? ($assessment->risk_level === 'HIGH' ? 'BERPOTENSI TINGGI DO' : ($assessment->risk_level === 'MEDIUM' ? 'RAWAN / WASPADA DO' : 'AMAN (TIDAK BERPOTENSI DO)'));
            $verdictClass = $assessment->risk_level === 'HIGH' ? 'verdict-high' : ($assessment->risk_level === 'MEDIUM' ? 'verdict-medium' : 'verdict-low');
            $verdictIcon = $assessment->risk_level === 'HIGH' ? 'fa-exclamation-triangle' : ($assessment->risk_level === 'MEDIUM' ? 'fa-exclamation-circle' : 'fa-check-circle');
            $barColor = $assessment->risk_level === 'HIGH' ? '#ef4444' : ($assessment->risk_level === 'MEDIUM' ? '#f59e0b' : '#10b981');

            $sourceType = $inputs['source_type'] ?? 'CSV / Excel';
            $isPdfSource = str_contains(strtoupper($sourceType), 'PDF');
            $displayNim = $inputs['nim_asli'] ?? ($assessment->alumni->nim ?? '-');

            $reviewLabels = [
                'PENDING' => ['text' => 'Menunggu Tinjauan', 'class' => 'pill-amber', 'icon' => 'fa-clock'],
                'REVIEWED' => ['text' => 'Sudah Ditinjau', 'class' => 'pill-blue', 'icon' => 'fa-eye'],
                'REFERRED' => ['text' => 'Dirujuk Pembinaan', 'class' => 'pill-pdf', 'icon' => 'fa-user-shield'],
                'CLOSED' => ['text' => 'Tinjauan Selesai', 'class' => 'pill-csv', 'icon' => 'fa-check-circle'],
            ];
            $revMeta = $reviewLabels[$assessment->review_status ?? 'PENDING'] ?? $reviewLabels['PENDING'];
        @endphp

        <div class="risk-student-card level-{{ $assessment->risk_level }}">
            <!-- Top Row: Identity & DO Verdict -->
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <h2 class="h5 fw-bold text-dark mb-0">{{ $assessment->alumni->nama_lengkap ?? 'Mahasiswa' }}</h2>
                        <span class="risk-soft-pill pill-slate">NIM: {{ $displayNim }}</span>
                        <span class="risk-soft-pill {{ $isPdfSource ? 'pill-pdf' : 'pill-csv' }}">
                            <i class="fa {{ $isPdfSource ? 'fa-file-pdf' : 'fa-table' }}"></i>
                            {{ $sourceType }}
                        </span>
                        <span class="risk-soft-pill {{ $revMeta['class'] }}">
                            <i class="fa {{ $revMeta['icon'] }}"></i>
                            {{ $revMeta['text'] }}
                        </span>
                    </div>
                    <div class="text-muted small">
                        Periode <strong>{{ $assessment->period_key }}</strong> &bull;
                        Prodi {{ $assessment->alumni->prodi ?? 'D IV Teknik Informatika' }} &bull;
                        Diperbarui {{ $assessment->updated_at?->diffForHumans() }}
                    </div>
                </div>

                <div class="text-md-end">
                    <span class="do-verdict-badge {{ $verdictClass }}">
                        <i class="fa {{ $verdictIcon }}"></i>
                        {{ $doStatusText }}
                    </span>
                    <div class="mt-2" style="min-width: 200px;">
                        <div class="d-flex justify-content-between small fw-bold mb-1">
                            <span class="text-muted" style="font-size: 0.72rem;">Indeks Kemungkinan DO</span>
                            <span style="color: {{ $barColor }};">{{ $prob }}%</span>
                        </div>
                        <div class="progress rounded-pill" style="height: 7px; background: #f1f5f9;">
                            <div class="progress-bar rounded-pill" style="width: {{ $prob }}%; background-color: {{ $barColor }};"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Academic Metric Chips -->
            <div class="d-flex flex-wrap gap-2 mt-3">
                <div class="risk-metric-chip">
                    <div class="lbl">Semester Aktif</div>
                    <div class="val">Sem {{ data_get($inputs, 'semester_aktif', '-') }}</div>
                </div>
                <div class="risk-metric-chip">
                    <div class="lbl">SKS Lulus</div>
                    <div class="val">{{ data_get($inputs, 'sks_lulus', '-') }} <span class="text-muted fw-normal small">/ 144</span></div>
                </div>
                <div class="risk-metric-chip">
                    <div class="lbl">IPK Kumulatif</div>
                    <div class="val">{{ isset($inputs['ipk']) ? number_format((float) $inputs['ipk'], 2) : '-' }}</div>
                </div>
                <div class="risk-metric-chip">
                    <div class="lbl">IPS Terakhir</div>
                    <div class="val">{{ isset($inputs['ips']) ? number_format((float) $inputs['ips'], 2) : '-' }}</div>
                </div>
                <div class="risk-metric-chip">
                    <div class="lbl">MK Nilai D / E</div>
                    <div class="val {{ (int) data_get($inputs, 'mk_wajib_d_e_count', 0) > 0 ? 'text-danger' : 'text-success' }}">
                        {{ (int) data_get($inputs, 'mk_wajib_d_e_count', 0) }} MK
                    </div>
                </div>
                <div class="risk-metric-chip">
                    <div class="lbl">Status Periode</div>
                    <div class="val">{{ data_get($inputs, 'status_periode', 'AKTIF') }}</div>
                </div>
            </div>

            <!-- Analisis Prediksi DO Box -->
            <div class="analysis-insight-box">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                    <div class="fw-bold text-primary small text-uppercase" style="letter-spacing: 0.04em;">
                        <i class="fa fa-brain me-1"></i> Analisis Prediksi DO
                    </div>
                    @if (!empty($ai['total_mk_terbaca']))
                        <span class="text-muted" style="font-size: 0.73rem;">
                            <i class="fa fa-check-double text-success me-1"></i>{{ $ai['total_mk_terbaca'] }} mata kuliah transkrip dianalisis
                        </span>
                    @endif
                </div>
                <p class="mb-2 small text-dark" style="line-height: 1.65;">
                    {{ $ai['summary'] ?? implode(' ', data_get($details, 'reasons', ['Evaluasi selesai dianalisis.'])) }}
                </p>

                @if (!empty($ai['daftar_mk_d_e']))
                    <div class="mb-2 d-flex flex-wrap align-items-center gap-1">
                        <span class="text-danger fw-bold me-1" style="font-size: 0.73rem;">Mata Kuliah Nilai D/E Terdeteksi:</span>
                        @foreach ($ai['daftar_mk_d_e'] as $mkDe)
                            <span class="risk-soft-pill pill-pdf">{{ $mkDe }}</span>
                        @endforeach
                    </div>
                @endif

                <div class="row g-3 mt-1">
                    @if (!empty($ai['key_factors']))
                        <div class="col-md-6">
                            <div class="fw-bold text-dark mb-1" style="font-size: 0.76rem;">
                                <i class="fa fa-search-plus text-secondary me-1"></i> Faktor Penentu Utama:
                            </div>
                            <ul class="mb-0 ps-3 small text-secondary">
                                @foreach ($ai['key_factors'] as $factor)
                                    <li class="mb-1">{{ $factor }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @if (!empty($ai['ai_recommendations']))
                        <div class="col-md-6">
                            <div class="fw-bold text-dark mb-1" style="font-size: 0.76rem;">
                                <i class="fa fa-lightbulb text-warning me-1"></i> Rekomendasi Pencegahan DO:
                            </div>
                            <ul class="mb-0 ps-3 small text-secondary">
                                @foreach ($ai['ai_recommendations'] as $rec)
                                    <li class="mb-1">{{ $rec }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Expandable Institutional Rule Details -->
            <details class="mt-3">
                <summary class="small fw-semibold text-secondary" style="cursor: pointer;">
                    Lihat Rincian Aturan Akademik, Indikator Terpicu &amp; Panduan DPA/Kaprodi
                </summary>
                <div class="row g-3 mt-2 pt-2 border-top">
                    <div class="col-lg-6">
                        <h6 class="fw-bold small text-dark mb-2">Indikator Aturan Akademik</h6>
                        <ul class="small text-secondary mb-2">
                            @forelse (data_get($details, 'triggered_indicators', []) as $indicator)
                                <li>{{ is_array($indicator) ? (data_get($indicator, 'label') ?? json_encode($indicator)) : $indicator }}</li>
                            @empty
                                <li>Tidak ada pelanggaran ambang batas aturan akademik.</li>
                            @endforelse
                        </ul>
                    </div>
                    <div class="col-lg-6">
                        <h6 class="fw-bold small text-dark mb-2">Prosedur Tindak Lanjut Institusi</h6>
                        @php($recommendations = data_get($details, 'recommendations', []))
                        @foreach (['for_advisor_dpa' => 'Dosen Pembimbing Akademik (DPA)', 'for_head_of_program' => 'Ketua Program Studi'] as $group => $label)
                            <div class="mb-2 small">
                                <strong class="text-dark">{{ $label }}:</strong>
                                <ul class="mb-1 text-secondary">
                                    @forelse (data_get($recommendations, $group, []) as $item)
                                        <li>{{ is_array($item) ? (data_get($item, 'text') ?? json_encode($item)) : $item }}</li>
                                    @empty
                                        <li class="text-muted">-</li>
                                    @endforelse
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </div>
            </details>

            <!-- Reviewer Action Row -->
            <div class="pt-3 mt-3 border-top d-flex flex-wrap align-items-end justify-content-between gap-2">
                <form method="POST" action="{{ route('admin.prediksi.academic-risk.review', $assessment) }}" class="flex-grow-1">
                    @csrf
                    @method('PATCH')
                    <div class="row g-2 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold text-muted mb-1">Status Tinjauan</label>
                            <select class="form-select form-select-sm" name="review_status" required>
                                @foreach (['PENDING' => 'Menunggu Tinjauan', 'REVIEWED' => 'Sudah Ditinjau', 'REFERRED' => 'Dirujuk Pembinaan', 'CLOSED' => 'Selesai'] as $v => $label)
                                    <option value="{{ $v }}" @selected(($assessment->review_status ?? 'PENDING') === $v)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold text-muted mb-1">Catatan Dosen Wali / Prodi</label>
                            <input class="form-control form-control-sm" name="reviewer_notes" maxlength="5000"
                                value="{{ $assessment->reviewer_notes }}"
                                placeholder="Tambahkan catatan hasil konseling atau rencana pembinaan studi...">
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-sm btn-outline-primary w-100 fw-semibold" type="submit">
                                <i class="fa fa-save me-1"></i> Simpan
                            </button>
                        </div>
                    </div>
                </form>

                <form method="POST" action="{{ route('admin.prediksi.academic-risk.destroy', $assessment) }}"
                    onsubmit="return confirm('Hapus data penilaian risiko mahasiswa ini?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Data Penilaian">
                        <i class="far fa-trash-alt"></i>
                    </button>
                </form>
            </div>

            @if ($assessment->reviewer)
                <div class="mt-2 text-muted" style="font-size: 0.74rem;">
                    <i class="fa fa-user-check text-success me-1"></i>
                    Ditinjau terakhir oleh <strong>{{ $assessment->reviewer->username ?? $assessment->reviewer->email }}</strong>
                    pada {{ $assessment->reviewed_at?->format('d/m/Y H:i') }} WIB
                </div>
            @endif
        </div>
    @empty
        <div class="akila-list-card text-center py-5">
            <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle"
                style="width: 64px; height: 64px; background: #eff6ff; color: #2563eb; font-size: 1.5rem;">
                <i class="fa fa-file-pdf"></i>
            </div>
            <h5 class="fw-bold text-dark mb-1">Belum Ada Data Prediksi Risiko Akademik</h5>
            <p class="text-muted small mb-0 mx-auto" style="max-width: 480px;">
                Silakan unggah file <strong>PDF Transkrip Nilai / KHS</strong> mahasiswa atau file rekap <strong>CSV / Excel</strong> pada formulir di atas untuk mulai menganalisis potensi Drop Out (DO).
            </p>
        </div>
    @endforelse

    <div class="mt-3">
        {{ $assessments->links() }}
    </div>
</div>

<!-- Modal Loading Interaktif -->
<div class="ai-loading-backdrop" id="aiRiskLoadingOverlay">
    <div class="ai-loading-card">
        <div class="spinner-border text-primary mb-3" style="width: 3rem; height: 3rem;" role="status"></div>
        <h5 class="fw-bold text-dark mb-1">Sedang Menganalisis Prediksi DO...</h5>
        <p class="text-muted small mb-0" id="aiRiskLoadingText">
            Mengekstrak transkrip nilai akademik dan menghitung prediksi kemungkinan Drop Out (DO) mahasiswa. Mohon tunggu beberapa detik...
        </p>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function downloadCsvTemplate() {
        const csv = [
            'nim,nama,semester_aktif,leave_semesters_count,sks_lulus,ipk,ips,mk_wajib_d_e_count,skripsi_diprogramkan,status_periode',
            '22090101,Budi Santoso,6,0,108,3.42,3.50,0,0,AKTIF',
            '21090102,Rina Lestari,8,0,84,2.15,2.05,2,0,AKTIF',
            '20090103,Andi Pratama,11,1,72,1.78,1.60,4,0,MANGKIR'
        ].join('\n');

        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'template_peringatan_dini_akademik.csv';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }

    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('academicRiskImportForm');
        const fileInput = document.getElementById('file');
        const overlay = document.getElementById('aiRiskLoadingOverlay');
        const loadingText = document.getElementById('aiRiskLoadingText');
        const submitBtn = document.getElementById('btnSubmitRiskImport');

        if (form) {
            form.addEventListener('submit', function () {
                const fileName = fileInput?.files?.[0]?.name || '';
                const isPdf = fileName.toLowerCase().endsWith('.pdf');
                if (loadingText) {
                    loadingText.textContent = isPdf
                        ? 'Membaca dokumen PDF Transkrip Nilai & menganalisis kemungkinan Drop Out (DO) mahasiswa...'
                        : 'Memproses data nilai mahasiswa & menjalankan analisis prediksi risiko DO...';
                }
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Menganalisis...';
                }
                if (overlay) {
                    overlay.classList.add('show');
                }
            });
        }
    });
</script>
@endsection
