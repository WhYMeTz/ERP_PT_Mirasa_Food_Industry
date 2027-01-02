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
        'input[name="start_date"], input[name="end_date"], select[name="gudang_asal_id"], select[name="gudang_tujuan_id"], select[name="status_st"], select[name="tipe_transfer"]'
    );

    const FILTER_KEYS = ['search', 'start_date', 'end_date', 'gudang_asal_id', 'gudang_tujuan_id', 'status_st', 'tipe_transfer'];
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

function formatCurrencyId(num) {
    const val = Number(num) || 0;
    return 'Rp ' + val.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
}

function renderStatusStackHtml(statusMeta) {
    if (!statusMeta) return '';
    return `
        <div class="trf-status-stack trf-status-stack--left">
            <span class="trf-status-pill is-${escapeHtml(statusMeta.status_tone || 'green')}">
                <span class="trf-dot" aria-hidden="true"></span>
                <span>${escapeHtml(statusMeta.status_label || '-')}</span>
            </span>
            <span class="trf-status-sub is-${escapeHtml(statusMeta.sub_tone || 'green')}">
                <span class="trf-dot" aria-hidden="true"></span>
                <span>${escapeHtml(statusMeta.sub_label || '-')}</span>
            </span>
        </div>
    `;
}

function closeTransferDetailModal() {
    const modal = document.getElementById('modalDetailTransfer');
    if (modal) {
        modal.style.display = 'none';
    }
}

async function openTransferDetailModal(transferId, event) {
    if (event) {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.button === 1) {
            return;
        }
        event.preventDefault();
    }

    closeAllActionDropdowns();

    const modal = document.getElementById('modalDetailTransfer');
    if (!modal) return;

    const loadingEl = document.getElementById('detailModalLoading');
    const errorEl = document.getElementById('detailModalError');
    const errorTextEl = document.getElementById('detailModalErrorText');
    const contentEl = document.getElementById('detailModalContent');
    const fullBtn = document.getElementById('detailModalFullScreenBtn');
    const pdfBtn = document.getElementById('detailModalPdfBtn');
    const receiveBtn = document.getElementById('detailModalReceiveBtn');
    const returnBtn = document.getElementById('detailModalReturnBtn');

    const showUrl = resolveTransferActionUrl('showUrlTemplate', '/gudang/transfer/__ID__', transferId);
    if (fullBtn) fullBtn.href = showUrl;
    if (pdfBtn) pdfBtn.classList.add('is-hidden');
    if (receiveBtn) receiveBtn.classList.add('is-hidden');
    if (returnBtn) returnBtn.classList.add('is-hidden');

    document.getElementById('detailModalTransferNo').textContent = 'Memuat...';
    document.getElementById('detailModalStatusBadge').innerHTML = '';
    document.getElementById('detailModalTypeBadge').innerHTML = '';

    if (loadingEl) loadingEl.classList.remove('is-hidden');
    if (errorEl) errorEl.classList.add('is-hidden');
    if (contentEl) contentEl.classList.add('is-hidden');

    modal.style.display = 'flex';

    try {
        const res = await fetch(showUrl, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        const json = await res.json();
        if (!res.ok || json.status !== 'success' || !json.data) {
            throw new Error(json.message || 'Gagal memuat detail dokumen transfer.');
        }

        renderTransferDetailModal(json.data);
        if (loadingEl) loadingEl.classList.add('is-hidden');
        if (contentEl) contentEl.classList.remove('is-hidden');
    } catch (err) {
        if (loadingEl) loadingEl.classList.add('is-hidden');
        if (errorTextEl) {
            errorTextEl.textContent = err && err.message ? err.message : 'Gagal memuat detail dokumen transfer.';
        }
        if (errorEl) errorEl.classList.remove('is-hidden');
    }
}

