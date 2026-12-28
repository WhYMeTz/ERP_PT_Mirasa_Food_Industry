/**
 * JavaScript Form Tagihan Gas Bulanan (CNG) - ERP PT Mirasa
 * Kalkulasi otomatis DPP, PPN, Total Tagihan, Selisih Pabrik, filter rincian harian, & modal konfirmasi.
 */

(function () {
    'use strict';

    const config = window.gasConfig || {
        totalMmbtuPabrik: 0,
        totalNm3Pabrik: 0,
        totalEstimasiAkrual: 0,
        avgKursJisdor: 16000,
        avgTarifUsd: 14.5,
        todayTarifUsd: 14.5,
        todayKursJisdor: 0,
        todayTarifMmbtu: 0,
        periodeBulan: ''
    };

    // Form & Dokumen
    const formTagihanGas = document.getElementById('formTagihanGas');
    const inputLokasiPabrik = document.getElementById('inputLokasiPabrik');
    const inputPeriode = document.getElementById('inputPeriodeBulan');
    const smartSupplierContainer = document.getElementById('smartSupplierContainer');
    const inputSupplier = document.getElementById('supplier_input');
    const hiddenSupplierId = document.getElementById('supplier_id');
    const btnClearSupplier = document.getElementById('btnClearSupplier');
    const supplierDropdown = document.getElementById('supplierDropdown');
    const supplierSuggestionsList = document.getElementById('supplierSuggestionsList');
    const suppliers = Array.isArray(config.suppliers) ? config.suppliers : [];
    const inputNoFaktur = document.getElementById('inputNoFaktur');
    const inputNoSuratJalan = document.getElementById('inputNoSuratJalan');
    const inputNoFakturPajak = document.getElementById('inputNoFakturPajak');
    const inputTglTagihan = document.getElementById('inputTglTagihan');
    const inputTopHari = document.getElementById('inputTopHari');
    const inputTglJatuhTempo = document.getElementById('inputTglJatuhTempo');

    const NM3_PER_MMBTU = 27.921;

    // Nilai & Pemakaian
    const inputNm3Vendor = document.getElementById('inputNm3Vendor');
    const inputMmbtuVendor = document.getElementById('inputMmbtuVendor');
    const inputTarifUsd = document.getElementById('inputTarifUsd');
    const inputKursJisdor = document.getElementById('inputKursJisdor');
    const inputTarifEfektifDisplay = document.getElementById('inputTarifEfektifDisplay');
    const inputTarifEfektif = document.getElementById('inputTarifEfektif');
    const btnSyncJisdor = document.getElementById('btnSyncJisdor');
    const jisdorStatusHint = document.getElementById('jisdorStatusHint');
    const noteSelisihMmbtu = document.getElementById('noteSelisihMmbtu');

    const inputDppDisplay = document.getElementById('inputDppDisplay');
    const inputDppVendor = document.getElementById('inputDppVendor');
    const inputDiskonPersen = document.getElementById('inputDiskonPersen');
    const inputTotalDiskon = document.getElementById('inputTotalDiskon');
    const diskonNominalHint = document.getElementById('diskonNominalHint');
    const inputPotonganDisplay = document.getElementById('inputPotonganDisplay');
    const inputTotalPotonganItem = document.getElementById('inputTotalPotonganItem');
    const dppNetoDisplay = document.getElementById('dppNetoDisplay');
    const diffDppVal = document.getElementById('diffDppVal');

    const selectPpnPajak = document.getElementById('selectPpnPajak');
    const inputPpnMode = document.getElementById('inputPpnMode');
    const inputPpnPersen = document.getElementById('inputPpnPersen');
    const summaryTotalPpn = document.getElementById('summaryTotalPpn');
    const inputTotalPpn = document.getElementById('inputTotalPpn');

    const selectPphPajak = document.getElementById('selectPphPajak');
    const inputPphJenis = document.getElementById('inputPphJenis');
    const inputPphPersen = document.getElementById('inputPphPersen');
    const summaryTotalPph = document.getElementById('summaryTotalPph');
    const inputTotalPph = document.getElementById('inputTotalPph');

    const summaryDppBrutoVal = document.getElementById('summaryDppBrutoVal');
    const summaryPotonganVal = document.getElementById('summaryPotonganVal');
    const headerTotalTagihanDisplay = document.getElementById('headerTotalTagihanDisplay');
    const headerSelisihStatusDisplay = document.getElementById('headerSelisihStatusDisplay');

    const totalTagihanDisplay = document.getElementById('totalTagihanDisplay');
    const inputTotalTagihan = document.getElementById('inputTotalTagihan');
    const totalStatusNote = document.getElementById('totalStatusNote');
    const reconStatusBox = document.getElementById('reconStatusBox');

    // Modal Rincian Harian
    const modalRincianHarian = document.getElementById('modalRincianHarianGas');
    const tableSearchInput = document.getElementById('inputTableSearch');
    const btnClearSearch = document.getElementById('btnClearSearch');
    const shiftFilterTags = document.querySelectorAll('.btn-shift-tag');
    const tableRows = document.querySelectorAll('.gas-table-row');
    const tableRowCount = document.getElementById('tableRowCount');
    const noFilterMatchRow = document.getElementById('noFilterMatchRow');

    // Modal Daftar Supplier
    const modalSupplierGas = document.getElementById('modalSupplierGas');
    const modalGasSupplierSearch = document.getElementById('modalGasSupplierSearch');
    const btnClearModalGasSupplier = document.getElementById('btnClearModalGasSupplier');
    const modalGasSupplierFilterPills = document.getElementById('modalGasSupplierFilterPills');
    const modalGasSupplierTbody = document.getElementById('modalGasSupplierTbody');
    const modalGasSupplierCountText = document.getElementById('modalGasSupplierCountText');
    const modalGasSupplierPagination = document.getElementById('modalGasSupplierPagination');
    const modalGasSupplierPrevBtn = document.getElementById('modalGasSupplierPrevBtn');
    const modalGasSupplierPageInfo = document.getElementById('modalGasSupplierPageInfo');
    const modalGasSupplierNextBtn = document.getElementById('modalGasSupplierNextBtn');

    const SUPPLIER_MODAL_PER_PAGE = 8;
    let activeSupplierCategoryTab = 'ALL';
    let supplierModalPage = 1;

    // Draft Auto-Save Elements
    const gasDraftBadge = document.getElementById('gasDraftBadge');
    const gasDraftBadgeText = document.getElementById('gasDraftBadgeText');
    const gasDraftRestoreBanner = document.getElementById('gasDraftRestoreBanner');
    const gasDraftRestoreText = document.getElementById('gasDraftRestoreText');
    const inputCatatan = document.getElementById('inputCatatan');

    // Modal Konfirmasi
    const modalConfirm = document.getElementById('modalConfirmGas');

    let currentActiveShift = 'ALL';
    let supplierActiveIndex = -1;
    let filteredSuppliers = [];
    let draftSaveDebounceTimer = null;
    let isRestoringGasDraft = false;
    let isSubmittingGasForm = false;

    function escapeHtml(text) {
        if (!text) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, m => map[m]);
    }

    function getSupplierDisplayLabel(supp) {
        if (!supp) return '';
        return supp.nama || '';
    }

    function setClearSupplierVisible(visible) {
        if (!btnClearSupplier) return;
        btnClearSupplier.classList.toggle('is-hidden', !visible);
    }

    function closeSupplierDropdown() {
        if (!supplierDropdown) return;
        supplierDropdown.classList.add('is-hidden');
        if (inputSupplier) {
            inputSupplier.setAttribute('aria-expanded', 'false');
        }
        supplierActiveIndex = -1;
    }

    function selectSupplierItem(supp) {
        if (!supp) return;
        if (inputSupplier) {
            inputSupplier.value = getSupplierDisplayLabel(supp);
            clearGasFieldError(inputSupplier);
        }
        if (hiddenSupplierId) hiddenSupplierId.value = supp.id;
        if (inputTopHari) {
            inputTopHari.value = supp.top_hari ?? 14;
        }
        updateDueDateFromTop();
        setClearSupplierVisible(true);
        closeSupplierDropdown();
        scheduleSaveGasDraft();
    }

    function updateSupplierActiveItem() {
        if (!supplierSuggestionsList) return;
        const items = supplierSuggestionsList.querySelectorAll('.autocomplete-item');
        items.forEach((item, idx) => {
            const isActive = idx === supplierActiveIndex;
            item.classList.toggle('active', isActive);
            if (isActive) {
                item.scrollIntoView({ block: 'nearest' });
            }
        });
    }

    function renderSupplierSuggestions(query) {
        if (!supplierSuggestionsList) return;
        supplierSuggestionsList.innerHTML = '';
        supplierActiveIndex = -1;

        const cleanQuery = (query || '').toLowerCase().trim();
        filteredSuppliers = cleanQuery === ''
            ? suppliers.slice(0, 20)
            : suppliers.filter(s => {
                const nama = (s.nama || '').toLowerCase();
                return nama.includes(cleanQuery);
            }).slice(0, 20);

        if (filteredSuppliers.length === 0) {
            supplierSuggestionsList.innerHTML = '<div class="autocomplete-empty-hint">Vendor gas tidak ditemukan.</div>';
            return;
        }

        filteredSuppliers.forEach((supp, idx) => {
            const item = document.createElement('div');
            item.className = 'autocomplete-item';
            item.setAttribute('role', 'option');
            item.dataset.index = String(idx);

            const initial = (supp.nama || 'V').charAt(0).toUpperCase();
            const topHari = parseInt(supp.top_hari, 10);
            const topLabel = !isNaN(topHari) ? `TOP ${topHari} Hari` : 'TOP 14 Hari';

            item.innerHTML = `
                <div class="emp-info-wrap">
                    <div class="emp-avatar-initial">${escapeHtml(initial)}</div>
                    <span class="emp-name-text">${escapeHtml(supp.nama)}</span>
                </div>
                <span class="emp-dept-pill">${escapeHtml(topLabel)}</span>
            `;

            item.addEventListener('click', function (e) {
                e.stopPropagation();
                selectSupplierItem(supp);
            });

            supplierSuggestionsList.appendChild(item);
        });
    }

    function openSupplierDropdown() {
        if (!supplierDropdown) return;
        const selected = suppliers.find(s => String(s.id) === String(hiddenSupplierId?.value || ''));
        const currentText = inputSupplier ? inputSupplier.value : '';
        const query = selected && getSupplierDisplayLabel(selected) === currentText ? '' : currentText;

        renderSupplierSuggestions(query);
        supplierDropdown.classList.remove('is-hidden');
        if (inputSupplier) {
            inputSupplier.setAttribute('aria-expanded', 'true');
        }
    }

    if (inputSupplier) {
        inputSupplier.addEventListener('focus', function () {
            openSupplierDropdown();
        });

        inputSupplier.addEventListener('input', function () {
            const val = this.value;
            if (hiddenSupplierId && hiddenSupplierId.value) {
                const matched = suppliers.find(s => String(s.id) === String(hiddenSupplierId.value));
                if (!matched || getSupplierDisplayLabel(matched) !== val) {
                    hiddenSupplierId.value = '';
                }
            }
            setClearSupplierVisible(val.trim().length > 0);
            renderSupplierSuggestions(val);
            if (supplierDropdown) {
                supplierDropdown.classList.remove('is-hidden');
                inputSupplier.setAttribute('aria-expanded', 'true');
            }
        });

        inputSupplier.addEventListener('keydown', function (e) {
            const isOpen = supplierDropdown && !supplierDropdown.classList.contains('is-hidden');

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (!isOpen) {
                    openSupplierDropdown();
                }
                if (filteredSuppliers.length > 0) {
                    supplierActiveIndex = (supplierActiveIndex + 1) % filteredSuppliers.length;
                    updateSupplierActiveItem();
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (isOpen && filteredSuppliers.length > 0) {
                    supplierActiveIndex = supplierActiveIndex <= 0 ? filteredSuppliers.length - 1 : supplierActiveIndex - 1;
                    updateSupplierActiveItem();
                }
            } else if (e.key === 'Enter') {
                if (isOpen && filteredSuppliers.length > 0) {
                    e.preventDefault();
                    const chosen = supplierActiveIndex >= 0 ? filteredSuppliers[supplierActiveIndex] : filteredSuppliers[0];
                    selectSupplierItem(chosen);
                }
            } else if (e.key === 'Escape') {
                if (isOpen) {
                    e.preventDefault();
                    closeSupplierDropdown();
                }
            }
        });
    }

    if (btnClearSupplier) {
        btnClearSupplier.addEventListener('click', function (e) {
            e.stopPropagation();
            if (inputSupplier) inputSupplier.value = '';
            if (hiddenSupplierId) hiddenSupplierId.value = '';
            setClearSupplierVisible(false);
            openSupplierDropdown();
            if (inputSupplier) inputSupplier.focus();
            scheduleSaveGasDraft();
        });
    }

    // Modal Daftar Supplier
    function getSupplierCategoryBadge(kategori, kategoriNama) {
        const labels = {
            RAW: 'Bahan Baku',
            BUMBU: 'Bumbu & Penolong',
            KEMASAN: 'Kemasan & Karton',
            BP: 'Penolong Industri'
        };
        const label = labels[kategori] || kategoriNama || 'Lainnya';

        return `<span class="gas-cat-badge">${escapeHtml(label)}</span>`;
    }

    function renderSupplierGasModalTable() {
        if (!modalGasSupplierTbody) return;
        const q = (modalGasSupplierSearch?.value || '').trim().toLowerCase();

        if (btnClearModalGasSupplier) {
            btnClearModalGasSupplier.classList.toggle('is-hidden', q.length === 0);
        }

        const filtered = suppliers.filter(s => {
            const matchesTab = activeSupplierCategoryTab === 'ALL' || s.kategori === activeSupplierCategoryTab;
            const matchesText = !q ||
                (s.nama && s.nama.toLowerCase().includes(q)) ||
                (s.kode && s.kode.toLowerCase().includes(q)) ||
                (s.telp && s.telp.toLowerCase().includes(q)) ||
                (s.alamat && s.alamat.toLowerCase().includes(q)) ||
                (s.kategori_nama && s.kategori_nama.toLowerCase().includes(q));
            return matchesTab && matchesText;
        });

        const totalItems = filtered.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / SUPPLIER_MODAL_PER_PAGE));
        if (supplierModalPage > totalPages) supplierModalPage = totalPages;
        if (supplierModalPage < 1) supplierModalPage = 1;

        const startIdx = (supplierModalPage - 1) * SUPPLIER_MODAL_PER_PAGE;
        const endIdx = Math.min(startIdx + SUPPLIER_MODAL_PER_PAGE, totalItems);
        const pageItems = filtered.slice(startIdx, endIdx);

        if (modalGasSupplierCountText) {
            modalGasSupplierCountText.textContent = totalItems > 0
                ? `Menampilkan ${startIdx + 1}–${endIdx} dari ${totalItems} supplier`
                : 'Menampilkan 0 supplier';
        }

        if (modalGasSupplierPagination) {
            modalGasSupplierPagination.classList.toggle('is-hidden', totalPages <= 1);
        }
        if (modalGasSupplierPageInfo) {
            modalGasSupplierPageInfo.textContent = `Hal ${supplierModalPage} dari ${totalPages}`;
        }
        if (modalGasSupplierPrevBtn) {
            modalGasSupplierPrevBtn.disabled = supplierModalPage <= 1;
        }
        if (modalGasSupplierNextBtn) {
            modalGasSupplierNextBtn.disabled = supplierModalPage >= totalPages;
        }

        if (totalItems === 0) {
            const emptyMsg = q
                ? `Tidak ditemukan data supplier dengan kata kunci "<strong>${escapeHtml(q)}</strong>".`
                : 'Tidak ada data supplier pada kategori ini.';
            modalGasSupplierTbody.innerHTML = `
                <tr>
                    <td colspan="7" class="gas-table-empty">
                        ${emptyMsg}
                    </td>
                </tr>
            `;
            return;
        }

        modalGasSupplierTbody.innerHTML = pageItems.map((s, idx) => {
            const rowNo = startIdx + idx + 1;
            const badgeHtml = getSupplierCategoryBadge(s.kategori, s.kategori_nama);
            const telpText = s.telp && s.telp !== '-' ? escapeHtml(s.telp) : '-';
            const alamatText = s.alamat ? escapeHtml(s.alamat) : '-';
            return `
                <tr class="gas-supplier-row" data-supplier-id="${escapeHtml(s.id)}">
                    <td class="td-center tabular-nums">${rowNo}</td>
                    <td><span class="gas-supplier-code">${escapeHtml(s.kode || '-')}</span></td>
                    <td><span class="gas-supplier-name">${escapeHtml(s.nama)}</span></td>
                    <td>${badgeHtml}</td>
                    <td>${telpText}</td>
                    <td>${alamatText}</td>
                    <td class="td-center">
                        <button type="button" class="btn-gas-select-vendor" data-select-id="${escapeHtml(s.id)}">
                            Pilih
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    }

    if (modalGasSupplierFilterPills) {
        modalGasSupplierFilterPills.addEventListener('click', function (e) {
            const btn = e.target.closest('.gas-supplier-tab');
            if (!btn) return;
            activeSupplierCategoryTab = btn.dataset.tab || 'ALL';
            supplierModalPage = 1;
            modalGasSupplierFilterPills.querySelectorAll('.gas-supplier-tab').forEach(b => {
                b.classList.toggle('active', b === btn);
            });
            renderSupplierGasModalTable();
        });
    }

    if (modalGasSupplierPrevBtn) {
        modalGasSupplierPrevBtn.addEventListener('click', function () {
            if (supplierModalPage > 1) {
                supplierModalPage -= 1;
                renderSupplierGasModalTable();
            }
        });
    }

    if (modalGasSupplierNextBtn) {
        modalGasSupplierNextBtn.addEventListener('click', function () {
            supplierModalPage += 1;
            renderSupplierGasModalTable();
        });
    }

    if (modalGasSupplierTbody) {
        modalGasSupplierTbody.addEventListener('click', function (e) {
            const row = e.target.closest('tr[data-supplier-id]');
            if (!row) return;
            const suppId = row.dataset.supplierId;
            const supp = suppliers.find(s => String(s.id) === String(suppId));
            if (supp) {
                selectSupplierItem(supp);
                window.closeSupplierGasModal();
            }
        });
    }

    if (modalGasSupplierSearch) {
        modalGasSupplierSearch.addEventListener('input', function () {
            supplierModalPage = 1;
            renderSupplierGasModalTable();
        });
    }

    if (btnClearModalGasSupplier) {
        btnClearModalGasSupplier.addEventListener('click', function () {
            if (!modalGasSupplierSearch) return;
            modalGasSupplierSearch.value = '';
            supplierModalPage = 1;
            renderSupplierGasModalTable();
            modalGasSupplierSearch.focus();
        });
    }

    window.openSupplierGasModal = function () {
        if (!modalSupplierGas) return;
        activeSupplierCategoryTab = 'ALL';
        supplierModalPage = 1;
        if (modalGasSupplierFilterPills) {
            modalGasSupplierFilterPills.querySelectorAll('.gas-supplier-tab').forEach(b => {
                b.classList.toggle('active', b.dataset.tab === 'ALL');
            });
        }
        if (modalGasSupplierSearch) modalGasSupplierSearch.value = '';
        renderSupplierGasModalTable();
        modalSupplierGas.style.display = 'flex';
        modalSupplierGas.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        if (modalGasSupplierSearch) {
            setTimeout(() => modalGasSupplierSearch.focus(), 80);
        }
    };

    window.closeSupplierGasModal = function () {
        if (!modalSupplierGas) return;
        modalSupplierGas.style.display = 'none';
        modalSupplierGas.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    };

    document.addEventListener('click', function (e) {
        if (smartSupplierContainer && !smartSupplierContainer.contains(e.target)) {
            closeSupplierDropdown();
        }
    });

    if (formTagihanGas) {
        formTagihanGas.addEventListener('submit', function (e) {
            if (!validateGasForm()) {
                e.preventDefault();
                return;
            }
            isSubmittingGasForm = true;
            clearGasDraft();
        });
    }

    function notify(message, type) {
        if (typeof window.showErpToast === 'function') {
            window.showErpToast({
                type: type || 'warning',
                message: message
            });
        }
    }

    function formatRupiah(num) {
        return 'Rp ' + Math.round(num || 0).toLocaleString('id-ID');
    }

    function formatNumber(num, decimals) {
        const dec = typeof decimals === 'number' ? decimals : 4;
        return Number(num || 0).toLocaleString('id-ID', {
            minimumFractionDigits: dec,
            maximumFractionDigits: dec
        });
    }

    function parseFormattedNumber(val) {
        if (!val) return 0;
        const cleaned = String(val).replace(/[^0-9]/g, '');
        return parseFloat(cleaned) || 0;
    }

    function formatDateYMD(dateObj) {
        const y = dateObj.getFullYear();
        const m = String(dateObj.getMonth() + 1).padStart(2, '0');
        const d = String(dateObj.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function formatDateShortID(ymdStr) {
        if (!ymdStr) return '';
        const parts = String(ymdStr).trim().split('-');
        if (parts.length !== 3) return ymdStr;
        const year = parseInt(parts[0], 10);
        const monthIdx = parseInt(parts[1], 10) - 1;
        const day = parseInt(parts[2], 10);
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        if (isNaN(year) || isNaN(day) || monthIdx < 0 || monthIdx > 11) {
            return ymdStr;
        }
        return `${day} ${months[monthIdx]} ${year}`;
    }

    function setStateClass(el, state) {
        if (!el) return;
        el.classList.remove('is-match', 'is-over', 'is-under');
        if (state) {
            el.classList.add(state);
        }
    }

    // 1. Otomasi TOP (Hari) & Tanggal Jatuh Tempo
    function updateDueDateFromTop() {
        if (!inputTglTagihan || !inputTglJatuhTempo) return;
        const tglStr = inputTglTagihan.value;
        if (!tglStr) return;

        const days = parseInt(inputTopHari?.value, 10) || 0;
        const tagihanDate = new Date(tglStr);
        if (isNaN(tagihanDate.getTime())) return;

        tagihanDate.setDate(tagihanDate.getDate() + days);
        inputTglJatuhTempo.value = formatDateYMD(tagihanDate);
        if (inputTglJatuhTempo.value >= tglStr) {
            clearGasFieldError(inputTglJatuhTempo);
        }
    }

    function updateTopFromDueDate() {
        if (!inputTglTagihan || !inputTglJatuhTempo || !inputTopHari) return;
        const tglTagihanStr = inputTglTagihan.value;
        const tglTempoStr = inputTglJatuhTempo.value;
        if (!tglTagihanStr || !tglTempoStr) return;

        const dateTagihan = new Date(tglTagihanStr);
        const dateTempo = new Date(tglTempoStr);
        if (isNaN(dateTagihan.getTime()) || isNaN(dateTempo.getTime())) return;

        const diffTime = dateTempo.getTime() - dateTagihan.getTime();
        const diffDays = Math.round(diffTime / (1000 * 60 * 60 * 24));
        inputTopHari.value = diffDays >= 0 ? diffDays : 0;
    }

    if (inputTglTagihan) {
        inputTglTagihan.addEventListener('change', function () {
            updateDueDateFromTop();
            if (!config.isEditMode) {
                if (inputKursJisdor) delete inputKursJisdor.dataset.manualEdited;
                window.syncJisdorRate({ silent: true });
            }
        });
    }
    if (inputTopHari) {
        inputTopHari.addEventListener('input', updateDueDateFromTop);
    }
    if (inputTglJatuhTempo) {
        inputTglJatuhTempo.addEventListener('change', updateTopFromDueDate);
    }

    function reloadForPeriodeAndPabrik() {
        if (config.isEditMode) return;
        const baseUrl = config.createGasUrl || window.location.pathname;
        const periode = inputPeriode?.value || config.periodeBulan || '';
        const pabrik = inputLokasiPabrik?.value || config.lokasiPabrik || 'MFI';
        const params = new URLSearchParams();
        if (periode) params.set('periode', periode);
        if (pabrik) params.set('pabrik', pabrik);
        window.location.href = `${baseUrl}?${params.toString()}`;
    }

    if (inputLokasiPabrik) {
        inputLokasiPabrik.addEventListener('change', reloadForPeriodeAndPabrik);
    }
    if (inputPeriode) {
        inputPeriode.addEventListener('change', reloadForPeriodeAndPabrik);
    }

    // 2. Salin Nilai Estimasi Pabrik
    window.useFactoryEstimate = function () {
        const estDpp = Math.round(config.totalEstimasiAkrual || 0);
        const estMmbtu = parseFloat(config.totalMmbtuPabrik) || 0;
        const estNm3 = parseFloat(config.totalNm3Pabrik) > 0
            ? Number(parseFloat(config.totalNm3Pabrik).toFixed(3))
            : Number((estMmbtu * NM3_PER_MMBTU).toFixed(3));

        if (inputMmbtuVendor) inputMmbtuVendor.value = estMmbtu;
        if (inputNm3Vendor) inputNm3Vendor.value = estNm3;
        if (inputDppVendor) inputDppVendor.value = estDpp;
        if (inputDppDisplay) inputDppDisplay.value = estDpp > 0 ? estDpp.toLocaleString('id-ID') : '0';

        if (estMmbtu > 0 && estDpp > 0) {
            setTarifEfektif(Math.round(estDpp / estMmbtu));
        } else {
            const usd = parseFloat(inputTarifUsd?.value) || 0;
            const kurs = parseFloat(inputKursJisdor?.value) || 0;
            setTarifEfektif(usd * kurs);
        }

        calculateTotals();
        scheduleSaveGasDraft();
    };

    // 3. Skema Pajak PPN (Master Pajak)
    window.setPpnMode = function (val) {
        if (selectPpnPajak && val !== undefined) {
            const targetVal = String(val) === 'MANUAL' ? 'NON_PPN' : String(val);
            const hasOpt = Array.from(selectPpnPajak.options).some((opt) => opt.value === targetVal);
            selectPpnPajak.value = hasOpt ? targetVal : 'NON_PPN';
        }

        const opt = selectPpnPajak?.options?.[selectPpnPajak.selectedIndex];
        const selectedVal = selectPpnPajak?.value || 'NON_PPN';
        const tarif = selectedVal === 'NON_PPN' ? 0 : (parseFloat(opt?.dataset?.tarif) || 0);

        if (selectedVal === 'NON_PPN') {
            if (inputPpnMode) inputPpnMode.value = '0';
            if (inputPpnPersen) inputPpnPersen.value = 0;
            if (inputTotalPpn) inputTotalPpn.value = 0;
        } else {
            if (inputPpnMode) inputPpnMode.value = String(tarif);
            if (inputPpnPersen) inputPpnPersen.value = tarif;
        }

        calculateTotals();
        scheduleSaveGasDraft();
    };

    if (selectPpnPajak) {
        selectPpnPajak.addEventListener('change', function () {
            window.setPpnMode(this.value);
        });
    }

    // 3b. Skema Pajak PPh (Master Pajak)
    window.setPphMode = function (val) {
        if (selectPphPajak && val !== undefined) {
            const targetVal = String(val) === 'MANUAL' ? 'NON_PPH' : String(val);
            const hasOpt = Array.from(selectPphPajak.options).some((opt) => opt.value === targetVal);
            selectPphPajak.value = hasOpt ? targetVal : 'NON_PPH';
        }

        const opt = selectPphPajak?.options?.[selectPphPajak.selectedIndex];
        const selectedVal = selectPphPajak?.value || 'NON_PPH';
        const tarif = selectedVal === 'NON_PPH' ? 0 : (parseFloat(opt?.dataset?.tarif) || 0);
        const code = selectedVal === 'NON_PPH' ? 'NON_PPH' : (opt?.dataset?.code || selectedVal);

        if (selectedVal === 'NON_PPH') {
            if (inputPphJenis) inputPphJenis.value = 'NON_PPH';
            if (inputPphPersen) inputPphPersen.value = 0;
            if (inputTotalPph) inputTotalPph.value = 0;
        } else {
            if (inputPphJenis) inputPphJenis.value = code;
            if (inputPphPersen) inputPphPersen.value = tarif;
        }

        calculateTotals();
        scheduleSaveGasDraft();
    };

    if (selectPphPajak) {
        selectPphPajak.addEventListener('change', function () {
            window.setPphMode(this.value);
        });
    }

    function updateTotalDisplay(totalTagihan) {
        if (inputTotalTagihan) {
            inputTotalTagihan.value = totalTagihan;
        }
        const formatted = formatRupiah(totalTagihan);
        if (totalTagihanDisplay) {
            totalTagihanDisplay.textContent = formatted;
        }
        if (headerTotalTagihanDisplay) {
            headerTotalTagihanDisplay.textContent = formatted;
        }
    }

    function getFinancialBreakdown() {
        const dppBruto = Math.max(0, parseFloat(inputDppVendor?.value) || 0);
        const diskonPersen = Math.min(100, Math.max(0, parseFloat(inputDiskonPersen?.value) || 0));
        const totalDiskon = Math.round(dppBruto * (diskonPersen / 100));
        const totalPotongan = Math.max(0, parseFloat(inputTotalPotonganItem?.value) || 0);
        const dppNeto = Math.max(0, dppBruto - totalDiskon - totalPotongan);
        const ppn = Math.max(0, parseFloat(inputTotalPpn?.value) || 0);
        const pph = Math.max(0, parseFloat(inputTotalPph?.value) || 0);
        const totalTagihan = Math.max(0, dppNeto + ppn - pph);

        return {
            dppBruto,
            diskonPersen,
            totalDiskon,
            totalPotongan,
            dppNeto,
            ppn,
            pph,
            totalTagihan
        };
    }

    // 4. Kalkulasi Utama & Real-Time Sync
    function calculateTotals() {
        const dppBruto = Math.max(0, parseFloat(inputDppVendor?.value) || 0);
        if (summaryDppBrutoVal) {
            summaryDppBrutoVal.textContent = formatRupiah(dppBruto);
        }

        const diskonPersen = Math.min(100, Math.max(0, parseFloat(inputDiskonPersen?.value) || 0));
        const totalDiskon = Math.round(dppBruto * (diskonPersen / 100));
        if (inputTotalDiskon) inputTotalDiskon.value = totalDiskon;
        if (diskonNominalHint) {
            diskonNominalHint.textContent = totalDiskon > 0 ? ('- ' + formatRupiah(totalDiskon)) : '- Rp 0';
        }

        const totalPotongan = Math.max(0, parseFloat(inputTotalPotonganItem?.value) || 0);
        if (summaryPotonganVal) {
            summaryPotonganVal.textContent = totalPotongan > 0 ? ('- ' + formatRupiah(totalPotongan)) : '- Rp 0';
        }

        const dppNeto = Math.max(0, dppBruto - totalDiskon - totalPotongan);
        if (dppNetoDisplay) {
            dppNetoDisplay.textContent = formatRupiah(dppNeto);
        }

        const ppnOpt = selectPpnPajak?.options?.[selectPpnPajak.selectedIndex];
        const ppnSelectedVal = selectPpnPajak?.value || 'NON_PPN';
        const ppnTarif = ppnSelectedVal === 'NON_PPN' ? 0 : (parseFloat(ppnOpt?.dataset?.tarif) || 0);
        const ppn = ppnSelectedVal === 'NON_PPN' ? 0 : Math.round(dppNeto * (ppnTarif / 100));

        if (inputPpnMode) inputPpnMode.value = ppnSelectedVal === 'NON_PPN' ? '0' : String(ppnTarif);
        if (inputPpnPersen) inputPpnPersen.value = ppnTarif;
        if (inputTotalPpn) inputTotalPpn.value = ppn;
        if (summaryTotalPpn) {
            summaryTotalPpn.textContent = ppn > 0 ? ('+ ' + formatRupiah(ppn)) : '+ Rp 0';
        }

        const pphOpt = selectPphPajak?.options?.[selectPphPajak.selectedIndex];
        const pphSelectedVal = selectPphPajak?.value || 'NON_PPH';
        const pphTarif = pphSelectedVal === 'NON_PPH' ? 0 : (parseFloat(pphOpt?.dataset?.tarif) || 0);
        const pphCode = pphSelectedVal === 'NON_PPH' ? 'NON_PPH' : (pphOpt?.dataset?.code || pphSelectedVal);
        const pph = pphSelectedVal === 'NON_PPH' ? 0 : Math.round(dppNeto * (pphTarif / 100));

        if (inputPphJenis) inputPphJenis.value = pphCode;
        if (inputPphPersen) inputPphPersen.value = pphTarif;
        if (inputTotalPph) inputTotalPph.value = pph;
        if (summaryTotalPph) {
            summaryTotalPph.textContent = pph > 0 ? ('- ' + formatRupiah(pph)) : '- Rp 0';
        }

        const totalTagihan = Math.max(0, dppNeto + ppn - pph);
        updateTotalDisplay(totalTagihan);

        // Selisih MMBTU
        const pabrikMmbtu = config.totalMmbtuPabrik || 0;
        const vendorMmbtu = parseFloat(inputMmbtuVendor?.value) || 0;
        const selisihMmbtu = vendorMmbtu - pabrikMmbtu;

        if (noteSelisihMmbtu) {
            if (Math.abs(selisihMmbtu) < 0.0001) {
                noteSelisihMmbtu.textContent = '0,0000 MMBTU';
                setStateClass(noteSelisihMmbtu, 'is-match');
            } else if (selisihMmbtu > 0) {
                noteSelisihMmbtu.textContent = '+' + formatNumber(selisihMmbtu, 4) + ' MMBTU';
                setStateClass(noteSelisihMmbtu, 'is-over');
            } else {
                noteSelisihMmbtu.textContent = '-' + formatNumber(Math.abs(selisihMmbtu), 4) + ' MMBTU';
                setStateClass(noteSelisihMmbtu, 'is-under');
            }
        }

        // Selisih DPP & Status Rekonsiliasi (DPP Neto vs Estimasi Akrual Pabrik)
        const akrualPabrik = config.totalEstimasiAkrual || 0;
        const selisihDpp = dppNeto - akrualPabrik;

        if (diffDppVal) {
            if (Math.abs(selisihDpp) < 100) {
                diffDppVal.textContent = 'Rp 0';
                setStateClass(diffDppVal, 'is-match');
            } else if (selisihDpp > 0) {
                diffDppVal.textContent = '+' + formatRupiah(selisihDpp);
                setStateClass(diffDppVal, 'is-over');
            } else {
                diffDppVal.textContent = '-' + formatRupiah(Math.abs(selisihDpp));
                setStateClass(diffDppVal, 'is-under');
            }
        }

        if (headerSelisihStatusDisplay) {
            if (Math.abs(selisihDpp) < 100) {
                headerSelisihStatusDisplay.textContent = 'Rp 0';
                setStateClass(headerSelisihStatusDisplay, 'is-match');
            } else if (selisihDpp > 0) {
                headerSelisihStatusDisplay.textContent = '+' + formatRupiah(selisihDpp);
                setStateClass(headerSelisihStatusDisplay, 'is-over');
            } else {
                headerSelisihStatusDisplay.textContent = '-' + formatRupiah(Math.abs(selisihDpp));
                setStateClass(headerSelisihStatusDisplay, 'is-under');
            }
        }

        if (totalStatusNote) {
            if (Math.abs(selisihDpp) < 100) {
                setStateClass(reconStatusBox, 'is-match');
                totalStatusNote.textContent = 'Sesuai estimasi pabrik';
            } else if (selisihDpp > 0) {
                setStateClass(reconStatusBox, 'is-over');
                totalStatusNote.textContent = 'Lebih tinggi dari estimasi';
            } else {
                setStateClass(reconStatusBox, 'is-under');
                totalStatusNote.textContent = 'Lebih rendah dari estimasi';
            }
        }
    }

    function getTarifEfektifValue() {
        return parseFloat(inputTarifEfektif?.value) || 0;
    }

    function setTarifEfektif(val, skipDisplayIfFocused) {
        const numericVal = Math.round((parseFloat(val) || 0) * 100) / 100;
        if (inputTarifEfektif) {
            inputTarifEfektif.value = numericVal;
        }
        if (inputTarifEfektifDisplay && !(skipDisplayIfFocused && inputTarifEfektifDisplay.matches(':focus'))) {
            const roundedDisplay = Math.round(numericVal);
            inputTarifEfektifDisplay.value = roundedDisplay > 0 ? roundedDisplay.toLocaleString('id-ID') : '0';
        }
        return numericVal;
    }

    function recalculateDppFromVolumeAndRate() {
        const mmbtu = parseFloat(inputMmbtuVendor?.value) || 0;
        const tarif = getTarifEfektifValue();
        const newDpp = Math.round(mmbtu * tarif);

        if (inputDppVendor) inputDppVendor.value = newDpp;
        if (inputDppDisplay) inputDppDisplay.value = newDpp > 0 ? newDpp.toLocaleString('id-ID') : '0';

        calculateTotals();
    }

    // 5. Event Listeners Kalkulator Opsi A (Nm3 <-> MMBTU, Tarif x Kurs -> Tarif Efektif -> DPP, DPP Manual -> Tarif Efektif)
    if (inputNm3Vendor) {
        inputNm3Vendor.addEventListener('input', function () {
            const nm3 = parseFloat(this.value) || 0;
            const mmbtu = nm3 > 0 ? Number((nm3 / NM3_PER_MMBTU).toFixed(4)) : 0;
            if (inputMmbtuVendor) inputMmbtuVendor.value = mmbtu;

            recalculateDppFromVolumeAndRate();
        });
    }

    if (inputMmbtuVendor) {
        inputMmbtuVendor.addEventListener('input', function () {
            const mmbtu = parseFloat(this.value) || 0;
            const nm3 = mmbtu > 0 ? Number((mmbtu * NM3_PER_MMBTU).toFixed(3)) : 0;
            if (inputNm3Vendor) inputNm3Vendor.value = nm3;

            recalculateDppFromVolumeAndRate();
        });
    }

    function handleUsdOrKursChange() {
        const usd = parseFloat(inputTarifUsd?.value) || 0;
        const kurs = parseFloat(inputKursJisdor?.value) || 0;
        setTarifEfektif(usd * kurs);
        recalculateDppFromVolumeAndRate();
    }

    if (inputTarifUsd) {
        inputTarifUsd.addEventListener('input', handleUsdOrKursChange);
    }

    if (inputKursJisdor) {
        inputKursJisdor.addEventListener('input', handleUsdOrKursChange);
    }

    if (inputTarifEfektifDisplay) {
        inputTarifEfektifDisplay.addEventListener('input', function () {
            const rawTarif = parseFormattedNumber(this.value);
            if (inputTarifEfektif) inputTarifEfektif.value = rawTarif;
            this.value = rawTarif > 0 ? rawTarif.toLocaleString('id-ID') : (this.value ? '0' : '');

            recalculateDppFromVolumeAndRate();
        });

        inputTarifEfektifDisplay.addEventListener('blur', function () {
            const rawTarif = parseFormattedNumber(this.value);
            this.value = rawTarif > 0 ? rawTarif.toLocaleString('id-ID') : '0';
        });
    }

    if (inputDppDisplay) {
        inputDppDisplay.addEventListener('input', function () {
            const rawVal = parseFormattedNumber(this.value);
            if (inputDppVendor) inputDppVendor.value = rawVal;
            this.value = rawVal > 0 ? rawVal.toLocaleString('id-ID') : (this.value ? '0' : '');

            // Inti Opsi A: volume vendor (MMBTU & Nm3) tetap utuh, hitung balik tarif efektif
            const mmbtu = parseFloat(inputMmbtuVendor?.value) || 0;
            if (mmbtu > 0) {
                setTarifEfektif(Math.round(rawVal / mmbtu));
            }

            calculateTotals();
        });

        inputDppDisplay.addEventListener('blur', function () {
            const rawVal = parseFormattedNumber(this.value);
            this.value = rawVal > 0 ? rawVal.toLocaleString('id-ID') : '0';
        });
    }

    // 5b. Sync Kurs JISDOR BI
    window.syncJisdorRate = async function (options) {
        const opts = (options && typeof options === 'object') ? options : {};
        const isSilent = Boolean(opts.silent);
        const skipDraftSave = Boolean(opts.skipDraftSave);

        if (!config.jisdorUrl) {
            if (!isSilent) notify('Endpoint kurs JISDOR belum dikonfigurasi.', 'warning');
            return;
        }

        const originalText = btnSyncJisdor ? btnSyncJisdor.textContent : 'Sync';
        if (btnSyncJisdor) {
            btnSyncJisdor.disabled = true;
            btnSyncJisdor.textContent = '...';
        }

        try {
            const tglVal = inputTglTagihan?.value?.trim();
            const query = tglVal ? `?date=${encodeURIComponent(tglVal)}` : '?latest=1';
            const response = await fetch(`${config.jisdorUrl}${query}`, {
                headers: { 'Accept': 'application/json' }
            });

            if (!response.ok) {
                throw new Error('Gagal mengambil kurs JISDOR.');
            }

            const data = await response.json();
            const kursVal = parseFloat(data.kurs ?? data.rate ?? data.data?.kurs ?? data.data?.rate ?? 0);

            if (kursVal <= 0) {
                throw new Error(data.message || 'Data kurs JISDOR tidak tersedia.');
            }

            if (inputKursJisdor) {
                inputKursJisdor.value = Math.round(kursVal);
            }

            handleUsdOrKursChange();

            const refDate = data.date || data.tanggal_acuan || '';
            if (jisdorStatusHint) {
                jisdorStatusHint.textContent = data.keterangan_acuan
                    || (refDate ? `Kurs JISDOR acuan ${refDate}: Rp ${Math.round(kursVal).toLocaleString('id-ID')}` : '');
            }

            if (!isSilent) {
                if (data.success === false) {
                    notify(data.message || 'Menggunakan kurs fallback JISDOR.', 'warning');
                } else {
                    notify(`Kurs JISDOR diperbarui: Rp ${Math.round(kursVal).toLocaleString('id-ID')}`, 'success');
                }
            }
            if (!skipDraftSave) {
                scheduleSaveGasDraft();
            }
        } catch (err) {
            if (!isSilent) {
                notify(err.message || 'Gagal sinkronisasi kurs JISDOR.', 'error');
            }
        } finally {
            if (btnSyncJisdor) {
                btnSyncJisdor.disabled = false;
                btnSyncJisdor.textContent = originalText;
            }
        }
    };

    if (inputDiskonPersen) {
        inputDiskonPersen.addEventListener('input', function () {
            calculateTotals();
        });
    }

    if (inputPotonganDisplay) {
        inputPotonganDisplay.addEventListener('input', function () {
            const rawVal = parseFormattedNumber(this.value);
            if (inputTotalPotonganItem) inputTotalPotonganItem.value = rawVal;
            this.value = rawVal > 0 ? rawVal.toLocaleString('id-ID') : (this.value ? '0' : '');
            calculateTotals();
        });

        inputPotonganDisplay.addEventListener('blur', function () {
            const rawVal = parseFormattedNumber(this.value);
            this.value = rawVal > 0 ? rawVal.toLocaleString('id-ID') : '0';
        });
    }

    // 6. Modal Rincian Harian & Filter Shift/Pencarian
    window.openModalRincianHarian = function () {
        if (!modalRincianHarian) return;
        modalRincianHarian.style.display = 'flex';
        modalRincianHarian.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        if (tableSearchInput) {
            setTimeout(() => tableSearchInput.focus(), 100);
        }
    };

    window.closeModalRincianHarian = function () {
        if (!modalRincianHarian) return;
        modalRincianHarian.style.display = 'none';
        modalRincianHarian.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    };

    function filterTable() {
        const query = (tableSearchInput?.value || '').trim().toLowerCase();
        let visibleCount = 0;

        tableRows.forEach(row => {
            const shift = (row.dataset.shift || '').toUpperCase();
            const text = row.textContent.toLowerCase();

            const matchesShift = currentActiveShift === 'ALL' || shift === currentActiveShift;
            const matchesQuery = !query || text.includes(query);

            if (matchesShift && matchesQuery) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        if (tableRowCount) {
            tableRowCount.textContent = visibleCount + ' Baris';
        }

        if (btnClearSearch) {
            btnClearSearch.style.display = query ? 'block' : 'none';
        }

        if (noFilterMatchRow) {
            if (visibleCount === 0 && tableRows.length > 0) {
                noFilterMatchRow.classList.remove('is-hidden');
            } else {
                noFilterMatchRow.classList.add('is-hidden');
            }
        }
    }

    if (tableSearchInput) {
        tableSearchInput.addEventListener('input', filterTable);
    }

    if (btnClearSearch) {
        btnClearSearch.addEventListener('click', function () {
            if (!tableSearchInput) return;
            tableSearchInput.value = '';
            filterTable();
            tableSearchInput.focus();
        });
    }

    shiftFilterTags.forEach(pill => {
        pill.addEventListener('click', function () {
            shiftFilterTags.forEach(p => p.classList.remove('active'));
            this.classList.add('active');
            currentActiveShift = (this.dataset.shift || 'ALL').toUpperCase();
            filterTable();
        });
    });

    // 7. Validasi Konsisten Gaya ERP & Modal Konfirmasi Tagihan Gas
    function clearGasFieldError(el) {
        if (!el) return;
        el.classList.remove('is-invalid');
    }

    function markGasFieldInvalid(el) {
        if (!el) return;
        el.classList.add('is-invalid');
        const onClear = function () {
            clearGasFieldError(el);
            el.removeEventListener('input', onClear);
            el.removeEventListener('change', onClear);
        };
        el.addEventListener('input', onClear);
        el.addEventListener('change', onClear);
    }

    function clearGasValidationErrors() {
        if (!formTagihanGas) return;
        formTagihanGas.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    }

    function validateGasForm() {
        clearGasValidationErrors();
        const errors = [];
        const invalidFields = [];

        const supplierIdVal = (hiddenSupplierId?.value || '').trim();
        if (!supplierIdVal) {
            errors.push('Vendor Gas wajib dipilih.');
            if (inputSupplier) {
                markGasFieldInvalid(inputSupplier);
                invalidFields.push(inputSupplier);
            }
        }

        const pabrikVal = (inputLokasiPabrik?.value || '').trim();
        if (pabrikVal !== 'MFI' && pabrikVal !== 'BMB') {
            errors.push('Pabrik wajib dipilih (MFI atau BMB).');
            if (inputLokasiPabrik) {
                markGasFieldInvalid(inputLokasiPabrik);
                invalidFields.push(inputLokasiPabrik);
            }
        }

        const periodeVal = (inputPeriode?.value || '').trim();
        if (!periodeVal) {
            errors.push('Bulan Pemakaian wajib diisi.');
            if (inputPeriode) {
                markGasFieldInvalid(inputPeriode);
                invalidFields.push(inputPeriode);
            }
        }

        const tglTagihanVal = (inputTglTagihan?.value || '').trim();
        if (!tglTagihanVal) {
            errors.push('Tanggal Tagihan wajib diisi.');
            if (inputTglTagihan) {
                markGasFieldInvalid(inputTglTagihan);
                invalidFields.push(inputTglTagihan);
            }
        }

        const tglTempoVal = (inputTglJatuhTempo?.value || '').trim();
        if (!tglTempoVal) {
            errors.push('Tanggal Jatuh Tempo wajib diisi.');
            if (inputTglJatuhTempo) {
                markGasFieldInvalid(inputTglJatuhTempo);
                invalidFields.push(inputTglJatuhTempo);
            }
        } else if (tglTagihanVal && tglTempoVal < tglTagihanVal) {
            errors.push('Tanggal Jatuh Tempo tidak boleh lebih awal dari Tanggal Tagihan.');
            if (inputTglJatuhTempo) {
                markGasFieldInvalid(inputTglJatuhTempo);
                invalidFields.push(inputTglJatuhTempo);
            }
        }

        const mmbtuVal = parseFloat(inputMmbtuVendor?.value) || 0;
        if (mmbtuVal <= 0) {
            errors.push('Pemakaian Gas Vendor (MMBTU) harus lebih dari 0.');
            if (inputMmbtuVendor) {
                markGasFieldInvalid(inputMmbtuVendor);
                invalidFields.push(inputMmbtuVendor);
            }
        }

        const dppVal = parseFloat(inputDppVendor?.value) || 0;
        if (dppVal <= 0) {
            errors.push('DPP Tagihan Vendor (Rp) harus lebih dari 0.');
            if (inputDppDisplay) {
                markGasFieldInvalid(inputDppDisplay);
                invalidFields.push(inputDppDisplay);
            }
        }

        if (errors.length > 0) {
            if (typeof window.showErpToast === 'function') {
                window.showErpToast({
                    type: 'warning',
                    title: 'Data Belum Lengkap',
                    message: 'Periksa kembali kolom wajib berikut sebelum melanjutkan:',
                    items: errors,
                    duration: 7000
                });
            }

            if (invalidFields.length > 0) {
                const firstEl = invalidFields[0];
                try {
                    firstEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstEl.focus();
                } catch (err) {}
            }
            return false;
        }

        return true;
    }
    window.validateGasForm = validateGasForm;

    window.openModalConfirmGas = function () {
        if (!formTagihanGas) return;
        if (!validateGasForm()) return;

        const selectedSupplierObj = suppliers.find(s => String(s.id) === String(hiddenSupplierId.value));
        const supplierText = selectedSupplierObj
            ? getSupplierDisplayLabel(selectedSupplierObj)
            : (inputSupplier?.value?.trim() || '-');
        const selectedPabrikOpt = inputLokasiPabrik?.options?.[inputLokasiPabrik.selectedIndex];
        const pabrikLabel = selectedPabrikOpt
            ? selectedPabrikOpt.textContent.trim()
            : (inputLokasiPabrik?.value || '-');
        const faktur = inputNoFaktur?.value?.trim() || '-';
        const suratJalan = inputNoSuratJalan?.value?.trim() || '-';
        const fakturPajak = inputNoFakturPajak?.value?.trim() || '-';
        const tglTempoFormatted = formatDateShortID(inputTglJatuhTempo?.value?.trim() || '');
        const topHariVal = parseInt(inputTopHari?.value, 10);
        const jatuhTempoText = tglTempoFormatted
            ? (!isNaN(topHariVal) ? `${tglTempoFormatted} (TOP ${topHariVal} Hari)` : tglTempoFormatted)
            : '-';

        const vendorMmbtu = parseFloat(inputMmbtuVendor?.value) || 0;
        const pabrikMmbtu = parseFloat(config.totalMmbtuPabrik) || 0;
        const selisihMmbtu = vendorMmbtu - pabrikMmbtu;
        let mmbtuText = `${formatNumber(vendorMmbtu, 4)} MMBTU`;
        if (Math.abs(selisihMmbtu) >= 0.0001) {
            const sign = selisihMmbtu > 0 ? '+' : '-';
            mmbtuText += ` (Selisih ${sign}${formatNumber(Math.abs(selisihMmbtu), 4)})`;
        }

        const { dppBruto, totalDiskon, totalPotongan, dppNeto, ppn, pph, totalTagihan } = getFinancialBreakdown();
        const totalDiskonGabungan = totalDiskon + totalPotongan;
        const tarifEfektif = getTarifEfektifValue() || (vendorMmbtu > 0 && dppBruto > 0 ? Math.round(dppBruto / vendorMmbtu) : 0);
        const tarifPerMmbtuText = `${formatRupiah(tarifEfektif)} / MMBTU`;

        const akrual = config.totalEstimasiAkrual || 0;
        const varians = dppNeto - akrual;

        const modalConfSupplier = document.getElementById('modalConfSupplier');
        const confirmPabrik = document.getElementById('confirmPabrik');
        const modalConfFaktur = document.getElementById('modalConfFaktur');
        const modalConfSuratJalan = document.getElementById('modalConfSuratJalan');
        const modalConfFakturPajak = document.getElementById('modalConfFakturPajak');
        const modalConfPeriode = document.getElementById('modalConfPeriode');
        const confirmJatuhTempo = document.getElementById('confirmJatuhTempo');
        const confirmMmbtuVendor = document.getElementById('confirmMmbtuVendor');
        const confirmTarifPerMmbtu = document.getElementById('confirmTarifPerMmbtu');
        const modalConfDppBruto = document.getElementById('modalConfDppBruto');
        const modalConfDiskonPotongan = document.getElementById('modalConfDiskonPotongan');
        const modalConfDpp = document.getElementById('modalConfDpp');
        const modalConfPpn = document.getElementById('modalConfPpn');
        const modalConfPph = document.getElementById('modalConfPph');
        const modalConfTotal = document.getElementById('modalConfTotal');
        const modalConfAkrual = document.getElementById('modalConfAkrual');
        const modalConfVarians = document.getElementById('modalConfVarians');

        if (modalConfSupplier) modalConfSupplier.textContent = supplierText;
        if (confirmPabrik) confirmPabrik.textContent = pabrikLabel;
        if (modalConfFaktur) modalConfFaktur.textContent = faktur;
        if (modalConfSuratJalan) modalConfSuratJalan.textContent = suratJalan;
        if (modalConfFakturPajak) modalConfFakturPajak.textContent = fakturPajak;
        if (modalConfPeriode) modalConfPeriode.textContent = config.periodeBulan || inputPeriode?.value || '-';
        if (confirmJatuhTempo) confirmJatuhTempo.textContent = jatuhTempoText;
        if (confirmMmbtuVendor) confirmMmbtuVendor.textContent = mmbtuText;
        if (confirmTarifPerMmbtu) confirmTarifPerMmbtu.textContent = tarifPerMmbtuText;
        if (modalConfDppBruto) modalConfDppBruto.textContent = formatRupiah(dppBruto);
        if (modalConfDiskonPotongan) {
            modalConfDiskonPotongan.textContent = totalDiskonGabungan > 0 ? ('- ' + formatRupiah(totalDiskonGabungan)) : 'Rp 0';
        }
        if (modalConfDpp) modalConfDpp.textContent = formatRupiah(dppNeto);
        if (modalConfPpn) modalConfPpn.textContent = ppn > 0 ? ('+ ' + formatRupiah(ppn)) : 'Rp 0';
        if (modalConfPph) modalConfPph.textContent = pph > 0 ? ('- ' + formatRupiah(pph)) : 'Rp 0';
        if (modalConfTotal) modalConfTotal.textContent = formatRupiah(totalTagihan);
        if (modalConfAkrual) modalConfAkrual.textContent = formatRupiah(akrual);
        if (modalConfVarians) {
            modalConfVarians.textContent = (varians > 0 ? '+' : '') + formatRupiah(varians);
            if (Math.abs(varians) < 100) {
                setStateClass(modalConfVarians, 'is-match');
            } else if (varians > 0) {
                setStateClass(modalConfVarians, 'is-over');
            } else {
                setStateClass(modalConfVarians, 'is-under');
            }
        }

        if (modalConfirm) {
            modalConfirm.style.display = 'flex';
            modalConfirm.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
        }
    };

    window.closeModalConfirmGas = function () {
        if (!modalConfirm) return;
        modalConfirm.style.display = 'none';
        modalConfirm.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    };

    window.submitTagihanGas = function () {
        if (!formTagihanGas) return;
        if (!validateGasForm()) {
            window.closeModalConfirmGas();
            return;
        }
        isSubmittingGasForm = true;
        clearGasDraft();
        formTagihanGas.submit();
    };

    // 7b. Auto-Save Draft (localStorage) per Periode & Pabrik
    function getGasDraftKey() {
        const periode = (inputPeriode?.value || config.periodeBulan || 'unknown').trim();
        const pabrik = (inputLokasiPabrik?.value || config.lokasiPabrik || 'MFI').trim();
        return `erp_gas_bill_draft_${periode}_${pabrik}`;
    }

    function showGasDraftBadge(savedAt) {
        if (gasDraftBadge) {
            gasDraftBadge.classList.remove('is-hidden');
        }
        if (gasDraftBadgeText) {
            if (savedAt) {
                const d = new Date(savedAt);
                const hh = String(d.getHours()).padStart(2, '0');
                const mm = String(d.getMinutes()).padStart(2, '0');
                gasDraftBadgeText.textContent = `Draft (${hh}:${mm})`;
            } else {
                gasDraftBadgeText.textContent = 'Draft Tersimpan';
            }
        }
    }

    function showGasDraftRestoreBanner(savedAt) {
        if (!gasDraftRestoreBanner || !gasDraftRestoreText) return;
        let timeText = '';
        if (savedAt) {
            const d = new Date(savedAt);
            const hh = String(d.getHours()).padStart(2, '0');
            const mm = String(d.getMinutes()).padStart(2, '0');
            timeText = ` (tersimpan pukul ${hh}:${mm} WIB)`;
        }
        gasDraftRestoreText.textContent = `Draft pengisian Tagihan Gas dipulihkan otomatis${timeText}.`;
        gasDraftRestoreBanner.classList.remove('is-hidden');
    }

    function clearGasDraft() {
        clearTimeout(draftSaveDebounceTimer);
        try {
            localStorage.removeItem(getGasDraftKey());
        } catch (e) {}
        if (gasDraftBadge) gasDraftBadge.classList.add('is-hidden');
        if (gasDraftRestoreBanner) gasDraftRestoreBanner.classList.add('is-hidden');
    }

    function saveGasDraftNow() {
        if (isRestoringGasDraft || isSubmittingGasForm) return;
        try {
            const now = Date.now();
            const payload = {
                supplier_id: hiddenSupplierId?.value || '',
                supplier_name: inputSupplier?.value || '',
                no_faktur_supplier: inputNoFaktur?.value || '',
                no_surat_jalan_supplier: inputNoSuratJalan?.value || '',
                no_faktur_pajak: inputNoFakturPajak?.value || '',
                tgl_tagihan: inputTglTagihan?.value || '',
                top_hari: inputTopHari?.value || '',
                tgl_jatuh_tempo: inputTglJatuhTempo?.value || '',
                cng_nm3_vendor: inputNm3Vendor?.value || '',
                cng_mmbtu_vendor: inputMmbtuVendor?.value || '',
                tarif_usd: inputTarifUsd?.value || '',
                kurs_jisdor: inputKursJisdor?.value || '',
                tarif_efektif: inputTarifEfektif?.value || '',
                dpp_vendor: inputDppVendor?.value || '',
                diskon_persen: inputDiskonPersen?.value || '0',
                total_diskon: inputTotalDiskon?.value || '0',
                total_potongan_item: inputTotalPotonganItem?.value || '0',
                ppn_pajak_id: selectPpnPajak?.value || 'NON_PPN',
                ppn_mode: inputPpnMode?.value || '0',
                ppn_persen: inputPpnPersen?.value || '0',
                total_ppn: inputTotalPpn?.value || '0',
                pph_pajak_id: selectPphPajak?.value || 'NON_PPH',
                pph_jenis: inputPphJenis?.value || 'NON_PPH',
                pph_persen: inputPphPersen?.value || '0',
                total_pph: inputTotalPph?.value || '0',
                catatan: inputCatatan?.value || '',
                saved_at: now
            };
            localStorage.setItem(getGasDraftKey(), JSON.stringify(payload));
            showGasDraftBadge(now);
        } catch (e) {}
    }

    function scheduleSaveGasDraft() {
        if (isRestoringGasDraft || isSubmittingGasForm) return;
        clearTimeout(draftSaveDebounceTimer);
        draftSaveDebounceTimer = setTimeout(saveGasDraftNow, 350);
    }

    function restoreGasDraft() {
        if (config.isEditMode || config.hasOldServerInput) return false;
        try {
            const raw = localStorage.getItem(getGasDraftKey());
            if (!raw) return false;
            const draft = JSON.parse(raw);
            if (!draft || typeof draft !== 'object') return false;

            isRestoringGasDraft = true;

            if (draft.supplier_id !== undefined && hiddenSupplierId) {
                hiddenSupplierId.value = draft.supplier_id || '';
            }
            if (draft.supplier_name !== undefined && inputSupplier) {
                inputSupplier.value = draft.supplier_name || '';
            }
            setClearSupplierVisible(Boolean((hiddenSupplierId?.value || '').trim() || (inputSupplier?.value || '').trim()));

            if (draft.no_faktur_supplier !== undefined && inputNoFaktur) {
                inputNoFaktur.value = draft.no_faktur_supplier;
            }
            if (draft.no_surat_jalan_supplier !== undefined && inputNoSuratJalan) {
                inputNoSuratJalan.value = draft.no_surat_jalan_supplier;
            }
            if (draft.no_faktur_pajak !== undefined && inputNoFakturPajak) {
                inputNoFakturPajak.value = draft.no_faktur_pajak;
            }
            if (draft.tgl_tagihan !== undefined && inputTglTagihan && draft.tgl_tagihan) {
                inputTglTagihan.value = draft.tgl_tagihan;
            }
            if (draft.top_hari !== undefined && inputTopHari && draft.top_hari !== '') {
                inputTopHari.value = draft.top_hari;
            }
            if (draft.tgl_jatuh_tempo !== undefined && inputTglJatuhTempo && draft.tgl_jatuh_tempo) {
                inputTglJatuhTempo.value = draft.tgl_jatuh_tempo;
            }
            if (draft.cng_nm3_vendor !== undefined && inputNm3Vendor) {
                inputNm3Vendor.value = draft.cng_nm3_vendor;
            }
            if (draft.cng_mmbtu_vendor !== undefined && inputMmbtuVendor) {
                inputMmbtuVendor.value = draft.cng_mmbtu_vendor;
            }
            if (draft.tarif_usd !== undefined && inputTarifUsd) {
                inputTarifUsd.value = draft.tarif_usd;
            }
            if (draft.kurs_jisdor !== undefined && inputKursJisdor) {
                inputKursJisdor.value = draft.kurs_jisdor;
            }
            if (draft.tarif_efektif !== undefined && draft.tarif_efektif !== '') {
                setTarifEfektif(draft.tarif_efektif);
            }
            if (draft.dpp_vendor !== undefined && inputDppVendor) {
                const dppNum = parseFloat(draft.dpp_vendor) || 0;
                inputDppVendor.value = dppNum;
                if (inputDppDisplay) {
                    inputDppDisplay.value = dppNum > 0 ? dppNum.toLocaleString('id-ID') : '0';
                }
            }
            if (draft.diskon_persen !== undefined && inputDiskonPersen) {
                inputDiskonPersen.value = draft.diskon_persen;
            }
            if (draft.total_potongan_item !== undefined && inputTotalPotonganItem) {
                const potNum = parseFloat(draft.total_potongan_item) || 0;
                inputTotalPotonganItem.value = potNum;
                if (inputPotonganDisplay) {
                    inputPotonganDisplay.value = potNum > 0 ? potNum.toLocaleString('id-ID') : '0';
                }
            }
            if (draft.ppn_pajak_id && selectPpnPajak) {
                window.setPpnMode(draft.ppn_pajak_id === 'MANUAL' ? 'NON_PPN' : draft.ppn_pajak_id);
            } else if (draft.ppn_mode && selectPpnPajak) {
                if (draft.ppn_mode === 'manual' || draft.ppn_mode === '0') {
                    window.setPpnMode('NON_PPN');
                }
            }
            if (draft.pph_pajak_id && selectPphPajak) {
                window.setPphMode(draft.pph_pajak_id === 'MANUAL' ? 'NON_PPH' : draft.pph_pajak_id);
            } else if (draft.pph_jenis && selectPphPajak) {
                if (draft.pph_jenis === 'MANUAL' || draft.pph_jenis === 'NON_PPH') {
                    window.setPphMode('NON_PPH');
                }
            }
            if (draft.catatan !== undefined && inputCatatan) {
                inputCatatan.value = draft.catatan;
            }

            isRestoringGasDraft = false;
            showGasDraftBadge(draft.saved_at);
            showGasDraftRestoreBanner(draft.saved_at);
            return true;
        } catch (e) {
            isRestoringGasDraft = false;
            return false;
        }
    }

    window.dismissGasDraftBanner = function () {
        if (gasDraftRestoreBanner) {
            gasDraftRestoreBanner.classList.add('is-hidden');
        }
    };

    window.discardGasDraft = function () {
        clearGasDraft();
        reloadForPeriodeAndPabrik();
    };

    // Backdrop & ESC handler
    if (modalSupplierGas) {
        modalSupplierGas.addEventListener('click', function (e) {
            if (e.target === modalSupplierGas) {
                window.closeSupplierGasModal();
            }
        });
    }

    if (modalConfirm) {
        modalConfirm.addEventListener('click', function (e) {
            if (e.target === modalConfirm) {
                window.closeModalConfirmGas();
            }
        });
    }

    if (modalRincianHarian) {
        modalRincianHarian.addEventListener('click', function (e) {
            if (e.target === modalRincianHarian) {
                window.closeModalRincianHarian();
            }
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (modalSupplierGas && modalSupplierGas.style.display === 'flex') {
                window.closeSupplierGasModal();
            }
            if (modalConfirm && modalConfirm.style.display === 'flex') {
                window.closeModalConfirmGas();
            }
            if (modalRincianHarian && modalRincianHarian.style.display === 'flex') {
                window.closeModalRincianHarian();
            }
        }
    });

    // 8. Inisialisasi
    document.addEventListener('DOMContentLoaded', function () {
        const restored = restoreGasDraft();

        if (!restored) {
            const initialDpp = parseFloat(inputDppVendor?.value) || 0;
            if (inputDppDisplay) {
                inputDppDisplay.value = initialDpp > 0 ? initialDpp.toLocaleString('id-ID') : '0';
            }

            const initialMmbtu = parseFloat(inputMmbtuVendor?.value) || 0;
            if (initialMmbtu > 0 && initialDpp > 0) {
                setTarifEfektif(Math.round(initialDpp / initialMmbtu));
            } else {
                const usd = parseFloat(inputTarifUsd?.value) || 0;
                const kurs = parseFloat(inputKursJisdor?.value) || 0;
                setTarifEfektif(usd * kurs);
            }

            if (selectPpnPajak) {
                window.setPpnMode(selectPpnPajak.value || 'NON_PPN');
            }
            if (selectPphPajak) {
                window.setPphMode(selectPphPajak.value || 'NON_PPH');
            }

            if (!config.isEditMode) {
                updateDueDateFromTop();
            }
        }

        calculateTotals();

        // Auto-sync kurs JISDOR terbaru saat buka form baru atau ganti tanggal tanpa perlu klik Sync
        if (!config.isEditMode && !config.hasOldServerInput && !restored) {
            window.syncJisdorRate({ silent: true, skipDraftSave: true });
        }

        if (formTagihanGas) {
            formTagihanGas.addEventListener('input', function (e) {
                if (e.target === inputLokasiPabrik || e.target === inputPeriode) return;
                scheduleSaveGasDraft();
            });
            formTagihanGas.addEventListener('change', function (e) {
                if (e.target === inputLokasiPabrik || e.target === inputPeriode) return;
                scheduleSaveGasDraft();
            });
        }

        const inputRemoveLampiran = document.getElementById('inputRemoveLampiran');
        const btnRemoveLampiran = document.getElementById('btnRemoveLampiran');
        const existingLampiranLink = document.getElementById('existingLampiranLink');
        const lampiranRemoveBadge = document.getElementById('lampiranRemoveBadge');
        const lampiranGasInput = document.getElementById('lampiranGasInput');

        if (inputRemoveLampiran && btnRemoveLampiran) {
            const setRemoveLampiranState = function (shouldRemove) {
                inputRemoveLampiran.value = shouldRemove ? '1' : '0';
                existingLampiranLink?.classList.toggle('is-marked-delete', shouldRemove);
                lampiranRemoveBadge?.classList.toggle('is-hidden', !shouldRemove);
                btnRemoveLampiran.classList.toggle('is-active', shouldRemove);
                btnRemoveLampiran.textContent = shouldRemove ? 'Batalkan Hapus' : 'Hapus Lampiran';
                if (shouldRemove && lampiranGasInput) {
                    lampiranGasInput.value = '';
                }
            };

            btnRemoveLampiran.addEventListener('click', function () {
                setRemoveLampiranState(inputRemoveLampiran.value !== '1');
            });

            lampiranGasInput?.addEventListener('change', function () {
                if (lampiranGasInput.files && lampiranGasInput.files.length > 0) {
                    setRemoveLampiranState(false);
                }
            });
        }
    });
})();
