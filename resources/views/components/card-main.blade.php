@php
    $totalAlumniCount = $countAlumni ?? array_sum($alumniData ?? []);
    $totalKuesioner = isset($statistikAlumni)
        ? array_sum(array_column($statistikAlumni, 'jumlah'))
        : array_sum($kuisonerData ?? []);
    $completionRate = $totalAlumniCount > 0 ? round(($totalKuesioner / $totalAlumniCount) * 100, 1) : 0;

    $alumniModel = auth()->user()->alumni;
    $alumniName = $alumniModel->nama_lengkap ?? auth()->user()->username;
    $alumniId = optional($alumniModel)->id ?? optional($existingTracer ?? null)->alumni_id;

    $supervisorCompleted = isset($tracerPengguna) && $tracerPengguna && $tracerPengguna->status_pengisian === 'completed';
    $supervisorPending = isset($tracerPengguna) && $tracerPengguna && $tracerPengguna->status_pengisian !== 'completed';
    $profileComplete = $alumniModel && !empty($alumniModel->no_hp) && !empty($alumniModel->alamat);
    $hasEvaluatedAcademic = isset($latestRisk) && $latestRisk !== null;

    // 4-step Portal Readiness Progress
    $myStepsDone = 1; // Akun aktif + profil dasar
    if ($profileComplete) $myStepsDone++;
    if ($statusTracer === 'sudah') $myStepsDone++;
    if ($hasEvaluatedAcademic || $supervisorCompleted) $myStepsDone++;
    $myTotalSteps = 4;
    $myReadinessRate = round(($myStepsDone / $myTotalSteps) * 100);

    $statsKarir = $statistikAlumni ?? [
        'Bekerja' => ['jumlah' => 0, 'persen' => '0%'],
        'Wirausaha' => ['jumlah' => 0, 'persen' => '0%'],
        'Lanjut Studi' => ['jumlah' => 0, 'persen' => '0%'],
        'Belum Bekerja' => ['jumlah' => 0, 'persen' => '0%'],
        'Tidak Bekerja' => ['jumlah' => 0, 'persen' => '0%'],
    ];

    $riskLevel = $latestRisk->risk_level ?? null;
    $riskLabel = match ($riskLevel) {
        'HIGH' => 'Berpotensi Tinggi DO',
        'MEDIUM' => 'Waspada Akademik',
        'LOW' => 'Akademik Aman',
        default => 'Belum Evaluasi',
    };
    $riskBadgeClass = match ($riskLevel) {
        'HIGH' => 'hero-badge-danger',
        'MEDIUM' => 'hero-badge-warning',
        'LOW' => 'hero-badge-success',
        default => '',
    };
    $alertThemeClass = match ($riskLevel) {
        'HIGH' => 'is-high',
        'MEDIUM' => 'is-medium',
        'LOW' => 'is-safe',
        default => '',
    };

    $showAcademicBanner = $latestRisk && (
        !empty($latestRisk->reviewer_notes) ||
        $latestRisk->review_status === 'REFERRED' ||
        empty($latestRisk->rule_results['student_acknowledgment']['acknowledged'] ?? null)
    );
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/student-dashboard.css') }}?v=2">
@endpush

