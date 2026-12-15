/**
 * RETUR PENJUALAN - CREATE JAVASCRIPT
 * ERP PT Mirasa Food Industry
 */

document.addEventListener('DOMContentLoaded', function () {
    const returForm = document.getElementById('returCreateForm');

    initSourceChannelPills();
    initSearchableSoPicker();
    initTindakanPills();

    // Inisialisasi listener pada baris yang sudah ada saat load
    bindAllRowEvents();
    calculateTotals();

    // Auto-save & restore draft (khusus mode Create)
    initReturPenjualanDraft();

    // Form submit check
    if (returForm) {
        returForm.addEventListener('submit', function (e) {
            let totalQty = 0;
            const qtyInputs = document.querySelectorAll('.qty-retur-input');
            qtyInputs.forEach(inp => {
                totalQty += parseFloat(inp.value || 0);
            });

            if (totalQty <= 0) {
                e.preventDefault();
                if (typeof window.showErpToast === 'function') {
                    window.showErpToast({
                        type: 'error',
                        title: 'Terdapat 1 data yang belum lengkap:',
                        items: ['Minimal 1 item harus memiliki Qty Retur lebih dari 0.'],
                        duration: 7000
                    });
                }
                return;
            }
            clearReturPenjualanDraftStorage();
        });
    }
});

let soPickerFiltered = [];
let soPickerActiveIdx = -1;

function initSourceChannelPills() {
    const group = document.getElementById('sourceChannelPillGroup');
    if (!group) return;

    const channelConfig = {
        PO: {
            label: 'Dokumen PO Penjualan (SO Terkirim) <span style="color: #dc2626;">*</span>',
            placeholder: 'Cari No. SO, Customer, Faktur, Tanggal...',
            colHeader: 'Produk Jadi (FG) & Batch',
            kpiSub: 'Retur PO Penjualan',
        },
        DIRECT: {
            label: 'Dokumen Penjualan Langsung (PJL) <span style="color: #dc2626;">*</span>',
            placeholder: 'Cari No. PJL, Customer, Faktur, Tanggal...',
            colHeader: 'Produk Jadi (FG) & Batch',
            kpiSub: 'Retur Penjualan Langsung',
        },
        BAHAN_PENOLONG: {
            label: 'Dokumen Bahan Penolong (JBP) <span style="color: #dc2626;">*</span>',
            placeholder: 'Cari No. JBP, Customer, Faktur, Tanggal...',
            colHeader: 'Bahan Penolong / Bumbu & Batch',
            kpiSub: 'Retur Bahan Penolong',
        },
    };

    const syncChannelUi = (channel, resetSelection) => {
        window.activeReturChannel = channel;
        group.querySelectorAll('.rt-pill-label').forEach(lbl => {
            const r = lbl.querySelector('input[type="radio"]');
            lbl.classList.toggle('is-active', Boolean(r && r.checked));
        });

        const cfg = channelConfig[channel] || channelConfig.PO;
        const fieldLbl = document.getElementById('soPickerFieldLabel');
        const searchInput = document.getElementById('soSearchInput');
        const colHeader = document.getElementById('colProductHeader');
        const kpiSub = document.getElementById('topLiveChannelLabel');
        const countPill = document.getElementById('soPickerCountPill');

        if (fieldLbl) fieldLbl.innerHTML = cfg.label;
        if (searchInput) searchInput.placeholder = cfg.placeholder;
        if (colHeader) colHeader.textContent = cfg.colHeader;
        if (kpiSub) kpiSub.textContent = cfg.kpiSub;

        const allSos = Array.isArray(window.returEligibleSos) ? window.returEligibleSos : [];
        const channelCount = allSos.filter(s => (s.channel || 'PO') === channel).length;
        if (countPill) countPill.textContent = `${channelCount} Dok`;

        if (resetSelection && !window.returIsEditMode) {
            const currentId = document.getElementById('so_id')?.value;
            if (currentId) {
                window.clearSelectedSo();
            } else {
                const dropdown = document.getElementById('soPickerDropdown');
                if (dropdown) dropdown.style.display = 'none';
            }
        }
    };

    group.querySelectorAll('input[type="radio"]').forEach(radio => {
        radio.addEventListener('change', function () {
            if (this.checked) {
                syncChannelUi(this.value, true);
            }
        });
    });

    const initialChecked = group.querySelector('input[type="radio"]:checked');
    syncChannelUi(initialChecked ? initialChecked.value : (window.activeReturChannel || 'PO'), false);
}

