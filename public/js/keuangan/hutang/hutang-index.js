/**
 * JavaScript Logika Interaktif - Hutang Usaha & Tagihan Supplier (AP)
 */

document.addEventListener('DOMContentLoaded', function () {
    // Tutup dropdown saat klik di luar
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.btn-action-trigger') && !e.target.closest('.action-dropdown-menu')) {
            document.querySelectorAll('.action-dropdown-menu').forEach(menu => {
                menu.style.display = 'none';
            });
            document.querySelectorAll('.btn-action-trigger').forEach(btn => {
                btn.classList.remove('active');
            });
        }
    });

    // Tutup modal saat klik tombol close atau di luar dialog
    document.querySelectorAll('.modal-backdrop').forEach(modal => {
        modal.addEventListener('click', function (e) {
            if (e.target === this) {
                closeModal(this.id);
            }
        });
    });

    // Tutup dropdown dan modal dengan tombol Escape
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.action-dropdown-menu').forEach(menu => {
                menu.style.display = 'none';
            });
            document.querySelectorAll('.btn-action-trigger').forEach(btn => {
                btn.classList.remove('active');
            });
            document.querySelectorAll('.modal-backdrop.show').forEach(modal => {
                closeModal(modal.id);
            });
        }
    });

    initHutangModeTabs();
    initUnbilledGrnQueueFilter();
    initUnbilledGrnQueueRowDblClick();
    initHutangAjaxFilter();
});

function hasActiveInvoiceFilterParams(searchParams) {
    const filterKeys = [
        'search',
        'status_cd',
        'status_pembayaran',
        'gudang_id',
        'supplier_id',
        'tipe_hutang',
        'status_pajak',
        'tgl_dari',
        'tgl_sampai',
        'tgl_mulai',
        'tgl_selesai',
        'page'
    ];
    return filterKeys.some(key => {
        const val = searchParams.get(key);
        return val !== null && val.trim() !== '';
    });
}

function setHutangActiveModeTab(targetTab, updateUrl = true) {
    const tabsContainer = document.getElementById('hutangModeTabs');
    const queuePane = document.getElementById('hutangQueuePane');
    const fakturPane = document.getElementById('hutangFakturPane');
    if (!tabsContainer || !queuePane || !fakturPane) return;

    const isQueue = targetTab === 'antrean';
    tabsContainer.querySelectorAll('.erp-mode-tab').forEach(btn => {
        const active = btn.getAttribute('data-tab') === targetTab;
        btn.classList.toggle('is-active', active);
        btn.setAttribute('aria-selected', active ? 'true' : 'false');
    });

    queuePane.classList.toggle('is-active', isQueue);
    queuePane.hidden = !isQueue;

    fakturPane.classList.toggle('is-active', !isQueue);
    fakturPane.hidden = isQueue;

    if (updateUrl && window.history && typeof window.history.replaceState === 'function') {
        const currentUrl = new URL(window.location.href);
        if (!hasActiveInvoiceFilterParams(currentUrl.searchParams)) {
            currentUrl.searchParams.set('tab', isQueue ? 'antrean' : 'faktur');
            window.history.replaceState({}, '', currentUrl.toString());
        }
    }
}

function initHutangModeTabs() {
    const tabsContainer = document.getElementById('hutangModeTabs');
    if (!tabsContainer) return;

    tabsContainer.addEventListener('click', function (e) {
        const tabBtn = e.target.closest('.erp-mode-tab');
        if (!tabBtn) return;

        const targetTab = tabBtn.getAttribute('data-tab');
        if (!targetTab) return;

        setHutangActiveModeTab(targetTab, true);
    });
}

