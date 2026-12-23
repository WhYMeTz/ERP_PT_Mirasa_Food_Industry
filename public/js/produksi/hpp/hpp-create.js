/**
 * public/js/produksi/hpp/hpp-create.js
 * Logika Interaktif Formulir Kalkulasi Lembar HPP Produksi (Tahap 3 - Finance)
 * PT Mirasa Food Industry
 */

let currentProduksiData = null;
let bppbOriginalItems = [];
let bppbCurrentItems = [];
let isBppbUnlocked = false;
let activeAllocMode = 'auto_avg';
let initialLoadedBiaya = null;

const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.value = val; };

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

    const selectedId = window.appConfig?.selectedProduksiId;
    if (selectedId) {
        const sel = document.getElementById('produksi_id');
        if (sel) {
            const targetStr = String(selectedId);
            let matchedOpt = Array.from(sel.options).find(opt => String(opt.value) === targetStr);
            if (!matchedOpt) {
                matchedOpt = Array.from(sel.options).find(opt => {
                    const ids = (opt.getAttribute('data-doc-ids') || '').split(',').map(s => s.trim()).filter(Boolean);
                    return ids.includes(targetStr);
                });
            }
            if (matchedOpt) {
                sel.value = matchedOpt.value;
            }
            loadProduksiData(matchedOpt ? matchedOpt.value : selectedId);
        }
    } else {
        const sel = document.getElementById('produksi_id');
        if (sel && sel.value) {
            loadProduksiData(sel.value);
        } else {
            calcLaborFromOrg();
            calcAllHpp();
            fetchLiveJisdor(false);
        }
    }

    initConfirmJurnalHppWipModal();

    function clearHppFieldError(el) {
        if (!el) return;
        const wrap = el.closest('.input-rp-wrap, .input-suffix-wrap');
        if (wrap) wrap.classList.remove('po-input-error');
        el.classList.remove('po-input-error');
        const anchor = wrap || el;
        const next = anchor.nextElementSibling;
        if (next && next.classList.contains('po-field-error-msg')) {
            next.remove();
        }
    }

    function applyHppFieldError(el, msg) {
        if (!el) return;
        const wrap = el.closest('.input-rp-wrap, .input-suffix-wrap');
        const anchor = wrap || el;
        if (wrap) {
            wrap.classList.add('po-input-error');
        } else {
            el.classList.add('po-input-error');
        }
        let msgEl = anchor.nextElementSibling;
        if (!msgEl || !msgEl.classList.contains('po-field-error-msg')) {
            msgEl = document.createElement('div');
            msgEl.className = 'po-field-error-msg';
            anchor.insertAdjacentElement('afterend', msgEl);
        }
        msgEl.textContent = msg;
        const clearHandler = function () {
            clearHppFieldError(el);
            el.removeEventListener('input', clearHandler);
            el.removeEventListener('change', clearHandler);
        };
        el.addEventListener('input', clearHandler);
        el.addEventListener('change', clearHandler);
    }

    const formHpp = document.getElementById('formHppProduksi');
    if (formHpp) {
        formHpp.addEventListener('submit', function (e) {
            if (isHppWipSubmitting) {
                e.preventDefault();
                return;
            }
            if (isHppWipConfirmed) {
                return;
            }

            e.preventDefault();

            formHpp.querySelectorAll('.po-input-error').forEach(el => el.classList.remove('po-input-error'));
            formHpp.querySelectorAll('.po-field-error-msg').forEach(el => el.remove());

            const errors = [];
            let firstErrEl = null;
            const markErr = (el, msg) => {
                if (el) {
                    applyHppFieldError(el, msg);
                    if (!firstErrEl) firstErrEl = el;
                }
                errors.push(msg);
            };

            const prodSel = document.getElementById('produksi_id');
            if (prodSel && !prodSel.value) {
                markErr(prodSel, 'Dokumen hasil produksi wajib dipilih.');
            }

            const cngEl = document.getElementById('cng_mmbtu');
            if (cngEl && !cngEl.disabled && (String(cngEl.value || '').trim() === '' || (parseFloat(cngEl.value) || 0) <= 0)) {
                markErr(cngEl, 'Nilai Energi Gas (MMBTU) wajib diisi.');
            }

            const tkOrgEl = document.getElementById('tk_langsung_org');
            if (tkOrgEl && !tkOrgEl.disabled && (String(tkOrgEl.value || '').trim() === '' || (parseFloat(tkOrgEl.value) || 0) <= 0)) {
                markErr(tkOrgEl, 'Jumlah Karyawan wajib diisi.');
            }

            const tkNilaiEl = document.getElementById('tk_langsung_nilai');
            if (tkNilaiEl && !tkNilaiEl.disabled && (String(tkNilaiEl.value || '').trim() === '' || (parseFloat(tkNilaiEl.value) || 0) <= 0)) {
                markErr(tkNilaiEl, 'Total Upah Tenaga Kerja wajib diisi.');
            }

            formHpp.querySelectorAll('[required]').forEach(el => {
                if (['produksi_id', 'cng_mmbtu', 'tk_langsung_org', 'tk_langsung_nilai'].includes(el.id) || el.disabled || el.type === 'hidden') return;
                if (!String(el.value || '').trim()) {
                    const msg = el.tagName === 'SELECT' ? 'Pilihan ini wajib dipilih.' : 'Kolom ini wajib diisi.';
                    markErr(el, msg);
                }
            });

            if (errors.length > 0) {
                const title = 'Terdapat ' + errors.length + ' data yang belum lengkap:';
                if (typeof window.showErpToast === 'function') {
                    window.showErpToast({ type: 'error', title: title, items: errors, duration: 7000 });
                } else if (typeof window.showToast === 'function') {
                    window.showToast('error', title + ' ' + errors.join(', '));
                }
                if (firstErrEl) {
                    firstErrEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    setTimeout(() => firstErrEl.focus(), 250);
                }
                return;
            }

            const rows = Array.from(document.querySelectorAll('#allocationTableBody tr[data-output-id]'));
            const totalBiaya = getParsedTotalBiaya();
            let autoBalanceInfo = null;

            if (rows.length > 0 && totalBiaya > 0) {
                let totalAlokasi = 0;
                let hasUtamaRow = false;
                rows.forEach(tr => {
                    const qty = parseFloat(tr.getAttribute('data-qty-kg')) || 0;
                    const outId = tr.getAttribute('data-output-id');
                    const hpp = parseFloat(document.getElementById(`input_hpp_${outId}`)?.value) || 0;
                    totalAlokasi += (qty * hpp);
                    if (tr.getAttribute('data-is-kw2') !== '1') {
                        hasUtamaRow = true;
                    }
                });

                const selisih = Math.round(totalAlokasi - totalBiaya);
                if (Math.abs(selisih) > 150) {
                    autoBalanceInfo = {
                        totalAlokasi: Math.round(totalAlokasi),
                        totalBiaya: Math.round(totalBiaya),
                        selisih: Math.abs(selisih),
                        hasUtamaRow
                    };
                }
            }

            openConfirmJurnalHppWipModal(autoBalanceInfo);
        });
    }
});

/**
 * Event Listener saat dropdown dokumen produksi berubah
 */
function onProduksiSelectChange(produksiId) {
    if (!produksiId) {
        resetProduksiView();
        return;
    }
    loadProduksiData(produksiId);
}

/**
 * Reset tampilan jika pilihan dokumen dikosongkan
 */
function resetProduksiView() {
    currentProduksiData = null;

    // Tampilkan placeholder dan sembunyikan preview
    const placeholder = document.getElementById('spkPlaceholderNotice');
    if (placeholder) placeholder.style.display = 'flex';

    const preview = document.getElementById('previewFisikSection');
    if (preview) preview.style.display = 'none';

    const sameDayBox = document.getElementById('sameDayNoticeBox');
    if (sameDayBox) sameDayBox.style.display = 'none';

    const cngHelperBox = document.getElementById('cngDailyShareHelper');
    if (cngHelperBox) cngHelperBox.style.display = 'none';

    const sharedRow = document.getElementById('tfootBppbSharedRow');
    if (sharedRow) sharedRow.style.display = 'none';

    // Reset data text
    setTxt('pvProduksiNo', '-');
    setTxt('pvLokasiPabrik', '-');
    setTxt('pvTgl', '-');
    setTxt('pvShiftLini', '-');
    setTxt('pvBppb', '-');
    setTxt('pvSingkongQty', '0 kg');
    setTxt('pvWipQty', '0 kg');
    setTxt('pvRendemen', '0,00 %');

    // Reset Dokumen BPPB
    setTxt('lblBppbNo', '-');
    setTxt('lblBppbTgl', '-');
    setTxt('lblBppbGudang', '-');
    setTxt('lblBppbTotal', 'Rp 0');

    bppbOriginalItems = [];
    bppbCurrentItems = [];
    isBppbUnlocked = false;
    updateKoreksiButtonState();

    setTxt('dispSumBahanUtama', 'Rp 0');
    setTxt('dispSumKemasan', 'Rp 0');
    setTxt('dispSumTotalBahan', 'Rp 0');
    const stEl = document.getElementById('dispSumBppbStatus');
    if (stEl) {
        stEl.className = 'bppb-breakdown-status';
        stEl.textContent = '✓ Sesuai BPPB Gudang';
    }

    const tbodyPemakaian = document.getElementById('pemakaianTableBody');
    if (tbodyPemakaian) {
        tbodyPemakaian.innerHTML = `
            <tr>
                <td colspan="8" class="table-empty-row">
                    <div class="empty-info-msg">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Pilih dokumen produksi fisik pada Card 1 untuk menarik rincian barang dari dokumen pengeluaran gudang (BPPB).</span>
                    </div>
                </td>
            </tr>
        `;
    }
    const tfootPemakaian = document.getElementById('pemakaianTableFoot');
    if (tfootPemakaian) tfootPemakaian.style.display = 'none';

    // Reset Input Biaya Bahan (Hidden)
    setVal('singkong_nilai', 0);
    setVal('minyak_nilai', 0);
    setVal('bumbu_nilai', 0);
    setVal('karton_baru_nilai', 0);
    setVal('karton_bekas_nilai', 0);
    setVal('plastik_hd_nilai', 0);
    setVal('lakban_besar_nilai', 0);
    setVal('lakban_kecil_nilai', 0);
    setVal('tali_rafia_nilai', 0);

    // Reset Gas & Tenaga Kerja
    document.getElementById('cng_mmbtu').value = 0;
    document.getElementById('cng_nilai').value = 0;
    document.getElementById('tk_jumlah_org').value = 0;
    document.getElementById('tk_total_nilai').value = 0;
    const dispCng = document.getElementById('disp_cng_nilai');
    if (dispCng) dispCng.textContent = '0';
    const dispTk = document.getElementById('disp_tk_total_nilai');
    if (dispTk) dispTk.textContent = '0';

    // Reset Tabel Alokasi
    const tbodyAlloc = document.getElementById('allocationTableBody');
    if (tbodyAlloc) {
        tbodyAlloc.innerHTML = `
            <tr>
                <td colspan="7" class="table-empty-row">
                    <div class="empty-info-msg">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Pilih dokumen produksi fisik pada Card 1 untuk memuat rincian alokasi per varian produk WIP.</span>
                    </div>
                </td>
            </tr>
        `;
    }

    calcAllHpp();
}

/**
 * Tampilkan status loading informatif saat penarikan data produksi
 */
function showLoadingState(spkText = '') {
    const sel = document.getElementById('produksi_id');
    if (sel) sel.disabled = true;

    const overlay = document.getElementById('hppLoadingOverlay');
    if (overlay) overlay.style.display = 'flex';

    const notice = document.getElementById('spkLoadingNotice');
    if (notice) notice.style.display = 'flex';

    const placeholder = document.getElementById('spkPlaceholderNotice');
    if (placeholder) placeholder.style.display = 'none';

    const preview = document.getElementById('previewFisikSection');
    if (preview) preview.style.display = 'none';

    if (spkText) {
        const titleEl = document.getElementById('overlayLoadingTitle');
        if (titleEl) titleEl.textContent = `Memuat Data: ${spkText}`;
        const spkTitle = document.getElementById('spkLoadingTitle');
        if (spkTitle) spkTitle.textContent = `Menarik Data: ${spkText}...`;
    }
}

/**
 * Sembunyikan status loading
 */
function hideLoadingState() {
    const sel = document.getElementById('produksi_id');
    if (sel) sel.disabled = false;

    const overlay = document.getElementById('hppLoadingOverlay');
    if (overlay) overlay.style.display = 'none';

    const notice = document.getElementById('spkLoadingNotice');
    if (notice) notice.style.display = 'none';
}

/**
 * Panggil AJAX untuk memuat data produksi fisik, barang terpakai BPPB, dan output WIP
 */
