/**
 * ==========================================================================
 * BATCH DOSSIER & TRACEABILITY MODAL SCRIPT
 * File: public/js/gudang/stok/batch-detail-modal.js
 * Standard: PT Mirasa Food Industry (Separation of Concerns)
 * ==========================================================================
 */

let currentBatchNo = null;
let currentBarangId = null;

/**
 * Buka modal penelusuran batch dan ambil data via AJAX
 */
window.showBatchDetailModal = function (batchNo, barangId = null) {
    if (!batchNo) return;

    currentBatchNo = batchNo;
    currentBarangId = barangId;

    const modal = document.getElementById('batchDetailModal');
    if (!modal) {
        console.error('Elemen #batchDetailModal tidak ditemukan di DOM.');
        return;
    }

    modal.classList.add('show');
    document.body.style.overflow = 'hidden';

    // Set batch no di header segera
    document.getElementById('bmBatchNoText').textContent = batchNo;

    // Reset tab ke Tab 1 (Saldo)
    switchBatchTab('tabSaldo');

    // Tampilkan loading state
    document.getElementById('bmLoadingState').style.display = 'block';
    document.getElementById('bmErrorState').style.display = 'none';
    document.getElementById('bmContentWrapper').style.display = 'none';

    fetchBatchData(batchNo, barangId);
};

/**
 * Tutup modal
 */
window.closeBatchDetailModal = function () {
    const modal = document.getElementById('batchDetailModal');
    if (modal) {
        modal.classList.remove('show');
        document.body.style.overflow = '';
    }
};

/**
 * Handler klik backdrop
 */
window.handleBackdropClick = function (event) {
    if (event.target.id === 'batchDetailModal') {
        closeBatchDetailModal();
    }
};

/**
 * Handler ganti tab di dalam modal
 */
window.switchBatchTab = function (tabKey) {
    // 1. Update tab item active
    const tabs = document.querySelectorAll('.batch-tab-item');
    const panes = document.querySelectorAll('.batch-tab-pane');

    tabs.forEach(t => {
        t.classList.remove('active');
        t.setAttribute('aria-selected', 'false');
    });
    panes.forEach(p => p.classList.remove('active'));

    const tabMap = {
        'tabSaldo': 0,
        'tabInbound': 1,
        'tabOutbound': 2,
        'tabLedger': 3
    };

    const targetIdx = tabMap[tabKey] ?? 0;
    if (tabs[targetIdx]) {
        tabs[targetIdx].classList.add('active');
        tabs[targetIdx].setAttribute('aria-selected', 'true');
    }

    const targetPane = document.getElementById('pane-' + tabKey);
    if (targetPane) targetPane.classList.add('active');
};

/**
 * Salin nomor batch ke clipboard
 */
window.copyBatchNumber = function () {
    if (!currentBatchNo) return;
    navigator.clipboard.writeText(currentBatchNo).then(() => {
        const btn = document.querySelector('.batch-copy-btn');
        if (btn) {
            const original = btn.innerHTML;
            btn.innerHTML = '<svg width="13" height="13" fill="none" stroke="#15803d" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg><span style="color:#15803d;">Disalin</span>';
            setTimeout(() => { btn.innerHTML = original; }, 1500);
        }
    }).catch(err => {
        console.warn('Gagal menyalin:', err);
    });
};

/**
 * Coba lagi jika error
 */
window.retryFetchBatch = function () {
    if (currentBatchNo) {
        window.showBatchDetailModal(currentBatchNo, currentBarangId);
    }
};

/**
 * Request AJAX ke endpoint penelusuran batch
 */
