@extends('layout')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/student-dashboard.css') }}?v=3">
    <link rel="stylesheet" href="{{ asset('css/ai-career-widget.css') }}?v=1">
@endpush

@section('content')
@php
    $status = old('bekerja', $tracer->status_pekerjaan ?? 'bekerja_full');
    $ratingOptions = [
        'sangat_baik' => 'Sangat Baik (5)',
        'baik'        => 'Baik (4)',
        'cukup'       => 'Cukup (3)',
        'kurang_baik' => 'Kurang Baik (2)',
        'tidak_baik'  => 'Tidak Baik (1)',
    ];
    $kompAspek = [
        'etika' => 'Etika &amp; Integritas',
        'keahlian' => 'Keahlian Bidang Ilmu',
        'bahasa_inggris' => 'Bahasa Inggris',
        'teknologi' => 'Teknologi Informasi',
        'kerjasama' => 'Kerja Sama Tim',
        'komunikasi' => 'Komunikasi',
        'pengembangan' => 'Pengembangan Diri',
    ];
    $evMetode = [
        'perkuliahan' => 'Perkuliahan',
        'praktikum' => 'Praktikum / Lab',
        'demonstrasi' => 'Demonstrasi',
        'riset' => 'Partisipasi Riset',
        'magang' => 'Magang Industri',
        'kerja_lapangan' => 'Kerja Lapangan',
        'diskusi' => 'Diskusi Kelas',
    ];
@endphp

