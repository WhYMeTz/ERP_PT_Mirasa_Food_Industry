/**
 * =========================================================================
 * ERP PT MIRASA - TERIMA BARANG (GRN) UNIFIED FORM JAVASCRIPT (CREATE & EDIT)
 * =========================================================================
 */

const formConfig = window.terimaFormConfig || {};
const isEditMode = Boolean(formConfig.isEdit ?? window.isEditMode);
const suppliersData = formConfig.suppliers || window.suppliersData || [];

let activeModalSupplierTab = 'ALL';
let highlightedSupIndex = -1;

const supSearchInput = document.getElementById('supplier_search_input');
const supDropdownList = document.getElementById('supplier_dropdown_list');
const supHiddenSelect = document.getElementById('supplier_id');
const selectedSupCard = document.getElementById('selected_supplier_card');
const supSearchWrapper = document.getElementById('supplier_search_wrapper');
const modalSearchInput = document.getElementById('modal_supplier_search');
const modalTbody = document.getElementById('supplier_modal_tbody');
const modalCountText = document.getElementById('modal_supplier_count_text');

function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return String(text).replace(/[&<>"']/g, function (m) { return map[m]; });
}

function showTerimaToast(options) {
    if (typeof window.showErpToast === 'function') {
        window.showErpToast(options);
    }
}

// =========================================================================
// 0. MODAL HELPERS
// =========================================================================
if (typeof window.openModal !== 'function') {
    window.openModal = function (modalId) {
        const m = document.getElementById(modalId);
        if (m) {
            m.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
    };
}

if (typeof window.closeModal !== 'function') {
    window.closeModal = function (modalId) {
        const m = document.getElementById(modalId);
        if (m) {
            m.style.display = 'none';
            document.body.style.overflow = '';
        }
    };
}

// =========================================================================
// 1. DATA SUPPLIER & FILTER PENCARIAN
// =========================================================================
function getCategoryBadge(category, categoryName) {
    let catBg = '#f1f5f9';
    let catColor = '#334155';
    let label = categoryName || 'Lainnya';

    if (category === 'RAW') {
        catBg = '#dcfce7';
        catColor = '#166534';
        label = 'Bahan Baku';
    } else if (category === 'BUMBU') {
        catBg = '#fef3c7';
        catColor = '#92400e';
        label = 'Bumbu & Penolong';
    } else if (category === 'KEMASAN') {
        catBg = '#f3e8ff';
        catColor = '#6b21a8';
        label = 'Kemasan & Karton';
    } else if (category === 'BP') {
        catBg = '#ffedd5';
        catColor = '#9a3412';
        label = 'Penolong Industri';
    }

    return {
        bg: catBg,
        color: catColor,
        label: label,
        html: `<span class="badge" style="background:${catBg}; color:${catColor}; font-size:0.725rem; font-weight:600; padding: 0.15rem 0.45rem; border-radius: 4px; border: 1px solid rgba(0,0,0,0.06); white-space:nowrap;">${escapeHtml(label)}</span>`
    };
}

let modalCurrentPage = 1;
const modalPerPage = 8;

function changeSupplierModalPage(delta) {
    modalCurrentPage += delta;
    renderSupplierModalTable();
}

function openSupplierModal() {
    if (supDropdownList) supDropdownList.style.display = 'none';
    openModal('modalPilihSupplier');
    const currentTyped = supSearchInput ? supSearchInput.value.trim() : '';
    if (modalSearchInput) modalSearchInput.value = currentTyped;
    modalCurrentPage = 1;
    renderSupplierModalTable();
    setTimeout(() => {
        if (modalSearchInput) {
            modalSearchInput.focus();
            modalSearchInput.select();
        }
    }, 100);
}

function closeSupplierModal() {
    closeModal('modalPilihSupplier');
}

function filterSupplierModalTab(tab, btn) {
    activeModalSupplierTab = tab;
    modalCurrentPage = 1;
    document.querySelectorAll('.sup-modal-tab').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    renderSupplierModalTable();
}

function renderSupplierModalTable() {
    if (!modalTbody || !modalSearchInput) return;
    const query = modalSearchInput.value.trim().toLowerCase();
    const filtered = suppliersData.filter(s => {
        const matchesTab = (activeModalSupplierTab === 'ALL' || s.category === activeModalSupplierTab);
        const matchesText = !query ||
            (s.name && s.name.toLowerCase().includes(query)) ||
            (s.code && s.code.toLowerCase().includes(query)) ||
            (s.contact && s.contact.toLowerCase().includes(query)) ||
            (s.address && s.address.toLowerCase().includes(query)) ||
            (s.categoryName && s.categoryName.toLowerCase().includes(query));
        return matchesTab && matchesText;
    });

    const totalItems = filtered.length;
    const totalPages = Math.max(1, Math.ceil(totalItems / modalPerPage));
    if (modalCurrentPage > totalPages) modalCurrentPage = totalPages;
    if (modalCurrentPage < 1) modalCurrentPage = 1;

    const startIdx = (modalCurrentPage - 1) * modalPerPage;
    const endIdx = Math.min(startIdx + modalPerPage, totalItems);
    const pageItems = filtered.slice(startIdx, endIdx);

    if (modalCountText) {
        modalCountText.innerText = totalItems > 0
            ? `Menampilkan ${startIdx + 1}–${endIdx} dari ${totalItems} supplier`
            : 'Menampilkan 0 supplier';
    }

    const paginationDiv = document.getElementById('modal_supplier_pagination');
    if (paginationDiv) {
        paginationDiv.style.display = totalPages > 1 ? 'flex' : 'none';
        const pageInfo = document.getElementById('modal_page_info');
        if (pageInfo) pageInfo.innerText = `Hal ${modalCurrentPage} dari ${totalPages}`;
        const prevBtn = document.getElementById('modal_prev_btn');
        const nextBtn = document.getElementById('modal_next_btn');
        if (prevBtn) {
            prevBtn.disabled = (modalCurrentPage <= 1);
            prevBtn.style.opacity = (modalCurrentPage <= 1) ? '0.4' : '1';
            prevBtn.style.cursor = (modalCurrentPage <= 1) ? 'not-allowed' : 'pointer';
        }
        if (nextBtn) {
            nextBtn.disabled = (modalCurrentPage >= totalPages);
            nextBtn.style.opacity = (modalCurrentPage >= totalPages) ? '0.4' : '1';
            nextBtn.style.cursor = (modalCurrentPage >= totalPages) ? 'not-allowed' : 'pointer';
        }
    }

    if (totalItems === 0) {
        modalTbody.innerHTML = `
            <tr>
                <td colspan="7" style="text-align: center; padding: 2.5rem 1rem; color: #94a3b8;">
                    Tidak ditemukan data supplier dengan kata kunci "<strong>${escapeHtml(query)}</strong>".
                </td>
            </tr>
        `;
        return;
    }

    modalTbody.innerHTML = pageItems.map((s, idx) => {
        const rowNo = startIdx + idx + 1;
        const badge = getCategoryBadge(s.category, s.categoryName);
        return `
            <tr class="sup-modal-row" onclick="selectSupplier(${s.id}); closeSupplierModal();">
                <td style="text-align: center; color: #64748b; font-size: 0.775rem;">${rowNo}</td>
                <td><strong style="color: #0f172a; font-family: monospace; font-size: 0.8rem;">${escapeHtml(s.code)}</strong></td>
                <td><strong style="color: #0f172a; font-size: 0.825rem;">${escapeHtml(s.name)}</strong></td>
                <td>${badge.html}</td>
                <td style="font-size: 0.8rem; color: #334155;">${s.contact && s.contact !== '-' ? escapeHtml(s.contact) : '-'}</td>
                <td style="font-size: 0.8rem; color: #475569;">${s.address ? escapeHtml(s.address) : '-'}</td>
                <td style="text-align: center;">
                    <button type="button" class="btn btn-primary btn-sm" style="padding: 0.2rem 0.6rem; font-size: 0.75rem; font-weight: 600; background: #0f172a; border-color: #0f172a; color: #ffffff;" onclick="event.stopPropagation(); selectSupplier(${s.id}); closeSupplierModal();">
                        Pilih
                    </button>
                </td>
            </tr>
        `;
    }).join('');
}

function renderSupplierDropdown(query = '') {
    if (!supDropdownList) return;
    const q = query.trim().toLowerCase();
    const filtered = suppliersData.filter(s => {
        if (!q) return true;
        return (s.name && s.name.toLowerCase().includes(q)) ||
            (s.code && s.code.toLowerCase().includes(q)) ||
            (s.contact && s.contact.toLowerCase().includes(q));
    });

    const badgeCount = document.getElementById('supplier_count_badge');
    if (badgeCount) badgeCount.innerText = `Total: ${suppliersData.length} supplier`;

    if (filtered.length === 0) {
        supDropdownList.innerHTML = `
            <div style="padding: 1rem; text-align: center; color: #64748b; font-size: 0.8rem;">
                Tidak ditemukan supplier dengan kata kunci "<strong>${escapeHtml(query)}</strong>".
                <div style="margin-top: 0.4rem;">
                    <a href="javascript:void(0)" onclick="openSupplierModal()" style="color: #0f172a; font-weight: 600; font-size: 0.75rem; text-decoration: underline;">Buka Tabel Daftar Supplier</a>
                </div>
            </div>
        `;
        return;
    }

    supDropdownList.innerHTML = filtered.slice(0, 15).map((s, idx) => {
        const badge = getCategoryBadge(s.category, s.categoryName);
        return `
            <div class="sup-option-item" data-id="${s.id}" data-idx="${idx}" onclick="selectSupplier(${s.id})">
                <div style="min-width: 0;">
                    <div style="font-weight: 700; color: #0f172a; font-size: 0.85rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                        ${escapeHtml(s.name)}
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.35rem; margin-top: 0.15rem; font-size: 0.725rem; color: #64748b;">
                        <span style="font-family: monospace; font-weight: 700; color: #334155;">${escapeHtml(s.code)}</span>
                        ${s.contact && s.contact !== '-' ? `<span>&bull; Telp: ${escapeHtml(s.contact)}</span>` : ''}
                        ${s.address ? `<span>&bull; ${escapeHtml(s.address)}</span>` : ''}
                    </div>
                </div>
                <div style="flex-shrink: 0; margin-left: 0.5rem;">${badge.html}</div>
            </div>
        `;
    }).join('');
    highlightedSupIndex = -1;
}

function selectSupplier(supplierId) {
    const sup = suppliersData.find(s => s.id == supplierId);
    if (!sup) return;

    if (supHiddenSelect) supHiddenSelect.value = sup.id;

    const badge = getCategoryBadge(sup.category, sup.categoryName);
    const dispName = document.getElementById('disp_sup_name');
    const dispCode = document.getElementById('disp_sup_code');
    const catBadgeSpan = document.getElementById('disp_sup_cat_badge');
    const legacyCatSpan = document.getElementById('disp_sup_cat');
    const dispContact = document.getElementById('disp_sup_contact');

    if (dispName) dispName.innerText = sup.name;
    if (dispCode) dispCode.innerText = sup.code;
    if (catBadgeSpan) catBadgeSpan.innerHTML = badge.html;
    if (legacyCatSpan) legacyCatSpan.innerText = sup.categoryName;
    if (dispContact) {
        dispContact.innerText =
            (sup.contact && sup.contact !== '-' ? 'Telp: ' + sup.contact : '') +
            (sup.address ? (sup.contact && sup.contact !== '-' ? ' | ' : '') + 'Alamat: ' + sup.address : '');
    }

    if (selectedSupCard) selectedSupCard.style.display = 'flex';
    if (supSearchWrapper) supSearchWrapper.style.display = 'none';
    if (supDropdownList) supDropdownList.style.display = 'none';

    if (supSearchInput) clearTerimaFieldError(supSearchInput);

    // Auto filter barang kategori sesuai supplier jika relevan
    if (sup.category === 'RAW') {
        const bbChip = document.querySelector('.category-segment-btn[data-category="BB"]');
        if (bbChip) filterBarangCategory('BB', bbChip);
    } else if (sup.category === 'BUMBU') {
        const bumbuChip = document.querySelector('.category-segment-btn[data-category="BUMBU"]');
        if (bumbuChip) filterBarangCategory('BUMBU', bumbuChip);
    } else if (sup.category === 'KEMASAN') {
        const packChip = document.querySelector('.category-segment-btn[data-category="PACK"]');
        if (packChip) filterBarangCategory('PACK', packChip);
    }

    if (!isEditMode && typeof saveTerimaCreateDraft === 'function') {
        saveTerimaCreateDraft();
    }

    const poSelectEl = document.getElementById('po_id');
    const currentPoId = poSelectEl ? poSelectEl.value : '';
    const preselectReturId = formConfig.initialReturId || '';
    if (typeof fetchOpenReplaceReturs === 'function') {
        fetchOpenReplaceReturs(sup.id, currentPoId, preselectReturId);
    }

    if (typeof refreshAllAutoBatches === 'function') {
        refreshAllAutoBatches();
    }
}

function clearSelectedSupplier() {
    if (supHiddenSelect) supHiddenSelect.value = '';
    if (selectedSupCard) selectedSupCard.style.display = 'none';
    if (supSearchWrapper) supSearchWrapper.style.display = 'block';
    if (supSearchInput) {
        supSearchInput.value = '';
        renderSupplierDropdown('');
        if (supDropdownList) supDropdownList.style.display = 'block';
        supSearchInput.focus();
    }
    if (typeof resetReturReplaceBar === 'function') {
        resetReturReplaceBar();
    }
    if (typeof refreshAllAutoBatches === 'function') {
        refreshAllAutoBatches();
    }
    if (!isEditMode && typeof saveTerimaCreateDraft === 'function') {
        saveTerimaCreateDraft();
    }
}

function updateHighlightedSupItem(items) {
    items.forEach((item, idx) => {
        if (idx === highlightedSupIndex) {
            item.classList.add('highlighted');
            item.scrollIntoView({ block: 'nearest' });
        } else {
            item.classList.remove('highlighted');
        }
    });
}

if (supSearchInput) {
    supSearchInput.addEventListener('input', function () {
        renderSupplierDropdown(this.value);
        if (supDropdownList) supDropdownList.style.display = 'block';
    });

    supSearchInput.addEventListener('focus', function () {
        renderSupplierDropdown(this.value);
        if (supDropdownList) supDropdownList.style.display = 'block';
    });

    supSearchInput.addEventListener('keydown', function (e) {
        if (!supDropdownList) return;
        const items = supDropdownList.querySelectorAll('.sup-option-item');
        if (!items.length) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            highlightedSupIndex = (highlightedSupIndex + 1) % items.length;
            updateHighlightedSupItem(items);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            highlightedSupIndex = (highlightedSupIndex - 1 + items.length) % items.length;
            updateHighlightedSupItem(items);
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (highlightedSupIndex >= 0 && items[highlightedSupIndex]) {
                selectSupplier(items[highlightedSupIndex].dataset.id);
            }
        } else if (e.key === 'Escape') {
            supDropdownList.style.display = 'none';
        }
    });
}

document.addEventListener('click', function (e) {
    if (supSearchWrapper && supDropdownList && !supSearchWrapper.contains(e.target) && !e.target.classList.contains('sup-filter-chip')) {
        supDropdownList.style.display = 'none';
    }
});

window.openSupplierModal = openSupplierModal;
window.closeSupplierModal = closeSupplierModal;
window.filterSupplierModalTab = filterSupplierModalTab;
window.changeSupplierModalPage = changeSupplierModalPage;
window.selectSupplier = selectSupplier;
window.clearSelectedSupplier = clearSelectedSupplier;

// =========================================================================
// 2. FILTER KATEGORI BARANG & SEARCHABLE COMBOBOX BARANG PADA TABEL GRN
// =========================================================================
let activeBarangCategory = 'ALL';
let activeComboboxRow = null;
let activeComboboxInput = null;
let comboboxItems = [];
let highlightedBarangIndex = -1;

function getBarangsData() {
    return formConfig.barangs || window.barangsData || [];
}

function findBarangById(barangId) {
    if (!barangId) return null;
    const allBarangs = getBarangsData();
    return allBarangs.find(b => String(b.id) === String(barangId)) || null;
}

function formatRupiah(angka) {
    const num = Math.round(parseFloat(angka) || 0);
    return 'Rp ' + num.toLocaleString('id-ID');
}

function resolveBarangAcronym(barang) {
    if (!barang) return 'BRG';
    if (barang.acronym) return String(barang.acronym).toUpperCase();

    const nm = String(barang.name || '').toUpperCase().trim();
    const cd = String(barang.code || '').toUpperCase().trim();
    if (nm.includes('MINYAK SAWIT')) return 'MS';
    if (nm.includes('MINYAK KELAPA')) return 'MK';
    if (nm.includes('PERENYAH')) return 'PR';
    if (nm.includes('PLASTIK HD')) return 'HD';
    if (nm.includes('LAKBAN KECIL')) return 'LK';
    if (nm.includes('LAKBAN SEDANG')) return 'LS';
    if (nm.includes('SINGKONG')) return 'SK';
    if (nm.includes('UBI UNGU')) return 'UU';
    if (cd.startsWith('BB-')) {
        const match = cd.match(/^BB-([A-Z]{2,4})\d/i);
        return match ? match[1] : 'BB';
    }
    if (cd && !cd.startsWith('BRG-')) {
        const match = cd.match(/^([A-Z]{2,4})\d/i);
        return match ? match[1] : cd.replace(/[^A-Z]/g, '').substring(0, 3);
    }
    if (nm) {
        const words = nm.split(/\s+/);
        if (words.length >= 3) return words[0][0] + words[1][0] + words[2][0];
        if (words.length === 2) return words[0][0] + words[1][0];
        return nm.substring(0, 3);
    }
    return 'BRG';
}

function getBarangComboboxDropdown() {
    let dropdown = document.getElementById('barangComboboxDropdown');
    if (!dropdown) {
        dropdown = document.createElement('div');
        dropdown.id = 'barangComboboxDropdown';
        dropdown.className = 'barang-combobox-dropdown';
        document.body.appendChild(dropdown);
    }
    return dropdown;
}

function repositionBarangCombobox() {
    if (!activeComboboxInput) return;
    const dropdown = document.getElementById('barangComboboxDropdown');
    if (!dropdown || dropdown.style.display !== 'block') return;

    const rect = activeComboboxInput.getBoundingClientRect();
    const viewportHeight = window.innerHeight || document.documentElement.clientHeight;
    const viewportWidth = window.innerWidth || document.documentElement.clientWidth;
    const dropdownHeight = Math.min(dropdown.scrollHeight || 290, 290);
    const spaceBelow = viewportHeight - rect.bottom - 8;
    const spaceAbove = rect.top - 8;

    const width = Math.max(rect.width, 340);
    let left = rect.left;
    if (left + width > viewportWidth - 12) {
        left = Math.max(12, viewportWidth - width - 12);
    }

    dropdown.style.width = `${width}px`;
    dropdown.style.left = `${left}px`;

    if (spaceBelow >= Math.min(180, dropdownHeight) || spaceBelow >= spaceAbove) {
        dropdown.style.top = `${rect.bottom + 4}px`;
        dropdown.style.bottom = 'auto';
        dropdown.style.maxHeight = `${Math.max(140, Math.min(290, spaceBelow))}px`;
    } else {
        dropdown.style.top = 'auto';
        dropdown.style.bottom = `${viewportHeight - rect.top + 4}px`;
        dropdown.style.maxHeight = `${Math.max(140, Math.min(290, spaceAbove))}px`;
    }
}

function closeBarangCombobox() {
    const dropdown = document.getElementById('barangComboboxDropdown');
    if (dropdown) {
        dropdown.style.display = 'none';
    }
    activeComboboxRow = null;
    activeComboboxInput = null;
    comboboxItems = [];
    highlightedBarangIndex = -1;
}

function getFilteredBarangs(query) {
    const q = (query || '').trim().toLowerCase();
    const allBarangs = getBarangsData();

    return allBarangs.filter(b => {
        const matchCat = activeBarangCategory === 'ALL' || b.category === activeBarangCategory;
        if (!matchCat) return false;
        if (!q) return true;
        return (b.name && b.name.toLowerCase().includes(q)) ||
            (b.code && b.code.toLowerCase().includes(q));
    });
}

function renderBarangComboboxList(query, selectedBarangId) {
    const dropdown = getBarangComboboxDropdown();
    const filtered = getFilteredBarangs(query);
    comboboxItems = filtered.slice(0, 60);
    highlightedBarangIndex = -1;

    const catLabel = activeBarangCategory === 'ALL'
        ? 'Semua Kategori'
        : (activeBarangCategory === 'BB' ? 'Bahan Baku' : (activeBarangCategory === 'BUMBU' ? 'Bumbu & Penolong' : 'Kemasan'));

    let html = `
        <div class="barang-combobox-header">
            <span>${filtered.length} komoditas (${escapeHtml(catLabel)})</span>
            ${filtered.length > 60 ? '<span>Menampilkan 60 teratas</span>' : ''}
        </div>
    `;

    if (comboboxItems.length === 0) {
        html += `
            <div class="barang-combobox-empty">
                Tidak ditemukan barang untuk "<strong>${escapeHtml(query)}</strong>".
            </div>
        `;
    } else {
        comboboxItems.forEach((b, idx) => {
            const isSelected = String(b.id) === String(selectedBarangId);
            if (isSelected && highlightedBarangIndex === -1) {
                highlightedBarangIndex = idx;
            }
            const satuanText = b.satuanCd || b.satuan || '-';
            html += `
                <div class="barang-combobox-item ${isSelected ? 'is-selected highlighted' : ''}" data-idx="${idx}" data-id="${b.id}">
                    <div style="min-width: 0;">
                        <div class="barang-combobox-item-name">${escapeHtml(b.name)}</div>
                        <div class="barang-combobox-item-meta">
                            <span class="barang-combobox-item-code">${escapeHtml(b.code || '-')}</span>
                            <span>&bull; ${escapeHtml(satuanText)}</span>
                        </div>
                    </div>
                    <div class="barang-combobox-item-price">
                        ${formatRupiah(b.harga)}/${escapeHtml(satuanText)}
                    </div>
                </div>
            `;
        });
    }

    dropdown.innerHTML = html;

    dropdown.querySelectorAll('.barang-combobox-item').forEach(el => {
        el.addEventListener('mousedown', function (e) {
            e.preventDefault();
            const idx = parseInt(this.dataset.idx, 10);
            const chosen = comboboxItems[idx];
            if (chosen && activeComboboxRow) {
                const targetRow = activeComboboxRow;
                selectBarangItem(targetRow, chosen, { isUserChange: true });
                closeBarangCombobox();
            }
        });
    });

    dropdown.style.display = 'block';
    repositionBarangCombobox();

    if (highlightedBarangIndex >= 0) {
        const highlightedEl = dropdown.querySelector(`.barang-combobox-item[data-idx="${highlightedBarangIndex}"]`);
        if (highlightedEl) highlightedEl.scrollIntoView({ block: 'nearest' });
    }
}

function openBarangCombobox(inputEl, showAll = false) {
    if (!inputEl) return;
    const row = inputEl.closest('tr');
    if (!row) return;

    activeComboboxInput = inputEl;
    activeComboboxRow = row;

    const hiddenId = row.querySelector('.item-barang-id')?.value || '';
    const selectedBarang = findBarangById(hiddenId);
    const currentText = inputEl.value.trim();

    let query = currentText;
    if (showAll) {
        query = '';
    } else if (selectedBarang) {
        const formatted = selectedBarang.code ? `${selectedBarang.name} (${selectedBarang.code})` : selectedBarang.name;
        if (currentText === formatted) {
            query = '';
        }
    }

    renderBarangComboboxList(query, hiddenId);
}

function updateHighlightedBarangItem() {
    const dropdown = document.getElementById('barangComboboxDropdown');
    if (!dropdown) return;
    const items = dropdown.querySelectorAll('.barang-combobox-item');
    items.forEach((item, idx) => {
        if (idx === highlightedBarangIndex) {
            item.classList.add('highlighted');
            item.scrollIntoView({ block: 'nearest' });
        } else {
            item.classList.remove('highlighted');
        }
    });
}

function clearBarangSelection(row) {
    if (!row) return;
    const hiddenId = row.querySelector('.item-barang-id');
    if (hiddenId) hiddenId.value = '';
    const hint = row.querySelector('.row-barang-hint');
    if (hint) hint.style.display = 'none';
    const satuanSpan = row.querySelector('.row-satuan');
    if (satuanSpan) satuanSpan.innerText = '-';
    const batchInput = row.querySelector('.item-batch');
    if (batchInput) {
        batchInput.value = '';
        batchInput.placeholder = 'Pilih barang dahulu';
        setBatchDuplicateState(batchInput, false, '');
    }
    const hargaInput = row.querySelector('.item-harga');
    if (hargaInput) hargaInput.value = 0;
    calculateTotalTerima();
}

function selectBarangItem(row, barang, options = {}) {
    if (!row) return;
    if (!barang) {
        clearBarangSelection(row);
        return;
    }

    const isUserChange = options.isUserChange !== false;
    const preserveExisting = Boolean(options.preserveExisting);

    const hiddenIdInput = row.querySelector('.item-barang-id');
    const searchInput = row.querySelector('.item-barang-search');
    const hint = row.querySelector('.row-barang-hint');
    const satuanSpan = row.querySelector('.row-satuan');
    const batchInput = row.querySelector('.item-batch');
    const gradeSelect = row.querySelector('.po-grade-select');
    const hargaInput = row.querySelector('.item-harga');

    if (hiddenIdInput) hiddenIdInput.value = barang.id;
    if (searchInput) {
        searchInput.value = barang.code ? `${barang.name} (${barang.code})` : barang.name;
        clearTerimaFieldError(searchInput);
    }

    if (hint) {
        if (barang.code) {
            hint.innerHTML = `<span style="font-family: monospace; font-weight: 600; color: #334155;">${escapeHtml(barang.code)}</span>`;
            hint.style.display = 'block';
        } else {
            hint.style.display = 'none';
        }
    }

    const satuan = barang.satuan || '-';
    if (satuanSpan && satuan !== '-') {
        satuanSpan.innerText = satuan;
    }

    if (batchInput && !preserveExisting) {
        const acronym = resolveBarangAcronym(barang);
        const prefix = (acronym ? acronym.toUpperCase() : 'BRG') + '-';
        batchInput.placeholder = `${prefix}... (otomatis / dapat diedit)`;

        if (batchInput.dataset.manualEdited !== 'true') {
            const currentVal = batchInput.value.trim();
            if (isUserChange || !currentVal || currentVal.endsWith('-')) {
                fetchAutoBatchForRow(row, { focusAfter: isUserChange });
            }
        }
    }
    checkRowBatchDuplicate(row);

    if (gradeSelect && !preserveExisting) {
        const nmRaw = String(barang.name || '').toUpperCase().trim();
        const cdRaw = String(barang.code || '').toUpperCase().trim();
        const hasGrade = Boolean(barang.hasGrade)
            || nmRaw.includes('SINGKONG') || cdRaw.startsWith('BB-SK')
            || nmRaw.includes('KARTON') || nmRaw.includes('DUS') || nmRaw.includes('BOX')
            || cdRaw.startsWith('BP-KT') || cdRaw.startsWith('BP-BX');

        if (!hasGrade) {
            gradeSelect.value = 'NON-GRADE';
        } else if (gradeSelect.value === 'NON-GRADE') {
            gradeSelect.value = 'A';
        }
    }

    const defaultHarga = parseFloat(barang.harga || 0);
    if (hargaInput && !preserveExisting) {
        if (isUserChange) {
            hargaInput.value = defaultHarga;
        } else if (defaultHarga > 0 && (!hargaInput.value || parseFloat(hargaInput.value) === 0)) {
            hargaInput.value = defaultHarga;
        }
    }

    calculateTotalTerima();
    if (!isEditMode && typeof saveTerimaCreateDraft === 'function') {
        saveTerimaCreateDraft();
    }
}

function initBarangCombobox(row) {
    if (!row) return;
    const searchInput = row.querySelector('.item-barang-search');
    const toggleBtn = row.querySelector('.barang-combobox-toggle');
    const hiddenIdInput = row.querySelector('.item-barang-id');
    if (!searchInput || searchInput.dataset.comboboxInitialized === '1') return;

    searchInput.dataset.comboboxInitialized = '1';

    searchInput.addEventListener('focus', function () {
        openBarangCombobox(this, false);
    });

    searchInput.addEventListener('input', function () {
        const selected = hiddenIdInput ? findBarangById(hiddenIdInput.value) : null;
        if (selected) {
            const formatted = selected.code ? `${selected.name} (${selected.code})` : selected.name;
            if (this.value.trim() !== formatted && hiddenIdInput) {
                hiddenIdInput.value = '';
                const elSatuan = row.querySelector('.row-satuan');
                if (elSatuan) elSatuan.innerText = '-';
                const hint = row.querySelector('.row-barang-hint');
                if (hint) hint.style.display = 'none';
            }
        }
        activeComboboxInput = this;
        activeComboboxRow = row;
        renderBarangComboboxList(this.value, hiddenIdInput?.value || '');
    });

    searchInput.addEventListener('keydown', function (e) {
        const dropdown = document.getElementById('barangComboboxDropdown');
        const isOpen = dropdown && dropdown.style.display === 'block';

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (!isOpen) {
                openBarangCombobox(this, false);
                return;
            }
            if (comboboxItems.length > 0) {
                highlightedBarangIndex = (highlightedBarangIndex + 1) % comboboxItems.length;
                updateHighlightedBarangItem();
            }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (!isOpen) {
                openBarangCombobox(this, false);
                return;
            }
            if (comboboxItems.length > 0) {
                highlightedBarangIndex = (highlightedBarangIndex - 1 + comboboxItems.length) % comboboxItems.length;
                updateHighlightedBarangItem();
            }
        } else if (e.key === 'Enter') {
            if (isOpen && comboboxItems.length > 0) {
                e.preventDefault();
                const chosenIdx = highlightedBarangIndex >= 0 ? highlightedBarangIndex : 0;
                const chosen = comboboxItems[chosenIdx];
                if (chosen) {
                    selectBarangItem(row, chosen, { isUserChange: true });
                    closeBarangCombobox();
                }
            }
        } else if (e.key === 'Escape') {
            if (isOpen) {
                e.preventDefault();
                closeBarangCombobox();
            }
        }
    });

    searchInput.addEventListener('blur', function () {
        setTimeout(() => {
            if (activeComboboxInput === searchInput) {
                closeBarangCombobox();
            }
            const selected = hiddenIdInput ? findBarangById(hiddenIdInput.value) : null;
            if (selected) {
                searchInput.value = selected.code ? `${selected.name} (${selected.code})` : selected.name;
            } else if (!hiddenIdInput || !hiddenIdInput.value) {
                searchInput.value = '';
            }
        }, 150);
    });

    if (toggleBtn) {
        toggleBtn.addEventListener('mousedown', function (e) {
            e.preventDefault();
            const dropdown = document.getElementById('barangComboboxDropdown');
            const isOpenForThis = dropdown && dropdown.style.display === 'block' && activeComboboxInput === searchInput;
            if (isOpenForThis) {
                closeBarangCombobox();
            } else {
                searchInput.focus();
                openBarangCombobox(searchInput, true);
            }
        });
    }
}

