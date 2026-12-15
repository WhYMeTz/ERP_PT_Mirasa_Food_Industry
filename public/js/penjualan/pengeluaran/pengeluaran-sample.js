/**
 * JavaScript untuk Formulir Pengeluaran Sampel / Promosi (Non-PO)
 * PT Mirasa Food Industry
 */

let sampleRowIndex = 0;

document.addEventListener('DOMContentLoaded', function () {
    const tableBody = document.getElementById('sampleItemsBody');
    const btnAdd = document.getElementById('btnAddSampleRow');
    const form = document.getElementById('sampleCreateForm');

    if (btnAdd) {
        btnAdd.addEventListener('click', function () {
            addSampleRow();
        });
    }

    // Tambah 1 baris awal secara otomatis jika tabel kosong
    if (tableBody && tableBody.children.length === 0) {
        addSampleRow();
    }

    function clearSampleErr(el) {
        if (!el) return;
        el.classList.remove('po-input-error');
        const next = el.nextElementSibling;
        if (next && next.classList.contains('po-field-error-msg')) {
            next.remove();
        }
    }

    function applySampleErr(el, msg) {
        if (!el) return;
        el.classList.add('po-input-error');
        let msgEl = el.nextElementSibling;
        if (!msgEl || !msgEl.classList.contains('po-field-error-msg')) {
            msgEl = document.createElement('div');
            msgEl.className = 'po-field-error-msg';
            el.insertAdjacentElement('afterend', msgEl);
        }
        msgEl.textContent = msg;
        const clearHandler = function () {
            clearSampleErr(el);
            el.removeEventListener('input', clearHandler);
            el.removeEventListener('change', clearHandler);
        };
        el.addEventListener('input', clearHandler);
        el.addEventListener('change', clearHandler);
    }

    let sampleDraftMgr = null;
    if (typeof window.initPenjualanAutoDraft === 'function' && form) {
        sampleDraftMgr = window.initPenjualanAutoDraft({
            storageKey: 'erp_penjualan_sample_draft_v1',
            formId: 'sampleCreateForm',
            skipRestore: Boolean(window.sampleHasServerErrors),
            serialize: function () {
                const penerima = document.getElementById('penerimaInput')?.value || '';
                const keperluan = form.querySelector('[name="keperluan_txt"]')?.value || '';
                const catatanHdr = form.querySelector('[name="catatan_txt"]')?.value || '';
                const items = [];
                let hasProd = false;
                document.querySelectorAll('.sample-item-row').forEach(row => {
                    const barangId = row.querySelector('.sample-product-select')?.value || '';
                    const batchNo = row.querySelector('.sample-batch-select')?.value || 'AUTO_FIFO';
                    const qty = row.querySelector('.sample-qty-input')?.value || '1';
                    const cat = row.querySelector('input[name*="[catatan_txt]"]')?.value || '';
                    if (barangId) hasProd = true;
                    items.push({ barang_id: barangId, batch_no: batchNo, qty, catatan_txt: cat });
                });

                if (!penerima.trim() && !keperluan.trim() && !catatanHdr.trim() && !hasProd) {
                    return null;
                }

                return {
                    pengeluaran_tgl: document.getElementById('pengeluaranTgl')?.value || '',
                    tipe_pengeluaran_cd: document.getElementById('tipePengeluaran')?.value || 'SAMPLE',
                    penerima_nm: penerima,
                    keperluan_txt: keperluan,
                    catatan_txt: catatanHdr,
                    items
                };
            },
            restore: function (draft) {
                const tglEl = document.getElementById('pengeluaranTgl');
                if (tglEl && draft.pengeluaran_tgl) tglEl.value = draft.pengeluaran_tgl;
                const tipeEl = document.getElementById('tipePengeluaran');
                if (tipeEl && draft.tipe_pengeluaran_cd) tipeEl.value = draft.tipe_pengeluaran_cd;
                const penEl = document.getElementById('penerimaInput');
                if (penEl && typeof draft.penerima_nm === 'string') penEl.value = draft.penerima_nm;
                const kepEl = form.querySelector('[name="keperluan_txt"]');
                if (kepEl && typeof draft.keperluan_txt === 'string') kepEl.value = draft.keperluan_txt;
                const catEl = form.querySelector('[name="catatan_txt"]');
                if (catEl && typeof draft.catatan_txt === 'string') catEl.value = draft.catatan_txt;

                if (Array.isArray(draft.items) && draft.items.length > 0 && tableBody) {
                    tableBody.innerHTML = '';
                    sampleRowIndex = 0;
                    draft.items.forEach(saved => {
                        addSampleRow();
                        const row = tableBody.querySelector('.sample-item-row:last-child');
                        if (!row) return;
                        const rowIdParts = row.id.split('_');
                        const rIdx = parseInt(rowIdParts[1], 10);
                        const prodSel = row.querySelector('.sample-product-select');
                        if (prodSel && saved.barang_id) {
                            prodSel.value = saved.barang_id;
                            handleProductSelectChange(rIdx);
                        }
                        const batchSel = document.getElementById(`batchSelect_${rIdx}`);
                        if (batchSel && saved.batch_no) batchSel.value = saved.batch_no;
                        const qtyInp = document.getElementById(`qtyInput_${rIdx}`);
                        if (qtyInp && saved.qty !== undefined) qtyInp.value = saved.qty;
                        const rowCat = row.querySelector('input[name*="[catatan_txt]"]');
                        if (rowCat && typeof saved.catatan_txt === 'string') rowCat.value = saved.catatan_txt;
                    });
                    calculateSampleTotal();
                }
                return true;
            }
        });

        btnAdd?.addEventListener('click', () => sampleDraftMgr?.scheduleSave());
        tableBody?.addEventListener('click', (e) => {
            if (e.target.closest('button[onclick*="removeSampleRow"]')) {
                sampleDraftMgr?.scheduleSave();
            }
        });
    }

    let sampleSubmitConfirmed = false;
    if (form) {
        form.addEventListener('submit', function (e) {
            if (sampleSubmitConfirmed) return true;

            document.querySelectorAll('.po-input-error').forEach(el => el.classList.remove('po-input-error'));
            document.querySelectorAll('.po-field-error-msg').forEach(el => el.remove());

            const errors = [];
            let firstErrEl = null;
            const markErr = (el, msg) => {
                if (el) {
                    applySampleErr(el, msg);
                    if (!firstErrEl) firstErrEl = el;
                }
                errors.push(msg);
            };

            form.querySelectorAll('[required]').forEach(el => {
                if (el.closest('.sample-item-row')) return;
                if (!el.value || !String(el.value).trim()) {
                    const labelEl = el.id ? form.querySelector(`label[for="${el.id}"]`) : null;
                    const labelTxt = labelEl ? labelEl.textContent.replace('*', '').trim() : 'Kolom wajib';
                    markErr(el, `${labelTxt} wajib diisi.`);
                }
            });

            const rows = document.querySelectorAll('.sample-item-row');
            if (rows.length === 0) {
                errors.push('Pilih minimal 1 produk jadi untuk dikeluarkan.');
            } else {
                rows.forEach((row, idx) => {
                    const num = idx + 1;
                    const prodSel = row.querySelector('select[name*="[barang_id]"]');
                    const qtyInp = row.querySelector('.sample-qty-input');
                    const qtyVal = parseFloat(qtyInp?.value);
                    const maxVal = parseFloat(qtyInp?.max);

                    if (prodSel && !prodSel.value) {
                        markErr(prodSel, `Baris #${num}: Produk jadi wajib dipilih.`);
                    }
                    if (qtyInp && (!qtyInp.value || isNaN(qtyVal) || qtyVal <= 0)) {
                        markErr(qtyInp, `Baris #${num}: Kuantitas keluar harus lebih dari 0.`);
                    } else if (qtyInp && !isNaN(maxVal) && maxVal > 0 && qtyVal > maxVal) {
                        markErr(qtyInp, `Baris #${num}: Kuantitas melebihi stok tersedia (${maxVal}).`);
                    }
                });
            }

            if (errors.length > 0) {
                e.preventDefault();
                if (typeof window.showErpToast === 'function') {
                    window.showErpToast({
                        type: 'error',
                        title: 'Terdapat ' + errors.length + ' data yang belum lengkap:',
                        items: errors,
                        duration: 7000
                    });
                }
                if (firstErrEl) {
                    firstErrEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    try { firstErrEl.focus(); } catch (err) {}
                }
                return false;
            }

            if (typeof window.openErpSubmitConfirm === 'function') {
                e.preventDefault();
                const penerimaTxt = form.querySelector('[name="penerima_nm"]')?.value?.trim() || '-';
                const keperluanTxt = form.querySelector('[name="keperluan_txt"]')?.value?.trim() || 'Sampel / Promosi';
                const totalKarton = document.getElementById('totalSampleKartonText')?.textContent?.trim() || '0';

                window.openErpSubmitConfirm({
                    title: 'Konfirmasi Pengeluaran Sampel',
                    subtitle: 'Stok Gudang FG akan otomatis dipotong (FEFO) tanpa membentuk piutang komersial.',
                    confirmLabel: 'Ya, Catat & Potong Stok',
                    summaryRows: [
                        { label: 'Penerima / Mitra', value: penerimaTxt },
                        { label: 'Keperluan', value: keperluanTxt },
                        { label: 'Jumlah Baris Produk', value: `${rows.length} item` },
                        { label: 'Total Kuantitas Keluar', value: `${totalKarton} Karton`, highlight: true },
                    ],
                    onConfirm: function () {
                        sampleSubmitConfirmed = true;
                        sampleDraftMgr?.clearStorage();
                        const btn = document.getElementById('btnSubmitSample');
                        if (btn) btn.disabled = true;
                        form.submit();
                    }
                });
                return false;
            }
        });
    }
});

