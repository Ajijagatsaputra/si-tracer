<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class AcademicRiskAiService
{
    /**
     * Analisis transkrip mahasiswa menggunakan model AI (.env DEEPSEEK_API_KEY)
     * dengan tetap mengunci metrik faktual transkrip agar akurat.
     */
    public function analyzeTranscriptStudent(array $structuredStudent, string $rawPdfText, string $fileName = ''): array
    {
        $fallback = $this->buildDeterministicInsight($structuredStudent);
        $hasCourses = ($structuredStudent['total_mk_terbaca'] ?? 0) >= 4;

        $sisaSks = max(0, 144 - (int) $structuredStudent['sks_lulus']);
        $context = sprintf(
            "DATA TERVERIFIKASI SISTEM:\n- NIM: %s | Nama: %s | Sem Terakhir Bernilai: %d\n- SKS Lulus: %s/144 (sisa %d SKS) | IPK: %.2f | IPS Sem %d: %.2f | MK Nilai D/E: %d",
            $structuredStudent['nim'],
            $structuredStudent['nama_lengkap'],
            $structuredStudent['semester_aktif'],
            $structuredStudent['sks_lulus'],
            $sisaSks,
            $structuredStudent['ipk'],
            $structuredStudent['semester_aktif'],
            $structuredStudent['ips'],
            $structuredStudent['mk_wajib_d_e_count']
        );

        $excerpt = mb_substr($rawPdfText, 0, 9000);
        $prompt = <<<PROMPT
Anda adalah Sistem Pakar Evaluasi Akademik & Prediksi Drop Out (DO) Program Studi Teknik Informatika (syarat lulus 144 SKS, IPK minimal 2.00, masa studi normal 8 semester, maks 14 semester).
{$context}

Teks Dokumen ({$fileName}):
{$excerpt}

Kembalikan HANYA JSON valid:
{
  "students": [
    {
      "nim": "{$structuredStudent['nim']}",
      "nama_lengkap": "{$structuredStudent['nama_lengkap']}",
      "semester_aktif": {$structuredStudent['semester_aktif']},
      "sks_lulus": {$structuredStudent['sks_lulus']},
      "ipk": {$structuredStudent['ipk']},
      "ips": {$structuredStudent['ips']},
      "mk_wajib_d_e_count": {$structuredStudent['mk_wajib_d_e_count']},
      "do_status": "BERPOTENSI TINGGI DO | RAWAN / WASPADA DO | AMAN (TIDAK BERPOTENSI DO)",
      "do_probability": 1-99,
      "summary": "Analisis tajam 2-3 kalimat Bahasa Indonesia sesuai data terverifikasi.",
      "key_factors": ["Faktor spesifik 1", "Faktor spesifik 2", "Faktor spesifik 3"],
      "ai_recommendations": ["Rekomendasi konkret 1", "Rekomendasi konkret 2"]
    }
  ]
}
PROMPT;

        $resp = $this->requestCompletion($prompt);
        $parsed = $resp['success'] ? $this->parseJson($resp['text']) : null;
        $aiStudents = $parsed['students'] ?? null;

        if (is_array($aiStudents) && !empty($aiStudents)) {
            if (count($aiStudents) === 1 && $hasCourses) {
                return [array_merge($aiStudents[0], $structuredStudent, [
                    'do_status' => $aiStudents[0]['do_status'] ?? $fallback['do_status'],
                    'do_probability' => $aiStudents[0]['do_probability'] ?? $fallback['do_probability'],
                    'summary' => $aiStudents[0]['summary'] ?? $fallback['summary'],
                    'key_factors' => $aiStudents[0]['key_factors'] ?? $fallback['key_factors'],
                    'ai_recommendations' => $aiStudents[0]['ai_recommendations'] ?? $fallback['ai_recommendations'],
                ])];
            }
            return $aiStudents;
        }

        return [array_merge($structuredStudent, $fallback)];
    }

    /**
     * Prediksi kemungkinan DO untuk batch mahasiswa dari impor CSV / Excel.
     */
    public function analyzeBatch(array $items): array
    {
        if (empty($items)) {
            return [];
        }

        $results = [];
        foreach (array_chunk($items, 15, true) as $chunk) {
            $rowsText = [];
            foreach ($chunk as $key => $item) {
                $in = $item['input'];
                $rowsText[] = sprintf(
                    "- ID:%s | NIM:%s | Nama:%s | Sem:%s | SKS:%s | IPK:%s | IPS:%s | MK_DE:%d | Status:%s | Level:%s",
                    $key,
                    $item['nim'],
                    $item['nama'],
                    $in['semester_aktif'] ?? 1,
                    $in['sks_lulus'] ?? 0,
                    $in['ipk'] ?? 0,
                    $in['ips'] ?? 0,
                    (int) ($in['mk_wajib_d_e_count'] ?? 0),
                    $in['status_periode'] ?? 'AKTIF',
                    $item['assessment']['risk_level'] ?? 'MEDIUM'
                );
            }

            $list = implode("\n", $rowsText);
            $prompt = <<<PROMPT
Analisis potensi Drop Out (DO) mahasiswa Teknik Informatika berikut (target lulus 144 SKS, IPK min 2.00, maks 14 semester):
{$list}

Kembalikan HANYA JSON valid:
{"predictions":{"ID_KEY":{"do_status":"BERPOTENSI TINGGI DO | RAWAN / WASPADA DO | AMAN (TIDAK BERPOTENSI DO)","do_probability":1-99,"summary":"2 kalimat analisis.","key_factors":["Poin 1","Poin 2"],"ai_recommendations":["Saran 1","Saran 2"]}}}
PROMPT;

            $resp = $this->requestCompletion($prompt);
            $preds = ($resp['success'] ? ($this->parseJson($resp['text'])['predictions'] ?? []) : []);

            foreach ($chunk as $key => $item) {
                $raw = $preds[(string) $key] ?? $preds[$key] ?? null;
                $results[$key] = $this->normalizePrediction($raw, $item['assessment'], $item['input']);
            }
        }

        return $results;
    }

    public function normalizePrediction(?array $rawAi, array $ruleAssessment, array $input): array
    {
        $risk = $ruleAssessment['risk_level'] ?? 'MEDIUM';
        $fallback = $this->buildDeterministicInsight(array_merge($input, ['risk_override' => $risk]));

        $prob = isset($rawAi['do_probability']) && is_numeric($rawAi['do_probability'])
            ? max(1, min(99, (int) round((float) $rawAi['do_probability'])))
            : ($ruleAssessment['base_do_probability'] ?? $fallback['do_probability']);

        $status = !empty($rawAi['do_status']) ? strtoupper(trim((string) $rawAi['do_status'])) : $fallback['do_status'];

        return [
            'do_status' => $status,
            'is_do_risk' => $risk === 'HIGH' || $prob >= 60,
            'do_probability' => $prob,
            'summary' => !empty($rawAi['summary']) ? trim((string) $rawAi['summary']) : $fallback['summary'],
            'key_factors' => !empty($rawAi['key_factors']) && is_array($rawAi['key_factors'])
                ? array_values(array_filter(array_map('strval', $rawAi['key_factors'])))
                : $fallback['key_factors'],
            'ai_recommendations' => !empty($rawAi['ai_recommendations']) && is_array($rawAi['ai_recommendations'])
                ? array_values(array_filter(array_map('strval', $rawAi['ai_recommendations'])))
                : $fallback['ai_recommendations'],
            'daftar_mk_d_e' => !empty($rawAi['daftar_mk_d_e']) && is_array($rawAi['daftar_mk_d_e'])
                ? array_values($rawAi['daftar_mk_d_e'])
                : ($input['daftar_mk_d_e'] ?? []),
            'total_mk_terbaca' => $rawAi['total_mk_terbaca'] ?? ($input['total_mk_terbaca'] ?? null),
        ];
    }

    public function buildDeterministicInsight(array $st): array
    {
        $ipk = (float) ($st['ipk'] ?? 0);
        $ips = (float) ($st['ips'] ?? $ipk);
        $sks = (int) ($st['sks_lulus'] ?? 0);
        $sem = max(1, (int) ($st['semester_aktif'] ?? 1));
        $de = (int) ($st['mk_wajib_d_e_count'] ?? 0);
        $mkCount = (int) ($st['total_mk_terbaca'] ?? 0);
        $sisa = max(0, 144 - $sks);
        $risk = $st['risk_override'] ?? (($ipk < 2.0 || $de >= 3) ? 'HIGH' : (($ipk < 2.5 || $de >= 1) ? 'MEDIUM' : 'LOW'));

        if ($risk === 'LOW') {
            $tail = ($sem >= 7 && $sisa > 0 && $sisa <= 8)
                ? " Seluruh mata kuliah hingga Semester {$sem} telah tuntas dan hanya menyisakan {$sisa} SKS Tugas Akhir/Skripsi di Semester 8."
                : '';
            return [
                'do_status' => 'AMAN (TIDAK BERPOTENSI DO)',
                'do_probability' => $sks >= 130 ? 3 : 8,
                'summary' => sprintf('Mahasiswa berada pada kondisi akademik aman dan tidak berpotensi DO. Capaian hingga Semester %d menunjukkan %d/144 SKS lulus dengan IPK %.2f dan IPS terakhir %.2f tanpa nilai D/E.%s', $sem, $sks, $ipk, $ips, $tail),
                'key_factors' => array_values(array_filter([
                    $mkCount > 0 ? "Perkuliahan hingga Semester {$sem} selesai dinilai ({$mkCount} mata kuliah, {$sks}/144 SKS)." : "Capaian {$sks}/144 SKS pada Semester {$sem} memenuhi target evaluasi.",
                    sprintf('IPK kumulatif stabil (%.2f) dengan IPS terakhir %.2f.', $ipk, $ips),
                    $de === 0 ? 'Tidak terdapat mata kuliah bernilai D maupun E.' : null,
                ])),
                'ai_recommendations' => [
                    $sem >= 7 && $sisa > 0 ? 'Fokuskan bimbingan penyelesaian Tugas Akhir / Skripsi agar lulus tepat waktu.' : 'Pertahankan performa akademik dan ambil paket SKS optimal semester depan.',
                    'Lakukan pemantauan bimbingan reguler tanpa tindakan peringatan akademik.',
                ],
            ];
        }

        if ($risk === 'HIGH') {
            return [
                'do_status' => 'BERPOTENSI TINGGI DO',
                'do_probability' => min(94, max(68, (int) round(72 + max(0, (2.0 - $ipk) * 18) + ($de * 4)))),
                'summary' => sprintf('Mahasiswa memiliki risiko tinggi mengalami evaluasi DO pada Semester %d dengan perolehan %d/144 SKS, IPK %.2f, dan %d mata kuliah bernilai D/E.', $sem, $sks, $ipk, $de),
                'key_factors' => [
                    sprintf('IPK %.2f dan IPS terakhir %.2f berada di bawah standar aman kelulusan.', $ipk, $ips),
                    "Terdapat {$de} mata kuliah bernilai D/E serta sisa beban {$sisa} SKS.",
                ],
                'ai_recommendations' => [
                    'Terbitkan panggilan pembinaan intensif bersama Dosen Wali (DPA) dan Kaprodi.',
                    'Susun rencana perbaikan nilai D/E dan evaluasi kelayakan penyelesaian masa studi.',
                ],
            ];
        }

        return [
            'do_status' => 'RAWAN / WASPADA DO',
            'do_probability' => min(62, max(28, (int) round(36 + max(0, (2.75 - $ipk) * 14) + ($de * 5)))),
            'summary' => sprintf('Mahasiswa berada pada kategori waspada evaluasi akademik di Semester %d (%d/144 SKS, IPK %.2f, IPS %.2f, dan %d MK nilai D/E).', $sem, $sks, $ipk, $ips, $de),
            'key_factors' => [
                sprintf('IPK %.2f / IPS %.2f berada pada rentang yang memerlukan pendampingan.', $ipk, $ips),
                "Perolehan {$sks} SKS dengan {$de} mata kuliah bernilai D/E yang wajib diperbaiki.",
            ],
            'ai_recommendations' => [
                'Wajibkan konsultasi KRS bersama Dosen Wali (DPA) untuk memprioritaskan pengulangan MK nilai D/E.',
                'Pantau target kenaikan IPS pada akhir semester berjalan.',
            ],
        ];
    }

    private function requestCompletion(string $prompt): array
    {
        // 1) Primary: DeepSeek via Hugging Face Router (.env DEEPSEEK_API_KEY)
        $dsKey = config('services.deepseek.key');
        $dsUrl = config('services.deepseek.url', 'https://router.huggingface.co/v1/chat/completions');
        $dsModel = config('services.deepseek.model', 'deepseek-ai/DeepSeek-V4.1-Flash-1017');

        if ($dsKey && $dsUrl) {
            $res = $this->postJson($dsUrl, [
                'model' => $dsModel,
                'messages' => [['role' => 'user', 'content' => $prompt]],
                'max_tokens' => 1800,
                'temperature' => 0.2,
            ], ['Authorization: Bearer ' . $dsKey]);

            $txt = $res['json']['choices'][0]['message']['content'] ?? null;
            if ($res['code'] === 200 && is_string($txt) && trim($txt) !== '') {
                return ['success' => true, 'text' => $this->stripThink($txt)];
            }
            Log::info("AcademicRiskAi primary HTTP {$res['code']}, trying fallback.");
        }

        // 2) Fallback: Gemini API
        $gKey = config('services.gemini.key');
        $gUrl = config('services.gemini.url');
        if ($gKey && $gUrl) {
            $res = $this->postJson($gUrl . '?key=' . $gKey, [
                'contents' => [['parts' => [['text' => $prompt]]]],
            ]);
            $txt = $res['json']['candidates'][0]['content']['parts'][0]['text'] ?? null;
            if ($res['code'] === 200 && is_string($txt) && trim($txt) !== '') {
                return ['success' => true, 'text' => trim($txt)];
            }
        }

        // 3) Fallback: OpenRouter
        $orKey = config('services.openrouter.key');
        $orUrl = config('services.openrouter.url', 'https://openrouter.ai/api/v1/chat/completions');
        if ($orKey && $orUrl) {
            foreach (['deepseek/deepseek-chat-v3-0324:free', 'google/gemini-2.0-flash-exp:free'] as $model) {
                $res = $this->postJson($orUrl, [
                    'model' => $model,
                    'messages' => [['role' => 'user', 'content' => $prompt]],
                    'max_tokens' => 1800,
                ], ['Authorization: Bearer ' . $orKey]);

                $txt = $res['json']['choices'][0]['message']['content'] ?? null;
                if ($res['code'] === 200 && is_string($txt) && trim($txt) !== '') {
                    return ['success' => true, 'text' => $this->stripThink($txt)];
                }
            }
        }

        return ['success' => false, 'text' => ''];
    }

    private function postJson(string $url, array $payload, array $extraHeaders = []): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json'], $extraHeaders),
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 35,
        ]);
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return ['code' => $code, 'json' => json_decode((string) $raw, true) ?: []];
    }

    private function stripThink(string $text): string
    {
        return trim((string) preg_replace('/<think>.*?<\/think>/s', '', $text));
    }

    private function parseJson(string $text): ?array
    {
        $clean = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($text));
        $decoded = json_decode((string) $clean, true);
        if (is_array($decoded)) {
            return $decoded;
        }
        if (preg_match('/\{.*\}/s', $text, $m)) {
            $decoded = json_decode($m[0], true);
            return is_array($decoded) ? $decoded : null;
        }
        return null;
    }
}
