/**
 * =========================================================================
 * ERP PT MIRASA - QUALITY CONTROL (QC) INDEX JAVASCRIPT
 * Mengikuti 100% Standar Smart Action Dropdown dari Modul PO
 * =========================================================================
 */

let activeDropdownMenu = null;
let activeTriggerButton = null;

/**
 * Pindahkan seluruh menu dropdown aksi ke <body> saat halaman dimuat
 * agar terbebas dari stacking context tabel dan sticky column
 */
function hoistActionDropdownsToBody() {
    document.querySelectorAll('.qc-table-clean .action-dropdown-menu').forEach(menu => {
        if (menu.parentElement !== document.body) {
            document.body.appendChild(menu);
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', hoistActionDropdownsToBody);
} else {
    hoistActionDropdownsToBody();
}

/**
 * Toggle Smart Action Dropdown dengan posisi Fixed Viewport (Mencegah terpotong overflow tabel)
 */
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

    // Pastikan menu berada di document.body agar tidak tertimpa baris tabel / sticky cell
    if (targetMenu.parentElement !== document.body) {
        document.body.appendChild(targetMenu);
    }

    // Tampilkan menu dan hitung posisinya secara pintar
    targetMenu.style.display = 'block';
    targetMenu.style.zIndex = '999999';
    activeDropdownMenu = targetMenu;
    activeTriggerButton = button;
    button.classList.add('active');

    const td = button.closest('td');
    if (td) {
        td.classList.add('is-dropdown-open');
    }

    positionActionDropdown(button, targetMenu);
}

function positionActionDropdown(button, menu) {
    if (!button || !menu) return;

    const rect = button.getBoundingClientRect();
    const menuWidth = Math.max(menu.offsetWidth, 220);
    const menuHeight = Math.max(menu.offsetHeight, 180);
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
    document.querySelectorAll('.action-dropdown-menu, .qc-action-menu-dropdown').forEach(menu => {
        menu.style.display = 'none';
    });
    document.querySelectorAll('.qc-col-aksi.is-dropdown-open').forEach(td => {
        td.classList.remove('is-dropdown-open');
    });
    if (activeTriggerButton) {
        activeTriggerButton.classList.remove('active');
        activeTriggerButton = null;
    }
    activeDropdownMenu = null;
}

// Tutup dropdown saat scroll window/tabel atau resize
window.addEventListener('scroll', function () {
    closeAllActionDropdowns();
}, true);

window.addEventListener('resize', function () {
    closeAllActionDropdowns();
});

// Tutup dropdown saat klik di luar
document.addEventListener('click', function (e) {
    if (!e.target.closest('.btn-action-trigger') && 
        !e.target.closest('.action-dropdown-menu') && 
        !e.target.closest('.qc-action-menu-dropdown')) {
        closeAllActionDropdowns();
    }
});

// Tutup dengan Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeAllActionDropdowns();
        closeDeleteQcModal();
        closeModalUjiFryer();
        closeHaccpModal();
        closeBeritaAcaraModal();
    }
});

/**
 * Modal Popup Preview Dokumen Mutu HACCP
 */
