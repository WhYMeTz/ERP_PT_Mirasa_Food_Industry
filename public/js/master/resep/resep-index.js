/**
 * =========================================================================
 * ERP PT MIRASA - MASTER FORMULA RESEP PRODUKSI (BOM) INDEX JAVASCRIPT
 * =========================================================================
 */

let activeDropdownMenu = null;
let activeTriggerButton = null;

function escapeHtml(value) {
    if (value === null || value === undefined) return '';
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function formatNumberId(num, decimals = 0) {
    const val = Number(num) || 0;
    return val.toLocaleString('id-ID', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    });
}

/**
 * Toggle dropdown Aksi per baris dengan Smart Viewport Positioning
 */
function toggleSmartActionDropdown(button, event, menuId) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }
    const targetMenu = document.getElementById(menuId);
    if (!targetMenu) return;

    if (activeDropdownMenu === targetMenu && targetMenu.style.display === 'block') {
        closeAllActionDropdowns();
        return;
    }

    closeAllActionDropdowns();

    targetMenu.style.display = 'block';
    activeDropdownMenu = targetMenu;
    activeTriggerButton = button;
    button.classList.add('active');

    positionActionDropdown(button, targetMenu);
}

/**
 * Hitung posisi dropdown secara dinamis agar tidak terpotong tepi layar/tabel
 */
function positionActionDropdown(button, menu) {
    if (!button || !menu) return;
    const rect = button.getBoundingClientRect();
    const menuWidth = menu.offsetWidth || 195;
    const menuHeight = menu.offsetHeight || 150;
    const viewportHeight = window.innerHeight;
    const viewportWidth = window.innerWidth;

    const spaceBelow = viewportHeight - rect.bottom;
    const spaceAbove = rect.top;

    if (spaceBelow < menuHeight && spaceAbove > spaceBelow) {
        menu.style.top = `${rect.top - menuHeight - 4}px`;
    } else {
        menu.style.top = `${rect.bottom + 4}px`;
    }

    let leftPos = rect.right - menuWidth;
    if (leftPos < 10) leftPos = 10;
    if (leftPos + menuWidth > viewportWidth - 10) {
        leftPos = viewportWidth - menuWidth - 10;
    }
    menu.style.left = `${leftPos}px`;
}

/**
 * Tutup seluruh dropdown aksi yang sedang aktif
 */
function closeAllActionDropdowns() {
    document.querySelectorAll('.action-dropdown-menu').forEach(m => m.style.display = 'none');
    document.querySelectorAll('.btn-action-trigger').forEach(b => b.classList.remove('active'));
    activeDropdownMenu = null;
    activeTriggerButton = null;
}

window.addEventListener('click', function (e) {
    if (!e.target.closest('.action-dropdown-menu') && !e.target.closest('.btn-action-trigger')) {
        closeAllActionDropdowns();
    }
});

window.addEventListener('scroll', function () {
    if (activeDropdownMenu && activeTriggerButton) {
        positionActionDropdown(activeTriggerButton, activeDropdownMenu);
    }
}, true);

window.addEventListener('resize', closeAllActionDropdowns);

/**
 * Pagination Helpers (Selaras PO Pembelian)
 */
function changeResepPerPage(perPage) {
    const url = new URL(window.location.href);
    url.searchParams.set('per_page', perPage);
    url.searchParams.set('page', '1');
    window.location.href = url.toString();
}

function jumpToResepPage(maxPage) {
    const input = document.getElementById('resepJumpPageInput');
    if (!input) return;
    let page = parseInt(input.value, 10);
    if (isNaN(page) || page < 1) page = 1;
    if (page > maxPage) page = maxPage;

    const url = new URL(window.location.href);
    url.searchParams.set('page', String(page));
    window.location.href = url.toString();
}

/**
 * Modal Detail Popup Formula Resep (BOM)
 */
