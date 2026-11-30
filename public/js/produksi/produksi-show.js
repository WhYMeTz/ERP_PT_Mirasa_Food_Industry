/**
 * JavaScript Detail Produksi Harian (Show)
 * Path: public/js/produksi/produksi-show.js
 * PT Mirasa Food Industry
 */

/**
 * Tab Navigation Controls
 */
function switchProdTab(tabName, event) {
    if (event) {
        event.preventDefault();
    }
    
    // Update tab buttons
    const buttons = document.querySelectorAll('.prod-tab-btn');
    buttons.forEach(btn => {
        if (btn.getAttribute('data-tab') === tabName) {
            btn.classList.add('active');
        } else {
            btn.classList.remove('active');
        }
    });

    // Update tab panes
    const panes = document.querySelectorAll('.prod-tab-pane');
    panes.forEach(pane => {
        if (pane.id === 'pane-' + tabName) {
            pane.classList.add('active');
        } else {
            pane.classList.remove('active');
        }
    });

    // Update URL hash without jumping
    if (history.replaceState) {
        history.replaceState(null, null, '#' + tabName);
    }
}
window.switchProdTab = switchProdTab;

document.addEventListener('DOMContentLoaded', function() {
    // Add click listeners to buttons
    document.querySelectorAll('.prod-tab-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            const tab = this.getAttribute('data-tab');
            if (tab) {
                switchProdTab(tab, e);
            }
        });
    });

    // Check hash on load
    const hash = window.location.hash.replace('#', '');
    if (hash && ['output', 'biaya', 'audit'].includes(hash)) {
        switchProdTab(hash);
    } else if (hash === 'assign-batch') {
        openModalAssignBatch();
    }
});

function updateLiveStickerCard(kartonNum) {
    const el = document.getElementById('previewStickerKartonNo');
    if (el && kartonNum) {
        el.textContent = kartonNum;
    }
}

/**
 * Modal Assign Batch (Buffer Stock - Adaptif: WIP Curah vs Karton IFM)
 */
let currentAssignMode = 'curah'; // 'curah' | 'ifm'
let currentCurahBatchType = 'tanggal'; // 'tanggal' | 'custom'

function setCurahBatchType(type) {
    currentCurahBatchType = type;
    const typeInput = document.getElementById('assign_batch_type');
    if (typeInput) typeInput.value = type;

    const btnTanggal = document.getElementById('btnTabCurahTanggal');
    const btnCustom = document.getElementById('btnTabCurahCustom');
    const wrapTanggal = document.getElementById('fieldCurahTanggalWrap');
    const wrapCustom = document.getElementById('fieldCurahCustomWrap');

    if (type === 'tanggal') {
        if (btnTanggal) {
            btnTanggal.style.border = '1.5px solid #0284c7';
            btnTanggal.style.background = '#e0f2fe';
            btnTanggal.style.color = '#0369a1';
            btnTanggal.style.fontWeight = '700';
        }
        if (btnCustom) {
            btnCustom.style.border = '1.5px solid #cbd5e1';
            btnCustom.style.background = '#ffffff';
            btnCustom.style.color = '#64748b';
            btnCustom.style.fontWeight = '600';
        }
        if (wrapTanggal) wrapTanggal.style.display = 'block';
        if (wrapCustom) wrapCustom.style.display = 'none';
    } else {
        if (btnCustom) {
            btnCustom.style.border = '1.5px solid #0284c7';
            btnCustom.style.background = '#e0f2fe';
            btnCustom.style.color = '#0369a1';
            btnCustom.style.fontWeight = '700';
        }
        if (btnTanggal) {
            btnTanggal.style.border = '1.5px solid #cbd5e1';
            btnTanggal.style.background = '#ffffff';
            btnTanggal.style.color = '#64748b';
            btnTanggal.style.fontWeight = '600';
        }
        if (wrapTanggal) wrapTanggal.style.display = 'none';
        if (wrapCustom) wrapCustom.style.display = 'block';
    }

    calculateAssignBatchPreview();
}
window.setCurahBatchType = setCurahBatchType;

