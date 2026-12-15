/**
 * Transfer Antar-Gudang Index & Show JS
 * ERP PT Mirasa Food Industry
 */

let activeDropdownMenu = null;

function toggleSmartActionDropdown(button, event, menuId) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }

    const menu = document.getElementById(menuId);
    if (!menu) return;

    if (activeDropdownMenu && activeDropdownMenu !== menu) {
        activeDropdownMenu.style.display = 'none';
    }

    const isVisible = menu.style.display === 'block';

    if (isVisible) {
        menu.style.display = 'none';
        activeDropdownMenu = null;
    } else {
        const rect = button.getBoundingClientRect();
        const menuWidth = 200;
        const leftPos = Math.max(8, rect.right - menuWidth);
        menu.style.position = 'fixed';
        menu.style.top = (rect.bottom + 4) + 'px';
        menu.style.left = leftPos + 'px';
        menu.style.display = 'block';
        activeDropdownMenu = menu;
    }
}

document.addEventListener('click', function (e) {
    if (activeDropdownMenu && !activeDropdownMenu.contains(e.target)) {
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

function resolveTransferActionUrl(templateKey, fallbackTemplate, transferId) {
    const config = window.transferConfig || {};
    const template = config[templateKey] || fallbackTemplate;
    return template.replace('__ID__', String(transferId));
}

function openVoidTransferModal(transferId, transferNo) {
    const modal = document.getElementById('modalVoidTransfer');
    const form = document.getElementById('formVoidTransfer');
    const labelNo = document.getElementById('voidTransferNoDisplay');

    if (!modal || !form) return;

    form.action = resolveTransferActionUrl('voidUrlTemplate', '/gudang/transfer/__ID__/void', transferId);
    if (labelNo) labelNo.textContent = transferNo;

    const inputAlasan = document.getElementById('voidAlasanInput');
    if (inputAlasan) {
        inputAlasan.value = '';
    }

    modal.style.display = 'flex';
    if (inputAlasan) {
        inputAlasan.focus();
    }
}

function closeVoidTransferModal() {
    const modal = document.getElementById('modalVoidTransfer');
    if (modal) modal.style.display = 'none';
}

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function formatQtyId(num) {
    const val = Number(num) || 0;
    return val.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 4 });
}

function updateReceiveRowDiff(inputEl) {
    const maxQty = parseFloat(inputEl.getAttribute('data-qty-kirim') || '0') || 0;
    let val = parseFloat(inputEl.value);
    if (Number.isNaN(val) || val < 0) {
        val = 0;
    }
    if (val > maxQty) {
        val = maxQty;
        inputEl.value = maxQty;
    }

    const diff = Math.max(0, maxQty - val);
    const row = inputEl.closest('tr');
    if (!row) return;

    const diffCell = row.querySelector('.receive-diff-cell');
    if (diffCell) {
        const satuan = diffCell.getAttribute('data-satuan') || '';
        diffCell.textContent = formatQtyId(diff) + (satuan ? ' ' + satuan : '');
        diffCell.classList.toggle('has-selisih', diff > 0.0001);
    }
}

function renderReceiveItemsTable(items) {
    const section = document.getElementById('receiveItemsSection');
    const tbody = document.getElementById('receiveItemsBody');
    if (!section || !tbody) return;

    tbody.innerHTML = '';
    if (!Array.isArray(items) || items.length === 0) {
        section.style.display = 'none';
        return;
    }

    section.style.display = 'block';
    items.forEach(function (item) {
        const dtlId = item.transfer_dtl_id;
        const qtyKirim = parseFloat(item.qty_transfer || '0') || 0;
        const satuan = item.satuan_nm || 'Unit';

        const tr = document.createElement('tr');
        tr.innerHTML =
            '<td>' +
                '<div class="receive-item-name">' + escapeHtml(item.barang_nm) + '</div>' +
                '<div class="receive-item-meta">' + escapeHtml(item.barang_cd) + ' &bull; Batch: ' + escapeHtml(item.batch_no) + ' &bull; ' + escapeHtml(item.grade_cd) + '</div>' +
            '</td>' +
            '<td class="cell-right receive-qty-kirim">' + formatQtyId(qtyKirim) + ' ' + escapeHtml(satuan) + '</td>' +
            '<td class="cell-right">' +
                '<input type="number" name="items[' + dtlId + '][qty_terima]" class="receive-qty-input" ' +
                    'step="0.0001" min="0" max="' + qtyKirim + '" value="' + qtyKirim + '" ' +
                    'data-qty-kirim="' + qtyKirim + '" required>' +
            '</td>' +
            '<td class="cell-right receive-diff-cell" data-satuan="' + escapeHtml(satuan) + '">0,00 ' + escapeHtml(satuan) + '</td>';

        const input = tr.querySelector('.receive-qty-input');
        if (input) {
            input.addEventListener('input', function () {
                updateReceiveRowDiff(input);
            });
        }
        tbody.appendChild(tr);
    });
}

function openReceiveTransferModal(transferId, transferNo, triggerEl) {
    const modal = document.getElementById('modalReceiveTransfer');
    const form = document.getElementById('formReceiveTransfer');
    const labelNo = document.getElementById('receiveTransferNoLabel');

    if (!modal || !form) return;

    form.action = resolveTransferActionUrl('receiveUrlTemplate', '/gudang/transfer/__ID__/receive', transferId);
    if (labelNo) labelNo.textContent = transferNo;

    let items = [];
    if (triggerEl && typeof triggerEl.getAttribute === 'function') {
        const rawItems = triggerEl.getAttribute('data-items');
        if (rawItems) {
            try {
                items = JSON.parse(rawItems);
            } catch (e) {
                items = [];
            }
        }
    }
    renderReceiveItemsTable(items);

    const inputNotes = document.getElementById('receive_notes');
    if (inputNotes) {
        inputNotes.value = '';
    }

    modal.style.display = 'flex';
    if (inputNotes) {
        inputNotes.focus();
    }
}

function closeReceiveTransferModal() {
    const modal = document.getElementById('modalReceiveTransfer');
    if (modal) modal.style.display = 'none';
}

function changeTransferPerPage(perPage) {
    const url = new URL(window.location.href);
    url.searchParams.set('per_page', perPage);
    url.searchParams.delete('page');
    window.location.href = url.toString();
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        closeVoidTransferModal();
        closeReceiveTransferModal();
        if (activeDropdownMenu) {
            activeDropdownMenu.style.display = 'none';
            activeDropdownMenu = null;
        }
    }
});
