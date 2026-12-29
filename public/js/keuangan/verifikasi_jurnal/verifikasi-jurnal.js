/**
 * Verifikasi Jurnal Pembelian & Penjualan - ERP PT Mirasa Food Industry
 * Location: public/js/keuangan/verifikasi_jurnal/verifikasi-jurnal.js
 */

let activeDropdownMenu = null;
let currentPreviewFakturId = null;
let currentPreviewPenjualanId = null;

// Floating Searchable COA Portal State
let activeCoaTrigger = null;
let coaFilteredItems = [];
let coaHighlightIdx = -1;

function findCoaForEntry(entry) {
    const coas = (window.vjConfig && window.vjConfig.allCoas) || [];
    if (!entry) return null;
    const entryCoaId = entry.coa_id !== undefined && entry.coa_id !== null && entry.coa_id !== '' ? String(entry.coa_id) : '';
    const entryKode = entry.kode_akun ? String(entry.kode_akun) : '';
    return coas.find(c => (entryCoaId && String(c.coa_id) === entryCoaId) || (entryKode && c.kode_akun === entryKode)) || null;
}

function buildCoaPickerHtml(entry, idx, inputClass) {
    const matched = findCoaForEntry(entry);
    const coaIdVal = matched ? String(matched.coa_id) : '';
    const kodeVal = matched ? escapeHtml(matched.kode_akun) : '';
    const labelText = matched
        ? `${escapeHtml(matched.kode_akun)} - ${escapeHtml(matched.nama_akun)}`
        : 'Pilih Akun COA...';
    const placeholderClass = matched ? '' : 'is-placeholder';

    return `
        <div class="vj-coa-picker-wrap">
            <input type="hidden" class="${inputClass}" value="${escapeHtml(coaIdVal)}" data-kode="${kodeVal}">
            <button type="button"
                    class="vj-coa-picker-trigger"
                    aria-haspopup="listbox"
                    aria-expanded="false"
                    aria-label="Akun COA baris ${idx + 1}"
                    onclick="openCoaPicker(this, event)">
                <span class="vj-coa-picker-label ${placeholderClass}" title="${labelText}">${labelText}</span>
                <svg class="vj-coa-picker-chevron" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
            </button>
        </div>
    `;
}

function ensureCoaPortal() {
    let portal = document.getElementById('vjFloatingCoaDropdown');
    if (portal) return portal;

    portal = document.createElement('div');
    portal.id = 'vjFloatingCoaDropdown';
    portal.className = 'vj-coa-portal vj-hidden';
    portal.setAttribute('role', 'dialog');
    portal.setAttribute('aria-label', 'Pilih Akun COA');
    portal.innerHTML = `
        <div class="vj-coa-portal-search-wrap">
            <svg class="vj-coa-portal-search-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            <input type="text" id="vjCoaPortalSearchInput" class="vj-coa-portal-search" placeholder="Cari kode atau nama akun..." autocomplete="off">
        </div>
        <div id="vjCoaPortalList" class="vj-coa-portal-list" role="listbox"></div>
    `;
    document.body.appendChild(portal);

    const searchInput = portal.querySelector('#vjCoaPortalSearchInput');
    const listEl = portal.querySelector('#vjCoaPortalList');

    searchInput.addEventListener('input', function () {
        renderCoaPortalList(this.value);
    });

    searchInput.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (coaFilteredItems.length > 0) {
                coaHighlightIdx = (coaHighlightIdx + 1) % coaFilteredItems.length;
                updateCoaPortalHighlight();
            }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (coaFilteredItems.length > 0) {
                coaHighlightIdx = coaHighlightIdx <= 0 ? coaFilteredItems.length - 1 : coaHighlightIdx - 1;
                updateCoaPortalHighlight();
            }
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (coaHighlightIdx >= 0 && coaHighlightIdx < coaFilteredItems.length) {
                selectCoaFromPortal(coaFilteredItems[coaHighlightIdx]);
            }
        } else if (e.key === 'Escape') {
            e.preventDefault();
            e.stopPropagation();
            const triggerToFocus = activeCoaTrigger;
            closeCoaPicker();
            if (triggerToFocus) triggerToFocus.focus();
        }
    });

    listEl.addEventListener('click', function (e) {
        const itemBtn = e.target.closest('.vj-coa-portal-item');
        if (!itemBtn) return;
        const idx = parseInt(itemBtn.getAttribute('data-coa-idx'), 10);
        if (!isNaN(idx) && coaFilteredItems[idx]) {
            selectCoaFromPortal(coaFilteredItems[idx]);
        }
    });

    return portal;
}

function getActiveCoaHiddenInput() {
    if (!activeCoaTrigger) return null;
    const wrap = activeCoaTrigger.closest('.vj-coa-picker-wrap');
    return wrap ? wrap.querySelector('input[type="hidden"]') : null;
}

function renderCoaPortalList(query) {
    const portal = ensureCoaPortal();
    const listEl = portal.querySelector('#vjCoaPortalList');
    const coas = (window.vjConfig && window.vjConfig.allCoas) || [];
    const q = (query || '').trim().toLowerCase();

    coaFilteredItems = q
        ? coas.filter(c => {
            const kode = (c.kode_akun || '').toLowerCase();
            const nama = (c.nama_akun || '').toLowerCase();
            const kat = (c.kategori_akun || '').toLowerCase();
            return kode.includes(q) || nama.includes(q) || kat.includes(q);
        })
        : coas.slice();

    if (coaFilteredItems.length === 0) {
        coaHighlightIdx = -1;
        listEl.innerHTML = '<div class="vj-coa-portal-empty">Tidak ada akun COA yang cocok.</div>';
        return;
    }

    const hiddenInput = getActiveCoaHiddenInput();
    const selectedId = hiddenInput ? String(hiddenInput.value) : '';
    let selectedMatchIdx = -1;

    listEl.innerHTML = coaFilteredItems.map((c, idx) => {
        const isSelected = selectedId && String(c.coa_id) === selectedId;
        if (isSelected && selectedMatchIdx === -1) {
            selectedMatchIdx = idx;
        }
        const katHtml = c.kategori_akun
            ? `<span class="vj-coa-portal-cat">${escapeHtml(c.kategori_akun)}</span>`
            : '';
        return `
            <button type="button"
                    class="vj-coa-portal-item ${isSelected ? 'is-selected' : ''}"
                    role="option"
                    aria-selected="${isSelected ? 'true' : 'false'}"
                    data-coa-idx="${idx}">
                <span class="vj-coa-portal-item-main">
                    <span class="vj-coa-portal-code">${escapeHtml(c.kode_akun)}</span>
                    <span class="vj-coa-portal-name">- ${escapeHtml(c.nama_akun)}</span>
                </span>
                ${katHtml}
            </button>
        `;
    }).join('');

    coaHighlightIdx = selectedMatchIdx >= 0 ? selectedMatchIdx : 0;
    updateCoaPortalHighlight();
}

