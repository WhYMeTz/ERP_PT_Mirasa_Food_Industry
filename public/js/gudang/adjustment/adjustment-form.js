/**
 * JAVASCRIPT FORMULIR PENYESUAIAN STOK (CREATE / OPNAME)
 * ERP PT Mirasa Food Industry - Standar Input Mirasa & Baris Pertama Permanen
 */

let rowCounter = 0;
let initialHydrationDone = false;
let barangCatalog = [];
let barangOptionsHtml = '<option value="">-- Pilih Gudang Penyimpanan Terlebih Dahulu --</option>';
let activeDropdownRowId = null;
let isAdjFormSubmitting = false;

function showAdjToast(options) {
    if (typeof window.showErpToast === 'function') {
        window.showErpToast(options);
    }
}

function showAdjAlert(messageOrErrors, headingText) {
    const alertEl = document.getElementById('adjFormAlert');
    if (!alertEl) return;

    if (Array.isArray(messageOrErrors)) {
        const title = headingText || `Terdapat ${messageOrErrors.length} data yang belum lengkap atau perlu diperiksa:`;
        const itemsHtml = messageOrErrors.map(err => `<li>${escapeHtml(err)}</li>`).join('');
        alertEl.innerHTML = `
            <div class="adj-alert-heading">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>${escapeHtml(title)}</span>
            </div>
            <ul class="adj-alert-list">${itemsHtml}</ul>
        `;
    } else {
        alertEl.innerHTML = `
            <div class="adj-alert-heading">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>${escapeHtml(messageOrErrors)}</span>
            </div>
        `;
    }

    alertEl.style.display = 'block';
}

function hideAdjAlert() {
    const alertEl = document.getElementById('adjFormAlert');
    if (alertEl) {
        alertEl.style.display = 'none';
        alertEl.innerHTML = '';
    }
}

function clearAdjFieldError(element) {
    if (!element) return;
    element.classList.remove('is-invalid');
    const nextEl = element.nextElementSibling;
    if (nextEl && nextEl.classList.contains('adj-field-error-msg')) {
        nextEl.remove();
    }
}

function applyAdjFieldError(element, message, showInlineMsg) {
    if (!element) return;
    element.classList.add('is-invalid');

    if (showInlineMsg && message) {
        let msgEl = element.nextElementSibling;
        if (!msgEl || !msgEl.classList.contains('adj-field-error-msg')) {
            msgEl = document.createElement('div');
            msgEl.className = 'adj-field-error-msg';
            element.insertAdjacentElement('afterend', msgEl);
        }
        msgEl.textContent = message;
    }

    if (element.dataset.adjClearBound !== '1') {
        element.dataset.adjClearBound = '1';
        const clearHandler = function () {
            clearAdjFieldError(element);
        };
        element.addEventListener('input', clearHandler);
        element.addEventListener('change', clearHandler);
    }
}

function clearAllAdjValidationErrors() {
    hideAdjAlert();
    document.querySelectorAll('.is-invalid').forEach(function (el) {
        el.classList.remove('is-invalid');
    });
    document.querySelectorAll('.adj-field-error-msg').forEach(function (el) {
        el.remove();
    });
}

function validateAdjustmentForm() {
    clearAllAdjValidationErrors();

    const errors = [];
    let firstErrorElement = null;

    function markError(element, message, showInlineMsg) {
        if (element) {
            applyAdjFieldError(element, message, Boolean(showInlineMsg));
            if (!firstErrorElement) {
                firstErrorElement = element;
            }
        }
        errors.push(message);
    }

    // 1. Validasi Gudang Lokasi
    const gudangEl = document.getElementById('adjGudangSelect');
    if (!gudangEl || !gudangEl.value) {
        markError(gudangEl, 'Gudang Lokasi wajib dipilih.', true);
    }

    // 2. Validasi Tanggal Opname
    const tglEl = document.getElementById('adj_tgl');
    if (!tglEl || !tglEl.value) {
        markError(tglEl, 'Tanggal Opname wajib diisi.', true);
    }

    // 3. Validasi Kategori Opname
    const kategoriEl = document.getElementById('kategori_adj');
    if (!kategoriEl || !kategoriEl.value) {
        markError(kategoriEl, 'Kategori Opname wajib dipilih.', true);
    }

    // 4. Validasi Baris Item Opname
    const itemRows = document.querySelectorAll('.adj-item-row');
    let validBarangCount = 0;
    const seenCombinations = new Map();

    if (itemRows.length === 0) {
        errors.push('Minimal harus ada 1 baris item opname.');
    } else {
        itemRows.forEach(function (tr, idx) {
            const rowNum = idx + 1;
            const rid = tr.dataset.rowId;
            const barangSelect = tr.querySelector('.row-barang-select');
            const barangSearch = document.getElementById(`barangSearch_${rid}`);
            const batchSelect = document.getElementById(`batchSelect_${rid}`);
            const batchHidden = document.getElementById(`batchValue_${rid}`);
            const newBatchInput = document.getElementById(`newBatchInput_${rid}`);
            const gradeSelect = document.getElementById(`gradeSelect_${rid}`);
            const fisikEl = document.getElementById(`stokFisik_${rid}`);

            const barangId = barangSelect ? String(barangSelect.value || '').trim() : '';
            if (!barangId) {
                markError(barangSearch || barangSelect, `Baris #${rowNum}: Barang / Komoditas wajib dipilih.`, false);
            } else {
                validBarangCount++;
            }

            let resolvedBatch = batchHidden ? String(batchHidden.value || '').trim() : '';
            if (batchSelect && batchSelect.value === '__NEW_BATCH__') {
                const newBatchVal = newBatchInput ? newBatchInput.value.trim() : '';
                if (!newBatchVal) {
                    markError(newBatchInput, `Baris #${rowNum}: Nomor/nama batch baru wajib diisi.`, false);
                } else {
                    resolvedBatch = newBatchVal;
                    if (batchHidden) batchHidden.value = newBatchVal;
                }
            }

            const rawFisik = fisikEl ? fisikEl.value.trim() : '';
            const numFisik = parseFloat(rawFisik);
            if (!fisikEl || rawFisik === '' || isNaN(numFisik) || numFisik < 0) {
                markError(fisikEl, `Baris #${rowNum}: Stok Fisik Aktual wajib diisi angka >= 0.`, false);
            }

            if (barangId) {
                const gradeCd = gradeSelect ? String(gradeSelect.value || 'NON-GRADE').trim() : 'NON-GRADE';
                const comboKey = `${barangId}|${resolvedBatch}|${gradeCd}`;
                if (seenCombinations.has(comboKey)) {
                    const firstRowNum = seenCombinations.get(comboKey);
                    const batchLabel = resolvedBatch ? `Batch ${resolvedBatch}` : 'Semua Batch';
                    markError(
                        barangSearch || barangSelect,
                        `Baris #${rowNum}: Kombinasi barang, ${batchLabel}, dan grade ${gradeCd} duplikat dengan baris #${firstRowNum}.`,
                        false
                    );
                    if (batchSelect && batchSelect.offsetParent !== null) {
                        applyAdjFieldError(batchSelect, '', false);
                    }
                    if (gradeSelect && gradeSelect.offsetParent !== null) {
                        applyAdjFieldError(gradeSelect, '', false);
                    }
                } else {
                    seenCombinations.set(comboKey, rowNum);
                }
            }
        });

        if (validBarangCount === 0 && errors.length === 0) {
            errors.push('Minimal harus ada 1 baris item dengan komoditas yang valid.');
        }
    }

    return {
        isValid: errors.length === 0,
        errors: errors,
        firstErrorElement: firstErrorElement
    };
}

