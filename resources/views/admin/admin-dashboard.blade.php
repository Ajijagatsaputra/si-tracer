@extends('layouts.admin')

@php
    $statusLabels = [
        'bekerja_full' => ['Bekerja', 'pill-low'],
        'wirausaha' => ['Wirausaha', 'pill-medium'],
        'lanjutstudy' => ['Lanjut Studi', 'pill-slate'],
        'belum_bekerja' => ['Belum Bekerja', 'pill-slate'],
        'tidak' => ['Mencari Kerja', 'pill-high'],
    ];
    $riskPill = ['HIGH' => ['Tinggi', 'pill-high'], 'MEDIUM' => ['Waspada', 'pill-medium'], 'LOW' => ['Aman', 'pill-low']];
    $reviewLabel = ['PENDING' => 'Menunggu Tinjauan', 'REVIEWED' => 'Sudah Ditinjau', 'REFERRED' => 'Dirujuk DPA/Prodi', 'CLOSED' => 'Selesai'];
    $riskTotal = max($risk['total'], 1);
    $needsAction = $risk['pending_review'] + $risk['referred'] + $career['pending_loker'];
    $careerItems = [
        ['Bekerja', '#10b981'], ['Wirausaha', '#f59e0b'], ['Lanjut Studi', '#3b82f6'],
        ['Belum Bekerja', '#ef4444'], ['Tidak Bekerja', '#64748b'],
    ];
    $chartLabels = array_column($careerItems, 0);
    $chartColors = array_column($careerItems, 1);
    $chartValues = array_map(fn ($c) => $statistikAlumni[$c[0]]['jumlah'] ?? 0, $careerItems);
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}?v=1">
@endpush