function initUnbilledGrnQueueFilter() {
    const queuePane = document.getElementById('hutangQueuePane');
    const searchInput = document.getElementById('queueSearchInput');
    const typeSelect = document.getElementById('queueTypeFilter');
    const pabrikSelect = document.getElementById('queuePabrikFilter');
    const supplierSelect = document.getElementById('queueSupplierFilter');
    const periodSelect = document.getElementById('queuePeriodFilter');
    const resetBtn = document.getElementById('btnResetQueueFilter');
    const countLabel = document.getElementById('queueFilterCount');
    const noMatchRow = document.getElementById('queueNoMatchRow');
    const paginationBar = document.getElementById('queuePagination');
    const paginationInfo = document.getElementById('queuePaginationInfo');
    const paginationNav = document.getElementById('queuePaginationNav');
    const perPageSelect = document.getElementById('queuePerPageSelect');

    if (!queuePane || !searchInput || !supplierSelect) return;

    const rows = Array.from(queuePane.querySelectorAll('tbody tr.erp-queue-row'));
    const totalCount = rows.length;
    let queuePage = 1;
    let queuePerPage = parseInt(perPageSelect ? perPageSelect.value : '10', 10) || 10;

    function syncQueueFilterControls() {
        const typeVal = typeSelect ? (typeSelect.value || 'ALL').trim() : 'ALL';
        const isGas = typeVal === 'GAS';

        if (pabrikSelect) {
            pabrikSelect.classList.toggle('is-hidden', !isGas);
            pabrikSelect.style.display = isGas ? '' : 'none';
            if (!isGas) {
                pabrikSelect.value = 'ALL';
            }
        }

        if (supplierSelect) {
            supplierSelect.classList.toggle('is-hidden', isGas);
            supplierSelect.style.display = isGas ? 'none' : '';
            if (isGas) {
                supplierSelect.value = '';
            }
        }
    }

    function renderQueuePagination(currentPage, totalPages) {
        if (!paginationNav) return;

        const parts = [];
        const prevDisabled = currentPage <= 1;
        const prevIcon = '<svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>';
        const nextIcon = '<svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>';

        if (prevDisabled) {
            parts.push(`<span class="erp-page-btn disabled" aria-disabled="true">${prevIcon}<span>Prev</span></span>`);
        } else {
            parts.push(`<button type="button" class="erp-page-btn" data-page="${currentPage - 1}" aria-label="Halaman sebelumnya">${prevIcon}<span>Prev</span></button>`);
        }

        let start = Math.max(1, currentPage - 1);
        let end = Math.min(totalPages, currentPage + 1);
        if (currentPage <= 2) {
            end = Math.min(totalPages, 4);
        }
        if (currentPage >= totalPages - 1) {
            start = Math.max(1, totalPages - 3);
        }

        const numberParts = [];
        if (start > 1) {
            numberParts.push('<button type="button" class="erp-page-number" data-page="1">1</button>');
            if (start > 2) {
                numberParts.push('<span class="erp-page-dots">&hellip;</span>');
            }
        }

        for (let p = start; p <= end; p += 1) {
            if (p === currentPage) {
                numberParts.push(`<span class="erp-page-number active" aria-current="page">${p}</span>`);
            } else {
                numberParts.push(`<button type="button" class="erp-page-number" data-page="${p}">${p}</button>`);
            }
        }

        if (end < totalPages) {
            if (end < totalPages - 1) {
                numberParts.push('<span class="erp-page-dots">&hellip;</span>');
            }
            numberParts.push(`<button type="button" class="erp-page-number" data-page="${totalPages}">${totalPages}</button>`);
        }

        parts.push(`<div class="erp-page-numbers">${numberParts.join('')}</div>`);

        const nextDisabled = currentPage >= totalPages;
        if (nextDisabled) {
            parts.push(`<span class="erp-page-btn disabled" aria-disabled="true"><span>Next</span>${nextIcon}</span>`);
        } else {
            parts.push(`<button type="button" class="erp-page-btn" data-page="${currentPage + 1}" aria-label="Halaman berikutnya"><span>Next</span>${nextIcon}</button>`);
        }

        if (totalPages > 1) {
            parts.push(
                '<div class="erp-page-jump">' +
                '<span class="erp-jump-label">Ke:</span>' +
                `<input type="number" id="queueJumpPageInput" class="erp-jump-input" min="1" max="${totalPages}" value="${currentPage}" data-last-page="${totalPages}" aria-label="Lompat ke halaman" title="Ketik nomor halaman atau gunakan panah atas/bawah">` +
                `<span class="erp-jump-total">/ ${totalPages}</span>` +
                '</div>'
            );
        }

        paginationNav.innerHTML = parts.join('');
    }

    function applyQueueFilter() {
        const query = (searchInput.value || '').trim().toLowerCase();
        const typeVal = typeSelect ? (typeSelect.value || 'ALL').trim() : 'ALL';
        const pabrikVal = pabrikSelect ? (pabrikSelect.value || 'ALL').trim() : 'ALL';
        const supplierId = (supplierSelect.value || '').trim();
        const periodVal = periodSelect ? (periodSelect.value || 'ALL').trim() : 'ALL';

        const isFiltered = query !== ''
            || typeVal !== 'ALL'
            || (typeVal === 'GAS' && pabrikVal !== 'ALL')
            || (typeVal !== 'GAS' && supplierId !== '')
            || periodVal !== 'ALL';

        const matchedRows = rows.filter(row => {
            const searchHaystack = (row.getAttribute('data-search') || '').toLowerCase();
            const rowType = (row.getAttribute('data-type') || '').trim();
            const rowPabrik = (row.getAttribute('data-pabrik') || '').trim();
            const rowSupplierId = (row.getAttribute('data-supplier-id') || '').trim();
            const rowPeriod = (row.getAttribute('data-period') || '').trim();

            const matchesSearch = query === '' || searchHaystack.includes(query);
            const matchesType = typeVal === 'ALL' || rowType === typeVal;
            const matchesPabrik = typeVal !== 'GAS' || pabrikVal === 'ALL' || rowPabrik === pabrikVal;
            const matchesSupplier = typeVal === 'GAS' || supplierId === '' || rowSupplierId === supplierId;
            const matchesPeriod = periodVal === 'ALL' || rowPeriod === periodVal;

            return matchesSearch && matchesType && matchesPabrik && matchesSupplier && matchesPeriod;
        });

        const visibleCount = matchedRows.length;
        const totalPages = Math.max(1, Math.ceil(visibleCount / queuePerPage));
        queuePage = Math.min(Math.max(1, queuePage), totalPages);

        const startIdx = (queuePage - 1) * queuePerPage;
        const endIdx = Math.min(startIdx + queuePerPage, visibleCount);

        rows.forEach(row => {
            row.style.display = 'none';
        });

        matchedRows.slice(startIdx, endIdx).forEach(row => {
            row.style.display = '';
        });

        if (noMatchRow) {
            noMatchRow.style.display = (totalCount > 0 && visibleCount === 0) ? '' : 'none';
        }

        if (resetBtn) {
            resetBtn.style.display = isFiltered ? '' : 'none';
        }

        if (countLabel) {
            countLabel.textContent = isFiltered
                ? `Menampilkan ${visibleCount} dari ${totalCount} antrean`
                : `${totalCount} antrean siap difakturkan`;
        }

        if (paginationBar) {
            paginationBar.style.display = visibleCount > 0 ? '' : 'none';
        }

        if (paginationInfo && visibleCount > 0) {
            paginationInfo.innerHTML = `Menampilkan <strong>${startIdx + 1}</strong> &ndash; <strong>${endIdx}</strong> dari <strong>${visibleCount.toLocaleString('id-ID')}</strong> antrean`;
        }

        if (visibleCount > 0) {
            renderQueuePagination(queuePage, totalPages);
        } else if (paginationNav) {
            paginationNav.innerHTML = '';
        }
    }

    searchInput.addEventListener('input', function () {
        queuePage = 1;
        applyQueueFilter();
    });

    if (typeSelect) {
        typeSelect.addEventListener('change', function () {
            syncQueueFilterControls();
            queuePage = 1;
            applyQueueFilter();
        });
    }

    if (pabrikSelect) {
        pabrikSelect.addEventListener('change', function () {
            queuePage = 1;
            applyQueueFilter();
        });
    }

    supplierSelect.addEventListener('change', function () {
        queuePage = 1;
        applyQueueFilter();
    });

    if (periodSelect) {
        periodSelect.addEventListener('change', function () {
            queuePage = 1;
            applyQueueFilter();
        });
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            searchInput.value = '';
            if (typeSelect) typeSelect.value = 'ALL';
            if (pabrikSelect) pabrikSelect.value = 'ALL';
            supplierSelect.value = '';
            if (periodSelect) periodSelect.value = 'ALL';
            syncQueueFilterControls();
            queuePage = 1;
            applyQueueFilter();
            searchInput.focus();
        });
    }

    if (perPageSelect) {
        perPageSelect.addEventListener('change', function () {
            queuePerPage = parseInt(perPageSelect.value, 10) || 10;
            queuePage = 1;
            applyQueueFilter();
        });
    }

    if (paginationNav) {
        paginationNav.addEventListener('click', function (e) {
            const btn = e.target.closest('button.erp-page-btn[data-page], button.erp-page-number[data-page]');
            if (!btn || btn.disabled) return;

            const targetPage = parseInt(btn.dataset.page, 10);
            if (!Number.isFinite(targetPage) || targetPage < 1 || targetPage === queuePage) return;

            queuePage = targetPage;
            applyQueueFilter();
        });

        paginationNav.addEventListener('change', function (e) {
            const jumpInput = e.target.closest('#queueJumpPageInput');
            if (!jumpInput) return;

            const lastPage = parseInt(jumpInput.dataset.lastPage || jumpInput.max || '1', 10) || 1;
            let targetPage = parseInt(jumpInput.value, 10);
            if (!Number.isFinite(targetPage) || targetPage < 1) targetPage = 1;
            if (targetPage > lastPage) targetPage = lastPage;

            jumpInput.value = String(targetPage);
            if (targetPage !== queuePage) {
                queuePage = targetPage;
                applyQueueFilter();
            }
        });

        paginationNav.addEventListener('keydown', function (e) {
            const jumpInput = e.target.closest('#queueJumpPageInput');
            if (!jumpInput || e.key !== 'Enter') return;
            e.preventDefault();
            jumpInput.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }

    syncQueueFilterControls();
    applyQueueFilter();
}

function initUnbilledGrnQueueRowDblClick() {
    const queuePane = document.getElementById('hutangQueuePane');
    if (!queuePane) return;

    queuePane.addEventListener('dblclick', function (e) {
        if (e.target.closest('a, button, input, select, textarea')) return;

        const row = e.target.closest('.erp-queue-row');
        if (!row) return;

        const createUrl = row.dataset.createUrl;
        if (createUrl) {
            window.location.href = createUrl;
        }
    });
}

let hutangAjaxController = null;
let hutangSearchDebounceTimer = null;

/**
 * Muat ulang tabel & pagination Faktur Pembelian via AJAX tanpa reload halaman
 */
async function loadHutangTableAjax(targetUrl, updateHistory = true) {
    const tableSection = document.getElementById('hutangTableSection');
    const totalCountEl = document.getElementById('hutangTotalDocCount');
    const searchInput = document.getElementById('filterSearchHutang');

    if (!tableSection || !targetUrl) return;

    const wasSearchFocused = Boolean(searchInput && document.activeElement === searchInput);
    const selStart = wasSearchFocused ? searchInput.selectionStart : null;
    const selEnd = wasSearchFocused ? searchInput.selectionEnd : null;

    // Tutup dropdown aksi yang mungkin terbuka
    document.querySelectorAll('.action-dropdown-menu').forEach(menu => {
        menu.style.display = 'none';
    });
    document.querySelectorAll('.btn-action-trigger').forEach(btn => {
        btn.classList.remove('active');
    });

    if (hutangAjaxController) {
        hutangAjaxController.abort();
    }
    hutangAjaxController = new AbortController();
    const currentController = hutangAjaxController;

    const fetchUrl = new URL(targetUrl, window.location.origin);
    fetchUrl.searchParams.set('ajax', '1');

    const displayUrl = new URL(targetUrl, window.location.origin);
    displayUrl.searchParams.delete('ajax');

    const exportBtn = document.getElementById('btnExportHutangCsv');
    if (exportBtn) {
        const exportBase = exportBtn.getAttribute('href').split('?')[0];
        const exportQuery = displayUrl.searchParams.toString();
        exportBtn.setAttribute('href', exportQuery ? `${exportBase}?${exportQuery}` : exportBase);
    }

    tableSection.style.opacity = '0.55';
    tableSection.style.pointerEvents = 'none';

    try {
        const response = await fetch(fetchUrl.toString(), {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            signal: currentController.signal
        });

        if (!response.ok) {
            throw new Error('HTTP ' + response.status);
        }

        const data = await response.json();
        if (typeof data.html === 'string') {
            tableSection.innerHTML = data.html;
        }
        if (totalCountEl && typeof data.total !== 'undefined') {
            totalCountEl.textContent = data.total;
        }
        const modeFakturCountEl = document.getElementById('hutangModeFakturCount');
        if (modeFakturCountEl && typeof data.total !== 'undefined') {
            modeFakturCountEl.textContent = data.total;
        }

        if (updateHistory && window.history && typeof window.history.replaceState === 'function') {
            window.history.replaceState({}, '', displayUrl.toString());
        }

        if (wasSearchFocused && searchInput) {
            if (document.activeElement !== searchInput) {
                searchInput.focus({ preventScroll: true });
            }
            if (selStart !== null && selEnd !== null && typeof searchInput.setSelectionRange === 'function') {
                searchInput.setSelectionRange(selStart, selEnd);
            }
        }
    } catch (err) {
        if (err.name === 'AbortError') {
            return;
        }
        console.error('Gagal memuat data faktur via AJAX:', err);
        window.location.href = displayUrl.toString();
    } finally {
        if (hutangAjaxController === currentController) {
            tableSection.style.opacity = '';
            tableSection.style.pointerEvents = '';
        }
    }
}

window.loadHutangTableAjax = loadHutangTableAjax;

/**
 * Inisialisasi AJAX Pagination, Per-Page Selector & Quick Jump untuk Daftar Faktur
 */
function initHutangPagination(tableSection) {
    if (!tableSection) return;

    tableSection.addEventListener('click', function (e) {
        const link = e.target.closest('.erp-pagination-container a.erp-page-btn, .erp-pagination-container a.erp-page-number, a.page-link, .pagination a, .erp-pagination-bar a');
        if (!link || !link.href) return;

        e.preventDefault();
        loadHutangTableAjax(link.href);
    });

    tableSection.addEventListener('change', function (e) {
        const perPageSelect = e.target.closest('#hutangPerPageSelect');
        if (perPageSelect) {
            const url = new URL(window.location.href);
            url.searchParams.set('per_page', perPageSelect.value);
            url.searchParams.delete('page');
            loadHutangTableAjax(url.toString());
            return;
        }

        const jumpInput = e.target.closest('#hutangJumpPageInput');
        if (jumpInput) {
            const lastPage = parseInt(jumpInput.dataset.lastPage || jumpInput.max || '1', 10) || 1;
            let targetPage = parseInt(jumpInput.value, 10);
            if (!Number.isFinite(targetPage) || targetPage < 1) targetPage = 1;
            if (targetPage > lastPage) targetPage = lastPage;

            jumpInput.value = String(targetPage);

            const url = new URL(window.location.href);
            url.searchParams.set('page', String(targetPage));
            loadHutangTableAjax(url.toString());
        }
    });

    tableSection.addEventListener('keydown', function (e) {
        const jumpInput = e.target.closest('#hutangJumpPageInput');
        if (!jumpInput || e.key !== 'Enter') return;
        e.preventDefault();
        jumpInput.dispatchEvent(new Event('change', { bubbles: true }));
    });
}

/**
 * Inisialisasi AJAX Filter, Tab Status Pill, Search Debounce, Pagination & Popstate
 */
function initHutangAjaxFilter() {
    const filterForm = document.getElementById('hutangFilterForm');
    const statusTabsContainer = document.getElementById('hutangStatusTabs');
    const tableSection = document.getElementById('hutangTableSection');
    const searchInput = document.getElementById('filterSearchHutang');

    if (!filterForm || !tableSection) return;

    function buildFilterUrl() {
        const baseAction = filterForm.getAttribute('action') || window.location.pathname;
        const formData = new FormData(filterForm);
        const params = new URLSearchParams();

        for (const [key, value] of formData.entries()) {
            const trimmed = (value || '').toString().trim();
            if (trimmed !== '') {
                params.set(key, trimmed);
            }
        }

        const perPageEl = document.getElementById('hutangPerPageSelect');
        const currentPerPage = perPageEl
            ? perPageEl.value
            : new URLSearchParams(window.location.search).get('per_page');
        if (currentPerPage && currentPerPage !== '15') {
            params.set('per_page', currentPerPage);
        } else if (currentPerPage === '15' && new URLSearchParams(window.location.search).has('per_page')) {
            params.set('per_page', '15');
        }

        const query = params.toString();
        return query ? `${baseAction}?${query}` : baseAction;
    }

    function syncActiveTabFromParams(statusCd, statusPay) {
        if (!statusTabsContainer) return;
        const tabs = statusTabsContainer.querySelectorAll('.erp-pill-tab, .po-status-tab, .erp-status-tab');
        tabs.forEach(tab => {
            const tabUrl = new URL(tab.href, window.location.origin);
            const tabCd = tabUrl.searchParams.get('status_cd') || '';
            const tabPay = tabUrl.searchParams.get('status_pembayaran') || '';
            const isMatch = (tabCd === (statusCd || '')) && (tabPay === (statusPay || ''));

            tab.classList.toggle('active', isMatch);
            tab.setAttribute('aria-selected', isMatch ? 'true' : 'false');
        });
    }

    const resetBtn = filterForm.querySelector('.btn-erp-reset');

    function syncResetButtonVisibility() {
        if (!resetBtn) return;
        const formData = new FormData(filterForm);
        let hasActive = false;
        for (const [, value] of formData.entries()) {
            if ((value || '').toString().trim() !== '') {
                hasActive = true;
                break;
            }
        }
        resetBtn.style.display = hasActive ? '' : 'none';
    }

    // 1. Klik Tab Status Pill
    if (statusTabsContainer) {
        statusTabsContainer.addEventListener('click', function (e) {
            const tab = e.target.closest('.erp-pill-tab, .po-status-tab, .erp-status-tab');
            if (!tab) return;

            e.preventDefault();

            statusTabsContainer.querySelectorAll('.erp-pill-tab, .po-status-tab, .erp-status-tab').forEach(t => {
                t.classList.remove('active');
                t.setAttribute('aria-selected', 'false');
            });
            tab.classList.add('active');
            tab.setAttribute('aria-selected', 'true');

            const parsedUrl = new URL(tab.href, window.location.origin);
            const tabStatusCd = parsedUrl.searchParams.get('status_cd') || '';
            const tabStatusPay = parsedUrl.searchParams.get('status_pembayaran') || '';

            const inputStatusCd = filterForm.querySelector('input[name="status_cd"]');
            if (inputStatusCd) {
                inputStatusCd.value = tabStatusCd;
            }

            const selectStatusPay = filterForm.querySelector('select[name="status_pembayaran"]');
            if (selectStatusPay) {
                selectStatusPay.value = tabStatusPay;
            }

            syncResetButtonVisibility();
            loadHutangTableAjax(buildFilterUrl());
        });
    }

    // 2. Submit Form Filter
    filterForm.addEventListener('submit', function (e) {
        e.preventDefault();
        syncResetButtonVisibility();
        loadHutangTableAjax(buildFilterUrl());
    });

    // 3. Change pada <select> & <input type="date"> di dalam Form Filter
    filterForm.querySelectorAll('select').forEach(selectEl => {
        selectEl.addEventListener('change', function () {
            if (this.name === 'status_pembayaran') {
                const inputStatusCd = filterForm.querySelector('input[name="status_cd"]');
                const currentCd = inputStatusCd ? inputStatusCd.value : '';
                syncActiveTabFromParams(currentCd, this.value);
            }
            syncResetButtonVisibility();
            loadHutangTableAjax(buildFilterUrl());
        });
    });

    filterForm.querySelectorAll('input[type="date"]').forEach(dateEl => {
        dateEl.addEventListener('change', function () {
            syncResetButtonVisibility();
            loadHutangTableAjax(buildFilterUrl());
        });
    });

    // 4. Debounce 300ms pada kotak pencarian
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            syncResetButtonVisibility();
            clearTimeout(hutangSearchDebounceTimer);
            hutangSearchDebounceTimer = setTimeout(function () {
                loadHutangTableAjax(buildFilterUrl());
            }, 300);
        });
    }

    // 5. Tombol Reset (jika ada)
    if (resetBtn) {
        resetBtn.addEventListener('click', function (e) {
            e.preventDefault();
            if (searchInput) searchInput.value = '';
            const inputStatusCd = filterForm.querySelector('input[name="status_cd"]');
            if (inputStatusCd) inputStatusCd.value = '';
            filterForm.querySelectorAll('input[type="date"]').forEach(d => { d.value = ''; });
            filterForm.querySelectorAll('select').forEach(s => { s.value = ''; });
            syncActiveTabFromParams('', '');
            syncResetButtonVisibility();
            loadHutangTableAjax(this.href);
        });
    }

    // 6. Klik link pagination, Per Page & Quick Jump di dalam #hutangTableSection
    initHutangPagination(tableSection);

    // 7. Sinkronisasi tombol Back/Forward browser
    window.addEventListener('popstate', function () {
        const params = new URLSearchParams(window.location.search);
        const statusCd = params.get('status_cd') || '';
        const statusPay = params.get('status_pembayaran') || '';

        const inputStatusCd = filterForm.querySelector('input[name="status_cd"]');
        if (inputStatusCd) inputStatusCd.value = statusCd;

        if (searchInput) searchInput.value = params.get('search') || '';

        filterForm.querySelectorAll('input[type="date"]').forEach(dateEl => {
            dateEl.value = params.get(dateEl.name) || '';
        });

        filterForm.querySelectorAll('select').forEach(selectEl => {
            selectEl.value = params.get(selectEl.name) || '';
        });

        syncActiveTabFromParams(statusCd, statusPay);
        syncResetButtonVisibility();
        loadHutangTableAjax(window.location.href, false);
    });
}

