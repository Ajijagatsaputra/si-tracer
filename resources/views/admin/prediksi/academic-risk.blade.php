@extends('layouts.admin')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/academic-risk.css') }}?v=3">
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
        <div class="mb-3 border-0 shadow-sm alert alert-success rounded-3 d-flex align-items-center justify-content-between">
            <div class="gap-2 d-flex align-items-center">
                <i class="fa fa-check-circle fs-5"></i>
                <span class="small fw-semibold">
                    {{ is_array(session('success')) ? (session('success.message') ?? 'Impor penilaian berhasil.') : session('success') }}
                </span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('error') || $errors->any())
        <div class="mb-3 border-0 shadow-sm alert alert-danger rounded-3">
            <div class="gap-2 d-flex align-items-start">
                <i class="mt-1 fa fa-exclamation-circle"></i>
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
    <div class="mb-4 ews-advisory-banner">
        <i class="flex-shrink-0 fa fa-exclamation-triangle fs-5 text-warning"></i>
        <div>
            <strong>Alur Evaluasi &amp; Pembinaan Akademik:</strong> Hasil deteksi risiko <em>Drop Out (DO)</em> bersifat <em>advisory</em>. Setelah ditinjau, simpan <strong>Catatan Dosen Wali/Prodi</strong> lalu teruskan ke mahasiswa melalui <strong>Portal Mahasiswa, WhatsApp, atau Cetak Lembar Pembinaan Resmi</strong>.
        </div>
    </div>

    <!-- 4 Summary Cards -->
    <div class="mb-4 row g-3">
        <div class="col-6 col-xl-3">
            <div class="ews-stat-card st-all">
                <div class="mb-2 d-flex align-items-center justify-content-between">
                    <span class="text-muted small fw-semibold">Total Mahasiswa Dinilai</span>
                    <span class="ews-stat-icon ic-blue"><i class="fa fa-users"></i></span>
                </div>
                <div class="fs-2 fw-bold text-dark">{{ $summary->total ?? 0 }}</div>
                <div class="text-muted" style="font-size: 0.74rem;">Seluruh periode evaluasi</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="ews-stat-card st-low">
                <div class="mb-2 d-flex align-items-center justify-content-between">
                    <span class="text-muted small fw-semibold">Aman / Tidak DO</span>
                    <span class="ews-stat-icon ic-green"><i class="fa fa-shield-alt"></i></span>
                </div>
                <div class="fs-2 fw-bold text-success">{{ $summary->low ?? 0 }}</div>
                <div class="text-muted" style="font-size: 0.74rem;">Risiko Rendah (LOW)</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="ews-stat-card st-med">
                <div class="mb-2 d-flex align-items-center justify-content-between">
                    <span class="text-muted small fw-semibold">Rawan / Waspada DO</span>
                    <span class="ews-stat-icon ic-amber"><i class="fa fa-exclamation-circle"></i></span>
                </div>
                <div class="fs-2 fw-bold text-warning">{{ $summary->medium ?? 0 }}</div>
                <div class="text-muted" style="font-size: 0.74rem;">Risiko Sedang (MEDIUM)</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="ews-stat-card st-high">
                <div class="mb-2 d-flex align-items-center justify-content-between">
                    <span class="text-muted small fw-semibold">Berpotensi Tinggi DO</span>
                    <span class="ews-stat-icon ic-red"><i class="fa fa-exclamation-triangle"></i></span>
                </div>
                <div class="fs-2 fw-bold text-danger">{{ $summary->high ?? 0 }}</div>
                <div class="text-muted" style="font-size: 0.74rem;">Risiko Tinggi (HIGH)</div>
            </div>
        </div>
    </div>

    <!-- Upload & Prediction Card -->
    <div class="mb-4 akila-list-card">
        <div class="mb-3 akila-card-header">
            <div>
                <div class="flex-wrap gap-2 mb-1 d-flex align-items-center">
                    <h1 class="mb-0 akila-title">Impor Nilai / Transkrip &amp; Prediksi DO</h1>
                    <span class="ews-pill pill-blue"><i class="fa fa-brain"></i> Deteksi Dini Otomatis</span>
                </div>
                <p class="mb-0 akila-subtitle">
                    Unggah <strong>PDF Transkrip Nilai / KHS</strong> atau rekap <strong>CSV / Excel</strong> untuk mendeteksi potensi <em>Drop Out (DO)</em> serta menerbitkan arahan pembinaan akademik.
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

        <div class="mb-3 row g-3">
            <div class="col-lg-6">
                <div class="ews-format-box">
                    <div class="flex-wrap gap-2 mb-2 d-flex align-items-center">
                        <span class="ews-pill pill-red"><i class="fa fa-file-pdf"></i> Opsi 1: PDF Transkrip Nilai / KHS</span>
                        <span class="ews-pill pill-blue">Ekstraksi Tabel SIAKAD</span>
                    </div>
                    <p class="mb-0 text-muted small">
                        Unggah langsung dokumen <strong>Transkrip Sementara SIAKAD (.pdf)</strong>. Sistem mendeteksi NIM, nama, semester tertinggi bernilai, SKS lulus riil, IPK, IPS, dan nilai D/E secara presisi.
                    </p>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="ews-format-box">
                    <div class="flex-wrap gap-2 mb-2 d-flex align-items-center">
                        <span class="ews-pill pill-green"><i class="fa fa-file-excel"></i> Opsi 2: Rekap Massal CSV / XLSX</span>
                        <span class="ews-pill pill-slate">Multi-Mahasiswa</span>
                    </div>
                    <p class="mb-1 text-muted small">Header kolom wajib untuk impor tabel massal:</p>
                    <code class="px-2 py-1 bg-white border rounded d-block text-dark" style="font-size: 0.73rem;">nim,semester_aktif,leave_semesters_count,sks_lulus,ipk,ips,status_periode</code>
                </div>
            </div>
        </div>

        <form id="academicRiskImportForm" method="POST" action="{{ route('admin.prediksi.academic-risk.import') }}" enctype="multipart/form-data" class="ews-upload-zone">
            @csrf
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="mb-1 form-label small fw-bold text-dark" for="period_key">Periode Akademik</label>
                    <input class="form-control" id="period_key" name="period_key" required maxlength="100"
                        value="{{ old('period_key', request('period_key', '2026/2027-Ganjil')) }}"
                        placeholder="2026/2027-Ganjil">
                </div>
                <div class="col-md-6">
                    <label class="mb-1 form-label small fw-bold text-dark" for="file">
                        File Transkrip PDF / CSV / Excel <span class="text-muted fw-normal">(maks. 15 MB)</span>
                    </label>
                    <input class="form-control" type="file" id="file" name="file" accept=".pdf,.csv,.txt,.xlsx,.xls" required>
                </div>
                <div class="col-md-3">
                    <button id="btnSubmitRiskImport" class="py-2 btn btn-primary w-100 fw-semibold" type="submit">
                        <i class="fa fa-brain me-1"></i> Impor &amp; Prediksi DO
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Filter Bar -->
    <div class="py-3 mb-4 akila-list-card">
        <form method="GET" action="{{ route('admin.prediksi.academic-risk.index') }}" class="row g-2 align-items-end">
            <div class="col-sm-4 col-md-3">
                <label class="mb-1 form-label small fw-semibold text-muted">Periode</label>
                <select class="form-select form-select-sm" name="period_key">
                    <option value="">Semua Periode</option>
                    @foreach ($periods as $period)
                        <option value="{{ $period }}" @selected(request('period_key') === $period)>{{ $period }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-4 col-md-3">
                <label class="mb-1 form-label small fw-semibold text-muted">Tingkat Risiko DO</label>
                <select class="form-select form-select-sm" name="risk_level">
                    <option value="">Semua Tingkat</option>
                    @foreach (['HIGH' => 'Tinggi (Berpotensi DO)', 'MEDIUM' => 'Sedang (Rawan DO)', 'LOW' => 'Rendah (Aman)'] as $v => $label)
                        <option value="{{ $v }}" @selected(request('risk_level') === $v)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-4 col-md-3">
                <label class="mb-1 form-label small fw-semibold text-muted">Status Tinjauan DPA/Prodi</label>
                <select class="form-select form-select-sm" name="review_status">
                    <option value="">Semua Status</option>
                    @foreach (['PENDING' => 'Menunggu Tinjauan', 'REVIEWED' => 'Sudah Ditinjau', 'REFERRED' => 'Dirujuk Pembinaan', 'CLOSED' => 'Tinjauan Selesai'] as $v => $label)
                        <option value="{{ $v }}" @selected(request('review_status') === $v)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="gap-2 col-sm-12 col-md-3 d-flex">
                <button class="btn btn-sm btn-dark fw-semibold flex-grow-1" type="submit">
                    <i class="fa fa-filter me-1"></i> Terapkan
                </button>
                @if (request()->hasAny(['period_key', 'risk_level', 'review_status']))
                    <a href="{{ route('admin.prediksi.academic-risk.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Assessment List -->
    @forelse ($assessments as $assessment)
        @include('admin.prediksi.partials.risk-card', ['assessment' => $assessment])
    @empty
        <div class="py-5 text-center akila-list-card">
            <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle"
                style="width: 64px; height: 64px; background: #eff6ff; color: #2563eb; font-size: 1.5rem;">
                <i class="fa fa-file-pdf"></i>
            </div>
            <h5 class="mb-1 fw-bold text-dark">Belum Ada Data Prediksi Risiko Akademik</h5>
            <p class="mx-auto mb-0 text-muted small" style="max-width: 480px;">
                Unggah file <strong>PDF Transkrip Nilai / KHS</strong> mahasiswa atau rekap <strong>CSV / Excel</strong> pada formulir di atas untuk mulai menganalisis potensi Drop Out (DO).
            </p>
        </div>
    @endforelse

    <div class="mt-3">
        {{ $assessments->links() }}
    </div>
</div>

@include('components.ews-loading', ['formId' => 'academicRiskImportForm', 'buttonId' => 'btnSubmitRiskImport'])
@include('admin.prediksi.partials.delete-modal')
@include('admin.prediksi.partials.email-modal')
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
</script>
@endsection