function addSampleRow() {
    const tableBody = document.getElementById('sampleItemsBody');
    if (!tableBody) return;

    const products = window.sampleProducts || [];
    if (products.length === 0) {
        alert('Tidak ada produk jadi dengan stok tersedia di Gudang FG.');
        return;
    }

    const idx = sampleRowIndex++;
    const tr = document.createElement('tr');
    tr.className = 'sample-item-row';
    tr.id = `sampleRow_${idx}`;

    let productOptions = '<option value="">-- Pilih Produk Jadi --</option>';
    products.forEach(p => {
        productOptions += `<option value="${p.barang_id}" data-stok="${p.total_stok}" data-satuan="${p.satuan_nm}">
            ${p.barang_nm} (${p.barang_cd}) — Stok: ${p.total_stok} ${p.satuan_nm}
        </option>`;
    });

    tr.innerHTML = `
        <td style="text-align: center; vertical-align: middle; color: #64748b; font-weight: 600;">
            ${sampleRowIndex}
        </td>
        <td style="vertical-align: middle;">
            <select name="items[${idx}][barang_id]" class="sj-form-select sample-product-select" required onchange="handleProductSelectChange(${idx})" style="font-weight: 600; font-size: 0.8125rem;">
                ${productOptions}
            </select>
        </td>
        <td style="vertical-align: middle;">
            <select name="items[${idx}][batch_no]" id="batchSelect_${idx}" class="sj-form-select sample-batch-select" style="font-size: 0.8rem; font-family: monospace;">
                <option value="AUTO_FIFO">[Otomatis FEFO - Batch Tertua]</option>
            </select>
        </td>
        <td style="vertical-align: middle; text-align: center;">
            <span id="stokTersedia_${idx}" style="font-weight: 700; color: #059669; font-size: 0.85rem;">-</span>
        </td>
        <td style="vertical-align: middle;">
            <div style="display: flex; align-items: center; gap: 0.35rem;">
                <input type="number" name="items[${idx}][kirim_qty]" id="qtyInput_${idx}" 
                       step="any" min="0.01" value="1" required 
                       class="sj-form-input sample-qty-input" 
                       style="text-align: right; font-weight: 700; width: 85px;" 
                       oninput="calculateSampleTotal()">
                <span id="satuanText_${idx}" style="font-size: 0.775rem; color: #64748b; font-weight: 600;">Karton</span>
            </div>
        </td>
        <td style="vertical-align: middle;">
            <input type="text" name="items[${idx}][catatan_txt]" placeholder="Keterangan item (opsional)..." class="sj-form-input" style="font-size: 0.775rem;">
        </td>
        <td style="vertical-align: middle; text-align: center;">
            <button type="button" class="btn btn-secondary btn-sm" onclick="removeSampleRow(${idx})" title="Hapus baris" style="padding: 0.35rem 0.6rem; color: #dc2626; border-color: #fca5a5;">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </button>
        </td>
    `;

    tableBody.appendChild(tr);

    // Auto-select first product if only 1 exists
    const pSelect = tr.querySelector('.sample-product-select');
    if (products.length === 1 && pSelect) {
        pSelect.selectedIndex = 1;
        handleProductSelectChange(idx);
    }

    calculateSampleTotal();
}

