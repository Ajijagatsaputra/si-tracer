@php
    $alumni = $assessment->alumni;
    $inputs = $assessment->period_inputs ?? [];
    $details = $assessment->rule_results ?? [];
    $ai = data_get($details, 'ai_prediction', []);

    $nama = $alumni->nama_lengkap ?? 'Mahasiswa';
    $nim = $inputs['nim_asli'] ?? ($alumni->nim ?? '-');
    $prodi = $alumni->prodi ?? 'D IV Teknik Informatika';
    $sem = $inputs['semester_aktif'] ?? '-';
    $sks = $inputs['sks_lulus'] ?? '-';
    $ipk = isset($inputs['ipk']) ? number_format((float) $inputs['ipk'], 2) : '-';
    $ips = isset($inputs['ips']) ? number_format((float) $inputs['ips'], 2) : '-';
    $deCount = (int) ($inputs['mk_wajib_d_e_count'] ?? 0);
    $prob = (int) ($ai['do_probability'] ?? data_get($details, 'base_do_probability', 10));
    $verdict = $ai['do_status'] ?? $assessment->risk_level;
    $summary = $ai['summary'] ?? implode(' ', data_get($details, 'reasons', []));
    $recs = $ai['ai_recommendations'] ?? [];

    $statusBg = match ($assessment->risk_level) {
        'HIGH' => '#fee2e2',
        'MEDIUM' => '#fef3c7',
        default => '#dcfce7',
    };
    $statusColor = match ($assessment->risk_level) {
        'HIGH' => '#b91c1c',
        'MEDIUM' => '#b45309',
        default => '#15803d',
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $customSubject }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:'Segoe UI',Arial,Helvetica,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f1f5f9;padding:28px 14px;">
        <tr>
            <td align="center">
                <table role="presentation" width="640" cellspacing="0" cellpadding="0" style="max-width:640px;width:100%;background-color:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e2e8f0;box-shadow:0 8px 24px rgba(15,23,42,0.06);">
                    <!-- Header Banner -->
                    <tr>
                        <td style="background:linear-gradient(135deg,#0f172a 0%,#1e3a8a 100%);padding:26px 30px;color:#ffffff;">
                            <div style="font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#93c5fd;margin-bottom:6px;">
                                Universitas Harkat Negeri &bull; Program Studi D-IV Teknik Informatika
                            </div>
                            <h1 style="margin:0;font-size:20px;font-weight:800;line-height:1.3;color:#ffffff;">
                                Pemberitahuan Evaluasi &amp; Pembinaan Akademik
                            </h1>
                            <div style="margin-top:10px;display:inline-block;background:rgba(255,255,255,0.14);border:1px solid rgba(255,255,255,0.22);border-radius:999px;padding:4px 12px;font-size:12px;font-weight:600;color:#f8fafc;">
                                Periode Evaluasi: {{ $assessment->period_key }}
                            </div>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:28px 30px;">
                            <p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#1e293b;">
                                Yth. Saudara/i <strong>{{ $nama }}</strong> (NIM: <strong>{{ $nim }}</strong>),
                            </p>
                            <p style="margin:0 0 18px;font-size:13.5px;line-height:1.6;color:#475569;">
                                Berikut kami sampaikan hasil evaluasi perkembangan studi Anda pada Program Studi <strong>{{ $prodi }}</strong> sebagai bagian dari Sistem Peringatan Dini &amp; Pembinaan Akademik:
                            </p>

                            <!-- Status & DO Index -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;margin-bottom:18px;">
                                <tr>
                                    <td style="padding:14px 16px;">
                                        <span style="display:inline-block;background:{{ $statusBg }};color:{{ $statusColor }};padding:5px 12px;border-radius:999px;font-size:12px;font-weight:800;text-transform:uppercase;">
                                            {{ $verdict }}
                                        </span>
                                    </td>
                                    <td align="right" style="padding:14px 16px;font-size:13px;color:#334155;">
                                        Indeks Kemungkinan DO: <strong style="color:{{ $statusColor }};font-size:15px;">{{ $prob }}%</strong>
                                    </td>
                                </tr>
                            </table>

                            <!-- Academic Metrics Table -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;margin-bottom:20px;font-size:13px;">
                                <thead>
                                    <tr style="background:#f8fafc;">
                                        <th style="border:1px solid #e2e8f0;padding:8px 6px;font-size:11px;color:#64748b;text-transform:uppercase;">Semester</th>
                                        <th style="border:1px solid #e2e8f0;padding:8px 6px;font-size:11px;color:#64748b;text-transform:uppercase;">SKS Lulus</th>
                                        <th style="border:1px solid #e2e8f0;padding:8px 6px;font-size:11px;color:#64748b;text-transform:uppercase;">IPK</th>
                                        <th style="border:1px solid #e2e8f0;padding:8px 6px;font-size:11px;color:#64748b;text-transform:uppercase;">IPS</th>
                                        <th style="border:1px solid #e2e8f0;padding:8px 6px;font-size:11px;color:#64748b;text-transform:uppercase;">MK Nilai D/E</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td align="center" style="border:1px solid #e2e8f0;padding:9px 6px;font-weight:700;">Sem {{ $sem }}</td>
                                        <td align="center" style="border:1px solid #e2e8f0;padding:9px 6px;font-weight:700;">{{ $sks }} / 144</td>
                                        <td align="center" style="border:1px solid #e2e8f0;padding:9px 6px;font-weight:700;">{{ $ipk }}</td>
                                        <td align="center" style="border:1px solid #e2e8f0;padding:9px 6px;font-weight:700;">{{ $ips }}</td>
                                        <td align="center" style="border:1px solid #e2e8f0;padding:9px 6px;font-weight:700;color:{{ $deCount > 0 ? '#dc2626' : '#059669' }};">{{ $deCount }} MK</td>
                                    </tr>
                                </tbody>
                            </table>

                            <!-- Catatan & Arahan Dosen Wali / Kaprodi -->
                            <div style="background:#fffbeb;border:1px solid #fde68a;border-left:4px solid #d97706;border-radius:10px;padding:15px 18px;margin-bottom:18px;">
                                <div style="font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:0.05em;color:#b45309;margin-bottom:6px;">
                                    Catatan &amp; Arahan Dosen Wali / Kaprodi
                                </div>
                                <p style="margin:0;font-size:14px;font-weight:600;line-height:1.6;color:#0f172a;">
                                    "{{ $customNote }}"
                                </p>
                            </div>

                            <!-- Ringkasan Analisis & Rekomendasi -->
                            @if ($summary !== '')
                                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:14px 16px;margin-bottom:22px;">
                                    <div style="font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:0.05em;color:#1d4ed8;margin-bottom:6px;">
                                        Ringkasan Evaluasi Studi
                                    </div>
                                    <p style="margin:0 0 8px;font-size:13px;line-height:1.6;color:#334155;">{{ $summary }}</p>
                                    @if (!empty($recs))
                                        <ul style="margin:0;padding-left:18px;font-size:12.5px;color:#475569;line-height:1.55;">
                                            @foreach ($recs as $rec)
                                                <li style="margin-bottom:4px;">{{ $rec }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            @endif

                            <!-- CTA Button -->
                            <div style="text-align:center;margin:24px 0 8px;">
                                <a href="{{ $portalUrl }}" target="_blank"
                                    style="display:inline-block;background:#2563eb;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;padding:12px 26px;border-radius:8px;">
                                    Buka Portal &amp; Konfirmasi Bimbingan
                                </a>
                            </div>
                        </td>
                    </tr>

                    <!-- Advisory Footer -->
                    <tr>
                        <td style="background:#f8fafc;border-top:1px solid #e2e8f0;padding:16px 30px;font-size:11.5px;line-height:1.55;color:#64748b;text-align:center;">
                            Pemberitahuan ini dikirim melalui sistem <strong>Tracer Study &amp; Peringatan Dini Akademik TI UHN</strong>.<br>
                            Hasil evaluasi bersifat <em>advisory</em> untuk mendukung kelulusan tepat waktu dan bukan keputusan DO otomatis.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