function setAdjSubmitButtonsLoading(isLoading, submitter) {
    const btnDraft = document.getElementById('btnSaveDraftAdj');
    const btnSubmit = document.getElementById('btnSubmitAdj');
    const hiddenDraft = document.getElementById('adjSaveAsDraftHidden');
    const buttons = [btnDraft, btnSubmit].filter(Boolean);

    if (isLoading) {
        isAdjFormSubmitting = true;
        if (hiddenDraft) {
            hiddenDraft.disabled = false;
            hiddenDraft.value = (submitter && submitter.value !== undefined) ? submitter.value : '0';
        }
        buttons.forEach(function (btn) {
            btn.disabled = true;
            btn.classList.add('is-loading');
            if (!btn.dataset.originalHtml) {
                btn.dataset.originalHtml = btn.innerHTML;
            }
            if (submitter && btn === submitter) {
                const label = btn.value === '1' ? 'Menyimpan Draft...' : 'Menyimpan & Posting...';
                btn.innerHTML = `
                    <svg width="15" height="15" fill="none" viewBox="0 0 24 24" style="animation: adjSpin 1s linear infinite; display: inline-block;">
                        <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>${label}</span>
                `;
            }
        });
    } else {
        isAdjFormSubmitting = false;
        if (hiddenDraft) {
            hiddenDraft.disabled = true;
        }
        buttons.forEach(function (btn) {
            btn.disabled = false;
            btn.classList.remove('is-loading');
            if (btn.dataset.originalHtml) {
                btn.innerHTML = btn.dataset.originalHtml;
            }
        });
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const tableBody = document.getElementById('adjItemsTbody');
    const initialItems = (window.adjConfig && Array.isArray(window.adjConfig.initialItems))
        ? window.adjConfig.initialItems
        : [];

    if (tableBody && tableBody.children.length === 0 && initialItems.length === 0) {
        addAdjustmentRow();
    }

    const gudangSelect = document.getElementById('adjGudangSelect');
    if (gudangSelect && gudangSelect.value) {
        onGudangChanged(gudangSelect.value, function () {
            if (!initialHydrationDone && initialItems.length > 0) {
                initialHydrationDone = true;
                hydrateInitialRows(initialItems);
            }
        });
    } else {
        barangCatalog = [];
        barangOptionsHtml = '<option value="">-- Pilih Gudang Penyimpanan Terlebih Dahulu --</option>';
        document.querySelectorAll('.row-barang-select').forEach(function (select) {
            select.innerHTML = barangOptionsHtml;
        });
    }

    // Listener jika gudang diubah, muat ulang daftar barang khusus gudang tersebut
    if (gudangSelect) {
        gudangSelect.addEventListener('change', function () {
            hideAdjAlert();
            const bulkStatus = document.getElementById('bulkLoadStatus');
            if (bulkStatus) bulkStatus.textContent = '';
            onGudangChanged(this.value);
        });
    }

    // Listener Toolbar Opname Massal
    const btnLoadBulk = document.getElementById('btnLoadBulkStok');
    if (btnLoadBulk) {
        btnLoadBulk.addEventListener('click', loadBulkStok);
    }

    const btnSyncFisik = document.getElementById('btnSyncFisikSistem');
    if (btnSyncFisik) {
        btnSyncFisik.addEventListener('click', syncFisikEqualsSistem);
    }

    // Tutup dropdown pencarian barang saat klik di luar
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.adj-barang-picker') && !e.target.closest('.adj-barang-dropdown')) {
            closeAllBarangDropdowns();
        }
    });

    window.addEventListener('resize', closeAllBarangDropdowns);
    window.addEventListener('scroll', function (e) {
        if (e.target && e.target.classList && e.target.classList.contains('adj-barang-dropdown')) {
            return;
        }
        closeAllBarangDropdowns();
    }, true);

    // Validasi submit form
    const form = document.getElementById('adjForm') || document.querySelector('form[action*="adjustment"]');
    if (form) {
        form.addEventListener('submit', function (e) {
            if (isAdjFormSubmitting) {
                e.preventDefault();
                return false;
            }

            const validation = validateAdjustmentForm();
            if (!validation.isValid) {
                e.preventDefault();
                showAdjToast({
                    type: 'error',
                    title: 'Terdapat ' + validation.errors.length + ' data yang perlu diperiksa:',
                    items: validation.errors,
                    duration: 7000
                });

                if (validation.errors.length > 1 || typeof window.showErpToast !== 'function') {
                    showAdjAlert(validation.errors, 'Mohon periksa kembali formulir stok opname:');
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

            setAdjSubmitButtonsLoading(true, e.submitter || null);
            return true;
        });
    }
});

/**
 * Mengisi baris-baris awal pada mode Edit Draft / validation old input
 */
function hydrateInitialRows(items) {
    const tbody = document.getElementById('adjItemsTbody');
    if (!tbody) return;

    tbody.innerHTML = '';
    rowCounter = 0;

    items.forEach(function (item) {
        const rid = addAdjustmentRow();
        const barangSelect = document.querySelector(`select[name="items[${rid}][barang_id]"]`);
        if (barangSelect && item.barang_id) {
            barangSelect.value = String(item.barang_id);
            syncBarangSearchLabel(rid);
            fetchItemStock(rid, item);
        }
    });
}

/**
 * Format Angka Rupiah Bersih
 */
function formatRp(val) {
    const num = Math.round(parseFloat(val) || 0);
    return 'Rp ' + num.toLocaleString('id-ID');
}

/**
 * Format Angka Desimal Bersih (Indonesian locale)
 */
function formatNumber(val, decimals = 2) {
    const num = parseFloat(val) || 0;
    return num.toLocaleString('id-ID', {
        minimumFractionDigits: 0,
        maximumFractionDigits: decimals
    });
}

/**
 * Memuat komoditas/barang yang tersedia di gudang yang dipilih via AJAX
 */
function onGudangChanged(gudangId, onComplete) {
    const badge = document.getElementById('gudangInfoBadge');
    if (!gudangId) {
        if (badge) {
            badge.style.color = '#64748b';
            badge.innerHTML = 'Pilih gudang agar daftar komoditas yang tersedia di gudang tersebut tampil otomatis.';
        }
        updateBarangDropdowns([]);
        if (typeof onComplete === 'function') onComplete();
        return;
    }

    if (badge) {
        badge.style.color = '#0284c7';
        badge.innerHTML = 'Memuat daftar komoditas di gudang terpilih...';
    }

    const url = (window.adjConfig && window.adjConfig.ajaxBarangByGudangUrl) 
        ? `${window.adjConfig.ajaxBarangByGudangUrl}?gudang_id=${encodeURIComponent(gudangId)}`
        : `/gudang/adjustment/ajax-barang-by-gudang?gudang_id=${encodeURIComponent(gudangId)}`;

    fetch(url)
        .then(res => res.json())
        .then(res => {
            if (res.success && res.data) {
                const data = res.data;
                updateBarangDropdowns(data.grouped_items, data.total_barang);

                if (badge) {
                    badge.style.color = '#059669';
                    badge.innerHTML = `Menampilkan <strong>${data.total_barang} komoditas</strong> yang relevan &amp; tersimpan di <strong>${data.gudang_nm}</strong>.`;
                }
            } else {
                if (badge) {
                    badge.style.color = '#dc2626';
                    badge.innerHTML = 'Gagal memuat barang di gudang: ' + (res.message || 'Terjadi kesalahan');
                }
            }
            if (typeof onComplete === 'function') onComplete();
        })
        .catch(err => {
            console.error('Error fetching barang by gudang:', err);
            if (badge) {
                badge.style.color = '#dc2626';
                badge.innerHTML = 'Gagal menghubungi server untuk memuat daftar barang.';
            }
            if (typeof onComplete === 'function') onComplete();
        });
}

/**
 * Memperbarui template opsi barang dan seluruh select barang di tabel grid
 */
function updateBarangDropdowns(groupedItems, totalCount = 0) {
    barangCatalog = [];
    let html = '';

    if (!groupedItems || Object.keys(groupedItems).length === 0) {
        html = '<option value="">-- Tidak ada komoditas terdaftar di gudang ini --</option>';
    } else {
        html = '<option value="">-- Pilih Barang yang Disesuaikan --</option>';
        for (const [groupName, items] of Object.entries(groupedItems)) {
            html += `<optgroup label="${escapeHtml(groupName)}">`;
            items.forEach(item => {
                barangCatalog.push({
                    groupName: groupName,
                    barang_id: item.barang_id,
                    barang_cd: item.barang_cd,
                    barang_nm: item.barang_nm,
                    satuan: item.satuan,
                    stok_sistem: item.stok_sistem,
                    stok_label: item.stok_label
                });
                const stokFormatted = item.stok_sistem > 0 ? `• Stok: ${item.stok_label}` : '• Stok: 0 ' + item.satuan;
                html += `<option value="${item.barang_id}" data-cd="${escapeHtml(item.barang_cd)}" data-satuan="${escapeHtml(item.satuan)}" data-stok="${item.stok_sistem}">
                    ${escapeHtml(item.barang_nm)} (${escapeHtml(item.barang_cd)}) ${escapeHtml(stokFormatted)}
                </option>`;
            });
            html += `</optgroup>`;
        }
    }

    barangOptionsHtml = html;

    // Perbarui seluruh select barang di tabel grid
    document.querySelectorAll('.row-barang-select').forEach(select => {
        const currentVal = select.value;
        const rowId = select.dataset.rowId;
        select.innerHTML = html;

        // Cek apakah nilai barang sebelumnya masih ada di daftar baru
        const stillExists = select.querySelector(`option[value="${currentVal}"]`);
        if (currentVal && stillExists) {
            select.value = currentVal;
            syncBarangSearchLabel(rowId);
            fetchItemStock(rowId);
        } else {
            select.value = '';
            resetRowValues(rowId);
        }
    });
}