function removeSampleRow(idx) {
    const tr = document.getElementById(`sampleRow_${idx}`);
    if (tr) {
        tr.remove();
        calculateSampleTotal();
    }
}

function handleProductSelectChange(idx) {
    const row = document.getElementById(`sampleRow_${idx}`);
    if (!row) return;

    const pSelect = row.querySelector('.sample-product-select');
    const bSelect = document.getElementById(`batchSelect_${idx}`);
    const stokSpan = document.getElementById(`stokTersedia_${idx}`);
    const satuanSpan = document.getElementById(`satuanText_${idx}`);
    const qtyInput = document.getElementById(`qtyInput_${idx}`);

    const selectedBrgId = parseInt(pSelect.value);
    const products = window.sampleProducts || [];
    const product = products.find(p => p.barang_id === selectedBrgId);

    if (product) {
        stokSpan.textContent = product.total_stok + ' ' + product.satuan_nm;
        satuanSpan.textContent = product.satuan_nm;
        qtyInput.max = product.total_stok;

        // Populate batches
        bSelect.innerHTML = '<option value="AUTO_FIFO">[Otomatis FEFO - Batch Tertua]</option>';
        if (product.batches && product.batches.length > 0) {
            product.batches.forEach((b, bIdx) => {
                const isFirst = bIdx === 0;
                bSelect.innerHTML += `<option value="${b.batch_no}">
                    ${isFirst ? '[FEFO Prioritas] ' : ''}Batch: ${b.batch_no} (Sisa: ${b.sisa_qty} ${product.satuan_nm}, Exp: ${b.expired_fmt})
                </option>`;
            });
        }
    } else {
        stokSpan.textContent = '-';
        bSelect.innerHTML = '<option value="AUTO_FIFO">[Otomatis FEFO - Batch Tertua]</option>';
    }

    calculateSampleTotal();
}

function calculateSampleTotal() {
    const qtyInputs = document.querySelectorAll('.sample-qty-input');
    let total = 0;
    qtyInputs.forEach(input => {
        const val = parseFloat(input.value) || 0;
        total += val;
    });

    const totalDisplay = document.getElementById('totalSampleKartonText');
    if (totalDisplay) {
        totalDisplay.textContent = total.toLocaleString('id-ID');
    }
}