function closeAllActionDropdowns() {
    document.querySelectorAll('.action-dropdown-menu').forEach(m => {
        m.style.display = 'none';
    });
    document.querySelectorAll('.btn-action-trigger').forEach(b => {
        b.classList.remove('active');
    });
}

/**
 * Toggle Smart Action Dropdown dengan posisi fixed (anti terpotong table overflow)
 */
function toggleSmartActionDropdown(button, event, menuId) {
    if (event) {
        event.stopPropagation();
    }

    const menu = document.getElementById(menuId);
    if (!menu) return;

    const isVisible = menu.style.display === 'block';

    // Tutup menu lain yang sedang terbuka
    closeAllActionDropdowns();

    if (!isVisible) {
        const rect = button.getBoundingClientRect();
        menu.style.display = 'block';
        button.classList.add('active');

        // Posisikan menu tepat di bawah button
        menu.style.top = `${rect.bottom + 4}px`;
        menu.style.right = `${window.innerWidth - rect.right}px`;
        menu.style.left = 'auto';

        // Deteksi jika menu keluar layar bawah
        const menuRect = menu.getBoundingClientRect();
        if (menuRect.bottom > window.innerHeight) {
            menu.style.top = `${rect.top - menuRect.height - 4}px`;
        }
    }
}

/**
 * Buka Modal Pembatalan / Hapus Tagihan
 */
