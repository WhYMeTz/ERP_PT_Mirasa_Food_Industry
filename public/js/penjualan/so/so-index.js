/**
 * ══════════════════════════════════════════════════════════════════════════
 * PO PENJUALAN (SALES ORDER) - INDEX SCRIPT
 * ERP PT Mirasa Food Industry
 * ══════════════════════════════════════════════════════════════════════════
 */

let activeDropdownMenu = null;

// Auto-open PDF jika ada session auto_open_pdf dari controller setelah konfirmasi kirim
document.addEventListener('DOMContentLoaded', function() {
    if (window.appConfig && window.appConfig.autoOpenPdf) {
        window.open(window.appConfig.autoOpenPdf, '_blank');
    }
});

/**
 * Toggle Smart Action Dropdown dengan position: fixed
 * Memastikan menu tidak terpotong oleh overflow scroll tabel (Aturan Wajib AGENTS.md)
 */
function toggleSmartActionDropdown(triggerBtn, event, menuId) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }

    const menu = document.getElementById(menuId);
    if (!menu) return;

    // Jika menu yang sama sedang terbuka, tutup
    if (activeDropdownMenu === menu) {
        closeSmartActionDropdown();
        return;
    }

    // Tutup menu lain yang sedang aktif
    closeSmartActionDropdown();

    // Hitung posisi fixed relatif terhadap viewport
    const rect = triggerBtn.getBoundingClientRect();
    const menuWidth = 220;
    let left = rect.right - menuWidth;
    let top = rect.bottom + 4;

    // Cegah keluar layar kiri
    if (left < 10) left = 10;

    // Cegah keluar layar bawah
    const windowHeight = window.innerHeight;
    if (top + 200 > windowHeight) {
        top = rect.top - 180;
    }

    menu.style.position = 'fixed';
    menu.style.top = top + 'px';
    menu.style.left = left + 'px';
    menu.style.display = 'block';

    activeDropdownMenu = menu;
}

function closeSmartActionDropdown() {
    if (activeDropdownMenu) {
        activeDropdownMenu.style.display = 'none';
        activeDropdownMenu = null;
    }
}

// Tutup dropdown saat klik di luar
document.addEventListener('click', function(e) {
    if (activeDropdownMenu && !activeDropdownMenu.contains(e.target)) {
        closeSmartActionDropdown();
    }
});

// Tutup saat window scroll/resize
window.addEventListener('scroll', closeSmartActionDropdown, true);
window.addEventListener('resize', closeSmartActionDropdown);

/**
 * Expand/Collapse Sub-Row Rincian Item Barang
 */
function toggleSoRow(rowId, btn) {
    const row = document.getElementById(rowId);
    if (!row) return;

    const icon = btn.querySelector('.chevron-icon');
    if (row.style.display === 'none' || row.style.display === '') {
        row.style.display = 'table-row';
        if (icon) icon.style.transform = 'rotate(90deg)';
    } else {
        row.style.display = 'none';
        if (icon) icon.style.transform = 'rotate(0deg)';
    }
}

/**
 * Modal Dialog Handlers
 */
function openConfirmDeliveryModal(soId, soNo, customerNm, supirNm, nopol) {
    closeSmartActionDropdown();
    const modal = document.getElementById('modalConfirmDelivery');
    if (!modal) return;

    const form = document.getElementById('formConfirmDelivery');
    if (form) {
        form.action = `/penjualan/so/${soId}/confirm-delivery`;
    }

    const lblSoNo = document.getElementById('modalDeliverySoNo');
    const lblCust = document.getElementById('modalDeliveryCustomer');
    const tglInput = document.getElementById('deliveryTglInput');

    if (lblSoNo) lblSoNo.textContent = soNo;
    if (lblCust) lblCust.textContent = customerNm;
    if (tglInput) tglInput.value = new Date().toISOString().split('T')[0];

    if (supirNm !== undefined) {
        const supirInput = document.getElementById('deliverySupirInput');
        if (supirInput) supirInput.value = supirNm || '';
    }
    if (nopol !== undefined) {
        const nopolInput = document.getElementById('deliveryNopolInput');
        if (nopolInput) nopolInput.value = nopol || '';
    }

    modal.style.display = 'flex';
}