window.addEventListener('scroll', repositionBarangCombobox, true);
window.addEventListener('resize', repositionBarangCombobox);
document.addEventListener('mousedown', function (e) {
    const dropdown = document.getElementById('barangComboboxDropdown');
    if (!dropdown || dropdown.style.display !== 'block') return;
    if (dropdown.contains(e.target)) return;
    if (activeComboboxInput && e.target.closest('.barang-combobox')) return;
    closeBarangCombobox();
});

function filterBarangCategory(category, btn) {
    activeBarangCategory = category;
    document.querySelectorAll('.category-segment-btn, .barang-filter-chip').forEach(c => c.classList.remove('active'));
    if (btn) btn.classList.add('active');

    const dropdown = document.getElementById('barangComboboxDropdown');
    if (dropdown && dropdown.style.display === 'block' && activeComboboxInput && activeComboboxRow) {
        openBarangCombobox(activeComboboxInput, false);
    }
}
window.filterBarangCategory = filterBarangCategory;
window.selectBarangItem = selectBarangItem;

// =========================================================================
// 3. LOGIKA BARIS PENERIMAAN BARANG, BATCH GENERATOR & KALKULASI
// =========================================================================
let terimaRowIndex = formConfig.selectedPoDetailsCount || window.selectedPoDetailsCount || 1;

function onPoSelected(poId) {
    if (isEditMode) {
        return;
    }
    if (typeof clearTerimaCreateDraft === 'function') {
        clearTerimaCreateDraft();
    }
    const baseUrl = formConfig.createUrl || window.terimaCreateUrl || '/gudang/terima/create';
    if (!poId) {
        window.location.href = baseUrl;
        return;
    }
    window.location.href = baseUrl + '?po_id=' + encodeURIComponent(poId);
}
window.onPoSelected = onPoSelected;

function copyAllRemainingPoQty() {
    document.querySelectorAll('.terima-row').forEach(row => {
        const sisa = parseFloat(row.dataset.sisa || 0);
        if (sisa > 0) {
            const qtyInput = row.querySelector('.item-terima-qty');
            if (qtyInput) qtyInput.value = sisa;
        }
    });
    calculateTotalTerima();
}

function clearAllTerimaQty() {
    document.querySelectorAll('.item-terima-qty').forEach(input => {
        input.value = 0;
    });
    calculateTotalTerima();
}

function addTerimaRow(focusNew = false) {
    const container = document.getElementById('terimaItemsContainer');
    if (!container) return null;

    const template = document.getElementById('terimaRowTemplate');
    let tr;

    if (template) {
        const tempDiv = document.createElement('tbody');
        tempDiv.innerHTML = template.innerHTML
            .replace(/__INDEX__/g, terimaRowIndex)
            .replace(/__NUM__/g, terimaRowIndex + 1);
        tr = tempDiv.firstElementChild;
    } else {
        tr = document.createElement('tr');
        tr.className = 'terima-row';
        tr.dataset.index = terimaRowIndex;
        tr.dataset.sisa = 0;
        tr.dataset.pesan = 0;
        tr.innerHTML = `<td class="row-num">${terimaRowIndex + 1}</td>`;
    }

    container.appendChild(tr);
    terimaRowIndex++;
    updateTerimaRowNumbers();
    initBarangCombobox(tr);
    attachExcelKeyboardEventsTerima(tr);
    calculateTotalTerima();
    if (!isEditMode && typeof saveTerimaCreateDraft === 'function') {
        saveTerimaCreateDraft();
    }

    const searchInput = tr.querySelector('.item-barang-search') || tr.querySelector('.item-barang');
    if (focusNew && searchInput) {
        searchInput.focus();
    }
    return tr;
}

function removeTerimaRow(btn) {
    const rows = document.querySelectorAll('.terima-row');
    if (rows.length <= 1) {
        showTerimaToast({
            type: 'warning',
            title: 'Tidak Dapat Menghapus Baris',
            message: 'Minimal harus ada 1 baris item barang yang diterima.'
        });
        return;
    }
    btn.closest('tr').remove();
    updateTerimaRowNumbers();
    calculateTotalTerima();
    checkAllRowsBatchDuplicate();
    if (!isEditMode && typeof saveTerimaCreateDraft === 'function') {
        saveTerimaCreateDraft();
    }
}

function updateTerimaRowNumbers() {
    document.querySelectorAll('.terima-row').forEach((row, idx) => {
        const numElem = row.querySelector('.row-num');
        if (numElem) numElem.innerText = idx + 1;
    });
}

function updateTerimaSatuanAndBatch(elem, isUserChange = true) {
    if (!elem) return;
    const row = elem.closest('tr');
    if (!row) return;
    const hiddenId = row.querySelector('.item-barang-id')?.value || elem.value;
    const barang = findBarangById(hiddenId);
    selectBarangItem(row, barang, { isUserChange });
}
window.updateTerimaSatuanAndBatch = updateTerimaSatuanAndBatch;

