/**
 * =========================================================================
 * ERP PT MIRASA - PEMAKAIAN BAHAN INDEX JAVASCRIPT
 * =========================================================================
 */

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
    if (btnPdf) btnPdf.href = `/gudang/pemakaian/export-pdf/${pakaiId}`;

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

function renderPakaiDetail(pakai) {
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
        elBadge.textContent = isSelesai ? 'SELESAI PRODUKSI' : 'PROSES PRODUKSI';
        elBadge.style.background = isSelesai ? '#f0fdf4' : '#fffbeb';
        elBadge.style.color = isSelesai ? '#166534' : '#92400e';
        elBadge.style.borderColor = isSelesai ? '#dcfce7' : '#fef3c7';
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
        elCatatan.textContent = pakai.catatan_txt
            ? `Catatan: ${pakai.catatan_txt}`
            : 'Tidak ada memo / catatan tambahan.';
    }

    // Box 3: Tanggal & Waktu
    const formatDate = (str) => {
        if (!str) return '-';
        const d = new Date(str);
        if (isNaN(d.getTime())) return str;
        return d.toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' });
    };

    const formatTime = (str) => {
        if (!str) return '-';
        const d = new Date(str);
        if (isNaN(d.getTime())) return '-';
        return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB';
    };

    const elTgl = document.getElementById('pakaiDetailTgl');
    if (elTgl) elTgl.textContent = formatDate(pakai.pakai_tgl);

    const elShift = document.getElementById('pakaiDetailShift');
    if (elShift) elShift.textContent = pakai.shift_cd ? `Shift ${pakai.shift_cd}` : '-';

    const elWaktu = document.getElementById('pakaiDetailWaktu');
    if (elWaktu) elWaktu.textContent = formatTime(pakai.created_dt || pakai.created_at);

    const elCreator = document.getElementById('pakaiDetailCreator');
    if (elCreator) elCreator.textContent = pakai.creator_name || pakai.created_by || 'Staff Gudang';

    // Box 4: Status Operasional & Stok Gudang
    const elStatusText = document.getElementById('pakaiDetailStatusText');
    if (elStatusText) {
        elStatusText.textContent = isSelesai ? 'SELESAI PRODUKSI' : 'PROSES PRODUKSI';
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

    // Tabel Rincian Item
    const items = pakai.details || [];
    let totalQty = 0;
    let satuanNm = 'Kg';

    const tbody = document.getElementById('pakaiDetailItemsTbody');
    if (tbody) {
        tbody.innerHTML = '';
        if (items.length === 0) {
            tbody.innerHTML = `<tr><td colspan="7" style="text-align: center; padding: 2rem; color: #94a3b8;">Tidak ada rincian bahan fisik pada dokumen ini.</td></tr>`;
        } else {
            items.forEach((item, idx) => {
                const q = parseFloat(item.qty_keluar || 0);
                totalQty += q;
                if (item.barang?.satuan_dasar?.satuan_nm) {
                    satuanNm = item.barang.satuan_dasar.satuan_nm;
                }

                const gCd = (item.grade_cd || 'A').toUpperCase();
                const dotClass = (gCd === 'A') ? 'is-a' : ((gCd === 'B') ? 'is-b' : 'is-c');
                const gradeBadge = `<span class="pk-grade-pill"><span class="pk-grade-dot ${dotClass}"></span><span>Grade ${gCd}</span></span>`;

                const tr = document.createElement('tr');
                if (idx % 2 === 1) {
                    tr.style.background = '#fafafa';
                }
                tr.innerHTML = `
                    <td style="text-align: center; color: #64748b; font-weight: 600;">${idx + 1}</td>
                    <td>
                        <strong class="pk-entity-name">${item.barang?.barang_nm || '-'}</strong>
                        <span class="pk-code-mono">${item.barang?.barang_cd || '-'}</span>
                    </td>
                    <td>
                        <span class="pk-pill-tag">
                            ${item.barang?.jenis_barang?.jenis_barang_nm || item.barang?.jenis_barang?.jenis_barang_cd || 'Bahan'}
                        </span>
                    </td>
                    <td>
                        <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                            <span class="pk-batch-chip">${item.batch_no || '-'}</span>
                            ${gradeBadge}
                        </div>
                    </td>
                    <td>
                        ${item.keterangan_txt ? `<span class="pk-pill-tag">${item.keterangan_txt}</span>` : '<span style="color: #94a3b8; font-size: 0.75rem;">-</span>'}
                    </td>
                    <td style="text-align: right;">
                        <span class="pk-qty-value">
                            ${q.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
                        </span>
                    </td>
                    <td style="text-align: center; color: #64748b; font-size: 0.8rem;">
                        ${item.barang?.satuan_dasar?.satuan_nm || 'Kg'}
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
            const fSat = document.getElementById('pakaiDetailFootSatuan');
            if (fQty) fQty.textContent = totalQty.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            if (fSat) fSat.textContent = satuanNm;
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
});

// Ekspor ke window global
window.togglePakaiRow = togglePakaiRow;
window.toggleSmartActionDropdown = toggleSmartActionDropdown;
window.closeAllActionDropdowns = closeAllActionDropdowns;
window.openPakaiDetailModal = openPakaiDetailModal;
window.closePakaiDetailModal = closePakaiDetailModal;
window.togglePakaiDetailMaximize = togglePakaiDetailMaximize;
window.openDeletePemakaianModal = openDeletePemakaianModal;
window.closeDeletePemakaianModal = closeDeletePemakaianModal;
window.openImportPemakaianModal = openImportPemakaianModal;
window.closeImportPemakaianModal = closeImportPemakaianModal;
