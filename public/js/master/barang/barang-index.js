/**
 * =========================================================================
 * ERP PT MIRASA - MASTER DATA BARANG INDEX JAVASCRIPT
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

window.addEventListener('click', function(e) {
    if (!e.target.closest('.action-dropdown-menu') && !e.target.closest('.btn-action-trigger')) {
        closeAllActionDropdowns();
    }
});

window.addEventListener('scroll', function() {
    if (activeDropdownMenu && activeTriggerButton) {
        positionActionDropdown(activeTriggerButton, activeDropdownMenu);
    }
}, true);

window.addEventListener('resize', closeAllActionDropdowns);

/**
 * =========================================================================
 * Inline Validation & Toast Helpers
 * =========================================================================
 */
function clearFormValidation(form) {
    if (!form) return;
    form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    form.querySelectorAll('.field-error-text').forEach(el => {
        el.textContent = '';
        el.classList.remove('is-visible');
    });
}

function setFieldError(inputEl, message) {
    if (!inputEl) return;
    inputEl.classList.add('is-invalid');
    const form = inputEl.closest('form');
    const errEl = form ? form.querySelector(`.field-error-text[data-error-for="${inputEl.id}"]`) : null;
    if (errEl) {
        errEl.textContent = message;
        errEl.classList.add('is-visible');
    }
}

function clearFieldError(inputEl) {
    if (!inputEl) return;
    inputEl.classList.remove('is-invalid');
    const form = inputEl.closest('form');
    const errEl = form ? form.querySelector(`.field-error-text[data-error-for="${inputEl.id}"]`) : null;
    if (errEl) {
        errEl.textContent = '';
        errEl.classList.remove('is-visible');
    }
}

function notifyValidationErrors(errors) {
    if (typeof window.showErpToast === 'function') {
        window.showErpToast({
            type: 'error',
            title: 'Validasi Formulir Gagal',
            items: errors,
            duration: 5000
        });
    }
}

function validateBarangForm(prefix) {
    const form = document.getElementById(prefix === 'create' ? 'formTambahBarang' : 'formEditBarang');
    clearFormValidation(form);

    const errors = [];
    let firstInvalid = null;

    const markError = (id, msg) => {
        const el = document.getElementById(id);
        setFieldError(el, msg);
        errors.push(msg);
        if (!firstInvalid && el) firstInvalid = el;
    };

    const kode = document.getElementById(`${prefix}_barang_cd`);
    if (!kode || !kode.value.trim()) {
        markError(`${prefix}_barang_cd`, 'Kode Barang wajib diisi.');
    }

    const nama = document.getElementById(`${prefix}_barang_nm`);
    if (!nama || !nama.value.trim()) {
        markError(`${prefix}_barang_nm`, 'Nama Barang wajib diisi.');
    }

    const jenis = document.getElementById(`${prefix}_jenis_barang_id`);
    if (!jenis || !jenis.value) {
        markError(`${prefix}_jenis_barang_id`, 'Jenis Barang wajib dipilih.');
    }

    const satuanDasar = document.getElementById(`${prefix}_satuan_dasar_id`);
    if (!satuanDasar || !satuanDasar.value) {
        markError(`${prefix}_satuan_dasar_id`, 'Satuan Dasar wajib dipilih.');
    }

    const konversi = document.getElementById(`${prefix}_konversi_qty`);
    const konversiVal = parseFloat(konversi ? konversi.value : '');
    if (isNaN(konversiVal) || konversiVal < 1) {
        markError(`${prefix}_konversi_qty`, 'Nilai Konversi Qty minimal 1.');
    }

    const batasMin = document.getElementById(`${prefix}_batas_minimum_qty`);
    if (batasMin && batasMin.value !== '' && parseFloat(batasMin.value) < 0) {
        markError(`${prefix}_batas_minimum_qty`, 'Batas Minimum tidak boleh bernilai negatif.');
    }

    const hargaStandar = document.getElementById(`${prefix}_harga_beli_standar`);
    if (hargaStandar && hargaStandar.value !== '' && parseFloat(hargaStandar.value) < 0) {
        markError(`${prefix}_harga_beli_standar`, 'Harga Beli Standar tidak boleh bernilai negatif.');
    }

    if (errors.length > 0) {
        if (firstInvalid) firstInvalid.focus();
        notifyValidationErrors(errors);
        return false;
    }

    return true;
}