/**
 * Buka modal assign batch spesifik untuk 1 baris produk output
 */
function openModalAssignBatchItem(outputId, barangNm, barangCd, satuanCd, qty, isIfm, bentuk) {
    const modal = document.getElementById('modalAssignBatch');
    if (!modal) return;

    const data = window.produksiData || {};
    const docNoEl = document.getElementById('assignBatchDocNo');
    const form = document.getElementById('formAssignBatch');
    const outputIdInput = document.getElementById('assign_output_id');

    const productNmEl = document.getElementById('assignProductNm');
    const productCdEl = document.getElementById('assignProductCd');
    const productBadgeEl = document.getElementById('assignProductBadge');

    const sectionCurah = document.getElementById('sectionAssignCurah');
    const sectionIfm = document.getElementById('sectionAssignIfm');
    const modalTitle = document.getElementById('assignModalTitle');

    if (docNoEl) docNoEl.textContent = data.no || '-';
    if (form && data.assignBatchUrl) form.action = data.assignBatchUrl;
    if (outputIdInput) outputIdInput.value = outputId || '';

    if (productNmEl) productNmEl.textContent = barangNm || 'Produk';
    if (productCdEl) productCdEl.textContent = barangCd || '-';

    const fmtQty = Number(qty || 0).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
    if (productBadgeEl) {
        productBadgeEl.textContent = `${fmtQty} ${satuanCd || 'KG'}` + (bentuk === 'curah' ? ' (Curah)' : '');
    }

    // Tentukan apakah produk ini IFM Karton atau Curah
    currentAssignMode = (isIfm && bentuk !== 'curah') ? 'ifm' : 'curah';

    if (currentAssignMode === 'ifm') {
        if (modalTitle) modalTitle.textContent = 'Terbitkan Nomor Batch Karton IFM';
        if (sectionCurah) sectionCurah.style.display = 'none';
        if (sectionIfm) sectionIfm.style.display = 'block';

        const qtyDisplay = document.getElementById('assign_qty_karton_display');
        const qtyInput = document.getElementById('assign_qty_karton');
        const numQty = parseInt(qty) || (data.qtyKarton || 0);
        if (qtyDisplay) qtyDisplay.value = numQty + ' Box';
        if (qtyInput) qtyInput.value = numQty;

        const typeInput = document.getElementById('assign_batch_type');
        if (typeInput) typeInput.value = 'ifm';
    } else {
        if (modalTitle) modalTitle.textContent = 'Terbitkan Nomor Batch Curah';
        if (sectionCurah) sectionCurah.style.display = 'block';
        if (sectionIfm) sectionIfm.style.display = 'none';

        // Set default tanggal batch dari tgl dokumen
        const tglBatchInput = document.getElementById('assign_tgl_batch');
        if (tglBatchInput && data.tglProduksi) {
            tglBatchInput.value = data.tglProduksi;
        }

        setCurahBatchType('tanggal');
    }

    calculateAssignBatchPreview();
    modal.style.display = 'flex';
}
window.openModalAssignBatchItem = openModalAssignBatchItem;

/**
 * Buka modal untuk produk pending pertama (dari banner atas / tombol cepat)
 */
function openModalAssignBatchFirstPending() {
    const firstPendingBtn = document.querySelector('.btn-assign-batch-item');
    if (firstPendingBtn) {
        firstPendingBtn.click();
    } else {
        openModalAssignBatch();
    }
}
window.openModalAssignBatchFirstPending = openModalAssignBatchFirstPending;

function openModalAssignBatch() {
    const firstPendingBtn = document.querySelector('.btn-assign-batch-item');
    if (firstPendingBtn) {
        firstPendingBtn.click();
        return;
    }

    const data = window.produksiData || {};
    openModalAssignBatchItem(null, 'Hasil Produksi', '-', 'KG', data.qtyKarton || 0, data.isIfm || false, (data.qtyKarton > 0 ? 'karton' : 'curah'));
}
window.openModalAssignBatch = openModalAssignBatch;