function openDeleteHutangModal(hutangId, hutangNo, totalTagihan, statusCd) {
    const modal = document.getElementById('modalDeleteHutang');
    if (!modal) return;

    const isDraft = (statusCd || 'POSTED').toUpperCase() === 'DRAFT';
    const titleEl = document.getElementById('deleteHutangModalTitle');
    const subtitleEl = document.getElementById('deleteHutangModalSubtitle');
    const impactEl = document.getElementById('deleteHutangImpactBox');
    const submitBtn = document.getElementById('btnSubmitDeleteHutang');

    if (titleEl) {
        titleEl.textContent = isDraft ? 'Hapus Draft Faktur Pembelian' : 'Batalkan / Void Faktur Pembelian';
    }
    if (subtitleEl) {
        subtitleEl.textContent = isDraft
            ? 'Tindakan Kritis • Draft Belum Terposting'
            : 'Tindakan Kritis • Jurnal Pembalik Otomatis';
    }
    if (impactEl) {
        impactEl.innerHTML = isDraft
            ? '<strong>Dampak Operasional:</strong> Draft faktur akan dihapus permanen dari sistem dan GRN terkait akan dikembalikan ke antrean belum ditagihkan. Tindakan ini <strong>tidak dapat dibatalkan</strong>.'
            : '<strong>Dampak Akuntansi &amp; Operasional:</strong> Faktur ini sudah terposting ke Jurnal Umum. Pembatalan akan membuat <strong>jurnal pembalik otomatis</strong> dan mengembalikan GRN terkait ke antrean belum ditagihkan. Tindakan ini <strong>tidak dapat dibatalkan</strong>.';
    }
    if (submitBtn) {
        submitBtn.textContent = isDraft ? 'Ya, Hapus Draft' : 'Ya, Batalkan / Void Faktur';
    }

    document.getElementById('deleteHutangNoText').textContent = hutangNo;
    document.getElementById('deleteHutangValText').textContent = totalTagihan;
    document.getElementById('formDeleteHutang').action = `${window.appConfig.baseUrl}/keuangan/hutang/${hutangId}`;

    modal.classList.add('show');
}

