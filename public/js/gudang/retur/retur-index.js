/**
 * ERP PT MIRASA - RETUR PEMBELIAN (INDEX)
 * Smart Action Dropdown & Void Confirmation Modal Controller
 */
(function (window, document) {
    'use strict';

    window.toggleSmartActionDropdown = function (btn, e, menuId) {
        if (e) e.stopPropagation();

        const menu = document.getElementById(menuId);
        if (!menu) return;

        const isVisible = menu.style.display === 'block';

        document.querySelectorAll('.action-dropdown-menu').forEach(function (m) {
            m.style.display = 'none';
        });
        document.querySelectorAll('.btn-action-trigger').forEach(function (b) {
            b.classList.remove('active');
        });

        if (!isVisible) {
            const rect = btn.getBoundingClientRect();
            const menuWidth = 215;
            const menuHeight = 140;

            let left = rect.right - menuWidth;
            if (left < 10) left = rect.left;

            let top = rect.bottom + 4;
            if (top + menuHeight > window.innerHeight) {
                top = Math.max(10, rect.top - menuHeight - 4);
            }

            menu.style.top = top + 'px';
            menu.style.left = left + 'px';
            menu.style.display = 'block';
            btn.classList.add('active');
        }
    };

    window.openVoidReturModal = function (returId, returNo) {
        document.querySelectorAll('.action-dropdown-menu').forEach(function (m) {
            m.style.display = 'none';
        });
        document.querySelectorAll('.btn-action-trigger').forEach(function (b) {
            b.classList.remove('active');
        });

        const modal = document.getElementById('modalVoidRetur');
        const form = document.getElementById('formVoidRetur');
        const lbl = document.getElementById('modalVoidReturNoLabel');
        const alasan = document.getElementById('voidAlasanInput');

        if (!modal || !form) return;

        const baseUrl = (window.returIndexConfig && window.returIndexConfig.voidBaseUrl)
            ? window.returIndexConfig.voidBaseUrl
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

    window.changeReturPerPage = function (size) {
        const url = new URL(window.location.href);
        url.searchParams.set('per_page', size);
        url.searchParams.set('page', '1');

        const perPageInput = document.querySelector('.retur-filter-form input[name="per_page"]');
        if (perPageInput) {
            perPageInput.value = String(size);
        }

        window.location.href = url.toString();
    };

    window.jumpToReturPage = function (maxPage) {
        const input = document.getElementById('returJumpPageInput');
        if (!input) return;

        let page = parseInt(input.value, 10);
        if (isNaN(page) || page < 1) page = 1;
        if (page > maxPage) page = maxPage;

        const url = new URL(window.location.href);
        url.searchParams.set('page', String(page));
        window.location.href = url.toString();
    };

    document.addEventListener('click', function () {
        document.querySelectorAll('.action-dropdown-menu').forEach(function (m) {
            m.style.display = 'none';
        });
        document.querySelectorAll('.btn-action-trigger').forEach(function (b) {
            b.classList.remove('active');
        });
    });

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
