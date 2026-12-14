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

            // Update badge stok & daftar batch pada baris aktif
            const row = sel.closest('.item-row');
            if (row) {
                populateBatchOptions(row, selectedGudangId);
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
        if (stock > 0) {
            stockInfoEl.innerHTML = `<div style="display: inline-flex; flex-direction: column; align-items: center; gap: 4px;">
                <span style="display: inline-block; background: #dcfce7; color: #15803d; border: 1px solid #86efac; padding: 2px 8px; border-radius: 9999px; font-weight: 700; font-size: 0.72rem; white-space: nowrap;">
                    Tersedia ${stock.toLocaleString('id-ID')} ${unit}
                </span>
                <button type="button" class="btn-ambil-semua-bp" data-stock="${stock}" title="Isi Qty dengan seluruh stok tersedia">
                    Ambil Semua
                </button>
            </div>`;
        } else {
            stockInfoEl.innerHTML = `<span style="display: inline-block; background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; padding: 2px 8px; border-radius: 9999px; font-weight: 700; font-size: 0.72rem; white-space: nowrap;">
                Stok Kosong
            </span>`;
        }
    }

    function populateBatchOptions(row, selectedGudangId) {
        const prodSelect = row.querySelector('.product-select');
        const batchSelect = row.querySelector('.batch-select');
        if (!prodSelect || !batchSelect) return;

        const opt = prodSelect.options[prodSelect.selectedIndex];
        batchSelect.innerHTML = '<option value="">Otomatis (FIFO)</option>';

        if (!opt || !opt.value) return;

        let batchesMap = {};
        try {
            batchesMap = JSON.parse(opt.dataset.batches || '{}');
        } catch (e) {
            batchesMap = {};
        }

        const gudangId = selectedGudangId || (gudangSelect ? gudangSelect.value : '');
        const list = batchesMap[gudangId] || [];
        const unit = opt.dataset.unit || '';

        list.forEach(b => {
            const o = document.createElement('option');
            o.value = b.batch_no;
            o.dataset.stock = b.sisa_qty;
            const qtyStr = parseFloat(b.sisa_qty).toLocaleString('id-ID');
            const expStr = b.expired_tgl ? ` · Exp ${b.expired_tgl}` : '';
            o.textContent = `${b.batch_no} (${qtyStr} ${unit}${expStr})`;
            batchSelect.appendChild(o);
        });
    }

    // Event Handler untuk Row
    function bindRowEvents(row) {
        const prodSelect = row.querySelector('.product-select');
        const batchSelect = row.querySelector('.batch-select');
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
                populateBatchOptions(row, currentGudangId);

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

        if (batchSelect) {
            batchSelect.addEventListener('change', function () {
                const prodOpt = prodSelect ? prodSelect.options[prodSelect.selectedIndex] : null;
                if (!prodOpt || !prodOpt.value) return;
                const unit = prodOpt.dataset.unit || '-';
                const batchOpt = this.options[this.selectedIndex];

                if (batchOpt && batchOpt.value) {
                    const bStock = parseFloat(batchOpt.dataset.stock) || 0;
                    updateStockBadge(stockInfo, bStock, unit);
                } else {
                    const totalStock = parseFloat(prodOpt.dataset.stock) || 0;
                    updateStockBadge(stockInfo, totalStock, unit);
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

                    if (select && !select.value) markErr(select, `Baris #${rowNum}: Bahan penolong / bumbu wajib dipilih.`);
                    if (qtyInp && (!qtyInp.value || isNaN(qty) || qty <= 0)) markErr(qtyInp, `Baris #${rowNum}: Qty harus lebih dari 0.`);
                    if (priceInp && (priceInp.value === '' || isNaN(price) || price < 0)) markErr(priceInp, `Baris #${rowNum}: Harga satuan wajib diisi.`);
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
