/**
 * =========================================================================
 * ERP PT MIRASA - MASTER DATA BARANG FORM JAVASCRIPT (CREATE & EDIT)
 * =========================================================================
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
            if (inputSelect) {
                inputSelect.value = '';
                clearBarangFieldError(inputSelect);
            }
        }
    }
}

function setBarangFieldError(inputEl, message) {
    if (!inputEl) return;
    inputEl.classList.add('is-invalid');
    const form = inputEl.closest('form');
    const errEl = form ? form.querySelector(`.field-error-text[data-error-for="${inputEl.id}"]`) : null;
    if (errEl) {
        errEl.textContent = message;
        errEl.classList.add('is-visible');
    }
}

function clearBarangFieldError(inputEl) {
    if (!inputEl) return;
    inputEl.classList.remove('is-invalid');
    const form = inputEl.closest('form');
    const errEl = form ? form.querySelector(`.field-error-text[data-error-for="${inputEl.id}"]`) : null;
    if (errEl) {
        errEl.textContent = '';
        errEl.classList.remove('is-visible');
    }
}

function clearAllBarangValidation(form) {
    if (!form) return;
    form.querySelectorAll('.is-invalid').forEach(function (el) {
        el.classList.remove('is-invalid');
    });
    form.querySelectorAll('.field-error-text').forEach(function (el) {
        el.textContent = '';
        el.classList.remove('is-visible');
    });
}

function validateBarangForm(form) {
    clearAllBarangValidation(form);

    const errors = [];
    let firstErrorEl = null;

    function addError(el, msg) {
        if (!el) return;
        setBarangFieldError(el, msg);
        errors.push(msg);
        if (!firstErrorEl) {
            firstErrorEl = el;
        }
    }

    const barangCd = document.getElementById('barang_cd');
    const barangNm = document.getElementById('barang_nm');
    const jenisBarangId = document.getElementById('jenis_barang_id');
    const satuanDasarId = document.getElementById('satuan_dasar_id');
    const konversiQty = document.getElementById('konversi_qty');
    const batasMinimumQty = document.getElementById('batas_minimum_qty');
    const hargaBeliStandar = document.getElementById('harga_beli_standar');

    if (barangCd && barangCd.value.trim() === '') {
        addError(barangCd, 'Kode barang wajib diisi.');
    }

    if (barangNm && barangNm.value.trim() === '') {
        addError(barangNm, 'Nama barang wajib diisi.');
    }

    if (jenisBarangId && String(jenisBarangId.value).trim() === '') {
        addError(jenisBarangId, 'Jenis barang wajib dipilih.');
    }

    if (satuanDasarId && String(satuanDasarId.value).trim() === '') {
        addError(satuanDasarId, 'Satuan dasar wajib dipilih.');
    }

    if (konversiQty) {
        const rawKonv = konversiQty.value.trim();
        const numKonv = Number(rawKonv);
        if (rawKonv === '' || Number.isNaN(numKonv) || numKonv < 1) {
            addError(konversiQty, 'Nilai konversi qty minimal 1.');
        }
    }

    if (hargaBeliStandar && hargaBeliStandar.value.trim() !== '') {
        const numHarga = Number(hargaBeliStandar.value);
        if (Number.isNaN(numHarga) || numHarga < 0) {
            addError(hargaBeliStandar, 'Harga beli standar tidak boleh bernilai negatif.');
        }
    }

    if (batasMinimumQty && batasMinimumQty.value.trim() !== '') {
        const numMin = Number(batasMinimumQty.value);
        if (Number.isNaN(numMin) || numMin < 0) {
            addError(batasMinimumQty, 'Batas minimum stok tidak boleh bernilai negatif.');
        }
    }

    return {
        isValid: errors.length === 0,
        errors: errors,
        firstErrorEl: firstErrorEl
    };
}

function showBarangToastError(errors) {
    if (typeof window.showErpToast !== 'function' || !Array.isArray(errors) || errors.length === 0) {
        return;
    }

    if (errors.length === 1) {
        window.showErpToast({
            type: 'error',
            title: 'Periksa Input Formulir',
            message: errors[0],
            duration: 5000
        });
    } else {
        window.showErpToast({
            type: 'error',
            title: `Terdapat ${errors.length} data yang perlu diperiksa:`,
            items: errors,
            duration: 7000
        });
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formBarang');
    const jenisSelect = document.getElementById('jenis_barang_id');
    const barangNmInput = document.getElementById('barang_nm');
    const btnAutoCode = document.getElementById('btnAutoGenerateCode');
    const submitBtn = document.getElementById('btnSubmitBarang');

    if (jenisSelect) {
        toggleKategoriOutputVisibility(jenisSelect);
        jenisSelect.addEventListener('change', function () {
            toggleKategoriOutputVisibility(this);
            if (this.dataset.autoCode === '1' && typeof window.fetchNextCode === 'function') {
                const opt = this.options[this.selectedIndex];
                window.fetchNextCode('barang', 'barang_cd', {
                    jenis: opt?.dataset?.cd || '',
                    name: barangNmInput ? barangNmInput.value : ''
                });
            }
        });
    }

    if (barangNmInput && barangNmInput.dataset.autoCode === '1') {
        barangNmInput.addEventListener('input', function () {
            if (typeof window.debounceCodeFromName === 'function') {
                const opt = jenisSelect ? jenisSelect.options[jenisSelect.selectedIndex] : null;
                window.debounceCodeFromName('barang', 'barang_nm', 'barang_cd', {
                    jenis: opt?.dataset?.cd || ''
                });
            }
        });
    }

    if (btnAutoCode) {
        btnAutoCode.addEventListener('click', function () {
            if (typeof window.fetchNextCode === 'function') {
                const opt = jenisSelect ? jenisSelect.options[jenisSelect.selectedIndex] : null;
                window.fetchNextCode('barang', 'barang_cd', {
                    jenis: opt?.dataset?.cd || '',
                    name: barangNmInput ? barangNmInput.value : ''
                });
            }
        });
    }

    if (form) {
        form.querySelectorAll('.brg-form-control').forEach(function (field) {
            field.addEventListener('input', function () {
                clearBarangFieldError(this);
            });
            field.addEventListener('change', function () {
                clearBarangFieldError(this);
            });
        });

        form.addEventListener('submit', function (e) {
            const result = validateBarangForm(form);
            if (!result.isValid) {
                e.preventDefault();
                showBarangToastError(result.errors);
                if (result.firstErrorEl) {
                    result.firstErrorEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    try {
                        result.firstErrorEl.focus({ preventScroll: true });
                    } catch (err) {
                        try {
                            result.firstErrorEl.focus();
                        } catch (e2) {}
                    }
                }
                return false;
            }

            if (submitBtn) {
                submitBtn.classList.add('is-loading');
                submitBtn.disabled = true;
            }
            return true;
        });
    }
});

window.toggleKategoriOutputVisibility = toggleKategoriOutputVisibility;
