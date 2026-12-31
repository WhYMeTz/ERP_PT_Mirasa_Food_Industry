/**
 * Transfer Antar-Gudang Create JS
 * ERP PT Mirasa Food Industry
 * Fitur: Filter Kategori (Bahan Baku, Bahan Penolong, WIP, FG),
 * Desain Cepat Batch Picker, Quick Max Button, dan Modal Katalog Stok.
 */

let availableBatches = [];
let rowIndexCounter = 0;
let currentCategoryFilter = 'ALL';
let currentSearchQuery = '';
let isTransferFormSubmitting = false;
let serverIsCrossEntity = false;

// State untuk Modal Picker
let modalCategoryFilter = 'ALL';
let modalSearchQuery = '';

document.addEventListener('DOMContentLoaded', function() {
    const asalSelect = document.getElementById('gudang_asal_id');
    if (asalSelect && asalSelect.value) {
        fetchAvailableBatches(asalSelect.value);
    }

    const tujuanSelect = document.getElementById('gudang_tujuan_id');
    if (tujuanSelect) {
        tujuanSelect.addEventListener('change', function() {
            updateCrossEntityState();
            updateLiveSummary();
        });
    }

    updateCrossEntityState();

    document.querySelectorAll('input[name="is_transit"]').forEach(radio => {
        radio.addEventListener('change', updateLiveSummary);
    });

    updateLiveSummary();

    const formTransfer = document.getElementById('formTransfer');
    if (formTransfer) {
        formTransfer.addEventListener('submit', function(e) {
            if (isTransferFormSubmitting) {
                e.preventDefault();
                return false;
            }

            const validation = validateTransferForm();
            if (!validation.isValid) {
                e.preventDefault();

                if (validation.errors.length === 1) {
                    showTransferToast(validation.errors[0], 'error');
                } else {
                    showTransferToast({
                        type: 'error',
                        title: `Terdapat ${validation.errors.length} data yang perlu diperiksa:`,
                        items: validation.errors,
                        duration: 7000
                    });
                }

                if (validation.errors.length > 1 || typeof window.showErpToast !== 'function') {
                    showTransferFormAlert(validation.errors);
                }

                if (validation.firstErrorElement) {
                    validation.firstErrorElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    try {
                        validation.firstErrorElement.focus({ preventScroll: true });
                    } catch (err) {
                        try { validation.firstErrorElement.focus(); } catch (e2) {}
                    }
                }
                return false;
            }

            setTransferSubmitLoading(true);
            return true;
        });
    }
});

function resolveBatchGrade(batch) {
    if (batch && batch.grade_cd !== undefined && batch.grade_cd !== null && String(batch.grade_cd).trim() !== '') {
        const raw = String(batch.grade_cd).trim().toUpperCase();
        if (raw === 'NON_GRADE' || raw === 'NON GRADE') return 'NON-GRADE';
        return raw;
    }
    return 'NON-GRADE';
}

function getBatchCompositeKey(barangId, batchNo, gradeCd) {
    return `${String(barangId || '').trim()}|${String(batchNo || '').trim()}|${String(gradeCd || 'NON-GRADE').trim().toUpperCase()}`;
}

