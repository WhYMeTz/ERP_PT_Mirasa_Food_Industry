/**
 * Transfer Antar-Gudang Index & Show JS
 * ERP PT Mirasa Food Industry
 */

let activeDropdownMenu = null;

function toggleSmartActionDropdown(button, event, menuId) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }

    const menu = document.getElementById(menuId);
    if (!menu) return;

    if (activeDropdownMenu && activeDropdownMenu !== menu) {
        activeDropdownMenu.style.display = 'none';
    }

    const isVisible = menu.style.display === 'block';

    if (isVisible) {
        menu.style.display = 'none';
        activeDropdownMenu = null;
    } else {
        const rect = button.getBoundingClientRect();
        const menuWidth = 200;
        const leftPos = Math.max(8, rect.right - menuWidth);
        menu.style.position = 'fixed';
        menu.style.top = (rect.bottom + 4) + 'px';
        menu.style.left = leftPos + 'px';
        menu.style.display = 'block';
        activeDropdownMenu = menu;
    }
}

document.addEventListener('click', function (e) {
    if (activeDropdownMenu && !activeDropdownMenu.contains(e.target)) {
        activeDropdownMenu.style.display = 'none';
        activeDropdownMenu = null;
    }
});

window.addEventListener('scroll', function () {
    if (activeDropdownMenu) {
        activeDropdownMenu.style.display = 'none';
        activeDropdownMenu = null;
    }
}, true);

function resolveTransferActionUrl(templateKey, fallbackTemplate, transferId) {
    const config = window.transferConfig || {};
    const template = config[templateKey] || fallbackTemplate;
    return template.replace('__ID__', String(transferId));
}

function openVoidTransferModal(transferId, transferNo) {
    const modal = document.getElementById('modalVoidTransfer');
    const form = document.getElementById('formVoidTransfer');
    const labelNo = document.getElementById('voidTransferNoDisplay');

    if (!modal || !form) return;

    form.action = resolveTransferActionUrl('voidUrlTemplate', '/gudang/transfer/__ID__/void', transferId);
    if (labelNo) labelNo.textContent = transferNo;

    const inputAlasan = document.getElementById('voidAlasanInput');
    if (inputAlasan) {
        inputAlasan.value = '';
    }

    modal.style.display = 'flex';
    if (inputAlasan) {
        inputAlasan.focus();
    }
}

function closeVoidTransferModal() {
    const modal = document.getElementById('modalVoidTransfer');
    if (modal) modal.style.display = 'none';
}

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function formatQtyId(num) {
    const val = Number(num) || 0;
    return val.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 4 });
}

function updateReceiveRowDiff(inputEl) {
    const maxQty = parseFloat(inputEl.getAttribute('data-qty-kirim') || '0') || 0;
    let val = parseFloat(inputEl.value);
    if (Number.isNaN(val) || val < 0) {
        val = 0;
    }
    if (val > maxQty) {
        val = maxQty;
        inputEl.value = maxQty;
    }

    const diff = Math.max(0, maxQty - val);
    const row = inputEl.closest('tr');
    if (!row) return;

    const diffCell = row.querySelector('.receive-diff-cell');
    if (diffCell) {
        const satuan = diffCell.getAttribute('data-satuan') || '';
        diffCell.textContent = formatQtyId(diff) + (satuan ? ' ' + satuan : '');
        diffCell.classList.toggle('has-selisih', diff > 0.0001);
    }
}

function renderReceiveItemsTable(items) {
    const section = document.getElementById('receiveItemsSection');
    const tbody = document.getElementById('receiveItemsBody');
    if (!section || !tbody) return;

    tbody.innerHTML = '';
    if (!Array.isArray(items) || items.length === 0) {
        section.style.display = 'none';
        return;
    }

    section.style.display = 'block';
    items.forEach(function (item) {
        const dtlId = item.transfer_dtl_id;
        const qtyKirim = parseFloat(item.qty_transfer || '0') || 0;
        const satuan = item.satuan_nm || 'Unit';

        const tr = document.createElement('tr');
        tr.innerHTML =
            '<td>' +
                '<div class="receive-item-name">' + escapeHtml(item.barang_nm) + '</div>' +
                '<div class="receive-item-meta">' + escapeHtml(item.barang_cd) + ' &bull; Batch: ' + escapeHtml(item.batch_no) + ' &bull; ' + escapeHtml(item.grade_cd) + '</div>' +
            '</td>' +
            '<td class="cell-right receive-qty-kirim">' + formatQtyId(qtyKirim) + ' ' + escapeHtml(satuan) + '</td>' +
            '<td class="cell-right">' +
                '<input type="number" name="items[' + dtlId + '][qty_terima]" class="receive-qty-input" ' +
                    'step="0.0001" min="0" max="' + qtyKirim + '" value="' + qtyKirim + '" ' +
                    'data-qty-kirim="' + qtyKirim + '" required>' +
            '</td>' +
            '<td class="cell-right receive-diff-cell" data-satuan="' + escapeHtml(satuan) + '">0,00 ' + escapeHtml(satuan) + '</td>';

        const input = tr.querySelector('.receive-qty-input');
        if (input) {
            input.addEventListener('input', function () {
                updateReceiveRowDiff(input);
            });
        }
        tbody.appendChild(tr);
    });
}