function loadProduksiData(produksiId) {
    const sel = document.getElementById('produksi_id');
    const selectedOpt = sel ? sel.options[sel.selectedIndex] : null;
    const spkNo = selectedOpt?.getAttribute('data-no') || selectedOpt?.textContent?.trim() || '';

    showLoadingState(spkNo);

    const badgeStatus = document.getElementById('pvStatusHppBadge');
    if (badgeStatus) {
        badgeStatus.className = 'badge-status-calc';
        badgeStatus.textContent = 'Memuat data...';
    }

    const url = `${window.appConfig.produksiDataUrl}/${produksiId}`;

    fetch(url, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(async res => {
        const json = await res.json().catch(() => null);
        if (!res.ok) {
            const msg = json?.message || `HTTP ${res.status}`;
            throw new Error(msg);
        }
        return json;
    })
    .then(res => {
        if (res.status !== 'success' || !res.data) {
            throw new Error(res.message || 'Format respon tidak valid');
        }

        currentProduksiData = res.data;
        renderPreviewFisik(currentProduksiData);
        renderDokumenSpkTable(currentProduksiData.dokumen_list);
        renderCngSplitPlant(currentProduksiData.dokumen_list);
        renderPemakaianBahan(currentProduksiData.pemakaian_items, currentProduksiData.pemakaian_bppb);
        populateCostingForm(currentProduksiData);
        renderAllocationTable(currentProduksiData.outputs, currentProduksiData.hpp_per_kg);
        renderSameDayNotice(currentProduksiData);
        calcAllHpp();
        fetchLiveJisdor(false);
        syncLaborFromKaryawan(false);
    })
    .catch(err => {
        console.error('Gagal memuat data produksi:', err);
        if (badgeStatus) {
            badgeStatus.className = 'badge-status-calc';
            badgeStatus.textContent = 'Gagal Memuat';
        }
        alert('Gagal memuat rincian produksi: ' + err.message);
        const placeholder = document.getElementById('spkPlaceholderNotice');
        if (placeholder) placeholder.style.display = 'flex';
    })
    .finally(() => {
        hideLoadingState();
    });
}

/**
 * Perbarui helper porsi Gas harian jika ada beberapa SPK pada tanggal yang sama
 */
function renderSameDayNotice(data) {
    const tglStr = data?.produksi_tgl_fmt || '';

    const gasHelperBox = document.getElementById('cngDailyShareHelper');
    const gasHelperText = document.getElementById('cngDailyShareText');
    const gasPctBadge = document.getElementById('cngSharePctBadge');
    if (gasHelperBox && gasHelperText) {
        if ((data?.same_entity_count || 1) > 1) {
            const pct = data.wip_daily_share_pct ?? 100;
            const wipDoc = formatNum(data.total_wip_qty || 0);
            const wipTot = formatNum(data.total_wip_entity || 0);
            if (gasPctBadge) gasPctBadge.textContent = `Porsi WIP: ${pct}%`;
            gasHelperText.innerHTML = `Gunakan jika meteran gas pabrik hanya dicatat 1 angka total untuk semua <strong>${data.same_entity_count} SPK</strong> tanggal ${tglStr} (${wipDoc} / ${wipTot} kg WIP).`;
            const totalInp = document.getElementById('cngDailyTotalInput');
            if (totalInp) totalInp.value = '';
            previewDailyGasShare();
            gasHelperBox.style.display = 'flex';
        } else {
            gasHelperBox.style.display = 'none';
        }
    }
}

function previewDailyGasShare() {
    const totalVal = parseFloat(document.getElementById('cngDailyTotalInput')?.value) || 0;
    const unit = document.getElementById('cngDailyUnitSelect')?.value || 'nm3';
    const sharePct = parseFloat(currentProduksiData?.wip_daily_share_pct) || 100;
    const previewEl = document.getElementById('cngDailySharePreview');
    if (!previewEl) return;

    const porsi = totalVal * (sharePct / 100);
    if (unit === 'mmbtu') {
        previewEl.innerHTML = `&rarr; Porsi: <strong>${porsi.toFixed(4)} MMBTU</strong>`;
    } else {
        previewEl.innerHTML = `&rarr; Porsi: <strong>${porsi.toFixed(3)} Nm&sup3;</strong>`;
    }
}

function applyDailyGasShare() {
    if (!currentProduksiData) return;
    const totalVal = parseFloat(document.getElementById('cngDailyTotalInput')?.value);
    if (isNaN(totalVal) || totalVal < 0) return;

    const unit = document.getElementById('cngDailyUnitSelect')?.value || 'nm3';
    const sharePct = parseFloat(currentProduksiData.wip_daily_share_pct) || 100;

    if (unit === 'mmbtu') {
        const allocatedMmbtu = Math.round((totalVal * (sharePct / 100)) * 10000) / 10000;
        const mmbtuEl = document.getElementById('cng_mmbtu');
        if (mmbtuEl) {
            mmbtuEl.value = allocatedMmbtu;
            if (typeof calcNm3FromMmbtu === 'function') calcNm3FromMmbtu();
        }
    } else {
        const allocatedNm3 = Math.round((totalVal * (sharePct / 100)) * 1000) / 1000;
        const nm3El = document.getElementById('cng_nm3');
        if (nm3El) {
            nm3El.value = allocatedNm3;
            if (typeof calcMmbtuFromNm3 === 'function') calcMmbtuFromNm3();
        }
    }
}

/**
 * Berpindah ke dokumen SPK lain pada tanggal yang sama secara instan tanpa reload halaman
 */
function switchSelectedSpk(produksiId) {
    const sel = document.getElementById('produksi_id');
    if (!sel) return;

    let optFound = false;
    for (let i = 0; i < sel.options.length; i++) {
        if (String(sel.options[i].value) === String(produksiId)) {
            sel.selectedIndex = i;
            optFound = true;
            break;
        }
    }

    if (!optFound) {
        const opt = document.createElement('option');
        opt.value = produksiId;
        opt.textContent = `Dokumen SPK #${produksiId}`;
        opt.selected = true;
        sel.appendChild(opt);
    }

    sel.value = String(produksiId);
    onProduksiSelectChange(produksiId);

    // Update parameter query URL di address bar browser tanpa reload
    try {
        const newUrl = new URL(window.location.href);
        newUrl.searchParams.set('produksi_id', produksiId);
        window.history.replaceState({}, '', newUrl);
    } catch (e) {}
}

/**
 * Helper terjemahan nama hari ke Bahasa Indonesia
 */
function getIndonesianDayName(dayStr) {
    if (!dayStr) return '';
    const map = {
        'sunday': 'Minggu',
        'monday': 'Senin',
        'tuesday': 'Selasa',
        'wednesday': 'Rabu',
        'thursday': 'Kamis',
        'friday': 'Jumat',
        'saturday': 'Sabtu',
        'minggu': 'Minggu',
        'senin': 'Senin',
        'selasa': 'Selasa',
        'rabu': 'Rabu',
        'kamis': 'Kamis',
        'jumat': 'Jumat',
        'sabtu': 'Sabtu'
    };
    return map[dayStr.trim().toLowerCase()] || dayStr;
}

/**
 * Render ringkasan fisik SPK terpilih ke dalam info card Card 1 (Format Standar Parameter ERP Mirasa)
 */
function renderPreviewFisik(data) {
    const placeholder = document.getElementById('spkPlaceholderNotice');
    if (placeholder) placeholder.style.display = 'none';

    const preview = document.getElementById('previewFisikSection');
    if (preview) preview.style.display = 'block';

    const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };

    if (data.is_konsolidasi_harian && Array.isArray(data.dokumen_list)) {
        const docNos = data.dokumen_list.map(d => d.produksi_no).join(', ');
        const uniqueShifts = [...new Set(data.dokumen_list.map(d => `Shift ${d.shift_cd || 'A'}`))].join(', ');
        setTxt('pvProduksiNo', docNos || data.produksi_no || '-');
        setTxt('pvLokasiPabrik', data.entitas_nm || 'PT Mirasa Food Industry');
        setTxt('pvShiftLini', `Konsolidasi ${data.dokumen_list.length} SPK (${uniqueShifts})`);
        setTxt('pvBppb', data.pemakaian_bppb?.pakai_no || '-');
    } else {
        setTxt('pvProduksiNo', data.produksi_no || '-');
        setTxt('pvLokasiPabrik', data.entitas_nm || 'PT Mirasa Food Industry');
        setTxt('pvShiftLini', `Shift ${data.shift_cd || 'A'} — ${data.lini_produksi || 'PRODUKSI MANUAL'}`);
        setTxt('pvBppb', data.pakai_no || '-');
    }

    const hariIndo = getIndonesianDayName(data.hari_nm);
    const tglFmt = data.produksi_tgl_fmt ? `${hariIndo}, ${data.produksi_tgl_fmt}` : '-';
    setTxt('pvTgl', tglFmt);

    setTxt('pvSingkongQty', `${formatNum(data.singkong_qty)} kg`);
    setTxt('pvWipQty', `${formatNum(data.total_wip_qty)} kg`);

    const rendemenEl = document.getElementById('pvRendemen');
    const rendVal = parseFloat(data.rendemen_persen) || 0;
    if (rendemenEl) {
        if (rendVal > 100) {
            rendemenEl.innerHTML = `<span style="color: #b45309;">${formatNum(rendVal)} %</span> <span style="display: inline-block; font-size: 0.68rem; font-weight: 700; background: #fffbeb; color: #b45309; border: 1px solid #fde68a; padding: 1px 6px; border-radius: 4px; margin-left: 4px;">Cek BPPB Singkong</span>`;
        } else {
            rendemenEl.textContent = `${formatNum(rendVal)} %`;
        }
    }
}

/**
 * Render Tabel Rincian Sumber Dokumen Fisik yang Digabung (Card 1)
 */
function renderDokumenSpkTable(dokumenList) {
    const wrap = document.getElementById('spkDokumenTableWrap');
    const tbody = document.getElementById('spkDokumenTableBody');
    const tfoot = document.getElementById('spkDokumenTableFoot');
    const badgeCount = document.getElementById('badgeDokumenCount');

    if (!wrap || !tbody) return;

    // HANYA tampilkan tabel konsolidasi jika memang ada 2 atau lebih dokumen fisik yang digabung
    if (!Array.isArray(dokumenList) || dokumenList.length <= 1) {
        wrap.style.display = 'none';
        return;
    }

    wrap.style.display = 'block';
    if (badgeCount) badgeCount.textContent = `${dokumenList.length} Dokumen Fisik`;

    let html = '';
    let totalBppb = 0;
    let totalWip = 0;

    dokumenList.forEach(item => {
        totalBppb += (item.bppb_nilai || 0);
        totalWip += (item.wip_qty || 0);

        const isBmb = ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR'].includes(String(item.lokasi_pabrik || '').toUpperCase());
        const pabrikBadge = isBmb
            ? `<span style="font-size: 0.65rem; background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; padding: 2px 6px; border-radius: 4px; font-weight: 700;">BMB</span>`
            : `<span style="font-size: 0.65rem; background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; padding: 2px 6px; border-radius: 4px; font-weight: 700;">MFI</span>`;

        const sharedBppbSub = item.is_shared_bppb
            ? `<div style="font-size: 0.69rem; color: #0369a1; font-family: sans-serif; margin-top: 2px;">Berbagi BPPB &bull; porsi ${(item.bppb_share_pct ?? item.proporsi_persen ?? 0)}%</div>`
            : '';

        html += `
            <tr style="border-bottom: 1px solid #f1f5f9;">
                <td style="padding: 0.55rem 0.6rem; font-weight: 700; font-family: monospace; color: #0f172a;">
                    ${item.produksi_no || '-'}
                    <div style="font-size: 0.7rem; color: #64748b; font-weight: normal; font-family: sans-serif;">Shift ${item.shift_cd || 'A'} &bull; ${item.lini_produksi || 'Lini Manual'}</div>
                </td>
                <td style="padding: 0.55rem 0.6rem; text-align: center;">
                    ${pabrikBadge}
                </td>
                <td style="padding: 0.55rem 0.6rem; font-family: monospace; color: #334155;">
                    ${item.pakai_no || '-'}
                    ${sharedBppbSub}
                </td>
                <td style="padding: 0.55rem 0.6rem; text-align: right; font-weight: 600; color: #0f172a; font-variant-numeric: tabular-nums;">
                    Rp ${Math.round(item.bppb_nilai || 0).toLocaleString('id-ID')}
                </td>
                <td style="padding: 0.55rem 0.6rem; text-align: right; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums;">
                    ${(item.wip_qty || 0).toLocaleString('id-ID', { minimumFractionDigits: 1 })} kg
                </td>
                <td style="padding: 0.55rem 0.6rem; text-align: center; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums;">
                    ${item.proporsi_persen || 0}%
                </td>
            </tr>
        `;
    });

    tbody.innerHTML = html;

    if (tfoot) {
        tfoot.innerHTML = `
            <tr>
                <td colspan="3" style="padding: 0.6rem; text-align: right; font-weight: 800; color: #1e293b;">TOTAL KONSOLIDASI HARIAN:</td>
                <td style="padding: 0.6rem; text-align: right; font-weight: 800; color: #0f172a; font-variant-numeric: tabular-nums;">Rp ${Math.round(totalBppb).toLocaleString('id-ID')}</td>
                <td style="padding: 0.6rem; text-align: right; font-weight: 900; color: #0f172a; font-variant-numeric: tabular-nums;">${totalWip.toLocaleString('id-ID', { minimumFractionDigits: 1 })} kg</td>
                <td style="padding: 0.6rem; text-align: center; font-weight: 800; color: #0f172a;">100%</td>
            </tr>
        `;
    }
}

let userHasManuallyEditedCngSplit = false;

/**
 * Render Modul Alokasi Gas per Pabrik (Proporsional WIP & Editable Manual)
 */
function renderCngSplitPlant(dokumenList) {
    const sec = document.getElementById('cngSplitPlantSection');
    const container = document.getElementById('cngSplitPlantInputs');
    if (!sec || !container) return;

    if (!Array.isArray(dokumenList) || dokumenList.length <= 1) {
        sec.style.display = 'none';
        container.innerHTML = '';
        return;
    }

    sec.style.display = 'block';
    userHasManuallyEditedCngSplit = false;

    updateCngSplitInputs(false);
}

function updateCngSplitInputs(forceProportional = false) {
    const container = document.getElementById('cngSplitPlantInputs');
    if (!container || !currentProduksiData || !Array.isArray(currentProduksiData.dokumen_list)) return;

    const totalMmbtu = parseFloat(document.getElementById('cng_mmbtu')?.value) || 0;
    const cngTarif = parseFloat(document.getElementById('cng_tarif')?.value) || 0;

    let html = '';
    currentProduksiData.dokumen_list.forEach(item => {
        const isBmb = ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR'].includes(String(item.lokasi_pabrik || '').toUpperCase());
        const ratio = parseFloat(item.ratio) || 0;

        let existingInput = document.getElementById(`cng_split_${item.produksi_id}`);
        let splitVal = 0;
        if (!forceProportional && userHasManuallyEditedCngSplit && existingInput) {
            splitVal = parseFloat(existingInput.value) || 0;
        } else {
            splitVal = Math.round(totalMmbtu * ratio * 10000) / 10000;
        }

        const estRp = Math.round(splitVal * cngTarif);

        html += `
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; background: #ffffff; padding: 0.45rem 0.65rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                <div style="display: flex; align-items: center; gap: 0.4rem; min-width: 170px;">
                    <span style="font-size: 0.7rem; background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; padding: 1px 5px; border-radius: 4px; font-weight: 700;">
                        ${isBmb ? 'BMB' : 'MFI'}
                    </span>
                    <div>
                        <strong style="font-size: 0.775rem; color: #0f172a;">Shift ${item.shift_cd || 'A'} &bull; ${item.lini_produksi || 'Lini Manual'}</strong>
                        <div style="font-size: 0.69rem; color: #64748b;">${item.produksi_no || ''} &bull; Proporsi ${item.proporsi_persen}%</div>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 0.35rem;">
                    <input type="number" step="any" min="0" 
                           name="cng_split[${item.produksi_id}]" 
                           id="cng_split_${item.produksi_id}" 
                           value="${splitVal}" 
                           data-ratio="${ratio}" 
                           data-doc-id="${item.produksi_id}"
                           oninput="onCngSplitInputChanged(this)"
                           style="width: 100px; height: 30px; font-family: monospace; font-size: 0.8rem; font-weight: 700; text-align: right; border: 1.5px solid #cbd5e1; border-radius: 4px; padding: 2px 6px;" 
                           title="Ketik manual MMBTU jika ingin mengubah alokasi untuk pabrik ini">
                    <span style="font-size: 0.75rem; font-weight: 600; color: #475569;">MMBTU</span>
                    <span id="cng_split_rp_${item.produksi_id}" style="font-size: 0.75rem; font-weight: 700; color: #0f172a; min-width: 110px; text-align: right;">
                        &approx; Rp ${estRp.toLocaleString('id-ID')}
                    </span>
                </div>
            </div>
        `;
    });

    container.innerHTML = html;
    validateCngSplitSum();
}

function resetCngSplitToProportional() {
    userHasManuallyEditedCngSplit = false;
    updateCngSplitInputs(true);
}

function onCngSplitInputChanged(inputEl) {
    userHasManuallyEditedCngSplit = true;
    const cngTarif = parseFloat(document.getElementById('cng_tarif')?.value) || 0;
    const docId = inputEl.getAttribute('data-doc-id');
    const val = parseFloat(inputEl.value) || 0;
    const rpEl = document.getElementById(`cng_split_rp_${docId}`);
    if (rpEl) {
        rpEl.textContent = `≈ Rp ${Math.round(val * cngTarif).toLocaleString('id-ID')}`;
    }
    validateCngSplitSum();
}

function validateCngSplitSum() {
    const msgEl = document.getElementById('cngSplitValidationMsg');
    if (!msgEl || !currentProduksiData || !Array.isArray(currentProduksiData.dokumen_list)) return;

    if (currentProduksiData.dokumen_list.length <= 1) {
        msgEl.style.display = 'none';
        return;
    }

    const totalMmbtu = parseFloat(document.getElementById('cng_mmbtu')?.value) || 0;
    let sumSplit = 0;
    currentProduksiData.dokumen_list.forEach(item => {
        const inp = document.getElementById(`cng_split_${item.produksi_id}`);
        if (inp) sumSplit += (parseFloat(inp.value) || 0);
    });

    const diff = Math.abs(sumSplit - totalMmbtu);
    if (diff > 0.05 && totalMmbtu > 0) {
        msgEl.style.display = 'block';
        msgEl.innerHTML = `⚠️ Perhatian: Total alokasi pabrik (${sumSplit.toFixed(2)} MMBTU) selisih dengan meteran induk (${totalMmbtu.toFixed(2)} MMBTU). Silakan sesuaikan atau klik 'Reset Proporsional'.`;
    } else {
        msgEl.style.display = 'none';
    }
}

/**
 * Render tabel rincian bahan yang digunakan dari dokumen pengeluaran gudang (BPPB)
 */
function toggleBppbDetailTable() {
    const col = document.getElementById('bppbDetailCollapse');
    const btn = document.getElementById('btnToggleBppbTable');
    if (!col) return;
    const isHidden = col.style.display === 'none' || col.style.display === '';
    col.style.display = isHidden ? 'block' : 'none';
    if (btn) btn.textContent = isHidden ? 'Sembunyikan Rincian' : 'Lihat Rincian Item';
}

