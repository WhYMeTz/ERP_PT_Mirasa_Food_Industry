/**
 * ══════════════════════════════════════════════════════════════════════════
 * PO PENJUALAN (SALES ORDER) - FORM SCRIPT (12 KOLOM EXCEL GRID)
 * ERP PT Mirasa Food Industry
 * ══════════════════════════════════════════════════════════════════════════
 */

let rowCounter = 0;

function formatRupiah(amount) {
    return 'Rp ' + Number(amount || 0).toLocaleString('id-ID', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    });
}

function formatNumber(num) {
    const val = Number(num || 0);
    return Number.isInteger(val)
        ? val.toLocaleString('id-ID')
        : val.toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 3 });
}

// Fetch and update Nomor Faktur real-time via AJAX
function fetchFakturNo() {
    const fakturInput = document.getElementById('faktur_no');
    if (!fakturInput) return;

    const custSelect = document.getElementById('customerSelect');
    const selected = custSelect ? custSelect.options[custSelect.selectedIndex] : null;
    const custId = selected ? selected.value : '';
    const klasifikasi = selected ? (selected.getAttribute('data-klasifikasi') || '') : '';
    const wilayah = selected ? (selected.getAttribute('data-wilayah') || '') : '';
    const dateVal = document.getElementById('so_tgl')?.value || '';
    const ppnHeader = document.getElementById('ppnTipeHeader')?.value || '';

    const badgeFormat = document.getElementById('badgeFakturFormat');
    const helpFaktur = document.getElementById('helpFakturFormat');

    // Jika status PPN belum dipilih, jangan generate nomor faktur ber-PPN / non-PPN dulu
    if (!ppnHeader) {
        fakturInput.value = '';
        fakturInput.placeholder = 'Pilih status PPN terlebih dahulu...';
        if (badgeFormat) {
            badgeFormat.textContent = 'Pilih PPN Dulu';
            badgeFormat.style.background = '#fef3c7';
            badgeFormat.style.color = '#b45309';
        }
        if (helpFaktur) {
            helpFaktur.textContent = 'Nomor faktur akan otomatis digenerate setelah status PPN dipilih';
        }
        return;
    }

    const isPpn = (ppnHeader === 'PPN_11');

    const url = window.soConfig?.generateFakturUrl || '/penjualan/so/ajax/generate-faktur-no';
    const query = new URLSearchParams({
        customer_id: custId,
        is_ppn: isPpn ? '1' : '0',
        date: dateVal,
        klasifikasi: klasifikasi,
        wilayah: wilayah
    });

    fetch(`${url}?${query.toString()}`)
        .then(res => res.json())
        .then(data => {
            if (data.success && data.faktur_no) {
                fakturInput.value = data.faktur_no;

                // Visual feedback: brief highlight
                fakturInput.style.transition = 'background-color 0.3s';
                fakturInput.style.backgroundColor = '#dcfce7';
                setTimeout(() => {
                    fakturInput.style.backgroundColor = '#f0fdf4';
                }, 400);

                // Update badge format & keterangan standar
                const badgeFormat = document.getElementById('badgeFakturFormat');
                const helpFaktur = document.getElementById('helpFakturFormat');
                if (badgeFormat) {
                    const fNo = data.faktur_no;
                    if (fNo.includes('MFI-CKL')) {
                        badgeFormat.textContent = 'MFI-CKL (Cikokol)';
                        badgeFormat.style.background = '#e0f2fe';
                        badgeFormat.style.color = '#0284c7';
                        if (helpFaktur) helpFaktur.textContent = 'Standar: Berurut/MFI-CKL/Bulan/Tahun (Cikokol - Tangerang)';
                    } else if (fNo.includes('/MFI/')) {
                        badgeFormat.textContent = 'MFI (Semarang)';
                        badgeFormat.style.background = '#e0f2fe';
                        badgeFormat.style.color = '#0284c7';
                        if (helpFaktur) helpFaktur.textContent = 'Standar: Berurut/MFI/Bulan/Tahun (Semarang)';
                    } else if (fNo.includes('PM.A')) {
                        badgeFormat.textContent = 'PM.A (Ber-PPN)';
                        badgeFormat.style.background = '#dcfce7';
                        badgeFormat.style.color = '#15803d';
                        if (helpFaktur) helpFaktur.textContent = 'Standar: Berurut/PM.BerPPN/Bulan Tahun';
                    } else if (fNo.includes('PM.B')) {
                        badgeFormat.textContent = 'PM.B (Non-PPN)';
                        badgeFormat.style.background = '#fef3c7';
                        badgeFormat.style.color = '#b45309';
                        if (helpFaktur) helpFaktur.textContent = 'Standar: Berurut/PM.Non PPN/Bulan Tahun';
                    } else if (fNo.startsWith('MFI') && !fNo.includes('/')) {
                        badgeFormat.textContent = 'MFI (Modern Trade)';
                        badgeFormat.style.background = '#f3e8ff';
                        badgeFormat.style.color = '#7e22ce';
                        if (helpFaktur) helpFaktur.textContent = 'Standar: MFI(TahunBulanBerurut)';
                    } else {
                        badgeFormat.textContent = 'Auto Standard';
                        badgeFormat.style.background = '#f1f5f9';
                        badgeFormat.style.color = '#475569';
                        if (helpFaktur) helpFaktur.textContent = 'Format otomatis sesuai standar kategori & PPN';
                    }
                }
            }
        })
        .catch(err => console.error('Error fetching real-time faktur no:', err));
}

// Customer Selection Listener -> Mengisi Kode, Alamat, Kontak, TOP, PPN, dan Klasifikasi
function initCustomerListener() {
    const custSelect = document.getElementById('customerSelect');
    if (!custSelect) return;

    custSelect.addEventListener('change', function() {
        const selected = this.options[this.selectedIndex];
        const code = selected ? (selected.getAttribute('data-code') || '') : '';
        const address = selected ? (selected.getAttribute('data-address') || '-') : '-';
        const contact = selected ? (selected.getAttribute('data-contact') || '-') : '-';
        const klasifikasi = selected ? (selected.getAttribute('data-klasifikasi') || '') : '';
        const wilayah = selected ? (selected.getAttribute('data-wilayah') || '') : '';
        const kodePelanggan = selected ? (selected.getAttribute('data-kode-pelanggan') || '') : '';
        const topTxt = selected ? (selected.getAttribute('data-top') || '') : '';
        const defaultPpn = selected ? (selected.getAttribute('data-default-ppn') || '') : '';

        // Update Kode Customer
        const inCd = document.getElementById('customerCdInput');
        if (inCd) inCd.value = code;

        // Update TOP (Terms of Payment)
        const inTop = document.getElementById('top_txt');
        if (inTop) {
            setTopFieldsFromText(topTxt, 'top_val', 'top_unit', 'top_txt');
        }

        // Update Status PPN Header jika ada default dari master customer
        const selPpnHeader = document.getElementById('ppnTipeHeader');
        if (selPpnHeader) {
            if (defaultPpn === 'PPN_11' || defaultPpn === 'NON_PPN') {
                const targetPpn = defaultPpn;
                if (selPpnHeader.value !== targetPpn) {
                    selPpnHeader.value = targetPpn;
                    syncAllRowsPpn(targetPpn);
                }
            } else if (!this.value) {
                selPpnHeader.value = '';
                syncAllRowsPpn('');
            }
        }

        // Update Dynamic PO / Nota label
        const lblPo = document.getElementById('lblCustomerPoNo');
        const inPo = document.getElementById('customer_po_no');
        const helpPo = document.getElementById('helpCustomerPoNo');

        if (klasifikasi === 'IFM') {
            if (lblPo) lblPo.textContent = 'No. PO Customer (Indofood)';
            if (inPo) inPo.placeholder = 'Contoh: 4506702351...';
            if (helpPo) helpPo.textContent = 'Nomor Purchase Order resmi dari PT Indofood Fortuna Makmur (Contoh: 4506702351)';
        } else if (klasifikasi === 'MANUAL') {
            if (lblPo) lblPo.textContent = 'No. Nota / Sales Lapangan';
            if (inPo) inPo.placeholder = 'Contoh: J.02.03 / M.01.20 / P.04.15...';
            if (helpPo) helpPo.textContent = 'Nomor referensi nota penjualan atau kode sales lapangan (Contoh: J.02.03, M.01.20, P.04.15)';
        } else if (['IDM', 'MIDI_ALFA', 'IDM_ALFA'].includes(klasifikasi)) {
            if (lblPo) lblPo.textContent = 'No. PO Modern Trade';
            if (inPo) inPo.placeholder = 'Contoh: OZ01POE26000866 / 5H5Q44496...';
            if (helpPo) helpPo.textContent = 'Nomor PO pesanan resmi (Contoh: OZ01POE26000866, 5H5Q44496, SQZ1POE26000869)';
        } else {
            if (lblPo) lblPo.textContent = 'No. Referensi PO / Nota';
            if (inPo) inPo.placeholder = 'Contoh: PO-CUST/09...';
            if (helpPo) helpPo.textContent = 'Untuk IFM: No PO | Untuk Manual: No Nota/Sales | Untuk Modern Trade: PO Mart';
        }

        // Update Klasifikasi Badge
        const badgeKlas = document.getElementById('badgeKlasifikasi');
        const txtWilayah = document.getElementById('textWilayah');
        if (badgeKlas) {
            if (klasifikasi === 'IFM') {
                badgeKlas.textContent = 'Indofood Fortuna (IFM)';
                badgeKlas.style.background = '#e0f2fe';
                badgeKlas.style.color = '#0284c7';
            } else if (klasifikasi === 'MANUAL') {
                badgeKlas.textContent = 'Manual (Sales/Toko)';
                badgeKlas.style.background = '#dcfce7';
                badgeKlas.style.color = '#15803d';
            } else if (klasifikasi === 'IDM') {
                badgeKlas.textContent = 'Modern Trade (IDM)';
                badgeKlas.style.background = '#eff6ff';
                badgeKlas.style.color = '#1d4ed8';
            } else if (klasifikasi === 'MIDI_ALFA' || klasifikasi === 'IDM_ALFA') {
                badgeKlas.textContent = 'Modern Trade (Midi/Alfa)';
                badgeKlas.style.background = '#fef2f2';
                badgeKlas.style.color = '#b91c1c';
            } else {
                badgeKlas.textContent = this.value ? 'Customer Umum' : 'Belum Memilih Customer';
                badgeKlas.style.background = '#f1f5f9';
                badgeKlas.style.color = '#475569';
            }
        }
        if (txtWilayah) {
            txtWilayah.textContent = wilayah ? `• Wilayah: ${wilayah}` : (this.value ? '• Wilayah: -' : '-');
        }

        // Update Customer Info Box
        const infoBox = document.getElementById('customerInfoBox');
        if (this.value && infoBox) {
            const elAddr = document.getElementById('custAddressText');
            const elContact = document.getElementById('custContactText');
            const elRef = document.getElementById('custRefText');
            if (elAddr) elAddr.textContent = address;
            if (elContact) elContact.textContent = contact;
            if (elRef) elRef.textContent = `${kodePelanggan || '-'} (${wilayah || '-'})`;
            infoBox.style.display = 'block';
        } else if (infoBox) {
            infoBox.style.display = 'none';
        }

        // Sync product options according to customer classification
        syncProductOptionsForCustomer(klasifikasi);

        // Hanya isi harga default Master Barang pada baris yang harganya masih 0 saat ganti customer (tidak menimpa harga manual)
        const MASTER_BARANG = window.soConfig?.barangs || [];
        document.querySelectorAll('#itemsBody tr').forEach(r => {
            const selBarang = r.querySelector('.item-barang-select');
            const inHarga = r.querySelector('.item-harga');
            if (!selBarang || !inHarga) return;
            const opt = selBarang.selectedOptions?.[0];
            if (!opt || !opt.value) return;

            const b = MASTER_BARANG.find(item => item.barang_id == opt.value);
            if (b) {
                const defaultPrice = resolveProductTierPrice(b, selected);
                opt.setAttribute('data-harga', defaultPrice);
                if (!parseFloat(inHarga.value)) {
                    inHarga.value = defaultPrice;
                }
                calculateRow(r);
                updatePriceMarginIndicator(r);
            }
        });
        calculateGrandTotal();

        // Fetch Nomor Faktur yang sesuai
        if (this.value) {
            fetchFakturNo();
            fetchCustomerTopStatus(this.value);
        } else {
            fetchCustomerTopStatus(null);
        }
    });

    if (custSelect.value) {
        custSelect.dispatchEvent(new Event('change'));
    }
}

