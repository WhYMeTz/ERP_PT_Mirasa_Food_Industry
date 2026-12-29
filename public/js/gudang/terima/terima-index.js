/**
 * =========================================================================
 * ERP PT MIRASA - TERIMA BARANG (GRN) INDEX JAVASCRIPT
 * =========================================================================
 */

let activeDropdownMenu = null;
let activeTriggerButton = null;
let lastHazardTriggerEl = null;

function toggleTerimaRow(rowId, btn) {
    const row = document.getElementById(rowId);
    if (!row) return;

    const isHidden = row.style.display === 'none' || row.style.display === '';
    row.style.display = isHidden ? 'table-row' : 'none';

    if (btn) {
        btn.classList.toggle('is-open', isHidden);
        btn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
    }
}
window.toggleTerimaRow = toggleTerimaRow;

function toggleSmartActionDropdown(button, event, menuId) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }

    const targetMenu = document.getElementById(menuId);
    if (!targetMenu) return;

    // Jika dropdown yang sama sedang terbuka, tutup
    if (activeDropdownMenu === targetMenu && targetMenu.style.display === 'block') {
        closeAllActionDropdowns();
        return;
    }

    // Tutup dropdown lain yang sedang terbuka
    closeAllActionDropdowns();

    // Tampilkan menu dan hitung posisinya secara pintar (Fixed Viewport)
    targetMenu.style.display = 'block';
    activeDropdownMenu = targetMenu;
    activeTriggerButton = button;
    button.classList.add('active');

    positionActionDropdown(button, targetMenu);
}

function positionActionDropdown(button, menu) {
    if (!button || !menu) return;

    const rect = button.getBoundingClientRect();
    const menuWidth = menu.offsetWidth || 195;
    const menuHeight = menu.offsetHeight || 150;
    const viewportHeight = window.innerHeight;
    const viewportWidth = window.innerWidth;

    // Cek ruang vertikal: jika ruang bawah tidak cukup, letakkan di atas tombol (Dropup)
    const spaceBelow = viewportHeight - rect.bottom;
    const spaceAbove = rect.top;

    if (spaceBelow < menuHeight && spaceAbove > spaceBelow) {
        // Dropup (di atas tombol)
        menu.style.top = `${rect.top - menuHeight - 4}px`;
    } else {
        // Dropdown (di bawah tombol)
        menu.style.top = `${rect.bottom + 4}px`;
    }

    // Cek ruang horizontal: posisikan rata kanan tombol
    let leftPos = rect.right - menuWidth;
    if (leftPos < 8) {
        leftPos = 8;
    }
    if (leftPos + menuWidth > viewportWidth - 8) {
        leftPos = viewportWidth - menuWidth - 8;
    }

    menu.style.left = `${leftPos}px`;
}

function closeAllActionDropdowns() {
    document.querySelectorAll('.action-dropdown-menu').forEach(menu => {
        menu.style.display = 'none';
    });
    if (activeTriggerButton) {
        activeTriggerButton.classList.remove('active');
        activeTriggerButton = null;
    }
    activeDropdownMenu = null;
}

// Handler Modal Delete Terima
function openDeleteTerimaModal(terimaId, terimaNo, supplierNm, triggerEl) {
    lastHazardTriggerEl = triggerEl || activeTriggerButton || document.activeElement;
    closeAllActionDropdowns();
    const modal = document.getElementById('modal-delete-terima');
    const noEl = document.getElementById('delete-terima-no');
    const supEl = document.getElementById('delete-terima-supplier');
    const formEl = document.getElementById('form-delete-terima');

    if (modal && noEl && formEl) {
        noEl.textContent = terimaNo || '-';
        if (supEl) supEl.textContent = supplierNm ? `Supplier: ${supplierNm}` : '';
        formEl.action = `/gudang/terima/${terimaId}`;
        modal.style.display = 'flex';
        const cancelBtn = modal.querySelector('.hazard-modal-actions .btn-pill-outline');
        if (cancelBtn) cancelBtn.focus();
    }
}

function closeDeleteTerimaModal() {
    const modal = document.getElementById('modal-delete-terima');
    if (modal) modal.style.display = 'none';
    if (lastHazardTriggerEl && typeof lastHazardTriggerEl.focus === 'function') {
        lastHazardTriggerEl.focus();
        lastHazardTriggerEl = null;
    }
}

// Global Event Listeners
document.addEventListener('click', function(e) {
    if (activeDropdownMenu && !activeDropdownMenu.contains(e.target)) {
        closeAllActionDropdowns();
    }
});

window.addEventListener('scroll', function() {
    if (activeDropdownMenu && activeTriggerButton) {
        positionActionDropdown(activeTriggerButton, activeDropdownMenu);
    }
}, true);

window.addEventListener('resize', function() {
    if (activeDropdownMenu && activeTriggerButton) {
        positionActionDropdown(activeTriggerButton, activeDropdownMenu);
    }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeAllActionDropdowns();
        closeDeleteTerimaModal();
        closeBeritaAcaraModal();
        const importModal = document.getElementById('modal-import-excel');
        if (importModal) importModal.style.display = 'none';
    }
});

// Import Excel submit listener
document.addEventListener('DOMContentLoaded', function() {
    const importForm = document.querySelector('#modal-import-excel form');
    if (importForm) {
        importForm.addEventListener('submit', function() {
            const btn = document.getElementById('btn-import-submit');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<svg class="animate-spin" width="16" height="16" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" stroke-dasharray="30 10"/></svg> Memproses...';
            }
        });
    }
});