function openResepDetailModal(bomId) {
    closeAllActionDropdowns();

    const modal = document.getElementById('modalDetailResep');
    if (!modal) return;

    const spinner = document.getElementById('resepDetailLoadingSpinner');
    const errorState = document.getElementById('resepDetailErrorState');
    const contentBody = document.getElementById('resepDetailContentBody');
    const errorMsg = document.getElementById('resepDetailErrorMessage');

    if (spinner) spinner.style.display = 'block';
    if (errorState) errorState.style.display = 'none';
    if (contentBody) contentBody.style.display = 'none';

    const titleNo = document.getElementById('resepDetailNo');
    if (titleNo) titleNo.textContent = '...';

    const jenisBadge = document.getElementById('resepDetailJenisBadge');
    if (jenisBadge) jenisBadge.style.display = 'none';

    modal.style.display = 'flex';
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';

    const baseUrl = (window.appConfig && window.appConfig.resepBaseUrl)
        ? window.appConfig.resepBaseUrl
        : '/master-resep';

    fetch(`${baseUrl}/${bomId}`, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
        .then(res => {
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            return res.json();
        })
        .then(res => {
            if (res.status !== 'success' || !res.data) {
                throw new Error(res.message || 'Data resep tidak valid.');
            }
            renderResepDetailModal(res.data);
            if (spinner) spinner.style.display = 'none';
            if (contentBody) contentBody.style.display = 'block';
        })
        .catch(err => {
            if (spinner) spinner.style.display = 'none';
            if (errorState) errorState.style.display = 'block';
            if (errorMsg) errorMsg.textContent = err.message || 'Gagal memuat detail formula resep.';
        });
}

function renderResepDetailModal(data) {
    const bj = data.barang_jadi || {};
    const details = Array.isArray(data.details) ? data.details : [];

    const setText = (id, text) => {
        const el = document.getElementById(id);
        if (el) el.textContent = text;
    };

    setText('resepDetailNo', data.bom_no || '-');
    setText('resepDetailProdukNm', bj.barang_nm || '-');
    setText('resepDetailProdukCd', bj.barang_cd ? `Kode: ${bj.barang_cd}` : '-');
    setText('resepDetailBatchQty', formatNumberId(data.batch_ukuran_qty, 0));
    setText('resepDetailBatchSatuan', bj.satuan_nm || 'Unit');
    setText('resepDetailTotalKomponen', `${details.length} Bahan`);
    setText('resepDetailUpdatedAt', data.updated_at_fmt || '-');
    setText('resepDetailNama', data.bom_nm || '-');
    setText('resepDetailCatatan', data.catatan_txt || '-');
    setText('resepDetailTableCountBadge', `${details.length} Bahan`);

    const jenisBadge = document.getElementById('resepDetailJenisBadge');
    if (jenisBadge) {
        if (bj.jenis_barang_cd && bj.jenis_barang_cd !== '-') {
            jenisBadge.textContent = bj.jenis_barang_cd;
            jenisBadge.style.display = 'inline-flex';
        } else {
            jenisBadge.style.display = 'none';
        }
    }

    const fullUrl = data.show_url || '#';
    const editUrl = data.edit_url || '#';
    const btnFullHeader = document.getElementById('btnResepDetailFullHeader');
    const btnFullFooter = document.getElementById('btnResepDetailFullFooter');
    const btnEditFooter = document.getElementById('btnResepDetailEditFooter');
    if (btnFullHeader) btnFullHeader.href = fullUrl;
    if (btnFullFooter) btnFullFooter.href = fullUrl;
    if (btnEditFooter) btnEditFooter.href = editUrl;

    const tbody = document.getElementById('resepDetailItemsBody');
    if (tbody) {
        if (details.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align: center; padding: 1.5rem; color: #64748b;">Belum ada rincian bahan pada formula ini.</td></tr>';
        } else {
            tbody.innerHTML = details.map((item, idx) => `
                <tr>
                    <td style="text-align: center; color: #64748b;" class="tabular-nums">${idx + 1}</td>
                    <td style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-weight: 600; color: #0f172a;">${escapeHtml(item.barang_cd)}</td>
                    <td style="font-weight: 600; color: #0f172a;">${escapeHtml(item.barang_nm)}</td>
                    <td style="text-align: right; font-weight: 700; color: #0f172a;" class="tabular-nums">${formatNumberId(item.kebutuhan_qty, 2)}</td>
                    <td style="text-align: center; color: #475569;">${escapeHtml(item.satuan_nm)}</td>
                    <td style="color: #64748b;">${escapeHtml(item.catatan_txt || '-')}</td>
                </tr>
            `).join('');
        }
    }
}

function closeResepDetailModal() {
    const modal = document.getElementById('modalDetailResep');
    if (!modal) return;
    modal.classList.remove('active');
    modal.style.display = 'none';
    const dialog = modal.querySelector('.mac-bom-dialog');
    if (dialog) dialog.classList.remove('is-maximized');
    document.body.style.overflow = '';
}

function toggleResepDetailMaximize() {
    const dialog = document.querySelector('#modalDetailResep .mac-bom-dialog');
    if (dialog) dialog.classList.toggle('is-maximized');
}

/**
 * Buka modal konfirmasi hapus formula resep (BOM)
 */
function openDeleteResepModal(id, bomNo, bomNm, targetBarang, batchUkuran) {
    closeAllActionDropdowns();

    const baseUrl = (window.appConfig && window.appConfig.resepBaseUrl)
        ? window.appConfig.resepBaseUrl
        : '/master-resep';

    const form = document.getElementById('formDeleteResep');
    if (form) {
        form.action = baseUrl + '/' + id;
    }

    const elInfo = document.getElementById('deleteResepInfo');
    if (elInfo) {
        elInfo.innerHTML = `<strong>${escapeHtml(bomNm)}</strong> <span style="font-family: monospace; color: #0f172a; font-weight: 700;">(${escapeHtml(bomNo)})</span><br><span style="color: #64748b; font-size: 0.8rem;">Target: ${escapeHtml(targetBarang)} | Ukuran Batch: ${escapeHtml(batchUkuran)}</span>`;
    }

    openModal('modalDeleteResep');
}

function openModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.style.display = 'flex';
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.classList.remove('active');
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

window.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        closeResepDetailModal();
        closeModal('modalDeleteResep');
        closeAllActionDropdowns();
    }
});