function fetchBatchData(batchNo, barangId) {
    const isProduksi = window.location.pathname.includes('/produksi/');
    const baseUrl = isProduksi ? '/produksi/stok/batch-detail/' : '/gudang/stok/batch-detail/';
    let url = baseUrl + encodeURIComponent(batchNo);
    if (barangId) {
        url += '?barang_id=' + encodeURIComponent(barangId);
    }

    fetch(url, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error ${response.status}: ${response.statusText}`);
        }
        return response.json();
    })
    .then(data => {
        if (!data.success) {
            throw new Error(data.message || 'Gagal memuat riwayat batch.');
        }
        renderBatchData(data);
    })
    .catch(err => {
        console.error('Batch detail fetch error:', err);
        document.getElementById('bmLoadingState').style.display = 'none';
        document.getElementById('bmContentWrapper').style.display = 'none';
        document.getElementById('bmErrorState').style.display = 'block';
        document.getElementById('bmErrorMessage').textContent = err.message || 'Terjadi kesalahan saat memuat data batch.';
    });
}

/**
 * Render seluruh data batch ke elemen modal
 */
function renderBatchData(data) {
    const barang = data.barang || {};
    const stok = data.stok || {};
    const inbound = data.inbound || {};
    const outbound = data.outbound || {};
    const ledger = data.ledger || [];

    // 1. Header & Snapshot
    document.getElementById('bmBarangNm').textContent = barang.barang_nm || '-';
    document.getElementById('bmBarangCd').textContent = barang.barang_cd || '-';
    document.getElementById('bmJenisNm').textContent = barang.jenis_nm || '-';
    document.getElementById('bmSatuanNm').textContent = barang.satuan_nm || 'Unit';

    const satuan = barang.satuan_nm || 'Unit';
    const totalSisa = stok.total_sisa_qty ?? 0;
    const totalAwal = stok.total_qty_awal ?? 0;
    const totalKeluar = stok.total_qty_keluar ?? 0;
    const pct = stok.pct_terpakai ?? 0;

    document.getElementById('bmTotalSisa').textContent = totalSisa.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
    document.getElementById('bmTotalAwal').textContent = totalAwal.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + ' ' + satuan;
    document.getElementById('bmTotalKeluar').textContent = totalKeluar.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + ' ' + satuan;
    document.getElementById('bmPctTerpakai').textContent = pct + '%';

    // Status Badge & Desc
    const status = stok.status_batch || 'TERSEDIA';
    const statusBadge = document.getElementById('bmStatusBadge');
    const statusDesc = document.getElementById('bmStatusDesc');

    statusBadge.style.display = 'inline-flex';
    statusBadge.removeAttribute('style');
    statusBadge.style.display = 'inline-flex';
    if (status === 'EXPIRED') {
        statusBadge.className = 'batch-status-chip is-danger';
        statusBadge.innerHTML = '<span class="dot"></span><span>Expired</span>';
        statusDesc.innerHTML = '<span class="batch-text-danger" style="font-weight: 600;">Sudah Kadaluarsa</span>';
    } else if (status === 'HABIS') {
        statusBadge.className = 'batch-status-chip is-danger';
        statusBadge.innerHTML = '<span class="dot"></span><span>Habis</span>';
        statusDesc.innerHTML = '<span class="batch-text-muted" style="font-weight: 600;">Stok Telah Habis Terpakai</span>';
    } else if (status === 'MENIPIS') {
        statusBadge.className = 'batch-status-chip is-warning';
        statusBadge.innerHTML = '<span class="dot"></span><span>Menipis</span>';
        statusDesc.innerHTML = '<span style="color: #b45309; font-weight: 600;">Stok Kritis Segera Restock</span>';
    } else if (status === 'QUARANTINE' || status === 'HOLD') {
        statusBadge.className = 'batch-status-chip is-warning';
        statusBadge.innerHTML = `<span class="dot"></span><span>${status === 'QUARANTINE' ? 'Karantina' : 'Hold'}</span>`;
        statusDesc.innerHTML = '<span style="color: #b45309; font-weight: 600;">Batch Dalam Status Karantina / Hold</span>';
    } else {
        statusBadge.className = 'batch-status-chip is-success';
        statusBadge.innerHTML = '<span class="dot"></span><span>Tersedia</span>';
        statusDesc.innerHTML = '<span class="batch-text-success" style="font-weight: 600;">Stok Aman &amp; Siap Digunakan</span>';
    }

    // Progress Bar Fill
    const progressBar = document.getElementById('bmProgressBar');
    progressBar.style.width = Math.min(100, Math.max(0, pct)) + '%';
    if (pct >= 90) {
        progressBar.style.background = '#dc2626';
    } else if (pct >= 60) {
        progressBar.style.background = '#d97706';
    } else {
        progressBar.style.background = '#0f172a';
    }

    // Origin Snapshot
    if (data.origin_type === 'MANUFACTURE' && inbound.produksi) {
        document.getElementById('bmOriginLabel').textContent = 'Asal Olahan Pabrik';
        document.getElementById('bmOriginTitle').textContent = inbound.produksi.lini_produksi || 'PRODUKSI PABRIK';
        document.getElementById('bmOriginSub').innerHTML = `SPK: <strong style="color: #1e293b;">${inbound.produksi.produksi_no}</strong> &bull; Tgl: ${inbound.produksi.produksi_tgl}`;
    } else {
        document.getElementById('bmOriginLabel').textContent = 'Asal Kedatangan (Supplier)';
        const firstTerima = (inbound.terima_list && inbound.terima_list.length > 0) ? inbound.terima_list[0] : null;
        const firstQc = (inbound.qc_list && inbound.qc_list.length > 0) ? inbound.qc_list[0] : null;
        const supplierNm = firstTerima?.supplier_nm || firstQc?.supplier_nm || 'Supplier Eksternal';
        const dateStr = firstTerima?.terima_tgl || firstQc?.tgl_periksa || '-';

        document.getElementById('bmOriginTitle').textContent = supplierNm;
        document.getElementById('bmOriginSub').innerHTML = `Tgl Masuk: <strong style="color: #1e293b;">${dateStr}</strong>`;
    }

    // Link Buku Kartu Stok
    const isProduksi = window.location.pathname.includes('/produksi/');
    const ledgerBase = isProduksi ? '/produksi/stok/ledger' : '/gudang/stok/ledger';
    const ledgerLink = document.getElementById('bmBtnLedgerLink');
    if (barang.barang_id) {
        ledgerLink.href = `${ledgerBase}?barang_id=${barang.barang_id}`;
        ledgerLink.style.display = 'inline-flex';
    } else {
        ledgerLink.style.display = 'none';
    }

    const perms = data.permissions || {};
    const canViewHarga = Boolean(perms.can_view_harga);
    const canViewNilai = Boolean(perms.can_view_nilai);

    // 2. Render TAB 1: Saldo Fisik & Gudang
    renderTabSaldo(stok.items || [], satuan, canViewHarga, canViewNilai);
    document.getElementById('bmTabCountSaldo').textContent = (stok.items || []).length;

    // 3. Render TAB 2: Asal-Usul & QC Inbound
    renderTabInbound(data.origin_type, inbound, satuan, canViewHarga);
    const inboundCount = data.origin_type === 'MANUFACTURE' ? 1 : ((inbound.terima_list || []).length + (inbound.qc_list || []).length);
    document.getElementById('bmTabCountInbound').textContent = inboundCount;

    // 4. Render TAB 3: Outbound Pemakaian
    renderTabOutbound(outbound.pemakaian_list || [], satuan, canViewNilai);
    document.getElementById('bmTabCountOutbound').textContent = (outbound.pemakaian_list || []).length;

    // 5. Render TAB 4: Ledger Timeline
    renderTabLedger(ledger, satuan);
    document.getElementById('bmTabCountLedger').textContent = ledger.length;

    // Selesai memuat, tampilkan konten
    document.getElementById('bmLoadingState').style.display = 'none';
    document.getElementById('bmContentWrapper').style.display = 'block';
}

/**
 * Render Tab 1: Saldo per Gudang & Grade
 */
function renderTabSaldo(items, satuan, canViewHarga, canViewNilai) {
    const tbody = document.getElementById('bmSaldoTbody');
    const colCount = 8 + (canViewHarga ? 1 : 0) + (canViewNilai ? 1 : 0);
    if (!items || items.length === 0) {
        tbody.innerHTML = `<tr><td colspan="${colCount}" style="text-align: center; padding: 2rem; color: #94a3b8;">Tidak ada data saldo aktif untuk batch ini.</td></tr>`;
        return;
    }

    let html = '';
    items.forEach((it, idx) => {
        const itGradeUpper = (it.grade_cd || '').trim().toUpperCase();
        const isItNonGrade = ['NON-GRADE', 'NON_GRADE', 'NON GRADE', ''].includes(itGradeUpper);
        const gradeBadge = itGradeUpper === 'RETUR'
            ? '<span class="batch-status-chip is-warning"><span class="dot"></span><span>Retur</span></span>'
            : (itGradeUpper === 'KW2' || itGradeUpper === 'KW 2'
                ? '<span class="batch-status-chip is-warning"><span class="dot"></span><span>KW 2</span></span>'
                : (isItNonGrade
                    ? '<span class="batch-status-chip is-muted"><span class="dot"></span><span>Non-Grade</span></span>'
                    : (itGradeUpper === 'B'
                        ? '<span class="batch-status-chip is-warning"><span class="dot"></span><span>Grade B</span></span>'
                        : (itGradeUpper === 'REJECT' || itGradeUpper === 'R'
                            ? '<span class="batch-status-chip is-danger"><span class="dot"></span><span>Afkir</span></span>'
                            : '<span class="batch-status-chip is-info"><span class="dot"></span><span>Grade A</span></span>'))));

        const sisaColor = it.is_habis ? '#94a3b8' : '#0f172a';
        const expColor = it.is_expired ? '#dc2626; font-weight: 700;' : '#64748b;';

        html += `
            <tr style="background: ${it.is_habis ? '#fafafa' : '#ffffff'};">
                <td class="col-center" style="color: #64748b;">${idx + 1}</td>
                <td><strong style="color: #0f172a;">${it.gudang_nm}</strong></td>
                <td class="col-center">${gradeBadge}</td>
                <td class="col-center tabular-nums" style="color: ${expColor}">
                    ${it.expired_tgl || '-'}
                    ${it.is_expired ? '<br><small style="color: #dc2626;">(Kadaluarsa)</small>' : ''}
                </td>
                <td class="col-right tabular-nums" style="font-weight: 600;">
                    ${it.qty_awal.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 })} ${satuan}
                </td>
                <td class="col-right tabular-nums" style="color: #dc2626;">
                    ${it.qty_keluar.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 })} ${satuan}
                </td>
                <td class="col-right tabular-nums" style="font-weight: 800; color: ${sisaColor};">
                    ${it.sisa_qty.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 })} ${satuan}
                </td>
                ${canViewHarga ? `<td class="col-right tabular-nums" style="color: #475569;">Rp ${(it.harga_satuan ?? 0).toLocaleString('id-ID')}</td>` : ''}
                ${canViewNilai ? `<td class="col-right tabular-nums" style="font-weight: 700; color: #0f172a;">Rp ${(it.sisa_nilai ?? 0).toLocaleString('id-ID')}</td>` : ''}
                <td class="col-center">
                    ${it.is_habis
                        ? '<span class="batch-status-chip is-danger"><span class="dot"></span><span>Habis</span></span>'
                        : '<span class="batch-status-chip is-success"><span class="dot"></span><span>Tersedia</span></span>'}
                </td>
            </tr>
        `;
    });

    tbody.innerHTML = html;
}

/**
 * Render Tab 2: Asal-Usul Penerimaan & QC Inbound
 */
function renderTabInbound(originType, inbound, satuan, canViewHarga) {
    const boxProd = document.getElementById('bmInboundProduksiBox');
    const boxTerima = document.getElementById('bmInboundTerimaBox');

    if (originType === 'MANUFACTURE' && inbound.produksi) {
        boxProd.style.display = 'block';
        boxTerima.style.display = 'none';

        const prod = inbound.produksi;
        document.getElementById('bmProdNoBadge').textContent = '#' + prod.produksi_no;
        document.getElementById('bmProdTgl').textContent = prod.produksi_tgl;
        document.getElementById('bmProdLini').textContent = prod.lini_produksi;
        document.getElementById('bmProdVarietas').textContent = prod.varietas_singkong || '-';
        document.getElementById('bmProdRendemen').textContent = prod.rendemen_persen ? prod.rendemen_persen + '%' : '-';
        const hppEl = document.getElementById('bmProdHpp');
        if (hppEl && canViewHarga) {
            hppEl.textContent = prod.hpp_satuan ? 'Rp ' + prod.hpp_satuan.toLocaleString('id-ID') : '-';
        }
        document.getElementById('bmProdQtyHasil').textContent = prod.qty_hasil ? prod.qty_hasil.toLocaleString('id-ID') + ' ' + prod.satuan_cd : '-';

        // Render bahan baku yang dipakai
        const tbodyBahan = document.getElementById('bmProdBahanTbody');
        if (prod.raw_materials_used && prod.raw_materials_used.length > 0) {
            let htmlBahan = '';
            prod.raw_materials_used.forEach(bm => {
                htmlBahan += `
                    <tr>
                        <td><strong>${bm.barang_nm}</strong></td>
                        <td><span class="batch-code-chip">${bm.batch_no}</span></td>
                        <td class="col-center">${bm.grade_cd}</td>
                        <td class="col-right tabular-nums" style="font-weight: 700;">${bm.qty.toLocaleString('id-ID')} Kg</td>
                    </tr>
                `;
            });
            tbodyBahan.innerHTML = htmlBahan;
        } else {
            tbodyBahan.innerHTML = `<tr><td colspan="4" style="text-align: center; padding: 1rem; color: #94a3b8;">Rincian bahan baku tidak dicatat atau diinput via ringkasan HPP.</td></tr>`;
        }
    } else {
        boxProd.style.display = 'none';
        boxTerima.style.display = 'block';

        // Penerimaan GRN
        const terimaList = inbound.terima_list || [];
        const tbodyTerima = document.getElementById('bmTerimaTbody');
        if (terimaList.length === 0) {
            tbodyTerima.innerHTML = `<tr><td colspan="${canViewHarga ? 9 : 8}" style="text-align: center; padding: 1.5rem; color: #94a3b8;">Tidak ada data dokumen penerimaan (GRN) terdaftar untuk batch ini.</td></tr>`;
        } else {
            let htmlTerima = '';
            terimaList.forEach(t => {
                htmlTerima += `
                    <tr>
                        <td><span class="batch-code-chip">${t.terima_no}</span></td>
                        <td class="tabular-nums">${t.terima_tgl}</td>
                        <td><strong style="color: #0f172a;">${t.supplier_nm}</strong></td>
                        <td>${t.suratjalan_no}</td>
                        <td>${t.po_no ? '#' + t.po_no : '<span style="color: #94a3b8;">-</span>'}</td>
                        <td>${t.gudang_nm}</td>
                        <td class="col-center">${['NON-GRADE', 'NON_GRADE', 'NON GRADE'].includes((t.grade_cd || '').toUpperCase()) ? 'Non-Grade' : (t.grade_cd || '-')}</td>
                        <td class="col-right tabular-nums" style="font-weight: 700; color: #15803d;">
                            +${t.terima_qty.toLocaleString('id-ID')} ${satuan}
                        </td>
                        ${canViewHarga ? `<td class="col-right tabular-nums">Rp ${(t.harga_nominal ?? 0).toLocaleString('id-ID')}</td>` : ''}
                    </tr>
                `;
            });
            tbodyTerima.innerHTML = htmlTerima;
        }

        // Tiket QC
        const qcList = inbound.qc_list || [];
        const qcContainer = document.getElementById('bmQcCardsContainer');
        document.getElementById('bmQcCountBadge').innerHTML = `<span class="dot"></span><span>${qcList.length} Tiket QC</span>`;

        if (qcList.length === 0) {
            qcContainer.innerHTML = `<div style="text-align: center; padding: 1.5rem; color: #94a3b8; border: 1px dashed #cbd5e1; border-radius: 8px;">Tidak ada tiket inspeksi QC kedatangan terkait batch ini.</div>`;
        } else {
            let htmlQc = '';
            qcList.forEach(qc => {
                const details = (qc.details && qc.details.length > 0) ? qc.details : [{}];
                const isMultiDetail = details.length > 1;

                let detailsHtml = '';
                details.forEach((dtl, idx) => {
                    const rawGrade = (dtl.grade_cd || '').trim();
                    const gradeLabel = ['NON-GRADE', 'NON_GRADE', 'NON GRADE'].includes(rawGrade.toUpperCase())
                        ? 'Non-Grade'
                        : (rawGrade || 'Non-Grade');
                    const gradeBadgeLabel = gradeLabel === 'Non-Grade'
                        ? 'Non-Grade'
                        : (gradeLabel.toUpperCase().startsWith('GRADE') ? gradeLabel : 'Grade ' + gradeLabel);

                    const rawGradeUpper = rawGrade.toUpperCase();
                    const qcGradeClass = ['NON-GRADE', 'NON_GRADE', 'NON GRADE', ''].includes(rawGradeUpper)
                        ? 'is-muted'
                        : (rawGradeUpper === 'B'
                            ? 'is-warning'
                            : (['REJECT', 'R'].includes(rawGradeUpper) ? 'is-danger' : 'is-info'));

                    detailsHtml += `
                        <div class="batch-qc-dtl-block${isMultiDetail ? ' is-multi' : ''}">
                            ${isMultiDetail ? `
                                <div class="batch-qc-dtl-header">
                                    <div class="batch-qc-dtl-title-group">
                                        <span class="batch-qc-grade-badge ${qcGradeClass}"><span class="dot"></span><span>${gradeBadgeLabel}</span></span>
                                        <span class="batch-qc-dtl-barang">${dtl.barang_nm || '-'}</span>
                                    </div>
                                    <span class="batch-qc-dtl-fisik">Kondisi Fisik: <strong>${dtl.kondisi_fisik || 'Normal'}</strong></span>
                                </div>
                            ` : ''}
                            <div class="batch-qc-metrics-grid">
                                <div class="batch-qc-metric-cell">
                                    <div class="batch-qc-metric-title">Gross Timbang</div>
                                    <div class="batch-qc-metric-val tabular-nums">${(dtl.qty_gross || 0).toLocaleString('id-ID')} kg</div>
                                </div>
                                <div class="batch-qc-metric-cell">
                                    <div class="batch-qc-metric-title">Kadar Air</div>
                                    <div class="batch-qc-metric-val tabular-nums">${dtl.kadar_air_persen || 0}%</div>
                                </div>
                                <div class="batch-qc-metric-cell">
                                    <div class="batch-qc-metric-title">Refraksi</div>
                                    <div class="batch-qc-metric-val tabular-nums" style="color: #b45309;">-${(dtl.qty_refraksi || 0).toLocaleString('id-ID')} kg <small>(${dtl.refraksi_persen || 0}%)</small></div>
                                </div>
                                <div class="batch-qc-metric-cell">
                                    <div class="batch-qc-metric-title">Sampel Afkir</div>
                                    <div class="batch-qc-metric-val tabular-nums" style="color: #dc2626;">${(dtl.qty_reject || 0).toLocaleString('id-ID')} kg</div>
                                </div>
                                <div class="batch-qc-metric-cell">
                                    <div class="batch-qc-metric-title">Netto Lolos</div>
                                    <div class="batch-qc-metric-val tabular-nums" style="color: #15803d;">${(dtl.qty_netto_lolos || 0).toLocaleString('id-ID')} kg</div>
                                </div>
                                <div class="batch-qc-metric-cell">
                                    <div class="batch-qc-metric-title">Grade / Posisi</div>
                                    <div class="batch-qc-metric-val" style="font-size: 0.85rem;">
                                        ${gradeLabel} &bull; ${qc.posisi_bak || 'Bak Umum'}
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                });

                htmlQc += `
                    <div class="batch-qc-card">
                        <div class="batch-qc-card-header">
                            <div>
                                <span style="font-weight: 800; color: #0f172a;">Tiket QC #${qc.qc_no}</span>
                                <span style="font-size: 0.75rem; color: #64748b; margin-left: 0.5rem;">
                                    Tgl Periksa: <strong>${qc.tgl_periksa}</strong> &bull; Petugas: <strong>${qc.petugas_qc_nama || '-'}</strong>
                                </span>
                            </div>
                            <span class="batch-status-chip ${['PASSED', 'RELEASED', 'LOLOS', 'APPROVED'].includes(String(qc.status_qc || '').toUpperCase()) ? 'is-success' : (['REJECT', 'REJECTED', 'FAILED', 'DITOLAK'].includes(String(qc.status_qc || '').toUpperCase()) ? 'is-danger' : (['HOLD', 'QUARANTINE', 'PENDING'].includes(String(qc.status_qc || '').toUpperCase()) ? 'is-warning' : 'is-muted'))}">
                                <span class="dot"></span><span>${qc.status_qc}</span>
                            </span>
                        </div>

                        ${detailsHtml}

                        <div class="batch-qc-card-foot">
                            <span>Armada Truk: <strong>${qc.plat_nomor_truk || '-'}</strong> (Sopir: ${qc.sopir_nama || '-'})</span>
                            <span>${isMultiDetail
                                ? 'Total Rincian Uji: <strong>' + details.length + ' Grade/Item</strong>'
                                : 'Kondisi Fisik: <strong>' + (details[0].kondisi_fisik || 'Normal') + '</strong>'
                            }</span>
                        </div>
                    </div>
                `;
            });
            qcContainer.innerHTML = htmlQc;
        }
    }
}