function openHaccpModal(qcId, qcNo) {
    closeAllActionDropdowns();

    const modal = document.getElementById('modalHaccpPreview');
    const iframe = document.getElementById('haccpPreviewIframe');
    const title = document.getElementById('modalHaccpTitle');
    const printBtn = document.getElementById('modalHaccpPrintBtn');
    const editBtn = document.getElementById('modalHaccpEditBtn');
    const loading = document.getElementById('modalHaccpLoading');

    if (!modal || !iframe) return;

    if (title) title.textContent = `Dokumen Mutu (HACCP): ${qcNo}`;
    if (editBtn) editBtn.href = `/qc/inbound/${qcId}/edit`;
    if (loading) loading.style.display = 'flex';

    // Set source iframe ke dokumen dengan layout popup
    iframe.src = `/qc/inbound/${qcId}?popup=1`;

    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeHaccpModal() {
    const modal = document.getElementById('modalHaccpPreview');
    const iframe = document.getElementById('haccpPreviewIframe');

    if (modal) modal.style.display = 'none';
    if (iframe) iframe.src = 'about:blank';
    document.body.style.overflow = '';
}

function onHaccpIframeLoaded() {
    const loading = document.getElementById('modalHaccpLoading');
    const iframe = document.getElementById('haccpPreviewIframe');
    if (loading && iframe && iframe.src !== 'about:blank') {
        loading.style.display = 'none';
    }
}
window.onHaccpIframeLoaded = onHaccpIframeLoaded;

function printHaccpModalIframe() {
    const iframe = document.getElementById('haccpPreviewIframe');
    if (iframe && iframe.contentWindow) {
        try {
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
        } catch (e) {
            console.error('Print modal iframe error:', e);
        }
    }
}

/**
 * Modal Popup Preview Berita Acara Penolakan
 */
function openBeritaAcaraModal(qcId, qcNo) {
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

    if (title) title.textContent = `Berita Acara Penolakan: #${qcNo}`;
    if (editLabel) editLabel.textContent = 'Mode Edit';
    if (loading) loading.style.display = 'flex';

    // Set source iframe ke dokumen dengan layout popup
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
window.onBeritaAcaraIframeLoaded = onBeritaAcaraIframeLoaded;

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
window.printBeritaAcaraModalIframe = printBeritaAcaraModalIframe;
window.toggleBeritaAcaraModalEdit = toggleBeritaAcaraModalEdit;
window.resetBeritaAcaraModalIframe = resetBeritaAcaraModalIframe;

/**
 * Direct Print Lembar HACCP A4 Langsung Tanpa Masuk Halaman Baru
 */
function directPrintHaccp(qcId) {
    closeAllActionDropdowns();

    let printFrame = document.getElementById('haccpDirectPrintIframe');
    if (!printFrame) {
        printFrame = document.createElement('iframe');
        printFrame.id = 'haccpDirectPrintIframe';
        printFrame.style.position = 'fixed';
        printFrame.style.right = '0';
        printFrame.style.bottom = '0';
        printFrame.style.width = '0';
        printFrame.style.height = '0';
        printFrame.style.border = '0';
        printFrame.style.opacity = '0';
        printFrame.style.pointerEvents = 'none';
        document.body.appendChild(printFrame);
    }

    printFrame.onload = function() {
        if (printFrame.src && printFrame.src !== 'about:blank') {
            setTimeout(() => {
                try {
                    printFrame.contentWindow.focus();
                    printFrame.contentWindow.print();
                } catch (err) {
                    console.error('Direct print error:', err);
                }
            }, 300);
        }
    };

    printFrame.src = `/qc/inbound/${qcId}?popup=1`;
}

/**
 * Modal Konfirmasi Batal / Hapus Tiket QC
 */
function openDeleteQcModal(qcId, qcNo) {
    closeAllActionDropdowns();
    const modal = document.getElementById('modalDeleteQc');
    const form = document.getElementById('formDeleteQc');
    const labelNo = document.getElementById('deleteQcNoText');

    if (!modal || !form) return;

    if (labelNo) labelNo.textContent = qcNo;
    form.action = '/qc/inbound/' + qcId;
    modal.style.display = 'flex';
}

function closeDeleteQcModal() {
    const modal = document.getElementById('modalDeleteQc');
    if (modal) modal.style.display = 'none';
}

/**
 * =========================================================================
 * ACCORDION DRAWER DETAIL KEDATANGAN TRUK & AUDIT QC
 * =========================================================================
 */

function toggleRowDrawer(qcId, btn) {
    const drawerRow = document.getElementById(`drawer-${qcId}`);
    const mainRow = document.getElementById(`row-${qcId}`);
    if (!drawerRow) return;

    const isHidden = (drawerRow.style.display === 'none' || drawerRow.style.display === '');

    if (isHidden) {
        drawerRow.style.display = 'table-row';
        if (btn) btn.classList.add('expanded');
        if (mainRow) mainRow.classList.add('row-is-expanded');
    } else {
        drawerRow.style.display = 'none';
        if (btn) btn.classList.remove('expanded');
        if (mainRow) mainRow.classList.remove('row-is-expanded');
    }
}

/**
 * Buka semua drawer atau tutup semua drawer sekaligus
 */
let allDrawersExpanded = false;
function toggleAllDrawers() {
    const allDrawers = document.querySelectorAll('.qc-drawer-row');
    const allBtns = document.querySelectorAll('.btn-drawer-toggle');
    const allMainRows = document.querySelectorAll('.qc-main-row');
    const textLabel = document.getElementById('btnToggleAllTextLabel');
    const headerBtn = document.getElementById('btnToggleAllDrawersHeader');

    allDrawersExpanded = !allDrawersExpanded;

    allDrawers.forEach(drawer => {
        drawer.style.display = allDrawersExpanded ? 'table-row' : 'none';
    });

    allBtns.forEach(b => {
        if (allDrawersExpanded) {
            b.classList.add('expanded');
        } else {
            b.classList.remove('expanded');
        }
    });

    allMainRows.forEach(row => {
        if (allDrawersExpanded) {
            row.classList.add('row-is-expanded');
        } else {
            row.classList.remove('row-is-expanded');
        }
    });

    if (headerBtn) {
        headerBtn.title = allDrawersExpanded ? 'Tutup Semua Rincian' : 'Buka Semua Rincian';
        if (allDrawersExpanded) {
            headerBtn.classList.add('expanded');
        } else {
            headerBtn.classList.remove('expanded');
        }
    }

    if (textLabel) {
        textLabel.textContent = allDrawersExpanded ? 'Tutup Semua Rincian' : 'Buka Semua Rincian';
    }
}

/**
 * =========================================================================
 * SHARED TABLE DOM & COUNTER HELPERS (LIVE FILTER + AUTO-REFRESH)
 * =========================================================================
 */

function replaceQcTableHtml(wrapper, html) {
    if (!wrapper || typeof html !== 'string') return;

    const expandedDrawerIds = !allDrawersExpanded
        ? Array.from(wrapper.querySelectorAll('tr.qc-drawer-row[id^="drawer-"]'))
            .filter((row) => row.style.display === 'table-row')
            .map((row) => row.id)
        : [];

    closeAllActionDropdowns();

    document.querySelectorAll('body > .action-dropdown-menu[id^="qcDropdown-"]').forEach((menu) => {
        menu.remove();
    });

    wrapper.innerHTML = html;
    hoistActionDropdownsToBody();

    if (allDrawersExpanded) {
        wrapper.querySelectorAll('.qc-drawer-row').forEach((drawer) => {
            drawer.style.display = 'table-row';
        });
        wrapper.querySelectorAll('.btn-drawer-toggle').forEach((b) => b.classList.add('expanded'));
        wrapper.querySelectorAll('.qc-main-row').forEach((r) => r.classList.add('row-is-expanded'));
    } else {
        expandedDrawerIds.forEach((drawerId) => {
            const qcId = drawerId.replace('drawer-', '');
            const drawerRow = document.getElementById(drawerId);
            const mainRow = document.getElementById(`row-${qcId}`);
            const btn = mainRow ? mainRow.querySelector('.btn-drawer-toggle') : null;
            if (drawerRow) {
                drawerRow.style.display = 'table-row';
                if (btn) btn.classList.add('expanded');
                if (mainRow) mainRow.classList.add('row-is-expanded');
            }
        });
    }
}

function updateSidebarQcBadge(qcPendingCount) {
    const count = parseInt(qcPendingCount, 10) || 0;
    const targets = document.querySelectorAll('a.sb-tree-item[href*="/qc/inbound"]:not([href*="view=mobile"])');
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
}

function updateQcCountersAndMetrics(counts, totalCount) {
    if (counts && typeof counts === 'object') {
        Object.entries(counts).forEach(([key, val]) => {
            const num = parseInt(val, 10) || 0;
            const formatted = num.toLocaleString('en-US');

            document.querySelectorAll(`[data-qc-metric="${key}"]`).forEach((el) => {
                el.textContent = formatted;
            });
            document.querySelectorAll(`[data-qc-tab-count="${key}"]`).forEach((el) => {
                el.textContent = String(num);
            });
        });

        if (Object.prototype.hasOwnProperty.call(counts, 'qc_pending')) {
            updateSidebarQcBadge(counts.qc_pending);
        }
    }

    if (typeof totalCount === 'number') {
        const totalEl = document.getElementById('qcTotalBadgeCount');
        if (totalEl) {
            totalEl.textContent = Math.round(totalCount).toLocaleString('id-ID');
        }
    }
}

/**
 * =========================================================================
 * LIVE FILTER OTOMATIS (AJAX PARTIAL REFRESH)
 * =========================================================================
 */
let qcLiveFilterRunner = null;

function initQcLiveFilter() {
    const form = document.getElementById('formQcFilter');
    const wrapper = document.getElementById('qcTableWrapper');
    if (!form || !wrapper) return;

    const searchInput = document.getElementById('qcSearchInput');
    const kategoriSelect = document.getElementById('qcFilterKategori');
    const statusSelect = document.getElementById('qcFilterStatus');
    const supplierSelect = document.getElementById('qcFilterSupplier');
    const perPageInput = document.getElementById('qcFilterPerPage');
    const resetBtn = document.getElementById('qcResetFilterBtn');
    const loadingTextEl = document.getElementById('qcLiveLoadingText');
    const errorBox = document.getElementById('qcLiveFilterError');
    const errorText = document.getElementById('qcLiveFilterErrorText');
    const retryBtn = document.getElementById('qcLiveFilterRetry');

    const instantFields = [kategoriSelect, statusSelect, supplierSelect].filter(Boolean);
    const FILTER_KEYS = ['search', 'kategori_barang', 'status_qc', 'supplier_id'];
    const DEBOUNCE_MS = 350;

    let debounceTimer = null;
    let activeFilterController = null;
    let lastRequestedPage = 1;

    function getCleanBaseUrl() {
        const action = form.getAttribute('action') || window.location.pathname || '/qc/inbound';
        return action.split('?')[0];
    }

    function buildQueryState(pageNumber) {
        const formData = new FormData(form);
        const cleanParams = new URLSearchParams();
        let hasActiveFilter = false;

        FILTER_KEYS.forEach((key) => {
            const raw = formData.get(key);
            const val = raw !== null ? String(raw).trim() : '';
            if (val !== '') {
                cleanParams.set(key, val);
                hasActiveFilter = true;
            }
        });

        const perPageVal = String(formData.get('per_page') || '').trim();
        if (perPageVal !== '' && perPageVal !== '15') {
            cleanParams.set('per_page', perPageVal);
        }

        const pageNum = parseInt(String(pageNumber || 1), 10);
        if (!isNaN(pageNum) && pageNum > 1) {
            cleanParams.set('page', String(pageNum));
        }

        return {
            cleanParams,
            hasActiveFilter,
            activeStatus: String(formData.get('status_qc') || '').trim(),
        };
    }

    function syncResetButton(hasActiveFilter, baseUrl) {
        if (!resetBtn) return;
        resetBtn.classList.toggle('is-hidden', !hasActiveFilter);
        resetBtn.setAttribute('href', baseUrl);
    }

    function syncStatusTabs(activeStatus, cleanParams, baseUrl) {
        const parsialStatuses = ['DITERIMA_PARSIAL', 'DITOLAK_PARSIAL', 'PARSIAL', 'DITOLAK_TOTAL'];

        document.querySelectorAll('.qc-status-tab[data-qc-status]').forEach((tab) => {
            const tabStatus = tab.getAttribute('data-qc-status') || '';
            const isActive = tabStatus === ''
                ? activeStatus === ''
                : (tabStatus === 'DITERIMA_PARSIAL' ? parsialStatuses.includes(activeStatus) : tabStatus === activeStatus);

            tab.classList.toggle('active', isActive);

            const tabParams = new URLSearchParams(cleanParams);
            tabParams.delete('page');
            if (tabStatus === '') {
                tabParams.delete('status_qc');
            } else {
                tabParams.set('status_qc', tabStatus);
            }
            const tabQuery = tabParams.toString();
            tab.setAttribute('href', tabQuery ? `${baseUrl}?${tabQuery}` : baseUrl);
        });
    }

    function setLoadingState(isLoading) {
        wrapper.classList.toggle('is-loading', isLoading);
        wrapper.setAttribute('aria-busy', isLoading ? 'true' : 'false');
        if (loadingTextEl) {
            loadingTextEl.classList.toggle('is-hidden', !isLoading);
        }
    }

    function hideErrorState() {
        if (errorBox) errorBox.classList.add('is-hidden');
    }

    function showErrorState(message) {
        if (errorText) {
            errorText.textContent = message || 'Gagal memuat daftar QC Inbound. Periksa koneksi jaringan lalu coba lagi.';
        }
        if (errorBox) errorBox.classList.remove('is-hidden');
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

        const wasSearchFocused = Boolean(searchInput && document.activeElement === searchInput);
        const selStart = wasSearchFocused ? searchInput.selectionStart : null;
        const selEnd = wasSearchFocused ? searchInput.selectionEnd : null;

        hideErrorState();
        setLoadingState(true);

        try {
            const response = await fetch(`${baseUrl}?${fetchParams.toString()}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: controller.signal,
                cache: 'no-store',
            });

            const payload = await response.json().catch(() => null);
            if (!response.ok || !payload || typeof payload.html !== 'string') {
                throw new Error((payload && payload.message) || `HTTP ${response.status}`);
            }

            replaceQcTableHtml(wrapper, payload.html);

            if (payload.sig) {
                wrapper.setAttribute('data-sig', payload.sig);
            }

            updateQcCountersAndMetrics(payload.counts, payload.total);

            const hasFilter = typeof payload.has_filter === 'boolean'
                ? payload.has_filter
                : state.hasActiveFilter;

            syncResetButton(hasFilter, baseUrl);
            syncStatusTabs(state.activeStatus, state.cleanParams, baseUrl);
            window.history.replaceState({}, '', cleanUrl);

            if (wasSearchFocused && searchInput && document.activeElement !== searchInput) {
                searchInput.focus({ preventScroll: true });
                if (selStart !== null && selEnd !== null) {
                    try {
                        searchInput.setSelectionRange(selStart, selEnd);
                    } catch (_err) {
                        // Ignore inputs that do not support selection ranges.
                    }
                }
            }
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            showErrorState('Gagal memperbarui daftar QC Inbound: ' + (err && err.message ? err.message : 'Koneksi gagal'));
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
        instantFields.forEach((field) => {
            field.value = '';
        });
        executeLiveFilter(1);
    }

    qcLiveFilterRunner = executeLiveFilter;

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            if (debounceTimer) {
                clearTimeout(debounceTimer);
            }
            debounceTimer = setTimeout(() => {
                debounceTimer = null;
                executeLiveFilter(1);
            }, DEBOUNCE_MS);
        });
    }

    instantFields.forEach((field) => {
        field.addEventListener('change', () => {
            executeLiveFilter(1);
        });
    });

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        if (debounceTimer) {
            clearTimeout(debounceTimer);
            debounceTimer = null;
        }
        executeLiveFilter(1);
    });

    document.querySelectorAll('.qc-status-tab[data-qc-status]').forEach((tab) => {
        tab.addEventListener('click', (e) => {
            e.preventDefault();
            if (statusSelect) {
                statusSelect.value = tab.getAttribute('data-qc-status') || '';
            }
            executeLiveFilter(1);
        });
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', (e) => {
            e.preventDefault();
            resetAllFilters();
        });
    }

    if (retryBtn) {
        retryBtn.addEventListener('click', () => {
            executeLiveFilter(lastRequestedPage);
        });
    }

    wrapper.addEventListener('click', (e) => {
        const pageLink = e.target.closest('.qc-pagination-nav a[href]');
        if (!pageLink) return;

        e.preventDefault();
        try {
            const targetUrl = new URL(pageLink.getAttribute('href'), window.location.origin);
            const targetPage = parseInt(targetUrl.searchParams.get('page') || '1', 10) || 1;
            executeLiveFilter(targetPage);
        } catch (_err) {
            window.location.href = pageLink.getAttribute('href');
        }
    });
}

/**
 * =========================================================================
 * PAGINATION & PER-PAGE HANDLERS (PO & WAVEDASH STANDARD)
 * =========================================================================
 */

function jumpToQcPage(maxPage) {
    const input = document.querySelector('.qc-jump-input');
    if (!input) return;

    let targetPage = parseInt(input.value, 10);
    if (isNaN(targetPage) || targetPage < 1) targetPage = 1;
    if (maxPage && targetPage > maxPage) targetPage = maxPage;

    const url = new URL(window.location.href);
    const curPage = parseInt(url.searchParams.get('page') || '1', 10);
    if (targetPage === curPage) return;

    if (qcLiveFilterRunner) {
        qcLiveFilterRunner(targetPage);
        return;
    }

    url.searchParams.set('page', targetPage);
    window.location.href = url.toString();
}

function changeQcPerPage(size) {
    const perPageInput = document.getElementById('qcFilterPerPage');
    if (qcLiveFilterRunner && perPageInput) {
        perPageInput.value = String(size);
        qcLiveFilterRunner(1);
        return;
    }

    const url = new URL(window.location.href);
    url.searchParams.set('per_page', size);
    url.searchParams.set('page', 1); // Reset ke halaman 1 saat baris per halaman berubah
    window.location.href = url.toString();
}

/**
 * =========================================================================
 * SMART AUTO-REFRESH RINGAN (5 DETIK) - QC INBOUND & LABORAT
 * =========================================================================
 */
function initQcSmartAutoRefresh() {
    const wrapper = document.getElementById('qcTableWrapper');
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
            el.closest('.qc-filter-form') ||
            el.closest('.qc-control-bar') ||
            el.closest('.qc-pagination-container')
        );
    }

    function isAnyDropdownOrModalOpen() {
        if (activeDropdownMenu && window.getComputedStyle(activeDropdownMenu).display !== 'none') {
            return true;
        }
        if (document.querySelector('.action-dropdown-menu.show, .qc-action-menu-dropdown.show, .modal.show')) {
            return true;
        }
        const dropdowns = document.querySelectorAll('.action-dropdown-menu, .qc-action-menu-dropdown');
        for (const menu of dropdowns) {
            if (window.getComputedStyle(menu).display !== 'none') {
                return true;
            }
        }
        const modals = document.querySelectorAll(
            '.modal-backdrop, #modalDeleteQc, #modalHaccpPreview, #modalBeritaAcaraPreview, #modalUjiFryer'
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

    async function runCheck() {
        if (!canPollNow()) return;

        isFetching = true;
        activeController = new AbortController();

        try {
            currentSig = wrapper.getAttribute('data-sig') || currentSig;

            const currentParams = new URLSearchParams(window.location.search);
            const query = new URLSearchParams();
            ['search', 'kategori_barang', 'status_qc', 'status_uji_goreng', 'tahap_uji', 'supplier_id', 'tgl_mulai', 'tgl_selesai', 'page', 'per_page'].forEach((key) => {
                const val = currentParams.get(key);
                if (val !== null && val !== '') {
                    query.set(key, val);
                }
            });
            query.set('ajax_refresh', '1');
            query.set('sig', currentSig);

            const baseUrl = window.location.pathname || '/qc/inbound';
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
                replaceQcTableHtml(wrapper, res.html);
            }

            updateQcCountersAndMetrics(res.counts, res.total);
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

window.initQcLiveFilter = initQcLiveFilter;
window.initQcSmartAutoRefresh = initQcSmartAutoRefresh;

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        initQcLiveFilter();
        initQcSmartAutoRefresh();
    });
} else {
    initQcLiveFilter();
    initQcSmartAutoRefresh();
}



