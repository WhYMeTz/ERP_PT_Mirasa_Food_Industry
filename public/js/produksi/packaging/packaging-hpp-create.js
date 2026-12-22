/**
 * public/js/produksi/packaging/packaging-hpp-create.js
 * Kalkulasi & Penetapan HPP Pengemasan Harian (1 Tanggal = 1 Sesi Finalisasi)
 * ERP PT Mirasa Food Industry
 */

let currentDailyData = null;

function formatSatuanSingkat(satuan) {
    const s = String(satuan || 'KARTON').trim().toUpperCase();
    const map = { KARTON: 'Ktn', BAL: 'Bal', PACK: 'Pack', KG: 'Kg' };
    return map[s] || s;
}

document.addEventListener('DOMContentLoaded', function () {
    document.addEventListener('focusin', function (e) {
        const el = e.target;
        if (el && el.tagName === 'INPUT' && el.type === 'number' && !el.readOnly && !el.disabled) {
            if (el.value === '0') el.value = '';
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
            if (el.value.trim() === '') el.value = '0';
        }
    });

    const selectSession = document.getElementById('session_key');
    if (selectSession && selectSession.value) {
        onDailySessionChange(selectSession.value);
    } else {
        const placeholder = document.getElementById('packPlaceholderNotice');
        if (placeholder) placeholder.style.display = 'flex';
    }

    initConfirmJurnalHppFgModal();

    function clearPackFieldError(el) {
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

    function applyPackFieldError(el, msg) {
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
            clearPackFieldError(el);
            el.removeEventListener('input', clearHandler);
            el.removeEventListener('change', clearHandler);
        };
        el.addEventListener('input', clearHandler);
        el.addEventListener('change', clearHandler);
    }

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

            formPack.querySelectorAll('.po-input-error').forEach(el => el.classList.remove('po-input-error'));
            formPack.querySelectorAll('.po-field-error-msg').forEach(el => el.remove());

            const errors = [];
            let firstErrEl = null;
            const markErr = (el, msg) => {
                if (el) {
                    applyPackFieldError(el, msg);
                    if (!firstErrEl) firstErrEl = el;
                }
                errors.push(msg);
            };

            const sessSel = document.getElementById('session_key');
            if (sessSel && !sessSel.value) {
                markErr(sessSel, 'Sesi tanggal pengemasan wajib dipilih.');
            }

            const tkOrgEl = document.getElementById('tk_langsung_org');
            if (tkOrgEl && !tkOrgEl.disabled && (String(tkOrgEl.value || '').trim() === '' || (parseFloat(tkOrgEl.value) || 0) <= 0)) {
                markErr(tkOrgEl, 'Jumlah Karyawan Hadir wajib diisi.');
            }

            const tkNilaiEl = document.getElementById('tk_langsung_nilai');
            if (tkNilaiEl && !tkNilaiEl.disabled && (String(tkNilaiEl.value || '').trim() === '' || (parseFloat(tkNilaiEl.value) || 0) <= 0)) {
                markErr(tkNilaiEl, 'Total Upah Harian wajib diisi.');
            }

            formPack.querySelectorAll('[required]').forEach(el => {
                if (['session_key', 'tk_langsung_org', 'tk_langsung_nilai'].includes(el.id) || el.disabled || el.type === 'hidden') return;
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

            openConfirmJurnalHppFgModal();
        });
    }
});

function escHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function formatRupiah(num) {
    return 'Rp ' + new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(Math.round(num || 0));
}

function formatNum(num, maxDec = 2) {
    return new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: maxDec }).format(num || 0);
}