function renderPemakaianBahan(items, bppbHdr) {
    // Info Header BPPB
    const metaDoc = document.getElementById('bppbMetaDocHpp');
    const sharedLine = document.getElementById('bppbSharedNoteLine');
    const collapseBox = document.getElementById('bppbDetailCollapse');
    const toggleBtn = document.getElementById('btnToggleBppbTable');

    if (collapseBox) collapseBox.style.display = 'none';
    if (toggleBtn) toggleBtn.textContent = 'Lihat Rincian Item';

    const isShared = Boolean(currentProduksiData?.is_shared_bppb);
    const activeTotal = isShared
        ? (currentProduksiData?.total_bahan_nilai ?? bppbHdr?.share_nilai ?? 0)
        : (bppbHdr?.total_nilai ?? 0);

    if (bppbHdr) {
        const docRaw = bppbHdr.pakai_raw || bppbHdr.pakai_no || '-';
        setTxt('lblBppbNo', docRaw);
        setTxt('lblBppbTgl', bppbHdr.pakai_tgl || '-');
        setTxt('lblBppbGudang', bppbHdr.gudang_nm || '-');
        setTxt('lblBppbTotal', `Rp ${formatRp(activeTotal)}`);
        if (metaDoc) {
            metaDoc.textContent = `${bppbHdr.gudang_nm || 'Gudang Bahan'} • Tanggal ${bppbHdr.pakai_tgl || '-'}`;
        }
        if (sharedLine) {
            if (isShared) {
                const pct = currentProduksiData?.bppb_share_pct ?? 100;
                const fullBppb = currentProduksiData?.bppb_full_nilai ?? bppbHdr.total_nilai ?? 0;
                const wipDoc = formatNum(currentProduksiData?.total_wip_qty || 0);
                const wipTot = formatNum(currentProduksiData?.total_wip_entity || 0);
                sharedLine.innerHTML = `Porsi <strong>${pct}%</strong> dari total BPPB ${docRaw} (Rp ${formatRp(fullBppb)}) sesuai hasil WIP ${wipDoc} / ${wipTot} kg agar biaya tidak terhitung ganda.`;
                sharedLine.style.display = 'block';
            } else {
                sharedLine.style.display = 'none';
            }
        }
    } else {
        setTxt('lblBppbNo', '-');
        setTxt('lblBppbTgl', '-');
        setTxt('lblBppbGudang', '-');
        setTxt('lblBppbTotal', 'Rp 0');
        if (metaDoc) metaDoc.textContent = '-';
        if (sharedLine) sharedLine.style.display = 'none';
    }

    bppbOriginalItems = JSON.parse(JSON.stringify(items || []));
    bppbCurrentItems = JSON.parse(JSON.stringify(items || []));
    isBppbUnlocked = false;

    renderPemakaianTableOnly();
    syncBppbToHiddenInputsAndSummary();
    updateKoreksiButtonState();
}

/**
 * Toggle kunci/buka mode koreksi nilai BPPB
 */
function toggleKoreksiBppb() {
    if (!bppbCurrentItems || bppbCurrentItems.length === 0) return;
    isBppbUnlocked = !isBppbUnlocked;
    updateKoreksiButtonState();
    renderPemakaianTableOnly();
}

/**
 * Update tampilan tombol Koreksi dan tombol Reset (Dinonaktifkan: BPPB bersifat Read-Only)
 */
function updateKoreksiButtonState() {
    const btn = document.getElementById('btnToggleKoreksiBppb');
    const btnReset = document.getElementById('btnResetBppb');
    if (btn) btn.style.display = 'none';
    if (btnReset) btnReset.style.display = 'none';
}

/**
 * Kembalikan seluruh baris ke nilai asli BPPB Gudang
 */
function resetBppbToOriginal() {
    if (!bppbOriginalItems || bppbOriginalItems.length === 0) return;
    bppbCurrentItems = JSON.parse(JSON.stringify(bppbOriginalItems));
    syncBppbToHiddenInputsAndSummary();
    renderPemakaianTableOnly();
    updateKoreksiButtonState();
    calcAllHpp();
}

/**
 * Event listener saat subtotal nilai suatu baris BPPB diubah
 */
function onBppbSubtotalChange(idx, val) {
    if (!bppbCurrentItems[idx]) return;
    const rawNum = parseFloat(val) || 0;
    bppbCurrentItems[idx].subtotal_nilai = rawNum;
    bppbCurrentItems[idx].is_modified = true;

    const qty = parseFloat(bppbCurrentItems[idx].qty_keluar) || 0;
    if (qty > 0) {
        bppbCurrentItems[idx].harga_satuan = Math.round((rawNum / qty) * 100) / 100;
        const cellHarga = document.getElementById(`bppb_cell_harga_${idx}`);
        if (cellHarga) cellHarga.textContent = `Rp ${formatRp(bppbCurrentItems[idx].harga_satuan)}`;
    }

    syncBppbToHiddenInputsAndSummary();
    updateKoreksiButtonState();
    calcAllHpp();
}

/**
 * Render ulang isi tbody tabel pemakaian BPPB
 */
function renderPemakaianTableOnly() {
    const tbody = document.getElementById('pemakaianTableBody');
    const tfoot = document.getElementById('pemakaianTableFoot');
    const badgeItem = document.getElementById('badgeJumlahItemBppb');
    const badgeTotalVal = document.getElementById('badgeTotalBahanNilaiHpp');
    if (!tbody) return;
    tbody.innerHTML = '';

    if (!bppbCurrentItems || bppbCurrentItems.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="8" style="padding: 1.5rem 1rem; text-align: center; vertical-align: middle; color: #94a3b8; font-style: italic; font-size: 0.875rem;">
                    Tidak ditemukan data rincian pemakaian bahan gudang (BPPB) yang terhubung dengan SPK ini.
                </td>
            </tr>
        `;
        if (badgeItem) badgeItem.textContent = '0 Item Bahan';
        if (badgeTotalVal) badgeTotalVal.textContent = 'Total: Rp 0';
        if (tfoot) tfoot.style.display = 'none';
        return;
    }

    if (badgeItem) badgeItem.textContent = `${bppbCurrentItems.length} Item Bahan`;

    let subtotalBahan = 0;
    let totalQtyBahan = 0;

    bppbCurrentItems.forEach((item, idx) => {
        const itemVal = parseFloat(item.subtotal_nilai || 0);
        const itemQty = parseFloat(item.qty_keluar || 0);
        subtotalBahan += itemVal;
        totalQtyBahan += itemQty;

        const isMultiDoc = Boolean(currentProduksiData && Array.isArray(currentProduksiData.dokumen_list) && currentProduksiData.dokumen_list.length > 1);
        const isBmbRow = ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR'].includes(String(item.lokasi_pabrik || '').toUpperCase());
        const pabrikBadge = item.lokasi_pabrik ? (
            isBmbRow
                ? `<span style="display: inline-block; font-size: 0.65rem; font-weight: 700; padding: 1px 5px; border-radius: 4px; background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; margin-right: 6px; flex-shrink: 0;">BMB</span>`
                : `<span style="display: inline-block; font-size: 0.65rem; font-weight: 700; padding: 1px 5px; border-radius: 4px; background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; margin-right: 6px; flex-shrink: 0;">MFI</span>`
        ) : '';
        const spkSubtitle = '';

        const rowBg = (idx % 2 === 1) ? '#f8fafc' : '#ffffff';
        const tr = document.createElement('tr');
        tr.style.cssText = `background: ${rowBg}; border-bottom: 1px solid #e2e8f0; transition: background 0.12s;`;
        tr.onmouseover = () => { tr.style.background = '#f1f5f9'; };
        tr.onmouseout = () => { tr.style.background = rowBg; };

        tr.innerHTML = `
            <td style="padding: 0.75rem 0.5rem; text-align: center; vertical-align: middle; color: #64748b; font-weight: 600; font-size: 0.875rem;">${idx + 1}</td>
            <td style="padding: 0.75rem 0.5rem; text-align: center; vertical-align: middle;">
                <span style="display: inline-block; font-size: 0.775rem; font-weight: 600; color: #334155; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 0.2rem 0.55rem; border-radius: 4px;">${item.kategori_bahan || 'Bahan Baku'}</span>
            </td>
            <td style="padding: 0.75rem 0.5rem; text-align: center; vertical-align: middle; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 0.875rem; font-weight: 600; color: #1e293b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${item.barang_cd || '-'}</td>
            <td style="padding: 0.75rem 0.85rem; text-align: left; vertical-align: middle;">
                <div style="display: flex; align-items: center;">
                    ${pabrikBadge}<span style="font-weight: 700; color: #0f172a; font-size: 0.88rem; line-height: 1.3;">${item.barang_nm}</span>
                </div>
                ${spkSubtitle}
            </td>
            <td style="padding: 0.75rem 0.5rem; text-align: center; vertical-align: middle; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 0.875rem; font-weight: 600; color: #1e293b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${item.batch_no || '-'}</td>
            <td style="padding: 0.75rem 0.85rem; text-align: right; vertical-align: middle; font-weight: 700; color: #0f172a; font-size: 0.925rem; font-variant-numeric: tabular-nums; white-space: nowrap;">
                ${formatNum(itemQty)} <span style="font-weight: 500; font-size: 0.775rem; color: #64748b;">${item.satuan_cd || 'KG'}</span>
            </td>
            <td style="padding: 0.75rem 0.85rem; text-align: right; vertical-align: middle; font-size: 0.875rem; font-weight: 600; color: #334155; font-variant-numeric: tabular-nums; white-space: nowrap;" id="bppb_cell_harga_${idx}">
                Rp ${formatRp(item.harga_satuan)}
            </td>
            <td style="padding: 0.75rem 0.85rem; text-align: right; vertical-align: middle; font-weight: 800; color: #0f172a; font-size: 0.925rem; font-variant-numeric: tabular-nums; white-space: nowrap;">
                Rp ${formatRp(itemVal)}
            </td>
        `;
        tbody.appendChild(tr);
    });

    const isShared = Boolean(currentProduksiData?.is_shared_bppb);
    const activeTotal = isShared
        ? (currentProduksiData?.total_bahan_nilai ?? subtotalBahan)
        : subtotalBahan;

    if (badgeTotalVal) {
        badgeTotalVal.textContent = isShared
            ? `Porsi SPK: Rp ${formatRp(activeTotal)}`
            : `Total: Rp ${formatRp(subtotalBahan)}`;
    }

    if (tfoot) {
        tfoot.style.display = 'table-footer-group';
        const footVal = document.getElementById('lblSubtotalPemakaian');
        if (footVal) footVal.textContent = `Rp ${formatRp(subtotalBahan)}`;
        const footQty = document.getElementById('tfootTotalBppbQty');
        if (footQty) footQty.textContent = `${formatNum(totalQtyBahan)} KG`;

        const sharedRow = document.getElementById('tfootBppbSharedRow');
        const sharedDesc = document.getElementById('lblSharedBppbDesc');
        const sharedVal = document.getElementById('lblSharedBppbVal');
        if (sharedRow) {
            if (isShared) {
                sharedRow.style.display = 'table-row';
                if (sharedDesc) {
                    const pct = currentProduksiData?.bppb_share_pct ?? 100;
                    const rawNo = currentProduksiData?.pakai_raw_no || 'BPPB';
                    const wipDoc = formatNum(currentProduksiData?.total_wip_qty || 0);
                    const wipTot = formatNum(currentProduksiData?.total_wip_entity || 0);
                    sharedDesc.textContent = `Porsi Biaya Bahan SPK Ini (${pct}% dari BPPB ${rawNo}, sesuai bobot WIP ${wipDoc} / ${wipTot} kg):`;
                }
                if (sharedVal) {
                    sharedVal.textContent = `Rp ${formatRp(activeTotal)}`;
                }
            } else {
                sharedRow.style.display = 'none';
            }
        }
    }
}

/**
 * Sinkronkan nilai item BPPB ke hidden inputs dan kartu rekapitulasi ringkas
 */
function syncBppbToHiddenInputsAndSummary() {
    let sSingkong = 0;
    let sMinyak = 0;
    let sBumbu = 0;
    let sKartonBaru = 0;
    let sKartonBekas = 0;
    let sPlastikHd = 0;
    let sLakbanBesar = 0;
    let sLakbanKecil = 0;
    let sTaliRafia = 0;
    let totalBahan = 0;
    let isAnyModified = false;

    bppbCurrentItems.forEach((item, idx) => {
        const subtotal = parseFloat(item.subtotal_nilai) || 0;
        totalBahan += subtotal;
        if (bppbOriginalItems[idx] && Math.abs(subtotal - (bppbOriginalItems[idx].subtotal_nilai || 0)) > 1) {
            isAnyModified = true;
        }

        const nmUpper = (item.barang_nm || '').toUpperCase();
        const cdUpper = (item.barang_cd || '').toUpperCase();

        if (nmUpper.includes('SINGKONG') || cdUpper.startsWith('BB-SK') || cdUpper.includes('SNG')) {
            sSingkong += subtotal;
        } else if (nmUpper.includes('MINYAK') || cdUpper.includes('MSW') || cdUpper.includes('MKL')) {
            sMinyak += subtotal;
        } else if (nmUpper.includes('KARTON') && (nmUpper.includes('BEKAS') || cdUpper.includes('BKS'))) {
            sKartonBekas += subtotal;
        } else if (nmUpper.includes('KARTON')) {
            sKartonBaru += subtotal;
        } else if (nmUpper.includes('PLASTIK')) {
            sPlastikHd += subtotal;
        } else if (nmUpper.includes('LAKBAN') && nmUpper.includes('BESAR')) {
            sLakbanBesar += subtotal;
        } else if (nmUpper.includes('LAKBAN') && (nmUpper.includes('KECIL') || nmUpper.includes('BENING') || nmUpper.includes('COKLAT'))) {
            sLakbanKecil += subtotal;
        } else if (nmUpper.includes('RAFIA') || nmUpper.includes('TALI')) {
            sTaliRafia += subtotal;
        } else {
            sBumbu += subtotal;
        }
    });

    const totalFullBppb = totalBahan;

    // Jika BPPB dipakai bersama lintas SPK & tidak diubah manual, pakai alokasi eksak dari backend
    const allocCats = (!isAnyModified && currentProduksiData?.is_shared_bppb)
        ? currentProduksiData?.bppb_allocated_categories
        : null;

    if (allocCats) {
        setVal('singkong_nilai', allocCats.singkong_nilai || 0);
        setVal('minyak_nilai', allocCats.minyak_nilai || 0);
        setVal('bumbu_nilai', allocCats.bumbu_nilai || 0);
        setVal('karton_baru_nilai', allocCats.karton_baru_nilai || 0);
        setVal('karton_bekas_nilai', allocCats.karton_bekas_nilai || 0);
        setVal('plastik_hd_nilai', allocCats.plastik_hd_nilai || 0);
        setVal('lakban_besar_nilai', allocCats.lakban_besar_nilai || 0);
        setVal('lakban_kecil_nilai', allocCats.lakban_kecil_nilai || 0);
        setVal('tali_rafia_nilai', allocCats.tali_rafia_nilai || 0);
        totalBahan = parseFloat(allocCats.total_bahan_nilai || 0);
    } else {
        // Update Hidden Inputs
        setVal('singkong_nilai', sSingkong);
        setVal('minyak_nilai', sMinyak);
        setVal('bumbu_nilai', sBumbu);
        setVal('karton_baru_nilai', sKartonBaru);
        setVal('karton_bekas_nilai', sKartonBekas);
        setVal('plastik_hd_nilai', sPlastikHd);
        setVal('lakban_besar_nilai', sLakbanBesar);
        setVal('lakban_kecil_nilai', sLakbanKecil);
        setVal('tali_rafia_nilai', sTaliRafia);
    }

    // Update Table Foot (lblSubtotalPemakaian = nilai BPPB utuh, lblSharedBppbVal = porsi SPK)
    setTxt('lblSubtotalPemakaian', `Rp ${formatRp(totalFullBppb)}`);
    setTxt('lblSharedBppbVal', `Rp ${formatRp(totalBahan)}`);

    // Update Summary Cards (sesuai porsi SPK ini bila BPPB dibagi)
    const totalUtama = allocCats
        ? (parseFloat(allocCats.singkong_nilai || 0) + parseFloat(allocCats.minyak_nilai || 0) + parseFloat(allocCats.bumbu_nilai || 0))
        : (sSingkong + sMinyak + sBumbu);
    const totalKemasan = allocCats
        ? (parseFloat(allocCats.karton_baru_nilai || 0) + parseFloat(allocCats.karton_bekas_nilai || 0) + parseFloat(allocCats.plastik_hd_nilai || 0) + parseFloat(allocCats.lakban_besar_nilai || 0) + parseFloat(allocCats.lakban_kecil_nilai || 0) + parseFloat(allocCats.tali_rafia_nilai || 0))
        : (sKartonBaru + sKartonBekas + sPlastikHd + sLakbanBesar + sLakbanKecil + sTaliRafia);

    setTxt('dispSumBahanUtama', `Rp ${formatRp(totalUtama)}`);
    setTxt('dispSumKemasan', `Rp ${formatRp(totalKemasan)}`);
    setTxt('dispSumTotalBahan', `Rp ${formatRp(totalBahan)}`);

    const stEl = document.getElementById('dispSumBppbStatus');
    if (stEl) {
        if (isAnyModified) {
            stEl.className = 'bppb-breakdown-status status-modified';
            stEl.textContent = '✎ Disesuaikan Manual';
        } else if (allocCats && currentProduksiData?.is_shared_bppb) {
            stEl.className = 'bppb-breakdown-status';
            stEl.textContent = `✓ Porsi ${currentProduksiData.bppb_share_pct}% BPPB Gudang`;
        } else {
            stEl.className = 'bppb-breakdown-status';
            stEl.textContent = '✓ Sesuai BPPB Gudang';
        }
    }
}

