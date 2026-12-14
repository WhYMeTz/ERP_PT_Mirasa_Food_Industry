/**
 * ══════════════════════════════════════════════════════════════════════════
 * PENJUALAN LANGSUNG / TUNAI (DIRECT SALES) - INDEX JAVASCRIPT
 * ERP PT Mirasa Food Industry
 * ══════════════════════════════════════════════════════════════════════════
 */

let activeDropdownMenu = null;
let activeTriggerButton = null;

function positionActionDropdown(button, menu) {
    const rect = button.getBoundingClientRect();
    const menuWidth = 190;
    const menuHeight = menu.offsetHeight || 120;
    const windowWidth = window.innerWidth;
    const windowHeight = window.innerHeight;

    let left = rect.right - menuWidth;
    if (left < 10) left = 10;
    if (left + menuWidth > windowWidth - 10) {
        left = windowWidth - menuWidth - 10;
    }

    const spaceBelow = windowHeight - rect.bottom;
    const spaceAbove = rect.top;

    let top;
    if (spaceBelow < menuHeight && spaceAbove > spaceBelow) {
        top = rect.top - menuHeight - 4;
    } else {
        top = rect.bottom + 4;
    }

    menu.style.top = top + 'px';
    menu.style.left = left + 'px';
}

function closeAllActionDropdowns() {
    if (activeDropdownMenu) {
        activeDropdownMenu.classList.remove('show');
        activeDropdownMenu = null;
    }
    if (activeTriggerButton) {
        activeTriggerButton.classList.remove('active');
        activeTriggerButton = null;
    }
    document.querySelectorAll('.action-dropdown-menu.show').forEach(m => m.classList.remove('show'));
    document.querySelectorAll('.btn-action-trigger.active').forEach(b => b.classList.remove('active'));
}

function toggleSmartActionDropdown(button, event, menuId) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }

    const menu = document.getElementById(menuId);
    if (!menu) return;

    if (activeDropdownMenu === menu) {
        closeAllActionDropdowns();
        return;
    }

    closeAllActionDropdowns();

    activeDropdownMenu = menu;
    activeTriggerButton = button;
    button.classList.add('active');

    menu.classList.add('show');
    positionActionDropdown(button, menu);
}

// Global click & scroll listeners
document.addEventListener('click', function (e) {
    if (!e.target.closest('.action-dropdown-menu') && !e.target.closest('.btn-action-trigger')) {
        closeAllActionDropdowns();
    }
});

window.addEventListener('scroll', function () {
    if (activeDropdownMenu && activeTriggerButton) {
        const rect = activeTriggerButton.getBoundingClientRect();
        if (rect.bottom < 50 || rect.top > window.innerHeight - 30) {
            closeAllActionDropdowns();
        } else {
            positionActionDropdown(activeTriggerButton, activeDropdownMenu);
        }
    }
}, true);

window.addEventListener('resize', function () {
    closeAllActionDropdowns();
});

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        closeAllActionDropdowns();
    }
});

// =========================================================================
// SMART LIVE SEARCH & AUTO-FILTER TANGGAL (TANPA TOMBOL FILTER/CARI)
// =========================================================================
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('dsFilterForm');
    const searchInput = document.getElementById('dsSmartSearchInput');
    const startDate = document.getElementById('dsStartDate');
    const endDate = document.getElementById('dsEndDate');
    const tableRegion = document.getElementById('dsTableRegion');
    const totalBadge = document.getElementById('dsTotalCountBadge');

    if (!form || !tableRegion) return;

    let debounceTimer = null;
    let activeController = null;

    const runLiveFilter = () => {
        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();

        const params = new URLSearchParams();
        const q = (searchInput?.value || '').trim();
        const s = startDate?.value || '';
        const e = endDate?.value || '';
        if (q) params.set('search', q);
        if (s) params.set('start_date', s);
        if (e) params.set('end_date', e);

        const baseUrl = form.getAttribute('action') || window.location.pathname;
        const targetUrl = params.toString() ? `${baseUrl}?${params.toString()}` : baseUrl;

        tableRegion.style.opacity = '0.55';
        tableRegion.style.transition = 'opacity 0.15s ease';

        fetch(targetUrl, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            signal: activeController.signal
        })
            .then(res => res.text())
            .then(html => {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const newRegion = doc.getElementById('dsTableRegion');
                const newBadge = doc.getElementById('dsTotalCountBadge');

                if (newRegion) {
                    tableRegion.innerHTML = newRegion.innerHTML;
                }
                if (newBadge && totalBadge) {
                    totalBadge.innerHTML = newBadge.innerHTML;
                }
                window.history.replaceState({}, '', targetUrl);
            })
            .catch(err => {
                if (err.name !== 'AbortError') {
                    console.error('Direct sales smart filter error:', err);
                }
            })
            .finally(() => {
                tableRegion.style.opacity = '1';
            });
    };

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(runLiveFilter, 250);
        });
    }

    [startDate, endDate].forEach(el => {
        if (el) {
            el.addEventListener('change', function () {
                clearTimeout(debounceTimer);
                runLiveFilter();
            });
        }
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        clearTimeout(debounceTimer);
        runLiveFilter();
    });
});
