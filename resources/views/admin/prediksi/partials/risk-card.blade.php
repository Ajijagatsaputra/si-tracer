@php
    $details = $assessment->rule_results ?? [];
    $inputs = $assessment->period_inputs ?? [];
    $ai = data_get($details, 'ai_prediction', []);
    $ack = data_get($details, 'student_acknowledgment');

    $prob = (int) ($ai['do_probability'] ?? data_get($details, 'base_do_probability', ($assessment->risk_level === 'HIGH' ? 78 : ($assessment->risk_level === 'MEDIUM' ? 42 : 8))));
    $doStatusText = $ai['do_status'] ?? ($assessment->risk_level === 'HIGH' ? 'BERPOTENSI TINGGI DO' : ($assessment->risk_level === 'MEDIUM' ? 'RAWAN / WASPADA DO' : 'AMAN (TIDAK BERPOTENSI DO)'));
    $verdictClass = $assessment->risk_level === 'HIGH' ? 'v-high' : ($assessment->risk_level === 'MEDIUM' ? 'v-medium' : 'v-low');
    $verdictIcon = $assessment->risk_level === 'HIGH' ? 'fa-exclamation-triangle' : ($assessment->risk_level === 'MEDIUM' ? 'fa-exclamation-circle' : 'fa-check-circle');
    $barColor = $assessment->risk_level === 'HIGH' ? '#ef4444' : ($assessment->risk_level === 'MEDIUM' ? '#f59e0b' : '#10b981');

    $sourceType = $inputs['source_type'] ?? 'CSV / Excel';
    $isPdfSource = str_contains(strtoupper($sourceType), 'PDF');
    $displayNim = $inputs['nim_asli'] ?? ($assessment->alumni->nim ?? '-');
    $contactWa = $inputs['contact_wa'] ?? ($assessment->alumni->no_hp ?? '');

    $reviewLabels = [
        'PENDING'  => ['text' => 'Menunggu Tinjauan', 'class' => 'pill-amber', 'icon' => 'fa-clock'],
        'REVIEWED' => ['text' => 'Sudah Ditinjau', 'class' => 'pill-blue', 'icon' => 'fa-eye'],
        'REFERRED' => ['text' => 'Dirujuk Pembinaan', 'class' => 'pill-red', 'icon' => 'fa-user-shield'],
        'CLOSED'   => ['text' => 'Tinjauan Selesai', 'class' => 'pill-green', 'icon' => 'fa-check-circle'],
    ];
    $revMeta = $reviewLabels[$assessment->review_status ?? 'PENDING'] ?? $reviewLabels['PENDING'];
    $followUp = \App\Services\AcademicRiskAssessmentService::buildFollowUpLinks($assessment);
@endphp