/**
 * =========================================================================
 * MODAL POPUP PREVIEW BERITA ACARA PENOLAKAN
 * =========================================================================
 */
function openBeritaAcaraModal(qcId, docNo) {
    closeAllActionDropdowns();

    const modal = document.getElementById('modalBeritaAcaraPreview');
    const iframe = document.getElementById('beritaAcaraPreviewIframe');
    const title = document.getElementById('modalBeritaAcaraTitle');
    const loading = document.getElementById('modalBeritaAcaraLoading');
    const editLabel = document.getElementById('modalBaEditBtnLabel');

    if (!modal || !iframe) {
        window.location.href = `/qc/inbound/${qcId}/berita-acara`;
        return;
    }

    if (title) title.textContent = `Berita Acara Penolakan: #${docNo || qcId}`;
    if (editLabel) editLabel.textContent = 'Mode Edit Dokumen';
    if (loading) loading.style.display = 'flex';

    // Set source iframe ke dokumen Berita Acara dengan layout popup
    iframe.src = `/qc/inbound/${qcId}/berita-acara?popup=1`;

    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeBeritaAcaraModal() {
    const modal = document.getElementById('modalBeritaAcaraPreview');
    const iframe = document.getElementById('beritaAcaraPreviewIframe');

    if (modal) modal.style.display = 'none';
    if (iframe) iframe.src = 'about:blank';
    document.body.style.overflow = '';
}

function onBeritaAcaraIframeLoaded() {
    const loading = document.getElementById('modalBeritaAcaraLoading');
    const iframe = document.getElementById('beritaAcaraPreviewIframe');
    if (loading && iframe && iframe.src !== 'about:blank') {
        loading.style.display = 'none';
    }
}

function printBeritaAcaraModalIframe() {
    const iframe = document.getElementById('beritaAcaraPreviewIframe');
    if (iframe && iframe.contentWindow) {
        try {
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
        } catch (e) {
            console.error('Print modal iframe error:', e);
        }
    }
}

function toggleBeritaAcaraModalEdit() {
    const iframe = document.getElementById('beritaAcaraPreviewIframe');
    if (iframe && iframe.contentWindow && typeof iframe.contentWindow.toggleBaEditMode === 'function') {
        iframe.contentWindow.toggleBaEditMode();
    } else if (iframe && iframe.contentWindow) {
        iframe.contentWindow.postMessage({ action: 'toggle_edit' }, '*');
    }
}

function resetBeritaAcaraModalIframe() {
    const iframe = document.getElementById('beritaAcaraPreviewIframe');
    if (iframe && iframe.contentWindow && typeof iframe.contentWindow.resetBaDefaults === 'function') {
        iframe.contentWindow.resetBaDefaults();
    } else if (iframe && iframe.contentWindow) {
        iframe.contentWindow.postMessage({ action: 'reset_default' }, '*');
    }
}

// Listener pesan status edit mode dari iframe
window.addEventListener('message', function(event) {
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

window.openBeritaAcaraModal = openBeritaAcaraModal;
window.closeBeritaAcaraModal = closeBeritaAcaraModal;
window.onBeritaAcaraIframeLoaded = onBeritaAcaraIframeLoaded;
window.printBeritaAcaraModalIframe = printBeritaAcaraModalIframe;
window.toggleBeritaAcaraModalEdit = toggleBeritaAcaraModalEdit;
window.resetBeritaAcaraModalIframe = resetBeritaAcaraModalIframe;

/**
 * Shared KPI & Badge Counter Updater
 */
function updateTerimaCounters(kpiCounts, totalCount, pendingPoCount, viewType) {
    if (kpiCounts && typeof kpiCounts === 'object') {
        Object.entries(kpiCounts).forEach(([key, val]) => {
            const num = parseInt(val, 10) || 0;
            const formatted = num.toLocaleString('id-ID');
            document.querySelectorAll(`[data-terima-metric="${key}"]`).forEach((el) => {
                el.textContent = formatted;
            });
        });
    }

    if (typeof totalCount === 'number') {
        const totalEl = document.getElementById('terimaTotalBadgeCount');
        if (totalEl) {
            totalEl.textContent = totalCount.toLocaleString('id-ID');
        }
    }

    if (viewType) {
        const unitEl = document.getElementById('terimaTotalBadgeUnit');
        if (unitEl) {
            if (viewType === 'antrean') {
                unitEl.textContent = 'antrean';
            } else if (viewType === 'item') {
                unitEl.textContent = 'baris item';
            } else {
                unitEl.textContent = 'dokumen';
            }
        }
    }

    if (typeof pendingPoCount === 'number') {
        const count = parseInt(pendingPoCount, 10) || 0;
        const targets = document.querySelectorAll('a.sb-tree-item[href*="/gudang/terima"]');
        targets.forEach((link) => {
            let badge = link.querySelector('.sb-badge');
            if (count > 0) {
                if (!badge) {
                    badge = document.createElement('span');
                    badge.className = 'sb-badge sb-badge-dark';
                    link.appendChild(badge);
                }
                badge.textContent = String(count);
            } else if (badge) {
                badge.remove();
            }
        });

        const queueTab = document.querySelector('a.terima-view-tab[data-view="antrean"], a.terima-switcher-tab[data-view="antrean"]');
        if (queueTab) {
            let tabBadge = document.getElementById('terimaQueueTabBadge');
            if (count > 0) {
                if (!tabBadge) {
                    tabBadge = document.createElement('span');
                    tabBadge.id = 'terimaQueueTabBadge';
                    tabBadge.className = 'terima-tab-badge';
                    queueTab.appendChild(tabBadge);
                }
                tabBadge.textContent = String(count);
            } else if (tabBadge) {
                tabBadge.remove();
            }
        }
    }
}

let paginationFetchController = null;

async function fetchTerimaTableByUrl(targetUrl) {
    const wrapper = document.getElementById('terimaTableWrapper');
    if (!wrapper || !targetUrl) return;

    if (paginationFetchController) {
        paginationFetchController.abort();
    }
    paginationFetchController = new AbortController();

    const parsed = new URL(targetUrl, window.location.origin);
    parsed.searchParams.delete('ajax_refresh');
    parsed.searchParams.delete('sig');
    parsed.searchParams.delete('force_render');

    const cleanUrl = `${parsed.pathname}${parsed.search}`;
    const fetchUrl = new URL(parsed.toString());
    fetchUrl.searchParams.set('ajax_refresh', '1');

    try {
        const response = await fetch(fetchUrl.toString(), {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            signal: paginationFetchController.signal,
            cache: 'no-store'
        });

        if (!response.ok) return;

        const res = await response.json().catch(() => null);
        if (!res) return;

        closeAllActionDropdowns();

        if (typeof res.html === 'string') {
            wrapper.innerHTML = res.html;
        }
        if (res.sig) {
            wrapper.setAttribute('data-sig', res.sig);
        }

        const activeView = res.view || parsed.searchParams.get('view') || 'header';
        updateTerimaCounters(res.kpi_counts, res.total, res.grn_pending_po, activeView);
        window.history.replaceState({}, '', cleanUrl);
    } catch (err) {
        if (err && err.name === 'AbortError') {
            return;
        }
        window.location.href = cleanUrl;
    }
}

function initTerimaPagination() {
    const wrapper = document.getElementById('terimaTableWrapper');
    if (!wrapper) return;

    wrapper.addEventListener('click', function (e) {
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) {
            return;
        }
        const link = e.target ? e.target.closest('.terima-pagination-container a[href]') : null;
        if (!link) return;

        e.preventDefault();
        fetchTerimaTableByUrl(link.href);
    });
}

/**
 * Modern Pagination Handler for Penerimaan Barang (GRN)
 */
function changeTerimaPerPage(size) {
    const url = new URL(window.location.href);
    url.searchParams.set('per_page', size);
    url.searchParams.set('page', '1');

    const perPageInput = document.querySelector('.terima-filter-form input[name="per_page"]');
    if (perPageInput) {
        perPageInput.value = String(size);
    }

    fetchTerimaTableByUrl(url.toString());
}

function jumpToTerimaPage(maxPage) {
    const input = document.getElementById('terimaJumpPageInput');
    if (!input) return;
    let page = parseInt(input.value, 10);
    if (isNaN(page) || page < 1) page = 1;
    if (page > maxPage) page = maxPage;

    const url = new URL(window.location.href);
    url.searchParams.set('page', page);
    fetchTerimaTableByUrl(url.toString());
}

window.changeTerimaPerPage = changeTerimaPerPage;
window.jumpToTerimaPage = jumpToTerimaPage;

/**
 * =========================================================================
 * SMART AUTO-REFRESH RINGAN (5 DETIK) - PENERIMAAN BARANG (GRN)
 * =========================================================================
 */
function initTerimaSmartAutoRefresh() {
    const wrapper = document.getElementById('terimaTableWrapper');
    if (!wrapper) return;

    const POLL_INTERVAL_MS = 5000;
    const AWAY_THRESHOLD_MS = 4000;

    let currentSig = wrapper.getAttribute('data-sig') || '';
    let pollTimer = null;
    let activeController = null;
    let isFetching = false;
    let hiddenAt = document.visibilityState === 'hidden' ? Date.now() : null;

    function isUserTypingInFilter() {
        const el = document.activeElement;
        if (!el) return false;
        if (!['INPUT', 'TEXTAREA', 'SELECT'].includes(el.tagName)) return false;
        return Boolean(
            el.closest('.terima-filter-form') ||
            el.closest('.terima-control-bar') ||
            el.closest('.terima-pagination-container') ||
            el.closest('.terima-queue-toolbar')
        );
    }

    function isAnyDropdownOrModalOpen() {
        if (activeDropdownMenu && window.getComputedStyle(activeDropdownMenu).display !== 'none') {
            return true;
        }
        if (document.querySelector('.action-dropdown-menu.show, .modal.show')) {
            return true;
        }
        const dropdowns = document.querySelectorAll('.action-dropdown-menu');
        for (const menu of dropdowns) {
            if (window.getComputedStyle(menu).display !== 'none') {
                return true;
            }
        }
        const modals = document.querySelectorAll(
            '.modal-backdrop, #modal-import-excel, #modal-delete-terima, #modalBeritaAcaraPreview'
        );
        for (const modal of modals) {
            const style = window.getComputedStyle(modal);
            if (style.display !== 'none' && style.visibility !== 'hidden') {
                return true;
            }
        }
        return false;
    }

    function canPollNow() {
        if (document.visibilityState !== 'visible') return false;
        if (typeof navigator !== 'undefined' && navigator.onLine === false) return false;
        if (isFetching) return false;
        if (isUserTypingInFilter()) return false;
        if (isAnyDropdownOrModalOpen()) return false;
        return true;
    }

    function updateSidebarGrnBadge(pendingPoCount) {
        const count = parseInt(pendingPoCount, 10) || 0;
        const targets = document.querySelectorAll('a.sb-tree-item[href*="/gudang/terima"]');
        targets.forEach((link) => {
            let badge = link.querySelector('.sb-badge');
            if (count > 0) {
                if (!badge) {
                    badge = document.createElement('span');
                    badge.className = 'sb-badge sb-badge-dark';
                    link.appendChild(badge);
                }
                badge.textContent = String(count);
            } else if (badge) {
                badge.remove();
            }
        });

        const queueTab = document.querySelector('a.terima-switcher-tab[data-view="antrean"]');
        if (queueTab) {
            let tabBadge = document.getElementById('terimaQueueTabBadge');
            if (count > 0) {
                if (!tabBadge) {
                    tabBadge = document.createElement('span');
                    tabBadge.id = 'terimaQueueTabBadge';
                    tabBadge.className = 'terima-tab-badge';
                    queueTab.appendChild(tabBadge);
                }
                tabBadge.textContent = String(count);
            } else if (tabBadge) {
                tabBadge.remove();
            }
        }
    }

    function updateKpiCounters(kpiCounts, totalCount, pendingPoCount) {
        if (kpiCounts && typeof kpiCounts === 'object') {
            Object.entries(kpiCounts).forEach(([key, val]) => {
                const num = parseInt(val, 10) || 0;
                const formatted = num.toLocaleString('id-ID');
                document.querySelectorAll(`[data-terima-metric="${key}"]`).forEach((el) => {
                    el.textContent = formatted;
                });
            });
        }

        if (typeof totalCount === 'number') {
            const totalEl = document.getElementById('terimaTotalBadgeCount');
            if (totalEl) {
                totalEl.textContent = totalCount.toLocaleString('id-ID');
            }
        }

        if (typeof pendingPoCount === 'number') {
            updateSidebarGrnBadge(pendingPoCount);
        }
    }

    async function runCheck() {
        if (!canPollNow()) return;

        isFetching = true;
        activeController = new AbortController();

        try {
            currentSig = wrapper.getAttribute('data-sig') || currentSig;
            const currentParams = new URLSearchParams(window.location.search);
            const query = new URLSearchParams();
            ['search', 'tgl_dari', 'tgl_sampai', 'supplier_id', 'gudang_id', 'sumber', 'has_reject', 'view', 'page', 'per_page'].forEach((key) => {
                const val = currentParams.get(key);
                if (val !== null && val !== '') {
                    query.set(key, val);
                }
            });
            query.set('ajax_refresh', '1');
            query.set('sig', currentSig);

            const baseUrl = window.location.pathname || '/gudang/terima';
            const response = await fetch(`${baseUrl}?${query.toString()}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                signal: activeController.signal,
                cache: 'no-store'
            });

            if (!response.ok) return;

            const res = await response.json().catch(() => null);
            if (!res || res.changed !== true) {
                return;
            }

            if (res.sig) {
                currentSig = res.sig;
                wrapper.setAttribute('data-sig', res.sig);
            }

            if (typeof res.html === 'string') {
                const expandedRowIds = Array.from(
                    wrapper.querySelectorAll('tr[id^="row-terima-items-"]')
                )
                    .filter((row) => row.style.display === 'table-row')
                    .map((row) => row.id);

                const prevQueueSearchEl = document.getElementById('terimaQueueSearchInput');
                const prevQueueSearch = prevQueueSearchEl ? prevQueueSearchEl.value : '';
                const prevQueueSourceBtn = wrapper.querySelector('.terima-queue-source-btn.active');
                const prevQueueSource = prevQueueSourceBtn ? (prevQueueSourceBtn.dataset.queueSource || 'ALL') : 'ALL';

                wrapper.innerHTML = res.html;

                const newQueueSearchEl = document.getElementById('terimaQueueSearchInput');
                if (newQueueSearchEl && prevQueueSearch) {
                    newQueueSearchEl.value = prevQueueSearch;
                }
                if (prevQueueSource !== 'ALL') {
                    wrapper.querySelectorAll('.terima-queue-source-btn').forEach((btn) => {
                        btn.classList.toggle('active', btn.dataset.queueSource === prevQueueSource);
                    });
                }
                if (typeof window.applyTerimaQueueFilter === 'function') {
                    window.applyTerimaQueueFilter();
                }

                expandedRowIds.forEach((rowId) => {
                    const row = document.getElementById(rowId);
                    if (row) {
                        row.style.display = 'table-row';
                        const toggleBtn = wrapper.querySelector(`button[onclick*="${rowId}"]`);
                        if (toggleBtn) {
                            toggleBtn.classList.add('is-open');
                            toggleBtn.setAttribute('aria-expanded', 'true');
                        }
                    }
                });
            }

            updateKpiCounters(res.kpi_counts, res.total, res.grn_pending_po);
        } catch (_err) {
            // Abaikan AbortError atau gangguan jaringan sementara
        } finally {
            isFetching = false;
            activeController = null;
        }
    }

    function stopPolling() {
        if (pollTimer !== null) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
        if (activeController) {
            activeController.abort();
            activeController = null;
        }
    }

    function startPolling() {
        stopPolling();
        pollTimer = setInterval(runCheck, POLL_INTERVAL_MS);
    }

    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'hidden') {
            hiddenAt = Date.now();
            if (activeController) {
                activeController.abort();
            }
        } else if (document.visibilityState === 'visible') {
            const awayMs = hiddenAt ? (Date.now() - hiddenAt) : 0;
            hiddenAt = null;
            if (awayMs > AWAY_THRESHOLD_MS) {
                runCheck();
            }
        }
    });

    window.addEventListener('pagehide', stopPolling);
    window.addEventListener('beforeunload', stopPolling);

    startPolling();
}

/**
 * =========================================================================
 * LIVE AJAX FILTER & SEARCH (ZERO PAGE RELOAD, DEBOUNCED 350ms)
 * =========================================================================
 */
let terimaLiveFilterRunner = null;

function initTerimaLiveFilter() {
    const form = document.getElementById('terimaFilterForm');
    const wrapper = document.getElementById('terimaTableWrapper');
    if (!form || !wrapper) return;

    const searchInput = document.getElementById('terimaSearchInput') || form.querySelector('input[name="search"]');
    const viewInput = document.getElementById('terimaFilterView') || form.querySelector('input[name="view"]');
    const perPageInput = document.getElementById('terimaFilterPerPage') || form.querySelector('input[name="per_page"]');
    const resetBtn = document.getElementById('terimaResetFilterBtn');
    const loadingTextEl = document.getElementById('terimaLiveLoadingText');
    const errorBox = document.getElementById('terimaLiveFilterError');
    const errorText = document.getElementById('terimaLiveFilterErrorText');
    const retryBtn = document.getElementById('terimaLiveFilterRetry');

    const filterFields = form.querySelectorAll(
        'input[name="tgl_dari"], input[name="tgl_sampai"], select[name="supplier_id"], select[name="gudang_id"], select[name="sumber"], input[name="has_reject"]'
    );
    const FILTER_KEYS = ['search', 'tgl_dari', 'tgl_sampai', 'supplier_id', 'gudang_id', 'sumber', 'has_reject'];
    const DEBOUNCE_MS = 350;

    let debounceTimer = null;
    let activeFilterController = null;
    let lastRequestedPage = 1;

    function getCleanBaseUrl() {
        const basePath = form.getAttribute('action') || window.location.pathname || '/gudang/terima';
        return basePath.split('?')[0];
    }

    function buildQueryState(pageNumber) {
        const formData = new FormData(form);
        const cleanParams = new URLSearchParams();
        let hasActiveFilter = false;

        const viewVal = String(formData.get('view') || (viewInput ? viewInput.value : 'header') || 'header').trim();
        if (viewVal) {
            cleanParams.set('view', viewVal);
        }

        const perPageVal = String(formData.get('per_page') || new URLSearchParams(window.location.search).get('per_page') || '').trim();
        if (perPageVal !== '') {
            cleanParams.set('per_page', perPageVal);
        }

        FILTER_KEYS.forEach((key) => {
            const raw = formData.get(key);
            const val = raw !== null ? String(raw).trim() : '';
            if (val !== '') {
                cleanParams.set(key, val);
                hasActiveFilter = true;
            }
        });

        const pageNum = parseInt(String(pageNumber || 1), 10);
        if (!isNaN(pageNum) && pageNum > 1) {
            cleanParams.set('page', String(pageNum));
        }

        return {
            cleanParams,
            hasActiveFilter,
            activeView: viewVal || 'header',
            perPageVal,
        };
    }

    function syncResetButton(hasActiveFilter, activeView, perPageVal, baseUrl) {
        if (!resetBtn) return;
        resetBtn.classList.toggle('is-hidden', !hasActiveFilter);
        const resetParams = new URLSearchParams({ view: activeView || 'header' });
        if (perPageVal) {
            resetParams.set('per_page', perPageVal);
        }
        resetBtn.setAttribute('href', `${baseUrl}?${resetParams.toString()}`);
    }

    function setLoadingState(isLoading) {
        wrapper.classList.toggle('is-loading', isLoading);
        wrapper.setAttribute('aria-busy', isLoading ? 'true' : 'false');
        if (loadingTextEl) {
            loadingTextEl.classList.toggle('is-hidden', !isLoading);
        }
    }

    function hideErrorState() {
        if (errorBox) {
            errorBox.classList.add('is-hidden');
        }
    }

    function showErrorState(message) {
        if (errorText) {
            errorText.textContent = message || 'Gagal memuat daftar Penerimaan Barang. Periksa koneksi jaringan lalu coba lagi.';
        }
        if (errorBox) {
            errorBox.classList.remove('is-hidden');
        }
    }

    async function executeLiveFilter(pageNumber) {
        const targetPage = parseInt(String(pageNumber || 1), 10) || 1;
        lastRequestedPage = targetPage;

        if (activeFilterController) {
            activeFilterController.abort();
        }
        const controller = new AbortController();
        activeFilterController = controller;

        const state = buildQueryState(targetPage);
        const baseUrl = getCleanBaseUrl();
        const cleanQuery = state.cleanParams.toString();
        const cleanUrl = cleanQuery ? `${baseUrl}?${cleanQuery}` : baseUrl;

        const fetchParams = new URLSearchParams(state.cleanParams);
        fetchParams.set('ajax_refresh', '1');

        const isSearchFocused = Boolean(searchInput && document.activeElement === searchInput);
        const selectionStart = isSearchFocused ? searchInput.selectionStart : null;
        const selectionEnd = isSearchFocused ? searchInput.selectionEnd : null;

        hideErrorState();
        setLoadingState(true);

        try {
            const response = await fetch(`${baseUrl}?${fetchParams.toString()}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                signal: controller.signal,
                cache: 'no-store'
            });

            const res = await response.json().catch(() => null);
            if (!response.ok || !res || typeof res.html !== 'string') {
                throw new Error((res && res.message) || `HTTP ${response.status}`);
            }

            closeAllActionDropdowns();
            wrapper.innerHTML = res.html;

            if (res.sig) {
                wrapper.setAttribute('data-sig', res.sig);
            }

            const activeView = res.view || state.activeView;
            updateTerimaCounters(res.kpi_counts, res.total, res.grn_pending_po, activeView);
            syncResetButton(state.hasActiveFilter, activeView, state.perPageVal, baseUrl);
            window.history.replaceState({}, '', cleanUrl);

            if (isSearchFocused && searchInput && document.activeElement !== searchInput) {
                searchInput.focus({ preventScroll: true });
                if (selectionStart !== null && selectionEnd !== null) {
                    try {
                        searchInput.setSelectionRange(selectionStart, selectionEnd);
                    } catch (_e) {
                        // Abaikan jika tipe input tidak mendukung setSelectionRange
                    }
                }
            }
        } catch (err) {
            if (err && err.name === 'AbortError') {
                return;
            }
            showErrorState('Gagal memperbarui daftar Penerimaan Barang: ' + (err && err.message ? err.message : 'Koneksi gagal'));
        } finally {
            if (activeFilterController === controller) {
                activeFilterController = null;
                setLoadingState(false);
            }
        }
    }

    function resetAllFilters() {
        if (debounceTimer) {
            clearTimeout(debounceTimer);
            debounceTimer = null;
        }
        if (searchInput) searchInput.value = '';
        filterFields.forEach((field) => {
            if (field.type === 'checkbox') {
                field.checked = false;
            } else {
                field.value = '';
            }
        });
        executeLiveFilter(1);
    }

    terimaLiveFilterRunner = executeLiveFilter;

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            if (debounceTimer) {
                clearTimeout(debounceTimer);
            }
            debounceTimer = setTimeout(() => {
                debounceTimer = null;
                executeLiveFilter(1);
            }, DEBOUNCE_MS);
        });
    }

    filterFields.forEach((field) => {
        field.addEventListener('change', function () {
            if (debounceTimer) {
                clearTimeout(debounceTimer);
                debounceTimer = null;
            }
            executeLiveFilter(1);
        });
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (debounceTimer) {
            clearTimeout(debounceTimer);
            debounceTimer = null;
        }
        executeLiveFilter(1);
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', function (e) {
            e.preventDefault();
            resetAllFilters();
        });
    }

    if (retryBtn) {
        retryBtn.addEventListener('click', function () {
            executeLiveFilter(lastRequestedPage);
        });
    }

    if (perPageInput && !perPageInput.value) {
        perPageInput.value = new URLSearchParams(window.location.search).get('per_page') || '20';
    }
}
window.initTerimaLiveFilter = initTerimaLiveFilter;
window.initTerimaSmartAutoRefresh = initTerimaSmartAutoRefresh;