// ══════════════════════════════════════════════════════════════════════════
// CUSTOMER TOP & CREDIT WARNING ENGINE (AJAX REAL-TIME)
// ══════════════════════════════════════════════════════════════════════════
let currentTopCheckData = null;

function fetchCustomerTopStatus(customerId) {
    const card = document.getElementById('customerTopWarningCard');
    if (!card) return;

    if (!customerId) {
        card.style.display = 'none';
        card.innerHTML = '';
        currentTopCheckData = null;
        return;
    }

    const baseUrl = window.soConfig?.topCheckUrl || '/penjualan/so/ajax/customer-top-check';
    const url = `${baseUrl}?customer_id=${customerId}`;

    // Loading State Ramping
    card.className = 'so-top-warning-card top-info';
    card.style.display = 'block';
    card.innerHTML = `
        <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.8125rem;">
            <svg style="animation: spin 1s linear infinite;" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            <span>Memeriksa status piutang &amp; batas TOP pelanggan...</span>
        </div>
    `;

    fetch(url, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(json => {
        if (!json.success || !json.data) {
            throw new Error(json.message || 'Gagal memuat status TOP');
        }

        const data = json.data;
        currentTopCheckData = data;
        renderTopWarningCard(card, data);
    })
    .catch(err => {
        console.error('Error fetching TOP status:', err);
        card.style.display = 'none';
        currentTopCheckData = null;
    });
}

function renderTopWarningCard(card, data) {
    const badgeClass = data.badge_class || 'safe';
    const badgeLabel = data.badge_label || 'Status TOP';
    const title = data.title || 'Status Pembayaran';
    const message = data.message || '';
    const invoices = data.invoices || [];
    const needsOverride = !!data.needs_override;

    card.className = `so-top-warning-card top-${badgeClass}`;
    card.style.display = 'block';

    let iconSvg = '';
    if (badgeClass === 'danger') {
        iconSvg = `<svg width="18" height="18" fill="none" stroke="#dc2626" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>`;
    } else if (badgeClass === 'warning') {
        iconSvg = `<svg width="18" height="18" fill="none" stroke="#d97706" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`;
    } else {
        iconSvg = `<svg width="18" height="18" fill="none" stroke="#059669" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>`;
    }

    let badDebtTableHtml = '';
    if (data.has_bad_debt && data.bad_debt_invoices && data.bad_debt_invoices.length > 0) {
        const bdRowsHtml = data.bad_debt_invoices.map(bd => `
            <tr style="background: #fff5f5;">
                <td style="font-family: monospace; font-weight: 700; color: #b91c1c;">${bd.faktur_no}</td>
                <td>${bd.faktur_tgl}</td>
                <td>${bd.tgl_macet}</td>
                <td style="text-align: right; font-weight: 700; color: #b91c1c;">${bd.sisa_formatted}</td>
                <td style="color: #7f1d1d; font-size: 0.775rem;">${bd.alasan}</td>
            </tr>
        `).join('');

        badDebtTableHtml = `
            <div style="margin-top: 0.65rem; background: #fff; border: 1px solid #fecaca; border-radius: 6px; padding: 0.5rem; overflow-x: auto;">
                <div style="font-weight: 700; font-size: 0.775rem; color: #991b1b; margin-bottom: 0.35rem; display: flex; align-items: center; gap: 4px;">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>Rekam Jejak Faktur Tak Tertagih:</span>
                </div>
                <table class="top-invoices-mini-table">
                    <thead>
                        <tr style="background: #fee2e2;">
                            <th>No. Faktur</th>
                            <th>Tgl Faktur</th>
                            <th>Tgl Ditandai</th>
                            <th style="text-align: right;">Nominal Tak Tertagih</th>
                            <th>Alasan Rekam Jejak</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${bdRowsHtml}
                    </tbody>
                </table>
            </div>
        `;
    }

    let invoicesTableHtml = '';
    if (invoices.length > 0) {
        const rowsHtml = invoices.map(inv => {
            const styleColor = inv.status === 'OVERDUE' ? 'color: #dc2626; font-weight: 700;' : (inv.status === 'DUE_SOON' ? 'color: #b45309; font-weight: 600;' : 'color: #475569;');
            return `
                <tr>
                    <td style="font-family: monospace; font-weight: 700;">${inv.doc_no}</td>
                    <td>${inv.doc_tgl}</td>
                    <td>${inv.tgl_jatuh_tempo}</td>
                    <td style="text-align: right; font-weight: 700;">${inv.sisa_formatted}</td>
                    <td style="${styleColor}">${inv.status_label}</td>
                </tr>
            `;
        }).join('');

        invoicesTableHtml = `
            <div style="margin-top: 0.5rem; overflow-x: auto;">
                <table class="top-invoices-mini-table">
                    <thead>
                        <tr>
                            <th>No. Faktur / Dokumen</th>
                            <th>Tgl Dokumen</th>
                            <th>Jatuh Tempo</th>
                            <th style="text-align: right;">Sisa Piutang</th>
                            <th>Status Tempo</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${rowsHtml}
                    </tbody>
                </table>
            </div>
        `;
    }

    let overrideHtml = '';
    if (needsOverride) {
        const overrideText = data.has_bad_debt
            ? 'Saya memahami risiko riwayat piutang tak tertagih pelanggan ini dan tetap mengajukan PO untuk ditinjau Atasan.'
            : 'Saya telah memeriksa tunggakan piutang di atas dan tetap mengajukan PO ini untuk ditinjau Atasan.';

        overrideHtml = `
            <div class="top-override-box" style="${data.has_bad_debt ? 'background: #fff1f2; border-color: #fecdd3;' : ''}">
                <label class="top-override-label">
                    <input type="checkbox" id="chkTopOverride" name="top_override_approved" value="1" style="width: 16px; height: 16px; cursor: pointer;">
                    <span style="${data.has_bad_debt ? 'color: #9f1239; font-weight: 600;' : ''}">${overrideText}</span>
                </label>
            </div>
        `;
    }

    card.innerHTML = `
        <div class="top-warning-header">
            <div class="top-warning-title-wrap">
                ${iconSvg}
                <span>${title}</span>
            </div>
            <span class="top-warning-badge">${badgeLabel}</span>
        </div>
        <div class="top-warning-desc">
            ${message}
        </div>
        ${badDebtTableHtml}
        ${invoicesTableHtml}
        ${overrideHtml}
    `;
}

// Sync all row items PPN setting with header
function syncAllRowsPpn(ppnValue) {
    const targetValue = (ppnValue === 'PPN_11') ? 'PPN_11' : 'NON_PPN';
    const rowPpnSelects = document.querySelectorAll('#itemsBody .item-ppn');
    rowPpnSelects.forEach(sel => {
        sel.value = targetValue;
        const tr = sel.closest('tr');
        if (tr) calculateRow(tr);
    });
    calculateGrandTotal();
}

function syncGlobalPajakFromPpnTipe(ppnValue) {
    const selGlobalPajak = document.getElementById('global_pajak_id');
    if (!selGlobalPajak) return;
    if (ppnValue === 'PPN_11') {
        const curOpt = selGlobalPajak.options[selGlobalPajak.selectedIndex];
        const curTarif = curOpt ? (parseFloat(curOpt.dataset.tarif) || 0) : 0;
        if (!selGlobalPajak.value || curTarif <= 0) {
            const matchOpt = Array.from(selGlobalPajak.options).find(o => o.value && parseFloat(o.dataset.tarif) === 11)
                || Array.from(selGlobalPajak.options).find(o => o.value && (parseFloat(o.dataset.tarif) || 0) > 0);
            if (matchOpt) selGlobalPajak.value = matchOpt.value;
        }
    } else {
        selGlobalPajak.value = '';
    }
    syncSoHeaderTaxLabel();
}

function syncSoHeaderTaxLabel() {
    const lbl = document.getElementById('lblHeaderTaxInclusive');
    if (!lbl) return;
    const selGlobalPajak = document.getElementById('global_pajak_id');
    if (!selGlobalPajak || selGlobalPajak.selectedIndex < 0) {
        lbl.textContent = 'Harga Termasuk Pajak';
        return;
    }
    const opt = selGlobalPajak.options[selGlobalPajak.selectedIndex];
    const tarif = opt && opt.value ? (parseFloat(opt.dataset.tarif) || 0) : 0;
    lbl.textContent = tarif > 0 ? 'Harga Termasuk PPN' : 'Harga Termasuk Pajak';
}

window.onSoHeaderPajakChange = function(el) {
    if (el && el.id === 'global_pajak_id') {
        const opt = el.options[el.selectedIndex];
        const tarif = opt && opt.value ? (parseFloat(opt.dataset.tarif) || 0) : 0;
        const targetPpn = tarif > 0 ? 'PPN_11' : 'NON_PPN';
        const selPpnHeader = document.getElementById('ppnTipeHeader');
        if (selPpnHeader && selPpnHeader.value !== targetPpn) {
            selPpnHeader.value = targetPpn;
            syncAllRowsPpn(targetPpn);
            fetchFakturNo();
        }
    }
    syncSoHeaderTaxLabel();
    document.querySelectorAll('#itemsBody tr').forEach(tr => calculateRow(tr));
    calculateGrandTotal();
    scheduleSoDraftSave();
};

window.onSoHeaderTaxInclusiveToggle = function(checkbox) {
    const isInc = checkbox ? checkbox.checked : false;
    const badge = document.getElementById('badgeTaxMode');
    if (badge) {
        badge.textContent = isInc ? 'Gross' : 'Net';
        badge.style.background = isInc ? '#dcfce7' : '#e2e8f0';
        badge.style.color = isInc ? '#15803d' : '#475569';
    }
    document.querySelectorAll('#itemsBody tr').forEach(tr => calculateRow(tr));
    calculateGrandTotal();
    scheduleSoDraftSave();
};

// Header PPN Selector Listener -> Sinkronisasi ke baris, global_pajak_id, dan nomor faktur real-time
function initPpnHeaderListener() {
    const selPpnHeader = document.getElementById('ppnTipeHeader');
    if (!selPpnHeader) return;

    selPpnHeader.addEventListener('change', function() {
        const val = this.value;
        syncGlobalPajakFromPpnTipe(val);
        syncAllRowsPpn(val);
        fetchFakturNo();
    });
}

// Tanggal Listener -> Perbarui SO No dan Faktur No
function initDateListener() {
    const tglInput = document.getElementById('so_tgl');
    if (!tglInput) return;

    tglInput.addEventListener('change', function() {
        const dateVal = this.value;
        if (!dateVal) return;

        // Update SO No
        const soUrl = window.soConfig?.generateSoCodeUrl || '/ajax/generate-code';
        fetch(`${soUrl}?type=so&date=${dateVal}`)
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success' && data.code) {
                    const soNoInput = document.getElementById('so_no');
                    if (soNoInput) soNoInput.value = data.code;
                }
            })
            .catch(err => console.error('Error generating SO code:', err));

        // Update Faktur No
        fetchFakturNo();
    });
}