function initSearchableSoPicker() {
    const searchInput = document.getElementById('soSearchInput');
    const dropdown = document.getElementById('soPickerDropdown');
    const wrap = document.getElementById('soPickerWrap');
    if (!searchInput || !dropdown || window.returIsEditMode) return;

    const allSos = Array.isArray(window.returEligibleSos) ? window.returEligibleSos : [];

    const renderList = (query) => {
        const activeChannel = window.activeReturChannel || 'PO';
        const channelSos = allSos.filter(so => (so.channel || 'PO') === activeChannel);
        const terms = (query || '').trim().toLowerCase().split(/\s+/).filter(Boolean);
        const payLabelMap = {
            LUNAS: { text: 'Lunas', cls: 'is-lunas' },
            SEBAGIAN: { text: 'Sebagian', cls: 'is-partial' },
            BELUM_LUNAS: { text: 'Belum Lunas', cls: 'is-unpaid' },
            BELUM_FAKTUR: { text: 'Belum Faktur', cls: 'is-nofaktur' },
        };

        soPickerFiltered = channelSos.filter(so => {
            if (terms.length === 0) return true;
            const payTxt = (payLabelMap[so.pay_status]?.text || '').toLowerCase();
            const hay = `${so.so_no} ${so.customer_nm} ${so.so_tgl} ${so.faktur_no} ${so.surat_jalan_no} ${so.status_cd} ${payTxt}`.toLowerCase();
            return terms.every(t => hay.includes(t));
        });

        const countPill = document.getElementById('soPickerCountPill');
        if (countPill) countPill.textContent = `${soPickerFiltered.length} Dok`;

        soPickerActiveIdx = soPickerFiltered.length > 0 ? 0 : -1;

        if (soPickerFiltered.length === 0) {
            dropdown.innerHTML = `<div class="rt-so-empty">Tidak ditemukan dokumen SO yang cocok dengan pencarian Anda.</div>`;
        } else {
            const visible = soPickerFiltered.slice(0, 60);
            dropdown.innerHTML = visible.map((so, idx) => {
                const metaParts = [`Tgl: ${so.so_tgl}`];
                if (so.faktur_no) metaParts.push(`Faktur: ${so.faktur_no}`);
                if (so.surat_jalan_no) metaParts.push(`SJ: ${so.surat_jalan_no}`);
                const payMeta = payLabelMap[so.pay_status] || payLabelMap.BELUM_FAKTUR;
                return `
                    <div class="rt-so-option ${idx === 0 ? 'is-active' : ''}" role="option" data-so-idx="${idx}">
                        <div class="rt-so-opt-left">
                            <div>
                                <span class="rt-so-opt-no">${escapeHtmlRetur(so.so_no)}</span>
                                <span class="rt-so-opt-cust">${escapeHtmlRetur(so.customer_nm)}</span>
                            </div>
                            <div class="rt-so-opt-meta">${escapeHtmlRetur(metaParts.join(' • '))}</div>
                        </div>
                        <span class="rt-so-opt-status ${payMeta.cls}">${payMeta.text}</span>
                    </div>
                `;
            }).join('') + (soPickerFiltered.length > 60
                ? `<div class="rt-so-empty">Menampilkan 60 dari ${soPickerFiltered.length} SO. Ketik kata kunci lebih spesifik untuk mempersempit hasil.</div>`
                : '');

            dropdown.querySelectorAll('.rt-so-option').forEach(el => {
                el.addEventListener('mousedown', function (e) {
                    e.preventDefault();
                    const i = parseInt(this.dataset.soIdx, 10);
                    if (!isNaN(i) && soPickerFiltered[i]) {
                        selectSoOption(soPickerFiltered[i]);
                    }
                });
            });
        }
        dropdown.style.display = 'block';
    };

    const updateHighlight = () => {
        const opts = dropdown.querySelectorAll('.rt-so-option');
        opts.forEach((el, i) => {
            el.classList.toggle('is-active', i === soPickerActiveIdx);
            if (i === soPickerActiveIdx) {
                el.scrollIntoView({ block: 'nearest' });
            }
        });
    };

    searchInput.addEventListener('focus', () => renderList(searchInput.value));
    searchInput.addEventListener('input', () => renderList(searchInput.value));
    searchInput.addEventListener('keydown', function (e) {
        const opts = dropdown.querySelectorAll('.rt-so-option');
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (dropdown.style.display === 'none') {
                renderList(searchInput.value);
                return;
            }
            if (opts.length > 0) {
                soPickerActiveIdx = (soPickerActiveIdx + 1) % opts.length;
                updateHighlight();
            }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (opts.length > 0) {
                soPickerActiveIdx = (soPickerActiveIdx - 1 + opts.length) % opts.length;
                updateHighlight();
            }
        } else if (e.key === 'Enter') {
            if (dropdown.style.display !== 'none' && soPickerActiveIdx >= 0 && soPickerFiltered[soPickerActiveIdx]) {
                e.preventDefault();
                selectSoOption(soPickerFiltered[soPickerActiveIdx]);
            }
        } else if (e.key === 'Escape') {
            dropdown.style.display = 'none';
        }
    });

    document.addEventListener('click', function (e) {
        if (wrap && !wrap.contains(e.target)) {
            dropdown.style.display = 'none';
        }
    });
}