function updateCoaPortalHighlight() {
    const portal = document.getElementById('vjFloatingCoaDropdown');
    if (!portal) return;
    const items = portal.querySelectorAll('.vj-coa-portal-item');
    items.forEach((el, idx) => {
        const active = idx === coaHighlightIdx;
        el.classList.toggle('is-highlighted', active);
        if (active) {
            el.scrollIntoView({ block: 'nearest' });
        }
    });
}

function positionCoaPortal(triggerBtn) {
    const portal = ensureCoaPortal();
    const rect = triggerBtn.getBoundingClientRect();
    const vw = window.innerWidth;
    const vh = window.innerHeight;
    const width = Math.min(Math.max(rect.width, 340), vw - 20);

    portal.style.width = width + 'px';
    portal.style.left = Math.max(10, Math.min(rect.left, vw - width - 10)) + 'px';

    const listEl = portal.querySelector('#vjCoaPortalList');
    const spaceBelow = vh - rect.bottom - 12;
    const spaceAbove = rect.top - 12;
    const desiredHeight = 310;

    if (spaceBelow >= 220 || spaceBelow >= spaceAbove) {
        const maxH = Math.max(140, Math.min(250, spaceBelow - 56));
        listEl.style.maxHeight = maxH + 'px';
        portal.style.top = (rect.bottom + 4) + 'px';
        portal.style.bottom = 'auto';
    } else {
        const maxH = Math.max(140, Math.min(250, spaceAbove - 56));
        listEl.style.maxHeight = maxH + 'px';
        portal.style.top = 'auto';
        portal.style.bottom = (vh - rect.top + 4) + 'px';
    }
}

function selectCoaFromPortal(coa) {
    if (!activeCoaTrigger || !coa) return;
    const hiddenInput = getActiveCoaHiddenInput();
    if (hiddenInput) {
        hiddenInput.value = String(coa.coa_id);
        hiddenInput.setAttribute('data-kode', coa.kode_akun || '');
    }
    const labelEl = activeCoaTrigger.querySelector('.vj-coa-picker-label');
    if (labelEl) {
        const text = `${coa.kode_akun} - ${coa.nama_akun}`;
        labelEl.textContent = text;
        labelEl.title = text;
        labelEl.classList.remove('is-placeholder');
    }
    const triggerToFocus = activeCoaTrigger;
    closeCoaPicker();
    if (triggerToFocus) triggerToFocus.focus();
}

window.openCoaPicker = function (triggerBtn, event) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }

    if (activeCoaTrigger === triggerBtn) {
        closeCoaPicker();
        return;
    }

    closeCoaPicker();
    activeCoaTrigger = triggerBtn;
    triggerBtn.setAttribute('aria-expanded', 'true');

    const portal = ensureCoaPortal();
    const searchInput = portal.querySelector('#vjCoaPortalSearchInput');
    searchInput.value = '';
    renderCoaPortalList('');

    portal.classList.remove('vj-hidden');
    positionCoaPortal(triggerBtn);
    searchInput.focus();
};

window.closeCoaPicker = function () {
    const portal = document.getElementById('vjFloatingCoaDropdown');
    if (portal) {
        portal.classList.add('vj-hidden');
    }
    if (activeCoaTrigger) {
        activeCoaTrigger.setAttribute('aria-expanded', 'false');
        activeCoaTrigger = null;
    }
    coaFilteredItems = [];
    coaHighlightIdx = -1;
};

// Smart Action Dropdown (AGENTS.md Section 2)
window.toggleSmartActionDropdown = function (button, event, menuId) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }

    const menu = document.getElementById(menuId);
    if (!menu) return;

    if (activeDropdownMenu && activeDropdownMenu === menu) {
        closeAllActionDropdowns();
        return;
    }

    closeAllActionDropdowns();

    const rect = button.getBoundingClientRect();
    menu.style.display = 'block';
    menu.style.position = 'fixed';

    const menuWidth = menu.offsetWidth || 195;
    const menuHeight = menu.offsetHeight || 120;
    const windowHeight = window.innerHeight;
    const windowWidth = window.innerWidth;

    let top = rect.bottom + 4;
    let left = rect.right - menuWidth;

    if (top + menuHeight > windowHeight - 10) {
        top = Math.max(10, rect.top - menuHeight - 4);
    }

    if (left < 10) {
        left = 10;
    } else if (left + menuWidth > windowWidth - 10) {
        left = windowWidth - menuWidth - 10;
    }

    menu.style.top = top + 'px';
    menu.style.left = left + 'px';

    activeDropdownMenu = menu;
};

window.closeAllActionDropdowns = function () {
    if (activeDropdownMenu) {
        activeDropdownMenu.style.display = 'none';
        activeDropdownMenu = null;
    }
};

document.addEventListener('click', function (e) {
    if (activeDropdownMenu && !activeDropdownMenu.contains(e.target) && !e.target.closest('.btn-action-trigger')) {
        closeAllActionDropdowns();
    }
    const coaPortal = document.getElementById('vjFloatingCoaDropdown');
    if (coaPortal && !coaPortal.classList.contains('vj-hidden')) {
        if (!coaPortal.contains(e.target) && !e.target.closest('.vj-coa-picker-trigger')) {
            closeCoaPicker();
        }
    }
});

window.addEventListener('scroll', function (e) {
    if (activeDropdownMenu) {
        closeAllActionDropdowns();
    }
    const coaPortal = document.getElementById('vjFloatingCoaDropdown');
    if (coaPortal && !coaPortal.classList.contains('vj-hidden')) {
        if (e.target && coaPortal.contains(e.target)) {
            return;
        }
        closeCoaPicker();
    }
}, true);

// Pagination helpers
function getVjPageParamName() {
    if (window.vjConfig && window.vjConfig.activeTab === 'penjualan') {
        return 'page_penjualan';
    }
    return 'page_faktur';
}

window.changeVjPerPage = function (size) {
    const pageParam = getVjPageParamName();
    const url = new URL(window.location.href);
    url.searchParams.set('per_page', size);
    url.searchParams.set(pageParam, 1);

    const perPageInput = document.querySelector('#vjFilterForm input[name="per_page"]');
    if (perPageInput) perPageInput.value = size;

    if (typeof window.vjFetchTable === 'function') {
        window.vjFetchTable(url.toString());
    } else {
        window.location.href = url.toString();
    }
};

window.jumpToVjPage = function (val, maxPage) {
    let page = parseInt(val, 10);
    if (isNaN(page) || page < 1) page = 1;
    if (maxPage && page > maxPage) page = maxPage;

    const pageParam = getVjPageParamName();
    const url = new URL(window.location.href);
    const curPage = parseInt(url.searchParams.get(pageParam) || '1', 10);
    if (page === curPage) return;

    url.searchParams.set(pageParam, page);
    if (typeof window.vjFetchTable === 'function') {
        window.vjFetchTable(url.toString());
    } else {
        window.location.href = url.toString();
    }
};

