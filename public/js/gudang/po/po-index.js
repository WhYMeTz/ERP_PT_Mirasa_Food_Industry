/**
 * =========================================================================
 * ERP PT MIRASA - PURCHASE ORDER INDEX JAVASCRIPT
 * =========================================================================
 */

// Toggle expandable item row tanpa pindah halaman
function togglePoRow(rowId, btn) {
    const row = document.getElementById(rowId);
    if (!row) return;

    const isHidden = row.style.display === 'none' || row.style.display === '';
    row.style.display = isHidden ? 'table-row' : 'none';

    const icon = btn.querySelector('.chevron-icon');
    if (icon) {
        icon.style.transform = isHidden ? 'rotate(90deg)' : 'rotate(0deg)';
    }
}

// Buka Modal Catat Terima Cepat di halaman Indeks
function openQuickReceiveIndexModal(po) {
    const elTitle = document.getElementById('modalPoTitle');
    const elSub = document.getElementById('modalPoSubtitle');
    const elPoId = document.getElementById('quick_po_id');
    const elSupId = document.getElementById('quick_supplier_id');
    const elGdgId = document.getElementById('quick_gudang_id');
    const elLink = document.getElementById('linkFullForm');

    if (elTitle) elTitle.textContent = 'Catat Penerimaan: ' + po.po_no;
    if (elSub) elSub.textContent = (po.supplier_nm || '-') + ' \u2022 ' + (po.gudang_nm || '-');
    if (elPoId) elPoId.value = po.po_id;
    if (elSupId) elSupId.value = po.supplier_id;
    if (elGdgId) elGdgId.value = po.gudang_id;
    if (elLink && window.quickTerimaCreateRoute) {
        elLink.href = window.quickTerimaCreateRoute + "?po_id=" + po.po_id;
    }

    const tbody = document.getElementById('quickReceiveItemsBody');
    if (!tbody) return;
    tbody.innerHTML = '';

    let rowCount = 0;
    po.items.forEach((item) => {
        if (item.sisa_qty > 0) {
            const tr = document.createElement('tr');
            tr.style.borderTop = '1px solid #f1f5f9';
            tr.innerHTML = `
                <td style="padding: 0.6rem 0.75rem;">
                    <input type="hidden" name="items[${rowCount}][podtl_id]" value="${item.podtl_id}">
                    <input type="hidden" name="items[${rowCount}][barang_id]" value="${item.barang_id}">
                    <input type="hidden" name="items[${rowCount}][harga_nominal]" value="${item.harga_nominal}">
                    <strong style="color: #0f172a; display: block; font-size: 0.85rem;">${item.barang_nm}</strong>
                    <span style="font-size: 0.75rem; color: #64748b;">Satuan: ${item.satuan_nm}</span>
                </td>
                <td style="padding: 0.6rem 0.75rem; text-align: right; font-weight: 600; color: #b45309;">
                    ${Number(item.sisa_qty).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 })}
                </td>
                <td style="padding: 0.6rem 0.75rem;">
                    <input type="text" 
                           name="items[${rowCount}][batch_no]" 
                           value="${item.batch_prefix || 'BRG-'}" 
                           placeholder="${item.batch_prefix || 'BRG-'}... (isi no batch supplier)" 
                           class="form-control quick-index-batch" 
                           style="font-family: monospace; font-weight: 700; color: #0284c7; width: 100%; font-size: 0.825rem; padding: 0.35rem 0.5rem;" 
                           required>
                </td>
                <td style="padding: 0.6rem 0.75rem; text-align: right;">
                    <input type="number" 
                           step="0.0001" 
                           min="0" 
                           max="${item.sisa_qty}" 
                           name="items[${rowCount}][terima_qty]" 
                           value="${item.sisa_qty}" 
                           data-sisa="${item.sisa_qty}"
                           class="form-control quick-index-input" 
                           style="text-align: right; font-weight: 700; width: 100%; display: inline-block; padding: 0.35rem 0.5rem; font-size: 0.85rem;" 
                           required>
                </td>
            `;
            tbody.appendChild(tr);
            rowCount++;
        }
    });

    if (rowCount === 0) {
        tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; padding:1.5rem; color:#94a3b8;">Seluruh item pesanan PO ini sudah diterima lengkap.</td></tr>';
    }

    const modal = document.getElementById('modalQuickReceiveIndex');
    if (modal) {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
}

function closeQuickReceiveIndexModal() {
    const modal = document.getElementById('modalQuickReceiveIndex');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

function fillAllQuickSisa() {
    document.querySelectorAll('.quick-index-input').forEach(input => {
        input.value = input.getAttribute('data-sisa') || 0;
    });
}

function clearAllQuickInputs() {
    document.querySelectorAll('.quick-index-input').forEach(input => {
        input.value = 0;
    });
}

let activeDropdownMenu = null;
let activeTriggerButton = null;

/**
 * Toggle dropdown Aksi per baris PO dengan Smart Viewport Positioning (Bebas Scroll Table)
 */
function toggleSmartActionDropdown(button, event, menuId) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }

    const targetMenu = document.getElementById(menuId);
    if (!targetMenu) return;

    // Jika dropdown yang sama sedang terbuka, tutup
    if (activeDropdownMenu === targetMenu && targetMenu.style.display === 'block') {
        closeAllActionDropdowns();
        return;
    }

    // Tutup dropdown lain yang sedang terbuka
    closeAllActionDropdowns();

    // Tampilkan menu dan hitung posisinya secara pintar (Fixed Viewport)
    targetMenu.style.display = 'block';
    activeDropdownMenu = targetMenu;
    activeTriggerButton = button;
    button.classList.add('active');

    positionActionDropdown(button, targetMenu);
}

function positionActionDropdown(button, menu) {
    if (!button || !menu) return;

    const rect = button.getBoundingClientRect();
    const menuWidth = menu.offsetWidth || 195;
    const menuHeight = menu.offsetHeight || 150;
    const viewportHeight = window.innerHeight;
    const viewportWidth = window.innerWidth;

    // Cek ruang vertikal: jika ruang bawah tidak cukup, letakkan di atas tombol (Dropup)
    const spaceBelow = viewportHeight - rect.bottom;
    const spaceAbove = rect.top;

    if (spaceBelow < menuHeight && spaceAbove > spaceBelow) {
        // Dropup (di atas tombol)
        menu.style.top = `${rect.top - menuHeight - 4}px`;
    } else {
        // Dropdown (di bawah tombol)
        menu.style.top = `${rect.bottom + 4}px`;
    }

    // Cek ruang horizontal: posisikan rata kanan tombol
    let leftPos = rect.right - menuWidth;
    if (leftPos < 8) {
        leftPos = 8;
    }
    if (leftPos + menuWidth > viewportWidth - 8) {
        leftPos = viewportWidth - menuWidth - 8;
    }

    menu.style.left = `${leftPos}px`;
}

function closeAllActionDropdowns() {
    document.querySelectorAll('.action-dropdown-menu, .po-action-menu-dropdown').forEach(menu => {
        menu.style.display = 'none';
    });
    if (activeTriggerButton) {
        activeTriggerButton.classList.remove('active');
        activeTriggerButton = null;
    }
    activeDropdownMenu = null;
}

// Fallback alias
function togglePoIndexDropdown(event, dropdownId) {
    const btn = event ? event.currentTarget : null;
    toggleSmartActionDropdown(btn, event, dropdownId);
}


// =========================================================================
// FITUR MODAL POPUP DETAIL DOKUMEN PURCHASE ORDER (QUICK VIEW LENGKAP)
// =========================================================================
function escapePoHtml(str) {
    if (str === null || typeof str === 'undefined') return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function formatPoQty(qty) {
    const val = parseFloat(qty) || 0;
    const isWhole = Math.abs(val % 1) < 1e-6;
    return val.toLocaleString('id-ID', {
        minimumFractionDigits: isWhole ? 0 : 2,
        maximumFractionDigits: isWhole ? 0 : 2
    });
}

function switchPoModalTab(targetName) {
    const modal = document.getElementById('modalDetailPo');
    if (!modal) return;
    modal.querySelectorAll('[data-po-modal-tab]').forEach(btn => {
        const isActive = btn.getAttribute('data-po-modal-tab') === targetName;
        btn.classList.toggle('active', isActive);
        btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
    });
    modal.querySelectorAll('[data-po-modal-panel]').forEach(panel => {
        const isActive = panel.getAttribute('data-po-modal-panel') === targetName;
        panel.classList.toggle('active', isActive);
    });
}

(function bindPoModalTabs() {
    document.addEventListener('click', function (e) {
        const tabBtn = e.target.closest('#modalDetailPo [data-po-modal-tab]');
        if (tabBtn) {
            switchPoModalTab(tabBtn.getAttribute('data-po-modal-tab'));
        }
    });
})();

function togglePoDetailMaximize() {
    const dialog = document.querySelector('#modalDetailPo .mac-po-dialog');
    if (dialog) {
        dialog.classList.toggle('is-maximized');
    }
}
window.togglePoDetailMaximize = togglePoDetailMaximize;

function showPoDetailError(message) {
    const spinner = document.getElementById('poDetailLoadingSpinner');
    const content = document.getElementById('poDetailContentBody');
    const errorBox = document.getElementById('poDetailErrorState');
    const errorMsg = document.getElementById('poDetailErrorMessage');

    if (spinner) spinner.style.display = 'none';
    if (content) content.style.display = 'none';
    if (errorMsg) errorMsg.textContent = message || 'Gagal memuat rincian Purchase Order.';
    if (errorBox) errorBox.style.display = 'block';
}

function openPoDetailModal(poId) {
    const modal = document.getElementById('modalDetailPo');
    const spinner = document.getElementById('poDetailLoadingSpinner');
    const content = document.getElementById('poDetailContentBody');
    const errorBox = document.getElementById('poDetailErrorState');

    if (!modal) {
        console.error('Modal #modalDetailPo tidak ditemukan di DOM!');
        return;
    }
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';

    if (spinner) spinner.style.display = 'block';
    if (content) content.style.display = 'none';
    if (errorBox) errorBox.style.display = 'none';
    switchPoModalTab('grn');

    const baseUrl = (window.poConfig && window.poConfig.baseUrl) ? window.poConfig.baseUrl : '/gudang/po';

    fetch(`${baseUrl}/${poId}`, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
        .then(async response => {
            const res = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw new Error(res.message || (`HTTP ${response.status} ${response.statusText}`));
            }
            return res;
        })
        .then(result => {
            if (result.status === 'success' && result.data) {
                renderPoDetail(result.data);
            } else {
                showPoDetailError(result.message || 'Gagal memuat rincian Purchase Order.');
            }
        })
        .catch(err => {
            console.error('Error memuat detail PO:', err);
            showPoDetailError('Terjadi kesalahan saat memuat dokumen PO: ' + err.message);
        });
}
window.openPoDetailModal = openPoDetailModal;

function closePoDetailModal() {
    const modal = document.getElementById('modalDetailPo');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
        const dialog = modal.querySelector('.mac-po-dialog');
        if (dialog) dialog.classList.remove('is-maximized');
    }
}
window.closePoDetailModal = closePoDetailModal;