/**
 * Reset nilai baris saat barang dikosongkan
 */
function resetRowValues(rowId) {
    const searchInput = document.getElementById(`barangSearch_${rowId}`);
    const barangSelect = document.querySelector(`select[name="items[${rowId}][barang_id]"]`);
    if (searchInput && (!barangSelect || !barangSelect.value)) {
        searchInput.value = '';
    }
    const satEl = document.getElementById(`satuanLabel_${rowId}`);
    if (satEl) satEl.textContent = '-';
    const stokSisInput = document.getElementById(`stokSistem_${rowId}`);
    if (stokSisInput) stokSisInput.value = 0;
    const hargaSatuanInput = document.getElementById(`hargaSatuan_${rowId}`);
    if (hargaSatuanInput) hargaSatuanInput.value = 0;
    const stokSisDisplay = document.getElementById(`stokSistemDisplay_${rowId}`);
    if (stokSisDisplay) stokSisDisplay.textContent = '0,00';
    const hargaDisplay = document.getElementById(`hargaSatuanDisplay_${rowId}`);
    if (hargaDisplay) hargaDisplay.textContent = 'Rp 0';
    const fisikEl = document.getElementById(`stokFisik_${rowId}`);
    if (fisikEl) fisikEl.value = 0;
    const batchWrap = document.getElementById(`batchWrap_${rowId}`);
    if (batchWrap) batchWrap.style.display = 'none';
    const batchHidden = document.getElementById(`batchValue_${rowId}`);
    if (batchHidden) batchHidden.value = '';
    const newBatchInput = document.getElementById(`newBatchInput_${rowId}`);
    if (newBatchInput) {
        newBatchInput.value = '';
        newBatchInput.style.display = 'none';
    }
    const gradeSelect = document.getElementById(`gradeSelect_${rowId}`);
    if (gradeSelect) gradeSelect.value = 'NON-GRADE';
    const expiredEl = document.getElementById(`expiredTgl_${rowId}`);
    if (expiredEl) expiredEl.value = '';
    calculateRow(rowId);
}

/**
 * Tambah Baris Barang Penyesuaian Baru (Baris 1 permanen tidak dapat dihapus)
 */
function addAdjustmentRow() {
    rowCounter++;
    const tbody = document.getElementById('adjItemsTbody');
    if (!tbody) return;

    const tr = document.createElement('tr');
    tr.id = 'rowAdj_' + rowCounter;
    tr.className = 'adj-item-row';
    tr.dataset.rowId = rowCounter;

    const optionsHtml = barangOptionsHtml || '<option value="">-- Pilih Barang --</option>';

    // Baris pertama (tbody kosong) tidak dapat dihapus
    const isFirstRow = (tbody.children.length === 0);
    const deleteButtonHtml = isFirstRow 
        ? `<button type="button" class="btn btn-secondary btn-sm" disabled style="padding: 0.2rem 0.45rem; font-size: 0.8rem; opacity: 0.3; cursor: not-allowed; border-radius: 4px;" title="Baris pertama tidak dapat dihapus">&times;</button>`
        : `<button type="button" onclick="removeAdjustmentRow(this)" class="btn btn-danger btn-sm" style="padding: 0.2rem 0.45rem; font-size: 0.8rem; background: #dc2626; border: 1px solid #dc2626; color: #ffffff; border-radius: 4px; cursor: pointer;" title="Hapus Baris">&times;</button>`;

    tr.innerHTML = `
        <td class="row-num" style="font-weight: 700; text-align: center; color: #475569; background: #f1f5f9; width: 35px;">
            ${tbody.children.length + 1}
        </td>
        <td class="col-adj-barang" style="width: 380px; min-width: 350px; max-width: 420px;">
            <div class="row-barang-cell">
                <div class="adj-barang-picker">
                    <input type="text"
                           id="barangSearch_${rowCounter}"
                           class="form-control adj-barang-search"
                           data-row-id="${rowCounter}"
                           placeholder="Ketik nama / kode komoditas..."
                           autocomplete="off">
                    <select name="items[${rowCounter}][barang_id]" 
                            class="form-control item-barang row-barang-select adj-barang-select-native" 
                            data-row-id="${rowCounter}" 
                            onchange="onBarangChanged(${rowCounter})" required>
                        ${optionsHtml}
                    </select>
                    <div id="barangDropdown_${rowCounter}" class="adj-barang-dropdown"></div>
                </div>
                <div id="batchWrap_${rowCounter}" style="display: none; margin-top: 0.3rem;">
                    <input type="hidden" name="items[${rowCounter}][batch_no]" id="batchValue_${rowCounter}" value="">
                    <div style="display: grid; grid-template-columns: 1fr 95px; gap: 0.25rem; margin-bottom: 0.25rem;">
                        <select id="batchSelect_${rowCounter}" class="form-control" style="font-size: 0.775rem; height: 28px; padding: 0.15rem 0.4rem;" onchange="onBatchChanged(${rowCounter})">
                            <option value="">[Semua Batch / Akumulatif]</option>
                            <option value="__NEW_BATCH__">[+ Buat Batch Baru]</option>
                        </select>
                        <select name="items[${rowCounter}][grade_cd]" id="gradeSelect_${rowCounter}" class="form-control" style="font-size: 0.75rem; height: 28px; padding: 0.15rem 0.35rem;" title="Grade Barang">
                            <option value="NON-GRADE">NON-GRADE</option>
                            <option value="A">Grade A</option>
                            <option value="B">Grade B</option>
                            <option value="R">Grade R</option>
                        </select>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 125px; gap: 0.25rem; align-items: center;">
                        <input type="text" id="newBatchInput_${rowCounter}" class="form-control" style="display: none; font-size: 0.75rem; height: 26px; padding: 0.15rem 0.4rem;" placeholder="Nomor batch baru..." oninput="onNewBatchInput(${rowCounter})">
                        <input type="date" name="items[${rowCounter}][expired_tgl]" id="expiredTgl_${rowCounter}" class="form-control" style="font-size: 0.75rem; height: 26px; padding: 0.1rem 0.35rem;" title="Tgl Kadaluarsa (Opsional)">
                    </div>
                </div>
            </div>
        </td>
        <td style="text-align: center; width: 55px;">
            <span id="satuanLabel_${rowCounter}" class="row-satuan" style="font-weight: 700; color: #475569; font-size: 0.8rem;">-</span>
        </td>
        <td style="text-align: right; width: 90px;">
            <span id="stokSistemDisplay_${rowCounter}" style="font-weight: 700; font-family: monospace; font-size: 0.85rem; color: #334155;">0,00</span>
            <input type="hidden" name="items[${rowCounter}][stok_sistem_qty]" id="stokSistem_${rowCounter}" value="0">
            <input type="hidden" name="items[${rowCounter}][harga_satuan]" id="hargaSatuan_${rowCounter}" value="0">
        </td>
        <td style="text-align: right; background: #f0fdf4; width: 100px;">
            <input type="number" 
                   step="any"
                   min="0"
                   name="items[${rowCounter}][stok_fisik_qty]" 
                   id="stokFisik_${rowCounter}" 
                   class="form-control item-fisik adj-input-fisik" 
                   value="0" 
                   placeholder="0"
                   style="text-align: right; font-weight: 700; font-family: monospace;"
                   oninput="calculateRow(${rowCounter})" required>
        </td>
        <td style="text-align: right; width: 85px;" id="cellSelisihQty_${rowCounter}">
            <span id="badgeSelisih_${rowCounter}" class="badge-selisih-qty match">0,00</span>
            <input type="hidden" id="selisihQty_${rowCounter}" value="0">
        </td>
        <td style="text-align: right; width: 105px;">
            <span id="hargaSatuanDisplay_${rowCounter}" style="font-family: monospace; font-weight: 600; color: #475569; font-size: 0.825rem;">Rp 0</span>
        </td>
        <td style="text-align: right; width: 115px;">
            <span id="totalFisikDisplay_${rowCounter}" style="font-family: monospace; font-weight: 700; color: #0f172a; font-size: 0.825rem;">Rp 0</span>
        </td>
        <td style="text-align: right; width: 115px;" id="cellSelisihNilai_${rowCounter}">
            <span id="totalSelisihNilaiDisplay_${rowCounter}" style="font-family: monospace; font-weight: 800; color: #64748b; font-size: 0.825rem;">Rp 0</span>
        </td>
        <td class="col-adj-catatan" style="min-width: 200px;">
            <input type="text" 
                   name="items[${rowCounter}][alasan_txt]" 
                   class="form-control" 
                   style="font-size: 0.8rem; width: 100%;" 
                   placeholder="Alasan selisih (opsional)">
        </td>
        <td style="text-align: center; width: 40px;">
            ${deleteButtonHtml}
        </td>
    `;

    tbody.appendChild(tr);
    attachBarangPickerEvents(rowCounter);
    updateRowNumbers();
    recalculateSummary();
    return rowCounter;
}

