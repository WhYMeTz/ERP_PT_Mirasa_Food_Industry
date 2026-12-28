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

    window.openReturBeritaAcaraModal = function (returId, returNo) {
        const modal = document.getElementById('modalBeritaAcaraPreview');
        const iframe = document.getElementById('beritaAcaraPreviewIframe');
        const title = document.getElementById('modalBeritaAcaraTitle');
        const loading = document.getElementById('modalBeritaAcaraLoading');
        const editLabel = document.getElementById('modalBaEditBtnLabel');
        const editBtn = document.getElementById('modalBaEditBtn');

        const baseUrl = (window.returShowConfig && window.returShowConfig.voidBaseUrl)
            ? window.returShowConfig.voidBaseUrl
            : '/gudang/retur';

        if (!modal || !iframe) {
            window.location.href = baseUrl + '/' + returId + '/berita-acara';
            return;
        }

        if (title) title.textContent = 'Berita Acara Penolakan: #' + (returNo || returId);
        if (editLabel) editLabel.textContent = 'Mode Edit Dokumen';
        if (editBtn) editBtn.classList.remove('is-active');
        if (loading) loading.style.display = 'flex';

        iframe.src = baseUrl + '/' + returId + '/berita-acara?popup=1';

        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    };

    window.closeBeritaAcaraModal = function () {
        const modal = document.getElementById('modalBeritaAcaraPreview');
        const iframe = document.getElementById('beritaAcaraPreviewIframe');
        if (modal) modal.style.display = 'none';
        if (iframe) iframe.src = 'about:blank';
        document.body.style.overflow = '';
    };

    window.onBeritaAcaraIframeLoaded = function () {
        const loading = document.getElementById('modalBeritaAcaraLoading');
        const iframe = document.getElementById('beritaAcaraPreviewIframe');
        if (loading && iframe && iframe.src !== 'about:blank') {
            loading.style.display = 'none';
        }
    };

    window.printBeritaAcaraModalIframe = function () {
        const iframe = document.getElementById('beritaAcaraPreviewIframe');
        if (iframe && iframe.contentWindow) {
            try {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
            } catch (e) {
                console.error('Print modal iframe error:', e);
            }
        }
    };

    window.toggleBeritaAcaraModalEdit = function () {
        const iframe = document.getElementById('beritaAcaraPreviewIframe');
        if (iframe && iframe.contentWindow && typeof iframe.contentWindow.toggleBaEditMode === 'function') {
            iframe.contentWindow.toggleBaEditMode();
        } else if (iframe && iframe.contentWindow) {
            iframe.contentWindow.postMessage({ action: 'toggle_edit' }, '*');
        }
    };

    window.resetBeritaAcaraModalIframe = function () {
        const iframe = document.getElementById('beritaAcaraPreviewIframe');
        if (iframe && iframe.contentWindow && typeof iframe.contentWindow.resetBaDefaults === 'function') {
            iframe.contentWindow.resetBaDefaults();
        } else if (iframe && iframe.contentWindow) {
            iframe.contentWindow.postMessage({ action: 'reset_default' }, '*');
        }
    };

    window.addEventListener('message', function (event) {
        if (!event.data || typeof event.data !== 'object') return;
        if (event.data.type === 'ba_edit_mode_changed') {
            const editLabel = document.getElementById('modalBaEditBtnLabel');
            const editBtn = document.getElementById('modalBaEditBtn');
            if (editLabel) {
                editLabel.textContent = event.data.isEditMode ? 'Selesai Edit' : 'Mode Edit Dokumen';
            }
            if (editBtn) {
                if (event.data.isEditMode) {
                    editBtn.classList.add('is-active');
                } else {
                    editBtn.classList.remove('is-active');
                }
            }
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            window.closeVoidReturModal();
            window.closeSettleRefundModal();
            window.closeDeleteLampiranModal();
            window.closeBeritaAcaraModal();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        const baModal = document.getElementById('modalBeritaAcaraPreview');
        if (baModal) {
            baModal.addEventListener('click', function (e) {
                if (e.target === baModal) {
                    window.closeBeritaAcaraModal();
                }
            });
        }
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