function calculateTotalTerima() {
    let totalBruto = 0;
    let totalReject = 0;
    let totalSubtotalBruto = 0;
    let totalSubtotalNetto = 0;
    let totalPpn = 0;
    let activeItemCount = 0;
    const overPoItems = [];

    document.querySelectorAll('.terima-row').forEach(row => {
        const selectElem = row.querySelector('.item-barang') || row.querySelector('.item-barang-id');
        const terimaInput = row.querySelector('.item-terima-qty');
        const rejectInput = row.querySelector('.item-reject-qty');
        const hargaInput = row.querySelector('.item-harga');

        if (selectElem && selectElem.value) {
            activeItemCount++;
        }

        const terimaQty = Math.max(0, parseFloat(terimaInput?.value) || 0);
        const rejectQty = Math.max(0, parseFloat(rejectInput?.value) || 0);
        const hargaNominal = parseFloat(hargaInput?.value) || 0;
        const netto = Math.max(0, terimaQty - rejectQty);

        // Update netto display di baris
        const nettoDisplay = row.querySelector('.row-netto');
        if (nettoDisplay) {
            nettoDisplay.innerText = netto.toLocaleString('id-ID', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 4
            });
        }

        if (isEditMode) {
            // Badge perbandingan PO pada mode Edit
            const pesanPo = parseFloat(row.dataset.pesan || 0);
            const statusBadgeContainer = row.querySelector('.row-po-status-badge');
            if (statusBadgeContainer && pesanPo > 0) {
                const diff = netto - pesanPo;
                if (diff > 0.001) {
                    statusBadgeContainer.style.display = 'block';
                    statusBadgeContainer.innerHTML = `
                        <span class="badge" style="background: #fffbeb; color: #b45309; border: 1px solid #fde68a; font-size: 0.7rem; font-weight: 700; padding: 1px 6px; border-radius: 4px; display: inline-flex; align-items: center; gap: 3px;" title="Kuantitas fisik melebihi pesanan PO">
                            Over PO (+${diff.toFixed(2)})
                        </span>
                    `;
                } else if (diff < -0.001) {
                    statusBadgeContainer.style.display = 'block';
                    statusBadgeContainer.innerHTML = `
                        <span class="badge" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; font-size: 0.7rem; font-weight: 700; padding: 1px 6px; border-radius: 4px; display: inline-flex; align-items: center; gap: 3px;" title="Penerimaan baru sebagian / kurang dari pesanan PO">
                            Kurang / Parsial (-${Math.abs(diff).toFixed(2)})
                        </span>
                    `;
                } else {
                    statusBadgeContainer.style.display = 'block';
                    statusBadgeContainer.innerHTML = `
                        <span class="badge" style="background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; font-size: 0.7rem; font-weight: 700; padding: 1px 6px; border-radius: 4px; display: inline-flex; align-items: center; gap: 3px;" title="Kuantitas fisik tepat sesuai pesanan PO">
                            Sesuai PO (100%)
                        </span>
                    `;
                }
            }
        } else {
            // Deteksi Over PO pada mode Create
            const sisaPo = parseFloat(row.dataset.sisa || 0);
            const overBadge = row.querySelector('.row-over-po-badge');
            const overDiffText = row.querySelector('.over-diff-text');

            if (sisaPo > 0 && terimaQty > sisaPo) {
                const selisihLebih = Math.round((terimaQty - sisaPo) * 10000) / 10000;
                const persenLebih = ((selisihLebih / sisaPo) * 100).toFixed(1);
                if (overBadge && overDiffText) {
                    overBadge.style.display = 'block';
                    overDiffText.innerText = `+${selisihLebih.toLocaleString('id-ID')} (+${persenLebih}%)`;
                }
                if (terimaInput) {
                    terimaInput.style.borderColor = '#f59e0b';
                    terimaInput.style.backgroundColor = '#fffbeb';
                }
                overPoItems.push({
                    barangNm: row.dataset.barangNm || row.querySelector('.item-barang-name')?.innerText?.trim() || 'Komoditas PO',
                    sisaPo: sisaPo,
                    terimaQty: terimaQty,
                    selisihLebih: selisihLebih,
                    persenLebih: persenLebih
                });
            } else {
                if (overBadge) overBadge.style.display = 'none';
                if (terimaInput && terimaInput.style.borderColor === 'rgb(245, 158, 11)') {
                    terimaInput.style.borderColor = '';
                    terimaInput.style.backgroundColor = '';
                }
            }
        }

        const rowTotalFisik = Math.round(netto * hargaNominal);
        const rowSubtotalCell = row.querySelector('.row-subtotal');
        if (rowSubtotalCell) {
            rowSubtotalCell.innerText = 'Rp ' + rowTotalFisik.toLocaleString('id-ID');
        }

        totalBruto += terimaQty;
        totalReject += rejectQty;
        totalSubtotalBruto += rowTotalFisik;
        totalSubtotalNetto += rowTotalFisik;
    });

    const totalNetto = Math.max(0, totalBruto - totalReject);
    const grandTotal = Math.max(0, totalSubtotalNetto + totalPpn);

    if (!isEditMode) {
        const bannerOverPo = document.getElementById('bannerTerimaOverPo');
        const badgeOverPoCount = document.getElementById('badgeOverPoCount');
        const bannerOverPoText = document.getElementById('bannerTerimaOverPoText');

        if (bannerOverPo) {
            if (overPoItems.length > 0) {
                bannerOverPo.style.display = 'flex';
                if (badgeOverPoCount) badgeOverPoCount.innerText = `${overPoItems.length} Item Over PO`;
                if (bannerOverPoText) {
                    const totalLebih = overPoItems.reduce((acc, curr) => acc + curr.selisihLebih, 0);
                    bannerOverPoText.innerHTML = `Terdapat <strong>${overPoItems.length} barang</strong> dengan kuantitas terima fisik melebihi sisa pesanan PO (Total kelebihan muatan: <strong>+${totalLebih.toLocaleString('id-ID')}</strong>). Stok fisik tetap dicatat 100% akurat sesuai barang riil.`;
                }
            } else {
                bannerOverPo.style.display = 'none';
            }
        }
        window.currentOverPoItems = overPoItems;
    }

    const fmtOpts = { minimumFractionDigits: 2, maximumFractionDigits: isEditMode ? 4 : 2 };

    const brutoDisplay = document.getElementById('totalBrutoQtyDisplay');
    const rejectDisplay = document.getElementById('totalRejectQtyDisplay');
    const nettoDisplay = document.getElementById('totalNettoQtyDisplay');
    const nilaiDisplay = document.getElementById('totalTerimaNilaiDisplay');

    if (brutoDisplay) brutoDisplay.innerText = totalBruto.toLocaleString('id-ID', fmtOpts);
    if (rejectDisplay) rejectDisplay.innerText = totalReject.toLocaleString('id-ID', fmtOpts);
    if (nettoDisplay) nettoDisplay.innerText = totalNetto.toLocaleString('id-ID', fmtOpts);
    if (nilaiDisplay) nilaiDisplay.innerText = 'Rp ' + Math.round(totalSubtotalBruto).toLocaleString('id-ID');

    const topLiveGrandTotal = document.getElementById('topLiveGrandTotal');
    const topLiveItemCount = document.getElementById('topLiveItemCount');
    const sideTotalBruto = document.getElementById('sideTotalBruto');
    const sideTotalAfkir = document.getElementById('sideTotalAfkir');
    const sideTotalNetto = document.getElementById('sideTotalNetto');
    const sideTotalDpp = document.getElementById('sideTotalDpp');
    const sideGrandTotal = document.getElementById('sideGrandTotal');
    const barTotalNetto = document.getElementById('barTotalNetto');
    const barTotalReject = document.getElementById('barTotalReject');
    const barTotalItems = document.getElementById('barTotalItems');
    const barGrandTotal = document.getElementById('barGrandTotal');

    if (topLiveGrandTotal) topLiveGrandTotal.innerText = totalNetto.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' KG';
    if (topLiveItemCount) topLiveItemCount.innerText = activeItemCount + (activeItemCount > 1 ? ' Items' : ' Item');
    if (sideTotalBruto) sideTotalBruto.innerText = totalBruto.toLocaleString('id-ID', fmtOpts) + ' KG';
    if (sideTotalAfkir) sideTotalAfkir.innerText = totalReject.toLocaleString('id-ID', fmtOpts) + ' KG';
    if (sideTotalNetto) sideTotalNetto.innerText = totalNetto.toLocaleString('id-ID', fmtOpts) + ' KG';
    if (sideTotalDpp) sideTotalDpp.innerText = 'Rp ' + Math.round(totalSubtotalBruto).toLocaleString('id-ID');
    if (sideGrandTotal) sideGrandTotal.innerText = 'Rp ' + Math.round(grandTotal).toLocaleString('id-ID');
    if (barTotalNetto) barTotalNetto.innerText = totalNetto.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (barTotalReject) barTotalReject.innerText = totalReject.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (barTotalItems) barTotalItems.innerText = activeItemCount;
    if (barGrandTotal) barGrandTotal.innerText = 'Rp ' + Math.round(grandTotal).toLocaleString('id-ID');
}

function openConfirmOverPoModal(items) {
    const modal = document.getElementById('modalConfirmOverPoTerima');
    const tbody = document.getElementById('overPoItemsListBody');
    if (!modal || !tbody) return;

    tbody.innerHTML = items.map(it => `
        <tr style="border-bottom: 1px solid #f1f5f9;">
            <td style="padding: 0.5rem 0.75rem; font-weight: 600; color: #0f172a;">${escapeHtml(it.barangNm)}</td>
            <td style="padding: 0.5rem 0.75rem; text-align: right; color: #64748b;">${it.sisaPo.toLocaleString('id-ID')}</td>
            <td style="padding: 0.5rem 0.75rem; text-align: right; font-weight: 700; color: #0f172a;">${it.terimaQty.toLocaleString('id-ID')}</td>
            <td style="padding: 0.5rem 0.75rem; text-align: right; font-weight: 700; color: #0f172a;">+${it.selisihLebih.toLocaleString('id-ID')} (+${it.persenLebih}%)</td>
        </tr>
    `).join('');
    modal.style.display = 'flex';
}

function closeConfirmOverPoModal() {
    const modal = document.getElementById('modalConfirmOverPoTerima');
    if (modal) modal.style.display = 'none';
}

function proceedSubmitOverPo() {
    window.isOverPoConfirmed = true;
    closeConfirmOverPoModal();
    submitTerimaAfterConfirmations();
}

window.calculateTotalTerima = calculateTotalTerima;
window.addTerimaRow = addTerimaRow;
window.removeTerimaRow = removeTerimaRow;
window.copyAllRemainingPoQty = copyAllRemainingPoQty;
window.clearAllTerimaQty = clearAllTerimaQty;
window.openConfirmOverPoModal = openConfirmOverPoModal;
window.closeConfirmOverPoModal = closeConfirmOverPoModal;
window.proceedSubmitOverPo = proceedSubmitOverPo;

// =========================================================================
// 4. VALIDASI GLOBAL TOAST + INLINE FIELD ERROR & SUBMIT HANDLER
// =========================================================================
let isTerimaFormSubmitting = false;
let isTerimaSubmitting = false;
let previousMonthConfirmed = false;
let poDiscrepancyConfirmed = false;

function getTerimaFieldErrorAnchor(element) {
    if (!element) return null;
    if (element.id === 'supplier_search_input' && supSearchWrapper) {
        return supSearchWrapper;
    }
    if (element.classList.contains('item-barang-search')) {
        return element.closest('.barang-combobox-input-wrap') || element;
    }
    return element;
}

function clearTerimaFieldError(element) {
    if (!element) return;
    element.classList.remove('po-input-error');
    const anchor = getTerimaFieldErrorAnchor(element);
    if (anchor && anchor.nextElementSibling && anchor.nextElementSibling.classList.contains('po-field-error-msg')) {
        anchor.nextElementSibling.remove();
    }
}

function applyTerimaFieldError(element, message, attachClearListeners = true) {
    if (!element) return;
    element.classList.add('po-input-error');

    const anchor = getTerimaFieldErrorAnchor(element);
    if (anchor) {
        let msgEl = anchor.nextElementSibling;
        if (!msgEl || !msgEl.classList.contains('po-field-error-msg')) {
            msgEl = document.createElement('div');
            msgEl.className = 'po-field-error-msg';
            anchor.insertAdjacentElement('afterend', msgEl);
        }
        msgEl.textContent = message;
    }

    if (attachClearListeners) {
        const clearHandler = function () {
            clearTerimaFieldError(element);
            element.removeEventListener('input', clearHandler);
            element.removeEventListener('change', clearHandler);
            element.removeEventListener('click', clearHandler);
        };
        element.addEventListener('input', clearHandler);
        element.addEventListener('change', clearHandler);
        element.addEventListener('click', clearHandler);
    }
}

function clearAllTerimaValidationErrors() {
    document.querySelectorAll('.po-input-error').forEach(el => el.classList.remove('po-input-error'));
    document.querySelectorAll('.po-field-error-msg').forEach(el => el.remove());
}

function getBatchDupMsgElement(batchInput) {
    if (!batchInput) return null;
    const cell = batchInput.closest('td') || batchInput.parentElement;
    if (!cell) return null;
    let msgEl = cell.querySelector('.batch-dup-msg');
    if (!msgEl) {
        msgEl = document.createElement('div');
        msgEl.className = 'batch-dup-msg';
        msgEl.style.display = 'none';
        batchInput.insertAdjacentElement('afterend', msgEl);
    }
    return msgEl;
}

function setBatchDuplicateState(batchInput, isDuplicate, message) {
    if (!batchInput) return;
    const msgEl = getBatchDupMsgElement(batchInput);
    if (isDuplicate) {
        const text = message || 'Nomor batch sudah digunakan.';
        batchInput.classList.add('is-invalid');
        batchInput.dataset.batchDuplicate = 'true';
        batchInput.dataset.batchDuplicateMsg = text;
        if (msgEl) {
            msgEl.textContent = text;
            msgEl.style.display = 'block';
        }
    } else {
        batchInput.classList.remove('is-invalid');
        delete batchInput.dataset.batchDuplicate;
        delete batchInput.dataset.batchDuplicateMsg;
        if (msgEl) {
            msgEl.textContent = '';
            msgEl.style.display = 'none';
        }
    }
}

function checkLocalBatchDuplicates() {
    const rows = Array.from(document.querySelectorAll('#terimaItemsContainer .terima-row'));
    const buckets = new Map();

    rows.forEach(row => {
        const batchInput = row.querySelector('.item-batch');
        if (!batchInput) return;
        delete batchInput.dataset.localBatchDuplicate;

        const barangId = row.querySelector('.item-barang-id')?.value?.trim()
            || row.querySelector('.item-barang')?.value?.trim()
            || '';
        const batchNo = batchInput.value.trim();

        if (!barangId || !batchNo || batchNo.endsWith('-') || batchNo.includes('/')) {
            return;
        }

        const key = barangId + '|' + batchNo.toLowerCase();
        if (!buckets.has(key)) {
            buckets.set(key, []);
        }
        buckets.get(key).push(batchInput);
    });

    const localDupInputs = new Set();
    buckets.forEach(inputs => {
        if (inputs.length > 1) {
            inputs.forEach(inp => {
                inp.dataset.localBatchDuplicate = 'true';
                localDupInputs.add(inp);
                setBatchDuplicateState(inp, true, 'Duplikat nomor batch pada baris lain di formulir ini.');
            });
        }
    });

    return localDupInputs;
}

const batchDupCheckTimers = new WeakMap();
const batchDupCheckSeq = new WeakMap();

