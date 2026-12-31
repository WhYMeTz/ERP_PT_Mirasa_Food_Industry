/**
 * =========================================================================
 * ERP PT MIRASA - MASTER SUPPLIER DETAIL JAVASCRIPT (SHOW)
 * =========================================================================
 */

(function () {
    const config = window.supplierShowConfig || {};
    const baseUrl = config.baseUrl || '/master-supplier';

    window.openSupModal = function (modalId) {
        const modal = document.getElementById(modalId);
        if (!modal) return;
        modal.classList.add('is-open');
        document.body.style.overflow = 'hidden';
    };

    window.closeSupModal = function (modalId) {
        const modal = document.getElementById(modalId);
        if (!modal) return;
        modal.classList.remove('is-open');
        document.body.style.overflow = '';
    };

    window.openDeleteSupplierModal = function (id, code, name) {
        const formDel = document.getElementById('formDeleteSupplier');
        const elCd = document.getElementById('deleteSupplierCd');
        const elNm = document.getElementById('deleteSupplierNm');

        if (formDel) {
            formDel.action = `${baseUrl}/${id}`;
        }
        if (elCd) elCd.textContent = code || '-';
        if (elNm) elNm.textContent = name || '-';

        window.openSupModal('modalDeleteSupplier');
    };

    document.addEventListener('click', (e) => {
        if (e.target.classList.contains('sup-modal-backdrop')) {
            e.target.classList.remove('is-open');
            document.body.style.overflow = '';
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.sup-modal-backdrop.is-open').forEach((m) => {
                m.classList.remove('is-open');
            });
            document.body.style.overflow = '';
        }
    });
})();
