/**
 * =========================================================================
 * ERP PT MIRASA - UNIFIED PURCHASE ORDER FORM ENGINE (CREATE & EDIT)
 * =========================================================================
 */

(function () {
    'use strict';

    function getConfig() {
        return window.poFormConfig || {};
    }

    function isEditMode() {
        return getConfig().mode === 'edit';
    }

    function getSuppliersData() {
        return getConfig().suppliers || [];
    }

    function getBarangsData() {
        return getConfig().barangs || [];
    }

    function getSafetyStockData() {
        return getConfig().safetyStock || [];
    }

    function findBarangById(id) {
        if (!id) return null;
        return getBarangsData().find(b => String(b.id) === String(id)) || null;
    }

    let activeModalSupplierTab = 'ALL';
    let highlightedSupIndex = -1;
    let modalCurrentPage = 1;
    const modalPerPage = 8;
    let activeBarangCategory = 'ALL';
    let currentTableSupSearch = '';
    let currentPoMode = 'single';
    let rowIndex = 1;

    // Combobox Barang state
    let activeComboboxRow = null;
    let activeComboboxInput = null;
    let comboboxItems = [];
    let highlightedBarangIndex = -1;

    // PO No & Date sync state
    let lastSystemSuggestedPoNo = '';
    let currentModalHasDateWarning = false;
    let isPoNoDuplicate = false;
    let duplicatePoNoValue = '';
    let poNoCheckAbortController = null;
    let poNoCheckSeq = 0;
    let poNoCheckDebounceTimer = null;

    // Submit & Snapshot state
    let isPoFormSubmitting = false;
    let initialPoEditSnapshot = null;

    // Safety stock modal state
    let activeSafetyModalTab = 'ALL';

    // Draft persistence state (Create mode)
    const DRAFT_STORAGE_KEY = 'erp_mirasa_po_create_draft';
    const DRAFT_MAX_AGE_MS = 2 * 60 * 60 * 1000;
    let draftSaveDebounceTimer = null;
    let isRestoringPoDraft = false;

    function escapeHtml(text) {
        if (text === null || text === undefined) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return text.toString().replace(/[&<>"']/g, function (m) { return map[m]; });
    }

    function formatRupiah(amount) {
        return 'Rp ' + Math.round(amount || 0).toLocaleString('id-ID');
    }

    function formatTanggalIndo(dateStr) {
        if (!dateStr) return '-';
        const months = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        const parts = dateStr.split('-');
        if (parts.length === 3) {
            const year = parts[0];
            const monthIdx = parseInt(parts[1], 10) - 1;
            const day = parseInt(parts[2], 10);
            return `${day} ${months[monthIdx] || ''} ${year}`;
        }
        return dateStr;
    }

    /* =========================================================================
     * SUPPLIER PICKER & MODAL
     * ========================================================================= */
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
        } else if (category === 'SPAREPART') {
            catBg = '#ffedd5';
            catColor = '#9a3412';
            label = 'Suku Cadang';
        } else if (category === 'UMUM') {
            catBg = '#f1f5f9';
            catColor = '#334155';
            label = 'Umum & Jasa';
        }

        return {
            bg: catBg,
            color: catColor,
            label: label,
            html: `<span class="badge" style="background:${catBg}; color:${catColor}; font-size:0.725rem; font-weight:600; padding: 0.15rem 0.45rem; border-radius: 4px; border: 1px solid rgba(0,0,0,0.06); white-space:nowrap;">${escapeHtml(label)}</span>`
        };
    }

    function changeSupplierModalPage(delta) {
        modalCurrentPage += delta;
        renderSupplierModalTable();
    }

    function openSupplierModal() {
        const supDropdownList = document.getElementById('supplier_dropdown_list');
        const supSearchInput = document.getElementById('supplier_search_input');
        const modalSearchInput = document.getElementById('modal_supplier_search');

        if (supDropdownList) supDropdownList.style.display = 'none';
        if (typeof openModal === 'function') {
            openModal('modalPilihSupplier');
        } else {
            const modal = document.getElementById('modalPilihSupplier');
            if (modal) modal.style.display = 'flex';
        }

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
        if (typeof closeModal === 'function') {
            closeModal('modalPilihSupplier');
        } else {
            const modal = document.getElementById('modalPilihSupplier');
            if (modal) modal.style.display = 'none';
        }
    }

    function filterSupplierModalTab(tab, btn) {
        activeModalSupplierTab = tab;
        modalCurrentPage = 1;
        document.querySelectorAll('.sup-modal-tab').forEach(b => b.classList.remove('active'));
        if (btn) btn.classList.add('active');
        renderSupplierModalTable();
    }

    function renderSupplierModalTable() {
        const modalSearchInput = document.getElementById('modal_supplier_search');
        const modalTbody = document.getElementById('supplier_modal_tbody');
        const modalCountText = document.getElementById('modal_supplier_count_text');
        if (!modalSearchInput || !modalTbody) return;

        const query = modalSearchInput.value.trim().toLowerCase();
        const suppliers = getSuppliersData();

        const filtered = suppliers.filter(s => {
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
                ? `Menampilkan ${startIdx + 1}-${endIdx} dari ${totalItems} supplier`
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
                        <button type="button" class="btn btn-primary btn-sm" style="padding: 0.2rem 0.6rem; font-size: 0.75rem; font-weight: 600;" onclick="event.stopPropagation(); selectSupplier(${s.id}); closeSupplierModal();">
                            Pilih
                        </button>
                    </td>
                </tr>
            `;
        });

        modalTbody.innerHTML = html;
    }

    function renderSupplierDropdown(query = '') {
        const supDropdownList = document.getElementById('supplier_dropdown_list');
        if (!supDropdownList) return;

        const q = query.trim().toLowerCase();
        const suppliers = getSuppliersData();

        const filtered = suppliers.filter(s => {
            if (!q) return true;
            return (s.name && s.name.toLowerCase().includes(q)) ||
                (s.code && s.code.toLowerCase().includes(q)) ||
                (s.contact && s.contact.toLowerCase().includes(q)) ||
                (s.address && s.address.toLowerCase().includes(q)) ||
                (s.categoryName && s.categoryName.toLowerCase().includes(q));
        });

        if (filtered.length === 0) {
            supDropdownList.innerHTML = `
                <div style="padding: 1rem; text-align: center; color: #64748b; font-size: 0.8rem;">
                    Tidak ditemukan supplier untuk "<strong>${escapeHtml(query)}</strong>"
                </div>
            `;
            return;
        }

        const visibleItems = filtered.slice(0, 7);
        let html = `
            <div style="padding: 0.4rem 0.85rem; background: #f8fafc; border-bottom: 1px solid #f1f5f9; font-size: 0.7rem; color: #64748b; font-weight: 600;">
                <span>${filtered.length} supplier ditemukan</span>
            </div>
        `;

        visibleItems.forEach((s, idx) => {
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
        const suppliers = getSuppliersData();
        const sup = suppliers.find(s => s.id == supplierId);
        if (!sup) return;

        const supHiddenSelect = document.getElementById('supplier_id');
        const selectedSupCard = document.getElementById('selected_supplier_card');
        const supSearchWrapper = document.getElementById('supplier_search_wrapper');
        const supDropdownList = document.getElementById('supplier_dropdown_list');

        if (supHiddenSelect) {
            supHiddenSelect.value = sup.id;
            supHiddenSelect.dispatchEvent(new Event('change'));
        }

        const badge = getCategoryBadge(sup.category, sup.categoryName);
        const elName = document.getElementById('disp_sup_name');
        const elCode = document.getElementById('disp_sup_code');
        const elCat = document.getElementById('disp_sup_cat_badge');
        const elContact = document.getElementById('disp_sup_contact');

        if (elName) elName.innerText = sup.name;
        if (elCode) elCode.innerText = sup.code;
        if (elCat) elCat.innerHTML = badge.html;
        if (elContact) {
            elContact.innerText =
                (sup.contact && sup.contact !== '-' ? 'Telp: ' + sup.contact : '') +
                (sup.address ? (sup.contact && sup.contact !== '-' ? ' | ' : '') + 'Alamat: ' + sup.address : '');
        }

        if (selectedSupCard) selectedSupCard.style.display = 'flex';
        if (supSearchWrapper) supSearchWrapper.style.display = 'none';
        if (supDropdownList) supDropdownList.style.display = 'none';

        clearFieldError(document.getElementById('supplier_search_input'));

        const elTopInput = document.getElementById('term_of_payment');
        if (elTopInput && (!elTopInput.value || elTopInput.value === 'Transfer' || elTopInput.dataset.autoFilled === 'true')) {
            if (sup.topHari && parseInt(sup.topHari, 10) > 0) {
                elTopInput.value = `Tempo ${sup.topHari} Hari (Transfer)`;
            } else {
                elTopInput.value = 'Transfer';
            }
            elTopInput.dataset.autoFilled = 'true';
        }

        if (!isEditMode() && currentPoMode === 'multi') {
            document.querySelectorAll('.item-supplier').forEach(sel => {
                if (!sel.value) {
                    sel.value = sup.id;
                }
            });
        }

        calculateGrandTotal();
        savePoCreateDraft();
    }

    function clearSelectedSupplier() {
        const supHiddenSelect = document.getElementById('supplier_id');
        const selectedSupCard = document.getElementById('selected_supplier_card');
        const supSearchWrapper = document.getElementById('supplier_search_wrapper');
        const supSearchInput = document.getElementById('supplier_search_input');
        const supDropdownList = document.getElementById('supplier_dropdown_list');

        if (supHiddenSelect) {
            supHiddenSelect.value = '';
            supHiddenSelect.dispatchEvent(new Event('change'));
        }
        if (selectedSupCard) selectedSupCard.style.display = 'none';
        if (supSearchWrapper) supSearchWrapper.style.display = 'block';
        if (supSearchInput) {
            supSearchInput.value = '';
            renderSupplierDropdown('');
            supSearchInput.focus();
        }
        if (supDropdownList) supDropdownList.style.display = 'none';
        calculateGrandTotal();
        savePoCreateDraft();
    }

    function initSupplierSearchEvents() {
        const supSearchInput = document.getElementById('supplier_search_input');
        const supSearchWrapper = document.getElementById('supplier_search_wrapper');
        const supDropdownList = document.getElementById('supplier_dropdown_list');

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
                    } else if (items.length > 0) {
                        selectSupplier(items[0].dataset.id);
                    }
                } else if (e.key === 'Escape') {
                    supDropdownList.style.display = 'none';
                }
            });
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

        document.addEventListener('click', function (e) {
            if (supSearchWrapper && !supSearchWrapper.contains(e.target)) {
                if (supDropdownList) supDropdownList.style.display = 'none';
            }
        });
    }

    function generateSupplierOptionsHtml(category = 'ALL', selectedId = '', searchQuery = '') {
        const q = (searchQuery || '').trim().toLowerCase();
        const suppliers = getSuppliersData();

        const groups = [
            { key: 'RAW', label: 'BAHAN BAKU / PETANI' },
            { key: 'BUMBU', label: 'BUMBU & BAHAN PENOLONG' },
            { key: 'KEMASAN', label: 'KEMASAN & PACKAGING' },
            { key: 'BP', label: 'PENOLONG INDUSTRI' },
            { key: 'OTHER', label: 'LAINNYA' }
        ];

        let html = '<option value="">-- Pilih Supplier Mitra --</option>';
        let totalCount = 0;

        groups.forEach(grp => {
            let isAllowed = false;
            if (category === 'ALL') {
                isAllowed = true;
            } else if (category === 'BB' || category === 'RAW') {
                isAllowed = (grp.key === 'RAW');
            } else if (category === 'BUMBU') {
                isAllowed = (grp.key === 'BUMBU' || grp.key === 'BP');
            } else if (category === 'PACK' || category === 'KEMASAN') {
                isAllowed = (grp.key === 'KEMASAN');
            }

            if (isAllowed) {
                const list = suppliers.filter(s => {
                    const matchCat = (s.category === grp.key);
                    const matchText = !q || s.name.toLowerCase().includes(q) || s.code.toLowerCase().includes(q);
                    return matchCat && matchText;
                });

                if (list.length > 0) {
                    totalCount += list.length;
                    html += `<optgroup label="${grp.label} (${list.length})">`;
                    list.forEach(s => {
                        const isSelected = (s.id == selectedId) ? 'selected' : '';
                        html += `<option value="${s.id}" data-category="${s.category}" ${isSelected}>${escapeHtml(s.name)} (${escapeHtml(s.code)})</option>`;
                    });
                    html += `</optgroup>`;
                }
            }
        });

        if (totalCount === 0) {
            html = `<option value="">-- Tidak ada supplier yang cocok (${escapeHtml(searchQuery || category)}) --</option>`;
        }

        return { html, totalCount };
    }

    function renderSupplierSelectOptions(selectElem, category = 'ALL', searchQuery = '') {
        if (!selectElem) return;
        const currentVal = selectElem.value;
        const { html, totalCount } = generateSupplierOptionsHtml(category, currentVal, searchQuery);
        selectElem.innerHTML = html;

        if (currentVal) {
            selectElem.value = currentVal;
        }

        const row = selectElem.closest('tr');
        if (row) {
            const hint = row.querySelector('.row-supplier-hint');
            if (hint) {
                if (category === 'BB' || category === 'RAW') {
                    hint.innerHTML = `<span style="color:#15803d; font-weight:600;">Rekanan Bahan Baku (${totalCount})</span>`;
                    hint.style.display = 'block';
                } else if (category === 'BUMBU') {
                    hint.innerHTML = `<span style="color:#b45309; font-weight:600;">Rekanan Bumbu &amp; Penolong (${totalCount})</span>`;
                    hint.style.display = 'block';
                } else if (category === 'PACK') {
                    hint.innerHTML = `<span style="color:#7c3aed; font-weight:600;">Rekanan Kemasan (${totalCount})</span>`;
                    hint.style.display = 'block';
                } else if (searchQuery) {
                    hint.innerHTML = `<span style="color:#0284c7; font-weight:600;">Supplier Terfilter (${totalCount})</span>`;
                    hint.style.display = 'block';
                } else {
                    hint.style.display = 'none';
                }
            }
        }
    }

    /* =========================================================================
     * SEARCHABLE COMBOBOX BARANG (FIXED FLOATING POPUP)
     * ========================================================================= */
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
                    selectBarangForRow(targetRow, chosen, { preservePrice: false });
                    closeBarangCombobox();
                    const qtyInput = targetRow.querySelector('.item-qty');
                    if (qtyInput) {
                        qtyInput.focus();
                        qtyInput.select();
                    }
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
            const formatted = `${selectedBarang.name} (${selectedBarang.code})`;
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

    function selectBarangForRow(row, barang, options = {}) {
        if (!row || !barang) return;
        const preservePrice = Boolean(options.preservePrice);

        const hiddenIdInput = row.querySelector('.item-barang-id');
        const searchInput = row.querySelector('.item-barang-search');
        const elSatuan = row.querySelector('.row-satuan');
        const hint = row.querySelector('.row-barang-hint');
        const hargaInput = row.querySelector('.item-harga');

        const prevId = hiddenIdInput ? hiddenIdInput.value : '';
        if (hiddenIdInput) hiddenIdInput.value = barang.id;
        if (searchInput) {
            searchInput.value = barang.code ? `${barang.name} (${barang.code})` : barang.name;
            clearFieldError(searchInput);
        }

        if (elSatuan) {
            elSatuan.innerText = barang.satuanCd || barang.satuan || '-';
        }

        if (hint) {
            if (barang.code) {
                hint.innerHTML = `<span style="font-family: monospace; font-weight: 600; color: #0284c7;">${escapeHtml(barang.code)}</span>`;
                hint.style.display = 'block';
            } else {
                hint.style.display = 'none';
            }
        }

        if (hargaInput && !preservePrice) {
            const currentHarga = parseFloat(hargaInput.value) || 0;
            const isChangedBarang = String(prevId) !== String(barang.id);
            if (!isEditMode() || isChangedBarang || currentHarga === 0) {
                hargaInput.value = parseFloat(barang.harga) || 0;
            }
        }

        const supSelect = row.querySelector('.item-supplier');
        if (supSelect && currentPoMode === 'multi') {
            renderSupplierSelectOptions(supSelect, barang.category || 'ALL', currentTableSupSearch);
        }

        calculateGrandTotal();
        savePoCreateDraft();
    }

    function initBarangCombobox(row) {
        if (!row) return;
        const searchInput = row.querySelector('.item-barang-search');
        const toggleBtn = row.querySelector('.barang-combobox-toggle');
        const hiddenIdInput = row.querySelector('.item-barang-id');
        if (!searchInput) return;

        searchInput.addEventListener('focus', function () {
            openBarangCombobox(this, false);
        });

        searchInput.addEventListener('input', function () {
            const selected = hiddenIdInput ? findBarangById(hiddenIdInput.value) : null;
            if (selected) {
                const formatted = `${selected.name} (${selected.code})`;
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
                        selectBarangForRow(row, chosen, { preservePrice: false });
                        closeBarangCombobox();
                        const qtyInput = row.querySelector('.item-qty');
                        if (qtyInput) {
                            qtyInput.focus();
                            qtyInput.select();
                        }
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

    function filterBarangCategory(category, btn) {
        activeBarangCategory = category;
        document.querySelectorAll('.category-segment-btn, .barang-filter-chip').forEach(c => c.classList.remove('active'));
        if (btn) btn.classList.add('active');

        if (!isEditMode() && currentPoMode === 'multi') {
            document.querySelectorAll('.item-row').forEach(row => {
                const barangId = row.querySelector('.item-barang-id')?.value;
                const barang = findBarangById(barangId);
                const supSelect = row.querySelector('.item-supplier');
                if (supSelect) {
                    const targetCat = barang ? barang.category : category;
                    renderSupplierSelectOptions(supSelect, targetCat, currentTableSupSearch);
                }
            });
        }

        document.querySelectorAll('.safety-stock-row').forEach(row => {
            const rowCat = row.dataset.category;
            row.style.display = (category === 'ALL' || rowCat === category) ? '' : 'none';
        });

        const dropdown = document.getElementById('barangComboboxDropdown');
        if (dropdown && dropdown.style.display === 'block' && activeComboboxInput && activeComboboxRow) {
            openBarangCombobox(activeComboboxInput, false);
        }
    }

    /* =========================================================================
     * PO MODE (SINGLE / MULTI SUPPLIER)
     * ========================================================================= */
    function setPoMode(mode) {
        if (isEditMode()) return;
        currentPoMode = mode;
        const btnSingle = document.getElementById('btnModeSingle');
        const btnMulti = document.getElementById('btnModeMulti');
        const colSuppliers = document.querySelectorAll('.col-supplier');
        const supHeaderLabel = document.getElementById('lblSupplierHeader');
        const supHeaderRequired = document.getElementById('reqSupplierHeader');
        const supHeaderSelect = document.getElementById('supplier_id');
        const sideAutoSplitBox = document.getElementById('sideAutoSplitBox');
        const poNoHelp = document.getElementById('po_no_help');

        if (mode === 'multi') {
            if (btnSingle) btnSingle.classList.remove('active');
            if (btnMulti) btnMulti.classList.add('active');

            if (poNoHelp) poNoHelp.innerText = 'Prefix / nomor urut dasar untuk pemecahan PO otomatis per-supplier.';
            if (supHeaderRequired) supHeaderRequired.style.display = 'none';
            if (supHeaderLabel) supHeaderLabel.innerHTML = 'Supplier Utama <span style="font-size:0.75rem; color:#64748b; font-weight:normal;">(Opsional / Default Baris)</span>';
            if (supHeaderSelect) supHeaderSelect.removeAttribute('required');

            colSuppliers.forEach(el => el.style.display = '');

            document.querySelectorAll('.item-row').forEach(row => {
                const barangId = row.querySelector('.item-barang-id')?.value;
                const barang = findBarangById(barangId);
                const targetCat = barang ? barang.category : activeBarangCategory;

                const supSelect = row.querySelector('.item-supplier');
                if (supSelect) {
                    supSelect.setAttribute('required', 'required');
                    renderSupplierSelectOptions(supSelect, targetCat, currentTableSupSearch);
                    if (!supSelect.value && supHeaderSelect && supHeaderSelect.value) {
                        supSelect.value = supHeaderSelect.value;
                    }
                }
            });

            if (sideAutoSplitBox) sideAutoSplitBox.style.display = 'block';
        } else {
            if (btnSingle) btnSingle.classList.add('active');
            if (btnMulti) btnMulti.classList.remove('active');

            if (poNoHelp) poNoHelp.innerText = 'Nomor urut otomatis sistem pengadaan.';
            if (supHeaderRequired) supHeaderRequired.style.display = 'inline';
            if (supHeaderLabel) supHeaderLabel.innerHTML = 'Supplier Mitra <span id="reqSupplierHeader" style="color:#ef4444;">*</span>';
            if (supHeaderSelect) supHeaderSelect.setAttribute('required', 'required');

            colSuppliers.forEach(el => el.style.display = 'none');

            document.querySelectorAll('.item-supplier').forEach(sel => {
                sel.removeAttribute('required');
            });

            if (sideAutoSplitBox) sideAutoSplitBox.style.display = 'none';
        }

        calculateGrandTotal();
        savePoCreateDraft();
    }

    /* =========================================================================
     * TABLE ROW MANAGEMENT
     * ========================================================================= */
    function addRow(focusNew = false) {
        const container = document.getElementById('itemsContainer');
        const template = document.getElementById('itemRowTemplate');
        if (!container || !template) return null;

        const tempDiv = document.createElement('tbody');
        tempDiv.innerHTML = template.innerHTML
            .replace(/__INDEX__/g, rowIndex)
            .replace(/__NUM__/g, container.querySelectorAll('.item-row').length + 1)
            .replace(/__SUP_DISPLAY__/g, (!isEditMode() && currentPoMode === 'multi') ? '' : 'display: none;')
            .replace(/__SUP_REQUIRED__/g, (!isEditMode() && currentPoMode === 'multi') ? 'required' : '');

        const tr = tempDiv.firstElementChild;
        if (!tr) return null;

        container.appendChild(tr);
        rowIndex++;

        initBarangCombobox(tr);
        attachExcelKeyboardEvents(tr);

        const supSelect = tr.querySelector('.item-supplier');
        if (supSelect && !isEditMode() && currentPoMode === 'multi') {
            renderSupplierSelectOptions(supSelect, activeBarangCategory, currentTableSupSearch);
            const supHiddenSelect = document.getElementById('supplier_id');
            if (supHiddenSelect && supHiddenSelect.value) {
                supSelect.value = supHiddenSelect.value;
            }
        }

        syncHeaderTaxLabel();
        const headerIncCheck = document.getElementById('is_harga_termasuk_pajak');
        const rowIncCheck = tr.querySelector('.item-include-tax');
        if (rowIncCheck && headerIncCheck) {
            rowIncCheck.checked = headerIncCheck.checked;
        }

        updateRowNumbers();

        if (focusNew) {
            const searchInput = tr.querySelector('.item-barang-search');
            if (searchInput) searchInput.focus();
        }

        calculateGrandTotal();
        savePoCreateDraft();
        return tr;
    }

    function removeRow(btn) {
        const rows = document.querySelectorAll('#itemsContainer .item-row');
        if (rows.length <= 1) {
            if (typeof window.showErpToast === 'function') {
                window.showErpToast({
                    type: 'warning',
                    title: 'Minimal 1 Baris',
                    message: 'Minimal harus ada 1 item barang dalam Purchase Order.',
                    duration: 3000
                });
            }
            return;
        }
        const tr = btn.closest('tr');
        if (tr) {
            if (activeComboboxRow === tr) {
                closeBarangCombobox();
            }
            tr.remove();
        }
        updateRowNumbers();
        calculateGrandTotal();
        savePoCreateDraft();
    }

    function updateRowNumbers() {
        const rows = document.querySelectorAll('#itemsContainer .item-row');
        rows.forEach((row, idx) => {
            const num = row.querySelector('.row-num');
            if (num) num.innerText = idx + 1;
        });
        const sideTotal = document.getElementById('sideTotalItems');
        if (sideTotal) sideTotal.innerText = rows.length;
        const badgeCount = document.getElementById('badgeItemCount');
        if (badgeCount) badgeCount.textContent = `(${rows.length} item)`;
    }

    function attachExcelKeyboardEvents(rowElement) {
        const inputs = rowElement.querySelectorAll('input:not(.item-barang-search), select');
        inputs.forEach(input => {
            input.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const allRows = Array.from(document.querySelectorAll('#itemsContainer .item-row'));
                    const currentRowIdx = allRows.indexOf(rowElement);

                    if (input.classList.contains('item-harga') || input.classList.contains('item-qty')) {
                        if (currentRowIdx === allRows.length - 1) {
                            addRow(true);
                        } else {
                            const nextRow = allRows[currentRowIdx + 1];
                            const targetClass = input.classList.contains('item-qty') ? '.item-qty' : '.item-harga';
                            const target = nextRow.querySelector(targetClass);
                            if (target) target.focus();
                        }
                    }
                }
            });
        });
    }

    /* =========================================================================
     * TAX & FINANCIAL CALCULATIONS (2-PASS PRORATA)
     * ========================================================================= */
    function onHeaderTaxInclusiveToggle(headerCheckbox) {
        const isInc = headerCheckbox.checked;
        const badge = document.getElementById('badgeTaxMode');
        if (badge) {
            if (isInc) {
                badge.innerText = 'Gross';
                badge.style.background = '#dcfce7';
                badge.style.color = '#15803d';
            } else {
                badge.innerText = 'Net';
                badge.style.background = '#e2e8f0';
                badge.style.color = '#475569';
            }
        }

        document.querySelectorAll('.item-include-tax').forEach(cb => {
            cb.checked = isInc;
        });

        calculateGrandTotal();
        savePoCreateDraft();
    }

    function onRowTaxInclusiveChange() {
        const rowCheckboxes = document.querySelectorAll('.item-include-tax');
        const headerCheckbox = document.getElementById('is_harga_termasuk_pajak');
        const badge = document.getElementById('badgeTaxMode');

        if (rowCheckboxes.length > 0 && headerCheckbox) {
            let allChecked = true;
            let anyChecked = false;
            rowCheckboxes.forEach(cb => {
                if (cb.checked) anyChecked = true;
                else allChecked = false;
            });

            if (allChecked) {
                headerCheckbox.checked = true;
                if (badge) {
                    badge.innerText = 'Gross';
                    badge.style.background = '#dcfce7';
                    badge.style.color = '#15803d';
                }
            } else if (!anyChecked) {
                headerCheckbox.checked = false;
                if (badge) {
                    badge.innerText = 'Net';
                    badge.style.background = '#e2e8f0';
                    badge.style.color = '#475569';
                }
            }
        }

        calculateGrandTotal();
        savePoCreateDraft();
    }

    function syncHeaderTaxLabel() {
        const lbl = document.getElementById('lblHeaderTaxInclusive');
        if (!lbl) return;
        const headerPajakSelect = document.getElementById('global_pajak_id');
        if (!headerPajakSelect || headerPajakSelect.selectedIndex < 0) {
            lbl.textContent = 'Harga Termasuk Pajak';
            return;
        }
        const selectedOpt = headerPajakSelect.options[headerPajakSelect.selectedIndex];
        if (!selectedOpt || !selectedOpt.value) {
            lbl.textContent = 'Harga Termasuk Pajak';
            return;
        }
        const tarif = parseFloat(selectedOpt.dataset.tarif) || 0;
        lbl.textContent = tarif > 0 ? 'Harga Termasuk PPN' : 'Harga Termasuk Pajak';
    }

    function onHeaderPajakChange() {
        syncHeaderTaxLabel();
        calculateGrandTotal();
        savePoCreateDraft();
    }

    function calculateSubtotal() {
        calculateGrandTotal();
        savePoCreateDraft();
    }

    function calculateGrandTotal() {
        let totalQty = 0;
        let totalBruto = 0;
        let rowCount = 0;
        const supplierItemCount = {};
        const supHiddenSelect = document.getElementById('supplier_id');

        const diskonPersen = Math.min(100, Math.max(0, parseFloat(document.getElementById('global_diskon_persen')?.value) || 0));
        const potonganNominal = Math.max(0, parseFloat(document.getElementById('global_potongan_nominal')?.value) || 0);

        const headerPajakSelect = document.getElementById('global_pajak_id');
        const headerOpt = headerPajakSelect ? headerPajakSelect.options[headerPajakSelect.selectedIndex] : null;
        const ppnTarif = headerOpt ? (parseFloat(headerOpt.dataset.tarif) || 0) : 0;

        const headerPphSelect = document.getElementById('global_pph_id');
        const headerPphOpt = headerPphSelect ? headerPphSelect.options[headerPphSelect.selectedIndex] : null;
        const pphTarif = headerPphOpt ? (parseFloat(headerPphOpt.dataset.tarif) || 0) : 0;

        const headerIsInc = document.getElementById('is_harga_termasuk_pajak')?.checked || false;

        const rows = document.querySelectorAll('#itemsContainer .item-row');

        // Pass 1: Total qty & bruto untuk prorata diskon/potongan
        rows.forEach(row => {
            const qty = Math.max(0, parseFloat(row.querySelector('.item-qty')?.value) || 0);
            const harga = Math.max(0, parseFloat(row.querySelector('.item-harga')?.value) || 0);
            totalQty += qty;
            totalBruto += (qty * harga);
        });

        const totalDiskon = totalBruto * (diskonPersen / 100);
        const totalPotongan = potonganNominal;
        const sumGrossAfterDiskon = Math.max(0, totalBruto - totalDiskon);

        let totalDpp = 0;
        let totalPpn = 0;
        let hasIncTax = false;

        // Pass 2: Per-row calculation (PPN per item)
        rows.forEach(row => {
            rowCount++;
            const qty = Math.max(0, parseFloat(row.querySelector('.item-qty')?.value) || 0);
            const harga = Math.max(0, parseFloat(row.querySelector('.item-harga')?.value) || 0);
            const rowDiskonUnit = harga * (diskonPersen / 100);
            const rowHargaNetto = Math.max(0, harga - rowDiskonUnit);

            let rowPotongan = 0;
            if (totalPotongan > 0 && sumGrossAfterDiskon > 0) {
                const rowGross = qty * rowHargaNetto;
                rowPotongan = (rowGross / sumGrossAfterDiskon) * totalPotongan;
            }

            const grossRowTotal = Math.max(0, (qty * rowHargaNetto) - rowPotongan);
            const rowTarif = ppnTarif;

            const rowIncCheck = row.querySelector('.item-include-tax');
            const rowIsInc = rowIncCheck ? rowIncCheck.checked : headerIsInc;

            let rowDpp = 0;
            let rowPpn = 0;
            let rowTagihan = 0;

            if (rowIsInc && rowTarif > 0) {
                hasIncTax = true;
                rowDpp = Math.round((grossRowTotal / (1 + (rowTarif / 100))) * 10000) / 10000;
                rowPpn = Math.round((grossRowTotal - rowDpp) * 10000) / 10000;
                rowTagihan = grossRowTotal;
            } else {
                rowDpp = grossRowTotal;
                rowPpn = Math.round((rowDpp * (rowTarif / 100)) * 10000) / 10000;
                rowTagihan = rowDpp + rowPpn;
            }

            const rowSubtotalCell = row.querySelector('.row-subtotal');
            if (rowSubtotalCell) {
                rowSubtotalCell.innerText = formatRupiah(rowTagihan);
            }

            totalDpp += rowDpp;
            totalPpn += rowPpn;

            if (!isEditMode() && currentPoMode === 'multi') {
                const supSelect = row.querySelector('.item-supplier');
                let supId = supSelect ? supSelect.value : '';
                if (!supId && supHiddenSelect && supHiddenSelect.value) {
                    supId = supHiddenSelect.value;
                }
                if (supId) {
                    supplierItemCount[supId] = (supplierItemCount[supId] || 0) + 1;
                }
            }
        });

        const totalPph = pphTarif > 0 ? Math.round((totalDpp * (pphTarif / 100)) * 10000) / 10000 : 0;
        const grandTotal = Math.max(0, Math.round((totalDpp + totalPpn - totalPph) * 10000) / 10000);

        const elTotalQty = document.getElementById('totalQtyDisplay');
        const elTotalSubtotalDisplay = document.getElementById('totalSubtotalDisplay');
        if (elTotalQty) elTotalQty.innerText = totalQty.toFixed(2);
        if (elTotalSubtotalDisplay) elTotalSubtotalDisplay.innerText = formatRupiah(totalBruto);

        const sideGrandTotal = document.getElementById('sideGrandTotal');
        const sideTotalQty = document.getElementById('sideTotalQty');
        const sideSubtotal = document.getElementById('sideSubtotalBruto');
        const sideDiskon = document.getElementById('sideTotalDiskon');
        const sidePotongan = document.getElementById('sideTotalPotongan');
        const sideDpp = document.getElementById('sideTotalDpp');
        const sidePpn = document.getElementById('sideTotalPpn');
        const sidePph = document.getElementById('sideTotalPph');

        if (sideGrandTotal) sideGrandTotal.innerText = formatRupiah(grandTotal);
        if (sideTotalQty) sideTotalQty.innerText = totalQty.toFixed(2);
        if (sideSubtotal) sideSubtotal.innerText = formatRupiah(totalBruto);
        if (sideDiskon) sideDiskon.innerText = totalDiskon > 0 ? '-' + formatRupiah(totalDiskon) : 'Rp 0';
        if (sidePotongan) sidePotongan.innerText = totalPotongan > 0 ? '-' + formatRupiah(totalPotongan) : 'Rp 0';
        if (sideDpp) {
            sideDpp.innerHTML = formatRupiah(totalDpp) + (hasIncTax ? ' <small style="color: #64748b; font-size: 0.7rem; font-weight: 500;">(DPP)</small>' : '');
        }
        if (sidePpn) {
            if (totalPpn > 0) {
                if (hasIncTax) {
                    sidePpn.innerHTML = `<span style="color: #334155;">${formatRupiah(totalPpn)}</span> <small style="color: #64748b; font-size: 0.7rem; font-weight: 600;">(Termasuk)</small>`;
                } else {
                    sidePpn.innerHTML = `<span style="color: #0f172a;">+${formatRupiah(totalPpn)}</span>`;
                }
            } else {
                sidePpn.innerHTML = '<span style="color: #64748b;">Rp 0</span>';
            }
        }
        if (sidePph) {
            if (totalPph > 0) {
                sidePph.innerHTML = `<span style="color: #92400e;">-${formatRupiah(totalPph)}</span> <small style="color: #b45309; font-size: 0.7rem; font-weight: 600;">(Potong)</small>`;
            } else {
                sidePph.innerHTML = '<span style="color: #64748b;">Rp 0</span>';
            }
        }

        const topLiveGrandTotal = document.getElementById('topLiveGrandTotal');
        const topLiveItemCount = document.getElementById('topLiveItemCount');
        if (topLiveGrandTotal) topLiveGrandTotal.innerText = formatRupiah(grandTotal);
        if (topLiveItemCount) topLiveItemCount.innerText = rowCount + ' Item';

        const badgeCount = document.getElementById('badgeItemCount');
        if (badgeCount) badgeCount.textContent = `(${rowCount} item)`;

        if (!isEditMode()) {
            const submitBtnText = document.getElementById('btnSubmitPoText');
            const sidePoCountBadge = document.getElementById('sidePoCountBadge');
            const sidePoSupplierList = document.getElementById('sidePoSupplierList');

            if (currentPoMode === 'multi') {
                const uniqueSupIds = Object.keys(supplierItemCount);
                const splitCount = Math.max(1, uniqueSupIds.length);

                if (sidePoCountBadge) {
                    sidePoCountBadge.innerText = `${splitCount} Dokumen PO`;
                    sidePoCountBadge.style.background = splitCount > 1 ? '#dcfce7' : '#e0f2fe';
                    sidePoCountBadge.style.color = splitCount > 1 ? '#15803d' : '#0284c7';
                }

                if (submitBtnText) {
                    submitBtnText.innerText = (splitCount > 1)
                        ? `Simpan & Pecah Jadi ${splitCount} PO`
                        : 'Simpan & Terbitkan PO';
                }

                if (sidePoSupplierList) {
                    if (uniqueSupIds.length === 0) {
                        sidePoSupplierList.innerHTML = '<span style="color:#94a3b8; font-style:italic;">Pilih supplier pada setiap baris item...</span>';
                    } else {
                        const suppliers = getSuppliersData();
                        let listHtml = '<ul style="margin: 0; padding-left: 1.15rem; list-style-type: disc;">';
                        uniqueSupIds.forEach(id => {
                            const sup = suppliers.find(s => s.id == id);
                            const supName = sup ? sup.name : `Supplier #${id}`;
                            const count = supplierItemCount[id];
                            listHtml += `<li style="margin-bottom: 0.2rem;"><strong>${escapeHtml(supName)}</strong>: ${count} item</li>`;
                        });
                        listHtml += '</ul>';
                        sidePoSupplierList.innerHTML = listHtml;
                    }
                }
            } else if (submitBtnText) {
                submitBtnText.innerText = 'Simpan & Terbitkan PO';
            }
        }
    }

    /* =========================================================================
     * PO NUMBER <-> DATE SYNC & DUPLICATE CHECK
     * ========================================================================= */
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

    function normalizePoNoInputValue() {
        const poNoInput = document.getElementById('po_no');
        if (!poNoInput || poNoInput.readOnly || poNoInput.disabled) return;
        if (!isEditMode() && currentPoMode === 'multi') return;

        const baselineNo = lastSystemSuggestedPoNo || getConfig().originalPoNo || '';
        const normalized = normalizeDocNoSequence(poNoInput.value, baselineNo);
        if (normalized !== poNoInput.value) {
            poNoInput.value = normalized;
        }
    }

    function parsePoNoParts(val) {
        if (!val) return null;
        const match = val.trim().match(/^(\d+)\/PO\/([A-Z0-9-]+)\/(\d{1,2})\/(\d{2,4})$/i);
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

    function updatePoNoHelperUI() {
        const poNoInput = document.getElementById('po_no');
        const poNoHelp = document.getElementById('po_no_help');
        if (!poNoInput || !poNoHelp) return;

        if (!isEditMode() && currentPoMode === 'multi') {
            poNoHelp.style.display = 'block';
            poNoHelp.innerHTML = `<span class="po-no-help-label">Prefix / nomor urut dasar untuk pemecahan PO otomatis per-supplier.</span>`;
            return;
        }

        const currentVal = poNoInput.value.trim();
        const baselineNo = lastSystemSuggestedPoNo || getConfig().originalPoNo || '';

        const infoIconSvg = `<svg class="po-no-help-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`;
        const checkIconSvg = `<svg class="po-no-help-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>`;
        const refreshIconSvg = `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>`;

        if (!currentVal) {
            poNoHelp.style.display = 'block';
            poNoHelp.innerHTML = `<div class="po-no-help-row po-no-help-row--error">${infoIconSvg}<span class="po-no-help-label">Nomor PO wajib diisi.</span></div>`;
            return;
        }

        const currentParts = parsePoNoParts(currentVal);
        const suggestedParts = parsePoNoParts(baselineNo);

        if (currentParts && suggestedParts && currentParts.seq !== suggestedParts.seq) {
            poNoHelp.style.display = 'block';
            poNoHelp.innerHTML = `
                <div class="po-no-help-row" title="Nomor urut diubah manual menjadi ${escapeHtml(currentParts.seq)} (Rekomendasi sistem: ${escapeHtml(suggestedParts.seq)}). Konfirmasi akan diminta saat menyimpan.">
                    ${infoIconSvg}
                    <span class="po-no-help-label">Manual: <span class="po-no-help-code">${escapeHtml(currentParts.seq)}</span> <span class="po-no-help-muted">(Saran: <span class="po-no-help-code">${escapeHtml(suggestedParts.seq)}</span>)</span></span>
                    <button type="button" class="po-no-help-btn" onclick="window.resetPoNoToSuggested()" title="Kembalikan ke rekomendasi sistem (${escapeHtml(baselineNo)})">${refreshIconSvg}<span>Pakai ${escapeHtml(suggestedParts.seq)}</span></button>
                </div>
            `;
            poNoInput.style.borderColor = '#94a3b8';
            return;
        }

        if (baselineNo && currentVal !== baselineNo) {
            const resetLabel = suggestedParts ? suggestedParts.seq : baselineNo;
            poNoHelp.style.display = 'block';
            poNoHelp.innerHTML = `
                <div class="po-no-help-row" title="Nomor PO diubah manual dari rekomendasi sistem (${escapeHtml(baselineNo)}).">
                    ${infoIconSvg}
                    <span class="po-no-help-label">Manual: <span class="po-no-help-code">${escapeHtml(currentVal)}</span> <span class="po-no-help-muted">(Saran: <span class="po-no-help-code">${escapeHtml(baselineNo)}</span>)</span></span>
                    <button type="button" class="po-no-help-btn" onclick="window.resetPoNoToSuggested()" title="Kembalikan ke rekomendasi sistem (${escapeHtml(baselineNo)})">${refreshIconSvg}<span>Pakai ${escapeHtml(resetLabel)}</span></button>
                </div>
            `;
            poNoInput.style.borderColor = '#94a3b8';
            return;
        }

        poNoInput.style.borderColor = '';
        if (baselineNo) {
            poNoHelp.style.display = 'block';
            poNoHelp.innerHTML = `
                <div class="po-no-help-row" title="Nomor PO sesuai rekomendasi sistem: ${escapeHtml(baselineNo)}">
                    ${checkIconSvg}
                    <span class="po-no-help-label">Otomatis sistem</span>
                </div>
            `;
        } else {
            poNoHelp.style.display = 'none';
        }
    }

    function resetPoNoToSuggested() {
        const poNoInput = document.getElementById('po_no');
        const targetNo = lastSystemSuggestedPoNo || getConfig().originalPoNo || '';
        if (!poNoInput || !targetNo) return;
        poNoInput.value = targetNo;
        isPoNoDuplicate = false;
        duplicatePoNoValue = '';
        clearFieldError(poNoInput);
        updatePoNoHelperUI();
    }

    function initPoDateNumberSync() {
        const poTglInput = document.getElementById('po_tgl');
        const poNoInput = document.getElementById('po_no');
        const poNoHelp = document.getElementById('po_no_help');
        if (!poTglInput || !poNoInput) return;

        lastSystemSuggestedPoNo = poNoInput.value.trim();
        const initialParts = parsePoNoParts(poNoInput.value);
        let activeMonthYear = initialParts
            ? `${initialParts.year}-${initialParts.month}`
            : (poTglInput.value ? poTglInput.value.slice(2, 4) + '-' + poTglInput.value.slice(5, 7) : '');

        function fetchAndApplyPoCode(targetDateStr, reasonText) {
            poNoInput.style.opacity = '0.5';
            poNoInput.style.pointerEvents = 'none';
            if (poNoHelp) {
                poNoHelp.innerHTML = `<span style="color:#0284c7;">Memeriksa urutan nomor PO untuk periode ${escapeHtml(formatTanggalIndo(targetDateStr))}...</span>`;
            }

            const poId = getConfig().poId;
            const excludeParam = (isEditMode() && poId) ? `&exclude_id=${encodeURIComponent(poId)}` : '';

            fetch(`/ajax/generate-code?type=po&date=${encodeURIComponent(targetDateStr)}${excludeParam}`)
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success' && data.code) {
                        const prevSuggested = lastSystemSuggestedPoNo;
                        const prevParts = parsePoNoParts(prevSuggested);
                        const curParts = parsePoNoParts(poNoInput.value);
                        const userCustomizedSeq = Boolean(
                            curParts && prevParts && curParts.seq !== prevParts.seq
                        );

                        lastSystemSuggestedPoNo = data.code;

                        if (!userCustomizedSeq) {
                            poNoInput.value = data.code;
                            isPoNoDuplicate = false;
                            duplicatePoNoValue = '';
                            clearFieldError(poNoInput);
                            poNoInput.style.background = '#f0fdf4';
                            setTimeout(() => {
                                poNoInput.style.background = '#ffffff';
                            }, 1200);
                        }

                        const newParts = parsePoNoParts(data.code);
                        if (newParts) {
                            activeMonthYear = `${newParts.year}-${newParts.month}`;
                        }

                        updatePoNoHelperUI();
                    }
                })
                .catch(() => {
                    if (poNoHelp) {
                        poNoHelp.style.display = 'block';
                        poNoHelp.innerHTML = '<span style="color:#dc2626;">Gagal menyinkronkan nomor urut otomatis. Anda dapat mengetiknya secara manual.</span>';
                    }
                })
                .finally(() => {
                    poNoInput.style.opacity = '1';
                    poNoInput.style.pointerEvents = 'auto';
                });
        }

        ['change', 'input'].forEach(evtName => {
            poTglInput.addEventListener(evtName, function () {
                const newDate = this.value;
                if (!newDate) return;

                const newYM = newDate.slice(2, 4) + '-' + newDate.slice(5, 7);
                if (newYM !== activeMonthYear) {
                    fetchAndApplyPoCode(newDate, `urutan bulan ${formatTanggalIndo(newDate)}`);
                }
            });
        });

        let poNoDebounceTimer = null;

        function handlePoNoInputSync() {
            const parts = parsePoNoParts(poNoInput.value);
            if (!parts) return;

            const mNum = parseInt(parts.month, 10);
            if (isNaN(mNum) || mNum < 1 || mNum > 12) return;

            const typedYM = `${parts.year}-${parts.month}`;
            if (typedYM !== activeMonthYear) {
                const targetDate = `20${parts.year}-${parts.month}-01`;
                if (poTglInput.value) {
                    const currentDay = poTglInput.value.slice(8, 10);
                    const safeDate = `20${parts.year}-${parts.month}-${currentDay}`;
                    const testD = new Date(safeDate);
                    poTglInput.value = (!isNaN(testD.getTime())) ? safeDate : targetDate;
                } else {
                    poTglInput.value = targetDate;
                }

                fetchAndApplyPoCode(targetDate, `bulan ${parts.month} tahun 20${parts.year}`);
            }
        }

        poNoInput.addEventListener('input', function () {
            updatePoNoHelperUI();
            clearTimeout(poNoDebounceTimer);
            poNoDebounceTimer = setTimeout(handlePoNoInputSync, 300);

            clearTimeout(poNoCheckDebounceTimer);
            const val = this.value.trim();
            poNoCheckDebounceTimer = setTimeout(() => {
                checkPoNoDuplicate(val);
            }, 350);
        });

        ['change', 'blur'].forEach(evtName => {
            poNoInput.addEventListener(evtName, function () {
                normalizePoNoInputValue();
                updatePoNoHelperUI();
                clearTimeout(poNoDebounceTimer);
                handlePoNoInputSync();

                clearTimeout(poNoCheckDebounceTimer);
                checkPoNoDuplicate(this.value.trim());
            });
        });

        updatePoNoHelperUI();
    }

    function checkPoNoDuplicate(poNoVal) {
        const poNoInput = document.getElementById('po_no');
        if (!poNoInput) return;

        const trimmed = (poNoVal || '').trim();
        if ((!isEditMode() && currentPoMode === 'multi') || !trimmed) {
            if (poNoCheckAbortController) {
                poNoCheckAbortController.abort();
                poNoCheckAbortController = null;
            }
            isPoNoDuplicate = false;
            duplicatePoNoValue = '';
            return;
        }

        const checkUrl = getConfig().poCheckNoUrl || '';
        if (!checkUrl) return;

        if (poNoCheckAbortController) {
            poNoCheckAbortController.abort();
        }
        poNoCheckAbortController = new AbortController();
        const seq = ++poNoCheckSeq;

        const poId = getConfig().poId;
        const separator = checkUrl.includes('?') ? '&' : '?';
        const excludeParam = (isEditMode() && poId) ? `&exclude_id=${encodeURIComponent(poId)}` : '';
        const requestUrl = `${checkUrl}${separator}po_no=${encodeURIComponent(trimmed)}${excludeParam}`;

        fetch(requestUrl, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            signal: poNoCheckAbortController.signal
        })
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(data => {
                if (seq !== poNoCheckSeq) return;
                if (poNoInput.value.trim() !== trimmed) return;

                if (data && data.exists === true) {
                    isPoNoDuplicate = true;
                    duplicatePoNoValue = trimmed;
                    clearFieldError(poNoInput);
                    updatePoNoHelperUI();
                } else {
                    isPoNoDuplicate = false;
                    duplicatePoNoValue = '';
                    clearFieldError(poNoInput);
                    updatePoNoHelperUI();
                }
            })
            .catch(err => {
                if (err && err.name === 'AbortError') return;
            });
    }

    /* =========================================================================
     * VALIDATION & ERROR PRESENTATION (GLOBAL TOAST + INLINE FIELD ERROR)
     * ========================================================================= */
    function getPoFieldErrorAnchor(element) {
        if (!element) return null;
        if (element.id === 'supplier_search_input') {
            const wrapper = element.closest('#supplier_search_wrapper');
            if (wrapper) return wrapper;
        }
        if (element.classList.contains('item-barang-search')) {
            const combobox = element.closest('.barang-combobox');
            if (combobox) return combobox;
        }
        return element;
    }

    function clearFieldError(element) {
        if (!element) return;
        element.classList.remove('po-input-error');
        element.style.borderColor = '';
        element.style.boxShadow = '';

        const anchor = getPoFieldErrorAnchor(element);
        if (anchor && anchor.nextElementSibling && anchor.nextElementSibling.classList.contains('po-field-error-msg')) {
            anchor.nextElementSibling.remove();
        }
    }

    function applyPoFieldError(element, message, attachClearListeners = true) {
        if (!element) return;
        element.classList.add('po-input-error');

        const anchor = getPoFieldErrorAnchor(element);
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
                clearFieldError(element);
                element.removeEventListener('input', clearHandler);
                element.removeEventListener('change', clearHandler);
                element.removeEventListener('click', clearHandler);
            };
            element.addEventListener('input', clearHandler);
            element.addEventListener('change', clearHandler);
            element.addEventListener('click', clearHandler);
        }
    }

    function clearAllPoValidationErrors() {
        const banner = document.getElementById('poValidationBanner');
        if (banner) {
            banner.style.display = 'none';
            banner.innerHTML = '';
        }
        document.querySelectorAll('.po-input-error').forEach(el => {
            el.classList.remove('po-input-error');
            el.style.borderColor = '';
            el.style.boxShadow = '';
        });
        document.querySelectorAll('.po-field-error-msg').forEach(el => el.remove());
    }

    function showPoValidationErrorBanner(errors) {
        if (typeof window.showErpToast === 'function') {
            window.showErpToast({
                type: 'error',
                title: 'Terdapat ' + errors.length + ' data yang belum lengkap:',
                items: errors,
                duration: 7000
            });
            return;
        }

        const banner = document.getElementById('poValidationBanner');
        if (!banner) return;

        let listHtml = '';
        errors.forEach(err => {
            listHtml += `<li>${escapeHtml(err)}</li>`;
        });

        banner.innerHTML = `
            <div class="po-validation-banner-title">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink: 0;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span>Terdapat ${errors.length} data yang belum lengkap atau perlu diperiksa:</span>
            </div>
            <ul class="po-validation-banner-list">${listHtml}</ul>
        `;
        banner.style.display = 'block';
    }

    function validatePoForm() {
        clearAllPoValidationErrors();

        const errors = [];
        let firstErrorElement = null;

        function markError(element, message) {
            if (!element) {
                errors.push(message);
                return;
            }
            applyPoFieldError(element, message, true);
            errors.push(message);
            if (!firstErrorElement) {
                firstErrorElement = element;
            }
        }

        // 1. Validasi Supplier
        if (!isEditMode() && currentPoMode === 'multi') {
            document.querySelectorAll('#itemsContainer .item-row').forEach((row, idx) => {
                const supSelect = row.querySelector('.item-supplier');
                if (supSelect && !supSelect.value) {
                    markError(supSelect, `Baris #${idx + 1}: Supplier mitra wajib dipilih pada mode multi-supplier.`);
                }
            });
        } else {
            const supInput = document.getElementById('supplier_id');
            const supSearch = document.getElementById('supplier_search_input');
            if (supInput && !supInput.disabled && !supInput.value) {
                markError(supSearch || supInput, 'Supplier Mitra wajib dipilih.');
            }
        }

        // 2. Validasi Tanggal PO & Estimasi Kedatangan
        const tglInput = document.getElementById('po_tgl');
        if (!tglInput || !tglInput.value) {
            markError(tglInput, 'Tanggal PO wajib diisi.');
        }

        const etaInput = document.getElementById('tgl_estimasi_datang');
        if (etaInput && etaInput.value && tglInput && tglInput.value && etaInput.value < tglInput.value) {
            markError(etaInput, 'Tanggal estimasi kedatangan tidak boleh lebih awal dari Tanggal PO.');
        }

        // 3. Validasi Nomor PO
        const noInput = document.getElementById('po_no');
        const poNoTrimmed = noInput ? noInput.value.trim() : '';
        if (!noInput || !poNoTrimmed) {
            markError(noInput, 'Nomor PO Resmi wajib diisi.');
        }

        // 4. Validasi Approver
        const approverSelect = document.getElementById('approver_id');
        if (!approverSelect || !approverSelect.value) {
            markError(approverSelect, 'Atasan Penyetuju (Approver) wajib dipilih.');
        }

        // 5. Validasi Gudang
        const gudangSelect = document.getElementById('gudang_id');
        if (gudangSelect && !gudangSelect.disabled && !gudangSelect.value) {
            markError(gudangSelect, 'Gudang Tujuan Masuk wajib dipilih.');
        }

        // 6. Validasi Baris Barang
        const itemRows = document.querySelectorAll('#itemsContainer .item-row');
        if (itemRows.length === 0) {
            errors.push('Minimal harus ada 1 baris item barang dalam Purchase Order.');
        } else {
            itemRows.forEach((row, idx) => {
                const rowNum = idx + 1;
                const barangIdInput = row.querySelector('.item-barang-id');
                const barangSearch = row.querySelector('.item-barang-search');
                const qtyInput = row.querySelector('.item-qty');
                const hargaInput = row.querySelector('.item-harga');

                if (!barangIdInput || !barangIdInput.value) {
                    markError(barangSearch || row, `Baris #${rowNum}: Komoditas / Barang wajib dipilih.`);
                }

                const qty = parseFloat(qtyInput ? qtyInput.value : 0) || 0;
                const minAllowed = parseFloat(qtyInput ? qtyInput.getAttribute('min') : 0) || 0;

                if (!qtyInput || qty <= 0 || isNaN(qty)) {
                    markError(qtyInput, `Baris #${rowNum}: Kuantitas pesan harus lebih besar dari 0.`);
                } else if (isEditMode() && minAllowed >= 0.01 && qty < minAllowed) {
                    markError(qtyInput, `Baris #${rowNum}: Kuantitas pesan (${qty}) tidak boleh lebih kecil dari kuantitas yang sudah diterima di gudang (${minAllowed}).`);
                }

                const harga = parseFloat(hargaInput ? hargaInput.value : 0);
                if (!hargaInput || harga < 0 || isNaN(harga)) {
                    markError(hargaInput, `Baris #${rowNum}: Harga satuan tidak boleh bernilai negatif.`);
                }
            });
        }

        return {
            isValid: errors.length === 0,
            errors: errors,
            firstErrorElement: firstErrorElement
        };
    }

    function setPoSubmitButtonLoading(isLoading) {
        const btn = document.getElementById('btnSubmitPo');
        if (!btn) return;

        if (isLoading) {
            isPoFormSubmitting = true;
            btn.disabled = true;
            btn.classList.add('is-loading');
            if (!btn.dataset.originalHtml) {
                btn.dataset.originalHtml = btn.innerHTML;
            }
            btn.innerHTML = `
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" style="animation: spin 1s linear infinite; display: inline-block;">
                    <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>${isEditMode() ? 'Menyimpan Perubahan PO...' : 'Menyimpan Dokumen PO...'}</span>
            `;
        } else {
            isPoFormSubmitting = false;
            btn.disabled = false;
            btn.classList.remove('is-loading');
            if (btn.dataset.originalHtml) {
                btn.innerHTML = btn.dataset.originalHtml;
            }
        }
    }

    /* =========================================================================
     * EDIT MODE: SNAPSHOT & NO-CHANGE GUARD
     * ========================================================================= */
    function capturePoEditFormSnapshot() {
        const supId = document.getElementById('supplier_id')?.value?.trim() || '';
        const supName = document.getElementById('disp_sup_name')?.innerText?.trim().toLowerCase() || '';

        const header = {
            po_tgl: document.getElementById('po_tgl')?.value?.trim() || '',
            po_no: document.getElementById('po_no')?.value?.trim() || '',
            supplier_id: supId,
            supplier_nm: supName,
            gudang_id: document.getElementById('gudang_id')?.value?.trim() || '',
            approver_id: document.getElementById('approver_id')?.value?.trim() || '',
            term_of_payment: document.getElementById('term_of_payment')?.value?.trim() || '',
            remark_txt: document.getElementById('remark_txt')?.value?.trim() || '',
            franco_txt: document.getElementById('franco_txt')?.value?.trim() || '',
            tgl_estimasi_datang: document.getElementById('tgl_estimasi_datang')?.value?.trim() || '',
            is_harga_termasuk_pajak: Boolean(document.getElementById('is_harga_termasuk_pajak')?.checked),
            diskon_persen: parseFloat(document.getElementById('global_diskon_persen')?.value || 0) || 0,
            potongan_nominal: parseFloat(document.getElementById('global_potongan_nominal')?.value || 0) || 0,
            pajak_id: document.getElementById('global_pajak_id')?.value?.trim() || '',
            pph_id: document.getElementById('global_pph_id')?.value?.trim() || ''
        };

        const items = [];
        document.querySelectorAll('#itemsContainer .item-row').forEach(row => {
            const podtlId = row.querySelector('input[name*="[podtl_id]"]')?.value || '';
            const barangId = row.querySelector('.item-barang-id')?.value || '';
            const qty = parseFloat(row.querySelector('.item-qty')?.value || 0) || 0;
            const harga = parseFloat(row.querySelector('.item-harga')?.value || 0) || 0;
            const isTaxInc = Boolean(row.querySelector('.item-include-tax')?.checked);

            items.push({
                podtl_id: podtlId,
                barang_id: barangId,
                pesan_qty: qty,
                harga_nominal: harga,
                is_harga_termasuk_pajak: isTaxInc
            });
        });

        return { header, items };
    }

    function isPoEditFormDirty() {
        if (!initialPoEditSnapshot) return true;

        const current = capturePoEditFormSnapshot();
        const init = initialPoEditSnapshot;

        if (current.header.po_tgl !== init.header.po_tgl) return true;
        if (current.header.po_no !== init.header.po_no) return true;
        if (current.header.supplier_id !== init.header.supplier_id) {
            if (!current.header.supplier_nm || !init.header.supplier_nm || current.header.supplier_nm !== init.header.supplier_nm) {
                return true;
            }
        }
        if (current.header.gudang_id !== init.header.gudang_id) return true;
        if (current.header.approver_id !== init.header.approver_id) return true;
        if (current.header.term_of_payment !== init.header.term_of_payment) return true;
        if (current.header.remark_txt !== init.header.remark_txt) return true;
        if (current.header.franco_txt !== init.header.franco_txt) return true;
        if (current.header.tgl_estimasi_datang !== init.header.tgl_estimasi_datang) return true;
        if (current.header.is_harga_termasuk_pajak !== init.header.is_harga_termasuk_pajak) return true;
        if (Math.abs(current.header.diskon_persen - init.header.diskon_persen) > 0.0001) return true;
        if (Math.abs(current.header.potongan_nominal - init.header.potongan_nominal) > 0.01) return true;
        if (current.header.pajak_id !== init.header.pajak_id) return true;
        if (current.header.pph_id !== init.header.pph_id) return true;

        if (current.items.length !== init.items.length) return true;

        for (let i = 0; i < current.items.length; i++) {
            const c = current.items[i];
            const o = init.items[i];

            if (c.podtl_id !== o.podtl_id) return true;
            if (c.barang_id !== o.barang_id) return true;
            if (Math.abs(c.pesan_qty - o.pesan_qty) > 0.0001) return true;
            if (Math.abs(c.harga_nominal - o.harga_nominal) > 0.01) return true;
            if (c.is_harga_termasuk_pajak !== o.is_harga_termasuk_pajak) return true;
        }

        return false;
    }

    function showPoEditNoChangeNotice() {
        if (typeof window.showErpToast === 'function') {
            window.showErpToast({
                type: 'info',
                title: 'Tidak Ada Perubahan Data',
                message: 'Seluruh data dokumen Purchase Order sama dengan data awal.',
                duration: 4500
            });
            return;
        }

        const banner = document.getElementById('poValidationBanner');
        if (!banner) return;
        banner.className = 'po-validation-banner po-no-change-banner';
        banner.style.display = 'block';
        banner.innerHTML = `
            <div style="font-size: 0.85rem; color: #1e293b; font-weight: 700;">Tidak Ada Perubahan Data</div>
            <div style="font-size: 0.8rem; color: #475569;">Seluruh data dokumen Purchase Order sama dengan data awal.</div>
        `;
    }

    /* =========================================================================
     * PREVIOUS / FUTURE MONTH & MANUAL SEQUENCE MODAL
     * ========================================================================= */
    function openPreviousMonthModal(options) {
        const modal = document.getElementById('modalConfirmPreviousMonth');
        if (!modal) return;

        const elPoNo = document.getElementById('mcpmPoNo');
        const elPoTgl = document.getElementById('mcpmPoTgl');
        const elTitle = document.getElementById('mcpmTitle');
        const elSubtitle = document.getElementById('mcpmSubtitle');
        const elContent = document.getElementById('mcpmAlertContent');
        const elQuestion = document.getElementById('mcpmQuestion');

        if (elPoNo) elPoNo.textContent = options.poNo || '-';
        if (elPoTgl) elPoTgl.textContent = formatTanggalIndo(options.poTgl);
        if (elTitle) elTitle.textContent = options.title || 'Peringatan Dokumen Pengadaan';
        if (elSubtitle) elSubtitle.textContent = options.subtitle || 'Perhatian khusus penomoran dokumen & periode pembukuan';
        if (elContent) elContent.innerHTML = options.contentHtml || '';
        if (elQuestion) elQuestion.textContent = options.question || 'Apakah Anda yakin ingin melanjutkan penyimpanan?';

        const btnUseSuggested = document.getElementById('btnUseSuggestedPoNo');
        const btnUseSuggestedLabel = document.getElementById('btnUseSuggestedPoNoLabel');
        currentModalHasDateWarning = Boolean(options.hasDateWarning);
        if (btnUseSuggested) {
            if (options.suggestedPoNo) {
                btnUseSuggested.dataset.suggestedPoNo = options.suggestedPoNo;
                if (btnUseSuggestedLabel) {
                    btnUseSuggestedLabel.textContent = `Pakai ${options.suggestedPoNo} & Simpan`;
                }
                btnUseSuggested.style.display = 'inline-flex';
            } else {
                btnUseSuggested.dataset.suggestedPoNo = '';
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
        setPoSubmitButtonLoading(false);
    }

    function initPoFormSubmit() {
        const formPo = document.getElementById('formPo');
        if (!formPo) return;

        let previousMonthConfirmed = false;

        formPo.addEventListener('submit', function (e) {
            if (isPoFormSubmitting) {
                e.preventDefault();
                return false;
            }

            normalizePoNoInputValue();
            updatePoNoHelperUI();

            const validation = validatePoForm();
            if (!validation.isValid) {
                e.preventDefault();
                showPoValidationErrorBanner(validation.errors);
                if (validation.firstErrorElement) {
                    validation.firstErrorElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    try { validation.firstErrorElement.focus(); } catch (err) {}
                }
                return false;
            }

            if (isEditMode() && !isPoEditFormDirty()) {
                e.preventDefault();
                showPoEditNoChangeNotice();
                return false;
            }

            if (previousMonthConfirmed) {
                setPoSubmitButtonLoading(true);
                if (!isEditMode()) clearPoCreateDraft();
                return true;
            }

            const poTglInput = document.getElementById('po_tgl');
            const poNoInput = document.getElementById('po_no');
            const poTglVal = poTglInput ? poTglInput.value : '';
            const poNoVal = poNoInput ? poNoInput.value.trim() : '';
            const currentServerYM = getConfig().currentServerYearMonth || (new Date().toISOString().slice(0, 7));

            const checkDate = poTglVal || getConfig().originalPoTgl || '';
            const docYM = checkDate ? checkDate.slice(0, 7) : '';
            const isPreviousMonth = Boolean(docYM && docYM < currentServerYM);
            const isFutureMonth = Boolean(docYM && docYM > currentServerYM);

            const currentParts = parsePoNoParts(poNoVal);
            const baselineNo = lastSystemSuggestedPoNo || getConfig().originalPoNo || '';
            const suggestedParts = parsePoNoParts(baselineNo);
            const isManualSequence = Boolean(currentParts && suggestedParts && (currentParts.seq !== suggestedParts.seq));

            if (isPreviousMonth || isFutureMonth || isManualSequence) {
                e.preventDefault();

                let title = '';
                let subtitle = '';
                const alerts = [];

                if (isPreviousMonth && isManualSequence) {
                    title = 'Peringatan: Periode Sebelumnya & Nomor Urut Manual';
                    subtitle = 'Dua penyesuaian khusus terdeteksi pada dokumen pengadaan ini';
                } else if (isFutureMonth && isManualSequence) {
                    title = 'Peringatan: Periode Bulan Mendatang & Nomor Urut Manual';
                    subtitle = 'Dua penyesuaian khusus terdeteksi pada dokumen pengadaan ini';
                } else if (isPreviousMonth) {
                    title = isEditMode() ? 'Konfirmasi Perubahan Dokumen Periode Sebelumnya' : 'Konfirmasi Penambahan Dokumen Periode Sebelumnya';
                    subtitle = 'Dokumen ditujukan untuk periode bulan yang telah lewat';
                } else if (isFutureMonth) {
                    title = 'Konfirmasi Dokumen Periode Bulan Mendatang';
                    subtitle = 'Tanggal PO ditujukan untuk periode bulan yang akan datang';
                } else {
                    title = 'Peringatan: Nomor Urut PO Telah Diubah Manual';
                    subtitle = 'Nomor urut berbeda dari rekomendasi otomatis sistem';
                }

                const activePeriodLabel = formatTanggalIndo(`${currentServerYM}-01`).replace(/^\d+\s+/, '');

                if (isPreviousMonth) {
                    const idx = alerts.length + 1;
                    alerts.push(
                        `<div class="mcpm-alert-item">` +
                        `<strong>${idx}. Periode Bulan Sebelumnya:</strong> Dokumen ini tercatat pada tanggal <strong>${escapeHtml(formatTanggalIndo(checkDate))}</strong>, sedangkan periode aktif saat ini adalah <strong>${escapeHtml(activePeriodLabel)}</strong>. Perubahan/penambahan data PO pada periode lalu dapat berdampak pada laporan penutupan buku (closing) dan rekonsiliasi pengadaan gudang.` +
                        `</div>`
                    );
                }

                if (isFutureMonth) {
                    const idx = alerts.length + 1;
                    alerts.push(
                        `<div class="mcpm-alert-item">` +
                        `<strong>${idx}. Periode Bulan Mendatang:</strong> Dokumen ini tercatat pada tanggal <strong>${escapeHtml(formatTanggalIndo(checkDate))}</strong>, sedangkan periode aktif berjalan saat ini adalah <strong>${escapeHtml(activePeriodLabel)}</strong>. Pastikan pencatatan PO untuk periode bulan yang akan datang sudah sesuai dengan jadwal pengadaan.` +
                        `</div>`
                    );
                }

                if (isManualSequence) {
                    const prefix = alerts.length > 0 ? `${alerts.length + 1}. ` : '';
                    alerts.push(
                        `<div class="mcpm-alert-item">` +
                        `<strong>${prefix}Nomor Urut Manual:</strong> Anda memasukkan nomor urut <strong>${escapeHtml(currentParts.seq)}</strong> (dokumen: <code class="mcpm-code">${escapeHtml(poNoVal)}</code>), sedangkan nomor urut otomatis yang disarankan sistem untuk periode ini adalah <strong>${escapeHtml(suggestedParts.seq)}</strong> (dokumen: <code class="mcpm-code">${escapeHtml(baselineNo)}</code>). Mengubah nomor urut manual dapat menimbulkan nomor loncat atau potensi duplikasi arsip di masa mendatang.` +
                        `</div>`
                    );
                }

                openPreviousMonthModal({
                    poNo: poNoVal,
                    poTgl: checkDate,
                    title: title,
                    subtitle: subtitle,
                    contentHtml: alerts.join(''),
                    question: 'Apakah Anda yakin data ini sudah benar dan tetap ingin menyimpan dokumen PO ini?',
                    hasDateWarning: Boolean(isPreviousMonth || isFutureMonth),
                    suggestedPoNo: (isManualSequence && baselineNo) ? baselineNo : ''
                });
                return false;
            }

            setPoSubmitButtonLoading(true);
            if (!isEditMode()) clearPoCreateDraft();
        });

        const btnUseSuggested = document.getElementById('btnUseSuggestedPoNo');
        if (btnUseSuggested) {
            btnUseSuggested.addEventListener('click', function () {
                const poNoInput = document.getElementById('po_no');
                const targetPoNo = lastSystemSuggestedPoNo || getConfig().originalPoNo || btnUseSuggested.dataset.suggestedPoNo || '';
                if (!poNoInput || !targetPoNo) return;

                poNoInput.value = targetPoNo;
                isPoNoDuplicate = false;
                duplicatePoNoValue = '';
                clearFieldError(poNoInput);
                updatePoNoHelperUI();
                closePreviousMonthModal();

                if (!currentModalHasDateWarning) {
                    previousMonthConfirmed = true;
                    setPoSubmitButtonLoading(true);
                    if (!isEditMode()) clearPoCreateDraft();
                    formPo.submit();
                } else {
                    previousMonthConfirmed = false;
                    if (typeof formPo.requestSubmit === 'function') {
                        formPo.requestSubmit();
                    } else {
                        formPo.submit();
                    }
                }
            });
        }

        const btnConfirm = document.getElementById('btnConfirmSubmitPreviousMonth');
        if (btnConfirm) {
            btnConfirm.addEventListener('click', function () {
                previousMonthConfirmed = true;
                if (!isEditMode()) clearPoCreateDraft();
                closePreviousMonthModal();
                setPoSubmitButtonLoading(true);
                formPo.submit();
            });
        }
    }

    /* =========================================================================
     * CREATE MODE: SAFETY STOCK MODAL
     * ========================================================================= */
    function updateSafetySegmentCounts() {
        const data = getSafetyStockData();
        const elAll = document.getElementById('countTabAll');
        const elBb = document.getElementById('countTabBb');
        const elBumbu = document.getElementById('countTabBumbu');
        const elPack = document.getElementById('countTabPack');

        if (elAll) elAll.innerText = data.length;
        if (elBb) elBb.innerText = data.filter(i => i.category === 'BB').length;
        if (elBumbu) elBumbu.innerText = data.filter(i => i.category === 'BUMBU').length;
        if (elPack) elPack.innerText = data.filter(i => i.category === 'PACK').length;

        const badge = document.getElementById('modal_safety_count_badge');
        if (badge) badge.innerText = `${data.length} Item`;
    }

    function openSafetyStockModal() {
        const modal = document.getElementById('modalSafetyStock');
        if (!modal) return;

        if (typeof openModal === 'function') {
            openModal('modalSafetyStock');
        } else {
            modal.classList.add('show');
        }

        const searchInput = document.getElementById('modal_safety_search');
        if (searchInput) {
            searchInput.value = '';
            setTimeout(() => searchInput.focus(), 150);
        }

        activeSafetyModalTab = 'ALL';
        document.querySelectorAll('.mac-segment-btn').forEach(t => t.classList.remove('active'));
        const defaultTab = document.querySelector('.mac-segment-btn[data-tab="ALL"]');
        if (defaultTab) defaultTab.classList.add('active');

        updateSafetySegmentCounts();
        renderSafetyStockModalTable();
    }

    function closeSafetyStockModal() {
        if (typeof closeModal === 'function') {
            closeModal('modalSafetyStock');
        } else {
            const modal = document.getElementById('modalSafetyStock');
            if (modal) modal.classList.remove('show');
        }
    }

    function toggleSafetyModalMaximize() {
        const dialog = document.querySelector('.mac-window-dialog');
        if (!dialog) return;
        if (dialog.classList.contains('is-maximized')) {
            dialog.style.maxWidth = '';
            dialog.style.width = '';
            dialog.style.maxHeight = '';
            dialog.classList.remove('is-maximized');
        } else {
            dialog.style.maxWidth = '98vw';
            dialog.style.width = '98vw';
            dialog.style.maxHeight = '96vh';
            dialog.classList.add('is-maximized');
        }
    }

    function filterSafetyStockModalTab(tab, btn) {
        activeSafetyModalTab = tab;
        document.querySelectorAll('.mac-segment-btn').forEach(b => b.classList.remove('active'));
        if (btn) btn.classList.add('active');
        renderSafetyStockModalTable();
    }

    function renderSafetyStockModalTable() {
        const tbody = document.getElementById('safety_modal_tbody');
        const searchInput = document.getElementById('modal_safety_search');
        const countText = document.getElementById('modal_safety_count_text');
        if (!tbody) return;

        const data = getSafetyStockData();
        const query = searchInput ? searchInput.value.trim().toLowerCase() : '';

        const filtered = data.filter(item => {
            const matchesTab = (activeSafetyModalTab === 'ALL' || item.category === activeSafetyModalTab);
            if (!matchesTab) return false;
            if (!query) return true;
            return (item.name && item.name.toLowerCase().includes(query)) ||
                (item.code && item.code.toLowerCase().includes(query));
        });

        if (countText) {
            countText.innerText = `${filtered.length} dari ${data.length} komoditas`;
        }

        if (filtered.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="8" style="text-align: center; padding: 3rem 1rem; color: #94a3b8;">
                        <div style="font-weight: 700; color: #334155; font-size: 0.9rem;">Tidak ada komoditas stok kritis yang cocok.</div>
                        <div style="font-size: 0.8rem; color: #94a3b8; margin-top: 0.35rem;">Coba periksa kata kunci pencarian atau tab filter di atas.</div>
                    </td>
                </tr>
            `;
            return;
        }

        const currentPoItemIds = new Set();
        document.querySelectorAll('#itemsContainer .item-row').forEach(row => {
            const val = row.querySelector('.item-barang-id')?.value;
            if (val) currentPoItemIds.add(String(val));
        });

        let html = '';
        filtered.forEach((item, idx) => {
            const isAlreadyAdded = currentPoItemIds.has(String(item.id));
            const badgeCategory = item.category === 'BB'
                ? '<span class="badge" style="background:#eff6ff; color:#1d4ed8; font-size:0.675rem; border:1px solid #bfdbfe; font-weight:700; padding:2px 8px; border-radius:12px;">Bahan Baku</span>'
                : (item.category === 'BUMBU'
                    ? '<span class="badge" style="background:#fefce8; color:#a16207; font-size:0.675rem; border:1px solid #fef08a; font-weight:700; padding:2px 8px; border-radius:12px;">Bumbu &amp; Penolong</span>'
                    : '<span class="badge" style="background:#f1f5f9; color:#475569; font-size:0.675rem; border:1px solid #cbd5e1; font-weight:700; padding:2px 8px; border-radius:12px;">Kemasan &amp; Karton</span>');

            const btnClass = isAlreadyAdded ? 'mac-btn-row-add added' : 'mac-btn-row-add';
            const btnLabel = isAlreadyAdded ? 'Ditambahkan (+)' : '+ Masukkan';

            html += `
                <tr style="border-bottom: 1px solid #f1f5f9;">
                    <td style="text-align: center; color: #64748b; font-weight: 600; font-size: 0.775rem;">${idx + 1}</td>
                    <td>
                        <div style="font-weight: 700; color: #0f172a; font-size: 0.825rem;">${escapeHtml(item.name)}</div>
                        <div style="font-size: 0.7rem; font-family: monospace; color: #0284c7; font-weight: 600; margin-top: 1px;">${escapeHtml(item.code || '-')}</div>
                    </td>
                    <td style="vertical-align: middle;">${badgeCategory}</td>
                    <td style="text-align: right; font-family: monospace; font-size: 0.8rem; color: #ef4444; font-weight: 700;">
                        ${item.currentStock.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} <span style="font-size: 0.7rem; color: #dc2626;">${escapeHtml(item.satuanCd)}</span>
                    </td>
                    <td style="text-align: right; font-family: monospace; font-size: 0.8rem; color: #64748b;">
                        ${item.minStock.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} <span style="font-size: 0.7rem; color: #94a3b8;">${escapeHtml(item.satuanCd)}</span>
                    </td>
                    <td style="text-align: right; font-family: monospace; font-size: 0.85rem; color: #b45309; font-weight: 800; background: #fffdf5;">
                        +${item.deficitQty.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} <span style="font-size: 0.7rem; color: #b45309;">${escapeHtml(item.satuanCd)}</span>
                    </td>
                    <td style="text-align: right; font-family: monospace; font-size: 0.8rem; color: #1e293b; font-weight: 600;">
                        ${formatRupiah(item.defaultPrice)}
                    </td>
                    <td style="text-align: center;">
                        <button type="button" id="btnSafetyAdd_${item.id}" class="${btnClass}" onclick="handleSafetyItemInsert(${item.id})">
                            ${btnLabel}
                        </button>
                    </td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
    }

    function showSafetyToast(message) {
        if (typeof window.showErpToast === 'function') {
            window.showErpToast({
                type: 'success',
                title: 'Item Ditambahkan',
                message: message,
                duration: 3200
            });
        }
    }

    function addBelowMinimumItem(barangId, barangNm, satuanNm, defaultHarga, deficitQty) {
        const rows = document.querySelectorAll('#itemsContainer .item-row');
        let targetRow = null;

        for (const r of rows) {
            const idInput = r.querySelector('.item-barang-id');
            if (idInput && String(idInput.value) === String(barangId)) {
                const qtyInput = r.querySelector('.item-qty');
                if (qtyInput) {
                    const currentVal = parseFloat(qtyInput.value) || 0;
                    qtyInput.value = currentVal + parseFloat(deficitQty || 1);
                    calculateGrandTotal();
                    savePoCreateDraft();
                    qtyInput.focus();
                    return true;
                }
            }
        }

        if (rows.length === 1 && !rows[0].querySelector('.item-barang-id')?.value) {
            targetRow = rows[0];
        } else {
            targetRow = addRow(false);
        }

        if (!targetRow) return false;

        const barang = findBarangById(barangId) || {
            id: barangId,
            code: '',
            name: barangNm,
            satuan: satuanNm,
            satuanCd: satuanNm,
            harga: defaultHarga,
            category: 'ALL'
        };

        selectBarangForRow(targetRow, barang, { preservePrice: true });

        const qtyInput = targetRow.querySelector('.item-qty');
        if (qtyInput) qtyInput.value = parseFloat(deficitQty) > 0 ? parseFloat(deficitQty) : 1;

        const hargaInput = targetRow.querySelector('.item-harga');
        if (hargaInput) hargaInput.value = parseFloat(defaultHarga) || 0;

        const supHiddenSelect = document.getElementById('supplier_id');
        if (currentPoMode === 'multi' && supHiddenSelect && supHiddenSelect.value) {
            const rowSup = targetRow.querySelector('.item-supplier');
            if (rowSup && !rowSup.value) rowSup.value = supHiddenSelect.value;
        }

        calculateGrandTotal();
        savePoCreateDraft();
        return true;
    }

    function handleSafetyItemInsert(barangId) {
        const data = getSafetyStockData();
        const item = data.find(i => Number(i.id) === Number(barangId));
        if (!item) return;

        const success = addBelowMinimumItem(item.id, item.name, item.satuanCd || item.satuan, item.defaultPrice, item.deficitQty);
        if (success) {
            const btn = document.getElementById(`btnSafetyAdd_${item.id}`);
            if (btn) {
                btn.innerHTML = 'Ditambahkan (+)';
                btn.className = 'mac-btn-row-add added';
            }
            showSafetyToast(`"${item.name}" (+${item.deficitQty} ${item.satuanCd}) berhasil dimasukkan ke tabel PO.`);
        }
    }

    function insertAllFilteredSafetyItems() {
        const data = getSafetyStockData();
        const searchInput = document.getElementById('modal_safety_search');
        const query = searchInput ? searchInput.value.trim().toLowerCase() : '';

        const filtered = data.filter(item => {
            const matchesTab = (activeSafetyModalTab === 'ALL' || item.category === activeSafetyModalTab);
            if (!matchesTab) return false;
            if (!query) return true;
            return (item.name && item.name.toLowerCase().includes(query)) ||
                (item.code && item.code.toLowerCase().includes(query));
        });

        if (filtered.length === 0) return;

        let addedCount = 0;
        filtered.forEach(item => {
            const res = addBelowMinimumItem(item.id, item.name, item.satuanCd || item.satuan, item.defaultPrice, item.deficitQty);
            if (res) addedCount++;
        });

        closeSafetyStockModal();
        showSafetyToast(`${addedCount} komoditas stok kritis berhasil dimasukkan ke tabel PO.`);
    }

    /* =========================================================================
     * CREATE MODE: DRAFT AUTO-SAVE & CLEAR ALL ROWS
     * ========================================================================= */
    function showDraftRestoreBanner(timestamp) {
        const banner = document.getElementById('poDraftRestoreBanner');
        const textEl = document.getElementById('poDraftRestoreText');
        if (!banner || !textEl) return;

        let timeText = '';
        if (timestamp) {
            const d = new Date(timestamp);
            const hours = String(d.getHours()).padStart(2, '0');
            const mins = String(d.getMinutes()).padStart(2, '0');
            const diffMins = Math.max(1, Math.round((Date.now() - timestamp) / 60000));
            timeText = ` (tersimpan pukul ${hours}:${mins} WIB - sekitar ${diffMins} menit lalu)`;
        }

        textEl.textContent = `Draf formulir Purchase Order dipulihkan otomatis${timeText}. Draf otomatis kedaluwarsa jika tidak ada aktivitas selama 2 jam.`;
        banner.style.display = 'flex';
    }

    function dismissPoDraftBanner() {
        const banner = document.getElementById('poDraftRestoreBanner');
        if (banner) banner.style.display = 'none';
    }

    function clearPoCreateDraft() {
        try {
            localStorage.removeItem(DRAFT_STORAGE_KEY);
            const banner = document.getElementById('poDraftRestoreBanner');
            if (banner) banner.style.display = 'none';
        } catch (e) {}
    }

    function discardPoCreateDraft() {
        clearPoCreateDraft();
        window.location.reload();
    }

    function savePoCreateDraft() {
        if (isEditMode() || isRestoringPoDraft) return;

        clearTimeout(draftSaveDebounceTimer);
        draftSaveDebounceTimer = setTimeout(() => {
            try {
                const formPo = document.getElementById('formPo');
                if (!formPo) return;

                const supplierId = document.getElementById('supplier_id')?.value || '';
                const poTgl = document.getElementById('po_tgl')?.value || '';
                const poNo = document.getElementById('po_no')?.value || '';
                const gudangId = document.getElementById('gudang_id')?.value || '';
                const approverId = document.getElementById('approver_id')?.value || '';
                const tglEta = document.getElementById('tgl_estimasi_datang')?.value || '';
                const top = document.getElementById('term_of_payment')?.value || '';
                const catatan = document.getElementById('catatan_txt')?.value || '';
                const remark = document.getElementById('remark_txt')?.value || '';
                const isInc = document.getElementById('is_harga_termasuk_pajak')?.checked ?? false;
                const globalDiskon = document.getElementById('global_diskon_persen')?.value || '';
                const globalPotongan = document.getElementById('global_potongan_nominal')?.value || '';
                const globalPajak = document.getElementById('global_pajak_id')?.value || '';
                const globalPph = document.getElementById('global_pph_id')?.value || '';

                const items = [];
                document.querySelectorAll('#itemsContainer .item-row').forEach(r => {
                    const bId = r.querySelector('.item-barang-id')?.value || '';
                    const sId = r.querySelector('.item-supplier')?.value || '';
                    const qty = r.querySelector('.item-qty')?.value || '';
                    const harga = r.querySelector('.item-harga')?.value || '';
                    const inc = r.querySelector('.item-include-tax')?.checked ?? false;

                    if (bId || (qty && qty !== '1') || (harga && harga !== '0')) {
                        items.push({
                            barang_id: bId,
                            supplier_id: sId,
                            qty: qty,
                            harga: harga,
                            include_tax: inc
                        });
                    }
                });

                if (!supplierId && !catatan && !remark && !approverId && !tglEta && items.length === 0) {
                    return;
                }

                const payload = {
                    timestamp: Date.now(),
                    header: {
                        po_mode: currentPoMode,
                        supplier_id: supplierId,
                        po_tgl: poTgl,
                        po_no: poNo,
                        gudang_id: gudangId,
                        approver_id: approverId,
                        tgl_estimasi_datang: tglEta,
                        term_of_payment: top,
                        catatan_txt: catatan,
                        remark_txt: remark,
                        is_harga_termasuk_pajak: isInc,
                        global_diskon_persen: globalDiskon,
                        global_potongan_nominal: globalPotongan,
                        global_pajak_id: globalPajak,
                        global_pph_id: globalPph
                    },
                    items: items
                };

                localStorage.setItem(DRAFT_STORAGE_KEY, JSON.stringify(payload));
            } catch (e) {}
        }, 400);
    }

    function restorePoCreateDraft() {
        if (isEditMode()) return false;
        try {
            const raw = localStorage.getItem(DRAFT_STORAGE_KEY);
            if (!raw) return false;

            const draft = JSON.parse(raw);
            if (!draft || !draft.header || !draft.timestamp) {
                localStorage.removeItem(DRAFT_STORAGE_KEY);
                return false;
            }

            if (Date.now() - draft.timestamp > DRAFT_MAX_AGE_MS) {
                localStorage.removeItem(DRAFT_STORAGE_KEY);
                return false;
            }

            if (getConfig().activeSupplierId || getConfig().oldHasMultiSupplier) {
                return false;
            }

            isRestoringPoDraft = true;
            const h = draft.header;

            setPoMode(h.po_mode === 'multi' ? 'multi' : 'single');

            if (h.supplier_id) selectSupplier(h.supplier_id);
            if (h.po_tgl) {
                const el = document.getElementById('po_tgl');
                if (el) el.value = h.po_tgl;
            }
            if (h.gudang_id) {
                const el = document.getElementById('gudang_id');
                if (el && !el.disabled) el.value = h.gudang_id;
            }
            if (h.approver_id) {
                const el = document.getElementById('approver_id');
                if (el) el.value = h.approver_id;
            }
            if (h.tgl_estimasi_datang) {
                const el = document.getElementById('tgl_estimasi_datang');
                if (el) el.value = h.tgl_estimasi_datang;
            }
            if (h.term_of_payment) {
                const el = document.getElementById('term_of_payment');
                if (el) {
                    el.value = h.term_of_payment;
                    el.dataset.autoFilled = 'false';
                }
            }
            if (h.catatan_txt) {
                const el = document.getElementById('catatan_txt');
                if (el) el.value = h.catatan_txt;
            }
            if (h.remark_txt) {
                const el = document.getElementById('remark_txt');
                if (el) el.value = h.remark_txt;
            }
            if (h.is_harga_termasuk_pajak !== undefined) {
                const el = document.getElementById('is_harga_termasuk_pajak');
                if (el) {
                    el.checked = Boolean(h.is_harga_termasuk_pajak);
                    onHeaderTaxInclusiveToggle(el);
                }
            }
            if (h.global_diskon_persen) {
                const el = document.getElementById('global_diskon_persen');
                if (el) el.value = h.global_diskon_persen;
            }
            if (h.global_potongan_nominal) {
                const el = document.getElementById('global_potongan_nominal');
                if (el) el.value = h.global_potongan_nominal;
            }
            if (h.global_pajak_id) {
                const el = document.getElementById('global_pajak_id');
                if (el) {
                    el.value = h.global_pajak_id;
                    syncHeaderTaxLabel();
                }
            }
            if (h.global_pph_id) {
                const el = document.getElementById('global_pph_id');
                if (el) {
                    el.value = h.global_pph_id;
                }
            }

            if (draft.items && draft.items.length > 0) {
                const container = document.getElementById('itemsContainer');
                if (container) {
                    container.innerHTML = '';
                    rowIndex = 0;

                    draft.items.forEach(it => {
                        const tr = addRow(false);
                        if (!tr) return;

                        if (it.barang_id) {
                            const barang = findBarangById(it.barang_id);
                            if (barang) {
                                selectBarangForRow(tr, barang, { preservePrice: true });
                            }
                        }
                        if (it.supplier_id) {
                            const sSelect = tr.querySelector('.item-supplier');
                            if (sSelect) sSelect.value = it.supplier_id;
                        }
                        if (it.qty !== undefined && it.qty !== '') {
                            const qtyInp = tr.querySelector('.item-qty');
                            if (qtyInp) qtyInp.value = it.qty;
                        }
                        if (it.harga !== undefined && it.harga !== '') {
                            const hrgInp = tr.querySelector('.item-harga');
                            if (hrgInp) hrgInp.value = it.harga;
                        }
                        if (it.include_tax !== undefined) {
                            const incInp = tr.querySelector('.item-include-tax');
                            if (incInp) incInp.checked = Boolean(it.include_tax);
                        }
                    });

                    updateRowNumbers();
                    calculateGrandTotal();
                }
            }

            showDraftRestoreBanner(draft.timestamp);
            return true;
        } catch (e) {
            return false;
        } finally {
            isRestoringPoDraft = false;
        }
    }

    function initPoDraftAutoSave() {
        if (isEditMode()) return;
        const formPo = document.getElementById('formPo');
        if (!formPo) return;

        restorePoCreateDraft();
        formPo.addEventListener('input', savePoCreateDraft);
        formPo.addEventListener('change', savePoCreateDraft);
        formPo.addEventListener('submit', clearPoCreateDraft);
    }

    function openConfirmClearRowsModal() {
        const m = document.getElementById('modalConfirmClearRows');
        if (m) {
            m.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
    }

    function closeConfirmClearRowsModal() {
        const m = document.getElementById('modalConfirmClearRows');
        if (m) {
            m.style.display = 'none';
            document.body.style.overflow = '';
        }
    }

    function executeClearAllRows() {
        if (isEditMode()) return;
        const container = document.getElementById('itemsContainer');
        if (container) {
            closeBarangCombobox();
            container.innerHTML = '';
            rowIndex = 0;
            addRow(true);
            updateRowNumbers();
            calculateGrandTotal();
            savePoCreateDraft();
        }
        closeConfirmClearRowsModal();
    }

    /* =========================================================================
     * INITIALIZATION & GLOBAL EXPORTS
     * ========================================================================= */
    document.addEventListener('DOMContentLoaded', function () {
        const cfg = getConfig();
        rowIndex = Number(cfg.initialRowIndex || document.querySelectorAll('#itemsContainer .item-row').length || 1);

        initSupplierSearchEvents();

        if (cfg.activeSupplierId) {
            selectSupplier(cfg.activeSupplierId);
        }
        if (cfg.oldHasMultiSupplier) {
            setPoMode('multi');
        }

        document.querySelectorAll('#itemsContainer .item-row').forEach(r => {
            initBarangCombobox(r);
            attachExcelKeyboardEvents(r);
        });

        window.addEventListener('scroll', repositionBarangCombobox, true);
        window.addEventListener('resize', repositionBarangCombobox);
        document.addEventListener('click', function (e) {
            if (!e.target.closest('.barang-combobox') && !e.target.closest('#barangComboboxDropdown')) {
                closeBarangCombobox();
            }
        });

        syncHeaderTaxLabel();
        const headerIncCheck = document.getElementById('is_harga_termasuk_pajak');
        if (headerIncCheck && headerIncCheck.checked) {
            onHeaderTaxInclusiveToggle(headerIncCheck);
        }

        updateRowNumbers();
        calculateGrandTotal();
        initPoDateNumberSync();
        initPoFormSubmit();

        if (isEditMode()) {
            setTimeout(() => {
                initialPoEditSnapshot = capturePoEditFormSnapshot();
            }, 150);
        } else {
            initPoDraftAutoSave();
        }
    });

    window.openSupplierModal = openSupplierModal;
    window.closeSupplierModal = closeSupplierModal;
    window.filterSupplierModalTab = filterSupplierModalTab;
    window.renderSupplierModalTable = renderSupplierModalTable;
    window.changeSupplierModalPage = changeSupplierModalPage;
    window.selectSupplier = selectSupplier;
    window.clearSelectedSupplier = clearSelectedSupplier;
    window.filterBarangCategory = filterBarangCategory;
    window.setPoMode = setPoMode;
    window.addRow = addRow;
    window.removeRow = removeRow;
    window.calculateSubtotal = calculateSubtotal;
    window.calculateGrandTotal = calculateGrandTotal;
    window.onHeaderTaxInclusiveToggle = onHeaderTaxInclusiveToggle;
    window.onRowTaxInclusiveChange = onRowTaxInclusiveChange;
    window.syncHeaderTaxLabel = syncHeaderTaxLabel;
    window.onHeaderPajakChange = onHeaderPajakChange;
    window.closePreviousMonthModal = closePreviousMonthModal;
    window.resetPoNoToSuggested = resetPoNoToSuggested;
    window.openSafetyStockModal = openSafetyStockModal;
    window.closeSafetyStockModal = closeSafetyStockModal;
    window.toggleSafetyModalMaximize = toggleSafetyModalMaximize;
    window.filterSafetyStockModalTab = filterSafetyStockModalTab;
    window.renderSafetyStockModalTable = renderSafetyStockModalTable;
    window.handleSafetyItemInsert = handleSafetyItemInsert;
    window.insertAllFilteredSafetyItems = insertAllFilteredSafetyItems;
    window.addBelowMinimumItem = addBelowMinimumItem;
    window.dismissPoDraftBanner = dismissPoDraftBanner;
    window.clearPoCreateDraft = clearPoCreateDraft;
    window.discardPoCreateDraft = discardPoCreateDraft;
    window.savePoCreateDraft = savePoCreateDraft;
    window.openConfirmClearRowsModal = openConfirmClearRowsModal;
    window.closeConfirmClearRowsModal = closeConfirmClearRowsModal;
    window.executeClearAllRows = executeClearAllRows;
})();
