@extends('layout')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/student-dashboard.css') }}?v=3">
@endpush

@section('content')
@php
    $statusLabels = [
        'bekerja_full'  => ['label' => 'Bekerja (Full / Part Time)', 'badge' => 'st-green', 'icon' => 'fa-briefcase'],
        'wirausaha'     => ['label' => 'Wirausaha', 'badge' => 'st-amber', 'icon' => 'fa-store'],
        'lanjutstudy'   => ['label' => 'Lanjut Studi', 'badge' => 'st-blue', 'icon' => 'fa-graduation-cap'],
        'belum_bekerja' => ['label' => 'Memungkinkan / Belum Bekerja', 'badge' => 'st-slate', 'icon' => 'fa-search'],
        'tidak'         => ['label' => 'Tidak Bekerja / Sedang Mencari', 'badge' => 'st-red', 'icon' => 'fa-clock'],
    ];
    $currentStatus = $statusLabels[$tracer->status_pekerjaan] ?? ['label' => ucfirst(str_replace('_', ' ', $tracer->status_pekerjaan ?? '-')), 'badge' => 'st-slate', 'icon' => 'fa-user'];

    $initials = collect(explode(' ', trim($tracer->nama ?? 'AL')))
        ->filter()
        ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
        ->take(2)
        ->join('');

    $formatRating = function ($val) {
        if ($val === null || $val === '') return '-';
        $map = [
            'sangat_baik'  => 'Sangat Baik (5/5)',
            'baik'         => 'Baik (4/5)',
            'cukup'        => 'Cukup (3/5)',
            'kurang_baik'  => 'Kurang Baik (2/5)',
            'tidak_baik'   => 'Tidak Baik (1/5)',
            'sangat_besar' => 'Sangat Besar (5/5)',
            'besar'        => 'Besar (4/5)',
            'cukup_besar'  => 'Cukup Besar (3/5)',
            'kurang_besar' => 'Kurang (2/5)',
            'tidak_sama_sekali' => 'Tidak Sama Sekali (1/5)',
            'sangat_tinggi' => 'Sangat Tinggi (5)',
            'tinggi'        => 'Tinggi (4)',
            'rendah'        => 'Rendah (2)',
            'sangat_rendah' => 'Sangat Rendah (1)',
        ];
        if (is_numeric($val)) return $val . ' / 5';
        return $map[strtolower((string) $val)] ?? ucfirst(str_replace('_', ' ', (string) $val));
    };

    $prodiLabel = str_contains(strtolower($tracer->prodi ?? ''), 'informatika') || empty($tracer->prodi)
        ? 'Teknik Informatika'
        : ucwords(str_replace('_', ' ', $tracer->prodi));
@endphp