function renderPoProgressTracker(po, fallbackPesan, fallbackTerima, fallbackPct) {
    const container = document.getElementById('poDetailProgressTracker');
    if (!container) return;

    const prog = po.progress || {};
    const statusCd = prog.status_cd || po.status_cd || '';

    const formatDate = (dateStr) => {
        if (!dateStr) return '';
        const d = new Date(dateStr);
        if (isNaN(d.getTime())) return String(dateStr);
        return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
    };

    if (statusCd === 'CANCELLED' || statusCd === 'REJECTED') {
        const isCancelled = statusCd === 'CANCELLED';
        const title = isCancelled ? 'Purchase Order Dibatalkan' : 'Ditolak Atasan';
        let reason = isCancelled ? (prog.cancel_reason || '') : (prog.rejection_reason || po.reject_reason || '');
        if (!reason && isCancelled && po.catatan_txt) {
            const match = String(po.catatan_txt).match(/Dibatalkan:\s*(.+)$/i);
            reason = match ? match[1].trim() : '';
        }
        const actor = !isCancelled && po.rejected_by ? `Oleh ${escapePoHtml(po.rejected_by)}` : '';
        const actorTime = !isCancelled && po.rejected_at ? formatDate(po.rejected_at) : '';
        const metaParts = [actor, actorTime].filter(Boolean).join(' &middot; ');

        container.innerHTML = `
            <div class="mac-po-tracker-terminated">
                <div class="mac-po-tracker-term-icon">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </div>
                <div class="mac-po-tracker-term-body">
                    <div class="mac-po-tracker-term-title">${title}</div>
                    ${metaParts ? `<div class="mac-po-tracker-term-meta">${metaParts}</div>` : ''}
                    <div class="mac-po-tracker-term-reason">${reason ? escapePoHtml(reason) : 'Tidak ada keterangan alasan.'}</div>
                </div>
            </div>
        `;
        return;
    }

    const totalPesan = typeof prog.total_pesan !== 'undefined' ? parseFloat(prog.total_pesan) || 0 : fallbackPesan;
    const totalTerima = typeof prog.total_terima !== 'undefined' ? parseFloat(prog.total_terima) || 0 : fallbackTerima;
    const pct = typeof prog.terima_pct !== 'undefined' ? parseFloat(prog.terima_pct) || 0 : fallbackPct;
    const qcCount = typeof prog.qc_count !== 'undefined' ? parseInt(prog.qc_count, 10) || 0 : (po.qc_inbound ? po.qc_inbound.length : 0);

    const isApproved = Boolean(prog.is_approved ?? po.is_approved_state ?? ['APPROVED', 'OPEN', 'PARTIAL', 'COMPLETED', 'CLOSED'].includes(statusCd));
    const approverNm = prog.approver_nm || po.approver_display_name || (po.approver ? po.approver.name : '') || '';
    const approvedAtFmt = prog.approved_at_fmt || po.approved_at_formatted || (po.approved_at ? formatDate(po.approved_at) : '');

    // Stage 1: Persetujuan Atasan
    let s1State = 'is-pending';
    let s1Status = 'Draft';
    let s1Meta = 'Belum diajukan';
    if (isApproved) {
        s1State = 'is-done';
        s1Status = 'Disetujui';
        const parts = [approverNm ? escapePoHtml(approverNm) : '', approvedAtFmt ? escapePoHtml(approvedAtFmt) : ''].filter(Boolean);
        s1Meta = parts.length ? parts.join(' &middot; ') : 'Telah disetujui';
    } else if (statusCd === 'PENDING_APPROVAL') {
        s1State = 'is-active';
        s1Status = 'Menunggu Approval';
        s1Meta = approverNm ? `Atasan: ${escapePoHtml(approverNm)}` : 'Menunggu verifikasi atasan';
    } else if (statusCd === 'REVISION') {
        s1State = 'is-revision';
        s1Status = 'Perlu Revisi';
        s1Meta = 'Menunggu perbaikan dokumen';
    }

    // Stage 2: Kirim ke Supplier
    const isSent = Boolean(prog.is_sent_to_supplier ?? po.is_sent_to_supplier ?? po.sent_to_supplier_at);
    const sentAtFmt = prog.sent_at_fmt || (po.sent_to_supplier_at ? formatDate(po.sent_to_supplier_at) : '');
    let s2State = 'is-pending';
    let s2Status = 'Belum Dikirim';
    let s2Meta = 'Menunggu pengiriman';
    if (isSent) {
        s2State = 'is-done';
        s2Status = 'Terkirim';
        s2Meta = sentAtFmt ? escapePoHtml(sentAtFmt) : 'Sudah dikirim ke supplier';
    } else if (totalTerima > 0 || qcCount > 0) {
        s2State = 'is-skipped';
        s2Status = 'Belum Dikirim';
        s2Meta = 'Penerimaan tanpa kirim email';
    } else if (isApproved) {
        s2State = 'is-active';
        s2Status = 'Belum Dikirim';
        s2Meta = 'Siap dikirim ke supplier';
    }

    // Stage 3: QC & Penerimaan
    const isClosed = Boolean(prog.is_closed ?? po.closed_at ?? statusCd === 'CLOSED');
    let s3State = 'is-pending';
    let s3Status = 'Belum Diterima';
    let s3Meta = `0 / ${formatPoQty(totalPesan)} (0%)`;
    if (totalTerima > 0) {
        s3State = (pct >= 100 || statusCd === 'COMPLETED' || isClosed) ? 'is-done' : 'is-active';
        s3Status = `${formatPoQty(totalTerima)} / ${formatPoQty(totalPesan)} (${pct}%)`;
        s3Meta = qcCount > 0 ? `${qcCount} tiket QC tercatat` : 'Penerimaan barang tercatat';
    } else if (qcCount > 0) {
        s3State = 'is-active';
        s3Status = `0 / ${formatPoQty(totalPesan)} (0%)`;
        s3Meta = `${qcCount} tiket QC &middot; Menunggu masuk gudang`;
    } else if (isSent) {
        s3State = 'is-active';
        s3Status = 'Belum Diterima';
        s3Meta = `0 / ${formatPoQty(totalPesan)} (0%)`;
    }

    // Stage 4: Selesai / Penutupan
    const closedAtFmt = prog.closed_at_fmt || (po.closed_at ? formatDate(po.closed_at) : '');
    let s4State = 'is-pending';
    let s4Status = 'Belum Selesai';
    let s4Meta = totalTerima > 0 ? `Berjalan (${pct}%)` : 'Menunggu realisasi';
    if (isClosed) {
        s4State = 'is-done';
        s4Status = 'Ditutup (Batal Sisa)';
        s4Meta = closedAtFmt ? `${escapePoHtml(closedAtFmt)} &middot; ${pct}%` : `Selesai ${pct}%`;
    } else if (statusCd === 'COMPLETED' || pct >= 100) {
        s4State = 'is-done';
        s4Status = 'Selesai (100%)';
        s4Meta = po.is_over_po ? `Realisasi ${pct}% (Over PO)` : 'Kuota terpenuhi';
    }

    const iconCheck = `<svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>`;
    const iconDot = `<svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4" fill="currentColor" stroke="none"/></svg>`;
    const iconSkip = `<svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14"/></svg>`;
    const iconWarn = `<svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01"/></svg>`;

    const getIcon = (state, num) => {
        if (state === 'is-done') return iconCheck;
        if (state === 'is-active') return iconDot;
        if (state === 'is-skipped') return iconSkip;
        if (state === 'is-revision') return iconWarn;
        return `<span class="mac-po-step-num">${num}</span>`;
    };

    const steps = [
        { num: 1, title: 'Persetujuan Atasan', state: s1State, status: s1Status, meta: s1Meta },
        { num: 2, title: 'Kirim ke Supplier', state: s2State, status: s2Status, meta: s2Meta },
        { num: 3, title: 'QC &amp; Penerimaan', state: s3State, status: s3Status, meta: s3Meta },
        { num: 4, title: 'Selesai / Penutupan', state: s4State, status: s4Status, meta: s4Meta },
    ];

    const stepsHtml = steps.map((step, idx) => {
        const nextStep = steps[idx + 1];
        const lineDone = nextStep && (step.state === 'is-done' || (step.state === 'is-skipped' && nextStep.state !== 'is-pending'));
        const connectorHtml = idx < steps.length - 1
            ? `<span class="mac-po-step-line ${lineDone ? 'is-filled' : ''}" aria-hidden="true"></span>`
            : '';

        return `
            <div class="mac-po-step ${step.state}">
                <div class="mac-po-step-head">
                    <span class="mac-po-step-circle">${getIcon(step.state, step.num)}</span>
                    ${connectorHtml}
                </div>
                <div class="mac-po-step-body">
                    <div class="mac-po-step-title">${step.title}</div>
                    <div class="mac-po-step-status tabular-nums">${step.status}</div>
                    <div class="mac-po-step-meta tabular-nums">${step.meta}</div>
                </div>
            </div>
        `;
    }).join('');

    container.innerHTML = `<div class="mac-po-progress-tracker">${stepsHtml}</div>`;
}