function validateImportForm() {
    const form = document.getElementById('formImportBarang');
    clearFormValidation(form);

    const fileInput = document.getElementById('excel_file');
    if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
        setFieldError(fileInput, 'Silakan pilih file Excel atau CSV terlebih dahulu.');
        if (fileInput) fileInput.focus();
        notifyValidationErrors(['Silakan pilih file Excel (.xlsx / .xls) atau CSV terlebih dahulu.']);
        return false;
    }

    const file = fileInput.files[0];
    const allowedExt = ['xlsx', 'xls', 'csv'];
    const ext = (file.name.split('.').pop() || '').toLowerCase();
    if (!allowedExt.includes(ext)) {
        setFieldError(fileInput, 'Format file harus .xlsx, .xls, atau .csv.');
        fileInput.focus();
        notifyValidationErrors(['Format file harus berupa Excel (.xlsx / .xls) atau CSV.']);
        return false;
    }

    if (file.size > 10 * 1024 * 1024) {
        setFieldError(fileInput, 'Ukuran file melebihi batas maksimal 10MB.');
        fileInput.focus();
        notifyValidationErrors(['Ukuran file tidak boleh melebihi 10MB.']);
        return false;
    }

    return true;
}

/**
 * =========================================================================
 * Modal Triggers & Handlers
 * =========================================================================
 */
function openCreateBarangModal() {
    const form = document.getElementById('formTambahBarang');
    clearFormValidation(form);
    openModal('modalTambahBarang');
}

function openImportBarangModal() {
    const form = document.getElementById('formImportBarang');
    clearFormValidation(form);
    openModal('modalImportBarang');
}

/**
 * Buka modal konfirmasi hapus / nonaktifkan barang
 */
function openDeleteBarangModal(id, code, name) {
    const cdElem = document.getElementById('deleteBarangCd');
    const nmElem = document.getElementById('deleteBarangNm');
    const formElem = document.getElementById('formDeleteBarang');

    if (cdElem) cdElem.innerText = code;
    if (nmElem) nmElem.innerText = name;

    const baseUrl = window.masterBarangBaseUrl || '/master-barang';
    if (formElem) formElem.action = baseUrl.replace(/\/$/, '') + '/' + id;

    openModal('modalDeleteBarang');
}

/**
 * Buka modal edit barang dan isi nilainya
 */
function editBarang(id, kode, nama, jenisId, satuanDasarId, satuanBesarId, konversi, batasMin, hargaStandar, hargaJual, hargaIdmAlfa, hargaMidi, hargaSmg, hargaCkl, kategoriOutput) {
    const formEdit = document.getElementById('formEditBarang');
    clearFormValidation(formEdit);

    const elKode = document.getElementById('edit_barang_cd');
    const elNama = document.getElementById('edit_barang_nm');
    const elJenis = document.getElementById('edit_jenis_barang_id');
    const elSatuanDasar = document.getElementById('edit_satuan_dasar_id');
    const elSatuanBesar = document.getElementById('edit_satuan_besar_id');
    const elKonversi = document.getElementById('edit_konversi_qty');
    const elBatasMin = document.getElementById('edit_batas_minimum_qty');
    const elHargaStandar = document.getElementById('edit_harga_beli_standar');
    const elHargaJual = document.getElementById('edit_harga_jual');
    const elHargaIdmAlfa = document.getElementById('edit_harga_jual_idm_alfa');
    const elHargaMidi = document.getElementById('edit_harga_jual_alfamidi');
    const elHargaSmg = document.getElementById('edit_harga_jual_ifm_smg');
    const elHargaCkl = document.getElementById('edit_harga_jual_ifm_ckl');
    const elKatOutput = document.getElementById('edit_kategori_output_cd');
    const elId = document.getElementById('edit_barang_id');

    if (elKode) elKode.value = kode;
    if (elNama) elNama.value = nama;
    if (elJenis) elJenis.value = jenisId;
    if (elSatuanDasar) elSatuanDasar.value = satuanDasarId;
    if (elSatuanBesar) elSatuanBesar.value = satuanBesarId || '';
    if (elKonversi) elKonversi.value = konversi;
    if (elBatasMin) elBatasMin.value = batasMin || 0;
    if (elHargaStandar) elHargaStandar.value = parseFloat(hargaStandar) > 0 ? parseFloat(hargaStandar) : '';
    if (elHargaJual) elHargaJual.value = parseFloat(hargaJual) > 0 ? parseFloat(hargaJual) : '';
    if (elHargaIdmAlfa) elHargaIdmAlfa.value = parseFloat(hargaIdmAlfa) > 0 ? parseFloat(hargaIdmAlfa) : '';
    if (elHargaMidi) elHargaMidi.value = parseFloat(hargaMidi) > 0 ? parseFloat(hargaMidi) : '';
    if (elHargaSmg) elHargaSmg.value = parseFloat(hargaSmg) > 0 ? parseFloat(hargaSmg) : '';
    if (elHargaCkl) elHargaCkl.value = parseFloat(hargaCkl) > 0 ? parseFloat(hargaCkl) : '';
    if (elKatOutput) elKatOutput.value = kategoriOutput || '';
    if (elId) elId.value = id;

    toggleKategoriOutputVisibility(elJenis, 'grp_edit_kategori_output', 'edit_kategori_output_cd');
    if (elKatOutput && kategoriOutput) {
        elKatOutput.value = kategoriOutput;
    }

    const baseUrl = window.masterBarangBaseUrl || '/master-barang';
    if (formEdit) formEdit.action = baseUrl.replace(/\/$/, '') + '/' + id;

    openModal('modalEditBarang');
}