async function checkRowBatchDuplicate(row) {
    if (!row) return;
    const batchInput = row.querySelector('.item-batch');
    if (!batchInput) return;

    checkLocalBatchDuplicates();
    if (batchInput.dataset.localBatchDuplicate === 'true') {
        return;
    }

    const gudangId = document.getElementById('gudang_id')?.value?.trim() || '';
    const barangId = row.querySelector('.item-barang-id')?.value?.trim()
        || row.querySelector('.item-barang')?.value?.trim()
        || '';
    const batchNo = batchInput.value.trim();
    const gradeCd = row.querySelector('.po-grade-select')?.value?.trim() || 'BAIK';

    if (!gudangId || !barangId || !batchNo || batchNo.endsWith('-') || batchNo.includes('/')) {
        setBatchDuplicateState(batchInput, false, '');
        return;
    }

    const checkUrl = window.terimaFormConfig?.checkBatchDuplicateUrl || '/ajax/check-batch-duplicate';
    const nextSeq = (batchDupCheckSeq.get(batchInput) || 0) + 1;
    batchDupCheckSeq.set(batchInput, nextSeq);

    try {
        const params = new URLSearchParams({
            gudang_id: gudangId,
            barang_id: barangId,
            batch_no: batchNo,
            grade_cd: gradeCd,
        });
        if (window.isEditMode && window.terimaId) {
            params.set('exclude_terima_id', String(window.terimaId));
        }

        const resp = await fetch(`${checkUrl}?${params.toString()}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        if (!resp.ok) return;
        const data = await resp.json();

        // Abaikan response usang jika user sudah mengetik ulang
        if (batchDupCheckSeq.get(batchInput) !== nextSeq) return;

        checkLocalBatchDuplicates();
        if (batchInput.dataset.localBatchDuplicate === 'true') return;

        if (data && data.exists) {
            setBatchDuplicateState(batchInput, true, data.message || 'Nomor batch sudah terdaftar.');
        } else {
            setBatchDuplicateState(batchInput, false, '');
        }
    } catch (err) {
        // Jangan blokir UI jika request jaringan gagal sementara
    }
}

function checkAllRowsBatchDuplicate() {
    checkLocalBatchDuplicates();
    document.querySelectorAll('#terimaItemsContainer .terima-row').forEach(row => {
        checkRowBatchDuplicate(row);
    });
}

function validateTerimaForm() {
    clearAllTerimaValidationErrors();
    checkLocalBatchDuplicates();
    const errors = [];
    const fieldsToMark = [];

    // 1. Tanggal Terima
    const terimaTglEl = document.getElementById('terima_tgl');
    if (!terimaTglEl || !terimaTglEl.value.trim()) {
        const msg = 'Tanggal masuk fisik barang ke gudang wajib diisi.';
        errors.push(msg);
        if (terimaTglEl) {
            applyTerimaFieldError(terimaTglEl, 'Tanggal masuk wajib diisi.');
            fieldsToMark.push(terimaTglEl);
        }
    }

    // 2. Nomor GRN
    const terimaNoEl = document.getElementById('terima_no');
    if (!terimaNoEl || !terimaNoEl.value.trim()) {
        const msg = 'Nomor GRN wajib diisi.';
        errors.push(msg);
        if (terimaNoEl) {
            applyTerimaFieldError(terimaNoEl, 'Nomor GRN wajib diisi.');
            fieldsToMark.push(terimaNoEl);
        }
    }

    // 3. Supplier
    const supplierIdEl = document.getElementById('supplier_id');
    const isSupplierSelected = (supplierIdEl && supplierIdEl.value.trim() !== '') ||
        (selectedSupCard && selectedSupCard.style.display !== 'none');
    if (!isSupplierSelected) {
        errors.push('Supplier pengirim wajib dipilih.');
        if (supSearchInput) {
            applyTerimaFieldError(supSearchInput, 'Supplier wajib dipilih.');
            fieldsToMark.push(supSearchInput);
        }
    }

    // 4. Gudang Masuk
    const gudangIdEl = document.getElementById('gudang_id');
    if (!gudangIdEl || !gudangIdEl.value.trim()) {
        errors.push('Gudang lokasi penerima wajib dipilih.');
        if (gudangIdEl) {
            applyTerimaFieldError(gudangIdEl, 'Gudang penerima wajib dipilih.');
            fieldsToMark.push(gudangIdEl);
        }
    }

    // 5. Baris Item Barang (suratjalan_no opsional, tidak dipaksa wajib)
    const rows = document.querySelectorAll('#terimaItemsContainer .terima-row');
    if (rows.length === 0) {
        errors.push('Minimal harus ada 1 baris item komoditas barang yang diterima.');
    } else {
        let hasValidRow = false;
        rows.forEach((row, idx) => {
            const rowNumber = idx + 1;
            const barangSelect = row.querySelector('.item-barang-id') || row.querySelector('.item-barang');
            const barangSearchInput = row.querySelector('.item-barang-search');
            const qtyInput = row.querySelector('.item-terima-qty');
            const rejectInput = row.querySelector('.item-reject-qty');
            const batchInput = row.querySelector('.item-batch');

            const barangIdVal = barangSelect ? barangSelect.value.trim() : '';
            const qtyVal = parseFloat(qtyInput ? qtyInput.value : 0) || 0;
            const rejectVal = parseFloat(rejectInput ? rejectInput.value : 0) || 0;

            if (!barangIdVal) {
                errors.push(`Baris ke-${rowNumber}: Komoditas barang wajib dipilih.`);
                const errorTarget = barangSearchInput || barangSelect;
                if (errorTarget) {
                    applyTerimaFieldError(errorTarget, 'Pilih komoditas barang.');
                    fieldsToMark.push(errorTarget);
                }
            }

            if (qtyVal <= 0 && rejectVal <= 0) {
                errors.push(`Baris ke-${rowNumber}: Kuantitas fisik terima wajib lebih besar dari 0.`);
                if (qtyInput) {
                    applyTerimaFieldError(qtyInput, 'Qty wajib > 0.');
                    fieldsToMark.push(qtyInput);
                }
            }

            if (barangIdVal && batchInput) {
                const batchVal = batchInput.value.trim();
                if (batchVal.includes('/')) {
                    errors.push(`Baris ke-${rowNumber}: Nomor batch tidak boleh mengandung karakter '/' (slash).`);
                    applyTerimaFieldError(batchInput, "Nomor batch tidak boleh mengandung '/'.");
                    fieldsToMark.push(batchInput);
                } else if (qtyVal > 0 && (!batchVal || batchVal.endsWith('-'))) {
                    errors.push(`Baris ke-${rowNumber}: Nomor batch fisik supplier wajib diisi lengkap.`);
                    applyTerimaFieldError(batchInput, 'Lengkapi nomor batch.');
                    fieldsToMark.push(batchInput);
                } else if (batchInput.dataset.localBatchDuplicate === 'true') {
                    const dupMsg = 'Duplikat nomor batch untuk komoditas yang sama dalam 1 dokumen GRN.';
                    errors.push(`Baris ke-${rowNumber}: ${dupMsg}`);
                    setBatchDuplicateState(batchInput, true, dupMsg);
                    applyTerimaFieldError(batchInput, dupMsg, false);
                    fieldsToMark.push(batchInput);
                } else if (batchInput.dataset.batchDuplicate === 'true') {
                    const dupMsg = batchInput.dataset.batchDuplicateMsg || 'Nomor batch sudah terdaftar di stok atau penerimaan aktif lain.';
                    errors.push(`Baris ke-${rowNumber}: ${dupMsg}`);
                    applyTerimaFieldError(batchInput, dupMsg, false);
                    fieldsToMark.push(batchInput);
                }
            }

            if (barangIdVal && (qtyVal > 0 || rejectVal > 0)) {
                hasValidRow = true;
            }
        });

        if (!hasValidRow && errors.length === 0) {
            errors.push('Minimal harus ada 1 item barang dengan kuantitas fisik terima > 0.');
        }
    }

    if (errors.length > 0) {
        showTerimaToast({
            type: 'error',
            title: 'Terdapat ' + errors.length + ' data yang belum lengkap:',
            items: errors,
            duration: 7000
        });

        if (fieldsToMark.length > 0) {
            try {
                fieldsToMark[0].focus();
            } catch (err) {}
        }
        return false;
    }

    return true;
}

function lockTerimaSubmitButtons() {
    isTerimaFormSubmitting = true;
    const submitBtns = document.querySelectorAll('#btnSubmitTerima, .btn-dock-submit, .btn-save, button[type="submit"]');
    submitBtns.forEach(btn => {
        btn.classList.add('is-loading');
        btn.disabled = true;
        const textSpan = btn.querySelector('#btnSubmitTerimaText') || btn.querySelector('span');
        if (textSpan) {
            textSpan.textContent = isEditMode ? 'Menyimpan Perubahan...' : 'Menyimpan Dokumen...';
        }
    });
}

function unlockTerimaSubmitButtons() {
    isTerimaFormSubmitting = false;
    isTerimaSubmitting = false;
    const submitBtns = document.querySelectorAll('#btnSubmitTerima, .btn-dock-submit, .btn-save, button[type="submit"]');
    submitBtns.forEach(btn => {
        btn.classList.remove('is-loading');
        btn.disabled = false;
        const textSpan = btn.querySelector('#btnSubmitTerimaText');
        if (textSpan) {
            textSpan.textContent = isEditMode ? 'Simpan Perubahan Penerimaan' : 'Simpan Penerimaan Fisik';
        }
    });
}

// =========================================================================
// 5. EDIT MODE: DIRTY CHECK & PO DISCREPANCY MODAL
// =========================================================================
let initialTerimaSerialized = '';
let initialTerimaEditSnapshot = null;

function getTerimaFormSerialized() {
    const form = document.getElementById('formTerima');
    if (!form) return '';
    try {
        const formData = new FormData(form);
        formData.delete('_token');
        formData.delete('_method');
        formData.delete('alasan_edit');
        formData.delete('catatan_lengkap_display');
        return new URLSearchParams(formData).toString();
    } catch (e) {
        return '';
    }
}

function captureTerimaEditFormSnapshot() {
    const supId = document.getElementById('supplier_id')?.value?.trim() || '';
    const supName = document.getElementById('disp_sup_name')?.innerText?.trim().toLowerCase() || '';

    const header = {
        terima_tgl: document.getElementById('terima_tgl')?.value?.trim() || '',
        terima_no: document.getElementById('terima_no')?.value?.trim() || '',
        supplier_id: supId,
        supplier_nm: supName,
        gudang_id: document.getElementById('gudang_id')?.value?.trim() || '',
        suratjalan_no: document.getElementById('suratjalan_no')?.value?.trim() || '',
        tgl_batas_retur: document.getElementById('tgl_batas_retur')?.value?.trim() || '',
        catatan_txt: document.getElementById('catatan_txt')?.value?.trim() || '',
    };

    const items = [];
    document.querySelectorAll('#terimaItemsContainer tr.terima-row').forEach(r => {
        const bId = r.querySelector('.item-barang-id')?.value || r.querySelector('.item-barang')?.value || '';
        const batch = r.querySelector('.item-batch')?.value?.trim() || '';
        const exp = r.querySelector('input[name*="[expired_tgl]"]')?.value?.trim() || '';
        const grade = r.querySelector('select[name*="[grade_cd]"]')?.value?.trim() || '';
        const tQty = parseFloat(r.querySelector('.item-terima-qty')?.value) || 0;
        const rQty = parseFloat(r.querySelector('.item-reject-qty')?.value) || 0;

        items.push({
            barang_id: String(bId).trim(),
            batch_no: batch,
            expired_tgl: exp,
            grade_cd: grade,
            terima_qty: Math.round(tQty * 10000) / 10000,
            reject_qty: Math.round(rQty * 10000) / 10000
        });
    });

    return { header, items };
}

function isTerimaEditFormDirty() {
    const currentSerialized = getTerimaFormSerialized();
    if (initialTerimaSerialized && currentSerialized) {
        return currentSerialized !== initialTerimaSerialized;
    }
    if (!initialTerimaEditSnapshot) return false;

    const current = captureTerimaEditFormSnapshot();
    const init = initialTerimaEditSnapshot;

    if (current.header.terima_tgl !== init.header.terima_tgl) return true;
    if (current.header.terima_no !== init.header.terima_no) return true;
    if (current.header.gudang_id !== init.header.gudang_id) return true;
    if (current.header.suratjalan_no !== init.header.suratjalan_no) return true;
    if (current.header.tgl_batas_retur !== init.header.tgl_batas_retur) return true;
    if (current.header.catatan_txt !== init.header.catatan_txt) return true;
    if (current.header.supplier_id !== init.header.supplier_id) {
        if (!current.header.supplier_nm || !init.header.supplier_nm || current.header.supplier_nm !== init.header.supplier_nm) {
            return true;
        }
    }
    if (current.items.length !== init.items.length) return true;
    for (let i = 0; i < current.items.length; i++) {
        const c = current.items[i];
        const o = init.items[i];
        if (c.barang_id !== o.barang_id || c.batch_no !== o.batch_no || c.expired_tgl !== o.expired_tgl || c.grade_cd !== o.grade_cd) return true;
        if (Math.abs(c.terima_qty - o.terima_qty) > 0.0001 || Math.abs(c.reject_qty - o.reject_qty) > 0.0001) return true;
    }
    return false;
}

function getPoDiscrepancies() {
    const discrepancies = [];
    document.querySelectorAll('.terima-row').forEach(row => {
        const pesanPo = parseFloat(row.dataset.pesan || 0);
        if (pesanPo <= 0) return;

        const namaBarang = row.querySelector('.item-barang-name')?.innerText?.trim() ||
            row.querySelector('.item-barang-search')?.value?.trim() ||
            (row.querySelector('.item-barang option:checked')?.text?.trim() || 'Barang');
        const satuan = row.querySelector('.row-satuan')?.innerText?.trim() || 'Satuan';
        const terimaQty = Math.max(0, parseFloat(row.querySelector('.item-terima-qty')?.value) || 0);
        const rejectQty = Math.max(0, parseFloat(row.querySelector('.item-reject-qty')?.value) || 0);
        const netto = Math.max(0, terimaQty - rejectQty);
        const diff = netto - pesanPo;

        if (diff > 0.001) {
            discrepancies.push({ nama: namaBarang, satuan, pesanPo, netto, diff, tipe: 'OVER' });
        } else if (diff < -0.001) {
            discrepancies.push({ nama: namaBarang, satuan, pesanPo, netto, diff, tipe: 'PARSIAL' });
        }
    });
    return discrepancies;
}

function openConfirmPoDiscrepancyModal(discrepancies) {
    const modal = document.getElementById('modalConfirmPoDiscrepancyTerima');
    const tbody = document.getElementById('poDiscrepancyItemsListBody');
    const modalTitle = document.getElementById('poDiscrepancyModalTitle');
    const modalSubtitle = document.getElementById('poDiscrepancyModalSubtitle');
    const btnProceed = document.getElementById('btnProceedPoDiscrepancy');

    if (!modal || !tbody) return;

    const hasOver = discrepancies.some(d => d.tipe === 'OVER');
    const hasUnder = discrepancies.some(d => d.tipe === 'PARSIAL');
    const setBtnText = (label) => {
        if (!btnProceed) return;
        const span = btnProceed.querySelector('span');
        if (span) span.innerText = label;
        else btnProceed.innerText = label;
    };

    if (hasOver && !hasUnder) {
        if (modalTitle) modalTitle.innerText = 'Konfirmasi Penerimaan Over PO';
        if (modalSubtitle) modalSubtitle.innerText = 'Kuantitas fisik diterima melebihi pesanan Purchase Order';
        setBtnText('Lanjutkan Simpan Over PO');
    } else if (hasUnder && !hasOver) {
        if (modalTitle) modalTitle.innerText = 'Konfirmasi Penerimaan Parsial (Kurang dari PO)';
        if (modalSubtitle) modalSubtitle.innerText = 'Kuantitas fisik diterima baru sebagian / belum lengkap dari pesanan PO';
        setBtnText('Lanjutkan Simpan Penerimaan Parsial');
    } else {
        if (modalTitle) modalTitle.innerText = 'Konfirmasi Penyesuaian Kuantitas PO';
        if (modalSubtitle) modalSubtitle.innerText = 'Terdapat penerimaan yang melebihi (Over) dan kurang dari (Parsial) pesanan PO';
        setBtnText('Lanjutkan Simpan Perubahan');
    }

    tbody.innerHTML = discrepancies.map(d => {
        const badgeHtml = d.tipe === 'OVER'
            ? `<span class="mcpm-badge-neutral">Over PO (+${d.diff.toFixed(2)} ${escapeHtml(d.satuan)})</span>`
            : `<span class="mcpm-badge-neutral">Kurang (-${Math.abs(d.diff).toFixed(2)} ${escapeHtml(d.satuan)})</span>`;
        return `
            <tr style="border-bottom: 1px solid #e2e8f0;">
                <td style="padding: 0.55rem 0.75rem; font-weight:600; color:#0f172a;">${escapeHtml(d.nama)}</td>
                <td style="padding: 0.55rem 0.75rem; text-align:right; font-family:monospace; color:#475569;">${d.pesanPo.toLocaleString('id-ID', { minimumFractionDigits: 2 })} ${escapeHtml(d.satuan)}</td>
                <td style="padding: 0.55rem 0.75rem; text-align:right; font-family:monospace; font-weight:700; color:#0f172a;">${d.netto.toLocaleString('id-ID', { minimumFractionDigits: 2 })} ${escapeHtml(d.satuan)}</td>
                <td style="padding: 0.55rem 0.75rem; text-align:right;">${badgeHtml}</td>
            </tr>
        `;
    }).join('');

    openModal('modalConfirmPoDiscrepancyTerima');
}

function closeConfirmPoDiscrepancyModal() {
    closeModal('modalConfirmPoDiscrepancyTerima');
}
window.closeConfirmPoDiscrepancyModal = closeConfirmPoDiscrepancyModal;

function proceedSubmitPoDiscrepancy() {
    poDiscrepancyConfirmed = true;
    closeConfirmPoDiscrepancyModal();
    submitTerimaAfterConfirmations();
}
window.proceedSubmitPoDiscrepancy = proceedSubmitPoDiscrepancy;

// =========================================================================
// 6. PREVIOUS MONTH & MANUAL SEQUENCE PROTECTION + UNIFIED SUBMIT
// =========================================================================
function formatTanggalIndo(dateStr) {
    if (!dateStr) return '-';
    const months = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    const parts = dateStr.split('-');
    if (parts.length === 3) {
        const d = parseInt(parts[2], 10);
        const m = parseInt(parts[1], 10) - 1;
        const y = parts[0];
        if (!isNaN(d) && !isNaN(m) && m >= 0 && m < 12) {
            return `${d} ${months[m]} ${y}`;
        }
    }
    return dateStr;
}

function normalizeDocNoSequence(rawVal, baselineDocNo) {
    const trimmed = String(rawVal ?? '').trim();
    if (!trimmed) return trimmed;

    const slashMatch = trimmed.match(/^(\d+)\/(.+)$/);
    if (slashMatch) {
        const digits = slashMatch[1];
        const rest = slashMatch[2];
        if (digits === '') return trimmed;
        const num = parseInt(digits, 10);
        if (isNaN(num) || num < 0) return trimmed;
        const paddedSeq = String(num).padStart(3, '0');
        return `${paddedSeq}/${rest}`;
    }

    if (/^\d+$/.test(trimmed)) {
        const baselineTrimmed = String(baselineDocNo ?? '').trim();
        const baselineMatch = baselineTrimmed.match(/^\d+\/(.+)$/);
        if (baselineMatch && baselineMatch[1]) {
            const num = parseInt(trimmed, 10);
            if (!isNaN(num) && num >= 0) {
                const paddedSeq = String(num).padStart(3, '0');
                return `${paddedSeq}/${baselineMatch[1]}`;
            }
        }
    }

    return trimmed;
}

function normalizeTerimaNoInputValue() {
    const terimaNoInput = document.getElementById('terima_no');
    if (!terimaNoInput || terimaNoInput.readOnly || terimaNoInput.disabled) return;
    const baselineNo = lastSystemSuggestedTerimaNo || formConfig.originalTerimaNo || '';
    const normalized = normalizeDocNoSequence(terimaNoInput.value, baselineNo);
    if (normalized !== terimaNoInput.value) {
        terimaNoInput.value = normalized;
    }
}

function parseTerimaNoParts(val) {
    if (!val) return null;
    const match = val.trim().match(/^(\d+)\/GRN\/([A-Z0-9-]+)\/(\d{1,2})\/(\d{2,4})$/i);
    if (match) {
        const rawYear = match[4];
        const year2 = rawYear.length === 4 ? rawYear.slice(-2) : rawYear.padStart(2, '0');
        return {
            seq: match[1],
            entity: match[2].toUpperCase(),
            month: match[3].padStart(2, '0'),
            year: year2,
        };
    }
    return null;
}

let lastSystemSuggestedTerimaNo = '';
let currentModalHasDateWarning = false;

function updateTerimaNoHelperUI() {
    if (isEditMode) return;
    const terimaNoInput = document.getElementById('terima_no');
    const terimaNoHelp = document.getElementById('terima_no_help');
    if (!terimaNoInput || !terimaNoHelp) return;

    const currentVal = terimaNoInput.value.trim();
    const baselineNo = lastSystemSuggestedTerimaNo || '';

    const infoIconSvg = `<svg class="po-no-help-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`;
    const checkIconSvg = `<svg class="po-no-help-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>`;
    const refreshIconSvg = `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>`;

    if (!currentVal) {
        terimaNoHelp.style.display = 'block';
        terimaNoHelp.innerHTML = `<div class="po-no-help-row po-no-help-row--error">${infoIconSvg}<span class="po-no-help-label">Nomor GRN wajib diisi.</span></div>`;
        return;
    }

    const currentParts = parseTerimaNoParts(currentVal);
    const suggestedParts = parseTerimaNoParts(baselineNo);

    if (currentParts && suggestedParts && currentParts.seq !== suggestedParts.seq) {
        terimaNoHelp.style.display = 'block';
        terimaNoHelp.innerHTML = `
            <div class="po-no-help-row" title="Nomor urut diubah manual menjadi ${escapeHtml(currentParts.seq)} (Rekomendasi sistem: ${escapeHtml(suggestedParts.seq)}). Konfirmasi akan diminta saat menyimpan.">
                ${infoIconSvg}
                <span class="po-no-help-label">Manual: <span class="po-no-help-code">${escapeHtml(currentParts.seq)}</span> <span class="po-no-help-muted">(Saran: <span class="po-no-help-code">${escapeHtml(suggestedParts.seq)}</span>)</span></span>
                <button type="button" class="po-no-help-btn" onclick="window.resetTerimaNoToSuggested()" title="Kembalikan ke rekomendasi sistem (${escapeHtml(baselineNo)})">${refreshIconSvg}<span>Pakai ${escapeHtml(suggestedParts.seq)}</span></button>
            </div>
        `;
        terimaNoInput.style.borderColor = '#94a3b8';
        return;
    }

    if (baselineNo && currentVal !== baselineNo) {
        const resetLabel = suggestedParts ? suggestedParts.seq : baselineNo;
        terimaNoHelp.style.display = 'block';
        terimaNoHelp.innerHTML = `
            <div class="po-no-help-row" title="Nomor GRN diubah manual dari rekomendasi sistem (${escapeHtml(baselineNo)}).">
                ${infoIconSvg}
                <span class="po-no-help-label">Manual: <span class="po-no-help-code">${escapeHtml(currentVal)}</span> <span class="po-no-help-muted">(Saran: <span class="po-no-help-code">${escapeHtml(baselineNo)}</span>)</span></span>
                <button type="button" class="po-no-help-btn" onclick="window.resetTerimaNoToSuggested()" title="Kembalikan ke rekomendasi sistem (${escapeHtml(baselineNo)})">${refreshIconSvg}<span>Pakai ${escapeHtml(resetLabel)}</span></button>
            </div>
        `;
        terimaNoInput.style.borderColor = '#94a3b8';
        return;
    }

    terimaNoInput.style.borderColor = '';
    if (baselineNo) {
        terimaNoHelp.style.display = 'block';
        terimaNoHelp.innerHTML = `
            <div class="po-no-help-row" title="Nomor GRN sesuai rekomendasi sistem: ${escapeHtml(baselineNo)}">
                ${checkIconSvg}
                <span class="po-no-help-label">Otomatis sistem</span>
            </div>
        `;
    } else {
        terimaNoHelp.style.display = 'none';
    }
}

function resetTerimaNoToSuggested() {
    const terimaNoInput = document.getElementById('terima_no');
    const targetNo = lastSystemSuggestedTerimaNo || '';
    if (!terimaNoInput || !targetNo) return;
    terimaNoInput.value = targetNo;
    clearTerimaFieldError(terimaNoInput);
    updateTerimaNoHelperUI();
}
window.resetTerimaNoToSuggested = resetTerimaNoToSuggested;

function openPreviousMonthModal(options) {
    const modal = document.getElementById('modalConfirmPreviousMonth');
    if (!modal) return;
    const elTerimaNo = document.getElementById('mcpmTerimaNo');
    const elTerimaTgl = document.getElementById('mcpmTerimaTgl');
    const elTitle = document.getElementById('mcpmTitle');
    const elSubtitle = document.getElementById('mcpmSubtitle');
    const elContent = document.getElementById('mcpmAlertContent');
    const elQuestion = document.getElementById('mcpmQuestion');

    if (elTerimaNo) elTerimaNo.textContent = options.terimaNo || '-';
    if (elTerimaTgl) elTerimaTgl.textContent = formatTanggalIndo(options.terimaTgl);
    if (elTitle) elTitle.textContent = options.title || 'Peringatan Dokumen Penerimaan (GRN)';
    if (elSubtitle) elSubtitle.textContent = options.subtitle || 'Perhatian khusus penomoran dokumen & periode pembukuan stok';
    if (elContent) elContent.innerHTML = options.contentHtml || '';
    if (elQuestion) elQuestion.textContent = options.question || 'Apakah Anda yakin ingin melanjutkan penyimpanan?';

    const btnUseSuggested = document.getElementById('btnUseSuggestedTerimaNo');
    const btnUseSuggestedLabel = document.getElementById('btnUseSuggestedTerimaNoLabel');
    currentModalHasDateWarning = Boolean(options.hasDateWarning);
    if (btnUseSuggested) {
        if (options.suggestedTerimaNo) {
            btnUseSuggested.dataset.suggestedTerimaNo = options.suggestedTerimaNo;
            if (btnUseSuggestedLabel) {
                btnUseSuggestedLabel.textContent = `Pakai ${options.suggestedTerimaNo} & Simpan`;
            }
            btnUseSuggested.style.display = 'inline-flex';
        } else {
            btnUseSuggested.dataset.suggestedTerimaNo = '';
            if (btnUseSuggestedLabel) {
                btnUseSuggestedLabel.textContent = 'Pakai Nomor Sistem & Simpan';
            }
            btnUseSuggested.style.display = 'none';
        }
    }

    modal.style.display = 'flex';
}

function closePreviousMonthModal() {
    const modal = document.getElementById('modalConfirmPreviousMonth');
    if (modal) modal.style.display = 'none';
}
window.closePreviousMonthModal = closePreviousMonthModal;

function checkAndHandlePreviousMonthOrManualSeq() {
    if (previousMonthConfirmed) return false;

    const terimaTglVal = document.getElementById('terima_tgl')?.value || '';
    const terimaNoVal = document.getElementById('terima_no')?.value?.trim() || '';
    const currentServerYM = formConfig.currentServerYearMonth || window.currentServerYearMonth || (new Date().toISOString().slice(0, 7));

    const docYM = terimaTglVal ? terimaTglVal.slice(0, 7) : '';
    const isPreviousMonth = Boolean(docYM && docYM < currentServerYM);
    const isFutureMonth = Boolean(docYM && docYM > currentServerYM);

    const currentParts = parseTerimaNoParts(terimaNoVal);
    const suggestedParts = parseTerimaNoParts(lastSystemSuggestedTerimaNo);
    const isManualSequence = !isEditMode && Boolean(currentParts && suggestedParts && (currentParts.seq !== suggestedParts.seq));

    if (!isPreviousMonth && !isFutureMonth && !isManualSequence) {
        return false;
    }

    let title = '';
    let subtitle = '';
    const alerts = [];

    if (isPreviousMonth && isManualSequence) {
        title = 'Peringatan: Periode Sebelumnya & Nomor Urut Manual';
        subtitle = 'Dua penyesuaian khusus terdeteksi pada dokumen penerimaan barang ini';
    } else if (isFutureMonth && isManualSequence) {
        title = 'Peringatan: Periode Bulan Mendatang & Nomor Urut Manual';
        subtitle = 'Dua penyesuaian khusus terdeteksi pada dokumen penerimaan barang ini';
    } else if (isPreviousMonth) {
        title = isEditMode ? 'Konfirmasi Perubahan Dokumen Periode Sebelumnya' : 'Konfirmasi Dokumen Periode Bulan Sebelumnya';
        subtitle = 'Dokumen penerimaan ditujukan untuk periode bulan yang telah lewat';
    } else if (isFutureMonth) {
        title = 'Konfirmasi Dokumen Periode Bulan Mendatang';
        subtitle = 'Tanggal penerimaan ditujukan untuk periode bulan yang akan datang';
    } else {
        title = 'Peringatan: Nomor Urut GRN Telah Diubah Manual';
        subtitle = 'Nomor urut berbeda dari rekomendasi otomatis sistem';
    }

    const activePeriodLabel = formatTanggalIndo(`${currentServerYM}-01`).replace(/^\d+\s+/, '');

    if (isPreviousMonth) {
        const idx = alerts.length + 1;
        alerts.push(
            `<div class="mcpm-alert-item">` +
            `<strong>${idx}. Periode Bulan Sebelumnya:</strong> Dokumen GRN ini bertanggal <strong>${escapeHtml(formatTanggalIndo(terimaTglVal))}</strong>, sedangkan periode aktif saat ini adalah <strong>${escapeHtml(activePeriodLabel)}</strong>. Perubahan atau penambahan penerimaan pada periode lalu dapat berdampak pada saldo stok, mutasi kartu stok, serta laporan penutupan buku (closing).` +
            `</div>`
        );
    }

    if (isFutureMonth) {
        const idx = alerts.length + 1;
        alerts.push(
            `<div class="mcpm-alert-item">` +
            `<strong>${idx}. Periode Bulan Mendatang:</strong> Dokumen GRN ini bertanggal <strong>${escapeHtml(formatTanggalIndo(terimaTglVal))}</strong>, sedangkan periode aktif berjalan saat ini adalah <strong>${escapeHtml(activePeriodLabel)}</strong>. Pastikan pencatatan penerimaan barang untuk periode bulan yang akan datang sudah sesuai dengan jadwal kedatangan.` +
            `</div>`
        );
    }

    if (isManualSequence) {
        const prefix = alerts.length > 0 ? `${alerts.length + 1}. ` : '';
        alerts.push(
            `<div class="mcpm-alert-item">` +
            `<strong>${prefix}Nomor Urut Manual:</strong> Anda memasukkan nomor urut <strong>${escapeHtml(currentParts.seq)}</strong> (dokumen: <code class="mcpm-code">${escapeHtml(terimaNoVal)}</code>), sedangkan nomor urut otomatis yang disarankan sistem untuk periode ini adalah <strong>${escapeHtml(suggestedParts.seq)}</strong> (dokumen: <code class="mcpm-code">${escapeHtml(lastSystemSuggestedTerimaNo)}</code>). Mengubah nomor urut manual dapat menimbulkan nomor loncat atau potensi duplikasi arsip di masa mendatang.` +
            `</div>`
        );
    }

    openPreviousMonthModal({
        terimaNo: terimaNoVal,
        terimaTgl: terimaTglVal,
        title: title,
        subtitle: subtitle,
        contentHtml: alerts.join(''),
        question: 'Apakah Anda yakin data penerimaan barang sudah benar dan ingin tetap melanjutkan penyimpanan dokumen GRN ini?',
        hasDateWarning: Boolean(isPreviousMonth || isFutureMonth),
        suggestedTerimaNo: (isManualSequence && lastSystemSuggestedTerimaNo) ? lastSystemSuggestedTerimaNo : ''
    });

    const btnUseSuggested = document.getElementById('btnUseSuggestedTerimaNo');
    if (btnUseSuggested) {
        btnUseSuggested.onclick = function () {
            const form = document.getElementById('formTerima');
            const terimaNoInput = document.getElementById('terima_no');
            const targetTerimaNo = lastSystemSuggestedTerimaNo || btnUseSuggested.dataset.suggestedTerimaNo || '';
            if (!form || !terimaNoInput || !targetTerimaNo) return;

            terimaNoInput.value = targetTerimaNo;
            clearTerimaFieldError(terimaNoInput);
            updateTerimaNoHelperUI();
            closePreviousMonthModal();

            if (!currentModalHasDateWarning) {
                previousMonthConfirmed = true;
                isTerimaSubmitting = true;
                if (!isEditMode) {
                    clearTerimaCreateDraft();
                }
                lockTerimaSubmitButtons();
                form.submit();
            } else {
                previousMonthConfirmed = false;
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            }
        };
    }

    const btnConfirm = document.getElementById('btnConfirmSubmitPreviousMonth');
    if (btnConfirm) {
        btnConfirm.onclick = function () {
            previousMonthConfirmed = true;
            closePreviousMonthModal();
            submitTerimaAfterConfirmations();
        };
    }

    return true;
}

function submitTerimaAfterConfirmations() {
    const form = document.getElementById('formTerima');
    if (!form) return;

    if (isEditMode && !poDiscrepancyConfirmed) {
        const discrepancies = getPoDiscrepancies();
        if (discrepancies.length > 0) {
            openConfirmPoDiscrepancyModal(discrepancies);
            return;
        }
    }

    if (!isEditMode && !window.isOverPoConfirmed && window.currentOverPoItems && window.currentOverPoItems.length > 0) {
        openConfirmOverPoModal(window.currentOverPoItems);
        return;
    }

    if (checkAndHandlePreviousMonthOrManualSeq()) {
        return;
    }

    // Semua validasi & konfirmasi lolos: bersihkan draft dan kunci tombol submit
    isTerimaSubmitting = true;
    if (!isEditMode) {
        clearTerimaCreateDraft();
    }
    lockTerimaSubmitButtons();
    form.submit();
}

function handleTerimaFormSubmit(e) {
    if (isTerimaFormSubmitting || isTerimaSubmitting) {
        if (e) e.preventDefault();
        return false;
    }

    normalizeTerimaNoInputValue();
    updateTerimaNoHelperUI();

    if (!validateTerimaForm()) {
        if (e) e.preventDefault();
        return false;
    }

    if (isEditMode && !isTerimaEditFormDirty()) {
        if (e) e.preventDefault();
        showTerimaToast({
            type: 'info',
            title: 'Tidak Ada Perubahan Data',
            message: 'Seluruh data dokumen Penerimaan Barang sama dengan data awal. Tidak ada perubahan yang perlu disimpan.'
        });
        return false;
    }

    if (isEditMode && !poDiscrepancyConfirmed) {
        const discrepancies = getPoDiscrepancies();
        if (discrepancies.length > 0) {
            if (e) e.preventDefault();
            openConfirmPoDiscrepancyModal(discrepancies);
            return false;
        }
    }

    if (!isEditMode && !window.isOverPoConfirmed && window.currentOverPoItems && window.currentOverPoItems.length > 0) {
        if (e) e.preventDefault();
        openConfirmOverPoModal(window.currentOverPoItems);
        return false;
    }

    if (checkAndHandlePreviousMonthOrManualSeq()) {
        if (e) e.preventDefault();
        return false;
    }

    // Lolos semua validasi dan konfirmasi
    isTerimaSubmitting = true;
    if (!isEditMode) {
        clearTerimaCreateDraft();
    }
    lockTerimaSubmitButtons();
    return true;
}

window.validateTerimaForm = validateTerimaForm;
window.lockTerimaSubmitButtons = lockTerimaSubmitButtons;
window.unlockTerimaSubmitButtons = unlockTerimaSubmitButtons;

// =========================================================================
// 7. SINKRONISASI TANGGAL & NOMOR GRN + EXCEL KEYBOARD NAVIGATION
// =========================================================================
function initCreateTerimaDateNumberSync() {
    const terimaTglInput = document.getElementById('terima_tgl');
    const terimaNoInput = document.getElementById('terima_no');
    const terimaNoHelp = document.getElementById('terima_no_help');

    if (!terimaTglInput || !terimaNoInput) return;

    lastSystemSuggestedTerimaNo = terimaNoInput.value.trim();
    const initialParts = parseTerimaNoParts(terimaNoInput.value);
    let activeMonthYear = initialParts
        ? `${initialParts.year}-${initialParts.month}`
        : (terimaTglInput.value ? terimaTglInput.value.slice(2, 4) + '-' + terimaTglInput.value.slice(5, 7) : '');

    function fetchAndApplyTerimaCode(targetDateStr, reasonText) {
        terimaNoInput.style.opacity = '0.5';
        terimaNoInput.style.pointerEvents = 'none';
        if (terimaNoHelp) {
            terimaNoHelp.style.display = 'block';
            terimaNoHelp.innerHTML = `<span style="color:#0284c7;">Memeriksa urutan nomor GRN untuk periode ${formatTanggalIndo(targetDateStr)}...</span>`;
        }

        fetch(`/ajax/generate-code?type=grn&date=${encodeURIComponent(targetDateStr)}`)
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success' && data.code) {
                    terimaNoInput.value = data.code;
                    lastSystemSuggestedTerimaNo = data.code;
                    const newParts = parseTerimaNoParts(data.code);
                    if (newParts) {
                        activeMonthYear = `${newParts.year}-${newParts.month}`;
                    }
                    terimaNoInput.style.background = '#f0fdf4';
                    setTimeout(() => { terimaNoInput.style.background = '#ffffff'; }, 1200);
                    updateTerimaNoHelperUI();
                }
            })
            .catch(() => {
                if (terimaNoHelp) {
                    terimaNoHelp.style.display = 'block';
                    terimaNoHelp.innerHTML = '<span style="color:#dc2626;">Gagal menyinkronkan nomor urut otomatis. Anda dapat mengetiknya secara manual.</span>';
                }
            })
            .finally(() => {
                terimaNoInput.style.opacity = '1';
                terimaNoInput.style.pointerEvents = 'auto';
            });
    }

    ['change', 'input'].forEach(evtName => {
        terimaTglInput.addEventListener(evtName, function () {
            const newDate = this.value;
            if (!newDate) return;
            const newYM = newDate.slice(2, 4) + '-' + newDate.slice(5, 7);
            if (newYM !== activeMonthYear) {
                fetchAndApplyTerimaCode(newDate, `urutan bulan ${formatTanggalIndo(newDate)}`);
            }
        });
    });

    let terimaNoDebounceTimer = null;
    function handleTerimaNoInputSync() {
        const parts = parseTerimaNoParts(terimaNoInput.value);
        if (!parts) return;
        const mNum = parseInt(parts.month, 10);
        if (isNaN(mNum) || mNum < 1 || mNum > 12) return;

        const typedYM = `${parts.year}-${parts.month}`;
        if (typedYM !== activeMonthYear) {
            const targetDate = `20${parts.year}-${parts.month}-01`;
            if (terimaTglInput.value) {
                const currentDay = terimaTglInput.value.slice(8, 10);
                const safeDate = `20${parts.year}-${parts.month}-${currentDay}`;
                const testD = new Date(safeDate);
                terimaTglInput.value = (!isNaN(testD.getTime())) ? safeDate : targetDate;
            } else {
                terimaTglInput.value = targetDate;
            }
            fetchAndApplyTerimaCode(targetDate, `bulan ${parts.month} tahun 20${parts.year}`);
        }
    }

    terimaNoInput.addEventListener('input', function () {
        updateTerimaNoHelperUI();
        clearTimeout(terimaNoDebounceTimer);
        terimaNoDebounceTimer = setTimeout(handleTerimaNoInputSync, 300);
    });

    ['change', 'blur'].forEach(evtName => {
        terimaNoInput.addEventListener(evtName, function () {
            normalizeTerimaNoInputValue();
            updateTerimaNoHelperUI();
            clearTimeout(terimaNoDebounceTimer);
            handleTerimaNoInputSync();
        });
    });

    updateTerimaNoHelperUI();
}