function openReceiveTransferModal(transferId, transferNo, triggerEl) {
    const modal = document.getElementById('modalReceiveTransfer');
    const form = document.getElementById('formReceiveTransfer');
    const labelNo = document.getElementById('receiveTransferNoLabel');

    if (!modal || !form) return;

    form.action = resolveTransferActionUrl('receiveUrlTemplate', '/gudang/transfer/__ID__/receive', transferId);
    if (labelNo) labelNo.textContent = transferNo;

    let items = [];
    if (triggerEl && typeof triggerEl.getAttribute === 'function') {
        const rawItems = triggerEl.getAttribute('data-items');
        if (rawItems) {
            try {
                items = JSON.parse(rawItems);
            } catch (e) {
                items = [];
            }
        }
    }
    renderReceiveItemsTable(items);

    const inputNotes = document.getElementById('receive_notes');
    if (inputNotes) {
        inputNotes.value = '';
    }

    modal.style.display = 'flex';
    if (inputNotes) {
        inputNotes.focus();
    }
}

function closeReceiveTransferModal() {
    const modal = document.getElementById('modalReceiveTransfer');
    if (modal) modal.style.display = 'none';
}

function closeAllActionDropdowns() {
    if (activeDropdownMenu) {
        activeDropdownMenu.style.display = 'none';
        activeDropdownMenu = null;
    }
    document.querySelectorAll('.action-dropdown-menu').forEach(function (m) {
        m.style.display = 'none';
    });
}

function changeTransferPerPage(perPage) {
    const perPageInput = document.getElementById('transferFilterPerPage');
    if (transferLiveFilterRunner && perPageInput) {
        perPageInput.value = String(perPage);
        transferLiveFilterRunner(1);
        return;
    }

    const url = new URL(window.location.href);
    url.searchParams.set('per_page', perPage);
    url.searchParams.delete('page');
    window.location.href = url.toString();
}

let transferLiveFilterRunner = null;

