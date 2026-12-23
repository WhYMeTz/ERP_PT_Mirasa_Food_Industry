/**
 * =========================================================================
 * ERP PT MIRASA - PEMAKAIAN BAHAN INDEX JAVASCRIPT
 * =========================================================================
 */

function resolveGradeMeta(gradeCd) {
    const g = String(gradeCd || '').trim().toUpperCase();
    if (!g || ['NON-GRADE', 'NON_GRADE', 'NON GRADE', 'NON'].includes(g)) {
        return { code: 'NON-GRADE', label: 'Non-Grade', tone: 'none' };
    }
    if (g === 'RILIS' || g === 'KW1' || g === 'KW 1') return { code: 'RILIS', label: 'Rilis', tone: 'a' };
    if (g === 'KW2' || g === 'KW 2') return { code: 'KW2', label: 'KW 2', tone: 'b' };
    if (g === 'HOLD') return { code: 'HOLD', label: 'Hold QC', tone: 'b' };
    if (g === 'AFKIR' || g === 'REJECT' || g === 'R') return { code: g, label: 'Afkir', tone: 'reject' };
    if (g === 'RETUR') return { code: 'RETUR', label: 'Retur', tone: 'b' };
    if (g === 'A') return { code: 'A', label: 'Grade A', tone: 'a' };
    if (g === 'B') return { code: 'B', label: 'Grade B', tone: 'b' };
    return { code: g, label: g, tone: 'a' };
}

// Toggle expandable item row tanpa reload halaman
function togglePakaiRow(rowId, btn) {
    const row = document.getElementById(rowId);
    if (!row) return;

    const isHidden = row.style.display === 'none' || row.style.display === '';
    row.style.display = isHidden ? 'table-row' : 'none';

    const icon = btn.querySelector('.chevron-icon');
    if (icon) {
        icon.style.transform = isHidden ? 'rotate(90deg)' : 'rotate(0deg)';
    }

    btn.classList.toggle('is-expanded', isHidden);
}

// Global Smart Action Dropdown Controller
let activeSmartDropdown = null;

function toggleSmartActionDropdown(triggerBtn, event, menuId) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }

    const menu = document.getElementById(menuId);
    if (!menu) return;

    if (activeSmartDropdown === menu) {
        closeAllActionDropdowns();
        return;
    }

    closeAllActionDropdowns();

    const rect = triggerBtn.getBoundingClientRect();
    const menuWidth = 210;
    const menuHeight = 220;
    const windowWidth = window.innerWidth;
    const windowHeight = window.innerHeight;

    let left = rect.right - menuWidth;
    if (left < 10) left = rect.left;
    if (left + menuWidth > windowWidth - 10) left = windowWidth - menuWidth - 10;

    let top = rect.bottom + 4;
    if (top + menuHeight > windowHeight - 10 && rect.top > menuHeight) {
        top = rect.top - menuHeight - 4;
    }

    menu.style.left = `${left}px`;
    menu.style.top = `${top}px`;
    menu.style.display = 'block';

    triggerBtn.classList.add('active');
    activeSmartDropdown = menu;
}

function closeAllActionDropdowns() {
    if (activeSmartDropdown) {
        activeSmartDropdown.style.display = 'none';
        activeSmartDropdown = null;
    }
    document.querySelectorAll('.action-dropdown-menu').forEach(m => {
        m.style.display = 'none';
    });
    document.querySelectorAll('.btn-action-trigger.active').forEach(b => {
        b.classList.remove('active');
    });
}

document.addEventListener('click', (e) => {
    if (!e.target.closest('.action-dropdown-menu') && !e.target.closest('.btn-action-trigger')) {
        closeAllActionDropdowns();
    }
});

window.addEventListener('scroll', () => {
    closeAllActionDropdowns();
}, { passive: true });

window.addEventListener('resize', () => {
    closeAllActionDropdowns();
});

// =========================================================================
// MODAL POPUP DETAIL DOKUMEN PEMAKAIAN BAHAN (BPPB)
// =========================================================================

function showPakaiDetailError(message) {
    const spinner = document.getElementById('pakaiDetailLoadingSpinner');
    const content = document.getElementById('pakaiDetailContentBody');
    const errorBox = document.getElementById('pakaiDetailErrorState');
    const errorMsg = document.getElementById('pakaiDetailErrorMessage');

    if (spinner) spinner.style.display = 'none';
    if (content) content.style.display = 'none';
    if (errorBox) errorBox.style.display = 'block';
    if (errorMsg) errorMsg.textContent = message || 'Terjadi kesalahan saat mengambil rincian dokumen.';
}

function openPakaiDetailModal(pakaiId) {
    closeAllActionDropdowns();
    const modal = document.getElementById('modalDetailPemakaian');
    const spinner = document.getElementById('pakaiDetailLoadingSpinner');
    const content = document.getElementById('pakaiDetailContentBody');
    const errorBox = document.getElementById('pakaiDetailErrorState');

    if (!modal) return;

    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';

    if (spinner) spinner.style.display = 'block';
    if (content) content.style.display = 'none';
    if (errorBox) errorBox.style.display = 'none';

    const elNo = document.getElementById('pakaiDetailNo');
    if (elNo) elNo.textContent = '...';

    const fullUrl = `/gudang/pemakaian/${pakaiId}`;
    const btnFullHeader = document.getElementById('btnPakaiDetailFullHeader');
    const btnFullFooter = document.getElementById('btnPakaiDetailFullView');
    const btnPdf = document.getElementById('btnPakaiDetailPdf');

    if (btnFullHeader) btnFullHeader.href = fullUrl;
    if (btnFullFooter) btnFullFooter.href = fullUrl;
    if (btnPdf) btnPdf.href = `/gudang/pemakaian/${pakaiId}/export-pdf`;

    fetch(fullUrl, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(res => {
        if (!res.ok) throw new Error(`HTTP error ${res.status}`);
        return res.json();
    })
    .then(res => {
        if (res.status === 'success' && res.data) {
            renderPakaiDetail(res.data);
        } else {
            showPakaiDetailError(res.message || 'Gagal memuat rincian dokumen.');
        }
    })
    .catch(() => {
        showPakaiDetailError('Terjadi kesalahan koneksi saat memuat rincian dokumen.');
    });
}

function closePakaiDetailModal() {
    const modal = document.getElementById('modalDetailPemakaian');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
        const dialog = modal.querySelector('.mac-po-dialog');
        if (dialog) dialog.classList.remove('is-maximized');
    }
}

