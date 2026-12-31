/**
 * =========================================================================
 * ERP PT MIRASA - MASTER DATA PERUSAHAAN & ENTITAS INDEX JAVASCRIPT
 * =========================================================================
 */

let activeDropdownMenu = null;
let activeTriggerButton = null;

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
    const menuWidth = menu.offsetWidth || 180;
    const menuHeight = menu.offsetHeight || 120;
    const viewportHeight = window.innerHeight;
    const viewportWidth = window.innerWidth;

    const spaceBelow = viewportHeight - rect.bottom;
    const spaceAbove = rect.top;

    if (spaceBelow < menuHeight && spaceAbove > spaceBelow) {
        // Tampilkan di atas tombol (Dropup)
        menu.style.top = `${rect.top - menuHeight - 4}px`;
    } else {
        // Tampilkan di bawah tombol (Dropdown)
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

// Tutup dropdown jika user klik di luar area menu
window.addEventListener('click', function(e) {
    if (!e.target.closest('.action-dropdown-menu') && !e.target.closest('.btn-action-trigger')) {
        closeAllActionDropdowns();
    }
});

// Sesuaikan posisi jika window discroll
window.addEventListener('scroll', function() {
    if (activeDropdownMenu && activeTriggerButton) {
        positionActionDropdown(activeTriggerButton, activeDropdownMenu);
    }
}, true);

// Tutup dropdown jika ukuran jendela diubah
window.addEventListener('resize', closeAllActionDropdowns);

/**
 * Sinkronkan select preset entitas dengan input teks kode entitas
 */
function syncEntityPreset(presetEl, inputEl) {
    if (!presetEl || !inputEl) return;
    const val = (inputEl.value || '').trim().toUpperCase();
    if (!val) {
        presetEl.value = '';
        return;
    }
    const hasOption = Array.from(presetEl.options).some(opt => opt.value === val);
    presetEl.value = hasOption ? val : '__NEW__';
}

/**
 * Inisialisasi interaksi picker kode entitas pada modal create/edit
 */
function initEntityCodePicker(presetId, inputId) {
    const presetEl = document.getElementById(presetId);
    const inputEl = document.getElementById(inputId);
    if (!presetEl || !inputEl) return;

    presetEl.addEventListener('change', function () {
        if (this.value === '__NEW__') {
            inputEl.value = '';
            inputEl.focus();
        } else if (this.value !== '') {
            inputEl.value = this.value;
        }
    });

    inputEl.addEventListener('input', function () {
        const cleaned = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 20);
        if (this.value !== cleaned) {
            this.value = cleaned;
        }
        syncEntityPreset(presetEl, inputEl);
    });
}

/**
 * Buka modal edit perusahaan dan isi formulirnya
 */
function editPerusahaan(id, kode, nama, tipe, alamat, telepon, entityCd) {
    closeAllActionDropdowns();
    const elCd = document.getElementById('edit_perusahaan_cd');
    const elNm = document.getElementById('edit_perusahaan_nm');
    const elTipe = document.getElementById('edit_tipe_perusahaan_cd');
    const elAlamat = document.getElementById('edit_perusahaan_alamat');
    const elTelp = document.getElementById('edit_perusahaan_telepon');
    const elEntity = document.getElementById('edit_entity_cd');
    const elEntityPreset = document.getElementById('edit_entity_cd_preset');
    const form = document.getElementById('formEditPerusahaan');

    if (elCd) elCd.value = kode;
    if (elNm) elNm.value = nama;
    if (elTipe) elTipe.value = tipe || 'Pusat';
    if (elAlamat) elAlamat.value = alamat || '';
    if (elTelp) elTelp.value = telepon || '';
    if (elEntity) {
        elEntity.value = (entityCd || '').toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 20);
        syncEntityPreset(elEntityPreset, elEntity);
    }

    const baseUrl = (window.masterPerusahaanConfig && window.masterPerusahaanConfig.baseUrl) 
        ? window.masterPerusahaanConfig.baseUrl 
        : '/master-perusahaan';

    if (form) {
        form.action = baseUrl.replace(/\/$/, '') + '/' + id;
    }

    if (typeof openModal === 'function') {
        openModal('modalEditPerusahaan');
    }
}

/**
 * Buka modal konfirmasi nonaktifkan / hapus perusahaan
 */
function openDeletePerusahaanModal(id, kode, nama) {
    closeAllActionDropdowns();
    const cdElem = document.getElementById('deletePerusahaanCd');
    const nmElem = document.getElementById('deletePerusahaanNm');
    const formElem = document.getElementById('formDeletePerusahaan');

    if (cdElem) cdElem.innerText = kode;
    if (nmElem) nmElem.innerText = nama;

    const baseUrl = (window.masterPerusahaanConfig && window.masterPerusahaanConfig.baseUrl) 
        ? window.masterPerusahaanConfig.baseUrl 
        : '/master-perusahaan';

    if (formElem) {
        formElem.action = baseUrl.replace(/\/$/, '') + '/' + id;
    }

    if (typeof openModal === 'function') {
        openModal('modalDeletePerusahaan');
    }
}

// Smart Live Search (tanpa tombol Cari — auto-submit dengan debounce)
document.addEventListener('DOMContentLoaded', function () {
    initEntityCodePicker('create_entity_cd_preset', 'create_entity_cd');
    initEntityCodePicker('edit_entity_cd_preset', 'edit_entity_cd');

    const searchInput = document.getElementById('perusahaanSmartSearchInput');
    const filterForm = document.getElementById('perusahaanFilterForm');
    if (searchInput && filterForm) {
        let timer = null;
        searchInput.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(() => {
                filterForm.submit();
            }, 400);
        });
        if (searchInput.value.trim() !== '') {
            const len = searchInput.value.length;
            searchInput.focus();
            searchInput.setSelectionRange(len, len);
        }
    }
});

// Expose fungsi ke window
window.toggleSmartActionDropdown = toggleSmartActionDropdown;
window.closeAllActionDropdowns = closeAllActionDropdowns;
window.editPerusahaan = editPerusahaan;
window.openDeletePerusahaanModal = openDeletePerusahaanModal;