function renderPoDetail(po) {
    const spinner = document.getElementById('poDetailLoadingSpinner');
    const content = document.getElementById('poDetailContentBody');
    const errorBox = document.getElementById('poDetailErrorState');

    if (spinner) spinner.style.display = 'none';
    if (errorBox) errorBox.style.display = 'none';
    if (content) content.style.display = 'block';

    const formatDate = (dateStr, withTime = false) => {
        if (!dateStr) return '-';
        const d = new Date(dateStr);
        if (isNaN(d.getTime())) return String(dateStr);
        const datePart = d.toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' });
        if (!withTime) return datePart;
        const timePart = d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        return `${datePart} ${timePart}`;
    };

    const formatRp = (num) => 'Rp ' + Math.round(parseFloat(num) || 0).toLocaleString('id-ID');

    const baseUrl = (window.poConfig && window.poConfig.baseUrl) ? window.poConfig.baseUrl : '/gudang/po';
    const urls = po.urls || {};
    const perms = po.permissions || {};

    // 1. Header Nomor PO & Pills
    document.getElementById('poDetailNo').textContent = po.po_no || '-';

    const details = po.details || [];
    let totPesan = 0;
    let totTerima = 0;
    let totSisa = 0;
    let sumSubtotalItems = 0;

    details.forEach(d => {
        const pQty = parseFloat(d.pesan_qty) || 0;
        const tQty = parseFloat(d.terima_qty) || 0;
        const sQty = (typeof d.sisa_qty !== 'undefined' && d.sisa_qty !== null) ? parseFloat(d.sisa_qty) : Math.max(0, pQty - tQty);
        totPesan += pQty;
        totTerima += tQty;
        totSisa += sQty;

        const subTagihan = parseFloat(d.subtotal_tagihan) || 0;
        const subNominal = parseFloat(d.subtotal_nominal) || 0;
        const subNetto = parseFloat(d.subtotal_netto) || 0;
        const calcManual = pQty * (parseFloat(d.harga_nominal) || 0);
        sumSubtotalItems += subTagihan > 0 ? subTagihan : (subNominal > 0 ? subNominal : (subNetto > 0 ? subNetto : calcManual));
    });

    const pct = typeof po.persentase_terima !== 'undefined'
        ? parseFloat(po.persentase_terima) || 0
        : (totPesan > 0 ? Math.round((totTerima / totPesan) * 1000) / 10 : 0);

    const badge = document.getElementById('poDetailStatusBadge');
    let badgeText = po.status_cd || '-';
    let badgeBg = '#f1f5f9';
    let badgeClr = '#475569';

    if (po.status_cd === 'PENDING_APPROVAL') {
        badgeText = 'Menunggu Approval';
        badgeBg = '#fef3c7';
        badgeClr = '#b45309';
    } else if (po.status_cd === 'REVISION') {
        badgeText = 'Perlu Revisi';
        badgeBg = '#f1f5f9';
        badgeClr = '#334155';
    } else if (po.status_cd === 'REJECTED') {
        badgeText = 'Ditolak';
        badgeBg = '#fee2e2';
        badgeClr = '#b91c1c';
    } else if (po.status_cd === 'COMPLETED') {
        if (po.closed_at) {
            badgeText = `Selesai (Batal Sisa ${pct}%)`;
        } else if (po.is_over_po) {
            badgeText = `Selesai (Over PO ${pct}%)`;
        } else {
            badgeText = 'Selesai (100%)';
        }
        badgeBg = '#dcfce7';
        badgeClr = '#15803d';
    } else if (po.status_cd === 'PARTIAL') {
        badgeText = `Sebagian (${pct}%)`;
        badgeBg = '#e0f2fe';
        badgeClr = '#0369a1';
    } else if (po.status_cd === 'CLOSED') {
        badgeText = `Selesai (Batal Sisa ${pct}%)`;
        badgeBg = '#dcfce7';
        badgeClr = '#15803d';
    } else if (po.status_cd === 'APPROVED' || po.status_cd === 'OPEN') {
        badgeText = 'Disetujui';
        badgeBg = '#e0f2fe';
        badgeClr = '#0284c7';
    } else if (po.status_cd === 'DRAFT') {
        badgeText = 'Draft';
    } else if (po.status_cd === 'CANCELLED') {
        badgeText = 'Dibatalkan';
        badgeBg = '#fee2e2';
        badgeClr = '#dc2626';
    }
    badge.textContent = badgeText;
    badge.style.background = badgeBg;
    badge.style.color = badgeClr;

    // QC Badge (tanpa emoji)
    const qcBadge = document.getElementById('poDetailQcBadge');
    const qcInfo = po.qc_status_info || null;
    if (qcBadge && qcInfo && qcInfo.tested) {
        qcBadge.style.display = 'inline-flex';
        qcBadge.textContent = `${qcInfo.label} (${qcInfo.count || 0})`;
        qcBadge.style.background = qcInfo.bg || '#f1f5f9';
        qcBadge.style.color = qcInfo.color || '#334155';
        qcBadge.style.borderColor = qcInfo.border || '#cbd5e1';
    } else if (qcBadge) {
        qcBadge.style.display = 'none';
    }

    // Revisi & Retur Header Chips
    const revBadge = document.getElementById('poDetailRevBadge');
    if (revBadge) {
        if (po.is_ada_revisi && (po.total_revisi_count || 0) > 0) {
            revBadge.style.display = 'inline-flex';
            revBadge.textContent = `Rev ${po.total_revisi_count}`;
        } else {
            revBadge.style.display = 'none';
        }
    }

    const returs = po.returs || [];
    const returBadge = document.getElementById('poDetailReturBadge');
    if (returBadge) {
        if (returs.length > 0) {
            returBadge.style.display = 'inline-flex';
            returBadge.textContent = `Ada Retur (${returs.length})`;
        } else {
            returBadge.style.display = 'none';
        }
    }

    // 1b. Render Progress Tracker Bar 4-Tahap
    renderPoProgressTracker(po, totPesan, totTerima, pct);

    // 2. Operational Status Banner (CLOSED / PENDING_APPROVAL / REVISION)
    const statusBanner = document.getElementById('poDetailStatusBanner');
    if (statusBanner) {
        let bannerHtml = '';
        if (po.status_cd === 'CLOSED' || (po.closed_at && po.status_cd === 'COMPLETED')) {
            const baUrl = urls.berita_acara || `${baseUrl}/${po.po_id}/berita-acara`;
            bannerHtml = `
                <div class="mac-po-alert-banner is-success">
                    <div class="mac-po-alert-inner">
                        <div class="mac-po-alert-icon">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div>
                            <h4 class="mac-po-alert-title">Dokumen PO Telah Selesai (Sisa Kuota Dibatalkan Resmi)</h4>
                            <p class="mac-po-alert-desc">
                                Diselesaikan pada <strong>${escapePoHtml(formatDate(po.closed_at, true))}</strong> &middot; Oleh <strong>${escapePoHtml(po.closed_by || '-')}</strong>
                            </p>
                            ${po.closed_reason ? `<div class="mac-po-alert-reason"><strong>Alasan:</strong> ${escapePoHtml(po.closed_reason)}</div>` : ''}
                        </div>
                    </div>
                    <div class="mac-po-alert-actions">
                        <a href="${escapePoHtml(baUrl)}" target="_blank" class="btn-pill-outline mac-po-btn-danger-outline">
                            <span>Cetak Berita Acara</span>
                        </a>
                    </div>
                </div>
            `;
        } else if (po.status_cd === 'PENDING_APPROVAL') {
            const approverName = po.approver ? po.approver.name : 'Atasan Penyetuju';
            const approverEmail = (po.approver && po.approver.email) ? ` (${po.approver.email})` : '';
            bannerHtml = `
                <div class="mac-po-alert-banner is-warning">
                    <div class="mac-po-alert-inner">
                        <div class="mac-po-alert-icon">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div>
                            <h4 class="mac-po-alert-title">Menunggu Persetujuan Atasan</h4>
                            <p class="mac-po-alert-desc">
                                Dialamatkan kepada <strong>${escapePoHtml(approverName)}</strong>${escapePoHtml(approverEmail)} untuk verifikasi sebelum diteruskan ke supplier.
                            </p>
                        </div>
                    </div>
                </div>
            `;
        } else if (po.status_cd === 'REVISION') {
            const editUrl = urls.edit || `${baseUrl}/${po.po_id}/edit`;
            bannerHtml = `
                <div class="mac-po-alert-banner is-info">
                    <div class="mac-po-alert-inner">
                        <div class="mac-po-alert-icon">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </div>
                        <div>
                            <h4 class="mac-po-alert-title">Permintaan Revisi dari Atasan</h4>
                            <p class="mac-po-alert-desc">
                                ${po.rejected_by ? `Oleh <strong>${escapePoHtml(po.rejected_by)}</strong>` : 'Atasan meminta penyesuaian dokumen.'}
                                ${po.rejected_at ? ` &middot; ${escapePoHtml(formatDate(po.rejected_at, true))}` : ''}
                            </p>
                            ${po.reject_reason ? `<div class="mac-po-alert-reason"><strong>Catatan Revisi:</strong> ${escapePoHtml(po.reject_reason)}</div>` : ''}
                        </div>
                    </div>
                    ${perms.can_edit ? `
                        <div class="mac-po-alert-actions">
                            <a href="${escapePoHtml(editUrl)}" class="btn-pill-dark">Edit PO Sekarang</a>
                        </div>
                    ` : ''}
                </div>
            `;
        } else if (po.status_cd !== 'REJECTED' && (po.rejected_by || po.reject_reason)) {
            bannerHtml = '';
        }

        if (bannerHtml) {
            statusBanner.innerHTML = bannerHtml;
            statusBanner.style.display = 'block';
        } else {
            statusBanner.innerHTML = '';
            statusBanner.style.display = 'none';
        }
    }

    // 3. 4 KPI Cards
    const totalTagihanHdr = parseFloat(po.total_tagihan) || 0;
    const totalNominalHdr = parseFloat(po.total_nominal) || 0;
    const displayTotalPO = totalTagihanHdr > 0 ? totalTagihanHdr : (totalNominalHdr > 0 ? totalNominalHdr : sumSubtotalItems);
    const realisasiNominal = parseFloat(po.realisasi_nominal) || 0;

    document.getElementById('poDetailKpiTotal').textContent = formatRp(displayTotalPO);
    document.getElementById('poDetailKpiItems').textContent = `${details.length} item bahan · ${formatPoQty(totPesan)} kuantitas`;

    const elKpiRealisasi = document.getElementById('poDetailKpiRealisasi');
    elKpiRealisasi.textContent = formatRp(realisasiNominal);
    elKpiRealisasi.classList.toggle('is-emerald', pct >= 100);

    const elPct = document.getElementById('poDetailPctText');
    elPct.textContent = `${pct}%`;
    const elBar = document.getElementById('poDetailProgressBar');
    elBar.style.width = `${Math.min(100, pct)}%`;
    elBar.classList.toggle('is-emerald', pct >= 100);
    document.getElementById('poDetailQtyTerima').textContent = formatPoQty(totTerima);

    const elSisaLabel = document.getElementById('poDetailKpiSisaLabel');
    const elSisaVal = document.getElementById('poDetailQtySisa');
    const elSisaSub = document.getElementById('poDetailKpiSisaSub');
    elSisaLabel.textContent = po.closed_at ? 'Sisa Batal Resmi' : 'Sisa Belum Tiba';
    elSisaVal.textContent = formatPoQty(totSisa);
    elSisaVal.classList.remove('is-rose', 'is-amber', 'is-emerald');
    if (po.closed_at) {
        elSisaVal.classList.add('is-rose');
        elSisaSub.textContent = 'Arsip ditutup · Kuota dibatalkan';
    } else if (totSisa > 0) {
        elSisaVal.classList.add('is-amber');
        elSisaSub.textContent = 'Menunggu pengiriman supplier';
    } else {
        elSisaVal.classList.add('is-emerald');
        elSisaSub.textContent = 'Lengkap seluruhnya (100%)';
    }

    document.getElementById('poDetailKpiTgl').textContent = formatDate(po.po_tgl);
    document.getElementById('poDetailKpiEta').textContent = formatDate(po.tgl_estimasi_datang);
    const elLateEta = document.getElementById('poDetailLateEtaBadge');
    if (elLateEta) {
        elLateEta.style.display = po.is_late_eta ? 'inline-flex' : 'none';
    }

    // 4. Grid Informasi Utama (2x2)
    const sup = po.supplier || {};
    const topText = po.term_of_payment || (sup.top_hari ? `Tempo ${sup.top_hari} Hari (Transfer)` : 'Transfer');
    document.getElementById('poDetailSupplierNm').textContent = sup.supplier_nm || '-';
    document.getElementById('poDetailSupplierCd').textContent = sup.supplier_cd || '';
    document.getElementById('poDetailSupplierAlamat').textContent = sup.alamat_txt || sup.alamat || '-';
    document.getElementById('poDetailSupplierKontak').textContent = sup.kontak_no || sup.telepon || sup.telepon_no || '-';
    document.getElementById('poDetailTopHeader').textContent = topText;

    const gdg = po.gudang || {};
    document.getElementById('poDetailGudangNm').textContent = gdg.gudang_nm || '-';
    document.getElementById('poDetailGudangCd').textContent = gdg.gudang_cd || '';
    document.getElementById('poDetailGudangAlamat').textContent = gdg.alamat_txt || gdg.alamat || '-';

    document.getElementById('poDetailTgl').textContent = formatDate(po.po_tgl);
    document.getElementById('poDetailEta').textContent = formatDate(po.tgl_estimasi_datang);
    const creatorDisplay = po.creator_name || (po.created_by == 1 ? 'Super Administrator' : po.created_by) || 'SYSTEM';
    document.getElementById('poDetailCreatedBy').textContent = creatorDisplay;

    const revRow = document.getElementById('poDetailRevisiRow');
    const revText = document.getElementById('poDetailRevisiText');
    if (revRow && revText) {
        if (po.is_ada_revisi || (po.total_revisi_count && po.total_revisi_count > 0)) {
            revRow.style.display = 'flex';
            revText.textContent = `${po.total_revisi_count} kali (${po.terakhir_direvisi_by || 'Operator'})`;
        } else {
            revRow.style.display = 'none';
        }
    }

    const approverNm = po.approved_by || (po.approver ? po.approver.name : '-');
    document.getElementById('poDetailApproverNm').textContent = approverNm;
    document.getElementById('poDetailApprovedAt').textContent = po.approved_at ? formatDate(po.approved_at, true) : (po.status_cd === 'REJECTED' ? 'Ditolak' : '-');

    const elEmailStatus = document.getElementById('poDetailEmailSupplierStatus');
    const elEmailTargetRow = document.getElementById('poDetailEmailSupplierTargetRow');
    const elEmailTarget = document.getElementById('poDetailEmailSupplierTarget');
    if (elEmailStatus) {
        if (po.is_sent_to_supplier || po.sent_to_supplier_at) {
            elEmailStatus.innerHTML = '<span class="mac-po-badge mac-po-badge-success">Terkirim</span>';
            if (elEmailTargetRow && elEmailTarget && po.supplier_email_sent) {
                elEmailTargetRow.style.display = 'flex';
                elEmailTarget.textContent = po.supplier_email_sent;
            } else if (elEmailTargetRow) {
                elEmailTargetRow.style.display = 'none';
            }
        } else {
            elEmailStatus.innerHTML = '<span class="mac-po-badge">Belum Dikirim</span>';
            if (elEmailTargetRow) elEmailTargetRow.style.display = 'none';
        }
    }

    // 5. Hitung Retur Qty per Item (setara show.blade.php)
    const returQtyByPodtl = {};
    const returQtyByBarangFallback = {};
    returs.forEach(r => {
        (r.details || []).forEach(rd => {
            const q = parseFloat(rd.retur_qty) || 0;
            if (q <= 0) return;
            if (rd.podtl_id) {
                returQtyByPodtl[rd.podtl_id] = (returQtyByPodtl[rd.podtl_id] || 0) + q;
            } else if (rd.barang_id) {
                returQtyByBarangFallback[rd.barang_id] = (returQtyByBarangFallback[rd.barang_id] || 0) + q;
            }
        });
    });

    // Header Sisa Column
    const thSisa = document.getElementById('poDetailThSisa');
    if (thSisa) thSisa.textContent = po.closed_at ? 'Sisa Batal' : 'Sisa';

    // 6. Tabel Rincian Item (8 Kolom Setara show.blade.php)
    const allTaxes = new Set();
    let maxTaxRate = 0;
    const tbody = document.getElementById('poDetailItemsTbody');
    tbody.innerHTML = '';

    details.forEach((d, idx) => {
        const brg = d.barang || {};
        const satuan = brg.satuan_dasar ? (brg.satuan_dasar.satuan_cd || brg.satuan_dasar.satuan_nm) : '-';
        const pQty = parseFloat(d.pesan_qty) || 0;
        const tQty = parseFloat(d.terima_qty) || 0;
        const sQty = (typeof d.sisa_qty !== 'undefined' && d.sisa_qty !== null) ? parseFloat(d.sisa_qty) : Math.max(0, pQty - tQty);

        const hargaNominal = parseFloat(d.harga_nominal) || 0;
        const diskonPct = parseFloat(d.diskon_persen) || 0;
        let diskonUnit = parseFloat(d.diskon_nominal) || 0;
        if (diskonUnit <= 0 && diskonPct > 0) {
            diskonUnit = hargaNominal * (diskonPct / 100);
        }
        const diskonRowNominal = pQty * diskonUnit;
        const potNom = parseFloat(d.potongan_nominal) || 0;

        const subTagihan = parseFloat(d.subtotal_tagihan) || 0;
        const subNominal = parseFloat(d.subtotal_nominal) || 0;
        const subNetto = parseFloat(d.subtotal_netto) || 0;
        const calcManual = pQty * hargaNominal;
        const subtotalRow = subTagihan > 0 ? subTagihan : (subNominal > 0 ? subNominal : (subNetto > 0 ? subNetto : calcManual));

        const discParts = [];
        if (diskonPct > 0 || diskonRowNominal > 0) {
            const pctStr = diskonPct > 0 ? ` ${diskonPct.toLocaleString('id-ID', { maximumFractionDigits: 2 })}%` : '';
            const nomStr = diskonRowNominal > 0 ? ` (-${formatRp(diskonRowNominal)})` : '';
            discParts.push(`Disk.${pctStr}${nomStr}`);
        }
        if (potNom > 0) discParts.push(`Pot. -${formatRp(potNom)}`);
        const discSubHtml = discParts.length > 0 ? `<div class="mac-po-price-sub">${discParts.join(' &middot; ')}</div>` : '';

        const pjk = d.pajak || {};
        const isPpnFallback = d.ppn_tipe === 'PPN_11';
        const taxRate = parseFloat(pjk.tarif_persen) || parseFloat(d.ppn_persen) || (isPpnFallback ? 11 : 0);
        if (taxRate > maxTaxRate) maxTaxRate = taxRate;
        const isPotongRow = pjk.sifat_pajak === 'POTONG';

        let taxCode = d.tax_short_label || pjk.pajak_cd || d.ppn_tipe || (isPpnFallback ? 'PPN 11%' : '');
        if (taxCode) allTaxes.add(taxCode);

        const taxInc = (typeof d.is_harga_termasuk_pajak !== 'undefined' && d.is_harga_termasuk_pajak !== null)
            ? Boolean(d.is_harga_termasuk_pajak)
            : Boolean(po.is_harga_termasuk_pajak);

        let taxPillHtml = '<span class="mac-po-qty-val is-sisa-muted">-</span>';
        if (taxRate > 0) {
            const pillCls = isPotongRow ? 'is-potong' : (taxInc ? 'is-inc' : '');
            const suffix = isPotongRow ? 'Potong' : (taxInc ? 'Inc' : 'Exc');
            taxPillHtml = `<span class="mac-po-tax-pill ${pillCls}" title="${escapePoHtml(pjk.pajak_nm || taxCode)}">${escapePoHtml(taxCode)} &middot; ${suffix}</span>`;
        }

        let itemReturQty = returQtyByPodtl[d.podtl_id] || 0;
        if (d.barang_id && returQtyByBarangFallback[d.barang_id]) {
            itemReturQty += returQtyByBarangFallback[d.barang_id];
            delete returQtyByBarangFallback[d.barang_id];
        }

        const isOver = Boolean(d.is_over_po) || (pQty > 0 && tQty > pQty);
        const overQty = typeof d.over_qty !== 'undefined' ? (parseFloat(d.over_qty) || 0) : Math.max(0, tQty - pQty);

        let sisaHtml = '';
        if (po.closed_at && sQty > 0) {
            sisaHtml = `
                <span class="mac-po-qty-val is-sisa-rose">${formatPoQty(sQty)}</span>
                <span class="mac-po-qty-unit">${escapePoHtml(satuan)}</span>
                <div><span class="mac-po-badge mac-po-badge-danger mac-po-badge-sm">Batal</span></div>
            `;
        } else {
            const sisaCls = sQty > 0 ? 'is-sisa-amber' : 'is-sisa-muted';
            sisaHtml = `
                <span class="mac-po-qty-val ${sisaCls}">${formatPoQty(sQty)}</span>
                <span class="mac-po-qty-unit">${escapePoHtml(satuan)}</span>
            `;
        }

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="col-no">${idx + 1}</td>
            <td>
                <span class="mac-po-item-name">${escapePoHtml(brg.barang_nm || '-')}</span>
                <span class="mac-po-item-code">${escapePoHtml(brg.barang_cd || '-')}</span>
            </td>
            <td class="col-right tabular-nums">
                <span class="mac-po-qty-val">${formatPoQty(pQty)}</span>
                <span class="mac-po-qty-unit">${escapePoHtml(satuan)}</span>
            </td>
            <td class="col-right tabular-nums">
                <span class="mac-po-qty-val is-received">${formatPoQty(tQty)}</span>
                <span class="mac-po-qty-unit">${escapePoHtml(satuan)}</span>
                ${isOver && overQty > 0 ? `<div><span class="mac-po-badge mac-po-badge-info mac-po-badge-sm">Over +${formatPoQty(overQty)}</span></div>` : ''}
                ${itemReturQty > 0 ? `<div class="mac-po-qty-retur-sub">Diretur: -${formatPoQty(itemReturQty)} ${escapePoHtml(satuan)}</div>` : ''}
            </td>
            <td class="col-right tabular-nums">${sisaHtml}</td>
            <td class="col-right tabular-nums">
                <div class="mac-po-qty-val">${formatRp(hargaNominal)}</div>
                ${discSubHtml}
            </td>
            <td class="col-center">${taxPillHtml}</td>
            <td class="col-right mac-po-subtotal-val tabular-nums">${formatRp(subtotalRow)}</td>
        `;
        tbody.appendChild(tr);
    });

    if (details.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align: center; padding: 2rem 1rem; color: #94a3b8;">Tidak ada rincian bahan dalam PO ini.</td></tr>';
    }

    const badgeTable = document.getElementById('poDetailTableBadgeCount');
    if (badgeTable) badgeTable.textContent = `${details.length} Item`;
    const countInfo = document.getElementById('poDetailItemCountInfo');
    if (countInfo) countInfo.textContent = `Menampilkan ${details.length} komoditas pesanan`;

    // 7. Rekap Finansial & Pajak (Selaras show.blade.php)
    const firstTaxItem = details.find(d => d.pajak || d.ppn_tipe);
    const hasPotongGlobal = firstTaxItem
        ? (firstTaxItem.pajak && firstTaxItem.pajak.sifat_pajak === 'POTONG')
        : details.some(d => d.pajak && d.pajak.sifat_pajak === 'POTONG');

    let taxCdGlobal = firstTaxItem
        ? (firstTaxItem.tax_short_label || (firstTaxItem.pajak && firstTaxItem.pajak.pajak_cd) || firstTaxItem.ppn_tipe || 'Pajak')
        : 'Pajak';

    let calcSubtotalBruto = parseFloat(po.subtotal_bruto) || 0;
    if (calcSubtotalBruto <= 0) {
        calcSubtotalBruto = details.reduce((acc, d) => acc + ((parseFloat(d.pesan_qty) || 0) * (parseFloat(d.harga_nominal) || 0)), 0);
    }
    if (calcSubtotalBruto <= 0 && displayTotalPO > 0) {
        calcSubtotalBruto = displayTotalPO;
    }

    let calcDiskonItem = parseFloat(po.diskon_total) || 0;
    if (calcDiskonItem <= 0) {
        calcDiskonItem = details.reduce((acc, d) => {
            const q = parseFloat(d.pesan_qty) || 0;
            const h = parseFloat(d.harga_nominal) || 0;
            const pct = parseFloat(d.diskon_persen) || 0;
            let u = parseFloat(d.diskon_nominal) || 0;
            if (u <= 0 && pct > 0) u = h * (pct / 100);
            return acc + (q * u);
        }, 0);
    }

    let calcPotongan = parseFloat(po.potongan_nominal) || 0;
    if (calcPotongan <= 0) {
        calcPotongan = details.reduce((acc, d) => acc + (parseFloat(d.potongan_nominal) || 0), 0);
    }

    const totalDiskonPo = parseFloat(po.total_diskon) || (calcDiskonItem + calcPotongan);
    const uniquePcts = [...new Set(details.map(d => Math.round((parseFloat(d.diskon_persen) || 0) * 100) / 100))];
    const uniformDiscPct = (uniquePcts.length === 1 && uniquePcts[0] > 0) ? uniquePcts[0] : null;

    const calcDpp = parseFloat(po.dpp_nominal) > 0
        ? parseFloat(po.dpp_nominal)
        : Math.max(0, calcSubtotalBruto - calcDiskonItem - calcPotongan);

    const formatPct = (val) => {
        const num = parseFloat(val) || 0;
        return num.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
    };

    const ppnPersen = parseFloat(po.ppn_persen) || 0;
    const calcPpn = parseFloat(po.ppn_nominal) || 0;
    const pphPersen = parseFloat(po.pph_persen) || 0;
    const calcPph = parseFloat(po.pph_nominal) || 0;
    const pphLabel = po.pph_label || 'PPh';

    const hasPpn = (calcPpn > 0 || ppnPersen > 0);
    const hasPph = (calcPph > 0 || pphPersen > 0);

    let grandTotalTagihan = totalTagihanHdr > 0
        ? totalTagihanHdr
        : (totalNominalHdr > 0 ? totalNominalHdr : Math.max(0, calcDpp + (po.is_harga_termasuk_pajak ? 0 : calcPpn) - calcPph));
    if (grandTotalTagihan <= 0 && displayTotalPO > 0) {
        grandTotalTagihan = displayTotalPO;
    }

    const brutoRow = document.getElementById('poDetailSubtotalBrutoRow');
    if (brutoRow) brutoRow.style.display = totalDiskonPo > 0 ? 'flex' : 'none';
    document.getElementById('poDetailSubtotalBruto').textContent = formatRp(calcSubtotalBruto);

    const diskonRow = document.getElementById('poDetailDiskonRow');
    if (diskonRow) diskonRow.style.display = calcDiskonItem > 0 ? 'flex' : 'none';
    const elDiskonLabel = document.getElementById('poDetailDiskonLabel');
    if (elDiskonLabel) elDiskonLabel.textContent = uniformDiscPct ? `Diskon (${formatPct(uniformDiscPct)}%)` : 'Diskon';
    document.getElementById('poDetailDiskon').textContent = `- ${formatRp(calcDiskonItem)}`;

    const elDiskonNote = document.getElementById('poDetailDiskonPercentNote');
    if (elDiskonNote) {
        elDiskonNote.textContent = (!uniformDiscPct && calcSubtotalBruto > 0 && calcDiskonItem > 0)
            ? `(Akumulasi ~${Math.round((calcDiskonItem / calcSubtotalBruto) * 100)}%)`
            : '';
    }

    const potonganRow = document.getElementById('poDetailPotonganRow');
    if (potonganRow) potonganRow.style.display = calcPotongan > 0 ? 'flex' : 'none';
    document.getElementById('poDetailPotongan').textContent = `- ${formatRp(calcPotongan)}`;

    const elDppLabel = document.getElementById('poDetailDppLabel');
    if (elDppLabel) elDppLabel.textContent = totalDiskonPo > 0 ? 'Total (DPP)' : 'Total (DPP)';
    document.getElementById('poDetailDpp').textContent = formatRp(calcDpp);

    const elPpnRow = document.getElementById('poDetailPpnRow');
    const elPpnLabel = document.getElementById('poDetailPpnLabel');
    const elPpnSubNote = document.getElementById('poDetailPpnSubNote');
    const elPpn = document.getElementById('poDetailPpn');

    const elPphRow = document.getElementById('poDetailPphRow');
    const elPphLabel = document.getElementById('poDetailPphLabel');
    const elPphSubNote = document.getElementById('poDetailPphSubNote');
    const elPph = document.getElementById('poDetailPph');

    const elNoTaxRow = document.getElementById('poDetailNoTaxRow');

    if (elPpnRow) {
        elPpnRow.style.display = hasPpn ? 'flex' : 'none';
        if (hasPpn) {
            if (elPpnLabel) elPpnLabel.textContent = `PPN (${formatPct(ppnPersen)}%)`;
            if (elPpnSubNote) elPpnSubNote.textContent = po.is_harga_termasuk_pajak ? 'Termasuk dalam harga satuan' : 'Eksklusif (ditambahkan ke DPP)';
            if (elPpn) elPpn.textContent = po.is_harga_termasuk_pajak ? formatRp(calcPpn) : `+ ${formatRp(calcPpn)}`;
        }
    }

    if (elPphRow) {
        elPphRow.style.display = hasPph ? 'flex' : 'none';
        if (hasPph) {
            if (elPphLabel) elPphLabel.textContent = `${pphLabel} (${formatPct(pphPersen)}%)`;
            if (elPphSubNote) elPphSubNote.textContent = 'Pemotongan pajak penghasilan';
            if (elPph) elPph.textContent = `- ${formatRp(calcPph)}`;
        }
    }

    if (elNoTaxRow) {
        elNoTaxRow.style.display = (!hasPpn && !hasPph) ? 'flex' : 'none';
    }

    const taxSummaryParts = [];
    if (hasPpn) taxSummaryParts.push(`PPN (${formatPct(ppnPersen)}%)`);
    if (hasPph) taxSummaryParts.push(`${pphLabel} (${formatPct(pphPersen)}%)`);
    const taxNameCombined = taxSummaryParts.length > 0 ? taxSummaryParts.join(' + ') : (allTaxes.size > 0 ? Array.from(allTaxes).join(', ') : 'Tanpa Pajak');

    let taxTreatmentText = 'Tanpa Pajak';
    if (hasPpn && hasPph) {
        taxTreatmentText = po.is_harga_termasuk_pajak ? 'PPN Termasuk + Potong PPh' : 'PPN Eksklusif + Potong PPh';
    } else if (hasPpn) {
        taxTreatmentText = po.is_harga_termasuk_pajak ? 'Harga Termasuk PPN (Include)' : 'Harga Belum Termasuk PPN (Exclude)';
    } else if (hasPph) {
        taxTreatmentText = `Pemotongan Pajak (${pphLabel})`;
    }

    const rateParts = [];
    if (hasPpn) rateParts.push(`PPN ${formatPct(ppnPersen)}%`);
    if (hasPph) rateParts.push(`${pphLabel} -${formatPct(pphPersen)}%`);

    document.getElementById('poDetailTaxTreatment').textContent = taxTreatmentText;
    document.getElementById('poDetailTaxName').textContent = taxNameCombined;
    document.getElementById('poDetailTaxRate').textContent = rateParts.length > 0 ? rateParts.join(' · ') : '0% (Non-Pajak)';

    const elTaxSchemeHeader = document.getElementById('poDetailTaxSchemeHeader');
    if (elTaxSchemeHeader) {
        if (hasPpn && hasPph) {
            elTaxSchemeHeader.textContent = `${taxNameCombined}`;
            elTaxSchemeHeader.style.color = '#0f172a';
        } else if (hasPph) {
            elTaxSchemeHeader.textContent = `Potongan ${pphLabel} (${formatPct(pphPersen)}%)`;
            elTaxSchemeHeader.style.color = '#dc2626';
        } else if (hasPpn) {
            elTaxSchemeHeader.textContent = po.is_harga_termasuk_pajak ? `Include PPN (${formatPct(ppnPersen)}%)` : `Exclude PPN (${formatPct(ppnPersen)}%)`;
            elTaxSchemeHeader.style.color = '#0f172a';
        } else {
            elTaxSchemeHeader.textContent = 'Tanpa Pajak';
            elTaxSchemeHeader.style.color = '#64748b';
        }
    }

    document.getElementById('poDetailTopVal').textContent = topText;
    document.getElementById('poDetailTotalTagihan').textContent = formatRp(grandTotalTagihan);

    // Catatan & Remark terpisah (selaras show.blade.php)
    const elCatatan = document.getElementById('poDetailCatatan');
    const elRemark = document.getElementById('poDetailRemark');
    if (elCatatan) {
        if (po.catatan_txt) {
            elCatatan.textContent = po.catatan_txt;
        } else if (po.tgl_estimasi_datang) {
            elCatatan.textContent = `*Mohon dikirim tanggal ${formatDate(po.tgl_estimasi_datang)}`;
        } else {
            elCatatan.textContent = 'Tidak ada catatan khusus.';
        }
    }
    if (elRemark) {
        elRemark.textContent = po.remark_txt || '-';
    }

    // 8. TAB 1: KEDATANGAN GRN
    const penerimaan = po.penerimaan || [];
    const grnCountEl = document.getElementById('poDetailGrnCount');
    if (grnCountEl) grnCountEl.textContent = penerimaan.length;

    const grnList = document.getElementById('poDetailGrnList');
    if (penerimaan.length > 0) {
        const etaDate = po.tgl_estimasi_datang ? new Date(po.tgl_estimasi_datang) : null;
        if (etaDate) etaDate.setHours(0, 0, 0, 0);

        const rowsHtml = penerimaan.map(grn => {
            const tglTiba = grn.terima_tgl ? new Date(grn.terima_tgl) : null;
            if (tglTiba) tglTiba.setHours(0, 0, 0, 0);

            let ketepatanHtml = '<span class="mac-po-qty-val is-sisa-muted">-</span>';
            if (etaDate && tglTiba && !isNaN(etaDate.getTime()) && !isNaN(tglTiba.getTime())) {
                if (tglTiba < etaDate) {
                    ketepatanHtml = '<span class="mac-po-badge mac-po-badge-success">Lebih Cepat</span>';
                } else if (tglTiba.getTime() === etaDate.getTime()) {
                    ketepatanHtml = '<span class="mac-po-badge mac-po-badge-info">Tepat Waktu</span>';
                } else {
                    ketepatanHtml = '<span class="mac-po-badge mac-po-badge-danger">Terlambat</span>';
                }
            }

            const grnUrl = grn.show_url || `/gudang/terima/${grn.terima_id}`;
            const gdgNm = (grn.gudang && grn.gudang.gudang_nm) ? grn.gudang.gudang_nm : '-';

            return `
                <tr>
                    <td><a href="${escapePoHtml(grnUrl)}" class="mac-po-link-code">${escapePoHtml(grn.terima_no || '-')}</a></td>
                    <td class="tabular-nums">${escapePoHtml(formatDate(grn.terima_tgl))}</td>
                    <td>${ketepatanHtml}</td>
                    <td>${escapePoHtml(gdgNm)}</td>
                    <td><span class="mac-po-badge mac-po-badge-success">Diterima Fisik</span></td>
                    <td class="col-right">
                        <a href="${escapePoHtml(grnUrl)}" class="mac-po-btn-table">Lihat SJ</a>
                    </td>
                </tr>
            `;
        }).join('');

        grnList.innerHTML = `
            <div class="mac-po-table-scroll">
                <table class="mac-po-table">
                    <thead>
                        <tr>
                            <th>No. Penerimaan</th>
                            <th>Tanggal Tiba</th>
                            <th>Ketepatan Jadwal</th>
                            <th>Gudang Masuk</th>
                            <th>Status</th>
                            <th class="col-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>${rowsHtml}</tbody>
                </table>
            </div>
        `;
    } else {
        grnList.innerHTML = `
            <div class="mac-po-empty-compact">
                <strong>Belum ada riwayat kedatangan barang</strong>
                Penerimaan barang fisik akan tercatat di sini saat armada tiba dan diproses.
            </div>
        `;
    }

    // 9. TAB 2: UJI MUTU QC INBOUND
    const qcList = po.qc_inbound || [];
    const qcCountEl = document.getElementById('poDetailQcCount');
    if (qcCountEl) qcCountEl.textContent = qcList.length;

    const qcListEl = document.getElementById('poDetailQcList');
    if (qcList.length > 0) {
        const qcRowsHtml = qcList.map(qc => {
            const firstDtl = (qc.details && qc.details.length > 0) ? qc.details[0] : {};
            const bruto = qc.bruto_qty !== undefined
                ? (parseFloat(qc.bruto_qty) || 0)
                : ((qc.details || []).reduce((acc, d) => acc + (parseFloat(d.qty_timbang_gross) || 0), 0) || parseFloat(qc.jumlah_di_pabrik) || parseFloat(qc.jumlah_surat_jalan) || 0);
            const reject = qc.reject_qty !== undefined
                ? (parseFloat(qc.reject_qty) || 0)
                : (qc.details || []).reduce((acc, d) => acc + (parseFloat(d.qty_reject) || 0), 0);
            const netto = qc.netto_lolos !== undefined
                ? (parseFloat(qc.netto_lolos) || 0)
                : (qc.details || []).reduce((acc, d) => acc + (parseFloat(d.qty_netto_lolos) || 0), 0);
            const satuanNm = qc.satuan
                || ((firstDtl.barang && firstDtl.barang.satuan_dasar)
                    ? (firstDtl.barang.satuan_dasar.satuan_cd || firstDtl.barang.satuan_dasar.satuan_nm)
                    : 'KG');
            const komoditasNm = (firstDtl.barang && firstDtl.barang.barang_nm) ? firstDtl.barang.barang_nm : (qc.nama_jenis || '-');

            const statusQc = String(qc.keputusan_mutu || qc.status_qc || '').toUpperCase();
            let statusMutuBadge = '<span class="mac-po-badge mac-po-badge-success">Lulus Uji Mutu</span>';
            if (['DITOLAK_TOTAL', 'DITOLAK', 'REJECT', 'REJECTED'].includes(statusQc)) {
                statusMutuBadge = '<span class="mac-po-badge mac-po-badge-danger">Ditolak QC</span>';
            } else if (['DITERIMA_PARSIAL', 'DITOLAK_PARSIAL', 'PARTIAL', 'SEBAGIAN', 'REJECT_PARTIAL'].includes(statusQc)) {
                statusMutuBadge = '<span class="mac-po-badge mac-po-badge-warning">Lolos Bersyarat</span>';
            } else if (statusQc === 'HOLD') {
                statusMutuBadge = '<span class="mac-po-badge mac-po-badge-warning">Hold QC</span>';
            } else if (statusQc === 'DRAFT') {
                statusMutuBadge = '<span class="mac-po-badge">Sedang Diuji</span>';
            }

            const alasanReject = String(qc.alasan_reject || qc.catatan_qc || qc.catatan_umum || '').trim();
            const shortAlasan = alasanReject.length > 65 ? `${alasanReject.slice(0, 62)}...` : alasanReject;

            const rejectHtml = reject > 0
                ? `<span class="mac-po-badge mac-po-badge-danger tabular-nums">Reject: ${formatPoQty(reject)} ${escapePoHtml(satuanNm)}</span>`
                    + (shortAlasan ? `<div class="mac-po-cell-sub mac-po-reject-note" title="${escapePoHtml(alasanReject)}">${escapePoHtml(shortAlasan)}</div>` : '')
                : (['DITOLAK_TOTAL', 'DITOLAK', 'REJECT', 'REJECTED'].includes(statusQc) && shortAlasan
                    ? `<span class="mac-po-badge mac-po-badge-danger">Ditolak</span><div class="mac-po-cell-sub mac-po-reject-note" title="${escapePoHtml(alasanReject)}">${escapePoHtml(shortAlasan)}</div>`
                    : '<span class="mac-po-muted">-</span>');

            const komoditasSubHtml = bruto > 0
                ? `<div class="mac-po-cell-sub tabular-nums">Datang: ${formatPoQty(bruto)} ${escapePoHtml(satuanNm)}</div>`
                : '';

            const nettoClass = netto > 0 ? 'mac-po-qty-val is-received' : 'mac-po-qty-val is-sisa-muted';

            const hasilQcHtml = `
                <div class="tabular-nums">
                    <span class="${nettoClass}">${formatPoQty(netto)}</span>
                    <span class="mac-po-qty-unit">${escapePoHtml(satuanNm)}</span>
                </div>
                ${reject > 0 ? `<div class="mac-po-qc-reject-wrap">${rejectHtml}</div>` : (['DITOLAK_TOTAL', 'DITOLAK', 'REJECT', 'REJECTED'].includes(statusQc) && shortAlasan ? `<div class="mac-po-qc-reject-wrap">${rejectHtml}</div>` : '')}
            `;

            let statusGrnBadge = '<span class="mac-po-badge">Menunggu GRN</span>';
            if (qc.terima) {
                statusGrnBadge = '<span class="mac-po-badge mac-po-badge-info">Sudah GRN</span>';
            } else if (['DITOLAK_TOTAL', 'DITOLAK', 'REJECT', 'REJECTED'].includes(statusQc)) {
                statusGrnBadge = '<span class="mac-po-badge">Tidak Ada GRN</span>';
            }

            const qcShowUrl = qc.show_url || `/qc/inbound/${qc.qc_id}`;
            const qcHaccpUrl = qc.haccp_url || `/gudang/qc/${qc.qc_id}/haccp-cetak`;

            return `
                <tr>
                    <td>
                        <a href="${escapePoHtml(qcShowUrl)}" class="mac-po-link-code">${escapePoHtml(qc.qc_no || '-')}</a>
                        <div class="mac-po-cell-sub tabular-nums">${escapePoHtml(formatDate(qc.tgl_periksa, true))}</div>
                    </td>
                    <td>
                        <span class="mac-po-item-name">${escapePoHtml(qc.plat_nomor_truk || '-')}</span>
                        <span class="mac-po-cell-sub">${escapePoHtml(qc.sopir_nama || 'Sopir -')}</span>
                    </td>
                    <td>
                        <span class="mac-po-item-name">${escapePoHtml(komoditasNm)}</span>
                        ${komoditasSubHtml}
                    </td>
                    <td class="col-right">${hasilQcHtml}</td>
                    <td class="col-center">${statusMutuBadge}</td>
                    <td class="col-center">${statusGrnBadge}</td>
                    <td class="col-right">
                        <div class="mac-po-qc-actions">
                            <a href="${escapePoHtml(qcShowUrl)}" class="mac-po-btn-table">Detail</a>
                            <a href="${escapePoHtml(qcHaccpUrl)}" target="_blank" class="mac-po-btn-table">HACCP</a>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');

        qcListEl.innerHTML = `
            <div class="mac-po-table-scroll">
                <table class="mac-po-table mac-po-table-qc">
                    <thead>
                        <tr>
                            <th>No. Tiket QC</th>
                            <th>Armada &amp; Supir</th>
                            <th>Komoditas</th>
                            <th class="col-right">Netto / Reject</th>
                            <th class="col-center">Keputusan Mutu</th>
                            <th class="col-center">Status GRN</th>
                            <th class="col-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>${qcRowsHtml}</tbody>
                </table>
            </div>
        `;
    } else {
        qcListEl.innerHTML = `
            <div class="mac-po-empty-compact">
                <strong>Belum ada inspeksi mutu QC</strong>
                Rekaman uji mutu dan refraksi kadar air otomatis muncul saat truk tiba dan diuji di lapangan.
            </div>
        `;
    }

    // 10. TAB 3: RIWAYAT REVISI
    const revisiLogs = po.revisi_log || po.revisiLog || [];
    const revisiCountEl = document.getElementById('poDetailRevisiCount');
    if (revisiCountEl) revisiCountEl.textContent = revisiLogs.length;

    const revisiListEl = document.getElementById('poDetailRevisiList');
    if (revisiLogs.length > 0) {
        const revRowsHtml = revisiLogs.map(log => {
            const diffs = log.perubahan_json || [];
            let diffHtml = '';
            if (Array.isArray(diffs) && diffs.length > 0) {
                diffHtml = `<div class="mac-po-rev-list">${diffs.map(df => `
                    <div class="mac-po-rev-item">
                        <span class="mac-po-rev-label">${escapePoHtml(df.label || df.field || 'Field')}</span>
                        <div class="mac-po-rev-diff">
                            <span class="mac-po-rev-old">${escapePoHtml(df.sebelum ?? '-')}</span>
                            <span>&rarr;</span>
                            <span class="mac-po-rev-new">${escapePoHtml(df.sesudah ?? '-')}</span>
                        </div>
                    </div>
                `).join('')}</div>`;
            } else {
                diffHtml = `<span class="mac-po-cell-sub">${escapePoHtml(log.ringkasan_perubahan || '-')}</span>`;
            }

            return `
                <tr>
                    <td class="col-top">
                        <span class="mac-po-badge mac-po-badge-info">${escapePoHtml(log.revisi_no || 'REV')}</span>
                        <div class="mac-po-cell-sub tabular-nums">${escapePoHtml(formatDate(log.revisi_tgl, true))} WIB</div>
                    </td>
                    <td class="col-top">
                        <span class="mac-po-item-name">${escapePoHtml(log.user_nama || 'SYSTEM')}</span>
                        <span class="mac-po-cell-sub">${escapePoHtml(log.user_role || 'Operator')}</span>
                    </td>
                    <td class="col-top">
                        <span class="mac-po-badge">${escapePoHtml((log.kategori_perubahan || 'KOMPREHENSIF').replace(/_/g, ' '))}</span>
                    </td>
                    <td class="col-top">
                        ${log.alasan_edit ? `<div class="mac-po-rev-reason">Alasan: ${escapePoHtml(log.alasan_edit)}</div>` : ''}
                        ${diffHtml}
                    </td>
                </tr>
            `;
        }).join('');

        revisiListEl.innerHTML = `
            <div class="mac-po-table-scroll">
                <table class="mac-po-table">
                    <thead>
                        <tr>
                            <th>Versi &amp; Waktu</th>
                            <th>Diedit Oleh</th>
                            <th>Kategori</th>
                            <th>Rincian Perubahan</th>
                        </tr>
                    </thead>
                    <tbody>${revRowsHtml}</tbody>
                </table>
            </div>
        `;
    } else {
        revisiListEl.innerHTML = `
            <div class="mac-po-empty-compact">
                <strong>Dokumen masih versi orisinal</strong>
                PO ini belum pernah mengalami perubahan data sejak pertama kali diterbitkan.
            </div>
        `;
    }

    // 11. TAB 4: RETUR PEMBELIAN (SETARA SHOW.BLADE.PHP)
    const returCountEl = document.getElementById('poDetailReturCount');
    if (returCountEl) returCountEl.textContent = returs.length;

    const returListEl = document.getElementById('poDetailReturList');
    if (returListEl) {
        if (returs.length > 0) {
            const returRowsHtml = returs.map(r => {
                const returUrl = r.show_url || `/gudang/retur/${r.retur_id}`;
                const noReturHtml = perms.can_view_retur
                    ? `<a href="${escapePoHtml(returUrl)}" class="mac-po-link-code">${escapePoHtml(r.retur_no || '-')}</a>`
                    : `<span class="mac-po-item-name">${escapePoHtml(r.retur_no || '-')}</span>`;

                const replaceCode = String(r.replace_status || 'PENDING').toUpperCase();
                let replaceText = 'Menunggu Pengganti';
                if (replaceCode === 'COMPLETED') replaceText = 'Pengganti Lengkap';
                else if (replaceCode === 'PARTIAL') replaceText = 'Pengganti Sebagian';

                const grnPenggantiList = r.terima_pengganti || r.terimaPengganti || [];
                const grnLinksHtml = (r.tindakan_cd === 'REPLACE' && grnPenggantiList.length > 0)
                    ? `<div class="mac-po-retur-grn-links">${grnPenggantiList.map(g => {
                        const gUrl = g.show_url || `/gudang/terima/${g.terima_id}`;
                        return `<a href="${escapePoHtml(gUrl)}" class="mac-po-retur-grn-link" title="Lihat GRN Pengganti">GRN: ${escapePoHtml(g.terima_no || '-')}</a>`;
                    }).join('')}</div>`
                    : '';

                const itemsHtml = (r.details || []).map(rd => {
                    const rdSatuan = (rd.barang && rd.barang.satuan_dasar)
                        ? (rd.barang.satuan_dasar.satuan_cd || rd.barang.satuan_dasar.satuan_nm)
                        : '';
                    return `
                        <div class="mac-po-retur-item-row">
                            <span class="mac-po-item-name">${escapePoHtml((rd.barang && rd.barang.barang_nm) ? rd.barang.barang_nm : '-')}</span>
                            <span class="mac-po-retur-item-qty tabular-nums">${formatPoQty(rd.retur_qty)} ${escapePoHtml(rdSatuan)}</span>
                        </div>
                    `;
                }).join('');

                const actionCellHtml = perms.can_view_retur
                    ? `
                        <td class="col-right col-top">
                            <div class="mac-po-qc-actions">
                                <a href="${escapePoHtml(returUrl)}" class="mac-po-btn-table">Detail</a>
                                ${r.berita_acara_url ? `<a href="${escapePoHtml(r.berita_acara_url)}" target="_blank" class="mac-po-btn-table">Berita Acara</a>` : ''}
                            </div>
                        </td>
                    `
                    : '';

                return `
                    <tr>
                        <td class="col-top">${noReturHtml}</td>
                        <td class="col-top tabular-nums">${escapePoHtml(formatDate(r.retur_tgl))}</td>
                        <td class="col-top">
                            <div class="mac-po-retur-tindakan">
                                <span class="mac-po-badge">${escapePoHtml(r.tindakan_label || r.tindakan_cd || '-')}</span>
                                ${r.tindakan_cd === 'REPLACE' ? `<span class="mac-po-retur-replace-status">${escapePoHtml(replaceText)}</span>${grnLinksHtml}` : ''}
                            </div>
                        </td>
                        <td class="col-top"><div class="mac-po-retur-item-list">${itemsHtml || '-'}</div></td>
                        <td class="col-top">${escapePoHtml((r.gudang && r.gudang.gudang_nm) ? r.gudang.gudang_nm : '-')}</td>
                        <td class="col-right col-top mac-po-subtotal-val tabular-nums">${formatRp(r.total_nominal)}</td>
                        ${actionCellHtml}
                    </tr>
                `;
            }).join('');

            returListEl.innerHTML = `
                <div class="mac-po-table-scroll">
                    <table class="mac-po-table">
                        <thead>
                            <tr>
                                <th>No. Retur</th>
                                <th>Tanggal</th>
                                <th>Tindakan &amp; Status Penggantian</th>
                                <th>Rincian Item &amp; Qty</th>
                                <th>Gudang</th>
                                <th class="col-right">Nominal Retur</th>
                                ${perms.can_view_retur ? '<th class="col-right">Aksi</th>' : ''}
                            </tr>
                        </thead>
                        <tbody>${returRowsHtml}</tbody>
                    </table>
                </div>
            `;
        } else {
            returListEl.innerHTML = `
                <div class="mac-po-empty-compact">
                    <strong>Belum ada retur pembelian</strong>
                    Riwayat pengembalian barang ke supplier untuk PO ini akan tercatat di sini.
                </div>
            `;
        }
    }

    // 12. Link Tombol Footer & Header
    window.currentActivePoId = po.po_id;
    const btnFull = document.getElementById('btnPoDetailFullView');
    const btnFullHeader = document.getElementById('btnPoDetailFullHeader');
    const btnPdf = document.getElementById('btnPoDetailPdf');
    const btnEdit = document.getElementById('btnPoDetailEdit');
    const btnTerima = document.getElementById('btnPoDetailTerima');
    const btnBeritaAcara = document.getElementById('btnPoDetailBeritaAcara');
    const btnQcQueue = document.getElementById('btnPoDetailQcQueue');

    const showUrl = urls.show || `${baseUrl}/${po.po_id}`;
    const pdfUrl = urls.export_pdf || `${baseUrl}/${po.po_id}/export-pdf`;

    if (btnFull) btnFull.href = showUrl;
    if (btnFullHeader) btnFullHeader.href = showUrl;
    if (btnPdf) btnPdf.href = pdfUrl;
    if (btnQcQueue && urls.qc_index) btnQcQueue.href = urls.qc_index;

    if (btnEdit) {
        if (perms.can_edit) {
            btnEdit.href = urls.edit || `${baseUrl}/${po.po_id}/edit`;
            btnEdit.style.display = 'inline-flex';
        } else {
            btnEdit.style.display = 'none';
        }
    }

    if (btnTerima) {
        const canReceive = ['APPROVED', 'OPEN', 'PARTIAL'].includes(po.status_cd) && totSisa > 0;
        if (canReceive) {
            btnTerima.href = urls.terima_create || `/gudang/terima/create?po_id=${po.po_id}`;
            btnTerima.style.display = 'inline-flex';
        } else {
            btnTerima.style.display = 'none';
        }
    }

    if (btnBeritaAcara) {
        if (po.closed_at) {
            btnBeritaAcara.href = urls.berita_acara || `${baseUrl}/${po.po_id}/berita-acara`;
            btnBeritaAcara.style.display = 'inline-flex';
        } else {
            btnBeritaAcara.style.display = 'none';
        }
    }
}

// =========================================================================
// FITUR MODAL POPUP DOKUMEN FORM HACCP RESMI (SURAT PERMINTAAN BARANG)
// =========================================================================
let cachedPoHaccpData = {};

function openPoHaccpModal(poId, autoPrint = false) {
    const modal = document.getElementById('modalHaccpPo');
    const spinner = document.getElementById('haccpLoadingSpinner');
    const sheet = document.getElementById('haccpPaperSheet');

    if (!modal) {
        console.error('Modal #modalHaccpPo tidak ditemukan di DOM!');
        return;
    }
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    document.body.classList.add('haccp-modal-open');

    if (spinner) spinner.style.display = 'block';
    if (sheet) sheet.style.display = 'none';

    const triggerPrintWhenReady = () => {
        if (!autoPrint) return;
        const imgs = sheet ? Array.from(sheet.querySelectorAll('img')) : [];
        const pending = imgs.filter(img => !img.complete);
        if (pending.length === 0) {
            requestAnimationFrame(() => printHaccpDocument());
            return;
        }
        let settled = 0;
        const done = () => {
            settled++;
            if (settled >= pending.length) {
                requestAnimationFrame(() => printHaccpDocument());
            }
        };
        pending.forEach(img => {
            img.addEventListener('load', done, { once: true });
            img.addEventListener('error', done, { once: true });
        });
        setTimeout(() => {
            if (settled < pending.length) {
                settled = pending.length;
                printHaccpDocument();
            }
        }, 1200);
    };

    // Jika data sudah pernah di-fetch, render langsung seketika
    if (cachedPoHaccpData[poId]) {
        renderPoHaccpSheet(cachedPoHaccpData[poId]);
        triggerPrintWhenReady();
        return;
    }

    const baseUrl = (window.poConfig && window.poConfig.baseUrl) ? window.poConfig.baseUrl : '/gudang/po';

    fetch(`${baseUrl}/${poId}`, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
        .then(async res => {
            const data = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(data.message || `HTTP ${res.status}`);
            return data;
        })
        .then(result => {
            if (result.status === 'success' && result.data) {
                cachedPoHaccpData[poId] = result.data;
                renderPoHaccpSheet(result.data);
                triggerPrintWhenReady();
            } else {
                alert(result.message || 'Gagal memuat formulir dokumen HACCP.');
                closePoHaccpModal();
            }
        })
        .catch(err => {
            console.error('Error memuat dokumen HACCP:', err);
            alert('Gagal memuat dokumen HACCP: ' + err.message);
            closePoHaccpModal();
        });
}
window.openPoHaccpModal = openPoHaccpModal;

function openAndPrintPoHaccp(poId) {
    openPoHaccpModal(poId, true);
}
window.openAndPrintPoHaccp = openAndPrintPoHaccp;

function closePoHaccpModal() {
    const modal = document.getElementById('modalHaccpPo');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
    const printRoot = document.getElementById('haccpPrintRoot');
    if (printRoot) {
        printRoot.remove();
    }
    document.body.classList.remove('haccp-modal-open', 'printing-haccp-modal');
}
window.closePoHaccpModal = closePoHaccpModal;

function printHaccpDocument() {
    const sheet = document.getElementById('haccpPaperSheet');
    if (!sheet) return;

    const existingRoot = document.getElementById('haccpPrintRoot');
    if (existingRoot) {
        existingRoot.remove();
    }

    const printRoot = document.createElement('div');
    printRoot.id = 'haccpPrintRoot';

    const clonedSheet = sheet.cloneNode(true);
    clonedSheet.style.display = 'block';
    printRoot.appendChild(clonedSheet);
    document.body.appendChild(printRoot);

    document.body.classList.add('haccp-modal-open', 'printing-haccp-modal');

    const cleanupPrint = () => {
        const root = document.getElementById('haccpPrintRoot');
        if (root) {
            root.remove();
        }
        document.body.classList.remove('printing-haccp-modal');
        window.removeEventListener('afterprint', cleanupPrint);
    };

    window.addEventListener('afterprint', cleanupPrint);
    window.print();
}
window.printHaccpDocument = printHaccpDocument;

function renderPoHaccpSheet(po) {
    const spinner = document.getElementById('haccpLoadingSpinner');
    const sheet = document.getElementById('haccpPaperSheet');

    if (spinner) spinner.style.display = 'none';
    if (sheet) sheet.style.display = 'block';

    const elModalNo = document.getElementById('haccpModalPoNo');
    const elSheetNo = document.getElementById('haccpSheetPoNo');
    if (elModalNo) elModalNo.textContent = po.po_no || '-';
    if (elSheetNo) elSheetNo.textContent = po.po_no || '-';

    const formatDateIndo = (dateStr) => {
        if (!dateStr) return '-';
        const d = new Date(dateStr);
        if (isNaN(d.getTime())) return dateStr;
        return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
    };

    const elTgl = document.getElementById('haccpSheetTgl');
    if (elTgl) elTgl.textContent = formatDateIndo(po.po_tgl);

    // Supplier Box
    const sup = po.supplier || {};
    const elSupNm = document.getElementById('haccpSheetSupplierNm');
    const elSupAlamat = document.getElementById('haccpSheetSupplierAlamat');
    const elSupUp = document.getElementById('haccpSheetSupplierUp');
    const elSupTelp = document.getElementById('haccpSheetSupplierTelp');

    if (elSupNm) elSupNm.textContent = sup.supplier_nm || '-';
    if (elSupAlamat) elSupAlamat.textContent = sup.alamat || sup.alamat_txt || '-';
    if (elSupUp) elSupUp.textContent = sup.kontak_person || '-';
    if (elSupTelp) elSupTelp.textContent = sup.kontak_no || sup.telepon || sup.telepon_no || '-';

    // Link Download PDF
    const baseUrl = (window.poConfig && window.poConfig.baseUrl) ? window.poConfig.baseUrl : '/gudang/po';
    const btnPdf = document.getElementById('btnHaccpDownloadPdf');
    if (btnPdf) btnPdf.href = `${baseUrl}/${po.po_id}/export-pdf`;

    // Render Tabel Rincian Bahan
    const tbody = document.getElementById('haccpSheetItemsBody');
    if (!tbody) return;
    tbody.innerHTML = '';

    const fmtPct = (val) => {
        const num = parseFloat(val) || 0;
        return num.toFixed(2).replace(/\.00$/, '').replace(/(\.\d)0$/, '$1').replace('.', ',');
    };

    const details = po.details || [];
    let subtotalBrutoCalc = 0;

    details.forEach((d, idx) => {
        const brg = d.barang || {};
        const satuan = brg.satuan_dasar ? (brg.satuan_dasar.satuan_cd || brg.satuan_dasar.satuan_nm) : (d.satuan_nm || 'PCS');
        const qtyPesan = parseFloat(d.pesan_qty) || 0;
        const harga = parseFloat(d.harga_nominal) || 0;
        const diskonPct = parseFloat(d.diskon_persen) || 0;
        let diskonUnit = parseFloat(d.diskon_nominal) || 0;
        if (diskonUnit <= 0 && diskonPct > 0) {
            diskonUnit = harga * (diskonPct / 100);
        }
        const diskonRowNominal = qtyPesan * diskonUnit;
        const potNom = parseFloat(d.potongan_nominal) || 0;

        let total = parseFloat(d.subtotal_netto) || 0;
        if (total <= 0) {
            total = Math.max(0, (qtyPesan * Math.max(0, harga - diskonUnit)) - potNom);
            if (total <= 0 && (parseFloat(d.subtotal_nominal) || 0) > 0) {
                total = parseFloat(d.subtotal_nominal);
            }
        }
        subtotalBrutoCalc += (qtyPesan * harga);

        const tr = document.createElement('tr');
        tr.style.fontSize = '8.5pt';
        tr.innerHTML = `
            <td style="border-left: 1px solid #000000; border-right: 1px solid #000000; border-bottom: 1px solid #e5e7eb; padding: 4px 6px; text-align: center; font-weight: 600;">${idx + 1}</td>
            <td style="border-left: 1px solid #000000; border-right: 1px solid #000000; border-bottom: 1px solid #e5e7eb; padding: 4px 8px;">
                <strong style="text-transform: uppercase;">${brg.barang_nm || '-'}</strong>
            </td>
            <td style="border-left: 1px solid #000000; border-right: 1px solid #000000; border-bottom: 1px solid #e5e7eb; padding: 4px 6px; text-align: right; font-weight: 700;">
                ${qtyPesan.toLocaleString('id-ID')}
            </td>
            <td style="border-left: 1px solid #000000; border-right: 1px solid #000000; border-bottom: 1px solid #e5e7eb; padding: 4px 6px; text-align: center; text-transform: uppercase;">
                ${satuan}
            </td>
            <td style="border-left: 1px solid #000000; border-right: 1px solid #000000; border-bottom: 1px solid #e5e7eb; padding: 4px 6px; text-align: right;">
                <span style="float: left; font-size: 7.5pt;">Rp</span> ${harga.toLocaleString('id-ID')}
            </td>
            <td style="border-left: 1px solid #000000; border-right: 1px solid #000000; border-bottom: 1px solid #e5e7eb; padding: 4px 8px; text-align: right; font-weight: 700;">
                <span style="float: left; font-size: 7.5pt;">Rp</span> ${Math.round(total).toLocaleString('id-ID')}
            </td>
        `;
        tbody.appendChild(tr);
    });

    // Baris kosong
    const emptyRows = Math.max(0, 6 - details.length);
    for (let i = 0; i < emptyRows; i++) {
        const trEmpty = document.createElement('tr');
        trEmpty.style.height = '18px';
        trEmpty.innerHTML = `
            <td style="border-left: 1px solid #000000; border-right: 1px solid #000000; padding: 4px 6px; text-align: center; color: #9ca3af; font-size: 7.5pt;">${details.length + i + 1}</td>
            <td style="border-left: 1px solid #000000; border-right: 1px solid #000000; padding: 4px 8px;">&nbsp;</td>
            <td style="border-left: 1px solid #000000; border-right: 1px solid #000000; padding: 4px 6px;">&nbsp;</td>
            <td style="border-left: 1px solid #000000; border-right: 1px solid #000000; padding: 4px 6px;">&nbsp;</td>
            <td style="border-left: 1px solid #000000; border-right: 1px solid #000000; padding: 4px 6px;">&nbsp;</td>
            <td style="border-left: 1px solid #000000; border-right: 1px solid #000000; padding: 4px 8px;">&nbsp;</td>
        `;
        tbody.appendChild(trEmpty);
    }

    // Hitung Totals, Diskon, PPN & PPh Dinamis
    const subtotalBruto = parseFloat(po.subtotal_bruto) > 0 ? parseFloat(po.subtotal_bruto) : subtotalBrutoCalc;
    let calcDiskonItem = parseFloat(po.diskon_total) || 0;
    if (calcDiskonItem <= 0) {
        calcDiskonItem = details.reduce((acc, d) => {
            const q = parseFloat(d.pesan_qty) || 0;
            const h = parseFloat(d.harga_nominal) || 0;
            const pct = parseFloat(d.diskon_persen) || 0;
            let u = parseFloat(d.diskon_nominal) || 0;
            if (u <= 0 && pct > 0) u = h * (pct / 100);
            return acc + (q * u);
        }, 0);
    }
    let calcPotongan = parseFloat(po.potongan_nominal) || 0;
    if (calcPotongan <= 0) {
        calcPotongan = details.reduce((acc, d) => acc + (parseFloat(d.potongan_nominal) || 0), 0);
    }
    const totalDiskonHaccp = calcDiskonItem + calcPotongan;
    const uniqueHaccpPcts = [...new Set(details.map(d => Math.round((parseFloat(d.diskon_persen) || 0) * 100) / 100))];
    const uniformHaccpDiscPct = (uniqueHaccpPcts.length === 1 && uniqueHaccpPcts[0] > 0) ? uniqueHaccpPcts[0] : null;
    const dpp = parseFloat(po.dpp_nominal) > 0 ? parseFloat(po.dpp_nominal) : Math.max(0, subtotalBruto - totalDiskonHaccp);

    let ppn = parseFloat(po.ppn_nominal) || 0;
    let ppnPersen = parseFloat(po.ppn_persen) || 0;
    let pph = parseFloat(po.pph_nominal) || 0;
    let pphPersen = parseFloat(po.pph_persen) || 0;
    let pphLabel = po.pph_label || 'PPh';

    if (pph <= 0 && pphPersen <= 0) {
        const legacyPotong = details.find(d => d.pajak && d.pajak.sifat_pajak === 'POTONG');
        const hasTambah = details.some(d => d.pajak && d.pajak.sifat_pajak !== 'POTONG');
        if (legacyPotong && !hasTambah) {
            pph = ppn > 0 ? ppn : details.reduce((acc, d) => acc + (parseFloat(d.ppn_nominal) || 0), 0);
            pphPersen = parseFloat((legacyPotong.pajak && legacyPotong.pajak.tarif_persen) || legacyPotong.ppn_persen || 0);
            const rawCd = (legacyPotong.pajak && (legacyPotong.pajak.pajak_cd || legacyPotong.pajak.pajak_nm)) || 'PPh';
            pphLabel = rawCd.replace(/_/g, ' ');
            ppn = 0;
            ppnPersen = 0;
        }
    }

    if (ppnPersen <= 0 && ppn > 0 && dpp > 0) {
        const ppnItem = details.find(d => (d.pajak && d.pajak.sifat_pajak !== 'POTONG') || d.ppn_tipe === 'PPN_11');
        ppnPersen = parseFloat((ppnItem && ppnItem.pajak && ppnItem.pajak.tarif_persen) || (ppnItem && ppnItem.ppn_persen) || 0);
        if (ppnPersen <= 0) {
            ppnPersen = Math.round((ppn / dpp) * 10000) / 100;
        }
    }
    if (pphPersen <= 0 && pph > 0 && dpp > 0) {
        pphPersen = Math.round((pph / dpp) * 10000) / 100;
    }

    const hasPpn = (ppn > 0 || ppnPersen > 0);
    const hasPph = (pph > 0 || pphPersen > 0);
    const grandTotal = parseFloat(po.total_tagihan) || Math.max(0, dpp + (po.is_harga_termasuk_pajak ? 0 : ppn) - pph);

    // Update Elements
    const elBrutoRow = document.getElementById('haccpSheetBrutoRow');
    const elBruto = document.getElementById('haccpSheetBruto');
    const elDiskonRow = document.getElementById('haccpSheetDiskonRow');
    const elDiskonLabel = document.getElementById('haccpSheetDiskonLabel');
    const elDiskon = document.getElementById('haccpSheetDiskon');
    const elPotonganRow = document.getElementById('haccpSheetPotonganRow');
    const elPotongan = document.getElementById('haccpSheetPotongan');
    const elDppRow = document.getElementById('haccpSheetDppRow');
    const elSubLabel = document.getElementById('haccpSheetSubtotalLabel');
    const elSub = document.getElementById('haccpSheetSubtotal');
    const elPpnRow = document.getElementById('haccpSheetPpnRow');
    const elPpnLabel = document.getElementById('haccpSheetPpnLabel');
    const elPpn = document.getElementById('haccpSheetPpn');
    const elPphRow = document.getElementById('haccpSheetPphRow');
    const elPphLabel = document.getElementById('haccpSheetPphLabel');
    const elPph = document.getElementById('haccpSheetPph');
    const elGrand = document.getElementById('haccpSheetGrandTotal');

    if (elBrutoRow) elBrutoRow.style.display = totalDiskonHaccp > 0 ? '' : 'none';
    if (elBruto) elBruto.textContent = Math.round(subtotalBruto).toLocaleString('id-ID');
    if (elDiskonRow) elDiskonRow.style.display = calcDiskonItem > 0 ? '' : 'none';
    if (elDiskonLabel) elDiskonLabel.textContent = uniformHaccpDiscPct ? `Diskon (${fmtPct(uniformHaccpDiscPct)}%)` : 'Diskon';
    if (elDiskon) elDiskon.textContent = `- ${Math.round(calcDiskonItem).toLocaleString('id-ID')}`;
    if (elPotonganRow) elPotonganRow.style.display = calcPotongan > 0 ? '' : 'none';
    if (elPotongan) elPotongan.textContent = `- ${Math.round(calcPotongan).toLocaleString('id-ID')}`;
    if (elDppRow) elDppRow.style.borderTop = totalDiskonHaccp > 0 ? '1px dashed #9ca3af' : '';
    if (elSubLabel) elSubLabel.textContent = totalDiskonHaccp > 0 ? 'Total (DPP)' : 'Total';
    if (elSub) elSub.textContent = Math.round(dpp).toLocaleString('id-ID');
    if (elPpnRow) elPpnRow.style.display = hasPpn ? '' : 'none';
    if (elPpnLabel) elPpnLabel.textContent = hasPpn ? `PPN (${fmtPct(ppnPersen)}%)` : 'PPN';
    if (elPpn) elPpn.textContent = Math.round(ppn).toLocaleString('id-ID');
    if (elPphRow) elPphRow.style.display = hasPph ? '' : 'none';
    if (elPphLabel) elPphLabel.textContent = hasPph ? `${pphLabel} (${fmtPct(pphPersen)}%)` : 'PPh';
    if (elPph) elPph.textContent = `- ${Math.round(pph).toLocaleString('id-ID')}`;
    if (elGrand) elGrand.textContent = Math.round(grandTotal).toLocaleString('id-ID');

    // Note, TOP & Remark
    const elNoteEta = document.getElementById('haccpSheetNoteEta');
    const elCatatan = document.getElementById('haccpSheetCatatan');
    if (elNoteEta) {
        if (po.catatan_txt) {
            elNoteEta.textContent = po.catatan_txt;
        } else if (po.tgl_estimasi_datang) {
            elNoteEta.textContent = `*Mohon dikirim tanggal ${formatDateIndo(po.tgl_estimasi_datang)}`;
        } else {
            elNoteEta.textContent = '-';
        }
    }
    if (elCatatan) elCatatan.textContent = '';

    const elTop = document.getElementById('haccpSheetTop');
    if (elTop) {
        if (po.term_of_payment) {
            elTop.textContent = po.term_of_payment;
        } else if (sup.top_hari && sup.top_hari > 0) {
            elTop.textContent = `Tempo ${sup.top_hari} Hari (Transfer)`;
        } else {
            elTop.textContent = 'Transfer';
        }
    }
    const elRemark = document.getElementById('haccpSheetRemark');
    if (elRemark) elRemark.textContent = po.remark_txt || '-';

    const elApprover = document.getElementById('haccpSheetApprover');
    const approverName = (po.approver && po.approver.name)
        || po.approver_display_name
        || po.approved_by
        || po.creator_name
        || 'Habieb Soleh Yoenanto';
    if (elApprover) elApprover.textContent = approverName;

    const elStampArea = document.getElementById('haccpSheetStampArea');
    if (elStampArea) {
        const approvedStatuses = ['APPROVED', 'OPEN', 'PARTIAL', 'COMPLETED'];
        const isApproved = Boolean(po.is_approved_state) || approvedStatuses.includes(String(po.status_cd || '').toUpperCase());
        if (isApproved) {
            const sigPath = (po.approver && po.approver.signature_path) ? po.approver.signature_path : 'ttd_stempel_1.png';
            const sigUrl = po.approver_signature_url || `/images/signatures/${encodeURIComponent(sigPath)}`;
            const approvedDateText = po.approved_at_formatted || (po.approved_at ? formatDateIndo(po.approved_at) : '');

            elStampArea.innerHTML = `
                <div style="display: inline-flex; flex-direction: column; align-items: center; justify-content: center;">
                    <img src="${sigUrl}" alt="Tanda Tangan &amp; Cap Resmi" style="height: 74px; max-width: 150px; object-fit: contain; display: block; margin: 0 auto;" onerror="this.onerror=null;this.src='/images/signatures/ttd_stempel_1.png';">
                </div>
            `;
        } else {
            elStampArea.innerHTML = '';
        }
    }
}
window.renderPoHaccpSheet = renderPoHaccpSheet;

document.addEventListener('DOMContentLoaded', function () {
    // Escape key listener
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeQuickReceiveIndexModal();
            closePoDetailModal();
            closePoHaccpModal();
            closeAllActionDropdowns();
        }
    });

    // Validasi Kelengkapan Batch Fisik Supplier di Quick Receive Modal
    const quickIndexForm = document.getElementById('formQuickReceiveIndex');
    if (quickIndexForm) {
        quickIndexForm.addEventListener('submit', function (e) {
            const rows = document.querySelectorAll('#quickReceiveItemsBody tr');
            let errorFound = false;

            rows.forEach((row, idx) => {
                if (errorFound) return;
                const qtyInput = row.querySelector('.quick-index-input');
                const batchInput = row.querySelector('.quick-index-batch');
                const qty = parseFloat(qtyInput ? qtyInput.value : 0) || 0;

                if (qty > 0 && batchInput) {
                    const batchVal = batchInput.value.trim();
                    if (!batchVal || batchVal.endsWith('-')) {
                        e.preventDefault();
                        errorFound = true;
                        batchInput.style.border = '2px solid #ef4444';
                        batchInput.style.backgroundColor = '#fef2f2';
                        batchInput.focus();
                        const len = batchInput.value.length;
                        batchInput.setSelectionRange(len, len);

                        alert(`⚠️ Nomor Batch Fisik Supplier pada baris ke-${idx + 1} belum diisi lengkap!\n\nSilakan ketikkan kode lot / faktur yang tertera pada surat jalan atau kemasan supplier di belakang tanda strip.`);
                    } else {
                        batchInput.style.border = '';
                        batchInput.style.backgroundColor = '';
                    }
                }
            });

            if (errorFound) {
                return false;
            }
        });

        document.addEventListener('input', function (e) {
            if (e.target && e.target.classList.contains('quick-index-batch')) {
                const val = e.target.value.trim();
                if (val && !val.endsWith('-')) {
                    e.target.style.border = '';
                    e.target.style.backgroundColor = '';
                }
            }
        });
    }

    initPoLiveFilter();
    initPoSmartAutoRefresh();
});