/**
 * Hapus Baris (Baris pertama tidak dapat dihapus)
 */
function removeAdjustmentRow(btn) {
    const rows = document.querySelectorAll('.adj-item-row');
    if (rows.length <= 1) {
        showAdjToast({
            type: 'warning',
            title: 'Baris Tidak Dapat Dihapus',
            message: 'Minimal harus ada 1 baris barang penyesuaian. Baris pertama tidak dapat dihapus.'
        });
        return;
    }

    const tr = btn.closest('tr');
    if (!tr) return;

    // Pastikan bukan baris pertama
    const tbody = document.getElementById('adjItemsTbody');
    if (tbody && tbody.firstElementChild === tr) {
        showAdjToast({
            type: 'warning',
            title: 'Baris Tidak Dapat Dihapus',
            message: 'Baris pertama tidak dapat dihapus.'
        });
        return;
    }

    tr.remove();
    updateRowNumbers();
    recalculateSummary();
}

/**
 * Perbarui Nomor Urut Baris (1, 2, 3...)
 */
function updateRowNumbers() {
    const rows = document.querySelectorAll('.adj-item-row');
    rows.forEach((row, idx) => {
        const numCol = row.querySelector('.row-num');
        if (numCol) {
            numCol.textContent = idx + 1;
        }

        // Pastikan baris index ke-0 (pertama) tombol hapusnya selalu disabled
        const removeBtn = row.querySelector('button[title*="Hapus"], button[title*="pertama"]');
        if (removeBtn) {
            if (idx === 0) {
                removeBtn.disabled = true;
                removeBtn.className = 'btn btn-secondary btn-sm';
                removeBtn.removeAttribute('onclick');
                removeBtn.title = 'Baris pertama tidak dapat dihapus';
                removeBtn.style.opacity = '0.3';
                removeBtn.style.cursor = 'not-allowed';
                removeBtn.style.background = '';
                removeBtn.style.borderColor = '';
                removeBtn.style.color = '';
                removeBtn.innerHTML = '&times;';
            } else {
                removeBtn.disabled = false;
                removeBtn.className = 'btn btn-danger btn-sm';
                removeBtn.setAttribute('onclick', 'removeAdjustmentRow(this)');
                removeBtn.title = 'Hapus Baris';
                removeBtn.style.opacity = '1';
                removeBtn.style.cursor = 'pointer';
                removeBtn.style.background = '#dc2626';
                removeBtn.style.borderColor = '#dc2626';
                removeBtn.style.color = '#ffffff';
                removeBtn.innerHTML = '&times;';
            }
        }
    });
}

/**
 * Event saat barang dipilih
 */
function onBarangChanged(rowId) {
    fetchItemStock(rowId);
}

/**
 * AJAX Ambil Stok Sistem & Harga Pokok Barang di Gudang yang dipilih
 */
function fetchItemStock(rowId, savedItem = null) {
    const gudangSelect = document.getElementById('adjGudangSelect');
    const barangSelect = document.querySelector(`select[name="items[${rowId}][barang_id]"]`);

    if (!gudangSelect || !barangSelect) return;

    const gudangId = gudangSelect.value;
    const barangId = barangSelect.value;

    if (!gudangId) {
        applyAdjFieldError(gudangSelect, 'Gudang Lokasi wajib dipilih terlebih dahulu.', true);
        showAdjToast({
            type: 'error',
            title: 'Gudang Belum Dipilih',
            message: 'Silakan pilih Gudang Penyimpanan terlebih dahulu.'
        });
        gudangSelect.focus();
        barangSelect.value = '';
        return;
    }

    if (!barangId) {
        resetRowValues(rowId);
        return;
    }

    const infoUrl = (window.adjConfig && window.adjConfig.ajaxItemInfoUrl)
        ? `${window.adjConfig.ajaxItemInfoUrl}?gudang_id=${encodeURIComponent(gudangId)}&barang_id=${encodeURIComponent(barangId)}`
        : `/gudang/adjustment/ajax-item-info?gudang_id=${encodeURIComponent(gudangId)}&barang_id=${encodeURIComponent(barangId)}`;

    fetch(infoUrl)
        .then(response => response.json())
        .then(result => {
            if (result.success && result.data) {
                const data = result.data;
                const satuan = data.satuan_cd || 'KG';
                const hasGrade = Boolean(data.has_grade);
                const defaultGrade = hasGrade ? 'A' : 'NON-GRADE';

                const satEl = document.getElementById(`satuanLabel_${rowId}`);
                if (satEl) satEl.textContent = satuan;

                const stokSistemVal = parseFloat(data.stok_sistem_qty) || 0;
                const hargaSatuanVal = parseFloat(data.harga_satuan) || 0;

                const stokSisInput = document.getElementById(`stokSistem_${rowId}`);
                if (stokSisInput) stokSisInput.value = stokSistemVal;

                const hargaSatuanInput = document.getElementById(`hargaSatuan_${rowId}`);
                if (hargaSatuanInput) hargaSatuanInput.value = hargaSatuanVal;

                const stokSisDisplay = document.getElementById(`stokSistemDisplay_${rowId}`);
                if (stokSisDisplay) {
                    stokSisDisplay.textContent = formatNumber(stokSistemVal);
                }

                const hargaDisplay = document.getElementById(`hargaSatuanDisplay_${rowId}`);
                if (hargaDisplay) {
                    hargaDisplay.textContent = formatRp(hargaSatuanVal);
                }

                const fisikEl = document.getElementById(`stokFisik_${rowId}`);
                if (fisikEl) {
                    fisikEl.value = stokSistemVal;
                }

                // Batch, Grade & Expired Date Wrap (selalu tampil agar user bisa pilih batch eksisting atau buat batch baru)
                const batchWrap = document.getElementById(`batchWrap_${rowId}`);
                const batchSelect = document.getElementById(`batchSelect_${rowId}`);
                const gradeSelect = document.getElementById(`gradeSelect_${rowId}`);
                const expiredEl = document.getElementById(`expiredTgl_${rowId}`);
                const newBatchInput = document.getElementById(`newBatchInput_${rowId}`);
                const batchHidden = document.getElementById(`batchValue_${rowId}`);

                if (gradeSelect) {
                    gradeSelect.value = defaultGrade;
                }
                if (expiredEl) {
                    expiredEl.value = '';
                }
                if (newBatchInput) {
                    newBatchInput.value = '';
                    newBatchInput.style.display = 'none';
                }
                if (batchHidden) {
                    batchHidden.value = '';
                }

                if (batchSelect) {
                    batchSelect.dataset.totalStok = stokSistemVal;
                    batchSelect.dataset.defaultHarga = hargaSatuanVal;
                    batchSelect.dataset.hasGrade = hasGrade ? '1' : '0';

                    batchSelect.innerHTML = '<option value="">[Semua Batch / Akumulatif]</option>';
                    if (data.batches && data.batches.length > 0) {
                        data.batches.forEach(b => {
                            const opt = document.createElement('option');
                            opt.value = b.batch_no;
                            const gradeInfo = b.grade_cd && b.grade_cd !== 'NON-GRADE' ? ` [${b.grade_cd}]` : '';
                            opt.textContent = `${b.batch_no}${gradeInfo} (Sisa: ${formatNumber(b.sisa_qty)} ${satuan})`;
                            opt.dataset.sisa = b.sisa_qty;
                            opt.dataset.harga = b.harga_satuan;
                            opt.dataset.grade = b.grade_cd || defaultGrade;
                            opt.dataset.expired = b.expired_tgl || '';
                            batchSelect.appendChild(opt);
                        });
                    }
                    const newOpt = document.createElement('option');
                    newOpt.value = '__NEW_BATCH__';
                    newOpt.textContent = '[+ Buat Batch Baru]';
                    batchSelect.appendChild(newOpt);
                }

                if (batchWrap) {
                    batchWrap.style.display = 'block';
                }

                // Jika mode edit / old input, pulihkan nilai baris tersimpan
                if (savedItem) {
                    const savedBatch = savedItem.batch_no ? String(savedItem.batch_no).trim() : '';
                    if (batchSelect && savedBatch) {
                        const matchingOpt = Array.from(batchSelect.options).find(o => o.value === savedBatch);
                        if (matchingOpt) {
                            batchSelect.value = savedBatch;
                            onBatchChanged(rowId, true);
                        } else {
                            batchSelect.value = '__NEW_BATCH__';
                            onBatchChanged(rowId, true);
                            if (newBatchInput) newBatchInput.value = savedBatch;
                            if (batchHidden) batchHidden.value = savedBatch;
                        }
                    }

                    if (savedItem.stok_sistem_qty !== undefined && savedItem.stok_sistem_qty !== null) {
                        if (stokSisInput) stokSisInput.value = parseFloat(savedItem.stok_sistem_qty) || 0;
                        if (stokSisDisplay) stokSisDisplay.textContent = formatNumber(parseFloat(savedItem.stok_sistem_qty) || 0);
                    }
                    if (savedItem.harga_satuan !== undefined && savedItem.harga_satuan !== null && parseFloat(savedItem.harga_satuan) > 0) {
                        const savedHarga = parseFloat(savedItem.harga_satuan);
                        if (hargaSatuanInput) hargaSatuanInput.value = savedHarga;
                        if (hargaDisplay) hargaDisplay.textContent = formatRp(savedHarga);
                    }
                    if (fisikEl && savedItem.stok_fisik_qty !== undefined && savedItem.stok_fisik_qty !== null) {
                        fisikEl.value = parseFloat(savedItem.stok_fisik_qty);
                    }
                    if (gradeSelect && savedItem.grade_cd) {
                        gradeSelect.value = savedItem.grade_cd;
                    }
                    if (expiredEl && savedItem.expired_tgl) {
                        expiredEl.value = savedItem.expired_tgl;
                    }
                    const alasanInput = document.querySelector(`input[name="items[${rowId}][alasan_txt]"]`);
                    if (alasanInput && savedItem.alasan_txt) {
                        alasanInput.value = savedItem.alasan_txt;
                    }
                }

                calculateRow(rowId);
            }
        })
        .catch(err => {
            console.error('Error fetching stock info:', err);
        });
}