function escapeHtmlAttr(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function showTransferToast(message, type = 'warning') {
    if (typeof window.showErpToast !== 'function') return;

    if (message && typeof message === 'object' && !Array.isArray(message)) {
        window.showErpToast(message);
        return;
    }

    const resolvedType = type || 'warning';
    const title = resolvedType === 'error'
        ? 'Terjadi Kesalahan'
        : (resolvedType === 'success' ? 'Berhasil' : 'Perhatian');

    if (Array.isArray(message)) {
        window.showErpToast({
            type: resolvedType,
            title: `Terdapat ${message.length} data yang perlu diperiksa:`,
            items: message,
            duration: 7000
        });
        return;
    }

    window.showErpToast({
        type: resolvedType,
        title: title,
        message: String(message || ''),
        duration: 5000
    });
}

function showTransferFormAlert(errorsOrMessage) {
    const banner = document.getElementById('transferFormAlert') || document.getElementById('transferClientErrorBanner');
    if (!banner) return;

    if (Array.isArray(errorsOrMessage) && errorsOrMessage.length > 1) {
        const itemsHtml = errorsOrMessage.map(err => `<li>${escapeHtmlAttr(err)}</li>`).join('');
        banner.style.display = 'block';
        banner.innerHTML = `
            <div class="transfer-alert-heading">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="transfer-alert-icon" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>Mohon periksa kembali formulir transfer antar-gudang:</span>
            </div>
            <ul class="transfer-alert-list">${itemsHtml}</ul>
        `;
    } else {
        const singleMsg = Array.isArray(errorsOrMessage) ? (errorsOrMessage[0] || '') : String(errorsOrMessage || '');
        banner.style.display = 'flex';
        banner.innerHTML = `
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="transfer-alert-icon" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <div class="transfer-alert-text">${escapeHtmlAttr(singleMsg)}</div>
        `;
    }
}

function clearTransferFieldError(el) {
    if (!el || !el.classList) return;
    el.classList.remove('is-invalid');
}

function applyTransferFieldError(el) {
    if (!el || !el.classList) return;
    el.classList.add('is-invalid');

    if (el.dataset && el.dataset.transferClearBound !== '1') {
        el.dataset.transferClearBound = '1';
        const clearHandler = function () {
            clearTransferFieldError(el);
        };
        el.addEventListener('input', clearHandler);
        el.addEventListener('change', clearHandler);
    }
}

function clearAllTransferValidationErrors() {
    const banner = document.getElementById('transferFormAlert') || document.getElementById('transferClientErrorBanner');
    if (banner) {
        banner.style.display = 'none';
        banner.innerHTML = '';
    }
    document.querySelectorAll('#formTransfer .is-invalid, .is-invalid').forEach(el => {
        el.classList.remove('is-invalid');
    });
}

function setTransferSubmitLoading(isLoading) {
    const btn = document.getElementById('btnSubmitTransfer');
    if (isLoading) {
        isTransferFormSubmitting = true;
        if (btn) {
            btn.disabled = true;
            btn.classList.add('is-loading');
            if (!btn.dataset.originalHtml) {
                btn.dataset.originalHtml = btn.innerHTML;
            }
            btn.innerHTML = `
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24" style="animation: transferSpin 1s linear infinite; display: inline-block;" aria-hidden="true">
                    <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Menyimpan &amp; Memproses...</span>
            `;
        }
    } else {
        isTransferFormSubmitting = false;
        if (btn) {
            btn.disabled = false;
            btn.classList.remove('is-loading');
            if (btn.dataset.originalHtml) {
                btn.innerHTML = btn.dataset.originalHtml;
            }
        }
    }
}

function showTransferValidationError(message, targetEl = null, type = 'warning') {
    showTransferFormAlert(message);

    const banner = document.getElementById('transferFormAlert') || document.getElementById('transferClientErrorBanner');
    if (banner) {
        banner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    if (targetEl) {
        applyTransferFieldError(targetEl);
    }

    showTransferToast(message, type);
}

function clearTransferValidationError() {
    clearAllTransferValidationErrors();
}

function getExistingCompositeKeys(excludeRowIdx = null) {
    const keys = new Set();
    const rows = document.querySelectorAll('#itemsBody tr');
    rows.forEach(row => {
        const rowId = row.id ? row.id.replace('itemRow_', '') : '';
        if (excludeRowIdx !== null && String(rowId) === String(excludeRowIdx)) return;

        const barangInput = row.querySelector('input[name*="[barang_id]"]');
        const batchSelect = row.querySelector('.select-batch');
        const gradeInput = row.querySelector('input[name*="[grade_cd]"]');

        const barangId = barangInput ? barangInput.value : '';
        const batchNo = batchSelect ? batchSelect.value : '';
        const gradeCd = gradeInput && gradeInput.value ? gradeInput.value : 'NON-GRADE';

        if (barangId && batchNo) {
            keys.add(getBatchCompositeKey(barangId, batchNo, gradeCd));
        }
    });
    return keys;
}

function validateTransferForm() {
    clearAllTransferValidationErrors();

    const errors = [];
    let firstErrorElement = null;

    function markError(el, message) {
        if (el) {
            applyTransferFieldError(el);
            if (!firstErrorElement) {
                firstErrorElement = el;
            }
        }
        errors.push(message);
    }

    // 1. Validasi Gudang Asal
    const asalSelect = document.getElementById('gudang_asal_id');
    const asalVal = asalSelect ? String(asalSelect.value || '').trim() : '';
    if (!asalVal) {
        markError(asalSelect, 'Gudang Asal (Pengirim) wajib dipilih.');
    }

    // 2. Validasi Gudang Tujuan (wajib & tidak boleh sama dengan Gudang Asal)
    const tujuanSelect = document.getElementById('gudang_tujuan_id');
    const tujuanVal = tujuanSelect ? String(tujuanSelect.value || '').trim() : '';
    if (!tujuanVal) {
        markError(tujuanSelect, 'Gudang Tujuan (Penerima) wajib dipilih.');
    } else if (asalVal && tujuanVal === asalVal) {
        markError(tujuanSelect, 'Gudang Tujuan tidak boleh sama dengan Gudang Asal.');
    }

    // 3. Validasi Tanggal Mutasi
    const tglInput = document.getElementById('transfer_tgl');
    const tglVal = tglInput ? String(tglInput.value || '').trim() : '';
    if (!tglVal) {
        markError(tglInput, 'Tanggal Mutasi wajib diisi.');
    }

    // 4-6. Validasi Baris Item Transfer
    const rows = document.querySelectorAll('#itemsBody tr');
    const seenKeys = new Map();
    let validItemCount = 0;

    if (rows.length === 0) {
        errors.push('Minimal harus ada 1 baris barang dengan barang dan batch terpilih.');
    } else {
        rows.forEach((row, idx) => {
            const rowNum = idx + 1;
            const barangSelect = row.querySelector('.select-barang');
            const barangInput = row.querySelector('input[name*="[barang_id]"]');
            const batchSelect = row.querySelector('.select-batch');
            const gradeInput = row.querySelector('input[name*="[grade_cd]"]');
            const qtyInput = row.querySelector('input[name*="[qty_transfer]"]');

            const barangId = String((barangInput && barangInput.value) || (barangSelect && barangSelect.value) || '').trim();
            const batchNo = batchSelect ? String(batchSelect.value || '').trim() : '';
            const gradeCd = gradeInput && gradeInput.value ? String(gradeInput.value).trim() : 'NON-GRADE';

            if (!barangId) {
                markError(barangSelect || barangInput, `Baris #${rowNum}: Barang asal wajib dipilih.`);
            }

            if (!batchNo) {
                markError(batchSelect, `Baris #${rowNum}: Nomor batch stok wajib dipilih.`);
            }

            if (barangId && batchNo) {
                validItemCount++;
                const key = getBatchCompositeKey(barangId, batchNo, gradeCd);
                if (seenKeys.has(key)) {
                    const firstRowNum = seenKeys.get(key);
                    markError(
                        batchSelect,
                        `Baris #${rowNum}: Duplikasi batch ${batchNo} (Grade ${gradeCd}) dengan baris #${firstRowNum}. Gabungkan kuantitasnya dalam satu baris.`
                    );
                    if (barangSelect) applyTransferFieldError(barangSelect);
                } else {
                    seenKeys.set(key, rowNum);
                }
            }

            const rawQty = qtyInput ? String(qtyInput.value || '').trim() : '';
            const qty = parseFloat(rawQty);
            if (!qtyInput || rawQty === '' || isNaN(qty) || qty <= 0) {
                markError(qtyInput, `Baris #${rowNum}: Qty ditransfer wajib diisi angka lebih dari 0.`);
            } else if (batchNo && batchSelect) {
                const selectedOpt = batchSelect.options[batchSelect.selectedIndex];
                const sisaAttr = selectedOpt ? selectedOpt.getAttribute('data-sisa') : null;
                const sisaQty = sisaAttr !== null && sisaAttr !== '' ? parseFloat(sisaAttr) : parseFloat(qtyInput.max || '');
                if (!isNaN(sisaQty) && qty > sisaQty) {
                    markError(qtyInput, `Baris #${rowNum}: Qty ditransfer (${qty}) melebihi sisa stok batch (${sisaQty}).`);
                }
            }
        });

        if (validItemCount === 0 && errors.length === 0) {
            errors.push('Minimal harus ada 1 baris item dengan barang dan batch terpilih.');
        }
    }

    return {
        isValid: errors.length === 0,
        errors: errors,
        firstErrorElement: firstErrorElement
    };
}

function validateTransferRowsBeforeSubmit() {
    const result = validateTransferForm();
    return result.isValid ? null : result.errors[0];
}

/**
 * Pengelompokan Kategori Barang
 */
function getCategoryGroup(batch) {
    const cd = (batch.barang && batch.barang.jenis_barang && batch.barang.jenis_barang.jenis_barang_cd)
        ? batch.barang.jenis_barang.jenis_barang_cd.toUpperCase()
        : '';

    if (['RAW', 'BB'].includes(cd)) return 'BAHAN_BAKU';
    if (['BP', 'PACK', 'SUPP'].includes(cd)) return 'BAHAN_PENOLONG';
    if (['WIP'].includes(cd)) return 'WIP';
    if (['FG'].includes(cd)) return 'FG';
    return 'LAINNYA';
}

function getCategoryBadgeHtml(catGroup) {
    switch (catGroup) {
        case 'BAHAN_BAKU':
            return '<span class="badge-cat badge-cat-bb">Bahan Baku</span>';
        case 'BAHAN_PENOLONG':
            return '<span class="badge-cat badge-cat-bp">Bahan Penolong</span>';
        case 'WIP':
            return '<span class="badge-cat badge-cat-wip">Stok WIP</span>';
        case 'FG':
            return '<span class="badge-cat badge-cat-fg">Barang Jadi</span>';
        default:
            return '<span class="badge-cat" style="background:#e2e8f0;color:#475569;">Lainnya</span>';
    }
}

function getCategoryShortName(catGroup) {
    switch (catGroup) {
        case 'BAHAN_BAKU': return 'Bahan Baku';
        case 'BAHAN_PENOLONG': return 'Bahan Penolong';
        case 'WIP': return 'Stok WIP';
        case 'FG': return 'Barang Jadi (FG)';
        default: return 'Lainnya';
    }
}

function getSelectedGudangEntity(selectId) {
    const el = document.getElementById(selectId);
    if (!el || !el.value || el.selectedIndex < 0) return '';
    const opt = el.options[el.selectedIndex];
    return opt ? String(opt.getAttribute('data-entity') || '').trim().toUpperCase() : '';
}

function isCrossEntityTransfer() {
    const entityAsal = getSelectedGudangEntity('gudang_asal_id');
    const entityTujuan = getSelectedGudangEntity('gudang_tujuan_id');
    if (entityAsal !== '' && entityTujuan !== '') {
        return entityAsal !== entityTujuan;
    }
    return Boolean(serverIsCrossEntity);
}

function isBatchLockedForCurrentRoute(batch) {
    return isCrossEntityTransfer() && Boolean(batch && batch.is_paid === true);
}

function updateCrossEntityState() {
    const cross = isCrossEntityTransfer();
    const banner = document.getElementById('crossEntityBanner');
    if (banner) {
        banner.style.display = cross ? 'flex' : 'none';
    }

    const transitRadios = document.querySelectorAll('input[name="is_transit"][type="radio"]');
    const transitHidden = document.getElementById('isTransitHiddenFallback');
    const transitGroup = document.getElementById('transitToggleGroup');

    if (cross) {
        transitRadios.forEach(radio => {
            radio.checked = (radio.value === '1');
            radio.disabled = true;
        });
        if (transitHidden) {
            transitHidden.value = '1';
            transitHidden.disabled = false;
        }
        if (transitGroup) {
            transitGroup.classList.add('is-locked');
            transitGroup.title = 'Transfer lintas perusahaan wajib melewati Konfirmasi Terima (In-Transit).';
        }
    } else {
        transitRadios.forEach(radio => {
            radio.disabled = false;
        });
        if (transitHidden) {
            transitHidden.disabled = true;
        }
        if (transitGroup) {
            transitGroup.classList.remove('is-locked');
            transitGroup.removeAttribute('title');
        }
    }

    updateLiveSummary();

    // Perbarui opsi batch pada baris yang sudah ada agar status terkunci sinkron
    const rows = document.querySelectorAll('#itemsBody tr');
    let clearedLocked = false;
    rows.forEach(row => {
        const rowId = row.id ? row.id.replace('itemRow_', '') : '';
        const barangSelect = row.querySelector('.select-barang');
        const batchSelect = row.querySelector('.select-batch');
        if (!barangSelect || !batchSelect || !barangSelect.value) return;

        const prevBatch = batchSelect.value;
        const prevGradeInput = document.getElementById(`gradeCd_${rowId}`);
        const prevGrade = prevGradeInput ? prevGradeInput.value : '';
        const prevKey = prevBatch ? getBatchCompositeKey(barangSelect.value, prevBatch, prevGrade) : '';

        onBarangSelected(barangSelect, rowId);

        if (prevBatch) {
            const matched = Array.from(batchSelect.options).find(opt => {
                if (prevKey && opt.getAttribute('data-composite-key') === prevKey) return true;
                return opt.value === prevBatch;
            });
            if (matched && !matched.disabled) {
                matched.selected = true;
                onBatchSelected(batchSelect, rowId);
            } else if (matched && matched.disabled) {
                batchSelect.value = '';
                if (prevGradeInput) prevGradeInput.value = '';
                resetRowMetric(rowId);
                clearedLocked = true;
            }
        }
    });

    if (clearedLocked) {
        showTransferValidationError('Sebagian batch yang dipilih sudah dibayar dan otomatis dikosongkan karena transfer bersifat lintas perusahaan.');
    }
}

/**
 * Handle perubahan Gudang Asal
 */
function onGudangAsalChange(selectEl) {
    const gudangId = selectEl.value;
    const itemsTbody = document.getElementById('itemsBody');
    if (itemsTbody) {
        itemsTbody.innerHTML = '';
        rowIndexCounter = 0;
    }

    if (!gudangId) {
        availableBatches = [];
        serverIsCrossEntity = false;
        updateCrossEntityState();
        updateCategoryCounts();
        updateLiveSummary();
        return;
    }

    // Pastikan gudang tujuan tidak sama
    const tujuanSelect = document.getElementById('gudang_tujuan_id');
    if (tujuanSelect && tujuanSelect.value === gudangId) {
        tujuanSelect.value = '';
    }

    updateCrossEntityState();
    fetchAvailableBatches(gudangId);
}

/**
 * Mengambil daftar stok batch dari server
 */
function fetchAvailableBatches(gudangId) {
    const statusNotice = document.getElementById('batchLoadingNotice');
    if (statusNotice) statusNotice.style.display = 'inline-block';

    const baseBatchesUrl = (window.transferConfig && window.transferConfig.batchesUrl)
        ? window.transferConfig.batchesUrl
        : '/gudang/transfer/batches';
    const sep = baseBatchesUrl.includes('?') ? '&' : '?';
    const tujuanSelect = document.getElementById('gudang_tujuan_id');
    const tujuanId = tujuanSelect ? String(tujuanSelect.value || '').trim() : '';
    const tujuanQuery = tujuanId ? `&tujuan_gudang_id=${encodeURIComponent(tujuanId)}` : '';

    fetch(`${baseBatchesUrl}${sep}gudang_id=${encodeURIComponent(gudangId)}${tujuanQuery}`)
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                clearTransferValidationError();
                serverIsCrossEntity = Boolean(res.is_cross_entity);
                availableBatches = (res.data || []).map(b => {
                    b._catGroup = getCategoryGroup(b);
                    return b;
                });

                updateCrossEntityState();
                updateCategoryCounts();

                // Tambahkan 1 baris awal jika kosong
                const itemsTbody = document.getElementById('itemsBody');
                if (itemsTbody && itemsTbody.children.length === 0) {
                    addItemRow();
                }
            } else {
                showTransferValidationError('Gagal memuat daftar stok barang: ' + (res.message || ''), document.getElementById('gudang_asal_id'), 'error');
            }
        })
        .catch(err => {
            console.error(err);
            showTransferValidationError('Terjadi kesalahan jaringan saat memuat daftar stok barang.', document.getElementById('gudang_asal_id'), 'error');
        })
        .finally(() => {
            if (statusNotice) statusNotice.style.display = 'none';
        });
}