function selectSoOption(so) {
    const hiddenInput = document.getElementById('so_id');
    const searchWrap = document.getElementById('soPickerSearchWrap');
    const selectedCard = document.getElementById('soSelectedCard');
    const selectedNo = document.getElementById('soSelectedNo');
    const selectedMeta = document.getElementById('soSelectedMeta');
    const dropdown = document.getElementById('soPickerDropdown');
    const searchInput = document.getElementById('soSearchInput');

    if (hiddenInput) hiddenInput.value = so.so_id;
    if (selectedNo) selectedNo.textContent = so.so_no;
    if (selectedMeta) selectedMeta.textContent = ` — ${so.customer_nm} (${so.so_tgl})`;
    if (searchWrap) searchWrap.style.display = 'none';
    if (dropdown) dropdown.style.display = 'none';
    if (selectedCard) selectedCard.style.display = 'flex';
    if (searchInput) {
        searchInput.value = '';
        searchInput.classList.remove('po-input-error');
        const prevErr = searchInput.closest('.rt-so-picker-wrap')?.querySelector('.po-field-error-msg');
        if (prevErr) prevErr.remove();
    }

    loadSoData(so.so_id);
    scheduleDraftSave();
}

window.clearSelectedSo = function () {
    if (window.returIsEditMode) return;
    const hiddenInput = document.getElementById('so_id');
    const searchWrap = document.getElementById('soPickerSearchWrap');
    const selectedCard = document.getElementById('soSelectedCard');
    const searchInput = document.getElementById('soSearchInput');
    const sjInput = document.getElementById('infoSjNo');
    const fakturInput = document.getElementById('infoFakturNo');

    if (hiddenInput) hiddenInput.value = '';
    if (selectedCard) selectedCard.style.display = 'none';
    if (searchWrap) searchWrap.style.display = 'flex';
    if (sjInput) sjInput.value = '-';
    if (fakturInput) fakturInput.value = '-';

    clearSoDetails();

    if (searchInput) {
        searchInput.value = '';
        searchInput.focus();
    }
};

