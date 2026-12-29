/**
 * ==============================================================
 * PENGELUARAN BARANG / SURAT JALAN - CREATE FORM JAVASCRIPT
 * PT Mirasa Food Industry (Cap Payung)
 * ==============================================================
 */

document.addEventListener('DOMContentLoaded', function () {
    const soSelect = document.getElementById('soSelect');
    const gudangSelect = document.getElementById('gudang_id');
    const tableBody = document.getElementById('itemsTableBody');
    const totalQtyDisplay = document.getElementById('totalKirimQtyDisplay');
    const customerInfoBox = document.getElementById('customerInfoBox');

    // Customer Info Elements
    const custNmText = document.getElementById('custNmText');
    const custBadge = document.getElementById('custKlasifikasiBadge');
    const custAlamatText = document.getElementById('custAlamatText');
    const custWilayahText = document.getElementById('custWilayahText');
    const custPoText = document.getElementById('custPoText');

    const fmtId = new Intl.NumberFormat('id-ID');

    function showFeedback(msg) {
        if (typeof window.showToast === 'function') {
            window.showToast('warning', msg);
        } else {
            console.warn(msg);
        }
    }

    function getRowBatches(tr) {
        try {
            return JSON.parse(tr.getAttribute('data-batches') || '[]');
        } catch (e) {
            return [];
        }
    }

    function computeAutoFefoPicks(batches, targetQty) {
        let remaining = targetQty;
        const picks = [];
        for (const b of batches) {
            if (remaining <= 0) break;
            const avail = parseFloat(b.sisa_qty) || 0;
            if (avail <= 0) continue;
            const take = Math.min(remaining, avail);
            picks.push({
                batch_no: b.batch_no,
                expired_fmt: b.expired_fmt || '-',
                qty: take
            });
            remaining = Math.round((remaining - take) * 10000) / 10000;
        }
        return { picks, remaining };
    }

    function renderRowAllocationSummary(tr) {
        const summaryEl = tr.querySelector('.batch-alloc-summary');
        const qtyInput = tr.querySelector('.input-qty-kirim');
        if (!summaryEl || !qtyInput) return;

        const qty = parseFloat(qtyInput.value) || 0;
        const batches = getRowBatches(tr);
        const mode = tr.getAttribute('data-alloc-mode') || 'AUTO_FIFO';
        const rawSatuan = (tr.getAttribute('data-satuan-nm') || 'Karton').trim();
        const unitLabel = rawSatuan.toLowerCase() === 'karton' ? 'ctn' : rawSatuan.toLowerCase();

        if (batches.length === 0) {
            summaryEl.innerHTML = `<span style="font-size: 0.76rem; color: #dc2626; font-weight: 600;">Batch fisik belum tersedia</span>`;
            return;
        }

        if (qty <= 0) {
            summaryEl.innerHTML = `<span style="font-size: 0.76rem; color: #94a3b8;">Tidak dikirim (0)</span>`;
            return;
        }

        if (mode === 'MANUAL') {
            let manualPicks = [];
            try {
                manualPicks = JSON.parse(tr.getAttribute('data-alloc-manual') || '[]');
            } catch (e) {
                manualPicks = [];
            }
            const reason = tr.getAttribute('data-alloc-reason') || '';

            const chipsHtml = manualPicks.map(p =>
                `<span style="font-family: monospace; font-weight: 700; color: #0f172a;">${p.batch_no}</span> <span style="color: #475569;">(${fmtId.format(p.qty)} ${escapeHtml(unitLabel)})</span>`
            ).join('<span style="color: #94a3b8; margin: 0 4px;">+</span>');

            const reasonHtml = reason
                ? `<div style="margin-top: 2px; font-size: 0.7rem; color: #92400e;">Deviasi FEFO: ${escapeHtml(reason)}</div>`
                : '';

            summaryEl.innerHTML = `
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 4px; font-size: 0.78rem; line-height: 1.4;">
                    <span style="display: inline-block; padding: 1px 6px; border-radius: 4px; font-size: 0.68rem; font-weight: 700; background: #0f172a; color: #ffffff;">Manual</span>
                    <span>${chipsHtml}</span>
                </div>
                ${reasonHtml}
            `;
            return;
        }

        // AUTO_FIFO atau pilihan batch inline
        const selectedInlineBatch = tr.getAttribute('data-alloc-batch') || '';
        const fefoBatch = batches[0];

        const optionsHtml = batches.map((b, idx) => {
            const qStr = fmtId.format(b.sisa_qty);
            const valAttr = idx === 0 ? 'AUTO_FIFO' : b.batch_no;
            const prefix = idx === 0 ? '[FIFO/FEFO Tertua] ' : '';
            const expTxt = b.expired_fmt && b.expired_fmt !== '-' ? ` · Exp: ${b.expired_fmt}` : '';
            const isSel = idx === 0
                ? (!selectedInlineBatch || selectedInlineBatch === 'AUTO_FIFO' || selectedInlineBatch === b.batch_no)
                : (selectedInlineBatch === b.batch_no);
            return `<option value="${escapeHtml(valAttr)}" ${isSel ? 'selected' : ''}>${prefix}${escapeHtml(b.batch_no)} (Sisa: ${qStr} ${escapeHtml(unitLabel)}${expTxt})</option>`;
        }).join('');

        let statusHtml = '';
        if (selectedInlineBatch && selectedInlineBatch !== 'AUTO_FIFO' && fefoBatch && selectedInlineBatch !== fefoBatch.batch_no) {
            const fefoExp = fefoBatch.expired_fmt && fefoBatch.expired_fmt !== '-' ? ` · Exp: ${fefoBatch.expired_fmt}` : '';
            statusHtml = `
                <div style="margin-top: 0.35rem; padding: 0.38rem 0.55rem; background: #fffbeb; border: 1px solid #fcd34d; border-radius: 5px; font-size: 0.71rem; color: #92400e; display: flex; align-items: center; justify-content: space-between; gap: 0.4rem; flex-wrap: wrap;">
                    <div>
                        <strong style="display: block; color: #78350f;">Peringatan FIFO/FEFO: Melewati [${escapeHtml(fefoBatch.batch_no)}]</strong>
                        <span>Batch prioritas ${escapeHtml(fefoBatch.batch_no)}${fefoExp} (Sisa ${fmtId.format(fefoBatch.sisa_qty)} ${escapeHtml(unitLabel)}) sebaiknya didahulukan.</span>
                    </div>
                    <button type="button" onclick="window.resetInlineFifo(this)" style="background: #0f172a; color: #ffffff; border: none; border-radius: 4px; padding: 0.2rem 0.5rem; font-size: 0.68rem; font-weight: 700; cursor: pointer; white-space: nowrap;">
                        Pakai FIFO
                    </button>
                </div>
            `;
        } else {
            const { picks, remaining } = computeAutoFefoPicks(batches, qty);
            const splitInfo = picks.length > 1
                ? ' · Auto-split: ' + picks.map(p => `${escapeHtml(p.batch_no)} (${fmtId.format(p.qty)})`).join(' + ')
                : '';
            const shortageHtml = remaining > 0.0001
                ? `<span style="color: #dc2626; font-weight: 700; margin-left: 4px;">· Kurang ${fmtId.format(remaining)} ${escapeHtml(unitLabel)}</span>`
                : '';
            const expInfo = fefoBatch && fefoBatch.expired_fmt && fefoBatch.expired_fmt !== '-' ? ` (Exp: ${fefoBatch.expired_fmt})` : '';
            statusHtml = `
                <div style="margin-top: 0.3rem; display: inline-flex; align-items: center; flex-wrap: wrap; gap: 0.25rem; font-size: 0.71rem; font-weight: 600; color: #166534; background: #f0fdf4; border: 1px solid #bbf7d0; padding: 2px 7px; border-radius: 4px;">
                    <span>&#10003; Urutan FIFO/FEFO Tepat${expInfo}${splitInfo}</span>${shortageHtml}
                </div>
            `;
        }

        summaryEl.innerHTML = `
            <select class="sj-form-select batch-inline-select" onchange="window.onInlineBatchSelectChange(this)" style="width: 100%; height: 34px; font-size: 0.78rem; padding: 0 8px;">
                ${optionsHtml}
            </select>
            ${statusHtml}
        `;
    }

    window.onInlineBatchSelectChange = function (sel) {
        const tr = sel.closest('tr');
        if (!tr) return;
        const val = sel.value || 'AUTO_FIFO';
        tr.setAttribute('data-alloc-mode', val === 'AUTO_FIFO' ? 'AUTO_FIFO' : 'INLINE_BATCH');
        tr.setAttribute('data-alloc-batch', val === 'AUTO_FIFO' ? '' : val);
        tr.setAttribute('data-alloc-manual', '[]');
        tr.setAttribute('data-alloc-reason', '');
        renderRowAllocationSummary(tr);
        syncSubmissionInputs();
    };

    window.resetInlineFifo = function (btn) {
        const tr = btn.closest('tr');
        if (!tr) return;
        tr.setAttribute('data-alloc-mode', 'AUTO_FIFO');
        tr.setAttribute('data-alloc-batch', '');
        tr.setAttribute('data-alloc-manual', '[]');
        tr.setAttribute('data-alloc-reason', '');
        renderRowAllocationSummary(tr);
        syncSubmissionInputs();
    };

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function syncSubmissionInputs() {
        const container = document.getElementById('batchSubmissionContainer');
        if (!container) return;
        container.innerHTML = '';

        let idx = 0;
        document.querySelectorAll('#itemsTableBody tr[data-sodtl-id]').forEach(tr => {
            const sodtlId = tr.getAttribute('data-sodtl-id');
            const qty = parseFloat(tr.querySelector('.input-qty-kirim')?.value) || 0;
            const mode = tr.getAttribute('data-alloc-mode') || 'AUTO_FIFO';

            if (qty <= 0) {
                appendHidden(container, `items[${idx}][sodtl_id]`, sodtlId);
                appendHidden(container, `items[${idx}][batch_no]`, 'AUTO_FIFO');
                appendHidden(container, `items[${idx}][kirim_qty]`, '0');
                idx++;
                return;
            }

            if (mode === 'MANUAL') {
                let manualPicks = [];
                try {
                    manualPicks = JSON.parse(tr.getAttribute('data-alloc-manual') || '[]');
                } catch (e) {
                    manualPicks = [];
                }
                const reason = tr.getAttribute('data-alloc-reason') || '';

                manualPicks.forEach(p => {
                    if ((parseFloat(p.qty) || 0) <= 0) return;
                    appendHidden(container, `items[${idx}][sodtl_id]`, sodtlId);
                    appendHidden(container, `items[${idx}][batch_no]`, p.batch_no);
                    appendHidden(container, `items[${idx}][kirim_qty]`, String(p.qty));
                    if (reason) {
                        appendHidden(container, `items[${idx}][catatan_txt]`, reason);
                    }
                    idx++;
                });
            } else if (mode === 'INLINE_BATCH') {
                const chosenBatch = tr.getAttribute('data-alloc-batch') || 'AUTO_FIFO';
                appendHidden(container, `items[${idx}][sodtl_id]`, sodtlId);
                appendHidden(container, `items[${idx}][batch_no]`, chosenBatch);
                appendHidden(container, `items[${idx}][kirim_qty]`, String(qty));
                idx++;
            } else {
                appendHidden(container, `items[${idx}][sodtl_id]`, sodtlId);
                appendHidden(container, `items[${idx}][batch_no]`, 'AUTO_FIFO');
                appendHidden(container, `items[${idx}][kirim_qty]`, String(qty));
                idx++;
            }
        });
    }

    function appendHidden(parent, name, value) {
        const inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = name;
        inp.value = value;
        parent.appendChild(inp);
    }

    function calculateTotalQty() {
        let total = 0;
        document.querySelectorAll('.input-qty-kirim').forEach(input => {
            total += parseFloat(input.value) || 0;
        });

        if (totalQtyDisplay) {
            totalQtyDisplay.textContent = fmtId.format(total) + ' Karton';
        }
    }

    function bindQtyInputListeners() {
        document.querySelectorAll('.input-qty-kirim').forEach(input => {
            if (input.dataset.boundQty === '1') return;
            input.dataset.boundQty = '1';
            input.addEventListener('input', function () {
                const tr = this.closest('tr');
                const maxSisa = parseFloat(this.getAttribute('data-sisa')) || 0;
                const currentVal = parseFloat(this.value) || 0;

                if (currentVal > maxSisa) {
                    showFeedback(`Kuantitas kirim tidak boleh melebihi sisa pesanan (${maxSisa} karton).`);
                    this.value = maxSisa;
                }

                // Jika Qty Kirim diubah saat mode Manual, kembalikan ke Auto-FEFO agar alokasi selalu sinkron
                if (tr && tr.getAttribute('data-alloc-mode') === 'MANUAL') {
                    tr.setAttribute('data-alloc-mode', 'AUTO_FIFO');
                    tr.setAttribute('data-alloc-manual', '[]');
                    tr.setAttribute('data-alloc-reason', '');
                }

                if (tr) renderRowAllocationSummary(tr);
                calculateTotalQty();
                syncSubmissionInputs();
            });
        });
    }

    function renderItems(items) {
        if (!tableBody) return;
        tableBody.innerHTML = '';

        if (!items || items.length === 0) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="7" style="text-align: center; padding: 2rem; color: #64748b;">
                        Tidak ada rincian barang yang dapat dikirim dari PO ini.
                    </td>
                </tr>
            `;
            const emptySubmitBtn = document.getElementById('btnSubmitSj');
            if (emptySubmitBtn) {
                emptySubmitBtn.disabled = true;
                emptySubmitBtn.style.background = '#e2e8f0';
                emptySubmitBtn.style.borderColor = '#cbd5e1';
                emptySubmitBtn.style.color = '#94a3b8';
                emptySubmitBtn.style.cursor = 'not-allowed';
                emptySubmitBtn.innerHTML = '<span>Stok Belum Tersedia di Gudang</span>';
            }
            calculateTotalQty();
            syncSubmissionInputs();
            return;
        }

        let allZeroStock = true;
        let totalAvailStock = 0;

        items.forEach((item, index) => {
            const sisa = parseFloat(item.sisa_qty) || 0;
            const stokFg = parseFloat(item.stok_fg) || 0;
            const isStockOk = (stokFg >= sisa && stokFg > 0);
            if (stokFg > 0) allZeroStock = false;
            totalAvailStock += stokFg;

            const defaultKirim = (stokFg <= 0) ? 0 : Math.min(sisa, stokFg);
            const batches = item.batches || [];

            const tr = document.createElement('tr');
            tr.setAttribute('data-sodtl-id', item.sodtl_id);
            tr.setAttribute('data-barang-nm', item.barang_nm || '');
            tr.setAttribute('data-satuan-nm', item.satuan_nm || 'Karton');
            tr.setAttribute('data-sisa-pesan', sisa);
            tr.setAttribute('data-stok-fg', stokFg);
            tr.setAttribute('data-batches', JSON.stringify(batches));
            tr.setAttribute('data-alloc-mode', 'AUTO_FIFO');
            tr.setAttribute('data-alloc-manual', '[]');
            tr.setAttribute('data-alloc-reason', '');

            if (stokFg <= 0) {
                tr.style.background = '#fef2f2';
            }

            tr.innerHTML = `
                <td style="text-align: center; color: #94a3b8; font-weight: 600;">
                    ${index + 1}
                </td>
                <td>
                    <div style="font-weight: 700; color: #0f172a;">${escapeHtml(item.barang_nm)}</div>
                    <div style="font-size: 0.725rem; color: #64748b; font-family: monospace;">Kode: ${escapeHtml(item.barang_cd)}</div>
                </td>
                <td>
                    <div class="batch-alloc-summary"></div>
                </td>
                <td style="text-align: right; color: #475569; font-weight: 600;">
                    ${fmtId.format(item.pesan_qty)} ${escapeHtml(item.satuan_nm || 'Karton')}
                </td>
                <td style="text-align: right; font-weight: 700; color: #0f172a;">
                    ${fmtId.format(sisa)}
                </td>
                <td style="text-align: center;">
                    ${stokFg > 0
                        ? `<span class="badge-stok ${isStockOk ? 'cukup' : 'kurang'}">
                            ${isStockOk ? '✓ Tersedia' : '⚠ Stok Kurang'} (${fmtId.format(stokFg)})
                           </span>`
                        : `<span style="font-size: 0.75rem; font-weight: 700; color: #dc2626; background: #fee2e2; border: 1px solid #fca5a5; padding: 2px 7px; border-radius: 4px;">
                            Kosong (0)
                           </span>`
                    }
                </td>
                <td style="text-align: right;">
                    <input type="number" step="any" min="0" max="${sisa}"
                           value="${defaultKirim}"
                           class="input-qty-kirim"
                           data-sisa="${sisa}"
                           data-stok="${stokFg}"
                           style="border-color: ${stokFg <= 0 ? '#fca5a5' : '#cbd5e1'};"
                           required>
                </td>
            `;

            tableBody.appendChild(tr);
            renderRowAllocationSummary(tr);
        });

        const zeroStockBanner = document.getElementById('zeroStockBanner');
        if (zeroStockBanner) {
            zeroStockBanner.style.display = (allZeroStock || totalAvailStock <= 0) ? 'block' : 'none';
        }

        const submitBtn = document.getElementById('btnSubmitSj');
        if (submitBtn) {
            if (allZeroStock || totalAvailStock <= 0) {
                submitBtn.disabled = true;
                submitBtn.style.background = '#e2e8f0';
                submitBtn.style.borderColor = '#cbd5e1';
                submitBtn.style.color = '#94a3b8';
                submitBtn.style.cursor = 'not-allowed';
                submitBtn.innerHTML = '<span>Stok Belum Tersedia di Gudang</span>';
            } else {
                submitBtn.disabled = false;
                submitBtn.style.background = '#0f172a';
                submitBtn.style.borderColor = '#0f172a';
                submitBtn.style.color = '#ffffff';
                submitBtn.style.cursor = 'pointer';
                submitBtn.innerHTML = `
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>Proses Pengeluaran &amp; Terbitkan Surat Jalan</span>
                `;
            }
        }

        bindQtyInputListeners();
        calculateTotalQty();
        syncSubmissionInputs();
    }

    let pendingSjDraftHeader = null;
    let pendingSjDraftItems = null;
    let sjDraftMgr = null;

    function applyPendingSjDraftIfAny() {
        if (pendingSjDraftItems) {
            const itemsMap = pendingSjDraftItems;
            pendingSjDraftItems = null;
            document.querySelectorAll('#itemsTableBody tr[data-sodtl-id]').forEach(tr => {
                const sodtlId = tr.getAttribute('data-sodtl-id');
                const saved = sodtlId ? itemsMap[sodtlId] : null;
                if (!saved) return;
                const qtyInp = tr.querySelector('.input-qty-kirim');
                if (qtyInp && saved.qty !== undefined) {
                    const max = parseFloat(qtyInp.getAttribute('data-sisa')) || 0;
                    qtyInp.value = Math.min(max, Math.max(0, parseFloat(saved.qty) || 0));
                }
                if (saved.mode === 'MANUAL') {
                    tr.setAttribute('data-alloc-mode', 'MANUAL');
                    tr.setAttribute('data-alloc-manual', saved.manual || '[]');
                    tr.setAttribute('data-alloc-reason', saved.reason || '');
                }
                renderRowAllocationSummary(tr);
            });
            calculateTotalQty();
            syncSubmissionInputs();
        }
        if (pendingSjDraftHeader) {
            const h = pendingSjDraftHeader;
            pendingSjDraftHeader = null;
            if (h.pengeluaran_tgl) {
                const el = document.getElementById('pengeluaran_tgl');
                if (el) el.value = h.pengeluaran_tgl;
            }
            if (h.gudang_id) {
                const el = document.getElementById('gudang_id');
                if (el) el.value = h.gudang_id;
            }
            if (typeof h.supir_nm === 'string') {
                const el = document.getElementById('supir_nm');
                if (el) el.value = h.supir_nm;
            }
            if (typeof h.nopol_kendaraan === 'string') {
                const el = document.getElementById('nopol_kendaraan');
                if (el) el.value = h.nopol_kendaraan;
            }
            if (typeof h.catatan_txt === 'string') {
                const el = document.getElementById('catatan_txt');
                if (el) el.value = h.catatan_txt;
            }
        }
    }

    // ==================== MODAL ATUR BATCH ====================
    let activeRow = null;
    let activeBatches = [];
    let activeTargetQty = 0;

    function updateModalSummary() {
        const inputs = Array.from(document.querySelectorAll('#mbTableBody .mb-qty-input'));
        let totalPicked = 0;
        const pickedMap = {};

        inputs.forEach(inp => {
            const batchNo = inp.getAttribute('data-batch-no');
            const val = parseFloat(inp.value) || 0;
            totalPicked += val;
            pickedMap[batchNo] = val;
        });

        totalPicked = Math.round(totalPicked * 10000) / 10000;
        const totalEl = document.getElementById('mbTotalPicked');
        const statusEl = document.getElementById('mbStatusBadge');
        const applyBtn = document.getElementById('mbBtnApply');

        if (totalEl) totalEl.textContent = fmtId.format(totalPicked);

        const diff = Math.round((activeTargetQty - totalPicked) * 10000) / 10000;
        const isExact = Math.abs(diff) < 0.0001 && totalPicked > 0;

        if (statusEl) {
            if (isExact) {
                statusEl.textContent = '(Sesuai Target)';
                statusEl.style.color = '#059669';
            } else if (diff > 0) {
                statusEl.textContent = `(Kurang ${fmtId.format(diff)})`;
                statusEl.style.color = '#b45309';
            } else {
                statusEl.textContent = `(Kelebihan ${fmtId.format(Math.abs(diff))})`;
                statusEl.style.color = '#dc2626';
            }
        }

        if (applyBtn) {
            applyBtn.disabled = !isExact;
            applyBtn.style.opacity = isExact ? '1' : '0.45';
            applyBtn.style.cursor = isExact ? 'pointer' : 'not-allowed';
        }

        // Cek apakah ada deviasi FEFO: mengambil batch lebih baru sementara batch lebih tua belum habis
        let isDeviation = false;
        let hasOlderUnexhausted = false;
        for (const b of activeBatches) {
            const avail = parseFloat(b.sisa_qty) || 0;
            const picked = pickedMap[b.batch_no] || 0;
            if (picked > 0 && hasOlderUnexhausted) {
                isDeviation = true;
                break;
            }
            if (avail - picked > 0.0001) {
                hasOlderUnexhausted = true;
            }
        }

        const devBox = document.getElementById('mbDeviationBox');
        const devInput = document.getElementById('mbDeviationReason');
        if (devBox) {
            devBox.style.display = isDeviation ? 'block' : 'none';
            if (!isDeviation && devInput) {
                devInput.style.borderColor = '#fcd34d';
            }
        }
    }

    window.openBatchAllocator = function (btn) {
        const tr = btn.closest('tr');
        if (!tr) return;

        const qty = parseFloat(tr.querySelector('.input-qty-kirim')?.value) || 0;
        if (qty <= 0) {
            showFeedback('Isi Qty Kirim Hari Ini (> 0) terlebih dahulu sebelum mengatur batch.');
            return;
        }

        activeRow = tr;
        activeBatches = getRowBatches(tr);
        activeTargetQty = qty;

        const barangNm = tr.getAttribute('data-barang-nm') || '-';
        const satuanNm = tr.getAttribute('data-satuan-nm') || 'Karton';
        const mode = tr.getAttribute('data-alloc-mode') || 'AUTO_FIFO';

        document.getElementById('mbBarangNm').textContent = barangNm;
        document.getElementById('mbTargetQty').textContent = `${fmtId.format(qty)} ${satuanNm}`;
        document.getElementById('mbTargetQty2').textContent = fmtId.format(qty);
        document.getElementById('mbSatuanNm').textContent = satuanNm;

        // Tentukan nilai awal per batch (dari manual sebelumnya atau simulasi Auto-FEFO)
        const initialMap = {};
        if (mode === 'MANUAL') {
            try {
                const saved = JSON.parse(tr.getAttribute('data-alloc-manual') || '[]');
                saved.forEach(p => { initialMap[p.batch_no] = p.qty; });
            } catch (e) {}
        } else {
            const { picks } = computeAutoFefoPicks(activeBatches, qty);
            picks.forEach(p => { initialMap[p.batch_no] = p.qty; });
        }

        const tbody = document.getElementById('mbTableBody');
        tbody.innerHTML = '';

        activeBatches.forEach((b, idx) => {
            const avail = parseFloat(b.sisa_qty) || 0;
            const initVal = initialMap[b.batch_no] || 0;
            const fefoPill = idx === 0
                ? `<span style="margin-left: 6px; padding: 1px 5px; font-size: 0.65rem; font-weight: 700; background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; border-radius: 4px;">FEFO</span>`
                : '';

            const rowEl = document.createElement('tr');
            rowEl.setAttribute('data-search', `${b.batch_no} ${b.expired_fmt || ''}`.toLowerCase());
            rowEl.style.borderBottom = idx < activeBatches.length - 1 ? '1px solid #f1f5f9' : 'none';
            rowEl.innerHTML = `
                <td style="padding: 9px 12px; font-family: monospace; font-weight: 700; color: #0f172a;">
                    ${escapeHtml(b.batch_no)}${fefoPill}
                </td>
                <td style="padding: 9px 10px; color: #64748b;">
                    ${escapeHtml(b.expired_fmt || '-')}
                </td>
                <td style="padding: 9px 10px; text-align: right; color: #334155; font-weight: 600;">
                    ${fmtId.format(avail)}
                </td>
                <td style="padding: 7px 12px; text-align: right;">
                    <input type="number" step="any" min="0" max="${avail}"
                           value="${initVal}"
                           data-batch-no="${escapeHtml(b.batch_no)}"
                           data-max="${avail}"
                           class="mb-qty-input"
                           style="width: 82px; height: 32px; text-align: right; font-weight: 700; font-size: 0.82rem; padding: 0 8px; border: 1px solid #cbd5e1; border-radius: 6px; color: #0f172a;">
                </td>
            `;
            tbody.appendChild(rowEl);
        });

        tbody.querySelectorAll('.mb-qty-input').forEach(inp => {
            inp.addEventListener('input', function () {
                const maxVal = parseFloat(this.getAttribute('data-max')) || 0;
                const val = parseFloat(this.value) || 0;
                if (val > maxVal) {
                    this.value = maxVal;
                } else if (val < 0) {
                    this.value = 0;
                }
                updateModalSummary();
            });
        });

        const searchWrap = document.getElementById('mbSearchWrap');
        const searchInput = document.getElementById('mbSearchInput');
        if (searchWrap) {
            searchWrap.style.display = activeBatches.length > 5 ? 'block' : 'none';
        }
        if (searchInput) {
            searchInput.value = '';
        }

        const devInput = document.getElementById('mbDeviationReason');
        if (devInput) {
            devInput.value = tr.getAttribute('data-alloc-reason') || '';
            devInput.style.borderColor = '#fcd34d';
        }

        updateModalSummary();

        const modal = document.getElementById('modalAturBatch');
        if (modal) modal.style.display = 'flex';
    };

    window.filterModalBatches = function () {
        const q = (document.getElementById('mbSearchInput')?.value || '').trim().toLowerCase();
        document.querySelectorAll('#mbTableBody tr').forEach(tr => {
            const hay = tr.getAttribute('data-search') || '';
            tr.style.display = (!q || hay.includes(q)) ? '' : 'none';
        });
    };

    window.fillModalFefoAuto = function () {
        if (!activeBatches.length) return;
        const { picks } = computeAutoFefoPicks(activeBatches, activeTargetQty);
        const pickMap = {};
        picks.forEach(p => { pickMap[p.batch_no] = p.qty; });

        document.querySelectorAll('#mbTableBody .mb-qty-input').forEach(inp => {
            const batchNo = inp.getAttribute('data-batch-no');
            inp.value = pickMap[batchNo] || 0;
        });

        const devInput = document.getElementById('mbDeviationReason');
        if (devInput) devInput.value = '';
        updateModalSummary();
    };

    window.closeBatchAllocator = function () {
        const modal = document.getElementById('modalAturBatch');
        if (modal) modal.style.display = 'none';
        activeRow = null;
    };

    window.applyBatchAllocator = function () {
        if (!activeRow) return;

        const devBox = document.getElementById('mbDeviationBox');
        const devInput = document.getElementById('mbDeviationReason');
        const isDeviation = devBox && devBox.style.display !== 'none';
        const reason = devInput ? devInput.value.trim() : '';

        if (isDeviation && reason === '') {
            devInput.style.borderColor = '#dc2626';
            devInput.focus();
            showFeedback('Harap isi alasan deviasi FEFO karena batch kadaluarsa lebih lama tidak diambil habis.');
            return;
        }

        const chosen = [];
        document.querySelectorAll('#mbTableBody .mb-qty-input').forEach(inp => {
            const qty = parseFloat(inp.value) || 0;
            if (qty > 0) {
                chosen.push({
                    batch_no: inp.getAttribute('data-batch-no'),
                    qty: qty
                });
            }
        });

        // Cek apakah pilihan persis sama dengan Auto-FEFO
        const { picks: autoPicks } = computeAutoFefoPicks(activeBatches, activeTargetQty);
        const isSameAsAuto = !isDeviation
            && chosen.length === autoPicks.length
            && chosen.every((c, i) => c.batch_no === autoPicks[i].batch_no && Math.abs(c.qty - autoPicks[i].qty) < 0.0001);

        if (isSameAsAuto) {
            activeRow.setAttribute('data-alloc-mode', 'AUTO_FIFO');
            activeRow.setAttribute('data-alloc-manual', '[]');
            activeRow.setAttribute('data-alloc-reason', '');
        } else {
            activeRow.setAttribute('data-alloc-mode', 'MANUAL');
            activeRow.setAttribute('data-alloc-manual', JSON.stringify(chosen));
            activeRow.setAttribute('data-alloc-reason', isDeviation ? reason : '');
        }

        renderRowAllocationSummary(activeRow);
        syncSubmissionInputs();
        window.closeBatchAllocator();
        sjDraftMgr?.scheduleSave();
    };

    // Tutup modal jika klik backdrop
    const modalEl = document.getElementById('modalAturBatch');
    if (modalEl) {
        modalEl.addEventListener('click', function (e) {
            if (e.target === modalEl) window.closeBatchAllocator();
        });
    }

    // ==================== SELECT PO AJAX ====================
    if (soSelect) {
        soSelect.addEventListener('change', function () {
            const soId = this.value;
            if (!soId) {
                if (customerInfoBox) customerInfoBox.style.display = 'none';
                const zeroStockBanner = document.getElementById('zeroStockBanner');
                if (zeroStockBanner) zeroStockBanner.style.display = 'none';
                const supirInput = document.getElementById('supir_nm');
                const nopolInput = document.getElementById('nopol_kendaraan');
                const catatanInput = document.getElementById('catatan_txt');
                if (supirInput) supirInput.value = '';
                if (nopolInput) nopolInput.value = '';
                if (catatanInput) catatanInput.value = '';

                const infoSjNo = document.getElementById('infoSjNo');
                const infoSupir = document.getElementById('infoSupir');
                const infoNopol = document.getElementById('infoNopol');
                const infoCatatan = document.getElementById('infoCatatan');
                if (infoSjNo) infoSjNo.textContent = '-';
                if (infoSupir) infoSupir.textContent = '-';
                if (infoNopol) infoNopol.textContent = '-';
                if (infoCatatan) infoCatatan.textContent = '(Tidak ada catatan)';

                if (tableBody) {
                    tableBody.innerHTML = `
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 2.5rem; color: #94a3b8;">
                                Silakan pilih dokumen PO Penjualan di atas untuk memuat rincian barang.
                            </td>
                        </tr>
                    `;
                }
                calculateTotalQty();
                syncSubmissionInputs();
                return;
            }

            const gId = gudangSelect ? gudangSelect.value : '';
            const detailUrl = gId ? `/penjualan/pengeluaran/ajax-so-detail/${soId}?gudang_id=${encodeURIComponent(gId)}` : `/penjualan/pengeluaran/ajax-so-detail/${soId}`;
            fetch(detailUrl)
                .then(res => res.json())
                .then(res => {
                    if (res.success && res.data) {
                        const data = res.data;
                        const cust = data.customer;
                        const order = data.order;

                        if (customerInfoBox) customerInfoBox.style.display = 'grid';
                        if (custNmText) custNmText.textContent = cust ? cust.customer_nm : '-';
                        if (custAlamatText) custAlamatText.textContent = cust && cust.alamat_txt ? cust.alamat_txt : '-';
                        if (custWilayahText) custWilayahText.textContent = cust && cust.wilayah ? cust.wilayah : '-';
                        if (custPoText) custPoText.textContent = order && order.customer_po_no ? order.customer_po_no : '(Tidak ada PO Ext)';

                        if (custBadge) {
                            const k = cust ? (cust.klasifikasi || 'MANUAL') : 'MANUAL';
                            const labelMap = {
                                'IFM': 'IFM',
                                'MIDI_ALFA': 'Midi / Alfa',
                                'IDM_ALFA': 'Midi / Alfa',
                                'IDM': 'IDM',
                                'SALES': 'Sales',
                                'UMUM': 'Umum',
                                'TOKO_MITRA': 'Toko / Mitra',
                                'MANUAL': 'Manual'
                            };
                            custBadge.textContent = labelMap[k] || k;
                            custBadge.style.cssText = 'display: inline-block; padding: 1px 6px; border-radius: 4px; font-size: 0.675rem; font-weight: 700; background: #f1f5f9; color: #334155; border: 1px solid #e2e8f0;';
                        }

                        if (order) {
                            const sjInput = document.getElementById('pengeluaran_no');
                            const tglInput = document.getElementById('pengeluaran_tgl');
                            const supirInput = document.getElementById('supir_nm');
                            const nopolInput = document.getElementById('nopol_kendaraan');
                            const catatanInput = document.getElementById('catatan_txt');

                            const infoSjNo = document.getElementById('infoSjNo');
                            const infoSjTgl = document.getElementById('infoSjTgl');
                            const infoSupir = document.getElementById('infoSupir');
                            const infoNopol = document.getElementById('infoNopol');
                            const infoCatatan = document.getElementById('infoCatatan');

                            const sjNo = data.suggested_sj_no || order.surat_jalan_no || '-';
                            if (sjInput) sjInput.value = data.suggested_sj_no || order.surat_jalan_no || '';
                            if (infoSjNo) infoSjNo.textContent = sjNo;

                            const rawTgl = order.tgl_kirim_aktual || order.tgl_kirim_estimasi || order.so_tgl;
                            if (rawTgl) {
                                const cleanDate = rawTgl.substring(0, 10);
                                if (tglInput) tglInput.value = cleanDate;
                                if (infoSjTgl) {
                                    try {
                                        const d = new Date(cleanDate + 'T00:00:00');
                                        infoSjTgl.textContent = new Intl.DateTimeFormat('id-ID', {
                                            day: 'numeric',
                                            month: 'long',
                                            year: 'numeric'
                                        }).format(d);
                                    } catch (e) {
                                        infoSjTgl.textContent = cleanDate;
                                    }
                                }
                            }

                            const supirVal = order.supir_nm || '';
                            if (supirInput) supirInput.value = supirVal;
                            if (infoSupir) infoSupir.textContent = supirVal || '(Belum Ditentukan Kantor)';

                            const nopolVal = order.nopol_kendaraan || '';
                            if (nopolInput) nopolInput.value = nopolVal;
                            if (infoNopol) infoNopol.textContent = nopolVal || '-';

                            const catatanVal = order.catatan_txt || '';
                            if (catatanInput) catatanInput.value = catatanVal;
                            if (infoCatatan) infoCatatan.textContent = catatanVal || '(Tidak ada catatan)';
                        }

                        renderItems(data.items);
                        applyPendingSjDraftIfAny();
                    } else {
                        showFeedback(res.message || 'Gagal memuat rincian pesanan.');
                    }
                })
                .catch(err => {
                    console.error('Error fetching SO detail:', err);
                    showFeedback('Terjadi kesalahan saat memuat data pesanan.');
                });
        });
    }

    if (gudangSelect && soSelect) {
        gudangSelect.addEventListener('change', function () {
            if (soSelect.value) {
                soSelect.dispatchEvent(new Event('change'));
            }
        });
    }

    // ==================== FORM SUBMIT & KONFIRMASI ====================
    const sjForm = document.getElementById('sjCreateForm');
    let isSjConfirmed = false;

    window.closeSjConfirmModal = function () {
        const modal = document.getElementById('modalKonfirmasiSj');
        if (modal) modal.style.display = 'none';
    };

    window.confirmSjSubmit = function () {
        if (!sjForm) return;
        const btn = document.getElementById('btnConfirmSjSubmit');
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Memproses...';
            btn.style.opacity = '0.7';
        }
        syncSubmissionInputs();
        isSjConfirmed = true;
        sjDraftMgr?.clearStorage();
        sjForm.submit();
    };

    const confirmModalEl = document.getElementById('modalKonfirmasiSj');
    if (confirmModalEl) {
        confirmModalEl.addEventListener('click', function (e) {
            if (e.target === confirmModalEl) window.closeSjConfirmModal();
        });
    }

    function clearSjFieldError(el) {
        if (!el) return;
        el.classList.remove('po-input-error');
        const next = el.nextElementSibling;
        if (next && next.classList.contains('po-field-error-msg')) {
            next.remove();
        }
    }

    function applySjFieldError(el, msg) {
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
            clearSjFieldError(el);
            el.removeEventListener('input', clearHandler);
            el.removeEventListener('change', clearHandler);
        };
        el.addEventListener('input', clearHandler);
        el.addEventListener('change', clearHandler);
    }

    if (sjForm) {
        sjForm.addEventListener('submit', function (e) {
            if (isSjConfirmed) return true;

            document.querySelectorAll('.po-input-error').forEach(el => el.classList.remove('po-input-error'));
            document.querySelectorAll('.po-field-error-msg').forEach(el => el.remove());

            const errors = [];
            let firstErrEl = null;
            const markErr = (el, msg) => {
                if (el) {
                    applySjFieldError(el, msg);
                    if (!firstErrEl) firstErrEl = el;
                }
                errors.push(msg);
            };

            const soSel = document.getElementById('soSelect');
            if (soSel && !soSel.value) markErr(soSel, 'Dokumen PO Penjualan wajib dipilih.');

            const sjNoInp = document.getElementById('pengeluaran_no');
            if (sjNoInp && !sjNoInp.value.trim()) markErr(sjNoInp, 'No. Surat Jalan resmi wajib diisi.');

            const sjTglInp = document.getElementById('pengeluaran_tgl');
            if (sjTglInp && !sjTglInp.value) markErr(sjTglInp, 'Tanggal pengeluaran wajib diisi.');

            const gdgSel = document.getElementById('gudang_id');
            if (gdgSel && !gdgSel.value) markErr(gdgSel, 'Gudang pengeluaran wajib dipilih.');

            let total = 0;
            let shortageItem = null;
            const summaryItems = [];

            document.querySelectorAll('#itemsTableBody tr[data-sodtl-id]').forEach(tr => {
                const qtyInp = tr.querySelector('.input-qty-kirim');
                const qty = parseFloat(qtyInp?.value) || 0;
                const stokFg = parseFloat(tr.getAttribute('data-stok-fg')) || 0;
                const nama = tr.getAttribute('data-barang-nm') || 'Produk';
                const rawSatuan = (tr.getAttribute('data-satuan-nm') || 'Karton').trim();
                const unitLabel = rawSatuan.toLowerCase() === 'karton' ? 'ctn' : rawSatuan.toLowerCase();

                total += qty;
                if (qty > stokFg) {
                    if (!shortageItem) shortageItem = { nama, qty, stokFg };
                    markErr(qtyInp, `Qty kirim ${nama} (${fmtId.format(qty)}) melebihi stok gudang (${fmtId.format(stokFg)}).`);
                }

                if (qty > 0) {
                    const mode = tr.getAttribute('data-alloc-mode') || 'AUTO_FIFO';
                    let picks = [];
                    if (mode === 'MANUAL') {
                        try { picks = JSON.parse(tr.getAttribute('data-alloc-manual') || '[]'); } catch (err) {}
                    } else {
                        picks = computeAutoFefoPicks(getRowBatches(tr), qty).picks;
                    }
                    const batchDesc = picks.map(p => `${p.batch_no} (${fmtId.format(p.qty)} ${unitLabel})`).join(' + ');
                    summaryItems.push({ nama, qty, unitLabel, batchDesc });
                }
            });

            if (soSel && soSel.value && total <= 0) {
                errors.push('Kuantitas barang yang dikirim tidak boleh kosong (minimal 1 item > 0).');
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
                } else {
                    showFeedback(errors[0]);
                }
                if (firstErrEl) {
                    firstErrEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    try { firstErrEl.focus(); } catch (err) {}
                }
                return false;
            }

            // Tampilkan modal konfirmasi sebelum benar-benar menyimpan & memotong stok
            e.preventDefault();
            syncSubmissionInputs();

            const sjNo = document.getElementById('pengeluaran_no')?.value || '-';
            const custNm = document.getElementById('custNmText')?.textContent?.trim() || '-';
            const supir = document.getElementById('supir_nm')?.value?.trim() || '-';
            const nopol = document.getElementById('nopol_kendaraan')?.value?.trim() || '';
            const armadaTxt = nopol ? `${supir} (${nopol})` : supir;

            const itemsHtml = summaryItems.map(it => `
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; padding: 5px 0; border-top: 1px dashed #e2e8f0;">
                    <div>
                        <div style="font-weight: 700; color: #0f172a;">${escapeHtml(it.nama)}</div>
                        <div style="font-size: 0.72rem; color: #64748b; font-family: monospace;">${escapeHtml(it.batchDesc)}</div>
                    </div>
                    <div style="font-weight: 700; color: #0f172a; white-space: nowrap;">${fmtId.format(it.qty)} ${escapeHtml(it.unitLabel)}</div>
                </div>
            `).join('');

            const summaryBox = document.getElementById('sjConfirmSummary');
            if (summaryBox) {
                summaryBox.innerHTML = `
                    <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                        <span style="color: #64748b;">No. Surat Jalan</span>
                        <strong style="color: #0f172a; font-family: monospace;">${escapeHtml(sjNo)}</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                        <span style="color: #64748b;">Pelanggan</span>
                        <strong style="color: #0f172a;">${escapeHtml(custNm)}</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <span style="color: #64748b;">Supir / Armada</span>
                        <strong style="color: #0f172a;">${escapeHtml(armadaTxt)}</strong>
                    </div>
                    <div style="max-height: 150px; overflow-y: auto; margin-top: 4px;">
                        ${itemsHtml}
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-top: 8px; padding-top: 8px; border-top: 1px solid #cbd5e1;">
                        <span style="font-weight: 700; color: #475569;">Total Dikirim</span>
                        <strong style="color: #0f172a;">${fmtId.format(total)} Karton</strong>
                    </div>
                `;
            }

            const btn = document.getElementById('btnConfirmSjSubmit');
            if (btn) {
                btn.disabled = false;
                btn.textContent = 'Ya, Terbitkan Surat Jalan';
                btn.style.opacity = '1';
            }

            if (confirmModalEl) confirmModalEl.style.display = 'flex';
        });
    }

    // Initial render for prefilled rows
    document.querySelectorAll('#itemsTableBody tr[data-sodtl-id]').forEach(tr => {
        renderRowAllocationSummary(tr);
    });
    bindQtyInputListeners();
    calculateTotalQty();
    syncSubmissionInputs();

    // Auto-Save & Restore Draft (Pengeluaran Barang)
    if (typeof window.initPenjualanAutoDraft === 'function' && sjForm) {
        const urlSoId = new URLSearchParams(window.location.search).get('so_id');
        sjDraftMgr = window.initPenjualanAutoDraft({
            storageKey: 'erp_penjualan_pengeluaran_draft_v1',
            formId: 'sjCreateForm',
            skipRestore: Boolean(window.sjFormConfig?.hasServerErrors || urlSoId),
            serialize: function () {
                const soId = soSelect?.value || '';
                const supir = document.getElementById('supir_nm')?.value || '';
                const nopol = document.getElementById('nopol_kendaraan')?.value || '';
                const catatan = document.getElementById('catatan_txt')?.value || '';

                if (!soId && !supir.trim() && !nopol.trim() && !catatan.trim()) {
                    return null;
                }

                const items = {};
                document.querySelectorAll('#itemsTableBody tr[data-sodtl-id]').forEach(tr => {
                    const sodtlId = tr.getAttribute('data-sodtl-id');
                    if (!sodtlId) return;
                    items[sodtlId] = {
                        qty: tr.querySelector('.input-qty-kirim')?.value || '0',
                        mode: tr.getAttribute('data-alloc-mode') || 'AUTO_FIFO',
                        manual: tr.getAttribute('data-alloc-manual') || '[]',
                        reason: tr.getAttribute('data-alloc-reason') || ''
                    };
                });

                return {
                    so_id: soId,
                    pengeluaran_tgl: document.getElementById('pengeluaran_tgl')?.value || '',
                    gudang_id: document.getElementById('gudang_id')?.value || '',
                    supir_nm: supir,
                    nopol_kendaraan: nopol,
                    catatan_txt: catatan,
                    items
                };
            },
            restore: function (draft) {
                if (draft.so_id && soSelect) {
                    const hasOpt = Array.from(soSelect.options).some(o => String(o.value) === String(draft.so_id));
                    if (hasOpt) {
                        pendingSjDraftHeader = draft;
                        pendingSjDraftItems = draft.items || null;
                        soSelect.value = draft.so_id;
                        soSelect.dispatchEvent(new Event('change'));
                        return true;
                    }
                    return false;
                }
                pendingSjDraftHeader = draft;
                applyPendingSjDraftIfAny();
                return true;
            }
        });
    }
});