/**
 * Perbarui jumlah item per kategori di chips dan tab modal
 */
function updateCategoryCounts() {
    let countAll = availableBatches.length;
    let countBB = 0;
    let countBP = 0;
    let countWIP = 0;
    let countFG = 0;

    availableBatches.forEach(b => {
        if (b._catGroup === 'BAHAN_BAKU') countBB++;
        else if (b._catGroup === 'BAHAN_PENOLONG') countBP++;
        else if (b._catGroup === 'WIP') countWIP++;
        else if (b._catGroup === 'FG') countFG++;
    });

    const setEl = (id, val) => {
        const el = document.getElementById(id);
        if (el) el.textContent = val;
    };

    setEl('countAll', countAll);
    setEl('countBB', countBB);
    setEl('countBP', countBP);
    setEl('countWIP', countWIP);
    setEl('countFG', countFG);

    setEl('modalCountAll', countAll);
    setEl('modalCountBB', countBB);
    setEl('modalCountBP', countBP);
    setEl('modalCountWIP', countWIP);
    setEl('modalCountFG', countFG);
}

/**
 * Filter Chip Kategori di halaman utama
 */
function onCategoryFilterClick(category) {
    currentCategoryFilter = category;

    // Update active class
    const container = document.getElementById('categoryChipsContainer');
    if (container) {
        container.querySelectorAll('.btn-chip-filter').forEach(btn => {
            if (btn.getAttribute('data-category') === category) {
                btn.classList.add('active');
            } else {
                btn.classList.remove('active');
            }
        });
    }

    // Refresh dropdown barang di setiap baris yang belum memilih batch
    refreshBarangDropdowns();
}