function togglePakaiDetailMaximize() {
    const modal = document.getElementById('modalDetailPemakaian');
    if (modal) {
        const dialog = modal.querySelector('.mac-po-dialog');
        if (dialog) dialog.classList.toggle('is-maximized');
    }
}

function switchPakaiPopupTab(tab) {
    const allowed = ['items', 'revisi', 'output'];
    const target = allowed.includes(tab) ? tab : 'items';
    const buttons = document.querySelectorAll('.pk-popup-tab-btn[data-popup-tab]');
    buttons.forEach((btn) => {
        const active = btn.getAttribute('data-popup-tab') === target;
        btn.classList.toggle('active', active);
        btn.setAttribute('aria-selected', active ? 'true' : 'false');
    });

    const paneItems = document.getElementById('pakaiPopupPaneItems');
    const paneRevisi = document.getElementById('pakaiPopupPaneRevisi');
    const paneOutput = document.getElementById('pakaiPopupPaneOutput');
    if (paneItems) paneItems.classList.toggle('active', target === 'items');
    if (paneRevisi) paneRevisi.classList.toggle('active', target === 'revisi');
    if (paneOutput) paneOutput.classList.toggle('active', target === 'output');
}

function renderPakaiRevisiLogs(logs) {
    const list = Array.isArray(logs) ? logs : [];
    const countEl = document.getElementById('pakaiPopupTabCountRevisi');
    if (countEl) countEl.textContent = String(list.length);

    const emptyBox = document.getElementById('pakaiPopupRevisiEmpty');
    const tableWrap = document.getElementById('pakaiPopupRevisiTableWrap');
    const tbody = document.getElementById('pakaiPopupRevisiTbody');
    if (!tbody) return;

    tbody.innerHTML = '';
    if (list.length === 0) {
        if (emptyBox) emptyBox.style.display = 'block';
        if (tableWrap) tableWrap.style.display = 'none';
        return;
    }

    if (emptyBox) emptyBox.style.display = 'none';
    if (tableWrap) tableWrap.style.display = 'block';

    const esc = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    list.forEach((log, idx) => {
        const diffs = Array.isArray(log.perubahan_json) ? log.perubahan_json : [];
        const diffHtml = diffs.length > 0
            ? `<ul class="pk-rev-diff-list">${diffs.map((d) => `<li><strong>${esc(d.barang_nm || '-')}</strong> (${esc(d.tipe || 'KOREKSI')}): ${esc(d.keterangan || '-')}</li>`).join('')}</ul>`
            : '';
        const noteHtml = log.catatan_koreksi
            ? `<div style="font-size: 0.775rem; color: #334155; margin-bottom: ${diffHtml ? '4px' : '0'};">${esc(log.catatan_koreksi)}</div>`
            : '';

        const tr = document.createElement('tr');
        if (idx % 2 === 1) tr.style.background = '#fafafa';
        tr.innerHTML = `
            <td class="col-center" style="color: #64748b; font-weight: 600;">${idx + 1}</td>
            <td>
                <span class="pk-code-mono" style="font-weight: 700; color: #0f172a;">${esc(log.revisi_no || '-')}</span>
                <div class="pk-audit-sub" style="margin-top: 2px;">${esc(log.revisi_tgl || '-')}</div>
            </td>
            <td style="font-weight: 600; color: #0f172a;">${esc(log.user_nama || log.verifikator_nama || '-')}</td>
            <td><span class="pk-pill-tag pk-pill-tag-sm">${esc(log.kategori_kesalahan || 'REVISI')}</span></td>
            <td>${noteHtml}${diffHtml || (!noteHtml ? '<span style="color:#94a3b8;font-size:0.75rem;">-</span>' : '')}</td>
        `;
        tbody.appendChild(tr);
    });
}