// Utilities
function formatRupiah(amount) {
    const num = Math.round(Number(amount) || 0);
    return num.toLocaleString('id-ID');
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function formatDateShort(isoDate) {
    if (!isoDate) return '-';
    const parts = String(isoDate).split('-');
    if (parts.length !== 3) return isoDate;
    return `${parts[2]}/${parts[1]}/${parts[0]}`;
}

function showEnterpriseAlert(title, message, isSuccess = false) {
    const container = document.getElementById('vjToastContainer');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = isSuccess ? 'vj-toast vj-toast-success' : 'vj-toast';
    toast.innerHTML = `
        <div class="vj-toast-title">${escapeHtml(title)}</div>
        <div class="vj-toast-msg">${escapeHtml(message)}</div>
    `;
    container.appendChild(toast);

    setTimeout(() => {
        toast.remove();
    }, 5000);
}

// Faktur Pembelian: preview jurnal & posting tunggal
window.openFakturPreviewModal = async function (hutangId) {
    closeAllActionDropdowns();
    const modal = document.getElementById('modalPreviewFaktur');
    const loadingEl = document.getElementById('previewFakturLoading');
    const errorEl = document.getElementById('previewFakturError');
    const contentEl = document.getElementById('previewFakturContent');
    const btnSubmit = document.getElementById('btnSubmitFakturVerify');

    if (!modal) return;
    currentPreviewFakturId = hutangId;

    modal.classList.add('show');
    if (loadingEl) loadingEl.classList.remove('vj-hidden');
    if (errorEl) {
        errorEl.classList.add('vj-hidden');
        errorEl.textContent = '';
    }
    if (contentEl) contentEl.classList.add('vj-hidden');
    if (btnSubmit) {
        btnSubmit.disabled = true;
        btnSubmit.textContent = 'Konfirmasi & Posting Jurnal';
    }

    try {
        const res = await fetch(`${window.vjConfig.fakturPreviewBaseUrl}/${hutangId}/preview`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        const json = await res.json();

        if (!res.ok || !json.success || !json.data) {
            throw new Error(json.message || 'Gagal memuat pratinjau jurnal faktur.');
        }

        const d = json.data;
        const docLabel = d.tipe_hutang === 'GAS_UTILITAS'
            ? `Tagihan Gas (${d.lokasi_pabrik || 'MFI'}) ${d.hutang_no}`
            : `Faktur ${d.hutang_no}`;
        document.getElementById('previewFakturSubtitle').textContent = `${docLabel} - ${d.supplier_nm}`;
        document.getElementById('pf_hutang_no').textContent = d.hutang_no || '-';
        document.getElementById('pf_supplier_nm').textContent = d.supplier_nm || '-';
        document.getElementById('pf_po_no').textContent = d.po_no || '-';
        document.getElementById('pf_grn_nos').textContent = (d.grn_nos && d.grn_nos.length > 0) ? d.grn_nos.join(', ') : '-';
        document.getElementById('pf_surat_jalan').textContent = d.no_surat_jalan_supplier || '-';
        document.getElementById('pf_faktur_supplier').textContent = d.no_faktur_supplier || '-';
        document.getElementById('pf_faktur_pajak').textContent = d.no_faktur_pajak || '-';
        document.getElementById('pf_tgl_tagihan').textContent = formatDateShort(d.tgl_tagihan);
        document.getElementById('pf_tgl_jatuh_tempo').textContent = formatDateShort(d.tgl_jatuh_tempo);
        document.getElementById('pf_tgl_jurnal').value = d.tgl_tagihan || '';

        const dppNet = Math.max(0, (d.total_bruto || 0) - (d.total_diskon || 0) - (d.total_potongan_item || 0));
        const dpRetur = (d.uang_muka_nominal || 0) + (d.total_potongan_retur || 0);
        document.getElementById('pf_comp_dpp').textContent = `Rp ${formatRupiah(dppNet)}`;
        document.getElementById('pf_comp_ppn').textContent = `Rp ${formatRupiah(d.total_ppn || 0)}`;
        document.getElementById('pf_comp_pph').textContent = `Rp ${formatRupiah(d.total_pph || 0)}`;
        document.getElementById('pf_comp_ongkir').textContent = `Rp ${formatRupiah(d.biaya_ongkir || 0)}`;
        document.getElementById('pf_comp_dp_retur').textContent = `Rp ${formatRupiah(dpRetur)}`;
        document.getElementById('pf_total_tagihan').textContent = `Rp ${formatRupiah(d.total_tagihan || 0)}`;

        const lampiranLink = document.getElementById('pf_lampiran_link');
        const lampiranEmpty = document.getElementById('pf_lampiran_empty');
        if (lampiranLink && lampiranEmpty) {
            if (d.lampiran_url) {
                lampiranLink.href = d.lampiran_url;
                lampiranLink.classList.remove('vj-hidden');
                lampiranEmpty.classList.add('vj-hidden');
            } else {
                lampiranLink.href = '#';
                lampiranLink.classList.add('vj-hidden');
                lampiranEmpty.classList.remove('vj-hidden');
            }
        }

        const btnEditDraft = document.getElementById('btnEditFakturDraft');
        if (btnEditDraft) {
            if (d.edit_url) {
                btnEditDraft.href = d.edit_url;
                btnEditDraft.classList.remove('vj-hidden');
            } else {
                btnEditDraft.href = '#';
                btnEditDraft.classList.add('vj-hidden');
            }
        }

        const entries = d.entries || [];
        const items = d.items || [];
        renderFakturPreviewLines(entries);
        renderFakturPreviewItems(items);

        const countJurnalEl = document.getElementById('pf_count_jurnal');
        const countItemsEl = document.getElementById('pf_count_items');
        if (countJurnalEl) countJurnalEl.textContent = entries.length;
        if (countItemsEl) countItemsEl.textContent = items.length;
        switchFakturPreviewTab('jurnal');

        if (loadingEl) loadingEl.classList.add('vj-hidden');
        if (contentEl) contentEl.classList.remove('vj-hidden');
    } catch (err) {
        if (loadingEl) loadingEl.classList.add('vj-hidden');
        if (errorEl) {
            errorEl.textContent = err.message || 'Terjadi kesalahan saat memuat pratinjau jurnal.';
            errorEl.classList.remove('vj-hidden');
        }
    }
};

function buildFakturPreviewRowHtml(entry, idx) {
    return `
        <tr class="pf-line-row" data-idx="${idx}">
            <td>
                ${buildCoaPickerHtml(entry, idx, 'pf-coa-select')}
            </td>
            <td>
                <input type="text" class="vj-preview-input pf-ket-input" aria-label="Keterangan baris ${idx + 1}" value="${escapeHtml(entry.keterangan || '')}" title="${escapeHtml(entry.keterangan || '')}" oninput="this.title = this.value">
            </td>
            <td>
                <input type="number" step="1" min="0" class="vj-preview-input vj-preview-num pf-debet-input" aria-label="Nominal Debet baris ${idx + 1}" value="${Math.round(entry.debet || 0)}" oninput="recalculateFakturPreviewTotals()">
            </td>
            <td>
                <input type="number" step="1" min="0" class="vj-preview-input vj-preview-num pf-kredit-input" aria-label="Nominal Kredit baris ${idx + 1}" value="${Math.round(entry.kredit || 0)}" oninput="recalculateFakturPreviewTotals()">
            </td>
            <td class="text-center">
                <button type="button" class="vj-btn-remove-line" onclick="removeFakturPreviewLine(this)" title="Hapus baris" aria-label="Hapus baris">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </button>
            </td>
        </tr>
    `;
}

window.switchFakturPreviewTab = function (tabName) {
    const tabJurnal = document.getElementById('pf_tab_jurnal');
    const tabItems = document.getElementById('pf_tab_items');
    const panelJurnal = document.getElementById('pf_panel_jurnal');
    const panelItems = document.getElementById('pf_panel_items');
    if (!tabJurnal || !tabItems || !panelJurnal || !panelItems) return;

    const isItems = tabName === 'items';
    tabJurnal.classList.toggle('active', !isItems);
    tabItems.classList.toggle('active', isItems);
    tabJurnal.setAttribute('aria-selected', isItems ? 'false' : 'true');
    tabItems.setAttribute('aria-selected', isItems ? 'true' : 'false');
    panelJurnal.classList.toggle('vj-hidden', isItems);
    panelItems.classList.toggle('vj-hidden', !isItems);
};

function renderFakturPreviewItems(items) {
    const tbody = document.getElementById('pf_items_tbody');
    if (!tbody) return;

    if (!items || items.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center vj-empty-cell">Tidak ada rincian barang pada faktur ini.</td></tr>';
        return;
    }

    tbody.innerHTML = items.map((it, idx) => `
        <tr>
            <td class="text-center">${idx + 1}</td>
            <td class="font-mono">${escapeHtml(it.barang_cd || '-')}</td>
            <td>${escapeHtml(it.barang_nm || '-')}</td>
            <td class="font-mono">${escapeHtml(it.terima_no || '-')}</td>
            <td class="text-center">${it.qty ?? 0} ${escapeHtml(it.satuan_nm || '')}</td>
            <td class="text-right font-mono">Rp ${formatRupiah(it.harga_satuan || 0)}</td>
            <td class="text-right font-mono">Rp ${formatRupiah(it.total_netto || it.subtotal || 0)}</td>
        </tr>
    `).join('');
}

function updateFakturRemoveButtonsState() {
    const rows = document.querySelectorAll('#pf_lines_tbody .pf-line-row');
    const canDelete = rows.length > 2;
    rows.forEach(row => {
        const btn = row.querySelector('.vj-btn-remove-line');
        if (btn) {
            btn.disabled = !canDelete;
        }
    });
    const countJurnalEl = document.getElementById('pf_count_jurnal');
    if (countJurnalEl) countJurnalEl.textContent = rows.length;
}

function renderFakturPreviewLines(entries) {
    const tbody = document.getElementById('pf_lines_tbody');
    if (!tbody) return;

    tbody.innerHTML = entries.map((entry, idx) => buildFakturPreviewRowHtml(entry, idx)).join('');
    updateFakturRemoveButtonsState();
    recalculateFakturPreviewTotals();
}

window.addFakturPreviewLine = function () {
    const tbody = document.getElementById('pf_lines_tbody');
    if (!tbody) return;

    const idx = tbody.querySelectorAll('.pf-line-row').length;
    const html = buildFakturPreviewRowHtml({ coa_id: '', kode_akun: '', keterangan: '', debet: 0, kredit: 0 }, idx);
    tbody.insertAdjacentHTML('beforeend', html);

    updateFakturRemoveButtonsState();
    recalculateFakturPreviewTotals();
};

window.removeFakturPreviewLine = function (btn) {
    const rows = document.querySelectorAll('#pf_lines_tbody .pf-line-row');
    if (rows.length <= 2) return;

    const row = btn.closest('.pf-line-row');
    if (row) {
        row.remove();
        updateFakturRemoveButtonsState();
        recalculateFakturPreviewTotals();
    }
};

window.recalculateFakturPreviewTotals = function () {
    let totalDebet = 0;
    let totalKredit = 0;

    document.querySelectorAll('#pf_lines_tbody .pf-line-row').forEach(row => {
        totalDebet += parseFloat(row.querySelector('.pf-debet-input')?.value || 0);
        totalKredit += parseFloat(row.querySelector('.pf-kredit-input')?.value || 0);
    });

    const elDebet = document.getElementById('pf_total_debet');
    const elKredit = document.getElementById('pf_total_kredit');
    const elStatus = document.getElementById('pf_balance_status');
    const btnSubmit = document.getElementById('btnSubmitFakturVerify');

    if (elDebet) elDebet.textContent = `Rp ${formatRupiah(totalDebet)}`;
    if (elKredit) elKredit.textContent = `Rp ${formatRupiah(totalKredit)}`;

    const diff = Math.abs(totalDebet - totalKredit);
    const isBalanced = diff < 1 && totalDebet > 0;

    if (elStatus) {
        const textSpan = elStatus.querySelector('.vj-balance-text');
        if (isBalanced) {
            elStatus.classList.remove('unbalanced');
            if (textSpan) textSpan.textContent = 'SEIMBANG (Rp 0)';
        } else {
            elStatus.classList.add('unbalanced');
            if (textSpan) textSpan.textContent = `TIDAK SEIMBANG (Selisih Rp ${formatRupiah(diff)})`;
        }
    }

    if (btnSubmit) {
        btnSubmit.disabled = !isBalanced;
    }
};

window.closeFakturPreviewModal = function () {
    closeCoaPicker();
    const modal = document.getElementById('modalPreviewFaktur');
    if (modal) modal.classList.remove('show');
    currentPreviewFakturId = null;
};

window.submitFakturVerification = async function () {
    if (!currentPreviewFakturId) return;

    const btn = document.getElementById('btnSubmitFakturVerify');
    const tglJurnal = document.getElementById('pf_tgl_jurnal')?.value || null;
    const lines = [];

    document.querySelectorAll('#pf_lines_tbody .pf-line-row').forEach(row => {
        const coaInput = row.querySelector('.pf-coa-select');
        const parsedCoaId = coaInput && coaInput.value ? parseInt(coaInput.value, 10) : null;
        lines.push({
            coa_id: Number.isNaN(parsedCoaId) ? null : parsedCoaId,
            kode_akun: coaInput ? (coaInput.getAttribute('data-kode') || null) : null,
            keterangan: row.querySelector('.pf-ket-input')?.value || '',
            debet: parseFloat(row.querySelector('.pf-debet-input')?.value || 0),
            kredit: parseFloat(row.querySelector('.pf-kredit-input')?.value || 0),
        });
    });

    if (btn) {
        btn.disabled = true;
        btn.textContent = 'Memposting...';
    }

    try {
        const res = await fetch(`${window.vjConfig.fakturVerifyBaseUrl}/${currentPreviewFakturId}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': window.vjConfig.csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                tgl_jurnal: tglJurnal,
                lines: lines
            })
        });

        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.message || 'Gagal memverifikasi faktur pembelian.');
        }

        closeFakturPreviewModal();
        showEnterpriseAlert('Berhasil Diposting', data.message || 'Faktur berhasil diverifikasi.', true);
        window.location.reload();
    } catch (err) {
        showEnterpriseAlert('Gagal Verifikasi Faktur', err.message);
        if (btn) {
            btn.disabled = false;
            btn.textContent = 'Konfirmasi & Posting Jurnal';
        }
    }
};

// Faktur Pembelian: pemilihan & posting masal
window.onRowCheckboxChangeFaktur = function () {
    document.querySelectorAll('.vj-row-check-faktur').forEach(chk => {
        const row = chk.closest('tr');
        if (row) row.classList.toggle('row-selected', chk.checked);
    });
    updateBatchToolbarStateFaktur();
};

window.toggleSelectAllFaktur = function (masterCheckbox) {
    const isChecked = masterCheckbox.checked;
    document.querySelectorAll('.vj-row-check-faktur').forEach(chk => {
        chk.checked = isChecked;
        const row = chk.closest('tr');
        if (row) row.classList.toggle('row-selected', isChecked);
    });
    updateBatchToolbarStateFaktur();
};

function updateBatchToolbarStateFaktur() {
    const checkboxes = document.querySelectorAll('.vj-row-check-faktur');
    const checked = Array.from(checkboxes).filter(c => c.checked);
    let totalNominal = 0;

    checked.forEach(c => {
        const row = c.closest('tr');
        totalNominal += parseFloat(row?.getAttribute('data-nominal') || 0);
    });

    const badgeCount = document.getElementById('selectedCountBadgeFaktur');
    const badgeTotal = document.getElementById('selectedTotalBadgeFaktur');
    const btnBatch = document.getElementById('btnBatchVerifyFaktur');
    const masterCheck = document.getElementById('checkAllFaktur');

    if (badgeCount) {
        badgeCount.textContent = `${checked.length} Faktur Terpilih`;
        badgeCount.classList.toggle('active', checked.length > 0);
    }
    if (badgeTotal) {
        badgeTotal.textContent = `(Rp ${formatRupiah(totalNominal)})`;
        badgeTotal.classList.toggle('vj-hidden', checked.length === 0);
    }
    if (btnBatch) btnBatch.disabled = checked.length === 0;
    if (masterCheck) {
        masterCheck.checked = checkboxes.length > 0 && checked.length === checkboxes.length;
    }
}

window.openBatchConfirmModalFaktur = function () {
    const checked = Array.from(document.querySelectorAll('.vj-row-check-faktur:checked'));
    if (checked.length === 0) {
        showEnterpriseAlert('Peringatan', 'Pilih minimal satu Faktur Pembelian untuk diverifikasi.');
        return;
    }

    let totalNominal = 0;
    checked.forEach(c => {
        const row = c.closest('tr');
        totalNominal += parseFloat(row?.getAttribute('data-nominal') || 0);
    });

    document.getElementById('batchFakturCountText').textContent = checked.length;
    document.getElementById('batchFakturTotalText').textContent = `Rp ${formatRupiah(totalNominal)}`;

    const btn = document.getElementById('btnSubmitBatchFaktur');
    if (btn) {
        btn.disabled = false;
        btn.textContent = 'Posting Semua Terpilih';
    }

    const modal = document.getElementById('modalConfirmBatchFaktur');
    if (modal) modal.classList.add('show');
};

window.closeBatchConfirmModalFaktur = function () {
    const modal = document.getElementById('modalConfirmBatchFaktur');
    if (modal) modal.classList.remove('show');
};

window.submitBatchVerificationFaktur = async function () {
    const checked = Array.from(document.querySelectorAll('.vj-row-check-faktur:checked'));
    const fakturIds = checked.map(c => parseInt(c.value, 10));
    const tglJurnal = document.getElementById('batchFakturTglJurnal')?.value || null;
    const btn = document.getElementById('btnSubmitBatchFaktur');

    if (fakturIds.length === 0) return;

    if (btn) {
        btn.disabled = true;
        btn.textContent = 'Memproses...';
    }

    try {
        const res = await fetch(window.vjConfig.batchFakturUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': window.vjConfig.csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                faktur_ids: fakturIds,
                tgl_jurnal: tglJurnal
            })
        });

        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.message || 'Gagal memproses verifikasi masal Faktur Pembelian.');
        }

        closeBatchConfirmModalFaktur();
        showEnterpriseAlert('Berhasil Diposting', data.message || 'Faktur terpilih berhasil diverifikasi.', true);
        window.location.reload();
    } catch (err) {
        showEnterpriseAlert('Gagal Verifikasi Masal Faktur', err.message);
        if (btn) {
            btn.disabled = false;
            btn.textContent = 'Posting Semua Terpilih';
        }
    }
};

// Keyboard Escape & backdrop click handlers
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        const coaPortal = document.getElementById('vjFloatingCoaDropdown');
        if (coaPortal && !coaPortal.classList.contains('vj-hidden')) {
            const triggerToFocus = activeCoaTrigger;
            closeCoaPicker();
            if (triggerToFocus) triggerToFocus.focus();
            return;
        }
        closeAllActionDropdowns();
        closeFakturPreviewModal();
        closeBatchConfirmModalFaktur();
        closePenjualanPreviewModal();
        closeBatchConfirmModalPenjualan();
    }
});

// Faktur Penjualan: preview jurnal & posting tunggal
window.openPenjualanPreviewModal = async function (fakturId) {
    closeAllActionDropdowns();
    const modal = document.getElementById('modalPreviewPenjualan');
    const loadingEl = document.getElementById('previewPenjualanLoading');
    const errorEl = document.getElementById('previewPenjualanError');
    const contentEl = document.getElementById('previewPenjualanContent');
    const btnSubmit = document.getElementById('btnSubmitPenjualanVerify');

    if (!modal) return;
    currentPreviewPenjualanId = fakturId;

    modal.classList.add('show');
    if (loadingEl) loadingEl.classList.remove('vj-hidden');
    if (errorEl) {
        errorEl.classList.add('vj-hidden');
        errorEl.textContent = '';
    }
    if (contentEl) contentEl.classList.add('vj-hidden');
    if (btnSubmit) {
        btnSubmit.disabled = true;
        btnSubmit.textContent = 'Konfirmasi & Posting Jurnal';
    }

    try {
        const res = await fetch(`${window.vjConfig.penjualanPreviewBaseUrl}/${fakturId}/preview`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        const json = await res.json();

        if (!res.ok || !json.success || !json.data) {
            throw new Error(json.message || 'Gagal memuat pratinjau jurnal faktur penjualan.');
        }

        const d = json.data;
        document.getElementById('previewPenjualanSubtitle').textContent = `Faktur ${d.faktur_no} - ${d.customer_nm}`;
        document.getElementById('pp_faktur_no').textContent = d.faktur_no || '-';
        document.getElementById('pp_customer_nm').textContent = d.customer_nm || '-';
        document.getElementById('pp_so_no').textContent = d.so_no || '-';
        document.getElementById('pp_customer_po_no').textContent = d.customer_po_no || '-';
        document.getElementById('pp_pengeluaran_no').textContent = d.pengeluaran_no || '-';
        document.getElementById('pp_faktur_tgl').textContent = formatDateShort(d.faktur_tgl);
        document.getElementById('pp_tgl_jatuh_tempo').textContent = formatDateShort(d.tgl_jatuh_tempo);
        document.getElementById('pp_tgl_jurnal').value = d.faktur_tgl || '';

        const totalDiskon = (d.total_diskon || 0) + (d.total_potongan || 0);
        document.getElementById('pp_comp_bruto').textContent = `Rp ${formatRupiah(d.subtotal_bruto || 0)}`;
        document.getElementById('pp_comp_diskon').textContent = `Rp ${formatRupiah(totalDiskon)}`;
        document.getElementById('pp_comp_dpp').textContent = `Rp ${formatRupiah(d.dpp_nominal || 0)}`;
        document.getElementById('pp_comp_ppn').textContent = `Rp ${formatRupiah(d.ppn_nominal || 0)}`;
        document.getElementById('pp_comp_hpp').textContent = `Rp ${formatRupiah(d.hpp_fg || 0)}`;
        document.getElementById('pp_total_tagihan').textContent = `Rp ${formatRupiah(d.total_tagihan || 0)}`;

        const btnDetail = document.getElementById('btnDetailPenjualanFaktur');
        if (btnDetail) {
            if (d.detail_url) {
                btnDetail.href = d.detail_url;
                btnDetail.classList.remove('vj-hidden');
            } else {
                btnDetail.href = '#';
                btnDetail.classList.add('vj-hidden');
            }
        }

        const entries = d.entries || [];
        const items = d.items || [];
        renderPenjualanPreviewLines(entries);
        renderPenjualanPreviewItems(items);

        const countJurnalEl = document.getElementById('pp_count_jurnal');
        const countItemsEl = document.getElementById('pp_count_items');
        if (countJurnalEl) countJurnalEl.textContent = entries.length;
        if (countItemsEl) countItemsEl.textContent = items.length;
        switchPenjualanPreviewTab('jurnal');

        if (loadingEl) loadingEl.classList.add('vj-hidden');
        if (contentEl) contentEl.classList.remove('vj-hidden');
    } catch (err) {
        if (loadingEl) loadingEl.classList.add('vj-hidden');
        if (errorEl) {
            errorEl.textContent = err.message || 'Terjadi kesalahan saat memuat pratinjau jurnal.';
            errorEl.classList.remove('vj-hidden');
        }
    }
};

function buildPenjualanPreviewRowHtml(entry, idx) {
    return `
        <tr class="pp-line-row" data-idx="${idx}">
            <td>
                ${buildCoaPickerHtml(entry, idx, 'pp-coa-select')}
            </td>
            <td>
                <input type="text" class="vj-preview-input pp-ket-input" aria-label="Keterangan baris ${idx + 1}" value="${escapeHtml(entry.keterangan || '')}" title="${escapeHtml(entry.keterangan || '')}" oninput="this.title = this.value">
            </td>
            <td>
                <input type="number" step="1" min="0" class="vj-preview-input vj-preview-num pp-debet-input" aria-label="Nominal Debet baris ${idx + 1}" value="${Math.round(entry.debet || 0)}" oninput="recalculatePenjualanPreviewTotals()">
            </td>
            <td>
                <input type="number" step="1" min="0" class="vj-preview-input vj-preview-num pp-kredit-input" aria-label="Nominal Kredit baris ${idx + 1}" value="${Math.round(entry.kredit || 0)}" oninput="recalculatePenjualanPreviewTotals()">
            </td>
            <td class="text-center">
                <button type="button" class="vj-btn-remove-line" onclick="removePenjualanPreviewLine(this)" title="Hapus baris" aria-label="Hapus baris">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </button>
            </td>
        </tr>
    `;
}

window.switchPenjualanPreviewTab = function (tabName) {
    const tabJurnal = document.getElementById('pp_tab_jurnal');
    const tabItems = document.getElementById('pp_tab_items');
    const panelJurnal = document.getElementById('pp_panel_jurnal');
    const panelItems = document.getElementById('pp_panel_items');
    if (!tabJurnal || !tabItems || !panelJurnal || !panelItems) return;

    const isItems = tabName === 'items';
    tabJurnal.classList.toggle('active', !isItems);
    tabItems.classList.toggle('active', isItems);
    tabJurnal.setAttribute('aria-selected', isItems ? 'false' : 'true');
    tabItems.setAttribute('aria-selected', isItems ? 'true' : 'false');
    panelJurnal.classList.toggle('vj-hidden', isItems);
    panelItems.classList.toggle('vj-hidden', !isItems);
};

function renderPenjualanPreviewItems(items) {
    const tbody = document.getElementById('pp_items_tbody');
    if (!tbody) return;

    if (!items || items.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center vj-empty-cell">Tidak ada rincian barang pada faktur ini.</td></tr>';
        return;
    }

    tbody.innerHTML = items.map((it, idx) => `
        <tr>
            <td class="text-center">${idx + 1}</td>
            <td class="font-mono">${escapeHtml(it.barang_cd || '-')}</td>
            <td>${escapeHtml(it.barang_nm || '-')}</td>
            <td class="text-center">${it.qty ?? 0} ${escapeHtml(it.satuan_nm || '')}</td>
            <td class="text-right font-mono">Rp ${formatRupiah(it.harga_satuan || 0)}</td>
            <td class="text-right font-mono">Rp ${formatRupiah(it.diskon_nominal || 0)}</td>
            <td class="text-right font-mono">Rp ${formatRupiah(it.subtotal_netto || 0)}</td>
        </tr>
    `).join('');
}

function updatePenjualanRemoveButtonsState() {
    const rows = document.querySelectorAll('#pp_lines_tbody .pp-line-row');
    const canDelete = rows.length > 2;
    rows.forEach(row => {
        const btn = row.querySelector('.vj-btn-remove-line');
        if (btn) {
            btn.disabled = !canDelete;
        }
    });
    const countJurnalEl = document.getElementById('pp_count_jurnal');
    if (countJurnalEl) countJurnalEl.textContent = rows.length;
}

function renderPenjualanPreviewLines(entries) {
    const tbody = document.getElementById('pp_lines_tbody');
    if (!tbody) return;

    tbody.innerHTML = entries.map((entry, idx) => buildPenjualanPreviewRowHtml(entry, idx)).join('');
    updatePenjualanRemoveButtonsState();
    recalculatePenjualanPreviewTotals();
}

window.addPenjualanPreviewLine = function () {
    const tbody = document.getElementById('pp_lines_tbody');
    if (!tbody) return;

    const idx = tbody.querySelectorAll('.pp-line-row').length;
    const html = buildPenjualanPreviewRowHtml({ coa_id: '', kode_akun: '', keterangan: '', debet: 0, kredit: 0 }, idx);
    tbody.insertAdjacentHTML('beforeend', html);

    updatePenjualanRemoveButtonsState();
    recalculatePenjualanPreviewTotals();
};

window.removePenjualanPreviewLine = function (btn) {
    const rows = document.querySelectorAll('#pp_lines_tbody .pp-line-row');
    if (rows.length <= 2) return;

    const row = btn.closest('.pp-line-row');
    if (row) {
        row.remove();
        updatePenjualanRemoveButtonsState();
        recalculatePenjualanPreviewTotals();
    }
};

window.recalculatePenjualanPreviewTotals = function () {
    let totalDebet = 0;
    let totalKredit = 0;

    document.querySelectorAll('#pp_lines_tbody .pp-line-row').forEach(row => {
        totalDebet += parseFloat(row.querySelector('.pp-debet-input')?.value || 0);
        totalKredit += parseFloat(row.querySelector('.pp-kredit-input')?.value || 0);
    });

    const elDebet = document.getElementById('pp_total_debet');
    const elKredit = document.getElementById('pp_total_kredit');
    const elStatus = document.getElementById('pp_balance_status');
    const btnSubmit = document.getElementById('btnSubmitPenjualanVerify');

    if (elDebet) elDebet.textContent = `Rp ${formatRupiah(totalDebet)}`;
    if (elKredit) elKredit.textContent = `Rp ${formatRupiah(totalKredit)}`;

    const diff = Math.abs(totalDebet - totalKredit);
    const isBalanced = diff < 1 && totalDebet > 0;

    if (elStatus) {
        const textSpan = elStatus.querySelector('.vj-balance-text');
        if (isBalanced) {
            elStatus.classList.remove('unbalanced');
            if (textSpan) textSpan.textContent = 'SEIMBANG (Rp 0)';
        } else {
            elStatus.classList.add('unbalanced');
            if (textSpan) textSpan.textContent = `TIDAK SEIMBANG (Selisih Rp ${formatRupiah(diff)})`;
        }
    }

    if (btnSubmit) {
        btnSubmit.disabled = !isBalanced;
    }
};

window.closePenjualanPreviewModal = function () {
    closeCoaPicker();
    const modal = document.getElementById('modalPreviewPenjualan');
    if (modal) modal.classList.remove('show');
    currentPreviewPenjualanId = null;
};

window.submitPenjualanVerification = async function () {
    if (!currentPreviewPenjualanId) return;

    const btn = document.getElementById('btnSubmitPenjualanVerify');
    const tglJurnal = document.getElementById('pp_tgl_jurnal')?.value || null;
    const lines = [];

    document.querySelectorAll('#pp_lines_tbody .pp-line-row').forEach(row => {
        const coaInput = row.querySelector('.pp-coa-select');
        const parsedCoaId = coaInput && coaInput.value ? parseInt(coaInput.value, 10) : null;
        lines.push({
            coa_id: Number.isNaN(parsedCoaId) ? null : parsedCoaId,
            kode_akun: coaInput ? (coaInput.getAttribute('data-kode') || null) : null,
            keterangan: row.querySelector('.pp-ket-input')?.value || '',
            debet: parseFloat(row.querySelector('.pp-debet-input')?.value || 0),
            kredit: parseFloat(row.querySelector('.pp-kredit-input')?.value || 0),
        });
    });

    if (btn) {
        btn.disabled = true;
        btn.textContent = 'Memposting...';
    }

    try {
        const res = await fetch(`${window.vjConfig.penjualanVerifyBaseUrl}/${currentPreviewPenjualanId}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': window.vjConfig.csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                tgl_jurnal: tglJurnal,
                lines: lines
            })
        });

        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.message || 'Gagal memverifikasi faktur penjualan.');
        }

        closePenjualanPreviewModal();
        showEnterpriseAlert('Berhasil Diposting', data.message || 'Faktur penjualan berhasil diverifikasi.', true);
        window.location.reload();
    } catch (err) {
        showEnterpriseAlert('Gagal Verifikasi Faktur Penjualan', err.message);
        if (btn) {
            btn.disabled = false;
            btn.textContent = 'Konfirmasi & Posting Jurnal';
        }
    }
};