/**
 * Inline Quick Search
 */
function onInlineSearchChange(query) {
    currentSearchQuery = (query || '').toLowerCase().trim();
    refreshBarangDropdowns();
}

/**
 * Memperoleh daftar barang unik berdasarkan kategori & pencarian saat ini
 */
function getFilteredBarangList() {
    const barangMap = new Map();

    availableBatches.forEach(b => {
        if (!b.barang) return;

        // Filter Kategori
        if (currentCategoryFilter !== 'ALL' && b._catGroup !== currentCategoryFilter) {
            return;
        }

        // Filter Search
        if (currentSearchQuery) {
            const matchName = (b.barang.barang_nm || '').toLowerCase().includes(currentSearchQuery);
            const matchCode = (b.barang.barang_cd || '').toLowerCase().includes(currentSearchQuery);
            const matchBatch = (b.batch_no || '').toLowerCase().includes(currentSearchQuery);
            if (!matchName && !matchCode && !matchBatch) {
                return;
            }
        }

        if (!barangMap.has(b.barang_id)) {
            barangMap.set(b.barang_id, {
                barang_id: b.barang_id,
                barang_cd: b.barang.barang_cd,
                barang_nm: b.barang.barang_nm,
                catGroup: b._catGroup,
                satuan: b.barang.satuan_dasar ? b.barang.satuan_dasar.satuan_nm : 'Unit',
                batches: []
            });
        }

        barangMap.get(b.barang_id).batches.push(b);
    });

    return Array.from(barangMap.values());
}

/**
 * Refresh opsi dropdown barang di baris yang belum locked
 */
function refreshBarangDropdowns() {
    const barangList = getFilteredBarangList();

    const rows = document.querySelectorAll('#itemsBody tr');
    rows.forEach(row => {
        const barangSelect = row.querySelector('.select-barang');
        if (!barangSelect) return;

        const currentVal = barangSelect.value;
        const currentBatchSelect = row.querySelector('.select-batch');
        const hasSelectedBatch = currentBatchSelect && currentBatchSelect.value;

        // Jika baris sudah ada batch yang dipilih, pertahankan
        if (hasSelectedBatch) return;

        let optionsHtml = '<option value="">-- Pilih Barang Asal --</option>';
        if (barangList.length === 0) {
            optionsHtml = '<option value="">(Tidak ada barang sesuai filter)</option>';
        } else {
            barangList.forEach(bg => {
                const isSel = String(bg.barang_id) === String(currentVal) ? 'selected' : '';
                optionsHtml += `<option value="${bg.barang_id}" ${isSel}>
                    [${getCategoryShortName(bg.catGroup)}] ${bg.barang_cd} - ${bg.barang_nm} (${bg.batches.length} batch)
                </option>`;
            });
        }
        barangSelect.innerHTML = optionsHtml;
    });
}

/**
 * Tambah Baris Transfer
 */