/**
 * Isi formulir biaya bahan, gas CNG, dan tenaga kerja
 */
function populateCostingForm(data) {
    // Hidden inputs & summaries are already populated by syncBppbToHiddenInputsAndSummary()
    if (!bppbCurrentItems || bppbCurrentItems.length === 0) {
        setVal('singkong_nilai', data.singkong_nilai || 0);
        setVal('minyak_nilai', data.minyak_nilai || 0);
        setVal('bumbu_nilai', data.bumbu_nilai || 0);
        setVal('karton_baru_nilai', data.karton_baru_nilai || 0);
        setVal('karton_bekas_nilai', data.karton_bekas_nilai || 0);
        setVal('plastik_hd_nilai', data.plastik_hd_nilai || 0);
        setVal('lakban_besar_nilai', data.lakban_besar_nilai || 0);
        setVal('lakban_kecil_nilai', data.lakban_kecil_nilai || 0);
        setVal('tali_rafia_nilai', data.tali_rafia_nilai || 0);
    }

    // Utilitas Gas CNG
    document.getElementById('cng_mmbtu').value = data.cng_mmbtu || 0;
    const isDocFinalized = (data.hpp_finalized_at !== null && data.hpp_finalized_at !== undefined) && parseFloat(data.cng_nilai || 0) > 0;
    const activeStandardUsd = window.appConfig?.defaultCngTarifUsd || 15.00;
    document.getElementById('cng_tarif_usd').value = isDocFinalized && parseFloat(data.cng_tarif_usd || 0) > 0
        ? data.cng_tarif_usd
        : (data.cng_tarif_usd || activeStandardUsd);
    document.getElementById('cng_kurs_jisdor').value = data.cng_kurs_jisdor || window.appConfig?.defaultCngKursJisdor || 18278.00;
    calcCngFromTarif();
    const cngNilai = data.cng_nilai || 0;
    document.getElementById('cng_nilai').value = cngNilai;
    const elDispCng = document.getElementById('disp_cng_nilai');
    if (elDispCng) elDispCng.textContent = formatRp(cngNilai);
    updateCngFormulaLabel(data.cng_mmbtu || 0, data.cng_tarif || window.appConfig.defaultCngTarif || 263001.00);

    const helpKurs = document.getElementById('helpKursJisdor');
    if (helpKurs && data.cng_kurs_date) {
        const effectiveKurs = data.cng_kurs_jisdor || window.appConfig?.defaultCngKursJisdor || 18252;
        const ket = data.cng_kurs_ket || 'Kurs acuan BI';
        const isExact = !ket.includes('sebelumnya') && !ket.includes('terakhir') && !ket.includes('belum rilis');
        const color = isExact ? '#059669' : '#d97706';
        helpKurs.innerHTML = `Referensi resmi BI: <strong>Rp ${formatRp(effectiveKurs)}</strong> (${data.cng_kurs_date} &bull; <span style="color: ${color}; font-weight: 600;">${ket}</span>)`;
    }

    // Tenaga Kerja Langsung Produksi (BTKL) dari Manajemen Karyawan
    const langsungOrg = parseInt(data.tk_langsung_org) || parseInt(data.tk_jumlah_org) || (data.labor_sync?.tk_langsung_org ?? 0);
    const langsungNilai = parseFloat(data.tk_langsung_nilai) || parseFloat(data.tk_total_nilai) || (data.labor_sync?.tk_langsung_nilai ?? 0);

    const elLangsungOrg = document.getElementById('tk_langsung_org');
    const elLangsungNilai = document.getElementById('tk_langsung_nilai');
    const elTidakOrg = document.getElementById('tk_tidak_langsung_org');
    const elTidakNilai = document.getElementById('tk_tidak_langsung_nilai');

    if (elLangsungOrg) elLangsungOrg.value = langsungOrg;
    if (elLangsungNilai) elLangsungNilai.value = langsungNilai;
    if (elTidakOrg) elTidakOrg.value = 0;
    if (elTidakNilai) elTidakNilai.value = 0;

    const targetLaborLabel = getLaborCategoryLabel(data.lini_produksi, data.labor_sync?.tk_langsung_label);
    if (document.getElementById('lblLangsungGroup')) {
        document.getElementById('lblLangsungGroup').textContent = targetLaborLabel;
    }

    calcLaborSplit();

    const helpTk = document.getElementById('helpTkSync');
    if (helpTk) {
        if (data.labor_sync && data.labor_sync.is_synced && (data.labor_sync.tk_langsung_org > 0 || data.labor_sync.tk_langsung_nilai > 0)) {
            helpTk.innerHTML = `✓ Tersinkron dari Modul Absensi: <strong>${data.labor_sync.tk_langsung_org || 0} orang</strong> (Rp ${formatRp(data.labor_sync.tk_langsung_nilai || 0)})`;
            helpTk.style.color = '#059669';
        } else if (langsungOrg > 0 || langsungNilai > 0) {
            helpTk.innerHTML = `Tenaga Kerja Langsung: <strong>${langsungOrg} orang</strong> (Rp ${formatRp(langsungNilai)})`;
            helpTk.style.color = '#64748b';
        } else {
            helpTk.innerHTML = `Data absensi belum tercatat di Modul Karyawan untuk tanggal ini (nilai 0, dapat diisi manual).`;
            helpTk.style.color = '#64748b';
        }
    }

    updateMultiplierPreview();
}

/**
 * Render tabel alokasi HPP per jenis produk WIP
 */
