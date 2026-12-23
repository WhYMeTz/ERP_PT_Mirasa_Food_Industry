/**
 * =========================================================================
 * ERP PT MIRASA - MASTER FORMULA RESEP PRODUKSI (BOM) FORM JAVASCRIPT
 * =========================================================================
 */

let materialIndex = 0;
let isBomSubmitting = false;
let activeMaterialCategory = 'ALL';
let activeTargetTypeFilter = 'ALL';

let activeComboboxContext = null;
let comboboxItems = [];
let highlightedComboboxIndex = -1;

function getBahanBakuList() {
    return (window.appConfig && Array.isArray(window.appConfig.bahanBakuList))
        ? window.appConfig.bahanBakuList
        : [];
}

function findBahanById(id) {
    const target = String(id ?? '').trim();
    if (!target) return null;
    return getBahanBakuList().find(b => String(b.barang_id ?? '') === target) || null;
}

function formatMaterialDisplayText(item) {
    if (!item) return '';
    const jenis = item.jenis_barang_cd || (item.jenis_barang ? item.jenis_barang.jenis_barang_cd : '');
    const jenisSuffix = jenis ? ` (${jenis})` : '';
    return `[${item.barang_cd || '-'}] ${item.barang_nm || ''}${jenisSuffix}`;
}

function getMaterialCategory(item) {
    if (!item) return 'LAINNYA';
    if (item.kategori_filter) {
        return String(item.kategori_filter).toUpperCase();
    }

    const rawCd = item.jenis_barang_cd || (item.jenis_barang ? item.jenis_barang.jenis_barang_cd : '') || '';
    const catCd = String(rawCd).trim().toUpperCase();
    const name = String(item.barang_nm || '');

    if (catCd === 'WIP') return 'WIP';
    if (catCd === 'RAW' || catCd === 'BB') return 'BAHAN_BAKU';

    const isPack = catCd === 'PACK'
        || (catCd === 'BP' && /(PLASTIK|KARTON|ROLL|LAKBAN|SARUNG|RAFIA|KEMAS|BOX|KARUNG)/i.test(name));
    if (isPack) return 'KEMASAN';

    if (catCd === 'SUPP' || catCd === 'BUMBU' || catCd === 'BP') return 'BAHAN_PENOLONG';
    return 'LAINNYA';
}

function buildMaterialOptionsHtml(selectedId = '', category = activeMaterialCategory) {
    const bahanList = getBahanBakuList();
    const normalizedSelectedId = selectedId !== null && selectedId !== undefined ? String(selectedId).trim() : '';

    let options = '<option value="">-- Pilih Bahan Baku / Penolong --</option>';

    bahanList.forEach(b => {
        const itemId = String(b.barang_id ?? '');
        const itemCategory = getMaterialCategory(b);
        const isSelected = normalizedSelectedId !== '' && itemId === normalizedSelectedId;

        if (category !== 'ALL' && itemCategory !== category && !isSelected) {
            return;
        }

        const jenis = b.jenis_barang_cd || (b.jenis_barang ? b.jenis_barang.jenis_barang_cd : '');
        const satuanNm = b.satuan_dasar ? (b.satuan_dasar.satuan_nm || '') : '';
        const jenisSuffix = jenis ? ` (${escapeHtml(jenis)})` : '';
        const selectedAttr = isSelected ? 'selected' : '';

        options += `<option value="${escapeHtml(itemId)}" data-satuan="${escapeHtml(satuanNm)}" ${selectedAttr}>[${escapeHtml(b.barang_cd)}] ${escapeHtml(b.barang_nm)}${jenisSuffix}</option>`;
    });

    return options;
}

/**
 * Filter opsi dropdown bahan pada baris tabel berdasarkan kategori aktif.
 * Baris yang sudah memiliki bahan terpilih tetap mempertahankan nilainya.
 */
function filterMaterialCategory(category, btn) {
    activeMaterialCategory = category || 'ALL';

    document.querySelectorAll('.category-segment-btn').forEach(el => {
        el.classList.remove('active');
    });
    if (btn) {
        btn.classList.add('active');
    }

    const tbody = document.getElementById('materialsBody');
    if (!tbody) return;

    tbody.querySelectorAll('tr').forEach(tr => {
        const selectEl = tr.querySelector('.mat-select');
        if (!selectEl) return;

        const currentValue = String(selectEl.value || '').trim();
        selectEl.innerHTML = buildMaterialOptionsHtml(currentValue, activeMaterialCategory);
        selectEl.value = currentValue;
        onMaterialSelected(selectEl);

        const searchInput = tr.querySelector('.mat-search-input');
        if (searchInput) {
            const selectedItem = findBahanById(currentValue);
            searchInput.value = selectedItem ? formatMaterialDisplayText(selectedItem) : '';
        }
    });

    if (activeComboboxContext && activeComboboxContext.type === 'material') {
        renderMaterialComboboxList(
            activeComboboxContext.searchInput.value,
            activeComboboxContext.selectEl?.value || ''
        );
    }
}