function renderTransferDetailModal(data) {
    const hdr = data.header || {};
    const status = data.status || {};
    const items = Array.isArray(data.items) ? data.items : [];
    const loan = data.loan_progress || null;
    const jurnals = Array.isArray(data.jurnals) ? data.jurnals : [];
    const audit = data.audit_trail || {};
    const perms = data.permissions || {};

    document.getElementById('detailModalTransferNo').textContent = hdr.transfer_no || '-';
    document.getElementById('detailModalStatusBadge').innerHTML = renderStatusStackHtml(status);

    let typeBadgeHtml = '';
    if (hdr.tipe_transfer === 'PINJAMAN') {
        typeBadgeHtml = '<span class="transfer-type-badge is-pinjaman">PINJAMAN LINTAS PT</span>';
    } else if (hdr.tipe_transfer === 'PENGEMBALIAN') {
        typeBadgeHtml = `<span class="transfer-type-badge is-pengembalian">PENGEMBALIAN (${escapeHtml(hdr.return_mode || '-')})</span>`;
    }
    document.getElementById('detailModalTypeBadge').innerHTML = typeBadgeHtml;

    const fullBtn = document.getElementById('detailModalFullScreenBtn');
    if (fullBtn && hdr.show_url) fullBtn.href = hdr.show_url;

    const pdfBtn = document.getElementById('detailModalPdfBtn');
    if (pdfBtn) {
        if (hdr.pdf_url) {
            pdfBtn.href = hdr.pdf_url;
            pdfBtn.classList.remove('is-hidden');
        } else {
            pdfBtn.classList.add('is-hidden');
        }
    }

    // Info Dokumen
    document.getElementById('detailValTanggal').textContent = hdr.transfer_tgl_long || hdr.transfer_tgl || '-';
    const asal = hdr.gudang_asal || {};
    const tujuan = hdr.gudang_tujuan || {};
    document.getElementById('detailValGudangAsal').textContent = `${asal.gudang_nm || '-'} [${asal.gudang_cd || '-'}]`;
    document.getElementById('detailValGudangTujuan').textContent = `${tujuan.gudang_nm || '-'} [${tujuan.gudang_cd || '-'}]`;

    const parentRow = document.getElementById('detailRowParentPinjaman');
    const parentVal = document.getElementById('detailValParentPinjaman');
    if (hdr.parent_pinjaman && parentRow && parentVal) {
        parentVal.innerHTML = `<a href="${escapeHtml(hdr.parent_pinjaman.show_url)}" class="transfer-ref-link">${escapeHtml(hdr.parent_pinjaman.transfer_no)}</a>`;
        parentRow.classList.remove('is-hidden');
    } else if (parentRow) {
        parentRow.classList.add('is-hidden');
    }

    document.getElementById('detailValSuratJalan').textContent = hdr.no_surat_jalan || '-';
    document.getElementById('detailValNoSegel').textContent = hdr.no_segel || '-';
    const armadaText = [hdr.sopir_nama, hdr.nopol_kendaraan].filter(v => v && v !== '-').join(' / ');
    document.getElementById('detailValArmada').textContent = armadaText || '-';
    document.getElementById('detailValCatatan').textContent = hdr.catatan_txt || '-';

    // Progres Pinjaman
    const canViewNilai = Boolean(perms.can_view_nilai);
    const loanSection = document.getElementById('detailModalLoanSection');
    const colReturnedHead = document.getElementById('detailColReturnedHead');
    const isPinjaman = hdr.tipe_transfer === 'PINJAMAN';
    if (isPinjaman && loan && loanSection) {
        loanSection.classList.remove('is-hidden');
        document.getElementById('detailLoanStatusBadge').innerHTML = `
            <span class="trf-status-pill is-${escapeHtml(loan.loan_status_tone || 'amber')}">
                <span class="trf-dot" aria-hidden="true"></span>
                <span>${escapeHtml(loan.loan_status_label || '-')}</span>
            </span>
        `;
        const totalNilaiWrap = document.getElementById('detailLoanTotalNilaiWrap');
        const kembaliNilaiWrap = document.getElementById('detailLoanKembaliNilaiWrap');
        const sisaNilaiWrap = document.getElementById('detailLoanSisaNilaiWrap');
        if (totalNilaiWrap) totalNilaiWrap.classList.toggle('is-hidden', !canViewNilai);
        if (kembaliNilaiWrap) kembaliNilaiWrap.classList.toggle('is-hidden', !canViewNilai);
        if (sisaNilaiWrap) sisaNilaiWrap.classList.toggle('is-hidden', !canViewNilai);

        if (canViewNilai) {
            document.getElementById('detailLoanTotalNilai').textContent = formatCurrencyId(loan.total_nilai_pinjaman);
            document.getElementById('detailLoanKembaliNilai').textContent = formatCurrencyId(loan.total_nilai_dikembalikan);
            document.getElementById('detailLoanSisaNilai').textContent = formatCurrencyId(loan.sisa_nilai_pinjaman);
        }
        document.getElementById('detailLoanQtyProgress').textContent =
            `${formatQtyId(loan.total_qty_dikembalikan)} / ${formatQtyId(loan.total_qty_pinjam)}`;
        if (colReturnedHead) colReturnedHead.classList.remove('is-hidden');
    } else {
        if (loanSection) loanSection.classList.add('is-hidden');
        if (colReturnedHead) colReturnedHead.classList.add('is-hidden');
    }

    // Tabel Item
    document.getElementById('detailItemCountLabel').textContent = `${items.length} item`;
    const itemsBody = document.getElementById('detailModalItemsBody');
    itemsBody.innerHTML = items.map((item, idx) => {
        const qtyTerimaText = item.qty_terima !== null ? `${formatQtyId(item.qty_terima)} ${escapeHtml(item.satuan_nm)}` : '-';
        const selisihText = item.qty_selisih > 0 ? `${formatQtyId(item.qty_selisih)} ${escapeHtml(item.satuan_nm)}` : '0,00';
        const returnedCell = isPinjaman
            ? `<td class="cell-right detail-mono">${formatQtyId(item.qty_dikembalikan)} ${escapeHtml(item.satuan_nm)}</td>`
            : '';
        const noteHtml = item.catatan_txt ? `<div class="detail-item-sub">Catatan: ${escapeHtml(item.catatan_txt)}</div>` : '';

        return `
            <tr>
                <td class="cell-center">${idx + 1}</td>
                <td>
                    <strong>${escapeHtml(item.barang_nm)}</strong>
                    <div class="detail-item-sub detail-mono">${escapeHtml(item.barang_cd)}</div>
                    ${noteHtml}
                </td>
                <td>
                    <span class="detail-mono">${escapeHtml(item.batch_no)}</span>
                    <div class="detail-item-sub">Grade: ${escapeHtml(item.grade_cd)}</div>
                </td>
                <td class="cell-center">${escapeHtml(item.expired_tgl || '-')}</td>
                <td class="cell-right detail-mono">${formatQtyId(item.qty_transfer)} ${escapeHtml(item.satuan_nm)}</td>
                <td class="cell-right detail-mono">${qtyTerimaText}</td>
                <td class="cell-right detail-mono">${selisihText}</td>
                ${returnedCell}
            </tr>
        `;
    }).join('') || '<tr><td colspan="8" class="cell-center">Tidak ada item.</td></tr>';

    // Audit Trail
    const created = audit.created || {};
    const received = audit.received || {};
    const voided = audit.voided || {};

    let auditHtml = `
        <div class="detail-audit-card">
            <div class="detail-audit-role">Dibuat &amp; Dikirim Oleh</div>
            <div class="detail-audit-name">${escapeHtml(created.by || 'SYSTEM')}</div>
            <div class="detail-audit-time">${escapeHtml(created.at || '-')}</div>
        </div>
    `;

    if (received.is_completed) {
        auditHtml += `
            <div class="detail-audit-card">
                <div class="detail-audit-role">Diterima &amp; Dikonfirmasi Oleh</div>
                <div class="detail-audit-name">${escapeHtml(received.by || '-')}</div>
                <div class="detail-audit-time">${escapeHtml(received.at || '-')}</div>
                ${received.notes && received.notes !== '-' ? `<div class="detail-audit-note">Catatan: ${escapeHtml(received.notes)}</div>` : ''}
            </div>
        `;
    } else if (!voided.is_void) {
        auditHtml += `
            <div class="detail-audit-card is-pending">
                <div class="detail-audit-role">Penerimaan Gudang Tujuan</div>
                <div class="detail-audit-name">Menunggu Konfirmasi Terima</div>
                <div class="detail-audit-time">Status: Dalam Perjalanan</div>
            </div>
        `;
    }

    if (voided.is_void) {
        auditHtml += `
            <div class="detail-audit-card is-void">
                <div class="detail-audit-role">Dibatalkan (VOID) Oleh</div>
                <div class="detail-audit-name">${escapeHtml(voided.by || '-')}</div>
                <div class="detail-audit-time">${escapeHtml(voided.at || '-')}</div>
                ${voided.reason ? `<div class="detail-audit-note">Alasan: ${escapeHtml(voided.reason)}</div>` : ''}
            </div>
        `;
    }
    document.getElementById('detailModalAuditGrid').innerHTML = auditHtml;

    // Riwayat Pengembalian (jika Pinjaman)
    const retWrap = document.getElementById('detailModalReturnHistoryWrap');
    const retBody = document.getElementById('detailModalReturnHistoryBody');
    const retNilaiHead = document.getElementById('detailReturnColNilaiHead');
    if (retNilaiHead) retNilaiHead.classList.toggle('is-hidden', !canViewNilai);
    const retList = loan && Array.isArray(loan.riwayat_pengembalian) ? loan.riwayat_pengembalian : [];
    if (isPinjaman && retList.length > 0 && retWrap && retBody) {
        retWrap.classList.remove('is-hidden');
        retBody.innerHTML = retList.map(r => `
            <tr>
                <td class="detail-mono"><a href="${escapeHtml(r.show_url)}" class="transfer-doc-link">${escapeHtml(r.transfer_no)}</a></td>
                <td>${escapeHtml(r.transfer_tgl)}</td>
                <td>${escapeHtml(r.return_mode || '-')}</td>
                <td class="cell-right detail-mono">${formatQtyId(r.total_qty)}</td>
                ${canViewNilai ? `<td class="cell-right detail-mono">${formatCurrencyId(r.total_nilai)}</td>` : ''}
                <td class="cell-center">
                    <span class="trf-status-pill is-${escapeHtml(r.status_tone || 'green')}">
                        <span class="trf-dot" aria-hidden="true"></span>
                        <span>${escapeHtml(r.status_label || '-')}</span>
                    </span>
                </td>
            </tr>
        `).join('');
    } else if (retWrap) {
        retWrap.classList.add('is-hidden');
    }

    // Ringkasan Jurnal
    const jurnalSection = document.getElementById('detailModalJurnalSection');
    const jurnalBody = document.getElementById('detailModalJurnalBody');
    const jurnalDebetHead = document.getElementById('detailJurnalColDebetHead');
    const jurnalKreditHead = document.getElementById('detailJurnalColKreditHead');
    if (jurnalDebetHead) jurnalDebetHead.classList.toggle('is-hidden', !canViewNilai);
    if (jurnalKreditHead) jurnalKreditHead.classList.toggle('is-hidden', !canViewNilai);
    if (jurnals.length > 0 && jurnalSection && jurnalBody) {
        jurnalSection.classList.remove('is-hidden');
        jurnalBody.innerHTML = jurnals.map(j => `
            <tr>
                <td class="detail-mono"><a href="${escapeHtml(j.show_url)}" class="transfer-doc-link">${escapeHtml(j.jurnal_no)}</a></td>
                <td>${escapeHtml(j.tgl_jurnal || '-')}</td>
                <td>${escapeHtml(j.keterangan || '-')}</td>
                ${canViewNilai ? `<td class="cell-right detail-mono">${formatCurrencyId(j.total_debet)}</td>` : ''}
                ${canViewNilai ? `<td class="cell-right detail-mono">${formatCurrencyId(j.total_kredit)}</td>` : ''}
            </tr>
        `).join('');
    } else if (jurnalSection) {
        jurnalSection.classList.add('is-hidden');
    }

    // Tombol Aksi Kontekstual Footer
    const receiveBtn = document.getElementById('detailModalReceiveBtn');
    if (receiveBtn) {
        if (perms.can_receive) {
            const receivePayload = items.map(it => ({
                transfer_dtl_id: it.transfer_dtl_id,
                barang_cd: it.barang_cd,
                barang_nm: it.barang_nm,
                batch_no: it.batch_no,
                grade_cd: it.grade_cd,
                qty_transfer: it.qty_transfer,
                satuan_nm: it.satuan_nm
            }));
            receiveBtn.setAttribute('data-items', JSON.stringify(receivePayload));
            receiveBtn.onclick = function () {
                closeTransferDetailModal();
                openReceiveTransferModal(hdr.transfer_id, hdr.transfer_no, receiveBtn);
            };
            receiveBtn.classList.remove('is-hidden');
        } else {
            receiveBtn.classList.add('is-hidden');
        }
    }

    const returnBtn = document.getElementById('detailModalReturnBtn');
    if (returnBtn) {
        if (perms.can_return && typeof openReturnLoanModal === 'function') {
            returnBtn.onclick = function () {
                closeTransferDetailModal();
                openReturnLoanModal(hdr.transfer_id);
            };
            returnBtn.classList.remove('is-hidden');
        } else {
            returnBtn.classList.add('is-hidden');
        }
    }
}

document.addEventListener('DOMContentLoaded', function () {
    initTransferLiveFilter();

    const detailModal = document.getElementById('modalDetailTransfer');
    if (detailModal) {
        detailModal.addEventListener('click', function (e) {
            if (e.target === detailModal) {
                closeTransferDetailModal();
            }
        });
    }
});

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        closeTransferDetailModal();
        closeVoidTransferModal();
        closeReceiveTransferModal();
        closeAllActionDropdowns();
    }
});
