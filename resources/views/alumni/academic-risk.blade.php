@extends('layout')

@section('title', 'Evaluasi & Pembinaan Akademik - Tracer Study TI UHN')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/academic-risk.css') }}?v=2">
@endsection

@section('content')
<main id="main-container">
    <div class="content content-full">
        <!-- Breadcrumb -->
        <div class="akila-breadcrumb">
            <a href="{{ route('dashboard') }}"><i class="fa fa-home me-1"></i> Dashboard</a>
            <span class="sep">&rsaquo;</span>
            <span>Akademik</span>
            <span class="sep">&rsaquo;</span>
            <span class="active">Evaluasi &amp; Pembinaan Studi</span>
        </div>

        <!-- Flash Messages -->
        @if (session('success'))
            <div class="mb-3 border-0 shadow-sm alert alert-success rounded-3 d-flex align-items-center justify-content-between">
                <div class="gap-2 d-flex align-items-center">
                    <i class="fa fa-check-circle"></i>
                    <span class="small fw-semibold">{{ session('success') }}</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if (session('error') || $errors->any())
            <div class="mb-3 border-0 shadow-sm alert alert-danger rounded-3 small">
                @if (session('error'))
                    <div class="fw-semibold">{{ session('error') }}</div>
                @endif
                @foreach ($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        <!-- Cek Mandiri Transkrip PDF Card -->
        <div class="mb-4 akila-list-card">
            <div class="mb-3 akila-card-header">
                <div>
                    <div class="flex-wrap gap-2 mb-1 d-flex align-items-center">
                        <h1 class="mb-0 akila-title">Evaluasi &amp; Peringatan Dini Akademik</h1>
                        <span class="ews-pill pill-blue"><i class="fa fa-graduation-cap"></i> Monitoring Masa Studi</span>
                    </div>
                    <p class="mb-0 akila-subtitle">
                        Pantau hasil evaluasi studi dari Program Studi / Dosen Pembimbing Akademik (DPA), atau unggah Transkrip Sementara PDF Anda untuk mengecek kesiapan kelulusan secara mandiri.
                    </p>
                </div>
            </div>

            <form id="studentSelfCheckForm" method="POST" action="{{ route('alumni.academic-risk.self-check') }}" enctype="multipart/form-data" class="ews-upload-zone">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="mb-1 form-label small fw-bold text-dark" for="period_key">Periode Evaluasi</label>
                        <input class="form-control" id="period_key" name="period_key" required maxlength="100"
                            value="2026/2027-Ganjil" placeholder="2026/2027-Ganjil">
                    </div>
                    <div class="col-md-6">
                        <label class="mb-1 form-label small fw-bold text-dark" for="file">
                            Unggah Transkrip Sementara SIAKAD (.pdf)
                        </label>
                        <input class="form-control" type="file" id="file" name="file" accept=".pdf" required>
                    </div>
                    <div class="col-md-3">
                        <button id="btnStudentSelfCheck" type="submit" class="py-2 btn btn-primary w-100 fw-semibold">
                            <i class="fa fa-search me-1"></i> Cek Kesehatan Studi
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Daftar Hasil Evaluasi & Catatan Pembinaan Prodi -->
        @forelse ($assessments as $assessment)
            @php
                $inputs = $assessment->period_inputs ?? [];
                $details = $assessment->rule_results ?? [];
                $ai = data_get($details, 'ai_prediction', []);
                $ack = data_get($details, 'student_acknowledgment');

                $prob = (int) ($ai['do_probability'] ?? data_get($details, 'base_do_probability', 8));
                $doStatusText = $ai['do_status'] ?? $assessment->risk_level;
                $verdictClass = $assessment->risk_level === 'HIGH' ? 'v-high' : ($assessment->risk_level === 'MEDIUM' ? 'v-medium' : 'v-low');
                $verdictIcon = $assessment->risk_level === 'HIGH' ? 'fa-exclamation-triangle' : ($assessment->risk_level === 'MEDIUM' ? 'fa-exclamation-circle' : 'fa-check-circle');
                $barColor = $assessment->risk_level === 'HIGH' ? '#ef4444' : ($assessment->risk_level === 'MEDIUM' ? '#f59e0b' : '#10b981');
                $displayNim = $inputs['nim_asli'] ?? ($alumni->nim ?? '-');

                $reviewMap = [
                    'PENDING'  => ['label' => 'Menunggu Tinjauan Prodi', 'class' => 'pill-amber'],
                    'REVIEWED' => ['label' => 'Telah Ditinjau Prodi', 'class' => 'pill-blue'],
                    'REFERRED' => ['label' => 'Panggilan Bimbingan DPA', 'class' => 'pill-red'],
                    'CLOSED'   => ['label' => 'Pembinaan Selesai', 'class' => 'pill-green'],
                ];
                $rev = $reviewMap[$assessment->review_status ?? 'PENDING'] ?? $reviewMap['PENDING'];
            @endphp

            <div class="ews-card level-{{ $assessment->risk_level }}">
                <div class="flex-wrap gap-3 d-flex justify-content-between align-items-start">
                    <div>
                        <div class="flex-wrap gap-2 mb-1 d-flex align-items-center">
                            <h2 class="mb-0 h5 fw-bold text-dark">Periode {{ $assessment->period_key }}</h2>
                            <span class="ews-pill pill-slate">NIM: {{ $displayNim }}</span>
                            <span class="ews-pill {{ $rev['class'] }}">{{ $rev['label'] }}</span>
                        </div>
                        <div class="text-muted small">
                            Dievaluasi {{ $assessment->updated_at?->diffForHumans() }}
                        </div>
                    </div>

                    <div class="text-md-end">
                        <span class="ews-verdict {{ $verdictClass }}">
                            <i class="fa {{ $verdictIcon }}"></i> {{ $doStatusText }}
                        </span>
                        <div class="mt-2" style="min-width: 190px;">
                            <div class="mb-1 d-flex justify-content-between small fw-bold">
                                <span class="text-muted" style="font-size: 0.72rem;">Indeks Risiko DO</span>
                                <span style="color: {{ $barColor }};">{{ $prob }}%</span>
                            </div>
                            <div class="progress rounded-pill" style="height: 7px; background: #f1f5f9;">
                                <div class="progress-bar rounded-pill" style="width: {{ $prob }}%; background-color: {{ $barColor }};"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Metrik Capaian -->
                <div class="flex-wrap gap-2 mt-3 d-flex">
                    <div class="ews-metric-chip">
                        <div class="lbl">Semester</div>
                        <div class="val">Sem {{ $inputs['semester_aktif'] ?? '-' }}</div>
                    </div>
                    <div class="ews-metric-chip">
                        <div class="lbl">SKS Lulus</div>
                        <div class="val">{{ $inputs['sks_lulus'] ?? '-' }} <span class="text-muted fw-normal small">/ 144</span></div>
                    </div>
                    <div class="ews-metric-chip">
                        <div class="lbl">IPK Kumulatif</div>
                        <div class="val">{{ isset($inputs['ipk']) ? number_format((float) $inputs['ipk'], 2) : '-' }}</div>
                    </div>
                    <div class="ews-metric-chip">
                        <div class="lbl">IPS Terakhir</div>
                        <div class="val">{{ isset($inputs['ips']) ? number_format((float) $inputs['ips'], 2) : '-' }}</div>
                    </div>
                    <div class="ews-metric-chip">
                        <div class="lbl">MK Nilai D / E</div>
                        <div class="val {{ (int) ($inputs['mk_wajib_d_e_count'] ?? 0) > 0 ? 'text-danger' : 'text-success' }}">
                            {{ (int) ($inputs['mk_wajib_d_e_count'] ?? 0) }} MK
                        </div>
                    </div>
                </div>

                <!-- Catatan Resmi Dosen Wali / Prodi -->
                @if (!empty($assessment->reviewer_notes) || ($assessment->review_status ?? 'PENDING') === 'REFERRED')
                    <div class="ews-guidance-box">
                        <div class="mb-1 fw-bold text-dark small text-uppercase">
                            <i class="fa fa-bullhorn text-warning me-1"></i> Arahan &amp; Catatan Resmi Dosen Wali / Kaprodi
                        </div>
                        <p class="mb-1 text-dark fw-semibold" style="font-size: 0.88rem;">
                            "{{ $assessment->reviewer_notes ?: 'Harap segera menjadwalkan konsultasi rencana studi bersama Dosen Pembimbing Akademik (DPA).' }}"
                        </p>
                        @if ($assessment->reviewer)
                            <div class="text-muted" style="font-size: 0.73rem;">
                                Disampaikan oleh {{ $assessment->reviewer->username }} pada {{ $assessment->reviewed_at?->format('d/m/Y H:i') }} WIB
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Analisis Prediksi DO -->
                <div class="ews-analysis-box">
                    <div class="mb-1 fw-bold text-primary small text-uppercase">
                        <i class="fa fa-brain me-1"></i> Ringkasan Analisis Evaluasi Studi
                    </div>
                    <p class="mb-2 small text-dark">{{ $ai['summary'] ?? '-' }}</p>
                    @if (!empty($ai['ai_recommendations']))
                        <ul class="mb-0 ps-3 small text-secondary">
                            @foreach ($ai['ai_recommendations'] as $rec)
                                <li class="mb-1">{{ $rec }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <!-- Konfirmasi Tindak Lanjut Mahasiswa + Cetak Lembar -->
                <div class="pt-3 mt-3 border-top">
                    @if (!empty($ack['acknowledged']))
                        <div class="flex-wrap gap-2 d-flex align-items-center justify-content-between">
                            <div class="text-success small fw-semibold">
                                <i class="fa fa-check-circle me-1"></i>
                                Anda telah mengonfirmasi tindak lanjut ({{ \Carbon\Carbon::parse($ack['acknowledged_at'])->format('d/m/Y H:i') }}):
                                <span class="text-dark">"{{ $ack['student_note'] }}"</span>
                            </div>
                            <a href="{{ route('alumni.academic-risk.print', $assessment) }}" target="_blank" class="btn-akila-outline">
                                <i class="fa fa-print text-primary"></i> Cetak Lembar Evaluasi
                            </a>
                        </div>
                    @else
                        <form method="POST" action="{{ route('alumni.academic-risk.acknowledge', $assessment) }}" class="row g-2 align-items-end">
                            @csrf
                            <div class="col-md-7">
                                <label class="mb-1 form-label small fw-semibold text-muted">Konfirmasi &amp; Pesan Balasan ke Dosen Wali / Prodi</label>
                                <input type="text" name="student_note" class="form-control form-control-sm"
                                    placeholder="Contoh: Baik Pak/Bu, saya sudah membaca evaluasi ini dan siap menghadap bimbingan...">
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-sm btn-success w-100 fw-semibold">
                                    <i class="fa fa-check me-1"></i> Konfirmasi Siap Bimbingan
                                </button>
                            </div>
                            <div class="col-md-2">
                                <a href="{{ route('alumni.academic-risk.print', $assessment) }}" target="_blank" class="btn btn-sm btn-outline-secondary w-100">
                                    <i class="fa fa-print me-1"></i> Cetak
                                </a>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="py-5 text-center akila-list-card">
                <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle"
                    style="width: 62px; height: 62px; background: #ecfdf5; color: #059669; font-size: 1.45rem;">
                    <i class="fa fa-shield-alt"></i>
                </div>
                <h5 class="mb-1 fw-bold text-dark">Tidak Ada Peringatan Akademik Aktif</h5>
                <p class="mx-auto mb-0 text-muted small" style="max-width: 460px;">
                    Saat ini belum terdapat catatan panggilan pembinaan dari Program Studi pada akun Anda. Anda juga dapat mengunggah Transkrip Sementara PDF di atas untuk mengecek progres kelulusan secara mandiri.
                </p>
            </div>
        @endforelse
    </div>
</main>

@include('components.ews-loading', ['formId' => 'studentSelfCheckForm', 'buttonId' => 'btnStudentSelfCheck'])
@endsection