function escapeHtmlRetur(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function initTindakanPills() {
    const group = document.getElementById('tindakanPillGroup');
    if (!group) return;

    const subtextMap = {
        POTONG_TAGIHAN: 'Potong tagihan faktur / piutang otomatis',
        TUKAR_GULING: 'Buka antrean kirim barang pengganti otomatis',
        REFUND_TUNAI: 'Menunggu pencairan dana refund (BKK)',
    };

    const syncActive = () => {
        let activeVal = 'POTONG_TAGIHAN';
        group.querySelectorAll('.rt-pill-label').forEach(lbl => {
            const radio = lbl.querySelector('input[type="radio"]');
            const checked = Boolean(radio && radio.checked);
            lbl.classList.toggle('is-active', checked);
            if (checked && radio) activeVal = radio.value;
        });
        const subEl = document.getElementById('totalActionSubtext');
        if (subEl) subEl.textContent = subtextMap[activeVal] || subtextMap.POTONG_TAGIHAN;
    };

    group.querySelectorAll('input[type="radio"]').forEach(radio => {
        radio.addEventListener('change', syncActive);
    });
    syncActive();
}

function loadSoData(soId) {
    const itemsTbody = document.getElementById('returItemsTbody');

    fetch(`/penjualan/retur/so-data/${soId}`)
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success' && res.data) {
                const data = res.data;

                const sjInput = document.getElementById('infoSjNo');
                if (sjInput) sjInput.value = data.sj_no || '-';
                const fakturInput = document.getElementById('infoFakturNo');
                if (fakturInput) fakturInput.value = data.faktur_no || '-';

                // Sinkronkan status piutang & dana terbayar SO untuk guard POTONG_TAGIHAN & REFUND_TUNAI
                const sisaPiutang = parseFloat(data.sisa_piutang_so || 0);
                const isLunas = Boolean(data.is_faktur_lunas) || sisaPiutang <= 0.01;
                const totalDibayar = parseFloat(data.total_dibayar_so || 0);
                const canRefund = Boolean(data.can_refund_tunai) && totalDibayar > 0.01;

                window.currentSoSisaPiutang = sisaPiutang;
                window.currentSoIsLunas = isLunas;
                window.currentSoTotalDibayar = totalDibayar;
                window.currentSoCanRefund = canRefund;

                const pillPotong = document.getElementById('pillPotongTagihan');
                const pillTukar = document.getElementById('pillTukarGuling');
                const pillRefund = document.getElementById('pillRefundTunai');

                if (pillPotong) {
                    const radioPotong = pillPotong.querySelector('input[type="radio"]');
                    if (radioPotong) {
                        radioPotong.disabled = isLunas;
                        pillPotong.classList.toggle('is-disabled', isLunas);
                        if (isLunas && radioPotong.checked && pillTukar) {
                            const radioTukar = pillTukar.querySelector('input[type="radio"]');
                            if (radioTukar) {
                                radioTukar.checked = true;
                                radioTukar.dispatchEvent(new Event('change'));
                            }
                        }
                    }
                }

                if (pillRefund) {
                    const radioRefund = pillRefund.querySelector('input[type="radio"]');
                    if (radioRefund) {
                        radioRefund.disabled = !canRefund;
                        pillRefund.classList.toggle('is-disabled', !canRefund);
                        if (!canRefund && radioRefund.checked) {
                            const fallbackTarget = !isLunas && pillPotong ? pillPotong : pillTukar;
                            const fallbackRadio = fallbackTarget?.querySelector('input[type="radio"]');
                            if (fallbackRadio) {
                                fallbackRadio.checked = true;
                                fallbackRadio.dispatchEvent(new Event('change'));
                            }
                        }
                    }
                }

                const billingBox = document.getElementById('returBillingStatusBox');
                const billingText = document.getElementById('returBillingStatusText');
                if (billingBox && billingText) {
                    billingBox.classList.remove('is-hidden', 'is-warning', 'is-neutral');
                    if (isLunas) {
                        billingBox.classList.add('is-warning');
                        billingText.innerHTML = `Faktur <strong>${escapeHtmlRetur(data.so_no)}</strong> sudah <strong>LUNAS</strong> (terbayar Rp ${Math.round(totalDibayar).toLocaleString('id-ID')}). Metode Potong Tagihan dinonaktifkan — gunakan <strong>Kirim Ulang (Replace)</strong> atau <strong>Refund Tunai / Transfer</strong>.`;
                    } else if (!canRefund) {
                        billingBox.classList.add('is-neutral');
                        billingText.innerHTML = `Pelanggan: <strong>${escapeHtmlRetur(data.customer_nm)}</strong> &bull; Sisa Piutang: <strong>Rp ${Math.round(sisaPiutang).toLocaleString('id-ID')}</strong> &bull; Belum ada pembayaran masuk (Rp 0), sehingga <strong>Refund Tunai</strong> dinonaktifkan.`;
                    } else {
                        billingBox.classList.add('is-neutral');
                        billingText.innerHTML = `Pelanggan: <strong>${escapeHtmlRetur(data.customer_nm)}</strong> &bull; Sisa Piutang: <strong>Rp ${Math.round(sisaPiutang).toLocaleString('id-ID')}</strong> &bull; Dana Tersedia untuk Refund: <strong>Rp ${Math.round(totalDibayar).toLocaleString('id-ID')}</strong>.`;
                    }
                }

                const badgeCount = document.getElementById('badgeItemCount');
                if (badgeCount) {
                    badgeCount.textContent = `(${(data.items || []).length} item)`;
                }

                // Render Table Items
                itemsTbody.innerHTML = '';
                if (data.items && data.items.length > 0) {
                    data.items.forEach((item, idx) => {
                        const tr = document.createElement('tr');
                        tr.className = 'retur-item-row';
                        tr.dataset.sodtlId = item.sodtl_id;
                        tr.dataset.price = item.effective_price;
                        tr.dataset.max = item.max_returnable;

                        tr.innerHTML = `
                            <td style="text-align: center; color: #64748b; font-weight: 600;">${idx + 1}</td>
                            <td>
                                <div style="font-weight: 600; color: #0f172a; font-size: 0.825rem;">${escapeHtmlRetur(item.barang_nm)}</div>
                                <div style="display: flex; align-items: center; gap: 0.45rem; margin-top: 4px; flex-wrap: wrap;">
                                    <span style="font-size: 0.7rem; color: #64748b; font-weight: 600;">${escapeHtmlRetur(item.barang_cd)}</span>
                                    <input type="hidden" name="items[${idx}][sodtl_id]" value="${item.sodtl_id}">
                                    <input type="text" name="items[${idx}][batch_no]"
                                           class="rt-batch-input"
                                           value="${escapeHtmlRetur(item.batch_no || '')}"
                                           placeholder="No. Batch"
                                           title="Nomor Batch / Kode Produksi">
                                </div>
                            </td>
                            <td class="rt-num-cell" style="color: #475569;">${Number(item.kirim_qty || 0).toLocaleString('id-ID')}</td>
                            <td class="rt-num-cell" style="color: #059669; font-weight: 700;">${Number(item.max_returnable || 0).toLocaleString('id-ID')}</td>
                            <td>
                                <input type="number" step="any" min="0" max="${item.max_returnable}"
                                       name="items[${idx}][qty_retur]"
                                       class="rt-qty-input qty-retur-input"
                                       value="0"
                                       data-idx="${idx}">
                            </td>
                            <td style="text-align: center; color: #475569; font-size: 0.78rem;">${escapeHtmlRetur(item.satuan_nm)}</td>
                            <td class="rt-num-cell" style="color: #475569;">${escapeHtmlRetur(item.formatted_price)}</td>
                            <td>
                                <div class="rt-disp-segment">
                                    <label class="rt-disp-pill is-simpan">
                                        <input type="radio" name="items[${idx}][perlakuan_cd]" value="MASUK_PERSEDIAAN" checked class="disposisi-radio" data-idx="${idx}">
                                        <span>Masuk Stok</span>
                                    </label>
                                    <label class="rt-disp-pill">
                                        <input type="radio" name="items[${idx}][perlakuan_cd]" value="DIMUSNAHKAN" class="disposisi-radio" data-idx="${idx}">
                                        <span>Musnahkan</span>
                                    </label>
                                </div>
                            </td>
                            <td class="rt-num-cell row-subtotal" style="font-weight: 700; color: #0f172a;">Rp 0</td>
                        `;
                        itemsTbody.appendChild(tr);
                    });
                    bindAllRowEvents();
                    applyPendingDraftItems();
                } else {
                    itemsTbody.innerHTML = `<tr><td colspan="9" style="text-align: center; padding: 2.5rem 1rem; color: #94a3b8; font-size: 0.825rem;">Tidak ada item terkirim pada dokumen pesanan ini.</td></tr>`;
                }
                calculateTotals();
            } else {
                if (typeof window.showErpToast === 'function') {
                    window.showErpToast({ type: 'error', title: 'Gagal memuat dokumen', items: [res.message || 'Gagal mengambil rincian data SO.'], duration: 5000 });
                }
            }
        })
        .catch(err => {
            console.error('Error fetching SO data:', err);
            if (typeof window.showErpToast === 'function') {
                window.showErpToast({ type: 'error', title: 'Kesalahan Jaringan', items: ['Terjadi kesalahan saat memuat data pesanan.'], duration: 5000 });
            }
        });
}