// Sync all row items product options according to customer classification
function syncProductOptionsForCustomer(klasifikasi) {
    const isIfm = (klasifikasi || '').toUpperCase() === 'IFM';
    document.querySelectorAll('#itemsBody .item-barang-select').forEach(sel => {
        Array.from(sel.options).forEach(opt => {
            if (!opt.value) return;
            const code = (opt.dataset.code || '').toUpperCase();
            const text = (opt.textContent || '').toUpperCase();
            const isIfmProduct = code.includes('FCC') || code.includes('IFL') || text.includes('IFL') || text.includes('INDOFOOD');
            if (!isIfm && isIfmProduct) {
                opt.disabled = true;
                if (!opt.textContent.includes('[Khusus Mitra IFM]')) {
                    opt.textContent = opt.textContent.replace(' (Stok:', ' [Khusus Mitra IFM] (Stok:');
                }
            } else {
                opt.disabled = false;
                opt.textContent = opt.textContent.replace(' [Khusus Mitra IFM]', '');
            }
        });
    });
}

// Resolusi Harga Jual Default dari Master Data Barang (Harga Jual Standar -> fallback Harga Beli Standar)
function resolveProductTierPrice(b) {
    if (!b) return 0;
    return parseFloat(b.harga_jual || b.harga_beli_standar || 0);
}

// Soft Guardrail: Peringatan Visual Danger jika Harga Jual di Bawah Standar HPP (tanpa membocorkan nominal HPP, tidak memblokir simpan)
function updatePriceMarginIndicator(tr) {
    if (tr) {
        const selBarang = tr.querySelector('.item-barang-select');
        const inHarga = tr.querySelector('.item-harga');
        const warnEl = tr.querySelector('.item-hpp-warning');
        if (selBarang && inHarga) {
            const opt = selBarang.options[selBarang.selectedIndex];
            const hasProduct = !!(opt && opt.value);
            const hpp = hasProduct ? parseFloat(opt.getAttribute('data-hpp') || 0) : 0;
            const harga = parseFloat(inHarga.value);
            const isBelowHpp = hasProduct && hpp > 0 && !isNaN(harga) && harga < hpp;

            inHarga.classList.toggle('is-below-hpp', isBelowHpp);
            if (warnEl) {
                warnEl.style.display = isBelowHpp ? 'flex' : 'none';
            }
            tr.dataset.belowHpp = isBelowHpp ? '1' : '0';
        }
    }
    refreshSoBelowHppSummary();
}

function refreshSoBelowHppSummary() {
    const banner = document.getElementById('soBelowHppBanner');
    if (!banner) return;

    const belowRows = Array.from(document.querySelectorAll('#itemsBody tr')).filter(
        r => r.dataset.belowHpp === '1'
    );
    const count = belowRows.length;

    if (count > 0) {
        const countEl = banner.querySelector('.hpp-alert-count');
        if (countEl) countEl.textContent = String(count);
        banner.style.display = 'flex';
    } else {
        banner.style.display = 'none';
    }
}