function closeModalAssignBatch() {
    const modal = document.getElementById('modalAssignBatch');
    if (modal) {
        modal.style.display = 'none';
    }
}
window.closeModalAssignBatch = closeModalAssignBatch;

function calculateAssignBatchPreview() {
    const liveBatchText = document.getElementById('assignLiveBatchText');
    const liveExpDate = document.getElementById('assignLiveExpDate');
    const badgeRentang = document.getElementById('assignBadgeRentang');

    if (currentAssignMode === 'ifm') {
        const tglInput = document.getElementById('assign_tgl_keberangkatan');
        const shiftSelect = document.getElementById('assign_shift_cd');
        const awalInput = document.getElementById('assign_no_karton_awal');
        const qtyInput = document.getElementById('assign_qty_karton');

        const tgl = tglInput?.value || '';
        const shift = shiftSelect?.value || 'A';
        const noAwal = parseInt(awalInput?.value) || 1;
        const qty = parseInt(qtyInput?.value) || 0;
        const noAkhir = qty > 0 ? (noAwal + qty - 1) : noAwal;

        const padAwal = String(noAwal).padStart(4, '0');
        const padAkhir = String(noAkhir).padStart(4, '0');
        const batchCode = `${shift}${padAwal} - ${shift}${padAkhir}`;

        if (liveBatchText) liveBatchText.textContent = batchCode;
        if (badgeRentang) badgeRentang.textContent = `${qty} Karton (No. ${padAwal} s/d ${padAkhir})`;

        if (tgl && liveExpDate) {
            const d = new Date(tgl);
            if (!isNaN(d.getTime())) {
                d.setMonth(d.getMonth() + 6);
                const expDay = String(d.getDate()).padStart(2, '0');
                const expMonth = String(d.getMonth() + 1).padStart(2, '0');
                const expYear = d.getFullYear();
                liveExpDate.textContent = `${expDay}/${expMonth}/${expYear} (+6 Bulan)`;
            }
        }
    } else {
        // Mode Curah
        let batchCode = '-';
        let baseDateStr = '';

        if (currentCurahBatchType === 'custom') {
            const customInput = document.getElementById('assign_custom_batch_no');
            batchCode = customInput?.value?.trim() || '-';
            if (badgeRentang) badgeRentang.textContent = 'Kode Lot Khusus';
        } else {
            const tglBatchInput = document.getElementById('assign_tgl_batch');
            baseDateStr = tglBatchInput?.value || '';
            if (baseDateStr) {
                const parts = baseDateStr.split('-');
                if (parts.length === 3) {
                    batchCode = `${parts[2]} ${parts[1]} ${parts[0]}`; // DD MM YYYY
                }
            }
            if (badgeRentang) badgeRentang.textContent = 'Format Tanggal Murni PT Mirasa';
        }

        if (liveBatchText) liveBatchText.textContent = batchCode;

        // Hitung exp date curah (+12 bulan)
        const expInput = document.getElementById('assign_exp_date_curah');
        if (baseDateStr && (!expInput?.value || expInput.dataset.autoSet !== 'manual')) {
            const d = new Date(baseDateStr);
            if (!isNaN(d.getTime())) {
                d.setMonth(d.getMonth() + 12);
                const expY = d.getFullYear();
                const expM = String(d.getMonth() + 1).padStart(2, '0');
                const expD = String(d.getDate()).padStart(2, '0');
                if (expInput) {
                    expInput.value = `${expY}-${expM}-${expD}`;
                }
            }
        }

        const expVal = expInput?.value || '';
        if (expVal && liveExpDate) {
            const parts = expVal.split('-');
            if (parts.length === 3) {
                liveExpDate.textContent = `${parts[2]}/${parts[1]}/${parts[0]} (+12 Bulan)`;
            }
        }
    }
}
window.calculateAssignBatchPreview = calculateAssignBatchPreview;

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeModalAssignBatch();
    }
});