function clearSoDetails() {
    window.currentSoSisaPiutang = null;
    window.currentSoIsLunas = false;
    window.currentSoTotalDibayar = null;
    window.currentSoCanRefund = true;

    const pillPotong = document.getElementById('pillPotongTagihan');
    if (pillPotong) {
        const radioPotong = pillPotong.querySelector('input[type="radio"]');
        if (radioPotong) radioPotong.disabled = false;
        pillPotong.classList.remove('is-disabled');
    }

    const pillRefund = document.getElementById('pillRefundTunai');
    if (pillRefund) {
        const radioRefund = pillRefund.querySelector('input[type="radio"]');
        if (radioRefund) radioRefund.disabled = false;
        pillRefund.classList.remove('is-disabled');
    }

    const billingBox = document.getElementById('returBillingStatusBox');
    if (billingBox) {
        billingBox.classList.remove('is-warning', 'is-neutral');
        billingBox.classList.add('is-hidden');
    }

    const badgeCount = document.getElementById('badgeItemCount');
    if (badgeCount) badgeCount.textContent = '(0 item)';

    const itemsTbody = document.getElementById('returItemsTbody');
    if (itemsTbody) {
        itemsTbody.innerHTML = `<tr><td colspan="9" style="text-align: center; padding: 2.5rem 1rem; color: #94a3b8; font-size: 0.825rem;">Pilih Dokumen Pesanan (SO Terkirim) pada panel di atas untuk memuat rincian barang yang dapat diretur.</td></tr>`;
    }
    calculateTotals();
}