function closeConfirmDeliveryModal() {
    const modal = document.getElementById('modalConfirmDelivery');
    if (modal) modal.style.display = 'none';
}

function openCancelSoModal(soId, soNo) {
    closeSmartActionDropdown();
    const modal = document.getElementById('modalCancelSo');
    if (!modal) return;

    const form = document.getElementById('formCancelSo');
    if (form) {
        form.action = `/penjualan/so/${soId}/cancel`;
    }

    document.getElementById('modalCancelSoNo').textContent = soNo;
    modal.style.display = 'flex';
}

function closeCancelSoModal() {
    const modal = document.getElementById('modalCancelSo');
    if (modal) modal.style.display = 'none';
}

/**
 * ==============================================================
 * MODAL PREVIEW CEPAT PO PENJUALAN (macOS Inspector — Selaras PO Pembelian)
 * ==============================================================
 */
function openSoDetailModal(soId) {
    closeSmartActionDropdown();
    const modal = document.getElementById('modalDetailSo');
    const spinner = document.getElementById('soDetailLoadingSpinner');
    const content = document.getElementById('soDetailContentBody');
    if (!modal) return;

    const dialog = modal.querySelector('.mac-po-dialog');
    if (dialog) dialog.classList.remove('is-maximized');

    if (spinner) spinner.style.display = 'block';
    if (content) content.style.display = 'none';
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';

    const fmtRp = (val) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(Number(val) || 0));
    const fmtQty = (val) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(Number(val) || 0);
    const esc = (s) => {
        const d = document.createElement('div');
        d.textContent = s ?? '';
        return d.innerHTML;
    };

    fetch(`/penjualan/so/${soId}/ajax-detail`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    })
        .then(res => res.json())
        .then(res => {
            if (!res.success || !res.data) {
                throw new Error(res.message || 'Data PO Penjualan tidak ditemukan.');
            }
            const d = res.data;

            // Header Titlebar
            document.getElementById('soDetailNo').textContent = d.so_no || '-';
            const statusChip = document.getElementById('soDetailStatusBadge');
            if (statusChip) {
                statusChip.textContent = d.status_label || '-';
                if (d.status_cd === 'COMPLETED') {
                    statusChip.style.cssText = 'background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;';
                } else if (d.status_cd === 'REJECTED' || d.status_cd === 'CANCELLED') {
                    statusChip.style.cssText = 'background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;';
                } else if (d.status_cd === 'REVISION') {
                    statusChip.style.cssText = 'background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa;';
                } else {
                    statusChip.style.cssText = 'background: #f1f5f9; color: #334155; border: 1px solid #e2e8f0;';
                }
            }

            const fullUrl = d.urls?.show || `/penjualan/so/${soId}`;
            const btnFullHeader = document.getElementById('btnSoDetailFullHeader');
            const btnFullView = document.getElementById('btnSoDetailFullView');
            if (btnFullHeader) btnFullHeader.href = fullUrl;
            if (btnFullView) btnFullView.href = fullUrl;

            const pdfBtn = document.getElementById('btnSoDetailPrimaryPdf');
            const pdfLbl = document.getElementById('btnSoDetailPrimaryPdfLabel');
            if (pdfBtn) {
                if (d.urls?.primary_pdf) {
                    pdfBtn.href = d.urls.primary_pdf;
                    if (pdfLbl) pdfLbl.textContent = d.urls.primary_pdf_label || 'Cetak PDF';
                    pdfBtn.style.display = 'inline-flex';
                } else {
                    pdfBtn.style.display = 'none';
                }
            }

            // Reject / Revision Banner
            const rejectBanner = document.getElementById('soDetailRejectBanner');
            if (rejectBanner) {
                if (['REVISION', 'REJECTED'].includes(d.status_cd)) {
                    document.getElementById('soDetailRejectDate').textContent = d.approved_at_fmt || '-';
                    document.getElementById('soDetailRejectAuthor').textContent = d.approved_by || 'Atasan';
                    document.getElementById('soDetailRejectReason').textContent = d.approval_notes || 'Tanpa catatan tambahan.';
                    rejectBanner.style.display = 'block';
                } else {
                    rejectBanner.style.display = 'none';
                }
            }

            // Box 1: Mitra Customer
            document.getElementById('soDetailCustNm').textContent = d.customer?.nama || '-';
            document.getElementById('soDetailCustCd').textContent = `Kode: ${d.customer?.kode || '-'}`;
            document.getElementById('soDetailCustKlas').textContent = d.customer?.klasifikasi || 'Customer';
            document.getElementById('soDetailCustAlamat').textContent = d.customer?.alamat_full || '-';

            // Box 2: Pengiriman & Armada
            document.getElementById('soDetailPoExt').textContent = d.customer_po_no || '-';
            const armadaText = d.nopol_kendaraan && d.nopol_kendaraan !== '-'
                ? `${d.supir_nm} (${d.nopol_kendaraan})`
                : (d.supir_nm || 'Belum ditentukan');
            document.getElementById('soDetailArmada').textContent = armadaText;
            document.getElementById('soDetailEkspedisi').textContent = d.ekspedisi_nm || '-';

            // Box 3: Jadwal & Ketentuan
            document.getElementById('soDetailTgl').textContent = d.so_tgl_fmt || '-';
            document.getElementById('soDetailEta').textContent = d.tgl_kirim_estimasi_fmt || '-';
            document.getElementById('soDetailTop').textContent = d.top_txt || '-';
            document.getElementById('soDetailCreatedBy').textContent = d.created_by || '-';

            // Box 4: Otorisasi & Pajak
            document.getElementById('soDetailApproverNm').textContent = d.approved_by || '-';
            document.getElementById('soDetailApprovedAt').textContent = d.approved_at_fmt || 'Belum';
            document.getElementById('soDetailTaxScheme').textContent = d.tax_scheme_label || 'Non-PPN (0%)';

            // Progress Bar
            const pct = d.progress?.kirim_pct ?? 0;
            document.getElementById('soDetailPctText').textContent = `${pct}% Terpenuhi`;
            document.getElementById('soDetailProgressBar').style.width = `${pct}%`;
            document.getElementById('soDetailQtyPesan').textContent = fmtQty(d.progress?.total_pesan || 0);
            document.getElementById('soDetailQtyKirim').textContent = fmtQty(d.progress?.total_kirim || 0);
            document.getElementById('soDetailQtySisa').textContent = fmtQty(d.progress?.total_sisa || 0);

            // Items Table
            const items = d.items || [];
            document.getElementById('soDetailTableBadgeCount').textContent = `${items.length} Item Terdaftar`;
            document.getElementById('soDetailItemCountInfo').textContent = `Menampilkan ${items.length} produk pesanan`;

            const tbody = document.getElementById('soDetailItemsTbody');
            if (tbody) {
                if (items.length === 0) {
                    tbody.innerHTML = `<tr><td colspan="6" style="text-align:center; padding: 1.5rem; color: #94a3b8;">Tidak ada item terdaftar.</td></tr>`;
                } else {
                    const hasPpn = Boolean(d.has_ppn);
                    const taxBadgeHtml = hasPpn
                        ? `<span class="mac-badge-pill" style="background: #eff6ff; color: #0284c7; border-color: #bfdbfe; font-weight: 700; font-size: 0.7rem; white-space: nowrap;">${esc(d.tax_badge_label || 'PPN 11%')}</span>`
                        : `<span class="mac-badge-pill" style="background: #f1f5f9; color: #64748b; border-color: #e2e8f0; font-size: 0.7rem; white-space: nowrap;">Bebas (0%)</span>`;

                    tbody.innerHTML = items.map((it, idx) => {
                        const pQty = Number(it.pesan_qty) || 0;
                        const kQty = Number(it.kirim_qty) || 0;
                        const sQty = Number(it.sisa_qty) || 0;
                        const isFull = (sQty <= 0 && pQty > 0);
                        const kirimStatusColor = isFull ? '#16a34a' : (kQty > 0 ? '#ea580c' : '#64748b');
                        const sisaText = sQty > 0 ? ` <span style="color: #ea580c;">(sisa ${fmtQty(sQty)})</span>` : '';

                        const discParts = [];
                        if (Number(it.diskon_persen) > 0) {
                            discParts.push(`Disc ${fmtQty(it.diskon_persen)}%`);
                        } else if (Number(it.diskon_nominal) > 0) {
                            discParts.push(`Disc -${fmtRp(it.diskon_nominal)}`);
                        }
                        const discSubHtml = discParts.length > 0
                            ? `<div style="font-size: 0.675rem; color: #dc2626; margin-top: 2px; white-space: nowrap;">${discParts.join(' • ')}</div>`
                            : '';

                        return `
                        <tr>
                            <td style="text-align: center; color: #64748b; font-weight: 600;">${idx + 1}</td>
                            <td>
                                <strong style="color: #0f172a; display: block; font-size: 0.8125rem; line-height: 1.25;">${esc(it.barang_nm)}</strong>
                                <span style="font-family: monospace; font-size: 0.725rem; color: #64748b; margin-top: 2px; display: inline-block;">${esc(it.barang_cd)}${it.satuan && it.satuan !== '-' ? ' • ' + esc(it.satuan) : ''}</span>
                            </td>
                            <td style="text-align: right; white-space: nowrap;">
                                <div style="font-weight: 700; color: #0f172a; font-size: 0.8125rem;">${fmtQty(pQty)} <span style="font-weight: 500; font-size: 0.75rem; color: #64748b;">${esc(it.satuan)}</span></div>
                                <div style="font-size: 0.725rem; color: ${kirimStatusColor}; font-weight: 600; margin-top: 2px;">
                                    ${fmtQty(kQty)} dikeluarkan${sisaText}
                                </div>
                            </td>
                            <td style="text-align: right; white-space: nowrap;">
                                <div style="font-weight: 700; color: #0f172a; font-size: 0.8125rem; font-family: monospace;">${fmtRp(it.harga_satuan)}</div>
                                ${discSubHtml}
                            </td>
                            <td style="text-align: center; white-space: nowrap;">
                                ${taxBadgeHtml}
                            </td>
                            <td style="text-align: right; font-weight: 800; color: #0f172a; font-family: monospace; font-size: 0.85rem; white-space: nowrap;">
                                ${fmtRp(it.subtotal_nilai)}
                            </td>
                        </tr>
                    `;
                    }).join('');
                }
            }

            // Catatan
            const catEl = document.getElementById('soDetailCatatan');
            if (catEl) {
                catEl.textContent = d.catatan_txt ? d.catatan_txt : 'Tidak ada catatan tambahan untuk dokumen PO ini.';
                catEl.style.fontStyle = d.catatan_txt ? 'normal' : 'italic';
            }

            // Financial Summary
            document.getElementById('soDetailSubtotal').textContent = fmtRp(d.financial?.subtotal_nilai || 0);
            document.getElementById('soDetailDiskon').textContent = '- ' + fmtRp(d.financial?.diskon_nilai || 0);
            document.getElementById('soDetailDpp').textContent = fmtRp(d.financial?.dpp_nilai || 0);
            document.getElementById('soDetailPpn').textContent = fmtRp(d.financial?.ppn_nominal || 0);
            document.getElementById('soDetailTotalTagihan').textContent = fmtRp(d.financial?.total_tagihan || 0);

            // Riwayat Pengeluaran Barang Fisik (Surat Jalan) & Faktur
            const sjs = d.surat_jalans || [];
            const fakturs = d.fakturs || [];
            const sjListEl = document.getElementById('soDetailSjList');
            const sjSummaryBadge = document.getElementById('soDetailSjSummaryBadge');

            if (sjSummaryBadge) {
                if (sjs.length > 0) {
                    sjSummaryBadge.textContent = `${sjs.length} Surat Jalan`;
                    sjSummaryBadge.style.background = '#f0fdf4';
                    sjSummaryBadge.style.color = '#15803d';
                    sjSummaryBadge.style.borderColor = '#bbf7d0';
                } else {
                    sjSummaryBadge.textContent = 'Belum Ada Pengeluaran';
                    sjSummaryBadge.style.background = '#f8fafc';
                    sjSummaryBadge.style.color = '#64748b';
                    sjSummaryBadge.style.borderColor = '#e2e8f0';
                }
            }

            if (sjListEl) {
                sjListEl.innerHTML = '';
                if (sjs.length > 0 || fakturs.length > 0) {
                    sjs.forEach(sj => {
                        const isDone = ['DIKELUARKAN', 'SELESAI', 'CONFIRMED', 'COMPLETED'].includes(String(sj.status_cd || '').toUpperCase());
                        const armadaInfo = sj.nopol_kendaraan
                            ? `${esc(sj.supir_nm)} (${esc(sj.nopol_kendaraan)})`
                            : esc(sj.supir_nm || '-');
                        const card = document.createElement('div');
                        card.style.cssText = 'background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.65rem 0.85rem; display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; font-size: 0.8rem; flex-wrap: wrap;';
                        card.innerHTML = `
                            <div>
                                <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                                    <a href="${esc(sj.pdf_url || sj.show_url)}" target="_blank" rel="noopener noreferrer" title="Buka PDF Surat Jalan di tab baru" style="color: #0284c7; font-family: monospace; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 0.3rem;">
                                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        <span>${esc(sj.pengeluaran_no || '-')}</span>
                                    </a>
                                    <span style="color: #64748b; font-size: 0.75rem;">&bull; Tgl: ${esc(sj.pengeluaran_tgl || '-')}</span>
                                </div>
                                <div style="color: #475569; font-size: 0.75rem; margin-top: 0.15rem;">
                                    Armada: <strong>${armadaInfo}</strong> &bull; Total: <strong>${fmtQty(sj.total_qty)} Karton</strong>
                                </div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <span class="badge ${isDone ? 'badge-info' : 'badge-secondary'}" style="font-size: 0.725rem; font-weight: 700;">
                                    ${esc(sj.status_cd || 'DIKELUARKAN')}
                                </span>
                            </div>
                        `;
                        sjListEl.appendChild(card);
                    });

                    fakturs.forEach(f => {
                        const isLunas = String(f.status_pembayaran || '').toUpperCase() === 'LUNAS';
                        const card = document.createElement('div');
                        card.style.cssText = 'background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.65rem 0.85rem; display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; font-size: 0.8rem; flex-wrap: wrap;';
                        card.innerHTML = `
                            <div>
                                <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                                    <a href="${esc(f.pdf_url || f.show_url)}" target="_blank" rel="noopener noreferrer" title="Buka PDF Faktur Penjualan di tab baru" style="color: #0284c7; font-family: monospace; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 0.3rem;">
                                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        <span>Faktur: ${esc(f.faktur_no || '-')}</span>
                                    </a>
                                    <span style="color: #64748b; font-size: 0.75rem;">&bull; Tgl: ${esc(f.faktur_tgl || '-')}</span>
                                </div>
                                <div style="color: #475569; font-size: 0.75rem; margin-top: 0.15rem;">
                                    Tagihan: <strong>${fmtRp(f.total_tagihan)}</strong>
                                </div>
                            </div>
                            <div>
                                <span class="badge ${isLunas ? 'badge-success' : 'badge-info'}" style="font-size: 0.725rem; font-weight: 700;">
                                    ${esc(String(f.status_pembayaran || 'BELUM_LUNAS').replace(/_/g, ' '))}
                                </span>
                            </div>
                        `;
                        sjListEl.appendChild(card);
                    });
                } else {
                    sjListEl.innerHTML = '<div style="background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 0.85rem; text-align: center; color: #94a3b8; font-size: 0.8rem;">Belum ada riwayat pengeluaran barang fisik (Surat Jalan) untuk PO Penjualan ini.</div>';
                }
            }

            // Riwayat Perubahan & Audit Trail PO Penjualan (persis format PO Pembelian)
            const revisiLogs = d.revisi_log || [];
            const auditListEl = document.getElementById('soDetailAuditList');
            const auditSummaryBadge = document.getElementById('soDetailAuditSummaryBadge');

            if (auditSummaryBadge) {
                if (revisiLogs.length > 0) {
                    auditSummaryBadge.textContent = `${revisiLogs.length} Catatan Revisi`;
                    auditSummaryBadge.style.background = '#f0fdf4';
                    auditSummaryBadge.style.color = '#15803d';
                    auditSummaryBadge.style.borderColor = '#bbf7d0';
                } else {
                    auditSummaryBadge.textContent = 'Versi Orisinal';
                    auditSummaryBadge.style.background = '#f8fafc';
                    auditSummaryBadge.style.color = '#64748b';
                    auditSummaryBadge.style.borderColor = '#e2e8f0';
                }
            }

            if (auditListEl) {
                auditListEl.innerHTML = '';
                if (revisiLogs.length > 0) {
                    revisiLogs.forEach(log => {
                        const diffs = Array.isArray(log.perubahan_json) ? log.perubahan_json : [];
                        let diffSummaryHtml = '';

                        if (diffs.length > 0) {
                            const diffLines = diffs.map(df => `
                                <div style="font-size: 0.75rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 4px 8px; display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
                                    <span style="color: #475569; font-weight: 600;">${esc(df.label || df.field || 'Perubahan')}:</span>
                                    <div style="font-family: monospace; font-size: 0.725rem;">
                                        <span style="color: #dc2626; text-decoration: line-through; background: #fef2f2; padding: 1px 4px; border-radius: 3px;">${esc(df.sebelum || '-')}</span>
                                        <span style="color: #64748b; margin: 0 4px;">&rarr;</span>
                                        <span style="color: #15803d; font-weight: 700; background: #f0fdf4; padding: 1px 4px; border-radius: 3px;">${esc(df.sesudah || '-')}</span>
                                    </div>
                                </div>
                            `).join('');
                            diffSummaryHtml = `<div style="display: flex; flex-direction: column; gap: 4px; margin-top: 4px;">${diffLines}</div>`;
                        } else {
                            diffSummaryHtml = `<div style="font-size: 0.725rem; color: #64748b; margin-top: 2px;">${esc(log.ringkasan_perubahan || 'Pembaruan data PO Penjualan')}</div>`;
                        }

                        const card = document.createElement('div');
                        card.style.cssText = 'background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.75rem 0.85rem; font-size: 0.8rem;';
                        card.innerHTML = `
                            <div>
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.35rem; flex-wrap: wrap; gap: 0.35rem;">
                                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                        <span class="mac-badge-pill text-mono" style="background: #f0fdf4; color: #166534; border-color: #bbf7d0; font-weight: 800; font-size: 0.7rem;">${esc(log.revisi_no || 'REV')}</span>
                                        <span style="color: #0f172a; font-weight: 700; font-size: 0.8rem;">${esc(log.user_nama || 'System')}</span>
                                        <span style="color: #64748b; font-size: 0.725rem;">(${esc(log.user_role || 'Staf')})</span>
                                        <span style="color: #94a3b8; font-size: 0.725rem;">&bull; ${esc(log.revisi_tgl_fmt || '-')}</span>
                                    </div>
                                    <span class="mac-badge-pill" style="background: #f8fafc; color: #475569; border-color: #e2e8f0; font-size: 0.675rem;">
                                        ${esc(String(log.kategori_perubahan || 'KOMPREHENSIF').replace(/_/g, ' '))}
                                    </span>
                                </div>
                                ${log.alasan_edit ? `<div style="font-size: 0.725rem; color: #64748b; font-style: italic; margin-bottom: 0.35rem;">Alasan: &ldquo;${esc(log.alasan_edit)}&rdquo;</div>` : ''}
                                ${diffSummaryHtml}
                            </div>
                        `;
                        auditListEl.appendChild(card);
                    });
                } else {
                    auditListEl.innerHTML = `
                        <div style="background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 1rem; text-align: center; color: #94a3b8;">
                            <strong style="color: #64748b; font-size: 0.8125rem; display: block;">Dokumen Masih Versi Orisinal</strong>
                            <span style="font-size: 0.75rem; color: #94a3b8;">PO ini belum pernah mengalami pengubahan data sejak pertama kali diterbitkan.</span>
                        </div>
                    `;
                }
            }

            if (spinner) spinner.style.display = 'none';
            if (content) content.style.display = 'block';
        })
        .catch(err => {
            console.error('Error loading SO detail modal:', err);
            closeSoDetailModal();
            window.location.href = `/penjualan/so/${soId}`;
        });
}

