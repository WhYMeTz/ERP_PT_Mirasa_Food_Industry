/**
 * JavaScript Riwayat Terima Pembayaran Customer (BKM AR) - ERP PT Mirasa
 * Sesuai Standar AGENTS.md (Smart Action Dropdown dengan position: fixed)
 */

let activeDropdownMenu = null;

document.addEventListener('DOMContentLoaded', function () {
    initModeTabs();
    initOpenQueueAutoFilter();
    initAutoFilters();
    initPaginationControls();
    initRowDoubleClick();

    // Click outside handler
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.btn-action-trigger') && !e.target.closest('.action-dropdown-menu')) {
            closeAllActionDropdowns();
        }

        const modal = document.getElementById('modalVoidBayarPiutang');
        if (modal && modal.style.display === 'flex' && e.target === modal) {
            closeModalVoid();
        }
    });

    // Escape key handler
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeAllActionDropdowns();
            const modal = document.getElementById('modalVoidBayarPiutang');
            if (modal && modal.style.display === 'flex') {
                closeModalVoid();
            }
        }
    });

    // Close dropdowns on scroll
    window.addEventListener('scroll', closeAllActionDropdowns, true);
});

function initRowDoubleClick() {
    document.addEventListener('dblclick', function (e) {
        const row = e.target.closest('tr.row-clickable[data-href]');
        if (!row) return;

        if (e.target.closest('a, button, input, select, textarea, label, .action-dropdown-menu, .btn-action-trigger')) {
            return;
        }

        const href = row.getAttribute('data-href');
        if (href) {
            window.location.href = href;
        }
    });
}

function initModeTabs() {
    const tabsContainer = document.getElementById('piutangModeTabs');
    const openPane = document.getElementById('piutangOpenPane');
    const riwayatPane = document.getElementById('piutangRiwayatPane');
    if (!tabsContainer || !openPane || !riwayatPane) return;

    tabsContainer.addEventListener('click', function (e) {
        const tabBtn = e.target.closest('.erp-mode-tab');
        if (!tabBtn) return;

        const targetTab = tabBtn.getAttribute('data-tab');
        if (!targetTab) return;

        const isOpen = targetTab === 'open';
        tabsContainer.querySelectorAll('.erp-mode-tab').forEach(function (btn) {
            const active = btn.getAttribute('data-tab') === targetTab;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        });

        openPane.classList.toggle('is-active', isOpen);
        openPane.hidden = !isOpen;

        riwayatPane.classList.toggle('is-active', !isOpen);
        riwayatPane.hidden = isOpen;

        if (window.history && typeof window.history.replaceState === 'function') {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', isOpen ? 'open' : 'riwayat');
            window.history.replaceState({}, '', url.toString());
        }
    });
}

function initOpenQueueAutoFilter() {
    const form = document.getElementById('formOpenPiutangFilter');
    if (!form) return;

    const resetOpenPageAndSubmit = function () {
        const pageInput = form.querySelector('input[name="open_page"]');
        if (pageInput) {
            pageInput.value = '1';
        }
        form.submit();
    };

    const searchInput = document.getElementById('openSearchInput');
    if (searchInput) {
        let searchTimer = null;
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(resetOpenPageAndSubmit, 400);
        });
    }

    form.querySelectorAll('select').forEach(function (selectEl) {
        selectEl.addEventListener('change', resetOpenPageAndSubmit);
    });
}

function initAutoFilters() {
    const form = document.getElementById('formBayarPiutangFilter');
    if (!form) return;

    const searchInput = form.querySelector('input[name="search"]');
    let searchTimer = null;
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                form.submit();
            }, 400);
        });
    }

    ['tgl_mulai', 'tgl_selesai'].forEach(function (name) {
        const el = form.querySelector(`input[name="${name}"]`);
        if (el) {
            el.addEventListener('change', function () {
                form.submit();
            });
        }
    });
}

function bindPaginationControlGroup(perPageId, jumpInputId, perPageParam, pageParam, tabName) {
    const perPageSelect = document.getElementById(perPageId);
    if (perPageSelect) {
        perPageSelect.addEventListener('change', function () {
            const url = new URL(window.location.href);
            url.searchParams.set(perPageParam, this.value);
            url.searchParams.set(pageParam, '1');
            url.searchParams.set('tab', tabName);
            window.location.href = url.toString();
        });
    }

    const jumpInput = document.getElementById(jumpInputId);
    if (jumpInput) {
        const navigateToPage = function () {
            const lastPage = parseInt(jumpInput.getAttribute('data-last-page') || '1', 10);
            let targetPage = parseInt(jumpInput.value || '1', 10);
            if (isNaN(targetPage) || targetPage < 1) targetPage = 1;
            if (targetPage > lastPage) targetPage = lastPage;

            const url = new URL(window.location.href);
            url.searchParams.set(pageParam, String(targetPage));
            url.searchParams.set('tab', tabName);
            window.location.href = url.toString();
        };

        jumpInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                navigateToPage();
            }
        });

        jumpInput.addEventListener('change', navigateToPage);
    }
}

function initPaginationControls() {
    bindPaginationControlGroup('bayarPiutangPerPageSelect', 'bayarPiutangJumpPageInput', 'per_page', 'page', 'riwayat');
    bindPaginationControlGroup('openPiutangPerPageSelect', 'openPiutangJumpPageInput', 'open_per_page', 'open_page', 'open');
}

// Quick Filter Tab Switcher
window.switchStatusFilter = function (status) {
    const inputStatus = document.getElementById('inputFilterStatusCd');
    const form = document.getElementById('formBayarPiutangFilter');
    if (inputStatus && form) {
        inputStatus.value = status;
        form.submit();
    }
};

// Smart Action Dropdown (Position: Fixed)
window.toggleSmartActionDropdown = function (button, event, menuId) {
    event.stopPropagation();
    event.preventDefault();

    const menu = document.getElementById(menuId);
    if (!menu) return;

    if (activeDropdownMenu && activeDropdownMenu === menu) {
        closeAllActionDropdowns();
        return;
    }

    closeAllActionDropdowns();

    const rect = button.getBoundingClientRect();
    menu.style.display = 'block';
    menu.style.position = 'fixed';

    const menuWidth = 180;
    const menuHeight = menu.offsetHeight || 100;
    const windowHeight = window.innerHeight;

    let top = rect.bottom + 4;
    let left = rect.right - menuWidth;

    if (top + menuHeight > windowHeight - 10) {
        top = rect.top - menuHeight - 4;
    }

    if (left < 10) {
        left = 10;
    }

    menu.style.top = `${top}px`;
    menu.style.left = `${left}px`;

    activeDropdownMenu = menu;
};

function closeAllActionDropdowns() {
    document.querySelectorAll('.action-dropdown-menu').forEach(m => {
        m.style.display = 'none';
    });
    activeDropdownMenu = null;
}

// Modal Konfirmasi Void (Standar AGENTS.md)
window.openModalVoid = function (bayarId, bkmNo, totalRupiah) {
    closeAllActionDropdowns();

    const modal = document.getElementById('modalVoidBayarPiutang');
    const form = document.getElementById('formVoidBayarPiutang');
    const noEl = document.getElementById('voidBkmNoText');
    const nominalEl = document.getElementById('voidNominalText');

    if (!modal || !form) return;

    form.action = `${window.appConfig.baseUrl}/keuangan/bayar-piutang/${bayarId}/void`;
    if (noEl) noEl.textContent = bkmNo;
    if (nominalEl) nominalEl.textContent = totalRupiah;

    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
};

window.closeModalVoid = function () {
    const modal = document.getElementById('modalVoidBayarPiutang');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
};