function bindAllRowEvents() {
    const rows = document.querySelectorAll('.retur-item-row');
    rows.forEach(row => {
        const qtyInput = row.querySelector('.qty-retur-input');
        const radios = row.querySelectorAll('.disposisi-radio');

        if (qtyInput) {
            qtyInput.addEventListener('input', function () {
                const max = parseFloat(row.dataset.max || 0);
                let val = parseFloat(this.value || 0);
                if (val > max) {
                    if (typeof window.showErpToast === 'function') {
                        window.showErpToast({
                            type: 'error',
                            title: 'Qty Retur Melebihi Batas',
                            items: [`Kuantitas retur (${val}) melebihi sisa maksimal yang dapat diretur (${max}).`],
                            duration: 5000
                        });
                    }
                    this.value = max;
                    val = max;
                }
                const price = parseFloat(row.dataset.price || 0);
                const subtotal = Math.round(val * price);
                const subtotalCell = row.querySelector('.row-subtotal');
                if (subtotalCell) {
                    subtotalCell.textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
                }
                calculateTotals();
            });
        }

        radios.forEach(r => {
            r.addEventListener('change', function () {
                row.querySelectorAll('.rt-disp-pill').forEach(lbl => {
                    lbl.classList.remove('is-simpan', 'is-musnah');
                });
                const parentLbl = this.closest('.rt-disp-pill');
                if (parentLbl) {
                    parentLbl.classList.add(this.value === 'DIMUSNAHKAN' ? 'is-musnah' : 'is-simpan');
                }
                calculateTotals();
            });
        });
    });
}

function calculateTotals() {
    let totQtyRetur = 0;
    let totQtyMasuk = 0;
    let totQtyMusnah = 0;
    let totNilai = 0;
    let activeItemRows = 0;

    const rows = document.querySelectorAll('.retur-item-row');
    rows.forEach(row => {
        const qtyInput = row.querySelector('.qty-retur-input');
        const qty = parseFloat(qtyInput?.value || 0);
        const price = parseFloat(row.dataset.price || 0);

        if (qty > 0) {
            activeItemRows += 1;
            totQtyRetur += qty;
            totNilai += (qty * price);

            const selectedRadio = row.querySelector('.disposisi-radio:checked');
            const disposisi = selectedRadio ? selectedRadio.value : 'MASUK_PERSEDIAAN';

            if (disposisi === 'DIMUSNAHKAN') {
                totQtyMusnah += qty;
            } else {
                totQtyMasuk += qty;
            }
        }
    });

    // Update Table Footer Bar
    const footerCount = document.getElementById('footerItemCount');
    const footerSub = document.getElementById('footerSubtotalVal');
    if (footerCount) footerCount.textContent = `${activeItemRows} Item`;
    if (footerSub) footerSub.textContent = 'Rp ' + Math.round(totNilai).toLocaleString('id-ID');

    // Update Display Elements
    const dispQtyRetur = document.getElementById('dispTotQtyRetur');
    const dispQtyMasuk = document.getElementById('dispTotQtyMasuk');
    const dispQtyMusnah = document.getElementById('dispTotQtyMusnah');
    const dispTotNilai = document.getElementById('dispTotNilai');
    const warningMusnahBanner = document.getElementById('musnahWarningBanner');

    if (dispQtyRetur) dispQtyRetur.textContent = totQtyRetur.toLocaleString('id-ID') + ' Karton';
    if (dispQtyMasuk) dispQtyMasuk.textContent = totQtyMasuk.toLocaleString('id-ID') + ' Karton';
    if (dispQtyMusnah) dispQtyMusnah.textContent = totQtyMusnah.toLocaleString('id-ID') + ' Karton';
    if (dispTotNilai) dispTotNilai.textContent = 'Rp ' + Math.round(totNilai).toLocaleString('id-ID');

    // Update Top Live KPI Widget
    const topLiveReturTotal = document.getElementById('topLiveReturTotal');
    const topLiveQtyRetur = document.getElementById('topLiveQtyRetur');
    if (topLiveReturTotal) topLiveReturTotal.textContent = 'Rp ' + Math.round(totNilai).toLocaleString('id-ID');
    if (topLiveQtyRetur) topLiveQtyRetur.textContent = totQtyRetur.toLocaleString('id-ID') + ' Karton';

    if (warningMusnahBanner) {
        if (totQtyMusnah > 0) {
            warningMusnahBanner.style.display = 'block';
            document.getElementById('countMusnahText').textContent = totQtyMusnah.toLocaleString('id-ID');
        } else {
            warningMusnahBanner.style.display = 'none';
        }
    }
}

