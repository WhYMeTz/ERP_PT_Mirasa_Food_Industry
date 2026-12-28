/**
 * JavaScript Logika Form Catat Tagihan Hutang (Create AP) - ERP PT Mirasa
 */

let unbilledGrnData = [];
let selectedGrnIds = new Set();
let preselectedTerimaIds = [];
let preselectedReturIds = new Set();
let hasAppliedPreselectedGrn = false;
let hasSkippedInitialTopApplyInEdit = false;
let isGrnPanelCollapsed = false;
let currentSupplierTab = 'siap_tagih'; // 'siap_tagih' | 'semua'
let currentDateFilter = 'all'; // 'all' | 'today' | '7days' | 'month'
let currentSupplierTopHari = 14;
let lastMixedGrnWarningKey = '';
let isSubmittingHutangForm = false;
let currentSupplierDpBalance = 0;
let isRestoringHutangDraft = false;
let hutangDraftDebounceTimer = null;
const HUTANG_GRN_DRAFT_KEY = 'erp_hutang_grn_draft';

function parseDecimal(val) {
    if (typeof val === 'number') return val;
    if (!val) return 0;
    val = String(val).replace(',', '.').trim();
    const parsed = parseFloat(val);
    return isNaN(parsed) ? 0 : parsed;
}

document.addEventListener('DOMContentLoaded', function () {
    if (window.appConfig && typeof window.appConfig.initialTopHari !== 'undefined') {
        currentSupplierTopHari = parseInt(window.appConfig.initialTopHari, 10);
    }

    if (window.appConfig && Array.isArray(window.appConfig.preselectedTerimaIds)) {
        preselectedTerimaIds = window.appConfig.preselectedTerimaIds
            .map(id => parseInt(id, 10))
            .filter(id => !isNaN(id) && id > 0);
    }

    if (window.appConfig && Array.isArray(window.appConfig.preselectedReturIds)) {
        preselectedReturIds = new Set(
            window.appConfig.preselectedReturIds
                .map(id => parseInt(id, 10))
                .filter(id => !isNaN(id) && id > 0)
        );
    }

    if (window.appConfig && window.appConfig.isEditMode) {
        const diskonElInit = document.getElementById('global_diskon_persen');
        if (diskonElInit) diskonElInit.dataset.manualEdited = 'true';
        const potElInit = document.getElementById('global_potongan_nominal');
        if (potElInit) potElInit.dataset.manualEdited = 'true';
        const pajakElInit = document.getElementById('global_pajak_id');
        if (pajakElInit) pajakElInit.dataset.manualEdited = 'true';
        const tonaseElInit = document.getElementById('tonaseKgInput');
        if (tonaseElInit && parseFloat(tonaseElInit.value || 0) > 0) {
            tonaseElInit.dataset.manualEdited = 'true';
        }
    }

    if (window.appConfig && typeof window.appConfig.initialDpBalance !== 'undefined') {
        currentSupplierDpBalance = parseFloat(window.appConfig.initialDpBalance) || 0;
        updateSupplierDpUi();
    }

    syncHeaderTaxLabel();

    if (window.appConfig && !window.appConfig.isEditMode && !window.appConfig.hasOldServerInput) {
        restoreHutangDraft();
    }

    const selectedSupplierId = document.getElementById('selectedSupplierIdInput')?.value;
    if (selectedSupplierId) {
        loadUnbilledGrn(selectedSupplierId);
    }

    const formCreateHutang = document.getElementById('formCreateHutang');
    if (formCreateHutang) {
        formCreateHutang.addEventListener('submit', function (e) {
            if (isSubmittingHutangForm) {
                e.preventDefault();
                return false;
            }

            if (!validateHutangForm()) {
                e.preventDefault();
                return false;
            }

            clearHutangDraft();
            isSubmittingHutangForm = true;
            const submitBtn = formCreateHutang.querySelector('.ws-btn-submit');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = (window.appConfig && window.appConfig.isEditMode)
                    ? 'Menyimpan Perubahan...'
                    : 'Menyimpan Draft Faktur...';
            }
        });
    }

    // Tangani input koma agar otomatis menjadi titik desimal yang valid di semua browser
    document.addEventListener('keydown', function (e) {
        if (e.target && (e.target.matches('input[type="number"]') || e.target.matches('.calc-trigger'))) {
            if (e.key === ',' || e.key === 'Decimal') {
                e.preventDefault();
                const input = e.target;
                const val = input.value || '';
                if (!val.includes('.')) {
                    input.value = val + '.';
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                }
            }
        }
    });

    document.addEventListener('paste', function (e) {
        if (e.target && (e.target.matches('input[type="number"]') || e.target.matches('.calc-trigger'))) {
            const pasteData = (e.clipboardData || window.clipboardData)?.getData('text');
            if (pasteData && pasteData.includes(',')) {
                e.preventDefault();
                e.target.value = pasteData.replace(',', '.');
                e.target.dispatchEvent(new Event('input', { bubbles: true }));
            }
        }
    });

    // Hitung ulang kalkulasi saat ada perubahan input pada tabel
    document.getElementById('itemsTableBody')?.addEventListener('input', function (e) {
        const target = e.target;
        if (target.matches('.calc-trigger')) {
            recalculateTotals();
        }
    });

    // Listener saat checkbox include PPN diubah pada baris
    document.getElementById('itemsTableBody')?.addEventListener('change', function (e) {
        const target = e.target;
        if (target.matches('.item-include-tax')) {
            recalculateTotals();
        }
    });

    const diskonGlobalEl = document.getElementById('global_diskon_persen');
    if (diskonGlobalEl) {
        diskonGlobalEl.addEventListener('input', function () {
            this.dataset.manualEdited = 'true';
            recalculateTotals();
        });
    }

    const potonganGlobalEl = document.getElementById('global_potongan_nominal');
    if (potonganGlobalEl) {
        potonganGlobalEl.addEventListener('input', function () {
            this.dataset.manualEdited = 'true';
            recalculateTotals();
        });
    }

    const returEl = document.getElementById('potonganReturInput');
    if (returEl) {
        returEl.addEventListener('input', function () {
            this.dataset.manualEdited = 'true';
            recalculateTotals();
        });
    }

    const tonaseEl = document.getElementById('tonaseKgInput');
    if (tonaseEl) {
        tonaseEl.addEventListener('input', function () {
            this.dataset.manualEdited = 'true';
            calculateOngkirFromTonase();
        });
    }

    const tarifOngkirEl = document.getElementById('ongkirTarifPerKgInput');
    if (tarifOngkirEl) {
        tarifOngkirEl.addEventListener('input', calculateOngkirFromTonase);
    }

    const dpEl = document.getElementById('uangMukaNominalInput');
    if (dpEl) {
        dpEl.addEventListener('input', recalculateTotals);
    }

    document.getElementById('biayaOngkirInput')?.addEventListener('input', recalculateTotals);
    document.getElementById('biayaOngkirInput')?.addEventListener('change', recalculateTotals);

    // Event listener 2 arah antara Tanggal Tagihan, TOP Hari, dan Tanggal Jatuh Tempo
    const tglTagihanEl = document.getElementById('tglTagihanInput');
    if (tglTagihanEl) {
        tglTagihanEl.addEventListener('change', function () { updateTempoDateFromTagihan(false); });
        tglTagihanEl.addEventListener('input', function () { updateTempoDateFromTagihan(false); });
    }

    const topHariEl = document.getElementById('topHariInput');
    if (topHariEl) {
        const handleTopInput = function () {
            const customTop = parseInt(this.value, 10);
            if (!isNaN(customTop) && customTop >= 0) {
                currentSupplierTopHari = customTop;
                updateTempoDateFromTagihan(true);
            }
        };
        topHariEl.addEventListener('input', handleTopInput);
        topHariEl.addEventListener('change', handleTopInput);
    }

    document.getElementById('tglJatuhTempoInput')?.addEventListener('change', function () {
        const tglTagihan = document.getElementById('tglTagihanInput')?.value;
        const tglTempo = this.value;
        if (tglTagihan && tglTempo) {
            const p1 = tglTagihan.split('-');
            const p2 = tglTempo.split('-');
            const d1 = new Date(parseInt(p1[0], 10), parseInt(p1[1], 10) - 1, parseInt(p1[2], 10));
            const d2 = new Date(parseInt(p2[0], 10), parseInt(p2[1], 10) - 1, parseInt(p2[2], 10));
            const diffDays = Math.round((d2 - d1) / (1000 * 60 * 60 * 24));
            if (!isNaN(diffDays) && diffDays >= 0) {
                currentSupplierTopHari = diffDays;
                const topInput = document.getElementById('topHariInput');
                if (topInput) topInput.value = diffDays;
                const helpText = document.getElementById('jatuhTempoHelpText');
                if (helpText) {
                    helpText.innerHTML = `Disesuaikan via kalender: Selisih <strong>${diffDays} Hari</strong> dari Tgl Tagihan`;
                    helpText.style.color = '#334155';
                }
            }
        }
    });

    // Close modal on Escape key
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeSupplierModal();
        }
    });
});

function applySupplierTopData(topHari, name, code, contact, address) {
    if (typeof topHari !== 'undefined' && topHari !== null) {
        currentSupplierTopHari = parseInt(topHari, 10) >= 0 ? parseInt(topHari, 10) : 14;

        const topInput = document.getElementById('topHariInput');
        if (topInput) topInput.value = currentSupplierTopHari;

        const hintEl = document.getElementById('topDefaultDaysText');
        if (hintEl) hintEl.textContent = currentSupplierTopHari + ' Hari';

        const badgeTopDays = document.getElementById('activeSupplierTopDays');
        if (badgeTopDays) badgeTopDays.textContent = currentSupplierTopHari;

        updateTempoDateFromTagihan(false);
    }
}

function updateTempoDateFromTagihan(isManual = false) {
    const tglTagihanInput = document.getElementById('tglTagihanInput') || document.querySelector('input[name="tgl_tagihan"]');
    const tglTempoInput = document.getElementById('tglJatuhTempoInput') || document.querySelector('input[name="tgl_jatuh_tempo"]');
    const topInput = document.getElementById('topHariInput');
    const helpText = document.getElementById('jatuhTempoHelpText');

    const topDays = topInput && !isNaN(parseInt(topInput.value, 10)) 
        ? parseInt(topInput.value, 10) 
        : (parseInt(currentSupplierTopHari, 10) >= 0 ? parseInt(currentSupplierTopHari, 10) : 14);

    if (tglTagihanInput && tglTempoInput) {
        const rawDate = tglTagihanInput.value || new Date().toISOString().split('T')[0];
        const parts = rawDate.split('-');
        const baseDate = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
        baseDate.setDate(baseDate.getDate() + topDays);
        const yyyy = baseDate.getFullYear();
        const mm = String(baseDate.getMonth() + 1).padStart(2, '0');
        const dd = String(baseDate.getDate()).padStart(2, '0');
        tglTempoInput.value = `${yyyy}-${mm}-${dd}`;

        // Feedback teks dinamis
        if (helpText) {
            if (isManual) {
                helpText.innerHTML = `Disesuaikan manual: Tgl Tagihan + <strong>${topDays} Hari</strong>`;
                helpText.style.color = '#334155';
            } else {
                helpText.innerHTML = `Tgl Tagihan + <strong>${topDays} Hari</strong> (TOP)`;
                helpText.style.color = '#64748b';
            }
        }

        // Efek visual highlight sesaat
        tglTempoInput.style.transition = 'border-color 0.25s ease, background-color 0.25s ease';
        tglTempoInput.style.borderColor = '#0f172a';
        tglTempoInput.style.backgroundColor = '#f8fafc';
        setTimeout(() => {
            tglTempoInput.style.borderColor = '';
            tglTempoInput.style.backgroundColor = '';
        }, 500);
    }
}

/* ========================================================
   MODAL SUPPLIER PICKER FUNCTIONS
   ======================================================== */

