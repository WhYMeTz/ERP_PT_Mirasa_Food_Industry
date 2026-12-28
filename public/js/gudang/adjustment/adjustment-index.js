/**
 * JAVASCRIPT INDEX PENYESUAIAN STOK (STOCK ADJUSTMENT)
 * ERP PT Mirasa Food Industry - Standar Separation of Concerns
 */

document.addEventListener('DOMContentLoaded', function () {
    // Tutup smart dropdown jika klik di luar
    window.addEventListener('click', function (e) {
        if (!e.target.closest('.btn-action-trigger') && !e.target.closest('.action-dropdown-menu')) {
            closeAllActionDropdowns();
        }
    });

    // Tutup dropdown dengan tombol Escape
    window.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeAllActionDropdowns();
            closeVoidModal();
            closeApproveModal();
        }
    });

    initAdjustmentLiveFilter();
});

function closeAllActionDropdowns() {
    document.querySelectorAll('.action-dropdown-menu.show').forEach(function (menu) {
        menu.classList.remove('show');
    });
}

// =========================================================================
// LIVE FILTER OTOMATIS (AJAX PARTIAL REFRESH)
// =========================================================================

function initAdjustmentLiveFilter() {
    const form = document.getElementById('formAdjFilter');
    const wrapper = document.getElementById('adjTableWrapper');
    if (!form || !wrapper) return;

    const searchInput = document.getElementById('adjSearchInput');
    const viewInput = document.getElementById('adjFilterView');
    const resetBtn = document.getElementById('adjResetFilterBtn');
    const totalBadgeEl = document.getElementById('adjTotalBadgeCount');
    const totalUnitEl = document.getElementById('adjTotalUnitLabel');
    const loadingTextEl = document.getElementById('adjLiveLoadingText');
    const errorBox = document.getElementById('adjLiveFilterError');
    const errorText = document.getElementById('adjLiveFilterErrorText');
    const retryBtn = document.getElementById('adjLiveFilterRetry');

    const instantFields = form.querySelectorAll(
        'select[name="gudang_id"], select[name="tipe_selisih"], input[name="adj_tgl"]'
    );

    const FILTER_KEYS = ['search', 'gudang_id', 'tipe_selisih', 'adj_tgl'];
    const DEBOUNCE_MS = 350;

    let debounceTimer = null;
    let activeFilterController = null;
    let lastRequestedPage = 1;

    function getCleanBaseUrl() {
        const action = form.getAttribute('action') || '/gudang/adjustment';
        return action.split('?')[0];
    }

    function buildQueryState(pageNumber) {
        const formData = new FormData(form);
        const cleanParams = new URLSearchParams();
        let hasActiveFilter = false;

        const viewVal = String(formData.get('view') || 'item').trim() === 'header' ? 'header' : 'item';
        if (viewVal === 'header') {
            cleanParams.set('view', 'header');
        }

        FILTER_KEYS.forEach(function (key) {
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
            cleanParams: cleanParams,
            hasActiveFilter: hasActiveFilter,
            activeView: viewVal,
        };
    }

    function syncResetButton(hasActiveFilter, activeView, baseUrl) {
        if (!resetBtn) return;
        resetBtn.classList.toggle('is-hidden', !hasActiveFilter);
        resetBtn.setAttribute('href', activeView === 'header' ? `${baseUrl}?view=header` : baseUrl);
    }

    function syncTabs(activeView, cleanParams, baseUrl) {
        document.querySelectorAll('.po-status-tab[data-adj-view]').forEach(function (tab) {
            const tabView = tab.getAttribute('data-adj-view') || 'item';
            tab.classList.toggle('active', tabView === activeView);

            const tabParams = new URLSearchParams(cleanParams);
            tabParams.delete('page');
            if (tabView === 'header') {
                tabParams.set('view', 'header');
            } else {
                tabParams.delete('view');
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
            errorText.textContent = message || 'Gagal memuat daftar Penyesuaian Stok. Periksa koneksi jaringan lalu coba lagi.';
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
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: controller.signal,
                cache: 'no-store',
            });

            const payload = await response.json().catch(function () { return null; });
            if (!response.ok || !payload || typeof payload.html !== 'string') {
                throw new Error((payload && payload.message) || `HTTP ${response.status}`);
            }

            closeAllActionDropdowns();
            wrapper.innerHTML = payload.html;

            if (totalBadgeEl && typeof payload.total === 'number') {
                totalBadgeEl.textContent = Math.round(payload.total).toLocaleString('id-ID');
            }
            if (totalUnitEl) {
                totalUnitEl.textContent = state.activeView === 'item' ? 'baris rincian' : 'dokumen';
            }

            const hasFilter = typeof payload.has_filter === 'boolean'
                ? payload.has_filter
                : state.hasActiveFilter;

            syncResetButton(hasFilter, state.activeView, baseUrl);
            syncTabs(state.activeView, state.cleanParams, baseUrl);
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
            showErrorState('Gagal memperbarui daftar Penyesuaian Stok: ' + (err && err.message ? err.message : 'Koneksi gagal'));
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
        instantFields.forEach(function (field) {
            field.value = '';
        });
        executeLiveFilter(1);
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            if (debounceTimer) {
                clearTimeout(debounceTimer);
            }
            debounceTimer = setTimeout(function () {
                debounceTimer = null;
                executeLiveFilter(1);
            }, DEBOUNCE_MS);
        });
    }

    instantFields.forEach(function (field) {
        field.addEventListener('change', function () {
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

    document.querySelectorAll('.po-status-tab[data-adj-view]').forEach(function (tab) {
        tab.addEventListener('click', function (e) {
            e.preventDefault();
            if (viewInput) {
                viewInput.value = tab.getAttribute('data-adj-view') || 'item';
            }
            executeLiveFilter(1);
        });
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

    wrapper.addEventListener('click', function (e) {
        const pageLink = e.target.closest('.adj-pagination-wrap a[href]');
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
 * Smart Action Dropdown Trigger (Position Fixed agar tidak terpotong overflow scroll)
 */
function toggleSmartActionDropdown(btn, event, menuId) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }

    const menu = document.getElementById(menuId);
    if (!menu) return;

    const isShown = menu.classList.contains('show');

    // Tutup seluruh dropdown lain yang aktif
    document.querySelectorAll('.action-dropdown-menu.show').forEach(function (m) {
        m.classList.remove('show');
    });

    if (!isShown) {
        const rect = btn.getBoundingClientRect();
        const menuWidth = 185;
        let left = rect.right - menuWidth;
        let top = rect.bottom + 4;

        if (left < 10) left = 10;
        if (left + menuWidth > window.innerWidth - 10) {
            left = window.innerWidth - menuWidth - 10;
        }

        if (top + 160 > window.innerHeight) {
            top = rect.top - 140;
        }

        menu.style.left = left + 'px';
        menu.style.top = top + 'px';
        menu.classList.add('show');
    }
}

/**
 * Resolve URL aksi dari window.adjIndexConfig atau fallback path standar.
 */
function resolveAdjustmentActionUrl(templateKey, fallbackPath, adjId) {
    const cfg = window.adjIndexConfig || {};
    const template = cfg[templateKey];
    if (typeof template === 'string' && template.length > 0) {
        return template.replace('__ID__', encodeURIComponent(String(adjId)));
    }
    return fallbackPath;
}

/**
 * Buka Modal Konfirmasi Pembatalan (Void)
 */
function openVoidModal(adjId, adjNo) {
    const modal = document.getElementById('modalVoidAdjustment');
    if (!modal) return;

    const form = document.getElementById('formVoidAdjustment');
    if (form) {
        form.action = resolveAdjustmentActionUrl('voidUrlTemplate', '/gudang/adjustment/' + adjId + '/void', adjId);
    }

    const labelNo = document.getElementById('voidAdjNoLabel');
    if (labelNo) {
        labelNo.textContent = adjNo;
    }

    modal.style.display = 'flex';
}

/**
 * Tutup Modal Konfirmasi Pembatalan
 */
function closeVoidModal() {
    const modal = document.getElementById('modalVoidAdjustment');
    if (modal) {
        modal.style.display = 'none';
    }
}

/**
 * Buka Modal Konfirmasi Persetujuan & Posting Worksheet (DRAFT)
 */
function openApproveModal(adjId, adjNo) {
    const modal = document.getElementById('modalApproveAdjustment');
    if (!modal) return;

    const form = document.getElementById('formApproveAdjustment');
    if (form) {
        form.action = resolveAdjustmentActionUrl('approveUrlTemplate', '/gudang/adjustment/' + adjId + '/approve', adjId);
    }

    const labelNo = document.getElementById('approveAdjNoLabel');
    if (labelNo) {
        labelNo.textContent = adjNo;
    }

    modal.style.display = 'flex';
}

/**
 * Tutup Modal Konfirmasi Persetujuan
 */
function closeApproveModal() {
    const modal = document.getElementById('modalApproveAdjustment');
    if (modal) {
        modal.style.display = 'none';
    }
}