@section('content')
<div class="adm-shell">

    {{-- 1. HERO --}}
    <div class="adm-hero">
        <div class="adm-hero-inner d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <span class="adm-badge"><i class="fa fa-shield-alt"></i> Panel Admin Tracer Study</span>
                    <span class="adm-badge">T.A {{ $selectedTA ?? 'Aktif' }}</span>
                    @if($needsAction > 0)
                        <span class="adm-badge warn"><i class="fa fa-bell"></i> {{ $needsAction }} item perlu ditindaklanjuti</span>
                    @else
                        <span class="adm-badge ok"><i class="fa fa-check-circle"></i> Semua tugas terkendali</span>
                    @endif
                </div>
                <h1 class="h3 fw-bold text-white mb-1">Selamat Datang, {{ Auth::user()->username }}</h1>
                <p class="mb-0 small text-white-50">
                    Pantau penelusuran alumni, evaluasi atasan, peringatan dini akademik, prediksi karir AI, dan bursa kerja dalam satu layar.
                </p>
            </div>
            <div class="adm-clock">
                <div class="small text-white-50 fw-semibold">{{ now()->translatedFormat('l, d F Y') }}</div>
                <div id="liveTime" class="fs-4 fw-bold font-monospace">{{ now()->format('H:i:s') }} WIB</div>
                <div class="small text-white-50">Prodi Teknik Informatika</div>
            </div>
        </div>
    </div>

    {{-- 2. ALERT PERINGATAN DINI --}}
    @if($risk['high'] > 0 || $risk['pending_review'] > 0 || $risk['referred'] > 0)
        <div class="adm-alert {{ $risk['high'] > 0 ? 'is-high' : '' }}">
            <div class="d-flex align-items-center gap-2 small">
                <i class="fa fa-exclamation-triangle fs-5"></i>
                <span>
                    <strong>Peringatan Dini Akademik:</strong>
                    {{ $risk['high'] }} mahasiswa berpotensi tinggi DO,
                    {{ $risk['pending_review'] }} menunggu tinjauan, dan
                    {{ $risk['referred'] }} dirujuk ke DPA/Prodi.
                </span>
            </div>
            <a href="{{ route('admin.prediksi.academic-risk.index') }}" class="btn btn-sm btn-dark fw-semibold rounded-3 px-3">
                Tinjau Sekarang <i class="fa fa-arrow-right ms-1"></i>
            </a>
        </div>
    @endif

    {{-- 3. METRIK UTAMA --}}
    <div class="adm-section-title">Ringkasan Data Master &amp; Tracer Study</div>
    <div class="row g-3 mb-4">
        @foreach([
            ['route' => route('listmahasiswa'), 'label' => 'Total Mahasiswa', 'value' => $countMahasiswa, 'sub' => 'Data aktif dari SIAKAD (OASE)', 'icon' => 'fa-user-graduate', 'ic' => 'ic-blue'],
            ['route' => route('listalumni'), 'label' => 'Total Alumni', 'value' => $countAlumni, 'sub' => 'Lulusan terdata di sistem', 'icon' => 'fa-award', 'ic' => 'ic-emerald'],
            ['route' => route('listtraceralumni.index'), 'label' => 'Kuesioner Tracer', 'value' => $tracer['total'], 'sub' => "Partisipasi {$tracer['completion_rate']}% dari alumni", 'icon' => 'fa-clipboard-list', 'ic' => 'ic-amber'],
            ['route' => route('admin.supervisor-questionnaire.index'), 'label' => 'Evaluasi Atasan', 'value' => "{$supervisor['completed']}/{$supervisor['total']}", 'sub' => "{$supervisor['rate']}% survei pengguna terisi", 'icon' => 'fa-building', 'ic' => 'ic-violet'],
        ] as $m)
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="{{ $m['route'] }}" class="adm-stat">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="adm-stat-label">{{ $m['label'] }}</div>
                            <div class="adm-stat-value">{{ $m['value'] }}</div>
                        </div>
                        <span class="adm-icon {{ $m['ic'] }}"><i class="fa {{ $m['icon'] }}"></i></span>
                    </div>
                    <div class="adm-stat-sub">{{ $m['sub'] }}</div>
                </a>
            </div>
        @endforeach
    </div>

    {{-- 4. PREDIKSI AI & BURSA KERJA --}}
    <div class="adm-section-title">Prediksi &amp; AI &middot; Bursa Kerja</div>
    <div class="row g-3 mb-4">
        @foreach([
            ['route' => route('admin.prediksi.academic-risk.index'), 'label' => 'Peringatan Dini DO', 'value' => $risk['total'], 'sub' => "{$risk['high']} tinggi • {$risk['medium']} waspada • {$risk['low']} aman", 'icon' => 'fa-exclamation-triangle', 'ic' => 'ic-rose'],
            ['route' => route('admin.prediksi.data'), 'label' => 'Prediksi Karir AI', 'value' => $career['predictions'], 'sub' => 'Riwayat hasil prediksi karir alumni', 'icon' => 'fa-robot', 'ic' => 'ic-cyan'],
            ['route' => route('admin.loker.index'), 'label' => 'Lowongan Aktif', 'value' => $career['active_loker'], 'sub' => "{$career['pending_loker']} lowongan menunggu moderasi", 'icon' => 'fa-briefcase', 'ic' => 'ic-emerald'],
            ['route' => route('admin.loker.applications'), 'label' => 'Lamaran Masuk', 'value' => $career['applications'], 'sub' => "{$career['new_applications']} lamaran baru belum diproses", 'icon' => 'fa-file-signature', 'ic' => 'ic-slate'],
        ] as $m)
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="{{ $m['route'] }}" class="adm-stat">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="adm-stat-label">{{ $m['label'] }}</div>
                            <div class="adm-stat-value">{{ $m['value'] }}</div>
                        </div>
                        <span class="adm-icon {{ $m['ic'] }}"><i class="fa {{ $m['icon'] }}"></i></span>
                    </div>
                    <div class="adm-stat-sub">{{ $m['sub'] }}</div>
                </a>
            </div>
        @endforeach
    </div>

    {{-- 5. GRAFIK KARIR + TREN --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-xl-8">
            <div class="adm-panel">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h3 class="adm-panel-title">Distribusi Status Karir Alumni</h3>
                        <div class="adm-panel-sub">Berdasarkan {{ $tracer['total'] }} responden tracer study</div>
                    </div>
                    <a href="{{ route('tracer.rekap') }}" class="btn btn-sm btn-alt-primary rounded-3">
                        <i class="fa fa-table me-1"></i> Rekap Lengkap
                    </a>
                </div>
                <div class="adm-chart mb-3"><canvas id="barChartAlumni"></canvas></div>
                <div class="adm-career-grid">
                    @foreach($careerItems as [$label, $color])
                        @php $stat = $statistikAlumni[$label] ?? ['jumlah' => 0, 'persen' => '0%']; @endphp
                        <div class="adm-career-item">
                            <div class="small fw-semibold text-muted">{{ $label }}</div>
                            <div class="fs-5 fw-bold" style="color: {{ $color }};">{{ $stat['jumlah'] }}</div>
                            <div class="small text-muted">{{ $stat['persen'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4">
            <div class="adm-panel d-flex flex-column">
                <h3 class="adm-panel-title">Tren Lulusan vs Pengisian</h3>
                <div class="adm-panel-sub mb-3">Tahun {{ $tahun[0] }} – {{ end($tahun) }}</div>
                <div class="adm-chart sm mb-3"><canvas id="lineChartAlumni"></canvas></div>

                <h3 class="adm-panel-title mt-auto mb-2" style="font-size: .88rem;">Sebaran Risiko Akademik</h3>
                @foreach([['Tinggi', $risk['high'], '#ef4444'], ['Waspada', $risk['medium'], '#f59e0b'], ['Aman', $risk['low'], '#10b981']] as [$lbl, $val, $clr])
                    <div class="adm-bar-row">
                        <span class="lbl">{{ $lbl }}</span>
                        <div class="adm-bar"><span style="width: {{ round($val / $riskTotal * 100) }}%; background: {{ $clr }};"></span></div>
                        <strong>{{ $val }}</strong>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- 6. AKTIVITAS: PERLU PERHATIAN + TRACER TERBARU --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-6">
            <div class="adm-panel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h3 class="adm-panel-title">Mahasiswa Perlu Perhatian</h3>
                        <div class="adm-panel-sub">Risiko tinggi/waspada atau belum ditinjau</div>
                    </div>
                    <a href="{{ route('admin.prediksi.academic-risk.index') }}" class="small fw-semibold">Lihat semua</a>
                </div>
                @forelse($risk['attention'] as $item)
                    <a href="{{ route('admin.prediksi.academic-risk.index') }}" class="adm-list-item">
                        <div class="overflow-hidden">
                            <div class="name text-truncate">{{ $item->alumni->nama_lengkap ?? 'Mahasiswa' }}</div>
                            <div class="meta">NIM {{ $item->alumni->nim ?? '-' }} • {{ $reviewLabel[$item->review_status] ?? $item->review_status }}</div>
                        </div>
                        @php [$pl, $pc] = $riskPill[$item->risk_level] ?? [$item->risk_level, 'pill-slate']; @endphp
                        <span class="adm-pill {{ $pc }}">{{ $pl }}</span>
                    </a>
                @empty
                    <div class="adm-empty"><i class="fa fa-check-circle text-success me-1"></i> Tidak ada mahasiswa yang perlu tindak lanjut.</div>
                @endforelse
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="adm-panel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h3 class="adm-panel-title">Pengisian Tracer Terbaru</h3>
                        <div class="adm-panel-sub">5 kuesioner alumni yang terakhir diperbarui</div>
                    </div>
                    <a href="{{ route('listtraceralumni.index') }}" class="small fw-semibold">Lihat semua</a>
                </div>
                @forelse($tracer['recent'] as $t)
                    <a href="{{ route('listtraceralumni.index') }}" class="adm-list-item">
                        <div class="overflow-hidden">
                            <div class="name text-truncate">{{ $t->nama ?? '-' }}</div>
                            <div class="meta">NIM {{ $t->nim ?? '-' }} • {{ optional($t->updated_at)->diffForHumans() }}</div>
                        </div>
                        @php [$sl, $sc] = $statusLabels[$t->status_pekerjaan] ?? [ucfirst($t->status_pekerjaan ?? '-'), 'pill-slate']; @endphp
                        <span class="adm-pill {{ $sc }}">{{ $sl }}</span>
                    </a>
                @empty
                    <div class="adm-empty">Belum ada pengisian tracer study.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- 7. AKSES CEPAT --}}
    <div class="adm-section-title">Akses Cepat Modul Admin</div>
    <div class="row g-3">
        @foreach([
            [route('listmahasiswa'), 'fa-users', 'ic-blue', 'Data Mahasiswa', 'Kelola data mahasiswa aktif'],
            [route('listalumni'), 'fa-user-graduate', 'ic-emerald', 'Data Alumni', 'Kelola akun & biodata lulusan'],
            [route('listtraceralumni.index'), 'fa-clipboard-list', 'ic-amber', 'Tracer Alumni', 'Jawaban kuesioner tracer study'],
            [route('admin.supervisor-questionnaire.index'), 'fa-building', 'ic-violet', 'Evaluasi Atasan', 'Survei kepuasan pengguna lulusan'],
            [route('tracer.rekap'), 'fa-chart-pie', 'ic-cyan', 'Rekap Tracer', 'Rekapitulasi & ekspor laporan'],
            [route('admin.prediksi.data'), 'fa-robot', 'ic-slate', 'Data Prediksi Karir', 'Hasil prediksi karir berbasis AI'],
            [route('admin.prediksi.academic-risk.index'), 'fa-exclamation-triangle', 'ic-rose', 'Peringatan Dini Akademik', 'Impor transkrip & pembinaan DO'],
            [route('admin.curriculum-analysis.index'), 'fa-book-open', 'ic-blue', 'Analisis Kurikulum', 'Rekomendasi kurikulum berbasis data'],
            [route('admin.loker.index'), 'fa-briefcase', 'ic-emerald', 'Kelola Lowongan', 'Moderasi & publikasi loker'],
            [route('admin.loker.applications'), 'fa-file-signature', 'ic-amber', 'Lamaran Masuk', 'Proses lamaran dari alumni'],
        ] as [$href, $icon, $ic, $title, $desc])
            <div class="col-12 col-sm-6 col-lg-4 col-xxl-3">
                <a href="{{ $href }}" class="adm-shortcut">
                    <span class="adm-icon {{ $ic }}"><i class="fa {{ $icon }}"></i></span>
                    <div class="overflow-hidden">
                        <div class="t">{{ $title }}</div>
                        <div class="d text-truncate">{{ $desc }}</div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('assets/js/plugins/chart.js/chart.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const clock = document.getElementById('liveTime');
    setInterval(() => {
        const n = new Date();
        const pad = v => String(v).padStart(2, '0');
        if (clock) clock.innerText = `${pad(n.getHours())}:${pad(n.getMinutes())}:${pad(n.getSeconds())} WIB`;
    }, 1000);

    if (typeof Chart === 'undefined') return;
    const isDark = document.getElementById('page-container')?.classList.contains('dark-mode');
    const tickColor = isDark ? '#94a3b8' : '#64748b';
    const gridColor = isDark ? 'rgba(148,163,184,0.15)' : 'rgba(226,232,240,0.8)';

    const bar = document.getElementById('barChartAlumni');
    if (bar) {
        new Chart(bar, {
            type: 'bar',
            data: {
                labels: @json($chartLabels),
                datasets: [{
                    data: @json($chartValues),
                    backgroundColor: @json($chartColors),
                    borderRadius: 10,
                    barPercentage: 0.55,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0, color: tickColor }, grid: { color: gridColor } },
                    x: { ticks: { color: tickColor, font: { weight: '600', size: 11 } }, grid: { display: false } }
                }
            }
        });
    }

    const line = document.getElementById('lineChartAlumni');
    if (line) {
        new Chart(line, {
            type: 'line',
            data: {
                labels: @json($tahun),
                datasets: [
                    { label: 'Lulusan', data: @json($alumniData), borderColor: '#3b82f6', backgroundColor: 'rgba(59,130,246,0.15)', fill: true, tension: 0.35, pointRadius: 3 },
                    { label: 'Mengisi Tracer', data: @json($kuisonerData), borderColor: '#10b981', backgroundColor: 'transparent', tension: 0.35, pointRadius: 3, borderDash: [5, 4] }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, color: tickColor, font: { size: 10 } } } },
                scales: {
                    x: { ticks: { color: tickColor, font: { size: 10 } }, grid: { display: false } },
                    y: { beginAtZero: true, ticks: { precision: 0, color: tickColor, font: { size: 10 } }, grid: { color: gridColor } }
                }
            }
        });
    }
});
</script>
@endsection