window.openSupplierModal = function () {
    const modal = document.getElementById('modalSupplierPicker');
    if (!modal) return;
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';

    const searchInput = document.getElementById('modalSupplierSearchInput');
    if (searchInput) {
        searchInput.value = '';
        setTimeout(() => searchInput.focus(), 100);
    }
    filterSupplierModal();
};

window.closeSupplierModal = function () {
    const modal = document.getElementById('modalSupplierPicker');
    if (!modal) return;
    modal.style.display = 'none';
    document.body.style.overflow = '';
};

window.switchSupplierTab = function (tab) {
    currentSupplierTab = tab;
    document.getElementById('tabSiapTagih')?.classList.toggle('active', tab === 'siap_tagih');
    document.getElementById('tabSemua')?.classList.toggle('active', tab === 'semua');
    filterSupplierModal();
};

window.filterSupplierModal = function () {
    const searchVal = (document.getElementById('modalSupplierSearchInput')?.value || '').toLowerCase().trim();
    const cards = document.querySelectorAll('.supplier-modal-card');
    let visibleCount = 0;

    cards.forEach(card => {
        const name = card.getAttribute('data-name') || '';
        const code = card.getAttribute('data-code') || '';
        const hasGrn = card.getAttribute('data-has-grn') === '1';

        const matchSearch = (!searchVal || name.includes(searchVal) || code.includes(searchVal));
        const matchTab = (currentSupplierTab === 'semua' || (currentSupplierTab === 'siap_tagih' && hasGrn));

        if (matchSearch && matchTab) {
            card.style.display = 'block';
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });

    const emptyEl = document.getElementById('supplierModalEmpty');
    if (emptyEl) {
        emptyEl.style.display = visibleCount === 0 ? 'block' : 'none';
    }
};

window.selectSupplierFromModal = function (id, name, code, grnCnt, contact, address, topHari) {
    const input = document.getElementById('selectedSupplierIdInput');
    if (input) input.value = id;

    // Set TOP hari supplier dan auto-update tanggal jatuh tempo
    applySupplierTopData(topHari, name, code, contact, address);

    // Update active supplier card
    const nameEl = document.getElementById('activeSupplierName');
    const codeEl = document.getElementById('activeSupplierCode');
    const badgeEl = document.getElementById('activeSupplierBadge');
    const contactEl = document.getElementById('activeSupplierContact');
    const addressEl = document.getElementById('activeSupplierAddress');

    if (nameEl) nameEl.textContent = name;
    if (codeEl) codeEl.textContent = code || '-';
    if (contactEl) contactEl.textContent = 'Telp: ' + (contact || 'Belum ada kontak');
    if (addressEl) addressEl.textContent = 'Alamat: ' + (address || 'Alamat belum diatur');

    if (badgeEl) {
        badgeEl.textContent = `${grnCnt} GRN Siap Tagih`;
        badgeEl.style.display = grnCnt > 0 ? 'inline-block' : 'none';
    }

    const placeholderBox = document.getElementById('supplierPlaceholderBox');
    if (placeholderBox) {
        placeholderBox.classList.remove('is-invalid');
        placeholderBox.style.display = 'none';
    }
    const activeCard = document.getElementById('supplierActiveCard');
    if (activeCard) activeCard.style.display = 'flex';

    // Highlight matching quick pill badge (if any)
    syncActivePillBadge(id);

    closeSupplierModal();

    // Reset manual edit markers agar data PO rekanan baru otomatis mengisi form
    const diskonEl = document.getElementById('global_diskon_persen');
    if (diskonEl) delete diskonEl.dataset.manualEdited;
    const potEl = document.getElementById('global_potongan_nominal');
    if (potEl) delete potEl.dataset.manualEdited;

    // Reset selection & fetch GRNs
    selectedGrnIds.clear();
    loadUnbilledGrn(id);
};

window.handleSupplierCardSelect = function (el) {
    if (!el) return;
    const id = parseInt(el.getAttribute('data-supplier-id'), 10);
    const name = el.getAttribute('data-supplier-nm') || '';
    const code = el.getAttribute('data-supplier-cd') || '';
    const grnCnt = parseInt(el.getAttribute('data-grn-count') || '0', 10);
    const contact = el.getAttribute('data-contact') || '';
    const address = el.getAttribute('data-address') || '';
    const topHari = parseInt(el.getAttribute('data-top') || '14', 10);
    selectSupplierFromModal(id, name, code, grnCnt, contact, address, topHari);
};

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        const modal = document.getElementById('modalSupplierPicker');
        if (modal && modal.style.display !== 'none') {
            closeSupplierModal();
        }
    }
});

function syncActivePillBadge(supplierId) {
    const quickBadgesWrap = document.getElementById('supplierQuickBadges');
    if (!quickBadgesWrap) return;

    quickBadgesWrap.querySelectorAll('.btn-supplier-pill').forEach(btn => {
        const id = btn.getAttribute('data-supplier-id');
        const isActive = (id == supplierId);
        btn.classList.toggle('active', isActive);
        if (isActive) {
            btn.style.background = '#0284c7';
            btn.style.color = '#ffffff';
            btn.style.borderColor = '#0284c7';
            const badge = btn.querySelector('span:last-child');
            if (badge) {
                badge.style.background = 'rgba(255,255,255,0.25)';
                badge.style.color = '#ffffff';
            }
        } else {
            btn.style.background = '#ffffff';
            btn.style.color = '#0f172a';
            btn.style.borderColor = '#cbd5e1';
            const badge = btn.querySelector('span:last-child');
            if (badge) {
                badge.style.background = '#dbeafe';
                badge.style.color = '#1e40af';
            }
        }
    });
}

/* ========================================================
   GRN LOADER & COMPACT TABLE SELECTION
   ======================================================== */

function calculateGrnEstimateNominal(grn) {
    let estimasi = parseFloat(grn.total_tagihan || 0);
    if (estimasi > 0) return estimasi;

    let subtotalBruto = 0;
    let diskon = 0;
    let ppn = 0;
    (grn.details || []).forEach(d => {
        const q = (typeof d.netto_qty !== 'undefined') ? parseFloat(d.netto_qty) : parseFloat(d.terima_qty || 0);
        const h = parseFloat(d.harga_satuan || d.harga_nominal || (d.po_detail ? d.po_detail.harga_nominal : 0) || 0);
        const disc = (typeof d.diskon_total !== 'undefined') ? parseFloat(d.diskon_total) : parseFloat(d.diskon_nominal || 0);
        const p = (typeof d.ppn_total !== 'undefined') ? parseFloat(d.ppn_total) : parseFloat(d.ppn_nominal || 0);

        subtotalBruto += (q * h);
        diskon += disc;
        ppn += p;
    });
    const potonganGlobal = parseFloat(grn.potongan_global || grn.potongan_nominal || 0);
    return Math.max(0, (subtotalBruto - diskon - potonganGlobal) + ppn);
}

function getGrnTaxDiscountKey(grn) {
    return `${grn.po_pajak_id || 'NONE'}|${Number(grn.po_diskon_persen || 0).toFixed(4)}`;
}

function getGrnTaxDiscountLabel(grn) {
    let pajakLabel = (grn.details && grn.details[0] && grn.details[0].pajak_cd)
        ? String(grn.details[0].pajak_cd).trim()
        : '';

    if (!pajakLabel && grn.po_pajak_id && window.appConfig && Array.isArray(window.appConfig.pajakList)) {
        const found = window.appConfig.pajakList.find(p => String(p.pajak_id) === String(grn.po_pajak_id));
        if (found) {
            pajakLabel = found.pajak_cd || found.pajak_nm || '';
        }
    }

    if (!pajakLabel) {
        pajakLabel = 'Non-Pajak';
    }

    const disc = Number(grn.po_diskon_persen || 0);
    if (disc > 0) {
        const discText = Number(disc.toFixed(2));
        return `${pajakLabel} · Disk ${discText}%`;
    }
    return pajakLabel;
}

function getActiveTaxDiscountKey() {
    if (selectedGrnIds.size === 0) return null;
    const firstSelected = unbilledGrnData.find(grn => selectedGrnIds.has(grn.terima_id));
    return firstSelected ? getGrnTaxDiscountKey(firstSelected) : null;
}

window.toggleGrnPanel = function (forceCollapsed) {
    const bodyEl = document.getElementById('grnPanelBody');
    const summaryEl = document.getElementById('grnCollapsedSummary');
    const toggleBtn = document.getElementById('btnToggleGrnPanel');

    if (typeof forceCollapsed === 'boolean') {
        isGrnPanelCollapsed = forceCollapsed;
    } else {
        isGrnPanelCollapsed = !isGrnPanelCollapsed;
    }

    if (bodyEl) {
        bodyEl.hidden = isGrnPanelCollapsed;
    }
    if (summaryEl) {
        summaryEl.hidden = !isGrnPanelCollapsed;
    }
    if (toggleBtn) {
        toggleBtn.classList.toggle('is-collapsed', isGrnPanelCollapsed);
        const labelSpan = toggleBtn.querySelector('span');
        if (labelSpan) {
            labelSpan.textContent = isGrnPanelCollapsed ? 'Tampilkan Daftar' : 'Lipat Daftar';
        }
    }

    updateGrnCollapsedSummary();
};

function updateGrnCollapsedSummary() {
    const mainEl = document.getElementById('grnSummaryMain');
    const metaEl = document.getElementById('grnSummaryMeta');
    if (!mainEl || !metaEl) return;

    const selectedGrns = unbilledGrnData.filter(grn => selectedGrnIds.has(grn.terima_id));
    const selectedCount = selectedGrns.length;
    const totalCount = unbilledGrnData.length;
    const otherCount = Math.max(0, totalCount - selectedCount);

    if (selectedCount === 0) {
        mainEl.textContent = 'Belum ada GRN dipilih';
    } else {
        let totalEst = 0;
        const docNos = [];
        selectedGrns.forEach(grn => {
            totalEst += calculateGrnEstimateNominal(grn);
            if (grn.terima_no) docNos.push(grn.terima_no);
        });
        const previewDocs = docNos.length > 2
            ? `${docNos.slice(0, 2).join(', ')} (+${docNos.length - 2} lainnya)`
            : docNos.join(', ');
        mainEl.textContent = `${selectedCount} GRN dipilih: ${previewDocs} · Rp ${Math.round(totalEst).toLocaleString('id-ID')}`;
    }

    if (totalCount === 0) {
        metaEl.textContent = '';
    } else if (otherCount > 0) {
        metaEl.textContent = `${otherCount} GRN lain tersedia`;
    } else {
        metaEl.textContent = `Semua GRN (${totalCount}) sudah dipilih`;
    }
}

