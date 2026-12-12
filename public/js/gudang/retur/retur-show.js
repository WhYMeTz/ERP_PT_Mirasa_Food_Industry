/**
 * ERP PT MIRASA - DETAIL RETUR PEMBELIAN (SHOW)
 */
(function (window, document) {
    'use strict';

    window.openVoidReturModal = function (returId, returNo) {
        const modal = document.getElementById('modalVoidRetur');
        const form = document.getElementById('formVoidRetur');
        const lbl = document.getElementById('modalVoidReturNoLabel');
        const alasan = document.getElementById('voidAlasanInput');

        if (!modal || !form) return;

        const baseUrl = (window.returShowConfig && window.returShowConfig.voidBaseUrl)
            ? window.returShowConfig.voidBaseUrl
            : '/gudang/retur';

        form.action = baseUrl + '/' + returId + '/void';
        if (lbl) lbl.textContent = 'Dokumen: ' + (returNo || '-');
        if (alasan) alasan.value = '';

        modal.style.display = 'flex';
        if (alasan) {
            setTimeout(function () { alasan.focus(); }, 50);
        }
    };

    window.closeVoidReturModal = function () {
        const modal = document.getElementById('modalVoidRetur');
        if (modal) modal.style.display = 'none';
    };

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            window.closeVoidReturModal();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('modalVoidRetur');
        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) {
                    window.closeVoidReturModal();
                }
            });
        }

        const form = document.getElementById('formVoidRetur');
        if (form) {
            form.addEventListener('submit', function () {
                const btn = document.getElementById('btnConfirmVoidRetur');
                if (btn) {
                    btn.disabled = true;
                    btn.textContent = 'Memproses Void...';
                }
            });
        }
    });
})(window, document);