function renderPakaiOutputAudit(outputAudit) {
    const audit = outputAudit || {};
    const produksiList = Array.isArray(audit.produksi_outputs) ? audit.produksi_outputs : [];
    const packaging = audit.packaging_output || null;
    const totalCount = parseInt(audit.total_output_count ?? 0, 10) || 0;

    const countEl = document.getElementById('pakaiPopupTabCountOutput');
    if (countEl) countEl.textContent = String(totalCount);

    const emptyBox = document.getElementById('pakaiPopupOutputEmpty');
    const container = document.getElementById('pakaiDetailOutputContainer');
    if (!container) return;

    container.innerHTML = '';

    if (produksiList.length === 0 && !packaging) {
        if (emptyBox) emptyBox.style.display = 'block';
        container.style.display = 'none';
        return;
    }

    if (emptyBox) emptyBox.style.display = 'none';
    container.style.display = 'flex';

    const esc = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    const fmtNum = (val, dec = 2) => {
        const n = parseFloat(val || 0);
        if (isNaN(n)) return '0';
        const hasFrac = Math.abs(n % 1) > 0.0001;
        return n.toLocaleString('id-ID', {
            minimumFractionDigits: hasFrac ? dec : 0,
            maximumFractionDigits: dec
        });
    };

    const renderVerifPill = (status) => {
        const st = String(status || 'PENDING').toUpperCase();
        const isVerified = st === 'VERIFIED' || st === 'SESUAI' || st === 'DITERIMA';
        const cls = isVerified ? 'pk-verif-pill is-verified' : 'pk-verif-pill is-pending';
        return `<span class="${cls}">${esc(st)}</span>`;
    };

    produksiList.forEach((prod) => {
        const details = Array.isArray(prod.details) ? prod.details : [];
        const rowsHtml = details.length > 0
            ? details.map((d) => {
                const qtyKg = fmtNum(d.qty_kg, 2);
                const qtyHasil = d.qty_hasil && parseFloat(d.qty_hasil) > 0 && String(d.satuan_cd || '').toUpperCase() !== 'KG'
                    ? `<div class="pk-output-sub">${fmtNum(d.qty_hasil, 2)} ${esc(d.satuan_cd || '')}</div>`
                    : '';
                const terimaText = d.qty_terima_gudang !== null && d.qty_terima_gudang !== undefined
                    ? `${fmtNum(d.qty_terima_gudang, 2)} Kg`
                    : '-';
                const selisihVal = d.selisih_qty !== null && d.selisih_qty !== undefined ? parseFloat(d.selisih_qty) : null;
                const selisihText = selisihVal !== null
                    ? `${selisihVal > 0 ? '+' : ''}${fmtNum(selisihVal, 2)} Kg`
                    : '-';
                const selisihCls = selisihVal !== null && Math.abs(selisihVal) > 0.0001 ? 'pk-selisih-warn' : '';

                return `
                    <tr>
                        <td>
                            <div class="pk-output-item-name">${esc(d.barang_nm || '-')}</div>
                            <div class="pk-output-sub">
                                <span class="pk-code-mono">${esc(d.barang_cd || '-')}</span>
                                ${d.kategori_output && d.kategori_output !== '-' ? `<span>&bull; ${esc(d.kategori_output)}</span>` : ''}
                            </div>
                        </td>
                        <td>
                            <div class="pk-output-batch">${esc(d.batch_no || '-')}</div>
                            <div class="pk-output-sub">${esc(resolveGradeMeta(d.grade_cd).label)}</div>
                        </td>
                        <td class="col-right">
                            <div class="pk-output-qty">${qtyKg} Kg</div>
                            ${qtyHasil}
                        </td>
                        <td>
                            <div class="pk-output-verif-cell">
                                ${renderVerifPill(d.verif_status)}
                                <div class="pk-output-sub">Terima: <strong>${terimaText}</strong></div>
                                <div class="pk-output-sub ${selisihCls}">Selisih: <strong>${selisihText}</strong></div>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('')
            : `<tr><td colspan="4" class="pk-output-empty-row">Belum ada rincian output item pada tiket produksi ini.</td></tr>`;

        const card = document.createElement('div');
        card.className = 'pk-popup-output-card';
        card.innerHTML = `
            <div class="pk-popup-output-head">
                <div class="pk-popup-output-title-group">
                    <span class="pk-output-type-badge">WIP</span>
                    <a href="${esc(prod.produksi_url || '#')}" class="pk-trace-link pk-code-mono">${esc(prod.produksi_no || '-')}</a>
                    <span class="pk-output-status-chip">${esc(prod.status_cd || '-')}</span>
                </div>
                <a href="${esc(prod.produksi_url || '#')}" class="pk-ledger-link">Buka Produksi &rarr;</a>
            </div>
            <div class="pk-popup-output-stats">
                <div class="pk-output-stat">
                    <span class="pk-output-stat-label">Total WIP</span>
                    <strong class="pk-output-stat-val">${fmtNum(prod.total_wip_qty, 2)} Kg</strong>
                </div>
                <div class="pk-output-stat">
                    <span class="pk-output-stat-label">Rendemen</span>
                    <strong class="pk-output-stat-val">${fmtNum(prod.rendemen_persen, 2)}%</strong>
                </div>
                <div class="pk-output-stat">
                    <span class="pk-output-stat-label">Batch WIP</span>
                    <strong class="pk-output-stat-val pk-code-mono">${esc(prod.batch_wip_no || '-')}</strong>
                </div>
            </div>
            <table class="mac-po-table pk-popup-output-table">
                <thead>
                    <tr>
                        <th>Produk / Varian</th>
                        <th>Batch &amp; Grade</th>
                        <th class="col-right">Qty Output</th>
                        <th>Verifikasi Gudang</th>
                    </tr>
                </thead>
                <tbody>
                    ${rowsHtml}
                </tbody>
            </table>
        `;
        container.appendChild(card);
    });

    if (packaging) {
        const terimaKarton = packaging.qty_terima_gudang !== null && packaging.qty_terima_gudang !== undefined
            ? `${fmtNum(packaging.qty_terima_gudang, 2)} ${esc(packaging.satuan_hasil || 'Karton')}`
            : '-';
        const selisihKartonVal = packaging.selisih_karton !== null && packaging.selisih_karton !== undefined
            ? parseFloat(packaging.selisih_karton)
            : null;
        const selisihKartonText = selisihKartonVal !== null
            ? `${selisihKartonVal > 0 ? '+' : ''}${fmtNum(selisihKartonVal, 2)} ${esc(packaging.satuan_hasil || 'Karton')}`
            : '-';
        const selisihCls = selisihKartonVal !== null && Math.abs(selisihKartonVal) > 0.0001 ? 'pk-selisih-warn' : '';

        const packCard = document.createElement('div');
        packCard.className = 'pk-popup-output-card';
        packCard.innerHTML = `
            <div class="pk-popup-output-head">
                <div class="pk-popup-output-title-group">
                    <span class="pk-output-type-badge is-fg">FG</span>
                    <a href="${esc(packaging.pack_url || '#')}" class="pk-trace-link pk-code-mono">${esc(packaging.pack_no || '-')}</a>
                    <span class="pk-output-status-chip">${esc(packaging.status_cd || '-')}</span>
                </div>
                <a href="${esc(packaging.pack_url || '#')}" class="pk-ledger-link">Buka Packaging &rarr;</a>
            </div>
            <div class="pk-popup-output-stats pk-output-stats-4">
                <div class="pk-output-stat">
                    <span class="pk-output-stat-label">Produk FG</span>
                    <strong class="pk-output-stat-val">${esc(packaging.barang_nm || '-')}</strong>
                    <span class="pk-output-sub pk-code-mono">${esc(packaging.barang_cd || '-')}</span>
                </div>
                <div class="pk-output-stat">
                    <span class="pk-output-stat-label">Target vs Hasil</span>
                    <strong class="pk-output-stat-val">${fmtNum(packaging.target_karton_qty, 2)} / ${fmtNum(packaging.hasil_karton_qty, 2)} ${esc(packaging.satuan_hasil || 'Karton')}</strong>
                </div>
                <div class="pk-output-stat">
                    <span class="pk-output-stat-label">Pack / Pcs</span>
                    <strong class="pk-output-stat-val">${fmtNum(packaging.hasil_pack_qty, 0)} Pack / ${fmtNum(packaging.hasil_pcs_qty, 0)} Pcs</strong>
                </div>
                <div class="pk-output-stat">
                    <span class="pk-output-stat-label">Batch Output</span>
                    <strong class="pk-output-stat-val pk-code-mono">${esc(packaging.batch_no || '-')}</strong>
                </div>
            </div>
            <div class="pk-popup-output-verif-bar">
                <div class="pk-output-verif-item">
                    <span class="pk-output-stat-label">Verifikasi Gudang:</span>
                    ${renderVerifPill(packaging.verif_status)}
                </div>
                <div class="pk-output-verif-item">
                    <span class="pk-output-stat-label">Diterima Gudang:</span>
                    <strong>${terimaKarton}</strong>
                </div>
                <div class="pk-output-verif-item ${selisihCls}">
                    <span class="pk-output-stat-label">Selisih Karton:</span>
                    <strong>${selisihKartonText}</strong>
                </div>
            </div>
        `;
        container.appendChild(packCard);
    }
}

function renderPakaiDetail(pakai) {
    switchPakaiPopupTab('items');
    const spinner = document.getElementById('pakaiDetailLoadingSpinner');
    const content = document.getElementById('pakaiDetailContentBody');
    const errorBox = document.getElementById('pakaiDetailErrorState');

    if (spinner) spinner.style.display = 'none';
    if (errorBox) errorBox.style.display = 'none';
    if (content) content.style.display = 'block';

    // Titlebar No & Status Badge
    const elNo = document.getElementById('pakaiDetailNo');
    if (elNo) elNo.textContent = pakai.pakai_no || '-';

    const elBadge = document.getElementById('pakaiDetailStatusBadge');
    const isSelesai = (pakai.is_selesai_produksi || pakai.status_st === 'POSTED');
    if (elBadge) {
        elBadge.textContent = pakai.status_label || (isSelesai ? 'SELESAI PRODUKSI' : 'PROSES PRODUKSI');
        elBadge.style.background = isSelesai ? '#f0fdf4' : '#fffbeb';
        elBadge.style.color = isSelesai ? '#166534' : '#92400e';
        elBadge.style.borderColor = isSelesai ? '#dcfce7' : '#fef3c7';
    }

    const revCount = parseInt(pakai.revisi_count || 0, 10);
    const elRevBadge = document.getElementById('pakaiDetailRevisiBadge');
    if (elRevBadge) {
        if (revCount > 0) {
            elRevBadge.textContent = `Revisi ${revCount}x`;
            elRevBadge.classList.add('is-revised');
        } else {
            elRevBadge.textContent = 'Versi Orisinal';
            elRevBadge.classList.remove('is-revised');
        }
    }

    const fifoReason = (pakai.fifo_override_reason || '').trim();
    const elFifoBadge = document.getElementById('pakaiDetailFifoBadge');
    const elFifoAlert = document.getElementById('pakaiDetailFifoAlert');
    const elFifoReason = document.getElementById('pakaiDetailFifoReason');
    if (elFifoBadge) {
        elFifoBadge.style.display = fifoReason ? 'inline-flex' : 'none';
    }
    if (elFifoAlert) {
        elFifoAlert.style.display = fifoReason ? 'flex' : 'none';
    }
    if (elFifoReason && fifoReason) {
        elFifoReason.textContent = fifoReason;
    }

    // Box 1: Gudang Asal
    const elGdgNm = document.getElementById('pakaiDetailGudangNm');
    if (elGdgNm) elGdgNm.textContent = pakai.gudang?.gudang_nm || '-';

    const elGdgCd = document.getElementById('pakaiDetailGudangCd');
    if (elGdgCd) elGdgCd.textContent = pakai.gudang?.gudang_cd || 'GUDANG';

    // Box 2: Tujuan Pemakaian & Gudang Tujuan
    const elTujuan = document.getElementById('pakaiDetailTujuan');
    if (elTujuan) elTujuan.textContent = pakai.tujuan_pemakaian || '-';

    const elGdgTujuan = document.getElementById('pakaiDetailGudangTujuan');
    if (elGdgTujuan) {
        if (pakai.gudang_tujuan) {
            elGdgTujuan.style.display = 'block';
            elGdgTujuan.textContent = `Gudang Tujuan: ${pakai.gudang_tujuan.gudang_nm} (${pakai.gudang_tujuan.gudang_cd})`;
        } else {
            elGdgTujuan.style.display = 'none';
        }
    }

    const elCatatan = document.getElementById('pakaiDetailCatatan');
    if (elCatatan) {
        const cleanNote = pakai.catatan_clean !== undefined ? pakai.catatan_clean : pakai.catatan_txt;
        elCatatan.textContent = cleanNote
            ? `Catatan: ${cleanNote}`
            : 'Tidak ada memo / catatan tambahan.';
    }

    // Box 3: Tanggal & Audit Trail
    const formatDate = (str) => {
        if (!str) return '-';
        const d = new Date(str);
        if (isNaN(d.getTime())) return str;
        return d.toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' });
    };

    const formatDateTime = (str) => {
        if (!str) return '-';
        const d = new Date(str);
        if (isNaN(d.getTime())) return '-';
        const tgl = d.toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' });
        const jam = d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false }).replace('.', ':');
        return `${tgl} ${jam} WIB`;
    };

    const elTgl = document.getElementById('pakaiDetailTgl');
    if (elTgl) elTgl.textContent = formatDate(pakai.pakai_tgl);

    const elShift = document.getElementById('pakaiDetailShift');
    if (elShift) elShift.textContent = pakai.shift_cd ? `Shift ${pakai.shift_cd}` : '-';

    const elWaktu = document.getElementById('pakaiDetailWaktu');
    if (elWaktu) elWaktu.textContent = formatDateTime(pakai.created_dt || pakai.created_at);

    const elCreator = document.getElementById('pakaiDetailCreator');
    if (elCreator) elCreator.textContent = pakai.creator_name || pakai.created_by || 'Staff Gudang';

    const elUpdaterRow = document.getElementById('pakaiDetailUpdaterRow');
    const elUpdater = document.getElementById('pakaiDetailUpdater');
    const elUpdatedAt = document.getElementById('pakaiDetailUpdatedAt');
    if (elUpdaterRow) {
        if (pakai.updater_name || pakai.updated_dt) {
            elUpdaterRow.style.display = 'flex';
            if (elUpdater) elUpdater.textContent = pakai.updater_name || '-';
            if (elUpdatedAt) elUpdatedAt.textContent = formatDateTime(pakai.updated_dt);
        } else {
            elUpdaterRow.style.display = 'none';
        }
    }

    const elPosterRow = document.getElementById('pakaiDetailPosterRow');
    const elPoster = document.getElementById('pakaiDetailPoster');
    const elPostedAt = document.getElementById('pakaiDetailPostedAt');
    if (elPosterRow) {
        if (pakai.poster_name || pakai.posted_at) {
            elPosterRow.style.display = 'flex';
            if (elPoster) elPoster.textContent = pakai.poster_name || 'Sistem';
            if (elPostedAt) elPostedAt.textContent = formatDateTime(pakai.posted_at);
        } else {
            elPosterRow.style.display = 'none';
        }
    }

    // Box 4: Status Operasional, Stok & Traceability
    const elStatusText = document.getElementById('pakaiDetailStatusText');
    if (elStatusText) {
        elStatusText.textContent = pakai.status_label || (isSelesai ? 'SELESAI PRODUKSI' : 'PROSES PRODUKSI');
        elStatusText.style.color = isSelesai ? '#059669' : '#d97706';
    }

    const elStokEffect = document.getElementById('pakaiDetailStokEffect');
    if (elStokEffect) {
        elStokEffect.textContent = 'Stok fisik gudang langsung terpotong';
        elStokEffect.style.color = '#059669';
    }

    const elProduksiStatus = document.getElementById('pakaiDetailProduksiStatus');
    if (elProduksiStatus) {
        elProduksiStatus.textContent = isSelesai
            ? 'Output produksi tercatat'
            : 'Sedang diolah di lantai produksi';
        elProduksiStatus.style.color = isSelesai ? '#059669' : '#d97706';
    }

    const elProdRow = document.getElementById('pakaiDetailProduksiRow');
    const elProdLink = document.getElementById('pakaiDetailProduksiLink');
    if (elProdRow) {
        if (pakai.produksi_no && pakai.produksi_url) {
            elProdRow.style.display = 'flex';
            if (elProdLink) {
                elProdLink.href = pakai.produksi_url;
                elProdLink.textContent = `${pakai.produksi_no} →`;
            }
        } else {
            elProdRow.style.display = 'none';
        }
    }

    const elPackRow = document.getElementById('pakaiDetailPackagingRow');
    const elPackLink = document.getElementById('pakaiDetailPackagingLink');
    if (elPackRow) {
        if (pakai.packaging_no && pakai.packaging_url) {
            elPackRow.style.display = 'flex';
            if (elPackLink) {
                elPackLink.href = pakai.packaging_url;
                elPackLink.textContent = `${pakai.packaging_no} →`;
            }
        } else {
            elPackRow.style.display = 'none';
        }
    }

    const elTargetFgRow = document.getElementById('pakaiDetailTargetFgRow');
    const elTargetFgVal = document.getElementById('pakaiDetailTargetFgVal');
    if (elTargetFgRow) {
        if (pakai.target_fg_label) {
            elTargetFgRow.style.display = 'flex';
            if (elTargetFgVal) elTargetFgVal.textContent = pakai.target_fg_label;
        } else {
            elTargetFgRow.style.display = 'none';
        }
    }

    // Tabel Rincian Item
    const items = pakai.details || [];
    let totalQty = 0;
    let satuanNm = 'Kg';
    const headerTujuan = (pakai.tujuan_pemakaian || '').trim().toLowerCase();

    const tbody = document.getElementById('pakaiDetailItemsTbody');
    if (tbody) {
        tbody.innerHTML = '';
        if (items.length === 0) {
            tbody.innerHTML = `<tr><td colspan="5" style="text-align: center; padding: 2rem; color: #94a3b8;">Tidak ada rincian bahan fisik pada dokumen ini.</td></tr>`;
        } else {
            items.forEach((item, idx) => {
                const q = parseFloat(item.qty_keluar || 0);
                totalQty += q;
                const itemSatuan = item.barang?.satuan_dasar?.satuan_nm || 'Kg';
                if (item.barang?.satuan_dasar?.satuan_nm) {
                    satuanNm = item.barang.satuan_dasar.satuan_nm;
                }

                const gMeta = resolveGradeMeta(item.grade_cd);
                const dotClass = (gMeta.tone === 'a') ? 'is-a' : ((gMeta.tone === 'b') ? 'is-b' : 'is-c');
                const safeGradeLabel = String(gMeta.label || '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
                const gradeBadge = `<span class="pk-grade-pill"><span class="pk-grade-dot ${dotClass}"></span><span>${safeGradeLabel}</span></span>`;

                const kategoriNm = item.barang?.jenis_barang?.jenis_barang_nm
                    || item.barang?.jenis_barang?.jenis_barang_cd
                    || 'Bahan';
                const rowKet = (item.keterangan_txt || '').trim();
                const showRowKet = rowKet && rowKet.toLowerCase() !== headerTujuan;

                const tr = document.createElement('tr');
                if (idx % 2 === 1) {
                    tr.style.background = '#fafafa';
                }
                tr.innerHTML = `
                    <td class="col-center" style="color: #64748b; font-weight: 600;">${idx + 1}</td>
                    <td>
                        <strong class="pk-entity-name">${item.barang?.barang_nm || '-'}</strong>
                        <div class="pk-item-meta-row">
                            <span class="pk-code-mono">${item.barang?.barang_cd || '-'}</span>
                            <span class="pk-pill-tag pk-pill-tag-sm">${kategoriNm}</span>
                        </div>
                        ${showRowKet ? `<div class="pk-item-note">${rowKet}</div>` : ''}
                    </td>
                    <td>
                        <div class="pk-batch-grade-wrap">
                            <span class="pk-batch-chip">${item.batch_no || '-'}</span>
                            ${gradeBadge}
                        </div>
                    </td>
                    <td class="col-right col-qty">
                        <span class="pk-qty-value">${q.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</span>
                        <span class="pk-qty-unit">${itemSatuan}</span>
                    </td>
                    <td class="col-right col-ledger">
                        ${item.ledger_url
                            ? `<a href="${item.ledger_url}" class="pk-ledger-link" title="Buka Kartu Stok Buku Besar">Kartu Stok &rarr;</a>`
                            : '<span style="color: #94a3b8; font-size: 0.75rem;">-</span>'}
                    </td>
                `;
                tbody.appendChild(tr);
            });
        }
    }

    const tfoot = document.getElementById('pakaiDetailItemsTfoot');
    if (tfoot) {
        if (items.length > 0) {
            tfoot.style.display = 'table-footer-group';
            const fQty = document.getElementById('pakaiDetailFootQty');
            if (fQty) {
                fQty.textContent = `${totalQty.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${satuanNm}`;
            }
        } else {
            tfoot.style.display = 'none';
        }
    }

    const elTotalQty = document.getElementById('pakaiDetailTotalQty');
    if (elTotalQty) {
        elTotalQty.textContent = `${totalQty.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${satuanNm}`;
    }

    const elCountItems = document.getElementById('pakaiDetailCountItems');
    if (elCountItems) elCountItems.textContent = `${items.length} Bahan Fisik`;

    const elBadgeCount = document.getElementById('pakaiDetailTableBadgeCount');
    if (elBadgeCount) elBadgeCount.textContent = `${items.length} Item Terdaftar`;

    const elFootCount = document.getElementById('pakaiDetailFooterCount');
    if (elFootCount) elFootCount.textContent = `Menampilkan ${items.length} rincian bahan fisik`;

    const elTabItemsCount = document.getElementById('pakaiPopupTabCountItems');
    if (elTabItemsCount) elTabItemsCount.textContent = String(items.length);

    renderPakaiRevisiLogs(pakai.revisi_logs || []);
    renderPakaiOutputAudit(pakai.output_audit || null);
}

// =========================================================================
// MODAL HAPUS & MODAL IMPORT EXCEL
// =========================================================================

function openDeletePemakaianModal(id, no, tujuan) {
    closeAllActionDropdowns();
    const modal = document.getElementById('modal-delete-pemakaian');
    if (!modal) return;

    const form = document.getElementById('form-delete-pemakaian');
    if (form) {
        form.action = `/gudang/pemakaian/${id}`;
    }

    const elNo = document.getElementById('delete-pemakaian-no');
    if (elNo) elNo.textContent = no || '-';

    const elTujuan = document.getElementById('delete-pemakaian-tujuan');
    if (elTujuan) elTujuan.textContent = tujuan ? ('Tujuan: ' + tujuan) : '-';

    modal.style.display = 'flex';
}

function closeDeletePemakaianModal() {
    const modal = document.getElementById('modal-delete-pemakaian');
    if (modal) modal.style.display = 'none';
}

function openImportPemakaianModal() {
    const modal = document.getElementById('modal-import-pemakaian');
    if (modal) modal.style.display = 'flex';
}

function closeImportPemakaianModal() {
    const modal = document.getElementById('modal-import-pemakaian');
    if (modal) modal.style.display = 'none';
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closePakaiDetailModal();
        closeDeletePemakaianModal();
        closeImportPemakaianModal();
    }
});

let pkLiveFilterRunner = null;

document.addEventListener('DOMContentLoaded', () => {
    const importModal = document.getElementById('modal-import-pemakaian');
    if (importModal && importModal.dataset.autoOpen === '1') {
        importModal.style.display = 'flex';
    }

    const importForm = document.getElementById('form-import-pemakaian');
    if (importForm) {
        importForm.addEventListener('submit', () => {
            const btn = document.getElementById('btn-import-pakai');
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Memproses...';
            }
        });
    }

    initPemakaianLiveFilter();
});

// =========================================================================
// LIVE FILTER OTOMATIS (AJAX PARTIAL REFRESH)
// =========================================================================

function initPemakaianLiveFilter() {
    const form = document.getElementById('formPkFilter');
    const wrapper = document.getElementById('pkTableWrapper');
    if (!form || !wrapper) return;

    const searchInput = document.getElementById('pkSearchInput');
    const viewInput = document.getElementById('pkFilterView');
    const kategoriInput = document.getElementById('pkFilterKategori');
    const perPageInput = document.getElementById('pkFilterPerPage');
    const resetBtn = document.getElementById('pkResetFilterBtn');
    const totalBadgeEl = document.getElementById('pkTotalBadgeCount');
    const totalUnitEl = document.getElementById('pkTotalUnitLabel');
    const loadingTextEl = document.getElementById('pkLiveLoadingText');
    const errorBox = document.getElementById('pkLiveFilterError');
    const errorText = document.getElementById('pkLiveFilterErrorText');
    const retryBtn = document.getElementById('pkLiveFilterRetry');
    const exportPdfBtn = document.getElementById('pkExportPdfBtn');
    const exportExcelBtn = document.getElementById('pkExportExcelBtn');

    const instantFields = form.querySelectorAll(
        'input[name="start_date"], input[name="end_date"], select[name="gudang_id"], select[name="tujuan"], select[name="tipe_pemakaian"], select[name="status"]'
    );

    const FILTER_KEYS = ['search', 'start_date', 'end_date', 'gudang_id', 'tujuan', 'tipe_pemakaian', 'status'];
    const DEBOUNCE_MS = 350;

    let debounceTimer = null;
    let activeFilterController = null;
    let lastRequestedPage = 1;

    function getCleanBaseUrl() {
        const action = form.getAttribute('action') || '/gudang/pemakaian';
        return action.split('?')[0];
    }

    function buildQueryState(pageNumber) {
        const formData = new FormData(form);
        const cleanParams = new URLSearchParams();
        let hasActiveFilter = false;

        const viewVal = String(formData.get('view') || 'header').trim();
        if (viewVal === 'item') {
            cleanParams.set('view', 'item');
        }

        const kategoriVal = String(formData.get('kategori') || '').trim();
        if (kategoriVal !== '') {
            cleanParams.set('kategori', kategoriVal);
            hasActiveFilter = true;
        }

        FILTER_KEYS.forEach((key) => {
            const raw = formData.get(key);
            const val = raw !== null ? String(raw).trim() : '';
            if (val !== '') {
                cleanParams.set(key, val);
                hasActiveFilter = true;
            }
        });

        const perPageVal = String(formData.get('per_page') || '').trim();
        if (perPageVal !== '' && perPageVal !== '15') {
            cleanParams.set('per_page', perPageVal);
        }

        const pageNum = parseInt(String(pageNumber || 1), 10);
        if (!isNaN(pageNum) && pageNum > 1) {
            cleanParams.set('page', String(pageNum));
        }

        return {
            cleanParams,
            hasActiveFilter,
            activeView: viewVal === 'item' ? 'item' : 'header',
            activeKategori: kategoriVal,
        };
    }

    function syncResetButton(hasActiveFilter, activeView, baseUrl) {
        if (!resetBtn) return;
        resetBtn.classList.toggle('is-hidden', !hasActiveFilter);
        resetBtn.setAttribute('href', activeView === 'item' ? `${baseUrl}?view=item` : baseUrl);
    }

    function syncExportLinks(cleanParams) {
        const exportParams = new URLSearchParams(cleanParams);
        exportParams.delete('page');
        const qs = exportParams.toString();

        if (exportPdfBtn && window.appConfig && window.appConfig.exportPdfBaseUrl) {
            exportPdfBtn.setAttribute('href', qs ? `${window.appConfig.exportPdfBaseUrl}?${qs}` : window.appConfig.exportPdfBaseUrl);
        }
        if (exportExcelBtn && window.appConfig && window.appConfig.exportExcelBaseUrl) {
            exportExcelBtn.setAttribute('href', qs ? `${window.appConfig.exportExcelBaseUrl}?${qs}` : window.appConfig.exportExcelBaseUrl);
        }
    }

    function syncTabsAndViewSwitcher(activeKategori, activeView, cleanParams, baseUrl) {
        document.querySelectorAll('.pk-status-tab[data-pk-kategori]').forEach((tab) => {
            const tabKat = tab.getAttribute('data-pk-kategori') || '';
            tab.classList.toggle('active', tabKat === activeKategori);

            const tabParams = new URLSearchParams(cleanParams);
            tabParams.delete('page');
            if (tabKat === '') {
                tabParams.delete('kategori');
            } else {
                tabParams.set('kategori', tabKat);
            }
            const tabQuery = tabParams.toString();
            tab.setAttribute('href', tabQuery ? `${baseUrl}?${tabQuery}` : baseUrl);
        });

        document.querySelectorAll('.pk-view-btn[data-pk-view]').forEach((btn) => {
            const btnView = btn.getAttribute('data-pk-view') || 'header';
            btn.classList.toggle('active', btnView === activeView);

            const viewParams = new URLSearchParams(cleanParams);
            viewParams.delete('page');
            if (btnView === 'item') {
                viewParams.set('view', 'item');
            } else {
                viewParams.delete('view');
            }
            const viewQuery = viewParams.toString();
            btn.setAttribute('href', viewQuery ? `${baseUrl}?${viewQuery}` : baseUrl);
        });
    }

    function setLoadingState(isLoading) {
        wrapper.classList.toggle('is-loading', isLoading);
        wrapper.setAttribute('aria-busy', isLoading ? 'true' : 'false');
        if (loadingTextEl) {
            loadingTextEl.classList.toggle('is-hidden', !isLoading);
        }
    }

    function hideErrorState() {
        if (errorBox) errorBox.classList.add('is-hidden');
    }

    function showErrorState(message) {
        if (errorText) {
            errorText.textContent = message || 'Gagal memuat daftar Pemakaian Bahan. Periksa koneksi jaringan lalu coba lagi.';
        }
        if (errorBox) errorBox.classList.remove('is-hidden');
    }

    async function executeLiveFilter(pageNumber) {
        const targetPage = parseInt(String(pageNumber || 1), 10) || 1;
        lastRequestedPage = targetPage;

        if (activeFilterController) {
            activeFilterController.abort();
        }
        const controller = new AbortController();
        activeFilterController = controller;

        const state = buildQueryState(targetPage);
        const baseUrl = getCleanBaseUrl();
        const cleanQuery = state.cleanParams.toString();
        const cleanUrl = cleanQuery ? `${baseUrl}?${cleanQuery}` : baseUrl;

        const fetchParams = new URLSearchParams(state.cleanParams);
        fetchParams.set('ajax_refresh', '1');

        const wasSearchFocused = Boolean(searchInput && document.activeElement === searchInput);
        const selStart = wasSearchFocused ? searchInput.selectionStart : null;
        const selEnd = wasSearchFocused ? searchInput.selectionEnd : null;

        hideErrorState();
        setLoadingState(true);

        try {
            const response = await fetch(`${baseUrl}?${fetchParams.toString()}`, {
                method: 'GET',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: controller.signal,
                cache: 'no-store',
            });

            const payload = await response.json().catch(() => null);
            if (!response.ok || !payload || typeof payload.html !== 'string') {
                throw new Error((payload && payload.message) || `HTTP ${response.status}`);
            }

            closeAllActionDropdowns();
            wrapper.innerHTML = payload.html;

            if (totalBadgeEl && typeof payload.total === 'number') {
                totalBadgeEl.textContent = Math.round(payload.total).toLocaleString('id-ID');
            }
            if (totalUnitEl) {
                totalUnitEl.textContent = state.activeView === 'item' ? 'baris' : 'dokumen';
            }

            const hasFilter = typeof payload.has_filter === 'boolean'
                ? payload.has_filter
                : state.hasActiveFilter;

            syncResetButton(hasFilter, state.activeView, baseUrl);
            syncExportLinks(state.cleanParams);
            syncTabsAndViewSwitcher(state.activeKategori, state.activeView, state.cleanParams, baseUrl);
            window.history.replaceState({}, '', cleanUrl);

            if (wasSearchFocused && searchInput && document.activeElement !== searchInput) {
                searchInput.focus({ preventScroll: true });
                if (selStart !== null && selEnd !== null) {
                    try {
                        searchInput.setSelectionRange(selStart, selEnd);
                    } catch (_err) {
                        // Ignore inputs that do not support selection ranges.
                    }
                }
            }
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            showErrorState('Gagal memperbarui daftar Pemakaian Bahan: ' + (err && err.message ? err.message : 'Koneksi gagal'));
        } finally {
            if (activeFilterController === controller) {
                activeFilterController = null;
                setLoadingState(false);
            }
        }
    }

    function resetAllFilters() {
        if (debounceTimer) {
            clearTimeout(debounceTimer);
            debounceTimer = null;
        }
        if (searchInput) searchInput.value = '';
        if (kategoriInput) kategoriInput.value = '';
        instantFields.forEach((field) => {
            field.value = '';
        });
        executeLiveFilter(1);
    }

    pkLiveFilterRunner = executeLiveFilter;

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            if (debounceTimer) {
                clearTimeout(debounceTimer);
            }
            debounceTimer = setTimeout(() => {
                debounceTimer = null;
                executeLiveFilter(1);
            }, DEBOUNCE_MS);
        });
    }

    instantFields.forEach((field) => {
        field.addEventListener('change', () => {
            executeLiveFilter(1);
        });
    });

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        if (debounceTimer) {
            clearTimeout(debounceTimer);
            debounceTimer = null;
        }
        executeLiveFilter(1);
    });

    document.querySelectorAll('.pk-status-tab[data-pk-kategori]').forEach((tab) => {
        tab.addEventListener('click', (e) => {
            e.preventDefault();
            if (kategoriInput) {
                kategoriInput.value = tab.getAttribute('data-pk-kategori') || '';
            }
            executeLiveFilter(1);
        });
    });

    document.querySelectorAll('.pk-view-btn[data-pk-view]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            if (viewInput) {
                viewInput.value = btn.getAttribute('data-pk-view') || 'header';
            }
            if (perPageInput) {
                perPageInput.value = '15';
            }
            executeLiveFilter(1);
        });
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', (e) => {
            e.preventDefault();
            resetAllFilters();
        });
    }

    if (retryBtn) {
        retryBtn.addEventListener('click', () => {
            executeLiveFilter(lastRequestedPage);
        });
    }

    wrapper.addEventListener('click', (e) => {
        const pageLink = e.target.closest('.pk-pagination-nav a[href]');
        if (!pageLink) return;

        e.preventDefault();
        try {
            const targetUrl = new URL(pageLink.getAttribute('href'), window.location.origin);
            const targetPage = parseInt(targetUrl.searchParams.get('page') || '1', 10) || 1;
            executeLiveFilter(targetPage);
        } catch (_err) {
            window.location.href = pageLink.getAttribute('href');
        }
    });
}

// =========================================================================
// PAGINATION MODERN (PER PAGE & QUICK JUMP)
// =========================================================================

function changePemakaianPerPage(perPage) {
    const perPageInput = document.getElementById('pkFilterPerPage');
    if (pkLiveFilterRunner && perPageInput) {
        perPageInput.value = String(perPage);
        pkLiveFilterRunner(1);
        return;
    }

    const url = new URL(window.location.href);
    url.searchParams.set('per_page', perPage);
    url.searchParams.set('page', 1);
    window.location.href = url.toString();
}

function jumpToPemakaianPage(page, maxPage) {
    const input = document.getElementById('pkJumpPageInput');
    const rawValue = (page !== undefined && page !== null && page !== '') ? page : (input ? input.value : '1');
    let targetPage = parseInt(rawValue, 10);
    if (isNaN(targetPage) || targetPage < 1) targetPage = 1;
    if (maxPage && targetPage > maxPage) targetPage = maxPage;

    const url = new URL(window.location.href);
    const curPage = parseInt(url.searchParams.get('page') || '1', 10);
    if (targetPage === curPage) return;

    if (pkLiveFilterRunner) {
        pkLiveFilterRunner(targetPage);
        return;
    }

    url.searchParams.set('page', targetPage);
    window.location.href = url.toString();
}

// Ekspor ke window global
window.togglePakaiRow = togglePakaiRow;
window.toggleSmartActionDropdown = toggleSmartActionDropdown;
window.closeAllActionDropdowns = closeAllActionDropdowns;
window.openPakaiDetailModal = openPakaiDetailModal;
window.closePakaiDetailModal = closePakaiDetailModal;
window.togglePakaiDetailMaximize = togglePakaiDetailMaximize;
window.switchPakaiPopupTab = switchPakaiPopupTab;
window.openDeletePemakaianModal = openDeletePemakaianModal;
window.closeDeletePemakaianModal = closeDeletePemakaianModal;
window.openImportPemakaianModal = openImportPemakaianModal;
window.closeImportPemakaianModal = closeImportPemakaianModal;
window.changePemakaianPerPage = changePemakaianPerPage;
window.jumpToPemakaianPage = jumpToPemakaianPage;