/* ══════════════════════════════════════════════════════════════════════════
   AUTO-SAVE & RESTORE DRAFT (LOCALSTORAGE — KHUSUS MODE CREATE)
   ══════════════════════════════════════════════════════════════════════════ */
const RETUR_PENJUALAN_DRAFT_KEY = 'erp_retur_penjualan_draft_v1';
let pendingDraftItemsMap = null;
let draftSaveTimer = null;

function clearReturPenjualanDraftStorage() {
    try {
        localStorage.removeItem(RETUR_PENJUALAN_DRAFT_KEY);
    } catch (e) {}
    const badge = document.getElementById('returDraftBadge');
    if (badge) badge.style.display = 'none';
}

function saveReturPenjualanDraft() {
    if (window.returIsEditMode) return;
    const form = document.getElementById('returCreateForm');
    if (!form) return;

    const soId = document.getElementById('so_id')?.value || '';
    const alasan = document.getElementById('alasan_txt')?.value || '';
    const items = {};
    let hasItemInput = false;

    document.querySelectorAll('.retur-item-row').forEach(row => {
        const sodtlId = row.dataset.sodtlId;
        if (!sodtlId) return;
        const qty = parseFloat(row.querySelector('.qty-retur-input')?.value || 0);
        const batch = row.querySelector('input[name*="[batch_no]"]')?.value || '';
        const perlakuan = row.querySelector('.disposisi-radio:checked')?.value || 'MASUK_PERSEDIAAN';
        const kondisi = row.querySelector('select[name*="[kondisi_cd]"]')?.value || 'RUSAK_KEMASAN';
        if (qty > 0) hasItemInput = true;
        items[sodtlId] = { qty, batch, perlakuan, kondisi };
    });

    if (!soId && !alasan.trim() && !hasItemInput) {
        clearReturPenjualanDraftStorage();
        return;
    }

    const payload = {
        source_channel: window.activeReturChannel || 'PO',
        so_id: soId,
        tindakan_cd: form.querySelector('input[name="tindakan_cd"]:checked')?.value || 'POTONG_TAGIHAN',
        gudang_id: document.getElementById('gudang_id')?.value || '',
        retur_tgl: document.getElementById('retur_tgl')?.value || '',
        alasan_txt: alasan,
        items: items,
        saved_at: Date.now(),
    };

    try {
        localStorage.setItem(RETUR_PENJUALAN_DRAFT_KEY, JSON.stringify(payload));
        const badge = document.getElementById('returDraftBadge');
        if (badge) badge.style.display = 'inline-flex';
    } catch (e) {}
}

function scheduleDraftSave() {
    if (window.returIsEditMode) return;
    clearTimeout(draftSaveTimer);
    draftSaveTimer = setTimeout(saveReturPenjualanDraft, 350);
}