function filterTargetProductType(targetType, btn) {
    activeTargetTypeFilter = targetType || 'ALL';

    document.querySelectorAll('.target-type-pill').forEach(el => {
        el.classList.remove('active');
    });
    if (btn) {
        btn.classList.add('active');
    }

    if (activeComboboxContext && activeComboboxContext.type === 'target') {
        const currentSelectedId = activeComboboxContext.selectEl?.value || '';
        renderTargetProductComboboxList(activeComboboxContext.searchInput.value, currentSelectedId);
    }
}

function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return text.toString().replace(/[&<>"']/g, function (m) {
        return map[m];
    });
}

/**
 * Update ringkasan jumlah komponen & batch di sticky bottom bar
 */
function updateBomSummary() {
    const tbody = document.getElementById('materialsBody');
    const countEl = document.getElementById('bomComponentCount');
    if (tbody && countEl) {
        countEl.textContent = String(tbody.querySelectorAll('tr').length);
    }

    const batchInput = document.getElementById('batch_ukuran_qty');
    const satuanEl = document.getElementById('targetSatuanLabel');
    const batchSummaryEl = document.getElementById('bomBatchSummary');
    if (batchInput && batchSummaryEl) {
        const val = parseFloat(batchInput.value);
        const satuan = satuanEl ? satuanEl.textContent.trim() : 'Unit';
        batchSummaryEl.textContent = (!isNaN(val) && val > 0 ? val : 0) + ' ' + satuan;
    }
}

/**
 * Perbarui nomor urut baris pada tabel komposisi
 */
function renumberMaterialRows() {
    const tbody = document.getElementById('materialsBody');
    if (!tbody) return;
    tbody.querySelectorAll('tr').forEach((tr, idx) => {
        const numCell = tr.querySelector('.bom-row-num');
        if (numCell) {
            numCell.textContent = String(idx + 1);
        }
    });
    updateBomSummary();
}

/**
 * Handle perubahan produk target jadi / WIP
 */
function onTargetProductChanged(selectEl) {
    if (!selectEl) return;
    const selectedOpt = selectEl.selectedOptions[0];
    const satuan = selectedOpt ? selectedOpt.getAttribute('data-satuan') : 'Unit';
    const labelEl = document.getElementById('targetSatuanLabel');
    if (labelEl) {
        labelEl.textContent = satuan || 'Unit';
    }
    updateBomSummary();
}

/**
 * Tambah baris bahan baku/penolong baru ke tabel BOM
 */
function addMaterialRow(initialData = null) {
    const tbody = document.getElementById('materialsBody');
    if (!tbody) return;

    const tr = document.createElement('tr');
    tr.id = `mat-row-${materialIndex}`;

    const selectedId = (initialData && initialData.barang_mentah_id !== undefined && initialData.barang_mentah_id !== null)
        ? String(initialData.barang_mentah_id)
        : '';
    const options = buildMaterialOptionsHtml(selectedId, activeMaterialCategory);
    const selectedItem = findBahanById(selectedId);
    const selectedDisplayText = selectedItem ? formatMaterialDisplayText(selectedItem) : '';

    const qtyVal = (initialData && initialData.kebutuhan_qty !== undefined && initialData.kebutuhan_qty !== null)
        ? initialData.kebutuhan_qty
        : '';
    const catVal = initialData ? (initialData.catatan_txt || '') : '';
    let satuanVal = initialData ? (initialData.satuan_nm || '-') : '-';
    if ((!satuanVal || satuanVal === '-') && selectedItem && selectedItem.satuan_dasar) {
        satuanVal = selectedItem.satuan_dasar.satuan_nm || '-';
    }

    tr.innerHTML = `
        <td class="bom-row-num">${tbody.children.length + 1}</td>
        <td>
            <div class="bom-combobox" data-combobox="material">
                <select name="items[${materialIndex}][barang_mentah_id]" class="bom-row-control mat-select material-select bom-combobox-native-select" required onchange="onMaterialSelected(this)">
                    ${options}
                </select>
                <div class="bom-combobox-input-wrap">
                    <input type="text"
                           class="bom-row-control bom-combobox-search mat-search-input"
                           value="${escapeHtml(selectedDisplayText)}"
                           placeholder="Ketik kode atau nama bahan..."
                           autocomplete="off"
                           aria-label="Cari Bahan Baku / Penolong">
                    <button type="button"
                            class="bom-combobox-toggle"
                            tabindex="-1"
                            aria-label="Buka daftar bahan">
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                </div>
            </div>
        </td>
        <td>
            <input type="number" step="0.0001" min="0.0001" name="items[${materialIndex}][kebutuhan_qty]" value="${escapeHtml(qtyVal)}" class="bom-row-control mat-qty tabular-nums" placeholder="0" style="font-weight: 700; text-align: right;" required>
        </td>
        <td class="satuan-display">${escapeHtml(satuanVal)}</td>
        <td>
            <input type="text" name="items[${materialIndex}][catatan_txt]" value="${escapeHtml(catVal)}" class="bom-row-control" placeholder="Misal: Grade A, 1.5 kg/karton">
        </td>
        <td style="text-align: center; padding-top: 0.65rem;">
            <button type="button" class="btn-remove-material" onclick="removeMaterialRow(this)" title="Hapus Baris" aria-label="Hapus baris komponen">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </button>
        </td>
    `;

    tbody.appendChild(tr);

    const selectElem = tr.querySelector('.mat-select');
    if (selectElem && selectElem.value) {
        onMaterialSelected(selectElem);
    }
    initMaterialCombobox(tr);

    materialIndex++;
    renumberMaterialRows();
}