/**
 * Tutup Modal Dialog
 */
function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('show');
    }
}

/**
 * ==========================================================================
 * QUICK PAY INTERACTION CONTROLLER (BAYAR CEPAT DENGAN KARTU KAS/BANK)
 * ==========================================================================
 */
let qpCurrentHutang = null;

function openQuickPayModal(hutangData) {
    let hutang = hutangData;
    if (typeof hutangData === 'string') {
        try {
            hutang = JSON.parse(hutangData);
        } catch (e) {
            console.error('Invalid JSON for quick pay', e);
            return;
        }
    }

    qpCurrentHutang = hutang;
    const modal = document.getElementById('modalQuickPay');
    if (!modal) return;

    // Tutup dropdown menu aksi
    document.querySelectorAll('.action-dropdown-menu').forEach(m => m.style.display = 'none');
    document.querySelectorAll('.btn-action-trigger').forEach(b => b.classList.remove('active'));

    // Populate Data Tagihan
    document.getElementById('qp_hutang_id').value = hutang.hutang_id;
    if (document.getElementById('qp_supplier_id')) {
        document.getElementById('qp_supplier_id').value = hutang.supplier_id || '';
    }
    document.getElementById('qp_supplier_nm').textContent = hutang.supplier_nm || '-';
    document.getElementById('qp_hutang_no').textContent = hutang.hutang_no || '-';
    document.getElementById('qp_sisa_hutang_disp').textContent = formatRupiah(hutang.sisa_hutang);
    document.getElementById('qp_nominal_bayar').value = Math.round(hutang.sisa_hutang);
    document.getElementById('qp_nominal_bayar').max = Math.round(hutang.sisa_hutang);

    if (document.getElementById('qp_penerima_nama')) {
        document.getElementById('qp_penerima_nama').value = hutang.supplier_nm || '';
    }

    // Default mode: 100% Lunas
    setQuickPayMode('full');

    // Auto-select kartu bank pertama yang mencukupi atau kartu pertama
    const bankCards = document.querySelectorAll('.qp-bank-card');
    let cardToSelect = bankCards[0];
    const sisa = parseFloat(hutang.sisa_hutang || 0);

    for (let card of bankCards) {
        const saldo = parseFloat(card.getAttribute('data-saldo') || 0);
        if (saldo >= sisa) {
            cardToSelect = card;
            break;
        }
    }

    if (cardToSelect) {
        selectQuickPayBank(cardToSelect);
    }

    recalculateQuickPayTotals();
    modal.classList.add('show');
}