<main id="main-container">
    <div class="akila-page-wrap student-detail-shell">
        {{-- Breadcrumb & Actions --}}
        <div class="gap-3 mb-4 d-flex flex-column flex-xl-row justify-content-between align-items-xl-center">
            <div>
                <div class="akila-breadcrumb">
                    <a href="{{ route('dashboard') }}">Dashboard</a>
                    <span class="sep">&rsaquo;</span>
                    <span class="active">Kuesioner Tracer Saya</span>
                </div>
                <h1 class="mb-1 h4 fw-bold">Laporan Hasil Tracer Study</h1>
                <p class="mb-0 text-muted small">Data historis kontribusi alumni untuk pemetaan karir dan akreditasi program studi</p>
            </div>

            <div class="flex-wrap gap-2 akila-header-actions d-flex">
                <a href="{{ route('dashboard') }}" class="btn-akila-outline">
                    <i class="fa fa-arrow-left"></i> Dashboard
                </a>
                <a href="{{ route('alumni.evaluasi-atasan') }}" class="btn-akila-outline">
                    <i class="fa fa-building"></i> Evaluasi Atasan
                </a>
                <a href="{{ route('profile.cv') }}" class="btn-akila-outline">
                    <i class="fa fa-file-alt"></i> Cetak CV ATS
                </a>
                <a href="{{ route('new-tracer.edit') }}" class="btn-akila-dark">
                    <i class="fa fa-edit"></i> Edit Data Tracer
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="ews-dashboard-alert is-safe mb-4">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa fa-check-circle fs-5"></i>
                    <span class="fw-semibold">{{ session('success') }}</span>
                </div>
            </div>
        @endif

        {{-- Profile Summary Detail Card (Akila Style) --}}
        <div class="mb-4 akila-detail-card">
            <div class="akila-detail-top">
                <div class="akila-detail-identity">
                    <div class="akila-detail-icon fw-bold fs-4">{{ $initials ?: 'AL' }}</div>
                    <div>
                        <div class="akila-detail-title-row">
                            <h2 class="akila-detail-title">{{ strtoupper($tracer->nama ?? '-') }}</h2>
                            <span class="akila-status-dot-badge {{ $currentStatus['badge'] }}">
                                <i class="fa {{ $currentStatus['icon'] }} me-1"></i> {{ $currentStatus['label'] }}
                            </span>
                            <span class="akila-status-dot-badge st-green">Terverifikasi</span>
                        </div>
                        <div class="mt-1 text-muted small">
                            NIM: <strong>{{ $tracer->nim ?? '-' }}</strong> &bull;
                            {{ $prodiLabel }} &bull;
                            Angkatan / Lulus: <strong>{{ $tracer->tahun_lulus ?? '-' }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="akila-meta-grid student-meta-grid">
                <div class="akila-meta-box">
                    <div class="akila-meta-label">Program Studi</div>
                    <div class="akila-meta-value">{{ $prodiLabel }}</div>
                </div>
                <div class="akila-meta-box">
                    <div class="akila-meta-label">Tahun Lulus</div>
                    <div class="akila-meta-value">{{ $tracer->tahun_lulus ?? '-' }}</div>
                </div>
                <div class="akila-meta-box">
                    <div class="akila-meta-label">Tanggal Pengisian</div>
                    <div class="akila-meta-value">
                        {{ $tracer->created_at ? $tracer->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB' : '-' }}
                    </div>
                </div>
                <div class="akila-meta-box">
                    <div class="akila-meta-label">Terakhir Diperbarui</div>
                    <div class="akila-meta-value">
                        {{ $tracer->updated_at ? $tracer->updated_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB' : '-' }}
                    </div>
                </div>
                <div class="akila-meta-box">
                    <div class="akila-meta-label">Status Kuesioner</div>
                    <div class="akila-meta-value text-success"><i class="fa fa-check-circle me-1"></i> Selesai</div>
                </div>
            </div>
        </div>

        {{-- Tabbed Details Card (Akila Tabs) --}}
        <div class="akila-tabs-card">
            <ul class="px-3 pt-2 nav nav-tabs akila-tabs-nav student-tabs-nav" id="tracerDetailTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="akila-tab-btn active" id="tab-identitas" data-bs-toggle="tab" data-bs-target="#pane-identitas" type="button" role="tab">
                        <i class="fa fa-address-card me-1"></i> Identitas &amp; Kontak
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="akila-tab-btn" id="tab-karir" data-bs-toggle="tab" data-bs-target="#pane-karir" type="button" role="tab">
                        <i class="fa fa-briefcase me-1"></i> Karir &amp; Studi Lanjut
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="akila-tab-btn" id="tab-kompetensi" data-bs-toggle="tab" data-bs-target="#pane-kompetensi" type="button" role="tab">
                        <i class="fa fa-chart-bar me-1"></i> Kompetensi &amp; Evaluasi
                    </button>
                </li>
            </ul>

            <div class="p-3 p-md-4 tab-content">
                {{-- TAB 1: IDENTITAS & KONTAK --}}
                <div class="tab-pane fade show active" id="pane-identitas" role="tabpanel">
                    <div class="row g-3">
                        <div class="col-12 col-md-6 col-xl-4">
                            <div class="gap-3 p-3 akila-meta-box d-flex align-items-center">
                                <div class="shortcut-icon blue"><i class="fa fa-envelope"></i></div>
                                <div class="overflow-hidden" style="min-width: 0;">
                                    <div class="akila-meta-label">Email Aktif</div>
                                    <div class="akila-meta-value text-truncate">{{ $tracer->email ?? '-' }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-md-6 col-xl-4">
                            <div class="gap-3 p-3 akila-meta-box d-flex align-items-center">
                                <div class="shortcut-icon emerald"><i class="fab fa-whatsapp"></i></div>
                                <div style="min-width: 0;">
                                    <div class="akila-meta-label">WhatsApp / HP</div>
                                    <div class="akila-meta-value">{{ $tracer->no_hp ?? '-' }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-md-6 col-xl-4">
                            <div class="gap-3 p-3 akila-meta-box d-flex align-items-center">
                                <div class="shortcut-icon rose"><i class="fa fa-map-marker-alt"></i></div>
                                <div style="min-width: 0;">
                                    <div class="akila-meta-label">Alamat Domisili</div>
                                    <div class="akila-meta-value">{{ $tracer->alamat ?? '-' }}</div>
                                </div>
                            </div>
                        </div>

                        @if(!empty($tracer->saran))
                            <div class="col-12">
                                <div class="mb-0 ews-dashboard-alert is-medium">
                                    <div>
                                        <div class="mb-1 small fw-bold"><i class="fa fa-comment-dots me-1"></i> Saran untuk Program Studi</div>
                                        <div class="small">{{ $tracer->saran }}</div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- TAB 2: KARIR / WIRAUSAHA / STUDI LANJUT / PENCARIAN KERJA --}}
                <div class="tab-pane fade" id="pane-karir" role="tabpanel">
                    @if($tracer->status_pekerjaan === 'bekerja_full' && $tracer->pekerjaan)
                        @php $p = $tracer->pekerjaan; @endphp
                        <h5 class="mb-3 fw-bold"><i class="fa fa-briefcase text-success me-2"></i>Detail Pekerjaan Saat Ini</h5>
                        <div class="mb-4 row g-3">
                            <div class="col-12 col-sm-6 col-xl-4"><div class="akila-meta-box"><div class="akila-meta-label">Perusahaan / Instansi</div><div class="akila-meta-value">{{ $p->nama_perusahaan ?? '-' }}</div></div></div>
                            <div class="col-12 col-sm-6 col-xl-4"><div class="akila-meta-box"><div class="akila-meta-label">Jabatan / Posisi</div><div class="akila-meta-value">{{ $p->jabatan ?? '-' }}</div></div></div>
                            <div class="col-12 col-sm-6 col-xl-4"><div class="akila-meta-box"><div class="akila-meta-label">Skala / Tingkat Usaha</div><div class="akila-meta-value">{{ ucfirst(str_replace('_', ' ', $p->tingkat_usaha_level ?? '-')) }}</div></div></div>
                            <div class="col-12 col-sm-6 col-xl-4"><div class="akila-meta-box"><div class="akila-meta-label">Pendapatan per Bulan</div><div class="akila-meta-value">Rp {{ number_format($p->pendapatan ?? 0, 0, ',', '.') }}</div></div></div>
                            <div class="col-12 col-sm-6 col-xl-4"><div class="akila-meta-box"><div class="akila-meta-label">Masa Tunggu Kerja</div><div class="akila-meta-value">{{ $p->bulan_kerja ?? '-' }} Bulan</div></div></div>
                            <div class="col-12 col-sm-6 col-xl-4"><div class="akila-meta-box"><div class="akila-meta-label">Lokasi Kerja</div><div class="akila-meta-value">{{ collect([$p->kota, $p->provinsi])->filter()->join(', ') ?: ($p->alamat_pekerjaan ?? '-') }}</div></div></div>
                            <div class="col-12 col-md-6"><div class="akila-meta-box"><div class="akila-meta-label">Hubungan Bidang Studi</div><div class="akila-meta-value">{{ ucfirst(str_replace('_', ' ', $p->hubungan_studi_pekerjaan ?? '-')) }}</div></div></div>
                            <div class="col-12 col-md-6"><div class="akila-meta-box"><div class="akila-meta-label">Kesesuaian Tingkat Pendidikan</div><div class="akila-meta-value">{{ ucfirst(str_replace('_', ' ', $p->pendidikan_sesuai_pekerjaan ?? '-')) }}</div></div></div>
                        </div>
                    @elseif($tracer->status_pekerjaan === 'wirausaha' && $tracer->wirausaha)
                        @php $w = $tracer->wirausaha; @endphp
                        <h5 class="mb-3 fw-bold"><i class="fa fa-store text-warning me-2"></i>Detail Wirausaha / Usaha Mandiri</h5>
                        <div class="mb-4 row g-3">
                            <div class="col-12 col-sm-6 col-xl-4"><div class="akila-meta-box"><div class="akila-meta-label">Nama Usaha</div><div class="akila-meta-value">{{ $w->nama_usaha ?? '-' }}</div></div></div>
                            <div class="col-12 col-sm-6 col-xl-4"><div class="akila-meta-box"><div class="akila-meta-label">Posisi / Peran</div><div class="akila-meta-value">{{ $w->posisi_usaha ?? '-' }}</div></div></div>
                            <div class="col-12 col-sm-6 col-xl-4"><div class="akila-meta-box"><div class="akila-meta-label">Tingkat Usaha</div><div class="akila-meta-value">{{ ucfirst(str_replace('_', ' ', $w->tingkat_usaha_level ?? '-')) }}</div></div></div>
                            <div class="col-12 col-sm-6 col-xl-4"><div class="akila-meta-box"><div class="akila-meta-label">Pendapatan Usaha</div><div class="akila-meta-value">Rp {{ number_format($w->pendapatan_usaha ?? 0, 0, ',', '.') }}</div></div></div>
                            <div class="col-12 col-xl-8"><div class="akila-meta-box"><div class="akila-meta-label">Alamat Usaha</div><div class="akila-meta-value">{{ $w->alamat_usaha ?? '-' }}</div></div></div>
                        </div>
                    @elseif($tracer->status_pekerjaan === 'lanjutstudy' && $tracer->pendidikan)
                        @php $edu = $tracer->pendidikan; @endphp
                        <h5 class="mb-3 fw-bold"><i class="fa fa-graduation-cap text-primary me-2"></i>Detail Pendidikan Lanjut</h5>
                        <div class="mb-4 row g-3">
                            <div class="col-12 col-md-6"><div class="akila-meta-box"><div class="akila-meta-label">Perguruan Tinggi / Universitas</div><div class="akila-meta-value">{{ $edu->universitas ?? '-' }}</div></div></div>
                            <div class="col-12 col-md-6"><div class="akila-meta-box"><div class="akila-meta-label">Program Studi Lanjut</div><div class="akila-meta-value">{{ $edu->program_studi ?? '-' }}</div></div></div>
                            <div class="col-12 col-sm-6 col-xl-4"><div class="akila-meta-box"><div class="akila-meta-label">Sumber Biaya Studi</div><div class="akila-meta-value">{{ ucfirst(str_replace('_', ' ', $edu->sumber_biaya ?? '-')) }}</div></div></div>
                            <div class="col-12 col-sm-6 col-xl-4"><div class="akila-meta-box"><div class="akila-meta-label">Tanggal Masuk</div><div class="akila-meta-value">{{ $edu->tanggal_masuk ? $edu->tanggal_masuk->format('d M Y') : '-' }}</div></div></div>
                            <div class="col-12 col-sm-6 col-xl-4"><div class="akila-meta-box"><div class="akila-meta-label">Lokasi Universitas</div><div class="akila-meta-value">{{ $edu->lokasi_universitas ?? '-' }}</div></div></div>
                        </div>
                    @endif

                    @if($tracer->pencarianKerja)
                        @php $pk = $tracer->pencarianKerja; @endphp
                        <h6 class="mb-3 fw-bold text-muted text-uppercase small">Riwayat Pencarian Kerja</h6>
                        <div class="row g-3">
                            <div class="col-12 col-sm-6 col-lg-3"><div class="akila-meta-box"><div class="akila-meta-label">Waktu Mulai Mencari</div><div class="akila-meta-value">{{ ucfirst(str_replace('_', ' ', $pk->waktu_cari_kerja ?? '-')) }}</div></div></div>
                            <div class="col-12 col-sm-6 col-lg-3"><div class="akila-meta-box"><div class="akila-meta-label">Lamaran Dikirim</div><div class="akila-meta-value">{{ $pk->jumlah_perusahaan_lamar ?? 0 }} Perusahaan</div></div></div>
                            <div class="col-12 col-sm-6 col-lg-3"><div class="akila-meta-box"><div class="akila-meta-label">Merespons Lamaran</div><div class="akila-meta-value">{{ $pk->jumlah_perusahaan_respon ?? 0 }} Perusahaan</div></div></div>
                            <div class="col-12 col-sm-6 col-lg-3"><div class="akila-meta-box"><div class="akila-meta-label">Undangan Wawancara</div><div class="akila-meta-value">{{ $pk->jumlah_perusahaan_wawancara ?? 0 }} Kali</div></div></div>
                        </div>
                    @endif

                    @if(!$tracer->pekerjaan && !$tracer->wirausaha && !$tracer->pendidikan && !$tracer->pencarianKerja)
                        <div class="py-4 text-center text-muted">
                            <i class="mb-2 fa fa-info-circle fs-3 d-block"></i>
                            Belum ada detail tambahan untuk status karir ini. Klik <strong>Edit Data Tracer</strong> jika ingin memperbarui.
                        </div>
                    @endif
                </div>

                {{-- TAB 3: KOMPETENSI & EVALUASI PEMBELAJARAN --}}
                <div class="tab-pane fade" id="pane-kompetensi" role="tabpanel">
                    @if(!$tracer->kompetensi && !$tracer->evaluasiPendidikan)
                        <div class="py-5 text-center">
                            <div class="mx-auto mb-3 shortcut-icon blue" style="width: 56px; height: 56px; font-size: 1.4rem;">
                                <i class="fa fa-chart-bar"></i>
                            </div>
                            <h5 class="fw-bold mb-1">Data Kompetensi &amp; Evaluasi Belum Tersedia</h5>
                            <p class="text-muted small mb-3">
                                Data kompetensi lulusan atau evaluasi metode pembelajaran belum tersimpan pada riwayat tracer Anda.
                            </p>
                            <a href="{{ route('new-tracer.edit') }}" class="btn-akila-dark">
                                <i class="fa fa-edit"></i> Lengkapi di Perbarui Data
                            </a>
                        </div>
                    @else
                        @if($tracer->kompetensi)
                            @php
                                $komp = $tracer->kompetensi;
                                $kompItems = [
                                    ['Etika', $komp->etika_awal, $komp->etika_sekarang],
                                    ['Keahlian Bidang Ilmu', $komp->keahlian_awal, $komp->keahlian_sekarang],
                                    ['Bahasa Inggris', $komp->bahasa_inggris_awal, $komp->bahasa_inggris_sekarang],
                                    ['Teknologi Informasi', $komp->teknologi_awal, $komp->teknologi_sekarang],
                                    ['Kerja Sama Tim', $komp->kerjasama_awal, $komp->kerjasama_sekarang],
                                    ['Komunikasi', $komp->komunikasi_awal, $komp->komunikasi_sekarang],
                                    ['Pengembangan Diri', $komp->pengembangan_awal, $komp->pengembangan_sekarang],
                                ];
                            @endphp
                            <h5 class="mb-3 fw-bold">Perbandingan Kompetensi Lulusan</h5>
                            <div class="mb-4 table-responsive">
                                <table class="table mb-0 align-middle table-bordered student-detail-table">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Aspek Kompetensi</th>
                                            <th>Saat Lulus (Point A)</th>
                                            <th>Saat Ini di Dunia Kerja / Studi (Point B)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($kompItems as [$aspect, $awal, $skrg])
                                            <tr>
                                                <td class="fw-semibold">{{ $aspect }}</td>
                                                <td>{{ $formatRating($awal) }}</td>
                                                <td class="fw-semibold text-primary">{{ $formatRating($skrg) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="ews-dashboard-alert mb-4">
                                <span class="small">Data penilaian kompetensi belum dilengkapi.</span>
                                <a href="{{ route('new-tracer.edit') }}" class="btn btn-sm btn-primary">Lengkapi Sekarang</a>
                            </div>
                        @endif

                        @if($tracer->evaluasiPendidikan)
                            @php $ev = $tracer->evaluasiPendidikan; @endphp
                            <h5 class="mb-3 fw-bold">Evaluasi Penekanan Metode Pembelajaran</h5>
                            <div class="row g-3">
                                @foreach([
                                    'Perkuliahan' => $ev->perkuliahan,
                                    'Praktikum' => $ev->praktikum,
                                    'Demonstrasi' => $ev->demonstrasi,
                                    'Partisipasi Riset' => $ev->riset,
                                    'Magang' => $ev->magang,
                                    'Kerja Lapangan' => $ev->kerja_lapangan,
                                    'Diskusi' => $ev->diskusi,
                                ] as $metode => $nilai)
                                    <div class="col-12 col-sm-6 col-lg-3">
                                        <div class="akila-meta-box">
                                            <div class="akila-meta-label">{{ $metode }}</div>
                                            <div class="akila-meta-value">{{ $formatRating($nilai) }}</div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="ews-dashboard-alert mb-0">
                                <span class="small">Data evaluasi metode pembelajaran belum dilengkapi.</span>
                                <a href="{{ route('new-tracer.edit') }}" class="btn btn-sm btn-primary">Lengkapi Sekarang</a>
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
</main>
@endsection