/**
 * Hapus baris bahan baku (minimal 1 baris dipertahankan tanpa alert/confirm)
 */
function removeMaterialRow(btn) {
    const tbody = document.getElementById('materialsBody');
    if (!tbody || !btn) return;

    const tr = btn.closest('tr');
    if (!tr) return;

    if (tbody.children.length > 1) {
        tr.remove();
        renumberMaterialRows();
    } else {
        tr.querySelectorAll('input, select').forEach(inp => {
            inp.value = '';
            clearBomFieldError(inp);
        });
        const satDisp = tr.querySelector('.satuan-display');
        if (satDisp) satDisp.textContent = '-';
        if (typeof window.showErpToast === 'function') {
            window.showErpToast({
                type: 'warning',
                title: 'Minimal 1 Baris Komponen',
                message: 'Formula resep harus memiliki minimal 1 baris komponen bahan.',
                duration: 4000
            });
        }
    }
}

/**
 * Update display satuan saat bahan dipilih
 */
function onMaterialSelected(selectEl) {
    const row = selectEl ? selectEl.closest('tr') : null;
    if (!row) return;
    const selectedOpt = selectEl.selectedOptions[0];
    const satuan = selectedOpt ? selectedOpt.getAttribute('data-satuan') : '-';
    const satEl = row.querySelector('.satuan-display');
    if (satEl) {
        satEl.textContent = satuan || '-';
    }
}

/**
 * Periksa apakah tabel komposisi memiliki > 1 baris atau ada baris yang sudah terisi
 */
function hasFilledMaterialRows() {
    const tbody = document.getElementById('materialsBody');
    if (!tbody) return false;

    const rows = tbody.querySelectorAll('tr');
    if (rows.length > 1) {
        return true;
    }

    for (const tr of rows) {
        const matVal = tr.querySelector('.mat-select')?.value || '';
        const qtyVal = tr.querySelector('.mat-qty')?.value || '';
        const noteVal = tr.querySelector('input[name*="[catatan_txt]"]')?.value || '';
        if (String(matVal).trim() !== '' || String(qtyVal).trim() !== '' || String(noteVal).trim() !== '') {
            return true;
        }
    }

    return false;
}