function loadUnbilledGrn(supplierId) {
    const loading = document.getElementById('grnLoadingIndicator');
    const emptyState = document.getElementById('grnEmptyState');
    const toolbar = document.getElementById('grnToolbar');
    const tableWrapper = document.getElementById('grnTableWrapper');
    const statusBar = document.getElementById('grnStatusBar');
    const toggleBtn = document.getElementById('btnToggleGrnPanel');

    if (!supplierId) {
        unbilledGrnData = [];
        if (toggleBtn) toggleBtn.style.display = 'none';
        toggleGrnPanel(false);
        if (toolbar) toolbar.style.display = 'none';
        if (tableWrapper) tableWrapper.style.display = 'none';
        if (statusBar) statusBar.style.display = 'none';
        if (emptyState) {
            emptyState.textContent = 'Silakan pilih mitra supplier di atas terlebih dahulu untuk menampilkan daftar GRN.';
            emptyState.style.display = 'block';
        }
        renderReturCreditNotes([]);
        currentSupplierDpBalance = 0;
        updateSupplierDpUi();
        rebuildItemsTable();
        return;
    }

    if (loading) loading.style.display = 'block';
    if (emptyState) emptyState.style.display = 'none';
    if (toolbar) toolbar.style.display = 'none';
    if (tableWrapper) tableWrapper.style.display = 'none';
    if (statusBar) statusBar.style.display = 'none';
    if (toggleBtn) toggleBtn.style.display = 'none';
    toggleGrnPanel(false);

    const excludeParam = (window.appConfig && window.appConfig.excludeHutangId)
        ? `&exclude_hutang_id=${encodeURIComponent(window.appConfig.excludeHutangId)}`
        : '';

    fetch(`${window.appConfig.baseUrl}/keuangan/hutang/ajax-unbilled-grn?supplier_id=${supplierId}${excludeParam}`)
        .then(res => res.json())
        .then(res => {
            if (loading) loading.style.display = 'none';

            if (res.status === 'success') {
                if (res.supplier) {
                    if (window.appConfig && window.appConfig.isEditMode && !hasSkippedInitialTopApplyInEdit) {
                        hasSkippedInitialTopApplyInEdit = true;
                    } else {
                        applySupplierTopData(res.supplier.top_hari, res.supplier.name, res.supplier.code, res.supplier.kontak_no, res.supplier.alamat);
                    }
                }

                // Render Dokumen Retur Pembelian (Credit Note) jika ada
                if (res.returs) {
                    renderReturCreditNotes(res.returs);
                } else {
                    renderReturCreditNotes([]);
                }

                currentSupplierDpBalance = parseFloat(res.dp_balance || 0) || 0;
                updateSupplierDpUi();

                if (res.data && res.data.length > 0) {
                    unbilledGrnData = res.data;
                    if (toolbar) toolbar.style.display = 'flex';
                    if (tableWrapper) tableWrapper.style.display = 'block';
                    if (statusBar) statusBar.style.display = 'flex';
                    if (emptyState) emptyState.style.display = 'none';
                    if (toggleBtn) toggleBtn.style.display = 'inline-flex';

                    let appliedPreselectNow = false;
                    if (!hasAppliedPreselectedGrn && preselectedTerimaIds.length > 0) {
                        hasAppliedPreselectedGrn = true;
                        const availableIds = new Set(res.data.map(grn => parseInt(grn.terima_id, 10)));
                        preselectedTerimaIds.forEach(id => {
                            if (availableIds.has(id)) {
                                selectedGrnIds.add(id);
                            }
                        });
                        appliedPreselectNow = selectedGrnIds.size > 0;
                    }

                    renderGrnTable(res.data);
                    updateGrnStatusBar();
                    toggleGrnPanel(appliedPreselectNow);
                } else {
                    unbilledGrnData = [];
                    if (toolbar) toolbar.style.display = 'none';
                    if (tableWrapper) tableWrapper.style.display = 'none';
                    if (statusBar) statusBar.style.display = 'none';
                    if (toggleBtn) toggleBtn.style.display = 'none';
                    toggleGrnPanel(false);
                    if (emptyState) {
                        emptyState.textContent = 'Semua penerimaan barang (GRN) dari supplier ini sudah dibuatkan invoice tagihan.';
                        emptyState.style.display = 'block';
                    }
                }
                rebuildItemsTable();
            }
        })
        .catch(err => {
            if (loading) loading.style.display = 'none';
            console.error('Gagal mengambil data GRN:', err);
        });
}

/**
 * Render Tabel Kompak GRN
 */
function renderGrnTable(grnList) {
    const tbody = document.getElementById('grnTbodyContainer');
    if (!tbody) return;

    const activeKey = getActiveTaxDiscountKey();
    let html = '';

    grnList.forEach(grn => {
        const isChecked = selectedGrnIds.has(grn.terima_id);
        const tgl = grn.terima_tgl ? new Date(grn.terima_tgl).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '-';
        const sjNo = grn.suratjalan_no || grn.surat_jalan_no || '-';

        const estimasiGrnNominal = calculateGrnEstimateNominal(grn);
        let komoditasNames = [];
        let totalNettoKg = parseFloat(grn.timbangan_netto_kg || 0);

        (grn.details || []).forEach(d => {
            const q = (typeof d.netto_qty !== 'undefined') ? parseFloat(d.netto_qty) : parseFloat(d.terima_qty || 0);
            const bName = d.barang ? d.barang.barang_nm : 'Barang';
            if (!komoditasNames.includes(bName)) {
                komoditasNames.push(bName);
            }
            if (totalNettoKg === 0) {
                totalNettoKg += q;
            }
        });

        const komoditasSummary = komoditasNames.join(', ');
        const taxDiscKey = getGrnTaxDiscountKey(grn);
        const taxDiscLabel = getGrnTaxDiscountLabel(grn);
        const isLocked = Boolean(activeKey && !isChecked && taxDiscKey !== activeKey);
        const lockedBadgeHtml = isLocked
            ? `<span class="grn-locked-badge" title="Tidak dapat digabung karena jenis pajak atau diskon PO berbeda">Beda Pajak/Diskon</span>`
            : '';

        html += `
            <tr class="grn-row ${isChecked ? 'selected' : ''} ${isLocked ? 'grn-row-locked' : ''}" 
                data-id="${grn.terima_id}"
                data-date="${grn.terima_tgl || ''}"
                data-search="${(grn.terima_no + ' ' + sjNo + ' ' + komoditasSummary).toLowerCase()}"
                ${isLocked ? 'title="Tidak dapat digabung karena jenis pajak atau diskon PO berbeda"' : `onclick="toggleSelectGrn(${grn.terima_id})"`}>
                <td style="padding: 0.6rem 0.65rem; text-align: center;">
                    <input type="checkbox" 
                           id="chk_grn_${grn.terima_id}" 
                           class="grn-row-checkbox ws-checkbox"
                           ${isChecked ? 'checked' : ''} 
                           ${isLocked ? 'disabled' : ''}
                           onclick="event.stopPropagation(); toggleSelectGrn(${grn.terima_id})">
                </td>
                <td style="padding: 0.6rem 0.65rem;">
                    <div style="font-weight: 700; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; color: #0f172a; font-size: 0.8rem;">
                        ${grn.terima_no}
                    </div>
                    <div style="font-size: 0.7rem; color: #64748b; margin-top: 1px;">
                        SJ: <strong>${sjNo}</strong>
                    </div>
                </td>
                <td style="padding: 0.6rem 0.65rem; color: #334155; font-size: 0.775rem;">
                    ${tgl}
                </td>
                <td style="padding: 0.6rem 0.65rem;">
                    <div style="font-weight: 600; color: #0f172a; font-size: 0.8rem;">
                        ${komoditasSummary}
                    </div>
                    <div class="grn-meta-row">
                        <span style="font-size: 0.7rem; color: #475569; font-weight: 600; font-variant-numeric: tabular-nums;">
                            ${totalNettoKg > 0 ? parseFloat(totalNettoKg).toLocaleString('id-ID') + ' KG' : (grn.details || []).length + ' Item'}
                        </span>
                        <span class="grn-tax-disc-pill">${taxDiscLabel}</span>
                        ${lockedBadgeHtml}
                    </div>
                </td>
                <td style="padding: 0.6rem 0.65rem; text-align: right; font-weight: 700; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-variant-numeric: tabular-nums; color: #0f172a; font-size: 0.825rem;">
                    Rp ${Math.round(estimasiGrnNominal).toLocaleString('id-ID')}
                </td>
            </tr>
        `;
    });

    tbody.innerHTML = html;
    filterGrnList();
    updateGrnCollapsedSummary();
}

function getTodayYmd() {
    const now = new Date();
    const yyyy = now.getFullYear();
    const mm = String(now.getMonth() + 1).padStart(2, '0');
    const dd = String(now.getDate()).padStart(2, '0');
    return `${yyyy}-${mm}-${dd}`;
}

function matchGrnFilter(dateStr, searchData, searchVal, period, now, todayYmd) {
    let matchDate = true;
    if (period === 'today') {
        const rowYmd = String(dateStr || '').slice(0, 10);
        matchDate = Boolean(rowYmd && rowYmd === todayYmd);
    } else if (period === '7days' && dateStr) {
        const rowDate = new Date(dateStr);
        const diffDays = (now - rowDate) / (1000 * 60 * 60 * 24);
        matchDate = (diffDays <= 7 && diffDays >= -1);
    } else if (period === 'month' && dateStr) {
        const rowDate = new Date(dateStr);
        matchDate = (rowDate.getMonth() === now.getMonth() && rowDate.getFullYear() === now.getFullYear());
    }

    const matchSearch = (!searchVal || String(searchData || '').includes(searchVal));
    return matchSearch && matchDate;
}

function getFilteredGrnList() {
    const searchVal = (document.getElementById('grnSearchInput')?.value || '').toLowerCase().trim();
    const now = new Date();
    const todayYmd = getTodayYmd();

    return unbilledGrnData.filter(grn => {
        const sjNo = grn.suratjalan_no || grn.surat_jalan_no || '-';
        const komoditasNames = (grn.details || []).map(d => d.barang ? d.barang.barang_nm : 'Barang');
        const searchData = `${grn.terima_no} ${sjNo} ${komoditasNames.join(', ')}`.toLowerCase();
        return matchGrnFilter(grn.terima_tgl || '', searchData, searchVal, currentDateFilter, now, todayYmd);
    });
}

/**
 * Filter GRN List berdasarkan Pencarian & Filter Tanggal
 */
window.filterGrnList = function () {
    const searchVal = (document.getElementById('grnSearchInput')?.value || '').toLowerCase().trim();
    const rows = document.querySelectorAll('#grnTbodyContainer .grn-row');
    const now = new Date();
    const todayYmd = getTodayYmd();
    let visibleCount = 0;

    rows.forEach(row => {
        const searchData = row.getAttribute('data-search') || '';
        const dateStr = row.getAttribute('data-date') || '';

        if (matchGrnFilter(dateStr, searchData, searchVal, currentDateFilter, now, todayYmd)) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });

    // Update counter status
    const shownEl = document.getElementById('grnShownCount');
    if (shownEl) shownEl.textContent = visibleCount;

    updateGrnStatusBar();
};

window.filterGrnByDate = function (filterType, btnEl) {
    currentDateFilter = filterType;
    document.querySelectorAll('.grn-date-filter-btn').forEach(b => b.classList.remove('active'));
    btnEl?.classList.add('active');
    filterGrnList();
};

/**
 * Toggle satu GRN
 */
window.toggleSelectGrn = function (terimaId) {
    if (selectedGrnIds.has(terimaId)) {
        selectedGrnIds.delete(terimaId);
    } else {
        const activeKey = getActiveTaxDiscountKey();
        const targetGrn = unbilledGrnData.find(g => g.terima_id === terimaId);
        if (activeKey && targetGrn && getGrnTaxDiscountKey(targetGrn) !== activeKey) {
            return;
        }
        selectedGrnIds.add(terimaId);
    }

    renderGrnTable(unbilledGrnData);
    updateGrnStatusBar();
    updateGrnCollapsedSummary();
    rebuildItemsTable();
    if (selectedGrnIds.size > 0) {
        document.querySelector('.grn-selection-card')?.classList.remove('is-invalid');
    }
};

/**
 * Pilih Semua GRN yang saat ini tampak (hanya yang cocok pajak & diskon PO)
 */
window.selectAllGrn = function () {
    const filteredGrnList = getFilteredGrnList();
    if (filteredGrnList.length === 0) return;

    const activeKey = getActiveTaxDiscountKey() || getGrnTaxDiscountKey(filteredGrnList[0]);
    let skippedCount = 0;

    filteredGrnList.forEach(grn => {
        if (getGrnTaxDiscountKey(grn) === activeKey) {
            selectedGrnIds.add(grn.terima_id);
        } else {
            skippedCount++;
        }
    });

    if (skippedCount > 0 && typeof window.showErpToast === 'function') {
        window.showErpToast({
            type: 'info',
            title: 'Sebagian GRN Dilewati',
            message: `${skippedCount} GRN tidak dicentang karena jenis pajak atau diskon PO berbeda.`,
            duration: 5000
        });
    }

    renderGrnTable(unbilledGrnData);
    updateGrnStatusBar();
    updateGrnCollapsedSummary();
    rebuildItemsTable();
    if (selectedGrnIds.size > 0) {
        document.querySelector('.grn-selection-card')?.classList.remove('is-invalid');
    }
};

