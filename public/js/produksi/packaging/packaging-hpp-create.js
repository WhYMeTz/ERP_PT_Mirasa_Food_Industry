/**
 * public/js/produksi/packaging/packaging-hpp-create.js
 * Logika Kalkulasi & Penetapan Lembar HPP Pengemasan Barang Jadi (FG)
 * ERP PT Mirasa Food Industry
 */

let currentPackagingData = null;

document.addEventListener('DOMContentLoaded', function () {
    // Hilangkan angka 0 otomatis saat fokus/ketik pada input angka agar tidak menjadi "04"
    document.addEventListener('focusin', function (e) {
        const el = e.target;
        if (el && el.tagName === 'INPUT' && el.type === 'number' && !el.readOnly && !el.disabled) {
            if (el.value === '0') {
                el.value = '';
            }
        }
    });

    document.addEventListener('input', function (e) {
        const el = e.target;
        if (el && el.tagName === 'INPUT' && el.type === 'number' && !el.readOnly && !el.disabled) {
            if (/^0+\d/.test(el.value)) {
                el.value = el.value.replace(/^0+(?=\d)/, '');
            }
        }
    });

    document.addEventListener('focusout', function (e) {
        const el = e.target;
        if (el && el.tagName === 'INPUT' && el.type === 'number' && !el.readOnly && !el.disabled) {
            if (el.value.trim() === '') {
                el.value = '0';
            }
        }
    });

    const selectPack = document.getElementById('pack_id');
    if (selectPack && selectPack.value) {
        onPackagingSelectChange(selectPack.value);
    } else {
        const placeholder = document.getElementById('packPlaceholderNotice');
        if (placeholder) placeholder.style.display = 'flex';
    }

    initConfirmJurnalHppFgModal();

    const formPack = document.getElementById('formHppPackaging');
    if (formPack) {
        formPack.addEventListener('submit', function (e) {
            if (isHppFgSubmitting) {
                e.preventDefault();
                return;
            }
            if (isHppFgConfirmed) {
                return;
            }

            e.preventDefault();
            openConfirmJurnalHppFgModal();
        });
    }
});