function attachExcelKeyboardEventsTerima(rowElement) {
    const inputs = rowElement.querySelectorAll('input, select');
    inputs.forEach(input => {
        if (input.classList.contains('item-barang-search')) return;
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const allRows = Array.from(document.querySelectorAll('.terima-row'));
                const currentRowIdx = allRows.indexOf(rowElement);
                if (input.classList.contains('item-terima-qty') || input.classList.contains('item-reject-qty')) {
                    if (currentRowIdx === allRows.length - 1) {
                        addTerimaRow(true);
                    } else {
                        const nextRow = allRows[currentRowIdx + 1];
                        const targetClass = input.classList[1] || input.classList[0];
                        const target = nextRow.querySelector('.' + targetClass);
                        if (target) target.focus();
                    }
                }
            }
        });
    });
}

// =========================================================================
// 8. INTEGRASI TIKET QC INBOUND (TERMASUK PARSIAL & SISA QTY)
// =========================================================================
let currentLoadedQcTicket = null;
let allQcTickets = [];
let activeQcCategory = '';

function toggleModalFullscreen(modalId) {
    const m = document.getElementById(modalId);
    if (!m) return;
    const dialog = m.querySelector('.modal-dialog');
    if (dialog) dialog.classList.toggle('macos-fullscreen');
}
window.toggleModalFullscreen = toggleModalFullscreen;

function openQcModal() {
    openModal('modalPilihQc');
    const loading = document.getElementById('qcModalLoading');
    const empty = document.getElementById('qcModalEmpty');
    const table = document.getElementById('qcModalTable');
    const tbody = document.getElementById('qcModalTbody');
    const searchInput = document.getElementById('qcSearchInput');
    const filterPo = document.getElementById('qcFilterPo');
    const filterTahap = document.getElementById('qcFilterTahap');
    const filterSupplier = document.getElementById('qcFilterSupplier');
    const counter = document.getElementById('qcResultCount');

    if (searchInput) searchInput.value = '';
    if (filterPo) filterPo.value = '';
    if (filterTahap) filterTahap.value = '';
    const btnClear = document.getElementById('btnQcSearchClear');
    if (btnClear) btnClear.style.display = 'none';

    activeQcCategory = '';
    document.querySelectorAll('.qc-filter-chip').forEach(btn => {
        btn.classList.toggle('active', btn.getAttribute('data-cat') === '');
    });

    if (loading) loading.style.display = 'block';
    if (empty) empty.style.display = 'none';
    if (table) table.style.display = 'none';
    if (tbody) tbody.innerHTML = '';
    if (counter) counter.innerText = 'Memuat tiket...';

    fetch(formConfig.qcSiapGudangUrl || window.qcSiapGudangUrl || '/qc/inbound/siap-gudang')
        .then(res => res.json())
        .then(json => {
            if (loading) loading.style.display = 'none';
            allQcTickets = json.tickets || [];

            populateQcSupplierFilter();
            updateQcChipCounts();

            if (allQcTickets.length === 0) {
                if (empty) empty.style.display = 'block';
                if (counter) counter.innerText = '0 tiket siap tarik';
                return;
            }

            const mainSupplierId = document.getElementById('supplier_id')?.value;
            const suppAlert = document.getElementById('qcSupplierFilterAlert');
            const suppAlertName = document.getElementById('qcFilteredSupplierName');

            if (mainSupplierId && filterSupplier) {
                const hasMatchingSupplier = allQcTickets.some(t => String(t.supplier_id) === String(mainSupplierId));
                if (hasMatchingSupplier) {
                    filterSupplier.value = mainSupplierId;
                    const suppObj = suppliersData.find(s => String(s.id) === String(mainSupplierId));
                    if (suppAlert && suppAlertName) {
                        suppAlertName.innerText = suppObj ? suppObj.name : `Supplier ID #${mainSupplierId}`;
                        suppAlert.style.display = 'flex';
                    }
                } else {
                    filterSupplier.value = '';
                    if (suppAlert) suppAlert.style.display = 'none';
                }
            } else if (suppAlert) {
                suppAlert.style.display = 'none';
            }

            if (table) table.style.display = 'table';
            filterQcTickets();
            if (searchInput) setTimeout(() => searchInput.focus(), 150);
        })
        .catch(err => {
            if (loading) loading.style.display = 'none';
            showTerimaToast({
                type: 'error',
                title: 'Gagal Memuat Tiket QC',
                message: err.message || 'Terjadi kesalahan saat mengambil daftar tiket QC.'
            });
        });
}

function populateQcSupplierFilter() {
    const select = document.getElementById('qcFilterSupplier');
    if (!select) return;
    const currentVal = select.value;
    const uniqueSuppliers = new Map();
    allQcTickets.forEach(t => {
        if (t.supplier_id && t.supplier_nm && !uniqueSuppliers.has(t.supplier_id)) {
            uniqueSuppliers.set(t.supplier_id, t.supplier_nm);
        }
    });
    let opts = '<option value="">Semua Supplier</option>';
    uniqueSuppliers.forEach((name, id) => {
        opts += `<option value="${id}">${escapeHtml(name)}</option>`;
    });
    select.innerHTML = opts;
    if (currentVal && uniqueSuppliers.has(Number(currentVal))) {
        select.value = currentVal;
    }
}

function updateQcChipCounts() {
    const counts = { '': allQcTickets.length, 'SINGKONG': 0, 'MINYAK': 0, 'PLASTIK': 0, 'KARTON': 0, 'BAHAN_PENOLONG': 0 };
    allQcTickets.forEach(t => {
        const cat = (t.kategori_barang || '').toUpperCase();
        const item = (t.item_summary || '').toUpperCase();
        if (cat === 'SINGKONG' || item.includes('SINGKONG')) counts['SINGKONG']++;
        else if (cat === 'MINYAK' || item.includes('MINYAK')) counts['MINYAK']++;
        else if (cat === 'PLASTIK' || item.includes('PLASTIK')) counts['PLASTIK']++;
        else if (cat === 'KARTON' || item.includes('KARTON')) counts['KARTON']++;
        else counts['BAHAN_PENOLONG']++;
    });

    const map = {
        qcChipAll: `Semua (${counts['']})`,
        qcChipSingkong: `Singkong (${counts['SINGKONG']})`,
        qcChipMinyak: `Minyak (${counts['MINYAK']})`,
        qcChipPlastik: `Plastik (${counts['PLASTIK']})`,
        qcChipKarton: `Karton (${counts['KARTON']})`,
        qcChipPenolong: `Bumbu &amp; Penolong (${counts['BAHAN_PENOLONG']})`
    };
    Object.keys(map).forEach(id => {
        const el = document.getElementById(id);
        if (el) el.innerHTML = map[id];
    });
}

function setQcCategoryFilter(cat, btn) {
    activeQcCategory = cat;
    document.querySelectorAll('.qc-filter-chip').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    filterQcTickets();
}

function clearQcSearch() {
    const input = document.getElementById('qcSearchInput');
    if (input) {
        input.value = '';
        input.focus();
    }
    filterQcTickets();
}

function clearSupplierFilter() {
    const select = document.getElementById('qcFilterSupplier');
    if (select) select.value = '';
    const alertBox = document.getElementById('qcSupplierFilterAlert');
    if (alertBox) alertBox.style.display = 'none';
    filterQcTickets();
}

function resetAllQcFilters() {
    ['qcSearchInput', 'qcFilterPo', 'qcFilterTahap', 'qcFilterSupplier'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
    });
    const alertBox = document.getElementById('qcSupplierFilterAlert');
    if (alertBox) alertBox.style.display = 'none';
    activeQcCategory = '';
    document.querySelectorAll('.qc-filter-chip').forEach(btn => {
        btn.classList.toggle('active', btn.getAttribute('data-cat') === '');
    });
    filterQcTickets();
}

