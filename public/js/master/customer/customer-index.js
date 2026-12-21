/**
 * =========================================================================
 * ERP PT MIRASA - MASTER DATA CUSTOMER INDEX JAVASCRIPT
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
 * Buka modal edit customer dan isi formulirnya
 */
function editCustomer(id, kode, nama, kontak, alamat, klasifikasi, wilayah, kodePelanggan, topTxt, defaultPpn, faxNo, hargaTierCd) {
    closeAllActionDropdowns();
    const elCd = document.getElementById('edit_customer_cd');
    const elNm = document.getElementById('edit_customer_nm');
    const elKontak = document.getElementById('edit_customer_kontak');
    const elFax = document.getElementById('edit_customer_fax');
    const elAlamat = document.getElementById('edit_customer_alamat');
    const elKlas = document.getElementById('edit_klasifikasi');
    const elTier = document.getElementById('edit_harga_tier_cd');
    const elWil = document.getElementById('edit_wilayah');
    const elRef = document.getElementById('edit_kode_pelanggan');
    const elTop = document.getElementById('edit_top_txt');
    const elPpn = document.getElementById('edit_default_ppn');
    const form = document.getElementById('formEditCustomer');
    
    if (elCd) elCd.value = kode;
    const elCdDisplay = document.getElementById('edit_customer_cd_display');
    if (elCdDisplay) elCdDisplay.textContent = kode || '-';
    if (elNm) elNm.value = nama;
    if (elKontak) elKontak.value = kontak || '';
    if (elFax) elFax.value = faxNo || '';
    if (elAlamat) elAlamat.value = (alamat || '').replace(/\\r\\n|\\n|\\r/g, '\n');
    if (elKlas) elKlas.value = klasifikasi || 'MANUAL';
    if (elTier) elTier.value = hargaTierCd || 'UMUM';
    if (elWil) elWil.value = wilayah || '';
    if (elRef) elRef.value = kodePelanggan || '';
    if (elTop) elTop.value = topTxt || '';
    if (elPpn) elPpn.value = defaultPpn || 'NON_PPN';

    setTopFieldsFromText(topTxt || '', 'edit_top_val', 'edit_top_unit', 'edit_top_txt');
    handleKlasifikasiChange('edit');
    
    const baseUrl = (window.masterCustomerConfig && window.masterCustomerConfig.baseUrl) 
        ? window.masterCustomerConfig.baseUrl 
        : '/master-customer';
        
    if (form) {
        form.action = baseUrl.replace(/\/$/, '') + '/' + id;
    }
    
    if (typeof openModal === 'function') {
        openModal('modalEditCustomer');
    }
}

/**
 * Handle perubahan klasifikasi customer pada form tambah/edit
 */
function handleKlasifikasiChange(prefix) {
    const klasifikasiElem = document.getElementById(prefix + '_klasifikasi');
    const topElem = document.getElementById(prefix + '_top_txt');
    const ppnGroup = document.getElementById('group_' + prefix + '_default_ppn');
    const ppnElem = document.getElementById(prefix + '_default_ppn');
    const refElem = document.getElementById(prefix + '_kode_pelanggan');

    if (!klasifikasiElem) return;
    const val = klasifikasiElem.value;

    if (val === 'IFM') {
        if (!topElem || !topElem.value || topElem.value === 'Tinggal 1 Nota' || topElem.value === '1 Nota') {
            setTopFieldsFromText('7 Hari', prefix + '_top_val', prefix + '_top_unit', prefix + '_top_txt');
        }
        if (refElem && !refElem.value) {
            refElem.placeholder = 'Contoh: IFM01.012007';
        }
        if (ppnGroup) ppnGroup.style.display = 'none';
    } else if (val === 'MIDI_ALFA' || val === 'IDM' || val === 'IDM_ALFA') {
        setTopFieldsFromText('-', prefix + '_top_val', prefix + '_top_unit', prefix + '_top_txt');
        if (refElem && !refElem.value) {
            refElem.placeholder = 'Kosong';
        }
        if (ppnGroup) {
            ppnGroup.style.display = 'none';
        }
    } else { // MANUAL
        if (!topElem || !topElem.value || topElem.value === '7 Hari' || topElem.value === '14 Hari') {
            setTopFieldsFromText('1 Nota', prefix + '_top_val', prefix + '_top_unit', prefix + '_top_txt');
        }
        if (refElem && !refElem.value) {
            refElem.placeholder = 'Kode Sales / Toko (Opsional)';
        }
        if (ppnGroup) ppnGroup.style.display = 'block';
    }
}

/**
 * Buka modal konfirmasi nonaktifkan / hapus customer
 */
function openDeleteCustomerModal(id, kode, nama) {
    closeAllActionDropdowns();
    const cdElem = document.getElementById('deleteCustomerCd');
    const nmElem = document.getElementById('deleteCustomerNm');
    const formElem = document.getElementById('formDeleteCustomer');
    
    if (cdElem) cdElem.innerText = kode;
    if (nmElem) nmElem.innerText = nama;
    
    const baseUrl = (window.masterCustomerConfig && window.masterCustomerConfig.baseUrl) 
        ? window.masterCustomerConfig.baseUrl 
        : '/master-customer';
        
    if (formElem) {
        formElem.action = baseUrl.replace(/\/$/, '') + '/' + id;
    }
    
    if (typeof openModal === 'function') {
        openModal('modalDeleteCustomer');
    }
}