// Tambah Baris Baru pada Tabel Inputan
function addRow(data = {}) {
    rowCounter++;
    const idx = rowCounter;
    const tbody = document.getElementById('itemsBody');
    if (!tbody) return;

    const MASTER_BARANG = window.soConfig?.barangs || [];
    const stockMap = window.soConfig?.stockMap || {};

    const selCust = document.getElementById('customerSelect');
    const optCust = selCust?.selectedOptions?.[0];
    const klasifikasi = (optCust?.dataset?.klasifikasi || '').toUpperCase();
    const isIfm = klasifikasi === 'IFM';

    const tr = document.createElement('tr');
    tr.id = `row_${idx}`;

    // Pisahkan pilihan barang berdasarkan Kategori (FG vs WIP) untuk dikelompokkan dengan <optgroup>
    const fgItems = [];
    const wipItems = [];
    const otherItems = [];

    MASTER_BARANG.forEach(b => {
        const rawCd = (b.jenis_barang ? b.jenis_barang.jenis_barang_cd : (b.jenis_barang_cd || '')).toUpperCase();
        const code = (b.barang_cd || '').toUpperCase();
        if (rawCd === 'WIP' || code.startsWith('WIP') || rawCd.includes('SETENGAH')) {
            wipItems.push(b);
        } else if (rawCd === 'FG' || code.startsWith('FG') || rawCd.includes('JADI')) {
            fgItems.push(b);
        } else {
            fgItems.push(b);
        }
    });

    const renderOption = (b) => {
        const id = b.barang_id;
        const stok = parseFloat(stockMap[id] || 0);
        const isSelected = (data.barang_id == id) ? 'selected' : '';
        const rawCd = (b.jenis_barang ? b.jenis_barang.jenis_barang_cd : (b.jenis_barang_cd || 'FG')).toUpperCase();
        const jenisNm = b.jenis_barang ? b.jenis_barang.jenis_barang_nm : rawCd;
        const satuanNm = b.satuan_dasar ? b.satuan_dasar.satuan_nm : 'Karton';
        const hargaJual = resolveProductTierPrice(b, optCust);
        const latestHpp = parseFloat(b.latest_hpp || b.harga_beli_standar || 0);

        const cd = (b.barang_cd || '').toUpperCase();
        const nm = (b.barang_nm || '').toUpperCase();
        const isIfmProduct = cd.includes('FCC') || cd.includes('IFL') || nm.includes('IFL') || nm.includes('INDOFOOD');

        let disabledAttr = '';
        let extraLabel = '';
        if (!isIfm && isIfmProduct) {
            disabledAttr = 'disabled';
            extraLabel = ' [Khusus Mitra IFM]';
        }

        return `
            <option value="${id}" 
                    data-code="${b.barang_cd || ''}" 
                    data-jenis-cd="${rawCd}"
                    data-jenis="${jenisNm}" 
                    data-satuan="${satuanNm}"
                    data-harga="${hargaJual}"
                    data-hpp="${latestHpp}"
                    data-stok="${stok}"
                    ${disabledAttr}
                    ${isSelected}>
                ${b.barang_nm}${extraLabel} (Stok: ${stok} ${satuanNm})
            </option>
        `;
    };

    let optionsHtml = '';
    if (fgItems.length > 0) {
        optionsHtml += `<optgroup label="BARANG JADI (FINISHED GOODS / FG)" class="grp-fg">` + fgItems.map(renderOption).join('') + `</optgroup>`;
    }
    if (wipItems.length > 0) {
        optionsHtml += `<optgroup label="BARANG SETENGAH JADI (WIP / WORK IN PROCESS)" class="grp-wip">` + wipItems.map(renderOption).join('') + `</optgroup>`;
    }
    if (otherItems.length > 0) {
        optionsHtml += `<optgroup label="PRODUK LAINNYA" class="grp-other">` + otherItems.map(renderOption).join('') + `</optgroup>`;
    }

    const curSatuan = data.satuan || '';
    const knownUnits = ['Karton', 'Bungkus', 'Bal', 'Pack', 'Kilogram', 'Pieces', 'Dus', 'Sak', 'Ball 5 Kg', 'Karton 6 Kg', 'Karton 7 Kg'];
    const customUnitOpt = (curSatuan && !knownUnits.some(u => u.toLowerCase() === curSatuan.toLowerCase()))
        ? `<option value="${curSatuan}" selected>${curSatuan}</option>`
        : '';

    const kirimQty = parseFloat(data.kirim_qty || 0);
    const isLockedDelivered = kirimQty > 0;
    const minQtyAttr = isLockedDelivered ? kirimQty : 0.001;

    const rowPpnDefault = data.ppn_tipe || document.getElementById('ppnTipeHeader')?.value || 'NON_PPN';

    tr.innerHTML = `
        <td style="text-align: center; color: #64748b; font-size: 0.8rem;" class="row-num">${tbody.children.length + 1}</td>
        <td>
            <select name="items[${idx}][barang_id]" class="form-control item-barang-select" required ${isLockedDelivered ? 'tabindex="-1"' : ''} style="font-size: 0.8125rem; width: 100%; ${isLockedDelivered ? 'pointer-events: none; background: #f8fafc; color: #0f172a; font-weight: 700;' : ''}">
                <option value="">-- Pilih Nama Barang --</option>
                ${optionsHtml}
            </select>
            <div class="item-meta-bar" style="display: ${isLockedDelivered ? 'flex' : 'none'}; align-items: center; gap: 6px; margin-top: 5px; flex-wrap: wrap;">
                <span class="item-barang-code-badge" style="font-size: 0.72rem; font-weight: 700; color: #334155; background: #f1f5f9; padding: 1px 6px; border-radius: 4px; border: 1px solid #cbd5e1; font-variant-numeric: tabular-nums; display: none;">-</span>
                ${isLockedDelivered ? `<span style="font-size: 0.7rem; font-weight: 700; color: #92400e; background: #fef3c7; border: 1px solid #fde68a; padding: 1px 6px; border-radius: 4px;">Terkirim: ${kirimQty} ${curSatuan || 'Karton'}</span>` : ''}
                <span class="item-stok-badge" style="font-size: 0.72rem; font-weight: 600; padding: 1px 6px; border-radius: 4px; display: none;"></span>
            </div>
            <input type="hidden" class="item-barang-code" value="">
        </td>
        <td>
            <select name="items[${idx}][satuan]" class="form-control item-satuan" style="font-size: 0.775rem; font-weight: 600; text-align: center; background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 6px; padding: 0.35rem 0.35rem; width: 100%; min-width: 95px; color: #1e293b; cursor: pointer;">
                <option value="Karton" ${(curSatuan.toLowerCase() === 'karton' || (!curSatuan && !data.barang_id)) ? 'selected' : ''}>Karton</option>
                <option value="Bungkus" ${(curSatuan.toLowerCase() === 'bungkus') ? 'selected' : ''}>Bungkus</option>
                <option value="Bal" ${(curSatuan.toLowerCase() === 'bal') ? 'selected' : ''}>Bal</option>
                <option value="Pack" ${(curSatuan.toLowerCase() === 'pack') ? 'selected' : ''}>Pack</option>
                <option value="Kilogram" ${(curSatuan.toLowerCase() === 'kilogram' || curSatuan.toLowerCase() === 'kg') ? 'selected' : ''}>Kilogram (Kg)</option>
                <option value="Pieces" ${(curSatuan.toLowerCase() === 'pieces' || curSatuan.toLowerCase() === 'pcs') ? 'selected' : ''}>Pieces (Pcs)</option>
                <option value="Dus" ${(curSatuan.toLowerCase() === 'dus') ? 'selected' : ''}>Dus</option>
                <option value="Sak" ${(curSatuan.toLowerCase() === 'sak') ? 'selected' : ''}>Sak</option>
                <option value="Ball 5 Kg" ${(curSatuan === 'Ball 5 Kg') ? 'selected' : ''}>Ball 5 Kg</option>
                <option value="Karton 6 Kg" ${(curSatuan === 'Karton 6 Kg') ? 'selected' : ''}>Karton 6 Kg</option>
                <option value="Karton 7 Kg" ${(curSatuan === 'Karton 7 Kg') ? 'selected' : ''}>Karton 7 Kg</option>
                ${customUnitOpt}
                <option value="__custom__" style="color: #0284c7; font-weight: 700;">+ Satuan Lainnya...</option>
            </select>
        </td>
        <td>
            <input type="number" step="any" min="${minQtyAttr}" name="items[${idx}][pesan_qty]" value="${data.pesan_qty || 1}" required class="form-control item-qty" style="text-align: right; font-weight: 700;">
            ${isLockedDelivered ? `<div style="font-size: 0.68rem; color: #b45309; font-weight: 700; text-align: right; margin-top: 2px;">Min: ${kirimQty}</div>` : ''}
        </td>
        <td>
            <input type="number" step="any" min="0" name="items[${idx}][harga_satuan]" value="${data.harga_satuan || 0}" required class="form-control item-harga" style="text-align: right; font-variant-numeric: tabular-nums; font-weight: 600;">
            <div class="item-hpp-warning" style="display: none; align-items: center; justify-content: flex-end; gap: 4px; margin-top: 4px; font-size: 0.7rem; font-weight: 700; color: #dc2626; line-height: 1.2;" title="Harga jual berada di bawah standar HPP. Transaksi tetap dapat dilanjutkan dan tercatat pada audit pimpinan.">
                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true" style="flex-shrink: 0;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                </svg>
                <span>Di bawah standar HPP</span>
            </div>
        </td>
        <td>
            <input type="number" step="any" min="0" max="100" name="items[${idx}][diskon_persen]" value="${data.diskon_persen !== undefined ? data.diskon_persen : 0}" class="form-control item-diskon" style="text-align: right;">
        </td>
        <td style="text-align: right; font-variant-numeric: tabular-nums; font-size: 0.85rem; font-weight: 700; color: #0f172a;">
            <span class="item-subtotal-text">Rp 0</span>
            <input type="hidden" name="items[${idx}][potongan_nominal]" value="${data.potongan_nominal || 0}" class="item-potongan">
            <input type="hidden" name="items[${idx}][ppn_tipe]" value="${rowPpnDefault}" class="item-ppn">
        </td>
        <td style="text-align: center;">
            ${isLockedDelivered
                ? `<span title="Item sudah terkirim fisik dan terkunci" style="color: #94a3b8; display: inline-flex; align-items: center; cursor: not-allowed;">
                       <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                   </span>`
                : `<button type="button" class="btn-remove-row" style="width: 24px; height: 24px; border-radius: 9999px; background: #fee2e2; border: 1px solid #fecaca; color: #dc2626; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.85rem; line-height: 1; transition: all 0.15s ease;" title="Hapus Baris">&times;</button>`
            }
        </td>
    `;

    tbody.appendChild(tr);
    checkEmptyState();

    const selBarang = tr.querySelector('.item-barang-select');
    const metaBar = tr.querySelector('.item-meta-bar');
    const inCode = tr.querySelector('.item-barang-code');
    const codeBadge = tr.querySelector('.item-barang-code-badge');
    const stokBadge = tr.querySelector('.item-stok-badge');
    const batchInfoEl = tr.querySelector('.item-batch-info');
    const inSatuan = tr.querySelector('.item-satuan');
    const inQty = tr.querySelector('.item-qty');
    const inHarga = tr.querySelector('.item-harga');
    const inDiskon = tr.querySelector('.item-diskon');
    const inPotongan = tr.querySelector('.item-potongan');
    const inPpn = tr.querySelector('.item-ppn');
    const btnRemove = tr.querySelector('.btn-remove-row');
    const priceSourceEl = tr.querySelector('.item-price-source');

    let isInitialLoad = !!data.barang_id;

    selBarang.addEventListener('change', function() {
        const opt = this.options[this.selectedIndex];
        if (opt && opt.value) {
            const code = opt.getAttribute('data-code') || '';
            const stok = parseFloat(opt.getAttribute('data-stok') || 0);
            const satuan = opt.getAttribute('data-satuan') || 'Karton';

            if (inCode) inCode.value = code;
            if (metaBar) metaBar.style.display = 'flex';
            if (codeBadge) {
                codeBadge.textContent = code || '-';
                codeBadge.style.display = code ? 'inline-block' : 'none';
            }

            // Jika belum ada nilai satuan manual dari data, pilih otomatis sesuai master barang
            if (!isInitialLoad || !data.satuan) {
                let unitFound = false;
                for (let i = 0; i < inSatuan.options.length; i++) {
                    if (inSatuan.options[i].value.toLowerCase() === satuan.toLowerCase()) {
                        inSatuan.selectedIndex = i;
                        unitFound = true;
                        break;
                    }
                }
                if (!unitFound && satuan) {
                    const optNew = document.createElement('option');
                    optNew.value = satuan;
                    optNew.text = satuan;
                    optNew.selected = true;
                    inSatuan.insertBefore(optNew, inSatuan.querySelector('option[value="__custom__"]'));
                }
            }

            const formattedStok = formatNumber(stok);

            if (stokBadge) {
                stokBadge.style.display = 'inline-block';
                if (stok <= 0) {
                    stokBadge.style.background = '#fef2f2';
                    stokBadge.style.color = '#dc2626';
                    stokBadge.style.border = '1px solid #fecaca';
                    stokBadge.innerHTML = `⚠️ Stok 0 ${satuan} (Antre Produksi)`;
                } else {
                    stokBadge.style.background = '#f0fdf4';
                    stokBadge.style.color = '#15803d';
                    stokBadge.style.border = '1px solid #bbf7d0';
                    stokBadge.innerHTML = `✓ Stok ${formattedStok} ${satuan} (Ready)`;
                }
            }

            // Sinkronisasi Harga Satuan dari Katalog Barang
            const hargaBarang = parseFloat(opt.getAttribute('data-harga') || 0);

            if (isInitialLoad && data.harga_satuan !== undefined && Number(data.harga_satuan) > 0) {
                // Form edit / draft
                inHarga.value = data.harga_satuan;
            } else {
                inHarga.value = hargaBarang;
            }

            // Update Margin & Peringatan Jual Rugi (Floor Price)
            updatePriceMarginIndicator(tr);

            // Reset flag inisialisasi setelah interaksi pertama
            isInitialLoad = false;
        } else {
            // Revert ke Default Placeholder
            if (inCode) inCode.value = '-';
            if (metaBar && !isLockedDelivered) metaBar.style.display = 'none';
            if (codeBadge) codeBadge.style.display = 'none';
            if (stokBadge) stokBadge.style.display = 'none';
            if (batchInfoEl) batchInfoEl.style.display = 'none';
            if (priceSourceEl) priceSourceEl.style.display = 'none';
            inSatuan.value = '';
        }
        calculateRow(tr);
        calculateGrandTotal();
    });

    // Deteksi jika user memilih satuan kustom / lainnya
    inSatuan.addEventListener('change', function() {
        if (this.value === '__custom__') {
            const customUnit = prompt('Masukkan nama satuan baru (misal: Bungkus 500g, Dus, Bal, Toples):');
            if (customUnit && customUnit.trim()) {
                const trimmed = customUnit.trim();
                const newOpt = document.createElement('option');
                newOpt.value = trimmed;
                newOpt.text = trimmed;
                newOpt.selected = true;
                this.insertBefore(newOpt, this.querySelector('option[value="__custom__"]'));
            } else {
                this.value = 'Karton';
            }
        }
    });

    if (data.barang_id) {
        selBarang.dispatchEvent(new Event('change'));
    }

    [inHarga, inDiskon, inPotongan].forEach(el => attachCleanNumericInput(el, '0'));
    attachCleanNumericInput(inQty, '1');

    [inQty, inHarga, inDiskon, inPotongan, inPpn].forEach(el => {
        el.addEventListener('input', () => {
            calculateRow(tr);
            calculateGrandTotal();
            if (el === inHarga) updatePriceMarginIndicator(tr);
        });
        el.addEventListener('change', () => {
            calculateRow(tr);
            calculateGrandTotal();
            if (el === inHarga) updatePriceMarginIndicator(tr);
        });
    });

    if (btnRemove) {
        btnRemove.addEventListener('click', function() {
            tr.remove();
            renumberRows();
            calculateGrandTotal();
            refreshSoBelowHppSummary();
        });
    }

    calculateRow(tr);
    updatePriceMarginIndicator(tr);

    // Sync filter kategori yang sedang aktif ke baris baru
    const activeFilterBtn = document.querySelector('.category-segment-btn.active');
    const activeCat = activeFilterBtn?.dataset?.filter || 'ALL';
    if (activeCat !== 'ALL') {
        const grpFg = selBarang.querySelector('optgroup.grp-fg');
        const grpWip = selBarang.querySelector('optgroup.grp-wip');
        const grpOther = selBarang.querySelector('optgroup.grp-other');

        if (grpFg) grpFg.style.display = (activeCat === 'FG') ? '' : 'none';
        if (grpWip) grpWip.style.display = (activeCat === 'WIP') ? '' : 'none';
        if (grpOther) grpOther.style.display = 'none';

        Array.from(selBarang.options).forEach(opt => {
            if (!opt.value) return;
            const jenisCd = (opt.getAttribute('data-jenis-cd') || '').toUpperCase();
            if (activeCat === 'FG') {
                opt.style.display = (jenisCd === 'FG' || jenisCd.includes('JADI') || !jenisCd.includes('WIP')) ? '' : 'none';
            } else if (activeCat === 'WIP') {
                opt.style.display = (jenisCd === 'WIP' || jenisCd.includes('SETENGAH')) ? '' : 'none';
            }
        });
    }
}