function openConfirmClearRowsModal() {
    const tbody = document.getElementById('materialsBody');
    if (!tbody) return;

    if (!hasFilledMaterialRows()) {
        clearAllBomValidationErrors();
        const firstSearch = tbody.querySelector('.mat-search-input') || tbody.querySelector('.mat-select');
        if (firstSearch) {
            firstSearch.focus();
        }
        if (typeof window.showErpToast === 'function') {
            window.showErpToast({
                type: 'info',
                title: 'Tabel Sudah Kosong',
                message: 'Saat ini hanya terdapat 1 baris kosong pada tabel komposisi.',
                duration: 3000
            });
        }
        return;
    }

    const modal = document.getElementById('modalConfirmClearRows');
    if (modal) {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
}

function closeConfirmClearRowsModal() {
    const modal = document.getElementById('modalConfirmClearRows');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

function executeClearAllRows() {
    const tbody = document.getElementById('materialsBody');
    if (tbody) {
        tbody.innerHTML = '';
        materialIndex = 0;
        clearAllBomValidationErrors();
        addMaterialRow();
        updateBomSummary();
    }
    closeConfirmClearRowsModal();
}

/* =========================================================================
 * INLINE VALIDATION & BANNER ENGINE (SERAGAM PO PEMBELIAN)
 * ========================================================================= */

function getBomErrorAnchor(element) {
    if (!element) return null;
    const combobox = element.closest('.bom-combobox');
    if (combobox) return combobox;
    const batchWrap = element.closest('.bom-batch-input-wrap');
    if (batchWrap) return batchWrap;
    return element;
}

function clearBomFieldError(element) {
    if (!element) return;
    element.classList.remove('is-invalid');
    const combobox = element.closest('.bom-combobox');
    if (combobox) {
        combobox.querySelectorAll('.bom-combobox-search, .bom-combobox-native-select').forEach(el => {
            el.classList.remove('is-invalid');
        });
    }
    const anchor = getBomErrorAnchor(element);
    if (anchor && anchor.nextElementSibling && anchor.nextElementSibling.classList.contains('field-error-text')) {
        anchor.nextElementSibling.remove();
    }

    if (document.querySelectorAll('#bomForm .is-invalid').length === 0) {
        const banner = document.getElementById('bomValidationBanner');
        if (banner) {
            banner.style.display = 'none';
            banner.innerHTML = '';
        }
    }
}

function applyBomFieldError(element, message) {
    if (!element) return;
    element.classList.add('is-invalid');
    const combobox = element.closest('.bom-combobox');
    if (combobox) {
        const searchInput = combobox.querySelector('.bom-combobox-search');
        if (searchInput) {
            searchInput.classList.add('is-invalid');
        }
    }

    const anchor = getBomErrorAnchor(element);
    if (anchor) {
        let msgEl = anchor.nextElementSibling;
        if (!msgEl || !msgEl.classList.contains('field-error-text')) {
            msgEl = document.createElement('div');
            msgEl.className = 'field-error-text';
            anchor.insertAdjacentElement('afterend', msgEl);
        }
        msgEl.textContent = message;
    }

    if (!element.dataset.bomClearBound) {
        element.dataset.bomClearBound = '1';
        const clearHandler = function () {
            clearBomFieldError(element);
        };
        element.addEventListener('input', clearHandler);
        element.addEventListener('change', clearHandler);
    }
}

function clearAllBomValidationErrors() {
    const banner = document.getElementById('bomValidationBanner');
    if (banner) {
        banner.style.display = 'none';
        banner.innerHTML = '';
    }
    document.querySelectorAll('#bomForm .is-invalid').forEach(el => {
        el.classList.remove('is-invalid');
    });
    document.querySelectorAll('#bomForm .field-error-text').forEach(el => el.remove());
}

function showBomValidationFeedback(errors) {
    const banner = document.getElementById('bomValidationBanner');
    if (banner) {
        let listHtml = '';
        errors.forEach(err => {
            listHtml += `<li>${escapeHtml(err)}</li>`;
        });
        banner.innerHTML = `
            <div class="bom-validation-banner-title">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>Terdapat ${errors.length} data yang belum lengkap atau perlu diperiksa:</span>
            </div>
            <ul class="bom-validation-banner-list">${listHtml}</ul>
        `;
        banner.style.display = 'block';
    }

    if (typeof window.showErpToast === 'function') {
        window.showErpToast({
            type: 'error',
            title: `Terdapat ${errors.length} kesalahan pada formulir:`,
            items: errors,
            duration: 7000
        });
    }
}

function validateBomForm() {
    clearAllBomValidationErrors();

    const errors = [];
    let firstErrorElement = null;

    function markError(element, message) {
        if (element) {
            applyBomFieldError(element, message);
            if (!firstErrorElement) {
                firstErrorElement = element;
            }
        }
        errors.push(message);
    }

    const bomNoEl = document.querySelector('#bomForm input[name="bom_no"]');
    const bomNmEl = document.querySelector('#bomForm input[name="bom_nm"]');
    const barangJadiEl = document.getElementById('barang_jadi_id');
    const batchQtyEl = document.getElementById('batch_ukuran_qty');

    if (!bomNoEl || !bomNoEl.value.trim()) {
        markError(bomNoEl, 'Nomor resep / BOM wajib diisi.');
    }

    if (!bomNmEl || !bomNmEl.value.trim()) {
        markError(bomNmEl, 'Nama formula resep wajib diisi.');
    }

    const targetProductId = barangJadiEl ? String(barangJadiEl.value || '').trim() : '';
    if (!targetProductId) {
        markError(barangJadiEl, 'Produk jadi target (output) wajib dipilih.');
    }

    const batchQty = batchQtyEl ? parseFloat(batchQtyEl.value) : NaN;
    if (isNaN(batchQty) || batchQty <= 0) {
        markError(batchQtyEl, 'Ukuran batch standar harus lebih besar dari 0.');
    }

    const rows = document.querySelectorAll('#materialsBody tr');
    if (rows.length === 0) {
        errors.push('Minimal harus terdapat 1 baris komponen bahan baku / penolong.');
    } else {
        const seenMaterials = new Map();
        rows.forEach((tr, idx) => {
            const rowNo = idx + 1;
            const matSelect = tr.querySelector('.mat-select');
            const qtyInput = tr.querySelector('.mat-qty');
            const matId = matSelect ? String(matSelect.value || '').trim() : '';

            if (!matId) {
                markError(matSelect, `Baris #${rowNo}: Bahan baku / penolong wajib dipilih.`);
            } else {
                if (targetProductId && matId === targetProductId) {
                    markError(matSelect, `Baris #${rowNo}: Bahan baku tidak boleh sama dengan produk target (output).`);
                } else if (seenMaterials.has(matId)) {
                    const prevRow = seenMaterials.get(matId);
                    markError(matSelect, `Baris #${rowNo}: Bahan baku duplikat dengan baris #${prevRow}.`);
                } else {
                    seenMaterials.set(matId, rowNo);
                }
            }

            const qtyVal = qtyInput ? parseFloat(qtyInput.value) : NaN;
            if (isNaN(qtyVal) || qtyVal <= 0) {
                markError(qtyInput, `Baris #${rowNo}: Takaran kebutuhan harus lebih besar dari 0.`);
            }
        });
    }

    if (errors.length > 0) {
        showBomValidationFeedback(errors);
        if (firstErrorElement) {
            const combobox = firstErrorElement.closest ? firstErrorElement.closest('.bom-combobox') : null;
            const focusTarget = combobox
                ? (combobox.querySelector('.bom-combobox-search') || firstErrorElement)
                : firstErrorElement;
            const scrollTarget = combobox || firstErrorElement;
            scrollTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });
            setTimeout(() => {
                focusTarget.focus({ preventScroll: true });
            }, 150);
        }
        return false;
    }

    return true;
}