/**
 * Sinkronisasi input batch baru ke hidden field batch_no
 */
function onNewBatchInput(rowId) {
    const newBatchInput = document.getElementById(`newBatchInput_${rowId}`);
    const batchHidden = document.getElementById(`batchValue_${rowId}`);
    if (newBatchInput && batchHidden) {
        batchHidden.value = newBatchInput.value.trim();
    }
}

/**
 * Event jika pengguna memilih nomor batch tertentu, kembali ke Akumulatif, atau membuat Batch Baru
 */
function onBatchChanged(rowId, preserveFisik = false) {
    const batchSelect = document.getElementById(`batchSelect_${rowId}`);
    if (!batchSelect) return;

    const batchHidden = document.getElementById(`batchValue_${rowId}`);
    const newBatchInput = document.getElementById(`newBatchInput_${rowId}`);
    const gradeSelect = document.getElementById(`gradeSelect_${rowId}`);
    const expiredEl = document.getElementById(`expiredTgl_${rowId}`);
    const stokSisInput = document.getElementById(`stokSistem_${rowId}`);
    const stokSisDisplay = document.getElementById(`stokSistemDisplay_${rowId}`);
    const hargaInput = document.getElementById(`hargaSatuan_${rowId}`);
    const hargaDisplay = document.getElementById(`hargaSatuanDisplay_${rowId}`);
    const fisikEl = document.getElementById(`stokFisik_${rowId}`);

    const totalStok = parseFloat(batchSelect.dataset.totalStok) || 0;
    const defaultHarga = parseFloat(batchSelect.dataset.defaultHarga) || 0;
    const hasGrade = batchSelect.dataset.hasGrade === '1';
    const defaultGrade = hasGrade ? 'A' : 'NON-GRADE';

    const selectedVal = batchSelect.value;

    if (selectedVal === '') {
        // Kembali ke [Semua Batch / Akumulatif]: reset stokSistem ke total akumulatif gudang
        if (newBatchInput) {
            newBatchInput.style.display = 'none';
            newBatchInput.value = '';
        }
        if (batchHidden) batchHidden.value = '';
        if (stokSisInput) stokSisInput.value = totalStok;
        if (stokSisDisplay) stokSisDisplay.textContent = formatNumber(totalStok);
        if (hargaInput) hargaInput.value = defaultHarga;
        if (hargaDisplay) hargaDisplay.textContent = formatRp(defaultHarga);
        if (!preserveFisik && fisikEl) fisikEl.value = totalStok;
        if (gradeSelect) gradeSelect.value = defaultGrade;
        if (expiredEl) expiredEl.value = '';

        calculateRow(rowId);
        return;
    }

    if (selectedVal === '__NEW_BATCH__') {
        if (newBatchInput) {
            newBatchInput.style.display = 'block';
            if (!preserveFisik) newBatchInput.focus();
            if (batchHidden) batchHidden.value = newBatchInput.value.trim();
        }
        if (stokSisInput) stokSisInput.value = 0;
        if (stokSisDisplay) stokSisDisplay.textContent = formatNumber(0);
        if (hargaInput) hargaInput.value = defaultHarga;
        if (hargaDisplay) hargaDisplay.textContent = formatRp(defaultHarga);
        if (!preserveFisik && fisikEl) fisikEl.value = 0;
        if (gradeSelect && !preserveFisik) gradeSelect.value = defaultGrade;
        if (expiredEl && !preserveFisik) expiredEl.value = '';

        calculateRow(rowId);
        return;
    }

    // Batch eksisting terpilih
    const selectedOpt = batchSelect.options[batchSelect.selectedIndex];
    if (selectedOpt) {
        if (newBatchInput) {
            newBatchInput.style.display = 'none';
            newBatchInput.value = '';
        }
        if (batchHidden) batchHidden.value = selectedOpt.value;

        const sisa = parseFloat(selectedOpt.dataset.sisa) || 0;
        const harga = parseFloat(selectedOpt.dataset.harga) || 0;
        const batchGrade = selectedOpt.dataset.grade || defaultGrade;
        const batchExpired = selectedOpt.dataset.expired || '';

        if (stokSisInput) stokSisInput.value = sisa;
        if (stokSisDisplay) stokSisDisplay.textContent = formatNumber(sisa);

        const effectiveHarga = harga > 0 ? harga : defaultHarga;
        if (hargaInput) hargaInput.value = effectiveHarga;
        if (hargaDisplay) hargaDisplay.textContent = formatRp(effectiveHarga);

        if (!preserveFisik && fisikEl) fisikEl.value = sisa;
        if (gradeSelect) gradeSelect.value = batchGrade;
        if (expiredEl) expiredEl.value = batchExpired;

        calculateRow(rowId);
    }
}

/**
 * Kalkulasi Nilai Baris Realtime (Setiap Kolom Mandiri Tanpa Tumpukan)
 */