function addItemRow(preset = null) {
    const asalSelect = document.getElementById('gudang_asal_id');
    if (!asalSelect || !asalSelect.value) {
        showTransferValidationError('Silakan pilih Gudang Asal terlebih dahulu.', asalSelect, 'warning');
        if (asalSelect) asalSelect.focus();
        return;
    }

    const tbody = document.getElementById('itemsBody');
    if (!tbody) return;

    const rowIdx = rowIndexCounter++;
    const tr = document.createElement('tr');
    tr.id = `itemRow_${rowIdx}`;

    const barangList = getFilteredBarangList();
    let barangOptionsHtml = '<option value="">-- Pilih Barang Asal --</option>';
    if (barangList.length === 0 && availableBatches.length > 0) {
        barangOptionsHtml = '<option value="">(Tidak ada barang pada kategori ini)</option>';
    } else if (availableBatches.length === 0) {
        barangOptionsHtml = '<option value="">(Stok gudang asal kosong)</option>';
    } else {
        barangList.forEach(bg => {
            barangOptionsHtml += `<option value="${bg.barang_id}">
                [${getCategoryShortName(bg.catGroup)}] ${bg.barang_cd} - ${bg.barang_nm} (${bg.batches.length} batch)
            </option>`;
        });
    }

    tr.innerHTML = `
        <td style="width: 32%;">
            <select class="form-control select-barang" id="barangSelect_${rowIdx}" onchange="onBarangSelected(this, ${rowIdx})" required>
                ${barangOptionsHtml}
            </select>
            <input type="hidden" name="items[${rowIdx}][barang_id]" id="barangId_${rowIdx}">
            <input type="hidden" name="items[${rowIdx}][grade_cd]" id="gradeCd_${rowIdx}" value="">
        </td>
        <td style="width: 25%;">
            <select name="items[${rowIdx}][batch_no]" id="batchSelect_${rowIdx}" class="form-control select-batch" required onchange="onBatchSelected(this, ${rowIdx})">
                <option value="">-- Pilih Batch Stok --</option>
            </select>
            <div id="batchSubtext_${rowIdx}" class="batch-info-subtext"></div>
        </td>
        <td style="width: 13%; text-align: right;">
            <span id="sisaDisplay_${rowIdx}" style="font-weight: 800; color: #0f172a; font-family: monospace; font-size: 0.9rem;">-</span>
            <div id="satuanDisplay_${rowIdx}" style="font-size: 0.7rem; color: #64748b;"></div>
        </td>
        <td style="width: 16%;">
            <div class="qty-input-group">
                <input type="number" step="0.0001" min="0.0001" name="items[${rowIdx}][qty_transfer]" id="qtyInput_${rowIdx}" 
                       class="form-control" style="font-weight: 700; font-family: monospace; text-align: right;" 
                       placeholder="0.00" required oninput="onQtyChange(${rowIdx})">
                <button type="button" class="btn-max-qty" onclick="applyMaxQty(${rowIdx})" title="Salin seluruh sisa stok batch">Max</button>
            </div>
        </td>
        <td style="width: 10%;">
            <input type="text" name="items[${rowIdx}][catatan_txt]" id="catatanInput_${rowIdx}" class="form-control" placeholder="Opsional">
        </td>
        <td style="width: 4%; text-align: center;">
            <button type="button" class="btn-remove-row" onclick="removeRow(${rowIdx})" title="Hapus baris">
                <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </button>
        </td>
    `;

    tbody.appendChild(tr);

    // Jika dipanggil dengan preset (misalnya dari modal catalog)
    if (preset) {
        applyPresetToRow(rowIdx, preset);
    }

    updateLiveSummary();
}

/**
 * Handle ketika Barang dipilih di baris
 */
function onBarangSelected(selectEl, rowIdx) {
    const barangId = selectEl.value;
    const batchSelect = document.getElementById(`batchSelect_${rowIdx}`);
    const barangIdInput = document.getElementById(`barangId_${rowIdx}`);
    const gradeCdInput = document.getElementById(`gradeCd_${rowIdx}`);
    const subtext = document.getElementById(`batchSubtext_${rowIdx}`);

    if (barangIdInput) barangIdInput.value = barangId;

    if (!batchSelect) return;

    if (!barangId) {
        batchSelect.innerHTML = '<option value="">-- Pilih Batch Stok --</option>';
        if (gradeCdInput) gradeCdInput.value = '';
        if (subtext) subtext.innerHTML = '';
        resetRowMetric(rowIdx);
        return;
    }

    // Ambil semua batch untuk barang ini
    const batches = availableBatches.filter(b => String(b.barang_id) === String(barangId));

    let optionsHtml = '<option value="">-- Pilih Batch Stok --</option>';
    if (batches.length === 0) {
        optionsHtml = '<option value="">(Tidak ada stok batch)</option>';
    } else {
        batches.forEach((b, idx) => {
            const sisa = parseFloat(b.sisa_qty || 0).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 2 });
            const satuan = b.barang && b.barang.satuan_dasar ? b.barang.satuan_dasar.satuan_nm : '';
            const grade = resolveBatchGrade(b);
            const compositeKey = getBatchCompositeKey(b.barang_id, b.batch_no, grade);
            const gradeLabel = grade === 'NON-GRADE' ? 'NON-GRADE' : `Grd ${grade}`;
            const isFifo = idx === 0 ? ' [FIFO Terlama]' : '';
            const exp = b.expired_tgl ? ` | Exp: ${formatTglSingkat(b.expired_tgl)}` : '';
            const isLocked = isBatchLockedForCurrentRoute(b);
            const lockedSuffix = isLocked ? ' [Sudah Dibayar (Terkunci Lintas PT)]' : '';
            const disabledAttr = isLocked ? ' disabled' : '';

            optionsHtml += `<option value="${escapeHtmlAttr(b.batch_no)}" 
                data-composite-key="${escapeHtmlAttr(compositeKey)}"
                data-grade="${escapeHtmlAttr(grade)}" 
                data-sisa="${b.sisa_qty}" 
                data-satuan="${escapeHtmlAttr(satuan)}"
                data-tgl="${escapeHtmlAttr(b.created_at || '')}"
                data-exp="${escapeHtmlAttr(b.expired_tgl || '')}"
                data-fifo="${idx === 0 ? '1' : '0'}"
                data-paid="${b.is_paid ? '1' : '0'}"${disabledAttr}>
                ${escapeHtmlAttr(b.batch_no)} &bull; ${escapeHtmlAttr(gradeLabel)} &bull; Sisa: ${sisa} ${escapeHtmlAttr(satuan)}${isFifo}${exp}${lockedSuffix}
            </option>`;
        });
    }

    batchSelect.innerHTML = optionsHtml;

    // Jika hanya ada 1 batch dan tidak terkunci, otomatis pilihkan
    if (batches.length === 1 && !isBatchLockedForCurrentRoute(batches[0])) {
        batchSelect.selectedIndex = 1;
        onBatchSelected(batchSelect, rowIdx);
    } else {
        resetRowMetric(rowIdx);
    }
}