/**
 * Inisialisasi formulir BOM
 */
document.addEventListener('DOMContentLoaded', () => {
    const initialDetails = (window.appConfig && window.appConfig.initialDetails)
        ? window.appConfig.initialDetails
        : [];

    if (initialDetails.length > 0) {
        initialDetails.forEach(dtl => {
            addMaterialRow(dtl);
        });
    } else {
        addMaterialRow();
    }

    const targetSelect = document.getElementById('barang_jadi_id');
    if (targetSelect) {
        onTargetProductChanged(targetSelect);
    }
    initTargetProductCombobox();

    window.addEventListener('resize', repositionBomCombobox);
    window.addEventListener('scroll', repositionBomCombobox, true);

    const batchInput = document.getElementById('batch_ukuran_qty');
    if (batchInput) {
        batchInput.addEventListener('input', updateBomSummary);
    }

    const form = document.getElementById('bomForm');
    if (form) {
        form.addEventListener('submit', function (e) {
            if (isBomSubmitting) {
                e.preventDefault();
                return;
            }
            if (!validateBomForm()) {
                e.preventDefault();
                return;
            }
            isBomSubmitting = true;
            const submitBtn = document.getElementById('btnSubmitBom');
            const submitText = document.getElementById('btnSubmitBomText');
            if (submitBtn) {
                submitBtn.classList.add('is-loading');
            }
            if (submitText) {
                submitText.textContent = 'Menyimpan...';
            }
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('modalConfirmClearRows');
            if (modal && modal.style.display === 'flex') {
                closeConfirmClearRowsModal();
            }
        }
    });

    updateBomSummary();
});


/* =========================================================================
 * SEARCHABLE COMBOBOX ENGINE (FIXED FLOATING POPUP - SERAGAM MODUL PO)
 * ========================================================================= */

function getBomComboboxDropdown() {
    let dropdown = document.getElementById('bomComboboxDropdown');
    if (!dropdown) {
        dropdown = document.createElement('div');
        dropdown.id = 'bomComboboxDropdown';
        dropdown.className = 'bom-combobox-dropdown';
        document.body.appendChild(dropdown);
    }
    return dropdown;
}

