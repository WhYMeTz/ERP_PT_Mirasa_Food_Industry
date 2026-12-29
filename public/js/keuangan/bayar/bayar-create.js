/**
 * JavaScript Logika Form Pembayaran Hutang / BKK - ERP PT Mirasa
 * Split-Screen 2-Panel dengan AJAX Load Hutang per Supplier
 */

let currentLoadedInvoices = [];
let activeFetchController = null;

document.addEventListener('DOMContentLoaded', function () {
    initKasBankSelector();
    initSupplierDirectory();
    initSupplierSearch();
    initInvoiceSearch();
    initTableEvents();
    initHeadCheckbox();
    initAdjustmentListeners();
    initValidationListeners();
    initFormSubmitProtection();

    updateAccountBalancePreview();
    syncMetodeBayarRequired();
    activateInitialSupplier();
});

function initAdjustmentListeners() {
    document.querySelectorAll('.adj-calc-input').forEach(el => {
        el.addEventListener('input', recalculatePaymentTotals);
    });
}

/**
 * 1. SELEKTOR REKENING KAS / BANK
 */
function initKasBankSelector() {
    const kasBankSelect = document.getElementById('kasBankSelect');
    if (kasBankSelect) {
        kasBankSelect.addEventListener('change', updateAccountBalancePreview);
    }
}

function updateAccountBalancePreview() {
    const select = document.getElementById('kasBankSelect');
    if (!select) return;

    const opt = select.options[select.selectedIndex];
    const hasSelection = Boolean(select.value);
    const saldo = hasSelection ? parseFloat(opt?.getAttribute('data-saldo') || 0) : 0;

    const elBadge = document.getElementById('fastSaldoBadge');
    const elSaldoTersedia = document.getElementById('previewSaldoTersedia');

    const formattedSaldo = 'Rp ' + formatRupiah(saldo);

    if (elBadge) elBadge.textContent = hasSelection ? ('Saldo: ' + formattedSaldo) : '-';
    if (elSaldoTersedia) elSaldoTersedia.textContent = formattedSaldo;

    recalculatePaymentTotals();
}

/**
 * 2. MASTER SUPPLIER DIRECTORY (PANEL KIRI) & AJAX LOAD HUTANG
 */
function initSupplierDirectory() {
    const container = document.getElementById('supplierListContainer');
    if (!container) return;

    container.addEventListener('click', function (e) {
        const item = e.target.closest('.supplier-master-item');
        if (!item) return;

        selectSupplier(item);
    });
}

function selectSupplier(itemElement) {
    hideClientError();
    document.querySelector('.supp-directory-panel')?.classList.remove('is-invalid');

    document.querySelectorAll('.supplier-master-item').forEach(el => el.classList.remove('active'));
    itemElement.classList.add('active');

    const suppId = itemElement.getAttribute('data-supplier-id') || '';
    const name = itemElement.getAttribute('data-name') || '-';
    const kontak = itemElement.getAttribute('data-kontak') || '';
    const count = itemElement.getAttribute('data-count') || '0';
    const total = parseFloat(itemElement.getAttribute('data-total') || 0);

    const hiddenSupp = document.getElementById('selectedSupplierId');
    if (hiddenSupp) hiddenSupp.value = suppId;

    const elName = document.getElementById('bannerSupplierName');
    const elSub = document.getElementById('bannerTagihanSub');
    const elTotal = document.getElementById('bannerTotalDebt');

    if (elName) elName.textContent = name;
    if (elSub) elSub.textContent = `${count} Faktur Belum Lunas`;
    if (elTotal) elTotal.textContent = 'Rp ' + formatRupiah(total);

    const penerimaInput = document.getElementById('penerimaNamaInput');
    if (penerimaInput && (!penerimaInput.value || penerimaInput.dataset.autoFilled === 'true')) {
        penerimaInput.value = kontak;
        penerimaInput.dataset.autoFilled = 'true';
    }

    const searchInv = document.getElementById('searchInvoiceInput');
    if (searchInv) searchInv.value = '';

    if (suppId) {
        loadHutangBySupplier(suppId);
    }
}