// Event listeners untuk input TOP (Create & Edit Modal Customer)
document.addEventListener('DOMContentLoaded', function() {
    ['create', 'edit'].forEach(prefix => {
        const v = document.getElementById(prefix + '_top_val');
        const u = document.getElementById(prefix + '_top_unit');
        if (v && u) {
            v.addEventListener('input', () => updateTopText(prefix + '_top_val', prefix + '_top_unit', prefix + '_top_txt'));
            v.addEventListener('change', () => updateTopText(prefix + '_top_val', prefix + '_top_unit', prefix + '_top_txt'));
            u.addEventListener('change', () => updateTopText(prefix + '_top_val', prefix + '_top_unit', prefix + '_top_txt'));
        }
    });
});

/**
 * Sinkronisasi input angka & unit dropdown TOP ke hidden input top_txt
 */
function updateTopText(valId, unitId, hiddenId) {
    const elVal = document.getElementById(valId);
    const elUnit = document.getElementById(unitId);
    const elHidden = document.getElementById(hiddenId);
    if (!elVal || !elUnit || !elHidden) return;

    const unit = elUnit.value === 'NOTA' ? 'NOTA' : 'HARI';
    elVal.disabled = false;
    elVal.style.backgroundColor = '#ffffff';
    elVal.style.cursor = 'text';

    const num = parseInt(elVal.value, 10);
    const v = isNaN(num) || num < 0 ? 0 : num;
    if (isNaN(num)) elVal.value = 0;

    elHidden.value = unit === 'NOTA' ? (v + ' Nota') : (v + ' Hari');
}

/**
 * Parsing string TOP eksisting dan isi ke input angka & unit dropdown
 */
function setTopFieldsFromText(topStr, valId, unitId, hiddenId) {
    const elVal = document.getElementById(valId);
    const elUnit = document.getElementById(unitId);
    const elHidden = document.getElementById(hiddenId);
    if (!elVal || !elUnit || !elHidden) return;

    elVal.disabled = false;
    elVal.style.backgroundColor = '#ffffff';
    elVal.style.cursor = 'text';

    const str = (topStr || '').trim();
    if (!str || str === '-' || str.toLowerCase().includes('tidak ada')) {
        elUnit.value = 'HARI';
        elVal.value = 0;
        elHidden.value = '0 Hari';
        return;
    }

    const upper = str.toUpperCase();
    if (upper.includes('NOTA')) {
        elUnit.value = 'NOTA';
        const m = upper.match(/\d+/);
        const v = m ? parseInt(m[0], 10) : 0;
        elVal.value = v;
        elHidden.value = v + ' Nota';
        return;
    }

    // Default: Hari
    elUnit.value = 'HARI';
    const m = upper.match(/\d+/);
    const v = m ? parseInt(m[0], 10) : 0;
    elVal.value = v;
    elHidden.value = v + ' Hari';
}

/**
 * Validasi inline custom untuk form Tambah/Edit Customer (menggantikan tooltip bawaan browser)
 */
function validateCustomerForm(form) {
    if (!form) return true;
    const requiredFields = form.querySelectorAll('[required]:not([type="hidden"])');
    let firstInvalid = null;

    requiredFields.forEach(field => {
        const val = (field.value || '').trim();
        const group = field.closest('.form-group');
        const errEl = group ? group.querySelector('.field-error-msg') : null;

        if (!val) {
            if (!firstInvalid) firstInvalid = field;
            field.style.borderColor = '#dc2626';
            field.style.boxShadow = '0 0 0 3px rgba(220, 38, 38, 0.12)';
            if (errEl) {
                const label = field.dataset.label || 'Kolom ini';
                errEl.textContent = `${label} wajib diisi!`;
                errEl.style.display = 'block';
            }
            if (!field.dataset.boundClearErr) {
                field.dataset.boundClearErr = '1';
                field.addEventListener('input', function () {
                    if (this.value.trim() !== '') {
                        this.style.borderColor = '';
                        this.style.boxShadow = '';
                        if (errEl) errEl.style.display = 'none';
                    }
                });
            }
        } else {
            field.style.borderColor = '';
            field.style.boxShadow = '';
            if (errEl) errEl.style.display = 'none';
        }
    });

    if (firstInvalid) {
        firstInvalid.focus();
        return false;
    }
    return true;
}

// Expose fungsi ke window
window.toggleSmartActionDropdown = toggleSmartActionDropdown;
window.closeAllActionDropdowns = closeAllActionDropdowns;
window.editCustomer = editCustomer;
window.openDeleteCustomerModal = openDeleteCustomerModal;
window.handleKlasifikasiChange = handleKlasifikasiChange;
window.updateTopText = updateTopText;
window.setTopFieldsFromText = setTopFieldsFromText;
window.validateCustomerForm = validateCustomerForm;