/**
 * Render visual badge ringkas kategori barang (FG vs WIP)
 */
function renderJenisBadge(container, cd, nm) {
    if (!container) return;
    const cleanCd = (cd || '').toUpperCase();
    const cleanNm = nm || cleanCd;

    if (cleanCd === 'FG' || cleanNm.toLowerCase().includes('barang jadi') || cleanNm.toLowerCase().includes('finished')) {
        container.innerHTML = `<span class="badge-kategori fg" title="${cleanNm}">FG &bull; Barang Jadi</span>`;
    } else if (cleanCd === 'WIP' || cleanNm.toLowerCase().includes('setengah')) {
        container.innerHTML = `<span class="badge-kategori wip" title="${cleanNm}">WIP &bull; Setengah Jadi</span>`;
    } else if (cleanCd) {
        container.innerHTML = `<span class="badge-kategori other" title="${cleanNm}">${cleanCd}</span>`;
    } else {
        container.innerHTML = `<span class="badge-kategori-empty">-</span>`;
    }
}

function calculateRow(tr) {
    const qty = parseFloat(tr.querySelector('.item-qty')?.value) || 0;
    const harga = parseFloat(tr.querySelector('.item-harga')?.value) || 0;
    const diskonPersen = parseFloat(tr.querySelector('.item-diskon')?.value) || 0;
    const potonganRp = parseFloat(tr.querySelector('.item-potongan')?.value) || 0;
    const ppnTipe = tr.querySelector('.item-ppn')?.value || 'NON_PPN';

    const selBarang = tr.querySelector('.item-barang-select');
    const opt = selBarang?.selectedOptions[0];
    const subStokLabel = tr.querySelector('.sub-stok-label');

    if (opt && opt.value) {
        const stok = parseFloat(opt.getAttribute('data-stok') || 0);
        if (subStokLabel && stok > 0) {
            if (qty > stok) {
                subStokLabel.innerHTML = `<span style="color: #dc2626; font-weight: 700;">Kurang ${(qty - stok).toLocaleString('id-ID')}</span>`;
            } else {
                subStokLabel.textContent = 'Siap Digunakan';
            }
        }
    }

    const bruto = qty * harga;
    const diskonNominal = bruto * (diskonPersen / 100);
    const netto = Math.max(0, bruto - diskonNominal - potonganRp);
    const ppnSelect = document.getElementById('global_pajak_id');
    const ppnOpt = ppnSelect && ppnSelect.selectedIndex >= 0 ? ppnSelect.options[ppnSelect.selectedIndex] : null;
    let ppnTarif = ppnOpt && ppnOpt.value ? (parseFloat(ppnOpt.dataset.tarif) || 0) : 0;
    if (!ppnSelect && ppnTipe === 'PPN_11') {
        ppnTarif = Number(window.ERP_ACTIVE_PPN_RATE) || 0;
    }

    const isIncTax = document.getElementById('is_harga_termasuk_pajak')?.checked || false;
    let rowDpp = netto;
    let ppnNominal = 0;
    let subtotal = netto;

    if (isIncTax && ppnTarif > 0) {
        rowDpp = Math.round((netto / (1 + (ppnTarif / 100))) * 10000) / 10000;
        ppnNominal = Math.round((netto - rowDpp) * 10000) / 10000;
        subtotal = netto;
    } else {
        rowDpp = netto;
        ppnNominal = Math.round((rowDpp * (ppnTarif / 100)) * 10000) / 10000;
        subtotal = rowDpp + ppnNominal;
    }

    const subtotalTxt = tr.querySelector('.item-subtotal-text');
    if (subtotalTxt) subtotalTxt.textContent = formatRupiah(subtotal);

    tr.dataset.bruto = bruto;
    tr.dataset.diskon = diskonNominal;
    tr.dataset.itemPotongan = potonganRp;
    tr.dataset.netto = netto;
    tr.dataset.ppn = ppnNominal;
    tr.dataset.subtotal = subtotal;
}