function closeSoDetailModal() {
    const modal = document.getElementById('modalDetailSo');
    if (modal) modal.style.display = 'none';
    document.body.style.overflow = '';
}

function toggleSoDetailMaximize() {
    const modal = document.getElementById('modalDetailSo');
    const dialog = modal?.querySelector('.mac-po-dialog');
    if (dialog) dialog.classList.toggle('is-maximized');
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        const modal = document.getElementById('modalDetailSo');
        if (modal && modal.style.display === 'flex') {
            closeSoDetailModal();
        }
    }
});

// =========================================================================
// SMART LIVE SEARCH, STATUS PILLS & AUTO-FILTER (STANDAR PO PEMBELIAN)
// =========================================================================
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('searchFilterForm');
    const searchInput = document.getElementById('soSmartSearchInput');
    const statusInput = document.getElementById('soStatusInput');
    const customerSelect = document.getElementById('soCustomerFilterSelect');
    const dateFromInput = document.getElementById('soDateFromInput');
    const dateToInput = document.getElementById('soDateToInput');
    const pillsBar = document.getElementById('soStatusPillsBar');
    const tableRegion = document.getElementById('soTableRegion');
    const totalBadge = document.getElementById('soTotalCountBadge');
    const exportExcelBtn = document.getElementById('btnSoExportExcel');

    if (!form || !tableRegion) return;

    let debounceTimer = null;
    let activeController = null;

    const runLiveFilter = () => {
        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();

        const params = new URLSearchParams();
        const st = (statusInput?.value || '').trim();
        const q = (searchInput?.value || '').trim();
        const custId = (customerSelect?.value || '').trim();
        const dFrom = (dateFromInput?.value || '').trim();
        const dTo = (dateToInput?.value || '').trim();

        if (st) params.set('status', st);
        if (q) params.set('search', q);
        if (custId) params.set('customer_id', custId);
        if (dFrom) params.set('date_from', dFrom);
        if (dTo) params.set('date_to', dTo);

        const baseUrl = form.getAttribute('action') || window.location.pathname;
        const targetUrl = params.toString() ? `${baseUrl}?${params.toString()}` : baseUrl;

        tableRegion.style.opacity = '0.55';
        tableRegion.style.transition = 'opacity 0.15s ease';

        fetch(targetUrl, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            signal: activeController.signal
        })
            .then(res => res.text())
            .then(html => {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const newRegion = doc.getElementById('soTableRegion');
                const newBadge = doc.getElementById('soTotalCountBadge');

                if (newRegion) {
                    tableRegion.innerHTML = newRegion.innerHTML;
                }
                if (newBadge && totalBadge) {
                    totalBadge.innerHTML = newBadge.innerHTML;
                }
                if (exportExcelBtn) {
                    const exportBase = exportExcelBtn.getAttribute('data-base-url') || exportExcelBtn.href.split('?')[0];
                    exportExcelBtn.href = params.toString() ? `${exportBase}?${params.toString()}` : exportBase;
                }
                window.history.replaceState({}, '', targetUrl);
            })
            .catch(err => {
                if (err.name !== 'AbortError') {
                    console.error('Smart filter error:', err);
                }
            })
            .finally(() => {
                tableRegion.style.opacity = '1';
            });
    };

    window.switchSoStatus = function (nextStatus) {
        if (!statusInput) return;
        const normalized = nextStatus || '';
        if (statusInput.value === normalized) return;

        statusInput.value = normalized;
        if (pillsBar) {
            pillsBar.querySelectorAll('.so-switcher-tab').forEach(btn => {
                btn.classList.toggle('active', (btn.getAttribute('data-status') || '') === normalized);
            });
        }

        clearTimeout(debounceTimer);
        runLiveFilter();
    };

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(runLiveFilter, 250);
        });
    }

    [customerSelect, dateFromInput, dateToInput].forEach(el => {
        if (!el) return;
        el.addEventListener('change', function () {
            clearTimeout(debounceTimer);
            runLiveFilter();
        });
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        clearTimeout(debounceTimer);
        runLiveFilter();
    });
});
