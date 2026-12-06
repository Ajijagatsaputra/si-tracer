/**
 * Gemini / DeepSeek AI Integration for Tracer Study
 * Handles PDF Transcript extraction, 3-stage progress UI, and structured Career Prediction cards
 */
(function () {
    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function pickJobMeta(title, idx) {
        const t = title.toLowerCase();
        const tones = ['tone-blue', 'tone-emerald', 'tone-violet', 'tone-amber'];
        const tone = tones[idx % tones.length];
        let icon = 'fa-briefcase';

        if (t.includes('security') || t.includes('cyber')) icon = 'fa-shield-alt';
        else if (t.includes('network') || t.includes('hardware')) icon = 'fa-network-wired';
        else if (t.includes('ai') || t.includes('ml')) icon = 'fa-brain';
        else if (t.includes('database')) icon = 'fa-database';
        else if (t.includes('software') || t.includes('developer') || t.includes('api')) icon = 'fa-code';
        else if (t.includes('design') || t.includes('graphic')) icon = 'fa-palette';
        else if (t.includes('project') || t.includes('business')) icon = 'fa-chart-line';
        else if (t.includes('tester')) icon = 'fa-vial';
        else if (t.includes('writer')) icon = 'fa-pen-nib';
        else if (t.includes('support') || t.includes('helpdesk')) icon = 'fa-headset';

        const rankLabel = idx === 0 ? 'Rekomendasi #1' : `Opsi Karir #${idx + 1}`;
        return { icon, tone, rankLabel };
    }

    function parseStructuredAi(rawText) {
        const lines = String(rawText || '')
            .split(/\r?\n/)
            .map(l => l.replace(/^\s*[-•*]+\s*/, '').trim())
            .filter(Boolean);

        const intro = [];
        const jobs = [];
        let conclusion = '';
        let seenHeader = false;
        let currentJob = null;

        for (let i = 0; i < lines.length; i++) {
            const line = lines[i];
            const cleanHeading = line.replace(/^#+\s*/, '').trim();

            if (/^hasil\s+cepat$/i.test(cleanHeading)) {
                seenHeader = true;
                continue;
            }

            const kesimpulanMatch = line.match(/^kesimpulan(?:\s+singkat)?\s*:\s*(.+)$/i);
            if (kesimpulanMatch) {
                conclusion = kesimpulanMatch[1].trim();
                currentJob = null;
                continue;
            }

            const whyMatch = line.match(/^kenapa\s+cocok\s*:\s*(.+)$/i);
            if (whyMatch) {
                seenHeader = true;
                if (!currentJob) {
                    const prevTitle = intro.length ? intro.pop() : 'Rekomendasi Karir TI';
                    currentJob = { title: prevTitle.replace(/^\d+\.\s*/, ''), why: '', skills: [] };
                    jobs.push(currentJob);
                }
                currentJob.why = whyMatch[1].trim();
                continue;
            }

            const skillMatch = line.match(/^skill(?:\s+unggulan)?\s*:\s*(.+)$/i);
            if (skillMatch) {
                seenHeader = true;
                if (!currentJob) {
                    currentJob = { title: 'Rekomendasi Karir TI', why: '', skills: [] };
                    jobs.push(currentJob);
                }
                currentJob.skills = skillMatch[1]
                    .replace(/\.$/, '')
                    .split(/[,;|]+/)
                    .map(s => s.trim())
                    .filter(Boolean);
                currentJob = null;
                continue;
            }

            // Lookahead: if next line is "Kenapa cocok:", this line is definitely a Job Title
            const nextLine = lines[i + 1] || '';
            if (/^kenapa\s+cocok\s*:/i.test(nextLine) || (seenHeader && line.length <= 55 && !/[.!?]$/.test(line))) {
                seenHeader = true;
                currentJob = { title: cleanHeading.replace(/^\d+[\).\s-]+/, ''), why: '', skills: [] };
                jobs.push(currentJob);
                continue;
            }

            if (!seenHeader && jobs.length === 0) {
                intro.push(line);
            } else if (currentJob && !currentJob.why) {
                currentJob.why = line;
            } else if (!conclusion) {
                conclusion = line;
            }
        }

        return { intro: intro.join(' '), jobs, conclusion };
    }

    function renderAiCareerPrediction(rawText) {
        if (!rawText || !String(rawText).trim()) return '';
        const parsed = parseStructuredAi(rawText);

        // Fallback if unstructured text
        if (parsed.jobs.length === 0) {
            const safeParagraphs = String(rawText)
                .split(/\r?\n/)
                .map(l => l.trim())
                .filter(Boolean)
                .map(l => `<p class="mb-2">${escapeHtml(l)}</p>`)
                .join('');
            return `<div class="ai-why-box">${safeParagraphs}</div>`;
        }

        let html = '';

        if (parsed.intro) {
            html += `
                <div class="ai-intro-box">
                    <i class="fa fa-magic fs-5 mt-1 flex-shrink-0"></i>
                    <div>${escapeHtml(parsed.intro)}</div>
                </div>`;
        }

        html += '<div class="ai-jobs-grid">';
        parsed.jobs.forEach((job, idx) => {
            const meta = pickJobMeta(job.title, idx);
            const skillsHtml = (job.skills || [])
                .map(s => `<span class="ai-skill-chip"><i class="fa fa-check-circle"></i> ${escapeHtml(s)}</span>`)
                .join('');

            html += `
                <div class="ai-job-card">
                    <div class="ai-job-top">
                        <div class="d-flex align-items-center gap-3">
                            <span class="ai-job-icon ${meta.tone}"><i class="fa ${meta.icon}"></i></span>
                            <h6 class="ai-job-title">${escapeHtml(job.title)}</h6>
                        </div>
                        <span class="ai-job-rank"><i class="fa fa-star"></i> ${meta.rankLabel}</span>
                    </div>
                    ${job.why ? `
                        <div class="ai-why-box">
                            <div class="ai-why-label"><i class="fa fa-lightbulb"></i> Alasan Kecocokan</div>
                            <div>${escapeHtml(job.why)}</div>
                        </div>` : ''}
                    ${skillsHtml ? `
                        <div>
                            <div class="ai-skills-label">Skill Unggulan</div>
                            <div class="ai-skills-wrap">${skillsHtml}</div>
                        </div>` : ''}
                </div>`;
        });
        html += '</div>';

        if (parsed.conclusion) {
            html += `
                <div class="ai-conclusion-box">
                    <i class="fa fa-compass fs-5"></i>
                    <div><strong>Kesimpulan Arah Karir:</strong> ${escapeHtml(parsed.conclusion)}</div>
                </div>`;
        }

        return html;
    }

    window.renderAiCareerPrediction = renderAiCareerPrediction;

    document.addEventListener('DOMContentLoaded', function () {
        const transcriptInput = document.getElementById('transcript_input');
        const dropzone = document.getElementById('ai_dropzone');
        const fileChip = document.getElementById('selected_transcript_chip');
        const fileNameEl = document.getElementById('selected_transcript_name');
        const aiLoading = document.getElementById('ai_loading');
        const aiStatusText = document.getElementById('ai_status_text');
        const predictionResults = document.getElementById('prediction_results');
        const predictionText = document.getElementById('prediction_text');
        const closeBtn = document.getElementById('close_ai_loading');
        const copyBtn = document.getElementById('btn_copy_ai_result');

        let latestRawText = predictionText?.dataset?.initialPrediction || '';

        function setStage(stageNum, message) {
            if (aiStatusText && message) aiStatusText.innerText = message;
            [1, 2, 3].forEach(n => {
                const pill = document.getElementById('ai_stage_' + n);
                if (!pill) return;
                pill.classList.toggle('active', n === stageNum);
                pill.classList.toggle('done', n < stageNum);
            });
        }

        // Pre-render saved prediction if available
        if (latestRawText && predictionText && predictionResults) {
            predictionText.innerHTML = renderAiCareerPrediction(latestRawText);
            predictionResults.style.display = 'block';
        }

        copyBtn?.addEventListener('click', async function () {
            if (!latestRawText) return;
            try {
                await navigator.clipboard.writeText(latestRawText);
                const original = copyBtn.innerHTML;
                copyBtn.innerHTML = '<i class="fa fa-check"></i> Tersalin!';
                setTimeout(() => { copyBtn.innerHTML = original; }, 1800);
            } catch (_) {}
        });

        if (!transcriptInput) return;

        if (aiLoading) {
            aiLoading.classList.add('d-none');
            aiLoading.classList.remove('d-flex');
        }

        closeBtn?.addEventListener('click', function () {
            aiLoading?.classList.add('d-none');
            aiLoading?.classList.remove('d-flex');
        });

        if (dropzone) {
            ['dragenter', 'dragover'].forEach(evt => {
                dropzone.addEventListener(evt, e => {
                    e.preventDefault();
                    dropzone.classList.add('is-dragover');
                });
            });
            ['dragleave', 'drop'].forEach(evt => {
                dropzone.addEventListener(evt, e => {
                    e.preventDefault();
                    dropzone.classList.remove('is-dragover');
                });
            });
            dropzone.addEventListener('drop', e => {
                const files = e.dataTransfer?.files;
                if (files && files.length > 0) {
                    transcriptInput.files = files;
                    transcriptInput.dispatchEvent(new Event('change'));
                }
            });
        }

        transcriptInput.addEventListener('change', async function (e) {
            const file = e.target.files[0];
            if (!file) return;

            if (file.type !== 'application/pdf') {
                Swal.fire({
                    icon: 'error',
                    title: 'Format File Harus PDF',
                    text: 'Silakan unggah dokumen Transkrip Nilai dalam format PDF.',
                    confirmButtonColor: '#2563eb'
                });
                transcriptInput.value = '';
                return;
            }

            if (fileChip && fileNameEl) {
                const sizeKb = file.size > 1048576
                    ? (file.size / 1048576).toFixed(2) + ' MB'
                    : Math.max(1, Math.round(file.size / 1024)) + ' KB';
                fileNameEl.textContent = `${file.name} (${sizeKb})`;
                fileChip.classList.remove('d-none');
            }

            aiLoading?.classList.remove('d-none');
            aiLoading?.classList.add('d-flex');
            setStage(1, 'Tahap 1/3: Mengekstrak nilai mata kuliah dari PDF...');

            const uiTimeout = setTimeout(() => {
                if (aiLoading?.classList.contains('d-flex')) {
                    aiLoading.classList.add('d-none');
                    aiLoading.classList.remove('d-flex');
                    Swal.fire({
                        icon: 'info',
                        title: 'Waktu Analisis Habis',
                        text: 'Proses AI memakan waktu lebih lama dari biasanya. Anda tetap dapat menyimpan formulir.',
                        confirmButtonColor: '#2563eb'
                    });
                }
            }, 60000);

            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const formData = new FormData();
                formData.append('pdf', file);

                const extractResponse = await fetch('/api/ocr-gemini-extract', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf },
                    body: formData
                });
                const extractResult = await extractResponse.json();
                if (!extractResult.success) {
                    throw new Error(extractResult.message || extractResult.error || 'Gagal mengekstrak PDF transkrip');
                }

                setStage(2, 'Tahap 2/3: Menyimpan profil nilai akademik...');
                await fetch('/api/academic-scores/save', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify({ academic_scores: extractResult.data })
                });

                setStage(3, 'Tahap 3/3: Menyusun rekomendasi karir terbaik...');
                const predictResponse = await fetch('/api/predict-gemini', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify({ mode: 'flash', deskripsi: 'Analisis otomatis dari transkrip.' })
                });
                const predictResult = await predictResponse.json();

                if (predictResult.success && predictResult.text) {
                    latestRawText = predictResult.text;
                    if (predictionText) predictionText.innerHTML = renderAiCareerPrediction(latestRawText);
                    if (predictionResults) {
                        predictionResults.style.display = 'block';
                        predictionResults.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                    Swal.fire({
                        icon: 'success',
                        title: 'Analisis Selesai!',
                        text: 'Rekomendasi karir AI berdasarkan transkrip Anda siap ditampilkan.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                } else {
                    throw new Error(predictResult.error || 'Gagal menghasilkan rekomendasi karir AI');
                }
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Analisis Gagal',
                    text: error.message || 'Terjadi kendala saat memproses transkrip.',
                    confirmButtonColor: '#2563eb'
                });
            } finally {
                clearTimeout(uiTimeout);
                aiLoading?.classList.add('d-none');
                aiLoading?.classList.remove('d-flex');
            }
        });
    });
})();
