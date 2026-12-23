/**
 * ERP PT MIRASA - PEMAKAIAN BAHAN DETAIL WORKSPACE (SHOW)
 * Menangani Segmented Pill Tabs dan Modal Konfirmasi Hapus Dokumen.
 */

function switchPakaiShowTab(target) {
    const tabButtons = document.querySelectorAll('.pk-tab-btn[data-tab-target]');
    const tabPanels = document.querySelectorAll('.pk-tab-panel[data-tab-panel]');
    if (!tabButtons.length || !tabPanels.length) return;

    tabButtons.forEach((btn) => {
        const isTarget = btn.getAttribute('data-tab-target') === target;
        btn.classList.toggle('active', isTarget);
        btn.setAttribute('aria-selected', isTarget ? 'true' : 'false');
    });

    tabPanels.forEach((panel) => {
        const isTarget = panel.getAttribute('data-tab-panel') === target;
        panel.classList.toggle('active', isTarget);
    });
}

function initPakaiShowTabs() {
    const tabButtons = document.querySelectorAll('.pk-tab-btn[data-tab-target]');
    if (!tabButtons.length) return;

    tabButtons.forEach((btn) => {
        btn.addEventListener('click', function () {
            const target = this.getAttribute('data-tab-target');
            if (target) {
                switchPakaiShowTab(target);
            }
        });
    });
}

function openDeletePemakaianModal(id, no, tujuan) {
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

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closeDeletePemakaianModal();
    }
});

document.addEventListener('DOMContentLoaded', () => {
    initPakaiShowTabs();
});

window.switchPakaiShowTab = switchPakaiShowTab;
window.openDeletePemakaianModal = openDeletePemakaianModal;
window.closeDeletePemakaianModal = closeDeletePemakaianModal;
