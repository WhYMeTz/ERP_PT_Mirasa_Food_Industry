/**
 * =========================================================================
 * ERP PT MIRASA - TERIMA BARANG (GRN) CREATE JAVASCRIPT
 * =========================================================================
 */

// =========================================================================
// 1. DATA SUPPLIER & FILTER PENCARIAN
// =========================================================================
const isEditMode = Boolean(window.isEditMode);
const suppliersData = window.suppliersData || [];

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
            : `Menampilkan 0 supplier`;
    }

    const paginationDiv = document.getElementById('modal_supplier_pagination');
    if (paginationDiv) {
        paginationDiv.style.display = totalPages > 1 ? 'flex' : 'none';
        document.getElementById('modal_page_info').innerText = `Hal ${modalCurrentPage} dari ${totalPages}`;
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

    let html = '';
    pageItems.forEach((s, idx) => {
        const rowNo = startIdx + idx + 1;
        const badge = getCategoryBadge(s.category, s.categoryName);
        html += `
                <tr class="sup-modal-row" onclick="selectSupplier(${s.id}); closeSupplierModal();">
                    <td style="text-align: center; color: #64748b; font-size: 0.775rem;">${rowNo}</td>
                    <td>
                        <strong style="color: #0284c7; font-family: monospace; font-size: 0.8rem;">${escapeHtml(s.code)}</strong>
                    </td>
                    <td>
                        <strong style="color: #0f172a; font-size: 0.825rem;">${escapeHtml(s.name)}</strong>
                    </td>
                    <td>${badge.html}</td>
                    <td style="font-size: 0.8rem; color: #334155;">
                        ${s.contact && s.contact !== '-' ? escapeHtml(s.contact) : '-'}
                    </td>
                    <td style="font-size: 0.8rem; color: #475569;">
                        ${s.address ? escapeHtml(s.address) : '-'}
                    </td>
                    <td style="text-align: center;">
                        <button type="button" class="btn btn-primary btn-sm" style="padding: 0.2rem 0.6rem; font-size: 0.75rem; font-weight: 600; background: #059669;" onclick="event.stopPropagation(); selectSupplier(${s.id}); closeSupplierModal();">
                            Pilih
                        </button>
                    </td>
                </tr>
            `;
    });

    modalTbody.innerHTML = html;
}

