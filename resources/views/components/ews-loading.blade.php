{{--
    Komponen Loading Analisis Transkrip (dipakai Admin & Mahasiswa)
    Props: $formId (id form upload), $buttonId (id tombol submit)
--}}
<div class="ews-loading-backdrop" id="ewsLoadingOverlay" aria-live="polite" aria-hidden="true">
    <div class="ews-loading-card">
        <div class="ews-scan-doc mb-3">
            <i class="fa fa-file-pdf"></i>
            <span class="ews-scan-line"></span>
        </div>

        <h5 class="fw-bold text-dark mb-1">Menganalisis Transkrip Nilai</h5>
        <p class="text-muted small mb-3" id="ewsLoadingSubtitle">Mohon tunggu, proses ini memerlukan beberapa detik...</p>

        <div class="ews-progress mb-3">
            <div class="ews-progress-bar" id="ewsProgressBar"></div>
        </div>

        <ul class="ews-steps" id="ewsSteps">
            <li data-step="0"><span class="ews-step-dot"></span> Membaca dokumen PDF</li>
            <li data-step="1"><span class="ews-step-dot"></span> Mengekstrak tabel mata kuliah &amp; nilai</li>
            <li data-step="2"><span class="ews-step-dot"></span> Menghitung SKS, IPK &amp; IPS semester</li>
            <li data-step="3"><span class="ews-step-dot"></span> Menganalisis potensi Drop Out (DO)</li>
            <li data-step="4"><span class="ews-step-dot"></span> Menyusun rekomendasi tindak lanjut</li>
        </ul>

        <div class="text-muted mt-3" style="font-size: 0.72rem;">
            <i class="fa fa-clock me-1"></i> Waktu berjalan: <span id="ewsElapsed">0</span> detik
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById(@json($formId));
        const button = document.getElementById(@json($buttonId));
        const overlay = document.getElementById('ewsLoadingOverlay');
        if (!form || !overlay) return;

        const steps = overlay.querySelectorAll('#ewsSteps li');
        const bar = document.getElementById('ewsProgressBar');
        const elapsedEl = document.getElementById('ewsElapsed');
        const subtitle = document.getElementById('ewsLoadingSubtitle');
        const fileInput = form.querySelector('input[type="file"]');

        // Durasi tiap tahap (ms) — tahap terakhir bertahan hingga respons server tiba
        const stepDurations = [1500, 2500, 2000, 6000];

        form.addEventListener('submit', function () {
            if (!form.checkValidity()) return;

            const fileName = fileInput?.files?.[0]?.name || '';
            const isPdf = fileName.toLowerCase().endsWith('.pdf');
            subtitle.textContent = fileName
                ? `Memproses ${isPdf ? 'transkrip' : 'rekap nilai'}: ${fileName}`
                : 'Mohon tunggu, proses ini memerlukan beberapa detik...';

            if (!isPdf) {
                steps[0].innerHTML = '<span class="ews-step-dot"></span> Membaca file CSV / Excel';
            }

            if (button) {
                button.disabled = true;
                button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Menganalisis...';
            }

            overlay.classList.add('show');
            overlay.setAttribute('aria-hidden', 'false');

            // Animasi tahapan proses
            let current = 0;
            const activate = (index) => {
                steps.forEach((li, i) => {
                    li.classList.toggle('done', i < index);
                    li.classList.toggle('active', i === index);
                });
                bar.style.width = Math.min(92, Math.round(((index + 0.6) / steps.length) * 100)) + '%';
            };
            activate(0);

            const advance = () => {
                if (current >= stepDurations.length) return;
                setTimeout(() => {
                    current++;
                    activate(current);
                    advance();
                }, stepDurations[current]);
            };
            advance();

            // Penghitung waktu berjalan
            let seconds = 0;
            setInterval(() => { elapsedEl.textContent = ++seconds; }, 1000);
        });
    });
</script>