/**
 * Render Tab 3: Outbound Pemakaian
 */
function renderTabOutbound(items, satuan, canViewNilai) {
    const tbody = document.getElementById('bmPakaiTbody');
    if (!items || items.length === 0) {
        tbody.innerHTML = `<tr><td colspan="${canViewNilai ? 8 : 7}" style="text-align: center; padding: 2rem; color: #94a3b8;">Batch ini belum pernah dikeluarkan atau dipakai dalam proses produksi.</td></tr>`;
        return;
    }

    let html = '';
    items.forEach(p => {
        html += `
            <tr>
                <td><span class="batch-code-chip">${p.pakai_no}</span></td>
                <td class="tabular-nums">${p.pakai_tgl}</td>
                <td>${p.gudang_nm}</td>
                <td><strong style="color: #0f172a;">${p.tujuan_pemakaian}</strong></td>
                <td class="col-center">${['NON-GRADE', 'NON_GRADE', 'NON GRADE'].includes((p.grade_cd || '').toUpperCase()) ? 'Non-Grade' : (p.grade_cd || '-')}</td>
                <td class="col-right tabular-nums" style="font-weight: 700; color: #dc2626;">
                    -${p.qty_keluar.toLocaleString('id-ID')} ${satuan}
                </td>
                ${canViewNilai ? `<td class="col-right tabular-nums">Rp ${(p.total_harga ?? 0).toLocaleString('id-ID')}</td>` : ''}
                <td>
                    ${p.produksi_no ? '<span class="batch-status-chip is-success" style="margin-bottom: 2px;"><span class="dot"></span><span>SPK: ' + p.produksi_no + '</span></span><br>' : ''}
                    <small style="color: #64748b;">${p.keterangan_txt || '-'}</small>
                </td>
            </tr>
        `;
    });

    tbody.innerHTML = html;
}