// Faktur Penjualan: pemilihan & posting masal
window.onRowCheckboxChangePenjualan = function () {
    document.querySelectorAll('.vj-row-check-penjualan').forEach(chk => {
        const row = chk.closest('tr');
        if (row) row.classList.toggle('row-selected', chk.checked);
    });
    updateBatchToolbarStatePenjualan();
};

window.toggleSelectAllPenjualan = function (masterCheckbox) {
    const isChecked = masterCheckbox.checked;
    document.querySelectorAll('.vj-row-check-penjualan').forEach(chk => {
        chk.checked = isChecked;
        const row = chk.closest('tr');
        if (row) row.classList.toggle('row-selected', isChecked);
    });
    updateBatchToolbarStatePenjualan();
};

function updateBatchToolbarStatePenjualan() {
    const checkboxes = document.querySelectorAll('.vj-row-check-penjualan');
    const checked = Array.from(checkboxes).filter(c => c.checked);
    let totalNominal = 0;

    checked.forEach(c => {
        const row = c.closest('tr');
        totalNominal += parseFloat(row?.getAttribute('data-nominal') || 0);
    });

    const badgeCount = document.getElementById('selectedCountBadgePenjualan');
    const badgeTotal = document.getElementById('selectedTotalBadgePenjualan');
    const btnBatch = document.getElementById('btnBatchVerifyPenjualan');
    const masterCheck = document.getElementById('checkAllPenjualan');

    if (badgeCount) {
        badgeCount.textContent = `${checked.length} Faktur Terpilih`;
        badgeCount.classList.toggle('active', checked.length > 0);
    }
    if (badgeTotal) {
        badgeTotal.textContent = `(Rp ${formatRupiah(totalNominal)})`;
        badgeTotal.classList.toggle('vj-hidden', checked.length === 0);
    }
    if (btnBatch) btnBatch.disabled = checked.length === 0;
    if (masterCheck) {
        masterCheck.checked = checkboxes.length > 0 && checked.length === checkboxes.length;
    }
}