function renderSupplierDropdown(query = '') {
    const q = query.trim().toLowerCase();
    let filtered = suppliersData.filter(s => {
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
                        <a href="javascript:void(0)" onclick="openSupplierModal()" style="color: #0284c7; font-weight: 600; font-size: 0.75rem;">Buka Tabel Daftar Supplier</a>
                    </div>
                </div>
            `;
        return;
    }

    let html = '';
    filtered.slice(0, 15).forEach((s, idx) => {
        const badge = getCategoryBadge(s.category, s.categoryName);
        html += `
                <div class="sup-option-item" data-id="${s.id}" data-idx="${idx}" onclick="selectSupplier(${s.id})">
                    <div style="min-width: 0;">
                        <div style="font-weight: 700; color: #0f172a; font-size: 0.85rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            ${escapeHtml(s.name)}
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.35rem; margin-top: 0.15rem; font-size: 0.725rem; color: #64748b;">
                            <span style="font-family: monospace; font-weight: 700; color: #0284c7;">${escapeHtml(s.code)}</span>
                            ${s.contact && s.contact !== '-' ? `<span>&bull; Telp: ${escapeHtml(s.contact)}</span>` : ''}
                            ${s.address ? `<span>&bull; ${escapeHtml(s.address)}</span>` : ''}
                        </div>
                    </div>
                    <div style="flex-shrink: 0; margin-left: 0.5rem;">
                        ${badge.html}
                    </div>
                </div>
            `;
    });

    supDropdownList.innerHTML = html;
    highlightedSupIndex = -1;
}

function selectSupplier(supplierId) {
    const sup = suppliersData.find(s => s.id == supplierId);
    if (!sup) return;

    supHiddenSelect.value = sup.id;

    const badge = getCategoryBadge(sup.category, sup.categoryName);
    document.getElementById('disp_sup_name').innerText = sup.name;
    document.getElementById('disp_sup_code').innerText = sup.code;
    const catBadgeSpan = document.getElementById('disp_sup_cat_badge');
    if (catBadgeSpan) catBadgeSpan.innerHTML = badge.html;
    const legacyCatSpan = document.getElementById('disp_sup_cat');
    if (legacyCatSpan) legacyCatSpan.innerText = sup.categoryName;
    document.getElementById('disp_sup_contact').innerText =
        (sup.contact && sup.contact !== '-' ? 'Telp: ' + sup.contact : '') +
        (sup.address ? (sup.contact && sup.contact !== '-' ? ' | ' : '') + 'Alamat: ' + sup.address : '');

    selectedSupCard.style.display = 'flex';
    supSearchWrapper.style.display = 'none';
    supDropdownList.style.display = 'none';

    // Auto filter barang kategori sesuai supplier jika relevan
    if (sup.category === 'RAW') {
        const bbChip = document.querySelector('.barang-filter-chip[data-category="BB"]');
        if (bbChip) filterBarangCategory('BB', bbChip);
    } else if (sup.category === 'BUMBU') {
        const bumbuChip = document.querySelector('.barang-filter-chip[data-category="BUMBU"]');
        if (bumbuChip) filterBarangCategory('BUMBU', bumbuChip);
    } else if (sup.category === 'KEMASAN') {
        const packChip = document.querySelector('.barang-filter-chip[data-category="PACK"]');
        if (packChip) filterBarangCategory('PACK', packChip);
    }

    // Auto-set tanggal jatuh tempo berdasarkan TOP Master Supplier (tetap bisa diedit manual)
    const tempoInput = document.getElementById('tgl_jatuh_tempo');
    const terimaTglInput = document.getElementById('terima_tgl');
    if (tempoInput && (!window.isEditMode || !tempoInput.value)) {
        const rawDate = (terimaTglInput && terimaTglInput.value) ? terimaTglInput.value : new Date().toISOString().split('T')[0];
        const parts = rawDate.split('-');
        const baseDate = new Date(parts[0], parts[1] - 1, parts[2]);
        const topDays = parseInt(sup.top_hari, 10) >= 0 ? parseInt(sup.top_hari, 10) : 14;
        baseDate.setDate(baseDate.getDate() + topDays);
        const yyyy = baseDate.getFullYear();
        const mm = String(baseDate.getMonth() + 1).padStart(2, '0');
        const dd = String(baseDate.getDate()).padStart(2, '0');
        tempoInput.value = `${yyyy}-${mm}-${dd}`;
    }

    if (typeof saveTerimaCreateDraft === 'function') {
        saveTerimaCreateDraft();
    }
}

function clearSelectedSupplier() {
    supHiddenSelect.value = '';
    selectedSupCard.style.display = 'none';
    supSearchWrapper.style.display = 'block';
    supSearchInput.value = '';
    renderSupplierDropdown('');
    supDropdownList.style.display = 'block';
    supSearchInput.focus();

    if (typeof saveTerimaCreateDraft === 'function') {
        saveTerimaCreateDraft();
    }
}

// Search input listeners
supSearchInput.addEventListener('input', function () {
    renderSupplierDropdown(this.value);
    supDropdownList.style.display = 'block';
});

supSearchInput.addEventListener('focus', function () {
    renderSupplierDropdown(this.value);
    supDropdownList.style.display = 'block';
});

// Keyboard navigation
supSearchInput.addEventListener('keydown', function (e) {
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
            const id = items[highlightedSupIndex].dataset.id;
            selectSupplier(id);
        }
    } else if (e.key === 'Escape') {
        supDropdownList.style.display = 'none';
    }
});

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

document.addEventListener('click', function (e) {
    if (!supSearchWrapper.contains(e.target) && !e.target.classList.contains('sup-filter-chip')) {
        supDropdownList.style.display = 'none';
    }
});

function escapeHtml(text) {
    if (!text) return '';
    const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return text.toString().replace(/[&<>"']/g, function (m) { return map[m]; });
}

// Prefill selected supplier if available (from old input or selected PO)
// Supplier initialization handled in page wrapper


// =========================================================================
// 2. FILTER KATEGORI BARANG PADA TABEL GRN
// =========================================================================
let activeBarangCategory = 'ALL';

function filterBarangCategory(category, btn) {
    activeBarangCategory = category;
    document.querySelectorAll('.category-segment-btn, .barang-filter-chip').forEach(c => c.classList.remove('active'));
    if (btn) btn.classList.add('active');

    document.querySelectorAll('.item-barang').forEach(select => {
        applyBarangCategoryFilterToSelect(select, category);
    });
}

function applyBarangCategoryFilterToSelect(selectElem, category) {
    const grpBb = selectElem.querySelector('.grp-bb');
    const grpBumbu = selectElem.querySelector('.grp-bumbu');
    const grpPack = selectElem.querySelector('.grp-pack');

    if (category === 'ALL') {
        if (grpBb) grpBb.style.display = '';
        if (grpBumbu) grpBumbu.style.display = '';
        if (grpPack) grpPack.style.display = '';
    } else if (category === 'BB') {
        if (grpBb) grpBb.style.display = '';
        if (grpBumbu) grpBumbu.style.display = 'none';
        if (grpPack) grpPack.style.display = 'none';
    } else if (category === 'BUMBU') {
        if (grpBb) grpBb.style.display = 'none';
        if (grpBumbu) grpBumbu.style.display = '';
        if (grpPack) grpPack.style.display = 'none';
    } else if (category === 'PACK') {
        if (grpBb) grpBb.style.display = 'none';
        if (grpBumbu) grpBumbu.style.display = 'none';
        if (grpPack) grpPack.style.display = '';
    }
}


// =========================================================================
// 3. LOGIKA BARIS PENERIMAAN BARANG, BATCH GENERATOR & KALKULASI
// =========================================================================
let terimaRowIndex = window.selectedPoDetailsCount || 1;

function onPoSelected(poId) {
    if (window.isEditMode) {
        return;
    }
    if (typeof clearTerimaCreateDraft === 'function') {
        clearTerimaCreateDraft();
    }
    const baseUrl = window.terimaCreateUrl || '/gudang/terima/create';
    if (!poId) {
        window.location.href = baseUrl;
        return;
    }
    window.location.href = baseUrl + '?po_id=' + encodeURIComponent(poId);
}

// Salin Semua Sisa PO langsung ke kolom Kuantitas Terima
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

// Kosongkan Semua Kuantitas agar bisa diketik manual sesuai fisik yang datang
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
        tr.innerHTML = `<td class="row-num">${terimaRowIndex + 1}</td>`;
    }

    container.appendChild(tr);
    terimaRowIndex++;
    updateTerimaRowNumbers();
    attachExcelKeyboardEventsTerima(tr);
    calculateTotalTerima();
    if (typeof saveTerimaCreateDraft === 'function') {
        saveTerimaCreateDraft();
    }

    const select = tr.querySelector('.item-barang');
    applyBarangCategoryFilterToSelect(select, activeBarangCategory);

    if (focusNew) {
        select.focus();
    }
}

function removeTerimaRow(btn) {
    const rows = document.querySelectorAll('.terima-row');
    if (rows.length <= 1) {
        alert('Minimal harus ada 1 baris item barang yang diterima.');
        return;
    }
    btn.closest('tr').remove();
    updateTerimaRowNumbers();
    calculateTotalTerima();
    if (typeof saveTerimaCreateDraft === 'function') {
        saveTerimaCreateDraft();
    }
}

function updateTerimaRowNumbers() {
    document.querySelectorAll('.terima-row').forEach((row, idx) => {
        const numElem = row.querySelector('.row-num');
        if (numElem) numElem.innerText = idx + 1;
    });
}

function updateTerimaSatuanAndBatch(selectElem, isUserChange = true) {
    const row = selectElem.closest('tr');
    const selectedOption = selectElem.options ? selectElem.options[selectElem.selectedIndex] : null;
    const barangId = selectElem.value;
    const batchInput = row.querySelector('.item-batch');

    if (!barangId) {
        if (batchInput) {
            batchInput.value = '';
            batchInput.placeholder = 'Pilih barang dahulu';
        }
        const satuanSpan = row.querySelector('.row-satuan');
        if (satuanSpan) satuanSpan.innerText = '-';
        const hargaInput = row.querySelector('.item-harga');
        if (hargaInput) hargaInput.value = 0;
        calculateTotalTerima();
        return;
    }

    const satuan = selectedOption?.dataset?.satuan || '-';
    const defaultHarga = parseFloat(selectedOption?.dataset?.harga || 0);

    const satuanSpan = row.querySelector('.row-satuan');
    if (satuanSpan && satuan !== '-') satuanSpan.innerText = satuan;

    // Otomatis generate inisial barang saja di depan (misal MS-, SK-, UU-)
    // Tidak ada tambahan kode lain di belakangnya, sehingga kosong (misal MS-) agar admin mengisi nomor batch supplier
    if (batchInput) {
        let acronym = selectedOption?.dataset?.acronym || '';
        if (!acronym) {
            const nm = (selectedOption?.dataset?.nm || '').toUpperCase().trim();
            const cd = (selectedOption?.dataset?.cd || '').toUpperCase().trim();
            if (nm.includes('MINYAK SAWIT')) acronym = 'MS';
            else if (nm.includes('MINYAK KELAPA')) acronym = 'MK';
            else if (nm.includes('PERENYAH')) acronym = 'PR';
            else if (nm.includes('PLASTIK HD')) acronym = 'HD';
            else if (nm.includes('LAKBAN KECIL')) acronym = 'LK';
            else if (nm.includes('LAKBAN SEDANG')) acronym = 'LS';
            else if (nm.includes('SINGKONG')) acronym = 'SK';
            else if (nm.includes('UBI UNGU')) acronym = 'UU';
            else if (cd.startsWith('BB-')) {
                const match = cd.match(/^BB-([A-Z]{2,4})\d/i);
                acronym = match ? match[1] : 'BB';
            } else if (cd && !cd.startsWith('BRG-')) {
                const match = cd.match(/^([A-Z]{2,4})\d/i);
                acronym = match ? match[1] : cd.replace(/[^A-Z]/g, '').substring(0, 3);
            } else if (nm) {
                const words = nm.split(/\s+/);
                if (words.length >= 3) {
                    acronym = words[0][0] + words[1][0] + words[2][0];
                } else if (words.length === 2) {
                    acronym = words[0][0] + words[1][0];
                } else {
                    acronym = nm.substring(0, 3);
                }
            } else {
                acronym = 'BRG';
            }
        }
        const prefix = (acronym ? acronym.toUpperCase() : 'BRG') + '-';
        const currentVal = batchInput.value.trim();

        if (!currentVal || currentVal.endsWith('-') || currentVal === prefix) {
            batchInput.value = prefix;
        } else if (currentVal.indexOf('-') > 0) {
            // Pertahankan nomor fisik supplier yang sudah diketik jika user mengganti pilihan barang
            const suffix = currentVal.substring(currentVal.indexOf('-') + 1);
            batchInput.value = prefix + suffix;
        } else {
            batchInput.value = prefix + currentVal;
        }

        batchInput.placeholder = `${prefix}... (isi batch supplier)`;

        // Arahkan kursor langsung ke akhir prefix agar user langsung mengetik nomor batch fisik
        if (document.activeElement === selectElem) {
            setTimeout(() => {
                batchInput.focus();
                const len = batchInput.value.length;
                batchInput.setSelectionRange(len, len);
            }, 50);
        }
    }

    // Auto-detect Grade vs Non-Grade
    const gradeSelect = row.querySelector('.po-grade-select');
    if (gradeSelect) {
        const nmRaw = (selectedOption?.dataset?.nm || selectedOption?.text || '').toUpperCase().trim();
        const cdRaw = (selectedOption?.dataset?.cd || '').toUpperCase().trim();
        const hasGrade = nmRaw.includes('SINGKONG') || cdRaw.startsWith('BB-SK') 
            || nmRaw.includes('KARTON') || nmRaw.includes('DUS') || nmRaw.includes('BOX') 
            || cdRaw.startsWith('BP-KT') || cdRaw.startsWith('BP-BX');
        
        if (!hasGrade) {
            gradeSelect.value = 'NON-GRADE';
        } else if (gradeSelect.value === 'NON-GRADE') {
            gradeSelect.value = 'A';
        }
    }

    const hargaInput = row.querySelector('.item-harga');
    if (hargaInput) {
        if (isUserChange) {
            hargaInput.value = defaultHarga;
        } else if (defaultHarga > 0 && (!hargaInput.value || parseFloat(hargaInput.value) === 0)) {
            hargaInput.value = defaultHarga;
        }
    }
    calculateTotalTerima();
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.terima-row').forEach(row => {
        const selectElem = row.querySelector('.item-barang');
        if (selectElem && selectElem.value) {
            updateTerimaSatuanAndBatch(selectElem, false);
        }
    });
});

function calculateTotalTerima() {
    let totalBruto = 0;
    let totalReject = 0;
    let totalSubtotalBruto = 0;
    let totalDiskon = 0;
    let totalPotongan = 0;
    let totalSubtotalNetto = 0;
    let totalPpn = 0;
    let activeItemCount = 0;
    const overPoItems = [];

    document.querySelectorAll('.terima-row').forEach(row => {
        const selectElem = row.querySelector('.item-barang') || row.querySelector('.item-barang-id');
        const terimaInput = row.querySelector('.item-terima-qty');
        const rejectInput = row.querySelector('.item-reject-qty');
        const hargaInput = row.querySelector('.item-harga');
        const diskonInput = row.querySelector('.item-diskon');
        const potonganInput = row.querySelector('.item-potongan');
        const ppnSelect = row.querySelector('.item-ppn-tipe');

        if (selectElem && selectElem.value) {
            activeItemCount++;
        }

        const terimaQty = parseFloat(terimaInput?.value) || 0;
        const rejectQty = parseFloat(rejectInput?.value) || 0;
        const hargaNominal = parseFloat(hargaInput?.value) || 0;
        const diskonPersen = Math.min(100, Math.max(0, parseFloat(diskonInput?.value) || 0));
        const potonganNominal = Math.max(0, parseFloat(potonganInput?.value) || 0);
        const isPpn11 = ppnSelect ? ppnSelect.value === 'PPN_11' : false;

        // Deteksi Over PO pada Baris Item (jika baris terikat PO)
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

        // Netto Fisik
        const netto = Math.max(0, terimaQty - rejectQty);
        const nettoSpan = row.querySelector('.row-netto');
        if (nettoSpan) {
            nettoSpan.innerText = netto.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        // Nilai Fisik Baris (Kuantitas Netto x Harga Satuan PO - Tanpa potongan komersial/diskon karena urusan tagihan ada di Keuangan)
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

    // Update Banner Over PO Terpadu
    const bannerOverPo = document.getElementById('bannerTerimaOverPo');
    const badgeOverPoCount = document.getElementById('badgeOverPoCount');
    const bannerOverPoText = document.getElementById('bannerTerimaOverPoText');

    if (bannerOverPo) {
        if (overPoItems.length > 0) {
            bannerOverPo.style.display = 'flex';
            if (badgeOverPoCount) {
                badgeOverPoCount.innerText = `${overPoItems.length} Item Over PO`;
            }
            if (bannerOverPoText) {
                const totalLebih = overPoItems.reduce((acc, curr) => acc + curr.selisihLebih, 0);
                bannerOverPoText.innerHTML = `Terdapat <strong>${overPoItems.length} barang</strong> dengan kuantitas terima fisik melebihi sisa pesanan PO (Total kelebihan muatan: <strong>+${totalLebih.toLocaleString('id-ID')}</strong>). Stok fisik tetap dicatat 100% akurat sesuai barang riil.`;
            }
        } else {
            bannerOverPo.style.display = 'none';
        }
    }
    window.currentOverPoItems = overPoItems;

    // Update Tabel Footer
    const brutoDisplay = document.getElementById('totalBrutoQtyDisplay');
    const rejectDisplay = document.getElementById('totalRejectQtyDisplay');
    const nettoDisplay = document.getElementById('totalNettoQtyDisplay');
    const diskonDisplay = document.getElementById('totalTerimaDiskonDisplay');
    const potonganDisplay = document.getElementById('totalTerimaPotonganDisplay');
    const ppnDisplay = document.getElementById('totalTerimaPpnDisplay');
    const nilaiDisplay = document.getElementById('totalTerimaNilaiDisplay');

    if (brutoDisplay) brutoDisplay.innerText = totalBruto.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (rejectDisplay) rejectDisplay.innerText = totalReject.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (nettoDisplay) nettoDisplay.innerText = totalNetto.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (diskonDisplay) diskonDisplay.innerText = totalDiskon > 0 ? '-Rp ' + Math.round(totalDiskon).toLocaleString('id-ID') : '-';
    if (potonganDisplay) potonganDisplay.innerText = totalPotongan > 0 ? '-Rp ' + Math.round(totalPotongan).toLocaleString('id-ID') : '-';
    if (ppnDisplay) ppnDisplay.innerText = totalPpn > 0 ? '+Rp ' + Math.round(totalPpn).toLocaleString('id-ID') : '-';
    if (nilaiDisplay) nilaiDisplay.innerText = 'Rp ' + Math.round(totalSubtotalBruto).toLocaleString('id-ID');

    // Update Bar Ringkasan Terpadu di Footer Tabel & PO Workstation Live Widgets
    const barTotalNetto = document.getElementById('barTotalNetto');
    const barTotalReject = document.getElementById('barTotalReject');
    const barTotalItems = document.getElementById('barTotalItems');
    const barGrandTotal = document.getElementById('barGrandTotal');
    const barTaxSummaryLine = document.getElementById('barTaxSummaryLine'); // Remnant check, safely hidden/removed

    if (barTotalNetto) barTotalNetto.innerText = totalNetto.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (barTotalReject) barTotalReject.innerText = totalReject.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (barTotalItems) barTotalItems.innerText = activeItemCount;
    if (barGrandTotal) barGrandTotal.innerText = 'Rp ' + Math.round(grandTotal).toLocaleString('id-ID');

    // PO Workstation Top & Side Elements
    const topLiveGrandTotal = document.getElementById('topLiveGrandTotal');
    const topLiveItemCount = document.getElementById('topLiveItemCount');
    const sideTotalQty = document.getElementById('sideTotalQty');
    const sideTotalBruto = document.getElementById('sideTotalBruto');
    const sideTotalAfkir = document.getElementById('sideTotalAfkir');
    const sideTotalNetto = document.getElementById('sideTotalNetto');
    const sideTotalDpp = document.getElementById('sideTotalDpp');
    const sideGrandTotal = document.getElementById('sideGrandTotal');

    if (topLiveGrandTotal) topLiveGrandTotal.innerText = totalNetto.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' KG';
    if (topLiveItemCount) topLiveItemCount.innerText = activeItemCount + (activeItemCount > 1 ? ' Items' : ' Item');
    if (sideTotalQty) sideTotalQty.innerText = totalNetto.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (sideTotalBruto) sideTotalBruto.innerText = totalBruto.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' KG';
    if (sideTotalAfkir) sideTotalAfkir.innerText = totalReject.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' KG';
    if (sideTotalNetto) sideTotalNetto.innerText = totalNetto.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' KG';

    // Rincian Komersial disembunyikan di form penerimaan gudang (karena urusan tagihan/faktur diselesaikan di Keuangan)
    const rowSubtotalBruto = document.getElementById('rowSubtotalBruto');
    if (rowSubtotalBruto) rowSubtotalBruto.style.display = 'none';

    const rowDiskon = document.getElementById('rowDiskon');
    if (rowDiskon) rowDiskon.style.display = 'none';

    const rowPotongan = document.getElementById('rowPotongan');
    if (rowPotongan) rowPotongan.style.display = 'none';

    const rowPpn = document.getElementById('rowPpn');
    if (rowPpn) rowPpn.style.display = 'none';

    if (sideTotalDpp) sideTotalDpp.innerText = 'Rp ' + Math.round(totalSubtotalBruto).toLocaleString('id-ID');
    if (sideGrandTotal) sideGrandTotal.innerText = 'Rp ' + Math.round(totalSubtotalBruto).toLocaleString('id-ID');
    if (barGrandTotal) barGrandTotal.innerText = 'Rp ' + Math.round(totalSubtotalBruto).toLocaleString('id-ID');

    if (sideGrandTotal) sideGrandTotal.innerText = 'Rp ' + Math.round(grandTotal).toLocaleString('id-ID');

    // Update Card Ringkasan Tambahan / Halaman Edit
    const globalPotonganInput = document.getElementById('global_potongan');
    const globalPotonganNominal = Math.max(0, parseFloat(globalPotonganInput?.value) || 0);
    const finalGrandTotal = Math.max(0, grandTotal - globalPotonganNominal);

    const lblTotalBruto = document.getElementById('lblTotalBruto');
    const lblTotalAfkir = document.getElementById('lblTotalAfkir');
    const lblTotalNetto = document.getElementById('lblTotalNetto');
    const lblSubtotalNominal = document.getElementById('lblSubtotalNominal');
    const lblTotalPpn = document.getElementById('lblTotalPpn');
    const lblGrandTotal = document.getElementById('lblGrandTotal');

    if (lblTotalBruto) lblTotalBruto.innerText = totalBruto.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (lblTotalAfkir) lblTotalAfkir.innerText = totalReject.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (lblTotalNetto) lblTotalNetto.innerText = totalNetto.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (lblSubtotalNominal) lblSubtotalNominal.innerText = 'Rp ' + Math.round(totalSubtotalNetto).toLocaleString('id-ID');
    if (lblTotalPpn) lblTotalPpn.innerText = 'Rp ' + Math.round(totalPpn).toLocaleString('id-ID');
    if (lblGrandTotal) lblGrandTotal.innerText = 'Rp ' + Math.round(finalGrandTotal).toLocaleString('id-ID');

    if (barTaxSummaryLine) {
        barTaxSummaryLine.style.display = 'none';
        barTaxSummaryLine.innerHTML = '';
    }
}

// Modal Konfirmasi Over PO
function openConfirmOverPoModal(items) {
    const modal = document.getElementById('modalConfirmOverPoTerima');
    const tbody = document.getElementById('overPoItemsListBody');
    if (!modal || !tbody) return;

    let rowsHtml = '';
    items.forEach(it => {
        rowsHtml += `
                <tr style="border-bottom: 1px solid #f1f5f9;">
                    <td style="padding: 0.5rem 0.75rem; font-weight: 600; color: #0f172a;">${it.barangNm}</td>
                    <td style="padding: 0.5rem 0.75rem; text-align: right; color: #64748b;">${it.sisaPo.toLocaleString('id-ID')}</td>
                    <td style="padding: 0.5rem 0.75rem; text-align: right; font-weight: 700; color: #0f172a;">${it.terimaQty.toLocaleString('id-ID')}</td>
                    <td style="padding: 0.5rem 0.75rem; text-align: right; font-weight: 700; color: #b45309;">+${it.selisihLebih.toLocaleString('id-ID')} (+${it.persenLebih}%)</td>
                </tr>
            `;
    });
    tbody.innerHTML = rowsHtml;
    modal.style.display = 'flex';
}

function closeConfirmOverPoModal() {
    const modal = document.getElementById('modalConfirmOverPoTerima');
    if (modal) modal.style.display = 'none';
}

function proceedSubmitOverPo() {
    window.isOverPoConfirmed = true;
    closeConfirmOverPoModal();
    const form = document.getElementById('formTerima');
    if (form) {
        if (typeof lockTerimaSubmitButtons === 'function') {
            lockTerimaSubmitButtons();
        }
        form.submit();
    }
}

window.openConfirmOverPoModal = openConfirmOverPoModal;
window.closeConfirmOverPoModal = closeConfirmOverPoModal;
window.proceedSubmitOverPo = proceedSubmitOverPo;

// Expose Global Aliases
window.calculateTotalTerima = calculateTotalTerima;
window.addTerimaRow = addTerimaRow;
window.removeTerimaRow = removeTerimaRow;
window.addNewItemRow = () => addTerimaRow(true);
window.removeItemRow = (btn) => removeTerimaRow(btn);

// ==========================================================================
// VALIDASI INTERAKTIF & ANTI DOUBLE-SUBMIT (CREATE & EDIT FORM)
// ==========================================================================

let isTerimaFormSubmitting = false;

function validateTerimaForm() {
    const banner = document.getElementById('terimaValidationBanner');
    const errors = [];
    const fieldsToMark = [];

    // Bersihkan kelas error lama
    document.querySelectorAll('.terima-input-error').forEach(el => el.classList.remove('terima-input-error'));

    // 1. Validasi Supplier Mitra
    const supplierIdEl = document.getElementById('supplier_id');
    const supplierSearchInput = document.getElementById('supplier_search_input');
    const supplierSelectedBox = document.getElementById('selected_supplier_box');
    const isSupplierSelected = (supplierIdEl && supplierIdEl.value.trim() !== '') ||
                               (supplierSelectedBox && supplierSelectedBox.style.display !== 'none');
    if (!isSupplierSelected) {
        errors.push('Supplier mitra pengirim wajib dipilih dari daftar rekanan.');
        if (supplierSearchInput) fieldsToMark.push(supplierSearchInput);
    }

    // 2. Validasi Tanggal Terima Fisik
    const terimaTglEl = document.getElementById('terima_tgl');
    if (!terimaTglEl || !terimaTglEl.value.trim()) {
        errors.push('Tanggal masuk fisik barang ke gudang wajib diisi.');
        if (terimaTglEl) fieldsToMark.push(terimaTglEl);
    }

    // 3. Validasi Nomor Surat Jalan (SJ)
    const suratJalanEl = document.getElementById('suratjalan_no');
    if (!suratJalanEl || !suratJalanEl.value.trim()) {
        errors.push('Nomor Surat Jalan (SJ) dari supplier fisik wajib diisi.');
        if (suratJalanEl) fieldsToMark.push(suratJalanEl);
    }

    // 4. Validasi Gudang Masuk
    const gudangIdEl = document.getElementById('gudang_id');
    if (!gudangIdEl || !gudangIdEl.value.trim()) {
        errors.push('Gudang tujuan penerimaan barang wajib dipilih.');
        if (gudangIdEl) fieldsToMark.push(gudangIdEl);
    }

    // 5. Validasi Baris Item Barang
    const rows = document.querySelectorAll('#terimaItemsContainer .terima-row, #itemsContainer .item-row, .terima-row');
    if (rows.length === 0) {
        errors.push('Minimal harus ada 1 baris item komoditas barang yang diterima.');
    } else {
        let hasValidRow = false;
        rows.forEach((row, idx) => {
            const rowNumber = idx + 1;
            const barangSelect = row.querySelector('.item-barang') || row.querySelector('.item-barang-id') || row.querySelector('select[name*="[barang_id]"]') || row.querySelector('input[name*="[barang_id]"]');
            const qtyInput = row.querySelector('.item-terima-qty') || row.querySelector('.qty-terima') || row.querySelector('input[name*="[terima_qty]"]');
            const batchInput = row.querySelector('.item-batch') || row.querySelector('input[name*="[batch_no]"]');

            const barangIdVal = barangSelect ? barangSelect.value.trim() : '';
            const qtyVal = parseFloat(qtyInput ? qtyInput.value : 0) || 0;

            if (!barangIdVal) {
                errors.push(`Baris ke-${rowNumber}: Komoditas barang wajib dipilih.`);
                if (barangSelect) fieldsToMark.push(barangSelect);
            }

            if (qtyVal <= 0) {
                errors.push(`Baris ke-${rowNumber}: Kuantitas fisik terima wajib lebih besar dari 0.`);
                if (qtyInput) fieldsToMark.push(qtyInput);
            }

            // Validasi batch jika barang & qty terisi
            if (barangIdVal && qtyVal > 0 && batchInput) {
                const batchVal = batchInput.value.trim();
                if (!batchVal || batchVal.endsWith('-')) {
                    errors.push(`Baris ke-${rowNumber}: Nomor batch fisik dari faktur/surat jalan supplier wajib diisi lengkap.`);
                    fieldsToMark.push(batchInput);
                }
            }

            if (barangIdVal && qtyVal > 0) {
                hasValidRow = true;
            }
        });

        if (!hasValidRow && errors.length === 0) {
            errors.push('Minimal harus ada 1 item barang dengan kuantitas fisik terima > 0.');
        }
    }

    // Jika ada error validasi
    if (errors.length > 0) {
        fieldsToMark.forEach(el => el.classList.add('terima-input-error'));

        if (banner) {
            let errorItemsHtml = errors.map(err => `<li>${err}</li>`).join('');
            banner.innerHTML = `
                <div class="terima-validation-header">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span>Periksa Kembali Data Formulir Penerimaan (${errors.length} Kesalahan)</span>
                </div>
                <ul class="terima-validation-list">
                    ${errorItemsHtml}
                </ul>
            `;
            banner.style.display = 'block';
            banner.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        // Fokus ke input error pertama
        if (fieldsToMark.length > 0) {
            try {
                fieldsToMark[0].focus();
            } catch (err) {}
        }

        return false;
    }

    // Jika lolos validasi, sembunyikan banner
    if (banner) {
        banner.style.display = 'none';
        banner.innerHTML = '';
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
            textSpan.textContent = 'Menyimpan Dokumen...';
        }
    });
}

function unlockTerimaSubmitButtons() {
    isTerimaFormSubmitting = false;
    const submitBtns = document.querySelectorAll('#btnSubmitTerima, .btn-dock-submit, .btn-save, button[type="submit"]');
    submitBtns.forEach(btn => {
        btn.classList.remove('is-loading');
        btn.disabled = false;
        const textSpan = btn.querySelector('#btnSubmitTerimaText');
        if (textSpan) {
            textSpan.textContent = window.isEditMode ? 'Simpan Perubahan Penerimaan' : 'Simpan Penerimaan Fisik';
        }
    });
}

// Pasang Event Listener Form Submit & Reset Error
const formTerimaElem = document.getElementById('formTerima');
if (formTerimaElem) {
    formTerimaElem.addEventListener('submit', function (e) {
        if (isTerimaFormSubmitting) {
            e.preventDefault();
            return false;
        }

        // Jalankan Validasi Interaktif Client-Side
        const isValid = validateTerimaForm();
        if (!isValid) {
            e.preventDefault();
            return false;
        }

        // Validasi & Konfirmasi Over PO jika ada item yang melebihi sisa PO
        if (!window.isOverPoConfirmed && window.currentOverPoItems && window.currentOverPoItems.length > 0) {
            e.preventDefault();
            openConfirmOverPoModal(window.currentOverPoItems);
            return false;
        }

        // Kunci tombol HANYA jika tidak ada listener lain yang menahan submit (mis. modal konfirmasi)
        setTimeout(function () {
            if (!e.defaultPrevented) lockTerimaSubmitButtons();
        }, 0);
    });

    // Reset style error saat user mulai mengetik atau mengubah field
    document.addEventListener('input', function (e) {
        if (e.target && e.target.classList.contains('terima-input-error')) {
            e.target.classList.remove('terima-input-error');
        }
        if (e.target && e.target.classList.contains('item-batch')) {
            const val = e.target.value.trim();
            if (val && !val.endsWith('-')) {
                e.target.style.border = '';
                e.target.style.backgroundColor = '';
                e.target.classList.remove('terima-input-error');
            }
        }
    });

    document.addEventListener('change', function (e) {
        if (e.target && e.target.classList.contains('terima-input-error')) {
            e.target.classList.remove('terima-input-error');
        }
        const supplierSearch = document.getElementById('supplier_search_input');
        if (supplierSearch && e.target && e.target.id === 'supplier_id') {
            supplierSearch.classList.remove('terima-input-error');
        }
    });
}

// BFCache navigation reset
window.addEventListener('pageshow', function () {
    unlockTerimaSubmitButtons();
});

window.validateTerimaForm = validateTerimaForm;
window.lockTerimaSubmitButtons = lockTerimaSubmitButtons;
window.unlockTerimaSubmitButtons = unlockTerimaSubmitButtons;

// Shortcut Pintasan Keyboard Ctrl+S / Cmd+S untuk Simpan Cepat
document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 's') {
        e.preventDefault();
        const btn = document.getElementById('btnSubmitTerima');
        if (btn && !btn.disabled) {
            btn.click();
        }
    }
});

// Excel Keyboard Navigation untuk Penerimaan Barang
function attachExcelKeyboardEventsTerima(rowElement) {
    const inputs = rowElement.querySelectorAll('input, select');
    inputs.forEach(input => {
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const allRows = Array.from(document.querySelectorAll('.terima-row'));
                const currentRowIdx = allRows.indexOf(rowElement);

                if (input.classList.contains('item-terima-qty') || input.classList.contains('item-reject-qty') || input.classList.contains('item-harga') || input.classList.contains('item-diskon') || input.classList.contains('item-potongan')) {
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

document.querySelectorAll('.terima-row').forEach(r => attachExcelKeyboardEventsTerima(r));
calculateTotalTerima();

function fillAllSisaCreate() {
    copyAllRemainingPoQty();
}

function clearAllInputsCreate() {
    clearAllTerimaQty();
}

// =========================================================================
// 4. INTEGRASI TIKET QC INBOUND (SAMPLING KADAR AIR, REFRAKSI & TIMBANGAN)
// =========================================================================
let currentLoadedQcTicket = null;
let allQcTickets = [];
let activeQcCategory = '';

function toggleModalFullscreen(modalId) {
    const m = document.getElementById(modalId);
    if (!m) return;
    const dialog = m.querySelector('.modal-dialog');
    if (!dialog) return;
    dialog.classList.toggle('macos-fullscreen');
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

    fetch(window.qcSiapGudangUrl || '/qc/inbound/siap-gudang')
        .then(res => res.json())
        .then(json => {
            if (loading) loading.style.display = 'none';
            allQcTickets = json.tickets || [];

            // 1. Populate Supplier Dropdown
            populateQcSupplierFilter();

            // 2. Update Commodity Chip Counts
            updateQcChipCounts();

            if (allQcTickets.length === 0) {
                if (empty) empty.style.display = 'block';
                if (counter) counter.innerText = '0 tiket siap tarik';
                return;
            }

            // 3. Cek apakah ada supplier yang sudah terpilih di form utama
            const mainSupplierId = document.getElementById('supplier_id')?.value;
            const suppAlert = document.getElementById('qcSupplierFilterAlert');
            const suppAlertName = document.getElementById('qcFilteredSupplierName');

            if (mainSupplierId && filterSupplier) {
                const hasMatchingSupplier = allQcTickets.some(t => String(t.supplier_id) === String(mainSupplierId));
                if (hasMatchingSupplier) {
                    filterSupplier.value = mainSupplierId;
                    const suppObj = window.suppliersData?.find(s => String(s.id) === String(mainSupplierId));
                    if (suppAlert && suppAlertName) {
                        suppAlertName.innerText = suppObj ? suppObj.name : `Supplier ID #${mainSupplierId}`;
                        suppAlert.style.display = 'flex';
                    }
                } else {
                    filterSupplier.value = '';
                    if (suppAlert) suppAlert.style.display = 'none';
                }
            } else {
                if (suppAlert) suppAlert.style.display = 'none';
            }

            if (table) table.style.display = 'table';
            filterQcTickets();
            if (searchInput) setTimeout(() => searchInput.focus(), 150);
        })
        .catch(err => {
            if (loading) loading.style.display = 'none';
            alert('Gagal memuat tiket QC: ' + err.message);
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
    const counts = {
        '': allQcTickets.length,
        'SINGKONG': 0,
        'MINYAK': 0,
        'PLASTIK': 0,
        'KARTON': 0,
        'BAHAN_PENOLONG': 0,
    };

    allQcTickets.forEach(t => {
        const cat = (t.kategori_barang || '').toUpperCase();
        const item = (t.item_summary || '').toUpperCase();

        if (cat === 'SINGKONG' || item.includes('SINGKONG')) {
            counts['SINGKONG']++;
        } else if (cat === 'MINYAK' || item.includes('MINYAK')) {
            counts['MINYAK']++;
        } else if (cat === 'PLASTIK' || item.includes('PLASTIK')) {
            counts['PLASTIK']++;
        } else if (cat === 'KARTON' || item.includes('KARTON')) {
            counts['KARTON']++;
        } else {
            counts['BAHAN_PENOLONG']++;
        }
    });

    const chipAll = document.getElementById('qcChipAll');
    const chipSingkong = document.getElementById('qcChipSingkong');
    const chipMinyak = document.getElementById('qcChipMinyak');
    const chipPlastik = document.getElementById('qcChipPlastik');
    const chipKarton = document.getElementById('qcChipKarton');
    const chipPenolong = document.getElementById('qcChipPenolong');

    if (chipAll) chipAll.innerHTML = `Semua (${counts['']})`;
    if (chipSingkong) chipSingkong.innerHTML = `Singkong (${counts['SINGKONG']})`;
    if (chipMinyak) chipMinyak.innerHTML = `Minyak (${counts['MINYAK']})`;
    if (chipPlastik) chipPlastik.innerHTML = `Plastik (${counts['PLASTIK']})`;
    if (chipKarton) chipKarton.innerHTML = `Karton (${counts['KARTON']})`;
    if (chipPenolong) chipPenolong.innerHTML = `Bumbu &amp; Penolong (${counts['BAHAN_PENOLONG']})`;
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
    const searchInput = document.getElementById('qcSearchInput');
    const filterPo = document.getElementById('qcFilterPo');
    const filterTahap = document.getElementById('qcFilterTahap');
    const filterSupplier = document.getElementById('qcFilterSupplier');
    const alertBox = document.getElementById('qcSupplierFilterAlert');

    if (searchInput) searchInput.value = '';
    if (filterPo) filterPo.value = '';
    if (filterTahap) filterTahap.value = '';
    if (filterSupplier) filterSupplier.value = '';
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

        // 1. Filter Kategori Komoditas Chips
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

        // 2. Filter Status PO
        if (poFilter === 'PO') {
            const hasPo = Boolean(t.po_id) && t.po_no && t.po_no !== 'Non-PO';
            if (!hasPo) return false;
        } else if (poFilter === 'NON_PO') {
            const isNonPo = !t.po_id || !t.po_no || t.po_no === 'Non-PO';
            if (!isNonPo) return false;
        }

        // 3. Filter Tahap Singkong
        if (tahapFilter === 'LENGKAP') {
            if (!t.has_p2) return false;
        } else if (tahapFilter === 'UJI_1') {
            if (t.has_p2) return false;
        }

        // 4. Filter Supplier
        if (supplierFilter) {
            if (String(t.supplier_id) !== String(supplierFilter)) return false;
        }

        // 5. Kata Kunci Pencarian Bebas
        if (searchVal) {
            const haystack = [
                t.qc_no || '',
                t.supplier_nm || '',
                t.po_no || '',
                t.item_summary || '',
                t.plat_nomor_truk || '',
                t.sopir_nama || '',
                t.surat_jalan_supplier || '',
                t.tgl_periksa || '',
                t.kategori_barang || '',
                t.nama_jenis || '',
                (t.grades || []).join(' '),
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

    let html = '';
    tickets.forEach((t, idx) => {
        const kCat = (t.kategori_barang || 'SINGKONG').toUpperCase();
        const isSingkong = kCat === 'SINGKONG' || (t.item_summary || '').toUpperCase().includes('SINGKONG');

        // Badge Komoditas (Clean Neutral)
        let catLabel = 'Penolong';
        if (isSingkong) catLabel = 'Singkong';
        else if (kCat === 'MINYAK') catLabel = 'Minyak';
        else if (kCat === 'PLASTIK') catLabel = 'Plastik';
        else if (kCat === 'KARTON') catLabel = 'Karton';

        const catBadge = `<span class="qc-cat-pill">${catLabel}</span>`;

        // Badge Tahap Uji Mutu
        let tahapBadge = '';
        if (isSingkong) {
            if (t.has_p2) {
                tahapBadge = `<span class="qc-stage-pill success" title="Kedatangan ini sudah selesai Pengujian 1 dan Pengujian 2">Uji 1 + 2 Lengkap</span>`;
            } else {
                tahapBadge = `<span class="qc-stage-pill warning" title="Baru selesai Pengujian 1 (1/2 bak)">Uji 1 (1/2 Bak)</span>`;
            }
        } else {
            tahapBadge = `<span class="qc-stage-pill success">Selesai Diuji</span>`;
        }

        // Badges Grade (Neutral Enterprise Standard)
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

        // PO Badge
        const hasPo = Boolean(t.po_id) && t.po_no && t.po_no !== 'Non-PO';
        const poBadge = hasPo
            ? `<span class="qc-po-pill">PO: ${escapeHtml(t.po_no)}</span>`
            : `<span class="qc-nonpo-pill">Non-PO</span>`;

        html += `
                <tr class="qc-picker-row" onclick="applyQcTicket(${t.qc_id}); closeModal('modalPilihQc');" title="Klik baris ini untuk tarik tiket ${escapeHtml(t.qc_no)}">
                    <td style="text-align: center; color: #64748b; font-size: 0.8125rem;">
                        ${idx + 1}
                    </td>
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
                        <div class="qc-tags-row">
                            ${catBadge}
                            ${tahapBadge}
                        </div>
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
                        <div class="qc-netto-num">${parseFloat(t.total_netto).toLocaleString('id-ID', { minimumFractionDigits: 0 })} kg</div>
                        <div class="qc-gross-sub">Gross: ${parseFloat(t.total_gross).toLocaleString('id-ID', { minimumFractionDigits: 0 })} kg</div>
                    </td>
                    <td style="text-align: center;">
                        <button type="button" class="btn-tarik-qc" onclick="event.stopPropagation(); applyQcTicket(${t.qc_id}); closeModal('modalPilihQc');" title="Tarik data inspeksi ke formulir penerimaan">
                            <span>Tarik</span>
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </button>
                    </td>
                </tr>
            `;
    });
    tbody.innerHTML = html;
}

function applyQcTicket(qcId) {
    if (!qcId) return;

    const ticketDataUrl = (window.qcTicketDataBaseUrl || '/qc/inbound/ticket-data') + '/' + qcId;
    fetch(ticketDataUrl)
        .then(res => res.json())
        .then(json => {
            if (json.status !== 'success' || !json.data) {
                alert('Data tiket QC tidak ditemukan.');
                return;
            }

            const data = json.data;
            currentLoadedQcTicket = data;

            // 1. Set Hidden Input
            const inputQcId = document.getElementById('input_qc_id');
            if (inputQcId) inputQcId.value = data.qc_id;

            // 2. Set Supplier
            if (data.supplier_id) {
                selectSupplier(data.supplier_id);
            }

            // 3. Set Gudang
            if (data.gudang_id) {
                const gdgSelect = document.getElementById('gudang_id');
                if (gdgSelect) gdgSelect.value = data.gudang_id;
            }

            // 4. Set PO (jika ada)
            if (data.po_id) {
                const poSelect = document.getElementById('po_id');
                if (poSelect) poSelect.value = data.po_id;
            }

            // 5. Set Surat Jalan
            const sjInput = document.getElementById('suratjalan_no');
            if (sjInput) {
                sjInput.value = data.surat_jalan_supplier || '';
            }

            // 6. Set Catatan dengan info Sopir & Plat
            const catInput = document.getElementById('catatan_txt');
            if (catInput && (!catInput.value || catInput.value.includes('QC Tiket'))) {
                let cat = `QC Tiket: ${data.qc_no}`;
                if (data.plat_nomor_truk) cat += `, Plat Truk: ${data.plat_nomor_truk}`;
                if (data.sopir_nama) cat += `, Sopir: ${data.sopir_nama}`;
                catInput.value = cat;
            }

            // 7. Update Banner
            const bannerTitle = document.getElementById('qcBannerTitle');
            const bannerSub = document.getElementById('qcBannerSubtitle');
            const btnDetach = document.getElementById('btnDetachQc');

            if (bannerTitle) {
                bannerTitle.innerHTML = `<span style="color:#15803d; font-weight:700;">Terhubung dengan Tiket QC: ${escapeHtml(data.qc_no)}</span>`;
            }
            if (bannerSub) {
                bannerSub.innerHTML = `Supplier: <strong>${escapeHtml(data.supplier_nm || '-')}</strong> &bull; Truk: <strong>${escapeHtml(data.plat_nomor_truk || '-')}</strong> &bull; Petugas QC: <strong>${escapeHtml(data.petugas_qc_nama || '-')}</strong>`;
            }
            if (btnDetach) btnDetach.style.display = 'inline-block';
            const qcStatusPill = document.getElementById('qcStatusPill');
            if (qcStatusPill) qcStatusPill.style.display = 'inline-block';

            // 8. Muat Item Barang dari Tiket QC ke Tabel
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

                    const rowGross = parseFloat(it.gross_qty) || 0;
                    const rowRefraksiPersen = parseFloat(it.refraksi_persen) || 0;
                    const rowRefraksiQty = parseFloat(it.refraksi_qty) || 0;
                    const rowRejectQty = parseFloat(it.reject_qty) || 0;
                    const rowNetto = parseFloat(it.netto_qty) || 0;
                    const defaultHarga = parseFloat(it.std_harga) || 0;
                    const rowBruto = rowGross > 0 ? rowGross : (rowNetto + rowRejectQty);

                    const itGrade = it.grade_cd || (it.has_grade ? 'A' : 'NON-GRADE');
                    const isItNonGrade = ['NON-GRADE', 'NON_GRADE', 'NON GRADE'].includes(itGrade) || (it.has_grade === false && itGrade !== 'REJECT');

                    tr.innerHTML = `
                            <td class="row-num" style="font-weight: 700; text-align: center; color: #475569; background: #f1f5f9;">${idx + 1}</td>
                            <td>
                                <input type="hidden" name="items[${idx}][podtl_id]" value="${it.podtl_id || ''}">
                                <input type="hidden" name="items[${idx}][qcdtl_id]" value="${it.qcdtl_id || ''}">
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
                                </div>
                                <div class="row-over-po-badge" style="display: none; margin-top: 3px;">
                                    <span class="badge" style="background: #fffbeb; color: #b45309; border: 1px solid #fde68a; font-size: 0.7rem; font-weight: 700; padding: 1px 5px; border-radius: 4px; display: inline-flex; align-items: center; gap: 3px;">
                                        Over PO (<span class="over-diff-text">+0</span>)
                                    </span>
                                </div>
                            </td>
                            <td>
                                <input type="text" name="items[${idx}][batch_no]" value="${escapeHtml(it.batch_prefix || 'BRG-')}" placeholder="${escapeHtml(it.batch_prefix || 'BRG-')}... (ketik batch supplier)" class="form-control item-batch" style="font-family: monospace; font-weight: 700; color: #0284c7; width: 100%;" required>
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
                                <input type="number" step="0.0001" min="0" name="items[${idx}][terima_qty]" value="${rowBruto}" class="form-control item-terima-qty" style="text-align: right; font-weight: 700;" oninput="calculateTotalTerima()" required title="Kuantitas Bruto timbangan / pengiriman (${rowBruto} ${escapeHtml(it.satuan_nm)})">
                            </td>
                            <td>
                                <input type="number" step="0.0001" min="0" name="items[${idx}][reject_qty]" value="${rowRejectQty}" class="form-control item-reject-qty" placeholder="0" style="text-align: right;" oninput="calculateTotalTerima()">
                            </td>
                            <td class="row-netto">
                                ${Math.max(0, rowBruto - rowRejectQty).toLocaleString('id-ID', { minimumFractionDigits: 2 })}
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
                if (typeof saveTerimaCreateDraft === 'function') {
                    saveTerimaCreateDraft();
                }
            }
        })
        .catch(err => {
            alert('Gagal mengambil data tiket QC: ' + err.message);
        });
}

function detachQcTicket() {
    if (!confirm('Lepas tiket QC ini? Seluruh data supplier dan daftar barang yang terisi akan dikosongkan.')) {
        return;
    }

    const inputQcId = document.getElementById('input_qc_id');
    if (inputQcId) inputQcId.value = '';

    const bannerTitle = document.getElementById('qcBannerTitle');
    const bannerSub = document.getElementById('qcBannerSubtitle');
    const btnDetach = document.getElementById('btnDetachQc');

    if (bannerTitle) bannerTitle.innerText = 'Sinkronisasi Inspeksi Mutu QC Lapangan';
    if (bannerSub) bannerSub.innerText = 'Tarik hasil sampling kadar air, refraksi kotoran, dan timbangan truk yang telah diverifikasi tim QC.';
    if (btnDetach) btnDetach.style.display = 'none';
    const qcStatusPill = document.getElementById('qcStatusPill');
    if (qcStatusPill) qcStatusPill.style.display = 'none';

    currentLoadedQcTicket = null;

    // 1. Kosongkan & Buka Kembali Pilihan Supplier
    if (typeof clearSelectedSupplier === 'function') {
        clearSelectedSupplier();
        const supDropdownList = document.getElementById('supDropdownList');
        if (supDropdownList) supDropdownList.style.display = 'none';
    }

    // 2. Kosongkan PO, Surat Jalan, dan Catatan jika terisi dari QC
    const poSelect = document.getElementById('po_id');
    if (poSelect) poSelect.value = '';

    const sjInput = document.getElementById('suratjalan_no');
    if (sjInput) sjInput.value = '';

    const catInput = document.getElementById('catatan_txt');
    if (catInput && catInput.value.includes('QC Tiket')) {
        catInput.value = '';
    }

    // 3. Kosongkan seluruh item dan sediakan 1 baris kosong default
    const container = document.getElementById('terimaItemsContainer');
    if (container) {
        container.innerHTML = '';
        terimaRowIndex = 0;
        addTerimaRow(false);
    }

    // 4. Hitung ulang total sehingga semua kembali ke 0
    calculateTotalTerima();

    // 5. Bersihkan parameter qc_id di URL agar tidak reload tiket lama saat refresh
    try {
        const url = new URL(window.location.href);
        if (url.searchParams.has('qc_id')) {
            url.searchParams.delete('qc_id');
            window.history.replaceState({}, '', url.pathname + (url.search ? url.search : ''));
        }
    } catch (e) {
        console.warn('Gagal membersihkan parameter qc_id di URL:', e);
    }

    if (typeof saveTerimaCreateDraft === 'function') {
        saveTerimaCreateDraft();
    }
}

// Expose QC Global Functions to Window
window.openQcModal = openQcModal;
window.detachQcTicket = detachQcTicket;
window.applyQcTicket = applyQcTicket;
window.setQcCategoryFilter = setQcCategoryFilter;
window.filterQcTickets = filterQcTickets;
window.clearQcSearch = clearQcSearch;
window.clearSupplierFilter = clearSupplierFilter;
window.resetAllQcFilters = resetAllQcFilters;

// =========================================================================
// 5. AUTO-LOAD TIKET QC JIKA TERDAPAT PARAMETER qc_id PADA SAAT MEMBUKA HALAMAN
// =========================================================================
function initAutoLoadQcTicket(skipIfDraftRestored = false) {
    if (skipIfDraftRestored) return;
    const urlParams = new URLSearchParams(window.location.search);
    const targetQcId = window.initialQcId || document.getElementById('input_qc_id')?.value || urlParams.get('qc_id');
    if (targetQcId) {
        applyQcTicket(targetQcId);
    }
}

// =========================================================================
// 6. SINKRONISASI TANGGAL & NOMOR GRN (FORMAT: 001/GRN/MFI/MM/YY)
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

function parseTerimaNoParts(val) {
    if (!val) return null;
    const match = val.trim().match(/^(\d+)\/GRN\/MFI\/(\d{1,2})\/(\d{2,4})$/i);
    if (match) {
        const rawYear = match[3];
        const year2 = rawYear.length === 4 ? rawYear.slice(-2) : rawYear.padStart(2, '0');
        return {
            seq: match[1],
            month: match[2].padStart(2, '0'),
            year: year2,
        };
    }
    return null;
}

let lastSystemSuggestedTerimaNo = '';

function initCreateTerimaDateNumberSync() {
    const terimaTglInput = document.getElementById('terima_tgl');
    const terimaNoInput = document.getElementById('terima_no');
    const terimaNoHelp = document.getElementById('terima_no_help');

    if (!terimaTglInput || !terimaNoInput) return;

    lastSystemSuggestedTerimaNo = terimaNoInput.value.trim();
    let initialParts = parseTerimaNoParts(terimaNoInput.value);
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

                    // Visual highlight lembut
                    terimaNoInput.style.background = '#f0fdf4';
                    setTimeout(() => {
                        terimaNoInput.style.background = '#ffffff';
                    }, 1200);

                    if (terimaNoHelp) {
                        terimaNoHelp.style.display = 'block';
                        terimaNoHelp.innerHTML = `<span style="color:#15803d; font-weight:600;">Nomor GRN disesuaikan otomatis (${reasonText}): <strong>${data.code}</strong></span>`;
                    }
                }
            })
            .catch(err => {
                console.error('Gagal generate nomor GRN:', err);
                if (terimaNoHelp) {
                    terimaNoHelp.style.display = 'block';
                    terimaNoHelp.innerHTML = `<span style="color:#dc2626;">Gagal menyinkronkan nomor urut otomatis. Anda dapat mengetiknya secara manual.</span>`;
                }
            })
            .finally(() => {
                terimaNoInput.style.opacity = '1';
                terimaNoInput.style.pointerEvents = 'auto';
            });
    }

    // 1. KETIKA TANGGAL TERIMA DIUBAH PENGGUNA (LANGSUNG LIVE)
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

    // 2. KETIKA BULAN/TAHUN PADA INPUT NOMOR GRN DIUBAH LANGSUNG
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
        clearTimeout(terimaNoDebounceTimer);
        terimaNoDebounceTimer = setTimeout(handleTerimaNoInputSync, 300);
    });

    ['change', 'blur'].forEach(evtName => {
        terimaNoInput.addEventListener(evtName, function () {
            clearTimeout(terimaNoDebounceTimer);
            handleTerimaNoInputSync();
        });
    });
}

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
    if (elTitle) elTitle.textContent = options.title || 'Peringatan Dokumen Penerimaan';
    if (elSubtitle) elSubtitle.textContent = options.subtitle || 'Perhatian khusus penomoran dokumen & periode pembukuan';
    if (elContent) elContent.innerHTML = options.contentHtml || '';
    if (elQuestion) elQuestion.textContent = options.question || 'Apakah Anda yakin ingin melanjutkan penyimpanan?';

    // Pastikan modal benar-benar tampil di atas halaman
    document.body.appendChild(modal);
    Object.assign(modal.style, {
        display: 'flex', position: 'fixed', top: '0', left: '0', right: '0', bottom: '0',
        zIndex: '99999', opacity: '1', visibility: 'visible', pointerEvents: 'auto',
        alignItems: 'center', justifyContent: 'center', background: 'rgba(15, 23, 42, 0.5)'
    });
}

function closePreviousMonthModal() {
    const modal = document.getElementById('modalConfirmPreviousMonth');
    if (modal) modal.style.display = 'none';
}
window.closePreviousMonthModal = closePreviousMonthModal;

function initCreatePreviousMonthProtection() {
    const formTerima = document.getElementById('formTerima');
    if (!formTerima) return;

    let previousMonthConfirmed = false;

    formTerima.addEventListener('submit', function (e) {
        if (previousMonthConfirmed) return;

        const terimaTglInput = document.getElementById('terima_tgl');
        const terimaNoInput = document.getElementById('terima_no');
        const terimaTglVal = terimaTglInput ? terimaTglInput.value : '';
        const terimaNoVal = terimaNoInput ? terimaNoInput.value.trim() : '';
        const currentServerYM = window.currentServerYearMonth || (new Date().toISOString().slice(0, 7));

        const docYM = terimaTglVal ? terimaTglVal.slice(0, 7) : '';
        const isPreviousMonth = Boolean(docYM && docYM < currentServerYM);

        const currentParts = parseTerimaNoParts(terimaNoVal);
        const suggestedParts = parseTerimaNoParts(lastSystemSuggestedTerimaNo);
        const isManualSequence = Boolean(currentParts && suggestedParts && (currentParts.seq !== suggestedParts.seq));

        if (isPreviousMonth || isManualSequence) {
            e.preventDefault();

            let title = '';
            let subtitle = '';
            let alerts = [];

            if (isPreviousMonth && isManualSequence) {
                title = 'Peringatan: Periode Sebelumnya & Nomor Urut Manual';
                subtitle = 'Dua penyesuaian khusus terdeteksi pada dokumen penerimaan barang ini';
            } else if (isPreviousMonth) {
                title = 'Konfirmasi Penambahan Dokumen Periode Sebelumnya';
                subtitle = 'Dokumen penerimaan ditujukan untuk periode bulan yang telah lewat';
            } else {
                title = 'Konfirmasi Penggunaan Nomor Urut GRN Manual';
                subtitle = 'Nomor urut yang dimasukkan berbeda dengan saran nomor urut otomatis sistem';
            }

            if (isPreviousMonth) {
                alerts.push(`Dokumen GRN ini bertanggal <strong>${formatTanggalIndo(terimaTglVal)}</strong> yang berada di luar periode bulan berjalan (<strong>${currentServerYM}</strong>). Saldo fisik stok dan mutasi kartu stok akan dicatat backdated pada tanggal tersebut.`);
            }

            if (isManualSequence) {
                alerts.push(`Nomor urut yang Anda ketik (<strong>${currentParts.seq}</strong>) berbeda dari saran nomor urut berikutnya dari sistem (<strong>${suggestedParts.seq}</strong>). Pastikan nomor urut ini tidak menimbulkan celah atau tumpang tindih dalam pembukuan.`);
            }

            openPreviousMonthModal({
                terimaNo: terimaNoVal,
                terimaTgl: terimaTglVal,
                title: title,
                subtitle: subtitle,
                contentHtml: alerts.map(a => `<div style="margin-bottom: 0.4rem;">&bull; ${a}</div>`).join(''),
                question: 'Apakah Anda yakin data penerimaan barang sudah benar dan ingin tetap melanjutkan penyimpanan dokumen GRN ini?'
            });

            const btnConfirm = document.getElementById('btnConfirmSubmitPreviousMonth');
            if (btnConfirm) {
                btnConfirm.onclick = function () {
                    previousMonthConfirmed = true;
                    closePreviousMonthModal();
                    clearTerimaCreateDraft();
                    formTerima.submit();
                };
            }
        }
    });
}

// =========================================================================
// 8. AUTO-SAVE & RESTORE DRAFT PENERIMAAN BARANG (GRN) (LOCAL STORAGE)
// DENGAN BATAS KEDALUWARSA (MAX 2 JAM) & BEBAS EMOJI (ENTERPRISE UX)
// =========================================================================
const TERIMA_DRAFT_STORAGE_KEY = 'erp_mirasa_terima_create_draft_v1';
const TERIMA_DRAFT_MAX_AGE_MS = 2 * 60 * 60 * 1000; // 2 Jam (120 Menit)
let terimaDraftSaveDebounceTimer = null;
let terimaDraftIndicatorTimer = null;
let isTerimaSubmitting = false;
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
    if (banner) {
        banner.style.display = 'none';
    }
}
window.dismissTerimaDraftBanner = dismissTerimaDraftBanner;

function discardTerimaCreateDraft() {
    clearTerimaCreateDraft();
    window.location.reload();
}
window.discardTerimaCreateDraft = discardTerimaCreateDraft;

function showTerimaDraftIndicator(text) {
    const ind = document.getElementById('draftSaveIndicator');
    if (!ind) return;
    ind.innerText = text;
    ind.style.display = 'inline-block';
    ind.style.opacity = '1';
    clearTimeout(terimaDraftIndicatorTimer);
    terimaDraftIndicatorTimer = setTimeout(() => {
        if (ind && ind.innerText === text) {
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
    } catch (e) {
        console.warn('Gagal menghapus draft Penerimaan:', e);
    }
}
window.clearTerimaCreateDraft = clearTerimaCreateDraft;

function saveTerimaCreateDraft() {
    if (window.isEditMode || isTerimaSubmitting || isRestoringTerimaDraft) return;
    clearTimeout(terimaDraftSaveDebounceTimer);
    terimaDraftSaveDebounceTimer = setTimeout(() => {
        if (isTerimaSubmitting || isRestoringTerimaDraft) return;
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
            const tglJatuhTempo = document.getElementById('tgl_jatuh_tempo')?.value || '';
            const catatanTxt = document.getElementById('catatan_txt')?.value || '';
            const catatanLengkap = document.getElementById('catatan_lengkap')?.value || '';

            const rows = document.querySelectorAll('#terimaItemsContainer .terima-row');
            const items = [];

            rows.forEach(r => {
                const isFixed = Boolean(r.querySelector('.item-barang-name'));
                const bId = isFixed 
                    ? (r.querySelector('.item-barang-id')?.value || '')
                    : (r.querySelector('.item-barang')?.value || '');
                const bNm = r.querySelector('.item-barang-name')?.innerText || '';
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
                        is_fixed: isFixed,
                        barang_id: bId,
                        barang_nm: bNm,
                        barang_cd: bCd,
                        satuan_nm: satNm,
                        podtl_id: podtlId,
                        qcdtl_id: qcdtlId,
                        qcdtl_ids: qcdtlIds,
                        kadar_air_persen: kadarAir,
                        refraksi_persen: refraksiPersen,
                        sisa_po: sisaPo,
                        pesan_po: pesanPo,
                        batch_no: batchNo,
                        expired_tgl: expTgl,
                        grade_cd: gradeCd,
                        terima_qty: terimaQty,
                        reject_qty: rejectQty,
                        harga_nominal: harga,
                        diskon_persen: diskon,
                        potongan_nominal: potongan,
                        ppn_tipe: ppnTipe
                    });
                }
            });

            // Hanya simpan jika user mulai menginputkan sesuatu
            if (!supplierId && !suratjalanNo && !catatanTxt && !catatanLengkap && !qcId && items.length === 0) {
                return;
            }

            const payload = {
                timestamp: Date.now(),
                header: {
                    terima_tgl: terimaTgl,
                    terima_no: terimaNo,
                    supplier_id: supplierId,
                    gudang_id: gudangId,
                    po_id: poId,
                    qc_id: qcId,
                    suratjalan_no: suratjalanNo,
                    tgl_jatuh_tempo: tglJatuhTempo,
                    catatan_txt: catatanTxt,
                    catatan_lengkap: catatanLengkap,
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
        } catch (e) {
            console.warn('Gagal menyimpan draft Penerimaan:', e);
        }
    }, 300);
}
window.saveTerimaCreateDraft = saveTerimaCreateDraft;

function restoreTerimaCreateDraft() {
    if (window.isEditMode) return false;
    try {
        const raw = localStorage.getItem(TERIMA_DRAFT_STORAGE_KEY);
        if (!raw) return false;

        const draft = JSON.parse(raw);
        if (!draft || !draft.header || !draft.timestamp) {
            localStorage.removeItem(TERIMA_DRAFT_STORAGE_KEY);
            return false;
        }

        // Cek apakah draft sudah kedaluwarsa (> 2 Jam / 120 Menit)
        const ageMs = Date.now() - draft.timestamp;
        if (ageMs > TERIMA_DRAFT_MAX_AGE_MS) {
            localStorage.removeItem(TERIMA_DRAFT_STORAGE_KEY);
            return false;
        }

        // Jika halaman dibuka kembali dengan error server (validation errors)
        if (window.hasOldServerInput) {
            return false;
        }

        const urlParams = new URLSearchParams(window.location.search);
        const queryQcId = urlParams.get('qc_id');
        const queryPoId = urlParams.get('po_id') || (window.selectedPoId ? String(window.selectedPoId) : null);

        // Jika ada query po_id DAN draft tersimpan memiliki po_id yang BERBEDA, buang draft lama
        if (queryPoId && draft.header.po_id && String(draft.header.po_id) !== String(queryPoId)) {
            clearTerimaCreateDraft();
            return false;
        }

        // Jika ada URL query qc_id yang BERBEDA dari draft yang tersimpan, prioritaskan query baru
        if (queryQcId && draft.header.qc_id && String(draft.header.qc_id) !== String(queryQcId)) {
            clearTerimaCreateDraft();
            return false;
        }

        isRestoringTerimaDraft = true;

        const h = draft.header;

        // 1. Tanggal Fisik GRN
        if (h.terima_tgl) {
            const el = document.getElementById('terima_tgl');
            if (el) el.value = h.terima_tgl;
        }
        // CATATAN PENTING: terima_no TIDAK BOLEH ditimpa dari draft localStorage
        // agar nomor dokumen selalu mengikuti urutan terbaru dari server / generator (contoh: 003/GRN/MFI/11/26)

        // 2. Supplier
        if (h.supplier_id) {
            selectSupplier(h.supplier_id);
        }

        // 3. Gudang & PO
        if (h.gudang_id) {
            const el = document.getElementById('gudang_id');
            if (el) el.value = h.gudang_id;
        }
        if (h.po_id) {
            const el = document.getElementById('po_id');
            if (el) el.value = h.po_id;
        }

        // 4. Surat Jalan & Jatuh Tempo & Catatan
        if (h.suratjalan_no) {
            const el = document.getElementById('suratjalan_no');
            if (el) el.value = h.suratjalan_no;
        }
        if (h.tgl_jatuh_tempo) {
            const el = document.getElementById('tgl_jatuh_tempo');
            if (el) el.value = h.tgl_jatuh_tempo;
        }
        if (h.catatan_txt) {
            const el = document.getElementById('catatan_txt');
            if (el) el.value = h.catatan_txt;
        }
        if (h.catatan_lengkap) {
            const el = document.getElementById('catatan_lengkap');
            if (el) el.value = h.catatan_lengkap;
        }

        // 5. QC Meta & Link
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

        // 6. Restorasi Item Baris Tabel
        if (draft.items && draft.items.length > 0) {
            const container = document.getElementById('terimaItemsContainer');
            if (container) {
                container.innerHTML = '';
                terimaRowIndex = 0;

                draft.items.forEach((it, idx) => {
                    if (it.is_fixed) {
                        // Baris Fixed (Dari PO atau Tiket QC)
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

                        const itGrade = it.grade_cd || (it.has_grade ? 'A' : 'NON-GRADE');
                    const isItNonGrade = ['NON-GRADE', 'NON_GRADE', 'NON GRADE'].includes(itGrade) || (it.has_grade === false && itGrade !== 'REJECT');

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
                                    ${parseFloat(it.kadar_air_persen) > 0 ? `
                                        <span class="badge" style="background: #e0f2fe; color: #0369a1; font-size: 0.675rem; font-weight: 700;">
                                            Kadar Air: ${it.kadar_air_persen}%
                                        </span>
                                    ` : ''}
                                    ${rowRefraksiPersen > 0 ? `
                                        <span class="badge" style="background: #fef3c7; color: #b45309; font-size: 0.675rem; font-weight: 700;">
                                            Refraksi: ${rowRefraksiPersen}%
                                        </span>
                                    ` : ''}
                                </div>
                            </td>
                            <td>
                                <input type="text" name="items[${idx}][batch_no]" value="${escapeHtml(it.batch_no || '')}" class="form-control item-batch" style="font-family: monospace; font-weight: 700; color: #0284c7; width: 100%;" required>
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
                            <td class="row-netto">
                                ${rowNetto.toLocaleString('id-ID', { minimumFractionDigits: 2 })}
                            </td>
                            <td style="text-align: center;">
                                <span class="row-satuan" style="font-weight: 700; color: #475569; font-size: 0.8rem;">${escapeHtml(it.satuan_nm || 'KG')}</span>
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
                    } else {
                        // Baris Manual dari template
                        const tr = addTerimaRow(false);
                        if (tr) {
                            const bSelect = tr.querySelector('.item-barang');
                            if (bSelect && it.barang_id) {
                                bSelect.value = String(it.barang_id);
                                updateTerimaSatuanAndBatch(bSelect, false);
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

        showTerimaDraftIndicator('Draft Dipulihkan dari Sesi Terakhir');
        showTerimaDraftRestoreBanner(draft.timestamp);
        return true;
    } catch (e) {
        console.warn('Gagal me-restore draft Penerimaan:', e);
        return false;
    } finally {
        isRestoringTerimaDraft = false;
    }
}
window.restoreTerimaCreateDraft = restoreTerimaCreateDraft;

function initTerimaDraftAutoSave() {
    const formTerima = document.getElementById('formTerima');
    if (!formTerima) return false;

    // Coba pulihkan draft jika ada
    const restored = restoreTerimaCreateDraft();

    // Pasang event listener auto-save pada form
    formTerima.addEventListener('input', saveTerimaCreateDraft);
    formTerima.addEventListener('change', saveTerimaCreateDraft);

    // Bersihkan draft saat submit berhasil
    formTerima.addEventListener('submit', function (e) {
        if (isTerimaSubmitting) {
            e.preventDefault();
            return false;
        }
        setTimeout(function () {
            if (e.defaultPrevented) return; // submit ditahan, draft jangan dihapus
            isTerimaSubmitting = true;
            clearTerimaCreateDraft();
        }, 0);
    });

    // Tangani navigasi kembali (bfcache)
    window.addEventListener('pageshow', function () {
        isTerimaSubmitting = false;
    });

    return restored;
}

function initAllTerimaWorkstationFeatures() {
    if (window.isEditMode) {
        document.querySelectorAll('.terima-row').forEach(r => attachExcelKeyboardEventsTerima(r));
        calculateTotalTerima();
        initCreatePreviousMonthProtection();
        return;
    }
    const draftRestored = initTerimaDraftAutoSave();
    initAutoLoadQcTicket(draftRestored);
    initCreateTerimaDateNumberSync();
    initCreatePreviousMonthProtection();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAllTerimaWorkstationFeatures);
} else {
    initAllTerimaWorkstationFeatures();
}


// ==========================================================================
// PENCARIAN BARANG DENGAN KETIK (COMBOBOX)
// ==========================================================================
/**
 * Pencarian barang dengan ketik (combobox) untuk form Penerimaan Barang.
 * <select class="item-barang"> asli tetap dipakai untuk submit & event onchange,
 * hanya disembunyikan secara visual. Tanpa library tambahan.
 */
(function () {
    'use strict';

    const container = document.getElementById('terimaItemsContainer');
    if (!container) return;

    const combos = new Map(); // select -> { wrap, input }
    let active = null;        // { select, input, items, index }

    const style = document.createElement('style');
    style.textContent = `
        .barang-combo { position: relative; width: 100%; }
        .barang-combo-input { width: 100%; box-sizing: border-box; }
        .barang-combo-list { position: fixed; z-index: 2000; background: #fff; border: 1.5px solid #cbd5e1;
            border-radius: 6px; box-shadow: 0 10px 25px -5px rgba(0,0,0,.15); max-height: 280px; overflow-y: auto; display: none; }
        .barang-combo-group { padding: 6px 10px 3px; font-size: .68rem; font-weight: 800; color: #64748b; background: #f8fafc; }
        .barang-combo-item { padding: 6px 12px; font-size: .8rem; color: #0f172a; cursor: pointer; }
        .barang-combo-item small { color: #64748b; margin-left: 6px; }
        .barang-combo-item.is-active { background: #e0f2fe; }
        .barang-combo-empty { padding: 10px 12px; font-size: .8rem; color: #94a3b8; }
    `;
    document.head.appendChild(style);

    const list = document.createElement('div');
    list.className = 'barang-combo-list';
    list.setAttribute('role', 'listbox');
    document.body.appendChild(list);
    // Cegah input kehilangan fokus saat list diklik / di-scroll
    list.addEventListener('mousedown', e => e.preventDefault());

    function labelOf(option) {
        if (!option || !option.value) return '';
        const nm = option.dataset.nm || option.textContent.trim();
        return option.dataset.cd ? `${nm} (${option.dataset.cd})` : nm;
    }

    function sync(select) {
        const combo = combos.get(select);
        if (!combo || document.activeElement === combo.input) return;
        const label = labelOf(select.options[select.selectedIndex]);
        if (combo.input.value !== label) combo.input.value = label;
    }

    // Menghormati filter kategori (Semua / Bahan Baku / Bumbu / Kemasan)
    function isVisible(option) {
        const nodes = [option, option.parentElement];
        return nodes.every(n => n.tagName === 'SELECT' || (!n.hidden && !n.disabled && n.style.display !== 'none'));
    }

    function position() {
        if (!active) return;
        const r = active.input.getBoundingClientRect();
        const below = window.innerHeight - r.bottom - 8;
        const openUp = below < 200 && r.top > below;
        list.style.left = r.left + 'px';
        list.style.width = Math.max(r.width, 340) + 'px';
        list.style.maxHeight = Math.min(280, openUp ? r.top - 8 : below) + 'px';
        list.style.top = openUp ? 'auto' : (r.bottom + 3) + 'px';
        list.style.bottom = openUp ? (window.innerHeight - r.top + 3) + 'px' : 'auto';
    }

    function render(query) {
        const words = query.toLowerCase().split(/\s+/).filter(Boolean);
        let lastGroup = null;
        list.textContent = '';
        active.items = [];

        Array.from(active.select.options).forEach(option => {
            if (!option.value || !isVisible(option)) return;
            const haystack = `${option.dataset.nm || option.textContent} ${option.dataset.cd || ''}`.toLowerCase();
            if (!words.every(w => haystack.includes(w))) return;

            const group = option.parentElement.tagName === 'OPTGROUP' ? option.parentElement.label : '';
            if (group && group !== lastGroup) {
                const head = document.createElement('div');
                head.className = 'barang-combo-group';
                head.textContent = group;
                list.appendChild(head);
                lastGroup = group;
            }

            const el = document.createElement('div');
            el.className = 'barang-combo-item';
            el.setAttribute('role', 'option');
            el.textContent = option.dataset.nm || option.textContent.trim();
            const meta = document.createElement('small');
            meta.textContent = [option.dataset.cd, option.dataset.satuan].filter(Boolean).join(' · ');
            el.appendChild(meta);
            el.addEventListener('click', () => choose(option));
            list.appendChild(el);
            active.items.push({ el, option });
        });

        if (!active.items.length) {
            const empty = document.createElement('div');
            empty.className = 'barang-combo-empty';
            empty.textContent = 'Barang tidak ditemukan';
            list.appendChild(empty);
        }
        highlight(0);
    }

    function highlight(index) {
        const items = active.items;
        if (!items.length) { active.index = -1; return; }
        active.index = (index + items.length) % items.length;
        items.forEach((it, i) => it.el.classList.toggle('is-active', i === active.index));
        items[active.index].el.scrollIntoView({ block: 'nearest' });
    }

    function open(select, input, query) {
        active = { select, input, items: [], index: -1 };
        list.style.display = 'block';
        position();
        render(query);
    }

    function close() {
        list.style.display = 'none';
        active = null;
    }

    function setValue(select, value) {
        if (select.value === value) return;
        select.value = value;
        select.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function choose(option) {
        const { select, input } = active;
        input.value = labelOf(option);
        close();
        setValue(select, option.value);
        // Lanjut ke nomor batch
        const batch = select.closest('tr')?.querySelector('.item-batch');
        if (batch) batch.focus();
    }

    function enhance(select) {
        if (combos.has(select)) return;
        // Buang sisa combobox jika baris dibuat dengan meng-clone baris lain
        select.parentElement.querySelectorAll('.barang-combo').forEach(el => el.remove());

        const wrap = document.createElement('div');
        wrap.className = 'barang-combo';
        const input = document.createElement('input');
        input.type = 'text';
        input.className = 'form-control barang-combo-input';
        input.placeholder = 'Ketik nama / kode barang...';
        input.autocomplete = 'off';
        input.setAttribute('role', 'combobox');
        wrap.appendChild(input);
        select.after(wrap);
        combos.set(select, { wrap, input });

        // Bukan display:none, agar validasi "required" browser tetap jalan
        select.style.cssText = 'position:absolute;opacity:0;width:1px;height:1px;pointer-events:none;';
        select.tabIndex = -1;
        select.focus = () => input.focus();
        select.addEventListener('focus', () => input.focus());
        select.addEventListener('invalid', () => input.focus());
        select.addEventListener('change', () => sync(select));

        let typed = false; // true hanya jika user sendiri mengubah teks
        input.addEventListener('focus', () => { typed = false; input.select(); open(select, input, ''); });
        input.addEventListener('click', () => { if (!active) open(select, input, ''); });
        input.addEventListener('input', () => {
            typed = true;
            if (!active) open(select, input, input.value);
            else render(input.value);
        });
        input.addEventListener('keydown', e => {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                if (!active) open(select, input, '');
                else highlight(active.index + (e.key === 'ArrowDown' ? 1 : -1));
            } else if (e.key === 'Enter') {
                // Enter tidak boleh men-submit form; saat list terbuka = pilih barang
                e.preventDefault();
                if (active && active.index >= 0) choose(active.items[active.index].option);
            } else if (e.key === 'Escape') {
                close();
            } else if (e.key === 'Tab' && active && input.value && active.index >= 0
                && input.value !== labelOf(select.options[select.selectedIndex])) {
                const option = active.items[active.index].option;
                input.value = labelOf(option);
                close();
                setValue(select, option.value);
            }
        });
        input.addEventListener('blur', () => {
            close();
            if (typed && !input.value.trim()) setValue(select, '');
            setTimeout(() => sync(select), 0);
        });

        // Teruskan tanda merah validasi ke kotak ketik
        new MutationObserver(() => {
            input.classList.toggle('terima-input-error', select.classList.contains('terima-input-error'));
        }).observe(select, { attributes: true, attributeFilter: ['class'] });

        sync(select);
        // addTerimaRow() memfokuskan select sebelum combobox sempat dibuat
        if (document.activeElement === select) input.focus();
    }

    function scan() {
        container.querySelectorAll('select.item-barang').forEach(enhance);
        combos.forEach((_, select) => { if (!select.isConnected) combos.delete(select); });
    }

    scan();
    new MutationObserver(scan).observe(container, { childList: true, subtree: true });
    // Nilai yang diisi lewat script (pulihkan draf, tarik QC) tidak memicu event
    setInterval(() => combos.forEach((_, select) => sync(select)), 400);
    window.addEventListener('scroll', position, true);
    window.addEventListener('resize', position);
})();