/**
 * Pilih Kartu Rekening Sumber (Visual Card Selector)
 */
function selectQuickPayBank(cardElement) {
    if (!cardElement) return;

    document.querySelectorAll('.qp-bank-card').forEach(c => c.classList.remove('selected'));
    cardElement.classList.add('selected');

    const bankId = cardElement.getAttribute('data-id');
    const tipeAkun = cardElement.getAttribute('data-tipe');

    document.getElementById('qp_kas_bank_id').value = bankId;

    // Auto set metode bayar berdasarkan tipe akun
    const metodeSelect = document.getElementById('qp_metode_bayar');
    if (metodeSelect) {
        if (tipeAkun === 'KAS') {
            metodeSelect.value = 'CASH';
        } else {
            metodeSelect.value = 'TRANSFER';
        }
    }

    recalculateQuickPayTotals();
}

/**
 * Toggle Mode Bayar: 100% Lunas vs Parsial/Cicilan
 */
function setQuickPayMode(mode) {
    const btnFull = document.getElementById('btnModeFull');
    const btnPartial = document.getElementById('btnModePartial');
    const inputNominal = document.getElementById('qp_nominal_bayar');

    if (!qpCurrentHutang || !inputNominal) return;

    const sisaHutang = Math.round(parseFloat(qpCurrentHutang.sisa_hutang || 0));

    if (mode === 'full') {
        btnFull.classList.add('active');
        btnPartial.classList.remove('active');
        inputNominal.value = sisaHutang;
    } else {
        btnFull.classList.remove('active');
        btnPartial.classList.add('active');
        inputNominal.focus();
        inputNominal.select();
    }

    recalculateQuickPayTotals();
}