function applyPendingDraftItems() {
    if (!pendingDraftItemsMap) return;
    const map = pendingDraftItemsMap;
    pendingDraftItemsMap = null;

    document.querySelectorAll('.retur-item-row').forEach(row => {
        const sodtlId = row.dataset.sodtlId;
        const saved = sodtlId ? map[sodtlId] : null;
        if (!saved) return;

        const qtyInput = row.querySelector('.qty-retur-input');
        if (qtyInput && typeof saved.qty !== 'undefined') {
            const max = parseFloat(row.dataset.max || 0);
            const clamped = Math.min(max, Math.max(0, parseFloat(saved.qty) || 0));
            qtyInput.value = clamped;
            const price = parseFloat(row.dataset.price || 0);
            const subCell = row.querySelector('.row-subtotal');
            if (subCell) subCell.textContent = 'Rp ' + Math.round(clamped * price).toLocaleString('id-ID');
        }

        const batchInput = row.querySelector('input[name*="[batch_no]"]');
        if (batchInput && saved.batch) batchInput.value = saved.batch;

        if (saved.perlakuan) {
            const radio = row.querySelector(`.disposisi-radio[value="${saved.perlakuan}"]`);
            if (radio) {
                radio.checked = true;
                radio.dispatchEvent(new Event('change'));
            }
        }

        const condSel = row.querySelector('select[name*="[kondisi_cd]"]');
        if (condSel && saved.kondisi) condSel.value = saved.kondisi;
    });

    calculateTotals();
}

function initReturPenjualanDraft() {
    if (window.returIsEditMode) return;
    const form = document.getElementById('returCreateForm');
    if (!form) return;

    // Pasang listener auto-save pada seluruh input form
    form.addEventListener('input', scheduleDraftSave);
    form.addEventListener('change', scheduleDraftSave);

    // Jangan timpa jika halaman dibuka dengan query ?so_id=... langsung dari detail SO
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('so_id')) return;

    let raw = null;
    try {
        raw = localStorage.getItem(RETUR_PENJUALAN_DRAFT_KEY);
    } catch (e) {}
    if (!raw) return;

    let draft = null;
    try {
        draft = JSON.parse(raw);
    } catch (e) {
        clearReturPenjualanDraftStorage();
        return;
    }
    if (!draft || typeof draft !== 'object') return;

    // Pulihkan saluran sumber
    if (draft.source_channel) {
        const chRadio = form.querySelector(`input[name="source_channel"][value="${draft.source_channel}"]`);
        if (chRadio && !chRadio.disabled) {
            chRadio.checked = true;
            chRadio.dispatchEvent(new Event('change'));
        }
    }

    // Pulihkan field header
    if (draft.gudang_id) {
        const gdg = document.getElementById('gudang_id');
        if (gdg) gdg.value = draft.gudang_id;
    }
    if (draft.retur_tgl) {
        const tgl = document.getElementById('retur_tgl');
        if (tgl) tgl.value = draft.retur_tgl;
    }
    if (typeof draft.alasan_txt === 'string') {
        const al = document.getElementById('alasan_txt');
        if (al) al.value = draft.alasan_txt;
    }
    if (draft.tindakan_cd) {
        const tdRadio = form.querySelector(`input[name="tindakan_cd"][value="${draft.tindakan_cd}"]`);
        if (tdRadio && !tdRadio.disabled) {
            tdRadio.checked = true;
            tdRadio.dispatchEvent(new Event('change'));
        }
    }

    // Pulihkan SO terpilih beserta rincian item
    if (draft.so_id) {
        const allSos = Array.isArray(window.returEligibleSos) ? window.returEligibleSos : [];
        const matchedSo = allSos.find(s => String(s.so_id) === String(draft.so_id));
        if (matchedSo) {
            pendingDraftItemsMap = draft.items || null;
            selectSoOption(matchedSo);
        }
    }

    const banner = document.getElementById('returDraftRestoreBanner');
    const badge = document.getElementById('returDraftBadge');
    if (banner) banner.style.display = 'flex';
    if (badge) badge.style.display = 'inline-flex';
}

window.discardReturPenjualanDraft = function () {
    clearReturPenjualanDraftStorage();
    const banner = document.getElementById('returDraftRestoreBanner');
    if (banner) banner.style.display = 'none';

    const al = document.getElementById('alasan_txt');
    if (al) al.value = '';

    if (typeof window.clearSelectedSo === 'function') {
        window.clearSelectedSo();
    }
};

window.applyQuickAlasan = function (btn) {
    const textarea = document.getElementById('alasan_txt');
    if (!textarea || !btn) return;
    const text = (btn.textContent || '').trim();
    if (!text) return;

    const current = textarea.value.trim();
    if (!current) {
        textarea.value = text;
    } else if (!current.toLowerCase().includes(text.toLowerCase())) {
        textarea.value = `${current}; ${text}`;
    }
    textarea.classList.remove('po-input-error');
    const prevErr = textarea.parentElement?.querySelector('.po-field-error-msg');
    if (prevErr) prevErr.remove();
    textarea.focus();
    scheduleDraftSave();
};