<div class="ews-card level-{{ $assessment->risk_level }}">
    <!-- Header Identitas & Status DO -->
    <div class="flex-wrap gap-3 d-flex justify-content-between align-items-start">
        <div>
            <div class="flex-wrap gap-2 mb-1 d-flex align-items-center">
                <h2 class="mb-0 h5 fw-bold text-dark">{{ $assessment->alumni->nama_lengkap ?? 'Mahasiswa' }}</h2>
                <span class="ews-pill pill-slate">NIM: {{ $displayNim }}</span>
                <span class="ews-pill {{ $isPdfSource ? 'pill-red' : 'pill-green' }}">
                    <i class="fa {{ $isPdfSource ? 'fa-file-pdf' : 'fa-table' }}"></i> {{ $sourceType }}
                </span>
                <span class="ews-pill {{ $revMeta['class'] }}">
                    <i class="fa {{ $revMeta['icon'] }}"></i> {{ $revMeta['text'] }}
                </span>
                @if (!empty($ack['acknowledged']))
                    <span class="ews-pill pill-green">
                        <i class="fa fa-check-double"></i> Dikonfirmasi Mahasiswa
                    </span>
                @endif
                @if (!empty(data_get($details, 'last_email_sent.to')))
                    <span class="ews-pill pill-blue" title="Dikirim {{ data_get($details, 'last_email_sent.sent_at') }}">
                        <i class="fa fa-envelope-open-text"></i> Email Terkirim
                    </span>
                @endif
            </div>
            <div class="text-muted small">
                Periode <strong>{{ $assessment->period_key }}</strong> &bull;
                Prodi {{ $assessment->alumni->prodi ?? 'D IV Teknik Informatika' }} &bull;
                Diperbarui {{ $assessment->updated_at?->diffForHumans() }}
            </div>
        </div>

        <div class="text-md-end">
            <span class="ews-verdict {{ $verdictClass }}">
                <i class="fa {{ $verdictIcon }}"></i> {{ $doStatusText }}
            </span>
            <div class="mt-2" style="min-width: 200px;">
                <div class="mb-1 d-flex justify-content-between small fw-bold">
                    <span class="text-muted" style="font-size: 0.72rem;">Indeks Kemungkinan DO</span>
                    <span style="color: {{ $barColor }};">{{ $prob }}%</span>
                </div>
                <div class="progress rounded-pill" style="height: 7px; background: #f1f5f9;">
                    <div class="progress-bar rounded-pill" style="width: {{ $prob }}%; background-color: {{ $barColor }};"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Metrik Akademik -->
    <div class="flex-wrap gap-2 mt-3 d-flex">
        <div class="ews-metric-chip">
            <div class="lbl">Semester Aktif</div>
            <div class="val">Sem {{ data_get($inputs, 'semester_aktif', '-') }}</div>
        </div>
        <div class="ews-metric-chip">
            <div class="lbl">SKS Lulus</div>
            <div class="val">{{ data_get($inputs, 'sks_lulus', '-') }} <span class="text-muted fw-normal small">/ 144</span></div>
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
            <div class="val {{ (int) data_get($inputs, 'mk_wajib_d_e_count', 0) > 0 ? 'text-danger' : 'text-success' }}">
                {{ (int) data_get($inputs, 'mk_wajib_d_e_count', 0) }} MK
            </div>
        </div>
        <div class="ews-metric-chip">
            <div class="lbl">Status Periode</div>
            <div class="val">{{ data_get($inputs, 'status_periode', 'AKTIF') }}</div>
        </div>
    </div>

    <!-- Kotak Analisis Prediksi DO -->
    <div class="ews-analysis-box">
        <div class="flex-wrap gap-2 mb-2 d-flex align-items-center justify-content-between">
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
            <div class="flex-wrap gap-1 mb-2 d-flex align-items-center">
                <span class="text-danger fw-bold me-1" style="font-size: 0.73rem;">Mata Kuliah Nilai D/E:</span>
                @foreach ($ai['daftar_mk_d_e'] as $mkDe)
                    <span class="ews-pill pill-red">{{ $mkDe }}</span>
                @endforeach
            </div>
        @endif

        <div class="mt-1 row g-3">
            @if (!empty($ai['key_factors']))
                <div class="col-md-6">
                    <div class="mb-1 fw-bold text-dark" style="font-size: 0.76rem;">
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
                    <div class="mb-1 fw-bold text-dark" style="font-size: 0.76rem;">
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

    <!-- Feedback Balasan Mahasiswa (Jika Mahasiswa Sudah Konfirmasi di Portal) -->
    @if (!empty($ack['acknowledged']))
        <div class="flex-wrap gap-2 ews-ack-banner d-flex align-items-center justify-content-between">
            <div>
                <i class="fa fa-comment-check me-1"></i>
                <strong>Respons Mahasiswa:</strong> "{{ $ack['student_note'] ?: 'Siap melaksanakan bimbingan akademik.' }}"
            </div>
            <span class="opacity-75 small">
                {{ !empty($ack['acknowledged_at']) ? \Carbon\Carbon::parse($ack['acknowledged_at'])->format('d/m/Y H:i') . ' WIB' : '' }}
            </span>
        </div>
    @endif

    <!-- Rincian Aturan Institusi -->
    <details class="mt-3">
        <summary class="small fw-semibold text-secondary" style="cursor: pointer;">
            Lihat Rincian Aturan Akademik, Indikator Terpicu &amp; Panduan DPA/Kaprodi
        </summary>
        <div class="pt-2 mt-2 row g-3 border-top">
            <div class="col-lg-6">
                <h6 class="mb-2 fw-bold small text-dark">Indikator Aturan Akademik</h6>
                <ul class="mb-2 small text-secondary">
                    @forelse (data_get($details, 'triggered_indicators', []) as $indicator)
                        <li>{{ is_array($indicator) ? (data_get($indicator, 'label') ?? json_encode($indicator)) : $indicator }}</li>
                    @empty
                        <li>Tidak ada pelanggaran ambang batas aturan akademik.</li>
                    @endforelse
                </ul>
            </div>
            <div class="col-lg-6">
                <h6 class="mb-2 fw-bold small text-dark">Prosedur Tindak Lanjut Institusi</h6>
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

    <!-- Form Tinjauan + Distribusi Tindak Lanjut (WA, Email, Cetak Surat Pembinaan) -->
    <div class="pt-3 mt-3 border-top">
        <form method="POST" action="{{ route('admin.prediksi.academic-risk.review', $assessment) }}">
            @csrf
            @method('PATCH')
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="mb-1 form-label small fw-semibold text-muted">Status Tinjauan</label>
                    <select class="form-select form-select-sm" name="review_status" required>
                        @foreach (['PENDING' => 'Menunggu Tinjauan', 'REVIEWED' => 'Sudah Ditinjau', 'REFERRED' => 'Dirujuk Pembinaan', 'CLOSED' => 'Tinjauan Selesai'] as $v => $label)
                            <option value="{{ $v }}" @selected(($assessment->review_status ?? 'PENDING') === $v)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="mb-1 form-label small fw-semibold text-muted">No. WA Mahasiswa</label>
                    <input class="form-control form-control-sm" name="contact_wa" maxlength="30"
                        value="{{ $contactWa }}" placeholder="08xxxxxxxxxx">
                </div>
                <div class="col-md-5">
                    <label class="mb-1 form-label small fw-semibold text-muted">Catatan &amp; Arahan Dosen Wali / Prodi</label>
                    <input class="form-control form-control-sm" name="reviewer_notes" maxlength="5000"
                        value="{{ $assessment->reviewer_notes }}"
                        placeholder="Contoh: Segera menghadap DPA sebelum KRS berakhir untuk evaluasi studi...">
                </div>
                <div class="col-md-2">
                    <button class="btn btn-sm btn-primary w-100 fw-semibold" type="submit">
                        <i class="fa fa-save me-1"></i> Simpan
                    </button>
                </div>
            </div>
        </form>

        <!-- Action Bar Distribusi Tindak Lanjut -->
        <div class="flex-wrap gap-2 pt-2 mt-3 d-flex align-items-center justify-content-between border-top" style="border-color: #f1f5f9 !important;">
            <div class="flex-wrap gap-2 d-flex align-items-center">
                <a href="{{ route('admin.prediksi.academic-risk.print', $assessment) }}" target="_blank" class="btn-akila-outline">
                    <i class="fa fa-print text-primary"></i> Cetak Lembar Pembinaan
                </a>
                <a href="{{ $followUp['wa_url'] }}" target="_blank" class="ews-btn-wa" title="Kirim Panggilan Evaluasi & Catatan ke WhatsApp">
                    <i class="fab fa-whatsapp"></i> {{ $followUp['has_phone'] ? 'Kirim WA Mahasiswa' : 'Bagikan via WA' }}
                </a>
                <button type="button" class="ews-btn-email js-ews-email-btn"
                    title="Kirim Email Evaluasi & Arahan Resmi melalui SMTP"
                    data-action="{{ route('admin.prediksi.academic-risk.send-email', $assessment) }}"
                    data-name="{{ $assessment->alumni->nama_lengkap ?? 'Mahasiswa' }}"
                    data-nim="{{ $displayNim }}"
                    data-period="{{ $assessment->period_key }}"
                    data-email="{{ $followUp['email'] ?? '' }}"
                    data-note="{{ $assessment->reviewer_notes ?? '' }}">
                    <i class="fa fa-paper-plane"></i> Kirim Email
                </button>
            </div>

            <div class="gap-2 d-flex align-items-center">
                @if (!empty(data_get($details, 'last_email_sent.to')))
                    <span class="text-muted" style="font-size: 0.74rem;">
                        <i class="fa fa-envelope text-primary me-1"></i>
                        Terkirim ke <strong>{{ data_get($details, 'last_email_sent.to') }}</strong>
                    </span>
                @endif
                @if ($assessment->reviewer)
                    <span class="text-muted" style="font-size: 0.74rem;">
                        <i class="fa fa-user-check text-success me-1"></i>
                        Ditinjau <strong>{{ $assessment->reviewer->username ?? $assessment->reviewer->email }}</strong>
                        ({{ $assessment->reviewed_at?->format('d/m/Y H:i') }})
                    </span>
                @endif
                <button type="button" class="btn btn-sm btn-outline-danger js-ews-delete-btn" title="Hapus Data Penilaian"
                    data-action="{{ route('admin.prediksi.academic-risk.destroy', $assessment) }}"
                    data-name="{{ $assessment->alumni->nama_lengkap ?? 'Mahasiswa' }}"
                    data-nim="{{ $displayNim }}"
                    data-period="{{ $assessment->period_key }}">
                    <i class="far fa-trash-alt"></i>
                </button>
            </div>
        </div>
    </div>
</div>