function onDailySessionChange(sessionKey) {
    const paramBox = document.getElementById('packParamBox');
    const placeholder = document.getElementById('packPlaceholderNotice');
    const loadingNotice = document.getElementById('packLoadingNotice');
    const docsContainer = document.getElementById('dailyDocsContainer');
    const hardAlert = document.getElementById('pendingHardBlockAlert');
    const bppbAlert = document.getElementById('pendingBppbWarningAlert');
    const chkBppb = document.getElementById('chkConfirmPendingBppb');

    if (chkBppb) chkBppb.checked = false;
    if (hardAlert) hardAlert.style.display = 'none';
    if (bppbAlert) bppbAlert.style.display = 'none';

    if (!sessionKey) {
        currentDailyData = null;
        if (paramBox) paramBox.style.display = 'none';
        if (loadingNotice) loadingNotice.style.display = 'none';
        if (placeholder) placeholder.style.display = 'flex';
        if (docsContainer) docsContainer.innerHTML = '';
        resetDailyDisplays();
        return;
    }

    if (placeholder) placeholder.style.display = 'none';
    if (paramBox) paramBox.style.display = 'none';
    if (loadingNotice) loadingNotice.style.display = 'flex';
    if (docsContainer) docsContainer.innerHTML = '';

    const loadUrl = `${window.appConfig.urlDailyPackagingData}?session_key=${encodeURIComponent(sessionKey)}`;

    fetch(loadUrl, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
        .then(res => res.json().then(json => ({ ok: res.ok, json })))
        .then(({ ok, json }) => {
            if (loadingNotice) loadingNotice.style.display = 'none';
            if (!ok || json.status !== 'success') {
                throw new Error(json.message || 'Gagal memuat data pengemasan harian.');
            }
            currentDailyData = json.data;
            renderDailySession(currentDailyData);
        })
        .catch(err => {
            if (loadingNotice) loadingNotice.style.display = 'none';
            if (placeholder) placeholder.style.display = 'flex';
            if (typeof window.showToast === 'function') {
                window.showToast('error', err.message || 'Terjadi kesalahan saat memuat data.');
            } else {
                alert(err.message || 'Terjadi kesalahan saat memuat data.');
            }
        });
}

function resetDailyDisplays() {
    document.getElementById('tk_langsung_org').value = 0;
    document.getElementById('tk_langsung_nilai').value = 0;
    document.getElementById('laborSplitTableBody').innerHTML = '<tr><td colspan="5" style="text-align: center; padding: 1rem; color: #64748b;">Pilih tanggal pengemasan untuk melihat pembagian upah.</td></tr>';
    document.getElementById('laborSplitTableFoot').style.display = 'none';
    document.getElementById('summaryPerProductBody').innerHTML = '<tr><td colspan="8" style="text-align: center; padding: 1.5rem; color: #64748b;">Menunggu pemilihan tanggal pengemasan.</td></tr>';
    document.getElementById('statWipNilai').textContent = 'Rp 0';
    document.getElementById('statKemasanNilai').textContent = 'Rp 0';
    document.getElementById('statTkNilai').textContent = 'Rp 0';
    document.getElementById('statTkMeta').textContent = '0 Orang Langsung Packing';
    document.getElementById('statTotalBiaya').textContent = 'Rp 0';
    document.getElementById('statTotalOutputMeta').textContent = '0 Karton';
    updateDailySubmitState();
}

function renderDailySession(data) {
    const sess = data.session || {};
    const guard = data.pending_guard || {};
    const docs = data.docs || [];

    const paramBox = document.getElementById('packParamBox');
    if (paramBox) paramBox.style.display = 'block';
    document.getElementById('pvSessionTgl').textContent = sess.tgl_formatted || '-';
    document.getElementById('pvSessionEntity').textContent = sess.entity_label || '-';
    document.getElementById('pvSessionDocs').textContent = `${sess.docs_count || 0} Dokumen`;
    document.getElementById('pvSessionOutput').textContent = `${formatNum(sess.total_karton, 0)} Karton${parseFloat(sess.total_pcs) > 0 ? ` / ${formatNum(sess.total_pcs, 0)} Pcs` : ''}`;

    const basisMap = {
        'WIP_KG': 'Proporsional Berat WIP (Kg)',
        'KARTON': 'Proporsional Qty Hasil',
        'PCS': 'Proporsional PCS',
        'MERATA': 'Dibagi Rata',
    };
    document.getElementById('dispWeightBasis').textContent = basisMap[sess.weight_basis] || 'Proporsional Berat WIP (Kg)';

    // Guard Alerts
    const hardAlert = document.getElementById('pendingHardBlockAlert');
    const hardList = document.getElementById('pendingHardBlockList');
    if (guard.has_hard_block && hardAlert && hardList) {
        const items = [];
        (guard.pending_operator || []).forEach(op => {
            items.push(`&bull; <strong>Laporan Operator</strong> <code>${escHtml(op.laporan_no)}</code> (${escHtml(op.barang_jadi_nm)}, ${formatNum(op.hasil_karton_qty, 0)} Ktn) masih berstatus <strong>SUBMITTED</strong>.`);
        });
        (guard.pending_packaging || []).forEach(p => {
            items.push(`&bull; <strong>Dokumen Kemas</strong> <code>${escHtml(p.pack_no)}</code> (${escHtml(p.barang_jadi_nm)}) masih berstatus <strong>${escHtml(p.status_cd)}</strong> (belum diverifikasi gudang).`);
        });
        hardList.innerHTML = items.join('<br>');
        hardAlert.style.display = 'block';
    }

    const bppbAlert = document.getElementById('pendingBppbWarningAlert');
    const bppbList = document.getElementById('pendingBppbList');
    if (guard.has_bppb_warning && bppbAlert && bppbList) {
        const items = (guard.pending_bppb || []).map(b =>
            `&bull; <code>${escHtml(b.pakai_no)}</code> — ${escHtml(b.tujuan_pemakaian)}`
        );
        bppbList.innerHTML = items.join('<br>');
        bppbAlert.style.display = 'block';
    }

    // Set Labor Inputs
    document.getElementById('tk_langsung_org').value = sess.daily_personil || 0;
    document.getElementById('tk_langsung_nilai').value = sess.daily_total_wage || 0;
    document.getElementById('helpTkSync').textContent = sess.is_labor_synced
        ? `Tersinkronisasi: ${sess.daily_personil} Orang Langsung Packing (Total ${formatRupiah(sess.daily_total_wage)}) untuk tanggal ${sess.tgl_formatted}.`
        : `Belum ditemukan presensi Langsung Packing pada ${sess.tgl_formatted}. Anda dapat mengisi manual atau Sync Presensi.`;

    // Render Document Cards
    const container = document.getElementById('dailyDocsContainer');
    container.innerHTML = docs.map((doc, dIdx) => renderSingleDocBlock(doc, dIdx)).join('');

    recalculateDailyHpp();
}

function renderSingleDocBlock(doc, dIdx) {
    const wipReadyBadge = doc.is_wip_hpp_ready
        ? `<span style="background: #dcfce7; color: #166534; padding: 2px 8px; border-radius: 999px; font-size: 0.72rem; font-weight: 700;">HPP WIP Tersedia</span>`
        : `<span style="background: #fee2e2; color: #991b1b; padding: 2px 8px; border-radius: 999px; font-size: 0.72rem; font-weight: 700;">HPP WIP Belum Difinalisasi</span>`;

    const wipAlertHtml = !doc.is_wip_hpp_ready ? `
        <div style="margin-bottom: 0.75rem; padding: 0.65rem 0.9rem; background: #fef2f2; border: 1px solid #fecaca; border-radius: 6px; color: #991b1b; font-size: 0.78rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
            <span><strong>Perhatian:</strong> HPP Olahan Dapur (SPK <code>${escHtml(doc.produksi_no)}</code>) belum difinalisasi sehingga harga WIP masih Rp 0.</span>
            <a href="${window.appConfig.urlProduksiHppCreate}${doc.produksi_id ? '?produksi_id=' + doc.produksi_id : ''}" style="background: #991b1b; color: #fff; padding: 0.3rem 0.7rem; border-radius: 5px; font-weight: 700; text-decoration: none; font-size: 0.74rem;">Hitung HPP Produksi &rarr;</a>
        </div>
    ` : '';

    const wipRows = (doc.wip_items || []).map((item, idx) => `
        <tr>
            <td style="text-align: center;">${idx + 1}</td>
            <td>
                <div style="font-weight: 700; color: #0f172a;">${escHtml(item.barang_nm)}</div>
                <div style="font-size: 0.72rem; color: #64748b;">Kode: ${escHtml(item.barang_cd)}</div>
                <input type="hidden" name="docs[${dIdx}][wip_items][${item.packdtl_id}][packdtl_id]" value="${item.packdtl_id || ''}">
                <input type="hidden" name="docs[${dIdx}][wip_items][${item.packdtl_id}][barang_id]" value="${item.barang_id}">
                <input type="hidden" name="docs[${dIdx}][wip_items][${item.packdtl_id}][qty_aktual]" value="${item.qty_aktual || 0}">
                <input type="hidden" name="docs[${dIdx}][wip_items][${item.packdtl_id}][harga_satuan]" value="${item.harga_satuan || 0}">
                <input type="hidden" name="docs[${dIdx}][wip_items][${item.packdtl_id}][subtotal]" value="${item.subtotal || 0}">
            </td>
            <td style="font-family: monospace; font-weight: 700; color: #334155;">${escHtml(item.batch_no || '-')}</td>
            <td style="text-align: right; font-weight: 600;">${formatNum(item.qty_aktual, 2)} ${escHtml(item.satuan_cd || 'KG')}</td>
            <td style="text-align: right; font-weight: 700;">${formatRupiah(item.harga_satuan)}</td>
            <td style="text-align: right; font-weight: 800; color: #0f172a;">${formatRupiah(item.subtotal)}</td>
        </tr>
    `).join('');

    const kemRows = (doc.kemasan_items || []).map((item, idx) => {
        const hargaVal = Number(item.harga_satuan || 0);
        const qtyVal = Number(item.qty_aktual || 0);
        const isLocked = !!item.is_price_locked && hargaVal > 0;
        const srcBadge = hargaVal > 0
            ? `<span style="font-size: 0.68rem; color: #166534; background: #f0fdf4; border: 1px solid #bbf7d0; padding: 1px 5px; border-radius: 4px; font-weight: 600;">${escHtml(item.price_source || 'Pembelian')} (Terkunci)</span>`
            : `<span style="font-size: 0.68rem; color: #92400e; background: #fffbeb; border: 1px solid #fcd34d; padding: 1px 5px; border-radius: 4px; font-weight: 600;">Belum Ada Harga Pembelian</span>`;
        return `
        <tr>
            <td style="text-align: center;">${idx + 1}</td>
            <td>
                <div style="font-weight: 700; color: #0f172a;">${escHtml(item.barang_nm)}</div>
                <div style="font-size: 0.72rem; color: #64748b; display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap; margin-top: 2px;">
                    <span>Kode: ${escHtml(item.barang_cd)} &bull; ${escHtml(item.kategori_bahan || 'KEMASAN')}</span>
                    ${srcBadge}
                </div>
            </td>
            <td style="font-family: monospace; font-weight: 700; color: #334155;">${escHtml(item.batch_no || '-')}</td>
            <td style="text-align: right; font-weight: 600;">${formatNum(qtyVal, 2)} ${escHtml(item.satuan_cd || 'PCS')}</td>
            <td style="text-align: right;">
                ${isLocked
                    ? `<span style="font-weight: 700; color: #0f172a;">${formatRupiah(hargaVal)}</span>
                       <input type="hidden" name="docs[${dIdx}][kemasan_items][${item.packdtl_id}][harga_satuan]" value="${hargaVal}">`
                    : `<div class="input-rp-wrap" style="max-width: 155px; margin-left: auto;">
                           <span class="prefix-rp">Rp</span>
                           <input type="number" step="any" min="0"
                                  name="docs[${dIdx}][kemasan_items][${item.packdtl_id}][harga_satuan]"
                                  class="hpp-input kem-price-input"
                                  data-doc-idx="${dIdx}"
                                  data-kem-idx="${idx}"
                                  data-qty="${qtyVal}"
                                  value="${hargaVal}"
                                  oninput="onKemasanPriceInput(this)"
                                  style="text-align: right;">
                       </div>`
                }
            </td>
            <td style="text-align: right; font-weight: 800; color: #0f172a;" id="kemSub_${dIdx}_${idx}">${formatRupiah(item.subtotal)}</td>
        </tr>`;
    }).join('');

    return `
        <div class="daily-doc-block" data-doc-idx="${dIdx}">
            <input type="hidden" name="docs[${dIdx}][pack_id]" value="${doc.pack_id}">
            <input type="hidden" name="docs[${dIdx}][total_biaya_wip]" id="docWipTotal_${dIdx}" value="${doc.total_biaya_wip || 0}">
            <input type="hidden" name="docs[${dIdx}][total_biaya_kemasan]" id="docKemTotal_${dIdx}" value="${doc.total_biaya_kemasan || 0}">
            <input type="hidden" name="docs[${dIdx}][total_biaya_lain]" value="${doc.total_biaya_lain || 0}">

            <div class="daily-doc-header">
                <div>
                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                        <span style="background: #0f172a; color: #fff; padding: 2px 8px; border-radius: 5px; font-size: 0.72rem; font-weight: 700;">${dIdx + 1}</span>
                        <strong style="font-size: 0.98rem; color: #0f172a;">${escHtml(doc.barang_jadi_nm)}</strong>
                        <span style="font-family: monospace; font-size: 0.78rem; color: #475569; background: #e2e8f0; padding: 1px 6px; border-radius: 4px;">${escHtml(doc.pack_no)}</span>
                        ${wipReadyBadge}
                    </div>
                    <div style="font-size: 0.76rem; color: #64748b; margin-top: 0.25rem;">
                        Batch FG: <strong style="color: #0f172a;">${escHtml(doc.batch_no)}</strong> &bull;
                        Shift ${escHtml(doc.shift)} &bull;
                        SPK Asal: <strong>${escHtml(doc.produksi_no)}</strong> &bull;
                        Gudang: ${escHtml(doc.gudang_nm)}
                    </div>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 0.92rem; font-weight: 800; color: #0f172a;">${formatNum(doc.hasil_karton_qty, 0)} ${escHtml(formatSatuanSingkat(doc.satuan_hasil))}${parseFloat(doc.hasil_pcs_qty) > 0 ? ` / ${formatNum(doc.hasil_pcs_qty, 0)} Pcs` : ''}</div>
                    <div style="font-size: 0.72rem; color: #64748b;">Porsi Upah Packing: <strong id="docShareBadge_${dIdx}">${formatNum(doc.share_pct, 2)}%</strong></div>
                </div>
            </div>

            <div class="daily-doc-body">
                ${wipAlertHtml}

                <div style="font-size: 0.8rem; font-weight: 700; color: #0f172a; margin-bottom: 0.4rem;">A. Bahan Keripik Curah (WIP)</div>
                <div class="table-pemakaian-wrap" style="margin-bottom: 1rem;">
                    <table class="table-pemakaian" style="font-size: 0.8rem;">
                        <thead>
                            <tr>
                                <th style="width: 52px; min-width: 52px; text-align: center; white-space: nowrap; text-overflow: clip;">No</th>
                                <th style="width: 33%; text-align: left;">Varian Curah WIP</th>
                                <th style="width: 16%; text-align: left;">Batch</th>
                                <th style="width: 14%; text-align: right;">Qty Diambil</th>
                                <th style="width: 16%; text-align: right;">HPP Curah (Rp/kg)</th>
                                <th style="width: 16%; text-align: right;">Subtotal (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>${wipRows || '<tr><td colspan="6" style="text-align:center; color:#64748b;">Tidak ada item WIP</td></tr>'}</tbody>
                        <tfoot>
                            <tr class="pemakaian-tfoot-row">
                                <td colspan="5" style="text-align: right; font-weight: 700;">Subtotal WIP:</td>
                                <td style="text-align: right; font-weight: 800;">${formatRupiah(doc.total_biaya_wip)}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div style="font-size: 0.8rem; font-weight: 700; color: #0f172a; margin-bottom: 0.4rem;">B. Bahan Kemasan (Dus, Plastik, Lakban, Label)</div>
                <div class="table-pemakaian-wrap">
                    <table class="table-pemakaian" style="font-size: 0.8rem;">
                        <thead>
                            <tr>
                                <th style="width: 52px; min-width: 52px; text-align: center; white-space: nowrap; text-overflow: clip;">No</th>
                                <th style="width: 33%; text-align: left;">Nama Bahan Kemasan</th>
                                <th style="width: 16%; text-align: left;">Batch</th>
                                <th style="width: 14%; text-align: right;">Qty Terpakai</th>
                                <th style="width: 16%; text-align: right;">Harga Satuan (Rp)</th>
                                <th style="width: 16%; text-align: right;">Subtotal (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>${kemRows || '<tr><td colspan="6" style="text-align:center; color:#64748b;">Tidak ada item kemasan</td></tr>'}</tbody>
                        <tfoot>
                            <tr class="pemakaian-tfoot-row">
                                <td colspan="5" style="text-align: right; font-weight: 700;">Subtotal Kemasan:</td>
                                <td style="text-align: right; font-weight: 800;" id="docKemTotalLbl_${dIdx}">${formatRupiah(doc.total_biaya_kemasan)}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    `;
}

function onKemasanPriceInput(inp) {
    if (!currentDailyData || !currentDailyData.docs) return;
    const dIdx = parseInt(inp.getAttribute('data-doc-idx'), 10);
    const kIdx = parseInt(inp.getAttribute('data-kem-idx'), 10);
    const qty = parseFloat(inp.getAttribute('data-qty')) || 0;
    const price = Math.max(0, parseFloat(inp.value) || 0);
    const sub = Math.round(qty * price * 100) / 100;

    const doc = currentDailyData.docs[dIdx];
    if (doc && doc.kemasan_items && doc.kemasan_items[kIdx]) {
        doc.kemasan_items[kIdx].harga_satuan = price;
        doc.kemasan_items[kIdx].subtotal = sub;
    }

    const subEl = document.getElementById(`kemSub_${dIdx}_${kIdx}`);
    if (subEl) subEl.textContent = formatRupiah(sub);

    const docKemTotal = (doc.kemasan_items || []).reduce((acc, it) => acc + (parseFloat(it.subtotal) || 0), 0);
    doc.total_biaya_kemasan = Math.round(docKemTotal * 100) / 100;

    const hidKem = document.getElementById(`docKemTotal_${dIdx}`);
    const lblKem = document.getElementById(`docKemTotalLbl_${dIdx}`);
    if (hidKem) hidKem.value = doc.total_biaya_kemasan;
    if (lblKem) lblKem.textContent = formatRupiah(doc.total_biaya_kemasan);

    recalculateDailyHpp();
}

function recalculateDailyHpp() {
    if (!currentDailyData || !currentDailyData.docs || !currentDailyData.docs.length) {
        updateDailySubmitState();
        return;
    }

    const sess = currentDailyData.session || {};
    const docs = currentDailyData.docs;
    const dailyOrg = parseInt(document.getElementById('tk_langsung_org')?.value, 10) || 0;
    const dailyWage = Math.max(0, parseFloat(document.getElementById('tk_langsung_nilai')?.value) || 0);

    const basis = sess.weight_basis || 'WIP_KG';
    const totalW = docs.reduce((acc, d) => {
        const w = basis === 'WIP_KG' ? (parseFloat(d.wip_kg) || 0)
            : (basis === 'PCS' ? (parseFloat(d.hasil_pcs_qty) || 0)
            : (basis === 'KARTON' ? (parseFloat(d.hasil_karton_qty) || 0) : 1));
        return acc + Math.max(0, w);
    }, 0);

    let allocSum = 0;
    let sumWip = 0;
    let sumKem = 0;
    let sumKtn = 0;
    let sumPcs = 0;

    const splitRows = [];
    const summaryRows = [];

    docs.forEach((doc, idx) => {
        const wipKg = parseFloat(doc.wip_kg) || 0;
        const unitLbl = formatSatuanSingkat(doc.satuan_hasil);
        const w = basis === 'WIP_KG' ? wipKg
            : (basis === 'PCS' ? (parseFloat(doc.hasil_pcs_qty) || 0)
            : (basis === 'KARTON' ? (parseFloat(doc.hasil_karton_qty) || 0) : 1));
        const ratio = totalW > 0 ? (w / totalW) : (1 / docs.length);
        const sharePct = Math.round(ratio * 10000) / 100;

        let docWage = 0;
        if (idx === docs.length - 1) {
            docWage = Math.max(0, Math.round((dailyWage - allocSum) * 100) / 100);
        } else {
            docWage = Math.round(dailyWage * ratio * 100) / 100;
            allocSum += docWage;
        }

        const wip = parseFloat(doc.total_biaya_wip) || 0;
        const kem = parseFloat(doc.total_biaya_kemasan) || 0;
        const lain = parseFloat(doc.total_biaya_lain) || 0;
        const totalDoc = Math.round((wip + kem + docWage + lain) * 100) / 100;
        const ktn = parseFloat(doc.hasil_karton_qty) || 0;
        const pcs = parseFloat(doc.hasil_pcs_qty) || 0;
        const hppKtn = ktn > 0 ? (totalDoc / ktn) : 0;
        const hppPcs = pcs > 0 ? (totalDoc / pcs) : 0;

        sumWip += wip;
        sumKem += kem;
        sumKtn += ktn;
        sumPcs += pcs;

        const badgeEl = document.getElementById(`docShareBadge_${idx}`);
        if (badgeEl) badgeEl.textContent = `${formatNum(sharePct, 2)}%`;

        splitRows.push(`
            <tr>
                <td style="text-align: center;">${idx + 1}</td>
                <td><strong>${escHtml(doc.barang_jadi_nm)}</strong> <span style="font-family: monospace; color: #64748b;">(${escHtml(doc.pack_no)})</span></td>
                <td style="text-align: right;">${formatNum(ktn, 0)} ${escHtml(unitLbl)}${pcs > 0 ? ` / ${formatNum(pcs, 0)} Pcs` : ''}${wipKg > 0 ? `<br><span style="font-size:0.72rem;color:#64748b;">${formatNum(wipKg, 2)} Kg WIP</span>` : ''}</td>
                <td style="text-align: right; font-weight: 700;">${formatNum(sharePct, 2)}%</td>
                <td style="text-align: right; font-weight: 800; color: #0f172a;">${formatRupiah(docWage)}</td>
            </tr>
        `);

        summaryRows.push(`
            <tr>
                <td style="text-align: center;">${idx + 1}</td>
                <td>
                    <div style="font-weight: 700; color: #0f172a;">${escHtml(doc.barang_jadi_nm)}</div>
                    <div style="font-size: 0.72rem; color: #64748b; font-family: monospace;">${escHtml(doc.pack_no)}</div>
                </td>
                <td style="text-align: right;">${formatNum(ktn, 0)} ${escHtml(unitLbl)}${pcs > 0 ? `<br><span style="font-size:0.72rem;color:#64748b;">${formatNum(pcs, 0)} Pcs</span>` : ''}</td>
                <td style="text-align: right;">${formatRupiah(wip)}</td>
                <td style="text-align: right;">${formatRupiah(kem)}</td>
                <td style="text-align: right;">${formatRupiah(docWage)}</td>
                <td style="text-align: right; font-weight: 800; color: #065f46;">${formatRupiah(hppKtn)}</td>
                <td style="text-align: right; font-weight: 800; color: #0f172a;">${pcs > 0 ? formatRupiah(hppPcs) : '<span style="color:#94a3b8;">-</span>'}</td>
            </tr>
        `);
    });

    document.getElementById('laborSplitTableBody').innerHTML = splitRows.join('');
    document.getElementById('laborSplitTableFoot').style.display = 'table-footer-group';
    document.getElementById('lblTotalAllocatedWage').textContent = formatRupiah(dailyWage);

    document.getElementById('summaryPerProductBody').innerHTML = summaryRows.join('');

    const grandTotal = sumWip + sumKem + dailyWage;
    document.getElementById('statWipNilai').textContent = formatRupiah(sumWip);
    document.getElementById('statKemasanNilai').textContent = formatRupiah(sumKem);
    document.getElementById('statTkNilai').textContent = formatRupiah(dailyWage);
    document.getElementById('statTkMeta').textContent = `${dailyOrg} Orang Langsung Packing`;
    document.getElementById('statTotalBiaya').textContent = formatRupiah(grandTotal);
    document.getElementById('statTotalOutputMeta').textContent = `${formatNum(sumKtn, 0)} Karton${sumPcs > 0 ? ` / ${formatNum(sumPcs, 0)} Pcs` : ''}`;

    updateDailySubmitState();
}

function updateDailySubmitState() {
    const btn = document.getElementById('btnSubmitHpp');
    const reasonEl = document.getElementById('submitBlockReason');
    if (!btn) return;

    if (!currentDailyData || !currentDailyData.docs || !currentDailyData.docs.length) {
        btn.disabled = false;
        if (reasonEl) reasonEl.style.display = 'none';
        return;
    }

    const guard = currentDailyData.pending_guard || {};
    const missingWipDocs = currentDailyData.docs.filter(d => !d.is_wip_hpp_ready);
    const anyWipMissing = missingWipDocs.length > 0;
    const bppbNeedsCheck = !!guard.has_bppb_warning && !document.getElementById('chkConfirmPendingBppb')?.checked;

    const reasons = [];
    if (guard.has_hard_block) {
        reasons.push('Masih ada Laporan Operator / Dokumen Pengemasan di tanggal ini yang belum diverifikasi (lihat kotak merah di Card 1).');
    }
    if (anyWipMissing) {
        const spkList = missingWipDocs.map(d => d.produksi_no || d.pack_no).join(', ');
        reasons.push(`HPP Olahan Dapur (WIP) untuk SPK (${spkList}) belum difinalisasi — harap hitung HPP Produksi terlebih dahulu agar biaya curah WIP tidak Rp 0.`);
    }
    if (bppbNeedsCheck) {
        reasons.push('Terdapat Pemakaian Bahan Kemas (BPPB) di tanggal ini yang belum memiliki hasil kemas — harap centang konfirmasi pada kotak peringatan di Card 1 jika BPPB tersebut dikemas di hari lain.');
    }

    btn.disabled = reasons.length > 0;
    if (reasonEl) {
        if (reasons.length > 0) {
            reasonEl.innerHTML = '<strong>Finalisasi Belum Dapat Dilakukan:</strong><br>' + reasons.map(r => '&bull; ' + escHtml(r)).join('<br>');
            reasonEl.style.display = 'block';
        } else {
            reasonEl.style.display = 'none';
        }
    }
}

function syncLaborFromKaryawan() {
    if (!currentDailyData || !currentDailyData.session) return;
    const tgl = currentDailyData.session.pack_tgl;
    const url = `${window.appConfig.urlSyncKaryawan}?tgl=${encodeURIComponent(tgl)}&lini=${encodeURIComponent('Langsung Packing')}`;

    fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success' && res.data) {
                const org = parseInt(res.data.tk_langsung_org ?? res.data.tk_jumlah_org ?? 0, 10) || 0;
                const wage = parseFloat(res.data.tk_langsung_nilai ?? res.data.tk_total_nilai ?? 0) || 0;
                document.getElementById('tk_langsung_org').value = org;
                document.getElementById('tk_langsung_nilai').value = Math.round(wage);
                recalculateDailyHpp();
                if (typeof window.showToast === 'function') {
                    window.showToast('success', `Presensi Langsung Packing disinkronkan: ${org} orang (${formatRupiah(wage)}).`);
                }
            }
        })
        .catch(() => {
            if (typeof window.showToast === 'function') {
                window.showToast('error', 'Gagal menyinkronkan data presensi.');
            }
        });
}