function repositionBomCombobox() {
    if (!activeComboboxContext || !activeComboboxContext.searchInput) return;
    const dropdown = document.getElementById('bomComboboxDropdown');
    if (!dropdown || dropdown.style.display !== 'block') return;

    const rect = activeComboboxContext.searchInput.getBoundingClientRect();
    const viewportHeight = window.innerHeight || document.documentElement.clientHeight;
    const viewportWidth = window.innerWidth || document.documentElement.clientWidth;
    const dropdownHeight = Math.min(dropdown.scrollHeight || 290, 290);
    const spaceBelow = viewportHeight - rect.bottom - 8;
    const spaceAbove = rect.top - 8;

    const width = Math.max(rect.width, 320);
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

function closeBomCombobox() {
    const dropdown = document.getElementById('bomComboboxDropdown');
    if (dropdown) {
        dropdown.style.display = 'none';
    }
    activeComboboxContext = null;
    comboboxItems = [];
    highlightedComboboxIndex = -1;
}

function updateHighlightedComboboxItem() {
    const dropdown = document.getElementById('bomComboboxDropdown');
    if (!dropdown) return;
    const items = dropdown.querySelectorAll('.bom-combobox-item');
    items.forEach((item, idx) => {
        if (idx === highlightedComboboxIndex) {
            item.classList.add('highlighted');
            item.scrollIntoView({ block: 'nearest' });
        } else {
            item.classList.remove('highlighted');
        }
    });
}

function getTargetProductItems() {
    const selectEl = document.getElementById('barang_jadi_id');
    if (!selectEl) return [];

    return Array.from(selectEl.options)
        .filter(opt => opt.value !== '')
        .map(opt => {
            const id = String(opt.value);
            const kode = opt.getAttribute('data-kode') || '';
            const nama = opt.getAttribute('data-nama') || opt.textContent.trim();
            const satuan = opt.getAttribute('data-satuan') || 'Unit';
            const jenis = opt.getAttribute('data-jenis') || '';
            const targetType = opt.getAttribute('data-target-type') || 'LAINNYA';
            return {
                id,
                kode,
                nama,
                satuan,
                jenis,
                targetType,
                displayText: opt.textContent.trim()
            };
        });
}

function getFilteredTargetProducts(query) {
    const q = (query || '').trim().toLowerCase();
    return getTargetProductItems().filter(item => {
        const matchType = activeTargetTypeFilter === 'ALL' || item.targetType === activeTargetTypeFilter;
        if (!matchType) return false;
        if (!q) return true;
        return item.nama.toLowerCase().includes(q)
            || item.kode.toLowerCase().includes(q)
            || item.displayText.toLowerCase().includes(q);
    });
}

function renderTargetProductComboboxList(query, selectedId) {
    const dropdown = getBomComboboxDropdown();
    const filtered = getFilteredTargetProducts(query);
    comboboxItems = filtered.slice(0, 80);
    highlightedComboboxIndex = -1;

    const filterLabel = activeTargetTypeFilter === 'ALL'
        ? 'Semua Tipe'
        : activeTargetTypeFilter;

    let html = `
        <div class="bom-combobox-header">
            <span>${filtered.length} produk (${escapeHtml(filterLabel)})</span>
            ${filtered.length > 80 ? '<span>Menampilkan 80 teratas</span>' : ''}
        </div>
    `;

    if (comboboxItems.length === 0) {
        html += `
            <div class="bom-combobox-empty">
                Tidak ditemukan produk target untuk "<strong>${escapeHtml(query)}</strong>".
            </div>
        `;
    } else {
        comboboxItems.forEach((item, idx) => {
            const isSelected = String(item.id) === String(selectedId);
            if (isSelected && highlightedComboboxIndex === -1) {
                highlightedComboboxIndex = idx;
            }
            const typeBadge = item.jenis || item.targetType;
            html += `
                <div class="bom-combobox-item ${isSelected ? 'is-selected highlighted' : ''}" data-idx="${idx}" data-id="${escapeHtml(item.id)}">
                    <div style="min-width: 0;">
                        <div class="bom-combobox-item-name">${escapeHtml(item.nama)}</div>
                        <div class="bom-combobox-item-meta">
                            <span class="bom-combobox-item-code">${escapeHtml(item.kode || '-')}</span>
                            <span>&bull; ${escapeHtml(item.satuan)}</span>
                        </div>
                    </div>
                    ${typeBadge ? `<span class="bom-combobox-item-badge">${escapeHtml(typeBadge)}</span>` : ''}
                </div>
            `;
        });
    }

    dropdown.innerHTML = html;

    dropdown.querySelectorAll('.bom-combobox-item').forEach(el => {
        el.addEventListener('mousedown', function (e) {
            e.preventDefault();
            const idx = parseInt(this.dataset.idx, 10);
            const chosen = comboboxItems[idx];
            if (chosen) {
                selectTargetProductItem(chosen);
                closeBomCombobox();
            }
        });
    });

    dropdown.style.display = 'block';
    repositionBomCombobox();

    if (highlightedComboboxIndex >= 0) {
        const highlightedEl = dropdown.querySelector(`.bom-combobox-item[data-idx="${highlightedComboboxIndex}"]`);
        if (highlightedEl) highlightedEl.scrollIntoView({ block: 'nearest' });
    }
}

function selectTargetProductItem(item) {
    const selectEl = document.getElementById('barang_jadi_id');
    const searchInput = document.getElementById('barang_jadi_search');
    if (!selectEl || !item) return;

    selectEl.value = item.id;
    if (searchInput) {
        searchInput.value = item.displayText;
    }
    onTargetProductChanged(selectEl);
    clearBomFieldError(selectEl);
}

function openTargetProductCombobox(showAll = false) {
    const wrapper = document.getElementById('targetProductCombobox');
    const selectEl = document.getElementById('barang_jadi_id');
    const searchInput = document.getElementById('barang_jadi_search');
    if (!wrapper || !selectEl || !searchInput) return;

    activeComboboxContext = {
        type: 'target',
        wrapper,
        selectEl,
        searchInput,
        row: null
    };

    const currentId = String(selectEl.value || '').trim();
    const selectedItem = getTargetProductItems().find(i => i.id === currentId) || null;
    let query = searchInput.value.trim();
    if (showAll || (selectedItem && query === selectedItem.displayText)) {
        query = '';
    }

    renderTargetProductComboboxList(query, currentId);
}

function initTargetProductCombobox() {
    const wrapper = document.getElementById('targetProductCombobox');
    const selectEl = document.getElementById('barang_jadi_id');
    const searchInput = document.getElementById('barang_jadi_search');
    if (!wrapper || !selectEl || !searchInput) return;

    const toggleBtn = wrapper.querySelector('.bom-combobox-toggle');

    searchInput.addEventListener('focus', function () {
        openTargetProductCombobox(false);
    });

    searchInput.addEventListener('input', function () {
        const currentId = String(selectEl.value || '').trim();
        const selectedItem = getTargetProductItems().find(i => i.id === currentId) || null;
        if (selectedItem && this.value.trim() !== selectedItem.displayText) {
            selectEl.value = '';
            onTargetProductChanged(selectEl);
        }
        activeComboboxContext = {
            type: 'target',
            wrapper,
            selectEl,
            searchInput,
            row: null
        };
        renderTargetProductComboboxList(this.value, selectEl.value);
    });

    searchInput.addEventListener('keydown', function (e) {
        const dropdown = document.getElementById('bomComboboxDropdown');
        const isOpen = dropdown && dropdown.style.display === 'block' && activeComboboxContext?.type === 'target';

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (!isOpen) {
                openTargetProductCombobox(false);
                return;
            }
            if (comboboxItems.length > 0) {
                highlightedComboboxIndex = (highlightedComboboxIndex + 1) % comboboxItems.length;
                updateHighlightedComboboxItem();
            }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (!isOpen) {
                openTargetProductCombobox(false);
                return;
            }
            if (comboboxItems.length > 0) {
                highlightedComboboxIndex = (highlightedComboboxIndex - 1 + comboboxItems.length) % comboboxItems.length;
                updateHighlightedComboboxItem();
            }
        } else if (e.key === 'Enter') {
            if (isOpen && comboboxItems.length > 0) {
                e.preventDefault();
                const chosenIdx = highlightedComboboxIndex >= 0 ? highlightedComboboxIndex : 0;
                const chosen = comboboxItems[chosenIdx];
                if (chosen) {
                    selectTargetProductItem(chosen);
                    closeBomCombobox();
                }
            }
        } else if (e.key === 'Escape') {
            if (isOpen) {
                e.preventDefault();
                closeBomCombobox();
            }
        }
    });

    searchInput.addEventListener('blur', function () {
        setTimeout(() => {
            if (activeComboboxContext && activeComboboxContext.searchInput === searchInput) {
                closeBomCombobox();
            }
            const currentId = String(selectEl.value || '').trim();
            const selectedItem = getTargetProductItems().find(i => i.id === currentId) || null;
            searchInput.value = selectedItem ? selectedItem.displayText : '';
        }, 150);
    });

    if (toggleBtn) {
        toggleBtn.addEventListener('mousedown', function (e) {
            e.preventDefault();
            const dropdown = document.getElementById('bomComboboxDropdown');
            const isOpenForThis = dropdown && dropdown.style.display === 'block' && activeComboboxContext?.searchInput === searchInput;
            if (isOpenForThis) {
                closeBomCombobox();
            } else {
                searchInput.focus();
                openTargetProductCombobox(true);
            }
        });
    }
}