/**
 * Render Tab 4: Ledger Chronological Timeline
 */
function renderTabLedger(items, satuan) {
    const container = document.getElementById('bmLedgerTimeline');
    if (!items || items.length === 0) {
        container.innerHTML = `<div style="text-align: center; padding: 2rem; color: #94a3b8;">Belum ada jejak mutasi kartu stok untuk batch ini.</div>`;
        return;
    }

    let html = '';
    items.forEach(it => {
        const isEntryIn = it.tipe_transaksi_cd === 'IN';
        const bulletClass = isEntryIn ? 'in' : 'out';
        const qtyPrefix = isEntryIn ? '+' : '-';
        const qtyColor = isEntryIn ? '#15803d' : '#dc2626';

        html += `
            <div class="batch-timeline-item">
                <div class="batch-timeline-bullet ${bulletClass}"></div>
                <div class="batch-timeline-content">
                    <div class="batch-timeline-header">
                        <div>
                            <span class="batch-code-chip">
                                ${it.dokumen_no}
                            </span>
                            <span style="font-size: 0.75rem; color: #64748b; margin-left: 0.4rem;">
                                &bull; ${it.transaksi_tgl} &bull; <strong>${it.gudang_nm}</strong>
                            </span>
                        </div>
                        <div>
                            <span class="tabular-nums" style="font-weight: 800; color: ${qtyColor}; font-size: 0.9rem;">
                                ${qtyPrefix}${it.qty.toLocaleString('id-ID')} ${satuan}
                            </span>
                        </div>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.75rem; color: #475569; margin-top: 0.25rem; flex-wrap: wrap; gap: 0.4rem;">
                        <span>Grade: <strong>${it.grade_cd}</strong> &bull; Keterangan: ${it.keterangan_txt || '-'}</span>
                        <span class="tabular-nums">Saldo Akhir Berjalan: <strong style="color: #0f172a;">${it.saldoakhir_qty.toLocaleString('id-ID')} ${satuan}</strong></span>
                    </div>
                </div>
            </div>
        `;
    });

    container.innerHTML = html;
}