/**
 * Batalkan Semua Pilihan GRN
 */
window.clearAllGrn = function () {
    selectedGrnIds.clear();

    const masterCheck = document.getElementById('headerMasterCheck');
    if (masterCheck) masterCheck.checked = false;

    renderGrnTable(unbilledGrnData);
    updateGrnStatusBar();
    updateGrnCollapsedSummary();
    rebuildItemsTable();
    if (selectedGrnIds.size > 0) {
        document.querySelector('.grn-selection-card')?.classList.remove('is-invalid');
    }
};

/**
 * Checkbox master di header tabel
 */
window.toggleMasterCheck = function (masterEl) {
    if (masterEl.checked) {
        selectAllGrn();
    } else {
        clearAllGrn();
    }
};

/**
 * Update Baris Status Bar Seleksi GRN
 */
function updateGrnStatusBar() {
    const countEl = document.getElementById('grnSelectedCount');
    const totalEl = document.getElementById('grnSelectedTotal');

    let totalEst = 0;
    unbilledGrnData.forEach(g => {
        if (selectedGrnIds.has(g.terima_id)) {
            totalEst += calculateGrnEstimateNominal(g);
        }
    });

    if (countEl) countEl.textContent = selectedGrnIds.size;
    if (totalEl) totalEl.textContent = 'Rp ' + Math.round(totalEst).toLocaleString('id-ID');

    // Update master check status
    const visibleRows = document.querySelectorAll('#grnTbodyContainer .grn-row:not([style*="display: none"])');
    const masterCheck = document.getElementById('headerMasterCheck');
    if (masterCheck) {
        const selectableRows = Array.from(visibleRows).filter(r => !r.classList.contains('grn-row-locked'));
        if (selectableRows.length > 0 && selectedGrnIds.size > 0) {
            masterCheck.checked = selectableRows.every(r => selectedGrnIds.has(parseInt(r.getAttribute('data-id'), 10)));
        } else {
            masterCheck.checked = false;
        }
    }
}

/* ========================================================
   SKEMA PAJAK PPN & TAX CALCULATION (IDENTIK PO PEMBELIAN)
   ======================================================== */

function syncHeaderTaxLabel() {
    const lbl = document.getElementById('labelHeaderTaxInc');
    if (!lbl) return;

    const globalPajakSelect = document.getElementById('global_pajak_id');
    if (!globalPajakSelect || globalPajakSelect.selectedIndex < 0) {
        lbl.textContent = 'Harga Termasuk Pajak';
        return;
    }

    const selectedOpt = globalPajakSelect.options[globalPajakSelect.selectedIndex];
    if (!selectedOpt || !selectedOpt.value || selectedOpt.value === 'NON_PPN') {
        lbl.textContent = 'Harga Termasuk Pajak';
        return;
    }

    const sifat = (selectedOpt.dataset.sifat || '').toUpperCase();
    const text = (selectedOpt.text || '').toUpperCase();
    const tarif = parseFloat(selectedOpt.dataset.tarif) || 0;

    if (tarif === 0) {
        lbl.textContent = 'Harga Termasuk Pajak';
    } else if (sifat === 'POTONG' || text.includes('PPH')) {
        lbl.textContent = 'Harga Termasuk PPh';
    } else if (sifat === 'TAMBAH' || text.includes('PPN')) {
        lbl.textContent = 'Harga Termasuk PPN';
    } else {
        lbl.textContent = 'Harga Termasuk Pajak';
    }
}

window.onHeaderTaxInclusiveToggle = function (headerCheckbox) {
    const isChecked = headerCheckbox ? headerCheckbox.checked : false;
    if (headerCheckbox) {
        headerCheckbox.indeterminate = false;
    }

    const badge = document.getElementById('badgeTaxMode');
    if (badge) {
        badge.textContent = isChecked ? 'Gross' : 'Net';
        badge.style.background = isChecked ? '#0f172a' : '#e2e8f0';
        badge.style.color = isChecked ? '#ffffff' : '#334155';
    }

    // Sinkronisasi ke seluruh input & tombol pill include pajak baris
    document.querySelectorAll('#itemsTableBody .item-include-tax').forEach(inp => {
        inp.value = isChecked ? '1' : '0';
    });

    document.querySelectorAll('#itemsTableBody .btn-row-tax-pill').forEach(btn => {
        btn.classList.toggle('is-included', isChecked);
        btn.textContent = isChecked ? 'Inc' : 'Exc';
    });

    recalculateTotals();
};

window.onRowTaxInclusiveChange = function () {
    const headerCheckbox = document.getElementById('is_harga_termasuk_pajak');
    const badge = document.getElementById('badgeTaxMode');
    const rowInputs = document.querySelectorAll('#itemsTableBody .item-include-tax');
    const total = rowInputs.length;

    if (total === 0) {
        if (headerCheckbox) {
            headerCheckbox.indeterminate = false;
        }
        const isChecked = headerCheckbox ? headerCheckbox.checked : false;
        if (badge) {
            badge.textContent = isChecked ? 'Gross' : 'Net';
            badge.style.background = isChecked ? '#0f172a' : '#e2e8f0';
            badge.style.color = isChecked ? '#ffffff' : '#334155';
        }
        return;
    }

    let includedCount = 0;
    rowInputs.forEach(inp => {
        if (inp.value === '1') {
            includedCount++;
        }
    });

    if (includedCount === total) {
        if (headerCheckbox) {
            headerCheckbox.checked = true;
            headerCheckbox.indeterminate = false;
        }
        if (badge) {
            badge.textContent = 'Gross';
            badge.style.background = '#0f172a';
            badge.style.color = '#ffffff';
        }
    } else if (includedCount === 0) {
        if (headerCheckbox) {
            headerCheckbox.checked = false;
            headerCheckbox.indeterminate = false;
        }
        if (badge) {
            badge.textContent = 'Net';
            badge.style.background = '#e2e8f0';
            badge.style.color = '#334155';
        }
    } else {
        if (headerCheckbox) {
            headerCheckbox.checked = false;
            headerCheckbox.indeterminate = true;
        }
        if (badge) {
            badge.textContent = 'Campur';
            badge.style.background = '#f1f5f9';
            badge.style.color = '#0f172a';
        }
    }
};

window.toggleRowTaxInclude = function (btn) {
    const cell = btn.closest('td');
    const hiddenInput = cell ? cell.querySelector('.item-include-tax') : null;
    if (!hiddenInput) return;

    const nextIncluded = hiddenInput.value !== '1';
    hiddenInput.value = nextIncluded ? '1' : '0';
    btn.classList.toggle('is-included', nextIncluded);
    btn.textContent = nextIncluded ? 'Inc' : 'Exc';

    onRowTaxInclusiveChange();
    recalculateTotals();
};

window.onHeaderPajakChange = function (selectEl) {
    syncHeaderTaxLabel();
    recalculateTotals();
};
window.applyGlobalTaxToAllRows = window.onHeaderPajakChange;

window.onHeaderPphChange = function () {
    recalculateTotals();
};

function joinWithinLimit(items, maxLen = 100) {
    const list = Array.from(items).map(v => String(v || '').trim()).filter(Boolean);
    if (list.length === 0) return '';
    const full = list.join(', ');
    if (full.length <= maxLen) return full;

    let result = '';
    for (let i = 0; i < list.length; i++) {
        const remainingAfter = list.length - 1 - i;
        const suffixAfter = remainingAfter > 0 ? ` (+${remainingAfter} lainnya)` : '';
        const candidate = result ? `${result}, ${list[i]}` : list[i];

        if (candidate.length + suffixAfter.length <= maxLen) {
            result = candidate;
        } else {
            if (!result) {
                const sliceLen = Math.max(0, maxLen - suffixAfter.length);
                return list[0].slice(0, sliceLen) + suffixAfter;
            }
            const remaining = list.length - i;
            return `${result} (+${remaining} lainnya)`;
        }
    }
    return result.slice(0, maxLen);
}

function syncHeaderDocumentRefs() {
    const poInput = document.getElementById('noPoInput');
    const sjInput = document.getElementById('noSuratJalanInput');

    const poSet = new Set();
    const sjSet = new Set();

    unbilledGrnData.forEach(grn => {
        if (!selectedGrnIds.has(grn.terima_id)) return;
        if (grn.po_no) poSet.add(grn.po_no);
        (grn.details || []).forEach(dtl => {
            if (dtl.po_no) poSet.add(dtl.po_no);
        });
        const sjVal = grn.surat_jalan_auto || grn.suratjalan_no || grn.surat_jalan_no || '';
        if (sjVal && sjVal !== '-') {
            sjSet.add(sjVal);
        }
    });

    if (poInput) {
        poInput.value = joinWithinLimit(poSet, 100);
    }

    if (sjInput) {
        const autoSj = joinWithinLimit(sjSet, 100);
        const prevAuto = sjInput.dataset.autoVal || '';
        if (sjInput.value.trim() === '' || sjInput.value === prevAuto) {
            sjInput.value = autoSj;
            sjInput.dataset.autoVal = autoSj;
        }
    }
}