window.openBatchConfirmModalPenjualan = function () {
    const checked = Array.from(document.querySelectorAll('.vj-row-check-penjualan:checked'));
    if (checked.length === 0) {
        showEnterpriseAlert('Peringatan', 'Pilih minimal satu Faktur Penjualan untuk diverifikasi.');
        return;
    }

    let totalNominal = 0;
    checked.forEach(c => {
        const row = c.closest('tr');
        totalNominal += parseFloat(row?.getAttribute('data-nominal') || 0);
    });

    document.getElementById('batchPenjualanCountText').textContent = checked.length;
    document.getElementById('batchPenjualanTotalText').textContent = `Rp ${formatRupiah(totalNominal)}`;

    const btn = document.getElementById('btnSubmitBatchPenjualan');
    if (btn) {
        btn.disabled = false;
        btn.textContent = 'Posting Semua Terpilih';
    }

    const modal = document.getElementById('modalConfirmBatchPenjualan');
    if (modal) modal.classList.add('show');
};

window.closeBatchConfirmModalPenjualan = function () {
    const modal = document.getElementById('modalConfirmBatchPenjualan');
    if (modal) modal.classList.remove('show');
};

window.submitBatchVerificationPenjualan = async function () {
    const checked = Array.from(document.querySelectorAll('.vj-row-check-penjualan:checked'));
    const fakturIds = checked.map(c => parseInt(c.value, 10));
    const tglJurnal = document.getElementById('batchPenjualanTglJurnal')?.value || null;
    const btn = document.getElementById('btnSubmitBatchPenjualan');

    if (fakturIds.length === 0) return;

    if (btn) {
        btn.disabled = true;
        btn.textContent = 'Memproses...';
    }

    try {
        const res = await fetch(window.vjConfig.batchPenjualanUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': window.vjConfig.csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                faktur_ids: fakturIds,
                tgl_jurnal: tglJurnal
            })
        });

        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.message || 'Gagal memproses verifikasi masal Faktur Penjualan.');
        }

        closeBatchConfirmModalPenjualan();
        showEnterpriseAlert('Berhasil Diposting', data.message || 'Faktur penjualan terpilih berhasil diverifikasi.', true);
        window.location.reload();
    } catch (err) {
        showEnterpriseAlert('Gagal Verifikasi Masal Penjualan', err.message);
        if (btn) {
            btn.disabled = false;
            btn.textContent = 'Posting Semua Terpilih';
        }
    }
};