/**
 * =========================================================================
 * AJAX VIEW TAB SWITCHER (ZERO PAGE RELOAD)
 * =========================================================================
 */
function initTerimaViewTabs() {
    const tabs = document.querySelectorAll('.terima-view-tab[data-view]');
    const wrapper = document.getElementById('terimaTableWrapper');
    if (!tabs.length || !wrapper) return;

    const filterForm = document.getElementById('terimaFilterForm') || document.querySelector('.terima-filter-form');
    const viewInput = filterForm ? filterForm.querySelector('input[name="view"]') : null;
    const resetBtn = document.getElementById('terimaResetFilterBtn');
    const loadingTextEl = document.getElementById('terimaLiveLoadingText');
    const errorBox = document.getElementById('terimaLiveFilterError');
    const FILTER_KEYS = ['search', 'tgl_dari', 'tgl_sampai', 'supplier_id', 'gudang_id', 'sumber', 'has_reject'];

    let tabSwitchController = null;

    function buildTargetParams(targetView) {
        const cleanParams = new URLSearchParams();
        cleanParams.set('view', targetView);

        if (targetView === 'antrean' || !filterForm) {
            return cleanParams;
        }

        const formData = new FormData(filterForm);
        const perPageVal = formData.get('per_page') || new URLSearchParams(window.location.search).get('per_page');
        if (perPageVal) {
            cleanParams.set('per_page', String(perPageVal));
        }

        FILTER_KEYS.forEach((key) => {
            const raw = formData.get(key);
            const val = raw !== null ? String(raw).trim() : '';
            if (val !== '') {
                cleanParams.set(key, val);
            }
        });

        return cleanParams;
    }

    tabs.forEach((tab) => {
        tab.addEventListener('click', async function (e) {
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) {
                return;
            }

            const targetView = tab.dataset.view;
            if (!targetView || tab.classList.contains('active')) {
                e.preventDefault();
                return;
            }

            e.preventDefault();
            closeAllActionDropdowns();

            tabs.forEach((t) => {
                t.classList.toggle('active', t === tab);
            });

            if (filterForm) {
                filterForm.classList.toggle('is-hidden', targetView === 'antrean');
            }
            if (viewInput) {
                viewInput.value = targetView;
            }

            const basePath = (filterForm && filterForm.getAttribute('action')) || window.location.pathname || '/gudang/terima';
            const baseUrl = basePath.split('?')[0];
            const cleanParams = buildTargetParams(targetView);
            const targetUrl = `${baseUrl}?${cleanParams.toString()}`;

            if (resetBtn && targetView !== 'antrean') {
                const resetParams = new URLSearchParams({ view: targetView });
                const perPageVal = cleanParams.get('per_page');
                if (perPageVal) {
                    resetParams.set('per_page', perPageVal);
                }
                resetBtn.href = `${baseUrl}?${resetParams.toString()}`;
            }

            window.history.replaceState({}, '', targetUrl);

            if (tabSwitchController) {
                tabSwitchController.abort();
            }
            const controller = new AbortController();
            tabSwitchController = controller;

            const fetchParams = new URLSearchParams(cleanParams);
            fetchParams.set('ajax_refresh', '1');

            if (errorBox) errorBox.classList.add('is-hidden');
            wrapper.classList.add('is-loading');
            wrapper.setAttribute('aria-busy', 'true');
            if (loadingTextEl) loadingTextEl.classList.remove('is-hidden');

            try {
                const response = await fetch(`${baseUrl}?${fetchParams.toString()}`, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    signal: controller.signal,
                    cache: 'no-store'
                });

                if (!response.ok) return;

                const res = await response.json().catch(() => null);
                if (!res) return;

                if (typeof res.html === 'string') {
                    wrapper.innerHTML = res.html;
                }

                if (res.sig) {
                    wrapper.setAttribute('data-sig', res.sig);
                }

                updateTerimaCounters(res.kpi_counts, res.total, res.grn_pending_po, targetView);

                if (targetView === 'antrean' && typeof window.applyTerimaQueueFilter === 'function') {
                    window.applyTerimaQueueFilter();
                }
            } catch (err) {
                if (err && err.name === 'AbortError') {
                    return;
                }
                window.location.href = targetUrl;
            } finally {
                if (tabSwitchController === controller) {
                    tabSwitchController = null;
                    wrapper.classList.remove('is-loading');
                    wrapper.setAttribute('aria-busy', 'false');
                    if (loadingTextEl) loadingTextEl.classList.add('is-hidden');
                }
            }
        });
    });
}
window.initTerimaViewTabs = initTerimaViewTabs;