function rebuildItemsTable() {
    const tbody = document.getElementById('itemsTableBody');
    if (!tbody) return;

    syncHeaderDocumentRefs();

    if (selectedGrnIds.size === 0) {
        lastMixedGrnWarningKey = '';
        tbody.innerHTML = `
            <tr id="emptyItemsRow">
                <td colspan="7" style="padding: 2.5rem 1rem; text-align: center; color: #94a3b8; font-size: 0.825rem;">
                    Centang salah satu atau beberapa Surat Jalan / GRN di atas untuk memuat rincian tagihan.
                </td>
            </tr>
        `;
        const tonaseInput = document.getElementById('tonaseKgInput');
        if (tonaseInput && !tonaseInput.dataset.manualEdited) {
            tonaseInput.value = 0;
        }
        calculateOngkirFromTonase();
        syncHeaderTaxLabel();
        onRowTaxInclusiveChange();
        recalculateTotals();
        return;
    }

    // Cek pewarisan status & komersial dari PO (Pajak PPN/PPh, Diskon, Potongan Mutu, TOP)
    let anyPoInclude = false;
    let anyPoExplicit = false;
    let autoDiskonPersen = 0;
    let autoPotonganMutu = 0;
    let autoPajakId = null;
    let hasPoData = false;
    let poTopHari = null;

    unbilledGrnData.forEach(grn => {
        if (selectedGrnIds.has(grn.terima_id)) {
            if (grn.has_po || grn.po_no || (grn.details && grn.details.some(d => d.po_no))) {
                hasPoData = true;
            }

            if (typeof grn.po_is_harga_termasuk_pajak !== 'undefined') {
                anyPoExplicit = true;
                if (grn.po_is_harga_termasuk_pajak) anyPoInclude = true;
            } else if (grn.is_harga_termasuk_pajak) {
                anyPoExplicit = true;
                anyPoInclude = true;
            }

            if (grn.po_pajak_id && !autoPajakId) {
                autoPajakId = String(grn.po_pajak_id);
            }

            if (parseFloat(grn.po_diskon_persen || 0) > autoDiskonPersen) {
                autoDiskonPersen = parseFloat(grn.po_diskon_persen);
            }

            if (parseFloat(grn.po_potongan_nominal || 0) > 0) {
                autoPotonganMutu += parseFloat(grn.po_potongan_nominal);
            }

            if (grn.po_top_hari && !poTopHari) {
                poTopHari = grn.po_top_hari;
            }

            (grn.details || []).forEach(dtl => {
                if (parseFloat(dtl.diskon_persen || 0) > autoDiskonPersen) {
                    autoDiskonPersen = parseFloat(dtl.diskon_persen);
                }
                if (parseFloat(dtl.potongan_nominal || 0) > 0 && !(parseFloat(grn.po_potongan_nominal || 0) > 0)) {
                    autoPotonganMutu += parseFloat(dtl.potongan_nominal);
                }
                if (dtl.pajak_id && !autoPajakId) {
                    autoPajakId = String(dtl.pajak_id);
                }
                if (dtl.is_harga_termasuk_pajak) {
                    anyPoExplicit = true;
                    anyPoInclude = true;
                }
            });
        }
    });

    // Cek peringatan jika >= 2 GRN dicentang berasal dari PO dengan pajak atau diskon berbeda
    if (selectedGrnIds.size >= 2) {
        const selectedGrns = unbilledGrnData.filter(grn => selectedGrnIds.has(grn.terima_id));
        const pajakIds = new Set();
        const diskonValues = new Set();

        selectedGrns.forEach(grn => {
            if (grn.po_pajak_id !== null && grn.po_pajak_id !== undefined && String(grn.po_pajak_id).trim() !== '') {
                pajakIds.add(String(grn.po_pajak_id).trim());
            }
            diskonValues.add(parseFloat(grn.po_diskon_persen || 0).toFixed(4));
        });

        if (pajakIds.size > 1 || diskonValues.size > 1) {
            const comboKey = Array.from(selectedGrnIds).sort((a, b) => a - b).join(',');
            if (lastMixedGrnWarningKey !== comboKey) {
                lastMixedGrnWarningKey = comboKey;
                if (typeof window.showErpToast === 'function') {
                    window.showErpToast({
                        type: 'warning',
                        title: 'Perhatian Gabungan GRN',
                        message: 'GRN yang dipilih berasal dari PO dengan jenis pajak atau diskon berbeda. Periksa kembali pajak & diskon pada ringkasan faktur.',
                        duration: 6500
                    });
                }
            }
        } else {
            lastMixedGrnWarningKey = '';
        }
    } else {
        lastMixedGrnWarningKey = '';
    }

    // 1. Sinkronisasi Pajak (PPN & PPh) dari PO
    const globalPajakSelect = document.getElementById('global_pajak_id');
    const globalPphSelect = document.getElementById('global_pph_pajak_id');
    if (globalPajakSelect && hasPoData && !globalPajakSelect.dataset.manualEdited) {
        if (autoPajakId) {
            const hasPpnOpt = Array.from(globalPajakSelect.options).some(o => o.value === String(autoPajakId));
            const hasPphOpt = globalPphSelect && Array.from(globalPphSelect.options).some(o => o.value === String(autoPajakId));
            if (hasPpnOpt) {
                globalPajakSelect.value = autoPajakId;
            } else if (hasPphOpt) {
                globalPajakSelect.value = 'NON_PPN';
                globalPphSelect.value = autoPajakId;
            } else {
                globalPajakSelect.value = 'NON_PPN';
            }
        } else {
            globalPajakSelect.value = 'NON_PPN';
        }
    }
    syncHeaderTaxLabel();

    // 2. Sinkronisasi Status Harga Termasuk Pajak (Include vs Net) dari PO
    // Pada mode Edit faktur tersimpan, pertahankan status faktur tersimpan agar tidak tertimpa flag PO.
    const incCheckbox = document.getElementById('is_harga_termasuk_pajak');
    const isEditMode = Boolean(window.appConfig?.isEditMode);
    const savedInvoiceItems = Array.isArray(window.appConfig?.savedInvoiceItems) ? window.appConfig.savedInvoiceItems : [];
    const hasSavedInvoiceItems = isEditMode && savedInvoiceItems.length > 0;
    if (incCheckbox && !hasSavedInvoiceItems && hasPoData && anyPoExplicit) {
        incCheckbox.checked = anyPoInclude;
    } else if (incCheckbox && hasSavedInvoiceItems && typeof window.appConfig?.savedHeaderIncludePpn !== 'undefined') {
        incCheckbox.checked = Boolean(window.appConfig.savedHeaderIncludePpn);
    }

    // 3. Auto-isi Diskon Global jika berasal dari PO
    const diskonEl = document.getElementById('global_diskon_persen');
    if (diskonEl && hasPoData && !diskonEl.dataset.manualEdited) {
        diskonEl.value = autoDiskonPersen > 0 ? autoDiskonPersen : 0;
    }

    // 4. Auto-isi Potongan Mutu jika berasal dari PO / QC
    const potEl = document.getElementById('global_potongan_nominal');
    if (potEl && hasPoData && !potEl.dataset.manualEdited) {
        potEl.value = autoPotonganMutu > 0 ? Math.round(autoPotonganMutu) : 0;
    }

    // 5. Sinkronisasi TOP Hari jika ada di PO
    if (poTopHari && parseInt(poTopHari, 10) > 0) {
        currentSupplierTopHari = parseInt(poTopHari, 10);
        const topInput = document.getElementById('topHariInput');
        if (topInput) topInput.value = currentSupplierTopHari;
        if (typeof updateTempoDateFromTagihan === 'function') {
            updateTempoDateFromTagihan(false);
        }
    }

    let html = '';
    let rowIndex = 0;
    let totalNettoTonase = 0;
    let satuanSet = new Set();

    unbilledGrnData.forEach(grn => {
        if (!selectedGrnIds.has(grn.terima_id)) return;

        (grn.details || []).forEach(dtl => {
            const barangNm = dtl.barang ? dtl.barang.barang_nm : 'Komoditas';
            const satuan = (dtl.barang && dtl.barang.satuan_dasar) 
                ? (dtl.barang.satuan_dasar.satuan_nm || dtl.barang.satuan_dasar.satuan_cd) 
                : 'KG';

            // Kuantitas otomatis netto bersih lolos QC (terima - reject/afkir)
            const qty = (typeof dtl.netto_qty !== 'undefined') 
                ? parseFloat(dtl.netto_qty) 
                : Math.max(0, parseFloat(dtl.terima_qty || 0) - parseFloat(dtl.reject_qty || 0));

            // Akumulasi kuantitas fisik
            const satStr = (satuan || 'KG').trim();
            satuanSet.add(satStr);
            totalNettoTonase += qty;

            const harga = parseFloat(
                dtl.harga_satuan || 
                dtl.harga_nominal || 
                (dtl.po_detail ? dtl.po_detail.harga_nominal : 0) || 
                (dtl.barang ? dtl.barang.harga_beli_standar : 0) || 
                0
            );

            let savedMatchedItem = null;
            if (hasSavedInvoiceItems) {
                const dtlIdNum = dtl.terimadtl_id ? Number(dtl.terimadtl_id) : null;
                const barangIdNum = dtl.barang_id ? Number(dtl.barang_id) : null;
                if (dtlIdNum) {
                    savedMatchedItem = savedInvoiceItems.find(si => Number(si.terima_dtl_id) === dtlIdNum) || null;
                }
                if (!savedMatchedItem && barangIdNum) {
                    savedMatchedItem = savedInvoiceItems.find(si => Number(si.barang_id) === barangIdNum) || null;
                }
            }

            const isItemInclude = savedMatchedItem
                ? Boolean(savedMatchedItem.is_harga_termasuk_pajak)
                : ((typeof dtl.is_harga_termasuk_pajak !== 'undefined' && dtl.is_harga_termasuk_pajak !== null)
                    ? (dtl.is_harga_termasuk_pajak === true || dtl.is_harga_termasuk_pajak === 1 || dtl.is_harga_termasuk_pajak === '1')
                    : ((typeof grn.po_is_harga_termasuk_pajak !== 'undefined' && grn.po_is_harga_termasuk_pajak !== null)
                        ? (grn.po_is_harga_termasuk_pajak === true || grn.po_is_harga_termasuk_pajak === 1 || grn.po_is_harga_termasuk_pajak === '1')
                        : Boolean(document.getElementById('is_harga_termasuk_pajak')?.checked)));

            const poNo = dtl.po_no || grn.po_no || '';
            const grnNo = grn.terima_no || (grn.terima_id ? `#${grn.terima_id}` : '');
            const poBadgeHtml = poNo
                ? `<span style="background: #f1f5f9; color: #475569; font-size: 0.68rem; font-weight: 700; padding: 1px 6px; border-radius: 4px; border: 1px solid #cbd5e1; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;">PO: ${poNo}</span>`
                : '';
            const grnBadgeHtml = grnNo
                ? `<span style="background: #f1f5f9; color: #475569; font-size: 0.68rem; font-weight: 700; padding: 1px 6px; border-radius: 4px; border: 1px solid #cbd5e1; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;">GRN: ${grnNo}</span>`
                : '';

            const escapedBarangNm = String(barangNm).replace(/"/g, '&quot;');

            html += `
                <tr class="item-calc-row item-row" data-index="${rowIndex}">
                    <td class="row-num" style="font-weight: 600; text-align: center; color: #64748b; background: #f8fafc; width: 40px;">
                        ${rowIndex + 1}
                    </td>
                    <td>
                        <input type="hidden" name="items[${rowIndex}][terima_id]" value="${grn.terima_id}">
                        <input type="hidden" name="items[${rowIndex}][terima_dtl_id]" value="${dtl.terimadtl_id || ''}">
                        <input type="hidden" name="items[${rowIndex}][barang_id]" value="${dtl.barang_id || ''}">
                        <input type="hidden" name="items[${rowIndex}][deskripsi]" value="${escapedBarangNm}">
                        <div style="font-weight: 600; color: #0f172a; font-size: 0.8125rem; display: flex; align-items: center; flex-wrap: wrap; gap: 6px;">
                            ${poBadgeHtml}
                            ${grnBadgeHtml}
                            <span>${barangNm}</span>
                        </div>
                    </td>
                    <td style="width: 90px; text-align: center;">
                        <span style="font-weight: 600; color: #334155; font-size: 0.75rem; background: #f1f5f9; border: 1px solid #e2e8f0; padding: 2px 8px; border-radius: 4px; display: inline-block;">
                            ${satuan}
                        </span>
                        <input type="hidden" name="items[${rowIndex}][satuan]" value="${satuan}">
                    </td>
                    <td class="ws-col-qty" style="text-align: right;">
                        <input type="number" 
                               step="0.0001" 
                               min="0.0001" 
                               name="items[${rowIndex}][qty]" 
                               value="${qty}" 
                               readonly
                               class="po-field-input calc-trigger input-qty item-qty ws-num-input input-readonly-grn" 
                               style="font-size: 0.8rem; height: 32px; min-height: 32px;">
                    </td>
                    <td class="ws-col-price" style="text-align: right;">
                        <input type="number" 
                               step="any" 
                               min="0" 
                               name="items[${rowIndex}][harga_satuan]" 
                               value="${harga}" 
                               class="po-field-input calc-trigger input-harga item-harga ws-num-input" 
                               style="font-size: 0.8rem; height: 32px; min-height: 32px;">
                        <input type="hidden" name="items[${rowIndex}][ppn_nominal]" class="input-ppn" value="0">
                        <input type="hidden" name="items[${rowIndex}][dpp_nominal]" class="input-dpp" value="0">
                        <input type="hidden" name="items[${rowIndex}][diskon_nominal]" class="input-diskon-nominal" value="0">
                        <input type="hidden" name="items[${rowIndex}][diskon_persen]" class="input-diskon-persen" value="${dtl.diskon_persen || ''}">
                        <input type="hidden" name="items[${rowIndex}][potongan_nominal]" class="input-potongan-item" value="0">
                        <input type="hidden" name="items[${rowIndex}][pajak_id]" class="input-pajak-id" value="${dtl.pajak_id || ''}">
                        <input type="hidden" name="items[${rowIndex}][ppn_tipe]" class="input-ppn-tipe" value="${dtl.ppn_tipe || ''}">
                    </td>
                    <td class="ws-col-tax text-center">
                        <input type="hidden" class="item-include-tax" name="items[${rowIndex}][is_harga_termasuk_pajak]" value="${isItemInclude ? '1' : '0'}">
                        <button type="button" class="btn-row-tax-pill ${isItemInclude ? 'is-included' : ''}" onclick="toggleRowTaxInclude(this)" title="Klik untuk ubah status Include/Exclude pajak item ini">${isItemInclude ? 'Inc' : 'Exc'}</button>
                    </td>
                    <td class="ws-col-netto cell-netto row-subtotal" style="text-align: right; font-weight: 700; color: #0f172a; font-size: 0.85rem; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-variant-numeric: tabular-nums;">
                        Rp 0
                    </td>
                </tr>
            `;
            rowIndex++;
        });
    });

    tbody.innerHTML = html;

    // Akumulasi potongan retur global dari GRN yang dicentang jika ada
    let autoPotonganGlobal = 0;
    unbilledGrnData.forEach(grn => {
        if (selectedGrnIds.has(grn.terima_id)) {
            autoPotonganGlobal += parseFloat(grn.potongan_global || 0);
        }
    });
    const returInput = document.getElementById('potonganReturInput');
    if (returInput && !returInput.dataset.manualEdited) {
        returInput.value = Math.round(autoPotonganGlobal);
    }

    // Deteksi satuan utama
    let detectedSatuan = 'KG';
    if (satuanSet.size === 1) {
        detectedSatuan = Array.from(satuanSet)[0];
    } else if (satuanSet.has('KG') || satuanSet.has('Kilogram') || satuanSet.has('kg')) {
        detectedSatuan = 'KG';
    } else if (satuanSet.size > 0) {
        detectedSatuan = Array.from(satuanSet)[0];
    }

    const spanTonase = document.getElementById('spanSatuanTonase');
    const badgeTonase = document.getElementById('badgeSatuanTonase');
    const spanTarif = document.getElementById('spanSatuanTarif');
    const badgeTarif = document.getElementById('badgeSatuanTarif');
    if (spanTonase) spanTonase.textContent = detectedSatuan;
    if (badgeTonase) badgeTonase.textContent = detectedSatuan;
    if (spanTarif) spanTarif.textContent = detectedSatuan;
    if (badgeTarif) badgeTarif.textContent = '/ ' + detectedSatuan;

    const tonaseInput = document.getElementById('tonaseKgInput');
    if (tonaseInput && !tonaseInput.dataset.manualEdited) {
        tonaseInput.value = totalNettoTonase > 0 ? parseFloat(totalNettoTonase.toFixed(2)) : 0;
    }

    calculateOngkirFromTonase();

    onRowTaxInclusiveChange();
    recalculateTotals();
}

/**
 * Toggle Mode Ongkir (Hitung dari Tonase vs Input Manual Flat)
 */
window.toggleOngkirMode = function (mode) {
    const tonaseBox = document.getElementById('ongkirTonaseBox');
    if (tonaseBox) {
        tonaseBox.style.display = (mode === 'tonase') ? 'block' : 'none';
    }
    if (mode === 'tonase') {
        calculateOngkirFromTonase();
    }
};

/**
 * Kalkulasi Biaya Ongkos Angkut / Bongkar Muat dari Tonase / Kuantitas x Tarif
 */
window.calculateOngkirFromTonase = function () {
    const tonase = parseDecimal(document.getElementById('tonaseKgInput')?.value);
    const tarif = parseDecimal(document.getElementById('ongkirTarifPerKgInput')?.value);
    const totalOngkir = Math.round(tonase * tarif);

    const isTonaseMode = document.getElementById('ongkirModeTonase')?.checked ?? true;
    if (isTonaseMode) {
        const ongkirInput = document.getElementById('biayaOngkirInput');
        if (ongkirInput) {
            ongkirInput.value = totalOngkir > 0 ? totalOngkir : 0;
        }
    }

    const detectedSatuan = document.getElementById('badgeSatuanTonase')?.textContent || 'KG';
    const formulaEl = document.getElementById('ongkirFormulaText');
    if (formulaEl) {
        formulaEl.innerHTML = `${tonase.toLocaleString('id-ID')} ${detectedSatuan} &times; Rp ${tarif.toLocaleString('id-ID')} = <strong>Rp ${totalOngkir.toLocaleString('id-ID')}</strong>`;
    }

    recalculateTotals();
};

/**
 * Render Daftar Dokumen Retur Pembelian (Credit Note) yang siap dipotongkan
 */
function renderReturCreditNotes(returs) {
    const card = document.getElementById('cardReturCreditNote');
    const container = document.getElementById('returItemsList');
    const badge = document.getElementById('badgeReturCount');

    if (!card || !container) return;

    if (!returs || returs.length === 0) {
        card.style.display = 'none';
        container.innerHTML = '';
        recalculateTotals();
        return;
    }

    card.style.display = 'block';
    if (badge) badge.textContent = `${returs.length} Dokumen Tersedia`;

    let html = '';
    returs.forEach(ret => {
        const isReturChecked = preselectedReturIds.has(parseInt(ret.retur_id, 10));
        const itemInfo = (ret.details && ret.details.length > 0)
            ? `${ret.details[0].retur_qty.toLocaleString('id-ID')} ${ret.details[0].satuan} ${ret.details[0].barang_nm} &bull; Alasan: <em>"${ret.details[0].alasan_reject || ret.alasan_txt || 'Cacat Mutu'}"</em>`
            : (ret.alasan_txt || 'Barang Rusak');

        html += `
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.55rem 0.75rem; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                <label style="display: flex; align-items: flex-start; gap: 0.5rem; margin: 0; cursor: pointer; flex: 1;">
                    <input type="checkbox" 
                           name="retur_ids[]" 
                           value="${ret.retur_id}" 
                           data-nominal="${ret.total_nominal}" 
                           onchange="onReturCheckboxChange(this)" 
                           class="ws-checkbox"
                           ${isReturChecked ? 'checked' : ''}
                           style="margin-top: 2px;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                            <span style="background: #ffffff; color: #0f172a; border: 1px solid #cbd5e1; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 0.72rem; font-weight: 700; padding: 1px 6px; border-radius: 4px;">
                                ${ret.retur_no}
                            </span>
                            <span style="font-size: 0.72rem; color: #475569; font-weight: 600;">
                                Tgl: ${ret.retur_tgl}
                            </span>
                        </div>
                        <div style="font-size: 0.72rem; color: #64748b; margin-top: 2px;">
                            ${itemInfo}
                        </div>
                    </div>
                </label>
                <div style="text-align: right; flex-shrink: 0;">
                    <strong style="color: #0f172a; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-variant-numeric: tabular-nums; font-size: 0.825rem;">
                        - Rp ${Math.round(ret.total_nominal).toLocaleString('id-ID')}
                    </strong>
                    <div style="font-size: 0.65rem; color: #64748b; font-weight: 600;">
                        Credit Note
                    </div>
                </div>
            </div>
        `;
    });

    container.innerHTML = html;
    recalculateTotals();
}

window.onReturCheckboxChange = function () {
    recalculateTotals();
};

window.toggleOngkirPanel = function () {
    const panel = document.getElementById('boxOngkirPanel');
    const btn = document.getElementById('btnToggleOngkir');
    if (!panel) return;

    const isHidden = (panel.style.display === 'none' || !panel.style.display);
    panel.style.display = isHidden ? 'block' : 'none';

    if (btn) {
        btn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
        const labelSpan = btn.querySelector('span:first-child');
        if (labelSpan) {
            labelSpan.textContent = isHidden
                ? '- Sembunyikan Ongkos Kirim / Bongkar Muat'
                : '+ Tambah Ongkos Kirim / Bongkar Muat';
        }
    }

    if (isHidden) {
        const isTonase = document.getElementById('ongkirModeTonase')?.checked ?? true;
        const focusEl = isTonase
            ? document.getElementById('ongkirTarifPerKgInput')
            : document.getElementById('biayaOngkirInput');
        focusEl?.focus();
    }
};

window.toggleManualReturBox = function () {
    const box = document.getElementById('boxManualRetur');
    const btn = document.getElementById('btnToggleManualRetur');
    if (box) {
        const isHidden = (box.style.display === 'none' || !box.style.display);
        box.style.display = isHidden ? 'flex' : 'none';
        if (btn) {
            btn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
            const labelSpan = btn.querySelector('span:first-child');
            if (labelSpan) {
                labelSpan.textContent = isHidden
                    ? '- Sembunyikan Potongan Retur Manual'
                    : '+ Input Potongan Retur Manual (Opsional)';
            }
        }
        if (isHidden) {
            document.getElementById('potonganReturInput')?.focus();
        }
    }
};

/**
 * Hitung seluruh nilai akumulasi tagihan secara otomatis (Identik Logika PO Workstation)
 */
function recalculateTotals() {
    let totalQty = 0;
    let totalBruto = 0;

    const rows = document.querySelectorAll('.item-calc-row');
    rows.forEach(row => {
        const qty = parseDecimal(row.querySelector('.input-qty')?.value);
        const harga = parseDecimal(row.querySelector('.input-harga')?.value);
        totalQty += qty;
        totalBruto += (qty * harga);
    });

    // Kontrol Finansial Global Ringkasan (Identik PO)
    const diskonPersen = Math.min(100, Math.max(0, parseFloat(document.getElementById('global_diskon_persen')?.value) || 0));
    const potonganNominal = Math.max(0, parseFloat(document.getElementById('global_potongan_nominal')?.value) || 0);

    const globalPajakSelect = document.getElementById('global_pajak_id');
    const opt = globalPajakSelect ? globalPajakSelect.options[globalPajakSelect.selectedIndex] : null;
    const tarif = opt ? (parseFloat(opt.dataset.tarif) || 0) : 0;
    const sifat = opt ? (opt.dataset.sifat || 'TAMBAH') : 'TAMBAH';
    const isHeaderInc = document.getElementById('is_harga_termasuk_pajak')?.checked || false;

    const totalDiskon = totalBruto * (diskonPersen / 100);
    const totalPotongan = potonganNominal;
    const sumGrossAfterDiskon = Math.max(0, totalBruto - totalDiskon);

    let totalDpp = 0;
    let totalPpn = 0;
    let totalPpnAbs = 0;
    let totalNetto = 0;
    let includedRowCount = 0;

    rows.forEach(row => {
        const qty = parseDecimal(row.querySelector('.input-qty')?.value);
        const harga = parseDecimal(row.querySelector('.input-harga')?.value);
        const rowDiskonUnit = harga * (diskonPersen / 100);
        const rowHargaNetto = Math.max(0, harga - rowDiskonUnit);

        let rowPotongan = 0;
        if (totalPotongan > 0 && sumGrossAfterDiskon > 0) {
            const rowGross = qty * rowHargaNetto;
            rowPotongan = (rowGross / sumGrossAfterDiskon) * totalPotongan;
        }

        const grossRowTotal = Math.max(0, (qty * rowHargaNetto) - rowPotongan);

        const rowIncEl = row.querySelector('.item-include-tax');
        const rowIsInc = rowIncEl ? (rowIncEl.value === '1') : isHeaderInc;

        if (rowIsInc) {
            includedRowCount++;
        }

        let rowDpp = 0;
        let rowPpn = 0;
        let rowNetto = 0;

        if (tarif <= 0 || opt?.value === 'NON_PPN') {
            rowDpp = grossRowTotal;
            rowPpn = 0;
            rowNetto = grossRowTotal;
        } else if (rowIsInc) {
            if (sifat === 'POTONG') {
                rowDpp = grossRowTotal;
                rowPpn = Math.round((rowDpp * (tarif / 100)) * 10000) / 10000;
                rowNetto = grossRowTotal;
            } else {
                rowDpp = Math.round((grossRowTotal / (1 + tarif / 100)) * 10000) / 10000;
                rowPpn = Math.round((grossRowTotal - rowDpp) * 10000) / 10000;
                rowNetto = grossRowTotal;
            }
        } else {
            rowDpp = grossRowTotal;
            rowPpn = Math.round((rowDpp * (tarif / 100)) * 10000) / 10000;
            rowNetto = (sifat === 'POTONG') ? Math.max(0, rowDpp - rowPpn) : (rowDpp + rowPpn);
        }

        const inputDpp = row.querySelector('.input-dpp');
        if (inputDpp) inputDpp.value = rowDpp;
        const inputPpn = row.querySelector('.input-ppn');
        if (inputPpn) inputPpn.value = rowPpn;
        const inputDiskon = row.querySelector('.input-diskon-nominal');
        if (inputDiskon) inputDiskon.value = Math.round(qty * rowDiskonUnit);
        const inputDiskonPersen = row.querySelector('.input-diskon-persen');
        if (inputDiskonPersen) inputDiskonPersen.value = diskonPersen;
        const inputPot = row.querySelector('.input-potongan-item');
        if (inputPot) inputPot.value = Math.round(rowPotongan);
        const inputPajakId = row.querySelector('.input-pajak-id');
        if (inputPajakId) inputPajakId.value = (opt?.value !== 'NON_PPN' && opt?.value) ? opt.value : '';
        const inputPpnTipe = row.querySelector('.input-ppn-tipe');
        if (inputPpnTipe) inputPpnTipe.value = opt?.value || 'NON_PPN';

        const cellNetto = row.querySelector('.cell-netto');
        if (cellNetto) {
            cellNetto.textContent = 'Rp ' + Math.round(rowNetto).toLocaleString('id-ID');
        }

        totalDpp += rowDpp;
        totalPpn += (sifat === 'POTONG' ? -rowPpn : rowPpn);
        totalPpnAbs += rowPpn;
        totalNetto += rowNetto;
    });

    const globalPphSelect = document.getElementById('global_pph_pajak_id');
    const pphOpt = globalPphSelect ? globalPphSelect.options[globalPphSelect.selectedIndex] : null;
    const pphTarif = pphOpt ? (parseFloat(pphOpt.dataset.tarif) || 0) : 0;
    const pphJenis = pphOpt ? (pphOpt.dataset.code || pphOpt.value || 'NON_PPH') : 'NON_PPH';
    const totalPph = (pphOpt && pphOpt.value !== 'NON_PPH' && pphTarif > 0)
        ? Math.round((totalDpp * (pphTarif / 100)) * 100) / 100
        : 0;

    const inputPphJenis = document.getElementById('inputPphJenis');
    const inputPphPersen = document.getElementById('inputPphPersen');
    const inputTotalPph = document.getElementById('inputTotalPph');
    if (inputPphJenis) inputPphJenis.value = pphJenis;
    if (inputPphPersen) inputPphPersen.value = pphTarif;
    if (inputTotalPph) inputTotalPph.value = totalPph;

    // Hitung total potongan retur: akumulasi retur terpilih (Credit Note) + input manual (jika ada)
    let totalReturSelected = 0;
    document.querySelectorAll('input[name="retur_ids[]"]:checked').forEach(cb => {
        totalReturSelected += parseFloat(cb.getAttribute('data-nominal') || 0);
    });

    const manualRetur = parseFloat(document.getElementById('potonganReturInput')?.value || 0);
    const potonganRetur = totalReturSelected + manualRetur;
    const biayaOngkir = parseFloat(document.getElementById('biayaOngkirInput')?.value || 0);
    const grandTotal = Math.max(0, (totalNetto - potonganRetur) + biayaOngkir - totalPph);

    const uangMuka = parseFloat(document.getElementById('uangMukaNominalInput')?.value || 0);
    const sisaHutang = Math.max(0, grandTotal - uangMuka);
    updateDpWarningUi(uangMuka);

    // Update elemen sticky panel ringkasan
    const elQty = document.getElementById('summaryTotalQty');
    if (elQty) elQty.textContent = totalQty.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 4 });

    const elBruto = document.getElementById('summaryTotalBruto');
    const elDiskon = document.getElementById('summaryTotalDiskon');
    const elPotonganItem = document.getElementById('summaryTotalPotonganItem');
    const elDpp = document.getElementById('summaryTotalDpp');
    const elPpn = document.getElementById('summaryTotalPpn');
    const elRetur = document.getElementById('summaryPotonganRetur');
    const rowOngkir = document.getElementById('rowSummaryOngkir');
    const elOngkir = document.getElementById('summaryBiayaOngkir');
    const elGrand = document.getElementById('summaryGrandTotal');
    const rowUangMuka = document.getElementById('rowSummaryUangMuka');
    const elUangMuka = document.getElementById('summaryUangMukaNominal');
    const elSisaHutang = document.getElementById('summarySisaHutang');

    if (elBruto) elBruto.textContent = 'Rp ' + Math.round(totalBruto).toLocaleString('id-ID');
    if (elDiskon) elDiskon.textContent = totalDiskon > 0 ? ('- Rp ' + Math.round(totalDiskon).toLocaleString('id-ID')) : 'Rp 0';
    if (elPotonganItem) elPotonganItem.textContent = totalPotongan > 0 ? ('- Rp ' + Math.round(totalPotongan).toLocaleString('id-ID')) : '- Rp 0';
    if (elDpp) elDpp.textContent = 'Rp ' + Math.round(totalDpp).toLocaleString('id-ID');

    if (elPpn) {
        const allRowInclude = rows.length > 0 && includedRowCount === rows.length;
        const someRowInclude = includedRowCount > 0 && includedRowCount < rows.length;

        if (tarif <= 0 || opt?.value === 'NON_PPN' || totalPpnAbs === 0) {
            elPpn.textContent = 'Rp 0';
        } else if (allRowInclude || (rows.length === 0 && isHeaderInc)) {
            elPpn.innerHTML = 'Rp ' + Math.round(totalPpnAbs).toLocaleString('id-ID') + ' <small style="color: #64748b; font-size: 0.7rem; font-weight: 600;">(Termasuk)</small>';
        } else if (someRowInclude) {
            elPpn.innerHTML = 'Rp ' + Math.round(totalPpnAbs).toLocaleString('id-ID') + ' <small style="color: #64748b; font-size: 0.7rem; font-weight: 600;">(Sebagian Termasuk)</small>';
        } else {
            elPpn.textContent = (sifat === 'POTONG' ? '- Rp ' : '+ Rp ') + Math.round(totalPpnAbs).toLocaleString('id-ID');
        }
    }

    const elPph = document.getElementById('summaryTotalPph');
    if (elPph) {
        elPph.textContent = totalPph > 0
            ? ('- Rp ' + Math.round(totalPph).toLocaleString('id-ID'))
            : '- Rp 0';
    }

    const rowRetur = document.getElementById('rowSummaryRetur');
    if (rowRetur && elRetur) {
        if (potonganRetur > 0) {
            rowRetur.style.display = 'flex';
            elRetur.textContent = '- Rp ' + Math.round(potonganRetur).toLocaleString('id-ID');
        } else {
            rowRetur.style.display = 'none';
        }
    } else if (elRetur) {
        elRetur.textContent = potonganRetur > 0 ? '- Rp ' + Math.round(potonganRetur).toLocaleString('id-ID') : 'Rp 0';
    }
    
    if (rowOngkir && elOngkir) {
        if (biayaOngkir > 0) {
            rowOngkir.style.display = 'flex';
            elOngkir.textContent = '+ Rp ' + Math.round(biayaOngkir).toLocaleString('id-ID');
        } else {
            rowOngkir.style.display = 'none';
        }
    }

    if (elGrand) elGrand.textContent = 'Rp ' + Math.round(grandTotal).toLocaleString('id-ID');

    // Live KPI Widget Header (Identik PO Pembelian)
    const elTopGrand = document.getElementById('topLiveGrandTotal');
    if (elTopGrand) {
        elTopGrand.textContent = 'Rp ' + Math.round(grandTotal).toLocaleString('id-ID');
    }
    const elTopItems = document.getElementById('topLiveItemCount');
    if (elTopItems) {
        const rowCount = document.querySelectorAll('.item-calc-row').length;
        elTopItems.textContent = rowCount + ' Item';
    }

    if (rowUangMuka && elUangMuka) {
        if (uangMuka > 0) {
            rowUangMuka.style.display = 'flex';
            elUangMuka.textContent = '- Rp ' + Math.round(uangMuka).toLocaleString('id-ID');
        } else {
            rowUangMuka.style.display = 'none';
        }
    }

    if (elSisaHutang) {
        elSisaHutang.textContent = 'Rp ' + Math.round(sisaHutang).toLocaleString('id-ID');
    }
}

