<!-- Modal Konfirmasi Hapus Penilaian Risiko Akademik -->
<div class="ews-delete-backdrop" id="ewsDeleteModal" role="dialog" aria-modal="true" aria-labelledby="ewsDeleteTitle" aria-hidden="true">
    <div class="ews-delete-card">
        <button type="button" class="ews-delete-close" id="ewsDeleteClose" aria-label="Tutup">
            <i class="fa fa-times"></i>
        </button>

        <div class="ews-delete-icon">
            <i class="far fa-trash-alt"></i>
        </div>

        <h5 class="fw-bold text-dark mb-2" id="ewsDeleteTitle">Hapus Data Penilaian Risiko?</h5>
        <p class="text-muted small mb-3">
            Hasil analisis prediksi DO, catatan tinjauan Dosen Wali/Prodi, serta riwayat konfirmasi mahasiswa untuk periode ini akan dihapus permanen.
        </p>

        <div class="ews-delete-preview text-start mb-4">
            <div class="fw-bold text-dark small mb-1" id="ewsDeleteName">-</div>
            <div class="d-flex flex-wrap gap-2 text-muted" style="font-size: 0.76rem;">
                <span>NIM: <strong class="text-dark" id="ewsDeleteNim">-</strong></span>
                <span>&bull;</span>
                <span>Periode: <strong class="text-dark" id="ewsDeletePeriod">-</strong></span>
            </div>
        </div>

        <form id="ewsDeleteForm" method="POST" action="">
            @csrf
            @method('DELETE')
            <div class="d-flex gap-2">
                <button type="button" class="ews-btn-cancel flex-grow-1" id="ewsDeleteCancel">
                    Batal
                </button>
                <button type="submit" class="ews-btn-danger flex-grow-1" id="ewsDeleteConfirm">
                    <i class="far fa-trash-alt me-1"></i> Ya, Hapus Data
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('ewsDeleteModal');
        const form = document.getElementById('ewsDeleteForm');
        const nameEl = document.getElementById('ewsDeleteName');
        const nimEl = document.getElementById('ewsDeleteNim');
        const periodEl = document.getElementById('ewsDeletePeriod');
        const cancelBtn = document.getElementById('ewsDeleteCancel');
        const closeBtn = document.getElementById('ewsDeleteClose');
        const confirmBtn = document.getElementById('ewsDeleteConfirm');

        if (!modal || !form) return;

        const closeModal = () => {
            modal.classList.remove('show');
            modal.setAttribute('aria-hidden', 'true');
        };

        document.addEventListener('click', function (e) {
            const trigger = e.target.closest('.js-ews-delete-btn');
            if (!trigger) return;

            form.setAttribute('action', trigger.dataset.action || '');
            nameEl.textContent = trigger.dataset.name || 'Mahasiswa';
            nimEl.textContent = trigger.dataset.nim || '-';
            periodEl.textContent = trigger.dataset.period || '-';

            if (confirmBtn) {
                confirmBtn.disabled = false;
                confirmBtn.innerHTML = '<i class="far fa-trash-alt me-1"></i> Ya, Hapus Data';
            }

            modal.classList.add('show');
            modal.setAttribute('aria-hidden', 'false');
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
            if (confirmBtn) {
                confirmBtn.disabled = true;
                confirmBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Menghapus...';
            }
        });
    });
</script>