function calculateRow(rowId) {
    const stokSistemEl = document.getElementById(`stokSistem_${rowId}`);
    const hargaSatuanEl = document.getElementById(`hargaSatuan_${rowId}`);
    const stokFisikEl = document.getElementById(`stokFisik_${rowId}`);

    if (!stokSistemEl || !hargaSatuanEl || !stokFisikEl) return;

    const stokSistem = parseFloat(stokSistemEl.value) || 0;
    const hargaSatuan = parseFloat(hargaSatuanEl.value) || 0;
    const stokFisik = parseFloat(stokFisikEl.value) || 0;

    // 1. Tampilkan Harga Pokok
    const hargaDisplay = document.getElementById(`hargaSatuanDisplay_${rowId}`);
    if (hargaDisplay) {
        hargaDisplay.textContent = formatRp(hargaSatuan);
    }

    // 2. Total Fisik Nilai = Fisik * Harga (Kolom Mandiri)
    const totalFisik = stokFisik * hargaSatuan;
    const totalFisikDisplay = document.getElementById(`totalFisikDisplay_${rowId}`);
    if (totalFisikDisplay) {
        totalFisikDisplay.textContent = formatRp(totalFisik);
    }

    // 3. Selisih Qty = Fisik - Sistem
    const selisihQty = Math.round((stokFisik - stokSistem) * 10000) / 10000;
    const selisihQtyInput = document.getElementById(`selisihQty_${rowId}`);
    if (selisihQtyInput) selisihQtyInput.value = selisihQty;

    // Badge Selisih Qty Tampilan (Hanya angka kuantitas, bersih)
    const badgeEl = document.getElementById(`badgeSelisih_${rowId}`);
    if (badgeEl) {
        if (selisihQty < 0) {
            badgeEl.className = 'badge-selisih-qty defisit';
            badgeEl.textContent = formatNumber(selisihQty);
        } else if (selisihQty > 0) {
            badgeEl.className = 'badge-selisih-qty surplus';
            badgeEl.textContent = '+' + formatNumber(selisihQty);
        } else {
            badgeEl.className = 'badge-selisih-qty match';
            badgeEl.textContent = '0,00';
        }
    }

    // 4. Selisih Nilai = Selisih Qty * Harga (Kolom Mandiri)
    const selisihNilai = selisihQty * hargaSatuan;
    const nilaiDisplayEl = document.getElementById(`totalSelisihNilaiDisplay_${rowId}`);
    if (nilaiDisplayEl) {
        if (selisihNilai < 0) {
            nilaiDisplayEl.style.color = '#dc2626';
            nilaiDisplayEl.textContent = '-' + formatRp(Math.abs(selisihNilai));
        } else if (selisihNilai > 0) {
            nilaiDisplayEl.style.color = '#16a34a';
            nilaiDisplayEl.textContent = '+' + formatRp(selisihNilai);
        } else {
            nilaiDisplayEl.style.color = '#64748b';
            nilaiDisplayEl.textContent = 'Rp 0';
        }
    }

    recalculateSummary();
}

/**
 * Hitung Akumulasi Total di Bar Ringkasan & Table Footer (Sama dengan Terima Barang)
 */
function recalculateSummary() {
    let totalItems = 0;
    let totalRows = 0;
    let surplusCount = 0;
    let defisitCount = 0;
    let sumSistemQty = 0;
    let sumFisikQty = 0;
    let sumSelisihQty = 0;
    let sumFisikNilai = 0;
    let sumSelisihNilai = 0;

    document.querySelectorAll('.adj-item-row').forEach(tr => {
        totalRows++;
        const rowId = tr.dataset.rowId;
        const barangSelect = tr.querySelector('.row-barang-select');
        if (barangSelect && barangSelect.value) {
            totalItems++;
            const stokSistem = parseFloat(document.getElementById(`stokSistem_${rowId}`)?.value) || 0;
            const stokFisik = parseFloat(document.getElementById(`stokFisik_${rowId}`)?.value) || 0;
            const selisihQty = parseFloat(document.getElementById(`selisihQty_${rowId}`)?.value) || 0;
            const harga = parseFloat(document.getElementById(`hargaSatuan_${rowId}`)?.value) || 0;

            if (selisihQty > 0) surplusCount++;
            else if (selisihQty < 0) defisitCount++;

            sumSistemQty += stokSistem;
            sumFisikQty += stokFisik;
            sumSelisihQty += selisihQty;
            sumFisikNilai += (stokFisik * harga);
            sumSelisihNilai += (selisihQty * harga);
        }
    });

    // 1. Update Table Footer (tfoot)
    const tfootSistemEl = document.getElementById('tfootTotalSistemDisplay');
    const tfootFisikEl = document.getElementById('tfootTotalFisikDisplay');
    const tfootSelisihEl = document.getElementById('tfootTotalSelisihDisplay');
    const tfootFisikNilaiEl = document.getElementById('tfootTotalFisikNilaiDisplay');
    const tfootSelisihNilaiEl = document.getElementById('tfootTotalSelisihNilaiDisplay');

    if (tfootSistemEl) tfootSistemEl.textContent = formatNumber(sumSistemQty);
    if (tfootFisikEl) tfootFisikEl.textContent = formatNumber(sumFisikQty);
    if (tfootSelisihEl) {
        const sign = sumSelisihQty > 0 ? '+' : '';
        tfootSelisihEl.textContent = sign + formatNumber(sumSelisihQty);
        tfootSelisihEl.style.color = sumSelisihQty < 0 ? '#dc2626' : (sumSelisihQty > 0 ? '#16a34a' : '#0f172a');
    }
    if (tfootFisikNilaiEl) {
        tfootFisikNilaiEl.textContent = formatRp(sumFisikNilai);
    }
    if (tfootSelisihNilaiEl) {
        const sign = sumSelisihNilai > 0 ? '+' : (sumSelisihNilai < 0 ? '-' : '');
        tfootSelisihNilaiEl.textContent = sign + formatRp(Math.abs(sumSelisihNilai));
        tfootSelisihNilaiEl.style.color = sumSelisihNilai < 0 ? '#dc2626' : (sumSelisihNilai > 0 ? '#16a34a' : '#0f172a');
    }

    // 2. Update Card Footer Summary Metrics & Top Summary Pill
    const sumItemEl = document.getElementById('summaryTotalItem');
    const sumSurplusEl = document.getElementById('summarySurplus');
    const sumDefisitEl = document.getElementById('summaryDefisit');
    const sumQtyEl = document.getElementById('summarySelisihQty');
    const sumNilaiEl = document.getElementById('summarySelisihNilai');
    const badgeItemCountEl = document.getElementById('badgeItemCount');
    const topLiveItemEl = document.getElementById('topLiveItemCount');
    const topLiveNetEl = document.getElementById('topLiveNetValue');

    const netSign = sumSelisihNilai > 0 ? '+' : (sumSelisihNilai < 0 ? '-' : '');
    const netText = netSign + formatRp(Math.abs(sumSelisihNilai));
    const netColor = sumSelisihNilai < 0 ? '#dc2626' : (sumSelisihNilai > 0 ? '#16a34a' : '#0f172a');

    if (sumItemEl) sumItemEl.textContent = totalItems + ' Komoditas';
    if (sumSurplusEl) sumSurplusEl.textContent = surplusCount + ' Item';
    if (sumDefisitEl) sumDefisitEl.textContent = defisitCount + ' Item';
    if (sumQtyEl) {
        const sign = sumSelisihQty > 0 ? '+' : '';
        sumQtyEl.textContent = sign + formatNumber(sumSelisihQty);
        sumQtyEl.style.color = sumSelisihQty < 0 ? '#dc2626' : (sumSelisihQty > 0 ? '#16a34a' : '#0f172a');
    }
    if (sumNilaiEl) {
        sumNilaiEl.textContent = netText;
        sumNilaiEl.style.color = netColor;
    }
    if (badgeItemCountEl) {
        badgeItemCountEl.textContent = `(${totalRows} baris)`;
    }
    if (topLiveItemEl) {
        topLiveItemEl.textContent = totalItems + ' Item';
    }
    if (topLiveNetEl) {
        topLiveNetEl.textContent = netText;
        topLiveNetEl.style.color = netColor;
    }
}

/**
 * Escape karakter HTML untuk keamanan rendering DOM
 */
function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

/**
 * Sinkronkan teks input pencarian komoditas dengan value select tersimpan
 */
function syncBarangSearchLabel(rowId) {
    const searchInput = document.getElementById(`barangSearch_${rowId}`);
    const barangSelect = document.querySelector(`select[name="items[${rowId}][barang_id]"]`);
    if (!searchInput || !barangSelect) return;

    const val = barangSelect.value;
    if (!val) {
        searchInput.value = '';
        return;
    }

    const found = barangCatalog.find(item => String(item.barang_id) === String(val));
    if (found) {
        searchInput.value = `${found.barang_nm} (${found.barang_cd})`;
        return;
    }

    const opt = barangSelect.options[barangSelect.selectedIndex];
    if (opt && opt.textContent) {
        searchInput.value = opt.textContent.trim();
    }
}

/**
 * Pasang event listener pencarian cepat komoditas pada baris tertentu
 */