/**
 * Live Recalculate Sisa Saldo Kas & Validasi
 */
function recalculateQuickPayTotals() {
    const inputNominal = document.getElementById('qp_nominal_bayar');
    const selectedCard = document.querySelector('.qp-bank-card.selected');
    const btnSubmit = document.getElementById('btnSubmitQuickPay');
    const warningBox = document.getElementById('qp_warning_saldo');
    const elSaldoSumber = document.getElementById('qp_calc_saldo_sumber');
    const elNominalBayar = document.getElementById('qp_calc_nominal_bayar');
    const elSisaSaldo = document.getElementById('qp_calc_sisa_saldo');

    if (!inputNominal) return;

    const nominal = parseFloat(inputNominal.value || 0);
    const saldoRekening = selectedCard ? parseFloat(selectedCard.getAttribute('data-saldo') || 0) : 0;
    const sisaHutang = qpCurrentHutang ? parseFloat(qpCurrentHutang.sisa_hutang || 0) : 0;
    const sisaSaldoSesudah = saldoRekening - nominal;

    if (elSaldoSumber) elSaldoSumber.textContent = formatRupiah(saldoRekening);
    if (elNominalBayar) elNominalBayar.textContent = formatRupiah(nominal);

    if (elSisaSaldo) {
        elSisaSaldo.textContent = (sisaSaldoSesudah < 0 ? '-' : '') + formatRupiah(Math.abs(sisaSaldoSesudah));
        elSisaSaldo.style.color = (sisaSaldoSesudah < 0) ? '#dc2626' : '#059669';
    }

    // Validasi submit button
    const isValidAmount = (nominal > 0 && nominal <= (sisaHutang + 0.01));
    const isSufficientBalance = (sisaSaldoSesudah >= 0);

    if (warningBox) {
        if (!isSufficientBalance && nominal > 0) {
            warningBox.style.display = 'block';
            warningBox.textContent = `Saldo rekening sumber (${formatRupiah(saldoRekening)}) tidak mencukupi untuk pembayaran sebesar ${formatRupiah(nominal)}.`;
        } else if (nominal > sisaHutang) {
            warningBox.style.display = 'block';
            warningBox.textContent = `Nominal bayar (${formatRupiah(nominal)}) melebihi sisa hutang (${formatRupiah(sisaHutang)}).`;
        } else {
            warningBox.style.display = 'none';
        }
    }

    if (btnSubmit) {
        btnSubmit.disabled = (!isValidAmount || !isSufficientBalance || !selectedCard);
    }
}