// Tutup dropdown saat scroll window/tabel atau resize
window.addEventListener('scroll', function () {
    closeAllActionDropdowns();
}, true);

window.addEventListener('resize', function () {
    closeAllActionDropdowns();
});

// Tutup dropdown saat klik di luar
document.addEventListener('click', function (e) {
    if (!e.target.closest('.btn-action-trigger') &&
        !e.target.closest('.po-dropdown-trigger') &&
        !e.target.closest('.action-dropdown-menu') &&
        !e.target.closest('.po-action-menu-dropdown')) {
        closeAllActionDropdowns();
    }
});

/**
 * =========================================================================
 * MODAL PENGIRIMAN DOKUMEN PO KE SUPPLIER VIA EMAIL
 * =========================================================================
 */
function openKirimSupplierModal(poData) {
    const modal = document.getElementById('modalKirimSupplier');
    const form = document.getElementById('formKirimSupplier');
    const elPoNo = document.getElementById('modalSendPoNo');
    const elSupplierNm = document.getElementById('modalSendSupplierNm');
    const elEmail = document.getElementById('modalSendSupplierEmail');
    const elCc = document.getElementById('modalSendCcEmail');
    const elNotes = document.getElementById('modalSendCustomNotes');
    const errBox = document.getElementById('sendSupplierAlertError');
    const btn = document.getElementById('btnSubmitSendSupplier');
    const previewPdfBtn = document.getElementById('kirimPoPreviewPdfBtn');

    if (!modal || !form) return;

    if (errBox) {
        errBox.style.display = 'none';
        errBox.textContent = '';
    }

    if (btn) {
        btn.disabled = false;
        btn.innerHTML = `
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
            <span>Kirim Email Sekarang</span>
        `;
    }

    const base = window.poConfig?.baseUrl || '/gudang/po';
    form.action = base + '/' + poData.po_id + '/send-supplier';

    if (previewPdfBtn) {
        previewPdfBtn.href = base + '/' + poData.po_id + '/export-pdf';
    }

    if (elPoNo) elPoNo.textContent = poData.po_no || '-';
    if (elSupplierNm) elSupplierNm.textContent = poData.supplier_nm || '-';
    if (elEmail) elEmail.value = poData.supplier_email || '';
    if (elCc) elCc.value = poData.default_cc || '';
    if (elNotes) elNotes.value = poData.default_notes || '';

    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeKirimSupplierModal() {
    const modal = document.getElementById('modalKirimSupplier');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

function submitKirimSupplier(event) {
    const btn = document.getElementById('btnSubmitSendSupplier');
    if (btn) {
        if (btn.disabled) {
            if (event) event.preventDefault();
            return false;
        }
        btn.disabled = true;
        btn.innerHTML = `
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="animation: spin 1s linear infinite;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            <span>Mengirim...</span>
        `;
    }
    return true;
}

/**
 * Handler Modal Batalkan Sisa Pesanan & Selesaikan PO
 */
function openBatalkanSisaModal(poData) {
    const modal = document.getElementById('modalForceClose');
    if (!modal) return;

    const form = document.getElementById('formForceClose');
    const elPoNo = document.getElementById('mfcPoNo');
    const elSupplier = document.getElementById('mfcSupplier');
    const elTerima = document.getElementById('mfcTerimaQty');
    const elSisa = document.getElementById('mfcSisaQty');
    const textarea = document.getElementById('closed_reason');

    if (textarea) textarea.value = '';

    if (poData) {
        const base = window.poConfig?.baseUrl || '/gudang/po';
        if (form) form.action = poData.url || (base + '/' + poData.po_id + '/force-close');
        if (elPoNo) elPoNo.textContent = poData.po_no || '-';
        if (elSupplier) elSupplier.textContent = poData.supplier_nm || '-';
        if (elTerima) elTerima.textContent = Number(poData.total_terima || 0).toLocaleString('id-ID');
        if (elSisa) elSisa.textContent = Number(poData.total_sisa || 0).toLocaleString('id-ID');
    }

    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}
window.openBatalkanSisaModal = openBatalkanSisaModal;
window.openForceCloseModal = openBatalkanSisaModal;

function closeForceCloseModal() {
    const modal = document.getElementById('modalForceClose');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}
window.closeForceCloseModal = closeForceCloseModal;

/**
 * =========================================================================
 * Quick Jump & Per Page Selector Helpers
 * =========================================================================
 */
let poLiveFilterRunner = null;

function jumpToPoPage(maxPage) {
    const input = document.getElementById('poJumpPageInput');
    if (!input) return;
    let page = parseInt(input.value, 10);
    if (isNaN(page) || page < 1) page = 1;
    if (maxPage && page > maxPage) page = maxPage;

    const url = new URL(window.location.href);
    const curPage = parseInt(url.searchParams.get('page') || '1', 10);
    if (page === curPage) return;

    if (poLiveFilterRunner) {
        poLiveFilterRunner(page);
        return;
    }

    url.searchParams.set('page', page);
    window.location.href = url.toString();
}
window.jumpToPoPage = jumpToPoPage;

function changePoPerPage(size) {
    const perPageInput = document.getElementById('poFilterPerPage');
    if (poLiveFilterRunner && perPageInput) {
        perPageInput.value = String(size);
        poLiveFilterRunner(1);
        return;
    }

    const url = new URL(window.location.href);
    url.searchParams.set('per_page', size);
    url.searchParams.set('page', 1);
    window.location.href = url.toString();
}
window.changePoPerPage = changePoPerPage;

function updateSidebarPoBadge(pendingCount) {
    const count = parseInt(pendingCount, 10) || 0;
    const targets = document.querySelectorAll('a.sb-tree-item[href*="/gudang/po"], a.sb-nav-approval');
    targets.forEach((link) => {
        let badge = link.querySelector('.sb-badge');
        if (count > 0) {
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'sb-badge sb-badge-dark';
                link.appendChild(badge);
            }
            badge.textContent = String(count);
        } else if (badge) {
            badge.remove();
        }
    });
}

function updatePoStatusCounters(statusCounts, totalCount) {
    if (statusCounts && typeof statusCounts === 'object') {
        Object.entries(statusCounts).forEach(([key, val]) => {
            const num = parseInt(val, 10) || 0;
            const formatted = num.toLocaleString('en-US');

            document.querySelectorAll(`[data-po-metric="${key}"]`).forEach((el) => {
                el.textContent = formatted;
            });
            document.querySelectorAll(`[data-po-tab-count="${key}"]`).forEach((el) => {
                el.textContent = String(num);
            });
        });

        if (Object.prototype.hasOwnProperty.call(statusCounts, 'pending_approval')) {
            updateSidebarPoBadge(statusCounts.pending_approval);
        }
    }

    if (typeof totalCount === 'number') {
        const totalEl = document.getElementById('poTotalBadgeCount');
        if (totalEl) {
            totalEl.textContent = Math.round(totalCount).toLocaleString('id-ID');
        }
    }
}

/**
 * =========================================================================
 * LIVE AJAX FILTER & SEARCH (ZERO PAGE RELOAD, DEBOUNCED 350ms)
 * =========================================================================
 */
function initPoLiveFilter() {
    const form = document.getElementById('formPoFilter') || document.querySelector('.po-filter-form');
    const wrapper = document.getElementById('poTableWrapper');
    if (!form || !wrapper) return;

    const searchInput = document.getElementById('poSearchInput') || form.querySelector('input[name="search"]');
    const perPageInput = document.getElementById('poFilterPerPage');
    const statusSelect = document.getElementById('poFilterStatus') || form.querySelector('select[name="status"]');
    const resetBtn = document.getElementById('poResetFilterBtn');
    const loadingTextEl = document.getElementById('poLiveLoadingText');
    const errorBox = document.getElementById('poLiveFilterError');
    const errorText = document.getElementById('poLiveFilterErrorText');
    const retryBtn = document.getElementById('poLiveFilterRetry');

    const instantFields = form.querySelectorAll(
        'input[name="tgl_dari"], input[name="tgl_sampai"], select[name="supplier_id"], select[name="gudang_id"], select[name="status"]'
    );
    const FILTER_KEYS = ['search', 'tgl_dari', 'tgl_sampai', 'supplier_id', 'gudang_id', 'status'];
    const DEBOUNCE_MS = 350;

    let debounceTimer = null;
    let activeFilterController = null;
    let lastRequestedPage = 1;

    function getCleanBaseUrl() {
        const basePath = form.getAttribute('action') || (window.poConfig && window.poConfig.baseUrl) || window.location.pathname || '/gudang/po';
        return basePath.split('?')[0];
    }

    function buildQueryState(pageNumber) {
        const formData = new FormData(form);
        const cleanParams = new URLSearchParams();
        let hasActiveFilter = false;

        FILTER_KEYS.forEach((key) => {
            const raw = formData.get(key);
            const val = raw !== null ? String(raw).trim() : '';
            if (val !== '') {
                cleanParams.set(key, val);
                hasActiveFilter = true;
            }
        });

        const currentUrlParams = new URLSearchParams(window.location.search);
        const perPageVal = String(formData.get('per_page') || currentUrlParams.get('per_page') || '').trim();
        if (perPageVal !== '' && perPageVal !== '15') {
            cleanParams.set('per_page', perPageVal);
        }

        const pageNum = parseInt(String(pageNumber || 1), 10);
        if (!isNaN(pageNum) && pageNum > 1) {
            cleanParams.set('page', String(pageNum));
        }

        return { cleanParams, hasActiveFilter };
    }

    function syncResetButton(hasActiveFilter, baseUrl) {
        if (!resetBtn) return;
        resetBtn.classList.toggle('is-hidden', !hasActiveFilter);
        resetBtn.setAttribute('href', baseUrl);
    }

    function syncStatusTabs(selectedStatus, cleanParams, baseUrl) {
        const tabs = document.querySelectorAll('.po-status-tab');
        if (!tabs.length) return;

        const normalized = (selectedStatus || '').toUpperCase();
        tabs.forEach((tab) => {
            const href = tab.getAttribute('href') || '';
            let tabStatus = '';
            try {
                const urlObj = new URL(href, window.location.origin);
                tabStatus = (urlObj.searchParams.get('status') || '').toUpperCase();
            } catch (_e) {
                tabStatus = '';
            }

            let isActive = false;
            if (tabStatus === '') {
                isActive = normalized === '';
            } else if (tabStatus === 'COMPLETED') {
                isActive = ['COMPLETED', 'COMPLETED_CLOSED', 'CLOSED'].includes(normalized);
            } else {
                isActive = tabStatus === normalized;
            }

            tab.classList.toggle('active', isActive);

            const tabParams = new URLSearchParams(cleanParams);
            tabParams.delete('page');
            if (tabStatus === '') {
                tabParams.delete('status');
            } else {
                tabParams.set('status', tabStatus);
            }
            const tabQuery = tabParams.toString();
            tab.setAttribute('href', tabQuery ? `${baseUrl}?${tabQuery}` : baseUrl);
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
            errorText.textContent = message || 'Gagal memuat daftar Purchase Order. Periksa koneksi jaringan lalu coba lagi.';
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

        const isSearchFocused = Boolean(searchInput && document.activeElement === searchInput);
        const selectionStart = isSearchFocused ? searchInput.selectionStart : null;
        const selectionEnd = isSearchFocused ? searchInput.selectionEnd : null;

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

            if (payload.sig) {
                wrapper.setAttribute('data-sig', payload.sig);
            }

            updatePoStatusCounters(payload.status_counts, payload.total);
            syncResetButton(state.hasActiveFilter, baseUrl);
            syncStatusTabs(state.cleanParams.get('status') || '', state.cleanParams, baseUrl);
            window.history.replaceState({}, '', cleanUrl);

            if (isSearchFocused && searchInput && document.activeElement !== searchInput) {
                searchInput.focus({ preventScroll: true });
                if (selectionStart !== null && selectionEnd !== null) {
                    try {
                        searchInput.setSelectionRange(selectionStart, selectionEnd);
                    } catch (_e) {
                        // Ignore inputs that do not support selection ranges.
                    }
                }
            }
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            showErrorState('Gagal memperbarui daftar Purchase Order: ' + (err && err.message ? err.message : 'Koneksi gagal'));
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
        instantFields.forEach((field) => {
            field.value = '';
        });
        executeLiveFilter(1);
    }

    poLiveFilterRunner = executeLiveFilter;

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
            if (debounceTimer) {
                clearTimeout(debounceTimer);
                debounceTimer = null;
            }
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

    document.querySelectorAll('.po-status-tab').forEach((tab) => {
        tab.addEventListener('click', (e) => {
            e.preventDefault();
            const href = tab.getAttribute('href') || '';
            let tabStatus = '';
            try {
                const urlObj = new URL(href, window.location.origin);
                tabStatus = urlObj.searchParams.get('status') || '';
            } catch (_e) {
                tabStatus = '';
            }
            if (statusSelect) {
                statusSelect.value = tabStatus;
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
        const pageLink = e.target.closest('.po-pagination-nav a[href]');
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
window.initPoLiveFilter = initPoLiveFilter;

/**
 * =========================================================================
 * SMART AUTO-UPDATE (LIGHTWEIGHT POLLING & ZERO-FLICKER DOM SYNC)
 * =========================================================================
 */
function initPoSmartAutoRefresh() {
    const wrapper = document.getElementById('poTableWrapper');
    if (!wrapper) return;

    const POLL_INTERVAL_MS = 5000;
    const AWAY_THRESHOLD_MS = 4000;

    let pollTimer = null;
    let activeController = null;
    let isFetching = false;
    let hiddenAt = document.visibilityState === 'hidden' ? Date.now() : null;

    function isUserTypingInFilter() {
        const el = document.activeElement;
        if (!el) return false;
        if (!['INPUT', 'TEXTAREA', 'SELECT'].includes(el.tagName)) return false;
        return Boolean(
            el.closest('.po-filter-form') ||
            el.closest('.po-control-bar') ||
            el.closest('.po-pagination-container')
        );
    }

    function isAnyDropdownOrModalOpen() {
        if (activeDropdownMenu && window.getComputedStyle(activeDropdownMenu).display !== 'none') {
            return true;
        }
        if (document.querySelector('.action-dropdown-menu.show, .po-action-menu-dropdown.show, .modal.show')) {
            return true;
        }
        const dropdowns = document.querySelectorAll('.action-dropdown-menu, .po-action-menu-dropdown');
        for (const menu of dropdowns) {
            if (window.getComputedStyle(menu).display !== 'none') {
                return true;
            }
        }
        const modals = document.querySelectorAll(
            '.modal-backdrop, #poDetailModal, #modalDetailPo, #modalHaccpPo, #modalKirimSupplier, #modalForceClose, #modalQuickReceiveIndex, #modalDeletePo, #modalCancelPo'
        );
        for (const modal of modals) {
            const style = window.getComputedStyle(modal);
            if (style.display !== 'none' && style.visibility !== 'hidden') {
                return true;
            }
        }
        return false;
    }

    function canPollNow() {
        if (document.visibilityState !== 'visible') return false;
        if (typeof navigator !== 'undefined' && navigator.onLine === false) return false;
        if (isFetching) return false;
        if (isUserTypingInFilter()) return false;
        if (isAnyDropdownOrModalOpen()) return false;
        return true;
    }

    async function runCheck() {
        if (!canPollNow()) return;

        isFetching = true;
        activeController = new AbortController();

        try {
            const currentSig = wrapper.getAttribute('data-sig') || '';
            const currentParams = new URLSearchParams(window.location.search);
            const query = new URLSearchParams();
            ['search', 'status', 'tgl_dari', 'tgl_sampai', 'supplier_id', 'gudang_id', 'page', 'per_page'].forEach((key) => {
                const val = currentParams.get(key);
                if (val !== null && val !== '') {
                    query.set(key, val);
                }
            });
            query.set('ajax_refresh', '1');
            query.set('sig', currentSig);

            const baseUrl = window.location.pathname || (window.poConfig && window.poConfig.baseUrl) || '/gudang/po';
            const response = await fetch(`${baseUrl}?${query.toString()}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                signal: activeController.signal,
                cache: 'no-store'
            });

            if (!response.ok) return;

            const res = await response.json().catch(() => null);
            if (!res || res.changed !== true) {
                return;
            }

            if (res.sig) {
                wrapper.setAttribute('data-sig', res.sig);
            }

            if (typeof res.html === 'string') {
                const expandedRowIds = Array.from(
                    wrapper.querySelectorAll('tr[id^="row-items-"]')
                )
                    .filter((row) => row.style.display === 'table-row')
                    .map((row) => row.id);

                wrapper.innerHTML = res.html;

                expandedRowIds.forEach((rowId) => {
                    const row = document.getElementById(rowId);
                    if (row) {
                        row.style.display = 'table-row';
                        const toggleBtn = wrapper.querySelector(`button[onclick*="${rowId}"]`);
                        const icon = toggleBtn ? toggleBtn.querySelector('.chevron-icon') : null;
                        if (icon) {
                            icon.style.transform = 'rotate(90deg)';
                        }
                    }
                });
            }

            updatePoStatusCounters(res.status_counts, res.total);
        } catch (_err) {
            // Abaikan error AbortError atau gangguan jaringan sementara tanpa mengotori console
        } finally {
            isFetching = false;
            activeController = null;
        }
    }

    function stopPolling() {
        if (pollTimer !== null) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
        if (activeController) {
            activeController.abort();
            activeController = null;
        }
    }

    function startPolling() {
        stopPolling();
        pollTimer = setInterval(runCheck, POLL_INTERVAL_MS);
    }

    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'hidden') {
            hiddenAt = Date.now();
            if (activeController) {
                activeController.abort();
            }
        } else if (document.visibilityState === 'visible') {
            const awayMs = hiddenAt ? (Date.now() - hiddenAt) : 0;
            hiddenAt = null;
            if (awayMs > AWAY_THRESHOLD_MS) {
                runCheck();
            }
        }
    });

    window.addEventListener('pagehide', stopPolling);
    window.addEventListener('beforeunload', stopPolling);

    startPolling();
}
window.initPoSmartAutoRefresh = initPoSmartAutoRefresh;

/**
 * =========================================================================
 * MODAL KONFIRMASI HAPUS & BATALKAN PO + KLIK KPI CARD FILTER
 * =========================================================================
 */
function openDeletePoModal(poId, poNo, deleteUrl) {
    const modal = document.getElementById('modalDeletePo');
    const form = document.getElementById('formDeletePo');
    const elPoNo = document.getElementById('deleteModalPoNo');
    if (!modal || !form) return;

    const base = window.poConfig?.baseUrl || '/gudang/po';
    form.action = deleteUrl || (base + '/' + poId);
    if (elPoNo) {
        elPoNo.textContent = poNo || ('PO #' + poId);
    }

    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}
window.openDeletePoModal = openDeletePoModal;

function closeDeletePoModal() {
    const modal = document.getElementById('modalDeletePo');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}
window.closeDeletePoModal = closeDeletePoModal;

function closeCancelPoModal() {
    const modal = document.getElementById('modalCancelPo');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}
window.closeCancelPoModal = closeCancelPoModal;






