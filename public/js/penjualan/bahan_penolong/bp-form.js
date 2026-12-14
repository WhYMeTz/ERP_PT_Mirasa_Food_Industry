/**
 * ══════════════════════════════════════════════════════════════════════════
 * PENJUALAN BAHAN PENOLONG & BUMBU - CREATE ENTERPRISE JAVASCRIPT
 * Mengikuti standar modul Penjualan Langsung Pabrik (ERP PT Mirasa)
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

    let rowCounter = 0;

    // Sinkronisasi Ketersediaan Stok saat Gudang Berubah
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

            // Update badge stok & info batch inline pada baris aktif
            const row = sel.closest('.item-row');
            if (row) {
                resetRowBatchSelection(row);
                renderInlineBatchInfo(row, selectedGudangId);
                const opt = sel.options[sel.selectedIndex];
                if (opt && opt.value) {
                    const stock = parseFloat(opt.dataset.stock) || 0;
                    const unit = opt.dataset.unit || '-';
                    const stockInfo = row.querySelector('.stock-info');
                    updateStockBadge(stockInfo, stock, unit);
                }
            }
        });

        // Update juga pada template baris untuk baris yang baru ditambah
        if (itemTemplate) {
            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = itemTemplate.innerHTML;
            const tplSelect = tempDiv.querySelector('.product-select');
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
                itemTemplate.innerHTML = tempDiv.innerHTML;
            }
        }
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
                <div class="bp-stock-card-sub">Siap Digunakan</div>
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

    function renderInlineBatchInfo(row, selectedGudangId, showPicker = false) {
        const wrap = row.querySelector('.bp-batch-inline-wrap');
        const hiddenInput = row.querySelector('.batch-input');
        if (!wrap || !hiddenInput) return;

        const { list, unit, totalStock } = getRowBatches(row, selectedGudangId);
        if (!list.length) {
            wrap.style.display = 'none';
            wrap.innerHTML = '';
            return;
        }

        const selectedNo = hiddenInput.value || '';
        const selectedObj = selectedNo ? list.find(b => b.batch_no === selectedNo) : null;
        const fifoObj = list[0];
        const hasMulti = list.length > 1;

        const formatExp = (exp) => exp ? ` · Exp ${exp}` : '';

        const toggleLabel = showPicker ? 'Tutup' : (selectedObj ? 'Ubah' : `Ganti Batch (${list.length})`);
        let chipHtml = '';
        if (selectedObj) {
            const qtyFmt = parseFloat(selectedObj.sisa_qty).toLocaleString('id-ID', { maximumFractionDigits: 2 });
            chipHtml = `
                <span class="bp-batch-chip bp-batch-chip-custom">
                    <span>Batch Dipilih: <strong>${selectedObj.batch_no}</strong> (${qtyFmt} ${unit}${formatExp(selectedObj.expired_tgl)})</span>
                </span>
                ${hasMulti ? `<button type="button" class="bp-batch-switch-btn${showPicker ? ' is-open' : ''}" data-action="toggle-picker">${toggleLabel}</button>
                <button type="button" class="bp-batch-reset-btn" data-action="reset-fifo" title="Kembali ke otomatis FIFO">Reset FIFO</button>` : ''}
            `;
        } else {
            const labelPrefix = hasMulti ? 'Batch FIFO' : 'Batch';
            chipHtml = `
                <span class="bp-batch-chip">
                    <span>&#10003; ${labelPrefix}: <strong>${fifoObj.batch_no}</strong>${formatExp(fifoObj.expired_tgl)}</span>
                </span>
                ${hasMulti ? `<button type="button" class="bp-batch-switch-btn${showPicker ? ' is-open' : ''}" data-action="toggle-picker">${toggleLabel}</button>` : ''}
            `;
        }

        let pickerHtml = '';
        if (hasMulti && showPicker) {
            const totalFmt = parseFloat(totalStock).toLocaleString('id-ID', { maximumFractionDigits: 2 });
            const fifoActive = !selectedNo ? ' is-active' : '';
            const optionBtns = [
                `<button type="button" class="bp-batch-option${fifoActive}" data-action="pick-batch" data-batch="" data-stock="${totalStock}">
                    <span class="bp-batch-opt-main">
                        <span class="bp-batch-opt-title">Otomatis (FIFO)</span>
                        <span class="bp-batch-opt-meta">Mulai dari ${fifoObj.batch_no} &middot; Total ${totalFmt} ${unit}</span>
                    </span>
                    ${!selectedNo ? '<span class="bp-batch-opt-check">&#10003;</span>' : ''}
                </button>`,
                ...list.map(b => {
                    const qStr = parseFloat(b.sisa_qty).toLocaleString('id-ID', { maximumFractionDigits: 2 });
                    const isAct = b.batch_no === selectedNo;
                    return `<button type="button" class="bp-batch-option${isAct ? ' is-active' : ''}" data-action="pick-batch" data-batch="${b.batch_no}" data-stock="${b.sisa_qty}">
                        <span class="bp-batch-opt-main">
                            <span class="bp-batch-opt-code">${b.batch_no}</span>
                            <span class="bp-batch-opt-meta">Sisa ${qStr} ${unit}${formatExp(b.expired_tgl)}</span>
                        </span>
                        ${isAct ? '<span class="bp-batch-opt-check">&#10003;</span>' : ''}
                    </button>`;
                })
            ].join('');

            pickerHtml = `<div class="bp-batch-picker-list" role="listbox" aria-label="Pilih Batch Fisik">${optionBtns}</div>`;
        }

        wrap.innerHTML = `<div class="bp-batch-chip-row">${chipHtml}</div>${pickerHtml}`;
        wrap.style.display = 'block';
    }

    // Event Handler untuk Row
    function bindRowEvents(row) {
        const prodSelect = row.querySelector('.product-select');
        const batchWrap = row.querySelector('.bp-batch-inline-wrap');
        const hiddenBatchInput = row.querySelector('.batch-input');
        const qtyInput = row.querySelector('.qty-input');
        const priceInput = row.querySelector('.price-input');
        const discInput = row.querySelector('.disc-input');
        const removeBtn = row.querySelector('.btn-remove-row');
        const unitDisplay = row.querySelector('.unit-display');
        const stockInfo = row.querySelector('.stock-info');

        if (prodSelect) {
            prodSelect.addEventListener('change', function () {
                const opt = this.options[this.selectedIndex];
                const currentGudangId = gudangSelect ? gudangSelect.value : '';
                resetRowBatchSelection(row);
                renderInlineBatchInfo(row, currentGudangId, false);

                if (opt && opt.value) {
                    const price = parseFloat(opt.dataset.price) || 0;
                    const stock = parseFloat(opt.dataset.stock) || 0;
                    const unit = opt.dataset.unit || '-';

                    if (priceInput) {
                        priceInput.value = price;
                    }
                    if (unitDisplay) unitDisplay.textContent = unit;
                    updateStockBadge(stockInfo, stock, unit);
                } else {
                    if (unitDisplay) unitDisplay.textContent = '-';
                    if (stockInfo) stockInfo.textContent = '-';
                }
                calculateRowSubtotal(row);
                calculateGrandTotals();
            });
        }

        if (batchWrap) {
            batchWrap.addEventListener('click', function (e) {
                const btn = e.target.closest('button[data-action]');
                if (!btn) return;
                const action = btn.dataset.action;
                const currentGudangId = gudangSelect ? gudangSelect.value : '';
                const { unit, totalStock } = getRowBatches(row, currentGudangId);

                if (action === 'toggle-picker') {
                    const alreadyOpen = !!batchWrap.querySelector('.bp-batch-picker-list');
                    renderInlineBatchInfo(row, currentGudangId, !alreadyOpen);
                } else if (action === 'reset-fifo') {
                    resetRowBatchSelection(row);
                    renderInlineBatchInfo(row, currentGudangId, false);
                    updateStockBadge(stockInfo, totalStock, unit);
                } else if (action === 'pick-batch') {
                    const chosenBatch = btn.dataset.batch || '';
                    const chosenStock = parseFloat(btn.dataset.stock) || 0;
                    if (chosenBatch && hiddenBatchInput) {
                        hiddenBatchInput.value = chosenBatch;
                        hiddenBatchInput.dataset.stock = chosenStock;
                        updateStockBadge(stockInfo, chosenStock, unit);
                    } else {
                        resetRowBatchSelection(row);
                        updateStockBadge(stockInfo, totalStock, unit);
                    }
                    renderInlineBatchInfo(row, currentGudangId, false);
                }
            });
        }

        [qtyInput, priceInput, discInput].forEach(inp => {
            if (inp) {
                inp.addEventListener('input', function () {
                    calculateRowSubtotal(row);
                    calculateGrandTotals();
                });
            }
        });

        if (removeBtn) {
            removeBtn.addEventListener('click', function () {
                const totalRows = tableBody.querySelectorAll('.item-row').length;
                if (totalRows <= 1) {
                    alert('Minimal harus ada 1 baris item penjualan.');
                    return;
                }
                row.remove();
                reindexRows();
                calculateGrandTotals();
            });
        }
    }

    function calculateRowSubtotal(row) {
        const qty = parseFloat(row.querySelector('.qty-input')?.value) || 0;
        const price = parseFloat(row.querySelector('.price-input')?.value) || 0;
        const disc = parseFloat(row.querySelector('.disc-input')?.value) || 0;

        const gross = qty * price;
        const discAmount = gross * (disc / 100);
        const subtotal = Math.max(0, gross - discAmount);

        const subtotalDisplay = row.querySelector('.subtotal-display');
        if (subtotalDisplay) {
            subtotalDisplay.dataset.value = subtotal;
            subtotalDisplay.textContent = 'Rp ' + Math.round(subtotal).toLocaleString('id-ID');
        }
    }

    function calculateGrandTotals() {
        let subtotalBruto = 0;
        const rows = tableBody.querySelectorAll('.item-row');

        rows.forEach(r => {
            const disp = r.querySelector('.subtotal-display');
            if (disp) {
                subtotalBruto += parseFloat(disp.dataset.value) || 0;
            }
        });

        const potongan = parseFloat(potonganGlobalInput?.value) || 0;
        const dpp = Math.max(0, subtotalBruto - potongan);

        const isPpn = isPpnCheck && isPpnCheck.checked;
        let ppn = 0;

        if (isPpn) {
            ppn = Math.round(dpp * 0.11);
            if (displayPpnStatus) displayPpnStatus.textContent = 'PPN 11%';
            if (dppRowEl) dppRowEl.style.display = 'flex';
            if (ppnRowEl) ppnRowEl.style.display = 'flex';
            if (displayDppEl) displayDppEl.textContent = 'Rp ' + Math.round(dpp).toLocaleString('id-ID');
            if (displayPpnEl) displayPpnEl.textContent = '+ Rp ' + ppn.toLocaleString('id-ID');
        } else {
            if (displayPpnStatus) displayPpnStatus.textContent = 'Non-PPN';
            if (dppRowEl) dppRowEl.style.display = 'none';
            if (ppnRowEl) ppnRowEl.style.display = 'none';
        }

        const grandTotal = Math.round(dpp + ppn);

        if (subtotalBrutoEl) subtotalBrutoEl.textContent = 'Rp ' + Math.round(subtotalBruto).toLocaleString('id-ID');
        if (grandTotalEl) {
            grandTotalEl.dataset.grandTotal = grandTotal;
            grandTotalEl.textContent = 'Rp ' + grandTotal.toLocaleString('id-ID');
        }
    }

    function reindexRows() {
        const rows = tableBody.querySelectorAll('.item-row');
        rows.forEach((r, idx) => {
            const numEl = r.querySelector('.row-num');
            if (numEl) numEl.textContent = idx + 1;
        });
    }

    // Tambah Baris Baru
    if (btnAddItem && itemTemplate && tableBody) {
        btnAddItem.addEventListener('click', function () {
            rowCounter++;
            const totalRows = tableBody.querySelectorAll('.item-row').length;
            const newIndex = totalRows;

            let html = itemTemplate.innerHTML;
            html = html.replace(/__INDEX__/g, newIndex);
            html = html.replace(/__NUM__/g, newIndex + 1);

            const tempWrap = document.createElement('tbody');
            tempWrap.innerHTML = html;
            const newRow = tempWrap.firstElementChild;

            tableBody.appendChild(newRow);
            bindRowEvents(newRow);
            reindexRows();
        });
    }

    // Event delegation tombol "Ambil Semua"
    if (tableBody) {
        tableBody.addEventListener('click', function (e) {
            const btn = e.target.closest('.btn-ambil-semua-bp');
            if (!btn) return;
            const row = btn.closest('.item-row');
            const qtyInput = row ? row.querySelector('.qty-input') : null;
            const stockVal = parseFloat(btn.dataset.stock) || 0;
            if (!qtyInput || stockVal <= 0) return;

            qtyInput.value = stockVal;
            calculateRowSubtotal(row);
            calculateGrandTotals();

            qtyInput.style.transition = 'background-color 0.25s ease';
            qtyInput.style.backgroundColor = '#f0fdf4';
            setTimeout(() => {
                qtyInput.style.backgroundColor = '';
            }, 350);
        });
    }

    // Inisialisasi baris pertama yang sudah ada di HTML
    const initialRows = tableBody.querySelectorAll('.item-row');
    initialRows.forEach(row => bindRowEvents(row));

    // Global listeners
    if (potonganGlobalInput) {
        potonganGlobalInput.addEventListener('input', calculateGrandTotals);
    }
    if (isPpnCheck) {
        isPpnCheck.addEventListener('change', calculateGrandTotals);
    }

    // Tab Metode Pembayaran
    function setActiveTab(activeBtn, methodValue) {
        [tabTunai, tabTransfer, tabQris].forEach(b => {
            if (b) b.classList.remove('active');
        });
        if (activeBtn) activeBtn.classList.add('active');
        if (metodeBayarHidden) metodeBayarHidden.value = methodValue;
    }

    if (tabTunai) {
        tabTunai.addEventListener('click', function () {
            setActiveTab(this, 'TUNAI');
        });
    }
    if (tabTransfer) {
        tabTransfer.addEventListener('click', function () {
            setActiveTab(this, 'TRANSFER');
        });
    }
    if (tabQris) {
        tabQris.addEventListener('click', function () {
            setActiveTab(this, 'QRIS');
        });
    }

    // Validasi Form Standar PO Pembelian (novalidate + inline error + ERP Toast)
    const bpForm = document.getElementById('bpForm');
    const submitBtnBp = document.getElementById('btnSubmitBp');

    function clearBpFieldError(el) {
        if (!el) return;
        el.classList.remove('po-input-error');
        const next = el.nextElementSibling;
        if (next && next.classList.contains('po-field-error-msg')) {
            next.remove();
        }
    }

    function applyBpFieldError(el, msg) {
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
            clearBpFieldError(el);
            el.removeEventListener('input', clearHandler);
            el.removeEventListener('change', clearHandler);
        };
        el.addEventListener('input', clearHandler);
        el.addEventListener('change', clearHandler);
    }

    let bpSubmitConfirmed = false;
    if (bpForm) {
        bpForm.addEventListener('submit', function (e) {
            if (bpSubmitConfirmed) return;

            document.querySelectorAll('.po-input-error').forEach(el => el.classList.remove('po-input-error'));
            document.querySelectorAll('.po-field-error-msg').forEach(el => el.remove());

            const errors = [];
            let firstErrorEl = null;
            const markErr = (el, msg) => {
                if (el) {
                    applyBpFieldError(el, msg);
                    if (!firstErrorEl) firstErrorEl = el;
                }
                errors.push(msg);
            };

            const tglInp = document.getElementById('tgl_transaksi');
            if (tglInp && !tglInp.value) markErr(tglInp, 'Tanggal transaksi wajib diisi.');

            const gdgSel = document.getElementById('gudang_id');
            if (gdgSel && !gdgSel.value) markErr(gdgSel, 'Gudang asal barang wajib dipilih.');

            const rows = tableBody ? tableBody.querySelectorAll('.item-row') : [];
            if (rows.length === 0) {
                errors.push('Minimal harus ada 1 baris bahan penolong / bumbu.');
            } else {
                rows.forEach((row, idx) => {
                    const rowNum = idx + 1;
                    const select = row.querySelector('.product-select');
                    const qtyInp = row.querySelector('.qty-input');
                    const priceInp = row.querySelector('.price-input');
                    const qty = parseFloat(qtyInp?.value);
                    const price = parseFloat(priceInp?.value);

                    if (select && !select.value) {
                        markErr(select, `Baris #${rowNum}: Bahan penolong / bumbu wajib dipilih.`);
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
                    title: 'Konfirmasi Penjualan Bahan Penolong',
                    subtitle: 'Transaksi akan langsung memotong stok gudang bahan/kemasan sesuai batch dan menerbitkan Nota Kontan lunas.',
                    confirmLabel: 'Ya, Proses Penjualan',
                    summaryRows: [
                        { label: 'Pembeli', value: pembeliTxt },
                        { label: 'Jumlah Item', value: `${rows.length} baris bahan/bumbu` },
                        { label: 'Metode Pembayaran', value: metodeTxt },
                        { label: 'Total Tagihan Akhir', value: grandTotalTxt, highlight: true },
                    ],
                    onConfirm: function () {
                        bpSubmitConfirmed = true;
                        if (submitBtnBp) submitBtnBp.disabled = true;
                        bpForm.submit();
                    }
                });
                return;
            }

            if (submitBtnBp) {
                submitBtnBp.disabled = true;
            }
        });
    }

    // Hitung awal saat load
    calculateGrandTotals();
});