function calculateGrandTotal() {
    const rows = document.querySelectorAll('#itemsBody tr');
    let totalBruto = 0;
    let totalDiskon = 0;
    let totalItemPotongan = 0;
    let totalNettoBeforeHeader = 0;
    let totalQty = 0;

    rows.forEach(tr => {
        totalBruto += parseFloat(tr.dataset.bruto || 0);
        totalDiskon += parseFloat(tr.dataset.diskon || 0);
        totalItemPotongan += parseFloat(tr.dataset.itemPotongan || 0);
        totalNettoBeforeHeader += parseFloat(tr.dataset.netto || 0);

        const qtyVal = parseFloat(tr.querySelector('.item-qty')?.value || 0);
        totalQty += isNaN(qtyVal) ? 0 : qtyVal;
    });

    const potInput = document.getElementById('headerPotonganInput');
    const potPctInput = document.getElementById('headerPotonganPersenInput');
    if (window._soHeaderPotonganMode === 'percent' && potPctInput && potInput) {
        const pct = Math.max(0, Math.min(100, parseFloat(potPctInput.value) || 0));
        potInput.value = totalNettoBeforeHeader > 0 ? Math.round(totalNettoBeforeHeader * (pct / 100)) : 0;
    } else if (potPctInput && potInput && document.activeElement !== potPctInput) {
        const rpVal = parseFloat(potInput.value) || 0;
        potPctInput.value = (totalNettoBeforeHeader > 0 && rpVal > 0) ? (Math.round((rpVal / totalNettoBeforeHeader) * 10000) / 100) : 0;
    }

    const headerPotongan = Math.max(0, parseFloat(potInput?.value) || 0);
    const totalPotonganAll = totalItemPotongan + headerPotongan;
    const nettoAfterPotongan = Math.max(0, totalNettoBeforeHeader - headerPotongan);

    const ppnSelect = document.getElementById('global_pajak_id');
    const ppnOpt = ppnSelect && ppnSelect.selectedIndex >= 0 ? ppnSelect.options[ppnSelect.selectedIndex] : null;
    let ppnTarif = ppnOpt && ppnOpt.value ? (parseFloat(ppnOpt.dataset.tarif) || 0) : 0;
    if (!ppnSelect && document.getElementById('ppnTipeHeader')?.value === 'PPN_11') {
        ppnTarif = Number(window.ERP_ACTIVE_PPN_RATE) || 0;
    }

    const pphSelect = document.getElementById('global_pph_id');
    const pphOpt = pphSelect && pphSelect.selectedIndex >= 0 ? pphSelect.options[pphSelect.selectedIndex] : null;
    const pphTarif = pphOpt && pphOpt.value ? (parseFloat(pphOpt.dataset.tarif) || 0) : 0;

    const isIncTax = document.getElementById('is_harga_termasuk_pajak')?.checked || false;

    let finalDpp = nettoAfterPotongan;
    let totalPpn = 0;
    if (isIncTax && ppnTarif > 0) {
        finalDpp = Math.round((nettoAfterPotongan / (1 + (ppnTarif / 100))) * 10000) / 10000;
        totalPpn = Math.round((nettoAfterPotongan - finalDpp) * 10000) / 10000;
    } else {
        finalDpp = nettoAfterPotongan;
        totalPpn = Math.round((finalDpp * (ppnTarif / 100)) * 10000) / 10000;
    }

    const totalPph = pphTarif > 0 ? Math.round((finalDpp * (pphTarif / 100)) * 10000) / 10000 : 0;
    const grandTotal = Math.max(0, Math.round((finalDpp + totalPpn - totalPph) * 10000) / 10000);

    const elBruto = document.getElementById('lblSubtotalBruto');
    const elDiskon = document.getElementById('lblTotalDiskon');
    const elPotongan = document.getElementById('sideTotalPotongan');
    const elDpp = document.getElementById('lblDppNominal');
    const elPpn = document.getElementById('lblTotalPpn');
    const elPph = document.getElementById('lblTotalPph');
    const elGrand = document.getElementById('lblTotalTagihan');
    const elSideQty = document.getElementById('sideTotalQty');

    if (elBruto) elBruto.textContent = formatRupiah(totalBruto);
    if (elDiskon) elDiskon.textContent = '- ' + formatRupiah(totalDiskon);
    if (elPotongan) elPotongan.textContent = '- ' + formatRupiah(totalPotonganAll);
    if (elDpp) elDpp.textContent = formatRupiah(finalDpp);
    if (elPpn) elPpn.textContent = '+ ' + formatRupiah(totalPpn);
    if (elPph) elPph.textContent = '- ' + formatRupiah(totalPph);
    if (elGrand) elGrand.textContent = formatRupiah(grandTotal);
    if (elSideQty) elSideQty.textContent = formatNumber(totalQty);

    const elFootQty = document.getElementById('tableFooterTotalQty');
    const elFootSub = document.getElementById('tableFooterSubtotal');
    if (elFootQty) elFootQty.textContent = formatNumber(totalQty);
    if (elFootSub) elFootSub.textContent = formatRupiah(finalDpp);

    // Live KPI Widget di Bar Navigasi Atas (Siku Kanan Atas)
    const elTopGrand = document.getElementById('topLiveGrandTotal');
    const elTopCount = document.getElementById('topLiveItemCount');
    const elTopIndicator = document.getElementById('badgeTopIndicator');

    if (elTopGrand) elTopGrand.textContent = formatRupiah(grandTotal);
    if (elTopCount) elTopCount.textContent = `${rows.length} Item`;

    if (elTopIndicator) {
        const ppnVal = document.getElementById('ppnTipeHeader')?.value;
        if (ppnVal === 'PPN_11') {
            elTopIndicator.textContent = window.ERP_ACTIVE_PPN_LABEL || 'Ber-PPN';
            elTopIndicator.style.background = '#dcfce7';
            elTopIndicator.style.color = '#15803d';
        } else if (ppnVal === 'NON_PPN') {
            elTopIndicator.textContent = 'Non-PPN';
            elTopIndicator.style.background = '#f1f5f9';
            elTopIndicator.style.color = '#475569';
        } else {
            elTopIndicator.textContent = 'Menunggu PPN';
            elTopIndicator.style.background = '#fef3c7';
            elTopIndicator.style.color = '#b45309';
        }
    }
}

// Filter Segmented Kategori Produk di Header Tabel
window.filterProdukCategory = function(cat, btn) {
    document.querySelectorAll('.category-segment-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');

    const selects = document.querySelectorAll('#itemsBody .item-barang-select');
    selects.forEach(sel => {
        // Toggle Optgroup Header
        const grpFg = sel.querySelector('optgroup.grp-fg');
        const grpWip = sel.querySelector('optgroup.grp-wip');
        const grpOther = sel.querySelector('optgroup.grp-other');

        if (grpFg) grpFg.style.display = (cat === 'ALL' || cat === 'FG') ? '' : 'none';
        if (grpWip) grpWip.style.display = (cat === 'ALL' || cat === 'WIP') ? '' : 'none';
        if (grpOther) grpOther.style.display = (cat === 'ALL') ? '' : 'none';

        // Toggle Individual Options
        Array.from(sel.options).forEach(opt => {
            if (!opt.value) return;
            const jenisCd = (opt.getAttribute('data-jenis-cd') || '').toUpperCase();
            if (cat === 'ALL') {
                opt.style.display = '';
            } else if (cat === 'FG') {
                opt.style.display = (jenisCd === 'FG' || jenisCd.includes('JADI') || !jenisCd.includes('WIP')) ? '' : 'none';
            } else if (cat === 'WIP') {
                opt.style.display = (jenisCd === 'WIP' || jenisCd.includes('SETENGAH')) ? '' : 'none';
            }
        });
    });
};

// Kosongkan Seluruh Baris Item Pesanan (tanpa confirm bawaan browser)
window.clearAllRows = function() {
    const tbody = document.getElementById('itemsBody');
    if (!tbody || tbody.children.length === 0) return;

    tbody.innerHTML = '';
    rowCounter = 0;
    addRow();
    calculateGrandTotal();
    scheduleSoDraftSave();
};

function renumberRows() {
    const rows = document.querySelectorAll('#itemsBody tr');
    rows.forEach((tr, i) => {
        const numCell = tr.querySelector('.row-num');
        if (numCell) numCell.textContent = i + 1;
    });
    checkEmptyState();
}