/**
 * Toggle Kategori Output Produksi hanya tampil saat Jenis Barang = WIP atau FG
 */
function toggleKategoriOutputVisibility(selectElem, targetBoxId = 'grp_kategori_output', inputSelectId = 'kategori_output_cd') {
    if (!selectElem) return;
    const opt = selectElem.options[selectElem.selectedIndex];
    const cd = (opt?.dataset?.cd || opt?.textContent || '').toUpperCase();
    const isWipOrFg = cd.includes('WIP') || cd.includes('FG');
    const box = document.getElementById(targetBoxId);
    if (box) {
        box.style.display = isWipOrFg ? 'block' : 'none';
        if (!isWipOrFg) {
            const inputSelect = document.getElementById(inputSelectId);
            if (inputSelect) inputSelect.value = '';
        }
    }
}

/**
 * =========================================================================
 * Quick Jump & Per Page Selector Helpers (Aligned with PO Pembelian)
 * =========================================================================
 */
function jumpToBarangPage(maxPage) {
    const input = document.getElementById('brgJumpPageInput');
    if (!input) return;
    let page = parseInt(input.value, 10);
    if (isNaN(page) || page < 1) page = 1;
    if (maxPage && page > maxPage) page = maxPage;

    const url = new URL(window.location.href);
    const curPage = parseInt(url.searchParams.get('page') || '1', 10);
    if (page === curPage) return;

    url.searchParams.set('page', page);
    window.location.href = url.toString();
}

function changeBarangPerPage(size) {
    const url = new URL(window.location.href);
    url.searchParams.set('per_page', size);
    url.searchParams.set('page', 1);
    window.location.href = url.toString();
}

/**
 * Bind form submit validation & live field error clearing
 */
document.addEventListener('DOMContentLoaded', function() {
    const formCreate = document.getElementById('formTambahBarang');
    if (formCreate) {
        formCreate.addEventListener('submit', function(e) {
            if (!validateBarangForm('create')) {
                e.preventDefault();
            }
        });
    }

    const formEdit = document.getElementById('formEditBarang');
    if (formEdit) {
        formEdit.addEventListener('submit', function(e) {
            if (!validateBarangForm('edit')) {
                e.preventDefault();
            }
        });
    }

    const formImport = document.getElementById('formImportBarang');
    if (formImport) {
        formImport.addEventListener('submit', function(e) {
            if (!validateImportForm()) {
                e.preventDefault();
            }
        });
    }

    document.querySelectorAll('#formTambahBarang .brg-form-control, #formEditBarang .brg-form-control, #formImportBarang .brg-form-control').forEach(el => {
        el.addEventListener('input', () => clearFieldError(el));
        el.addEventListener('change', () => clearFieldError(el));
    });

    // Smart Live Search (tanpa tombol Cari — auto-submit dengan debounce)
    const brgSearchInput = document.getElementById('brgSmartSearchInput');
    const brgFilterForm = document.getElementById('brgFilterForm');
    if (brgSearchInput && brgFilterForm) {
        let brgSearchTimer = null;
        brgSearchInput.addEventListener('input', function() {
            clearTimeout(brgSearchTimer);
            brgSearchTimer = setTimeout(() => {
                brgFilterForm.submit();
            }, 400);
        });
        if (brgSearchInput.value.trim() !== '') {
            const len = brgSearchInput.value.length;
            brgSearchInput.focus();
            brgSearchInput.setSelectionRange(len, len);
        }
    }
});

// Expose fungsi ke scope global window
window.toggleSmartActionDropdown = toggleSmartActionDropdown;
window.closeAllActionDropdowns = closeAllActionDropdowns;
window.openCreateBarangModal = openCreateBarangModal;
window.openImportBarangModal = openImportBarangModal;
window.openDeleteBarangModal = openDeleteBarangModal;
window.editBarang = editBarang;
window.toggleKategoriOutputVisibility = toggleKategoriOutputVisibility;
window.jumpToBarangPage = jumpToBarangPage;
window.changeBarangPerPage = changeBarangPerPage;
