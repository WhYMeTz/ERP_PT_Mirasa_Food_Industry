/**
 * =========================================================================
 * ERP PT MIRASA - MASTER SUPPLIER FORM JAVASCRIPT (CREATE & EDIT)
 * =========================================================================
 */

(function () {
    const config = window.supplierFormConfig || {};
    const isEdit = Boolean(config.isEdit);
    const generateCodeUrl = config.generateCodeUrl || '/ajax/generate-code';
    const storeJenisUrl = config.storeJenisUrl || '/master-supplier/jenis';
    const csrfToken = config.csrfToken || '';

    const form = document.getElementById('formSupplier');
    const codeInput = document.getElementById('supplier_cd');
    const nameInput = document.getElementById('supplier_nm');
    const jenisSelect = document.getElementById('jenis_supplier_id');
    const emailInput = document.getElementById('email');
    const topInput = document.getElementById('top_hari');
    const btnRegenerate = document.getElementById('btnRegenerateSupplierCode');

    const errorBanner = document.getElementById('supClientErrorBanner');
    const errorList = document.getElementById('supClientErrorList');
    const submitButtons = [
        document.getElementById('btnSubmitSupplier'),
        document.getElementById('btnSubmitSupplierFooter'),
    ].filter(Boolean);

    const btnToggleJenis = document.getElementById('btnToggleJenisBox');
    const jenisBox = document.getElementById('supJenisBox');
    const jenisCdInput = document.getElementById('new_jenis_cd');
    const jenisNmInput = document.getElementById('new_jenis_nm');
    const btnSaveJenis = document.getElementById('btnSaveJenisSupplier');
    const btnCancelJenis = document.getElementById('btnCancelJenisSupplier');
    const jenisErrorEl = document.getElementById('new_jenis_error');

    let isCodeManuallyEdited = isEdit;
    let isSubmitting = false;
    let codeDebounceTimer = null;

    if (codeInput) {
        codeInput.addEventListener('input', () => {
            isCodeManuallyEdited = true;
            codeInput.value = codeInput.value.toUpperCase().replace(/\s+/g, '');
        });
    }

    async function fetchGeneratedSupplierCode(force = false) {
        if (!codeInput) return;
        if (!force && (isEdit || isCodeManuallyEdited)) return;

        const nameVal = nameInput ? nameInput.value.trim() : '';
        let jenisCd = '';
        if (jenisSelect && jenisSelect.selectedIndex >= 0) {
            const opt = jenisSelect.options[jenisSelect.selectedIndex];
            jenisCd = opt ? (opt.getAttribute('data-kode') || '') : '';
        }

        const params = new URLSearchParams({
            type: 'supplier',
            name: nameVal,
            jenis: jenisCd,
        });

        try {
            const res = await fetch(`${generateCodeUrl}?${params.toString()}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });
            if (!res.ok) return;
            const data = await res.json();
            if (data && data.code) {
                codeInput.value = data.code;
            }
        } catch (_err) {
            // Abaikan error jaringan sementara; pengguna tetap bisa mengisi manual
        }
    }

    if (!isEdit && nameInput) {
        nameInput.addEventListener('input', () => {
            if (isCodeManuallyEdited) return;
            clearTimeout(codeDebounceTimer);
            codeDebounceTimer = setTimeout(() => {
                fetchGeneratedSupplierCode(false);
            }, 320);
        });
    }

    if (!isEdit && jenisSelect) {
        jenisSelect.addEventListener('change', () => {
            if (!isCodeManuallyEdited) {
                fetchGeneratedSupplierCode(false);
            }
        });
    }

    if (btnRegenerate) {
        btnRegenerate.addEventListener('click', () => {
            isCodeManuallyEdited = false;
            fetchGeneratedSupplierCode(true);
        });
    }

    // Inline Tambah Jenis Supplier
    function closeJenisBox() {
        if (!jenisBox) return;
        jenisBox.classList.add('is-hidden');
        if (jenisCdInput) jenisCdInput.value = '';
        if (jenisNmInput) jenisNmInput.value = '';
        if (jenisErrorEl) jenisErrorEl.textContent = '';
    }

    if (btnToggleJenis && jenisBox) {
        btnToggleJenis.addEventListener('click', () => {
            const willOpen = jenisBox.classList.contains('is-hidden');
            jenisBox.classList.toggle('is-hidden');
            if (willOpen && jenisCdInput) {
                jenisCdInput.focus();
            }
        });
    }

    if (btnCancelJenis) {
        btnCancelJenis.addEventListener('click', closeJenisBox);
    }

    async function saveJenisSupplier() {
        if (!jenisCdInput || !jenisNmInput || !jenisErrorEl) return;
        const cd = jenisCdInput.value.trim().toUpperCase();
        const nm = jenisNmInput.value.trim();

        jenisErrorEl.textContent = '';
        if (!cd || !nm) {
            jenisErrorEl.textContent = 'Kode dan nama jenis supplier wajib diisi.';
            return;
        }

        if (btnSaveJenis) btnSaveJenis.disabled = true;

        try {
            const res = await fetch(storeJenisUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    jenis_supplier_cd: cd,
                    jenis_supplier_nm: nm,
                }),
            });

            const data = await res.json();
            if (!res.ok) {
                const msg = data?.message || 'Gagal menambahkan jenis supplier.';
                jenisErrorEl.textContent = msg;
                return;
            }

            if (data?.data && jenisSelect) {
                const opt = document.createElement('option');
                opt.value = data.data.jenis_supplier_id;
                opt.textContent = `${data.data.jenis_supplier_nm} (${data.data.jenis_supplier_cd})`;
                opt.setAttribute('data-kode', data.data.jenis_supplier_cd || '');
                opt.selected = true;
                jenisSelect.appendChild(opt);
                if (!isEdit && !isCodeManuallyEdited) {
                    fetchGeneratedSupplierCode(false);
                }
            }

            closeJenisBox();
        } catch (_err) {
            jenisErrorEl.textContent = 'Terjadi kesalahan jaringan saat menyimpan jenis supplier.';
        } finally {
            if (btnSaveJenis) btnSaveJenis.disabled = false;
        }
    }

    if (btnSaveJenis) {
        btnSaveJenis.addEventListener('click', saveJenisSupplier);
    }

    if (jenisBox) {
        jenisBox.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                saveJenisSupplier();
            }
        });
    }

    // Validasi & Anti Double-Submit
    function clearClientErrors() {
        if (errorBanner) errorBanner.classList.add('is-hidden');
        if (errorList) errorList.innerHTML = '';
        if (form) {
            form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        }
    }

    function validateForm() {
        clearClientErrors();
        const errors = [];
        let firstInvalid = null;

        const addErr = (el, msg) => {
            errors.push(msg);
            if (el) {
                el.classList.add('is-invalid');
                if (!firstInvalid) firstInvalid = el;
            }
        };

        const nm = nameInput ? nameInput.value.trim() : '';
        if (!nm) {
            addErr(nameInput, 'Nama supplier wajib diisi.');
        }

        const cd = codeInput ? codeInput.value.trim() : '';
        if (!cd) {
            addErr(codeInput, 'Kode supplier wajib diisi.');
        } else if (/[\s\/]/.test(cd)) {
            addErr(codeInput, 'Kode supplier tidak boleh mengandung spasi atau karakter garis miring (/).');
        }

        if (emailInput && emailInput.value.trim() !== '') {
            const emailVal = emailInput.value.trim();
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(emailVal)) {
                addErr(emailInput, 'Format alamat email tidak valid.');
            }
        }

        if (topInput && topInput.value.trim() !== '') {
            const topVal = Number(topInput.value);
            if (!Number.isInteger(topVal) || topVal < 0 || topVal > 365) {
                addErr(topInput, 'Term of Payment (TOP) harus berupa angka bulat antara 0 sampai 365 hari.');
            }
        }

        if (errors.length > 0) {
            if (errorList) {
                errors.forEach((msg) => {
                    const li = document.createElement('li');
                    li.textContent = msg;
                    errorList.appendChild(li);
                });
            }
            if (errorBanner) {
                errorBanner.classList.remove('is-hidden');
                errorBanner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
            if (firstInvalid) {
                firstInvalid.focus();
            }
            return false;
        }

        return true;
    }

    if (form) {
        form.addEventListener('submit', (e) => {
            if (isSubmitting) {
                e.preventDefault();
                return;
            }

            if (!validateForm()) {
                e.preventDefault();
                return;
            }

            isSubmitting = true;
            submitButtons.forEach((btn) => {
                btn.disabled = true;
                const label = btn.querySelector('span');
                if (label) {
                    label.textContent = 'Menyimpan...';
                } else {
                    btn.textContent = 'Menyimpan...';
                }
            });
        });
    }
})();
