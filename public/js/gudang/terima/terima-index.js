/**
 * =========================================================================
 * ERP PT MIRASA - TERIMA BARANG (GRN) INDEX JAVASCRIPT
 * =========================================================================
 */

let activeDropdownMenu = null;
let activeTriggerButton = null;
let lastHazardTriggerEl = null;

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
 * Modern Pagination Handler for Penerimaan Barang (GRN)
 */
function changeTerimaPerPage(size) {
    const url = new URL(window.location.href);
    url.searchParams.set('per_page', size);
    url.searchParams.set('page', '1');
    window.location.href = url.toString();
}

function jumpToTerimaPage(maxPage) {
    const input = document.getElementById('terimaJumpPageInput');
    if (!input) return;
    let page = parseInt(input.value, 10);
    if (isNaN(page) || page < 1) page = 1;
    if (page > maxPage) page = maxPage;

    const url = new URL(window.location.href);
    url.searchParams.set('page', page);
    window.location.href = url.toString();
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
            el.closest('.terima-pagination-container')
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
            const currentParams = new URLSearchParams(window.location.search);
            const query = new URLSearchParams();
            ['search', 'gudang_id', 'has_reject', 'view', 'page', 'per_page'].forEach((key) => {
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
                wrapper.innerHTML = res.html;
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

window.initTerimaSmartAutoRefresh = initTerimaSmartAutoRefresh;

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initTerimaSmartAutoRefresh);
} else {
    initTerimaSmartAutoRefresh();
}