<main id="main-container">
    <div class="akila-page-wrap student-detail-shell">
        {{-- Header & Actions --}}
        <div class="gap-3 mb-4 d-flex flex-column flex-xl-row justify-content-between align-items-xl-center">
            <div>
                <div class="akila-breadcrumb">
                    <a href="{{ route('dashboard') }}">Dashboard</a>
                    <span class="sep">&rsaquo;</span>
                    <a href="{{ route('new-tracer.show', $tracer->alumni_id ?? $tracer->id) }}">Kuesioner Saya</a>
                    <span class="sep">&rsaquo;</span>
                    <span class="active">Perbarui Data</span>
                </div>
                <h1 class="mb-1 h4 fw-bold">Perbarui Data Tracer Study</h1>
                <p class="mb-0 text-muted small">Pastikan informasi karir, studi lanjut, kompetensi, dan evaluasi pembelajaran Anda selalu mutakhir.</p>
            </div>

            <div class="flex-wrap gap-2 akila-header-actions d-flex">
                <a href="{{ route('new-tracer.show', $tracer->alumni_id ?? $tracer->id) }}" class="btn-akila-outline">
                    <i class="fa fa-eye"></i> Lihat Laporan
                </a>
                <a href="{{ route('dashboard') }}" class="btn-akila-outline">
                    <i class="fa fa-arrow-left"></i> Dashboard
                </a>
            </div>
        </div>

        {{-- Validation Error Banner --}}
        @if($errors->any())
            <div class="mb-4 ews-dashboard-alert is-high">
                <div>
                    <div class="mb-1 fw-bold"><i class="fa fa-exclamation-circle me-1"></i> Periksa Kembali Isian Formulir</div>
                    <ul class="mb-0 ps-3 small">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        {{-- Clickable 6-Step Akila Stepper --}}
        <div class="akila-wizard-stepper" id="wizardStepper">
            <button type="button" class="akila-step-btn active" data-step="1"><span class="akila-step-num">1</span><span class="akila-step-text">Identitas</span></button>
            <button type="button" class="akila-step-btn" data-step="2"><span class="akila-step-num">2</span><span class="akila-step-text">Status</span></button>
            <button type="button" class="akila-step-btn" data-step="3"><span class="akila-step-num">3</span><span class="akila-step-text">Karir / Studi</span></button>
            <button type="button" class="akila-step-btn" data-step="4"><span class="akila-step-num">4</span><span class="akila-step-text">Pencarian</span></button>
            <button type="button" class="akila-step-btn" data-step="5"><span class="akila-step-num">5</span><span class="akila-step-text">Kompetensi</span></button>
            <button type="button" class="akila-step-btn" data-step="6"><span class="akila-step-num">6</span><span class="akila-step-text">Evaluasi &amp; AI</span></button>
        </div>
        <div class="akila-wizard-progress">
            <div class="akila-wizard-progress-bar" id="wizardProgressBar" style="width: 16.6%;"></div>
        </div>

        {{-- Wizard Card --}}
        <div class="akila-wizard-card">
            <form id="alumniForm" action="{{ route('new-tracer.update', $tracer->id) }}" method="POST" novalidate>
                @csrf
                @method('PUT')

                {{-- STEP 1: IDENTITAS --}}
                <div class="akila-wizard-section active" data-step="1">
                    <div class="pb-2 mb-4 border-bottom">
                        <h4 class="mb-1 fw-bold"><i class="fa fa-user-edit text-primary me-2"></i>Identitas Alumni</h4>
                        <div class="small text-muted">Data pribadi dan kontak aktif Anda</div>
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="nama" class="form-control" value="{{ old('nama', $tracer->nama) }}" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">Nomor WhatsApp / HP <span class="text-danger">*</span></label>
                            <input type="text" name="no_hp" class="form-control" value="{{ old('no_hp', $tracer->no_hp) }}" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">Email Aktif <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" value="{{ old('email', $tracer->email) }}" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">Tahun Lulus <span class="text-danger">*</span></label>
                            <select name="tahun_lulus" class="form-select" required>
                                @for($y = date('Y'); $y >= 2010; $y--)
                                    <option value="{{ $y }}" {{ old('tahun_lulus', $tracer->tahun_lulus) == $y ? 'selected' : '' }}>{{ $y }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">NIM</label>
                            <input type="text" name="nim" class="form-control" value="{{ old('nim', $tracer->nim) }}" readonly>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">Program Studi</label>
                            <input type="text" class="form-control" value="Teknik Informatika" readonly>
                            <input type="hidden" name="prodi" value="{{ old('prodi', $tracer->prodi ?? 'teknik_informatika') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Alamat Domisili Lengkap <span class="text-danger">*</span></label>
                            <textarea name="alamat" class="form-control" rows="3" required>{{ old('alamat', $tracer->alamat) }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- STEP 2: STATUS AKTIVITAS --}}
                <div class="akila-wizard-section" data-step="2">
                    <div class="pb-2 mb-4 border-bottom">
                        <h4 class="mb-1 fw-bold"><i class="fa fa-briefcase text-primary me-2"></i>Status Aktivitas Saat Ini</h4>
                        <div class="small text-muted">Pilih kondisi aktivitas atau pekerjaan utama Anda saat ini</div>
                    </div>
                    <div class="akila-status-grid">
                        @foreach([
                            ['val' => 'bekerja_full', 'title' => 'Bekerja', 'desc' => 'Karyawan full-time / part-time', 'icon' => 'fa-building text-success'],
                            ['val' => 'wirausaha', 'title' => 'Wirausaha', 'desc' => 'Memiliki usaha / bisnis mandiri', 'icon' => 'fa-store text-warning'],
                            ['val' => 'lanjutstudy', 'title' => 'Lanjut Studi', 'desc' => 'Melanjutkan pendidikan resmi (S2/S3/Profesi)', 'icon' => 'fa-graduation-cap text-primary'],
                            ['val' => 'belum_bekerja', 'title' => 'Belum Bekerja (Memungkinkan)', 'desc' => 'Belum memungkinkan / sedang mempersiapkan diri', 'icon' => 'fa-clock text-secondary'],
                            ['val' => 'tidak', 'title' => 'Tidak Bekerja / Mencari Kerja', 'desc' => 'Sedang aktif melamar pekerjaan baru', 'icon' => 'fa-search text-danger'],
                        ] as $opt)
                            <label class="akila-status-option {{ $status === $opt['val'] ? 'is-selected' : '' }}">
                                <input type="radio" name="bekerja" value="{{ $opt['val'] }}" {{ $status === $opt['val'] ? 'checked' : '' }} required>
                                <div class="shortcut-icon slate"><i class="fa {{ $opt['icon'] }}"></i></div>
                                <div>
                                    <div class="fw-bold">{{ $opt['title'] }}</div>
                                    <div class="small text-muted">{{ $opt['desc'] }}</div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- STEP 3: DETAIL KARIR / WIRAUSAHA / STUDI LANJUT --}}
                <div class="akila-wizard-section" data-step="3">
                    <div class="pb-2 mb-4 border-bottom">
                        <h4 class="mb-1 fw-bold"><i class="fa fa-layer-group text-primary me-2"></i>Detail Karir / Pendidikan</h4>
                        <div class="small text-muted">Menyesuaikan status aktivitas yang Anda pilih pada langkah sebelumnya</div>
                    </div>

                    {{-- Panel Bekerja --}}
                    <div id="working_details" class="step3-panel" style="display: none;">
                        @php $p = $tracer->pekerjaan; @endphp
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold">Nama Perusahaan / Instansi</label>
                                <input type="text" name="nama_perusahaan" class="form-control" value="{{ old('nama_perusahaan', $p->nama_perusahaan ?? '') }}">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold">Jabatan / Posisi</label>
                                <input type="text" name="jabatan" class="form-control" value="{{ old('jabatan', $p->jabatan ?? '') }}">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold">Pendapatan per Bulan (Rp)</label>
                                <input type="number" name="pendapatan" class="form-control" min="0" value="{{ old('pendapatan', $p->pendapatan ?? '') }}">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold">Masa Tunggu Kerja (Bulan)</label>
                                <input type="number" name="bulan_kerja" class="form-control" min="0" value="{{ old('bulan_kerja', $p->bulan_kerja ?? '') }}">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold">Tingkat Tempat Kerja</label>
                                @php $lvlP = old('tingkat_usaha_level', $p->tingkat_usaha_level ?? 'nasional'); @endphp
                                <select name="tingkat_usaha_level" class="form-select">
                                    <option value="lokal" {{ $lvlP === 'lokal' ? 'selected' : '' }}>Lokal / Wilayah</option>
                                    <option value="nasional" {{ $lvlP === 'nasional' ? 'selected' : '' }}>Nasional</option>
                                    <option value="multinasional" {{ $lvlP === 'multinasional' ? 'selected' : '' }}>Multinasional / Internasional</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold">Kota</label>
                                <input type="text" name="kota" class="form-control" value="{{ old('kota', $p->kota ?? '') }}">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold">Provinsi</label>
                                <input type="text" name="provinsi" class="form-control" value="{{ old('provinsi', $p->provinsi ?? '') }}">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold">Hubungan Bidang Studi</label>
                                @php $hub = old('hubungan_studi_pekerjaan', $p->hubungan_studi_pekerjaan ?? ''); @endphp
                                <select name="hubungan_studi_pekerjaan" class="form-select">
                                    <option value="">-- Pilih --</option>
                                    @foreach(['sangat_erat' => 'Sangat Erat', 'erat' => 'Erat', 'cukup_erat' => 'Cukup Erat', 'kurang_erat' => 'Kurang Erat', 'tidak_erat' => 'Tidak Sama Sekali'] as $k => $lbl)
                                        <option value="{{ $k }}" {{ $hub === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold">Kesesuaian Tingkat Pendidikan</label>
                                @php $ses = old('pendidikan_sesuai_pekerjaan', $p->pendidikan_sesuai_pekerjaan ?? ''); @endphp
                                <select name="pendidikan_sesuai_pekerjaan" class="form-select">
                                    <option value="">-- Pilih --</option>
                                    @foreach(['lebih_tinggi' => 'Setingkat Lebih Tinggi', 'sama' => 'Tingkat yang Sama', 'lebih_rendah' => 'Setingkat Lebih Rendah', 'tidak_perlu_pt' => 'Tidak Perlu Pendidikan Tinggi'] as $k => $lbl)
                                        <option value="{{ $k }}" {{ $ses === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold">Alamat Perusahaan</label>
                                <input type="text" name="alamat_pekerjaan" class="form-control" value="{{ old('alamat_pekerjaan', $p->alamat_pekerjaan ?? '') }}">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold">WhatsApp Atasan Langsung <small class="text-muted">(opsional, awalan +62)</small></label>
                                <input type="text" name="wa_atasan" class="form-control" placeholder="+6281234567890" value="{{ old('wa_atasan', $p->wa_atasan ?? '') }}">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold">Email Atasan Langsung</label>
                                <input type="email" name="email_atasan" class="form-control" placeholder="atasan@perusahaan.com" value="{{ old('email_atasan', $p->email_atasan ?? '') }}">
                            </div>
                        </div>
                    </div>

                    {{-- Panel Wirausaha --}}
                    <div id="wirausaha_details" class="step3-panel" style="display: none;">
                        @php $w = $tracer->wirausaha; @endphp
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold">Nama Usaha</label>
                                <input type="text" name="nama_usaha" class="form-control" value="{{ old('nama_usaha', $w->nama_usaha ?? '') }}">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold">Posisi / Peran</label>
                                @php $posW = old('posisi_usaha', $w->posisi_usaha ?? 'founder'); @endphp
                                <select name="posisi_usaha" class="form-select">
                                    @foreach(['founder' => 'Founder', 'co-founder' => 'Co-Founder', 'staff' => 'Staff', 'freelance' => 'Freelance'] as $k => $lbl)
                                        <option value="{{ $k }}" {{ $posW === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold">Skala / Tingkat Usaha</label>
                                @php $lvlW = old('tingkat_usaha_level', $w->tingkat_usaha_level ?? 'lokal'); @endphp
                                <select name="tingkat_usaha_level" class="form-select">
                                    <option value="lokal" {{ $lvlW === 'lokal' ? 'selected' : '' }}>Lokal</option>
                                    <option value="nasional" {{ $lvlW === 'nasional' ? 'selected' : '' }}>Nasional</option>
                                    <option value="multinasional" {{ $lvlW === 'multinasional' ? 'selected' : '' }}>Internasional</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold">Pendapatan Usaha per Bulan (Rp)</label>
                                <input type="number" name="pendapatan_usaha" class="form-control" min="0" value="{{ old('pendapatan_usaha', $w->pendapatan_usaha ?? '') }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Alamat Usaha</label>
                                <input type="text" name="alamat_usaha" class="form-control" value="{{ old('alamat_usaha', $w->alamat_usaha ?? '') }}">
                            </div>
                        </div>
                    </div>

                    {{-- Panel Lanjut Studi --}}
                    <div id="study_details" class="step3-panel" style="display: none;">
                        @php $edu = $tracer->pendidikan; @endphp
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold">Nama Universitas / Perguruan Tinggi</label>
                                <input type="text" name="universitas" class="form-control" value="{{ old('universitas', $edu->universitas ?? '') }}">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold">Program Studi Lanjut</label>
                                <input type="text" name="program_studi" class="form-control" value="{{ old('program_studi', $edu->program_studi ?? '') }}">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold">Sumber Biaya Studi</label>
                                @php $sb = old('sumber_biaya', $edu->sumber_biaya ?? 'biaya_sendiri'); @endphp
                                <select name="sumber_biaya" class="form-select">
                                    <option value="biaya_sendiri" {{ $sb === 'biaya_sendiri' ? 'selected' : '' }}>Biaya Sendiri</option>
                                    <option value="beasiswa_pemerintah" {{ $sb === 'beasiswa_pemerintah' ? 'selected' : '' }}>Beasiswa Pemerintah</option>
                                    <option value="beasiswa_swasta" {{ $sb === 'beasiswa_swasta' ? 'selected' : '' }}>Beasiswa Swasta</option>
                                    <option value="beasiswa_institusi" {{ $sb === 'beasiswa_institusi' ? 'selected' : '' }}>Beasiswa Institusi</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold">Tanggal Masuk</label>
                                <input type="date" name="tanggal_masuk" class="form-control" value="{{ old('tanggal_masuk', optional($edu?->tanggal_masuk)->format('Y-m-d')) }}">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold">Lokasi Universitas</label>
                                <input type="text" name="lokasi_universitas" class="form-control" value="{{ old('lokasi_universitas', $edu->lokasi_universitas ?? '') }}">
                            </div>
                        </div>
                    </div>

                    {{-- Panel Belum/Tidak Bekerja --}}
                    <div id="no_details" class="py-4 text-center step3-panel" style="display: none;">
                        <div class="mx-auto mb-3 shortcut-icon emerald" style="width: 56px; height: 56px; font-size: 1.4rem;">
                            <i class="fa fa-check-circle"></i>
                        </div>
                        <h5 class="mb-1 fw-bold">Tidak Ada Detail Pekerjaan Tambahan</h5>
                        <p class="mb-0 text-muted small">Silakan lanjutkan ke langkah berikutnya untuk mengisi pencarian kerja, kompetensi, dan evaluasi pembelajaran.</p>
                    </div>
                </div>

                {{-- STEP 4: PENCARIAN KERJA --}}
                <div class="akila-wizard-section" data-step="4">
                    <div class="pb-2 mb-4 border-bottom">
                        <h4 class="mb-1 fw-bold"><i class="fa fa-search text-primary me-2"></i>Proses Pencarian Kerja</h4>
                        <div class="small text-muted">Riwayat usaha mencari pekerjaan sebelum maupun sesudah lulus</div>
                    </div>
                    @php $pk = $tracer->pencarianKerja; @endphp
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">Kapan Anda mulai mencari pekerjaan?</label>
                            @php $waktu = old('waktu_cari_kerja', $pk->waktu_cari_kerja ?? 'sebelum_lulus'); @endphp
                            <select name="waktu_cari_kerja" class="form-select">
                                <option value="sebelum_lulus" {{ $waktu === 'sebelum_lulus' ? 'selected' : '' }}>Sebelum Lulus</option>
                                <option value="setelah_lulus" {{ $waktu === 'setelah_lulus' ? 'selected' : '' }}>Setelah Lulus</option>
                                <option value="tidak_mencari" {{ $waktu === 'tidak_mencari' ? 'selected' : '' }}>Tidak Mencari Kerja</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">Jumlah Perusahaan yang Dilamar</label>
                            <input type="number" name="jumlah_perusahaan_lamar" class="form-control" min="0" value="{{ old('jumlah_perusahaan_lamar', $pk->jumlah_perusahaan_lamar ?? 0) }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">Jumlah Perusahaan yang Merespons</label>
                            <input type="number" name="jumlah_perusahaan_respon" class="form-control" min="0" value="{{ old('jumlah_perusahaan_respon', $pk->jumlah_perusahaan_respon ?? 0) }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">Jumlah Undangan Wawancara</label>
                            <input type="number" name="jumlah_perusahaan_wawancara" class="form-control" min="0" value="{{ old('jumlah_perusahaan_wawancara', $pk->jumlah_perusahaan_wawancara ?? 0) }}">
                        </div>
                    </div>
                </div>

                {{-- STEP 5: KOMPETENSI --}}
                <div class="akila-wizard-section" data-step="5">
                    <div class="pb-2 mb-4 border-bottom">
                        <h4 class="mb-1 fw-bold"><i class="fa fa-chart-bar text-primary me-2"></i>Analisis Kompetensi Lulusan</h4>
                        <div class="small text-muted">Bandingkan tingkat penguasaan kompetensi Anda saat lulus (Point A) dan saat ini (Point B)</div>
                    </div>
                    <div class="table-responsive">
                        <table class="table mb-0 align-middle table-bordered student-detail-table">
                            <thead class="table-light">
                                <tr>
                                    <th>Aspek Kompetensi</th>
                                    <th style="min-width: 170px;">Saat Lulus (Point A)</th>
                                    <th style="min-width: 170px;">Saat Ini (Point B)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($kompAspek as $key => $label)
                                    @php
                                        $valAwal = old($key . '_awal', $tracer->kompetensi?->{$key . '_awal'} ?? 'baik');
                                        $valSkrg = old($key . '_sekarang', $tracer->kompetensi?->{$key . '_sekarang'} ?? 'baik');
                                    @endphp
                                    <tr>
                                        <td class="fw-semibold">{!! $label !!}</td>
                                        <td>
                                            <select name="{{ $key }}_awal" class="form-select form-select-sm">
                                                @foreach($ratingOptions as $val => $text)
                                                    <option value="{{ $val }}" {{ $valAwal === $val ? 'selected' : '' }}>{{ $text }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <select name="{{ $key }}_sekarang" class="form-select form-select-sm">
                                                @foreach($ratingOptions as $val => $text)
                                                    <option value="{{ $val }}" {{ $valSkrg === $val ? 'selected' : '' }}>{{ $text }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- STEP 6: EVALUASI PEMBELAJARAN, AI TRANSKRIP & SARAN --}}
                <div class="akila-wizard-section" data-step="6">
                    <div class="pb-2 mb-4 border-bottom">
                        <h4 class="mb-1 fw-bold"><i class="fa fa-clipboard-check text-primary me-2"></i>Evaluasi Pembelajaran &amp; Saran</h4>
                        <div class="small text-muted">Penilaian metode pembelajaran di Prodi Teknik Informatika &amp; pembaruan rekomendasi AI</div>
                    </div>

                    @php $ev = $tracer->evaluasiPendidikan; @endphp
                    <div class="mb-4 row g-3">
                        @foreach($evMetode as $field => $title)
                            @php $evVal = old($field, $ev?->{$field} ?? 'baik'); @endphp
                            <div class="col-12 col-sm-6 col-lg-3">
                                <label class="form-label fw-semibold small">{{ $title }}</label>
                                <select name="{{ $field }}" class="form-select">
                                    @foreach($ratingOptions as $val => $text)
                                        <option value="{{ $val }}" {{ $evVal === $val ? 'selected' : '' }}>{{ $text }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                    </div>

                    <div id="ai_dropzone" class="mb-4 ai-dropzone">
                        <div id="ai_loading" class="ai-loading-overlay d-none">
                            <button type="button" id="close_ai_loading" class="top-0 m-3 btn-close position-absolute end-0" aria-label="Close"></button>
                            <div class="mb-2 spinner-border text-primary" role="status"></div>
                            <h6 class="mb-1 fw-bold">AI Sedang Menganalisis Transkrip Nilai...</h6>
                            <p id="ai_status_text" class="mb-0 small text-muted">Mohon tunggu sebentar</p>
                            <div class="ai-stage-pills">
                                <span id="ai_stage_1" class="ai-stage-pill active"><i class="fa fa-file-pdf"></i> 1. Ekstraksi PDF</span>
                                <span id="ai_stage_2" class="ai-stage-pill"><i class="fa fa-database"></i> 2. Simpan Nilai</span>
                                <span id="ai_stage_3" class="ai-stage-pill"><i class="fa fa-robot"></i> 3. Prediksi Karir</span>
                            </div>
                        </div>

                        <div class="ai-upload-icon-wrap">
                            <i class="fa fa-file-pdf"></i>
                            <span class="ai-upload-sparkle"><i class="fa fa-magic"></i></span>
                        </div>
                        <h5 class="mb-1 fw-bold">Analisis Karir AI dari Transkrip Nilai</h5>
                        <p class="mx-auto mb-0 small text-muted" style="max-width: 520px;">
                            Tarik &amp; lepas file PDF transkrip nilai Anda ke area ini atau klik tombol di bawah untuk mendapatkan rekomendasi karir TI yang paling sesuai.
                        </p>

                        <input type="file" name="transcript" id="transcript_input" class="d-none" accept=".pdf">

                        <div class="ai-upload-actions">
                            <label for="transcript_input" class="mb-0 ai-upload-btn">
                                <i class="fa fa-cloud-upload-alt"></i> Pilih File Transkrip PDF
                            </label>
                            <div id="selected_transcript_chip" class="ai-file-pill d-none">
                                <i class="fa fa-check-circle text-success"></i>
                                <span id="selected_transcript_name" class="file-name"></span>
                            </div>
                        </div>
                    </div>

                    <div id="prediction_results" style="display: none;" class="mb-4 ai-career-showcase">
                        <div class="ai-career-header">
                            <div class="gap-3 d-flex align-items-center">
                                <span class="ai-header-badge"><i class="fa fa-robot"></i></span>
                                <div>
                                    <div class="fw-bold fs-6">Rekomendasi Karir AI Berdasarkan Transkrip</div>
                                    <div class="small text-white-50">Pemetaan otomatis kekuatan nilai mata kuliah ke profil profesi TI</div>
                                </div>
                            </div>
                            <button type="button" id="btn_copy_ai_result" class="ai-copy-btn">
                                <i class="fa fa-copy"></i> Salin Rekomendasi
                            </button>
                        </div>
                        <div class="ai-career-body">
                            <div id="prediction_text" data-initial-prediction="{{ $latestPrediction->hasil ?? '' }}"></div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold"><i class="fa fa-comment-dots text-primary me-1"></i> Saran &amp; Masukan untuk Program Studi</label>
                        <textarea name="saran" class="form-control" rows="4" placeholder="Tuliskan masukan Anda untuk peningkatan kurikulum dan layanan alumni...">{{ old('saran', $tracer->saran ?? '') }}</textarea>
                    </div>
                </div>

                {{-- Footer Navigation --}}
                <div class="akila-wizard-footer">
                    <button type="button" class="btn-wiz btn-wiz-prev btn-prev">
                        <span class="wiz-icon"><i class="fa fa-arrow-left"></i></span>
                        <span>Sebelumnya</span>
                    </button>
                    <div class="akila-wizard-footer-right">
                        <button type="button" class="btn-wiz btn-wiz-next btn-next">
                            <span>Selanjutnya</span>
                            <span class="wiz-icon"><i class="fa fa-arrow-right"></i></span>
                        </button>
                        <button type="submit" class="btn-wiz btn-wiz-save btn-submit" style="display: none;">
                            <span class="wiz-icon"><i class="fa fa-save"></i></span>
                            <span class="btn-submit-label">Simpan Perubahan</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</main>
@endsection

@push('scripts')
<script src="{{ asset('js/gemini-integration.js') }}?v=3"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('alumniForm');
    const sections = document.querySelectorAll('.akila-wizard-section');
    const stepBtns = document.querySelectorAll('.akila-step-btn');
    const progressBar = document.getElementById('wizardProgressBar');
    const btnPrev = document.querySelector('.btn-prev');
    const btnNext = document.querySelector('.btn-next');
    const btnSubmit = document.querySelector('.btn-submit');
    let currentStep = 1;
    const totalSteps = sections.length;

    function showStep(step) {
        currentStep = Math.max(1, Math.min(totalSteps, step));
        sections.forEach(sec => sec.classList.toggle('active', Number(sec.dataset.step) === currentStep));
        stepBtns.forEach(btn => {
            const s = Number(btn.dataset.step);
            const numEl = btn.querySelector('.akila-step-num');
            btn.classList.toggle('active', s === currentStep);
            btn.classList.toggle('completed', s < currentStep);
            if (numEl) numEl.innerHTML = s < currentStep ? '<i class="fa fa-check"></i>' : s;
        });
        if (progressBar) progressBar.style.width = ((currentStep / totalSteps) * 100) + '%';
        if (btnPrev) {
            btnPrev.style.visibility = currentStep === 1 ? 'hidden' : 'visible';
            btnPrev.classList.toggle('is-hidden-step1', currentStep === 1);
        }
        if (btnNext) btnNext.style.display = currentStep === totalSteps ? 'none' : 'inline-flex';
        if (btnSubmit) btnSubmit.style.display = currentStep === totalSteps ? 'inline-flex' : 'none';
        const viewport = document.getElementById('alumni-scroll-viewport');
        if (viewport) viewport.scrollTo({ top: 0, behavior: 'smooth' });
    }

    form?.addEventListener('submit', function () {
        if (btnSubmit) {
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm"></span><span>Menyimpan...</span>';
        }
    });

    function toggleDetails() {
        const selected = document.querySelector('input[name="bekerja"]:checked')?.value;
        document.querySelectorAll('.akila-status-option').forEach(opt => {
            opt.classList.toggle('is-selected', opt.querySelector('input')?.checked);
        });
        const panels = {
            working_details: selected === 'bekerja_full',
            wirausaha_details: selected === 'wirausaha',
            study_details: selected === 'lanjutstudy',
            no_details: selected === 'belum_bekerja' || selected === 'tidak',
        };
        Object.entries(panels).forEach(([id, show]) => {
            const el = document.getElementById(id);
            if (!el) return;
            el.style.display = show ? 'block' : 'none';
            el.querySelectorAll('input, select, textarea').forEach(ctrl => {
                ctrl.disabled = !show;
            });
        });
    }

    stepBtns.forEach(btn => btn.addEventListener('click', () => showStep(Number(btn.dataset.step))));
    btnPrev?.addEventListener('click', () => showStep(currentStep - 1));
    btnNext?.addEventListener('click', () => showStep(currentStep + 1));
    document.querySelectorAll('input[name="bekerja"]').forEach(r => r.addEventListener('change', toggleDetails));

    toggleDetails();
    showStep(1);
});
</script>
@endpush