/**
 * Handle ketika Batch dipilih di baris
 */
function onBatchSelected(selectEl, rowIdx) {
    const selectedOpt = selectEl.options[selectEl.selectedIndex];
    const barangIdInput = document.getElementById(`barangId_${rowIdx}`);
    const gradeCdInput = document.getElementById(`gradeCd_${rowIdx}`);
    const sisaDisplay = document.getElementById(`sisaDisplay_${rowIdx}`);
    const satuanDisplay = document.getElementById(`satuanDisplay_${rowIdx}`);
    const qtyInput = document.getElementById(`qtyInput_${rowIdx}`);
    const subtext = document.getElementById(`batchSubtext_${rowIdx}`);

    if (!selectedOpt || !selectedOpt.value) {
        if (gradeCdInput) gradeCdInput.value = '';
        resetRowMetric(rowIdx);
        return;
    }

    const grade = selectedOpt.getAttribute('data-grade') || 'NON-GRADE';
    const barangId = barangIdInput ? barangIdInput.value : '';
    const compositeKey = selectedOpt.getAttribute('data-composite-key') || getBatchCompositeKey(barangId, selectedOpt.value, grade);

    const existingKeys = getExistingCompositeKeys(rowIdx);
    if (existingKeys.has(compositeKey)) {
        showTransferValidationError(`Batch ${selectedOpt.value} (Grade ${grade}) sudah dipilih pada baris lain. Gabungkan kuantitasnya pada baris tersebut.`);
        selectEl.value = '';
        if (gradeCdInput) gradeCdInput.value = '';
        resetRowMetric(rowIdx);
        return;
    }

    clearTransferValidationError();

    const sisa = parseFloat(selectedOpt.getAttribute('data-sisa') || 0);
    const satuan = selectedOpt.getAttribute('data-satuan') || '';
    const exp = selectedOpt.getAttribute('data-exp');
    const isFifo = selectedOpt.getAttribute('data-fifo') === '1';

    if (gradeCdInput) gradeCdInput.value = grade;
    if (sisaDisplay) sisaDisplay.textContent = sisa.toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 2 });
    if (satuanDisplay) satuanDisplay.textContent = satuan;

    if (subtext) {
        let pills = [];
        if (isFifo) pills.push('<span style="background:#ecfdf5;color:#047857;padding:1px 5px;border-radius:4px;font-weight:700;">FIFO Disarankan</span>');
        pills.push(`<span>Grade: <strong>${grade}</strong></span>`);
        if (exp) pills.push(`<span>Exp: <strong>${formatTglSingkat(exp)}</strong></span>`);
        subtext.innerHTML = pills.join(' &bull; ');
    }

    if (qtyInput) {
        qtyInput.max = sisa;
        const currentQty = parseFloat(qtyInput.value || 0);
        if (currentQty <= 0) {
            // Biarkan kosong agar user isi atau klik Max
        } else if (currentQty > sisa) {
            qtyInput.value = sisa;
        }
    }

    updateLiveSummary();
}

/**
 * Salin kuantitas maksimal sisa stok
 */
function applyMaxQty(rowIdx) {
    const qtyInput = document.getElementById(`qtyInput_${rowIdx}`);
    const batchSelect = document.getElementById(`batchSelect_${rowIdx}`);
    if (!batchSelect || !batchSelect.value) {
        showTransferValidationError('Pilih batch stok terlebih dahulu.', batchSelect, 'warning');
        if (batchSelect) batchSelect.focus();
        return;
    }

    const selectedOpt = batchSelect.options[batchSelect.selectedIndex];
    const sisa = parseFloat(selectedOpt.getAttribute('data-sisa') || 0);

    if (qtyInput) {
        qtyInput.value = sisa;
        onQtyChange(rowIdx);
    }
}

/**
 * Validasi perubahan Qty
 */
function onQtyChange(rowIdx) {
    const qtyInput = document.getElementById(`qtyInput_${rowIdx}`);
    if (!qtyInput) return;

    const val = parseFloat(qtyInput.value || 0);
    const max = parseFloat(qtyInput.max || 0);

    if (max > 0 && val > max) {
        showTransferValidationError(`Kuantitas transfer (${val}) melebihi sisa stok yang tersedia (${max})!`, qtyInput, 'warning');
        qtyInput.value = max;
    }

    updateLiveSummary();
}

function resetRowMetric(rowIdx) {
    const sisaDisplay = document.getElementById(`sisaDisplay_${rowIdx}`);
    const satuanDisplay = document.getElementById(`satuanDisplay_${rowIdx}`);
    const qtyInput = document.getElementById(`qtyInput_${rowIdx}`);
    const subtext = document.getElementById(`batchSubtext_${rowIdx}`);

    if (sisaDisplay) sisaDisplay.textContent = '-';
    if (satuanDisplay) satuanDisplay.textContent = '';
    if (subtext) subtext.innerHTML = '';
    if (qtyInput) {
        qtyInput.max = '';
    }
    updateLiveSummary();
}

function removeRow(rowIdx) {
    const row = document.getElementById(`itemRow_${rowIdx}`);
    if (row) {
        row.remove();
        updateLiveSummary();
    }
}

function updateLiveSummary() {
    let totalQty = 0;
    let totalRows = 0;

    const qtyInputs = document.querySelectorAll('#itemsBody input[name*="[qty_transfer]"]');
    qtyInputs.forEach(input => {
        const val = parseFloat(input.value || 0);
        if (val > 0) {
            totalQty += val;
            totalRows++;
        }
    });

    const formattedQty = totalQty.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const setEl = (id, text) => {
        const el = document.getElementById(id);
        if (el) el.textContent = text;
    };

    setEl('liveTotalQty', formattedQty);
    setEl('liveTotalRows', totalRows);
    setEl('topLiveItemCount', `${totalRows} Item`);
    setEl('topLiveQtyCount', formattedQty);
    setEl('badgeItemCount', `(${totalRows} item)`);
    setEl('summaryTotalItem', `${totalRows} Item`);
    setEl('summaryTotalQty', formattedQty);

    const transitChecked = document.querySelector('input[name="is_transit"]:checked');
    const metodeLabel = (transitChecked && transitChecked.value === '1') ? 'Kirim (In-Transit)' : 'Langsung Diterima';
    setEl('summaryMetode', metodeLabel);

    const asalSelect = document.getElementById('gudang_asal_id');
    const tujuanSelect = document.getElementById('gudang_tujuan_id');
    const asalText = asalSelect && asalSelect.value ? asalSelect.options[asalSelect.selectedIndex].text.trim() : '';
    const tujuanText = tujuanSelect && tujuanSelect.value ? tujuanSelect.options[tujuanSelect.selectedIndex].text.split(' - ')[0].trim() : '';
    const ruteText = (asalText && tujuanText) ? `${asalText} -> ${tujuanText}` : '-';
    setEl('summaryRute', ruteText);
}

