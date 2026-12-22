/* Logika UI halaman Master Kategori Kas Masuk */

let activeDropdownMenu = null;
let activeTriggerButton = null;
let lastFocusedElement = null;
let isManualKodeEdited = false;

function getBaseUrl() {
    if (window.appConfig && window.appConfig.baseUrl) {
        return window.appConfig.baseUrl.replace(/\/+$/, '');
    }
    return '/master-kategori-penerimaan';
}

function showPageAlert(type, message) {
    const container = document.getElementById('jsAlertContainer');
    if (!container) return;

    const alertEl = document.createElement('div');
    alertEl.className = `alert alert-${type}`;
    alertEl.setAttribute('role', type === 'danger' ? 'alert' : 'status');

    const iconWrap = document.createElement('div');
    iconWrap.className = 'alert-icon';
    iconWrap.setAttribute('aria-hidden', 'true');
    iconWrap.innerHTML = type === 'danger'
        ? '<svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>'
        : '<svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>';

    const content = document.createElement('div');
    content.className = 'alert-content';
    const label = document.createElement('strong');
    label.textContent = type === 'danger' ? 'Gagal: ' : 'Informasi: ';
    content.appendChild(label);
    content.appendChild(document.createTextNode(message));

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'alert-close';
    closeBtn.setAttribute('aria-label', 'Tutup pemberitahuan');
    closeBtn.innerHTML = '&times;';
    closeBtn.addEventListener('click', () => alertEl.remove());

    alertEl.appendChild(iconWrap);
    alertEl.appendChild(content);
    alertEl.appendChild(closeBtn);

    container.innerHTML = '';
    container.appendChild(alertEl);
    alertEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function openModal(modalId, triggerEl) {
    const modal = document.getElementById(modalId);
    if (!modal) return;

    lastFocusedElement = triggerEl || document.activeElement;
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';

    setTimeout(() => {
        const firstInput = modal.querySelector('input:not([type="hidden"]), select, textarea, button.btn-modal-danger');
        if (firstInput) firstInput.focus();
    }, 60);
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (!modal) return;

    modal.style.display = 'none';
    document.body.style.overflow = '';

    if (lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
        lastFocusedElement.focus();
        lastFocusedElement = null;
    }
}

document.addEventListener('click', function (e) {
    if (e.target && e.target.classList.contains('modal-overlay')) {
        closeModal(e.target.id);
    }
});

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay').forEach(modal => {
            if (modal.style.display === 'flex') {
                closeModal(modal.id);
            }
        });
        closeAllActionDropdowns();
    }
});

/* Smart Action Dropdown dengan position fixed agar tidak terpotong scroll tabel */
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
    button.setAttribute('aria-expanded', 'true');

    positionActionDropdown(button, targetMenu);
}

function positionActionDropdown(button, menu) {
    if (!button || !menu) return;
    const rect = button.getBoundingClientRect();
    const menuWidth = menu.offsetWidth || 190;
    const menuHeight = menu.offsetHeight || 136;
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

function closeAllActionDropdowns() {
    document.querySelectorAll('.action-dropdown-menu').forEach(m => {
        m.style.display = 'none';
    });
    document.querySelectorAll('.btn-action-trigger').forEach(b => {
        b.classList.remove('active');
        b.setAttribute('aria-expanded', 'false');
    });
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

/* Auto-generate kode kategori dari nama saat membuat data baru */
function handleNamaKategoriInput(event) {
    const namaInput = event.target;
    const kodeInput = document.getElementById('create_kode_kategori');
    if (!kodeInput) return;

    if (!isManualKodeEdited || kodeInput.value.trim() === '') {
        const val = namaInput.value.trim();
        const slug = val
            .toUpperCase()
            .replace(/[^A-Z0-9\s]/g, ' ')
            .trim()
            .replace(/\s+/g, '_')
            .substring(0, 30);
        kodeInput.value = slug;
    }
}

function handleManualKodeChange() {
    const kodeInput = document.getElementById('create_kode_kategori');
    if (kodeInput && kodeInput.value.trim() !== '') {
        isManualKodeEdited = true;
    }
}

async function openEditKategoriModal(id, triggerEl) {
    const baseUrl = getBaseUrl();
    const labelSpan = triggerEl ? triggerEl.querySelector('span') : null;
    const originalLabel = labelSpan ? labelSpan.textContent : null;

    if (triggerEl) {
        triggerEl.disabled = true;
        if (labelSpan) labelSpan.textContent = 'Memuat...';
    }

    try {
        const response = await fetch(`${baseUrl}/${id}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: gagal memuat detail kategori.`);
        }

        const res = await response.json();
        const data = res.data;

        document.getElementById('edit_nama_kategori').value = data.nama_kategori || '';
        document.getElementById('edit_kode_kategori').value = data.kode_kategori || '';
        document.getElementById('edit_coa_id_default').value = data.coa_id_default || '';
        document.getElementById('edit_keterangan').value = data.keterangan || '';
        document.getElementById('edit_active_st').checked = Boolean(data.active_st);

        const formEdit = document.getElementById('formEditKategori');
        if (formEdit) {
            formEdit.action = `${baseUrl}/${id}`;
        }

        closeAllActionDropdowns();
        openModal('modalEditKategori', triggerEl);
    } catch (err) {
        closeAllActionDropdowns();
        showPageAlert('danger', 'Tidak dapat memuat data kategori. Periksa koneksi lalu coba lagi.');
    } finally {
        if (triggerEl) {
            triggerEl.disabled = false;
            if (labelSpan && originalLabel !== null) {
                labelSpan.textContent = originalLabel;
            }
        }
    }
}

function openDeleteKategoriModal(id, kode, nama, triggerEl) {
    closeAllActionDropdowns();

    const baseUrl = getBaseUrl();
    document.getElementById('delete_kategori_kode').textContent = kode;
    document.getElementById('delete_kategori_nama').textContent = nama;

    const formDelete = document.getElementById('formDeleteKategori');
    if (formDelete) {
        formDelete.action = `${baseUrl}/${id}`;
    }

    openModal('modalDeleteKategori', triggerEl);
}

function submitToggleStatus(id) {
    closeAllActionDropdowns();

    const baseUrl = getBaseUrl();
    const form = document.getElementById('formToggleStatus');
    if (form) {
        form.action = `${baseUrl}/${id}/toggle-status`;
        form.submit();
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const namaInput = document.getElementById('create_nama_kategori');
    if (namaInput) {
        namaInput.addEventListener('input', handleNamaKategoriInput);
    }

    const kodeInput = document.getElementById('create_kode_kategori');
    if (kodeInput) {
        kodeInput.addEventListener('input', handleManualKodeChange);
    }

    if (window.appConfig) {
        if (window.appConfig.openModalOnLoad) {
            openModal(window.appConfig.openModalOnLoad);
        } else if (window.appConfig.openEditIdOnLoad) {
            openEditKategoriModal(window.appConfig.openEditIdOnLoad);
        }
    }
});