function initVjLiveFilter() {
    const form = document.getElementById('vjFilterForm');
    const searchInput = document.getElementById('filterSearch');
    const startDateInput = document.getElementById('filterStartDate');
    const endDateInput = document.getElementById('filterEndDate');
    const resetBtn = document.getElementById('vjResetFilterBtn');
    const tableWrapper = document.getElementById('vjTableWrapper');
    const loadingText = document.getElementById('vjLiveLoadingText');
    const totalBadgeCount = document.getElementById('vjTotalBadgeCount');
    const errorBanner = document.getElementById('vjLiveFilterError');
    const retryBtn = document.getElementById('vjLiveFilterRetry');

    if (!form || !tableWrapper) return;

    let debounceTimer = null;
    let activeAbortController = null;
    let lastRequestUrl = window.location.href;

    function buildFilterUrl() {
        const baseAction = form.getAttribute('action') || window.location.pathname;
        const url = new URL(baseAction, window.location.origin);
        const formData = new FormData(form);
        for (const [key, val] of formData.entries()) {
            const trimmed = String(val).trim();
            if (trimmed !== '') {
                url.searchParams.set(key, trimmed);
            }
        }
        return url.toString();
    }

    async function fetchVjTable(targetUrl, options = {}) {
        if (activeDropdownMenu) {
            activeDropdownMenu.style.display = 'none';
            activeDropdownMenu = null;
        }

        if (activeAbortController) {
            activeAbortController.abort();
        }
        const controller = new AbortController();
        activeAbortController = controller;
        lastRequestUrl = targetUrl;

        if (loadingText) loadingText.classList.remove('is-hidden');
        tableWrapper.classList.add('is-loading');
        if (errorBanner) errorBanner.classList.add('is-hidden');

        const fetchUrl = new URL(targetUrl, window.location.origin);
        fetchUrl.searchParams.set('ajax_refresh', '1');

        try {
            const res = await fetch(fetchUrl.toString(), {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                signal: controller.signal
            });

            if (!res.ok) {
                throw new Error('HTTP ' + res.status);
            }

            const data = await res.json();
            if (typeof data.html !== 'string') {
                throw new Error('Respon server tidak valid.');
            }

            tableWrapper.innerHTML = data.html;

            if (totalBadgeCount && data.total !== undefined) {
                totalBadgeCount.textContent = formatRupiah(data.total);
            }

            if (resetBtn) {
                resetBtn.classList.toggle('is-hidden', !data.has_filter);
            }

            const cleanUrl = new URL(targetUrl, window.location.origin);
            cleanUrl.searchParams.delete('ajax_refresh');
            if (options.updateHistory !== false) {
                window.history.replaceState({}, '', cleanUrl.toString());
            }

            const activeTab = window.vjConfig ? window.vjConfig.activeTab : 'pembelian';
            if (activeTab === 'pembelian') {
                updateBatchToolbarStateFaktur();
            } else if (activeTab === 'penjualan') {
                updateBatchToolbarStatePenjualan();
            }
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            if (errorBanner) errorBanner.classList.remove('is-hidden');
        } finally {
            if (activeAbortController === controller) {
                if (loadingText) loadingText.classList.add('is-hidden');
                tableWrapper.classList.remove('is-loading');
                activeAbortController = null;
            }
        }
    }

    function handleResetClick(e) {
        e.preventDefault();
        clearTimeout(debounceTimer);
        if (searchInput) searchInput.value = '';
        if (startDateInput) startDateInput.value = '';
        if (endDateInput) endDateInput.value = '';
        fetchVjTable(buildFilterUrl());
    }

    window.vjFetchTable = fetchVjTable;

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        clearTimeout(debounceTimer);
        fetchVjTable(buildFilterUrl());
    });

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                fetchVjTable(buildFilterUrl());
            }, 350);
        });
    }

    if (startDateInput) {
        startDateInput.addEventListener('change', function () {
            clearTimeout(debounceTimer);
            fetchVjTable(buildFilterUrl());
        });
    }

    if (endDateInput) {
        endDateInput.addEventListener('change', function () {
            clearTimeout(debounceTimer);
            fetchVjTable(buildFilterUrl());
        });
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', handleResetClick);
    }

    if (retryBtn) {
        retryBtn.addEventListener('click', function () {
            fetchVjTable(lastRequestUrl);
        });
    }

    tableWrapper.addEventListener('click', function (e) {
        const resetLink = e.target.closest('a.js-vj-reset-filter');
        if (resetLink) {
            handleResetClick(e);
            return;
        }

        const pageLink = e.target.closest('.vj-pagination-nav a[href]');
        if (pageLink) {
            e.preventDefault();
            fetchVjTable(pageLink.href);
        }
    });
}

