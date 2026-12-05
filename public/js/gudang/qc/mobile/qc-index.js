/**
 * QC INBOUND INDEX JAVASCRIPT - ERP PT MIRASA FOOD INDUSTRY
 * Menangani dual-view switcher (Card HP vs Table Gudang PC), modal delete, dan filter
 */

document.addEventListener('DOMContentLoaded', function () {
    // Inisialisasi Tampilan Berdasarkan Layar atau Preferensi Tersimpan
    initViewMode();

    // Backdrop click close modal
    const modalDelete = document.getElementById('modalDeleteQc');
    if (modalDelete) {
        modalDelete.addEventListener('click', function (e) {
            if (e.target === this) {
                closeDeleteQcModal();
            }
        });
    }

    // Keyboard ESC to close
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeDeleteQcModal();
        }
    });
});

/**
 * Inisialisasi Mode Tampilan (Card vs Table)
 */
function initViewMode() {
    const savedMode = localStorage.getItem('mirasa_qc_view_mode');
    if (savedMode) {
        switchQcView(savedMode, false);
    } else {
        // Otomatis: jika layar lebar >= 992px gunakan Table Gudang, jika mobile gunakan Card
        if (window.innerWidth >= 992) {
            switchQcView('table', false);
        } else {
            switchQcView('card', false);
        }
    }
}

/**
 * Mengubah Mode Tampilan: 'card' (HP) atau 'table' (PC Gudang)
 */
function switchQcView(mode, save = true) {
    const cardContainer = document.getElementById('qcCardContainer');
    const tableContainer = document.getElementById('qcTableContainer');
    const mainWrapper = document.getElementById('qcIndexWrapper');
    const btnCard = document.getElementById('btnViewCard');
    const btnTable = document.getElementById('btnViewTable');

    if (!cardContainer || !tableContainer) return;

    if (mode === 'table') {
        cardContainer.style.display = 'none';
        tableContainer.style.display = 'block';
        if (btnCard) btnCard.classList.remove('active');
        if (btnTable) btnTable.classList.add('active');
        if (mainWrapper) mainWrapper.style.maxWidth = '1200px';
    } else {
        cardContainer.style.display = 'flex';
        tableContainer.style.display = 'none';
        if (btnCard) btnCard.classList.add('active');
        if (btnTable) btnTable.classList.remove('active');
        if (mainWrapper) mainWrapper.style.maxWidth = '800px';
    }

    if (save) {
        localStorage.setItem('mirasa_qc_view_mode', mode);
    }
}

/**
 * Membuka Modal Konfirmasi Pembatalan Tiket QC
 */
function openDeleteQcModal(qcId, qcNo) {
    const modal = document.getElementById('modalDeleteQc');
    const labelNo = document.getElementById('deleteQcNo');
    const form = document.getElementById('formDeleteQc');

    if (!modal || !form) return;

    if (labelNo) {
        labelNo.textContent = qcNo || `#QC-${qcId}`;
    }

    // Setup action URL
    form.action = `${window.location.origin}/qc/inbound/${qcId}`;
    modal.style.display = 'flex';
}

/**
 * Menutup Modal Konfirmasi Pembatalan Tiket QC
 */
function closeDeleteQcModal() {
    const modal = document.getElementById('modalDeleteQc');
    if (modal) {
        modal.style.display = 'none';
    }
}

/**
 * =========================================================================
 * SMART AUTO-REFRESH RINGAN (5 DETIK) - QC LAPANGAN MOBILE
 * =========================================================================
 */
function initQcMobileSmartAutoRefresh() {
    const wrapper = document.getElementById('qcMobileListWrapper');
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
            el.closest('.qc-search-form') ||
            el.closest('.qc-search-card') ||
            el.closest('.qc-pagination-wrap')
        );
    }

    function isAnyDropdownOrModalOpen() {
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
            '.modal-backdrop, #modalDeleteQc, #modalUjiFryer'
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

    function updateTotalCounter(totalCount) {
        if (typeof totalCount !== 'number') return;
        const totalEl = document.getElementById('qcTotalBadgeCount');
        if (totalEl) {
            totalEl.textContent = String(totalCount);
        }
        document.querySelectorAll('[data-qc-total]').forEach((el) => {
            el.textContent = String(totalCount);
        });
    }

    async function runCheck() {
        if (!canPollNow()) return;

        isFetching = true;
        activeController = new AbortController();

        try {
            const currentParams = new URLSearchParams(window.location.search);
            const query = new URLSearchParams();
            ['search', 'kategori_barang', 'status_qc', 'status_uji_goreng', 'tahap_uji', 'supplier_id', 'tgl_mulai', 'tgl_selesai', 'page', 'per_page'].forEach((key) => {
                const val = currentParams.get(key);
                if (val !== null && val !== '') {
                    query.set(key, val);
                }
            });
            query.set('view', 'mobile');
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

            if (typeof res.html === 'string') {
                wrapper.innerHTML = res.html;
            }

            if (res.sig) {
                currentSig = res.sig;
                wrapper.setAttribute('data-sig', res.sig);
            }

            updateTotalCounter(res.total);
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

window.initQcMobileSmartAutoRefresh = initQcMobileSmartAutoRefresh;

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initQcMobileSmartAutoRefresh);
} else {
    initQcMobileSmartAutoRefresh();
}