/**
 * =========================================================================
 * FILTER CLIENT-SIDE, PAGINATION & DOUBLE-CLICK BARIS UNTUK TAB "PERLU DITERIMA"
 * =========================================================================
 */
let terimaQueuePage = 1;
let terimaQueuePerPage = 10;

function renderTerimaQueuePagination(totalMatched, totalPages, startIdx, endIdx) {
    const container = document.getElementById('terimaQueuePagination');
    if (!container) return;

    if (totalMatched === 0) {
        container.style.display = 'none';
        return;
    }

    container.style.display = '';

    const firstEl = document.getElementById('terimaQueueFirstItem');
    const lastEl = document.getElementById('terimaQueueLastItem');
    const totalEl = document.getElementById('terimaQueueTotalItems');
    const perPageSelect = document.getElementById('terimaQueuePerPage');
    const prevBtn = document.getElementById('terimaQueuePrevBtn');
    const nextBtn = document.getElementById('terimaQueueNextBtn');
    const numbersEl = document.getElementById('terimaQueuePageNumbers');
    const jumpWrap = document.getElementById('terimaQueuePageJump');
    const jumpInput = document.getElementById('terimaQueueJumpInput');
    const jumpTotal = document.getElementById('terimaQueueJumpTotal');

    if (firstEl) firstEl.textContent = String(startIdx + 1);
    if (lastEl) lastEl.textContent = String(endIdx);
    if (totalEl) totalEl.textContent = totalMatched.toLocaleString('id-ID');
    if (perPageSelect && perPageSelect.value !== String(terimaQueuePerPage)) {
        perPageSelect.value = String(terimaQueuePerPage);
    }

    if (prevBtn) {
        const isFirst = terimaQueuePage <= 1;
        prevBtn.disabled = isFirst;
        prevBtn.classList.toggle('disabled', isFirst);
        prevBtn.setAttribute('aria-disabled', isFirst ? 'true' : 'false');
    }

    if (nextBtn) {
        const isLast = terimaQueuePage >= totalPages;
        nextBtn.disabled = isLast;
        nextBtn.classList.toggle('disabled', isLast);
        nextBtn.setAttribute('aria-disabled', isLast ? 'true' : 'false');
    }

    if (numbersEl) {
        let start = Math.max(1, terimaQueuePage - 1);
        let end = Math.min(totalPages, terimaQueuePage + 1);

        if (terimaQueuePage <= 2) {
            end = Math.min(totalPages, 4);
        }
        if (terimaQueuePage >= totalPages - 1) {
            start = Math.max(1, totalPages - 3);
        }

        const fragment = document.createDocumentFragment();

        const appendPageBtn = (pageNum, isActive) => {
            if (isActive) {
                const span = document.createElement('span');
                span.className = 'terima-page-number active';
                span.textContent = String(pageNum);
                fragment.appendChild(span);
            } else {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'terima-page-number';
                btn.dataset.queuePage = String(pageNum);
                btn.textContent = String(pageNum);
                fragment.appendChild(btn);
            }
        };

        const appendDots = () => {
            const dots = document.createElement('span');
            dots.className = 'terima-page-dots';
            dots.innerHTML = '&hellip;';
            fragment.appendChild(dots);
        };

        if (start > 1) {
            appendPageBtn(1, false);
            if (start > 2) {
                appendDots();
            }
        }

        for (let page = start; page <= end; page++) {
            appendPageBtn(page, page === terimaQueuePage);
        }

        if (end < totalPages) {
            if (end < totalPages - 1) {
                appendDots();
            }
            appendPageBtn(totalPages, false);
        }

        numbersEl.replaceChildren(fragment);
    }

    if (jumpWrap) {
        if (totalPages > 1) {
            jumpWrap.style.display = '';
            if (jumpInput) {
                jumpInput.max = String(totalPages);
                jumpInput.value = String(terimaQueuePage);
            }
            if (jumpTotal) {
                jumpTotal.textContent = `/ ${totalPages}`;
            }
        } else {
            jumpWrap.style.display = 'none';
        }
    }
}