function attachBarangPickerEvents(rowId) {
    const searchInput = document.getElementById(`barangSearch_${rowId}`);
    const dropdown = document.getElementById(`barangDropdown_${rowId}`);
    if (!searchInput || !dropdown) return;

    let highlightedIdx = -1;

    searchInput.addEventListener('focus', function () {
        highlightedIdx = -1;
        openBarangDropdown(rowId, '');
    });

    searchInput.addEventListener('click', function (e) {
        e.stopPropagation();
        if (dropdown.style.display !== 'block') {
            highlightedIdx = -1;
            openBarangDropdown(rowId, '');
        }
    });

    searchInput.addEventListener('input', function () {
        highlightedIdx = -1;
        const query = this.value.trim();
        if (query === '') {
            const barangSelect = document.querySelector(`select[name="items[${rowId}][barang_id]"]`);
            if (barangSelect && barangSelect.value) {
                barangSelect.value = '';
                resetRowValues(rowId);
            }
        }
        openBarangDropdown(rowId, query);
    });

    searchInput.addEventListener('keydown', function (e) {
        const options = dropdown.querySelectorAll('.adj-barang-option');
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (dropdown.style.display !== 'block') {
                openBarangDropdown(rowId, this.value.trim());
                return;
            }
            if (options.length > 0) {
                highlightedIdx = Math.min(highlightedIdx + 1, options.length - 1);
                updateDropdownHighlight(options, highlightedIdx);
            }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (options.length > 0) {
                highlightedIdx = Math.max(highlightedIdx - 1, 0);
                updateDropdownHighlight(options, highlightedIdx);
            }
        } else if (e.key === 'Enter') {
            if (dropdown.style.display === 'block' && options.length > 0) {
                e.preventDefault();
                const targetOpt = highlightedIdx >= 0 ? options[highlightedIdx] : options[0];
                if (targetOpt) targetOpt.click();
            }
        } else if (e.key === 'Escape') {
            closeAllBarangDropdowns();
        }
    });
}

function updateDropdownHighlight(options, idx) {
    options.forEach((opt, i) => {
        if (i === idx) {
            opt.classList.add('active');
            opt.scrollIntoView({ block: 'nearest' });
        } else {
            opt.classList.remove('active');
        }
    });
}

function closeAllBarangDropdowns() {
    document.querySelectorAll('.adj-barang-dropdown').forEach(el => {
        el.style.display = 'none';
    });
    activeDropdownRowId = null;
}

/**
 * Tampilkan dropdown pencarian komoditas dengan posisi fixed agar tidak terpotong scroll tabel
 */
function openBarangDropdown(rowId, query) {
    const searchInput = document.getElementById(`barangSearch_${rowId}`);
    const dropdown = document.getElementById(`barangDropdown_${rowId}`);
    if (!searchInput || !dropdown) return;

    closeAllBarangDropdowns();
    activeDropdownRowId = rowId;

    const gudangSelect = document.getElementById('adjGudangSelect');
    if (!gudangSelect || !gudangSelect.value) {
        dropdown.innerHTML = '<div class="adj-barang-empty">Pilih Gudang Penyimpanan terlebih dahulu.</div>';
    } else if (barangCatalog.length === 0) {
        dropdown.innerHTML = '<div class="adj-barang-empty">Tidak ada komoditas terdaftar di gudang ini.</div>';
    } else {
        const q = (query || '').toLowerCase();
        const filtered = q
            ? barangCatalog.filter(item =>
                item.barang_nm.toLowerCase().includes(q) ||
                item.barang_cd.toLowerCase().includes(q)
            )
            : barangCatalog;

        if (filtered.length === 0) {
            dropdown.innerHTML = '<div class="adj-barang-empty">Komoditas tidak ditemukan.</div>';
        } else {
            let html = '';
            let lastGroup = null;
            filtered.forEach(item => {
                if (item.groupName !== lastGroup) {
                    lastGroup = item.groupName;
                    html += `<div class="adj-barang-group-label">${escapeHtml(item.groupName)}</div>`;
                }
                const stokMeta = item.stok_sistem > 0 ? `Stok: ${item.stok_label}` : `Stok: 0 ${item.satuan}`;
                html += `<div class="adj-barang-option" data-barang-id="${item.barang_id}">
                    <span class="adj-barang-option-name">${escapeHtml(item.barang_nm)} (${escapeHtml(item.barang_cd)})</span>
                    <span class="adj-barang-option-meta">${escapeHtml(stokMeta)}</span>
                </div>`;
            });
            dropdown.innerHTML = html;

            dropdown.querySelectorAll('.adj-barang-option').forEach(optEl => {
                optEl.addEventListener('click', function (e) {
                    e.stopPropagation();
                    const bId = this.dataset.barangId;
                    const item = barangCatalog.find(it => String(it.barang_id) === String(bId));
                    if (item) {
                        selectBarangOption(rowId, item);
                    }
                });
            });
        }
    }

    const rect = searchInput.getBoundingClientRect();
    const width = Math.max(rect.width, 380);
    const spaceBelow = window.innerHeight - rect.bottom;
    const maxHeight = 280;

    dropdown.style.width = width + 'px';
    dropdown.style.left = Math.min(rect.left, window.innerWidth - width - 12) + 'px';
    if (spaceBelow < 180 && rect.top > 200) {
        dropdown.style.top = 'auto';
        dropdown.style.bottom = (window.innerHeight - rect.top + 4) + 'px';
    } else {
        dropdown.style.bottom = 'auto';
        dropdown.style.top = (rect.bottom + 4) + 'px';
        dropdown.style.maxHeight = Math.min(maxHeight, Math.max(140, spaceBelow - 12)) + 'px';
    }
    dropdown.style.display = 'block';
}

function selectBarangOption(rowId, item) {
    const barangSelect = document.querySelector(`select[name="items[${rowId}][barang_id]"]`);
    const searchInput = document.getElementById(`barangSearch_${rowId}`);
    if (!barangSelect) return;

    barangSelect.value = String(item.barang_id);
    if (searchInput) {
        searchInput.value = `${item.barang_nm} (${item.barang_cd})`;
        clearAdjFieldError(searchInput);
    }
    closeAllBarangDropdowns();
    onBarangChanged(rowId);
}

/**
 * Muat seluruh batch stok aktif (> 0) di gudang untuk Opname Massal
 */
