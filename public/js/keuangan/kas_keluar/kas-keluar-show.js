/* Bukti Kas Keluar (BKK) detail page print and void modal bindings */

(function () {
    'use strict';

    function bindShowActions() {
        document.querySelectorAll('[data-bkk-print]').forEach(function (button) {
            button.addEventListener('click', function () {
                window.print();
            });
        });

        document.querySelectorAll('[data-bkk-void-trigger]').forEach(function (button) {
            button.addEventListener('click', function () {
                if (typeof window.openModalVoidKasKeluar !== 'function') return;

                const bkkId = button.getAttribute('data-bkk-id') || '';
                const bkkNo = button.getAttribute('data-bkk-no') || '-';
                const totalRupiah = button.getAttribute('data-bkk-total') || 'Rp 0';
                const kasName = button.getAttribute('data-bkk-kas') || 'Kas/Bank';

                window.openModalVoidKasKeluar(bkkId, bkkNo, totalRupiah, kasName, button);
            });
        });
    }

    document.addEventListener('DOMContentLoaded', bindShowActions);

    window.addEventListener('load', function () {
        if (window.bkkShowConfig && window.bkkShowConfig.autoPrint) {
            setTimeout(function () {
                window.print();
            }, 300);
        }
    });
})();