function formatTglSingkat(isoStr) {
    if (!isoStr) return '-';
    const d = new Date(isoStr);
    if (isNaN(d.getTime())) return isoStr;
    const tgl = String(d.getDate()).padStart(2, '0');
    const bln = String(d.getMonth() + 1).padStart(2, '0');
    const thn = d.getFullYear();
    return `${tgl}/${bln}/${thn}`;
}

/**
 * =========================================================================
 * MODAL KATALOG & PICKER STOK GUDANG ASAL
 * =========================================================================
 */

function openStokPickerModal() {
    const asalSelect = document.getElementById('gudang_asal_id');
    if (!asalSelect || !asalSelect.value) {
        showTransferValidationError('Silakan pilih Gudang Asal terlebih dahulu.', asalSelect, 'warning');
        if (asalSelect) asalSelect.focus();
        return;
    }

    const modal = document.getElementById('modalStokPicker');
    if (!modal) return;

    modal.style.display = 'flex';
    modalCategoryFilter = 'ALL';
    modalSearchQuery = '';

    const searchInput = document.getElementById('modalSearchInput');
    if (searchInput) searchInput.value = '';

    // Set tab aktif
    const tabsContainer = document.getElementById('modalCategoryTabs');
    if (tabsContainer) {
        tabsContainer.querySelectorAll('.btn-picker-tab').forEach(b => {
            b.classList.toggle('active', b.getAttribute('data-category') === 'ALL');
        });
    }

    renderModalBatches();
}

function closeStokPickerModal() {
    const modal = document.getElementById('modalStokPicker');
    if (modal) modal.style.display = 'none';
}

function filterModalCategory(category) {
    modalCategoryFilter = category;

    const tabsContainer = document.getElementById('modalCategoryTabs');
    if (tabsContainer) {
        tabsContainer.querySelectorAll('.btn-picker-tab').forEach(b => {
            b.classList.toggle('active', b.getAttribute('data-category') === category);
        });
    }

    renderModalBatches();
}

function filterModalSearch(query) {
    modalSearchQuery = (query || '').toLowerCase().trim();
    renderModalBatches();
}

function renderModalBatches() {
    const tbody = document.getElementById('modalBatchesBody');
    if (!tbody) return;

    if (availableBatches.length === 0) {
        tbody.innerHTML = `<tr><td colspan="6" style="text-align:center;color:#94a3b8;padding:2.5rem;">Tidak ada stok batch tersedia di gudang asal ini.</td></tr>`;
        updateModalSelectedCounter();
        return;
    }

    const filtered = availableBatches.filter(b => {
        if (modalCategoryFilter !== 'ALL' && b._catGroup !== modalCategoryFilter) return false;
        if (modalSearchQuery) {
            const matchNm = (b.barang && b.barang.barang_nm ? b.barang.barang_nm : '').toLowerCase().includes(modalSearchQuery);
            const matchCd = (b.barang && b.barang.barang_cd ? b.barang.barang_cd : '').toLowerCase().includes(modalSearchQuery);
            const matchBatch = (b.batch_no || '').toLowerCase().includes(modalSearchQuery);
            if (!matchNm && !matchCd && !matchBatch) return false;
        }
        return true;
    });

    if (filtered.length === 0) {
        tbody.innerHTML = `<tr><td colspan="6" style="text-align:center;color:#94a3b8;padding:2.5rem;">Tidak ada batch yang cocok dengan filter / pencarian.</td></tr>`;
        updateModalSelectedCounter();
        return;
    }

    let html = '';
    filtered.forEach((b, idx) => {
        const sisa = parseFloat(b.sisa_qty || 0);
        const sisaFormatted = sisa.toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 2 });
        const satuan = b.barang && b.barang.satuan_dasar ? b.barang.satuan_dasar.satuan_nm : 'Unit';
        const barangNm = b.barang ? b.barang.barang_nm : `Barang #${b.barang_id}`;
        const barangCd = b.barang ? b.barang.barang_cd : '-';
        const grade = resolveBatchGrade(b);
        const compositeKey = getBatchCompositeKey(b.barang_id, b.batch_no, grade);
        const exp = b.expired_tgl ? ` | Exp: ${formatTglSingkat(b.expired_tgl)}` : '';
        const isLocked = isBatchLockedForCurrentRoute(b);
        const lockedBadge = isLocked
            ? '<div style="margin-top:3px;"><span class="badge-batch-locked">Sudah Dibayar (Terkunci Lintas PT)</span></div>'
            : '';

        html += `
            <tr data-composite-key="${escapeHtmlAttr(compositeKey)}" data-batch-no="${escapeHtmlAttr(b.batch_no)}" data-grade="${escapeHtmlAttr(grade)}"${isLocked ? ' style="opacity:0.65;background:#f8fafc;"' : ''}>
                <td style="text-align: center;">
                    <input type="checkbox" class="modal-batch-checkbox" value="${escapeHtmlAttr(compositeKey)}" 
                           data-composite-key="${escapeHtmlAttr(compositeKey)}"
                           data-idx="${idx}" onchange="onModalCheckboxChange(this, ${idx})"${isLocked ? ' disabled' : ''}>
                </td>
                <td>${getCategoryBadgeHtml(b._catGroup)}</td>
                <td>
                    <div style="font-weight: 700; color: #0f172a;">${escapeHtmlAttr(barangNm)}</div>
                    <div style="font-size: 0.725rem; color: #64748b; font-family: monospace;">${escapeHtmlAttr(barangCd)}</div>
                </td>
                <td>
                    <div style="font-family: monospace; font-weight: 800; color: #0f172a;">${escapeHtmlAttr(b.batch_no)}</div>
                    <div style="font-size: 0.7rem; color: #64748b;">Grade: <strong>${escapeHtmlAttr(grade)}</strong>${exp}</div>
                    ${lockedBadge}
                </td>
                <td style="text-align: right;">
                    <div style="font-family: monospace; font-weight: 800; color: #047857;">${sisaFormatted}</div>
                    <div style="font-size: 0.7rem; color: #64748b;">${satuan}</div>
                </td>
                <td style="text-align: right;">
                    <div style="display: flex; gap: 4px; align-items: center; justify-content: flex-end;">
                        <input type="number" step="0.0001" min="0.0001" max="${sisa}" 
                               id="modalQty_${idx}" class="form-control" style="width: 95px; text-align: right; font-weight: 700; font-family: monospace; padding: 0.35rem 0.5rem;" 
                               placeholder="${sisaFormatted}" oninput="onModalQtyInput(${idx})"${isLocked ? ' disabled' : ''}>
                        <button type="button" class="btn-max-qty" style="position: static; padding: 4px 6px;" 
                                onclick="fillModalMaxQty(${idx}, ${sisa})"${isLocked ? ' disabled' : ''}>Max</button>
                    </div>
                </td>
            </tr>
        `;
    });

    tbody.innerHTML = html;
    updateModalSelectedCounter();
}