function getFilteredMaterials(query) {
    const q = (query || '').trim().toLowerCase();
    return getBahanBakuList().filter(b => {
        const matchCat = activeMaterialCategory === 'ALL' || getMaterialCategory(b) === activeMaterialCategory;
        if (!matchCat) return false;
        if (!q) return true;
        const name = String(b.barang_nm || '').toLowerCase();
        const code = String(b.barang_cd || '').toLowerCase();
        return name.includes(q) || code.includes(q);
    });
}

function getMaterialCategoryLabel(cat) {
    switch (cat) {
        case 'BAHAN_BAKU': return 'Bahan Baku';
        case 'BAHAN_PENOLONG': return 'Penolong';
        case 'KEMASAN': return 'Kemasan';
        case 'WIP': return 'WIP';
        default: return 'Semua Kategori';
    }
}

function renderMaterialComboboxList(query, selectedId) {
    const dropdown = getBomComboboxDropdown();
    const filtered = getFilteredMaterials(query);
    comboboxItems = filtered.slice(0, 80);
    highlightedComboboxIndex = -1;

    const catLabel = getMaterialCategoryLabel(activeMaterialCategory);

    let html = `
        <div class="bom-combobox-header">
            <span>${filtered.length} bahan (${escapeHtml(catLabel)})</span>
            ${filtered.length > 80 ? '<span>Menampilkan 80 teratas</span>' : ''}
        </div>
    `;

    if (comboboxItems.length === 0) {
        html += `
            <div class="bom-combobox-empty">
                Tidak ditemukan bahan untuk "<strong>${escapeHtml(query)}</strong>".
            </div>
        `;
    } else {
        comboboxItems.forEach((b, idx) => {
            const itemId = String(b.barang_id ?? '');
            const isSelected = itemId === String(selectedId);
            if (isSelected && highlightedComboboxIndex === -1) {
                highlightedComboboxIndex = idx;
            }
            const jenis = b.jenis_barang_cd || (b.jenis_barang ? b.jenis_barang.jenis_barang_cd : '');
            const satuanNm = b.satuan_dasar ? (b.satuan_dasar.satuan_nm || '-') : '-';

            html += `
                <div class="bom-combobox-item ${isSelected ? 'is-selected highlighted' : ''}" data-idx="${idx}" data-id="${escapeHtml(itemId)}">
                    <div style="min-width: 0;">
                        <div class="bom-combobox-item-name">${escapeHtml(b.barang_nm)}</div>
                        <div class="bom-combobox-item-meta">
                            <span class="bom-combobox-item-code">${escapeHtml(b.barang_cd || '-')}</span>
                            <span>&bull; ${escapeHtml(satuanNm)}</span>
                        </div>
                    </div>
                    ${jenis ? `<span class="bom-combobox-item-badge">${escapeHtml(jenis)}</span>` : ''}
                </div>
            `;
        });
    }

    dropdown.innerHTML = html;

    dropdown.querySelectorAll('.bom-combobox-item').forEach(el => {
        el.addEventListener('mousedown', function (e) {
            e.preventDefault();
            const idx = parseInt(this.dataset.idx, 10);
            const chosen = comboboxItems[idx];
            if (chosen && activeComboboxContext && activeComboboxContext.row) {
                const targetRow = activeComboboxContext.row;
                selectMaterialItemForRow(targetRow, chosen);
                closeBomCombobox();
                const qtyInput = targetRow.querySelector('.mat-qty');
                if (qtyInput) {
                    qtyInput.focus();
                    qtyInput.select();
                }
            }
        });
    });

    dropdown.style.display = 'block';
    repositionBomCombobox();

    if (highlightedComboboxIndex >= 0) {
        const highlightedEl = dropdown.querySelector(`.bom-combobox-item[data-idx="${highlightedComboboxIndex}"]`);
        if (highlightedEl) highlightedEl.scrollIntoView({ block: 'nearest' });
    }
}

