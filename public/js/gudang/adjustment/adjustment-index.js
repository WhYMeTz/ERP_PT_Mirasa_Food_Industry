/**
 * JAVASCRIPT INDEX PENYESUAIAN STOK (STOCK ADJUSTMENT)
 * ERP PT Mirasa Food Industry - Standar Separation of Concerns
 */

document.addEventListener('DOMContentLoaded', function () {
    // Tutup smart dropdown jika klik di luar
    window.addEventListener('click', function (e) {
        if (!e.target.closest('.btn-action-trigger') && !e.target.closest('.action-dropdown-menu')) {
            document.querySelectorAll('.action-dropdown-menu.show').forEach(function (menu) {
                menu.classList.remove('show');
            });
        }
    });

    // Tutup dropdown dengan tombol Escape
    window.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.action-dropdown-menu.show').forEach(function (menu) {
                menu.classList.remove('show');
            });
        }
    });
});

/**
 * Smart Action Dropdown Trigger (Position Fixed agar tidak terpotong overflow scroll)
 */
function toggleSmartActionDropdown(btn, event, menuId) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }

    const menu = document.getElementById(menuId);
    if (!menu) return;

    const isShown = menu.classList.contains('show');

    // Tutup seluruh dropdown lain yang aktif
    document.querySelectorAll('.action-dropdown-menu.show').forEach(function (m) {
        m.classList.remove('show');
    });

    if (!isShown) {
        const rect = btn.getBoundingClientRect();
        const menuWidth = 185;
        let left = rect.right - menuWidth;
        let top = rect.bottom + 4;

        if (left < 10) left = 10;
        if (left + menuWidth > window.innerWidth - 10) {
            left = window.innerWidth - menuWidth - 10;
        }

        if (top + 160 > window.innerHeight) {
            top = rect.top - 140;
        }

        menu.style.left = left + 'px';
        menu.style.top = top + 'px';
        menu.classList.add('show');
    }
}

/**
 * Resolve URL aksi dari window.adjIndexConfig atau fallback path standar.
 */
function resolveAdjustmentActionUrl(templateKey, fallbackPath, adjId) {
    const cfg = window.adjIndexConfig || {};
    const template = cfg[templateKey];
    if (typeof template === 'string' && template.length > 0) {
        return template.replace('__ID__', encodeURIComponent(String(adjId)));
    }
    return fallbackPath;
}

/**
 * Buka Modal Konfirmasi Pembatalan (Void)
 */
function openVoidModal(adjId, adjNo) {
    const modal = document.getElementById('modalVoidAdjustment');
    if (!modal) return;

    const form = document.getElementById('formVoidAdjustment');
    if (form) {
        form.action = resolveAdjustmentActionUrl('voidUrlTemplate', '/gudang/adjustment/' + adjId + '/void', adjId);
    }

    const labelNo = document.getElementById('voidAdjNoLabel');
    if (labelNo) {
        labelNo.textContent = adjNo;
    }

    modal.style.display = 'flex';
}

/**
 * Tutup Modal Konfirmasi Pembatalan
 */
function closeVoidModal() {
    const modal = document.getElementById('modalVoidAdjustment');
    if (modal) {
        modal.style.display = 'none';
    }
}

/**
 * Buka Modal Konfirmasi Persetujuan & Posting Worksheet (DRAFT)
 */
function openApproveModal(adjId, adjNo) {
    const modal = document.getElementById('modalApproveAdjustment');
    if (!modal) return;

    const form = document.getElementById('formApproveAdjustment');
    if (form) {
        form.action = resolveAdjustmentActionUrl('approveUrlTemplate', '/gudang/adjustment/' + adjId + '/approve', adjId);
    }

    const labelNo = document.getElementById('approveAdjNoLabel');
    if (labelNo) {
        labelNo.textContent = adjNo;
    }

    modal.style.display = 'flex';
}

/**
 * Tutup Modal Konfirmasi Persetujuan
 */
function closeApproveModal() {
    const modal = document.getElementById('modalApproveAdjustment');
    if (modal) {
        modal.style.display = 'none';
    }
}