function filterQcTickets() {
    const searchVal = (document.getElementById('qcSearchInput')?.value || '').toLowerCase().trim();
    const poFilter = document.getElementById('qcFilterPo')?.value || '';
    const tahapFilter = document.getElementById('qcFilterTahap')?.value || '';
    const supplierFilter = document.getElementById('qcFilterSupplier')?.value || '';
    const btnClear = document.getElementById('btnQcSearchClear');
    if (btnClear) btnClear.style.display = searchVal ? 'block' : 'none';

    const filtered = allQcTickets.filter(t => {
        const itemSummary = (t.item_summary || '').toUpperCase();
        const tCat = (t.kategori_barang || '').toUpperCase();
        const tNamaJenis = (t.nama_jenis || '').toUpperCase();

        if (activeQcCategory) {
            if (activeQcCategory === 'SINGKONG') {
                if (tCat !== 'SINGKONG' && !itemSummary.includes('SINGKONG') && !tNamaJenis.includes('SINGKONG')) return false;
            } else if (activeQcCategory === 'MINYAK') {
                if (tCat !== 'MINYAK' && !itemSummary.includes('MINYAK') && !tNamaJenis.includes('MINYAK')) return false;
            } else if (activeQcCategory === 'PLASTIK') {
                if (tCat !== 'PLASTIK' && !itemSummary.includes('PLASTIK') && !tNamaJenis.includes('PLASTIK')) return false;
            } else if (activeQcCategory === 'KARTON') {
                if (tCat !== 'KARTON' && !itemSummary.includes('KARTON') && !tNamaJenis.includes('KARTON')) return false;
            } else if (activeQcCategory === 'BAHAN_PENOLONG') {
                const isMain = tCat === 'SINGKONG' || tCat === 'MINYAK' || tCat === 'PLASTIK' || tCat === 'KARTON';
                if (isMain && !itemSummary.includes('MSG') && !itemSummary.includes('GARAM') && !itemSummary.includes('PERENYAH') && !itemSummary.includes('BUMBU')) {
                    return false;
                }
            }
        }

        if (poFilter === 'PO') {
            if (!(Boolean(t.po_id) && t.po_no && t.po_no !== 'Non-PO')) return false;
        } else if (poFilter === 'NON_PO') {
            if (Boolean(t.po_id) && t.po_no && t.po_no !== 'Non-PO') return false;
        }

        if (tahapFilter === 'LENGKAP' && !t.has_p2) return false;
        if (tahapFilter === 'UJI_1' && t.has_p2) return false;
        if (supplierFilter && String(t.supplier_id) !== String(supplierFilter)) return false;

        if (searchVal) {
            const haystack = [
                t.qc_no || '', t.supplier_nm || '', t.po_no || '', t.item_summary || '',
                t.plat_nomor_truk || '', t.sopir_nama || '', t.surat_jalan_supplier || '',
                t.tgl_periksa || '', t.kategori_barang || '', t.nama_jenis || '', (t.grades || []).join(' ')
            ].join(' ').toLowerCase();
            if (!haystack.includes(searchVal)) return false;
        }
        return true;
    });

    renderQcTicketsTable(filtered);
}

function renderQcTicketsTable(tickets) {
    const tbody = document.getElementById('qcModalTbody');
    const counter = document.getElementById('qcResultCount');
    const emptyDiv = document.getElementById('qcModalEmpty');
    const table = document.getElementById('qcModalTable');
    if (!tbody) return;

    if (counter) {
        counter.innerText = `Menampilkan ${tickets.length} dari ${allQcTickets.length} tiket`;
    }

    if (tickets.length === 0) {
        if (table) table.style.display = 'none';
        if (emptyDiv) emptyDiv.style.display = 'block';
        return;
    }

    if (table) table.style.display = 'table';
    if (emptyDiv) emptyDiv.style.display = 'none';

    tbody.innerHTML = tickets.map((t, idx) => {
        const kCat = (t.kategori_barang || 'SINGKONG').toUpperCase();
        const isSingkong = kCat === 'SINGKONG' || (t.item_summary || '').toUpperCase().includes('SINGKONG');

        let catLabel = 'Penolong';
        if (isSingkong) catLabel = 'Singkong';
        else if (kCat === 'MINYAK') catLabel = 'Minyak';
        else if (kCat === 'PLASTIK') catLabel = 'Plastik';
        else if (kCat === 'KARTON') catLabel = 'Karton';

        const catBadge = `<span class="qc-cat-pill">${catLabel}</span>`;
        const tahapBadge = isSingkong
            ? (t.has_p2
                ? '<span class="qc-stage-pill success" title="Kedatangan ini sudah selesai Pengujian 1 dan Pengujian 2">Uji 1 + 2 Lengkap</span>'
                : '<span class="qc-stage-pill warning" title="Baru selesai Pengujian 1 (1/2 bak)">Uji 1 (1/2 Bak)</span>')
            : '<span class="qc-stage-pill success">Selesai Diuji</span>';

        const partialBadge = t.is_parsial
            ? `<span class="qc-stage-pill warning" style="margin-left: 2px;" title="Sebagian sudah masuk GRN sebelumnya">Parsial</span>`
            : '';

        let gradeBadgesHtml = '';
        if (t.grades && t.grades.length > 0) {
            gradeBadgesHtml = t.grades.map(g => {
                const uG = String(g).toUpperCase();
                let grCls = 'grade-none';
                if (uG === 'A') grCls = 'grade-a';
                else if (uG === 'B') grCls = 'grade-b';
                else if (uG === 'REJECT') grCls = 'grade-reject';
                return `<span class="qc-grade-pill ${grCls}">Gr. ${escapeHtml(g)}</span>`;
            }).join(' ');
        }

        const hasPo = Boolean(t.po_id) && t.po_no && t.po_no !== 'Non-PO';
        const poBadge = hasPo
            ? `<span class="qc-po-pill">PO: ${escapeHtml(t.po_no)}</span>`
            : '<span class="qc-nonpo-pill">Non-PO</span>';

        const sisaQtyNum = parseFloat(t.sisa_belum_grn ?? t.total_netto ?? 0);
        const sudahGrnNum = parseFloat(t.sudah_grn_qty ?? 0);
        const totalNettoNum = parseFloat(t.total_netto ?? 0);

        const qtySubHtml = t.is_parsial && sudahGrnNum > 0
            ? `<div class="qc-gross-sub">Sudah GRN: ${sudahGrnNum.toLocaleString('id-ID', { minimumFractionDigits: 0 })} / ${totalNettoNum.toLocaleString('id-ID', { minimumFractionDigits: 0 })} kg</div>`
            : `<div class="qc-gross-sub">Gross: ${parseFloat(t.total_gross || 0).toLocaleString('id-ID', { minimumFractionDigits: 0 })} kg</div>`;

        return `
            <tr class="qc-picker-row" onclick="applyQcTicket(${t.qc_id}); closeModal('modalPilihQc');" title="Klik baris ini untuk tarik tiket ${escapeHtml(t.qc_no)}">
                <td style="text-align: center; color: #64748b; font-size: 0.8125rem;">${idx + 1}</td>
                <td>
                    <div class="qc-ticket-code">${escapeHtml(t.qc_no)}</div>
                    <div class="qc-ticket-date">
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>${escapeHtml(t.tgl_periksa)}</span>
                    </div>
                </td>
                <td>
                    <div class="qc-supplier-name">${escapeHtml(t.supplier_nm || '-')}</div>
                    <div class="qc-ref-row">
                        ${poBadge}
                        ${t.surat_jalan_supplier ? `<span class="qc-sj-text">SJ: ${escapeHtml(t.surat_jalan_supplier)}</span>` : ''}
                    </div>
                </td>
                <td>
                    <div class="qc-tags-row">${catBadge} ${tahapBadge} ${partialBadge}</div>
                    <div class="qc-item-name">${escapeHtml(t.item_summary || t.nama_jenis || '-')}</div>
                    ${gradeBadgesHtml ? `<div class="qc-grades-row">${gradeBadgesHtml}</div>` : ''}
                </td>
                <td>
                    <div class="qc-plate-pill">
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                        <span>${escapeHtml(t.plat_nomor_truk || '-')}</span>
                    </div>
                    <div class="qc-driver-name">
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        <span>${escapeHtml(t.sopir_nama || '-')}</span>
                    </div>
                </td>
                <td style="text-align: right;">
                    <div class="qc-netto-num">${sisaQtyNum.toLocaleString('id-ID', { minimumFractionDigits: 0 })} kg</div>
                    ${qtySubHtml}
                </td>
                <td style="text-align: center;">
                    <button type="button" class="btn-tarik-qc" onclick="event.stopPropagation(); applyQcTicket(${t.qc_id}); closeModal('modalPilihQc');" title="Tarik data inspeksi ke formulir penerimaan">
                        <span>Tarik</span>
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </button>
                </td>
            </tr>
        `;
    }).join('');
}

function applyQcTicket(qcId) {
    if (!qcId) return;

    const ticketDataUrl = (formConfig.qcTicketDataBaseUrl || window.qcTicketDataBaseUrl || '/qc/inbound/ticket-data') + '/' + qcId;
    fetch(ticketDataUrl)
        .then(res => res.json())
        .then(json => {
            if (json.status !== 'success' || !json.data) {
                showTerimaToast({
                    type: 'error',
                    title: 'Tiket QC Tidak Ditemukan',
                    message: 'Data tiket QC yang dipilih tidak tersedia atau sudah tidak memiliki sisa kuantitas.'
                });
                return;
            }

            const data = json.data;
            currentLoadedQcTicket = data;

            const inputQcId = document.getElementById('input_qc_id');
            if (inputQcId) inputQcId.value = data.qc_id;

            if (data.supplier_id) selectSupplier(data.supplier_id);
            if (data.gudang_id) {
                const gdgSelect = document.getElementById('gudang_id');
                if (gdgSelect) gdgSelect.value = data.gudang_id;
            }
            if (data.po_id) {
                const poSelect = document.getElementById('po_id');
                if (poSelect) poSelect.value = data.po_id;
            }
            if (data.supplier_id && typeof fetchOpenReplaceReturs === 'function') {
                fetchOpenReplaceReturs(data.supplier_id, data.po_id || '', data.retur_id || '', {
                    fromQcTicket: true,
                    qcReturId: data.retur_id || ''
                });
            }

            const sjInput = document.getElementById('suratjalan_no');
            if (sjInput) sjInput.value = data.surat_jalan_supplier || '';

            const catInput = document.getElementById('catatan_txt');
            if (catInput && (!catInput.value || catInput.value.includes('QC Tiket'))) {
                let cat = `QC Tiket: ${data.qc_no}`;
                if (data.plat_nomor_truk) cat += `, Plat Truk: ${data.plat_nomor_truk}`;
                if (data.sopir_nama) cat += `, Sopir: ${data.sopir_nama}`;
                catInput.value = cat;
            }

            const bannerTitle = document.getElementById('qcBannerTitle');
            const bannerSub = document.getElementById('qcBannerSubtitle');
            const btnDetach = document.getElementById('btnDetachQc');
            const qcStatusPill = document.getElementById('qcStatusPill');

            if (bannerTitle) bannerTitle.innerHTML = `<span style="color:#15803d; font-weight:700;">Terhubung dengan Tiket QC: ${escapeHtml(data.qc_no)}</span>`;
            if (bannerSub) bannerSub.innerHTML = `Supplier: <strong>${escapeHtml(data.supplier_nm || '-')}</strong> &bull; Truk: <strong>${escapeHtml(data.plat_nomor_truk || '-')}</strong> &bull; Petugas QC: <strong>${escapeHtml(data.petugas_qc_nama || '-')}</strong>`;
            if (btnDetach) btnDetach.style.display = 'inline-block';
            if (qcStatusPill) qcStatusPill.style.display = 'inline-block';

            const container = document.getElementById('terimaItemsContainer');
            if (container && data.items && data.items.length > 0) {
                container.innerHTML = '';
                terimaRowIndex = 0;

                data.items.forEach((it, idx) => {
                    const tr = document.createElement('tr');
                    tr.className = 'terima-row';
                    tr.dataset.index = idx;
                    const sisaPoVal = parseFloat(it.sisa_po) || 0;
                    const pesanPoVal = parseFloat(it.pesan_qty) || 0;
                    tr.dataset.sisa = sisaPoVal;
                    tr.dataset.pesan = pesanPoVal;
                    tr.dataset.barangNm = it.barang_nm || '';

                    const rowRefraksiPersen = parseFloat(it.refraksi_persen) || 0;
                    const rowRefraksiQty = parseFloat(it.refraksi_qty) || 0;
                    const rowRejectQc = parseFloat(it.reject_qty) || 0;
                    const rowNettoSisa = parseFloat(it.netto_qty) || 0;
                    const sudahGrnQty = parseFloat(it.sudah_grn_qty) || 0;
                    const defaultHarga = parseFloat(it.std_harga) || 0;

                    // Pre-fill sisa netto belum GRN (reject_qty default 0 agar tidak double-count reject QC)
                    const rowBruto = rowNettoSisa;
                    const rowRejectInput = 0;

                    const itGrade = it.grade_cd || (it.has_grade ? 'A' : 'NON-GRADE');
                    const isItNonGrade = ['NON-GRADE', 'NON_GRADE', 'NON GRADE'].includes(itGrade) || (it.has_grade === false && itGrade !== 'REJECT');
                    const rawBatchNo = String(it.batch_no || '').trim();
                    const resolvedBatchVal = (rawBatchNo && !rawBatchNo.endsWith('-')) ? rawBatchNo : '';

                    tr.innerHTML = `
                        <td class="row-num" style="font-weight: 700; text-align: center; color: #475569; background: #f1f5f9;">${idx + 1}</td>
                        <td>
                            <input type="hidden" name="items[${idx}][podtl_id]" value="${it.podtl_id || ''}">
                            <input type="hidden" name="items[${idx}][qcdtl_id]" value="${it.qcdtl_id || ''}">
                            <input type="hidden" name="items[${idx}][returdtl_id]" value="" class="item-returdtl-id">
                            <input type="hidden" name="items[${idx}][qcdtl_ids]" value="${(it.qcdtl_ids && Array.isArray(it.qcdtl_ids)) ? it.qcdtl_ids.join(',') : (it.qcdtl_ids || it.qcdtl_id || '')}">
                            <input type="hidden" name="items[${idx}][kadar_air_persen]" value="${it.kadar_air || 0}">
                            <input type="hidden" name="items[${idx}][refraksi_persen]" value="${rowRefraksiPersen}">
                            <input type="hidden" name="items[${idx}][barang_id]" value="${it.barang_id}" class="item-barang-id">
                            <input type="hidden" name="items[${idx}][harga_nominal]" value="${defaultHarga}" class="item-harga">
                            <input type="hidden" name="items[${idx}][diskon_persen]" value="${it.diskon_persen || 0}" class="item-diskon">
                            <input type="hidden" name="items[${idx}][potongan_nominal]" value="${it.potongan_nominal || 0}" class="item-potongan">
                            <input type="hidden" name="items[${idx}][ppn_tipe]" value="${it.ppn_tipe || 'NON_PPN'}" class="item-ppn-tipe">

                            <strong style="color: #0f172a; display: block; font-size: 0.85rem;" class="item-barang-name">${escapeHtml(it.barang_nm)}</strong>
                            ${sisaPoVal > 0 || pesanPoVal > 0 ? `
                                <div style="font-size: 0.725rem; color: #64748b; margin-top: 1px;">
                                    Pesanan PO: <strong>${pesanPoVal.toLocaleString('id-ID')}</strong> | Sisa: <strong>${sisaPoVal.toLocaleString('id-ID')} ${escapeHtml(it.satuan_nm || 'KG')}</strong>
                                </div>
                            ` : ''}
                            <div style="display: flex; gap: 0.4rem; align-items: center; margin-top: 2px; flex-wrap: wrap;">
                                <span style="font-size: 0.725rem; font-family: monospace; color: #64748b;">${escapeHtml(it.barang_cd)}</span>
                                <span class="badge" style="background: #e0f2fe; color: #0369a1; font-size: 0.675rem; font-weight: 700;">
                                    Kadar Air: ${it.kadar_air}%
                                </span>
                                ${rowRefraksiPersen > 0 ? `
                                    <span class="badge" style="background: #fef3c7; color: #b45309; font-size: 0.675rem; font-weight: 700;">
                                        Refraksi: ${rowRefraksiPersen}% (-${rowRefraksiQty.toFixed(1)} KG)
                                    </span>
                                ` : ''}
                                ${rowRejectQc > 0 ? `
                                    <span class="badge" style="background: #fef2f2; color: #dc2626; font-size: 0.675rem; font-weight: 700;">
                                        Reject QC: ${rowRejectQc.toLocaleString('id-ID')} ${escapeHtml(it.satuan_nm || 'KG')}
                                    </span>
                                ` : ''}
                                ${sudahGrnQty > 0 ? `
                                    <span class="badge" style="background: #fffbeb; color: #b45309; font-size: 0.675rem; font-weight: 700;">
                                        Sisa QC: ${rowNettoSisa.toLocaleString('id-ID')} (Sudah GRN: ${sudahGrnQty.toLocaleString('id-ID')})
                                    </span>
                                ` : ''}
                            </div>
                            <div class="row-over-po-badge" style="display: none; margin-top: 3px;">
                                <span class="badge" style="background: #fffbeb; color: #b45309; border: 1px solid #fde68a; font-size: 0.7rem; font-weight: 700; padding: 1px 5px; border-radius: 4px; display: inline-flex; align-items: center; gap: 3px;">
                                    Over PO (<span class="over-diff-text">+0</span>)
                                </span>
                            </div>
                        </td>
                        <td>
                            <input type="text" name="items[${idx}][batch_no]" value="${escapeHtml(resolvedBatchVal)}" placeholder="${escapeHtml(it.batch_prefix || 'BRG-')}... (ketik batch supplier)" class="form-control item-batch terima-batch-input" required>
                            <div class="batch-dup-msg" style="display: none;"></div>
                        </td>
                        <td>
                            <input type="date" name="items[${idx}][expired_tgl]" class="form-control" style="font-size: 0.8rem;">
                        </td>
                        <td>
                            <select name="items[${idx}][grade_cd]" class="form-control po-grade-select">
                                <option value="A" ${!isItNonGrade && itGrade === 'A' ? 'selected' : ''}>Grade A</option>
                                <option value="B" ${!isItNonGrade && itGrade === 'B' ? 'selected' : ''}>Grade B</option>
                                <option value="NON-GRADE" ${isItNonGrade ? 'selected' : ''}>Non Grade</option>
                            </select>
                        </td>
                        <td>
                            <input type="number" step="0.0001" min="0" name="items[${idx}][terima_qty]" value="${rowBruto}" class="form-control item-terima-qty" style="text-align: right; font-weight: 700;" oninput="calculateTotalTerima()" required>
                        </td>
                        <td>
                            <input type="number" step="0.0001" min="0" name="items[${idx}][reject_qty]" value="${rowRejectInput}" class="form-control item-reject-qty" placeholder="0" style="text-align: right;" oninput="calculateTotalTerima()">
                        </td>
                        <td class="row-netto">
                            ${Math.max(0, rowBruto - rowRejectInput).toLocaleString('id-ID', { minimumFractionDigits: 2 })}
                        </td>
                        <td style="text-align: center;">
                            <span class="row-satuan" style="font-weight: 700; color: #475569; font-size: 0.8rem;">${escapeHtml(it.satuan_nm)}</span>
                        </td>
                        <td style="text-align: center;">
                            <button type="button" onclick="removeTerimaRow(this)" class="btn-remove-row" title="Hapus Baris">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                            </button>
                        </td>
                    `;
                    container.appendChild(tr);
                    terimaRowIndex++;
                    attachExcelKeyboardEventsTerima(tr);
                });

                calculateTotalTerima();
                const hasEmptyOrPrefixBatch = Array.from(container.querySelectorAll('.item-batch')).some(inp => {
                    const val = inp.value.trim();
                    return val === '' || val.endsWith('-');
                });
                if (hasEmptyOrPrefixBatch && typeof refreshAllAutoBatches === 'function') {
                    refreshAllAutoBatches();
                }
                if (!isEditMode && typeof saveTerimaCreateDraft === 'function') {
                    saveTerimaCreateDraft();
                }
            }
        })
        .catch(err => {
            showTerimaToast({
                type: 'error',
                title: 'Gagal Mengambil Data QC',
                message: err.message || 'Terjadi kesalahan saat mengambil detail tiket QC.'
            });
        });
}