<div class="dashboard-shell">
    {{-- 1. HERO HEADER --}}
    <div class="dashboard-hero">
        <div class="gap-4 d-flex flex-column flex-lg-row align-items-lg-center justify-content-between position-relative" style="z-index: 2;">
            <div>
                <div class="flex-wrap gap-2 mb-3 d-flex align-items-center">
                    <span class="hero-badge"><i class="fa fa-graduation-cap"></i> Portal Mahasiswa &amp; Alumni</span>
                    @if($statusTracer === 'sudah')
                        <span class="hero-badge hero-badge-success"><i class="fa fa-check-circle"></i> Tracer Study Terisi</span>
                    @else
                        <span class="hero-badge hero-badge-warning"><i class="fa fa-clock"></i> Tracer Study Belum Diisi</span>
                    @endif
                    <span class="hero-badge {{ $riskBadgeClass }}"><i class="fa fa-shield-alt"></i> {{ $riskLabel }}</span>
                </div>

                <h2 class="mb-2 text-white fw-bold fs-2">Halo, {{ $alumniName }}</h2>
                <div class="flex-wrap gap-2 mb-4 d-flex align-items-center">
                    <span class="hero-chip"><i class="fa fa-id-card"></i> NIM: {{ $alumniModel->nim ?? '-' }}</span>
                    <span class="hero-chip"><i class="fa fa-calendar-alt"></i> Angkatan: {{ $alumniModel->tahun_lulus ?? '-' }}</span>
                    @if($latestRisk)
                        <span class="hero-chip"><i class="fa fa-chart-line"></i> IPK {{ number_format($latestRisk->ipk_kumulatif ?? 0, 2) }} • {{ $latestRisk->sks_lulus ?? 0 }} SKS</span>
                    @endif
                </div>

                <div class="flex-wrap gap-2 d-flex hero-cta-group">
                    @if($statusTracer === 'sudah' && $alumniId)
                        <a href="{{ route('new-tracer.show', $alumniId) }}" class="hero-cta-btn hero-cta-primary">
                            <i class="fa fa-clipboard-check"></i> Lihat Tracer Saya
                        </a>
                    @else
                        <a href="{{ route('new-tracer.index') }}" class="hero-cta-btn hero-cta-primary">
                            <i class="fa fa-pen"></i> Isi Tracer Study
                        </a>
                    @endif
                    <a href="{{ route('alumni.academic-risk.index') }}" class="hero-cta-btn hero-cta-ghost">
                        <i class="fa fa-exclamation-triangle"></i> Evaluasi Akademik
                    </a>
                    <a href="{{ route('profile.cv') }}" class="hero-cta-btn hero-cta-ghost">
                        <i class="fa fa-file-alt"></i> Cetak CV ATS
                    </a>
                </div>
            </div>

            <div class="hero-clock-box align-self-start align-self-lg-center">
                <div class="mb-1 small text-white-50 fw-semibold">{{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}</div>
                <div id="liveTime" class="text-white fs-4 fw-bold font-monospace">{{ \Carbon\Carbon::now()->format('H:i:s') }} WIB</div>
                <div class="mt-1 small text-white-50">Teknik Informatika • SI-Tracer</div>
            </div>
        </div>
    </div>

    {{-- 2. BANNER ARAHAN AKADEMIK / EARLY WARNING (Jika tersedia) --}}
    @if($showAcademicBanner)
        <div class="ews-dashboard-alert {{ $alertThemeClass }}">
            <div class="gap-3 d-flex align-items-start">
                <div class="metric-icon" style="background: rgba(255,255,255,0.75); color: inherit;">
                    <i class="fa fa-bell"></i>
                </div>
                <div>
                    <div class="mb-1 fw-bold fs-6">
                        Arahan Pembinaan Akademik ({{ $latestRisk->academic_period ?? 'Periode Aktif' }})
                        @if($latestRisk->review_status === 'REFERRED')
                            <span class="badge bg-danger ms-1">Dirujuk DPA / Prodi</span>
                        @endif
                    </div>
                    <div class="small">
                        @if(!empty($latestRisk->reviewer_notes))
                            <strong>Catatan {{ optional($latestRisk->reviewer)->username ?? 'DPA / Prodi' }}:</strong>
                            "{{ $latestRisk->reviewer_notes }}"
                        @else
                            Evaluasi risiko akademik Anda telah diperbarui ({{ $riskLabel }}). Silakan tinjau &amp; beri konfirmasi pemahaman.
                        @endif
                    </div>
                </div>
            </div>
            <a href="{{ route('alumni.academic-risk.index') }}" class="px-3 py-2 btn btn-sm btn-dark fw-semibold rounded-3">
                Buka Evaluasi Akademik <i class="fa fa-arrow-right ms-1"></i>
            </a>
        </div>
    @endif

    {{-- 3. KARTU METRIK UTAMA PORTAL (4 Fitur Terintegrasi) --}}
    <div class="mb-4 row g-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ ($statusTracer === 'sudah' && $alumniId) ? route('new-tracer.show', $alumniId) : route('new-tracer.index') }}" class="text-decoration-none">
                <div class="metric-card metric-blue">
                    <div class="d-flex align-items-start justify-content-between">
                        <div>
                            <div class="metric-label">Tracer Study Saya</div>
                            <div class="metric-value">{{ $statusTracer === 'sudah' ? 'Selesai' : 'Belum Isi' }}</div>
                        </div>
                        <div class="metric-icon"><i class="fa fa-clipboard-list"></i></div>
                    </div>
                    <div class="mt-2 metric-sub">
                        {{ $statusTracer === 'sudah' ? 'Klik untuk lihat atau perbarui kuesioner' : 'Wajib diisi untuk pemetaan lulusan' }}
                    </div>
                </div>
            </a>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('alumni.academic-risk.index') }}" class="text-decoration-none">
                <div class="metric-card {{ $riskLevel === 'HIGH' ? 'metric-rose' : ($riskLevel === 'MEDIUM' ? 'metric-amber' : 'metric-emerald') }}">
                    <div class="d-flex align-items-start justify-content-between">
                        <div>
                            <div class="metric-label">Evaluasi Akademik DO</div>
                            <div class="metric-value">{{ $riskLabel }}</div>
                        </div>
                        <div class="metric-icon"><i class="fa fa-shield-alt"></i></div>
                    </div>
                    <div class="mt-2 metric-sub">
                        @if($latestRisk)
                            IPK {{ number_format($latestRisk->ipk_kumulatif ?? 0, 2) }} • Indeks {{ number_format($latestRisk->risk_score ?? 0, 0) }}%
                        @else
                            Unggah PDF KHS/Transkrip untuk cek mandiri
                        @endif
                    </div>
                </div>
            </a>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('alumni.evaluasi-atasan') }}" class="text-decoration-none">
                <div class="metric-card metric-amber">
                    <div class="d-flex align-items-start justify-content-between">
                        <div>
                            <div class="metric-label">Evaluasi Atasan</div>
                            <div class="metric-value">
                                {{ $supervisorCompleted ? 'Selesai' : ($supervisorPending ? 'Menunggu' : 'Belum Dikirim') }}
                            </div>
                        </div>
                        <div class="metric-icon"><i class="fa fa-building"></i></div>
                    </div>
                    <div class="mt-2 metric-sub">
                        {{ $supervisorCompleted ? 'Penilaian mitra industri tercatat' : 'Kirim tautan penilaian ke atasan kerja' }}
                    </div>
                </div>
            </a>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('alumni.loker.index') }}" class="text-decoration-none">
                <div class="metric-card metric-violet">
                    <div class="d-flex align-items-start justify-content-between">
                        <div>
                            <div class="metric-label">Bursa Kerja &amp; Lamaran</div>
                            <div class="metric-value"><span class="stat-counter">{{ $activeLokerCount ?? 0 }}</span> Loker</div>
                        </div>
                        <div class="metric-icon"><i class="fa fa-briefcase"></i></div>
                    </div>
                    <div class="mt-2 metric-sub">
                        <strong>{{ $lamaranCount ?? 0 }}</strong> lamaran Anda terkirim aktif
                    </div>
                </div>
            </a>
        </div>
    </div>

    {{-- 4. BARIS VISUALISASI: DISTRIBUSI KARIR (8 KOL) + PROGRES & TREN (4 KOL) --}}
    <div class="mb-4 row g-3">
        <div class="col-lg-8">
            <div class="panel-card h-100">
                <div class="flex-wrap gap-2 mb-3 d-flex align-items-center justify-content-between">
                    <div>
                        <h3 class="panel-title">Distribusi Status Karir Alumni</h3>
                        <div class="panel-subtitle">Pemetaan responden tracer study Prodi Teknik Informatika</div>
                    </div>
                    <span class="px-3 py-2 badge bg-primary rounded-pill">{{ $totalKuesioner }} Responden</span>
                </div>

                <div class="mb-3 chart-bar-wrap">
                    <canvas id="barChartAlumni"></canvas>
                </div>

                <div class="student-career-grid">
                    @foreach([
                        ['label' => 'Bekerja', 'color' => '#10b981'],
                        ['label' => 'Wirausaha', 'color' => '#f59e0b'],
                        ['label' => 'Lanjut Studi', 'color' => '#3b82f6'],
                        ['label' => 'Belum Bekerja', 'color' => '#ef4444'],
                        ['label' => 'Tidak Bekerja', 'color' => '#64748b'],
                    ] as $item)
                        @php $stat = $statsKarir[$item['label']] ?? ['jumlah' => 0, 'persen' => '0%']; @endphp
                        <div class="career-stat-card">
                            <div class="small fw-semibold text-muted">{{ $item['label'] }}</div>
                            <div class="mt-1 fs-5 fw-bold" style="color: {{ $item['color'] }};">{{ $stat['jumlah'] }}</div>
                            <div class="small text-muted">{{ $stat['persen'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="gap-3 col-lg-4 d-flex flex-column">
            <div class="panel-card">
                <div class="mb-2 d-flex align-items-center justify-content-between">
                    <h3 class="panel-title">Kesiapan Portal Anda</h3>
                    <span class="fw-bold text-primary">{{ $myReadinessRate }}%</span>
                </div>
                <div class="mb-3 progress" style="height: 8px; border-radius: 99px;">
                    <div class="progress-bar bg-primary" style="width: {{ $myReadinessRate }}%;"></div>
                </div>

                <div class="gap-2 d-flex flex-column">
                    <a href="{{ route('profile') }}" class="checklist-item">
                        <span class="small fw-semibold"><i class="fa fa-user-check me-2 text-primary"></i>Biodata &amp; Kontak</span>
                        <span class="badge {{ $profileComplete ? 'bg-success' : 'bg-warning text-dark' }}">{{ $profileComplete ? 'Lengkap' : 'Lengkapi' }}</span>
                    </a>
                    <a href="{{ ($statusTracer === 'sudah' && $alumniId) ? route('new-tracer.show', $alumniId) : route('new-tracer.index') }}" class="checklist-item">
                        <span class="small fw-semibold"><i class="fa fa-clipboard-check me-2 text-primary"></i>Kuesioner Tracer</span>
                        <span class="badge {{ $statusTracer === 'sudah' ? 'bg-success' : 'bg-warning text-dark' }}">{{ $statusTracer === 'sudah' ? 'Selesai' : 'Isi' }}</span>
                    </a>
                    <a href="{{ route('alumni.academic-risk.index') }}" class="checklist-item">
                        <span class="small fw-semibold"><i class="fa fa-shield-alt me-2 text-primary"></i>Evaluasi Akademik DO</span>
                        <span class="badge {{ $hasEvaluatedAcademic ? 'bg-success' : 'bg-secondary' }}">{{ $hasEvaluatedAcademic ? 'Terdata' : 'Cek Mandiri' }}</span>
                    </a>
                    <a href="{{ route('alumni.evaluasi-atasan') }}" class="checklist-item">
                        <span class="small fw-semibold"><i class="fa fa-building me-2 text-primary"></i>Evaluasi Atasan</span>
                        <span class="badge {{ $supervisorCompleted ? 'bg-success' : ($supervisorPending ? 'bg-warning text-dark' : 'bg-secondary') }}">
                            {{ $supervisorCompleted ? 'Selesai' : ($supervisorPending ? 'Menunggu' : 'Opsional') }}
                        </span>
                    </a>
                </div>
            </div>

            <div class="panel-card flex-grow-1">
                <div class="mb-2 d-flex align-items-center justify-content-between">
                    <div>
                        <h3 class="panel-title">Tren Lulusan &amp; Partisipasi</h3>
                        <div class="panel-subtitle">Partisipasi Tracer: {{ $completionRate }}% dari {{ $totalAlumniCount }} alumni</div>
                    </div>
                </div>
                <div style="height: 115px;">
                    <canvas id="lineChartAlumni"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- 5. AKSES CEPAT SEMUA FITUR PORTAL --}}
    <div class="panel-card">
        <div class="mb-3 d-flex align-items-center justify-content-between">
            <div>
                <h3 class="panel-title">Layanan &amp; Fitur Portal Terintegrasi</h3>
                <div class="panel-subtitle">Akses langsung seluruh modul mahasiswa dan alumni</div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-12 col-md-6 col-xl-4">
                <a href="{{ ($statusTracer === 'sudah' && $alumniId) ? route('new-tracer.show', $alumniId) : route('new-tracer.index') }}" class="shortcut-box">
                    <div class="shortcut-icon blue"><i class="fa fa-file-alt"></i></div>
                    <div style="min-width: 0;">
                        <div class="mb-1 fw-bold">Kuesioner Tracer Study</div>
                        <div class="panel-subtitle">Lihat laporan jawaban atau perbarui riwayat karir Anda</div>
                    </div>
                </a>
            </div>

            <div class="col-12 col-md-6 col-xl-4">
                <a href="{{ route('alumni.academic-risk.index') }}" class="shortcut-box">
                    <div class="shortcut-icon rose"><i class="fa fa-exclamation-triangle"></i></div>
                    <div style="min-width: 0;">
                        <div class="mb-1 fw-bold">Evaluasi Akademik &amp; Prediksi DO</div>
                        <div class="panel-subtitle">Cek transkrip mandiri, lihat catatan DPA, dan unduh lembar pembinaan</div>
                    </div>
                </a>
            </div>

            <div class="col-12 col-md-6 col-xl-4">
                <a href="{{ route('alumni.evaluasi-atasan') }}" class="shortcut-box">
                    <div class="shortcut-icon amber"><i class="fa fa-building"></i></div>
                    <div style="min-width: 0;">
                        <div class="mb-1 fw-bold">Evaluasi Atasan Perusahaan</div>
                        <div class="panel-subtitle">Bagikan tautan survei kepuasan pengguna lulusan ke pimpinan</div>
                    </div>
                </a>
            </div>

            <div class="col-12 col-md-6 col-xl-4">
                <a href="{{ route('profile.cv') }}" class="shortcut-box">
                    <div class="shortcut-icon emerald"><i class="fa fa-id-badge"></i></div>
                    <div style="min-width: 0;">
                        <div class="mb-1 fw-bold">Resume &amp; CV ATS Otomatis</div>
                        <div class="panel-subtitle">Generate CV profesional berstandar ATS langsung dari data profil</div>
                    </div>
                </a>
            </div>

            <div class="col-12 col-md-6 col-xl-4">
                <a href="{{ route('alumni.loker.index') }}" class="shortcut-box">
                    <div class="shortcut-icon violet"><i class="fa fa-briefcase"></i></div>
                    <div style="min-width: 0;">
                        <div class="mb-1 fw-bold">Bursa Kerja &amp; Riwayat Lamaran</div>
                        <div class="panel-subtitle">Jelajahi {{ $activeLokerCount ?? 0 }} lowongan aktif dan pantau lamaran Anda</div>
                    </div>
                </a>
            </div>

            <div class="col-12 col-md-6 col-xl-4">
                <a href="{{ route('profile') }}" class="shortcut-box">
                    <div class="shortcut-icon slate"><i class="fa fa-user-cog"></i></div>
                    <div style="min-width: 0;">
                        <div class="mb-1 fw-bold">Profil Saya &amp; Keamanan Akun</div>
                        <div class="panel-subtitle">Perbarui biodata, email aktif, WhatsApp, dan kata sandi</div>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            function updateClock() {
                const now = new Date();
                const h = String(now.getHours()).padStart(2, '0');
                const m = String(now.getMinutes()).padStart(2, '0');
                const s = String(now.getSeconds()).padStart(2, '0');
                const el = document.getElementById('liveTime');
                if (el) el.innerText = `${h}:${m}:${s} WIB`;
            }
            setInterval(updateClock, 1000);

            if (typeof jQuery !== 'undefined') {
                jQuery('.stat-counter').each(function () {
                    const $el = jQuery(this);
                    const target = parseInt($el.text(), 10) || 0;
                    jQuery({ n: 0 }).animate({ n: target }, {
                        duration: 900,
                        easing: 'swing',
                        step: function () { $el.text(Math.floor(this.n)); },
                        complete: function () { $el.text(this.n); }
                    });
                });
            }

            const barEl = document.getElementById('barChartAlumni');
            if (barEl && typeof Chart !== 'undefined') {
                const ctx = barEl.getContext('2d');
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: ['Bekerja', 'Wirausaha', 'Studi Lanjut', 'Belum Bekerja', 'Tidak Bekerja'],
                        datasets: [{
                            label: 'Jumlah Alumni',
                            data: [
                                {{ $statsKarir['Bekerja']['jumlah'] ?? 0 }},
                                {{ $statsKarir['Wirausaha']['jumlah'] ?? 0 }},
                                {{ $statsKarir['Lanjut Studi']['jumlah'] ?? 0 }},
                                {{ $statsKarir['Belum Bekerja']['jumlah'] ?? 0 }},
                                {{ $statsKarir['Tidak Bekerja']['jumlah'] ?? 0 }}
                            ],
                            backgroundColor: ['#10b981', '#f59e0b', '#3b82f6', '#ef4444', '#64748b'],
                            borderRadius: 10,
                            borderSkipped: false,
                            barPercentage: 0.55
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            y: { beginAtZero: true, ticks: { precision: 0, color: '#94a3b8' }, grid: { color: 'rgba(148,163,184,0.18)' } },
                            x: { ticks: { color: '#64748b', font: { weight: '600', size: 11 } }, grid: { display: false } }
                        }
                    }
                });
            }

            const lineEl = document.getElementById('lineChartAlumni');
            if (lineEl && typeof Chart !== 'undefined') {
                const ctxLine = lineEl.getContext('2d');
                const grad = ctxLine.createLinearGradient(0, 0, 0, 110);
                grad.addColorStop(0, 'rgba(59, 130, 246, 0.25)');
                grad.addColorStop(1, 'rgba(59, 130, 246, 0)');
                new Chart(ctxLine, {
                    type: 'line',
                    data: {
                        labels: {!! json_encode($tahun) !!},
                        datasets: [{
                            label: 'Lulusan',
                            data: {!! json_encode($alumniData) !!},
                            borderColor: '#3b82f6',
                            borderWidth: 2.5,
                            backgroundColor: grad,
                            fill: true,
                            tension: 0.35,
                            pointBackgroundColor: '#ffffff',
                            pointBorderColor: '#3b82f6',
                            pointBorderWidth: 2,
                            pointRadius: 3.5
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { ticks: { color: '#94a3b8', font: { size: 10 } }, grid: { display: false } },
                            y: { display: false }
                        }
                    }
                });
            }
        });
    </script>
@endpush