function clearHutangFieldError(el) {
    if (!el) return;
    el.classList.remove('is-invalid');
}

function markHutangFieldInvalid(el) {
    if (!el) return;
    el.classList.add('is-invalid');
    const onClear = function () {
        clearHutangFieldError(el);
        el.removeEventListener('input', onClear);
        el.removeEventListener('change', onClear);
        el.removeEventListener('click', onClear);
    };
    el.addEventListener('input', onClear);
    el.addEventListener('change', onClear);
    el.addEventListener('click', onClear);
}

function clearHutangValidationErrors() {
    const form = document.getElementById('formCreateHutang');
    if (!form) return;
    form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
}

function validateHutangForm() {
    clearHutangValidationErrors();
    const errors = [];
    const invalidFields = [];

    const supplierIdInput = document.getElementById('selectedSupplierIdInput');
    const supplierPlaceholder = document.getElementById('supplierPlaceholderBox');
    if (!supplierIdInput || !String(supplierIdInput.value || '').trim()) {
        errors.push('Mitra Supplier wajib dipilih.');
        if (supplierPlaceholder) {
            markHutangFieldInvalid(supplierPlaceholder);
            invalidFields.push(supplierPlaceholder);
        }
    }

    const tglTagihanInput = document.getElementById('tglTagihanInput');
    const tglTagihanVal = (tglTagihanInput?.value || '').trim();
    if (!tglTagihanVal) {
        errors.push('Tanggal Faktur wajib diisi.');
        if (tglTagihanInput) {
            markHutangFieldInvalid(tglTagihanInput);
            invalidFields.push(tglTagihanInput);
        }
    }

    const tglJatuhTempoInput = document.getElementById('tglJatuhTempoInput');
    const tglTempoVal = (tglJatuhTempoInput?.value || '').trim();
    if (!tglTempoVal) {
        errors.push('Tanggal Jatuh Tempo wajib diisi.');
        if (tglJatuhTempoInput) {
            markHutangFieldInvalid(tglJatuhTempoInput);
            invalidFields.push(tglJatuhTempoInput);
        }
    } else if (tglTagihanVal && tglTempoVal < tglTagihanVal) {
        errors.push('Tanggal Jatuh Tempo tidak boleh lebih awal dari Tanggal Faktur.');
        if (tglJatuhTempoInput) {
            markHutangFieldInvalid(tglJatuhTempoInput);
            invalidFields.push(tglJatuhTempoInput);
        }
    }

    const itemRows = document.querySelectorAll('#itemsTableBody .item-calc-row');
    if (selectedGrnIds.size === 0 || itemRows.length === 0) {
        errors.push('Minimal harus ada 1 dokumen GRN / item barang yang dipilih.');
        const grnCard = document.querySelector('.grn-selection-card');
        if (grnCard) {
            markHutangFieldInvalid(grnCard);
            invalidFields.push(grnCard);
        }
    } else {
        itemRows.forEach((row, idx) => {
            const rowNum = idx + 1;
            const qtyInput = row.querySelector('.item-qty');
            const hargaInput = row.querySelector('.item-harga');

            const qtyVal = parseDecimal(qtyInput ? qtyInput.value : 0);
            if (!qtyInput || isNaN(qtyVal) || qtyVal <= 0) {
                errors.push(`Baris #${rowNum}: Kuantitas item harus lebih dari 0.`);
                if (qtyInput) {
                    markHutangFieldInvalid(qtyInput);
                    invalidFields.push(qtyInput);
                }
            }

            const rawHarga = hargaInput ? String(hargaInput.value || '').trim() : '';
            const hargaVal = parseDecimal(rawHarga);
            if (!hargaInput || rawHarga === '' || isNaN(hargaVal) || hargaVal < 0) {
                errors.push(`Baris #${rowNum}: Harga satuan tidak boleh kosong atau negatif.`);
                if (hargaInput) {
                    markHutangFieldInvalid(hargaInput);
                    invalidFields.push(hargaInput);
                }
            }
        });
    }

    if (errors.length > 0) {
        if (typeof window.showErpToast === 'function') {
            window.showErpToast({
                type: 'warning',
                title: 'Data Belum Lengkap',
                message: 'Periksa kembali kolom wajib berikut sebelum menyimpan:',
                items: errors,
                duration: 7000
            });
        }

        if (invalidFields.length > 0) {
            const firstEl = invalidFields[0];
            try {
                firstEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                if (typeof firstEl.focus === 'function') {
                    firstEl.focus();
                }
            } catch (err) {}
        }
        return false;
    }

    return true;
}
window.validateHutangForm = validateHutangForm;

