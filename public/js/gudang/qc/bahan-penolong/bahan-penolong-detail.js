/* ==========================================================================
   QC BAHAN PENOLONG DETAIL VIEW JS - PT MIRASA FOOD INDUSTRY
   ========================================================================== */

function openDeleteQcModal(qcId, qcNo) {
    const modal = document.getElementById('modalDeleteQc');
    const labelNo = document.getElementById('deleteQcNoText') || document.getElementById('deleteQcNo');
    const form = document.getElementById('formDeleteQc');

    if (!modal || !form) return;

    if (labelNo) {
        labelNo.textContent = qcNo ? '#' + qcNo : '#QC-' + qcId;
    }

    form.action = `${window.location.origin}/qc/inbound/${qcId}`;
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeDeleteQcModal() {
    const modal = document.getElementById('modalDeleteQc');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const modalDelete = document.getElementById('modalDeleteQc');
    if (modalDelete) {
        modalDelete.addEventListener('click', function (e) {
            if (e.target === modalDelete) {
                closeDeleteQcModal();
            }
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeDeleteQcModal();
        }
    });
});
