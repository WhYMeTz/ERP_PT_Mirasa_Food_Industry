/**
 * PENJUALAN BAHAN PENOLONG & BUMBU - INDEX SCRIPT
 * ERP PT Mirasa Food Industry
 */

document.addEventListener('DOMContentLoaded', function () {
    // Tutup dropdown saat klik di luar
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.btn-action-trigger') && !e.target.closest('.action-dropdown-menu')) {
            closeAllActionDropdowns();
        }
    });

    // Tutup saat window scroll atau resize
    window.addEventListener('scroll', function () {
        closeAllActionDropdowns();
    }, true);

    window.addEventListener('resize', function () {
        closeAllActionDropdowns();
    });
});

function closeAllActionDropdowns() {
    document.querySelectorAll('.action-dropdown-menu').forEach(function (menu) {
        menu.style.display = 'none';
    });
    document.querySelectorAll('.btn-action-trigger').forEach(function (btn) {
        btn.classList.remove('active');
    });
}

function toggleSmartActionDropdown(triggerBtn, event, menuId) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }

    const menu = document.getElementById(menuId);
    if (!menu) return;

    const isVisible = menu.style.display === 'block';

    closeAllActionDropdowns();

    if (!isVisible) {
        triggerBtn.classList.add('active');
        positionActionDropdown(triggerBtn, menu);
        menu.style.display = 'block';
    }
}

function positionActionDropdown(triggerBtn, menu) {
    const rect = triggerBtn.getBoundingClientRect();
    const menuWidth = 220;
    const menuHeight = 120;
    const windowWidth = window.innerWidth;
    const windowHeight = window.innerHeight;

    let leftPos = rect.right - menuWidth;
    if (leftPos < 10) leftPos = 10;
    if (leftPos + menuWidth > windowWidth - 10) {
        leftPos = windowWidth - menuWidth - 10;
    }

    let topPos = rect.bottom + 4;
    if (topPos + menuHeight > windowHeight && rect.top > menuHeight) {
        topPos = rect.top - menuHeight - 4;
    }

    menu.style.position = 'fixed';
    menu.style.top = topPos + 'px';
    menu.style.left = leftPos + 'px';
    menu.style.zIndex = '999999';
}

// =========================================================================
// SMART LIVE SEARCH & AUTO-FILTER TANGGAL (TANPA TOMBOL FILTER)
// =========================================================================
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('bpFilterForm');
    const searchInput = document.getElementById('bpSmartSearchInput');
    const startDate = document.getElementById('bpStartDate');
    const endDate = document.getElementById('bpEndDate');
    const tableRegion = document.getElementById('bpTableRegion');
    const totalBadge = document.getElementById('bpTotalCountBadge');
    const exportBtn = document.getElementById('btnBpExportExcel');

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

        if (exportBtn) {
            const exportBase = exportBtn.getAttribute('data-base-url') || exportBtn.getAttribute('href').split('?')[0];
            exportBtn.setAttribute('href', params.toString() ? `${exportBase}?${params.toString()}` : exportBase);
        }

        tableRegion.style.opacity = '0.55';
        tableRegion.style.transition = 'opacity 0.15s ease';

        fetch(targetUrl, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            signal: activeController.signal
        })
            .then(res => res.text())
            .then(html => {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const newRegion = doc.getElementById('bpTableRegion');
                const newBadge = doc.getElementById('bpTotalCountBadge');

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
                    console.error('BP smart filter error:', err);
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