function formatRupiahSimple(val) {
    return 'Rp ' + Math.round(Number(val) || 0).toLocaleString('id-ID');
}

function updateSupplierDpUi() {
    const supplierId = document.getElementById('selectedSupplierIdInput')?.value;
    const infoBox = document.getElementById('supplierDpInfoBox');
    const balText = document.getElementById('supplierDpBalanceText');

    if (!infoBox || !balText) return;

    if (!supplierId) {
        infoBox.style.display = 'none';
        balText.textContent = 'Rp 0';
        updateDpWarningUi(0);
        return;
    }

    infoBox.style.display = 'flex';
    balText.textContent = formatRupiahSimple(currentSupplierDpBalance);
    const uangMuka = parseFloat(document.getElementById('uangMukaNominalInput')?.value || 0) || 0;
    updateDpWarningUi(uangMuka);
}

function updateDpWarningUi(uangMuka) {
    const warnBox = document.getElementById('dpWarningBox');
    const supplierId = document.getElementById('selectedSupplierIdInput')?.value;
    if (!warnBox) return;

    const nominal = parseFloat(uangMuka || 0) || 0;
    if (!supplierId || nominal <= 0) {
        warnBox.style.display = 'none';
        warnBox.textContent = '';
        return;
    }

    if (currentSupplierDpBalance > 0 && nominal > currentSupplierDpBalance) {
        warnBox.style.display = 'block';
        warnBox.textContent = `Nominal DP (${formatRupiahSimple(nominal)}) melebihi saldo DP terdeteksi (${formatRupiahSimple(currentSupplierDpBalance)}). Pastikan pencatatan BKK Uang Muka (1122) sudah sesuai.`;
    } else if (currentSupplierDpBalance <= 0) {
        warnBox.style.display = 'block';
        warnBox.textContent = 'Tidak ada catatan BKK Uang Muka (1122) yang terdeteksi untuk supplier ini. Pastikan saldo DP awal/manual memang tersedia.';
    } else {
        warnBox.style.display = 'none';
        warnBox.textContent = '';
    }
}