function onPackagingSelectChange(packId) {
    const wipFoot = document.getElementById('wipTableFoot');
    const kemasanFoot = document.getElementById('kemasanTableFoot');
    const paramBox = document.getElementById('packParamBox');
    const placeholder = document.getElementById('packPlaceholderNotice');
    const loadingNotice = document.getElementById('packLoadingNotice');

    if (!packId) {
        currentPackagingData = null;
        if (paramBox) paramBox.style.display = 'none';
        if (loadingNotice) loadingNotice.style.display = 'none';
        if (placeholder) placeholder.style.display = 'flex';
        document.getElementById('wipTableBody').innerHTML = `
            <tr>
                <td colspan="6" style="padding: 2.5rem 1.5rem; text-align: center; background: #ffffff;">
                    <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; max-width: 420px; margin: 0 auto; gap: 0.5rem;">
                        <div style="width: 44px; height: 44px; border-radius: 50%; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: #64748b; border: 1px solid #e2e8f0;">
                            <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                        </div>
                        <strong style="font-size: 0.875rem; color: #1e293b;">Menunggu Pemilihan Dokumen Pengemasan</strong>
                        <p style="font-size: 0.8rem; color: #64748b; margin: 0; line-height: 1.4;">
                            Pilih nomor dokumen fisik pada <strong>Card 1</strong> di atas untuk memuat rincian keripik curah dan kalkulasi HPP produksi secara otomatis.
                        </p>
                    </div>
                </td>
            </tr>
        `;
        document.getElementById('kemasanTableBody').innerHTML = `
            <tr>
                <td colspan="6" style="padding: 2.5rem 1.5rem; text-align: center; background: #ffffff;">
                    <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; max-width: 420px; margin: 0 auto; gap: 0.5rem;">
                        <div style="width: 44px; height: 44px; border-radius: 50%; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: #64748b; border: 1px solid #e2e8f0;">
                            <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                        </div>
                        <strong style="font-size: 0.875rem; color: #1e293b;">Menunggu Pemilihan Dokumen Pengemasan</strong>
                        <p style="font-size: 0.8rem; color: #64748b; margin: 0; line-height: 1.4;">
                            Pilih dokumen pada <strong>Card 1</strong> di atas untuk memuat rincian dus karton, plastik roll, lakban, dan label.
                        </p>
                    </div>
                </td>
            </tr>
        `;
        if (wipFoot) wipFoot.style.display = 'none';
        if (kemasanFoot) kemasanFoot.style.display = 'none';
        resetHppDisplays();
        return;
    }

    if (placeholder) placeholder.style.display = 'none';
    if (paramBox) paramBox.style.display = 'none';
    if (loadingNotice) loadingNotice.style.display = 'flex';

    const loadUrl = window.appConfig.urlPackagingData.replace('__ID__', packId);

    // Show loading state in tables
    document.getElementById('wipTableBody').innerHTML = `
        <tr>
            <td colspan="6" style="text-align: center; padding: 2rem; color: #0284c7;">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="animate-spin" style="display: inline-block; vertical-align: middle; margin-right: 0.5rem;"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" style="opacity: 0.25;"></circle><path fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" style="opacity: 0.75;"></path></svg>
                <span>Menarik data dokumen pengemasan &amp; HPP WIP...</span>
            </td>
        </tr>
    `;

    fetch(loadUrl, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(res => {
        if (!res.ok) throw new Error('Gagal memuat data dari server');
        return res.json();
    })
    .then(json => {
        if (json.status !== 'success') {
            throw new Error(json.message || 'Gagal memuat rincian pengemasan');
        }
        currentPackagingData = json.data;
        renderPackagingData(json.data);
    })
    .catch(err => {
        if (loadingNotice) loadingNotice.style.display = 'none';
        if (placeholder) placeholder.style.display = 'flex';
        alert('Terjadi kesalahan: ' + err.message);
        console.error(err);
    });
}

function renderPackagingData(data) {
    // 1. Parameter Grid (Card 1)
    const loadingNotice = document.getElementById('packLoadingNotice');
    if (loadingNotice) loadingNotice.style.display = 'none';
    const placeholder = document.getElementById('packPlaceholderNotice');
    if (placeholder) placeholder.style.display = 'none';
    const paramBox = document.getElementById('packParamBox');
    if (paramBox) paramBox.style.display = 'block';

    document.getElementById('pvPackNo').innerText = data.pack_no;
    document.getElementById('pvPackTgl').innerText = data.pack_tgl_formatted;
    document.getElementById('pvBarangJadi').innerText = data.barang_jadi_nm;
    document.getElementById('pvGudang').innerText = data.gudang_nm;
    document.getElementById('pvBatchNo').innerText = data.batch_no || '-';
    document.getElementById('pvHasilKarton').innerText = `${Number(data.hasil_karton_qty).toLocaleString('id-ID')} Karton (${Number(data.hasil_pcs_qty).toLocaleString('id-ID')} Pcs)`;

    const elShift = document.getElementById('dispShiftKemas');
    if (elShift) elShift.innerText = 'Shift ' + (data.shift || 'A');
    const elOp = document.getElementById('dispOperatorKemas');
    if (elOp) elOp.innerText = data.operator_nama || '-';

    // 2. Info SPK Dapur Asal & Curah WIP (Card 2)
    const spkBanner = document.getElementById('spkMasakBanner');
    if (data.produksi_id) {
        spkBanner.style.display = 'flex';
        document.getElementById('lblSpkNo').innerText = data.produksi_no;
        document.getElementById('lblSpkTgl').innerText = data.produksi_tgl;
        document.getElementById('lblHppWipStatus').innerText = data.hpp_per_kg_wip > 0 
            ? `Rp ${Number(data.hpp_per_kg_wip).toLocaleString('id-ID', {minimumFractionDigits: 0, maximumFractionDigits: 2})} / kg` 
            : 'Belum Dihitung';
        document.getElementById('lblHppWipStatus').style.color = data.hpp_per_kg_wip > 0 ? '#166534' : '#b45309';
    } else {
        spkBanner.style.display = 'none';
    }

    let wipHtml = '';
    if (data.wip_items && data.wip_items.length > 0) {
        data.wip_items.forEach((item, idx) => {
            const hargaWip = Number(item.harga_satuan) || 0;
            const isWipLocked = hargaWip > 0;
            const subtotalWip = Math.round(Number(item.subtotal) || (Number(item.qty_aktual) * hargaWip));
            const wipPriceCell = isWipLocked
                ? `
                    <span style="font-family: ui-monospace, monospace; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums; white-space: nowrap;">
                        Rp ${hargaWip.toLocaleString('id-ID', {minimumFractionDigits: 0, maximumFractionDigits: 2})}
                    </span>
                    <input type="hidden"
                           name="wip_items[${item.packdtl_id}][harga_satuan]"
                           id="wip_harga_${item.packdtl_id}"
                           value="${item.harga_satuan}"
                           data-qty="${item.qty_aktual}"
                           data-id="${item.packdtl_id}">
                  `
                : `
                    <div class="input-rp-wrap" style="max-width: 155px; margin-left: auto;">
                        <span class="prefix-rp">Rp</span>
                        <input type="number" step="any" min="0"
                               name="wip_items[${item.packdtl_id}][harga_satuan]"
                               id="wip_harga_${item.packdtl_id}"
                               class="hpp-input text-right"
                               value="${item.harga_satuan}"
                               data-qty="${item.qty_aktual}"
                               data-id="${item.packdtl_id}"
                               oninput="onWipPriceChange(this)">
                    </div>
                  `;

            wipHtml += `
                <tr>
                    <td style="text-align: center;">${idx + 1}</td>
                    <td>
                        <strong style="color: #0f172a;">${item.barang_nm}</strong>
                        <div style="font-size: 0.725rem; color: #64748b; font-family: monospace;">Kode: ${item.barang_cd} &bull; Batch: ${item.batch_no}</div>
                    </td>
                    <td style="text-align: right; font-weight: 700; white-space: nowrap;">
                        ${Number(item.qty_aktual).toLocaleString('id-ID', {minimumFractionDigits: 1, maximumFractionDigits: 2})} kg
                    </td>
                    <td style="text-align: right;">
                        ${wipPriceCell}
                    </td>
                    <td style="text-align: right; font-weight: 800; color: #0f172a; white-space: nowrap;" id="wip_subtotal_${item.packdtl_id}">
                        Rp ${subtotalWip.toLocaleString('id-ID')}
                    </td>
                    <td style="text-align: center;">
                        <span class="pck-hpp-badge">
                            ✓ ${data.is_wip_hpp_ready ? 'HPP Terverifikasi' : 'Acuan Standar'}
                        </span>
                    </td>
                </tr>
            `;
        });
        document.getElementById('wipTableFoot').style.display = 'table-footer-group';
    } else {
        wipHtml = `
            <tr>
                <td colspan="6" style="text-align: center; padding: 1.5rem; color: #64748b;">
                    Tidak ada rincian bahan keripik curah WIP yang terhubung ke dokumen ini.
                </td>
            </tr>
        `;
        document.getElementById('wipTableFoot').style.display = 'none';
    }
    document.getElementById('wipTableBody').innerHTML = wipHtml;

    // 3. Info Kemasan (Card 3)
    let kemasanHtml = '';
    if (data.kemasan_items && data.kemasan_items.length > 0) {
        data.kemasan_items.forEach((item, idx) => {
            const hargaKemasan = Number(item.harga_satuan) || 0;
            const isKemasanLocked = hargaKemasan > 0;
            const subtotalKemasan = Math.round(Number(item.subtotal) || (Number(item.qty_aktual) * hargaKemasan));
            const katUpper = String(item.kategori_bahan || '').toUpperCase();
            const katLabel = katUpper === 'BUMBU' ? 'Bumbu' : 'Bahan Kemas';
            const kemasanPriceCell = isKemasanLocked
                ? `
                    <span style="font-family: ui-monospace, monospace; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums; white-space: nowrap;">
                        Rp ${hargaKemasan.toLocaleString('id-ID', {minimumFractionDigits: 0, maximumFractionDigits: 2})}
                    </span>
                    <input type="hidden"
                           name="kemasan_items[${item.packdtl_id}][harga_satuan]"
                           id="kemasan_harga_${item.packdtl_id}"
                           value="${item.harga_satuan}"
                           data-qty="${item.qty_aktual}"
                           data-id="${item.packdtl_id}">
                  `
                : `
                    <div class="input-rp-wrap" style="max-width: 155px; margin-left: auto;">
                        <span class="prefix-rp">Rp</span>
                        <input type="number" step="any" min="0"
                               name="kemasan_items[${item.packdtl_id}][harga_satuan]"
                               id="kemasan_harga_${item.packdtl_id}"
                               class="hpp-input text-right"
                               value="${item.harga_satuan}"
                               data-qty="${item.qty_aktual}"
                               data-id="${item.packdtl_id}"
                               oninput="onKemasanPriceChange(this)">
                    </div>
                  `;

            kemasanHtml += `
                <tr>
                    <td style="text-align: center;">${idx + 1}</td>
                    <td>
                        <strong style="color: #0f172a;">${item.barang_nm}</strong>
                        <div style="font-size: 0.725rem; color: #64748b; font-family: monospace;">Kode: ${item.barang_cd} &bull; Tipe: ${item.kategori_bahan}</div>
                    </td>
                    <td style="text-align: right; font-weight: 700; white-space: nowrap;">
                        ${Number(item.qty_aktual).toLocaleString('id-ID', {minimumFractionDigits: 0, maximumFractionDigits: 2})} ${item.satuan_cd}
                    </td>
                    <td style="text-align: right;">
                        ${kemasanPriceCell}
                    </td>
                    <td style="text-align: right; font-weight: 800; color: #0f172a; white-space: nowrap;" id="kemasan_subtotal_${item.packdtl_id}">
                        Rp ${subtotalKemasan.toLocaleString('id-ID')}
                    </td>
                    <td style="text-align: center;">
                        <span style="font-size: 0.7rem; font-weight: 600; color: #475569; background: #f1f5f9; padding: 2px 6px; border-radius: 4px; border: 1px solid #e2e8f0;">
                            ${katLabel}
                        </span>
                    </td>
                </tr>
            `;
        });
        document.getElementById('kemasanTableFoot').style.display = 'table-footer-group';
    } else {
        kemasanHtml = `
            <tr>
                <td colspan="6" style="text-align: center; padding: 1.5rem; color: #64748b;">
                    Tidak ada rincian bahan kemasan yang tercatat.
                </td>
            </tr>
        `;
        document.getElementById('kemasanTableFoot').style.display = 'none';
    }
    document.getElementById('kemasanTableBody').innerHTML = kemasanHtml;

    // 4. Tenaga Kerja (BTKL Kemas - Card 4)
    const elTkOrg = document.getElementById('tk_langsung_org');
    if (elTkOrg) elTkOrg.value = data.jumlah_personil || 0;
    const elTkNilai = document.getElementById('tk_langsung_nilai');
    if (elTkNilai) elTkNilai.value = data.total_biaya_tenaga_kerja || 0;
    const elHelpTk = document.getElementById('helpTkSync');
    if (elHelpTk) elHelpTk.innerText = `Ditarik dari: ${data.labor_source}. Kehadiran riil tanggal ${data.pack_tgl}.`;

    renderLaborAllocationBox(data.labor_allocation || null);
    checkLaborQuotaWarning();

    recalcAllPackagingHpp();
}

function formatRupiah(val) {
    return 'Rp ' + Math.round(Number(val) || 0).toLocaleString('id-ID');
}

function renderLaborAllocationBox(alloc) {
    const box = document.getElementById('laborAllocationBox');
    if (!box) return;

    if (!alloc || !alloc.is_synced || (Number(alloc.daily_total_wage) || 0) <= 0) {
        box.style.display = 'none';
        return;
    }

    const basisLabel = alloc.weight_basis === 'PCS'
        ? 'Proporsional PCS'
        : (alloc.weight_basis === 'KARTON' ? 'Proporsional Karton' : 'Bagi Rata');

    document.getElementById('allocBasisBadge').innerText = basisLabel;
    document.getElementById('allocDailyPool').innerText = `${alloc.daily_personil} Org (${formatRupiah(alloc.daily_total_wage)})`;
    document.getElementById('allocDocsCount').innerText = `${alloc.total_docs_same_day} Dok (${alloc.finalized_docs_count} Final)`;
    document.getElementById('allocUsedWage').innerText = formatRupiah(alloc.used_finalized_wage);
    document.getElementById('allocRemainingQuota').innerText = formatRupiah(alloc.remaining_quota);

    const myWeightFmt = Number(alloc.my_weight || 0).toLocaleString('id-ID');
    const totalWeightFmt = Number(alloc.total_unfinalized_weight || 0).toLocaleString('id-ID');
    const unitTxt = alloc.weight_basis === 'PCS' ? 'Pcs' : (alloc.weight_basis === 'KARTON' ? 'Karton' : 'Dok');
    document.getElementById('allocShareInfo').innerText =
        `Porsi dokumen ini: ${alloc.share_pct}% (${myWeightFmt} / ${totalWeightFmt} ${unitTxt}) = ${formatRupiah(alloc.allocated_wage)}`;

    box.style.display = 'block';
}

function checkLaborQuotaWarning() {
    const warnEl = document.getElementById('laborQuotaWarning');
    const elTkNilai = document.getElementById('tk_langsung_nilai');
    if (!warnEl || !elTkNilai) return;

    const alloc = currentPackagingData && currentPackagingData.labor_allocation ? currentPackagingData.labor_allocation : null;
    if (!alloc || !alloc.is_synced || (Number(alloc.daily_total_wage) || 0) <= 0) {
        warnEl.style.display = 'none';
        return;
    }

    const entered = Number(elTkNilai.value) || 0;
    const quota = Number(alloc.remaining_quota) || 0;
    if (entered > quota + 1) {
        warnEl.innerText = `Perhatian: Nilai upah (${formatRupiah(entered)}) melebihi sisa kuota payroll harian (${formatRupiah(quota)}). Total biaya TK hari ini berisiko melebihi 100% gaji harian.`;
        warnEl.style.display = 'block';
    } else {
        warnEl.style.display = 'none';
    }
}

function onWipPriceChange(input) {
    const qty = parseFloat(input.dataset.qty) || 0;
    const price = parseFloat(input.value) || 0;
    const subtotal = Math.round(qty * price);
    const subtotalEl = document.getElementById(`wip_subtotal_${input.dataset.id}`);
    if (subtotalEl) {
        subtotalEl.innerText = 'Rp ' + subtotal.toLocaleString('id-ID');
    }
    recalcAllPackagingHpp();
}

function onKemasanPriceChange(input) {
    const qty = parseFloat(input.dataset.qty) || 0;
    const price = parseFloat(input.value) || 0;
    const subtotal = Math.round(qty * price);
    const subtotalEl = document.getElementById(`kemasan_subtotal_${input.dataset.id}`);
    if (subtotalEl) {
        subtotalEl.innerText = 'Rp ' + subtotal.toLocaleString('id-ID');
    }
    recalcAllPackagingHpp();
}

function onLaborPersonilChange(input) {
    const jml = parseInt(input.value) || 0;
    const rate = (window.appConfig && window.appConfig.tarifTkHarian) ? Number(window.appConfig.tarifTkHarian) : 91300;
    const elUpah = document.getElementById('tk_langsung_nilai');
    if (elUpah) {
        elUpah.value = Math.round(jml * rate);
    }
    checkLaborQuotaWarning();
    recalcAllPackagingHpp();
}

function onLaborPriceChange(input) {
    checkLaborQuotaWarning();
    recalcAllPackagingHpp();
}

function calcLaborPackaging() {
    recalcAllPackagingHpp();
}

function syncLaborFromKaryawan() {
    if (!currentPackagingData || !currentPackagingData.pack_tgl) {
        alert('Silakan pilih dokumen pengemasan terlebih dahulu.');
        return;
    }

    const tgl = currentPackagingData.pack_tgl;
    const packParam = currentPackagingData.pack_id ? `&pack_id=${currentPackagingData.pack_id}` : '';
    const syncUrl = `${window.appConfig.urlSyncKaryawan}?tgl=${tgl}&lini=Langsung%20Packing${packParam}`;

    fetch(syncUrl, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(res => res.json())
    .then(res => {
        const data = res.data || res;
        const jml = data.tk_langsung_org || data.tk_jumlah_org || data.jumlah_karyawan || 0;
        const upah = data.tk_langsung_nilai || data.tk_total_nilai || data.total_upah || 0;
        const elTkOrg = document.getElementById('tk_langsung_org');
        if (elTkOrg) elTkOrg.value = jml;
        const elTkNilai = document.getElementById('tk_langsung_nilai');
        if (elTkNilai) elTkNilai.value = upah;
        const elHelpTk = document.getElementById('helpTkSync');
        if (data.is_synced && jml > 0) {
            if (elHelpTk) elHelpTk.innerText = `✓ Berhasil disinkronkan dengan data absensi tanggal ${tgl} (${jml} Karyawan Hadir).`;
        } else {
            if (elHelpTk) elHelpTk.innerText = `ℹ ${data.message || 'Data absensi tidak ditemukan, Anda dapat mengisi jumlah orang & upah secara manual.'}`;
        }
        if (currentPackagingData && data.labor_allocation) {
            currentPackagingData.labor_allocation = data.labor_allocation;
            renderLaborAllocationBox(data.labor_allocation);
        }
        checkLaborQuotaWarning();
        recalcAllPackagingHpp();
    })
    .catch(err => {
        alert('Gagal sinkronisasi presensi: ' + err.message);
    });
}

function recalcAllPackagingHpp() {
    // 1. Total WIP
    let totalWip = 0;
    document.querySelectorAll('[id^="wip_harga_"]').forEach(inp => {
        const qty = parseFloat(inp.dataset.qty) || 0;
        const price = parseFloat(inp.value) || 0;
        totalWip += Math.round(qty * price);
    });
    document.getElementById('total_biaya_wip').value = totalWip;
    document.getElementById('lblSubtotalWip').innerText = 'Rp ' + totalWip.toLocaleString('id-ID');

    // 2. Total Kemasan
    let totalKemasan = 0;
    document.querySelectorAll('[id^="kemasan_harga_"]').forEach(inp => {
        const qty = parseFloat(inp.dataset.qty) || 0;
        const price = parseFloat(inp.value) || 0;
        totalKemasan += Math.round(qty * price);
    });
    document.getElementById('total_biaya_kemasan').value = totalKemasan;
    document.getElementById('lblSubtotalKemasan').innerText = 'Rp ' + totalKemasan.toLocaleString('id-ID');

    // 3. Total BTKL Kemas
    const elJmlOrg = document.getElementById('tk_langsung_org');
    const elUpahTk = document.getElementById('tk_langsung_nilai');
    const jmlOrg = elJmlOrg ? (parseInt(elJmlOrg.value) || 0) : 0;
    const upahTk = elUpahTk ? (parseFloat(elUpahTk.value) || 0) : 0;

    const elDispTkTotal = document.getElementById('disp_tk_total_nilai');
    if (elDispTkTotal) elDispTkTotal.innerText = upahTk.toLocaleString('id-ID');

    const elLblTkFormula = document.getElementById('lblTkFormula');
    if (elLblTkFormula) elLblTkFormula.innerText = `${jmlOrg} Orang Langsung Packing`;

    // 4. Total Biaya Pengemasan (Murni: WIP + Kemasan + BTKL Kemas, Tanpa FOH)
    const totalBiaya = Math.round(totalWip + totalKemasan + upahTk);
    const elTotalBiaya = document.getElementById('total_biaya_produksi');
    if (elTotalBiaya) elTotalBiaya.value = totalBiaya;

    // 6. Output & HPP
    const hasilKarton = currentPackagingData ? (parseFloat(currentPackagingData.hasil_karton_qty) || 0) : 0;
    const hasilPcs = currentPackagingData ? (parseFloat(currentPackagingData.hasil_pcs_qty) || 0) : 0;

    const hppKarton = hasilKarton > 0 ? Math.round(totalBiaya / hasilKarton) : 0;
    const hppPcs = hasilPcs > 0 ? Math.round(totalBiaya / hasilPcs) : 0;

    const wipPerKtn = hasilKarton > 0 ? Math.round(totalWip / hasilKarton) : 0;
    const kemasPerKtn = hasilKarton > 0 ? Math.round(totalKemasan / hasilKarton) : 0;
    const wipPerPcs = hasilPcs > 0 ? Math.round(totalWip / hasilPcs) : 0;
    const kemasPerPcs = hasilPcs > 0 ? Math.round(totalKemasan / hasilPcs) : 0;

    // Update KPI Card Displays
    document.getElementById('statWipNilai').innerText = 'Rp ' + totalWip.toLocaleString('id-ID');
    document.getElementById('statKemasanNilai').innerText = 'Rp ' + totalKemasan.toLocaleString('id-ID');
    if (document.getElementById('statTkNilai')) document.getElementById('statTkNilai').innerText = 'Rp ' + upahTk.toLocaleString('id-ID');
    if (document.getElementById('statTkMeta')) document.getElementById('statTkMeta').innerText = `${jmlOrg} Orang Packing`;
    document.getElementById('statTotalBiaya').innerText = 'Rp ' + totalBiaya.toLocaleString('id-ID');
    document.getElementById('statTotalKarton').innerText = `${hasilKarton.toLocaleString('id-ID')} Karton`;
    document.getElementById('statTotalPcsMeta').innerText = `${hasilPcs.toLocaleString('id-ID')} Pcs Finish Good`;
    document.getElementById('statHppKarton').innerText = 'Rp ' + hppKarton.toLocaleString('id-ID');
    if (document.getElementById('statHppKartonMeta')) {
        document.getElementById('statHppKartonMeta').innerText = hasilKarton > 0 
            ? `WIP Rp ${wipPerKtn.toLocaleString('id-ID')} + Kemas Rp ${kemasPerKtn.toLocaleString('id-ID')}`
            : 'Standar Dus Siap Distribusi';
    }
    if (document.getElementById('statHppPcs')) document.getElementById('statHppPcs').innerText = 'Rp ' + hppPcs.toLocaleString('id-ID');
    if (document.getElementById('statHppPcsMeta')) {
        document.getElementById('statHppPcsMeta').innerText = hasilPcs > 0 
            ? `WIP Rp ${wipPerPcs.toLocaleString('id-ID')} + Kemas Rp ${kemasPerPcs.toLocaleString('id-ID')}`
            : 'Kemasan Eceran / Bungkus';
    }

    // Enable / disable submit button
    const btnSubmit = document.getElementById('btnSubmitHpp');
    if (btnSubmit) {
        btnSubmit.disabled = !currentPackagingData || hasilKarton <= 0;
    }
}

function resetHppDisplays() {
    const elShift = document.getElementById('dispShiftKemas');
    if (elShift) elShift.innerText = 'Shift A';
    const elOp = document.getElementById('dispOperatorKemas');
    if (elOp) elOp.innerText = '-';

    document.getElementById('disp_tk_total_nilai').innerText = '0';
    document.getElementById('lblTkFormula').innerText = '0 Orang Langsung Packing';
    document.getElementById('statWipNilai').innerText = 'Rp 0';
    document.getElementById('statKemasanNilai').innerText = 'Rp 0';
    if (document.getElementById('statTkNilai')) document.getElementById('statTkNilai').innerText = 'Rp 0';
    if (document.getElementById('statTkMeta')) document.getElementById('statTkMeta').innerText = '0 Orang Packing';
    document.getElementById('statTotalBiaya').innerText = 'Rp 0';
    document.getElementById('statTotalKarton').innerText = '0 Karton';
    document.getElementById('statTotalPcsMeta').innerText = '0 Pcs Finish Good';
    document.getElementById('statHppKarton').innerText = 'Rp 0';
    if (document.getElementById('statHppKartonMeta')) document.getElementById('statHppKartonMeta').innerText = 'Standar Dus Siap Distribusi';
    if (document.getElementById('statHppPcs')) document.getElementById('statHppPcs').innerText = 'Rp 0';
    if (document.getElementById('statHppPcsMeta')) document.getElementById('statHppPcsMeta').innerText = 'Kemasan Eceran / Bungkus';
    const btnSubmit = document.getElementById('btnSubmitHpp');
    if (btnSubmit) btnSubmit.disabled = true;
}

let isHppFgConfirmed = false;
let isHppFgSubmitting = false;

function escapeHtmlFgModal(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function formatRpFgModal(num) {
    const val = Math.round(parseFloat(num) || 0);
    return 'Rp ' + val.toLocaleString('id-ID');
}

function initConfirmJurnalHppFgModal() {
    const modal = document.getElementById('modalConfirmJurnalHppFg');
    const btnClose = document.getElementById('btnCloseModalHppFg');
    const btnCancel = document.getElementById('btnCancelModalHppFg');
    const btnConfirm = document.getElementById('btnConfirmModalHppFg');

    if (!modal) return;

    if (btnClose) btnClose.addEventListener('click', closeConfirmJurnalHppFgModal);
    if (btnCancel) btnCancel.addEventListener('click', closeConfirmJurnalHppFgModal);

    modal.addEventListener('click', function (e) {
        if (e.target === modal && !isHppFgSubmitting) {
            closeConfirmJurnalHppFgModal();
        }
    });

    if (btnConfirm) {
        btnConfirm.addEventListener('click', function () {
            if (isHppFgSubmitting) return;
            isHppFgSubmitting = true;
            btnConfirm.disabled = true;
            if (btnCancel) btnCancel.disabled = true;
            if (btnClose) btnClose.disabled = true;
            btnConfirm.innerHTML = '<span>Menyimpan...</span>';

            isHppFgConfirmed = true;
            const formPack = document.getElementById('formHppPackaging');
            if (formPack) {
                formPack.submit();
            }
        });
    }
}

function closeConfirmJurnalHppFgModal() {
    if (isHppFgSubmitting) return;
    const modal = document.getElementById('modalConfirmJurnalHppFg');
    if (modal) modal.style.display = 'none';
}

function openConfirmJurnalHppFgModal() {
    const modal = document.getElementById('modalConfirmJurnalHppFg');
    if (!modal) return;

    const totalWip = Math.round((parseFloat(document.getElementById('total_biaya_wip')?.value) || 0) * 100) / 100;
    const totalKemasan = Math.round((parseFloat(document.getElementById('total_biaya_kemasan')?.value) || 0) * 100) / 100;
    const totalTk = Math.round((parseFloat(document.getElementById('tk_langsung_nilai')?.value) || 0) * 100) / 100;
    const totalLain = Math.round((parseFloat(document.getElementById('total_biaya_lain')?.value) || 0) * 100) / 100;
    const totalFg = Math.round((totalWip + totalKemasan + totalTk + totalLain) * 100) / 100;

    const packNo = currentPackagingData?.pack_no || document.getElementById('pvPackNo')?.textContent || '-';
    const produkNm = currentPackagingData?.barang_jadi_nm || document.getElementById('pvBarangJadi')?.textContent || 'Barang Jadi (FG)';
    const tanggal = currentPackagingData?.pack_tgl_fmt || document.getElementById('pvPackTgl')?.textContent || '-';

    const rawPackTgl = currentPackagingData?.pack_tgl || '';
    let tglJurnalFmt = '-';
    if (/^\d{4}-\d{2}-\d{2}/.test(rawPackTgl)) {
        const parts = rawPackTgl.slice(0, 10).split('-');
        tglJurnalFmt = `${parts[2]}/${parts[1]}/${parts[0]}`;
    } else {
        tglJurnalFmt = tanggal;
    }
    const hasilKartonStr = Math.round(parseFloat(currentPackagingData?.hasil_karton_qty) || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });
    const hasilPcsStr = Math.round(parseFloat(currentPackagingData?.hasil_pcs_qty) || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });
    const batchNo = currentPackagingData?.batch_no || '-';
    const tplKet = (window.appConfig && window.appConfig.jurnalTemplateKet)
        || 'Biaya Pengemasan & HPP FG ({tgl}) - {barang_jadi} ({hasil_karton} karton / {hasil_pcs} pcs)';
    const replacements = {
        tgl: tglJurnalFmt,
        barang_jadi: produkNm,
        hasil_karton: hasilKartonStr,
        hasil_pcs: hasilPcsStr,
        batch_no: batchNo,
        no_pack: packNo,
        no_spk: packNo
    };
    let keteranganJurnal = tplKet;
    Object.entries(replacements).forEach(([k, v]) => {
        keteranganJurnal = keteranganJurnal.replaceAll(`{${k}}`, v);
    });

    const elPackNo = document.getElementById('modalFgPackNo');
    const elProduk = document.getElementById('modalFgProdukNm');
    const elTgl = document.getElementById('modalFgTanggal');
    const elTotal = document.getElementById('modalFgTotalHpp');
    const elKetJurnal = document.getElementById('modalFgKeteranganJurnal');
    if (elPackNo) elPackNo.textContent = packNo;
    if (elProduk) elProduk.textContent = produkNm;
    if (elTgl) elTgl.textContent = tanggal;
    if (elTotal) elTotal.textContent = formatRpFgModal(totalFg);
    if (elKetJurnal) elKetJurnal.textContent = keteranganJurnal;

    const quotaWarnEl = document.getElementById('laborQuotaWarning');
    const modalWarnEl = document.getElementById('modalFgQuotaWarning');
    if (modalWarnEl) {
        if (quotaWarnEl && quotaWarnEl.style.display !== 'none' && quotaWarnEl.textContent.trim() !== '') {
            modalWarnEl.textContent = quotaWarnEl.textContent.trim();
            modalWarnEl.style.display = 'block';
        } else {
            modalWarnEl.style.display = 'none';
            modalWarnEl.textContent = '';
        }
    }

    const coaMap = window.hppJurnalCoaMap || (window.appConfig && window.appConfig.jurnalCoaMap) || {};
    const getCoa = (key, fallbackKode) => {
        const item = coaMap[key] || {};
        return {
            kode: item.kode || fallbackKode,
            nama: item.nama || fallbackKode
        };
    };

    const entries = [];
    if (totalFg > 0) {
        const cFg = getCoa('HPP_FG_AKUN_FG', '1151');
        entries.push({ kode: cFg.kode, nama: cFg.nama, keterangan: keteranganJurnal, debet: totalFg, kredit: 0 });
    }
    if (totalWip > 0) {
        const cWip = getCoa('HPP_FG_AKUN_WIP', '1151');
        entries.push({ kode: cWip.kode, nama: cWip.nama, keterangan: keteranganJurnal, debet: 0, kredit: totalWip });
    }
    if (totalKemasan > 0) {
        const cKemasan = getCoa('HPP_FG_AKUN_KEMASAN', '1150');
        entries.push({ kode: cKemasan.kode, nama: cKemasan.nama, keterangan: keteranganJurnal, debet: 0, kredit: totalKemasan });
    }
    if (totalTk > 0) {
        const cTk = getCoa('HPP_FG_AKUN_TENAGA_KERJA', '2102');
        entries.push({ kode: cTk.kode, nama: cTk.nama, keterangan: keteranganJurnal, debet: 0, kredit: totalTk });
    }
    if (totalLain > 0) {
        const cOvh = getCoa('HPP_FG_AKUN_OVERHEAD', '2100');
        entries.push({ kode: cOvh.kode, nama: cOvh.nama, keterangan: keteranganJurnal, debet: 0, kredit: totalLain });
    }

    const tbody = document.getElementById('modalFgJurnalBody');
    let totalDebet = 0;
    let totalKredit = 0;

    if (tbody) {
        if (entries.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" style="text-align: center; color: #64748b; padding: 1rem;">Belum ada komponen biaya pengemasan bernilai lebih dari Rp 0.</td></tr>';
        } else {
            tbody.innerHTML = entries.map(row => {
                totalDebet += row.debet;
                totalKredit += row.kredit;
                return `
                    <tr>
                        <td class="hpp-modal-coa-code">${escapeHtmlFgModal(row.kode)}</td>
                        <td>${escapeHtmlFgModal(row.nama)}</td>
                        <td class="hpp-modal-ket-cell">${escapeHtmlFgModal(row.keterangan)}</td>
                        <td class="text-right">${row.debet > 0 ? escapeHtmlFgModal(formatRpFgModal(row.debet)) : '-'}</td>
                        <td class="text-right">${row.kredit > 0 ? escapeHtmlFgModal(formatRpFgModal(row.kredit)) : '-'}</td>
                    </tr>
                `;
            }).join('');
        }
    }

    const elDebet = document.getElementById('modalFgTotalDebet');
    const elKredit = document.getElementById('modalFgTotalKredit');
    const elBadge = document.getElementById('modalFgBalanceBadge');
    if (elDebet) elDebet.textContent = formatRpFgModal(totalDebet);
    if (elKredit) elKredit.textContent = formatRpFgModal(totalKredit);
    if (elBadge) {
        const isBalanced = Math.abs(totalDebet - totalKredit) < 0.01;
        elBadge.textContent = isBalanced ? 'Balanced' : 'Unbalanced';
        elBadge.classList.toggle('is-unbalanced', !isBalanced);
    }

    const notesList = document.getElementById('modalFgNotesList');
    if (notesList) {
        const fgNotes = [
            'Jurnal HPP_FG akan diterbitkan otomatis untuk mencatat kapitalisasi persediaan Barang Jadi (FG).'
        ];
        const catatanTxt = (document.getElementById('catatan_txt')?.value || '').trim();
        if (catatanTxt !== '') {
            fgNotes.push(`Catatan dokumen: ${catatanTxt}`);
        }
        notesList.innerHTML = fgNotes.map(n => `<li>${escapeHtmlFgModal(n)}</li>`).join('');
    }

    modal.style.display = 'flex';
}