function applyTerimaQueueFilter() {
    const wrapper = document.getElementById('terimaTableWrapper');
    const tbody = document.getElementById('terimaQueueTableBody');
    if (!wrapper || !tbody) return;

    const searchInput = document.getElementById('terimaQueueSearchInput');
    const activeSourceBtn = wrapper.querySelector('.terima-queue-source-btn.active');
    const keyword = (searchInput ? searchInput.value : '').trim().toLowerCase();
    const sourceFilter = activeSourceBtn ? (activeSourceBtn.dataset.queueSource || 'ALL') : 'ALL';

    const rows = Array.from(tbody.querySelectorAll('tr.terima-queue-row'));
    const matchedRows = [];

    rows.forEach((row) => {
        const rowSource = row.dataset.source || '';
        const rowSearch = row.dataset.search || '';
        const matchSource = sourceFilter === 'ALL' || rowSource === sourceFilter;
        const matchKeyword = keyword === '' || rowSearch.includes(keyword);

        row.style.display = 'none';
        if (matchSource && matchKeyword) {
            matchedRows.push(row);
        }
    });

    const totalMatched = matchedRows.length;
    const totalPages = Math.max(1, Math.ceil(totalMatched / terimaQueuePerPage));
    if (terimaQueuePage > totalPages) {
        terimaQueuePage = totalPages;
    }
    if (terimaQueuePage < 1) {
        terimaQueuePage = 1;
    }

    const startIdx = (terimaQueuePage - 1) * terimaQueuePerPage;
    const endIdx = Math.min(startIdx + terimaQueuePerPage, totalMatched);

    matchedRows.slice(startIdx, endIdx).forEach((row) => {
        row.style.display = '';
    });

    const emptyRow = document.getElementById('terimaQueueFilterEmpty');
    if (emptyRow) {
        emptyRow.style.display = totalMatched === 0 ? '' : 'none';
    }

    renderTerimaQueuePagination(totalMatched, totalPages, startIdx, endIdx);
}