function detachQcTicket() {
    const inputQcId = document.getElementById('input_qc_id');
    if (inputQcId) inputQcId.value = '';

    const bannerTitle = document.getElementById('qcBannerTitle');
    const bannerSub = document.getElementById('qcBannerSubtitle');
    const btnDetach = document.getElementById('btnDetachQc');
    const qcStatusPill = document.getElementById('qcStatusPill');

    if (bannerTitle) bannerTitle.innerText = 'Sinkronisasi Inspeksi Mutu QC Lapangan';
    if (bannerSub) bannerSub.innerText = 'Tarik sampling kadar air, refraksi kotoran, dan timbangan truk yang diverifikasi QC.';
    if (btnDetach) btnDetach.style.display = 'none';
    if (qcStatusPill) qcStatusPill.style.display = 'none';

    currentLoadedQcTicket = null;
    clearSelectedSupplier();
    if (supDropdownList) supDropdownList.style.display = 'none';

    const poSelect = document.getElementById('po_id');
    if (poSelect) poSelect.value = '';
    const sjInput = document.getElementById('suratjalan_no');
    if (sjInput) sjInput.value = '';
    const catInput = document.getElementById('catatan_txt');
    if (catInput && catInput.value.includes('QC Tiket')) catInput.value = '';

    const container = document.getElementById('terimaItemsContainer');
    if (container) {
        container.innerHTML = '';
        terimaRowIndex = 0;
        addTerimaRow(false);
    }
    calculateTotalTerima();

    try {
        const url = new URL(window.location.href);
        if (url.searchParams.has('qc_id')) {
            url.searchParams.delete('qc_id');
            window.history.replaceState({}, '', url.pathname + (url.search ? url.search : ''));
        }
    } catch (e) {}

    if (!isEditMode && typeof saveTerimaCreateDraft === 'function') {
        saveTerimaCreateDraft();
    }

    showTerimaToast({
        type: 'info',
        title: 'Tiket QC Dilepas',
        message: 'Keterkaitan tiket QC telah dilepas dan formulir dikembalikan ke mode manual.'
    });
}

function initAutoLoadQcTicket(skipIfDraftRestored = false) {
    if (isEditMode || skipIfDraftRestored) return;
    const urlParams = new URLSearchParams(window.location.search);
    const targetQcId = formConfig.initialQcId || window.initialQcId || document.getElementById('input_qc_id')?.value || urlParams.get('qc_id');
    if (targetQcId) {
        applyQcTicket(targetQcId);
    }
}

window.openQcModal = openQcModal;
window.detachQcTicket = detachQcTicket;
window.applyQcTicket = applyQcTicket;
window.setQcCategoryFilter = setQcCategoryFilter;
window.filterQcTickets = filterQcTickets;
window.clearQcSearch = clearQcSearch;
window.clearSupplierFilter = clearSupplierFilter;
window.resetAllQcFilters = resetAllQcFilters;

// =========================================================================
// 9. AUTO-SAVE & RESTORE DRAFT PENERIMAAN BARANG (LOCAL STORAGE)
// =========================================================================
const TERIMA_DRAFT_STORAGE_KEY = 'erp_mirasa_terima_create_draft_v1';
const TERIMA_DRAFT_MAX_AGE_MS = 2 * 60 * 60 * 1000;
let terimaDraftSaveDebounceTimer = null;
let terimaDraftIndicatorTimer = null;
let isRestoringTerimaDraft = false;

function showTerimaDraftRestoreBanner(timestamp) {
    const banner = document.getElementById('terimaDraftRestoreBanner');
    const textEl = document.getElementById('terimaDraftRestoreText');
    if (!banner || !textEl) return;

    let timeText = '';
    if (timestamp) {
        const d = new Date(timestamp);
        const hours = String(d.getHours()).padStart(2, '0');
        const mins = String(d.getMinutes()).padStart(2, '0');
        const diffMins = Math.max(1, Math.round((Date.now() - timestamp) / 60000));
        timeText = ` (tersimpan pukul ${hours}:${mins} WIB - sekitar ${diffMins} menit lalu)`;
    }

    textEl.textContent = `Draf formulir Penerimaan Barang dipulihkan otomatis${timeText}. Draf otomatis kedaluwarsa jika tidak ada aktivitas selama 2 jam.`;
    banner.style.display = 'flex';
}
window.showTerimaDraftRestoreBanner = showTerimaDraftRestoreBanner;

function dismissTerimaDraftBanner() {
    const banner = document.getElementById('terimaDraftRestoreBanner');
    if (banner) banner.style.display = 'none';
}
window.dismissTerimaDraftBanner = dismissTerimaDraftBanner;

function discardTerimaCreateDraft() {
    clearTerimaCreateDraft();
    window.location.href = formConfig.createUrl || window.terimaCreateUrl || '/gudang/terima/create';
}
window.discardTerimaCreateDraft = discardTerimaCreateDraft;

function showTerimaDraftIndicator(text) {
    const ind = document.getElementById('draftSaveIndicator');
    const textSpan = document.getElementById('draftSaveText');
    if (!ind) return;
    if (textSpan) {
        textSpan.innerText = text;
    }
    ind.style.display = 'inline-flex';
    ind.style.opacity = '1';
    clearTimeout(terimaDraftIndicatorTimer);
    terimaDraftIndicatorTimer = setTimeout(() => {
        if (ind && (!textSpan || textSpan.innerText === text)) {
            ind.style.opacity = '0.6';
        }
    }, 3500);
}
window.showTerimaDraftIndicator = showTerimaDraftIndicator;

function clearTerimaCreateDraft() {
    clearTimeout(terimaDraftSaveDebounceTimer);
    try {
        localStorage.removeItem(TERIMA_DRAFT_STORAGE_KEY);
        const ind = document.getElementById('draftSaveIndicator');
        if (ind) ind.style.display = 'none';
        const banner = document.getElementById('terimaDraftRestoreBanner');
        if (banner) banner.style.display = 'none';
    } catch (e) {}
}
window.clearTerimaCreateDraft = clearTerimaCreateDraft;

function saveTerimaCreateDraft() {
    if (isEditMode || isTerimaSubmitting || isRestoringTerimaDraft) return;
    clearTimeout(terimaDraftSaveDebounceTimer);
    terimaDraftSaveDebounceTimer = setTimeout(() => {
        if (isEditMode || isTerimaSubmitting || isRestoringTerimaDraft) return;
        try {
            const formTerima = document.getElementById('formTerima');
            if (!formTerima) return;

            const supplierId = document.getElementById('supplier_id')?.value || '';
            const terimaTgl = document.getElementById('terima_tgl')?.value || '';
            const terimaNo = document.getElementById('terima_no')?.value || '';
            const gudangId = document.getElementById('gudang_id')?.value || '';
            const poId = document.getElementById('po_id')?.value || '';
            const qcId = document.getElementById('input_qc_id')?.value || '';
            const suratjalanNo = document.getElementById('suratjalan_no')?.value || '';
            const tglBatasRetur = document.getElementById('tgl_batas_retur')?.value || '';
            const catatanTxt = document.getElementById('catatan_txt')?.value || '';
            const catatanLengkap = document.getElementById('catatan_lengkap')?.value || '';

            const items = [];
            document.querySelectorAll('#terimaItemsContainer .terima-row').forEach(r => {
                const isFixed = Boolean(r.querySelector('.item-barang-name'));
                const bId = r.querySelector('.item-barang-id')?.value || r.querySelector('.item-barang')?.value || '';
                const bNm = r.querySelector('.item-barang-name')?.innerText || r.querySelector('.item-barang-search')?.value || '';
                const bCd = r.querySelector('span[style*="monospace"]')?.innerText || '';
                const satNm = r.querySelector('.row-satuan')?.innerText || '';
                const podtlId = r.querySelector('input[name*="[podtl_id]"]')?.value || '';
                const qcdtlId = r.querySelector('input[name*="[qcdtl_id]"]')?.value || '';
                const qcdtlIds = r.querySelector('input[name*="[qcdtl_ids]"]')?.value || '';
                const kadarAir = r.querySelector('input[name*="[kadar_air_persen]"]')?.value || '0';
                const refraksiPersen = r.querySelector('input[name*="[refraksi_persen]"]')?.value || '0';
                const sisaPo = r.dataset.sisa || '0';
                const pesanPo = r.dataset.pesan || '0';

                const batchNo = r.querySelector('.item-batch')?.value || '';
                const expTgl = r.querySelector('input[name*="[expired_tgl]"]')?.value || '';
                const gradeCd = r.querySelector('select[name*="[grade_cd]"]')?.value || 'A';
                const terimaQty = r.querySelector('.item-terima-qty')?.value || '';
                const rejectQty = r.querySelector('.item-reject-qty')?.value || '';
                const harga = r.querySelector('.item-harga')?.value || '';
                const diskon = r.querySelector('.item-diskon')?.value || '0';
                const potongan = r.querySelector('.item-potongan')?.value || '0';
                const ppnTipe = r.querySelector('.item-ppn-tipe')?.value || 'NON_PPN';

                if (bId || (batchNo && !batchNo.endsWith('-')) || terimaQty || (rejectQty && parseFloat(rejectQty) > 0) || harga) {
                    items.push({
                        is_fixed: isFixed, barang_id: bId, barang_nm: bNm, barang_cd: bCd, satuan_nm: satNm,
                        podtl_id: podtlId, qcdtl_id: qcdtlId, qcdtl_ids: qcdtlIds,
                        kadar_air_persen: kadarAir, refraksi_persen: refraksiPersen,
                        sisa_po: sisaPo, pesan_po: pesanPo, batch_no: batchNo, expired_tgl: expTgl,
                        grade_cd: gradeCd, terima_qty: terimaQty, reject_qty: rejectQty,
                        harga_nominal: harga, diskon_persen: diskon, potongan_nominal: potongan, ppn_tipe: ppnTipe
                    });
                }
            });

            if (!supplierId && !suratjalanNo && !catatanTxt && !catatanLengkap && !qcId && items.length === 0) {
                return;
            }

            const payload = {
                timestamp: Date.now(),
                header: {
                    terima_tgl: terimaTgl, terima_no: terimaNo, supplier_id: supplierId,
                    gudang_id: gudangId, po_id: poId, qc_id: qcId,
                    suratjalan_no: suratjalanNo, tgl_batas_retur: tglBatasRetur,
                    catatan_txt: catatanTxt, catatan_lengkap: catatanLengkap,
                    qc_meta: currentLoadedQcTicket ? {
                        qc_id: currentLoadedQcTicket.qc_id,
                        qc_no: currentLoadedQcTicket.qc_no,
                        supplier_nm: currentLoadedQcTicket.supplier_nm,
                        plat_nomor_truk: currentLoadedQcTicket.plat_nomor_truk,
                        petugas_qc_nama: currentLoadedQcTicket.petugas_qc_nama
                    } : null
                },
                items: items
            };

            localStorage.setItem(TERIMA_DRAFT_STORAGE_KEY, JSON.stringify(payload));
            showTerimaDraftIndicator('Draft Tersimpan');
        } catch (e) {}
    }, 300);
}
window.saveTerimaCreateDraft = saveTerimaCreateDraft;

function restoreTerimaCreateDraft() {
    if (isEditMode) return false;
    try {
        const raw = localStorage.getItem(TERIMA_DRAFT_STORAGE_KEY);
        if (!raw) return false;

        const draft = JSON.parse(raw);
        if (!draft || !draft.header || !draft.timestamp) {
            localStorage.removeItem(TERIMA_DRAFT_STORAGE_KEY);
            return false;
        }

        if ((Date.now() - draft.timestamp) > TERIMA_DRAFT_MAX_AGE_MS) {
            localStorage.removeItem(TERIMA_DRAFT_STORAGE_KEY);
            return false;
        }

        if (formConfig.hasOldServerInput || window.hasOldServerInput) {
            return false;
        }

        const urlParams = new URLSearchParams(window.location.search);
        const queryQcId = urlParams.get('qc_id');
        const queryPoId = urlParams.get('po_id') || (formConfig.selectedPoId ? String(formConfig.selectedPoId) : null);

        if (queryPoId && draft.header.po_id && String(draft.header.po_id) !== String(queryPoId)) {
            clearTerimaCreateDraft();
            return false;
        }
        if (queryQcId && draft.header.qc_id && String(draft.header.qc_id) !== String(queryQcId)) {
            clearTerimaCreateDraft();
            return false;
        }

        isRestoringTerimaDraft = true;
        const h = draft.header;

        if (h.terima_tgl) {
            const el = document.getElementById('terima_tgl');
            if (el) el.value = h.terima_tgl;
        }
        if (h.supplier_id) selectSupplier(h.supplier_id);
        if (h.gudang_id) {
            const el = document.getElementById('gudang_id');
            if (el) el.value = h.gudang_id;
        }
        if (h.po_id) {
            const el = document.getElementById('po_id');
            if (el) el.value = h.po_id;
        }
        if (h.suratjalan_no) {
            const el = document.getElementById('suratjalan_no');
            if (el) el.value = h.suratjalan_no;
        }
        if (h.tgl_batas_retur) {
            const el = document.getElementById('tgl_batas_retur');
            if (el) el.value = h.tgl_batas_retur;
        }
        if (h.catatan_txt) {
            const el = document.getElementById('catatan_txt');
            if (el) el.value = h.catatan_txt;
        }
        if (h.catatan_lengkap) {
            const el = document.getElementById('catatan_lengkap');
            if (el) el.value = h.catatan_lengkap;
        }

        if (h.qc_id) {
            const inputQcId = document.getElementById('input_qc_id');
            if (inputQcId) inputQcId.value = h.qc_id;
        }
        if (h.qc_meta) {
            currentLoadedQcTicket = h.qc_meta;
            const bannerTitle = document.getElementById('qcBannerTitle');
            const bannerSub = document.getElementById('qcBannerSubtitle');
            const btnDetach = document.getElementById('btnDetachQc');
            const qcStatusPill = document.getElementById('qcStatusPill');

            if (bannerTitle) bannerTitle.innerHTML = `<span style="color:#15803d; font-weight:700;">Terhubung dengan Tiket QC: ${escapeHtml(h.qc_meta.qc_no || '')}</span>`;
            if (bannerSub) bannerSub.innerHTML = `Supplier: <strong>${escapeHtml(h.qc_meta.supplier_nm || '-')}</strong> &bull; Truk: <strong>${escapeHtml(h.qc_meta.plat_nomor_truk || '-')}</strong> &bull; Petugas QC: <strong>${escapeHtml(h.qc_meta.petugas_qc_nama || '-')}</strong>`;
            if (btnDetach) btnDetach.style.display = 'inline-block';
            if (qcStatusPill) qcStatusPill.style.display = 'inline-block';
        }

        if (draft.items && draft.items.length > 0) {
            const container = document.getElementById('terimaItemsContainer');
            if (container) {
                container.innerHTML = '';
                terimaRowIndex = 0;

                draft.items.forEach((it, idx) => {
                    if (it.is_fixed) {
                        const tr = document.createElement('tr');
                        tr.className = 'terima-row';
                        tr.dataset.index = idx;
                        const sisaPoVal = parseFloat(it.sisa_po) || 0;
                        const pesanPoVal = parseFloat(it.pesan_po) || 0;
                        tr.dataset.sisa = sisaPoVal;
                        tr.dataset.pesan = pesanPoVal;
                        tr.dataset.barangNm = it.barang_nm || '';

                        const rowGross = parseFloat(it.terima_qty) || 0;
                        const rowRejectQty = parseFloat(it.reject_qty) || 0;
                        const defaultHarga = parseFloat(it.harga_nominal) || 0;
                        const rowRefraksiPersen = parseFloat(it.refraksi_persen) || 0;
                        const rowNetto = Math.max(0, rowGross - rowRejectQty);
                        const itGrade = it.grade_cd || 'A';
                        const isItNonGrade = ['NON-GRADE', 'NON_GRADE', 'NON GRADE'].includes(itGrade);

                        tr.innerHTML = `
                            <td class="row-num" style="font-weight: 700; text-align: center; color: #475569; background: #f1f5f9;">${idx + 1}</td>
                            <td>
                                <input type="hidden" name="items[${idx}][podtl_id]" value="${escapeHtml(it.podtl_id || '')}">
                                <input type="hidden" name="items[${idx}][qcdtl_id]" value="${escapeHtml(it.qcdtl_id || '')}">
                                <input type="hidden" name="items[${idx}][qcdtl_ids]" value="${escapeHtml(it.qcdtl_ids || '')}">
                                <input type="hidden" name="items[${idx}][kadar_air_persen]" value="${escapeHtml(it.kadar_air_persen || 0)}">
                                <input type="hidden" name="items[${idx}][refraksi_persen]" value="${escapeHtml(rowRefraksiPersen)}">
                                <input type="hidden" name="items[${idx}][barang_id]" value="${escapeHtml(it.barang_id)}" class="item-barang-id">
                                <input type="hidden" name="items[${idx}][harga_nominal]" value="${defaultHarga}" class="item-harga">
                                <input type="hidden" name="items[${idx}][diskon_persen]" value="${it.diskon_persen || 0}" class="item-diskon">
                                <input type="hidden" name="items[${idx}][potongan_nominal]" value="${it.potongan_nominal || 0}" class="item-potongan">
                                <input type="hidden" name="items[${idx}][ppn_tipe]" value="${it.ppn_tipe || 'NON_PPN'}" class="item-ppn-tipe">

                                <strong style="color: #0f172a; display: block; font-size: 0.85rem;" class="item-barang-name">${escapeHtml(it.barang_nm)}</strong>
                                ${(sisaPoVal > 0 || pesanPoVal > 0) ? `
                                    <div style="font-size: 0.725rem; color: #64748b; margin-top: 1px;">
                                        Pesanan PO: <strong>${pesanPoVal.toLocaleString('id-ID')}</strong> | Sisa: <strong>${sisaPoVal.toLocaleString('id-ID')} ${escapeHtml(it.satuan_nm || 'KG')}</strong>
                                    </div>
                                ` : ''}
                                <div style="display: flex; gap: 0.4rem; align-items: center; margin-top: 2px; flex-wrap: wrap;">
                                    ${it.barang_cd ? `<span style="font-size: 0.725rem; font-family: monospace; color: #64748b;">${escapeHtml(it.barang_cd)}</span>` : ''}
                                    ${parseFloat(it.kadar_air_persen) > 0 ? `<span class="badge" style="background: #e0f2fe; color: #0369a1; font-size: 0.675rem; font-weight: 700;">Kadar Air: ${it.kadar_air_persen}%</span>` : ''}
                                    ${rowRefraksiPersen > 0 ? `<span class="badge" style="background: #fef3c7; color: #b45309; font-size: 0.675rem; font-weight: 700;">Refraksi: ${rowRefraksiPersen}%</span>` : ''}
                                </div>
                            </td>
                            <td>
                                <input type="text" name="items[${idx}][batch_no]" value="${escapeHtml(it.batch_no || '')}" class="form-control item-batch terima-batch-input" required>
                            </td>
                            <td>
                                <input type="date" name="items[${idx}][expired_tgl]" value="${escapeHtml(it.expired_tgl || '')}" class="form-control" style="font-size: 0.8rem;">
                            </td>
                            <td>
                                <select name="items[${idx}][grade_cd]" class="form-control po-grade-select">
                                    <option value="A" ${!isItNonGrade && itGrade === 'A' ? 'selected' : ''}>Grade A</option>
                                    <option value="B" ${!isItNonGrade && itGrade === 'B' ? 'selected' : ''}>Grade B</option>
                                    <option value="NON-GRADE" ${isItNonGrade ? 'selected' : ''}>Non Grade</option>
                                </select>
                            </td>
                            <td>
                                <input type="number" step="0.0001" min="0" name="items[${idx}][terima_qty]" value="${it.terima_qty}" class="form-control item-terima-qty" style="text-align: right; font-weight: 700;" oninput="calculateTotalTerima()" required>
                            </td>
                            <td>
                                <input type="number" step="0.0001" min="0" name="items[${idx}][reject_qty]" value="${it.reject_qty || 0}" class="form-control item-reject-qty" placeholder="0" style="text-align: right;" oninput="calculateTotalTerima()">
                            </td>
                            <td class="row-netto">${rowNetto.toLocaleString('id-ID', { minimumFractionDigits: 2 })}</td>
                            <td style="text-align: center;"><span class="row-satuan" style="font-weight: 700; color: #475569; font-size: 0.8rem;">${escapeHtml(it.satuan_nm || 'KG')}</span></td>
                            <td style="text-align: center;">
                                <button type="button" onclick="removeTerimaRow(this)" class="btn-remove-row" title="Hapus Baris">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                </button>
                            </td>
                        `;
                        container.appendChild(tr);
                        terimaRowIndex++;
                        attachExcelKeyboardEventsTerima(tr);
                    } else {
                        const tr = addTerimaRow(false);
                        if (tr) {
                            if (it.barang_id) {
                                const barang = findBarangById(it.barang_id);
                                if (barang) {
                                    selectBarangItem(tr, barang, { isUserChange: false });
                                } else {
                                    const hiddenId = tr.querySelector('.item-barang-id');
                                    if (hiddenId) hiddenId.value = String(it.barang_id);
                                }
                            }
                            const batchInput = tr.querySelector('.item-batch');
                            if (batchInput && it.batch_no) batchInput.value = it.batch_no;
                            const expInput = tr.querySelector('input[name*="[expired_tgl]"]');
                            if (expInput && it.expired_tgl) expInput.value = it.expired_tgl;
                            const gradeSelect = tr.querySelector('select[name*="[grade_cd]"]');
                            if (gradeSelect && it.grade_cd) gradeSelect.value = it.grade_cd;
                            const terimaInput = tr.querySelector('.item-terima-qty');
                            if (terimaInput && it.terima_qty) terimaInput.value = it.terima_qty;
                            const rejectInput = tr.querySelector('.item-reject-qty');
                            if (rejectInput && it.reject_qty) rejectInput.value = it.reject_qty;
                            const hargaInput = tr.querySelector('.item-harga');
                            if (hargaInput && it.harga_nominal) hargaInput.value = it.harga_nominal;
                        }
                    }
                });

                updateTerimaRowNumbers();
                calculateTotalTerima();
            }
        }

        showTerimaDraftIndicator('Draft Dipulihkan');
        showTerimaDraftRestoreBanner(draft.timestamp);
        return true;
    } catch (e) {
        return false;
    } finally {
        isRestoringTerimaDraft = false;
    }
}
window.restoreTerimaCreateDraft = restoreTerimaCreateDraft;