function selectMaterialItemForRow(row, item) {
    if (!row || !item) return;
    const selectEl = row.querySelector('.mat-select');
    const searchInput = row.querySelector('.mat-search-input');
    const itemId = String(item.barang_id ?? '');

    if (selectEl) {
        const hasOption = Array.from(selectEl.options).some(opt => String(opt.value) === itemId);
        if (!hasOption) {
            selectEl.innerHTML = buildMaterialOptionsHtml(itemId, activeMaterialCategory);
        }
        selectEl.value = itemId;
        onMaterialSelected(selectEl);
        clearBomFieldError(selectEl);
    }

    if (searchInput) {
        searchInput.value = formatMaterialDisplayText(item);
    }
}

function openMaterialCombobox(row, showAll = false) {
    if (!row) return;
    const wrapper = row.querySelector('.bom-combobox');
    const selectEl = row.querySelector('.mat-select');
    const searchInput = row.querySelector('.mat-search-input');
    if (!wrapper || !selectEl || !searchInput) return;

    activeComboboxContext = {
        type: 'material',
        wrapper,
        selectEl,
        searchInput,
        row
    };

    const currentId = String(selectEl.value || '').trim();
    const selectedItem = findBahanById(currentId);
    let query = searchInput.value.trim();
    if (showAll || (selectedItem && query === formatMaterialDisplayText(selectedItem))) {
        query = '';
    }

    renderMaterialComboboxList(query, currentId);
}

function initMaterialCombobox(row) {
    if (!row) return;
    const wrapper = row.querySelector('.bom-combobox');
    const selectEl = row.querySelector('.mat-select');
    const searchInput = row.querySelector('.mat-search-input');
    const toggleBtn = row.querySelector('.bom-combobox-toggle');
    if (!wrapper || !selectEl || !searchInput) return;

    searchInput.addEventListener('focus', function () {
        openMaterialCombobox(row, false);
    });

    searchInput.addEventListener('input', function () {
        const currentId = String(selectEl.value || '').trim();
        const selectedItem = findBahanById(currentId);
        if (selectedItem && this.value.trim() !== formatMaterialDisplayText(selectedItem)) {
            selectEl.value = '';
            onMaterialSelected(selectEl);
        }
        activeComboboxContext = {
            type: 'material',
            wrapper,
            selectEl,
            searchInput,
            row
        };
        renderMaterialComboboxList(this.value, selectEl.value);
    });

    searchInput.addEventListener('keydown', function (e) {
        const dropdown = document.getElementById('bomComboboxDropdown');
        const isOpen = dropdown && dropdown.style.display === 'block' && activeComboboxContext?.searchInput === searchInput;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (!isOpen) {
                openMaterialCombobox(row, false);
                return;
            }
            if (comboboxItems.length > 0) {
                highlightedComboboxIndex = (highlightedComboboxIndex + 1) % comboboxItems.length;
                updateHighlightedComboboxItem();
            }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (!isOpen) {
                openMaterialCombobox(row, false);
                return;
            }
            if (comboboxItems.length > 0) {
                highlightedComboboxIndex = (highlightedComboboxIndex - 1 + comboboxItems.length) % comboboxItems.length;
                updateHighlightedComboboxItem();
            }
        } else if (e.key === 'Enter') {
            if (isOpen && comboboxItems.length > 0) {
                e.preventDefault();
                const chosenIdx = highlightedComboboxIndex >= 0 ? highlightedComboboxIndex : 0;
                const chosen = comboboxItems[chosenIdx];
                if (chosen) {
                    selectMaterialItemForRow(row, chosen);
                    closeBomCombobox();
                    const qtyInput = row.querySelector('.mat-qty');
                    if (qtyInput) {
                        qtyInput.focus();
                        qtyInput.select();
                    }
                }
            }
        } else if (e.key === 'Escape') {
            if (isOpen) {
                e.preventDefault();
                closeBomCombobox();
            }
        }
    });

    searchInput.addEventListener('blur', function () {
        setTimeout(() => {
            if (activeComboboxContext && activeComboboxContext.searchInput === searchInput) {
                closeBomCombobox();
            }
            const currentId = String(selectEl.value || '').trim();
            const selectedItem = findBahanById(currentId);
            searchInput.value = selectedItem ? formatMaterialDisplayText(selectedItem) : '';
        }, 150);
    });

    if (toggleBtn) {
        toggleBtn.addEventListener('mousedown', function (e) {
            e.preventDefault();
            const dropdown = document.getElementById('bomComboboxDropdown');
            const isOpenForThis = dropdown && dropdown.style.display === 'block' && activeComboboxContext?.searchInput === searchInput;
            if (isOpenForThis) {
                closeBomCombobox();
            } else {
                searchInput.focus();
                openMaterialCombobox(row, true);
            }
        });
    }
}
