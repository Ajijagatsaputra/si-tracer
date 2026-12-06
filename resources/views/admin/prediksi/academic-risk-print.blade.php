<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Lembar Evaluasi &amp; Pembinaan Akademik - {{ $assessment->alumni->nama_lengkap ?? 'Mahasiswa' }}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', Arial, sans-serif;
            color: #0f172a;
            background: #f1f5f9;
            margin: 0;
            padding: 24px;
            font-size: 13px;
            line-height: 1.55;
        }
        .sheet {
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            padding: 36px 44px;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
        }
        .toolbar {
            max-width: 820px;
            margin: 0 auto 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn-print {
            background: #0f172a;
            color: #fff;
            border: none;
            padding: 9px 18px;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
        }
        .kop {
            display: flex;
            align-items: center;
            gap: 18px;
            border-bottom: 3px double #0f172a;
            padding-bottom: 14px;
            margin-bottom: 20px;
        }
        .kop img { width: 64px; height: 64px; object-fit: contain; }
        .kop-text { flex: 1; text-align: center; padding-right: 40px; }
        .kop-univ { font-size: 17px; font-weight: 800; letter-spacing: 0.03em; text-transform: uppercase; margin: 0; }
        .kop-prodi { font-size: 14px; font-weight: 700; color: #1e3a8a; margin: 2px 0; }
        .kop-addr { font-size: 11px; color: #475569; margin: 0; }
        .doc-title { text-align: center; margin-bottom: 20px; }
        .doc-title h2 { font-size: 15px; font-weight: 800; text-transform: uppercase; text-decoration: underline; margin: 0 0 4px; }
        .doc-title p { font-size: 12px; color: #475569; margin: 0; }
        table.meta-tbl { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        table.meta-tbl td { padding: 5px 8px; vertical-align: top; }
        table.grid-tbl { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        table.grid-tbl th, table.grid-tbl td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: center; }
        table.grid-tbl th { background: #f8fafc; font-size: 11px; text-transform: uppercase; color: #334155; }
        .section-box { border: 1px solid #cbd5e1; border-radius: 8px; padding: 12px 15px; margin-bottom: 14px; }
        .section-box h4 { margin: 0 0 6px; font-size: 12px; text-transform: uppercase; color: #1e3a8a; }
        .badge-status { display: inline-block; padding: 3px 10px; border-radius: 99px; font-weight: 800; font-size: 11px; }
        .st-HIGH { background: #fee2e2; color: #b91c1c; }
        .st-MEDIUM { background: #fef3c7; color: #b45309; }
        .st-LOW { background: #dcfce7; color: #15803d; }
        .sig-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 28px; text-align: center; font-size: 12px; }
        .sig-space { height: 64px; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .sheet { box-shadow: none; padding: 12px 18px; max-width: 100%; }
        }
    </style>
</head>
<body>
@php
    $inputs = $assessment->period_inputs ?? [];
    $details = $assessment->rule_results ?? [];
    $ai = data_get($details, 'ai_prediction', []);
    $ack = data_get($details, 'student_acknowledgment');
    $nim = $inputs['nim_asli'] ?? ($assessment->alumni->nim ?? '-');
    $prob = (int) ($ai['do_probability'] ?? data_get($details, 'base_do_probability', 10));
    $verdict = $ai['do_status'] ?? $assessment->risk_level;
    $reviewMap = ['PENDING' => 'Menunggu Tinjauan', 'REVIEWED' => 'Sudah Ditinjau', 'REFERRED' => 'Dirujuk Pembinaan Studi', 'CLOSED' => 'Pembinaan Selesai'];
@endphp

<div class="toolbar">
    <span style="font-weight: 700; color: #475569;">Pratinjau Dokumen Evaluasi &amp; Pembinaan Akademik</span>
    <button class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
</div>

<div class="sheet">
    <div class="kop">
        <img src="{{ asset('assets/media/favicons/logo_harkatnegeri.png') }}" alt="Logo UHN">
        <div class="kop-text">
            <p class="kop-univ">Universitas Harkat Negeri</p>
            <p class="kop-prodi">Program Studi Sarjana Terapan (D-IV) Teknik Informatika</p>
            <p class="kop-addr">Jl. Pendidikan No. 1, Pesurungan Lor, Kec. Margadana, Kota Tegal, Jawa Tengah 52142</p>
        </div>
    </div>

    <div class="doc-title">
        <h2>Lembar Evaluasi Dini &amp; Pembinaan Akademik Mahasiswa</h2>
        <p>Nomor Dokumen: EWS/{{ $assessment->id }}/{{ str_replace('/', '-', $assessment->period_key) }} &bull; Tanggal Cetak: {{ now()->translatedFormat('d F Y') }}</p>
    </div>

    <table class="meta-tbl">
        <tr>
            <td style="width: 22%; font-weight: 700;">Nama Mahasiswa</td>
            <td style="width: 32%;">: {{ $assessment->alumni->nama_lengkap ?? '-' }}</td>
            <td style="width: 22%; font-weight: 700;">Periode Evaluasi</td>
            <td style="width: 24%;">: {{ $assessment->period_key }}</td>
        </tr>
        <tr>
            <td style="font-weight: 700;">NIM</td>
            <td>: {{ $nim }}</td>
            <td style="font-weight: 700;">Tahun Masuk</td>
            <td>: {{ $assessment->alumni->tahun_masuk ?? '-' }}</td>
        </tr>
        <tr>
            <td style="font-weight: 700;">Program Studi</td>
            <td>: {{ $assessment->alumni->prodi ?? 'D IV Teknik Informatika' }}</td>
            <td style="font-weight: 700;">Status Tindak Lanjut</td>
            <td>: <strong>{{ $reviewMap[$assessment->review_status ?? 'PENDING'] ?? 'Menunggu Tinjauan' }}</strong></td>
        </tr>
    </table>

    <table class="grid-tbl">
        <thead>
            <tr>
                <th>Semester Evaluasi</th>
                <th>Capaian SKS Lulus</th>
                <th>IPK Kumulatif</th>
                <th>IPS Terakhir</th>
                <th>MK Nilai D / E</th>
                <th>Indeks Risiko DO</th>
                <th>Kesimpulan Status</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Semester {{ $inputs['semester_aktif'] ?? '-' }}</strong></td>
                <td><strong>{{ $inputs['sks_lulus'] ?? '-' }}</strong> / 144 SKS</td>
                <td><strong>{{ isset($inputs['ipk']) ? number_format((float) $inputs['ipk'], 2) : '-' }}</strong></td>
                <td>{{ isset($inputs['ips']) ? number_format((float) $inputs['ips'], 2) : '-' }}</td>
                <td>{{ (int) ($inputs['mk_wajib_d_e_count'] ?? 0) }} MK</td>
                <td><strong>{{ $prob }}%</strong></td>
                <td><span class="badge-status st-{{ $assessment->risk_level }}">{{ $verdict }}</span></td>
            </tr>
        </tbody>
    </table>

    <div class="section-box">
        <h4>1. Ringkasan Analisis Evaluasi Studi</h4>
        <p style="margin: 0 0 8px;">{{ $ai['summary'] ?? implode(' ', data_get($details, 'reasons', [])) }}</p>
        @if (!empty($ai['key_factors']))
            <ul style="margin: 0; padding-left: 18px;">
                @foreach ($ai['key_factors'] as $f)
                    <li>{{ $f }}</li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="section-box" style="background: #fffbeb; border-color: #fcd34d;">
        <h4>2. Arahan &amp; Catatan Resmi Dosen Pembimbing Akademik / Prodi</h4>
        <p style="margin: 0; font-weight: 600;">
            {{ $assessment->reviewer_notes ?: 'Mahasiswa diharapkan melakukan konsultasi rencana studi bersama Dosen Pembimbing Akademik (DPA) sesuai jadwal akademik yang berlaku.' }}
        </p>
        @if (!empty($ack['acknowledged']))
            <p style="margin: 8px 0 0; font-size: 11.5px; color: #065f46;">
                <strong>Konfirmasi Mahasiswa ({{ \Carbon\Carbon::parse($ack['acknowledged_at'])->format('d/m/Y H:i') }}):</strong>
                "{{ $ack['student_note'] }}"
            </p>
        @endif
    </div>

    <p style="font-size: 11px; color: #64748b; font-style: italic; margin-top: 8px;">
        Catatan: Dokumen ini diterbitkan sebagai instrumen pembinaan akademik dini (advisory) untuk mendukung kelulusan tepat waktu dan pencegahan putus studi.
    </p>

    <div class="sig-grid">
        <div>
            <div>Mengetahui,<br><strong>Ketua Program Studi</strong></div>
            <div class="sig-space"></div>
            <div>( ___________________________ )</div>
        </div>
        <div>
            <div>Pembimbing,<br><strong>Dosen Wali / DPA</strong></div>
            <div class="sig-space"></div>
            <div>( {{ $assessment->reviewer->username ?? '___________________________' }} )</div>
        </div>
        <div>
            <div>Tegal, {{ now()->translatedFormat('d F Y') }}<br><strong>Mahasiswa Ybs.</strong></div>
            <div class="sig-space"></div>
            <div>( <strong>{{ $assessment->alumni->nama_lengkap ?? '___________________________' }}</strong> )</div>
        </div>
    </div>
</div>
</body>
</html>