function renderAllocationTable(outputs, defaultHppPerKg) {
    const tbody = document.getElementById('allocationTableBody');
    tbody.innerHTML = '';

    if (!outputs || outputs.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="table-empty-row">
                    <div class="empty-info-msg">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Tidak ada item output WIP pada SPK ini untuk dialokasikan.</span>
                    </div>
                </td>
            </tr>
        `;
        return;
    }

    // Jika belum difinalisasi oleh Finance, hitung rata-rata segar dari total biaya terbaru agar selalu 100% balance
    const isAlreadyFinalized = Boolean(currentProduksiData && (
        currentProduksiData.hpp_finalized_at ||
        parseFloat(currentProduksiData.cng_nilai || 0) > 0 ||
        parseFloat(currentProduksiData.tk_total_nilai || 0) > 0
    ));

    const currentTotalBiaya = getParsedTotalBiaya() || parseFloat(currentProduksiData?.total_bahan_nilai || currentProduksiData?.total_biaya_produksi || 0);
    const freshAvgHpp = (currentProduksiData && parseFloat(currentProduksiData.total_wip_qty || 0) > 0)
        ? Math.round((currentTotalBiaya / parseFloat(currentProduksiData.total_wip_qty)) * 100) / 100
        : defaultHppPerKg;

    let sumSavedAlloc = 0;
    outputs.forEach(it => {
        sumSavedAlloc += (parseFloat(it.qty_kg || 0) * parseFloat(it.hpp_satuan || 0));
    });
    const isSavedBalanced = isAlreadyFinalized && currentTotalBiaya > 0 && Math.abs(sumSavedAlloc - currentTotalBiaya) <= 150;
    activeAllocMode = isSavedBalanced ? 'preserve' : 'auto_avg';
    initialLoadedBiaya = currentTotalBiaya;

    // Urutkan selalu Produk Utama paling atas (Tier 1), disusul Berko (Tier 2), Lengket (Tier 3), Afval/Remahan (Tier 4)
    outputs.sort((a, b) => {
        const aNm = (a.barang_nm || '').toUpperCase();
        const aCd = (a.barang_cd || '').toUpperCase();
        const aKat = (a.kategori_output || '').toUpperCase();
        const bNm = (b.barang_nm || '').toUpperCase();
        const bCd = (b.barang_cd || '').toUpperCase();
        const bKat = (b.kategori_output || '').toUpperCase();

        const getTier = (nm, cd, kat) => {
            const isLengket = nm.includes('LENGKET') || cd.includes('LGT') || kat.includes('LGT') || kat.includes('LENGKET');
            const isBerko = !isLengket && (nm.includes('BERKO') || cd.includes('BRK') || kat.includes('BERKO') || kat.includes('BRK') || kat.includes('KW2'));
            const isAfval = nm.includes('AFVAL') || nm.includes('REMAHAN') || kat.includes('AFVAL') || cd.includes('AFV') || kat.includes('RMH');
            if (isBerko) return 2;
            if (isLengket) return 3;
            if (isAfval) return 4;
            return 1;
        };

        const tierA = getTier(aNm, aCd, aKat);
        const tierB = getTier(bNm, bCd, bKat);
        if (tierA !== tierB) return tierA - tierB;
        return (parseFloat(b.qty_kg) || 0) - (parseFloat(a.qty_kg) || 0);
    });

    outputs.forEach((item, idx) => {
        const bNmUpper = (item.barang_nm || '').toUpperCase();
        const bCdUpper = (item.barang_cd || '').toUpperCase();
        const kUpper = (item.kategori_output || '').toUpperCase();
        const gUpper = (item.grade_cd || '').toUpperCase();

        const isHold = gUpper === 'HOLD' || bCdUpper.includes('HLD') || bNmUpper.includes('HOLD');
        const isAfkir = bCdUpper.includes('AFK') || bNmUpper.includes('AFKIR');
        const isKw2 = isAfkir || gUpper === 'KW2' || 
                      bNmUpper.includes('BERKO') || bNmUpper.includes('LENGKET') || bNmUpper.includes('REMAHAN') ||
                      bCdUpper.includes('BRK') || bCdUpper.includes('LGT') || bCdUpper.includes('RMH') ||
                      kUpper.includes('BERKO') || kUpper.includes('LENGKET') || kUpper.includes('REMAHAN');

        let itemHpp = isSavedBalanced && item.hpp_satuan > 0 ? item.hpp_satuan : freshAvgHpp;
        if (!isSavedBalanced && isAfkir) {
            itemHpp = 0; // Barang langsung afkir otomatis HPP Rp 0
        }
        const itemNilai = Math.round(item.qty_kg * itemHpp);

        const categoryBadge = isHold
            ? `<span class="badge-grade" style="background: #fffbeb; color: #b45309; border: 1px solid #fde68a;">HOLD QC</span>`
            : (isAfkir
                ? `<span class="badge-grade" style="background: #fef2f2; color: #dc2626; border: 1px solid #fecaca;">AFKIR (Rp 0)</span>`
                : `<span class="badge-grade ${isKw2 ? 'badge-kw2' : 'badge-kw1'}">${item.kategori_output || (isKw2 ? 'WIP-BRK' : 'WIP-ASB')}</span>`);

        const isBmbRow = ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR'].includes(String(item.lokasi_pabrik || '').toUpperCase());
        const pabrikBadge = item.lokasi_pabrik ? (
            isBmbRow
                ? `<span style="display: inline-block; font-size: 0.65rem; font-weight: 700; padding: 1px 5px; border-radius: 4px; background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; margin-right: 4px;">BMB</span>`
                : `<span style="display: inline-block; font-size: 0.65rem; font-weight: 700; padding: 1px 5px; border-radius: 4px; background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; margin-right: 4px;">MFI</span>`
        ) : '';
        const spkRef = item.produksi_no ? `<span style="font-size: 0.675rem; color: #94a3b8; font-family: monospace;">(${item.produksi_no})</span>` : '';

        const tr = document.createElement('tr');
        tr.setAttribute('data-output-id', item.output_id);
        tr.setAttribute('data-qty-kg', item.qty_kg);
        tr.setAttribute('data-grade', isHold ? 'HOLD' : (isKw2 ? 'KW2' : 'KW1'));
        tr.setAttribute('data-is-kw2', isKw2 ? '1' : '0');
        tr.setAttribute('data-is-pure-afkir', isAfkir ? '1' : '0');

        tr.innerHTML = `
            <td>${idx + 1}</td>
            <td>
                <div>${pabrikBadge}<strong>${item.barang_nm}</strong> ${spkRef}</div>
                <div style="font-size: 0.725rem; color: #64748b;">${item.barang_cd}</div>
            </td>
            <td>
                ${categoryBadge}
            </td>
            <td>
                <span style="font-family: monospace; font-size: 0.775rem;">${item.batch_no || '-'}</span>
            </td>
            <td style="text-align: right; font-weight: 700;">
                ${formatNum(item.qty_kg)} kg
            </td>
            <td>
                <input type="number" step="any" min="0" 
                       name="output_hpp[${item.output_id}]" 
                       id="input_hpp_${item.output_id}" 
                       class="input-table-hpp" 
                       value="${itemHpp}" 
                       oninput="onOutputHppChange(${item.output_id})">
            </td>
            <td style="text-align: right; font-weight: 700; color: #0f172a;" id="lbl_nilai_${item.output_id}">
                Rp ${formatRp(itemNilai)}
            </td>
        `;
        tbody.appendChild(tr);
    });

    populateTargetMultiplierDropdown(outputs);
}

/**
 * Dinamisasikan opsi pilihan baris acuan pengali sesuai produk KW 2 / afkir yang riil ada di tabel
 */
function populateTargetMultiplierDropdown(outputs) {
    const sel = document.getElementById('targetMultiplierRow');
    if (!sel) return;

    const prevVal = sel.value;
    sel.innerHTML = '';

    // Opsi 1: Semua KW 2 Sekaligus
    const optAll = document.createElement('option');
    optAll.value = 'all_kw2';
    optAll.textContent = 'Semua KW 2 (Berko & Remahan Sekaligus)';
    sel.appendChild(optAll);

    // Opsi per baris produk sampingan / KW 2 riil
    if (Array.isArray(outputs)) {
        outputs.forEach((item, idx) => {
            const bNmUpper = (item.barang_nm || '').toUpperCase();
            const bCdUpper = (item.barang_cd || '').toUpperCase();
            const gUpper = (item.grade_cd || '').toUpperCase();
            const kUpper = (item.kategori_output || '').toUpperCase();

            const isKw2 = gUpper.includes('KW2') || gUpper.includes('AFKIR') || gUpper.includes('BS') ||
                          bNmUpper.includes('BERKO') || bNmUpper.includes('REMAHAN') ||
                          bNmUpper.includes('LENGKET') || bCdUpper.includes('BRK') || bCdUpper.includes('RMH') ||
                          kUpper.includes('BERKO') || kUpper.includes('REMAHAN') || kUpper.includes('LENGKET');

            if (isKw2) {
                const opt = document.createElement('option');
                opt.value = `out_${item.output_id}`;
                opt.textContent = `Hanya Baris ${idx + 1}: ${item.barang_nm} (${formatNum(item.qty_kg)} kg)`;
                sel.appendChild(opt);
            }
        });
    }

    if (prevVal && sel.querySelector(`option[value="${prevVal}"]`)) {
        sel.value = prevVal;
    }
}

/**
 * Konversi otomatis Nm3 fisik ke MMBTU energi
 */
function calcMmbtuFromNm3() {
    const nm3 = parseFloat(document.getElementById('cng_nm3')?.value) || 0;
    const mmbtuInput = document.getElementById('cng_mmbtu');
    if (mmbtuInput && nm3 > 0) {
        mmbtuInput.value = (nm3 / 27.921).toFixed(4);
    }
    calcCngFromMmbtu();
}

/**
 * Konversi otomatis MMBTU energi ke Nm3 fisik
 */
function calcNm3FromMmbtu() {
    const mmbtu = parseFloat(document.getElementById('cng_mmbtu')?.value) || 0;
    const nm3Input = document.getElementById('cng_nm3');
    if (nm3Input && mmbtu > 0) {
        nm3Input.value = (mmbtu * 27.921).toFixed(3);
    }
    calcCngFromMmbtu();
}

/**
 * Kalkulasi CNG dari MMBTU
 */
function calcCngFromMmbtu() {
    const mmbtu = parseFloat(document.getElementById('cng_mmbtu').value) || 0;
    const tarif = parseFloat(document.getElementById('cng_tarif').value) || 0;
    const total = Math.round(mmbtu * tarif);

    document.getElementById('cng_nilai').value = total;
    const elDispCng = document.getElementById('disp_cng_nilai');
    if (elDispCng) elDispCng.textContent = formatRp(total);

    updateCngFormulaLabel(mmbtu, tarif);
    if (typeof updateCngSplitInputs === 'function') updateCngSplitInputs(false);
    calcAllHpp();
}

/**
 * Kalkulasi CNG dari Tarif USD & Kurs JISDOR
 */
function calcCngFromTarif() {
    const usd = parseFloat(document.getElementById('cng_tarif_usd').value) || 0;
    const jisdor = parseFloat(document.getElementById('cng_kurs_jisdor').value) || 0;
    const mmbtu = parseFloat(document.getElementById('cng_mmbtu').value) || 0;

    const tarifRp = Math.round(usd * jisdor * 100) / 100;
    document.getElementById('cng_tarif').value = tarifRp;

    const total = Math.round(mmbtu * tarifRp);
    document.getElementById('cng_nilai').value = total;
    const elDispCng = document.getElementById('disp_cng_nilai');
    if (elDispCng) elDispCng.textContent = formatRp(total);

    updateCngFormulaLabel(mmbtu, tarifRp);
    if (typeof updateCngSplitInputs === 'function') updateCngSplitInputs(false);
    calcAllHpp();
}

function updateCngFormulaLabel(mmbtu, tarifRp) {
    const lbl = document.getElementById('lblCngFormula');
    if (lbl) {
        lbl.textContent = `${formatNum(mmbtu)} MMBTU × Rp ${formatRp(tarifRp)}`;
    }
}

/**
 * Kalkulasi Tenaga Kerja Langsung (BTKL Produksi)
 */
function calcLaborSplit() {
    const langsungOrg = parseInt(document.getElementById('tk_langsung_org')?.value) || 0;
    const langsungNilai = parseFloat(document.getElementById('tk_langsung_nilai')?.value) || 0;

    const elJml = document.getElementById('tk_jumlah_org');
    const elTotal = document.getElementById('tk_total_nilai');
    const elTarif = document.getElementById('tk_tarif_per_org');
    const elTidakOrg = document.getElementById('tk_tidak_langsung_org');
    const elTidakNilai = document.getElementById('tk_tidak_langsung_nilai');

    const tarifRata = langsungOrg > 0 ? Math.round(langsungNilai / langsungOrg) : 0;

    if (elJml) elJml.value = langsungOrg;
    if (elTotal) elTotal.value = langsungNilai;
    if (elTarif) elTarif.value = tarifRata;
    if (elTidakOrg) elTidakOrg.value = 0;
    if (elTidakNilai) elTidakNilai.value = 0;

    const elDispTk = document.getElementById('disp_tk_total_nilai');
    if (elDispTk) elDispTk.textContent = formatRp(langsungNilai);

    updateLaborFormulaLabel(langsungOrg, langsungNilai);
    calcAllHpp();
}

function calcLaborFromOrg() {
    calcLaborSplit();
}

function calcLaborBreakdown() {
    calcLaborSplit();
}

function getLaborCategoryLabel(lini, rawLabel = '') {
    const liniStr = String(lini || '').toUpperCase();
    const rawStr = String(rawLabel || '').toUpperCase();
    if (liniStr.includes('IFM') || liniStr.includes('IFL') || rawStr.includes('IFM') || rawStr.includes('IFL')) {
        return 'Karyawan Langsung IFM';
    }
    return 'Karyawan Langsung Manual';
}

function updateLaborFormulaLabel(langsungOrg, langsungNilai) {
    const lbl = document.getElementById('lblTkFormula');
    if (lbl) {
        const catLabel = getLaborCategoryLabel(currentProduksiData?.lini_produksi, document.getElementById('lblLangsungGroup')?.textContent);
        const subName = catLabel.replace('Karyawan ', '');
        if (langsungOrg > 0 || langsungNilai > 0) {
            lbl.textContent = `${langsungOrg} Orang ${subName}`;
        } else {
            lbl.textContent = `0 Orang ${subName}`;
        }
    }
}

/**
 * Sinkronisasi Data Tenaga Kerja Langsung dari Modul Absensi Manajemen Karyawan
 * @param {boolean} isManualClick - jika true (diklik user) tampilkan dialog feedback; jika false (auto sync), senyap.
 */
function syncLaborFromKaryawan(isManualClick = false) {
    const tgl = currentProduksiData?.produksi_tgl || '';
    const lini = currentProduksiData?.lini_produksi || '';
    const btn = document.querySelector('.btn-sync-tk');
    if (btn && isManualClick) btn.disabled = true;

    if (!window.appConfig?.syncKaryawanUrl) {
        if (btn && isManualClick) btn.disabled = false;
        return;
    }

    const url = `${window.appConfig.syncKaryawanUrl}?tgl=${encodeURIComponent(tgl)}&lini=${encodeURIComponent(lini)}`;

    fetch(url, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(res => {
        if (res.status === 'success' && res.data) {
            const data = res.data;
            const help = document.getElementById('helpTkSync');
            const targetLaborLabel = getLaborCategoryLabel(lini, data.tk_langsung_label);

            if (data.is_synced && (data.tk_langsung_org > 0 || data.tk_langsung_nilai > 0 || data.tk_total_nilai > 0)) {
                const org = data.tk_langsung_org || data.tk_jumlah_org || 0;
                const nilai = data.tk_langsung_nilai || data.tk_total_nilai || 0;

                if (document.getElementById('tk_langsung_org')) {
                    document.getElementById('tk_langsung_org').value = org;
                }
                if (document.getElementById('tk_langsung_nilai')) {
                    document.getElementById('tk_langsung_nilai').value = nilai;
                }
                if (document.getElementById('tk_tidak_langsung_org')) {
                    document.getElementById('tk_tidak_langsung_org').value = 0;
                }
                if (document.getElementById('tk_tidak_langsung_nilai')) {
                    document.getElementById('tk_tidak_langsung_nilai').value = 0;
                }
                if (document.getElementById('lblLangsungGroup')) {
                    document.getElementById('lblLangsungGroup').textContent = targetLaborLabel;
                }

                calcLaborSplit();

                if (help) {
                    help.innerHTML = `✓ Tersinkron dari Modul Absensi: <strong>${org} orang</strong> (Rp ${formatRp(nilai)})`;
                    help.style.color = '#059669';
                }

                if (isManualClick) {
                    alert(`✅ Data presensi berhasil ditarik dari Manajemen Karyawan:\n• ${targetLaborLabel}: ${org} orang\n• Total Biaya BTKL: Rp ${formatRp(nilai)}\n\n(Catatan: Karyawan packaging & operasional tidak langsung dihitung terpisah).`);
                }
            } else {
                if (document.getElementById('lblLangsungGroup')) {
                    document.getElementById('lblLangsungGroup').textContent = targetLaborLabel;
                }
                // Sesuai instruksi: Jika data absensi kosong / belum tercatat, biarkan 0 (jangan diisi estimasi)
                if (document.getElementById('tk_langsung_org')) document.getElementById('tk_langsung_org').value = 0;
                if (document.getElementById('tk_langsung_nilai')) document.getElementById('tk_langsung_nilai').value = 0;
                if (document.getElementById('tk_tidak_langsung_org')) document.getElementById('tk_tidak_langsung_org').value = 0;
                if (document.getElementById('tk_tidak_langsung_nilai')) document.getElementById('tk_tidak_langsung_nilai').value = 0;

                calcLaborSplit();

                if (help) {
                    help.innerHTML = `Data absensi belum tercatat di Modul Karyawan untuk tanggal ini (nilai dibiarkan 0, dapat diisi manual).`;
                    help.style.color = '#64748b';
                }
                if (isManualClick) {
                    alert(`Informasi Absensi:\n${data.message || 'Data presensi karyawan belum tercatat untuk tanggal ini. Nilai dibiarkan 0.'}`);
                }
            }

            calcAllHpp();
        }
    })
    .catch(err => {
        console.warn('Gagal sync karyawan:', err);
        calcLaborSplit();
        if (isManualClick) {
            alert('Terjadi kendala saat memeriksa data absensi: ' + err.message);
        }
    })
    .finally(() => {
        if (btn && isManualClick) btn.disabled = false;
    });
}

/**
 * Sinkronisasi Kurs JISDOR Bank Indonesia (Selalu Menggunakan Kurs Terkini)
 * @param {boolean} isManualClick - jika true (diklik user) tampilkan dialog feedback; jika false (auto sync), senyap.
 */
function fetchLiveJisdor(isManualClick = false) {
    const btn = document.querySelector('.btn-sync-kurs');
    if (btn && isManualClick) btn.disabled = true;

    // Jika user menekan tombol Sync secara manual, prioritaskan kurs bursa terkini Bank Indonesia (latest=1)
    // Jika auto-sync latar belakang, sesuaikan dengan tanggal produksi SPK terpilih
    const tglProd = currentProduksiData?.produksi_tgl || window.appConfig?.selectedProduksiTgl || '';
    const baseUrl = window.appConfig?.jisdorUrl || '/produksi/kurs-jisdor';
    const url = isManualClick
        ? `${baseUrl}?latest=1`
        : (tglProd ? `${baseUrl}?date=${encodeURIComponent(tglProd)}` : `${baseUrl}?latest=1`);

    fetch(url, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(res => {
        const rate = res.data?.rate || res.rate || res.kurs;
        const dateStr = res.data?.date || res.tanggal_acuan || res.date || '';
        const ketAcuan = res.keterangan_acuan || res.data?.keterangan_acuan || (tglProd ? 'Kurs tanggal produksi' : 'Kurs Bank Indonesia');

        if (rate && rate > 0) {
            document.getElementById('cng_kurs_jisdor').value = rate;
            calcCngFromTarif();

            const help = document.getElementById('helpKursJisdor');
            const isExact = res.is_exact ?? res.data?.is_exact ?? true;
            const color = isExact ? '#059669' : '#d97706';
            if (help) {
                let text = `Referensi resmi BI: <strong>Rp ${formatRp(rate)}</strong> (${dateStr}`;
                if (ketAcuan) {
                    text += ` &bull; <span style="color: ${color}; font-weight: 600;">${ketAcuan}</span>`;
                }
                text += `)`;
                help.innerHTML = text;
            }

            if (isManualClick) {
                alert(`✅ Kurs JISDOR Bank Indonesia berhasil disinkronkan:\nRp ${formatRp(rate)} (Acuan BI: ${dateStr} • ${ketAcuan})`);
            }
        } else {
            if (isManualClick) {
                alert('Gagal mengambil kurs JISDOR Bank Indonesia.');
            }
        }
    })
    .catch(err => {
        console.error('Fetch JISDOR error:', err);
        if (isManualClick) {
            alert('Terjadi kesalahan jaringan saat sync JISDOR: ' + err.message);
        }
    })
    .finally(() => {
        if (btn && isManualClick) btn.disabled = false;
    });
}

/**
 * Hitung Ulang Seluruh Komponen HPP (Bahan + Gas + TK + WIP)
 */
function calcAllHpp() {
    // 1. Hitung Bahan Kemasan
    const kBaru = parseFloat(document.getElementById('karton_baru_nilai')?.value) || 0;
    const kBekas = parseFloat(document.getElementById('karton_bekas_nilai')?.value) || 0;
    const pHd = parseFloat(document.getElementById('plastik_hd_nilai')?.value) || 0;
    const lBesar = parseFloat(document.getElementById('lakban_besar_nilai')?.value) || 0;
    const lKecil = parseFloat(document.getElementById('lakban_kecil_nilai')?.value) || 0;
    const tRafia = parseFloat(document.getElementById('tali_rafia_nilai')?.value) || 0;
    const totalKemasan = kBaru + kBekas + pHd + lBesar + lKecil + tRafia;

    const badgeKemasan = document.getElementById('badgeTotalKemasan');
    if (badgeKemasan) badgeKemasan.textContent = `Rp ${formatRp(totalKemasan)}`;

    // 2. Hitung Bahan Baku Utama
    const singkong = parseFloat(document.getElementById('singkong_nilai')?.value) || 0;
    const minyak = parseFloat(document.getElementById('minyak_nilai')?.value) || 0;
    const bumbu = parseFloat(document.getElementById('bumbu_nilai')?.value) || 0;
    const totalBahan = singkong + minyak + bumbu + totalKemasan;

    // 3. Energi Gas CNG & Tenaga Kerja
    const cngNilai = parseFloat(document.getElementById('cng_nilai')?.value) || 0;
    const cngMmbtu = parseFloat(document.getElementById('cng_mmbtu')?.value) || 0;
    const tkNilai = parseFloat(document.getElementById('tk_total_nilai')?.value) || 0;
    const tkOrg = parseInt(document.getElementById('tk_jumlah_org')?.value) || 0;

    const elDispCng = document.getElementById('disp_cng_nilai');
    if (elDispCng) elDispCng.textContent = formatRp(cngNilai);
    const elDispTk = document.getElementById('disp_tk_total_nilai');
    if (elDispTk) elDispTk.textContent = formatRp(tkNilai);

    // 4. Total Biaya Produksi Manufaktur Shift
    const totalBiayaProduksi = totalBahan + cngNilai + tkNilai;

    // 5. Total Output WIP & HPP Rata-rata
    const totalWipKg = currentProduksiData ? parseFloat(currentProduksiData.total_wip_qty || 0) : 0;
    const rendemenPersen = currentProduksiData ? parseFloat(currentProduksiData.rendemen_persen || 0) : 0;
    const hppRataRata = totalWipKg > 0 ? (totalBiayaProduksi / totalWipKg) : 0;

    // Update KPI Stat Boxes
    document.getElementById('statBahanNilai').textContent = `Rp ${formatRp(totalBahan)}`;
    document.getElementById('statCngNilai').textContent = `Rp ${formatRp(cngNilai)}`;
    document.getElementById('statCngMeta').textContent = `${formatNum(cngMmbtu)} MMBTU (JISDOR BI)`;
    document.getElementById('statTkNilai').textContent = `Rp ${formatRp(tkNilai)}`;
    document.getElementById('statTkMeta').textContent = `${tkOrg} Orang Regu Shift`;
    document.getElementById('statTotalBiaya').textContent = `Rp ${formatRp(totalBiayaProduksi)}`;
    document.getElementById('statTotalWipKg').textContent = `${formatNum(totalWipKg)} kg`;
    document.getElementById('statRendemenMeta').textContent = `Rendemen: ${formatNum(rendemenPersen)}%`;
    document.getElementById('statHppRataRata').textContent = `Rp ${formatRp(Math.round(hppRataRata))}/kg`;

    // 6. Sinkronkan ulang alokasi baris secara otomatis saat komponen biaya berubah
    const rows = Array.from(document.querySelectorAll('#allocationTableBody tr[data-output-id]'));
    if (rows.length > 0 && totalBiayaProduksi > 0) {
        if (activeAllocMode === 'preserve' && initialLoadedBiaya !== null && Math.abs(totalBiayaProduksi - initialLoadedBiaya) > 1) {
            const firstHpp = parseFloat(document.getElementById(`input_hpp_${rows[0].getAttribute('data-output-id')}`)?.value) || 0;
            const hasDiff = rows.some(r => {
                const h = parseFloat(document.getElementById(`input_hpp_${r.getAttribute('data-output-id')}`)?.value) || 0;
                return Math.abs(h - firstHpp) > 1;
            });
            const hasUtama = rows.some(r => r.getAttribute('data-is-kw2') !== '1');
            activeAllocMode = (hasDiff && hasUtama) ? 'sisa' : 'auto_avg';
        }

        if (activeAllocMode === 'auto_avg') {
            resetModeBagiRata(true);
            updateMultiplierPreview();
            return;
        } else if (activeAllocMode === 'rasio') {
            applyRasioProdukUtama(true);
            updateMultiplierPreview();
            return;
        } else if (activeAllocMode === 'sisa') {
            applyMetodePakaiSisa(true);
            updateMultiplierPreview();
            return;
        }
    }

    recalcAllocationTotals(totalBiayaProduksi);
    updateMultiplierPreview();
}

/**
 * Event Listener saat input HPP pada salah satu baris produk berubah
 */
function onOutputHppChange(outputId) {
    activeAllocMode = 'manual';
    const input = document.getElementById(`input_hpp_${outputId}`);
    const tr = input?.closest('tr');
    if (!tr) return;

    const qtyKg = parseFloat(tr.getAttribute('data-qty-kg')) || 0;
    const rawVal = (input.value || '').trim();
    const itemHpp = rawVal === '' ? 0 : (parseFloat(rawVal) || 0);
    const itemNilai = Math.round(qtyKg * itemHpp);

    const lbl = document.getElementById(`lbl_nilai_${outputId}`);
    if (lbl) lbl.textContent = `Rp ${formatRp(itemNilai)}`;

    // Selalu hitung ulang total alokasi dan status seimbang (balance) di footer tanpa menimpa input baris lain
    const totalBiaya = getParsedTotalBiaya();
    recalcAllocationTotals(totalBiaya);
}

/**
 * Hitung Total Nilai Alokasi dari Tabel dan Bandingkan dengan Total Biaya Shift
 */
function recalcAllocationTotals(targetTotalBiaya) {
    const rows = document.querySelectorAll('#allocationTableBody tr[data-output-id]');
    let totalKg = 0;
    let totalNilaiAlokasi = 0;

    rows.forEach(tr => {
        const qty = parseFloat(tr.getAttribute('data-qty-kg')) || 0;
        const outId = tr.getAttribute('data-output-id');
        const input = document.getElementById(`input_hpp_${outId}`);
        const hpp = parseFloat(input?.value) || 0;

        totalKg += qty;
        totalNilaiAlokasi += Math.round(qty * hpp);
    });

    // Update Foot
    const footKg = document.getElementById('footTotalKg');
    const footNilai = document.getElementById('footTotalNilai');
    const footStatus = document.getElementById('footStatusMatch');

    if (footKg) footKg.textContent = `${formatNum(totalKg)} kg`;
    if (footNilai) footNilai.textContent = `Rp ${formatRp(totalNilaiAlokasi)}`;

    const selisih = totalNilaiAlokasi - targetTotalBiaya;
    const alertBox = document.getElementById('balanceAlertBox');
    const alertText = document.getElementById('balanceAlertText');

    if (alertBox && alertText && rows.length > 0 && targetTotalBiaya > 0) {
        alertBox.style.display = 'flex';

        if (Math.abs(selisih) <= 150) { // Toleransi pembulatan Rp 150
            alertBox.className = 'balance-status-alert alert-matched';
            alertText.textContent = `✓ Total alokasi produk WIP seimbang (Balance) dengan Total Biaya Manufaktur: Rp ${formatRp(targetTotalBiaya)}.`;
            if (footStatus) {
                footStatus.style.color = '#059669';
                footStatus.textContent = '✓ Balance (Seimbang)';
            }
        } else if (selisih > 0) {
            alertBox.className = 'balance-status-alert alert-over';
            alertText.textContent = `⚠ Total alokasi lebih tinggi Rp ${formatRp(selisih)} dibanding Total Biaya Produksi (Rp ${formatRp(targetTotalBiaya)}).`;
            if (footStatus) {
                footStatus.style.color = '#dc2626';
                footStatus.textContent = `+Rp ${formatRp(selisih)}`;
            }
        } else {
            alertBox.className = 'balance-status-alert alert-under';
            alertText.textContent = `⚠ Total alokasi kurang Rp ${formatRp(Math.abs(selisih))} dibanding Total Biaya Produksi (Rp ${formatRp(targetTotalBiaya)}).`;
            if (footStatus) {
                footStatus.style.color = '#d97706';
                footStatus.textContent = `-Rp ${formatRp(Math.abs(selisih))}`;
            }
        }
    } else if (alertBox) {
        alertBox.style.display = 'none';
    }
}

/**
 * Mode 1: Bagi Rata Sesuai Berat (Weighted Average)
 */
function resetModeBagiRata(isAutoSync = false) {
    if (!isAutoSync) activeAllocMode = 'auto_avg';
    const totalBiaya = getParsedTotalBiaya();
    const rows = Array.from(document.querySelectorAll('#allocationTableBody tr[data-output-id]'));
    if (rows.length === 0) return;

    let eligibleWipKg = 0;
    rows.forEach(tr => {
        if (tr.getAttribute('data-is-pure-afkir') !== '1') {
            eligibleWipKg += (parseFloat(tr.getAttribute('data-qty-kg')) || 0);
        }
    });
    if (eligibleWipKg <= 0) {
        eligibleWipKg = currentProduksiData ? parseFloat(currentProduksiData.total_wip_qty || 0) : 0;
    }
    if (eligibleWipKg <= 0) return;

    const avgHpp = Math.round((totalBiaya / eligibleWipKg) * 100) / 100;

    rows.forEach(tr => {
        const outId = tr.getAttribute('data-output-id');
        const input = document.getElementById(`input_hpp_${outId}`);
        const qty = parseFloat(tr.getAttribute('data-qty-kg')) || 0;
        const isPureAfkir = tr.getAttribute('data-is-pure-afkir') === '1';
        const rowHpp = isPureAfkir ? 0 : avgHpp;

        if (input) {
            input.value = rowHpp;
            const lbl = document.getElementById(`lbl_nilai_${outId}`);
            if (lbl) lbl.textContent = `Rp ${formatRp(Math.round(qty * rowHpp))}`;
        }
    });

    recalcAllocationTotals(totalBiaya);
}

/**
 * Preview nominal hasil perkalian faktor pengali x harga dasar singkong mentah
 */
function updateMultiplierPreview() {
    const sNilai = parseFloat(document.getElementById('singkong_nilai')?.value) || 0;
    const sQty = currentProduksiData ? parseFloat(currentProduksiData.singkong_qty || 0) : 0;
    const hargaSingkongKg = sQty > 0 ? (sNilai / sQty) : 4275;

    const factor = parseFloat(document.getElementById('factorMultiplier')?.value) || 2.5;
    const hasil = Math.round(hargaSingkongKg * factor);

    const lblHarga = document.getElementById('lblSingkongHargaKg');
    if (lblHarga) lblHarga.textContent = formatRp(Math.round(hargaSingkongKg));

    const lblHasil = document.getElementById('lblHasilMultiplier');
    if (lblHasil) lblHasil.textContent = formatRp(hasil);
}

/**
 * Metode 2: Diferensiasi Standar (Kali 2,5)
 * Sesuai metode standar sebelumnya: Rasio Bobot Mutu Produk Utama (KW 1) = 2.5, Produk Sampingan (KW 2) = 1.0
 */
function applyMetodeKaliDuaSetengah() {
    const totalBiaya = getParsedTotalBiaya();
    const rows = document.querySelectorAll('#allocationTableBody tr[data-output-id]');
    if (rows.length === 0) return;

    if (totalBiaya <= 0) {
        alert('Total Biaya Produksi masih Rp 0. Masukkan nilai pemakaian bahan terlebih dahulu.');
        return;
    }

    // Rasio Bobot Mutu: KW1 = 2.5, KW2 / BS / Reject / Remahan = 1.0
    let totalWeightedKg = 0;
    const items = [];

    rows.forEach(r => {
        const outId = r.getAttribute('data-output-id');
        const qtyKg = parseFloat(r.getAttribute('data-qty-kg')) || 0;
        const grade = (r.getAttribute('data-grade') || 'KW1').toUpperCase();
        const text = r.innerText.toUpperCase();

        const isKw2 = grade.includes('KW2') || grade.includes('BS') || grade.includes('REJECT') ||
                      text.includes('BERKO') || text.includes('LENGKET') || text.includes('REMAHAN') ||
                      grade.includes('BRK') || grade.includes('LGT') || grade.includes('RMH');

        const weightFactor = isKw2 ? 1.0 : 2.5;

        totalWeightedKg += (qtyKg * weightFactor);
        items.push({ outId, qtyKg, weightFactor, isKw2 });
    });

    if (totalWeightedKg <= 0) return;

    // Unit dasar per bobot
    const baseCostPerWeightedUnit = totalBiaya / totalWeightedKg;

    items.forEach(it => {
        const hppPerKg = Math.round(baseCostPerWeightedUnit * it.weightFactor * 100) / 100;
        const input = document.getElementById(`input_hpp_${it.outId}`);
        if (input) {
            input.value = hppPerKg;
            const itemNilai = Math.round(it.qtyKg * hppPerKg);
            const lbl = document.getElementById(`lbl_nilai_${it.outId}`);
            if (lbl) lbl.textContent = `Rp ${formatRp(itemNilai)}`;
        }
    });

    recalcAllocationTotals(totalBiaya);
}

/**
 * Metode 3: Alokasi Pakai Sisa ke Produk Utama (Residual Costing)
 * Produk utama diambilkan dari sisa total biaya shift setelah penentuan HPP produk KW 2
 */
function applyMetodePakaiSisa(isAutoSync = false) {
    if (!isAutoSync) activeAllocMode = 'sisa';
    const totalBiaya = getParsedTotalBiaya();
    const rows = Array.from(document.querySelectorAll('#allocationTableBody tr[data-output-id]'));
    if (rows.length === 0 || totalBiaya <= 0) {
        if (!isAutoSync) {
            alert('Total Biaya Produksi masih Rp 0. Masukkan nilai pemakaian bahan / SPK terlebih dahulu.');
        }
        return;
    }

    // Ambil harga beli singkong mentah per kg (sebagai acuan jika KW2 masih kosong)
    const sNilai = parseFloat(document.getElementById('singkong_nilai')?.value) || 0;
    const sQty = currentProduksiData ? parseFloat(currentProduksiData.singkong_qty || 0) : 0;
    const hargaSingkongKg = sQty > 0 ? (sNilai / sQty) : 4275;

    let totalKw2Nilai = 0;
    let utamaKg = 0;
    const utamaRows = [];

    rows.forEach(tr => {
        const grade = (tr.getAttribute('data-grade') || '').toUpperCase();
        const text = tr.innerText.toUpperCase();
        const qty = parseFloat(tr.getAttribute('data-qty-kg')) || 0;
        const outId = tr.getAttribute('data-output-id');
        const input = document.getElementById(`input_hpp_${outId}`);

        const isKw2 = grade.includes('KW2') || grade.includes('BS') || grade.includes('REJECT') ||
                      text.includes('BERKO') || text.includes('LENGKET') || text.includes('REMAHAN') ||
                      grade.includes('BRK') || grade.includes('LGT') || grade.includes('RMH');

        if (isKw2) {
            // Nilai HPP dibaca apa adanya dari input (bisa 0 jika di-nol-kan pengguna)
            const currentHpp = input ? (parseFloat(input.value) || 0) : 0;
            const itemNilai = Math.round(qty * currentHpp);
            const lbl = document.getElementById(`lbl_nilai_${outId}`);
            if (lbl) lbl.textContent = `Rp ${formatRp(itemNilai)}`;
            totalKw2Nilai += itemNilai;
        } else {
            utamaKg += qty;
            utamaRows.push(tr);
        }
    });

    if (utamaRows.length > 0 && utamaKg > 0) {
        const sisaBiayaUtama = totalBiaya - totalKw2Nilai;
        const utamaHpp = Math.round((sisaBiayaUtama / utamaKg) * 100) / 100;

        utamaRows.forEach(tr => {
            const outId = tr.getAttribute('data-output-id');
            const input = document.getElementById(`input_hpp_${outId}`);
            const qty = parseFloat(tr.getAttribute('data-qty-kg')) || 0;
            if (input) {
                input.value = utamaHpp;
                const itemNilai = Math.round(qty * utamaHpp);
                const lbl = document.getElementById(`lbl_nilai_${outId}`);
                if (lbl) lbl.textContent = `Rp ${formatRp(itemNilai)}`;
            }
        });
    }

    recalcAllocationTotals(totalBiaya);
}

// Alias untuk kompatibilitas fungsi lama
function applyStandarRasio() {
    applyMetodeKaliDuaSetengah();
}

function balancePrimaryFromRemainder() {
    applyMetodePakaiSisa();
}

/**
 * Terapkan faktor pengali khusus ke satu baris produk KW 2 (misal 2.5x harga singkong)
 * dan otomatis seimbangkan sisa biaya ke Produk Utama
 */
function applyMultiplierToSingleRow(outputId, factor = 2.5) {
    const sNilai = parseFloat(document.getElementById('singkong_nilai')?.value) || 0;
    const sQty = currentProduksiData ? parseFloat(currentProduksiData.singkong_qty || 0) : 0;
    const hargaSingkongKg = sQty > 0 ? (sNilai / sQty) : 4275;

    const targetHpp = Math.round(hargaSingkongKg * factor * 100) / 100;
    const input = document.getElementById(`input_hpp_${outputId}`);
    if (input) {
        input.value = targetHpp;
        const tr = input.closest('tr');
        const qty = parseFloat(tr?.getAttribute('data-qty-kg')) || 0;
        const lbl = document.getElementById(`lbl_nilai_${outputId}`);
        if (lbl) lbl.textContent = `Rp ${formatRp(Math.round(qty * targetHpp))}`;
    }

    // Otomatis seimbangkan sisa ke Produk Utama
    balancePrimaryFromRemainder();
}

/**
 * Terapkan Rasio Mutu: HPP Produk Utama = (factor) × HPP Produk Sampingan (KW 2 / Berko / Lengket / Remahan)
 * Menghitung secara proporsional berbobot sehingga total alokasi 100% klop (Balance) dengan Total Biaya Shift
 */
function applyRasioProdukUtama(isAutoSync = false) {
    if (!isAutoSync) activeAllocMode = 'rasio';
    const totalBiaya = getParsedTotalBiaya();
    const rows = Array.from(document.querySelectorAll('#allocationTableBody tr[data-output-id]'));
    if (rows.length === 0 || totalBiaya <= 0) {
        if (!isAutoSync) {
            alert('Total Biaya Produksi masih Rp 0. Masukkan nilai pemakaian bahan / SPK terlebih dahulu.');
        }
        return;
    }

    const factor = Math.max(1, parseFloat(document.getElementById('factorMultiplier')?.value) || 2.5);
    const targetSelect = document.getElementById('targetMultiplierRow')?.value || 'all_kw2';

    const classifiedItems = [];

    rows.forEach(tr => {
        const grade = (tr.getAttribute('data-grade') || '').toUpperCase();
        const text = tr.innerText.toUpperCase();
        const qty = parseFloat(tr.getAttribute('data-qty-kg')) || 0;
        const outId = tr.getAttribute('data-output-id');
        const input = document.getElementById(`input_hpp_${outId}`);

        const isAfkir = tr.getAttribute('data-is-pure-afkir') === '1';
        const isBerkoLengket = grade.includes('LENGKET') || text.includes('LENGKET') || grade.includes('LGT');
        const isRemahan = grade.includes('REMAHAN') || text.includes('REMAHAN') || grade.includes('RMH');
        const isBerkoBiasa = (grade.includes('BERKO') || text.includes('BERKO') || grade.includes('BRK')) && !isBerkoLengket;
        const isKw2 = isAfkir || tr.getAttribute('data-is-kw2') === '1' || isBerkoLengket || isRemahan || isBerkoBiasa || grade.includes('KW2') || grade.includes('BS');

        classifiedItems.push({
            tr,
            outId,
            qty,
            input,
            isAfkir,
            isKw2,
            isBerkoBiasa,
            isBerkoLengket,
            isRemahan
        });
    });

    const utamaItems = classifiedItems.filter(it => !it.isKw2);
    const kw2Items = classifiedItems.filter(it => it.isKw2);

    if (utamaItems.length === 0) {
        if (!isAutoSync) {
            alert('Tidak ditemukan baris Produk Utama pada tabel alokasi.');
        } else {
            resetModeBagiRata(true);
        }
        return;
    }

    const isTargetedKw2 = (it) => {
        if (it.isAfkir) return false;
        if (targetSelect.startsWith('out_')) return `out_${it.outId}` === targetSelect;
        if (targetSelect === 'berko_only') return it.isBerkoBiasa;
        if (targetSelect === 'lengket_only') return it.isBerkoLengket;
        if (targetSelect === 'remahan_only') return it.isRemahan;
        return true; // all_kw2
    };

    const targetedKw2Items = kw2Items.filter(isTargetedKw2);
    const fixedKw2Items = kw2Items.filter(it => !isTargetedKw2(it));

    // Pertahankan nilai baris KW2 non-target (dan pastikan AFKIR = Rp 0)
    let totalFixedKw2Nilai = 0;
    fixedKw2Items.forEach(it => {
        const curHpp = it.isAfkir ? 0 : (parseFloat(it.input?.value) || 0);
        if (it.input && it.isAfkir) it.input.value = 0;
        const itemNilai = Math.round(it.qty * curHpp);
        totalFixedKw2Nilai += itemNilai;
        const lbl = document.getElementById(`lbl_nilai_${it.outId}`);
        if (lbl) lbl.textContent = `Rp ${formatRp(itemNilai)}`;
    });

    const biayaUntukRasio = Math.max(0, totalBiaya - totalFixedKw2Nilai);
    const totalUtamaKg = utamaItems.reduce((acc, it) => acc + it.qty, 0);
    const totalTargetedKw2Kg = targetedKw2Items.reduce((acc, it) => acc + it.qty, 0);

    // Hitung HPP berbasis bobot rasio: Utama = factor × KW2
    const totalWeightedKg = (totalUtamaKg * factor) + totalTargetedKw2Kg;
    const baseKw2Hpp = totalWeightedKg > 0 ? (biayaUntukRasio / totalWeightedKg) : 0;
    const kw2Hpp = Math.round(baseKw2Hpp * 100) / 100;
    const utamaHpp = totalTargetedKw2Kg > 0
        ? Math.round((baseKw2Hpp * factor) * 100) / 100
        : (totalUtamaKg > 0 ? Math.round((biayaUntukRasio / totalUtamaKg) * 100) / 100 : 0);

    targetedKw2Items.forEach(it => {
        if (it.input) {
            it.input.value = kw2Hpp;
            const itemNilai = Math.round(it.qty * kw2Hpp);
            const lbl = document.getElementById(`lbl_nilai_${it.outId}`);
            if (lbl) lbl.textContent = `Rp ${formatRp(itemNilai)}`;
        }
    });

    utamaItems.forEach(it => {
        if (it.input) {
            it.input.value = utamaHpp;
            const itemNilai = Math.round(it.qty * utamaHpp);
            const lbl = document.getElementById(`lbl_nilai_${it.outId}`);
            if (lbl) lbl.textContent = `Rp ${formatRp(itemNilai)}`;
        }
    });

    recalcAllocationTotals(totalBiaya);
}

function applyMultiplierSelectedAndBalance() {
    applyRasioProdukUtama();
}

/**
 * Terapkan faktor pengali (2,5x harga singkong) ke seluruh produk KW 2
 * dan langsung bebankan sisa total biaya shift ke Produk Utama (100% Klop)
 */
function applyMultiplierToAllKw2AndBalance(factor = 2.5) {
    const totalBiaya = getParsedTotalBiaya();
    const rows = Array.from(document.querySelectorAll('#allocationTableBody tr[data-output-id]'));
    if (rows.length === 0 || totalBiaya <= 0) return;

    const sNilai = parseFloat(document.getElementById('singkong_nilai')?.value) || 0;
    const sQty = currentProduksiData ? parseFloat(currentProduksiData.singkong_qty || 0) : 0;
    const hargaSingkongKg = sQty > 0 ? (sNilai / sQty) : 4275;

    const targetHppKw2 = Math.round(hargaSingkongKg * factor * 100) / 100;

    let totalKw2Nilai = 0;
    let utamaKg = 0;
    const utamaRows = [];

    rows.forEach(tr => {
        const grade = (tr.getAttribute('data-grade') || '').toUpperCase();
        const text = tr.innerText.toUpperCase();
        const qty = parseFloat(tr.getAttribute('data-qty-kg')) || 0;
        const outId = tr.getAttribute('data-output-id');
        const input = document.getElementById(`input_hpp_${outId}`);

        const isKw2 = grade.includes('KW2') || grade.includes('BS') || grade.includes('REJECT') ||
                      text.includes('BERKO') || text.includes('LENGKET') || text.includes('REMAHAN') ||
                      grade.includes('BRK') || grade.includes('LGT') || grade.includes('RMH');

        if (isKw2 && input) {
            input.value = targetHppKw2;
            const itemNilai = Math.round(qty * targetHppKw2);
            const lbl = document.getElementById(`lbl_nilai_${outId}`);
            if (lbl) lbl.textContent = `Rp ${formatRp(itemNilai)}`;
            totalKw2Nilai += itemNilai;
        } else {
            utamaKg += qty;
            utamaRows.push(tr);
        }
    });

    if (utamaRows.length > 0 && utamaKg > 0) {
        const sisaBiayaUtama = Math.max(0, totalBiaya - totalKw2Nilai);
        const utamaHpp = Math.round((sisaBiayaUtama / utamaKg) * 100) / 100;

        utamaRows.forEach(tr => {
            const outId = tr.getAttribute('data-output-id');
            const input = document.getElementById(`input_hpp_${outId}`);
            const qty = parseFloat(tr.getAttribute('data-qty-kg')) || 0;
            if (input) {
                input.value = utamaHpp;
                const itemNilai = Math.round(qty * utamaHpp);
                const lbl = document.getElementById(`lbl_nilai_${outId}`);
                if (lbl) lbl.textContent = `Rp ${formatRp(itemNilai)}`;
            }
        });
    }

    recalcAllocationTotals(totalBiaya);
}

/**
 * Modal Metode Diferensiasi HPP (Standar Enterprise)
 */
function openModalMetodeAlokasi() {
    const totalBiaya = getParsedTotalBiaya();
    if (totalBiaya <= 0) {
        alert('Total Biaya Produksi masih Rp 0. Masukkan nilai pemakaian bahan / SPK terlebih dahulu.');
        return;
    }

    const modal = document.getElementById('modalMetodeAlokasi');
    if (!modal) return;

    // Ambil harga dasar singkong mentah
    const sNilai = parseFloat(document.getElementById('singkong_nilai')?.value) || 0;
    const sQty = currentProduksiData ? parseFloat(currentProduksiData.singkong_qty || 0) : 0;
    const hargaSingkongKg = sQty > 0 ? (sNilai / sQty) : 4275;

    const elDispTotal = document.getElementById('modalDispTotalBiaya');
    if (elDispTotal) elDispTotal.textContent = `Rp ${formatRp(totalBiaya)}`;

    const elDispHarga = document.getElementById('modalDispHargaSingkong');
    if (elDispHarga) elDispHarga.textContent = `Rp ${formatRp(Math.round(hargaSingkongKg))} / kg`;

    calcModalSimulation();
    modal.style.display = 'flex';
}

function closeModalMetodeAlokasi() {
    const modal = document.getElementById('modalMetodeAlokasi');
    if (modal) modal.style.display = 'none';
}

/**
 * Kalkulasi Live Simulasi Alokasi di Modal
 */
function calcModalSimulation() {
    const totalBiaya = getParsedTotalBiaya();
    const rows = Array.from(document.querySelectorAll('#allocationTableBody tr[data-output-id]'));
    if (rows.length === 0 || totalBiaya <= 0) return;

    // 1. Harga Singkong
    const sNilai = parseFloat(document.getElementById('singkong_nilai')?.value) || 0;
    const sQty = currentProduksiData ? parseFloat(currentProduksiData.singkong_qty || 0) : 0;
    const hargaSingkongKg = sQty > 0 ? (sNilai / sQty) : 4275;

    // 2. Faktor Pengali
    const factor = parseFloat(document.getElementById('modalFactorInput')?.value) || 2.5;
    const targetHppKw2 = Math.round(hargaSingkongKg * factor * 100) / 100;

    // 3. Target Baris
    const targetSelect = document.getElementById('modalTargetSelect')?.value || 'all_kw2';

    let totalKw2Kg = 0;
    let totalKw2Nilai = 0;
    let utamaKg = 0;
    let utamaNama = 'Produk Utama';

    rows.forEach(tr => {
        const grade = (tr.getAttribute('data-grade') || '').toUpperCase();
        const text = tr.innerText.toUpperCase();
        const qty = parseFloat(tr.getAttribute('data-qty-kg')) || 0;

        const isBerkoLengket = grade.includes('LENGKET') || text.includes('LENGKET') || grade.includes('LGT');
        const isRemahan = grade.includes('REMAHAN') || text.includes('REMAHAN') || grade.includes('RMH');
        const isBerkoBiasa = (grade.includes('BERKO') || text.includes('BERKO') || grade.includes('BRK')) && !isBerkoLengket;
        const isKw2 = isBerkoLengket || isRemahan || isBerkoBiasa;

        let isTargetKw2 = false;
        if (targetSelect === 'all_kw2' && isKw2) {
            isTargetKw2 = true;
        } else if (targetSelect === 'berko_only' && isBerkoBiasa) {
            isTargetKw2 = true;
        } else if (targetSelect === 'lengket_only' && isBerkoLengket) {
            isTargetKw2 = true;
        } else if (targetSelect === 'remahan_only' && isRemahan) {
            isTargetKw2 = true;
        }

        if (isTargetKw2) {
            totalKw2Kg += qty;
            totalKw2Nilai += Math.round(qty * targetHppKw2);
        } else if (isKw2) {
            const outId = tr.getAttribute('data-output-id');
            const currentHpp = parseFloat(document.getElementById(`input_hpp_${outId}`)?.value) || targetHppKw2;
            totalKw2Kg += qty;
            totalKw2Nilai += Math.round(qty * currentHpp);
        } else {
            utamaKg += qty;
            const bNama = tr.querySelector('strong')?.textContent || 'Produk Utama';
            utamaNama = bNama;
        }
    });

    const sisaBiayaUtama = Math.max(0, totalBiaya - totalKw2Nilai);
    const utamaHpp = utamaKg > 0 ? (sisaBiayaUtama / utamaKg) : 0;

    // Update Label Simulasi Modal
    const elKw2Hpp = document.getElementById('modalSimKw2Hpp');
    if (elKw2Hpp) elKw2Hpp.textContent = `Rp ${formatRp(Math.round(targetHppKw2))} / kg`;

    const elKw2Kg = document.getElementById('modalSimKw2Kg');
    if (elKw2Kg) elKw2Kg.textContent = formatNum(totalKw2Kg);

    const elKw2Nilai = document.getElementById('modalSimKw2Nilai');
    if (elKw2Nilai) elKw2Nilai.textContent = `Rp ${formatRp(totalKw2Nilai)}`;

    const elUtamaNilai = document.getElementById('modalSimUtamaNilai');
    if (elUtamaNilai) elUtamaNilai.textContent = `Rp ${formatRp(sisaBiayaUtama)}`;

    const elUtamaNama = document.getElementById('modalSimUtamaNama');
    if (elUtamaNama) elUtamaNama.textContent = `${utamaNama} (${formatNum(utamaKg)} kg)`;

    const elUtamaHpp = document.getElementById('modalSimUtamaHpp');
    if (elUtamaHpp) elUtamaHpp.textContent = `Rp ${formatNum(utamaHpp)} / kg`;
}

/**
 * Terapkan Hasil Simulasi Modal ke Input Tabel HPP
 */
function applyModalDiferensiasiToTable() {
    const totalBiaya = getParsedTotalBiaya();
    const rows = Array.from(document.querySelectorAll('#allocationTableBody tr[data-output-id]'));
    if (rows.length === 0 || totalBiaya <= 0) {
        closeModalMetodeAlokasi();
        return;
    }

    const sNilai = parseFloat(document.getElementById('singkong_nilai')?.value) || 0;
    const sQty = currentProduksiData ? parseFloat(currentProduksiData.singkong_qty || 0) : 0;
    const hargaSingkongKg = sQty > 0 ? (sNilai / sQty) : 4275;

    const factor = parseFloat(document.getElementById('modalFactorInput')?.value) || 2.5;
    const targetHppKw2 = Math.round(hargaSingkongKg * factor * 100) / 100;
    const targetSelect = document.getElementById('modalTargetSelect')?.value || 'all_kw2';

    let totalKw2Nilai = 0;
    let utamaKg = 0;
    const utamaRows = [];

    rows.forEach(tr => {
        const grade = (tr.getAttribute('data-grade') || '').toUpperCase();
        const text = tr.innerText.toUpperCase();
        const qty = parseFloat(tr.getAttribute('data-qty-kg')) || 0;
        const outId = tr.getAttribute('data-output-id');
        const input = document.getElementById(`input_hpp_${outId}`);

        const isBerkoLengket = grade.includes('LENGKET') || text.includes('LENGKET') || grade.includes('LGT');
        const isRemahan = grade.includes('REMAHAN') || text.includes('REMAHAN') || grade.includes('RMH');
        const isBerkoBiasa = (grade.includes('BERKO') || text.includes('BERKO') || grade.includes('BRK')) && !isBerkoLengket;
        const isKw2 = isBerkoLengket || isRemahan || isBerkoBiasa;

        let isTarget = false;
        if (targetSelect === 'all_kw2' && isKw2) isTarget = true;
        else if (targetSelect === 'berko_only' && isBerkoBiasa) isTarget = true;
        else if (targetSelect === 'lengket_only' && isBerkoLengket) isTarget = true;
        else if (targetSelect === 'remahan_only' && isRemahan) isTarget = true;

        if (isTarget && input) {
            input.value = targetHppKw2;
            const itemNilai = Math.round(qty * targetHppKw2);
            const lbl = document.getElementById(`lbl_nilai_${outId}`);
            if (lbl) lbl.textContent = `Rp ${formatRp(itemNilai)}`;
            totalKw2Nilai += itemNilai;
        } else if (isKw2 && input) {
            const currentHpp = parseFloat(input.value) || targetHppKw2;
            totalKw2Nilai += Math.round(qty * currentHpp);
        } else {
            utamaKg += qty;
            utamaRows.push(tr);
        }
    });

    if (utamaRows.length > 0 && utamaKg > 0) {
        const sisaBiayaUtama = totalBiaya - totalKw2Nilai;
        const utamaHpp = Math.round((sisaBiayaUtama / utamaKg) * 100) / 100;

        utamaRows.forEach(tr => {
            const outId = tr.getAttribute('data-output-id');
            const input = document.getElementById(`input_hpp_${outId}`);
            const qty = parseFloat(tr.getAttribute('data-qty-kg')) || 0;
            if (input) {
                input.value = utamaHpp;
                const itemNilai = Math.round(qty * utamaHpp);
                const lbl = document.getElementById(`lbl_nilai_${outId}`);
                if (lbl) lbl.textContent = `Rp ${formatRp(itemNilai)}`;
            }
        });
    }

    recalcAllocationTotals(totalBiaya);
    activeAllocMode = 'sisa';
    closeModalMetodeAlokasi();
}

// Alias untuk kompatibilitas
function applyDifferentiatedHpp() {
    openModalMetodeAlokasi();
}

function getParsedTotalBiaya() {
    const sBahan = parseFloat(document.getElementById('singkong_nilai')?.value) || 0;
    const sMinyak = parseFloat(document.getElementById('minyak_nilai')?.value) || 0;
    const sBumbu = parseFloat(document.getElementById('bumbu_nilai')?.value) || 0;
    const sKemasan = (parseFloat(document.getElementById('karton_baru_nilai')?.value) || 0) +
                     (parseFloat(document.getElementById('karton_bekas_nilai')?.value) || 0) +
                     (parseFloat(document.getElementById('plastik_hd_nilai')?.value) || 0) +
                     (parseFloat(document.getElementById('lakban_besar_nilai')?.value) || 0) +
                     (parseFloat(document.getElementById('lakban_kecil_nilai')?.value) || 0) +
                     (parseFloat(document.getElementById('tali_rafia_nilai')?.value) || 0);

    const sCng = parseFloat(document.getElementById('cng_nilai')?.value) || 0;
    const sTk = parseFloat(document.getElementById('tk_total_nilai')?.value) || 0;

    return sBahan + sMinyak + sBumbu + sKemasan + sCng + sTk;
}

function toggleKemasanSection() {
    const el = document.getElementById('kemasanInputsBody');
    if (el) {
        el.style.display = (el.style.display === 'none' || el.style.display === '') ? 'grid' : 'none';
    }
}

/**
 * Utility Helpers
 */
function formatRp(num) {
    const n = Math.round(parseFloat(num) || 0);
    return n.toLocaleString('id-ID');
}

function formatNum(num) {
    const n = parseFloat(num) || 0;
    return n.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

/**
 * Modal Standar Acuan Tarif Kontrak Gas (CNG)
 */
function openModalEditTarifCng() {
    const modal = document.getElementById('modalEditTarifCng');
    const input = document.getElementById('modal_new_tarif_usd');
    const alertBox = document.getElementById('modalTarifCngAlert');
    if (!modal) return;

    if (alertBox) {
        alertBox.style.display = 'none';
        alertBox.textContent = '';
    }

    const currentRate = parseFloat(document.getElementById('cng_tarif_usd')?.value) || window.appConfig?.defaultCngTarifUsd || 14.50;
    if (input) {
        input.value = currentRate;
    }

    modal.style.display = 'flex';
    setTimeout(() => {
        if (input) input.focus();
    }, 100);
}

function closeModalEditTarifCng() {
    const modal = document.getElementById('modalEditTarifCng');
    if (modal) modal.style.display = 'none';
}

function saveNewTarifCngStandar() {
    const input = document.getElementById('modal_new_tarif_usd');
    const alertBox = document.getElementById('modalTarifCngAlert');
    const btn = document.getElementById('btnSaveTarifCng');
    if (!input) return;

    const newRate = parseFloat(input.value);
    if (isNaN(newRate) || newRate <= 0) {
        if (alertBox) {
            alertBox.style.display = 'block';
            alertBox.style.background = '#fef2f2';
            alertBox.style.color = '#991b1b';
            alertBox.style.border = '1px solid #fecaca';
            alertBox.textContent = 'Silakan masukkan nilai tarif kontrak USD yang valid (harus lebih besar dari 0).';
        }
        return;
    }

    const url = window.appConfig?.quickUpdateTarifUrl;
    if (!url) {
        if (alertBox) {
            alertBox.style.display = 'block';
            alertBox.style.background = '#fef2f2';
            alertBox.style.color = '#991b1b';
            alertBox.style.border = '1px solid #fecaca';
            alertBox.textContent = 'URL endpoint update tarif tidak ditemukan.';
        }
        return;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = `
            <svg class="animate-spin" width="14" height="14" fill="none" viewBox="0 0 24 24" style="animation: spin 1s linear infinite;"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
            <span>Menyimpan...</span>
        `;
    }

    fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify({
            rates: {
                TARIF_CNG_USD: newRate
            }
        })
    })
    .then(res => res.json())
    .then(data => {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = `
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>Simpan Standar Baru</span>
            `;
        }

        if (data.success) {
            // Update input form & helper display
            const elTarif = document.getElementById('cng_tarif_usd');
            if (elTarif) elTarif.value = newRate;

            const elDispStandar = document.getElementById('dispStandarVendor');
            if (elDispStandar) elDispStandar.textContent = newRate.toFixed(2);

            if (window.appConfig) {
                window.appConfig.defaultCngTarifUsd = newRate;
            }

            // Recalculate HPP CNG
            calcCngFromTarif();

            // Tampilkan feedback sukses di modal sesaat sebelum menutup
            if (alertBox) {
                alertBox.style.display = 'block';
                alertBox.style.background = '#f0fdf4';
                alertBox.style.color = '#166534';
                alertBox.style.border = '1px solid #bbf7d0';
                alertBox.innerHTML = `✓ Standar tarif kontrak vendor berhasil diperbarui menjadi <strong>$${newRate.toFixed(2)}</strong> / MMBTU di Master Data.`;
            }

            setTimeout(() => {
                closeModalEditTarifCng();
            }, 900);
        } else {
            if (alertBox) {
                alertBox.style.display = 'block';
                alertBox.style.background = '#fef2f2';
                alertBox.style.color = '#991b1b';
                alertBox.style.border = '1px solid #fecaca';
                alertBox.textContent = data.message || 'Gagal menyimpan standar tarif.';
            }
        }
    })
    .catch(err => {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = `
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>Simpan Standar Baru</span>
            `;
        }
        if (alertBox) {
            alertBox.style.display = 'block';
            alertBox.style.background = '#fef2f2';
            alertBox.style.color = '#991b1b';
            alertBox.style.border = '1px solid #fecaca';
            alertBox.textContent = 'Terjadi kesalahan sistem: ' + err.message;
        }
    });
}

let isHppWipConfirmed = false;
let isHppWipSubmitting = false;
let pendingHppWipAutoBalance = null;

function escapeHtmlHppModal(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function formatRpModal(num) {
    const val = Math.round(parseFloat(num) || 0);
    return 'Rp ' + val.toLocaleString('id-ID');
}

function initConfirmJurnalHppWipModal() {
    const modal = document.getElementById('modalConfirmJurnalHppWip');
    const btnClose = document.getElementById('btnCloseModalHppWip');
    const btnCancel = document.getElementById('btnCancelModalHppWip');
    const btnConfirm = document.getElementById('btnConfirmModalHppWip');

    if (!modal) return;

    if (btnClose) btnClose.addEventListener('click', closeConfirmJurnalHppWipModal);
    if (btnCancel) btnCancel.addEventListener('click', closeConfirmJurnalHppWipModal);

    modal.addEventListener('click', function (e) {
        if (e.target === modal && !isHppWipSubmitting) {
            closeConfirmJurnalHppWipModal();
        }
    });

    if (btnConfirm) {
        btnConfirm.addEventListener('click', function () {
            if (isHppWipSubmitting) return;
            isHppWipSubmitting = true;
            btnConfirm.disabled = true;
            if (btnCancel) btnCancel.disabled = true;
            if (btnClose) btnClose.disabled = true;
            btnConfirm.innerHTML = '<span>Menyimpan...</span>';

            if (pendingHppWipAutoBalance) {
                if (pendingHppWipAutoBalance.hasUtamaRow) {
                    applyMetodePakaiSisa(true);
                } else {
                    resetModeBagiRata(true);
                }
            }

            isHppWipConfirmed = true;
            const formHpp = document.getElementById('formHppProduksi');
            if (formHpp) {
                formHpp.submit();
            }
        });
    }
}

function closeConfirmJurnalHppWipModal() {
    if (isHppWipSubmitting) return;
    const modal = document.getElementById('modalConfirmJurnalHppWip');
    if (modal) modal.style.display = 'none';
}

function openConfirmJurnalHppWipModal(autoBalanceInfo) {
    const modal = document.getElementById('modalConfirmJurnalHppWip');
    if (!modal) return;

    pendingHppWipAutoBalance = autoBalanceInfo || null;

    const singkong = Math.round((parseFloat(document.getElementById('singkong_nilai')?.value) || 0) * 100) / 100;
    const minyak = parseFloat(document.getElementById('minyak_nilai')?.value) || 0;
    const bumbu = parseFloat(document.getElementById('bumbu_nilai')?.value) || 0;
    const kemasan = (parseFloat(document.getElementById('karton_baru_nilai')?.value) || 0) +
                    (parseFloat(document.getElementById('karton_bekas_nilai')?.value) || 0) +
                    (parseFloat(document.getElementById('plastik_hd_nilai')?.value) || 0) +
                    (parseFloat(document.getElementById('lakban_besar_nilai')?.value) || 0) +
                    (parseFloat(document.getElementById('lakban_kecil_nilai')?.value) || 0) +
                    (parseFloat(document.getElementById('tali_rafia_nilai')?.value) || 0);
    const penolong = Math.round((minyak + bumbu + kemasan) * 100) / 100;
    const cng = Math.round((parseFloat(document.getElementById('cng_nilai')?.value) || 0) * 100) / 100;
    const tk = Math.round((parseFloat(document.getElementById('tk_total_nilai')?.value) || 0) * 100) / 100;

    const totalBiayaJurnal = Math.round((singkong + penolong + cng + tk) * 100) / 100;

    const produksiNo = currentProduksiData?.produksi_no || document.getElementById('pvProduksiNo')?.textContent || '-';
    const tanggal = currentProduksiData?.produksi_tgl_fmt || document.getElementById('pvTgl')?.textContent || '-';
    const entitasCd = currentProduksiData?.entitas_cd || currentProduksiData?.lokasi_pabrik || 'MFI';
    const totalWipKg = parseFloat(currentProduksiData?.total_wip_qty || 0) || 0;
    const totalKgStr = totalWipKg.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const spkCount = currentProduksiData?.dokumen_count || 1;
    const spkListStr = (Array.isArray(currentProduksiData?.dokumen_list) && currentProduksiData.dokumen_list.length > 0)
        ? currentProduksiData.dokumen_list.map(d => d.produksi_no).filter(Boolean).join(', ')
        : produksiNo;
    const shiftListStr = (Array.isArray(currentProduksiData?.dokumen_list) && currentProduksiData.dokumen_list.length > 0)
        ? [...new Set(currentProduksiData.dokumen_list.map(d => d.shift_cd).filter(Boolean))].join(', ') || '-'
        : (currentProduksiData?.shift_cd || '-');
    const liniListStr = (Array.isArray(currentProduksiData?.dokumen_list) && currentProduksiData.dokumen_list.length > 0)
        ? [...new Set(currentProduksiData.dokumen_list.map(d => d.lini_produksi).filter(Boolean))].join(', ') || 'Produksi WIP'
        : (currentProduksiData?.lini_produksi || 'Produksi WIP');
    const tplKet = (window.appConfig && window.appConfig.jurnalTemplateKet)
        || 'Biaya Produksi & HPP WIP {entitas} ({tgl}) - {jml_spk} SPK ({total_kg} kg WIP) [{no_spk}]';
    const replacements = {
        tgl: tanggal,
        shift: shiftListStr,
        total_kg: totalKgStr,
        lini: liniListStr,
        entitas: entitasCd,
        jml_spk: String(spkCount),
        no_spk: spkListStr
    };
    let keteranganJurnal = tplKet;
    Object.entries(replacements).forEach(([k, v]) => {
        keteranganJurnal = keteranganJurnal.replaceAll(`{${k}}`, v);
    });

    const elNo = document.getElementById('modalWipProduksiNo');
    const elTgl = document.getElementById('modalWipTanggal');
    const elTotal = document.getElementById('modalWipTotalBiaya');
    const elKetJurnal = document.getElementById('modalWipKeteranganJurnal');
    if (elNo) elNo.textContent = produksiNo;
    if (elTgl) elTgl.textContent = tanggal;
    if (elTotal) elTotal.textContent = formatRpModal(totalBiayaJurnal);
    if (elKetJurnal) elKetJurnal.textContent = keteranganJurnal;

    const warnBox = document.getElementById('modalWipAutoBalanceWarning');
    if (warnBox) {
        if (autoBalanceInfo) {
            warnBox.textContent = `Perhatian: Total alokasi HPP WIP (${formatRpModal(autoBalanceInfo.totalAlokasi)}) belum seimbang dengan Total Biaya Produksi (${formatRpModal(autoBalanceInfo.totalBiaya)}, selisih ${formatRpModal(autoBalanceInfo.selisih)}). Jika Anda melanjutkan, sistem akan menyeimbangkan sisa biaya secara otomatis sebelum menyimpan.`;
            warnBox.style.display = 'block';
        } else {
            warnBox.style.display = 'none';
            warnBox.textContent = '';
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
    if (totalBiayaJurnal > 0) {
        const cWip = getCoa('HPP_WIP_AKUN_WIP', '1151');
        entries.push({ kode: cWip.kode, nama: cWip.nama, keterangan: keteranganJurnal, debet: totalBiayaJurnal, kredit: 0 });
    }
    if (singkong > 0) {
        const cBahan = getCoa('HPP_WIP_AKUN_BAHAN', '1150');
        entries.push({ kode: cBahan.kode, nama: cBahan.nama, keterangan: keteranganJurnal, debet: 0, kredit: singkong });
    }
    if (penolong > 0) {
        const cPenolong = getCoa('HPP_WIP_AKUN_PENOLONG', '1150');
        entries.push({ kode: cPenolong.kode, nama: cPenolong.nama, keterangan: keteranganJurnal, debet: 0, kredit: penolong });
    }
    if (cng > 0) {
        const cGas = getCoa('HPP_WIP_AKUN_GAS', '2100');
        entries.push({ kode: cGas.kode, nama: cGas.nama, keterangan: keteranganJurnal, debet: 0, kredit: cng });
    }
    if (tk > 0) {
        const cTk = getCoa('HPP_WIP_AKUN_TENAGA_KERJA', '2102');
        entries.push({ kode: cTk.kode, nama: cTk.nama, keterangan: keteranganJurnal, debet: 0, kredit: tk });
    }

    const tbody = document.getElementById('modalWipJurnalBody');
    let totalDebet = 0;
    let totalKredit = 0;

    if (tbody) {
        if (entries.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" style="text-align: center; color: #64748b; padding: 1rem;">Belum ada komponen biaya produksi bernilai lebih dari Rp 0.</td></tr>';
        } else {
            tbody.innerHTML = entries.map(row => {
                totalDebet += row.debet;
                totalKredit += row.kredit;
                return `
                    <tr>
                        <td class="hpp-modal-coa-code">${escapeHtmlHppModal(row.kode)}</td>
                        <td>${escapeHtmlHppModal(row.nama)}</td>
                        <td class="hpp-modal-ket-cell">${escapeHtmlHppModal(row.keterangan)}</td>
                        <td class="text-right">${row.debet > 0 ? escapeHtmlHppModal(formatRpModal(row.debet)) : '-'}</td>
                        <td class="text-right">${row.kredit > 0 ? escapeHtmlHppModal(formatRpModal(row.kredit)) : '-'}</td>
                    </tr>
                `;
            }).join('');
        }
    }

    const elDebet = document.getElementById('modalWipTotalDebet');
    const elKredit = document.getElementById('modalWipTotalKredit');
    const elBadge = document.getElementById('modalWipBalanceBadge');
    if (elDebet) elDebet.textContent = formatRpModal(totalDebet);
    if (elKredit) elKredit.textContent = formatRpModal(totalKredit);
    if (elBadge) {
        const isBalanced = Math.abs(totalDebet - totalKredit) < 0.01;
        elBadge.textContent = isBalanced ? 'Balanced' : 'Unbalanced';
        elBadge.classList.toggle('is-unbalanced', !isBalanced);
    }

    const notes = [];
    const overheadNilai = currentProduksiData ? (parseFloat(currentProduksiData.total_overhead_nilai) || 0) : 0;
    if (overheadNilai > 0) {
        notes.push(`Komponen overhead produksi sebesar ${formatRpModal(overheadNilai)} tercatat pada alokasi HPP fisik sesuai ProduksiService::saveHppCalculation().`);
    }
    if (currentProduksiData && currentProduksiData.is_konsolidasi_harian) {
        notes.push('Dokumen ini merupakan konsolidasi harian. Jurnal HPP_WIP akan digabung dalam satu jurnal harian per tanggal dan entitas pabrik.');
    }
    const catatanHpp = (document.getElementById('catatan_hpp')?.value || '').trim();
    if (catatanHpp !== '') {
        notes.push(`Catatan dokumen: ${catatanHpp}`);
    }

    const notesBox = document.getElementById('modalWipNotesBox');
    const notesList = document.getElementById('modalWipNotesList');
    if (notesBox && notesList) {
        if (notes.length > 0) {
            notesList.innerHTML = notes.map(n => `<li>${escapeHtmlHppModal(n)}</li>`).join('');
            notesBox.style.display = 'block';
        } else {
            notesList.innerHTML = '';
            notesBox.style.display = 'none';
        }
    }

    modal.style.display = 'flex';
}