function activateInitialSupplier() {
    let activeItem = document.querySelector('.supplier-master-item.active');
    if (!activeItem && window.appConfig?.selectedSupplierId) {
        activeItem = document.querySelector(`.supplier-master-item[data-supplier-id="${window.appConfig.selectedSupplierId}"]`);
    }
    if (!activeItem) {
        activeItem = document.querySelector('.supplier-master-item');
    }

    if (activeItem) {
        selectSupplier(activeItem);
    }
}

function loadHutangBySupplier(supplierId) {
    const tbody = document.getElementById('invoiceTableBody');
    if (!tbody) return;

    if (activeFetchController) {
        activeFetchController.abort();
    }
    activeFetchController = new AbortController();

    const template = window.appConfig?.hutangSupplierUrlTemplate || '/keuangan/bayar/hutang-supplier/__ID__';
    let url = template.replace('__ID__', encodeURIComponent(supplierId));
    if (window.appConfig?.editPengajuanId) {
        const sep = url.includes('?') ? '&' : '?';
        url += `${sep}exclude_pengajuan_id=${encodeURIComponent(window.appConfig.editPengajuanId)}`;
    }

    tbody.innerHTML = `
        <tr>
            <td colspan="7" style="text-align: center; padding: 2.5rem 1rem; color: #64748b;">
                Memuat daftar tagihan hutang supplier...
            </td>
        </tr>
    `;

    currentLoadedInvoices = [];
    recalculatePaymentTotals();

    fetch(url, {
        method: 'GET',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        signal: activeFetchController.signal
    })
        .then(res => {
            if (!res.ok) {
                throw new Error('Gagal memuat data tagihan supplier.');
            }
            return res.json();
        })
        .then(json => {
            const list = Array.isArray(json.data) ? json.data : [];
            currentLoadedInvoices = list;
            renderInvoicesTable(list);
        })
        .catch(err => {
            if (err.name === 'AbortError') return;
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" style="text-align: center; padding: 2rem 1rem; color: #dc2626; font-weight: 600;">
                        Gagal memuat daftar tagihan. Silakan coba pilih ulang supplier.
                    </td>
                </tr>
            `;
        });
}

function renderInvoicesTable(invoices) {
    const tbody = document.getElementById('invoiceTableBody');
    if (!tbody) return;

    const preselectedHutangId = window.appConfig?.preselectedHutangId
        ? String(window.appConfig.preselectedHutangId)
        : null;

    const prefillMap = {};
    if (Array.isArray(window.appConfig?.prefillAllocations)) {
        window.appConfig.prefillAllocations.forEach(item => {
            if (item && item.hutang_id) {
                prefillMap[String(item.hutang_id)] = parseFloat(item.nominal_bayar || 0);
            }
        });
    }

    if (!invoices.length) {
        tbody.innerHTML = `
            <tr>
                <td colspan="7" style="text-align: center; padding: 2.5rem 1rem; color: #64748b;">
                    Tidak ada faktur tagihan hutang yang belum lunas untuk supplier ini.
                </td>
            </tr>
        `;
        recalculatePaymentTotals();
        return;
    }

    let html = '';
    invoices.forEach((inv, idx) => {
        const sisaHutang = parseFloat(inv.sisa_hutang || 0);
        const menungguApproval = parseFloat(inv.menunggu_approval || 0);
        const sisaTersedia = (inv.sisa_tersedia !== undefined && inv.sisa_tersedia !== null)
            ? parseFloat(inv.sisa_tersedia)
            : Math.max(0, sisaHutang - menungguApproval);
        const isFullyPending = sisaTersedia <= 0;
        const prefillVal = prefillMap[String(inv.hutang_id)];
        const isPrefilledFromEdit = !isFullyPending && prefillVal !== undefined && prefillVal > 0;
        const isPreSelected = isPrefilledFromEdit || (!isFullyPending && preselectedHutangId && String(inv.hutang_id) === preselectedHutangId);

        let tempoClass = 'tempo-safe';
        let tempoText = '-';
        if (inv.hari_jatuh_tempo !== null && inv.hari_jatuh_tempo !== undefined) {
            const days = parseInt(inv.hari_jatuh_tempo, 10);
            if (days < 0) {
                tempoClass = 'tempo-overdue';
                tempoText = `Lewat ${Math.abs(days)} hr`;
            } else if (days <= 7) {
                tempoClass = 'tempo-urgent';
                tempoText = `${days} hr lagi`;
            } else {
                tempoClass = 'tempo-safe';
                tempoText = `${days} hr`;
            }
        }

        let badgeTipe = 'Beban Ops';
        let badgeClass = 'badge-tipe-ops';
        if (inv.tipe_hutang === 'PEMBELIAN_GRN') {
            badgeTipe = 'Bahan Baku';
            badgeClass = 'badge-tipe-grn';
        } else if (inv.tipe_hutang === 'GAS_UTILITAS') {
            badgeTipe = 'Gas Utilitas';
            badgeClass = 'badge-tipe-gas';
        }

        const initialNominal = isPrefilledFromEdit
            ? Math.min(sisaTersedia, prefillVal)
            : (isPreSelected ? sisaTersedia : 0);

        html += `
            <tr class="invoice-table-row ${isPreSelected ? 'row-selected' : ''}"
                data-hutang-id="${inv.hutang_id}"
                data-sisa="${sisaTersedia}">
                <td style="text-align: center;">
                    <input type="checkbox"
                           id="chk_hutang_${inv.hutang_id}"
                           class="fast-row-chk invoice-chk"
                           ${isPreSelected ? 'checked' : ''}
                           ${isFullyPending ? 'disabled' : ''}
                           onclick="toggleInvoiceRow(${inv.hutang_id})">
                </td>
                <td>
                    <div style="font-weight: 800; font-family: monospace; font-size: 0.8rem; color: #0f172a;">
                        ${escapeHtml(inv.hutang_no)}
                    </div>
                    <span class="badge-tipe-hutang ${badgeClass}">${badgeTipe}</span>
                </td>
                <td>
                    <span style="font-weight: 700; font-family: monospace; color: #334155;">
                        ${escapeHtml(inv.no_faktur_supplier || '-')}
                    </span>
                </td>
                <td>
                    <span style="font-size: 0.775rem; color: #334155;">${escapeHtml(inv.tgl_tagihan || '-')}</span>
                </td>
                <td>
                    <span class="badge-fast-tempo ${tempoClass}">${tempoText}</span>
                    <div style="font-size: 0.6875rem; color: #64748b; margin-top: 1px;">${escapeHtml(inv.tgl_jatuh_tempo || '-')}</div>
                </td>
                <td style="text-align: right; font-weight: 800; font-family: monospace; font-size: 0.85rem; color: #334155;">
                    <div>Rp ${formatRupiah(sisaHutang)}</div>
                    ${menungguApproval > 0 ? `
                        <div style="font-size: 0.7rem; font-weight: 600; color: #b45309; font-family: sans-serif; margin-top: 2px;">
                            Menunggu Verif: Rp ${formatRupiah(menungguApproval)}
                        </div>
                        <div style="font-size: 0.7rem; font-weight: 700; color: #0f172a; font-family: sans-serif;">
                            Sisa Bisa Dibayar: Rp ${formatRupiah(sisaTersedia)}
                        </div>
                    ` : ''}
                </td>
                <td style="text-align: right;">
                    ${isFullyPending ? `
                        <span style="display:inline-flex;align-items:center;gap:5px;padding:3px 9px;border-radius:9999px;font-size:0.725rem;font-weight:600;background:#fffbeb;color:#b45309;border:1px solid #fde68a;">
                            Menunggu Verifikasi
                        </span>
                    ` : `
                        <input type="hidden" name="allocations[${idx}][hutang_id]" value="${inv.hutang_id}">
                        <div class="fast-input-bayar-group">
                            <span style="font-size: 0.75rem; font-weight: 700; color: #64748b;">Rp</span>
                            <input type="number"
                                   step="1"
                                   min="0"
                                   max="${sisaTersedia}"
                                   name="allocations[${idx}][nominal_bayar]"
                                   id="nominal_bayar_${inv.hutang_id}"
                                   value="${initialNominal}"
                                   class="fast-nominal-input"
                                   placeholder="0">
                            <button type="button" class="btn-fast-100" onclick="payFullInvoice(${inv.hutang_id})" title="Bayar 100% Sisa Bisa Dibayar">
                                100%
                            </button>
                            <button type="button" class="btn-fast-clear" onclick="resetInvoiceRow(${inv.hutang_id})" title="Kosongkan">
                                &times;
                            </button>
                        </div>
                    `}
                </td>
            </tr>
        `;
    });

    html += `
        <tr id="invoicesEmptyState" style="display: none;">
            <td colspan="7" style="text-align: center; padding: 2rem 1rem; color: #64748b; font-weight: 600;">
                Tidak ada faktur tagihan yang cocok dengan pencarian.
            </td>
        </tr>
    `;

    tbody.innerHTML = html;

    // Clear preselected after first load so switching supplier doesn't reuse it
    if (window.appConfig) {
        window.appConfig.preselectedHutangId = null;
        window.appConfig.prefillAllocations = null;
    }

    const checkAllHead = document.getElementById('checkAllHead');
    if (checkAllHead) checkAllHead.checked = false;

    recalculatePaymentTotals();
}

/**
 * Filter Supplier di Panel Kiri
 */
function initSupplierSearch() {
    const input = document.getElementById('searchSupplierInput');
    if (!input) return;

    input.addEventListener('input', function () {
        const q = this.value.toLowerCase().trim();
        const items = document.querySelectorAll('.supplier-master-item');
        let visibleCount = 0;

        items.forEach(item => {
            const name = (item.getAttribute('data-name') || '').toLowerCase();
            if (!q || name.includes(q)) {
                item.style.display = 'block';
                visibleCount++;
            } else {
                item.style.display = 'none';
            }
        });

        const emptyMsg = document.getElementById('suppEmptySearch');
        if (emptyMsg) {
            emptyMsg.style.display = (visibleCount === 0 && items.length > 0) ? 'block' : 'none';
        }
    });
}

/**
 * 3. FILTER FAKTUR BERDASARKAN PENCARIAN
 */
function initInvoiceSearch() {
    const searchInput = document.getElementById('searchInvoiceInput');
    if (searchInput) {
        searchInput.addEventListener('input', filterInvoicesByQuery);
    }
}

function filterInvoicesByQuery() {
    const searchInput = document.getElementById('searchInvoiceInput');
    const q = searchInput ? searchInput.value.toLowerCase().trim() : '';

    const rows = document.querySelectorAll('.invoice-table-row');
    let visibleCount = 0;

    rows.forEach(row => {
        const rowText = row.textContent.toLowerCase();
        if (!q || rowText.includes(q)) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });

    const emptyRow = document.getElementById('invoicesEmptyState');
    if (emptyRow) {
        emptyRow.style.display = (visibleCount === 0 && rows.length > 0) ? '' : 'none';
    }

    recalculatePaymentTotals();
}

/**
 * 4. EVENT LISTENER TABEL FAKTUR & INPUT NOMINAL
 */
function initTableEvents() {
    const penerimaInput = document.getElementById('penerimaNamaInput');
    if (penerimaInput) {
        penerimaInput.addEventListener('input', function () {
            this.dataset.autoFilled = 'false';
        });
    }

    const tbody = document.getElementById('invoiceTableBody');
    if (!tbody) return;

    tbody.addEventListener('input', function (e) {
        if (e.target.matches('.fast-nominal-input')) {
            hideClientError();
            const row = e.target.closest('.invoice-table-row');
            const chk = row?.querySelector('.invoice-chk');
            const sisa = parseFloat(row?.getAttribute('data-sisa') || 0);
            let val = parseFloat(e.target.value || 0);

            if (val > sisa) {
                val = sisa;
                e.target.value = sisa;
            } else if (val < 0) {
                val = 0;
                e.target.value = 0;
            }

            if (chk) {
                chk.checked = (val > 0);
                row.classList.toggle('row-selected', val > 0);
            }

            e.target.classList.remove('is-invalid');
            document.querySelector('.detail-table-card')?.classList.remove('is-invalid');
            recalculatePaymentTotals();
        }
    });
}

function initHeadCheckbox() {
    const chkHead = document.getElementById('checkAllHead');
    if (chkHead) {
        chkHead.addEventListener('change', function () {
            if (this.checked) {
                selectAllVisibleInvoices();
            } else {
                clearAllInvoices();
            }
        });
    }
}

window.toggleInvoiceRow = function (hutangId) {
    hideClientError();
    const row = document.querySelector(`.invoice-table-row[data-hutang-id="${hutangId}"]`);
    const chk = document.getElementById(`chk_hutang_${hutangId}`);
    const input = document.getElementById(`nominal_bayar_${hutangId}`);
    if (!row || !chk || !input) return;

    if (chk.checked) {
        row.classList.add('row-selected');
        if (parseFloat(input.value || 0) <= 0) {
            const sisa = parseFloat(row.getAttribute('data-sisa') || 0);
            input.value = sisa;
        }
    } else {
        row.classList.remove('row-selected');
        input.value = 0;
    }

    recalculatePaymentTotals();
};

window.payFullInvoice = function (hutangId) {
    hideClientError();
    const row = document.querySelector(`.invoice-table-row[data-hutang-id="${hutangId}"]`);
    const chk = document.getElementById(`chk_hutang_${hutangId}`);
    const input = document.getElementById(`nominal_bayar_${hutangId}`);
    if (!row || !chk || !input) return;

    const sisa = parseFloat(row.getAttribute('data-sisa') || 0);
    input.value = sisa;
    chk.checked = true;
    row.classList.add('row-selected');

    recalculatePaymentTotals();
};

window.resetInvoiceRow = function (hutangId) {
    hideClientError();
    const row = document.querySelector(`.invoice-table-row[data-hutang-id="${hutangId}"]`);
    const chk = document.getElementById(`chk_hutang_${hutangId}`);
    const input = document.getElementById(`nominal_bayar_${hutangId}`);
    if (!row || !chk || !input) return;

    input.value = 0;
    chk.checked = false;
    row.classList.remove('row-selected');

    recalculatePaymentTotals();
};

window.selectAllVisibleInvoices = function () {
    hideClientError();
    document.querySelectorAll('.invoice-table-row').forEach(row => {
        if (row.style.display !== 'none') {
            const chk = row.querySelector('.invoice-chk');
            const input = row.querySelector('.fast-nominal-input');
            const sisa = parseFloat(row.getAttribute('data-sisa') || 0);

            if (chk && !chk.disabled && input && sisa > 0) {
                chk.checked = true;
                row.classList.add('row-selected');
                input.value = sisa;
            }
        }
    });

    const chkHead = document.getElementById('checkAllHead');
    if (chkHead) chkHead.checked = true;

    recalculatePaymentTotals();
};

window.clearAllInvoices = function () {
    hideClientError();
    document.querySelectorAll('.invoice-table-row').forEach(row => {
        if (row.style.display !== 'none') {
            const chk = row.querySelector('.invoice-chk');
            const input = row.querySelector('.fast-nominal-input');

            if (chk && input) {
                chk.checked = false;
                row.classList.remove('row-selected');
                input.value = 0;
            }
        }
    });

    const chkHead = document.getElementById('checkAllHead');
    if (chkHead) chkHead.checked = false;

    recalculatePaymentTotals();
};

/**
 * 5. HITUNG TOTAL & MONITORING SALDO KAS
 */
function recalculatePaymentTotals() {
    let totalBayar = 0;
    let countChecked = 0;

    document.querySelectorAll('.invoice-table-row').forEach(row => {
        const chk = row.querySelector('.invoice-chk');
        const input = row.querySelector('.fast-nominal-input');
        const nominal = parseFloat(input?.value || 0);

        if (chk && chk.checked && nominal > 0) {
            totalBayar += nominal;
            countChecked++;
        }
    });

    const biayaAdmin = Math.max(0, parseFloat(document.getElementById('inputBiayaAdmin')?.value || 0));
    const potongan = Math.max(0, parseFloat(document.getElementById('inputPotongan')?.value || 0));
    const pembulatan = parseFloat(document.getElementById('inputPembulatan')?.value || 0);
    const totalKasKeluar = Math.round((totalBayar + biayaAdmin - potongan + pembulatan) * 100) / 100;

    const elCount = document.getElementById('summaryCountInvoices');
    const elTotalFaktur = document.getElementById('summaryTotalFaktur');
    const elTotal = document.getElementById('summaryTotalBayar');
    const btnSubmit = document.getElementById('btnSubmitBayar');

    if (elCount) elCount.textContent = `${countChecked} Faktur`;
    if (elTotalFaktur) elTotalFaktur.textContent = 'Rp ' + formatRupiah(totalBayar);
    if (elTotal) elTotal.textContent = (totalKasKeluar < 0 ? '-' : '') + 'Rp ' + formatRupiah(Math.abs(totalKasKeluar));

    const select = document.getElementById('kasBankSelect');
    const opt = select?.options[select.selectedIndex];
    const saldoTersedia = parseFloat(opt?.getAttribute('data-saldo') || 0);
    const sisaSaldoSesudah = saldoTersedia - totalKasKeluar;

    const elSisaSaldo = document.getElementById('previewSaldoSesudah');
    const boxWarning = document.getElementById('boxSaldoWarning');

    if (elSisaSaldo) {
        elSisaSaldo.textContent = (sisaSaldoSesudah < 0 ? '-' : '') + 'Rp ' + formatRupiah(Math.abs(sisaSaldoSesudah));
        elSisaSaldo.style.color = (sisaSaldoSesudah < 0) ? '#dc2626' : '#0f172a';
    }

    if (boxWarning) {
        boxWarning.style.display = (totalKasKeluar > 0 && sisaSaldoSesudah < 0) ? 'inline-block' : 'none';
    }
}

/**
 * 6. VALIDASI INLINE MERAH & PERLINDUNGAN SUBMIT FORM (TANPA ALERT/CONFIRM)
 */
function syncMetodeBayarRequired() {
    const metodeSelect = document.getElementById('metodeBayarSelect');
    const refInput = document.getElementById('noReferensiBankInput');
    const refStar = document.getElementById('refRequiredStar');
    if (!metodeSelect) return;

    const isNonCash = metodeSelect.value !== 'CASH';
    if (refStar) {
        refStar.style.display = isNonCash ? 'inline' : 'none';
    }
    if (!isNonCash && refInput) {
        refInput.classList.remove('is-invalid');
    }
}

function initValidationListeners() {
    const fieldIds = [
        'kasBankSelect',
        'tglBayarInput',
        'metodeBayarSelect',
        'noReferensiBankInput',
        'inputBiayaAdmin',
        'inputPotongan',
        'inputPembulatan'
    ];

    fieldIds.forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        const evt = (el.tagName === 'SELECT' || el.type === 'date') ? 'change' : 'input';
        el.addEventListener(evt, function () {
            this.classList.remove('is-invalid');
            hideClientError();
            if (id === 'metodeBayarSelect') {
                syncMetodeBayarRequired();
            }
        });
    });

    const tbody = document.getElementById('invoiceTableBody');
    if (tbody) {
        tbody.addEventListener('change', function (e) {
            if (e.target.matches('.invoice-chk')) {
                document.querySelector('.detail-table-card')?.classList.remove('is-invalid');
                const row = e.target.closest('.invoice-table-row');
                row?.querySelector('.fast-nominal-input')?.classList.remove('is-invalid');
                hideClientError();
            }
        });
    }
}

function clearAllInvalidStates() {
    document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
}

function failValidation(message, invalidTargetEl, focusTargetEl) {
    showClientError(message);
    if (invalidTargetEl) {
        invalidTargetEl.classList.add('is-invalid');
        invalidTargetEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    if (focusTargetEl && typeof focusTargetEl.focus === 'function') {
        focusTargetEl.focus({ preventScroll: true });
    }
}

function showClientError(message) {
    const banner = document.getElementById('clientErrorBanner');
    const textEl = document.getElementById('clientErrorText');
    if (banner && textEl) {
        textEl.textContent = message;
        banner.style.display = 'block';
        banner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

function hideClientError() {
    const banner = document.getElementById('clientErrorBanner');
    if (banner) {
        banner.style.display = 'none';
    }
}

function initFormSubmitProtection() {
    const formBayar = document.getElementById('formBayarHutang');
    if (!formBayar) return;

    formBayar.addEventListener('submit', function (e) {
        const btnSubmit = document.getElementById('btnSubmitBayar');
        if (btnSubmit && btnSubmit.dataset.submitting === 'true') {
            e.preventDefault();
            return;
        }

        clearAllInvalidStates();
        hideClientError();

        // 1. Supplier wajib dipilih
        const supplierField = document.getElementById('supplierSelect') || document.getElementById('selectedSupplierId');
        const suppPanel = document.querySelector('.supp-directory-panel');
        const searchSuppInput = document.getElementById('searchSupplierInput');
        if (!supplierField || !supplierField.value) {
            e.preventDefault();
            failValidation(
                'Silakan pilih supplier terlebih dahulu sebelum menyimpan pembayaran.',
                suppPanel || supplierField,
                searchSuppInput || supplierField
            );
            return;
        }

        // 2. Akun Kas / Bank wajib dipilih
        const kasBankSelect = document.getElementById('kasBankSelect');
        if (!kasBankSelect || !kasBankSelect.value) {
            e.preventDefault();
            failValidation(
                'Silakan pilih akun kas / bank sumber pembayaran.',
                kasBankSelect,
                kasBankSelect
            );
            return;
        }

        // 3. Tanggal Bayar wajib diisi
        const tglBayarInput = document.getElementById('tglBayarInput');
        if (!tglBayarInput || !tglBayarInput.value) {
            e.preventDefault();
            failValidation(
                'Tanggal bayar wajib diisi.',
                tglBayarInput,
                tglBayarInput
            );
            return;
        }

        // 4. Jika metode bayar selain CASH, No. Referensi Bank / Giro wajib diisi
        const metodeBayarSelect = document.getElementById('metodeBayarSelect');
        const noRefInput = document.getElementById('noReferensiBankInput');
        const metodeVal = metodeBayarSelect ? metodeBayarSelect.value : 'TRANSFER';
        if (metodeVal !== 'CASH' && (!noRefInput || !noRefInput.value.trim())) {
            e.preventDefault();
            failValidation(
                `No. Referensi Bank / Giro wajib diisi untuk metode pembayaran ${metodeVal}.`,
                noRefInput,
                noRefInput
            );
            return;
        }

        // 5. Minimal 1 tagihan hutang dicentang, nominal > 0, dan tidak melebihi sisa hutang
        let totalBayar = 0;
        let countChecked = 0;
        let invalidRowError = null;

        document.querySelectorAll('.invoice-table-row').forEach(row => {
            if (invalidRowError) return;
            const chk = row.querySelector('.invoice-chk');
            const input = row.querySelector('.fast-nominal-input');
            const sisa = parseFloat(row.getAttribute('data-sisa') || 0);
            const nominal = parseFloat(input?.value || 0);

            if (chk && chk.checked) {
                if (isNaN(nominal) || nominal <= 0) {
                    invalidRowError = {
                        message: 'Nominal bayar pada tagihan yang dicentang harus lebih besar dari Rp 0.',
                        target: input
                    };
                    return;
                }
                if (nominal > sisa) {
                    invalidRowError = {
                        message: 'Nominal bayar tidak boleh melebihi sisa tagihan hutang.',
                        target: input
                    };
                    return;
                }
                totalBayar += nominal;
                countChecked++;
            }
        });

        if (invalidRowError) {
            e.preventDefault();
            failValidation(invalidRowError.message, invalidRowError.target, invalidRowError.target);
            return;
        }

        if (countChecked === 0 || totalBayar <= 0) {
            e.preventDefault();
            const tableCard = document.querySelector('.detail-table-card');
            const firstChk = document.querySelector('.invoice-chk') || document.getElementById('searchInvoiceInput');
            failValidation(
                'Pilih minimal satu tagihan hutang dengan nominal pembayaran lebih dari Rp 0.',
                tableCard,
                firstChk
            );
            return;
        }

        // 6. Total Kas Keluar Riil > 0 & tidak melebihi saldo berjalan (khususnya akun bertipe KAS)
        const biayaAdmin = Math.max(0, parseFloat(document.getElementById('inputBiayaAdmin')?.value || 0));
        const potongan = Math.max(0, parseFloat(document.getElementById('inputPotongan')?.value || 0));
        const pembulatan = parseFloat(document.getElementById('inputPembulatan')?.value || 0);
        const totalKasKeluar = Math.round((totalBayar + biayaAdmin - potongan + pembulatan) * 100) / 100;

        if (totalKasKeluar <= 0) {
            e.preventDefault();
            const inputPotongan = document.getElementById('inputPotongan');
            const adjPanel = document.getElementById('adjPanelAp');
            if (adjPanel) adjPanel.open = true;
            failValidation(
                'Total kas keluar riil setelah penyesuaian harus lebih besar dari Rp 0.',
                inputPotongan,
                inputPotongan
            );
            return;
        }

        const opt = kasBankSelect.options[kasBankSelect.selectedIndex];
        const saldoTersedia = parseFloat(opt?.getAttribute('data-saldo') || 0);
        const tipeAkun = (opt?.getAttribute('data-tipe') || '').toUpperCase();
        if (saldoTersedia - totalKasKeluar < 0) {
            e.preventDefault();
            const msg = tipeAkun === 'KAS'
                ? 'Saldo akun KAS tidak mencukupi untuk total kas keluar riil ini.'
                : 'Saldo rekening kas/bank tidak mencukupi untuk total kas keluar riil ini.';
            failValidation(msg, kasBankSelect, kasBankSelect);
            return;
        }

        // Disable baris yang tidak dicentang agar tidak ikut terkirim
        document.querySelectorAll('.invoice-table-row').forEach(row => {
            const chk = row.querySelector('.invoice-chk');
            const input = row.querySelector('.fast-nominal-input');
            const hiddenId = row.querySelector('input[type="hidden"][name*="hutang_id"]');
            const nominal = parseFloat(input?.value || 0);

            if (!chk || !chk.checked || nominal <= 0) {
                if (input) input.disabled = true;
                if (hiddenId) hiddenId.disabled = true;
            }
        });

        if (btnSubmit) {
            btnSubmit.dataset.submitting = 'true';
            btnSubmit.disabled = true;
            btnSubmit.textContent = 'Menyimpan...';
        }
    });
}

/**
 * 7. HELPER
 */
function formatRupiah(num) {
    return Math.round(num || 0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return text.toString().replace(/[&<>"']/g, m => map[m]);
}