function initTerimaQueueFilter() {
    const wrapper = document.getElementById('terimaTableWrapper');
    if (!wrapper) return;

    wrapper.addEventListener('input', function (e) {
        if (e.target && e.target.id === 'terimaQueueSearchInput') {
            terimaQueuePage = 1;
            applyTerimaQueueFilter();
        }
    });

    wrapper.addEventListener('change', function (e) {
        if (!e.target) return;
        if (e.target.id === 'terimaQueuePerPage') {
            const parsed = parseInt(e.target.value, 10);
            terimaQueuePerPage = isNaN(parsed) || parsed < 1 ? 10 : parsed;
            terimaQueuePage = 1;
            applyTerimaQueueFilter();
        } else if (e.target.id === 'terimaQueueJumpInput') {
            const parsed = parseInt(e.target.value, 10);
            terimaQueuePage = isNaN(parsed) || parsed < 1 ? 1 : parsed;
            applyTerimaQueueFilter();
        }
    });

    wrapper.addEventListener('keydown', function (e) {
        if (e.target && e.target.id === 'terimaQueueJumpInput' && e.key === 'Enter') {
            e.preventDefault();
            const parsed = parseInt(e.target.value, 10);
            terimaQueuePage = isNaN(parsed) || parsed < 1 ? 1 : parsed;
            applyTerimaQueueFilter();
        }
    });

    wrapper.addEventListener('click', function (e) {
        const sourceBtn = e.target ? e.target.closest('.terima-queue-source-btn') : null;
        if (sourceBtn) {
            wrapper.querySelectorAll('.terima-queue-source-btn').forEach((b) => {
                b.classList.remove('active');
            });
            sourceBtn.classList.add('active');
            terimaQueuePage = 1;
            applyTerimaQueueFilter();
            return;
        }

        const prevBtn = e.target ? e.target.closest('#terimaQueuePrevBtn') : null;
        if (prevBtn && !prevBtn.disabled) {
            if (terimaQueuePage > 1) {
                terimaQueuePage--;
                applyTerimaQueueFilter();
            }
            return;
        }

        const nextBtn = e.target ? e.target.closest('#terimaQueueNextBtn') : null;
        if (nextBtn && !nextBtn.disabled) {
            terimaQueuePage++;
            applyTerimaQueueFilter();
            return;
        }

        const pageBtn = e.target ? e.target.closest('.terima-page-number[data-queue-page]') : null;
        if (pageBtn) {
            const targetPage = parseInt(pageBtn.dataset.queuePage, 10);
            if (!isNaN(targetPage) && targetPage >= 1 && targetPage !== terimaQueuePage) {
                terimaQueuePage = targetPage;
                applyTerimaQueueFilter();
            }
        }
    });

    wrapper.addEventListener('dblclick', function (e) {
        if (e.target && e.target.closest('a, button, input, select')) {
            return;
        }
        const row = e.target ? e.target.closest('tr.terima-queue-row[data-create-url]') : null;
        if (!row) return;
        const url = row.dataset.createUrl;
        if (url) {
            window.location.href = url;
        }
    });

    applyTerimaQueueFilter();
}

window.applyTerimaQueueFilter = applyTerimaQueueFilter;
window.initTerimaQueueFilter = initTerimaQueueFilter;

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
        initTerimaViewTabs();
        initTerimaLiveFilter();
        initTerimaQueueFilter();
        initTerimaPagination();
        initTerimaSmartAutoRefresh();
    });
} else {
    initTerimaViewTabs();
    initTerimaLiveFilter();
    initTerimaQueueFilter();
    initTerimaPagination();
    initTerimaSmartAutoRefresh();
}