document.addEventListener('DOMContentLoaded', function () {
    const activeTab = window.vjConfig ? window.vjConfig.activeTab : 'pembelian';
    if (activeTab === 'pembelian') {
        updateBatchToolbarStateFaktur();
    } else if (activeTab === 'penjualan') {
        updateBatchToolbarStatePenjualan();
    }

    initVjLiveFilter();

    const previewBackdrop = document.getElementById('modalPreviewFaktur');
    if (previewBackdrop) {
        previewBackdrop.addEventListener('click', function (e) {
            if (e.target === previewBackdrop) {
                closeFakturPreviewModal();
            }
        });
    }

    const batchBackdrop = document.getElementById('modalConfirmBatchFaktur');
    if (batchBackdrop) {
        batchBackdrop.addEventListener('click', function (e) {
            if (e.target === batchBackdrop) {
                closeBatchConfirmModalFaktur();
            }
        });
    }

    const previewPenjualanBackdrop = document.getElementById('modalPreviewPenjualan');
    if (previewPenjualanBackdrop) {
        previewPenjualanBackdrop.addEventListener('click', function (e) {
            if (e.target === previewPenjualanBackdrop) {
                closePenjualanPreviewModal();
            }
        });
    }

    const batchPenjualanBackdrop = document.getElementById('modalConfirmBatchPenjualan');
    if (batchPenjualanBackdrop) {
        batchPenjualanBackdrop.addEventListener('click', function (e) {
            if (e.target === batchPenjualanBackdrop) {
                closeBatchConfirmModalPenjualan();
            }
        });
    }
});