// Inisialisasi event input nominal
document.addEventListener('DOMContentLoaded', function () {
    const inputNominal = document.getElementById('qp_nominal_bayar');
    if (inputNominal) {
        inputNominal.addEventListener('input', function () {
            const btnFull = document.getElementById('btnModeFull');
            const btnPartial = document.getElementById('btnModePartial');
            const val = parseFloat(this.value || 0);
            const sisa = qpCurrentHutang ? Math.round(parseFloat(qpCurrentHutang.sisa_hutang || 0)) : 0;

            if (val === sisa) {
                btnFull?.classList.add('active');
                btnPartial?.classList.remove('active');
            } else {
                btnFull?.classList.remove('active');
                btnPartial?.classList.add('active');
            }

            recalculateQuickPayTotals();
        });
    }
});

function formatRupiah(nominal) {
    const num = Math.round(parseFloat(nominal) || 0);
    return 'Rp ' + num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

/**
 * Modal Pop-up Detail Jurnal Umum (Daftar Tagihan Hutang)
 */
window.openModalDetailJurnal = function (jurnalId) {
    const modal = document.getElementById('modalDetailJurnal');
    const loading = document.getElementById('modalJurnalLoading');
    const content = document.getElementById('modalJurnalContent');

    if (!modal) return;

    modal.style.display = 'flex';

    if (loading) loading.style.display = 'block';
    if (content) content.style.display = 'none';

    fetch(`/keuangan/jurnal/${jurnalId}?format=json`, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(res => res.json())
    .then(res => {
        if (loading) loading.style.display = 'none';
        if (res.status === 'success' && res.data) {
            populateModalJurnalData(res.data);
            if (content) content.style.display = 'block';
        }
    })
    .catch(err => {
        if (loading) loading.style.display = 'none';
        console.error('Gagal mengambil detail jurnal:', err);
    });
};

window.closeModalDetailJurnal = function () {
    const modal = document.getElementById('modalDetailJurnal');
    if (!modal) return;
    modal.style.display = 'none';
};

function populateModalJurnalData(j) {
    const elNo = document.getElementById('modalJurnalNo');
    const elTgl = document.getElementById('modalJurnalTgl');
    const elTipe = document.getElementById('modalJurnalTipe');
    const elRef = document.getElementById('modalJurnalRef');
    const elKet = document.getElementById('modalJurnalKeterangan');
    const elUser = document.getElementById('modalJurnalCreatedBy');
    const elDebet = document.getElementById('modalJurnalTotalDebet');
    const elKredit = document.getElementById('modalJurnalTotalKredit');
    const tbody = document.getElementById('modalJurnalLinesTbody');

    if (elNo) elNo.textContent = j.jurnal_no;
    if (elTgl) elTgl.textContent = new Date(j.tgl_jurnal).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
    if (elTipe) elTipe.innerHTML = `<span class="badge-tipe-jurnal">${j.tipe_transaksi || '-'}</span>`;
    if (elRef) elRef.textContent = j.ref_no || '-';
    if (elKet) elKet.textContent = j.keterangan || '-';
    if (elUser) elUser.textContent = j.created_by || 'SYSTEM';

    if (elDebet) elDebet.textContent = 'Rp ' + Math.round(j.total_debet).toLocaleString('id-ID');
    if (elKredit) elKredit.textContent = 'Rp ' + Math.round(j.total_kredit).toLocaleString('id-ID');

    if (tbody && j.details) {
        let linesHtml = '';
        j.details.forEach(dtl => {
            const coaCode = dtl.coa ? dtl.coa.kode_akun : '-';
            const coaName = dtl.coa ? dtl.coa.nama_akun : 'Akun';
            const debet = parseFloat(dtl.debet || 0);
            const kredit = parseFloat(dtl.kredit || 0);

            linesHtml += `
                <tr>
                    <td style="padding: 0.65rem 0.95rem;">
                        <span class="coa-code-pill">${coaCode}</span>
                        <strong style="color: #0f172a; margin-left: 6px;">${coaName}</strong>
                    </td>
                    <td style="padding: 0.65rem 0.95rem; color: #475569; font-size: 0.8rem;">
                        ${dtl.keterangan || '-'}
                    </td>
                    <td style="padding: 0.65rem 0.95rem; text-align: right; font-weight: 800; color: ${debet > 0 ? '#047857' : '#cbd5e1'}; font-family: 'SF Mono', Consolas, monospace;">
                        ${debet > 0 ? 'Rp ' + Math.round(debet).toLocaleString('id-ID') : '-'}
                    </td>
                    <td style="padding: 0.65rem 0.95rem; text-align: right; font-weight: 800; color: ${kredit > 0 ? '#4338ca' : '#cbd5e1'}; font-family: 'SF Mono', Consolas, monospace;">
                        ${kredit > 0 ? 'Rp ' + Math.round(kredit).toLocaleString('id-ID') : '-'}
                    </td>
                </tr>
            `;
        });
        tbody.innerHTML = linesHtml;
    }
}

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        const modalJurnal = document.getElementById('modalDetailJurnal');
        if (modalJurnal && modalJurnal.style.display !== 'none') {
            closeModalDetailJurnal();
        }
    }
});