function initTransferLiveFilter() {
    const form = document.getElementById('formTransferFilter');
    const wrapper = document.getElementById('transferTableWrapper');
    if (!form || !wrapper) return;

    const searchInput = document.getElementById('transferSearchInput');
    const perPageInput = document.getElementById('transferFilterPerPage');
    const statusSelect = document.getElementById('transferFilterStatus');
    const resetBtn = document.getElementById('transferResetFilterBtn');
    const totalBadgeEl = document.getElementById('transferTotalBadgeCount');
    const loadingTextEl = document.getElementById('transferLiveLoadingText');
    const errorBox = document.getElementById('transferLiveFilterError');
    const errorText = document.getElementById('transferLiveFilterErrorText');
    const retryBtn = document.getElementById('transferLiveFilterRetry');
    const exportCsvBtn = document.getElementById('transferExportCsvBtn');

    const instantFields = form.querySelectorAll(
        'input[name="start_date"], input[name="end_date"], select[name="gudang_asal_id"], select[name="gudang_tujuan_id"], select[name="status_st"]'
    );

    const FILTER_KEYS = ['search', 'start_date', 'end_date', 'gudang_asal_id', 'gudang_tujuan_id', 'status_st'];
    const DEBOUNCE_MS = 350;

    let debounceTimer = null;
    let activeFilterController = null;
    let lastRequestedPage = 1;

    function getCleanBaseUrl() {
        const action = form.getAttribute('action') || '/gudang/transfer';
        return action.split('?')[0];
    }

    function buildQueryState(pageNumber) {
        const formData = new FormData(form);
        const cleanParams = new URLSearchParams();
        let hasActiveFilter = false;

        FILTER_KEYS.forEach(function (key) {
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
            cleanParams: cleanParams,
            hasActiveFilter: hasActiveFilter,
            activeStatus: String(formData.get('status_st') || '').trim()
        };
    }

    function syncResetButton(hasActiveFilter, baseUrl) {
        if (!resetBtn) return;
        resetBtn.classList.toggle('is-hidden', !hasActiveFilter);
        resetBtn.setAttribute('href', baseUrl);
    }

    function syncExportLinks(cleanParams) {
        const exportParams = new URLSearchParams(cleanParams);
        exportParams.delete('page');
        const qs = exportParams.toString();
        const config = window.transferConfig || {};

        if (exportCsvBtn && config.exportCsvBaseUrl) {
            exportCsvBtn.setAttribute('href', qs ? config.exportCsvBaseUrl + '?' + qs : config.exportCsvBaseUrl);
        }
    }

    function syncStatusPills(activeStatus, cleanParams, baseUrl) {
        document.querySelectorAll('.po-status-tab[data-transfer-status]').forEach(function (tab) {
            const tabStatus = tab.getAttribute('data-transfer-status') || '';
            let isActive = false;
            if (tabStatus === '') {
                isActive = activeStatus === '';
            } else if (tabStatus === 'SELESAI') {
                isActive = ['SELESAI', 'COMPLETED', 'POSTED'].includes(activeStatus);
            } else {
                isActive = tabStatus === activeStatus;
            }
            tab.classList.toggle('active', isActive);

            const tabParams = new URLSearchParams(cleanParams);
            tabParams.delete('page');
            if (tabStatus === '') {
                tabParams.delete('status_st');
            } else {
                tabParams.set('status_st', tabStatus);
            }
            const tabQuery = tabParams.toString();
            tab.setAttribute('href', tabQuery ? baseUrl + '?' + tabQuery : baseUrl);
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
            errorText.textContent = message || 'Gagal memuat daftar Transfer Antar-Gudang. Periksa koneksi jaringan lalu coba lagi.';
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
        const cleanUrl = cleanQuery ? baseUrl + '?' + cleanQuery : baseUrl;

        const fetchParams = new URLSearchParams(state.cleanParams);
        fetchParams.set('ajax_refresh', '1');

        const wasSearchFocused = Boolean(searchInput && document.activeElement === searchInput);
        const selStart = wasSearchFocused ? searchInput.selectionStart : null;
        const selEnd = wasSearchFocused ? searchInput.selectionEnd : null;

        hideErrorState();
        setLoadingState(true);

        try {
            const response = await fetch(baseUrl + '?' + fetchParams.toString(), {
                method: 'GET',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                signal: controller.signal,
                cache: 'no-store'
            });

            const payload = await response.json().catch(function () { return null; });
            if (!response.ok || !payload || typeof payload.html !== 'string') {
                throw new Error((payload && payload.message) || 'HTTP ' + response.status);
            }

            closeAllActionDropdowns();
            wrapper.innerHTML = payload.html;

            if (totalBadgeEl && typeof payload.total === 'number') {
                totalBadgeEl.textContent = Math.round(payload.total).toLocaleString('id-ID');
            }

            const hasFilter = typeof payload.has_filter === 'boolean'
                ? payload.has_filter
                : state.hasActiveFilter;

            syncResetButton(hasFilter, baseUrl);
            syncExportLinks(state.cleanParams);
            syncStatusPills(state.activeStatus, state.cleanParams, baseUrl);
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
            showErrorState('Gagal memperbarui daftar Transfer Antar-Gudang: ' + (err && err.message ? err.message : 'Koneksi gagal'));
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

    transferLiveFilterRunner = executeLiveFilter;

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

    document.querySelectorAll('.po-status-tab[data-transfer-status]').forEach(function (tab) {
        tab.addEventListener('click', function (e) {
            e.preventDefault();
            if (statusSelect) {
                statusSelect.value = tab.getAttribute('data-transfer-status') || '';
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
        const pageLink = e.target.closest('.transfer-pagination-nav a[href]');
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

document.addEventListener('DOMContentLoaded', function () {
    initTransferLiveFilter();
});

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        closeVoidTransferModal();
        closeReceiveTransferModal();
        closeAllActionDropdowns();
    }
});