function initTerimaDraftAutoSave() {
    const formTerima = document.getElementById('formTerima');
    if (!formTerima || isEditMode) return false;

    const restored = restoreTerimaCreateDraft();
    formTerima.addEventListener('input', saveTerimaCreateDraft);
    formTerima.addEventListener('change', saveTerimaCreateDraft);
    return restored;
}

// =========================================================================
// 10. AUTO-GENERATE BATCH NUMBER & INITIALIZATION
// =========================================================================
let batchRefreshSeq = 0;

function collectOtherRowBatches(targetRow) {
    const batches = [];
    document.querySelectorAll('#terimaItemsContainer .terima-row').forEach(otherRow => {
        if (otherRow === targetRow) return;
        const val = otherRow.querySelector('.item-batch')?.value?.trim() || '';
        if (val && !val.endsWith('-')) {
            batches.push(val);
        }
    });
    return batches;
}

async function fetchAutoBatchForRow(row, options = {}) {
    if (!row) return;
    const batchInput = row.querySelector('.item-batch');
    const barangId = row.querySelector('.item-barang-id')?.value?.trim() || '';
    if (!batchInput || !barangId) return;
    if (batchInput.dataset.manualEdited === 'true') return;

    const supplierId = document.getElementById('supplier_id')?.value?.trim() || '';
    const dateVal = document.getElementById('terima_tgl')?.value?.trim() || '';
    const excludeList = collectOtherRowBatches(row);

    const seq = (parseInt(row.dataset.batchFetchSeq || '0', 10) || 0) + 1;
    row.dataset.batchFetchSeq = String(seq);

    const params = new URLSearchParams({
        type: 'batch',
        barang_id: barangId,
        supplier_id: supplierId,
        date: dateVal,
        exclude: excludeList.join(','),
    });

    try {
        const res = await fetch(`/ajax/generate-code?${params.toString()}`);
        const data = await res.json();
        if (data.status === 'success' && data.code) {
            if (row.dataset.batchFetchSeq !== String(seq)) return;
            if (batchInput.dataset.manualEdited === 'true') return;

            batchInput.value = data.code;
            clearTerimaFieldError(batchInput);

            if (options.focusAfter) {
                setTimeout(() => {
                    batchInput.focus();
                    const len = batchInput.value.length;
                    batchInput.setSelectionRange(len, len);
                }, 30);
            }

            if (!isEditMode && typeof saveTerimaCreateDraft === 'function') {
                saveTerimaCreateDraft();
            }
        }
    } catch (err) {
        // Silent fallback: user tetap bisa mengetik manual
    }
}

async function refreshAllAutoBatches() {
    const currentRefreshSeq = ++batchRefreshSeq;
    const rows = Array.from(document.querySelectorAll('#terimaItemsContainer .terima-row'));
    const refreshableRows = rows.filter(row => {
        const batchInput = row.querySelector('.item-batch');
        const barangId = row.querySelector('.item-barang-id')?.value?.trim() || '';
        return batchInput && barangId && batchInput.dataset.manualEdited !== 'true';
    });

    refreshableRows.forEach(row => {
        const batchInput = row.querySelector('.item-batch');
        if (batchInput) batchInput.value = '';
    });

    for (const row of refreshableRows) {
        if (currentRefreshSeq !== batchRefreshSeq) return;
        await fetchAutoBatchForRow(row);
    }
}

window.fetchAutoBatchForRow = fetchAutoBatchForRow;
window.refreshAllAutoBatches = refreshAllAutoBatches;

function initAllTerimaWorkstationFeatures() {
    const formTerima = document.getElementById('formTerima');
    if (formTerima) {
        formTerima.addEventListener('submit', handleTerimaFormSubmit);
    }

    const itemsContainer = document.getElementById('terimaItemsContainer');
    if (itemsContainer) {
        itemsContainer.addEventListener('input', function (e) {
            const target = e.target;
            if (target && target.classList && target.classList.contains('item-batch')) {
                target.dataset.manualEdited = 'true';
                const row = target.closest('.terima-row');
                const prevTimer = batchDupCheckTimers.get(target);
                if (prevTimer) clearTimeout(prevTimer);
                batchDupCheckTimers.set(target, setTimeout(() => {
                    checkRowBatchDuplicate(row);
                }, 350));
            }
        });

        itemsContainer.addEventListener('focusout', function (e) {
            const target = e.target;
            if (target && target.classList && target.classList.contains('item-batch')) {
                const prevTimer = batchDupCheckTimers.get(target);
                if (prevTimer) clearTimeout(prevTimer);
                checkRowBatchDuplicate(target.closest('.terima-row'));
            }
        });

        itemsContainer.addEventListener('change', function (e) {
            const target = e.target;
            if (target && target.classList && target.classList.contains('po-grade-select')) {
                checkRowBatchDuplicate(target.closest('.terima-row'));
            }
        });
    }

    const gudangIdSelect = document.getElementById('gudang_id');
    if (gudangIdSelect) {
        gudangIdSelect.addEventListener('change', function () {
            checkAllRowsBatchDuplicate();
        });
    }

    const terimaTglEl = document.getElementById('terima_tgl');
    if (terimaTglEl) {
        terimaTglEl.addEventListener('change', function () {
            if (this.value && /^\d{4}-\d{2}-\d{2}$/.test(this.value)) {
                refreshAllAutoBatches();
            }
        });
    }

    document.querySelectorAll('.terima-row').forEach(row => {
        initBarangCombobox(row);
        const hiddenId = row.querySelector('.item-barang-id');
        const batchInput = row.querySelector('.item-batch');
        if (batchInput) {
            const batchVal = batchInput.value.trim();
            if (batchVal === '' || batchVal.endsWith('-')) {
                delete batchInput.dataset.manualEdited;
                if (batchVal.endsWith('-')) {
                    batchInput.value = '';
                }
            } else if (isEditMode) {
                batchInput.dataset.manualEdited = 'true';
            }
        }
        const isLockedRow = Boolean(row.querySelector('.item-barang-name'));
        if (hiddenId && hiddenId.value && !isLockedRow) {
            const barang = findBarangById(hiddenId.value);
            if (barang) {
                selectBarangItem(row, barang, { isUserChange: false, preserveExisting: true });
            }
        }
        attachExcelKeyboardEventsTerima(row);
    });

    const initialSupplierId = formConfig.oldSupplierId || window.oldSupplierId;
    const initialQcId = formConfig.initialQcId || window.initialQcId;

    if (initialSupplierId && (isEditMode || !initialQcId)) {
        selectSupplier(initialSupplierId);
    }

    if (isEditMode) {
        const terimaNoInputEdit = document.getElementById('terima_no');
        if (terimaNoInputEdit) {
            ['change', 'blur'].forEach(evtName => {
                terimaNoInputEdit.addEventListener(evtName, function () {
                    normalizeTerimaNoInputValue();
                });
            });
        }
        calculateTotalTerima();
        initialTerimaSerialized = getTerimaFormSerialized();
        initialTerimaEditSnapshot = captureTerimaEditFormSnapshot();
        setTimeout(() => {
            initialTerimaSerialized = getTerimaFormSerialized();
            initialTerimaEditSnapshot = captureTerimaEditFormSnapshot();
        }, 150);

        if (formConfig.noChangeInfo) {
            showTerimaToast({
                type: 'info',
                title: 'Tidak Ada Perubahan Data',
                message: formConfig.noChangeInfo
            });
        }
    } else {
        const draftRestored = initTerimaDraftAutoSave();
        initAutoLoadQcTicket(draftRestored);
        initCreateTerimaDateNumberSync();
        calculateTotalTerima();

        const targetQcIdForBatch = formConfig.initialQcId || window.initialQcId || document.getElementById('input_qc_id')?.value;
        if (!targetQcIdForBatch || draftRestored) {
            const needsBatchRefresh = Array.from(document.querySelectorAll('#terimaItemsContainer .terima-row')).some(row => {
                const bId = row.querySelector('.item-barang-id')?.value?.trim() || '';
                const bInput = row.querySelector('.item-batch');
                const val = bInput ? bInput.value.trim() : '';
                return bId !== '' && bInput && bInput.dataset.manualEdited !== 'true' && (val === '' || val.endsWith('-'));
            });
            if (needsBatchRefresh && typeof refreshAllAutoBatches === 'function') {
                refreshAllAutoBatches();
            }
        }
    }

    window.addEventListener('pageshow', function () {
        unlockTerimaSubmitButtons();
    });
}

document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 's') {
        e.preventDefault();
        const btn = document.getElementById('btnSubmitTerima');
        if (btn && !btn.disabled) {
            btn.click();
        }
    }
});

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAllTerimaWorkstationFeatures);
} else {
    initAllTerimaWorkstationFeatures();
}

// =========================================================================
// 7. INTEGRASI REFERENSI RETUR KIRIM ULANG (REPLACE)
// =========================================================================
let openReplaceRetursCache = [];
let openReplaceFetchSeq = 0;

function setReturSelectLocked(isLocked, lockedVal = '') {
    const select = document.getElementById('retur_id');
    const hidden = document.getElementById('retur_id_locked_hidden');
    const badge = document.getElementById('returLockedBadge');
    if (!select) return;

    if (isLocked) {
        const val = (lockedVal !== undefined && lockedVal !== null && lockedVal !== '')
            ? String(lockedVal)
            : String(select.value || '');
        if (val && Array.from(select.options).some(o => o.value === val)) {
            select.value = val;
        }
        select.disabled = true;
        select.classList.add('is-locked-field');
        select.removeAttribute('name');
        if (hidden) {
            hidden.setAttribute('name', 'retur_id');
            hidden.value = val;
        }
        if (badge) {
            badge.style.display = 'inline-flex';
        }
    } else {
        select.disabled = false;
        select.classList.remove('is-locked-field');
        select.setAttribute('name', 'retur_id');
        if (hidden) {
            hidden.removeAttribute('name');
            hidden.value = '';
        }
        if (badge) {
            badge.style.display = 'none';
        }
    }
}

function resetReturReplaceBar() {
    openReplaceRetursCache = [];
    openReplaceFetchSeq += 1;
    const bar = document.getElementById('returReplaceBar');
    const select = document.getElementById('retur_id');
    const info = document.getElementById('returReplaceInfo');
    setReturSelectLocked(false, '');
    if (select) {
        select.innerHTML = '<option value="">-- Tidak Ditautkan ke Retur --</option>';
        select.value = '';
    }
    if (info) info.textContent = '';
    if (bar) bar.style.display = 'none';
    clearAllRowReturDtlLinks();
}

function clearAllRowReturDtlLinks() {
    document.querySelectorAll('.terima-row').forEach(row => {
        const input = row.querySelector('.item-returdtl-id');
        if (input) input.value = '';
        const badge = row.querySelector('.row-retur-replace-badge');
        if (badge) {
            badge.style.display = 'none';
            badge.innerHTML = '';
        }
    });
}

function fetchOpenReplaceReturs(supplierId, poId = '', preselectReturId = '', options = {}) {
    const url = formConfig.openReplaceRetursUrl || '';
    const bar = document.getElementById('returReplaceBar');
    const select = document.getElementById('retur_id');
    const info = document.getElementById('returReplaceInfo');
    if (!url || !select || !supplierId) {
        return;
    }

    const seq = ++openReplaceFetchSeq;
    const params = new URLSearchParams({ supplier_id: String(supplierId) });
    if (poId) {
        params.set('po_id', String(poId));
    }

    fetch(`${url}?${params.toString()}`, { headers: { 'Accept': 'application/json' } })
        .then(res => res.json())
        .then(json => {
            if (seq !== openReplaceFetchSeq) {
                return;
            }
            const returs = Array.isArray(json.returs) ? json.returs : [];
            openReplaceRetursCache = returs;

            const existingSelected = preselectReturId ? String(preselectReturId) : (select.value || '');
            const preservedOption = existingSelected
                ? Array.from(select.options).find(o => o.value === existingSelected)
                : null;
            const preservedLabel = preservedOption ? preservedOption.textContent : '';

            select.innerHTML = '<option value="">-- Tidak Ditautkan ke Retur --</option>';
            let foundSelected = false;

            returs.forEach(r => {
                const opt = document.createElement('option');
                opt.value = String(r.retur_id);
                const poTag = r.po_no ? `PO ${r.po_no}` : 'Non-PO';
                opt.textContent = `${r.retur_no} • ${poTag} (${r.retur_tgl_fmt || '-'} | Sisa: ${Number(r.total_sisa_qty || 0).toLocaleString('id-ID')})`;
                if (existingSelected && String(r.retur_id) === existingSelected) {
                    opt.selected = true;
                    foundSelected = true;
                }
                select.appendChild(opt);
            });

            if (existingSelected && !foundSelected && preservedLabel) {
                const opt = document.createElement('option');
                opt.value = existingSelected;
                opt.textContent = preservedLabel;
                opt.selected = true;
                select.appendChild(opt);
                foundSelected = true;
            }

            if (poId && returs.length === 1 && !foundSelected && !existingSelected) {
                select.value = String(returs[0].retur_id);
                foundSelected = true;
            }

            const activeQcId = document.getElementById('input_qc_id')?.value || '';
            const qcReturId = options.qcReturId
                ? String(options.qcReturId)
                : (currentLoadedQcTicket && currentLoadedQcTicket.retur_id ? String(currentLoadedQcTicket.retur_id) : '');
            const initialReturId = formConfig.initialReturId ? String(formConfig.initialReturId) : '';
            const hasActivePoOrQc = Boolean(poId) || Boolean(activeQcId);

            const lockedByQc = Boolean(qcReturId) && Boolean(select.value);
            const lockedByInitial = Boolean(initialReturId) && hasActivePoOrQc && Boolean(select.value);
            const lockedBySinglePoRetur = Boolean(poId) && returs.length === 1 && Boolean(select.value);
            const shouldLock = lockedByQc || lockedByInitial || lockedBySinglePoRetur;

            setReturSelectLocked(shouldLock, select.value);

            if (bar) {
                bar.style.display = (returs.length > 0 || foundSelected) ? 'flex' : 'none';
            }
            if (info) {
                info.textContent = returs.length > 0
                    ? `${returs.length} dokumen retur REPLACE terbuka tersedia untuk supplier ini.`
                    : '';
            }

            if (foundSelected && select.value) {
                syncReturDtlLinksToRows(select.value, false);
            }
        })
        .catch(() => {});
}

function syncReturDtlLinksToRows(returId, allowAutofillEmpty = true) {
    if (!returId) {
        clearAllRowReturDtlLinks();
        return;
    }

    const returObj = openReplaceRetursCache.find(r => String(r.retur_id) === String(returId));
    if (!returObj || !Array.isArray(returObj.items)) {
        return;
    }

    const poSelectEl = document.getElementById('po_id');
    const isNonPo = !poSelectEl || !poSelectEl.value;
    const rows = Array.from(document.querySelectorAll('.terima-row'));

    // Jika mode Non-PO create dan hanya ada 1 baris kosong tanpa barang, auto-isi dari item retur REPLACE
    if (allowAutofillEmpty && !isEditMode && isNonPo && rows.length === 1) {
        const firstBarangId = rows[0].querySelector('.item-barang-id')?.value;
        if (!firstBarangId && returObj.items.length > 0) {
            const container = document.getElementById('terimaItemsContainer');
            if (container) {
                container.innerHTML = '';
                terimaRowIndex = 0;
                returObj.items.forEach((rit, idx) => {
                    const newRow = addTerimaRow(false);
                    if (!newRow) return;
                    const barangObj = typeof findBarangById === 'function' ? findBarangById(rit.barang_id) : null;
                    if (barangObj && typeof selectBarangItem === 'function') {
                        selectBarangItem(newRow, barangObj, { isUserChange: false, preserveExisting: false });
                    } else {
                        const hid = newRow.querySelector('.item-barang-id');
                        if (hid) hid.value = rit.barang_id;
                    }
                    const qtyInput = newRow.querySelector('.item-terima-qty');
                    if (qtyInput) qtyInput.value = rit.sisa_replace_qty;
                    const hargaInput = newRow.querySelector('.item-harga');
                    if (hargaInput && rit.harga_satuan > 0) hargaInput.value = rit.harga_satuan;
                    if (rit.grade_cd) {
                        const gradeSel = newRow.querySelector('.po-grade-select');
                        if (gradeSel) gradeSel.value = rit.grade_cd;
                    }
                });
                if (typeof calculateTotalTerima === 'function') {
                    calculateTotalTerima();
                }
            }
        }
    }

    // Petakan returdtl_id ke setiap baris yang barang_id (dan podtl_id jika ada) cocok
    document.querySelectorAll('.terima-row').forEach(row => {
        const barangId = row.querySelector('.item-barang-id')?.value;
        const podtlInput = row.querySelector('input[name$="[podtl_id]"]');
        const podtlId = podtlInput ? podtlInput.value : '';
        const returDtlInput = row.querySelector('.item-returdtl-id');
        const badge = row.querySelector('.row-retur-replace-badge');

        if (!barangId || !returDtlInput) return;

        let matched = null;
        if (podtlId) {
            matched = returObj.items.find(it => String(it.podtl_id || '') === String(podtlId) && String(it.barang_id) === String(barangId));
        }
        if (!matched) {
            matched = returObj.items.find(it => String(it.barang_id) === String(barangId));
        }

        if (matched) {
            returDtlInput.value = matched.returdtl_id;
            if (badge) {
                badge.style.display = 'block';
                badge.innerHTML = `<span class="badge" style="background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; font-size: 0.68rem; font-weight: 700; padding: 1px 6px; border-radius: 4px;">Pengganti Retur ${escapeHtml(returObj.retur_no)} (Sisa: ${Number(matched.sisa_replace_qty).toLocaleString('id-ID')})</span>`;
            }
        } else {
            returDtlInput.value = '';
            if (badge) {
                badge.style.display = 'none';
                badge.innerHTML = '';
            }
        }
    });
}

function onReturReplaceSelected(returId) {
    syncReturDtlLinksToRows(returId, true);
    if (!isEditMode && typeof saveTerimaCreateDraft === 'function') {
        saveTerimaCreateDraft();
    }
}
window.onReturReplaceSelected = onReturReplaceSelected;