function onModalCheckboxChange(cb, idx) {
    const qtyInput = document.getElementById(`modalQty_${idx}`);
    if (cb.checked && qtyInput && (!qtyInput.value || parseFloat(qtyInput.value) <= 0)) {
        qtyInput.value = qtyInput.max || '';
    }
    updateModalSelectedCounter();
}

function onModalQtyInput(idx) {
    const qtyInput = document.getElementById(`modalQty_${idx}`);
    const row = qtyInput.closest('tr');
    const cb = row.querySelector('.modal-batch-checkbox');

    if (qtyInput && parseFloat(qtyInput.value || 0) > 0) {
        if (cb) cb.checked = true;
    }
    updateModalSelectedCounter();
}

function fillModalMaxQty(idx, max) {
    const qtyInput = document.getElementById(`modalQty_${idx}`);
    const row = qtyInput.closest('tr');
    const cb = row.querySelector('.modal-batch-checkbox');

    if (qtyInput) {
        qtyInput.value = max;
        if (cb) cb.checked = true;
    }
    updateModalSelectedCounter();
}

function toggleSelectAllModal(masterCb) {
    const checkboxes = document.querySelectorAll('#modalBatchesBody .modal-batch-checkbox:not(:disabled)');
    checkboxes.forEach(cb => {
        cb.checked = masterCb.checked;
        const row = cb.closest('tr');
        const qtyInput = row.querySelector('input[type="number"]');
        if (masterCb.checked && qtyInput && (!qtyInput.value || parseFloat(qtyInput.value) <= 0)) {
            qtyInput.value = qtyInput.max || '';
        }
    });
    updateModalSelectedCounter();
}

function updateModalSelectedCounter() {
    const checked = document.querySelectorAll('#modalBatchesBody .modal-batch-checkbox:checked');
    const counter = document.getElementById('modalSelectedCount');
    if (counter) counter.textContent = checked.length;
}

/**
 * Tambahkan item batch terpilih dari modal ke tabel transfer utama
 */
function confirmModalSelection() {
    const checkedBoxes = document.querySelectorAll('#modalBatchesBody .modal-batch-checkbox:checked');
    if (checkedBoxes.length === 0) {
        showTransferValidationError('Silakan centang minimal 1 nomor batch dari katalog stok.');
        closeStokPickerModal();
        return;
    }

    clearTransferValidationError();

    // Cek baris kosong pertama di tabel utama untuk di-reuse
    const existingRows = document.querySelectorAll('#itemsBody tr');
    let emptyRowIdx = null;
    if (existingRows.length === 1) {
        const firstBarangSelect = existingRows[0].querySelector('.select-barang');
        const firstBatchSelect = existingRows[0].querySelector('.select-batch');
        if ((!firstBarangSelect || !firstBarangSelect.value) && (!firstBatchSelect || !firstBatchSelect.value)) {
            emptyRowIdx = existingRows[0].id.replace('itemRow_', '');
        }
    }

    const existingKeys = getExistingCompositeKeys();
    const skippedDuplicates = [];

    checkedBoxes.forEach(cb => {
        const row = cb.closest('tr');
        const compositeKey = cb.getAttribute('data-composite-key') || cb.value;
        const batchObj = availableBatches.find(
            b => getBatchCompositeKey(b.barang_id, b.batch_no, resolveBatchGrade(b)) === compositeKey
        );
        if (!batchObj) return;

        const grade = resolveBatchGrade(batchObj);
        if (existingKeys.has(compositeKey)) {
            skippedDuplicates.push(`${batchObj.batch_no} (${grade})`);
            return;
        }
        existingKeys.add(compositeKey);

        const qtyInput = row.querySelector('input[type="number"]');
        const qtyVal = qtyInput && parseFloat(qtyInput.value) > 0 ? parseFloat(qtyInput.value) : parseFloat(batchObj.sisa_qty || 0);

        const preset = {
            barang_id: batchObj.barang_id,
            batch_no: batchObj.batch_no,
            grade_cd: grade,
            qty_transfer: qtyVal
        };

        if (emptyRowIdx !== null) {
            applyPresetToRow(emptyRowIdx, preset);
            emptyRowIdx = null;
        } else {
            addItemRow(preset);
        }
    });

    closeStokPickerModal();
    updateLiveSummary();

    if (skippedDuplicates.length > 0) {
        showTransferValidationError(`Batch berikut dilewati karena sudah ada di daftar transfer: ${skippedDuplicates.join(', ')}`);
    }
}

/**
 * Menerapkan data preset ke suatu baris
 */
function applyPresetToRow(rowIdx, preset) {
    const barangSelect = document.getElementById(`barangSelect_${rowIdx}`);
    if (barangSelect) {
        barangSelect.value = preset.barang_id;
        onBarangSelected(barangSelect, rowIdx);
    }

    const batchSelect = document.getElementById(`batchSelect_${rowIdx}`);
    if (batchSelect) {
        const targetKey = getBatchCompositeKey(preset.barang_id, preset.batch_no, preset.grade_cd);
        const matchingOption = Array.from(batchSelect.options).find(
            opt => opt.getAttribute('data-composite-key') === targetKey
        );
        if (matchingOption) {
            matchingOption.selected = true;
        } else {
            batchSelect.value = preset.batch_no;
        }
        onBatchSelected(batchSelect, rowIdx);
    }

    const qtyInput = document.getElementById(`qtyInput_${rowIdx}`);
    if (qtyInput && preset.qty_transfer) {
        qtyInput.value = preset.qty_transfer;
        onQtyChange(rowIdx);
    }
}
