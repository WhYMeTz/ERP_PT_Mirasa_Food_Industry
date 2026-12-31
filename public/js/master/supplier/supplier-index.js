/**
 * =========================================================================
 * ERP PT MIRASA - MASTER SUPPLIER INDEX JAVASCRIPT
 * =========================================================================
 */

(function () {
    const config = window.supplierIndexConfig || {};
    const indexUrl = config.indexUrl || '/master-supplier';
    const baseUrl = config.baseUrl || '/master-supplier';
    const storeUrl = config.storeUrl || '/master-supplier';
    const generateCodeUrl = config.generateCodeUrl || '/ajax/generate-code';
    const storeJenisUrl = config.storeJenisUrl || '/master-supplier/jenis';
    const csrfToken = config.csrfToken || '';

    const form = document.getElementById('formSupplierFilter');
    const searchInput = document.getElementById('supSearchInput');
    const jenisSelect = document.getElementById('supFilterJenis');
    const kotaSelect = document.getElementById('supFilterKota');
    const topSelect = document.getElementById('supFilterTop');
    const statusSelect = document.getElementById('supFilterStatus');
    const perPageInput = document.getElementById('supFilterPerPage');
    const resetBtn = document.getElementById('supResetFilterBtn');
    const tableWrapper = document.getElementById('supTableWrapper');
    const loadingText = document.getElementById('supLiveLoadingText');
    const errorBanner = document.getElementById('supLiveFilterError');
    const retryBtn = document.getElementById('supLiveFilterRetry');
    const totalBadgeCount = document.getElementById('supTotalBadgeCount');

    let searchTimer = null;
    let activeController = null;
    let lastRequestedUrl = null;

    function buildFilterParams(extra = {}) {
        const params = new URLSearchParams();
        if (searchInput && searchInput.value.trim() !== '') {
            params.set('search', searchInput.value.trim());
        }
        if (jenisSelect && jenisSelect.value !== '') {
            params.set('jenis', jenisSelect.value);
        }
        if (kotaSelect && kotaSelect.value !== '') {
            params.set('kota', kotaSelect.value);
        }
        if (topSelect && topSelect.value !== '') {
            params.set('top', topSelect.value);
        }
        if (statusSelect && statusSelect.value !== '') {
            params.set('status', statusSelect.value);
        }
        if (perPageInput && perPageInput.value !== '') {
            params.set('per_page', perPageInput.value);
        }
        Object.keys(extra).forEach((k) => {
            if (extra[k] !== null && extra[k] !== undefined && extra[k] !== '') {
                params.set(k, String(extra[k]));
            }
        });
        return params;
    }

    function syncResetButton() {
        if (!resetBtn) return;
        const hasSearch = searchInput && searchInput.value.trim() !== '';
        const hasJenis = jenisSelect && jenisSelect.value !== '';
        const hasKota = kotaSelect && kotaSelect.value !== '';
        const hasTop = topSelect && topSelect.value !== '';
        const hasStatus = statusSelect && statusSelect.value !== '' && statusSelect.value !== 'aktif';
        const active = hasSearch || hasJenis || hasKota || hasTop || hasStatus;
        resetBtn.classList.toggle('is-hidden', !active);
    }

    function syncStatusTabs(currentStatus) {
        document.querySelectorAll('.sup-status-tab[data-status-value]').forEach((tab) => {
            const val = tab.getAttribute('data-status-value') || 'aktif';
            tab.classList.toggle('active', val === (currentStatus || 'aktif'));
        });
    }

    function updateMetrics(metrics) {
        if (!metrics) return;
        const map = {
            total_aktif: metrics.total_aktif,
            bahan_baku: metrics.bahan_baku,
            pendukung_jasa: metrics.pendukung_jasa,
            avg_top: metrics.avg_top !== undefined ? `${metrics.avg_top} hari` : undefined,
        };
        Object.keys(map).forEach((key) => {
            const el = document.querySelector(`[data-sup-metric="${key}"]`);
            if (el && map[key] !== undefined) {
                el.textContent = key === 'avg_top'
                    ? map[key]
                    : Number(map[key]).toLocaleString('id-ID');
            }
        });
    }

    async function fetchTable(targetUrl) {
        if (!tableWrapper) return;
        lastRequestedUrl = targetUrl;

        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();

        if (loadingText) loadingText.classList.remove('is-hidden');
        if (errorBanner) errorBanner.classList.add('is-hidden');

        try {
            const urlObj = new URL(targetUrl, window.location.origin);
            urlObj.searchParams.set('ajax_refresh', '1');

            const res = await fetch(urlObj.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                signal: activeController.signal,
            });

            if (!res.ok) {
                throw new Error(`HTTP ${res.status}`);
            }

            const data = await res.json();
            if (data.table_html !== undefined) {
                tableWrapper.innerHTML = data.table_html;
            }
            if (totalBadgeCount && data.total !== undefined) {
                totalBadgeCount.textContent = Number(data.total).toLocaleString('id-ID');
            }
            updateMetrics(data.metrics);

            // Sync browser URL without ajax_refresh
            const cleanUrl = new URL(targetUrl, window.location.origin);
            cleanUrl.searchParams.delete('ajax_refresh');
            window.history.replaceState({}, '', cleanUrl.pathname + cleanUrl.search);
        } catch (err) {
            if (err.name === 'AbortError') return;
            if (errorBanner) errorBanner.classList.remove('is-hidden');
        } finally {
            if (loadingText) loadingText.classList.add('is-hidden');
        }
    }

    function triggerFilterRefresh(page = null) {
        const params = buildFilterParams(page ? { page } : {});
        syncResetButton();
        syncStatusTabs(statusSelect ? statusSelect.value : 'aktif');
        const qs = params.toString();
        const url = qs ? `${indexUrl}?${qs}` : indexUrl;
        fetchTable(url);
    }

    function refreshTable() {
        if (lastRequestedUrl) {
            fetchTable(lastRequestedUrl);
        } else {
            triggerFilterRefresh();
        }
    }

    let toastTimer = null;
    function showSupplierToast(message, isError = false) {
        let toast = document.getElementById('supActionToast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'supActionToast';
            toast.className = 'sup-toast';
            toast.setAttribute('role', 'status');
            toast.setAttribute('aria-live', 'polite');
            document.body.appendChild(toast);
        }
        toast.textContent = message;
        toast.classList.toggle('is-error', isError);
        toast.classList.add('is-visible');

        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toast.classList.remove('is-visible');
        }, 3000);
    }

    document.addEventListener('click', async (e) => {
        const toggleBtn = e.target.closest('.btn-toggle-status-supplier');
        if (!toggleBtn) return;

        e.preventDefault();
        e.stopPropagation();

        if (toggleBtn.disabled) return;

        const id = toggleBtn.getAttribute('data-id');
        const url = toggleBtn.getAttribute('data-url') || (id ? `${baseUrl}/${id}/toggle-status` : '');
        if (!url) return;

        closeAllDropdowns();
        toggleBtn.disabled = true;

        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({}),
            });

            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.success) {
                throw new Error(data.message || `Gagal mengubah status supplier (HTTP ${res.status}).`);
            }

            showSupplierToast(data.message || 'Status supplier berhasil diperbarui.');
            refreshTable();
        } catch (err) {
            showSupplierToast(err.message || 'Terjadi kesalahan saat mengubah status supplier.', true);
            toggleBtn.disabled = false;
        }
    });

    if (form) {
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            triggerFilterRefresh();
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                triggerFilterRefresh();
            }, 350);
        });
    }

    [jenisSelect, kotaSelect, topSelect, statusSelect].forEach((sel) => {
        if (sel) {
            sel.addEventListener('change', () => {
                triggerFilterRefresh();
            });
        }
    });

    document.querySelectorAll('.sup-status-tab[data-status-value]').forEach((tab) => {
        tab.addEventListener('click', (e) => {
            e.preventDefault();
            const val = tab.getAttribute('data-status-value') || 'aktif';
            if (statusSelect) {
                statusSelect.value = val;
            }
            triggerFilterRefresh();
        });
    });

    if (retryBtn) {
        retryBtn.addEventListener('click', () => {
            if (lastRequestedUrl) {
                fetchTable(lastRequestedUrl);
            } else {
                triggerFilterRefresh();
            }
        });
    }

    // Delegated click for pagination links inside #supTableWrapper
    if (tableWrapper) {
        tableWrapper.addEventListener('click', (e) => {
            const pageLink = e.target.closest('.sup-page-number[href], .sup-page-btn[href]');
            if (pageLink) {
                e.preventDefault();
                fetchTable(pageLink.getAttribute('href'));
            }
        });

        // Double-click row to view supplier detail modal
        tableWrapper.addEventListener('dblclick', (e) => {
            if (e.target.closest('button, a, .action-dropdown-menu, input, select')) {
                return;
            }
            const row = e.target.closest('tr[data-supplier-id]');
            if (row) {
                const supplierId = row.getAttribute('data-supplier-id');
                if (supplierId) {
                    window.openDetailSupplierModal(supplierId);
                }
            }
        });
    }

    window.changeSupplierPerPage = function (value) {
        if (perPageInput) {
            perPageInput.value = value;
        }
        triggerFilterRefresh(1);
    };

    window.jumpToSupplierPage = function (maxPage) {
        const input = document.getElementById('supJumpPageInput');
        if (!input) return;
        let page = parseInt(input.value, 10);
        if (Number.isNaN(page) || page < 1) page = 1;
        if (page > maxPage) page = maxPage;
        input.value = page;
        triggerFilterRefresh(page);
    };

    // Modal Helpers
    window.openSupModal = function (modalId) {
        const modal = document.getElementById(modalId);
        if (!modal) return;
        modal.classList.add('is-open');
        document.body.style.overflow = 'hidden';
    };

    window.closeSupModal = function (modalId) {
        const modal = document.getElementById(modalId);
        if (!modal) return;
        modal.classList.remove('is-open');
        document.body.style.overflow = '';
    };

    window.openImportSupplierModal = function () {
        window.openSupModal('modalImportSupplier');
    };

    window.openDeleteSupplierModal = function (id, code, name) {
        const formDel = document.getElementById('formDeleteSupplier');
        const elCd = document.getElementById('deleteSupplierCd');
        const elNm = document.getElementById('deleteSupplierNm');

        if (formDel) {
            formDel.action = `${baseUrl}/${id}`;
        }
        if (elCd) elCd.textContent = code || '-';
        if (elNm) elNm.textContent = name || '-';

        window.openSupModal('modalDeleteSupplier');
    };

    document.addEventListener('click', (e) => {
        if (e.target.classList.contains('sup-modal-backdrop')) {
            e.target.classList.remove('is-open');
            document.body.style.overflow = '';
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.sup-modal-backdrop.is-open').forEach((m) => {
                m.classList.remove('is-open');
            });
            document.body.style.overflow = '';
        }
    });

    // =========================================================================
    // MODAL FORM CREATE / EDIT SUPPLIER
    // =========================================================================
    const modalForm = document.getElementById('formSupplierModal');
    const modalTitle = document.getElementById('modalFormSupplierTitle');
    const modalCodeBadge = document.getElementById('supModalCodeBadge');
    const modalMethodInput = document.getElementById('supFormMethod');
    const modalModeInput = document.getElementById('supModalMode');
    const modalEditIdInput = document.getElementById('supEditId');
    const modalFormLoading = document.getElementById('supModalFormLoading');
    const modalStatusField = document.getElementById('supModalStatusField');
    const modalClientErrBanner = document.getElementById('supModalClientErrorBanner');
    const modalClientErrList = document.getElementById('supModalClientErrorList');
    const modalServerErrBanner = document.getElementById('supModalServerErrorBanner');
    const btnModalSubmit = document.getElementById('btnModalSubmitSupplier');

    const mNama = document.getElementById('sup_modal_supplier_nm');
    const mKode = document.getElementById('sup_modal_supplier_cd');
    const mKota = document.getElementById('sup_modal_kota_nm');
    const mJenis = document.getElementById('sup_modal_jenis_supplier_id');
    const mAlamat = document.getElementById('sup_modal_alamat_txt');
    const mActive = document.getElementById('sup_modal_active_st');
    const mCp = document.getElementById('sup_modal_cp_nm');
    const mKontak = document.getElementById('sup_modal_kontak_no');
    const mEmail = document.getElementById('sup_modal_email');
    const mNpwp = document.getElementById('sup_modal_npwp_no');
    const mBank = document.getElementById('sup_modal_bank_nm');
    const mRekening = document.getElementById('sup_modal_rekening_no');
    const mTop = document.getElementById('sup_modal_top_hari');
    const btnModalRegen = document.getElementById('btnModalRegenerateCode');

    const btnModalToggleJenis = document.getElementById('btnModalToggleJenisBox');
    const modalJenisBox = document.getElementById('supModalJenisBox');
    const modalJenisCd = document.getElementById('modal_new_jenis_cd');
    const modalJenisNm = document.getElementById('modal_new_jenis_nm');
    const btnModalSaveJenis = document.getElementById('btnModalSaveJenisSupplier');
    const btnModalCancelJenis = document.getElementById('btnModalCancelJenisSupplier');
    const modalJenisErr = document.getElementById('modal_new_jenis_error');

    let isModalEdit = config.oldModalMode === 'edit';
    let isModalCodeManuallyEdited = isModalEdit;
    let isModalSubmitting = false;
    let modalCodeTimer = null;

    function closeAllDropdowns() {
        document.querySelectorAll('.action-dropdown-menu.show').forEach((menu) => {
            menu.classList.remove('show');
        });
    }

    function clearModalFormErrors(hideServerBanner = true) {
        if (modalClientErrBanner) modalClientErrBanner.classList.add('is-hidden');
        if (modalClientErrList) modalClientErrList.innerHTML = '';
        if (hideServerBanner && modalServerErrBanner) {
            modalServerErrBanner.classList.add('is-hidden');
        }
        if (modalForm) {
            modalForm.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
            modalForm.querySelectorAll('.sup-m-field-error').forEach((el) => {
                if (el.id !== 'modal_new_jenis_error') {
                    el.textContent = '';
                }
            });
        }
    }

    function resetModalFormFields() {
        if (mNama) mNama.value = '';
        if (mKode) mKode.value = config.nextSupplierCode || '';
        if (mKota) mKota.value = '';
        if (mJenis) mJenis.value = '';
        if (mAlamat) mAlamat.value = '';
        if (mActive) mActive.checked = true;
        if (mCp) mCp.value = '';
        if (mKontak) mKontak.value = '';
        if (mEmail) mEmail.value = '';
        if (mNpwp) mNpwp.value = '';
        if (mBank) mBank.value = '';
        if (mRekening) mRekening.value = '';
        if (mTop) mTop.value = '14';
        if (modalCodeBadge) modalCodeBadge.textContent = config.nextSupplierCode || 'SUP-NEW';
        closeModalJenisBox();
    }

    function setModalSubmitState(submitting) {
        isModalSubmitting = submitting;
        if (!btnModalSubmit) return;
        btnModalSubmit.disabled = submitting;
        const label = btnModalSubmit.querySelector('span');
        if (label) {
            if (submitting) {
                label.textContent = 'Menyimpan...';
            } else {
                label.textContent = isModalEdit ? 'Simpan Perubahan' : 'Simpan Supplier';
            }
        }
    }

    async function fetchModalGeneratedCode(force = false) {
        if (!mKode) return;
        if (!force && (isModalEdit || isModalCodeManuallyEdited)) return;

        const nameVal = mNama ? mNama.value.trim() : '';
        let jenisCd = '';
        if (mJenis && mJenis.selectedIndex >= 0) {
            const opt = mJenis.options[mJenis.selectedIndex];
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
                mKode.value = data.code;
                if (modalCodeBadge) modalCodeBadge.textContent = data.code;
            }
        } catch (_err) {
            // Abaikan error jaringan sementara
        }
    }

    window.openCreateSupplierModal = function () {
        closeAllDropdowns();
        isModalEdit = false;
        isModalCodeManuallyEdited = false;
        setModalSubmitState(false);
        clearModalFormErrors(true);
        resetModalFormFields();

        if (modalForm) modalForm.action = storeUrl;
        if (modalMethodInput) modalMethodInput.value = 'POST';
        if (modalModeInput) modalModeInput.value = 'create';
        if (modalEditIdInput) modalEditIdInput.value = '';
        if (modalTitle) modalTitle.textContent = 'Tambah Supplier Baru';
        if (modalStatusField) modalStatusField.classList.add('is-hidden');
        if (btnModalRegen) btnModalRegen.classList.remove('is-hidden');
        if (modalFormLoading) modalFormLoading.classList.add('is-hidden');

        window.openSupModal('modalFormSupplier');
        fetchModalGeneratedCode(true);
        if (mNama) {
            setTimeout(() => mNama.focus(), 60);
        }
    };

    window.openEditSupplierModal = async function (id) {
        closeAllDropdowns();
        isModalEdit = true;
        isModalCodeManuallyEdited = true;
        setModalSubmitState(false);
        clearModalFormErrors(true);
        closeModalJenisBox();

        if (modalForm) modalForm.action = `${baseUrl}/${id}`;
        if (modalMethodInput) modalMethodInput.value = 'PUT';
        if (modalModeInput) modalModeInput.value = 'edit';
        if (modalEditIdInput) modalEditIdInput.value = String(id);
        if (modalTitle) modalTitle.textContent = 'Edit Data Supplier';
        if (modalCodeBadge) modalCodeBadge.textContent = '...';
        if (modalStatusField) modalStatusField.classList.remove('is-hidden');
        if (btnModalRegen) btnModalRegen.classList.add('is-hidden');
        if (modalFormLoading) modalFormLoading.classList.remove('is-hidden');

        window.openSupModal('modalFormSupplier');

        try {
            const res = await fetch(`${baseUrl}/${id}/edit`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const json = await res.json();
            const sup = json.data || {};

            if (mNama) mNama.value = sup.supplier_nm || '';
            if (mKode) mKode.value = sup.supplier_cd || '';
            if (modalCodeBadge) modalCodeBadge.textContent = sup.supplier_cd || '-';
            if (mKota) mKota.value = sup.kota_nm || '';
            if (mJenis) mJenis.value = sup.jenis_supplier_id ? String(sup.jenis_supplier_id) : '';
            if (mAlamat) mAlamat.value = sup.alamat_txt || '';
            if (mActive) mActive.checked = Boolean(sup.active_st);
            if (mCp) mCp.value = sup.cp_nm || '';
            if (mKontak) mKontak.value = sup.kontak_no || '';
            if (mEmail) mEmail.value = sup.email || '';
            if (mNpwp) mNpwp.value = sup.npwp_no || '';
            if (mBank) mBank.value = sup.bank_nm || '';
            if (mRekening) mRekening.value = sup.rekening_no || '';
            if (mTop) mTop.value = sup.top_hari !== null && sup.top_hari !== undefined ? String(sup.top_hari) : '14';
        } catch (_err) {
            if (modalClientErrList) {
                modalClientErrList.innerHTML = '<li>Gagal memuat data supplier untuk diedit. Silakan tutup dan coba lagi.</li>';
            }
            if (modalClientErrBanner) modalClientErrBanner.classList.remove('is-hidden');
        } finally {
            if (modalFormLoading) modalFormLoading.classList.add('is-hidden');
        }
    };

    if (mKode) {
        mKode.addEventListener('input', () => {
            isModalCodeManuallyEdited = true;
            mKode.value = mKode.value.toUpperCase().replace(/\s+/g, '');
            if (modalCodeBadge) modalCodeBadge.textContent = mKode.value || 'SUP-NEW';
        });
    }

    if (mNama) {
        mNama.addEventListener('input', () => {
            if (isModalEdit || isModalCodeManuallyEdited) return;
            clearTimeout(modalCodeTimer);
            modalCodeTimer = setTimeout(() => {
                fetchModalGeneratedCode(false);
            }, 320);
        });
    }

    if (mJenis) {
        mJenis.addEventListener('change', () => {
            if (!isModalEdit && !isModalCodeManuallyEdited) {
                fetchModalGeneratedCode(false);
            }
        });
    }

    if (btnModalRegen) {
        btnModalRegen.addEventListener('click', () => {
            isModalCodeManuallyEdited = false;
            fetchModalGeneratedCode(true);
        });
    }

    // Inline Tambah Jenis Supplier di Modal
    function closeModalJenisBox() {
        if (!modalJenisBox) return;
        modalJenisBox.classList.add('is-hidden');
        if (modalJenisCd) modalJenisCd.value = '';
        if (modalJenisNm) modalJenisNm.value = '';
        if (modalJenisErr) modalJenisErr.textContent = '';
    }

    if (btnModalToggleJenis && modalJenisBox) {
        btnModalToggleJenis.addEventListener('click', () => {
            const willOpen = modalJenisBox.classList.contains('is-hidden');
            modalJenisBox.classList.toggle('is-hidden');
            if (willOpen && modalJenisCd) {
                modalJenisCd.focus();
            }
        });
    }

    if (btnModalCancelJenis) {
        btnModalCancelJenis.addEventListener('click', closeModalJenisBox);
    }

    async function saveModalJenisSupplier() {
        if (!modalJenisCd || !modalJenisNm || !modalJenisErr) return;
        const cd = modalJenisCd.value.trim().toUpperCase();
        const nm = modalJenisNm.value.trim();

        modalJenisErr.textContent = '';
        if (!cd || !nm) {
            modalJenisErr.textContent = 'Kode dan nama jenis supplier wajib diisi.';
            return;
        }

        if (btnModalSaveJenis) btnModalSaveJenis.disabled = true;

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
                modalJenisErr.textContent = data?.message || 'Gagal menambahkan jenis supplier.';
                return;
            }

            if (data?.data && mJenis) {
                const opt = document.createElement('option');
                opt.value = data.data.jenis_supplier_id;
                opt.textContent = `${data.data.jenis_supplier_nm} (${data.data.jenis_supplier_cd})`;
                opt.setAttribute('data-kode', data.data.jenis_supplier_cd || '');
                opt.selected = true;
                mJenis.appendChild(opt);
                if (!isModalEdit && !isModalCodeManuallyEdited) {
                    fetchModalGeneratedCode(false);
                }
            }

            closeModalJenisBox();
        } catch (_err) {
            modalJenisErr.textContent = 'Terjadi kesalahan jaringan saat menyimpan jenis supplier.';
        } finally {
            if (btnModalSaveJenis) btnModalSaveJenis.disabled = false;
        }
    }

    if (btnModalSaveJenis) {
        btnModalSaveJenis.addEventListener('click', saveModalJenisSupplier);
    }

    if (modalJenisBox) {
        modalJenisBox.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                saveModalJenisSupplier();
            }
        });
    }

    function validateModalForm() {
        clearModalFormErrors(false);
        const errors = [];
        let firstInvalid = null;

        const addErr = (el, msg) => {
            errors.push(msg);
            if (el) {
                el.classList.add('is-invalid');
                if (!firstInvalid) firstInvalid = el;
            }
        };

        const nm = mNama ? mNama.value.trim() : '';
        if (!nm) {
            addErr(mNama, 'Nama supplier wajib diisi.');
        }

        const cd = mKode ? mKode.value.trim() : '';
        if (!cd) {
            addErr(mKode, 'Kode supplier wajib diisi.');
        } else if (/[\s\/]/.test(cd)) {
            addErr(mKode, 'Kode supplier tidak boleh mengandung spasi atau karakter garis miring (/).');
        }

        if (mEmail && mEmail.value.trim() !== '') {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(mEmail.value.trim())) {
                addErr(mEmail, 'Format alamat email tidak valid.');
            }
        }

        if (mTop && mTop.value.trim() !== '') {
            const topVal = Number(mTop.value);
            if (!Number.isInteger(topVal) || topVal < 0 || topVal > 365) {
                addErr(mTop, 'Term of Payment (TOP) harus berupa angka bulat antara 0 sampai 365 hari.');
            }
        }

        if (errors.length > 0) {
            if (modalClientErrList) {
                errors.forEach((msg) => {
                    const li = document.createElement('li');
                    li.textContent = msg;
                    modalClientErrList.appendChild(li);
                });
            }
            if (modalClientErrBanner) {
                modalClientErrBanner.classList.remove('is-hidden');
                modalClientErrBanner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
            if (firstInvalid) firstInvalid.focus();
            return false;
        }

        return true;
    }

    if (modalForm) {
        modalForm.addEventListener('submit', (e) => {
            if (isModalSubmitting) {
                e.preventDefault();
                return;
            }
            if (!validateModalForm()) {
                e.preventDefault();
                return;
            }
            setModalSubmitState(true);
        });
    }

    // Reopen modal automatically if server validation failed
    if (config.hasServerErrors) {
        isModalEdit = config.oldModalMode === 'edit';
        isModalCodeManuallyEdited = true;
        setModalSubmitState(false);
        if (modalTitle) {
            modalTitle.textContent = isModalEdit ? 'Edit Data Supplier' : 'Tambah Supplier Baru';
        }
        if (btnModalRegen) {
            btnModalRegen.classList.toggle('is-hidden', isModalEdit);
        }
        window.openSupModal('modalFormSupplier');
    }

    // =========================================================================
    // MODAL DETAIL + AUDIT TRAIL SUPPLIER
    // =========================================================================
    const detailLoading = document.getElementById('supDetailLoading');
    const detailError = document.getElementById('supDetailError');
    const detailContent = document.getElementById('supDetailContent');
    const btnDetailEdit = document.getElementById('btnDetailEditSupplier');
    const btnDetailDelete = document.getElementById('btnDetailDeleteSupplier');
    const detailFullLink = document.getElementById('supDetailFullPageLink');

    let currentDetailSupplier = null;

    function formatRupiah(val) {
        const num = Number(val || 0);
        return 'Rp ' + Math.round(num).toLocaleString('id-ID');
    }

    function setText(id, val, fallback = '-') {
        const el = document.getElementById(id);
        if (el) {
            el.textContent = (val !== null && val !== undefined && val !== '') ? String(val) : fallback;
        }
    }

    function renderRecentPos(pos) {
        const tbody = document.getElementById('supDetailRecentPosBody');
        const countBadge = document.getElementById('supDetailPoCountBadge');
        if (countBadge) {
            countBadge.textContent = Array.isArray(pos) && pos.length > 0 ? `${pos.length} PO` : '0 PO';
        }
        if (!tbody) return;
        tbody.innerHTML = '';

        if (!Array.isArray(pos) || pos.length === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 4;
            td.className = 'sup-detail-empty-cell';
            td.textContent = 'Belum ada transaksi Purchase Order.';
            tr.appendChild(td);
            tbody.appendChild(tr);
            return;
        }

        pos.forEach((po) => {
            const tr = document.createElement('tr');

            const tdNo = document.createElement('td');
            const link = document.createElement('a');
            link.href = po.show_url || '#';
            link.className = 'sup-code-link';
            link.textContent = po.po_no || '-';
            tdNo.appendChild(link);

            const tdTgl = document.createElement('td');
            tdTgl.textContent = po.po_tgl_fmt || '-';

            const tdSt = document.createElement('td');
            const stBadge = document.createElement('span');
            stBadge.className = 'mac-sup-badge-pill';
            stBadge.textContent = po.status_cd || '-';
            tdSt.appendChild(stBadge);

            const tdNom = document.createElement('td');
            tdNom.className = 'col-right tabular-nums';
            tdNom.textContent = formatRupiah(po.total_nominal);

            tr.appendChild(tdNo);
            tr.appendChild(tdTgl);
            tr.appendChild(tdSt);
            tr.appendChild(tdNom);
            tbody.appendChild(tr);
        });
    }

    function renderAuditLogs(logs) {
        const container = document.getElementById('supDetailAuditList');
        const countBadge = document.getElementById('supDetailAuditCountBadge');
        if (countBadge) {
            const total = Array.isArray(logs) ? logs.length : 0;
            countBadge.textContent = `${total} Aktivitas`;
        }
        if (!container) return;
        container.innerHTML = '';

        if (!Array.isArray(logs) || logs.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'sup-detail-empty-cell';
            empty.textContent = 'Belum ada catatan audit perubahan.';
            container.appendChild(empty);
            return;
        }

        logs.forEach((log) => {
            const item = document.createElement('div');
            item.className = 'sup-audit-item';

            const head = document.createElement('div');
            head.className = 'sup-audit-item-head';

            const headLeft = document.createElement('div');
            headLeft.className = 'sup-audit-head-left';

            const badge = document.createElement('span');
            const aksi = String(log.aksi || 'UPDATE').toUpperCase();
            const badgeClass = aksi === 'CREATE' ? 'is-create' : (aksi === 'DELETE' ? 'is-delete' : 'is-update');
            badge.className = `sup-audit-badge ${badgeClass}`;
            badge.textContent = aksi;

            const userEl = document.createElement('span');
            userEl.className = 'sup-audit-user';
            userEl.textContent = log.user_nm || 'SYSTEM';

            headLeft.appendChild(badge);
            headLeft.appendChild(userEl);

            const timeEl = document.createElement('span');
            timeEl.className = 'sup-audit-time';
            timeEl.textContent = log.created_at_fmt || '-';

            head.appendChild(headLeft);
            head.appendChild(timeEl);
            item.appendChild(head);

            if (log.keterangan) {
                const desc = document.createElement('div');
                desc.className = 'sup-audit-desc';
                desc.textContent = log.keterangan;
                item.appendChild(desc);
            }

            if (log.perubahan_json && typeof log.perubahan_json === 'object') {
                const keys = Object.keys(log.perubahan_json);
                if (keys.length > 0) {
                    const changesWrap = document.createElement('div');
                    changesWrap.className = 'sup-audit-changes';

                    keys.forEach((fieldKey) => {
                        const diff = log.perubahan_json[fieldKey];
                        if (!diff || typeof diff !== 'object') return;

                        const pill = document.createElement('span');
                        pill.className = 'sup-audit-change-pill';

                        const labelEl = document.createElement('span');
                        labelEl.className = 'sup-audit-change-label';
                        labelEl.textContent = (diff.label || fieldKey) + ':';

                        const oldEl = document.createElement('span');
                        oldEl.className = 'sup-audit-old';
                        oldEl.textContent = diff.lama !== undefined && diff.lama !== null ? String(diff.lama) : '-';

                        const arrowEl = document.createElement('span');
                        arrowEl.textContent = '->';

                        const newEl = document.createElement('span');
                        newEl.className = 'sup-audit-new';
                        newEl.textContent = diff.baru !== undefined && diff.baru !== null ? String(diff.baru) : '-';

                        pill.appendChild(labelEl);
                        pill.appendChild(oldEl);
                        pill.appendChild(arrowEl);
                        pill.appendChild(newEl);
                        changesWrap.appendChild(pill);
                    });

                    item.appendChild(changesWrap);
                }
            }

            container.appendChild(item);
        });
    }

    window.openDetailSupplierModal = async function (id) {
        closeAllDropdowns();
        currentDetailSupplier = null;

        if (detailLoading) detailLoading.classList.remove('is-hidden');
        if (detailError) detailError.classList.add('is-hidden');
        if (detailContent) detailContent.classList.add('is-hidden');
        if (detailFullLink) detailFullLink.href = `${baseUrl}/${id}`;

        setText('supDetailCodeBadge', '...');
        setText('modalDetailSupplierTitle', 'Detail Supplier');
        setText('supDetailFooterInfo', 'Data Master Supplier');

        window.openSupModal('modalDetailSupplier');

        try {
            const res = await fetch(`${baseUrl}/${id}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);

            const json = await res.json();
            const sup = json.data || {};
            const stats = json.stats || {};
            currentDetailSupplier = sup;

            setText('supDetailCodeBadge', sup.supplier_cd);
            setText('modalDetailSupplierTitle', sup.supplier_nm || 'Detail Supplier');
            setText('supDetailFooterInfo', sup.supplier_id ? `ID Supplier: #${sup.supplier_id}` : 'Data Master Supplier');

            const statusBadge = document.getElementById('supDetailStatusBadge');
            if (statusBadge) {
                const active = Boolean(sup.active_st);
                statusBadge.className = `sup-badge-status ${active ? 'is-active' : 'is-inactive'}`;
                statusBadge.innerHTML = `<span class="sup-status-dot"></span><span>${active ? 'Aktif' : 'Nonaktif'}</span>`;
            }

            setText('supDetailStatTotalPo', `${Number(stats.total_po || 0).toLocaleString('id-ID')} PO`);
            setText('supDetailStatNilaiPo', formatRupiah(stats.total_nilai_po));
            setText('supDetailStatTotalTagihan', formatRupiah(stats.total_tagihan));
            setText('supDetailStatTotalFaktur', `${Number(stats.total_faktur || 0).toLocaleString('id-ID')} faktur`);
            setText('supDetailStatSisaHutang', formatRupiah(stats.sisa_hutang));
            setText('supDetailStatTopSub', `TOP standar: ${sup.top_hari ?? 14} hari`);
            setText('supDetailBatchPreview', sup.batch_code_preview);

            setText('supDetailCd', sup.supplier_cd);
            setText('supDetailNm', sup.supplier_nm);
            setText('supDetailJenis', sup.jenis_supplier_nm);
            setText('supDetailKota', sup.kota_nm);
            setText('supDetailAlamat', sup.alamat_txt);

            setText('supDetailCp', sup.cp_nm);
            setText('supDetailKontak', sup.kontak_no);
            setText('supDetailEmail', sup.email);
            setText('supDetailNpwp', sup.npwp_no);

            const bankRek = [sup.bank_nm, sup.rekening_no].filter(Boolean).join(' - ');
            setText('supDetailBankRek', bankRek || '-');
            setText('supDetailTop', `${sup.top_hari ?? 14} hari`);

            setText('supDetailCreatedBy', sup.created_by_nm);
            setText('supDetailCreatedAt', sup.created_at_fmt);
            setText('supDetailUpdatedBy', sup.updated_by_nm);
            setText('supDetailUpdatedAt', sup.updated_at_fmt);

            renderRecentPos(json.recent_pos || []);
            renderAuditLogs(json.audit_logs || []);

            if (detailContent) detailContent.classList.remove('is-hidden');
        } catch (_err) {
            if (detailError) detailError.classList.remove('is-hidden');
        } finally {
            if (detailLoading) detailLoading.classList.add('is-hidden');
        }
    };

    if (btnDetailEdit) {
        btnDetailEdit.addEventListener('click', () => {
            if (!currentDetailSupplier || !currentDetailSupplier.supplier_id) return;
            const id = currentDetailSupplier.supplier_id;
            window.closeSupModal('modalDetailSupplier');
            window.openEditSupplierModal(id);
        });
    }

    if (btnDetailDelete) {
        btnDetailDelete.addEventListener('click', () => {
            if (!currentDetailSupplier || !currentDetailSupplier.supplier_id) return;
            const { supplier_id, supplier_cd, supplier_nm } = currentDetailSupplier;
            window.closeSupModal('modalDetailSupplier');
            window.openDeleteSupplierModal(supplier_id, supplier_cd, supplier_nm);
        });
    }
})();