function showHutangDraftBadge(savedAt) {
    const badge = document.getElementById('hutangDraftBadge');
    const text = document.getElementById('hutangDraftBadgeText');
    if (badge) badge.classList.remove('is-hidden');
    if (text && savedAt) {
        try {
            const timeStr = new Date(savedAt).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            text.textContent = `Draft ${timeStr}`;
        } catch (e) {
            text.textContent = 'Draft Tersimpan';
        }
    }
}

function clearHutangDraft() {
    clearTimeout(hutangDraftDebounceTimer);
    try {
        localStorage.removeItem(HUTANG_GRN_DRAFT_KEY);
    } catch (e) {}
    document.getElementById('hutangDraftBadge')?.classList.add('is-hidden');
    document.getElementById('hutangDraftRestoreBanner')?.classList.add('is-hidden');
}

function saveHutangDraftNow() {
    if (window.appConfig?.isEditMode || isRestoringHutangDraft || isSubmittingHutangForm) return;
    try {
        const now = Date.now();
        const payload = {
            supplier_id: document.getElementById('selectedSupplierIdInput')?.value || '',
            supplier_name: document.getElementById('activeSupplierName')?.textContent?.trim() || '',
            supplier_code: document.getElementById('activeSupplierCode')?.textContent?.trim() || '',
            tgl_tagihan: document.getElementById('tglTagihanInput')?.value || '',
            top_hari: document.getElementById('topHariInput')?.value || '',
            tgl_jatuh_tempo: document.getElementById('tglJatuhTempoInput')?.value || '',
            no_faktur_supplier: document.getElementById('noFakturSupplierInput')?.value || '',
            no_surat_jalan_supplier: document.getElementById('noSuratJalanInput')?.value || '',
            no_faktur_pajak: document.getElementById('noFakturPajakInput')?.value || '',
            selected_terima_ids: Array.from(selectedGrnIds),
            diskon_persen: document.getElementById('global_diskon_persen')?.value || '0',
            total_potongan_item: document.getElementById('global_potongan_nominal')?.value || '0',
            pajak_id: document.getElementById('global_pajak_id')?.value || '',
            pph_pajak_id: document.getElementById('global_pph_pajak_id')?.value || '',
            biaya_ongkir: document.getElementById('biayaOngkirInput')?.value || '0',
            uang_muka_nominal: document.getElementById('uangMukaNominalInput')?.value || '0',
            catatan: document.getElementById('catatan')?.value || '',
            saved_at: now
        };
        localStorage.setItem(HUTANG_GRN_DRAFT_KEY, JSON.stringify(payload));
        showHutangDraftBadge(now);
    } catch (e) {}
}

function scheduleSaveHutangDraft() {
    if (window.appConfig?.isEditMode || isRestoringHutangDraft || isSubmittingHutangForm) return;
    clearTimeout(hutangDraftDebounceTimer);
    hutangDraftDebounceTimer = setTimeout(saveHutangDraftNow, 350);
}

function restoreHutangDraft() {
    if (window.appConfig?.isEditMode || window.appConfig?.hasOldServerInput) return false;
    try {
        const raw = localStorage.getItem(HUTANG_GRN_DRAFT_KEY);
        if (!raw) return false;
        const draft = JSON.parse(raw);
        if (!draft || typeof draft !== 'object') return false;

        isRestoringHutangDraft = true;

        const setVal = (id, val, markManual = false) => {
            if (val === undefined || val === null) return;
            const el = document.getElementById(id);
            if (!el) return;
            el.value = val;
            if (markManual && String(val).trim() !== '' && String(val) !== '0') {
                el.dataset.manualEdited = 'true';
            }
        };

        setVal('tglTagihanInput', draft.tgl_tagihan);
        setVal('topHariInput', draft.top_hari);
        setVal('tglJatuhTempoInput', draft.tgl_jatuh_tempo);
        setVal('noFakturSupplierInput', draft.no_faktur_supplier);
        setVal('noSuratJalanInput', draft.no_surat_jalan_supplier);
        setVal('noFakturPajakInput', draft.no_faktur_pajak);
        setVal('global_diskon_persen', draft.diskon_persen, true);
        setVal('global_potongan_nominal', draft.total_potongan_item, true);
        setVal('global_pajak_id', draft.pajak_id, true);
        setVal('global_pph_pajak_id', draft.pph_pajak_id, true);
        setVal('biayaOngkirInput', draft.biaya_ongkir);
        setVal('uangMukaNominalInput', draft.uang_muka_nominal);
        setVal('catatan', draft.catatan);

        if (parseFloat(draft.biaya_ongkir || 0) > 0) {
            const boxOngkir = document.getElementById('boxOngkirPanel');
            if (boxOngkir) boxOngkir.style.display = 'block';
        }

        const suppIdInput = document.getElementById('selectedSupplierIdInput');
        if (draft.supplier_id && suppIdInput && !suppIdInput.value) {
            suppIdInput.value = draft.supplier_id;
            const ph = document.getElementById('supplierPlaceholderBox');
            const card = document.getElementById('supplierActiveCard');
            const nameEl = document.getElementById('activeSupplierName');
            const codeEl = document.getElementById('activeSupplierCode');
            if (ph) ph.style.display = 'none';
            if (card) card.style.display = 'flex';
            if (nameEl && draft.supplier_name) nameEl.textContent = draft.supplier_name;
            if (codeEl && draft.supplier_code) codeEl.textContent = draft.supplier_code;

            if (Array.isArray(draft.selected_terima_ids) && draft.selected_terima_ids.length > 0 && preselectedTerimaIds.length === 0) {
                preselectedTerimaIds = draft.selected_terima_ids
                    .map(id => parseInt(id, 10))
                    .filter(id => !isNaN(id) && id > 0);
            }
        }

        const banner = document.getElementById('hutangDraftRestoreBanner');
        const bannerText = document.getElementById('hutangDraftRestoreText');
        if (banner) banner.classList.remove('is-hidden');
        if (bannerText && draft.saved_at) {
            try {
                const timeStr = new Date(draft.saved_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
                bannerText.textContent = `Draft pengisian Faktur Pembelian dipulihkan otomatis (disimpan pukul ${timeStr}).`;
            } catch (e) {}
        }
        showHutangDraftBadge(draft.saved_at);

        isRestoringHutangDraft = false;
        return true;
    } catch (e) {
        isRestoringHutangDraft = false;
        return false;
    }
}

window.discardHutangDraft = function () {
    clearHutangDraft();
    const form = document.getElementById('formCreateHutang');
    if (form) {
        form.reset();
    }
    const suppIdInput = document.getElementById('selectedSupplierIdInput');
    if (suppIdInput) suppIdInput.value = '';
    const ph = document.getElementById('supplierPlaceholderBox');
    const card = document.getElementById('supplierActiveCard');
    if (ph) ph.style.display = 'flex';
    if (card) card.style.display = 'none';
    selectedGrnIds.clear();
    preselectedTerimaIds = [];
    hasAppliedPreselectedGrn = false;
    loadUnbilledGrn('');
    recalculateTotals();
    if (typeof window.showErpToast === 'function') {
        window.showErpToast({
            type: 'info',
            title: 'Draft Dibuang',
            message: 'Draft faktur pembelian di browser berhasil dibuang.',
            duration: 3500
        });
    }
};

window.dismissHutangDraftBanner = function () {
    document.getElementById('hutangDraftRestoreBanner')?.classList.add('is-hidden');
};

document.addEventListener('DOMContentLoaded', function () {
    if (window.appConfig && !window.appConfig.isEditMode && !window.appConfig.hasOldServerInput) {
        const draftIds = [
            'tglTagihanInput', 'topHariInput', 'tglJatuhTempoInput',
            'noFakturSupplierInput', 'noSuratJalanInput', 'noFakturPajakInput',
            'global_diskon_persen', 'global_potongan_nominal', 'global_pajak_id',
            'global_pph_pajak_id', 'biayaOngkirInput', 'uangMukaNominalInput', 'catatan'
        ];
        draftIds.forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', scheduleSaveHutangDraft);
                el.addEventListener('change', scheduleSaveHutangDraft);
            }
        });
        document.getElementById('grnTbodyContainer')?.addEventListener('change', scheduleSaveHutangDraft);
    }

    const inputRemoveLampiran = document.getElementById('inputRemoveLampiran');
    const btnRemoveLampiran = document.getElementById('btnRemoveLampiran');
    const existingLampiranLink = document.getElementById('existingLampiranLink');
    const lampiranRemoveBadge = document.getElementById('lampiranRemoveBadge');
    const lampiranInput = document.getElementById('lampiranInput');

    if (inputRemoveLampiran && btnRemoveLampiran) {
        const setRemoveLampiranState = function (shouldRemove) {
            inputRemoveLampiran.value = shouldRemove ? '1' : '0';
            existingLampiranLink?.classList.toggle('is-marked-delete', shouldRemove);
            lampiranRemoveBadge?.classList.toggle('is-hidden', !shouldRemove);
            btnRemoveLampiran.classList.toggle('is-active', shouldRemove);
            btnRemoveLampiran.textContent = shouldRemove ? 'Batalkan Hapus' : 'Hapus Lampiran';
            if (shouldRemove && lampiranInput) {
                lampiranInput.value = '';
            }
        };

        btnRemoveLampiran.addEventListener('click', function () {
            setRemoveLampiranState(inputRemoveLampiran.value !== '1');
        });

        lampiranInput?.addEventListener('change', function () {
            if (lampiranInput.files && lampiranInput.files.length > 0) {
                setRemoveLampiranState(false);
            }
        });
    }
});
