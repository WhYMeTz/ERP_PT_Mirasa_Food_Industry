/**
 * ══════════════════════════════════════════════════════════════════════════
 * PENJUALAN LANGSUNG PABRIK (DIRECT SALES) - CREATE ENTERPRISE JAVASCRIPT
 * ERP PT Mirasa Food Industry
 * ══════════════════════════════════════════════════════════════════════════
 */

document.addEventListener('DOMContentLoaded', function () {
    const tableBody = document.getElementById('itemsTableBody');
    const btnAddItem = document.getElementById('btnAddItem');
    const itemTemplate = document.getElementById('itemRowTemplate');

    const subtotalBrutoEl = document.getElementById('displaySubtotalBruto');
    const potonganGlobalInput = document.getElementById('potonganGlobal');
    const isPpnCheck = document.getElementById('isPpnCheck');
    const displayPpnStatus = document.getElementById('displayPpnStatus');
    const dppRowEl = document.getElementById('rowDpp');
    const displayDppEl = document.getElementById('displayDpp');
    const ppnRowEl = document.getElementById('rowPpn');
    const displayPpnEl = document.getElementById('displayPpn');
    const grandTotalEl = document.getElementById('displayGrandTotal');

    const metodeBayarHidden = document.getElementById('metodeBayar');
    const tabTunai = document.getElementById('tabTunai');
    const tabTransfer = document.getElementById('tabTransfer');
    const tabQris = document.getElementById('tabQris');
    const submitBtn = document.getElementById('btnSubmitDirectSale');
    const directSalesForm = document.getElementById('directSalesForm');

    let rowCounter = 0;

    // Dynamic Generator Nomor Dokumen Resmi saat Tanggal Berubah
    const tglTransaksiInput = document.getElementById('tgl_transaksi');
    const noTransaksiInput = document.getElementById('no_transaksi');
    if (tglTransaksiInput && noTransaksiInput && window.directSalesConfig?.generateCodeUrl) {
        tglTransaksiInput.addEventListener('change', function () {
            const dateVal = this.value;
            if (!dateVal) return;
            fetch(`${window.directSalesConfig.generateCodeUrl}?type=direct_sale&date=${dateVal}`)
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success' && data.code) {
                        noTransaksiInput.value = data.code;
                    }
                })
                .catch(err => console.error('Error generating direct sale code:', err));
        });
    }

    // Dynamic Sinkronisasi Ketersediaan Stok saat Gudang Pengeluaran Berubah
    const gudangSelect = document.getElementById('gudang_id');
    if (gudangSelect) {
        gudangSelect.addEventListener('change', function () {
            updateAllProductStocks(this.value);
        });
    }

    function updateAllProductStocks(selectedGudangId) {
        const selects = document.querySelectorAll('.product-select');
        selects.forEach(sel => {
            Array.from(sel.options).forEach(opt => {
                if (!opt.value) return;
                let stocksMap = {};
                try {
                    stocksMap = JSON.parse(opt.dataset.stocks || '{}');
                } catch (e) {
                    stocksMap = {};
                }
                const stock = parseFloat(stocksMap[selectedGudangId] || 0);
                opt.dataset.stock = stock;
                const unit = opt.dataset.unit || '-';
                const name = opt.dataset.name || '';
                const code = opt.dataset.code || '';
                if (name && code) {
                    opt.textContent = `${name} [${code}] - Stok: ${stock.toLocaleString('id-ID')} ${unit}`;
                }
            });

            // Update badge stok & info batch FEFO inline pada baris aktif
            const row = sel.closest('.item-row');
            if (row) {
                resetRowBatchSelection(row);
                renderInlineBatchInfo(row, selectedGudangId, false);
                const opt = sel.options[sel.selectedIndex];
                if (opt && opt.value) {
                    const stock = parseFloat(opt.dataset.stock) || 0;
                    const unit = opt.dataset.unit || '-';
                    const stockInfo = row.querySelector('.stock-info');
                    updateStockBadge(stockInfo, stock, unit);
                }
            }
        });

        // Update juga pada template baris untuk baris yang baru ditambah (mutasi langsung DocumentFragment agar tag <td> tidak ter-strip oleh parser)
        if (itemTemplate && itemTemplate.content) {
            const tplSelect = itemTemplate.content.querySelector('.product-select');
            if (tplSelect) {
                Array.from(tplSelect.options).forEach(opt => {
                    if (!opt.value) return;
                    let stocksMap = {};
                    try {
                        stocksMap = JSON.parse(opt.dataset.stocks || '{}');
                    } catch (e) {
                        stocksMap = {};
                    }
                    const stock = parseFloat(stocksMap[selectedGudangId] || 0);
                    opt.dataset.stock = stock;
                    const unit = opt.dataset.unit || '-';
                    const name = opt.dataset.name || '';
                    const code = opt.dataset.code || '';
                    if (name && code) {
                        opt.textContent = `${name} [${code}] - Stok: ${stock.toLocaleString('id-ID')} ${unit}`;
                    }
                });
            }
        }
    }

    // ══════════════════════════════════════════════════════════════════════
    // 2. HELPER FORMATTING & KALKULASI TABEL ITEM
    // ══════════════════════════════════════════════════════════════════════
    function formatRupiah(number) {
        return 'Rp ' + Math.round(number).toLocaleString('id-ID');
    }

    function renumberRows() {
        const rows = tableBody.querySelectorAll('.item-row');
        rows.forEach((row, idx) => {
            const numCell = row.querySelector('.row-num');
            if (numCell) numCell.textContent = idx + 1;
        });
    }

    function addRow() {
        rowCounter++;
        const index = rowCounter;
        const html = itemTemplate.innerHTML.replace(/__INDEX__/g, index);
        const tr = document.createElement('tr');
        tr.className = 'item-row';
        tr.dataset.index = index;
        tr.innerHTML = html;
        tableBody.appendChild(tr);

        attachRowEvents(tr);
        renumberRows();
        recalculateTotals();
    }

    function updateStockBadge(stockInfoEl, stock, unit) {
        if (!stockInfoEl) return;
        const formatted = stock.toLocaleString('id-ID', { maximumFractionDigits: 2 });
        if (stock > 0) {
            stockInfoEl.innerHTML = `<div class="bp-stock-card">
                <div class="bp-stock-card-status">&#10003; STOK TERSEDIA</div>
                <div class="bp-stock-card-qty">
                    <span class="bp-stock-card-num">${formatted}</span>
                    <span class="bp-stock-card-unit">${unit}</span>
                </div>
                <div class="bp-stock-card-sub">Siap Dijual</div>
                <button type="button" class="btn-ambil-semua-bp" data-stock="${stock}" title="Isi Qty dengan seluruh stok tersedia">
                    Ambil Semua (${formatted})
                </button>
            </div>`;
        } else {
            stockInfoEl.innerHTML = `<div class="bp-stock-card bp-stock-card-empty">
                <div class="bp-stock-card-status-empty">STOK KOSONG</div>
                <div class="bp-stock-card-sub-empty">0 ${unit}</div>
            </div>`;
        }
    }

    function getRowBatches(row, selectedGudangId) {
        const prodSelect = row.querySelector('.product-select');
        const opt = prodSelect ? prodSelect.options[prodSelect.selectedIndex] : null;
        if (!opt || !opt.value) return { list: [], unit: '', totalStock: 0 };

        let batchesMap = {};
        try {
            batchesMap = JSON.parse(opt.dataset.batches || '{}');
        } catch (e) {
            batchesMap = {};
        }
        const gudangId = selectedGudangId || (gudangSelect ? gudangSelect.value : '');
        return {
            list: batchesMap[gudangId] || [],
            unit: opt.dataset.unit || '',
            totalStock: parseFloat(opt.dataset.stock) || 0,
        };
    }

    function resetRowBatchSelection(row) {
        const hiddenInput = row.querySelector('.batch-input');
        if (hiddenInput) {
            hiddenInput.value = '';
            delete hiddenInput.dataset.stock;
        }
    }

    function renderInlineBatchInfo(row, selectedGudangId) {
        const wrap = row.querySelector('.bp-batch-inline-wrap');
        const emptyHint = row.querySelector('.bp-batch-empty-hint');
        const hiddenInput = row.querySelector('.batch-input');
        if (!wrap || !hiddenInput) return;

        const { list, unit, totalStock } = getRowBatches(row, selectedGudangId);
        if (!list.length) {
            wrap.style.display = 'none';
            wrap.innerHTML = '';
            if (emptyHint) emptyHint.style.display = 'block';
            row.dataset.fifoSkip = '0';
            refreshDirectSaleFifoSkipSummary();
            return;
        }
        if (emptyHint) emptyHint.style.display = 'none';

        const selectedNo = hiddenInput.value || '';
        const selectedObj = selectedNo ? list.find(b => b.batch_no === selectedNo) : null;
        const fefoObj = list[0];
        const formatExp = (exp) => exp ? ` · Exp: ${exp}` : '';

        const optionsHtml = list.map((b, idx) => {
            const qStr = parseFloat(b.sisa_qty).toLocaleString('id-ID', { maximumFractionDigits: 2 });
            const valAttr = idx === 0 ? '' : b.batch_no;
            const prefix = idx === 0 ? '[FIFO/FEFO Tertua] ' : '';
            const isSel = idx === 0 ? (!selectedNo || selectedNo === b.batch_no) : (selectedNo === b.batch_no);
            return `<option value="${valAttr}" data-stock="${idx === 0 ? totalStock : b.sisa_qty}" ${isSel ? 'selected' : ''}>${prefix}${b.batch_no} (Sisa: ${qStr} ${unit}${formatExp(b.expired_tgl)})</option>`;
        }).join('');

        const isFifoSkipped = !!(selectedObj && fefoObj && selectedObj.batch_no !== fefoObj.batch_no);
        row.dataset.fifoSkip = isFifoSkipped ? '1' : '0';

        let statusHtml = '';
        if (isFifoSkipped) {
            const fefoQtyFmt = parseFloat(fefoObj.sisa_qty).toLocaleString('id-ID', { maximumFractionDigits: 2 });
            statusHtml = `
                <div style="margin-top: 0.35rem; padding: 0.4rem 0.55rem; background: #fffbeb; border: 1px solid #fcd34d; border-radius: 5px; font-size: 0.72rem; color: #92400e; display: flex; align-items: center; justify-content: space-between; gap: 0.4rem; flex-wrap: wrap;">
                    <div>
                        <strong style="display: block; color: #78350f;">Peringatan FIFO/FEFO: Melewati [${fefoObj.batch_no}]</strong>
                        <span>Batch prioritas ${fefoObj.batch_no}${formatExp(fefoObj.expired_tgl)} (Sisa ${fefoQtyFmt} ${unit}) sebaiknya didahulukan.</span>
                    </div>
                    <button type="button" data-action="reset-fifo" style="background: #0f172a; color: #ffffff; border: none; border-radius: 4px; padding: 0.22rem 0.5rem; font-size: 0.69rem; font-weight: 700; cursor: pointer; white-space: nowrap;">
                        Pakai FIFO
                    </button>
                </div>
            `;
        } else {
            const expInfo = fefoObj.expired_tgl ? ` (Exp: ${fefoObj.expired_tgl})` : '';
            statusHtml = `
                <div style="margin-top: 0.3rem; display: inline-flex; align-items: center; gap: 0.3rem; font-size: 0.71rem; font-weight: 600; color: #166534; background: #f0fdf4; border: 1px solid #bbf7d0; padding: 2px 7px; border-radius: 4px;">
                    <span>&#10003; Urutan FIFO/FEFO Tepat${expInfo}</span>
                </div>
            `;
        }

        wrap.innerHTML = `
            <select class="ds-ctrl batch-select" style="width: 100%; font-size: 0.8rem;" aria-label="Pilihan Batch FIFO/FEFO">
                ${optionsHtml}
            </select>
            ${statusHtml}
        `;
        wrap.style.display = 'block';
        refreshDirectSaleFifoSkipSummary();
    }

    function attachRowEvents(row) {
        const productSelect = row.querySelector('.product-select');
        const batchWrap = row.querySelector('.bp-batch-inline-wrap');
        const hiddenBatchInput = row.querySelector('.batch-input');
        const qtyInput = row.querySelector('.qty-input');
        const priceInput = row.querySelector('.price-input');
        const discInput = row.querySelector('.disc-input');
        const unitDisplay = row.querySelector('.unit-display');
        const stockInfo = row.querySelector('.stock-info');
        const subtotalDisplay = row.querySelector('.subtotal-display');
        const btnRemove = row.querySelector('.btn-remove-row');

        productSelect.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            const currentGudangId = gudangSelect ? gudangSelect.value : '';
            resetRowBatchSelection(row);
            renderInlineBatchInfo(row, currentGudangId, false);

            if (opt && opt.value) {
                const price = parseFloat(opt.dataset.price) || 0;
                const stock = parseFloat(opt.dataset.stock) || 0;
                const unit = opt.dataset.unit || '-';

                priceInput.value = price;
                if (unitDisplay) unitDisplay.textContent = unit;
                updateStockBadge(stockInfo, stock, unit);
            } else {
                if (stockInfo) stockInfo.innerHTML = '-';
                if (unitDisplay) unitDisplay.textContent = '-';
            }
            updateDirectSaleHppIndicator(row);
            calculateRowSubtotal(row);
        });

        if (batchWrap) {
            batchWrap.addEventListener('change', function (e) {
                const sel = e.target.closest('select.batch-select');
                if (!sel) return;
                const currentGudangId = gudangSelect ? gudangSelect.value : '';
                const { unit, totalStock } = getRowBatches(row, currentGudangId);
                const chosenBatch = sel.value || '';
                const chosenOpt = sel.options[sel.selectedIndex];
                const chosenStock = chosenOpt ? (parseFloat(chosenOpt.dataset.stock) || 0) : totalStock;

                if (chosenBatch && hiddenBatchInput) {
                    hiddenBatchInput.value = chosenBatch;
                    hiddenBatchInput.dataset.stock = chosenStock;
                    updateStockBadge(stockInfo, chosenStock, unit);
                } else {
                    resetRowBatchSelection(row);
                    updateStockBadge(stockInfo, totalStock, unit);
                }
                renderInlineBatchInfo(row, currentGudangId);
            });

            batchWrap.addEventListener('click', function (e) {
                const btn = e.target.closest('button[data-action="reset-fifo"]');
                if (!btn) return;
                const currentGudangId = gudangSelect ? gudangSelect.value : '';
                const { unit, totalStock } = getRowBatches(row, currentGudangId);
                resetRowBatchSelection(row);
                renderInlineBatchInfo(row, currentGudangId);
                updateStockBadge(stockInfo, totalStock, unit);
            });
        }

        if (stockInfo) {
            stockInfo.addEventListener('click', function (e) {
                const btn = e.target.closest('.btn-ambil-semua-bp');
                if (!btn) return;
                const stockVal = parseFloat(btn.dataset.stock) || 0;
                if (!qtyInput || stockVal <= 0) return;
                qtyInput.value = stockVal;
                calculateRowSubtotal(row);
                qtyInput.style.transition = 'background-color 0.25s ease';
                qtyInput.style.backgroundColor = '#f0fdf4';
                setTimeout(() => { qtyInput.style.backgroundColor = ''; }, 350);
            });
        }

        [qtyInput, priceInput, discInput].forEach(inp => {
            if (inp) {
                inp.addEventListener('input', () => {
                    if (inp === priceInput) updateDirectSaleHppIndicator(row);
                    calculateRowSubtotal(row);
                });
                inp.addEventListener('change', () => {
                    if (inp === priceInput) updateDirectSaleHppIndicator(row);
                    calculateRowSubtotal(row);
                });
            }
        });

        if (btnRemove) {
            btnRemove.addEventListener('click', function () {
                const totalRows = tableBody.querySelectorAll('.item-row').length;
                if (totalRows <= 1) {
                    alert('Minimal harus ada 1 baris produk penjualan.');
                    return;
                }
                row.remove();
                renumberRows();
                recalculateTotals();
                refreshDirectSaleBelowHppSummary();
                refreshDirectSaleFifoSkipSummary();
            });
        }

        updateDirectSaleHppIndicator(row);
    }

    function updateDirectSaleHppIndicator(row) {
        if (!row) return;
        const prodSel = row.querySelector('.product-select');
        const priceEl = row.querySelector('.price-input');
        const warnEl = row.querySelector('.item-hpp-warning');
        if (!prodSel || !priceEl) return;

        const opt = prodSel.options[prodSel.selectedIndex];
        const hasProduct = !!(opt && opt.value);
        const hpp = hasProduct ? parseFloat(opt.dataset.hpp || 0) : 0;
        const price = parseFloat(priceEl.value);
        const isBelowHpp = hasProduct && hpp > 0 && !isNaN(price) && price < hpp;

        priceEl.classList.toggle('is-below-hpp', isBelowHpp);
        if (warnEl) {
            warnEl.style.display = isBelowHpp ? 'flex' : 'none';
        }
        row.dataset.belowHpp = isBelowHpp ? '1' : '0';
        refreshDirectSaleBelowHppSummary();
    }

    function refreshDirectSaleBelowHppSummary() {
        const banner = document.getElementById('dsBelowHppBanner');
        if (!banner || !tableBody) return;

        const count = Array.from(tableBody.querySelectorAll('.item-row')).filter(
            r => r.dataset.belowHpp === '1'
        ).length;

        if (count > 0) {
            const countEl = banner.querySelector('.hpp-alert-count');
            if (countEl) countEl.textContent = String(count);
            banner.style.display = 'flex';
        } else {
            banner.style.display = 'none';
        }
    }

    function refreshDirectSaleFifoSkipSummary() {
        const banner = document.getElementById('dsFifoSkipBanner');
        if (!banner || !tableBody) return;

        const count = Array.from(tableBody.querySelectorAll('.item-row')).filter(
            r => r.dataset.fifoSkip === '1'
        ).length;

        if (count > 0) {
            const countEl = banner.querySelector('.fifo-alert-count');
            if (countEl) countEl.textContent = String(count);
            banner.style.display = 'flex';
        } else {
            banner.style.display = 'none';
        }
    }

    function calculateRowSubtotal(row) {
        const qty = parseFloat(row.querySelector('.qty-input')?.value) || 0;
        const price = parseFloat(row.querySelector('.price-input')?.value) || 0;
        const disc = parseFloat(row.querySelector('.disc-input')?.value) || 0;

        const bruto = qty * price;
        const discNominal = bruto * (disc / 100);
        const subtotal = Math.max(0, bruto - discNominal);

        const subtotalDisplay = row.querySelector('.subtotal-display');
        if (subtotalDisplay) {
            subtotalDisplay.dataset.value = subtotal;
            subtotalDisplay.textContent = formatRupiah(subtotal);
        }

        recalculateTotals();
    }

    function recalculateTotals() {
        let totalBruto = 0;
        const rows = tableBody.querySelectorAll('.item-row');

        rows.forEach(row => {
            const sub = parseFloat(row.querySelector('.subtotal-display')?.dataset?.value) || 0;
            totalBruto += sub;
        });

        if (subtotalBrutoEl) {
            subtotalBrutoEl.textContent = formatRupiah(totalBruto);
        }

        const potonganGlobal = parseFloat(potonganGlobalInput?.value) || 0;
        const isPpn = isPpnCheck && isPpnCheck.checked;

        const nettoAfterPotongan = Math.max(0, totalBruto - potonganGlobal);
        let ppnNominal = 0;
        let dppNominal = nettoAfterPotongan;

        if (isPpn) {
            const activePpnRate = Number(window.ERP_ACTIVE_PPN_RATE) || 0;
            ppnNominal = Math.round(dppNominal * (activePpnRate / 100));
            if (dppRowEl) dppRowEl.style.display = 'flex';
            if (displayDppEl) displayDppEl.textContent = formatRupiah(dppNominal);
            if (ppnRowEl) ppnRowEl.style.display = 'flex';
            if (displayPpnEl) displayPpnEl.textContent = '+ ' + formatRupiah(ppnNominal);
            if (displayPpnStatus) displayPpnStatus.textContent = window.ERP_ACTIVE_PPN_LABEL || 'Ber-PPN';
        } else {
            if (dppRowEl) dppRowEl.style.display = 'none';
            if (ppnRowEl) ppnRowEl.style.display = 'none';
            if (displayPpnStatus) displayPpnStatus.textContent = 'Non-PPN';
        }

        const grandTotal = dppNominal + ppnNominal;
        if (grandTotalEl) {
            grandTotalEl.dataset.grandTotal = grandTotal;
            grandTotalEl.textContent = formatRupiah(grandTotal);
        }
    }

    if (btnAddItem) {
        btnAddItem.addEventListener('click', addRow);
    }

    if (potonganGlobalInput) {
        potonganGlobalInput.addEventListener('input', recalculateTotals);
        potonganGlobalInput.addEventListener('change', recalculateTotals);
    }

    if (isPpnCheck) {
        isPpnCheck.addEventListener('change', recalculateTotals);
    }

    // ══════════════════════════════════════════════════════════════════════
    // 3. METODE PEMBAYARAN (TUNAI vs TRANSFER BANK vs QRIS)
    // ══════════════════════════════════════════════════════════════════════
    function selectPaymentTab(tab, method) {
        [tabTunai, tabTransfer, tabQris].forEach(t => { if (t) t.classList.remove('active'); });
        if (tab) tab.classList.add('active');
        if (metodeBayarHidden) metodeBayarHidden.value = method;
        if (dsDraftMgr) dsDraftMgr.scheduleSave();
    }

    if (tabTunai) tabTunai.addEventListener('click', () => selectPaymentTab(tabTunai, 'TUNAI'));
    if (tabTransfer) tabTransfer.addEventListener('click', () => selectPaymentTab(tabTransfer, 'TRANSFER'));
    if (tabQris) tabQris.addEventListener('click', () => selectPaymentTab(tabQris, 'QRIS'));

    // Inisialisasi baris awal
    tableBody.querySelectorAll('.item-row').forEach(row => {
        attachRowEvents(row);
    });

    // Auto-Save & Restore Draft
    let dsDraftMgr = null;
    if (typeof window.initPenjualanAutoDraft === 'function') {
        dsDraftMgr = window.initPenjualanAutoDraft({
            storageKey: 'erp_penjualan_langsung_draft_v1',
            formId: 'directSalesForm',
            skipRestore: Boolean(window.directSalesConfig?.hasServerErrors),
            serialize: function () {
                const items = [];
                let hasItem = false;
                tableBody.querySelectorAll('.item-row').forEach(row => {
                    const barangId = row.querySelector('.product-select')?.value || '';
                    const batchNo = row.querySelector('.batch-input')?.value || '';
                    const qty = row.querySelector('.qty-input')?.value || '1';
                    const harga = row.querySelector('.price-input')?.value || '0';
                    const diskon = row.querySelector('.disc-input')?.value || '0';
                    if (barangId) hasItem = true;
                    items.push({ barang_id: barangId, batch_no: batchNo, qty, harga_satuan: harga, diskon_persen: diskon });
                });

                const pembeli = document.getElementById('nama_pembeli')?.value || '';
                const catatan = document.getElementById('catatan_txt')?.value || '';
                const pot = potonganGlobalInput?.value || '0';
                const isPpn = Boolean(isPpnCheck && isPpnCheck.checked);
                const metode = metodeBayarHidden?.value || 'TUNAI';

                if (!hasItem && !pembeli.trim() && !catatan.trim() && parseFloat(pot) <= 0 && !isPpn && metode === 'TUNAI') {
                    return null;
                }

                return {
                    tgl_transaksi: tglTransaksiInput?.value || '',
                    gudang_id: gudangSelect?.value || '',
                    nama_pembeli: pembeli,
                    metode_bayar: metode,
                    potongan_nominal: pot,
                    is_ppn: isPpn,
                    catatan_txt: catatan,
                    items
                };
            },
            restore: function (draft) {
                if (draft.gudang_id && gudangSelect) {
                    gudangSelect.value = draft.gudang_id;
                    updateAllProductStocks(draft.gudang_id);
                }
                if (draft.tgl_transaksi && tglTransaksiInput) {
                    tglTransaksiInput.value = draft.tgl_transaksi;
                }
                const elPembeli = document.getElementById('nama_pembeli');
                if (elPembeli && typeof draft.nama_pembeli === 'string') elPembeli.value = draft.nama_pembeli;

                const elCatatan = document.getElementById('catatan_txt');
                if (elCatatan && typeof draft.catatan_txt === 'string') elCatatan.value = draft.catatan_txt;

                if (potonganGlobalInput && draft.potongan_nominal !== undefined) {
                    potonganGlobalInput.value = draft.potongan_nominal;
                }
                if (isPpnCheck) {
                    isPpnCheck.checked = Boolean(draft.is_ppn);
                }
                if (draft.metode_bayar) {
                    const tabMap = { TUNAI: tabTunai, TRANSFER: tabTransfer, QRIS: tabQris };
                    if (tabMap[draft.metode_bayar]) {
                        [tabTunai, tabTransfer, tabQris].forEach(t => { if (t) t.classList.remove('active'); });
                        tabMap[draft.metode_bayar].classList.add('active');
                        if (metodeBayarHidden) metodeBayarHidden.value = draft.metode_bayar;
                    }
                }

                if (Array.isArray(draft.items) && draft.items.length > 0) {
                    tableBody.innerHTML = '';
                    rowCounter = 0;
                    const activeGdg = gudangSelect ? gudangSelect.value : '';
                    draft.items.forEach(saved => {
                        addRow();
                        const row = tableBody.querySelector('.item-row:last-child');
                        if (!row) return;
                        const prodSel = row.querySelector('.product-select');
                        const batchInp = row.querySelector('.batch-input');
                        const qtyInp = row.querySelector('.qty-input');
                        const priceInp = row.querySelector('.price-input');
                        const discInp = row.querySelector('.disc-input');

                        if (prodSel && saved.barang_id) {
                            prodSel.value = saved.barang_id;
                            prodSel.dispatchEvent(new Event('change'));
                        }
                        if (batchInp && saved.batch_no) {
                            batchInp.value = saved.batch_no;
                            renderInlineBatchInfo(row, activeGdg, false);
                        }
                        if (qtyInp && saved.qty !== undefined) qtyInp.value = saved.qty;
                        if (priceInp && saved.harga_satuan !== undefined && saved.barang_id) priceInp.value = saved.harga_satuan;
                        if (discInp && saved.diskon_persen !== undefined) discInp.value = saved.diskon_persen;
                        calculateRowSubtotal(row);
                    });
                }

                recalculateTotals();
                return true;
            }
        });

        tableBody?.addEventListener('click', function (e) {
            if (e.target.closest('button[data-action], .btn-ambil-semua-bp, .btn-remove-row')) {
                dsDraftMgr?.scheduleSave();
            }
        });
        btnAddItem?.addEventListener('click', () => dsDraftMgr?.scheduleSave());
    }

    // ══════════════════════════════════════════════════════════════════════
    // 4. SUBMIT FORM VALIDATION (STANDAR PO PEMBELIAN: INLINE ERROR + TOAST)
    // ══════════════════════════════════════════════════════════════════════
    function clearDsFieldError(el) {
        if (!el) return;
        el.classList.remove('po-input-error');
        const next = el.nextElementSibling;
        if (next && next.classList.contains('po-field-error-msg')) {
            next.remove();
        }
    }

    function applyDsFieldError(el, msg) {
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
            clearDsFieldError(el);
            el.removeEventListener('input', clearHandler);
            el.removeEventListener('change', clearHandler);
        };
        el.addEventListener('input', clearHandler);
        el.addEventListener('change', clearHandler);
    }

    let dsSubmitConfirmed = false;
    if (directSalesForm) {
        directSalesForm.addEventListener('submit', function (e) {
            if (dsSubmitConfirmed) return;

            document.querySelectorAll('.po-input-error').forEach(el => el.classList.remove('po-input-error'));
            document.querySelectorAll('.po-field-error-msg').forEach(el => el.remove());

            const errors = [];
            let firstErrorEl = null;
            const markErr = (el, msg) => {
                if (el) {
                    applyDsFieldError(el, msg);
                    if (!firstErrorEl) firstErrorEl = el;
                }
                errors.push(msg);
            };

            const tglInp = document.getElementById('tgl_transaksi');
            if (tglInp && !tglInp.value) markErr(tglInp, 'Tanggal transaksi wajib diisi.');

            const gdgSel = document.getElementById('gudang_id');
            if (gdgSel && !gdgSel.value) markErr(gdgSel, 'Perusahaan / Gudang wajib dipilih.');

            const rows = tableBody.querySelectorAll('.item-row');
            if (rows.length === 0) {
                errors.push('Minimal harus ada 1 baris produk siap jual.');
            } else {
                rows.forEach((row, idx) => {
                    const rowNum = idx + 1;
                    const select = row.querySelector('.product-select');
                    const qtyInp = row.querySelector('.qty-input');
                    const priceInp = row.querySelector('.price-input');
                    const qty = parseFloat(qtyInp?.value);
                    const price = parseFloat(priceInp?.value);

                    if (select && !select.value) {
                        markErr(select, `Baris #${rowNum}: Produk siap jual wajib dipilih.`);
                    } else if (select && select.value) {
                        const selOpt = select.options[select.selectedIndex];
                        const batchInp = row.querySelector('.batch-input');
                        const availStock = (batchInp && batchInp.value && batchInp.dataset.stock)
                            ? (parseFloat(batchInp.dataset.stock) || 0)
                            : (parseFloat(selOpt?.dataset?.stock) || 0);
                        if (qtyInp && !isNaN(qty) && qty > availStock) {
                            markErr(qtyInp, `Baris #${rowNum}: Qty melebihi stok tersedia (${availStock.toLocaleString('id-ID')}).`);
                        }
                        if (priceInp && (priceInp.value === '' || isNaN(price) || price <= 0)) {
                            markErr(priceInp, `Baris #${rowNum}: Harga satuan harus lebih dari 0.`);
                        }
                    }
                    if (qtyInp && (!qtyInp.value || isNaN(qty) || qty <= 0)) {
                        markErr(qtyInp, `Baris #${rowNum}: Qty harus lebih dari 0.`);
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
                if (firstErrorEl) {
                    firstErrorEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    try { firstErrorEl.focus(); } catch (err) {}
                }
                return;
            }

            if (typeof window.openErpSubmitConfirm === 'function') {
                e.preventDefault();
                const pembeliTxt = (document.getElementById('nama_pembeli')?.value || '').trim() || 'Pelanggan Umum';
                const metodeTxt = document.getElementById('metodeBayar')?.value || 'TUNAI';
                const grandTotalTxt = document.getElementById('displayGrandTotal')?.textContent?.trim() || 'Rp 0';

                window.openErpSubmitConfirm({
                    title: 'Konfirmasi Penjualan Langsung',
                    subtitle: 'Transaksi akan langsung memotong stok Gudang FG (FEFO) dan menerbitkan Nota Kontan lunas.',
                    confirmLabel: 'Ya, Selesaikan Penjualan',
                    summaryRows: [
                        { label: 'Pembeli', value: pembeliTxt },
                        { label: 'Jumlah Item', value: `${rows.length} baris produk` },
                        { label: 'Metode Pembayaran', value: metodeTxt },
                        { label: 'Total Tagihan Akhir', value: grandTotalTxt, highlight: true },
                    ],
                    onConfirm: function () {
                        dsSubmitConfirmed = true;
                        dsDraftMgr?.clearStorage();
                        if (submitBtn) {
                            submitBtn.disabled = true;
                            submitBtn.innerHTML = `
                                <svg class="animate-spin" width="18" height="18" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                <span>Memproses Penjualan...</span>
                            `;
                        }
                        directSalesForm.submit();
                    }
                });
                return;
            }

            dsDraftMgr?.clearStorage();

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = `
                    <svg class="animate-spin" width="18" height="18" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    <span>Memproses Penjualan...</span>
                `;
            }
        });
    }
});