function checkEmptyState() {
    const rows = document.querySelectorAll('#itemsBody tr');
    const notice = document.getElementById('noItemsNotice');
    if (notice) {
        notice.style.display = rows.length === 0 ? 'block' : 'none';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    initCustomerListener();
    initPpnHeaderListener();
    initDateListener();

    const btnAdd = document.getElementById('btnAddRow');
    if (btnAdd) {
        btnAdd.addEventListener('click', () => addRow());
    }

    const potInput = document.getElementById('headerPotonganInput');
    const potPctInput = document.getElementById('headerPotonganPersenInput');
    window._soHeaderPotonganMode = 'nominal';
    if (potInput) {
        attachCleanNumericInput(potInput, '0');
        potInput.addEventListener('input', () => {
            window._soHeaderPotonganMode = 'nominal';
            calculateGrandTotal();
        });
    }
    if (potPctInput) {
        attachCleanNumericInput(potPctInput, '0');
        potPctInput.addEventListener('input', () => {
            window._soHeaderPotonganMode = 'percent';
            calculateGrandTotal();
        });
    }

    // Inisialisasi Event Listener TOP (Angka & Satuan)
    const elTopVal = document.getElementById('top_val');
    const elTopUnit = document.getElementById('top_unit');
    if (elTopVal && elTopUnit) {
        elTopVal.addEventListener('input', () => updateTopText('top_val', 'top_unit', 'top_txt'));
        elTopVal.addEventListener('change', () => updateTopText('top_val', 'top_unit', 'top_txt'));
        elTopUnit.addEventListener('change', () => updateTopText('top_val', 'top_unit', 'top_txt'));
    }

    const existingItems = window.soConfig?.existingItems || [];
    let restoredFromDraft = false;
    if (existingItems.length > 0) {
        existingItems.forEach(item => addRow(item));
    } else {
        restoredFromDraft = restoreSoCreateDraft();
        if (!restoredFromDraft) {
            const rows = document.querySelectorAll('#itemsBody tr');
            if (rows.length === 0) {
                addRow();
            }
        }
    }

    // Aktifkan auto-save draf untuk halaman buat PO Penjualan baru
    const formPo = document.getElementById('formPo');
    if (formPo && document.getElementById('soDraftRestoreBanner')) {
        formPo.addEventListener('input', scheduleSoDraftSave);
        formPo.addEventListener('change', scheduleSoDraftSave);
        document.getElementById('btnAddRow')?.addEventListener('click', scheduleSoDraftSave);
        document.getElementById('btnClearAllRows')?.addEventListener('click', scheduleSoDraftSave);
    }

    // Validasi Form Standar PO Pembelian (novalidate + inline error + ERP Toast)
    function clearSoFieldError(element) {
        if (!element) return;
        element.classList.remove('po-input-error');
        element.style.borderColor = '';
        element.style.boxShadow = '';
        const next = element.nextElementSibling;
        if (next && next.classList.contains('po-field-error-msg')) {
            next.remove();
        }
    }

    function applySoFieldError(element, message) {
        if (!element) return;
        element.classList.add('po-input-error');
        let msgEl = element.nextElementSibling;
        if (!msgEl || !msgEl.classList.contains('po-field-error-msg')) {
            msgEl = document.createElement('div');
            msgEl.className = 'po-field-error-msg';
            element.insertAdjacentElement('afterend', msgEl);
        }
        msgEl.textContent = message;

        const clearHandler = function () {
            clearSoFieldError(element);
            element.removeEventListener('input', clearHandler);
            element.removeEventListener('change', clearHandler);
        };
        element.addEventListener('input', clearHandler);
        element.addEventListener('change', clearHandler);
    }

    function clearAllSoValidationErrors() {
        document.querySelectorAll('.po-input-error').forEach(el => {
            el.classList.remove('po-input-error');
            el.style.borderColor = '';
            el.style.boxShadow = '';
        });
        document.querySelectorAll('.po-field-error-msg').forEach(el => el.remove());
    }

    function validateSoForm() {
        clearAllSoValidationErrors();
        const errors = [];
        let firstErrorElement = null;

        function markError(element, message) {
            if (element) {
                applySoFieldError(element, message);
                if (!firstErrorElement) firstErrorElement = element;
            }
            errors.push(message);
        }

        const soTgl = document.getElementById('so_tgl');
        if (soTgl && !soTgl.disabled && !soTgl.value) {
            markError(soTgl, 'Tanggal PO wajib diisi.');
        }

        const tglKirimEl = document.getElementById('tgl_kirim_target') || document.getElementById('tgl_kirim_estimasi');
        if (tglKirimEl && !tglKirimEl.disabled) {
            if (!tglKirimEl.value) {
                markError(tglKirimEl, 'Tanggal target / estimasi pengiriman wajib diisi.');
            } else if (soTgl && soTgl.value && tglKirimEl.value < soTgl.value) {
                markError(tglKirimEl, 'Tanggal pengiriman tidak boleh lebih awal dari Tanggal PO.');
            }
        }

        const customerSelect = document.getElementById('customerSelect');
        if (customerSelect && !customerSelect.disabled && !customerSelect.value) {
            markError(customerSelect, 'Pelanggan / Customer wajib dipilih.');
        }

        const selPpn = document.getElementById('ppnTipeHeader');
        const selGlobalPpn = document.getElementById('global_pajak_id');
        if (selPpn && !selPpn.value) {
            markError(selGlobalPpn || selPpn, 'Status Pajak (PPN) wajib dipilih.');
        }

        const rows = document.querySelectorAll('#itemsBody tr');
        if (rows.length === 0) {
            errors.push('Minimal harus ada 1 baris item produk dalam PO Penjualan.');
        } else {
            rows.forEach((tr, idx) => {
                const rowNum = idx + 1;
                const prodSel = tr.querySelector('.item-barang-select');
                const qtyInp = tr.querySelector('.item-qty');
                const priceInp = tr.querySelector('.item-harga');

                if (prodSel && !prodSel.disabled && !prodSel.value) {
                    markError(prodSel, `Baris #${rowNum}: Produk wajib dipilih.`);
                }
                if (qtyInp && !qtyInp.disabled) {
                    const qVal = parseFloat(qtyInp.value);
                    if (!qtyInp.value || isNaN(qVal) || qVal <= 0) {
                        markError(qtyInp, `Baris #${rowNum}: Kuantitas harus lebih dari 0.`);
                    }
                }
                if (priceInp && !priceInp.disabled) {
                    const pVal = parseFloat(priceInp.value);
                    if (priceInp.value === '' || isNaN(pVal) || pVal <= 0) {
                        markError(priceInp, `Baris #${rowNum}: Harga satuan harus lebih dari 0.`);
                    }
                }
            });
        }

        if (currentTopCheckData && currentTopCheckData.needs_override) {
            const chk = document.getElementById('chkTopOverride');
            if (!chk || !chk.checked) {
                const warnCard = document.getElementById('customerTopWarningCard');
                errors.push('Pelanggan memiliki tunggakan TOP — centang persetujuan pengecualian terlebih dahulu.');
                if (!firstErrorElement && warnCard) firstErrorElement = warnCard;
            }
        }

        return { isValid: errors.length === 0, errors, firstErrorElement };
    }

    let soSubmitConfirmed = false;
    if (formPo) {
        formPo.addEventListener('submit', function(e) {
            if (soSubmitConfirmed) {
                clearSoCreateDraft();
                return true;
            }

            const validation = validateSoForm();
            if (!validation.isValid) {
                e.preventDefault();
                if (typeof window.showErpToast === 'function') {
                    window.showErpToast({
                        type: 'error',
                        title: 'Terdapat ' + validation.errors.length + ' data yang belum lengkap:',
                        items: validation.errors,
                        duration: 7000
                    });
                }
                if (validation.firstErrorElement) {
                    validation.firstErrorElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    try { validation.firstErrorElement.focus(); } catch (err) {}
                }
                return false;
            }

            if (typeof window.openErpSubmitConfirm === 'function') {
                e.preventDefault();
                const custSel = document.getElementById('customerSelect');
                const custText = custSel && custSel.selectedIndex >= 0
                    ? custSel.options[custSel.selectedIndex].textContent.trim()
                    : (document.querySelector('.so-locked-cust-name')?.textContent?.trim() || 'Pelanggan');
                const rowCount = document.querySelectorAll('#itemsBody tr').length;
                const totQty = document.getElementById('sideTotalQty')?.textContent?.trim() || '0';
                const ppnVal = document.getElementById('ppnTipeHeader')?.value || '';
                const ppnLabel = ppnVal === 'PPN_11' ? (window.ERP_ACTIVE_PPN_LABEL || 'Ber-PPN') : 'Non-PPN (0%)';
                const grandTotalTxt = document.getElementById('lblTotalTagihan')?.textContent?.trim() || 'Rp 0';
                const isEdit = !document.getElementById('soDraftRestoreBanner');

                window.openErpSubmitConfirm({
                    title: isEdit ? 'Konfirmasi Perbarui PO Penjualan' : 'Konfirmasi Simpan PO Penjualan',
                    subtitle: 'Pastikan data pelanggan, item produk, pajak, dan total tagihan sudah sesuai.',
                    confirmLabel: isEdit ? 'Ya, Perbarui PO' : 'Ya, Simpan PO',
                    summaryRows: [
                        { label: 'Pelanggan / Customer', value: custText },
                        { label: 'Rincian Pesanan', value: `${rowCount} item · ${totQty} Karton` },
                        { label: 'Pajak Faktur (PPN)', value: ppnLabel },
                        { label: 'Total Tagihan Akhir', value: grandTotalTxt, highlight: true },
                    ],
                    onConfirm: function () {
                        soSubmitConfirmed = true;
                        clearSoCreateDraft();
                        const btnSubmit = document.getElementById('btnSubmitPo');
                        if (btnSubmit) btnSubmit.disabled = true;
                        formPo.submit();
                    }
                });
                return false;
            }

            clearSoCreateDraft();
        });
    }
});

// =========================================================================
// AUTO-SAVE DRAF FORMULIR PO PENJUALAN (IDENTIK DENGAN PO PEMBELIAN)
// =========================================================================
const SO_DRAFT_STORAGE_KEY = 'erp_mirasa_so_create_draft_v1';
const SO_DRAFT_MAX_AGE_MS = 2 * 60 * 60 * 1000; // 2 jam
let soDraftSaveTimer = null;
let isRestoringSoDraft = false;

function scheduleSoDraftSave() {
    if (isRestoringSoDraft || !document.getElementById('soDraftRestoreBanner')) return;
    clearTimeout(soDraftSaveTimer);
    soDraftSaveTimer = setTimeout(saveSoCreateDraftNow, 400);
}