let isHppFgConfirmed = false;
let isHppFgSubmitting = false;
let fgModalPreviewDocs = [];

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

function selectFgPreviewDocTab(index) {
    const doc = fgModalPreviewDocs[index];
    if (!doc) return;

    const tabsWrap = document.getElementById('modalFgDocTabs');
    if (tabsWrap) {
        const btns = tabsWrap.querySelectorAll('.hpp-modal-doc-tab');
        btns.forEach((btn, idx) => {
            const isActive = idx === index;
            btn.classList.toggle('active', isActive);
            btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });
    }

    const elPackNo = document.getElementById('modalFgPackNo');
    const elProduk = document.getElementById('modalFgProdukNm');
    const elTgl = document.getElementById('modalFgTanggal');
    const elTotal = document.getElementById('modalFgTotalHpp');
    const elKetJurnal = document.getElementById('modalFgKeteranganJurnal');

    if (elPackNo) {
        elPackNo.textContent = doc.packNo || '-';
        elPackNo.title = doc.packNo || '-';
    }
    if (elProduk) elProduk.textContent = doc.produkNm || 'Barang Jadi (FG)';
    if (elTgl) elTgl.textContent = doc.tanggal || '-';
    if (elTotal) elTotal.textContent = formatRpFgModal(doc.totalFg);
    if (elKetJurnal) elKetJurnal.textContent = doc.keteranganJurnal || '-';

    const tbody = document.getElementById('modalFgJurnalBody');
    let totalDebet = 0;
    let totalKredit = 0;

    if (tbody) {
        if (!Array.isArray(doc.entries) || doc.entries.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" style="text-align: center; color: #64748b; padding: 1rem;">Belum ada komponen biaya pengemasan bernilai lebih dari Rp 0.</td></tr>';
        } else {
            tbody.innerHTML = doc.entries.map(row => {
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
}

function openConfirmJurnalHppFgModal() {
    const modal = document.getElementById('modalConfirmJurnalHppFg');
    if (!modal) return;

    const sess = (currentDailyData && currentDailyData.session) ? currentDailyData.session : {};
    const docs = (currentDailyData && Array.isArray(currentDailyData.docs)) ? currentDailyData.docs : [];

    const dailyWage = Math.round(Math.max(0, parseFloat(document.getElementById('tk_langsung_nilai')?.value) || 0) * 100) / 100;
    const basis = sess.weight_basis || 'PCS';
    const totalW = docs.reduce((acc, d) => {
        const w = basis === 'PCS' ? (parseFloat(d.hasil_pcs_qty) || 0)
            : (basis === 'KARTON' ? (parseFloat(d.hasil_karton_qty) || 0) : 1);
        return acc + Math.max(0, w);
    }, 0);

    const entityCd = sess.entity_cd || 'MFI';
    const tanggal = sess.pack_tgl_fmt || document.getElementById('session_key')?.selectedOptions?.[0]?.textContent?.trim() || '-';
    const rawPackTgl = sess.pack_tgl || '';
    let tglJurnalFmt = '-';
    if (/^\d{4}-\d{2}-\d{2}/.test(rawPackTgl)) {
        const parts = rawPackTgl.slice(0, 10).split('-');
        tglJurnalFmt = `${parts[2]}/${parts[1]}/${parts[0]}`;
    } else {
        tglJurnalFmt = tanggal;
    }

    const tplKet = (window.appConfig && window.appConfig.jurnalTemplateKet)
        || 'Biaya Pengemasan & HPP FG ({tgl}) - {barang_jadi} ({hasil_karton} karton / {hasil_pcs} pcs)';

    const coaMap = window.hppJurnalCoaMap || (window.appConfig && window.appConfig.jurnalCoaMap) || {};
    const getCoa = (key, fallbackKode) => {
        const item = coaMap[key] || {};
        return {
            kode: item.kode || fallbackKode,
            nama: item.nama || fallbackKode
        };
    };

    const cFg = getCoa('HPP_FG_AKUN_FG', '1151');
    const cWip = getCoa('HPP_FG_AKUN_WIP', '1151');
    const cKemasan = getCoa('HPP_FG_AKUN_KEMASAN', '1150');
    const cTk = getCoa('HPP_FG_AKUN_TENAGA_KERJA', '2102');
    const cOvh = getCoa('HPP_FG_AKUN_OVERHEAD', '2100');

    let allocSum = 0;
    let totalAllFg = 0;

    fgModalPreviewDocs = docs.map((doc, idx) => {
        const w = basis === 'PCS' ? (parseFloat(doc.hasil_pcs_qty) || 0)
            : (basis === 'KARTON' ? (parseFloat(doc.hasil_karton_qty) || 0) : 1);
        const ratio = totalW > 0 ? (w / totalW) : (1 / Math.max(1, docs.length));

        let docWage = 0;
        if (idx === docs.length - 1) {
            docWage = Math.max(0, Math.round((dailyWage - allocSum) * 100) / 100);
        } else {
            docWage = Math.round(dailyWage * ratio * 100) / 100;
            allocSum += docWage;
        }

        const wip = Math.round((parseFloat(doc.total_biaya_wip) || 0) * 100) / 100;
        const kem = Math.round((parseFloat(doc.total_biaya_kemasan) || 0) * 100) / 100;
        const lain = Math.round((parseFloat(doc.total_biaya_lain) || 0) * 100) / 100;
        const totalDoc = Math.round((wip + kem + docWage + lain) * 100) / 100;
        totalAllFg = Math.round((totalAllFg + totalDoc) * 100) / 100;

        const packNo = doc.pack_no || `PCK-${doc.pack_id || (idx + 1)}`;
        const produkNm = doc.barang_jadi_nm || 'Barang Jadi (FG)';
        const hasilKartonStr = Math.round(parseFloat(doc.hasil_karton_qty) || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });
        const hasilPcsStr = Math.round(parseFloat(doc.hasil_pcs_qty) || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });

        const replacements = {
            tgl: tglJurnalFmt,
            barang_jadi: produkNm,
            hasil_karton: hasilKartonStr,
            hasil_pcs: hasilPcsStr,
            batch_no: doc.batch_no || '-',
            no_pack: packNo,
            no_spk: packNo,
            entitas: entityCd,
            jml_dok: '1'
        };
        let docKet = tplKet;
        Object.entries(replacements).forEach(([k, v]) => {
            docKet = docKet.replaceAll(`{${k}}`, v);
        });

        const entries = [];
        if (totalDoc > 0) {
            entries.push({ kode: cFg.kode, nama: cFg.nama, keterangan: docKet, debet: totalDoc, kredit: 0 });
        }
        if (wip > 0) {
            entries.push({ kode: cWip.kode, nama: cWip.nama, keterangan: docKet, debet: 0, kredit: wip });
        }
        if (kem > 0) {
            entries.push({ kode: cKemasan.kode, nama: cKemasan.nama, keterangan: docKet, debet: 0, kredit: kem });
        }
        if (docWage > 0) {
            entries.push({ kode: cTk.kode, nama: cTk.nama, keterangan: docKet, debet: 0, kredit: docWage });
        }
        if (lain > 0) {
            entries.push({ kode: cOvh.kode, nama: cOvh.nama, keterangan: docKet, debet: 0, kredit: lain });
        }

        return {
            packNo,
            produkNm,
            tanggal,
            totalFg: totalDoc,
            totalWip: wip,
            totalKemasan: kem,
            totalTk: docWage,
            totalLain: lain,
            keteranganJurnal: docKet,
            entries
        };
    });

    const tabsWrapEl = document.getElementById('modalFgDocTabsWrap');
    const tabsEl = document.getElementById('modalFgDocTabs');
    if (tabsWrapEl && tabsEl) {
        if (fgModalPreviewDocs.length > 1) {
            tabsEl.innerHTML = fgModalPreviewDocs.map((d, idx) => `
                <button type="button" class="hpp-modal-doc-tab${idx === 0 ? ' active' : ''}" role="tab" aria-selected="${idx === 0 ? 'true' : 'false'}" data-doc-index="${idx}" onclick="selectFgPreviewDocTab(${idx})">
                    <span class="hpp-modal-doc-tab-badge">${idx + 1}</span>
                    <span>Jurnal #${idx + 1}</span>
                    <span class="hpp-modal-doc-tab-no">${escapeHtmlFgModal(d.packNo)}</span>
                </button>
            `).join('');
            tabsWrapEl.style.display = 'flex';
        } else {
            tabsEl.innerHTML = '';
            tabsWrapEl.style.display = 'none';
        }
    }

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

    if (fgModalPreviewDocs.length > 0) {
        selectFgPreviewDocTab(0);
    } else {
        const elPackNo = document.getElementById('modalFgPackNo');
        const elProduk = document.getElementById('modalFgProdukNm');
        const elTgl = document.getElementById('modalFgTanggal');
        const elTotal = document.getElementById('modalFgTotalHpp');
        const elKetJurnal = document.getElementById('modalFgKeteranganJurnal');
        const tbody = document.getElementById('modalFgJurnalBody');
        const elDebet = document.getElementById('modalFgTotalDebet');
        const elKredit = document.getElementById('modalFgTotalKredit');
        const elBadge = document.getElementById('modalFgBalanceBadge');
        if (elPackNo) elPackNo.textContent = '-';
        if (elProduk) elProduk.textContent = 'Barang Jadi (FG)';
        if (elTgl) elTgl.textContent = tanggal;
        if (elTotal) elTotal.textContent = formatRpFgModal(0);
        if (elKetJurnal) elKetJurnal.textContent = '-';
        if (tbody) tbody.innerHTML = '<tr><td colspan="5" style="text-align: center; color: #64748b; padding: 1rem;">Belum ada dokumen pengemasan pada sesi ini.</td></tr>';
        if (elDebet) elDebet.textContent = formatRpFgModal(0);
        if (elKredit) elKredit.textContent = formatRpFgModal(0);
        if (elBadge) {
            elBadge.textContent = 'Balanced';
            elBadge.classList.remove('is-unbalanced');
        }
    }

    const notesList = document.getElementById('modalFgNotesList');
    if (notesList) {
        const docCount = fgModalPreviewDocs.length || 1;
        const jurnalNote = docCount > 1
            ? `Saat klik Simpan, seluruh ${docCount} dokumen pengemasan akan difinalisasi dan diterbitkan ${docCount} jurnal HPP_FG terpisah pada tanggal tersebut (Entitas ${entityCd}) dengan total keseluruhan HPP harian ${formatRpFgModal(totalAllFg)}.`
            : `Saat klik Simpan, dokumen pengemasan tersebut akan difinalisasi dan diterbitkan 1 jurnal HPP_FG (Entitas ${entityCd}) dengan total HPP ${formatRpFgModal(totalAllFg)}.`;
        const fgNotes = [jurnalNote];
        const catatanTxt = (document.getElementById('catatan_txt')?.value || '').trim();
        if (catatanTxt !== '') {
            fgNotes.push(`Catatan dokumen: ${catatanTxt}`);
        }
        notesList.innerHTML = fgNotes.map(n => `<li>${escapeHtmlFgModal(n)}</li>`).join('');
    }

    modal.style.display = 'flex';
}
