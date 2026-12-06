<!-- Modal Kirim Email Evaluasi Akademik -->
<div class="ews-delete-backdrop" id="ewsEmailModal" role="dialog" aria-modal="true" aria-labelledby="ewsEmailTitle" aria-hidden="true">
    <div class="ews-email-card">
        <button type="button" class="ews-delete-close" id="ewsEmailClose" aria-label="Tutup">
            <i class="fa fa-times"></i>
        </button>

        <div class="d-flex align-items-center gap-3 mb-3">
            <div class="ews-email-icon">
                <i class="fa fa-paper-plane"></i>
            </div>
            <div>
                <h5 class="fw-bold text-dark mb-0" id="ewsEmailTitle">Kirim Email Evaluasi Akademik</h5>
                <div class="text-muted small" id="ewsEmailStudentInfo">-</div>
            </div>
        </div>

        <form id="ewsEmailForm" method="POST" action="">
            @csrf
            <div class="mb-3">
                <label class="form-label small fw-bold text-dark mb-1" for="ewsEmailTo">
                    Alamat Email Tujuan <span class="text-danger">*</span>
                </label>
                <input type="email" name="email" id="ewsEmailTo" class="form-control form-control-sm"
                    required maxlength="255" placeholder="contoh@gmail.com">
                <div class="text-muted mt-1" style="font-size: 0.72rem;">
                    Otomatis terisi jika mahasiswa memiliki akun; dapat diubah manual bila perlu.
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold text-dark mb-1" for="ewsEmailSubject">
                    Subjek Email <span class="text-danger">*</span>
                </label>
                <input type="text" name="subject" id="ewsEmailSubject" class="form-control form-control-sm"
                    required maxlength="200">
            </div>

            <div class="mb-4">
                <label class="form-label small fw-bold text-dark mb-1" for="ewsEmailNote">
                    Catatan &amp; Arahan Pembinaan untuk Mahasiswa
                </label>
                <textarea name="message_note" id="ewsEmailNote" class="form-control form-control-sm" rows="4"
                    maxlength="5000" placeholder="Tulis arahan / jadwal bimbingan dengan Dosen Wali..."></textarea>
            </div>

            <div class="d-flex gap-2 justify-content-end">
                <button type="button" class="ews-btn-cancel" id="ewsEmailCancel">
                    Batal
                </button>
                <button type="submit" class="ews-btn-primary-send" id="ewsEmailSubmit">
                    <i class="fa fa-paper-plane me-1"></i> Kirim Email Sekarang
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('ewsEmailModal');
        const form = document.getElementById('ewsEmailForm');
        const infoEl = document.getElementById('ewsEmailStudentInfo');
        const toInput = document.getElementById('ewsEmailTo');
        const subjectInput = document.getElementById('ewsEmailSubject');
        const noteInput = document.getElementById('ewsEmailNote');
        const cancelBtn = document.getElementById('ewsEmailCancel');
        const closeBtn = document.getElementById('ewsEmailClose');
        const submitBtn = document.getElementById('ewsEmailSubmit');

        if (!modal || !form) return;

        const closeModal = () => {
            modal.classList.remove('show');
            modal.setAttribute('aria-hidden', 'true');
        };

        document.addEventListener('click', function (e) {
            const trigger = e.target.closest('.js-ews-email-btn');
            if (!trigger) return;

            const name = trigger.dataset.name || 'Mahasiswa';
            const nim = trigger.dataset.nim || '-';
            const period = trigger.dataset.period || '';
            const email = trigger.dataset.email || '';
            const note = trigger.dataset.note || '';

            form.setAttribute('action', trigger.dataset.action || '');
            infoEl.textContent = `${name} (${nim}) • Periode ${period}`;
            toInput.value = email;
            subjectInput.value = `Panggilan Evaluasi & Pembinaan Akademik (${period}) - ${name}`;
            noteInput.value = note;

            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fa fa-paper-plane me-1"></i> Kirim Email Sekarang';
            }

            modal.classList.add('show');
            modal.setAttribute('aria-hidden', 'false');
            setTimeout(() => (email ? noteInput : toInput).focus(), 80);
        });

        cancelBtn?.addEventListener('click', closeModal);
        closeBtn?.addEventListener('click', closeModal);

        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeModal();
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal.classList.contains('show')) {
                closeModal();
            }
        });

        form.addEventListener('submit', function () {
            if (!form.checkValidity()) return;
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Mengirim...';
            }
        });
    });
</script>