function saveSoCreateDraftNow() {
    if (isRestoringSoDraft || !document.getElementById('soDraftRestoreBanner')) return;
    try {
        const items = [];
        document.querySelectorAll('#itemsBody tr').forEach(tr => {
            const barangId = tr.querySelector('.item-barang-select')?.value || '';
            const pesanQty = tr.querySelector('.item-qty')?.value || '';
            const satuan = tr.querySelector('.item-satuan')?.value || 'Karton';
            const hargaSatuan = tr.querySelector('.item-harga')?.value || '';
            const diskonPersen = tr.querySelector('.item-diskon')?.value || '0';
            const potonganNominal = tr.querySelector('.item-potongan')?.value || '0';
            const ppnTipe = tr.querySelector('.item-ppn')?.value || 'NON_PPN';
            if (barangId) {
                items.push({
                    barang_id: barangId,
                    pesan_qty: pesanQty,
                    satuan: satuan,
                    harga_satuan: hargaSatuan,
                    diskon_persen: diskonPersen,
                    potongan_nominal: potonganNominal,
                    ppn_tipe: ppnTipe
                });
            }
        });

        const header = {
            so_tgl: document.getElementById('so_tgl')?.value || '',
            customer_id: document.getElementById('customerSelect')?.value || '',
            customer_po_no: document.querySelector('input[name="customer_po_no"]')?.value || '',
            ppn_tipe: document.getElementById('ppnTipeHeader')?.value || '',
            pajak_id: document.getElementById('global_pajak_id')?.value || '',
            pph_id: document.getElementById('global_pph_id')?.value || '',
            is_harga_termasuk_pajak: document.getElementById('is_harga_termasuk_pajak')?.checked ? '1' : '0',
            tgl_kirim_estimasi: document.querySelector('input[name="tgl_kirim_estimasi"]')?.value || '',
            top_val: document.getElementById('top_val')?.value || '',
            top_unit: document.getElementById('top_unit')?.value || '',
            top_txt: document.getElementById('top_txt')?.value || '',
            supir_nm: document.querySelector('input[name="supir_nm"]')?.value || '',
            nopol_kendaraan: document.querySelector('input[name="nopol_kendaraan"]')?.value || '',
            catatan_txt: document.getElementById('catatan_txt')?.value || '',
            potongan_persen: document.getElementById('headerPotonganPersenInput')?.value || '0',
            potongan_nominal: document.getElementById('headerPotonganInput')?.value || '0'
        };

        const hasData = Boolean(
            header.customer_id ||
            header.customer_po_no.trim() ||
            header.catatan_txt.trim() ||
            items.length > 0
        );

        if (!hasData) {
            localStorage.removeItem(SO_DRAFT_STORAGE_KEY);
            return;
        }

        localStorage.setItem(SO_DRAFT_STORAGE_KEY, JSON.stringify({
            timestamp: Date.now(),
            header: header,
            items: items
        }));
    } catch (e) {}
}

function restoreSoCreateDraft() {
    const banner = document.getElementById('soDraftRestoreBanner');
    if (!banner) return false;

    try {
        const raw = localStorage.getItem(SO_DRAFT_STORAGE_KEY);
        if (!raw) return false;

        const draft = JSON.parse(raw);
        if (!draft || !draft.header || !draft.timestamp) {
            localStorage.removeItem(SO_DRAFT_STORAGE_KEY);
            return false;
        }

        if (Date.now() - draft.timestamp > SO_DRAFT_MAX_AGE_MS) {
            localStorage.removeItem(SO_DRAFT_STORAGE_KEY);
            return false;
        }

        isRestoringSoDraft = true;
        const h = draft.header;

        const elSoTgl = document.getElementById('so_tgl');
        if (elSoTgl && h.so_tgl) elSoTgl.value = h.so_tgl;

        const elCust = document.getElementById('customerSelect');
        if (elCust && h.customer_id) {
            elCust.value = h.customer_id;
            elCust.dispatchEvent(new Event('change'));
        }

        const elCustPo = document.querySelector('input[name="customer_po_no"]');
        if (elCustPo && h.customer_po_no !== undefined) elCustPo.value = h.customer_po_no;

        const elPpn = document.getElementById('ppnTipeHeader');
        if (elPpn && h.ppn_tipe !== undefined && h.ppn_tipe !== '') {
            elPpn.value = h.ppn_tipe;
            elPpn.dispatchEvent(new Event('change'));
        }

        const elGlobalPajak = document.getElementById('global_pajak_id');
        if (elGlobalPajak && h.pajak_id !== undefined) {
            elGlobalPajak.value = h.pajak_id;
        }

        const elGlobalPph = document.getElementById('global_pph_id');
        if (elGlobalPph && h.pph_id !== undefined) {
            elGlobalPph.value = h.pph_id;
        }

        const elIncTax = document.getElementById('is_harga_termasuk_pajak');
        if (elIncTax && h.is_harga_termasuk_pajak !== undefined) {
            elIncTax.checked = h.is_harga_termasuk_pajak === '1' || h.is_harga_termasuk_pajak === true;
            window.onSoHeaderTaxInclusiveToggle(elIncTax);
        }

        const elEta = document.querySelector('input[name="tgl_kirim_estimasi"]');
        if (elEta && h.tgl_kirim_estimasi) elEta.value = h.tgl_kirim_estimasi;

        const elTopVal = document.getElementById('top_val');
        const elTopUnit = document.getElementById('top_unit');
        const elTopTxt = document.getElementById('top_txt');
        if (elTopVal && h.top_val !== undefined) elTopVal.value = h.top_val;
        if (elTopUnit && h.top_unit) elTopUnit.value = h.top_unit;
        if (elTopTxt && h.top_txt !== undefined) elTopTxt.value = h.top_txt;

        const elSupir = document.querySelector('input[name="supir_nm"]');
        if (elSupir && h.supir_nm !== undefined) elSupir.value = h.supir_nm;

        const elNopol = document.querySelector('input[name="nopol_kendaraan"]');
        if (elNopol && h.nopol_kendaraan !== undefined) elNopol.value = h.nopol_kendaraan;

        const elCatatan = document.getElementById('catatan_txt');
        if (elCatatan && h.catatan_txt !== undefined) elCatatan.value = h.catatan_txt;

        const elPotPct = document.getElementById('headerPotonganPersenInput');
        if (elPotPct && h.potongan_persen !== undefined) elPotPct.value = h.potongan_persen;

        const elPot = document.getElementById('headerPotonganInput');
        if (elPot && h.potongan_nominal !== undefined) elPot.value = h.potongan_nominal;

        syncSoHeaderTaxLabel();

        const tbody = document.getElementById('itemsBody');
        if (tbody) tbody.innerHTML = '';

        const savedItems = Array.isArray(draft.items) ? draft.items : [];
        if (savedItems.length > 0) {
            savedItems.forEach(item => addRow(item));
        } else {
            addRow();
        }

        calculateGrandTotal();

        // Tampilkan banner notifikasi pemulihan draf
        const savedDate = new Date(draft.timestamp);
        const hh = String(savedDate.getHours()).padStart(2, '0');
        const mm = String(savedDate.getMinutes()).padStart(2, '0');
        const minsAgo = Math.max(1, Math.round((Date.now() - draft.timestamp) / 60000));
        const textEl = document.getElementById('soDraftRestoreText');
        if (textEl) {
            textEl.textContent = `Draf formulir PO Penjualan dipulihkan otomatis (tersimpan pukul ${hh}:${mm} WIB - sekitar ${minsAgo} menit lalu). Draf otomatis kedaluwarsa jika tidak ada aktivitas selama 2 jam.`;
        }
        banner.style.display = 'flex';

        isRestoringSoDraft = false;
        return true;
    } catch (e) {
        isRestoringSoDraft = false;
        return false;
    }
}

function clearSoCreateDraft() {
    try {
        localStorage.removeItem(SO_DRAFT_STORAGE_KEY);
        const banner = document.getElementById('soDraftRestoreBanner');
        if (banner) banner.style.display = 'none';
    } catch (e) {}
}

function dismissSoDraftBanner() {
    const banner = document.getElementById('soDraftRestoreBanner');
    if (banner) banner.style.display = 'none';
}

function discardSoCreateDraft() {
    clearSoCreateDraft();
    window.location.reload();
}

/**
 * Hilangkan angka '0' awal saat fokus & cegah format '04' saat mengetik angka.
 */
function attachCleanNumericInput(el, fallbackOnBlur = '0') {
    if (!el) return;
    if (!el.getAttribute('placeholder')) {
        el.setAttribute('placeholder', fallbackOnBlur);
    }
    el.addEventListener('focus', function() {
        if (this.value === '0') {
            this.value = '';
        } else {
            this.select();
        }
    });
    el.addEventListener('input', function() {
        if (/^0+\d/.test(this.value)) {
            this.value = this.value.replace(/^0+(?=\d)/, '');
        }
    });
    el.addEventListener('blur', function() {
        if (this.value.trim() === '') {
            this.value = fallbackOnBlur;
            this.dispatchEvent(new Event('input', { bubbles: true }));
        }
    });
}

/**
 * Sinkronisasi input angka & unit dropdown TOP ke hidden input top_txt
 */
function updateTopText(valId, unitId, hiddenId) {
    const elVal = document.getElementById(valId);
    const elUnit = document.getElementById(unitId);
    const elHidden = document.getElementById(hiddenId);
    if (!elVal || !elUnit || !elHidden) return;

    const unit = elUnit.value === 'NOTA' ? 'NOTA' : 'HARI';
    elVal.disabled = false;
    elVal.style.backgroundColor = '#ffffff';
    elVal.style.cursor = 'text';

    const num = parseInt(elVal.value, 10);
    const v = isNaN(num) || num < 0 ? 0 : num;
    if (isNaN(num)) elVal.value = 0;

    elHidden.value = unit === 'NOTA' ? (v + ' Nota') : (v + ' Hari');
}

/**
 * Parsing string TOP eksisting dan isi ke input angka & unit dropdown
 */
function setTopFieldsFromText(topStr, valId, unitId, hiddenId) {
    const elVal = document.getElementById(valId);
    const elUnit = document.getElementById(unitId);
    const elHidden = document.getElementById(hiddenId);
    if (!elVal || !elUnit || !elHidden) return;

    elVal.disabled = false;
    elVal.style.backgroundColor = '#ffffff';
    elVal.style.cursor = 'text';

    const str = (topStr || '').trim();
    if (!str || str === '-' || str.toLowerCase().includes('tidak ada')) {
        elUnit.value = 'HARI';
        elVal.value = 0;
        elHidden.value = '0 Hari';
        return;
    }

    const upper = str.toUpperCase();
    if (upper.includes('NOTA')) {
        elUnit.value = 'NOTA';
        const m = upper.match(/\d+/);
        const v = m ? parseInt(m[0], 10) : 0;
        elVal.value = v;
        elHidden.value = v + ' Nota';
        return;
    }

    // Default: Hari
    elUnit.value = 'HARI';
    const m = upper.match(/\d+/);
    const v = m ? parseInt(m[0], 10) : 0;
    elVal.value = v;
    elHidden.value = v + ' Hari';
}
