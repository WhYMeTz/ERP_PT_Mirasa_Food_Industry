/**
 * ERP PT MIRASA - DETAIL RETUR PEMBELIAN (SHOW)
 */
(function (window, document) {
    'use strict';

    function initReturShowTabs() {
        const tabButtons = document.querySelectorAll('.rt-tab-btn[data-tab-target]');
        const tabPanels = document.querySelectorAll('.rt-tab-panel[data-tab-panel]');
        if (!tabButtons.length || !tabPanels.length) return;

        tabButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const target = this.getAttribute('data-tab-target');

                tabButtons.forEach(function (b) {
                    b.classList.remove('active');
                    b.setAttribute('aria-selected', 'false');
                });
                tabPanels.forEach(function (p) {
                    p.classList.remove('active');
                });

                this.classList.add('active');
                this.setAttribute('aria-selected', 'true');

                const targetPanel = document.querySelector('.rt-tab-panel[data-tab-panel="' + target + '"]');
                if (targetPanel) {
                    targetPanel.classList.add('active');
                }
            });
        });
    }

    window.initReturShowTabs = initReturShowTabs;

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

    window.openSettleRefundModal = function () {
        const modal = document.getElementById('modalSettleRefund');
        if (!modal) return;
        modal.style.display = 'flex';
        const kasSelect = document.getElementById('refundKasBankInput');
        if (kasSelect) {
            setTimeout(function () { kasSelect.focus(); }, 50);
        }
    };

    window.closeSettleRefundModal = function () {
        const modal = document.getElementById('modalSettleRefund');
        if (modal) modal.style.display = 'none';
    };

    window.openDeleteLampiranModal = function () {
        const modal = document.getElementById('modalDeleteLampiran');
        if (modal) modal.style.display = 'flex';
    };

    window.closeDeleteLampiranModal = function () {
        const modal = document.getElementById('modalDeleteLampiran');
        if (modal) modal.style.display = 'none';
    };

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            window.closeVoidReturModal();
            window.closeSettleRefundModal();
            window.closeDeleteLampiranModal();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        initReturShowTabs();

        const btnPrintSj = document.getElementById('btnPrintSuratJalanRetur');
        if (btnPrintSj) {
            btnPrintSj.addEventListener('click', function () {
                window.print();
            });
        }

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

        const refundModal = document.getElementById('modalSettleRefund');
        if (refundModal) {
            refundModal.addEventListener('click', function (e) {
                if (e.target === refundModal) {
                    window.closeSettleRefundModal();
                }
            });
        }

        const refundForm = document.getElementById('formSettleRefund');
        if (refundForm) {
            refundForm.addEventListener('submit', function () {
                const btn = document.getElementById('btnConfirmSettleRefund');
                if (btn) {
                    btn.disabled = true;
                    btn.textContent = 'Menyimpan...';
                }
            });
        }

        const deleteLampiranModal = document.getElementById('modalDeleteLampiran');
        if (deleteLampiranModal) {
            deleteLampiranModal.addEventListener('click', function (e) {
                if (e.target === deleteLampiranModal) {
                    window.closeDeleteLampiranModal();
                }
            });
        }
    });
})(window, document);