// ESC Key listener
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        closeBatchDetailModal();
    }
});

/**
 * Smart Action Dropdown (Rule #2 ERP Mirasa)
 */
(function() {
    let activeDropdownMenu = null;

    window.toggleSmartActionDropdown = function (triggerEl, event, menuId) {
        if (event) event.stopPropagation();

        const menuEl = document.getElementById(menuId);
        if (!menuEl) return;

        if (activeDropdownMenu && activeDropdownMenu !== menuEl) {
            activeDropdownMenu.style.display = 'none';
        }

        if (menuEl.style.display === 'block') {
            menuEl.style.display = 'none';
            activeDropdownMenu = null;
            return;
        }

        const rect = triggerEl.getBoundingClientRect();
        const menuWidth = 190;
        const menuHeight = 110;

        let left = rect.right - menuWidth;
        if (left < 10) left = 10;

        let top = rect.bottom + 4;
        if (top + menuHeight > window.innerHeight) {
            top = rect.top - menuHeight - 4;
        }

        menuEl.style.position = 'fixed';
        menuEl.style.top = `${top}px`;
        menuEl.style.left = `${left}px`;
        menuEl.style.display = 'block';

        activeDropdownMenu = menuEl;
    };

    document.addEventListener('click', function () {
        if (activeDropdownMenu) {
            activeDropdownMenu.style.display = 'none';
            activeDropdownMenu = null;
        }
    });

    window.addEventListener('scroll', function () {
        if (activeDropdownMenu) {
            activeDropdownMenu.style.display = 'none';
            activeDropdownMenu = null;
        }
    }, true);
})();