function loadBulkStok() {
    hideAdjAlert();
    const gudangSelect = document.getElementById('adjGudangSelect');
    const kategoriSelect = document.getElementById('bulkKategoriSelect');
    const btnLoad = document.getElementById('btnLoadBulkStok');
    const statusEl = document.getElementById('bulkLoadStatus');

    if (!gudangSelect || !gudangSelect.value) {
        applyAdjFieldError(gudangSelect, 'Gudang Lokasi wajib dipilih sebelum memuat stok.', true);
        showAdjToast({
            type: 'error',
            title: 'Gudang Belum Dipilih',
            message: 'Silakan pilih Gudang Penyimpanan terlebih dahulu sebelum memuat stok massal.'
        });
        if (gudangSelect) {
            gudangSelect.scrollIntoView({ behavior: 'smooth', block: 'center' });
            gudangSelect.focus();
        }
        return;
    }

    const gudangId = gudangSelect.value;
    const jenisCd = kategoriSelect ? kategoriSelect.value : '';
    const baseUrl = (window.adjConfig && window.adjConfig.ajaxBulkStokUrl)
        ? window.adjConfig.ajaxBulkStokUrl
        : '/gudang/adjustment/ajax-bulk-stok';

    let url = `${baseUrl}?gudang_id=${encodeURIComponent(gudangId)}`;
    if (jenisCd) {
        url += `&jenis_cd=${encodeURIComponent(jenisCd)}`;
    }

    const originalBtnHtml = btnLoad ? btnLoad.innerHTML : '';
    if (btnLoad) {
        btnLoad.disabled = true;
        btnLoad.textContent = 'Memuat...';
    }
    if (statusEl) {
        statusEl.textContent = 'Mengambil data batch stok gudang...';
    }

    fetch(url)
        .then(res => res.json())
        .then(res => {
            if (!res.success || !Array.isArray(res.data)) {
                const errMsg = res.message || 'Gagal memuat stok gudang untuk opname massal.';
                showAdjToast({
                    type: 'error',
                    title: 'Gagal Memuat Stok',
                    message: errMsg
                });
                if (statusEl) statusEl.textContent = '';
                return;
            }

            const items = res.data;
            if (items.length === 0) {
                const emptyMsg = 'Tidak ada batch stok aktif (> 0) untuk filter tersebut.';
                if (statusEl) {
                    statusEl.textContent = emptyMsg;
                }
                showAdjToast({
                    type: 'info',
                    title: 'Data Stok Kosong',
                    message: emptyMsg
                });
                return;
            }

            // Kumpulkan kunci unik baris yang sudah ada: barang_id|batch_no|grade_cd
            const existingKeys = new Set();
            document.querySelectorAll('.adj-item-row').forEach(tr => {
                const rid = tr.dataset.rowId;
                const bSel = tr.querySelector('.row-barang-select');
                const bId = bSel ? bSel.value : '';
                if (!bId) return;
                const batchVal = (document.getElementById(`batchValue_${rid}`)?.value || '').trim();
                const gradeVal = (document.getElementById(`gradeSelect_${rid}`)?.value || 'NON-GRADE').trim();
                existingKeys.add(`${bId}|${batchVal}|${gradeVal}`);
            });

            // Hapus baris kosong awal bila belum terisi komoditas
            const tbody = document.getElementById('adjItemsTbody');
            if (tbody) {
                Array.from(tbody.querySelectorAll('.adj-item-row')).forEach(tr => {
                    const bSel = tr.querySelector('.row-barang-select');
                    if (bSel && !bSel.value) {
                        tr.remove();
                    }
                });
            }

            let addedCount = 0;
            let skippedCount = 0;

            items.forEach(item => {
                const gradeVal = item.grade_cd || (item.has_grade ? 'A' : 'NON-GRADE');
                const batchVal = (item.batch_no || '').trim();
                const key = `${item.barang_id}|${batchVal}|${gradeVal}`;

                if (existingKeys.has(key)) {
                    skippedCount++;
                    return;
                }

                existingKeys.add(key);
                addBulkAdjustmentRow(item);
                addedCount++;
            });

            // Jika tidak ada satupun baris tersisa (misal semua ter-skip dan tbody kosong)
            if (tbody && tbody.children.length === 0) {
                addAdjustmentRow();
            }

            updateRowNumbers();
            recalculateSummary();

            if (statusEl) {
                let msg = `Ditambahkan ${addedCount} batch stok.`;
                if (skippedCount > 0) {
                    msg += ` (${skippedCount} batch dilewati karena sudah ada di tabel).`;
                }
                statusEl.textContent = msg;
            }
            if (addedCount > 0) {
                const toastMsg = skippedCount > 0
                    ? `Ditambahkan ${addedCount} batch stok (${skippedCount} batch sudah ada di tabel).`
                    : `Berhasil memuat ${addedCount} batch stok gudang.`;
                showAdjToast({
                    type: 'success',
                    title: 'Muat Stok Gudang',
                    message: toastMsg
                });
            } else {
                showAdjToast({
                    type: 'info',
                    title: 'Muat Stok Gudang',
                    message: `Semua ${skippedCount} batch stok sudah ada di tabel.`
                });
            }
        })
        .catch(err => {
            console.error('Error loading bulk stok:', err);
            showAdjToast({
                type: 'error',
                title: 'Koneksi Gagal',
                message: 'Gagal menghubungi server saat memuat stok gudang.'
            });
            if (statusEl) statusEl.textContent = '';
        })
        .finally(() => {
            if (btnLoad) {
                btnLoad.disabled = false;
                btnLoad.innerHTML = originalBtnHtml;
            }
        });
}

/**
 * Tambahkan baris item opname massal dengan data batch & stok sistem pre-filled
 */
function addBulkAdjustmentRow(item) {
    const rid = addAdjustmentRow();
    if (!rid) return null;

    const barangSelect = document.querySelector(`select[name="items[${rid}][barang_id]"]`);
    const searchInput = document.getElementById(`barangSearch_${rid}`);
    const satuan = item.satuan_nm || 'KG';
    const hasGrade = Boolean(item.has_grade);
    const defaultGrade = hasGrade ? 'A' : 'NON-GRADE';
    const gradeVal = item.grade_cd || defaultGrade;
    const batchNo = (item.batch_no || '').trim();
    const sisaQty = parseFloat(item.sisa_qty) || 0;
    const hargaSatuan = parseFloat(item.harga_satuan) || 0;

    if (barangSelect) {
        if (!barangSelect.querySelector(`option[value="${item.barang_id}"]`)) {
            const extraOpt = document.createElement('option');
            extraOpt.value = item.barang_id;
            extraOpt.textContent = `${item.barang_nm} (${item.barang_cd})`;
            barangSelect.appendChild(extraOpt);
        }
        barangSelect.value = String(item.barang_id);
    }

    if (searchInput) {
        searchInput.value = `${item.barang_nm} (${item.barang_cd})`;
    }

    const satEl = document.getElementById(`satuanLabel_${rid}`);
    if (satEl) satEl.textContent = satuan;

    const stokSisInput = document.getElementById(`stokSistem_${rid}`);
    if (stokSisInput) stokSisInput.value = sisaQty;

    const stokSisDisplay = document.getElementById(`stokSistemDisplay_${rid}`);
    if (stokSisDisplay) stokSisDisplay.textContent = formatNumber(sisaQty);

    const hargaInput = document.getElementById(`hargaSatuan_${rid}`);
    if (hargaInput) hargaInput.value = hargaSatuan;

    const hargaDisplay = document.getElementById(`hargaSatuanDisplay_${rid}`);
    if (hargaDisplay) hargaDisplay.textContent = formatRp(hargaSatuan);

    // Kosongkan stok fisik agar staf mengisi hasil hitung fisik di lapangan
    const fisikEl = document.getElementById(`stokFisik_${rid}`);
    if (fisikEl) {
        fisikEl.value = '';
    }

    const batchWrap = document.getElementById(`batchWrap_${rid}`);
    const batchSelect = document.getElementById(`batchSelect_${rid}`);
    const batchHidden = document.getElementById(`batchValue_${rid}`);
    const gradeSelect = document.getElementById(`gradeSelect_${rid}`);
    const expiredEl = document.getElementById(`expiredTgl_${rid}`);

    if (batchSelect) {
        batchSelect.dataset.totalStok = sisaQty;
        batchSelect.dataset.defaultHarga = hargaSatuan;
        batchSelect.dataset.hasGrade = hasGrade ? '1' : '0';

        batchSelect.innerHTML = '<option value="">[Semua Batch / Akumulatif]</option>';
        if (batchNo) {
            const opt = document.createElement('option');
            opt.value = batchNo;
            const gradeInfo = gradeVal && gradeVal !== 'NON-GRADE' ? ` [${gradeVal}]` : '';
            opt.textContent = `${batchNo}${gradeInfo} (Sisa: ${formatNumber(sisaQty)} ${satuan})`;
            opt.dataset.sisa = sisaQty;
            opt.dataset.harga = hargaSatuan;
            opt.dataset.grade = gradeVal;
            opt.dataset.expired = item.expired_tgl || '';
            batchSelect.appendChild(opt);
        }
        const newOpt = document.createElement('option');
        newOpt.value = '__NEW_BATCH__';
        newOpt.textContent = '[+ Buat Batch Baru]';
        batchSelect.appendChild(newOpt);

        if (batchNo) {
            batchSelect.value = batchNo;
        }
    }

    if (batchHidden) batchHidden.value = batchNo;
    if (gradeSelect) gradeSelect.value = gradeVal;
    if (expiredEl) expiredEl.value = item.expired_tgl || '';
    if (batchWrap) batchWrap.style.display = 'block';

    calculateRow(rid);
    return rid;
}

/**
 * Isi stok_fisik_qty = stok_sistem_qty pada semua baris yang stok_fisik_qty-nya masih kosong
 */
function syncFisikEqualsSistem() {
    hideAdjAlert();
    let syncedCount = 0;

    document.querySelectorAll('.adj-item-row').forEach(tr => {
        const rid = tr.dataset.rowId;
        const barangSelect = tr.querySelector('.row-barang-select');
        if (!barangSelect || !barangSelect.value) return;

        const fisikEl = document.getElementById(`stokFisik_${rid}`);
        const sistemEl = document.getElementById(`stokSistem_${rid}`);
        if (fisikEl && sistemEl && fisikEl.value.trim() === '') {
            fisikEl.value = sistemEl.value;
            clearAdjFieldError(fisikEl);
            calculateRow(rid);
            syncedCount++;
        }
    });

    recalculateSummary();

    const statusEl = document.getElementById('bulkLoadStatus');
    const msg = syncedCount > 0
        ? `Disamakan ${syncedCount} baris kosong (Fisik = Sistem).`
        : 'Semua baris sudah memiliki nilai fisik.';
    if (statusEl) {
        statusEl.textContent = msg;
    }
    showAdjToast({
        type: syncedCount > 0 ? 'success' : 'info',
        title: 'Samakan Fisik = Sistem',
        message: msg
    });
}
