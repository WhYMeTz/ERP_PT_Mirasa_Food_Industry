/* JavaScript Form Bukti Kas Masuk (BKM Operasional) - PT Mirasa Food Industry */

document.addEventListener('DOMContentLoaded', function () {
    const MULTI_ITEM_CATEGORY_CODES = ['PENJUALAN_LIMBAH'];

    const appConfig = window.appConfig || {};
    const kategoriPenerimaanList = Array.isArray(appConfig.kategoriPenerimaanList)
        ? appConfig.kategoriPenerimaanList
        : [];
    const coaList = Array.isArray(appConfig.coaList)
        ? appConfig.coaList
        : [];
    const karyawanList = Array.isArray(appConfig.karyawanList)
        ? appConfig.karyawanList
        : [];
    const customerList = Array.isArray(appConfig.customerList)
        ? appConfig.customerList
        : [];
    const canAccessMasterKategori = Boolean(appConfig.canAccessMasterKategori);
    const kasBanksList = Array.isArray(appConfig.kasBanks)
        ? appConfig.kasBanks
        : [];
    const defaultKasCoa = appConfig.defaultKasCoa || null;
    const defaultKreditCoa = appConfig.defaultKreditCoa || null;
    const bkmTemplateKet = appConfig.bkmTemplateKet || '{uraian}';

    const form = document.getElementById('formKasMasuk');
    const actionInput = document.getElementById('submitActionInput');
    const btnSubmitBkm = document.getElementById('btnSubmitBkm');

    // Modal Preview Jurnal BKM elements
    const modalConfirmJurnal = document.getElementById('modalConfirmJurnalBkm');
    const btnCloseModalJurnal = document.getElementById('btnCloseModalJurnalBkm');
    const btnCancelModalJurnal = document.getElementById('btnCancelModalJurnalBkm');
    const btnConfirmModalJurnal = document.getElementById('btnConfirmModalJurnalBkm');

    // Parameter Penerimaan elements
    const selectKasBank = document.getElementById('kas_bank_id');
    const liveSaldoDisplay = document.getElementById('liveSaldoDisplay');
    const dockAccountDisplay = document.getElementById('dockAccountDisplay');

    const smartKatContainer = document.getElementById('smartKategoriContainer');
    const inputKategori = document.getElementById('kategori_input');
    const hiddenKategoriId = document.getElementById('kategori_penerimaan_id');
    const hiddenKategoriKode = document.getElementById('kategori_penerimaan');
    const btnClearKategori = document.getElementById('btnClearKategori');
    const kategoriDropdown = document.getElementById('kategoriDropdown');
    const kategoriSuggestionsList = document.getElementById('kategoriSuggestionsList');
    const badgeKategori = document.getElementById('kategoriSelectedBadge');
    const smartCoaContainer = document.getElementById('smartCoaContainer');
    const inputCoa = document.getElementById('coa_input');
    const hiddenCoaId = document.getElementById('coa_id_bkm');
    const btnClearCoa = document.getElementById('btnClearCoa');
    const coaDropdown = document.getElementById('coaDropdown');
    const coaSuggestionsList = document.getElementById('coaSuggestionsList');
    const coaSourceBadge = document.getElementById('coaSourceBadge');
    const coaHintBkm = document.getElementById('coaHintBkm');

    const smartPenyetorContainer = document.getElementById('smartPenyetorContainer');
    const inputPenyetor = document.getElementById('penyetor_nama');
    const hiddenKaryawanId = document.getElementById('karyawan_id_bkm');
    const hiddenCustomerId = document.getElementById('customer_id_bkm');
    const btnClearPenyetor = document.getElementById('btnClearPenyetor');
    const penyetorDropdown = document.getElementById('penyetorDropdown');
    const penyetorSuggestionsList = document.getElementById('penyetorSuggestionsList');
    const badgePenyetor = document.getElementById('penyetorTypeBadge');
    const selectMetode = document.getElementById('metode_terima');
    const inputTglTerima = document.getElementById('tgl_terima');

    // Validation & row notice elements
    const validationNotice = document.getElementById('bkmValidationNotice');
    const validationNoticeText = document.getElementById('bkmValidationNoticeText');
    const validationMasterLink = document.getElementById('bkmValidationMasterLink');
    const btnCloseValidationNotice = document.getElementById('btnCloseValidationNotice');
    const rowNotice = document.getElementById('bkmRowNotice');

    // Workstation elements
    const singlePanel = document.getElementById('singleEntryWorkstation');
    const multiPanel = document.getElementById('multiItemWorkstation');
    const mode1Fieldset = document.getElementById('mode1Fieldset');
    const mode2Fieldset = document.getElementById('mode2Fieldset');
    const singleNominal = document.getElementById('single_nominal');
    const singleDeskripsi = document.getElementById('single_deskripsi');
    const mode1NominalInput = document.getElementById('mode1_nominal_input');
    const mode1DescInput = document.getElementById('mode1_deskripsi_input');

    const itemsContainer = document.getElementById('focusItemsList');
    const btnAddRow = document.getElementById('btnAddRow');
    const btnAddRowLarge = document.getElementById('btnAddRowLarge');
    const presetButtons = document.querySelectorAll('.btn-preset-pill');

    const dockTotalAmount = document.getElementById('dockTotalAmount');
    const dockTerbilang = document.getElementById('dockTerbilang');

    let currentKasSaldo = null;
    let currentKasLabel = '';
    let currentGrandTotal = 0;
    let activeSuggestionIndex = -1;
    let filteredKategoriItems = [];
    let activeCoaSuggestionIndex = -1;
    let filteredCoaItems = [];
    let activePenyetorSuggestionIndex = -1;
    let filteredPenyetorOptions = [];
    let rowNoticeTimer = null;
    let isSubmitting = false;

    function escapeHtml(text) {
        if (text === null || text === undefined) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return text.toString().replace(/[&<>"']/g, function (m) { return map[m]; });
    }

    function parseNominal(val) {
        if (!val) return 0;
        const clean = val.toString().replace(/\./g, '').replace(/\D/g, '');
        return clean ? parseInt(clean, 10) : 0;
    }

    function formatNominalInput(input) {
        const clean = input.value.replace(/\D/g, '');
        input.value = clean === '' ? '' : parseInt(clean, 10).toLocaleString('id-ID');
    }

    function findKategoriById(id) {
        if (!id) return null;
        return kategoriPenerimaanList.find(function (k) {
            return String(k.kategori_id) === String(id);
        }) || null;
    }

    function findKategoriByText(text) {
        const normalized = (text || '').trim().toLowerCase();
        if (!normalized) return null;
        return kategoriPenerimaanList.find(function (k) {
            return (k.nama_kategori || '').trim().toLowerCase() === normalized
                || (k.kode_kategori || '').trim().toLowerCase() === normalized;
        }) || null;
    }

    function hasValidCoaDefault(kat) {
        return Boolean(kat && kat.coa_id_default && kat.coa_default && !kat.coa_default.deleted_st);
    }

    function formatCoaDisplay(coa) {
        if (!coa) return '';
        const kode = (coa.kode_akun || '').trim();
        const nama = (coa.nama_akun || '').trim();
        if (kode && nama) return `${kode} - ${nama}`;
        return kode || nama;
    }

    function findCoaById(id) {
        if (!id) return null;
        const target = String(id);
        const fromList = coaList.find(function (c) {
            return String(c.coa_id) === target;
        });
        if (fromList) return fromList;

        const fromKat = kategoriPenerimaanList.find(function (k) {
            return hasValidCoaDefault(k) && String(k.coa_id_default) === target;
        });
        return fromKat ? fromKat.coa_default : null;
    }

    function findCoaByText(text) {
        const normalized = (text || '').trim().toLowerCase();
        if (!normalized) return null;
        return coaList.find(function (c) {
            const kode = (c.kode_akun || '').trim().toLowerCase();
            const nama = (c.nama_akun || '').trim().toLowerCase();
            const combined = formatCoaDisplay(c).toLowerCase();
            return combined === normalized || kode === normalized || nama === normalized;
        }) || null;
    }

    function findKaryawanById(id) {
        if (!id) return null;
        const target = String(id);
        return karyawanList.find(function (k) {
            return String(k.karyawan_id) === target;
        }) || null;
    }

    function findCustomerById(id) {
        if (!id) return null;
        const target = String(id);
        return customerList.find(function (c) {
            return String(c.customer_id) === target;
        }) || null;
    }

    function buildInitials(name, fallback) {
        const words = (name || fallback || 'P').trim().split(/\s+/).filter(Boolean);
        if (words.length === 0) return (fallback || 'P').toUpperCase();
        const first = words[0].charAt(0);
        const second = words.length > 1
            ? words[1].charAt(0)
            : (words[0].length > 1 ? words[0].charAt(1) : '');
        return (first + second).toUpperCase();
    }

    // Inline notice helpers (no browser alert/confirm)
    function showValidationNotice(message, options) {
        if (!validationNotice || !validationNoticeText) return;
        const opts = options || {};
        validationNoticeText.textContent = message;
        validationNotice.classList.remove('is-hidden');
        validationNotice.classList.toggle('is-warning', Boolean(opts.warning));

        if (validationMasterLink) {
            const shouldShowLink = Boolean(opts.showMasterLink) && canAccessMasterKategori;
            validationMasterLink.classList.toggle('is-hidden', !shouldShowLink);
        }

        if (opts.scrollIntoView) {
            const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            validationNotice.scrollIntoView({ behavior: prefersReduced ? 'auto' : 'smooth', block: 'nearest' });
        }
    }

    function hideValidationNotice() {
        if (!validationNotice) return;
        validationNotice.classList.add('is-hidden');
        validationNotice.classList.remove('is-warning');
        if (validationMasterLink) {
            validationMasterLink.classList.add('is-hidden');
        }
    }

    if (btnCloseValidationNotice) {
        btnCloseValidationNotice.addEventListener('click', hideValidationNotice);
    }

    function showRowNotice(msg) {
        if (!rowNotice) return;
        rowNotice.textContent = msg;
        rowNotice.classList.remove('is-hidden');
        if (rowNoticeTimer) clearTimeout(rowNoticeTimer);
        rowNoticeTimer = setTimeout(function () {
            rowNotice.classList.add('is-hidden');
        }, 3500);
    }

    // Monitoring saldo rekening tujuan
    function updateDockSaldoPreview() {
        if (!dockAccountDisplay) return;
        if (currentKasSaldo === null) {
            dockAccountDisplay.textContent = 'Pilih akun Kas/Bank untuk estimasi saldo akhir';
            return;
        }
        const estimasiAkhir = currentKasSaldo + currentGrandTotal;
        const formattedAwal = 'Rp ' + Math.round(currentKasSaldo).toLocaleString('id-ID');
        const formattedAkhir = 'Rp ' + Math.round(estimasiAkhir).toLocaleString('id-ID');
        dockAccountDisplay.textContent = `${currentKasLabel} | Akhir: ${formattedAkhir} (Awal: ${formattedAwal})`;
    }

    function updateBankInfo() {
        if (!selectKasBank || !liveSaldoDisplay) return;
        const opt = selectKasBank.options[selectKasBank.selectedIndex];
        if (opt && opt.value) {
            const saldo = parseFloat(opt.getAttribute('data-saldo') || 0) || 0;
            currentKasSaldo = saldo;
            currentKasLabel = opt.textContent.trim();
            liveSaldoDisplay.textContent = 'Rp ' + Math.round(saldo).toLocaleString('id-ID');
        } else {
            currentKasSaldo = null;
            currentKasLabel = '';
            liveSaldoDisplay.textContent = 'Rp 0';
        }
        updateDockSaldoPreview();
    }

    if (selectKasBank) {
        selectKasBank.addEventListener('change', function () {
            if (validationNotice && !validationNotice.classList.contains('is-warning')) {
                hideValidationNotice();
            }
            updateBankInfo();
        });
        updateBankInfo();
    }

    // Smart searchable autocomplete kategori penerimaan (selaras BKK)
    function setKategoriBadge(isSelected) {
        if (!badgeKategori) return;
        badgeKategori.className = 'recipient-pill-badge';
        if (isSelected) {
            badgeKategori.classList.add('badge-selected');
            badgeKategori.textContent = 'Kategori Terpilih';
        } else {
            badgeKategori.classList.add('badge-neutral');
            badgeKategori.textContent = 'Pilih Kategori';
        }
    }

    function setCoaSelection(coaObj) {
        if (!hiddenCoaId) return;
        if (!coaObj || !coaObj.coa_id) {
            hiddenCoaId.value = '';
            if (inputCoa) inputCoa.value = '';
            if (btnClearCoa) btnClearCoa.classList.add('is-hidden');
            return;
        }
        hiddenCoaId.value = String(coaObj.coa_id);
        if (inputCoa) inputCoa.value = formatCoaDisplay(coaObj);
        if (btnClearCoa) btnClearCoa.classList.remove('is-hidden');
    }

    function setCoaById(coaId, fallbackObj) {
        const resolved = coaId ? (findCoaById(coaId) || fallbackObj || null) : null;
        setCoaSelection(resolved);
    }

    function syncCoaStatusUi(kat) {
        if (!hiddenCoaId) return;
        const selectedVal = hiddenCoaId.value || '';
        const defaultCoaId = hasValidCoaDefault(kat) ? String(kat.coa_id_default) : '';

        if (coaSourceBadge) {
            if (selectedVal !== '' && selectedVal !== defaultCoaId) {
                coaSourceBadge.textContent = 'Dipilih Manual';
                coaSourceBadge.classList.add('is-override');
            } else if (selectedVal !== '' && selectedVal === defaultCoaId) {
                coaSourceBadge.textContent = 'Default Kategori';
                coaSourceBadge.classList.remove('is-override');
            } else {
                coaSourceBadge.textContent = 'Auto Sistem';
                coaSourceBadge.classList.remove('is-override');
            }
        }

        if (coaHintBkm) {
            if (selectedVal !== '' && selectedVal !== defaultCoaId) {
                coaHintBkm.textContent = 'Akun COA diganti khusus untuk transaksi ini';
            } else if (kat && !defaultCoaId && selectedVal === '') {
                coaHintBkm.textContent = 'Kategori belum punya COA default, ketik untuk pilih akun atau ikuti sistem';
            } else if (selectedVal === '') {
                coaHintBkm.textContent = 'Mengikuti default kategori / sistem saat transaksi disimpan';
            } else {
                coaHintBkm.textContent = 'Otomatis dari kategori, dapat diganti per transaksi';
            }
        }
    }

    function setActiveSuggestion(index) {
        if (!kategoriSuggestionsList) return;
        const buttons = kategoriSuggestionsList.querySelectorAll('.autocomplete-item');
        buttons.forEach(function (btn, idx) {
            const isActive = idx === index;
            btn.classList.toggle('active', isActive);
            btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
            if (isActive) {
                btn.scrollIntoView({ block: 'nearest' });
            }
        });
        activeSuggestionIndex = index;
    }

    function renderKategoriSuggestions(query) {
        if (!kategoriSuggestionsList) return;
        kategoriSuggestionsList.innerHTML = '';
        activeSuggestionIndex = -1;

        const cleanQuery = (query || '').toLowerCase().trim();
        filteredKategoriItems = cleanQuery === ''
            ? kategoriPenerimaanList
            : kategoriPenerimaanList.filter(function (k) {
                const nama = (k.nama_kategori || '').toLowerCase();
                const kode = (k.kode_kategori || '').toLowerCase();
                const ket = (k.keterangan || '').toLowerCase();
                const coaNm = (k.coa_default && k.coa_default.nama_akun) ? k.coa_default.nama_akun.toLowerCase() : '';
                const coaKd = (k.coa_default && k.coa_default.kode_akun) ? k.coa_default.kode_akun.toLowerCase() : '';
                return nama.includes(cleanQuery)
                    || kode.includes(cleanQuery)
                    || ket.includes(cleanQuery)
                    || coaNm.includes(cleanQuery)
                    || coaKd.includes(cleanQuery);
            });

        if (filteredKategoriItems.length === 0) {
            kategoriSuggestionsList.innerHTML = `<div class="autocomplete-empty-hint">Kategori "${escapeHtml(query)}" tidak ditemukan.</div>`;
            return;
        }

        const currentId = hiddenKategoriId ? hiddenKategoriId.value : '';

        filteredKategoriItems.forEach(function (k, idx) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'autocomplete-item';
            btn.setAttribute('role', 'option');

            const isCurrent = currentId && String(k.kategori_id) === String(currentId);
            if (isCurrent) {
                btn.classList.add('active');
                btn.setAttribute('aria-selected', 'true');
                activeSuggestionIndex = idx;
            } else {
                btn.setAttribute('aria-selected', 'false');
            }

            const words = (k.nama_kategori || 'K').trim().split(/\s+/);
            const tag = (
                words[0].charAt(0)
                + (words[1] ? words[1].charAt(0) : (words[0].length > 1 ? words[0].charAt(1) : ''))
            ).toUpperCase();

            const hasCoa = hasValidCoaDefault(k) && Boolean(k.coa_default.kode_akun);
            const coaLabel = hasCoa
                ? `${k.coa_default.kode_akun} - ${k.coa_default.nama_akun}`
                : 'Belum dipetakan di Master';

            btn.innerHTML = `
                <div class="emp-info-wrap">
                    <div class="kat-avatar-initial" aria-hidden="true">${escapeHtml(tag)}</div>
                    <div class="kat-item-text">
                        <span class="emp-name-text">${escapeHtml(k.nama_kategori)}</span>
                        ${k.keterangan ? `<span class="kat-item-desc">${escapeHtml(k.keterangan)}</span>` : ''}
                    </div>
                </div>
                <span class="emp-dept-pill ${hasCoa ? '' : 'is-unmapped'}" title="${escapeHtml(coaLabel)}">
                    ${escapeHtml(coaLabel)}
                </span>
            `;

            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                selectKategoriItem(k, true);
            });

            kategoriSuggestionsList.appendChild(btn);
        });
    }

    function openKategoriDropdown(showAll) {
        if (!kategoriDropdown || !inputKategori || inputKategori.disabled) return;
        closeCoaDropdown();
        closePenyetorDropdown();
        const query = showAll ? '' : inputKategori.value;
        renderKategoriSuggestions(query);
        kategoriDropdown.classList.remove('is-hidden');
        inputKategori.setAttribute('aria-expanded', 'true');
    }

    function closeKategoriDropdown() {
        if (!kategoriDropdown) return;
        kategoriDropdown.classList.add('is-hidden');
        if (inputKategori) {
            inputKategori.setAttribute('aria-expanded', 'false');
        }
    }

    function selectKategoriItem(kat, shouldApplyDefaults) {
        if (!kat) return;
        if (inputKategori) inputKategori.value = kat.nama_kategori;
        if (hiddenKategoriId) hiddenKategoriId.value = kat.kategori_id;
        if (hiddenKategoriKode) hiddenKategoriKode.value = kat.kode_kategori;

        setKategoriBadge(true);
        if (shouldApplyDefaults || !hiddenCoaId || !hiddenCoaId.value) {
            setCoaById(
                hasValidCoaDefault(kat) ? kat.coa_id_default : '',
                hasValidCoaDefault(kat) ? kat.coa_default : null
            );
        }
        syncCoaStatusUi(kat);
        hideValidationNotice();
        if (btnClearKategori) btnClearKategori.classList.remove('is-hidden');
        closeKategoriDropdown();

        if (shouldApplyDefaults) {
            onCategoryChanged(kat.kode_kategori || '', kat.nama_kategori || '');
        } else {
            syncWorkstationMode(kat.kode_kategori || '', false);
        }
    }

    function clearKategoriSelection() {
        if (inputKategori) inputKategori.value = '';
        if (hiddenKategoriId) hiddenKategoriId.value = '';
        if (hiddenKategoriKode) hiddenKategoriKode.value = '';
        setKategoriBadge(false);
        setCoaSelection(null);
        syncCoaStatusUi(null);
        hideValidationNotice();
        if (btnClearKategori) btnClearKategori.classList.add('is-hidden');
        openKategoriDropdown(true);
        if (inputKategori) inputKategori.focus();
    }

    if (inputKategori) {
        inputKategori.addEventListener('focus', function () {
            // Show all categories when clicking a pre-selected input so switching takes one click.
            const selected = findKategoriById(hiddenKategoriId ? hiddenKategoriId.value : '');
            const isExactSelected = Boolean(selected && selected.nama_kategori === this.value);
            openKategoriDropdown(isExactSelected);
        });

        inputKategori.addEventListener('input', function () {
            const val = this.value;
            closeCoaDropdown();
            closePenyetorDropdown();
            renderKategoriSuggestions(val);
            if (kategoriDropdown) {
                kategoriDropdown.classList.remove('is-hidden');
                inputKategori.setAttribute('aria-expanded', 'true');
            }
            if (btnClearKategori) {
                btnClearKategori.classList.toggle('is-hidden', val.trim().length === 0);
            }

            if (hiddenKategoriId && hiddenKategoriId.value) {
                const match = findKategoriById(hiddenKategoriId.value);
                if (!match || match.nama_kategori !== val) {
                    hiddenKategoriId.value = '';
                    if (hiddenKategoriKode) hiddenKategoriKode.value = '';
                    setKategoriBadge(false);
                    syncCoaStatusUi(null);
                }
            }
        });

        inputKategori.addEventListener('keydown', function (e) {
            const isOpen = kategoriDropdown && !kategoriDropdown.classList.contains('is-hidden');

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (!isOpen) {
                    openKategoriDropdown(false);
                }
                if (filteredKategoriItems.length > 0) {
                    const nextIdx = (activeSuggestionIndex + 1) % filteredKategoriItems.length;
                    setActiveSuggestion(nextIdx);
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (!isOpen) {
                    openKategoriDropdown(false);
                }
                if (filteredKategoriItems.length > 0) {
                    const prevIdx = activeSuggestionIndex <= 0
                        ? filteredKategoriItems.length - 1
                        : activeSuggestionIndex - 1;
                    setActiveSuggestion(prevIdx);
                }
            } else if (e.key === 'Enter' && isOpen) {
                e.preventDefault();
                if (activeSuggestionIndex >= 0 && filteredKategoriItems[activeSuggestionIndex]) {
                    selectKategoriItem(filteredKategoriItems[activeSuggestionIndex], true);
                } else if (filteredKategoriItems.length === 1) {
                    selectKategoriItem(filteredKategoriItems[0], true);
                }
            } else if (e.key === 'Escape' && isOpen) {
                e.preventDefault();
                closeKategoriDropdown();
            } else if (e.key === 'Tab' && isOpen) {
                closeKategoriDropdown();
            }
        });

        if (btnClearKategori) {
            btnClearKategori.addEventListener('click', function (e) {
                e.stopPropagation();
                clearKategoriSelection();
            });
        }

        document.addEventListener('click', function (e) {
            if (smartKatContainer && !smartKatContainer.contains(e.target)) {
                closeKategoriDropdown();
            }
        });
    }

    // Smart searchable autocomplete akun COA lawan (kredit)
    function setActiveCoaSuggestion(index) {
        if (!coaSuggestionsList) return;
        const buttons = coaSuggestionsList.querySelectorAll('.autocomplete-item');
        buttons.forEach(function (btn, idx) {
            const isActive = idx === index;
            btn.classList.toggle('active', isActive);
            btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
            if (isActive) {
                btn.scrollIntoView({ block: 'nearest' });
            }
        });
        activeCoaSuggestionIndex = index;
    }

    function renderCoaSuggestions(query) {
        if (!coaSuggestionsList) return;
        coaSuggestionsList.innerHTML = '';
        activeCoaSuggestionIndex = -1;

        const cleanQuery = (query || '').toLowerCase().trim();
        filteredCoaItems = cleanQuery === ''
            ? coaList
            : coaList.filter(function (c) {
                const kode = (c.kode_akun || '').toLowerCase();
                const nama = (c.nama_akun || '').toLowerCase();
                const katAkun = (c.kategori_akun || '').toLowerCase();
                const combined = `${kode} - ${nama}`;
                return kode.includes(cleanQuery)
                    || nama.includes(cleanQuery)
                    || combined.includes(cleanQuery)
                    || katAkun.includes(cleanQuery);
            });

        if (filteredCoaItems.length === 0) {
            coaSuggestionsList.innerHTML = `<div class="autocomplete-empty-hint">Akun COA "${escapeHtml(query)}" tidak ditemukan.</div>`;
            return;
        }

        const currentCoaId = hiddenCoaId ? hiddenCoaId.value : '';
        const currentKat = findKategoriById(hiddenKategoriId ? hiddenKategoriId.value : '');
        const defaultCoaId = hasValidCoaDefault(currentKat) ? String(currentKat.coa_id_default) : '';

        filteredCoaItems.forEach(function (c, idx) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'autocomplete-item autocomplete-item-coa';
            btn.setAttribute('role', 'option');

            const isCurrent = currentCoaId && String(c.coa_id) === String(currentCoaId);
            if (isCurrent) {
                btn.classList.add('active');
                btn.setAttribute('aria-selected', 'true');
                activeCoaSuggestionIndex = idx;
            } else {
                btn.setAttribute('aria-selected', 'false');
            }

            const isDefaultForKat = defaultCoaId !== '' && String(c.coa_id) === defaultCoaId;
            const metaText = isDefaultForKat ? 'Default' : (c.kategori_akun || '');
            const metaPill = metaText
                ? `<span class="coa-meta-pill ${isDefaultForKat ? 'is-default' : ''}">${escapeHtml(metaText)}</span>`
                : '';

            btn.innerHTML = `
                <div class="coa-item-main">
                    <span class="coa-code-pill">${escapeHtml(c.kode_akun)}</span>
                    <span class="coa-name-text" title="${escapeHtml(formatCoaDisplay(c))}">${escapeHtml(c.nama_akun)}</span>
                </div>
                ${metaPill}
            `;

            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                selectCoaItem(c);
            });

            coaSuggestionsList.appendChild(btn);
        });
    }

    function shouldShowAllCoa() {
        if (!inputCoa) return true;
        const selected = findCoaById(hiddenCoaId ? hiddenCoaId.value : '');
        return Boolean(selected && formatCoaDisplay(selected) === inputCoa.value);
    }

    function openCoaDropdown(showAll) {
        if (!coaDropdown || !inputCoa || inputCoa.disabled) return;
        closeKategoriDropdown();
        closePenyetorDropdown();
        const query = showAll ? '' : inputCoa.value;
        renderCoaSuggestions(query);
        coaDropdown.classList.remove('is-hidden');
        inputCoa.setAttribute('aria-expanded', 'true');
        if (activeCoaSuggestionIndex >= 0 && coaSuggestionsList) {
            const activeBtn = coaSuggestionsList.querySelector('.autocomplete-item.active');
            if (activeBtn) {
                const targetTop = activeBtn.offsetTop - (coaDropdown.clientHeight / 2) + (activeBtn.clientHeight / 2);
                coaDropdown.scrollTop = Math.max(0, targetTop);
            }
        }
    }

    function closeCoaDropdown() {
        if (!coaDropdown) return;
        coaDropdown.classList.add('is-hidden');
        if (inputCoa) {
            inputCoa.setAttribute('aria-expanded', 'false');
        }
    }

    function selectCoaItem(coa) {
        if (!coa) return;
        setCoaSelection(coa);
        const currentKat = findKategoriById(hiddenKategoriId ? hiddenKategoriId.value : '');
        syncCoaStatusUi(currentKat);
        hideValidationNotice();
        closeCoaDropdown();
    }

    function clearCoaSelection() {
        setCoaSelection(null);
        const currentKat = findKategoriById(hiddenKategoriId ? hiddenKategoriId.value : '');
        syncCoaStatusUi(currentKat);
        hideValidationNotice();
        openCoaDropdown(true);
        if (inputCoa) inputCoa.focus();
    }

    if (inputCoa) {
        inputCoa.addEventListener('focus', function () {
            openCoaDropdown(shouldShowAllCoa());
        });

        inputCoa.addEventListener('click', function () {
            if (coaDropdown && coaDropdown.classList.contains('is-hidden')) {
                openCoaDropdown(shouldShowAllCoa());
            }
        });

        inputCoa.addEventListener('input', function () {
            const val = this.value;
            closeKategoriDropdown();
            closePenyetorDropdown();
            renderCoaSuggestions(val);
            if (coaDropdown) {
                coaDropdown.classList.remove('is-hidden');
                inputCoa.setAttribute('aria-expanded', 'true');
            }
            if (btnClearCoa) {
                btnClearCoa.classList.toggle('is-hidden', val.trim().length === 0);
            }

            const currentKat = findKategoriById(hiddenKategoriId ? hiddenKategoriId.value : '');
            if (hiddenCoaId && hiddenCoaId.value) {
                const match = findCoaById(hiddenCoaId.value);
                if (!match || formatCoaDisplay(match) !== val) {
                    const exactMatch = findCoaByText(val);
                    hiddenCoaId.value = exactMatch ? String(exactMatch.coa_id) : '';
                    syncCoaStatusUi(currentKat);
                }
            } else {
                const exactMatch = findCoaByText(val);
                if (exactMatch && hiddenCoaId) {
                    hiddenCoaId.value = String(exactMatch.coa_id);
                    syncCoaStatusUi(currentKat);
                }
            }
        });

        inputCoa.addEventListener('keydown', function (e) {
            const isOpen = coaDropdown && !coaDropdown.classList.contains('is-hidden');

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (!isOpen) {
                    openCoaDropdown(shouldShowAllCoa());
                }
                if (filteredCoaItems.length > 0) {
                    const nextIdx = (activeCoaSuggestionIndex + 1) % filteredCoaItems.length;
                    setActiveCoaSuggestion(nextIdx);
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (!isOpen) {
                    openCoaDropdown(shouldShowAllCoa());
                }
                if (filteredCoaItems.length > 0) {
                    const prevIdx = activeCoaSuggestionIndex <= 0
                        ? filteredCoaItems.length - 1
                        : activeCoaSuggestionIndex - 1;
                    setActiveCoaSuggestion(prevIdx);
                }
            } else if (e.key === 'Enter' && isOpen) {
                e.preventDefault();
                if (activeCoaSuggestionIndex >= 0 && filteredCoaItems[activeCoaSuggestionIndex]) {
                    selectCoaItem(filteredCoaItems[activeCoaSuggestionIndex]);
                } else if (filteredCoaItems.length === 1) {
                    selectCoaItem(filteredCoaItems[0]);
                }
            } else if (e.key === 'Escape' && isOpen) {
                e.preventDefault();
                closeCoaDropdown();
            } else if (e.key === 'Tab' && isOpen) {
                closeCoaDropdown();
            }
        });

        if (btnClearCoa) {
            btnClearCoa.addEventListener('click', function (e) {
                e.stopPropagation();
                clearCoaSelection();
            });
        }

        document.addEventListener('click', function (e) {
            if (smartCoaContainer && !smartCoaContainer.contains(e.target)) {
                closeCoaDropdown();
            }
        });
    }

    // Smart searchable autocomplete penyetor (Karyawan, Customer, atau ketik manual)
    function setPenyetorBadge(mode) {
        if (!badgePenyetor) return;
        badgePenyetor.className = 'recipient-pill-badge';
        if (mode === 'KARYAWAN') {
            badgePenyetor.classList.add('badge-selected');
            badgePenyetor.textContent = 'Karyawan';
        } else if (mode === 'CUSTOMER') {
            badgePenyetor.classList.add('badge-selected');
            badgePenyetor.textContent = 'Customer';
        } else if (mode === 'MANUAL') {
            badgePenyetor.classList.add('badge-manual');
            badgePenyetor.textContent = 'Pihak Luar / Manual';
        } else {
            badgePenyetor.classList.add('badge-neutral');
            badgePenyetor.textContent = 'Karyawan / Customer / Umum';
        }
    }

    function selectKaryawanItem(karyawan) {
        if (!karyawan) return;
        if (inputPenyetor) inputPenyetor.value = karyawan.karyawan_nm || '';
        if (hiddenKaryawanId) hiddenKaryawanId.value = String(karyawan.karyawan_id);
        if (hiddenCustomerId) hiddenCustomerId.value = '';
        setPenyetorBadge('KARYAWAN');
        if (btnClearPenyetor) btnClearPenyetor.classList.remove('is-hidden');
        hideValidationNotice();
        closePenyetorDropdown();
    }

    function selectCustomerItem(customer) {
        if (!customer) return;
        if (inputPenyetor) inputPenyetor.value = customer.customer_nm || '';
        if (hiddenCustomerId) hiddenCustomerId.value = String(customer.customer_id);
        if (hiddenKaryawanId) hiddenKaryawanId.value = '';
        setPenyetorBadge('CUSTOMER');
        if (btnClearPenyetor) btnClearPenyetor.classList.remove('is-hidden');
        hideValidationNotice();
        closePenyetorDropdown();
    }

    function markPenyetorManual(rawName, shouldClose) {
        if (hiddenKaryawanId) hiddenKaryawanId.value = '';
        if (hiddenCustomerId) hiddenCustomerId.value = '';
        const trimmed = (rawName || '').trim();
        if (trimmed.length > 0) {
            setPenyetorBadge('MANUAL');
            if (btnClearPenyetor) btnClearPenyetor.classList.remove('is-hidden');
        } else {
            setPenyetorBadge('NEUTRAL');
            if (btnClearPenyetor) btnClearPenyetor.classList.add('is-hidden');
        }
        if (shouldClose) {
            if (inputPenyetor && trimmed.length > 0) {
                inputPenyetor.value = trimmed;
            }
            closePenyetorDropdown();
        }
    }

    function clearPenyetorSelection() {
        if (inputPenyetor) inputPenyetor.value = '';
        if (hiddenKaryawanId) hiddenKaryawanId.value = '';
        if (hiddenCustomerId) hiddenCustomerId.value = '';
        setPenyetorBadge('NEUTRAL');
        if (btnClearPenyetor) btnClearPenyetor.classList.add('is-hidden');
        hideValidationNotice();
        openPenyetorDropdown(true);
        if (inputPenyetor) inputPenyetor.focus();
    }

    function setActivePenyetorSuggestion(index) {
        if (!penyetorSuggestionsList) return;
        const buttons = penyetorSuggestionsList.querySelectorAll('.autocomplete-item');
        let activeId = '';
        buttons.forEach(function (btn, idx) {
            const isActive = idx === index;
            btn.classList.toggle('active', isActive);
            btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
            if (isActive) {
                activeId = btn.id || '';
                btn.scrollIntoView({ block: 'nearest' });
            }
        });
        activePenyetorSuggestionIndex = index;
        if (inputPenyetor) {
            if (activeId) {
                inputPenyetor.setAttribute('aria-activedescendant', activeId);
            } else {
                inputPenyetor.removeAttribute('aria-activedescendant');
            }
        }
    }

    function applyPenyetorOption(option) {
        if (!option) return;
        if (option.type === 'KARYAWAN') {
            selectKaryawanItem(option.data);
        } else if (option.type === 'CUSTOMER') {
            selectCustomerItem(option.data);
        } else {
            markPenyetorManual(option.data, true);
        }
    }

    function renderPenyetorSuggestions(query) {
        if (!penyetorSuggestionsList) return;
        penyetorSuggestionsList.innerHTML = '';
        activePenyetorSuggestionIndex = -1;
        filteredPenyetorOptions = [];
        if (inputPenyetor) {
            inputPenyetor.removeAttribute('aria-activedescendant');
        }

        const rawQuery = (query || '').trim();
        const cleanQuery = rawQuery.toLowerCase();
        const groupLimit = cleanQuery === '' ? 12 : 20;

        const allMatchedKaryawan = cleanQuery === ''
            ? karyawanList
            : karyawanList.filter(function (k) {
                const nama = (k.karyawan_nm || '').toLowerCase();
                const dept = (k.departemen_cd || '').toLowerCase();
                const jab = (k.jabatan_nm || '').toLowerCase();
                return nama.includes(cleanQuery) || dept.includes(cleanQuery) || jab.includes(cleanQuery);
            });

        const allMatchedCustomer = cleanQuery === ''
            ? customerList
            : customerList.filter(function (c) {
                const nama = (c.customer_nm || '').toLowerCase();
                const kode = (c.customer_cd || '').toLowerCase();
                const klas = (c.klasifikasi || '').toLowerCase();
                return nama.includes(cleanQuery) || kode.includes(cleanQuery) || klas.includes(cleanQuery);
            });

        const matchedKaryawan = allMatchedKaryawan.slice(0, groupLimit);
        const matchedCustomer = allMatchedCustomer.slice(0, groupLimit);

        const currentKaryawanId = hiddenKaryawanId ? hiddenKaryawanId.value.trim() : '';
        const currentCustomerId = hiddenCustomerId ? hiddenCustomerId.value.trim() : '';

        if (matchedKaryawan.length > 0) {
            const header = document.createElement('div');
            header.className = 'autocomplete-group-header';
            header.setAttribute('role', 'presentation');
            header.innerHTML = `<span>Karyawan</span><span class="autocomplete-group-count">${allMatchedKaryawan.length}</span>`;
            penyetorSuggestionsList.appendChild(header);

            matchedKaryawan.forEach(function (k) {
                const optionIdx = filteredPenyetorOptions.length;
                filteredPenyetorOptions.push({ type: 'KARYAWAN', data: k });

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.id = `penyetor_option_${optionIdx}`;
                btn.className = 'autocomplete-item autocomplete-item-penyetor';
                btn.setAttribute('role', 'option');

                const isCurrent = currentKaryawanId !== '' && String(k.karyawan_id) === currentKaryawanId;
                if (isCurrent) {
                    btn.classList.add('active');
                    btn.setAttribute('aria-selected', 'true');
                    activePenyetorSuggestionIndex = optionIdx;
                    if (inputPenyetor) inputPenyetor.setAttribute('aria-activedescendant', btn.id);
                } else {
                    btn.setAttribute('aria-selected', 'false');
                }

                const initials = buildInitials(k.karyawan_nm, 'K');
                const dept = (k.departemen_cd || '').trim();
                const jabatan = (k.jabatan_nm || '').trim();
                const pillLabel = dept || jabatan || 'Karyawan';
                const subLabel = (dept && jabatan && dept.toLowerCase() !== jabatan.toLowerCase()) ? jabatan : '';

                btn.innerHTML = `
                    <div class="emp-info-wrap">
                        <div class="kat-avatar-initial" aria-hidden="true">${escapeHtml(initials)}</div>
                        <div class="kat-item-text">
                            <span class="emp-name-text" title="${escapeHtml(k.karyawan_nm)}">${escapeHtml(k.karyawan_nm)}</span>
                            ${subLabel ? `<span class="kat-item-desc">${escapeHtml(subLabel)}</span>` : ''}
                        </div>
                    </div>
                    <span class="emp-dept-pill" title="${escapeHtml(pillLabel)}">${escapeHtml(pillLabel)}</span>
                `;

                btn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    selectKaryawanItem(k);
                });

                penyetorSuggestionsList.appendChild(btn);
            });
        }

        if (matchedCustomer.length > 0) {
            const header = document.createElement('div');
            header.className = 'autocomplete-group-header';
            header.setAttribute('role', 'presentation');
            header.innerHTML = `<span>Customer</span><span class="autocomplete-group-count">${allMatchedCustomer.length}</span>`;
            penyetorSuggestionsList.appendChild(header);

            matchedCustomer.forEach(function (c) {
                const optionIdx = filteredPenyetorOptions.length;
                filteredPenyetorOptions.push({ type: 'CUSTOMER', data: c });

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.id = `penyetor_option_${optionIdx}`;
                btn.className = 'autocomplete-item autocomplete-item-penyetor';
                btn.setAttribute('role', 'option');

                const isCurrent = currentCustomerId !== '' && String(c.customer_id) === currentCustomerId;
                if (isCurrent) {
                    btn.classList.add('active');
                    btn.setAttribute('aria-selected', 'true');
                    activePenyetorSuggestionIndex = optionIdx;
                    if (inputPenyetor) inputPenyetor.setAttribute('aria-activedescendant', btn.id);
                } else {
                    btn.setAttribute('aria-selected', 'false');
                }

                const initials = buildInitials(c.customer_nm, 'C');
                const kode = (c.customer_cd || '').trim();
                const klasifikasi = (c.klasifikasi || '').trim();
                const pillLabel = klasifikasi || kode || 'Customer';
                const subLabel = kode && pillLabel !== kode ? kode : '';

                btn.innerHTML = `
                    <div class="emp-info-wrap">
                        <div class="kat-avatar-initial penyetor-avatar-customer" aria-hidden="true">${escapeHtml(initials)}</div>
                        <div class="kat-item-text">
                            <span class="emp-name-text" title="${escapeHtml(c.customer_nm)}">${escapeHtml(c.customer_nm)}</span>
                            ${subLabel ? `<span class="kat-item-desc">${escapeHtml(subLabel)}</span>` : ''}
                        </div>
                    </div>
                    <span class="emp-dept-pill" title="${escapeHtml(pillLabel)}">${escapeHtml(pillLabel)}</span>
                `;

                btn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    selectCustomerItem(c);
                });

                penyetorSuggestionsList.appendChild(btn);
            });
        }

        if (rawQuery.length > 0) {
            const optionIdx = filteredPenyetorOptions.length;
            filteredPenyetorOptions.push({ type: 'MANUAL', data: rawQuery });

            const manualBtn = document.createElement('button');
            manualBtn.type = 'button';
            manualBtn.id = `penyetor_option_${optionIdx}`;
            manualBtn.className = 'autocomplete-item autocomplete-item-penyetor autocomplete-item-manual';
            manualBtn.setAttribute('role', 'option');
            manualBtn.setAttribute('aria-selected', 'false');

            manualBtn.innerHTML = `
                <div class="emp-info-wrap">
                    <div class="kat-avatar-initial penyetor-avatar-manual" aria-hidden="true">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </div>
                    <div class="kat-item-text">
                        <span class="emp-name-text">Gunakan nama manual: "${escapeHtml(rawQuery)}"</span>
                        <span class="kat-item-desc">Pihak luar / owner (tidak tertaut master)</span>
                    </div>
                </div>
                <span class="emp-dept-pill">Manual</span>
            `;

            manualBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                markPenyetorManual(rawQuery, true);
            });

            penyetorSuggestionsList.appendChild(manualBtn);
        } else if (matchedKaryawan.length === 0 && matchedCustomer.length === 0) {
            penyetorSuggestionsList.innerHTML = '<div class="autocomplete-empty-hint">Belum ada data master karyawan atau customer. Ketik nama penyetor secara manual.</div>';
        }
    }

    function shouldShowAllPenyetor() {
        if (!inputPenyetor) return true;
        const val = inputPenyetor.value;
        const matchedKaryawan = findKaryawanById(hiddenKaryawanId ? hiddenKaryawanId.value : '');
        if (matchedKaryawan && (matchedKaryawan.karyawan_nm || '') === val) {
            return true;
        }
        const matchedCustomer = findCustomerById(hiddenCustomerId ? hiddenCustomerId.value : '');
        if (matchedCustomer && (matchedCustomer.customer_nm || '') === val) {
            return true;
        }
        return false;
    }

    function openPenyetorDropdown(showAll) {
        if (!penyetorDropdown || !inputPenyetor || inputPenyetor.disabled) return;
        closeKategoriDropdown();
        closeCoaDropdown();
        const query = showAll ? '' : inputPenyetor.value;
        renderPenyetorSuggestions(query);
        penyetorDropdown.classList.remove('is-hidden');
        inputPenyetor.setAttribute('aria-expanded', 'true');
        if (activePenyetorSuggestionIndex >= 0 && penyetorSuggestionsList) {
            const activeBtn = penyetorSuggestionsList.querySelector('.autocomplete-item.active');
            if (activeBtn) {
                const targetTop = activeBtn.offsetTop - (penyetorDropdown.clientHeight / 2) + (activeBtn.clientHeight / 2);
                penyetorDropdown.scrollTop = Math.max(0, targetTop);
            }
        }
    }

    function closePenyetorDropdown() {
        if (!penyetorDropdown) return;
        penyetorDropdown.classList.add('is-hidden');
        if (inputPenyetor) {
            inputPenyetor.setAttribute('aria-expanded', 'false');
            inputPenyetor.removeAttribute('aria-activedescendant');
        }
    }

    function hydrateInitialPenyetorState() {
        if (!inputPenyetor) return;
        const initKaryawanId = hiddenKaryawanId ? hiddenKaryawanId.value.trim() : '';
        const initCustomerId = hiddenCustomerId ? hiddenCustomerId.value.trim() : '';
        const initText = inputPenyetor.value.trim();

        if (initKaryawanId !== '') {
            const matchedKaryawan = findKaryawanById(initKaryawanId);
            if (matchedKaryawan && (initText === '' || initText === (matchedKaryawan.karyawan_nm || '').trim())) {
                if (hiddenCustomerId) hiddenCustomerId.value = '';
                if (initText === '') inputPenyetor.value = matchedKaryawan.karyawan_nm || '';
                setPenyetorBadge('KARYAWAN');
                if (btnClearPenyetor) btnClearPenyetor.classList.remove('is-hidden');
                return;
            }
        }

        if (initCustomerId !== '') {
            const matchedCustomer = findCustomerById(initCustomerId);
            if (matchedCustomer && (initText === '' || initText === (matchedCustomer.customer_nm || '').trim())) {
                if (hiddenKaryawanId) hiddenKaryawanId.value = '';
                if (initText === '') inputPenyetor.value = matchedCustomer.customer_nm || '';
                setPenyetorBadge('CUSTOMER');
                if (btnClearPenyetor) btnClearPenyetor.classList.remove('is-hidden');
                return;
            }
        }

        markPenyetorManual(initText, false);
    }

    if (inputPenyetor) {
        inputPenyetor.addEventListener('focus', function () {
            openPenyetorDropdown(shouldShowAllPenyetor());
        });

        inputPenyetor.addEventListener('click', function () {
            if (penyetorDropdown && penyetorDropdown.classList.contains('is-hidden')) {
                openPenyetorDropdown(shouldShowAllPenyetor());
            }
        });

        inputPenyetor.addEventListener('input', function () {
            const val = this.value;
            closeKategoriDropdown();
            closeCoaDropdown();

            const currentKaryawanId = hiddenKaryawanId ? hiddenKaryawanId.value.trim() : '';
            const currentCustomerId = hiddenCustomerId ? hiddenCustomerId.value.trim() : '';
            if (currentKaryawanId !== '') {
                const match = findKaryawanById(currentKaryawanId);
                if (!match || (match.karyawan_nm || '') !== val) {
                    markPenyetorManual(val, false);
                }
            } else if (currentCustomerId !== '') {
                const match = findCustomerById(currentCustomerId);
                if (!match || (match.customer_nm || '') !== val) {
                    markPenyetorManual(val, false);
                }
            } else {
                markPenyetorManual(val, false);
            }

            renderPenyetorSuggestions(val);
            if (penyetorDropdown) {
                penyetorDropdown.classList.remove('is-hidden');
                inputPenyetor.setAttribute('aria-expanded', 'true');
            }
        });

        inputPenyetor.addEventListener('keydown', function (e) {
            const isOpen = penyetorDropdown && !penyetorDropdown.classList.contains('is-hidden');

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (!isOpen) {
                    openPenyetorDropdown(shouldShowAllPenyetor());
                }
                if (filteredPenyetorOptions.length > 0) {
                    const nextIdx = (activePenyetorSuggestionIndex + 1) % filteredPenyetorOptions.length;
                    setActivePenyetorSuggestion(nextIdx);
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (!isOpen) {
                    openPenyetorDropdown(shouldShowAllPenyetor());
                }
                if (filteredPenyetorOptions.length > 0) {
                    const prevIdx = activePenyetorSuggestionIndex <= 0
                        ? filteredPenyetorOptions.length - 1
                        : activePenyetorSuggestionIndex - 1;
                    setActivePenyetorSuggestion(prevIdx);
                }
            } else if (e.key === 'Enter' && isOpen) {
                e.preventDefault();
                if (activePenyetorSuggestionIndex >= 0 && filteredPenyetorOptions[activePenyetorSuggestionIndex]) {
                    applyPenyetorOption(filteredPenyetorOptions[activePenyetorSuggestionIndex]);
                } else if (filteredPenyetorOptions.length === 1) {
                    applyPenyetorOption(filteredPenyetorOptions[0]);
                } else {
                    closePenyetorDropdown();
                }
            } else if (e.key === 'Escape' && isOpen) {
                e.preventDefault();
                closePenyetorDropdown();
            } else if (e.key === 'Tab' && isOpen) {
                closePenyetorDropdown();
            }
        });

        if (btnClearPenyetor) {
            btnClearPenyetor.addEventListener('click', function (e) {
                e.stopPropagation();
                clearPenyetorSelection();
            });
        }

        document.addEventListener('click', function (e) {
            if (smartPenyetorContainer && !smartPenyetorContainer.contains(e.target)) {
                closePenyetorDropdown();
            }
        });
    }

    // Adaptive workstation switching (Single Direct Entry vs Multi-Item)
    function onCategoryChanged(kategoriKode, kategoriNama) {
        const firstUraianInput = itemsContainer ? itemsContainer.querySelector('.item-uraian') : null;

        if (kategoriKode === 'SETORAN_MODAL') {
            if (inputPenyetor && !inputPenyetor.value) {
                inputPenyetor.value = 'Owner / Pemilik PT Mirasa';
                markPenyetorManual(inputPenyetor.value, false);
            }
            if (selectMetode) selectMetode.value = 'TRANSFER';
            if (singleDeskripsi) {
                singleDeskripsi.value = 'Injeksi modal kerja operasional pemilik';
                if (mode1DescInput) mode1DescInput.value = singleDeskripsi.value;
            }
            syncWorkstationMode(kategoriKode, true);
            if (singleNominal) singleNominal.focus();
        } else if (kategoriKode === 'PENDAPATAN_LAIN') {
            if (selectMetode) selectMetode.value = 'TRANSFER';
            if (
                singleDeskripsi
                && (
                    !singleDeskripsi.value
                    || singleDeskripsi.value === 'Injeksi modal kerja operasional pemilik'
                    || singleDeskripsi.value.startsWith('Penerimaan ')
                )
            ) {
                singleDeskripsi.value = 'Penerimaan bunga bank / pendapatan lain';
                if (mode1DescInput) mode1DescInput.value = singleDeskripsi.value;
            }
            syncWorkstationMode(kategoriKode, true);
            if (singleNominal) singleNominal.focus();
        } else if (kategoriKode === 'PENJUALAN_LIMBAH') {
            if (inputPenyetor && inputPenyetor.value === 'Owner / Pemilik PT Mirasa') {
                inputPenyetor.value = '';
                inputPenyetor.placeholder = 'Nama pengepul / pembeli limbah pabrik...';
                markPenyetorManual('', false);
            }
            if (
                firstUraianInput
                && (
                    !firstUraianInput.value
                    || firstUraianInput.value.includes('Injeksi modal')
                    || firstUraianInput.value.includes('bunga bank')
                )
            ) {
                firstUraianInput.value = 'Penjualan Minyak Jelantah / Limbah Pabrik';
            }
            syncWorkstationMode(kategoriKode, true);
        } else {
            if (
                singleDeskripsi
                && (
                    !singleDeskripsi.value
                    || singleDeskripsi.value === 'Injeksi modal kerja operasional pemilik'
                    || singleDeskripsi.value === 'Penerimaan bunga bank / pendapatan lain'
                    || singleDeskripsi.value.startsWith('Penerimaan ')
                )
            ) {
                singleDeskripsi.value = kategoriNama ? ('Penerimaan ' + kategoriNama) : 'Penerimaan kas masuk';
                if (mode1DescInput) mode1DescInput.value = singleDeskripsi.value;
            }
            syncWorkstationMode(kategoriKode, true);
            if (singleNominal) singleNominal.focus();
        }
    }

    function isSingleModeActive() {
        return Boolean(singlePanel && !singlePanel.classList.contains('is-hidden'));
    }

    function syncWorkstationMode(kategoriKode, shouldRecalc) {
        const isSingle = !MULTI_ITEM_CATEGORY_CODES.includes(kategoriKode);

        if (singlePanel) singlePanel.classList.toggle('is-hidden', !isSingle);
        if (multiPanel) multiPanel.classList.toggle('is-hidden', isSingle);
        if (mode1Fieldset) mode1Fieldset.disabled = !isSingle;
        if (mode2Fieldset) mode2Fieldset.disabled = isSingle;

        if (shouldRecalc !== false) {
            updateGrandTotal();
        }
    }

    // Single Direct Entry listeners
    if (singleNominal) {
        singleNominal.addEventListener('input', function () {
            formatNominalInput(this);
            const raw = parseNominal(this.value);
            if (mode1NominalInput) {
                mode1NominalInput.value = raw > 0 ? raw : '';
            }
            updateGrandTotal();
        });
    }

    if (singleDeskripsi) {
        singleDeskripsi.addEventListener('input', function () {
            if (mode1DescInput) {
                mode1DescInput.value = this.value;
            }
        });
    }

    // Multi-Item Workstation row management
    function getItemRows() {
        if (!itemsContainer) return [];
        return Array.from(itemsContainer.querySelectorAll('.bkm-item-card'));
    }

    function updateRowNumbers() {
        const rows = getItemRows();
        rows.forEach(function (row, idx) {
            const num = idx + 1;
            row.setAttribute('data-row-index', idx);

            const numCell = row.querySelector('.row-num-cell');
            if (numCell) numCell.textContent = num;

            const numWrap = row.querySelector('.bkm-item-num');
            if (numWrap) numWrap.setAttribute('title', `Baris ${num}`);

            const deleteBtn = row.querySelector('.btn-delete-row');
            if (deleteBtn) deleteBtn.setAttribute('aria-label', `Hapus baris ${num}`);

            const fieldMappings = [
                { selector: '.item-uraian', idPrefix: 'item_uraian_', nameKey: 'deskripsi' },
                { selector: '.item-qty', idPrefix: 'item_qty_', nameKey: 'qty' },
                { selector: '.item-satuan', idPrefix: 'item_satuan_', nameKey: 'satuan' },
                { selector: '.item-harga', idPrefix: 'item_harga_', nameKey: 'harga_satuan' },
                { selector: '.item-nominal', idPrefix: 'item_nominal_', nameKey: 'subtotal' }
            ];

            fieldMappings.forEach(function (mapping) {
                const el = row.querySelector(mapping.selector);
                if (!el) return;
                const oldId = el.id;
                const newId = `${mapping.idPrefix}${idx}`;
                el.id = newId;
                el.setAttribute('name', `items[${idx}][${mapping.nameKey}]`);
                if (oldId) {
                    const lbl = row.querySelector(`label[for="${oldId}"]`);
                    if (lbl) lbl.setAttribute('for', newId);
                }
            });
        });
    }

    function attachRowListeners(row) {
        const qty = row.querySelector('.item-qty');
        const harga = row.querySelector('.item-harga');
        const nominal = row.querySelector('.item-nominal');
        const btnRemove = row.querySelector('.btn-delete-row');
        const btnToggleQty = row.querySelector('.btn-toggle-qty');
        const expandablePanel = row.querySelector('.bkm-item-expandable-panel');
        const toggleIcon = row.querySelector('.toggle-icon');
        const toggleText = row.querySelector('.toggle-text');

        if (btnToggleQty && expandablePanel) {
            btnToggleQty.addEventListener('click', function () {
                const isHidden = expandablePanel.classList.contains('is-hidden');
                expandablePanel.classList.toggle('is-hidden', !isHidden);
                btnToggleQty.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
                if (toggleIcon) toggleIcon.classList.toggle('is-rotated', isHidden);
                if (toggleText) {
                    toggleText.textContent = isHidden
                        ? 'Sembunyikan Rincian Timbangan'
                        : '+ Rincian Timbangan (Kg x Harga)';
                }
                if (isHidden && qty) qty.focus();
            });
        }

        function recalcFromQtyHarga() {
            const qtyVal = parseFloat(qty ? qty.value : 0) || 0;
            const hargaVal = parseFloat(harga ? harga.value : 0) || 0;
            if (qtyVal > 0 && hargaVal > 0 && nominal) {
                nominal.value = Math.round(qtyVal * hargaVal).toLocaleString('id-ID');
                updateGrandTotal();
            }
        }

        if (qty) qty.addEventListener('input', recalcFromQtyHarga);
        if (harga) harga.addEventListener('input', recalcFromQtyHarga);

        if (nominal) {
            nominal.addEventListener('input', function () {
                formatNominalInput(this);
                updateGrandTotal();
            });

            nominal.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && !e.ctrlKey && !e.metaKey) {
                    e.preventDefault();
                    const allRows = getItemRows();
                    if (row === allRows[allRows.length - 1] && parseNominal(nominal.value) > 0) {
                        addItemRow('', 'kg', true);
                    }
                }
            });
        }

        if (btnRemove) {
            btnRemove.addEventListener('click', function () {
                const totalRows = getItemRows().length;
                if (totalRows <= 1) {
                    showRowNotice('Minimal harus ada 1 baris rincian penerimaan kas.');
                    return;
                }
                row.remove();
                updateRowNumbers();
                updateGrandTotal();
            });
        }
    }

    function addItemRow(initialUraian, initialSatuan, focusNominal) {
        if (!itemsContainer) return null;
        const rows = getItemRows();
        const idx = rows.length;
        const num = idx + 1;
        const uraianVal = initialUraian || '';
        const satuanVal = initialSatuan || 'kg';

        const card = document.createElement('div');
        card.className = 'bkm-item-card';
        card.setAttribute('data-row-index', idx);
        card.innerHTML = `
            <div class="bkm-item-main-row">
                <div class="bkm-item-num" title="Baris ${num}">
                    <span class="row-num-cell">${num}</span>
                </div>

                <div class="bkm-item-col-uraian">
                    <label class="bkm-mobile-label" for="item_uraian_${idx}">
                        Uraian / Keterangan Penerimaan <span class="req-star">*</span>
                    </label>
                    <input type="text"
                           id="item_uraian_${idx}"
                           name="items[${idx}][deskripsi]"
                           class="form-control-item item-uraian"
                           value="${escapeHtml(uraianVal)}"
                           placeholder="Ketik keterangan barang (contoh: Minyak Jelantah, Kulit Singkong, Remah Keripik)..."
                           required
                           autocomplete="off">

                    <div class="bkm-item-sub-actions">
                        <button type="button" class="btn-toggle-qty" aria-expanded="false">
                            <svg class="toggle-icon" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                            </svg>
                            <span class="toggle-text">+ Rincian Timbangan (Kg x Harga)</span>
                        </button>
                    </div>

                    <div class="bkm-item-expandable-panel is-hidden">
                        <div class="bkm-details-grid">
                            <div class="detail-field">
                                <label class="detail-label" for="item_qty_${idx}">Qty / Jumlah</label>
                                <input type="number"
                                       step="any"
                                       min="0.01"
                                       id="item_qty_${idx}"
                                       name="items[${idx}][qty]"
                                       class="form-control-detail item-qty"
                                       value="1"
                                       placeholder="1">
                            </div>
                            <div class="detail-field">
                                <label class="detail-label" for="item_satuan_${idx}">Satuan</label>
                                <input type="text"
                                       id="item_satuan_${idx}"
                                       name="items[${idx}][satuan]"
                                       class="form-control-detail item-satuan"
                                       value="${escapeHtml(satuanVal)}"
                                       placeholder="kg / kaleng">
                            </div>
                            <div class="detail-field">
                                <label class="detail-label" for="item_harga_${idx}">Harga Satuan (Rp)</label>
                                <div class="detail-input-prefix">
                                    <span class="prefix-text" aria-hidden="true">Rp</span>
                                    <input type="number"
                                           step="any"
                                           min="0"
                                           id="item_harga_${idx}"
                                           name="items[${idx}][harga_satuan]"
                                           class="form-control-detail item-harga with-prefix"
                                           placeholder="0">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bkm-item-col-nominal">
                    <label class="bkm-mobile-label" for="item_nominal_${idx}">
                        Nominal Masuk (Rp) <span class="req-star">*</span>
                    </label>
                    <div class="bkm-nominal-input-wrap">
                        <span class="nominal-prefix" aria-hidden="true">Rp</span>
                        <input type="text"
                               id="item_nominal_${idx}"
                               name="items[${idx}][subtotal]"
                               class="form-control-nominal item-nominal"
                               placeholder="0"
                               inputmode="numeric"
                               required
                               autocomplete="off">
                    </div>
                </div>

                <div class="bkm-item-col-action">
                    <button type="button"
                            class="btn-delete-row"
                            title="Hapus baris penerimaan"
                            aria-label="Hapus baris ${num}">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </button>
                </div>
            </div>
        `;

        itemsContainer.appendChild(card);
        attachRowListeners(card);
        updateRowNumbers();
        updateGrandTotal();

        const targetFocus = focusNominal
            ? card.querySelector('.item-nominal')
            : card.querySelector('.item-uraian');
        if (targetFocus) targetFocus.focus();

        return card;
    }

    function applyItemPreset(nama, satuan) {
        if (!itemsContainer) return;
        const rows = getItemRows();
        let targetCard = null;

        for (let i = 0; i < rows.length; i++) {
            const uraianInput = rows[i].querySelector('.item-uraian');
            if (uraianInput && uraianInput.value.trim() === '') {
                targetCard = rows[i];
                break;
            }
        }

        if (!targetCard && rows.length === 1) {
            const firstNominal = rows[0].querySelector('.item-nominal');
            if (firstNominal && parseNominal(firstNominal.value) === 0) {
                targetCard = rows[0];
            }
        }

        if (targetCard) {
            const uraianInput = targetCard.querySelector('.item-uraian');
            const satuanInput = targetCard.querySelector('.item-satuan');
            const nominalInput = targetCard.querySelector('.item-nominal');
            if (uraianInput) uraianInput.value = nama;
            if (satuanInput) satuanInput.value = satuan || 'kg';
            if (nominalInput) nominalInput.focus();
        } else {
            addItemRow(nama, satuan || 'kg', true);
        }
    }

    if (btnAddRow) {
        btnAddRow.addEventListener('click', function () {
            addItemRow('', 'kg', false);
        });
    }

    if (btnAddRowLarge) {
        btnAddRowLarge.addEventListener('click', function () {
            addItemRow('', 'kg', false);
        });
    }

    presetButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const presetName = this.getAttribute('data-preset-name') || '';
            const presetUnit = this.getAttribute('data-preset-unit') || 'kg';
            if (presetName) {
                applyItemPreset(presetName, presetUnit);
            }
        });
    });

    getItemRows().forEach(attachRowListeners);
    updateRowNumbers();

    // Grand total & terbilang calculation
    function recalcAllNominals() {
        if (singleNominal && singleNominal.value) {
            const raw = parseNominal(singleNominal.value);
            singleNominal.value = raw > 0 ? raw.toLocaleString('id-ID') : '';
        }
        document.querySelectorAll('#focusItemsList .item-nominal').forEach(function (input) {
            if (input.value) {
                const raw = parseNominal(input.value);
                input.value = raw > 0 ? raw.toLocaleString('id-ID') : '';
            }
        });
    }

    function updateGrandTotal() {
        let grandTotal = 0;

        if (isSingleModeActive()) {
            grandTotal = parseNominal(singleNominal ? singleNominal.value : 0);
        } else {
            document.querySelectorAll('#focusItemsList .item-nominal').forEach(function (input) {
                const val = parseNominal(input.value);
                if (val > 0) grandTotal += val;
            });
        }

        currentGrandTotal = grandTotal;

        if (dockTotalAmount) {
            dockTotalAmount.textContent = 'Rp ' + Math.round(grandTotal).toLocaleString('id-ID');
        }

        if (dockTerbilang) {
            dockTerbilang.textContent = grandTotal > 0
                ? `# ${terbilangClient(grandTotal)} Rupiah #`
                : '# Nol Rupiah #';
        }

        updateDockSaldoPreview();
    }

    function terbilangClient(nilai) {
        nilai = Math.floor(Math.abs(nilai));
        const huruf = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];

        if (nilai < 12) {
            return huruf[nilai];
        }
        if (nilai < 20) {
            return `${terbilangClient(nilai - 10)} Belas`.trim();
        }
        if (nilai < 100) {
            return `${terbilangClient(Math.floor(nilai / 10))} Puluh ${terbilangClient(nilai % 10)}`.trim();
        }
        if (nilai < 200) {
            return `Seratus ${terbilangClient(nilai - 100)}`.trim();
        }
        if (nilai < 1000) {
            return `${terbilangClient(Math.floor(nilai / 100))} Ratus ${terbilangClient(nilai % 100)}`.trim();
        }
        if (nilai < 2000) {
            return `Seribu ${terbilangClient(nilai - 1000)}`.trim();
        }
        if (nilai < 1000000) {
            return `${terbilangClient(Math.floor(nilai / 1000))} Ribu ${terbilangClient(nilai % 1000)}`.trim();
        }
        if (nilai < 1000000000) {
            return `${terbilangClient(Math.floor(nilai / 1000000))} Juta ${terbilangClient(nilai % 1000000)}`.trim();
        }
        if (nilai < 1000000000000) {
            return `${terbilangClient(Math.floor(nilai / 1000000000))} Miliar ${terbilangClient(nilai % 1000000000)}`.trim();
        }
        return `${terbilangClient(Math.floor(nilai / 1000000000000))} Triliun ${terbilangClient(nilai % 1000000000000)}`.trim();
    }

    // Form validation & submission (PO Pembelian style, no native alert/confirm)
    function formatRupiah(amount) {
        return 'Rp ' + Math.round(amount || 0).toLocaleString('id-ID');
    }

    function formatTanggalIndo(dateStr) {
        if (!dateStr) return '-';
        const months = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        const parts = String(dateStr).split('-');
        if (parts.length === 3) {
            const year = parts[0];
            const monthIdx = parseInt(parts[1], 10) - 1;
            const day = parseInt(parts[2], 10);
            return `${day} ${months[monthIdx] || ''} ${year}`.trim();
        }
        return dateStr;
    }

    function getBkmFieldErrorAnchor(element) {
        if (!element) return null;
        const iconWrap = element.closest('.input-with-icon');
        if (iconWrap) return iconWrap;
        const singleWrap = element.closest('.bkm-single-amount-wrap');
        if (singleWrap) return singleWrap;
        const nominalWrap = element.closest('.bkm-nominal-input-wrap');
        if (nominalWrap) return nominalWrap;
        return element;
    }

    function clearBkmFieldError(element) {
        if (!element) return;
        element.classList.remove('bkm-input-error');
        const anchor = getBkmFieldErrorAnchor(element);
        if (anchor && anchor.nextElementSibling && anchor.nextElementSibling.classList.contains('bkm-field-error-msg')) {
            anchor.nextElementSibling.remove();
        }
    }

    function applyBkmFieldError(element, message, attachClearListeners) {
        if (!element) return;
        element.classList.add('bkm-input-error');

        const anchor = getBkmFieldErrorAnchor(element);
        if (anchor) {
            let msgEl = anchor.nextElementSibling;
            if (!msgEl || !msgEl.classList.contains('bkm-field-error-msg')) {
                msgEl = document.createElement('div');
                msgEl.className = 'bkm-field-error-msg';
                anchor.insertAdjacentElement('afterend', msgEl);
            }
            msgEl.textContent = message;
        }

        if (attachClearListeners !== false) {
            const clearHandler = function () {
                clearBkmFieldError(element);
                element.removeEventListener('input', clearHandler);
                element.removeEventListener('change', clearHandler);
                element.removeEventListener('click', clearHandler);
            };
            element.addEventListener('input', clearHandler);
            element.addEventListener('change', clearHandler);
            element.addEventListener('click', clearHandler);
        }
    }

    function clearAllBkmValidationErrors() {
        hideValidationNotice();
        document.querySelectorAll('.bkm-input-error').forEach(function (el) {
            el.classList.remove('bkm-input-error');
        });
        document.querySelectorAll('.bkm-field-error-msg').forEach(function (el) {
            el.remove();
        });
    }

    function showBkmValidationToast(errors) {
        if (typeof window.showErpToast === 'function') {
            window.showErpToast({
                type: 'error',
                title: 'Terdapat ' + errors.length + ' data yang belum lengkap:',
                items: errors,
                duration: 7000
            });
            return;
        }
        showValidationNotice(
            errors[0] || 'Mohon periksa kembali data yang wajib diisi.',
            { scrollIntoView: false }
        );
    }

    function findKasBankById(id) {
        if (!id) return null;
        return kasBanksList.find(function (kb) {
            return String(kb.kas_bank_id) === String(id);
        }) || null;
    }

    function resolveKasBankCoaInfo(kasBankObj) {
        if (kasBankObj && (kasBankObj.coa_kode || kasBankObj.coa_nama)) {
            return {
                kode_akun: kasBankObj.coa_kode || '-',
                nama_akun: kasBankObj.coa_nama || kasBankObj.nama_akun || '-'
            };
        }
        if (defaultKasCoa) {
            return {
                kode_akun: defaultKasCoa.kode_akun || '-',
                nama_akun: defaultKasCoa.nama_akun || '-'
            };
        }
        return { kode_akun: '-', nama_akun: 'Kas / Bank' };
    }

    function resolveCoaLawanObj(selectedKat) {
        const selectedCoa = findCoaById(hiddenCoaId ? hiddenCoaId.value : '');
        if (selectedCoa) return selectedCoa;
        if (selectedKat && hasValidCoaDefault(selectedKat)) {
            return selectedKat.coa_default;
        }
        return defaultKreditCoa || null;
    }

    function renderBkmTemplate(template, vars) {
        let result = String(template || '{uraian}');
        const replacements = {
            '{uraian}': (vars.uraian || '').trim(),
            '{kategori}': (vars.kategori || '').trim(),
            '{penyetor}': (vars.penyetor || '').trim(),
            '{no_bkm}': (vars.no_bkm || '').trim(),
            '{kas_bank}': (vars.kas_bank || '').trim()
        };
        Object.keys(replacements).forEach(function (token) {
            result = result.split(token).join(replacements[token]);
        });
        result = result.trim();
        if (!result) {
            result = replacements['{uraian}'] || ('BKM ' + replacements['{no_bkm}']);
        }
        if (result.length > 255) {
            result = result.slice(0, 252).trimEnd() + '...';
        }
        return result;
    }

    function collectBkmUraianUtama() {
        if (isSingleModeActive()) {
            return (singleDeskripsi ? singleDeskripsi.value : '').trim() || 'Penerimaan Kas/Bank';
        }
        const seen = {};
        const list = [];
        getItemRows().forEach(function (row) {
            const uraianEl = row.querySelector('.item-uraian');
            const val = (uraianEl ? uraianEl.value : '').trim();
            if (val && !seen[val]) {
                seen[val] = true;
                list.push(val);
            }
        });
        return list.length > 0 ? list.join(', ') : 'Penerimaan Kas/Bank';
    }

    function validateBkmForm() {
        clearAllBkmValidationErrors();

        const errors = [];
        let firstErrorElement = null;

        function markError(element, message) {
            if (!element) {
                errors.push(message);
                return;
            }
            applyBkmFieldError(element, message, true);
            errors.push(message);
            if (!firstErrorElement) {
                firstErrorElement = element;
            }
        }

        // 1. Rekening Kas / Bank Tujuan
        if (selectKasBank && !selectKasBank.value) {
            markError(selectKasBank, 'Rekening Kas / Bank Tujuan wajib dipilih.');
        }

        // 2. Kategori Penerimaan
        let selectedKat = findKategoriById(hiddenKategoriId ? hiddenKategoriId.value : '');
        if (!selectedKat && inputKategori && inputKategori.value.trim() !== '') {
            selectedKat = findKategoriByText(inputKategori.value);
            if (selectedKat) {
                selectKategoriItem(selectedKat, false);
            }
        }
        if (!selectedKat) {
            markError(inputKategori, 'Kategori Penerimaan wajib dipilih dari daftar.');
        }

        // 3. Akun COA Lawan
        if (inputCoa && inputCoa.value.trim() !== '' && (!hiddenCoaId || !hiddenCoaId.value)) {
            const matchedCoa = findCoaByText(inputCoa.value);
            if (matchedCoa) {
                selectCoaItem(matchedCoa);
            } else {
                markError(inputCoa, 'Akun COA Lawan tidak valid. Pilih dari daftar atau reset.');
            }
        } else {
            const resolvedCoaLawan = resolveCoaLawanObj(selectedKat);
            if (!resolvedCoaLawan) {
                markError(inputCoa, 'Akun COA Lawan wajib terisi.');
            }
        }

        // 4. Penyetor
        if (!inputPenyetor || inputPenyetor.value.trim() === '') {
            markError(inputPenyetor, 'Diterima Dari / Penyetor wajib diisi.');
        } else {
            const trimmedPenyetor = inputPenyetor.value.trim();
            const currentKaryawanId = hiddenKaryawanId ? hiddenKaryawanId.value.trim() : '';

            if (currentKaryawanId !== '') {
                const matchedKaryawan = findKaryawanById(currentKaryawanId);
                if (!matchedKaryawan || (matchedKaryawan.karyawan_nm || '').trim() !== trimmedPenyetor) {
                    if (hiddenKaryawanId) hiddenKaryawanId.value = '';
                } else if (hiddenCustomerId) {
                    hiddenCustomerId.value = '';
                }
            }

            const currentCustomerId = hiddenCustomerId ? hiddenCustomerId.value.trim() : '';
            if (currentCustomerId !== '') {
                const matchedCustomer = findCustomerById(currentCustomerId);
                if (!matchedCustomer || (matchedCustomer.customer_nm || '').trim() !== trimmedPenyetor) {
                    if (hiddenCustomerId) hiddenCustomerId.value = '';
                } else if (hiddenKaryawanId) {
                    hiddenKaryawanId.value = '';
                }
            }
        }

        // 5. Tanggal Terima
        if (!inputTglTerima || !inputTglTerima.value) {
            markError(inputTglTerima, 'Tanggal Terima wajib diisi.');
        }

        // 6. Nominal & Uraian
        if (isSingleModeActive()) {
            const rawNominal = parseNominal(singleNominal ? singleNominal.value : 0);
            const descVal = (singleDeskripsi ? singleDeskripsi.value : '').trim();

            if (rawNominal <= 0) {
                markError(singleNominal, 'Nominal dana diterima harus lebih besar dari Rp 0.');
            }
            if (!descVal) {
                markError(singleDeskripsi, 'Keterangan / keperluan penerimaan wajib diisi.');
            }
        } else {
            const rows = getItemRows();
            if (rows.length === 0) {
                errors.push('Tambahkan minimal 1 baris rincian penerimaan dengan nominal lebih besar dari Rp 0.');
            } else {
                rows.forEach(function (row, idx) {
                    const rowNum = idx + 1;
                    const uraianEl = row.querySelector('.item-uraian');
                    const nominalEl = row.querySelector('.item-nominal');
                    const uraianVal = (uraianEl ? uraianEl.value : '').trim();
                    const nomVal = parseNominal(nominalEl ? nominalEl.value : 0);

                    if (!uraianVal) {
                        markError(uraianEl, `Baris #${rowNum}: Uraian / keterangan penerimaan wajib diisi.`);
                    }
                    if (nomVal <= 0) {
                        markError(nominalEl, `Baris #${rowNum}: Nominal penerimaan harus lebih besar dari Rp 0.`);
                    }
                });
            }
        }

        return {
            isValid: errors.length === 0,
            errors: errors,
            firstErrorElement: firstErrorElement,
            selectedKat: selectedKat
        };
    }

    function openConfirmJurnalModal(selectedKat) {
        if (!modalConfirmJurnal) return;

        const kasBankId = selectKasBank ? selectKasBank.value : '';
        const kasBankObj = findKasBankById(kasBankId);
        const kasBankLabel = kasBankObj
            ? `${kasBankObj.nama_akun} (${kasBankObj.tipe_akun})`
            : (selectKasBank && selectKasBank.selectedIndex >= 0
                ? selectKasBank.options[selectKasBank.selectedIndex].textContent.trim()
                : '-');

        const metodeText = selectMetode && selectMetode.selectedIndex >= 0
            ? selectMetode.options[selectMetode.selectedIndex].textContent.trim()
            : '-';

        const penyetorVal = inputPenyetor ? inputPenyetor.value.trim() : '-';
        const tglVal = inputTglTerima ? inputTglTerima.value : '';
        const katLabel = selectedKat
            ? (selectedKat.nama_kategori || selectedKat.kode_kategori || '-')
            : '-';

        let grandTotal = 0;
        if (isSingleModeActive()) {
            grandTotal = parseNominal(singleNominal ? singleNominal.value : 0);
        } else {
            getItemRows().forEach(function (row) {
                const nomEl = row.querySelector('.item-nominal');
                const val = parseNominal(nomEl ? nomEl.value : 0);
                if (val > 0) grandTotal += val;
            });
        }

        const noBkm = appConfig.suggestedBkmNo || '-';
        const uraianUtama = collectBkmUraianUtama();
        const keteranganJurnal = renderBkmTemplate(bkmTemplateKet, {
            uraian: uraianUtama,
            kategori: katLabel,
            penyetor: penyetorVal || 'Penyetor',
            no_bkm: noBkm,
            kas_bank: kasBankObj ? kasBankObj.nama_akun : kasBankLabel
        });

        const kasBankCoa = resolveKasBankCoaInfo(kasBankObj);
        const coaLawan = resolveCoaLawanObj(selectedKat) || { kode_akun: '-', nama_akun: '-' };
        const formattedTotal = formatRupiah(grandTotal);

        const elNo = document.getElementById('modalBkmNo');
        const elTgl = document.getElementById('modalBkmTanggal');
        const elMetode = document.getElementById('modalBkmMetode');
        const elKasBank = document.getElementById('modalBkmKasBank');
        const elPenyetor = document.getElementById('modalBkmPenyetor');
        const elKategori = document.getElementById('modalBkmKategori');
        const elTotalNom = document.getElementById('modalBkmTotalNominal');
        const elJurnalBody = document.getElementById('modalBkmJurnalBody');
        const elTotalDebet = document.getElementById('modalBkmTotalDebet');
        const elTotalKredit = document.getElementById('modalBkmTotalKredit');

        if (elNo) elNo.textContent = noBkm;
        if (elTgl) elTgl.textContent = formatTanggalIndo(tglVal);
        if (elMetode) elMetode.textContent = metodeText;
        if (elKasBank) elKasBank.textContent = kasBankLabel;
        if (elPenyetor) elPenyetor.textContent = penyetorVal || '-';
        if (elKategori) elKategori.textContent = katLabel;
        if (elTotalNom) elTotalNom.textContent = formattedTotal;

        if (elJurnalBody) {
            elJurnalBody.innerHTML = `
                <tr>
                    <td><span class="bkm-modal-pos-badge">DEBET</span></td>
                    <td class="bkm-modal-mono">${escapeHtml(kasBankCoa.kode_akun || '-')}</td>
                    <td>${escapeHtml(kasBankCoa.nama_akun || '-')}</td>
                    <td>${escapeHtml(keteranganJurnal)}</td>
                    <td class="text-right bkm-modal-mono">${escapeHtml(formattedTotal)}</td>
                    <td class="text-right bkm-modal-mono">-</td>
                </tr>
                <tr>
                    <td><span class="bkm-modal-pos-badge is-kredit">KREDIT</span></td>
                    <td class="bkm-modal-mono">${escapeHtml(coaLawan.kode_akun || '-')}</td>
                    <td>${escapeHtml(coaLawan.nama_akun || '-')}</td>
                    <td>${escapeHtml(keteranganJurnal)}</td>
                    <td class="text-right bkm-modal-mono">-</td>
                    <td class="text-right bkm-modal-mono">${escapeHtml(formattedTotal)}</td>
                </tr>
            `;
        }

        if (elTotalDebet) elTotalDebet.textContent = formattedTotal;
        if (elTotalKredit) elTotalKredit.textContent = formattedTotal;

        modalConfirmJurnal.classList.add('is-open');
        if (btnConfirmModalJurnal) {
            setTimeout(function () {
                btnConfirmModalJurnal.focus();
            }, 50);
        }
    }

    function closeConfirmJurnalModal() {
        if (!modalConfirmJurnal || isSubmitting) return;
        modalConfirmJurnal.classList.remove('is-open');
    }

    function setSubmitLoadingState() {
        isSubmitting = true;
        const spinnerSvg = `
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="bkm-spinner" aria-hidden="true">
                <circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle>
                <path d="M12 2a10 10 0 0 1 10 10" stroke-linecap="round"></path>
            </svg>
        `;
        if (btnSubmitBkm) {
            btnSubmitBkm.disabled = true;
            btnSubmitBkm.innerHTML = `${spinnerSvg}<span>Menyimpan BKM...</span>`;
        }
        if (btnCancelModalJurnal) {
            btnCancelModalJurnal.disabled = true;
        }
        if (btnConfirmModalJurnal) {
            btnConfirmModalJurnal.disabled = true;
            btnConfirmModalJurnal.innerHTML = `${spinnerSvg}<span>Menyimpan &amp; Menerbitkan Jurnal...</span>`;
        }
    }

    function handleSaveTrigger() {
        if (!form || isSubmitting) return;
        const validation = validateBkmForm();
        if (!validation.isValid) {
            showBkmValidationToast(validation.errors);
            if (validation.firstErrorElement) {
                validation.firstErrorElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                try { validation.firstErrorElement.focus(); } catch (err) {}
            }
            return;
        }

        openConfirmJurnalModal(validation.selectedKat);
    }

    function executeFinalSubmit() {
        if (!form || isSubmitting) return;

        if (actionInput) {
            actionInput.value = 'save_only';
        }

        if (isSingleModeActive()) {
            if (mode1Fieldset) mode1Fieldset.disabled = false;
            if (mode2Fieldset) mode2Fieldset.disabled = true;

            const rawNominal = parseNominal(singleNominal ? singleNominal.value : 0);
            const descVal = (singleDeskripsi ? singleDeskripsi.value : '').trim();

            if (mode1NominalInput) mode1NominalInput.value = rawNominal;
            if (mode1DescInput) mode1DescInput.value = descVal;
        } else {
            if (mode1Fieldset) mode1Fieldset.disabled = true;
            if (mode2Fieldset) mode2Fieldset.disabled = false;

            document.querySelectorAll('#focusItemsList .item-nominal').forEach(function (input) {
                input.value = parseNominal(input.value);
            });
        }

        if (typeof form.reportValidity === 'function' && !form.reportValidity()) {
            recalcAllNominals();
            return;
        }

        setSubmitLoadingState();
        if (window.__activeErpDraftManager && typeof window.__activeErpDraftManager.clearStorage === 'function') {
            window.__activeErpDraftManager.clearStorage();
        }
        form.submit();
    }

    if (btnSubmitBkm) {
        btnSubmitBkm.addEventListener('click', function (e) {
            e.preventDefault();
            handleSaveTrigger();
        });
    }

    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            handleSaveTrigger();
        });
    }

    if (btnCloseModalJurnal) {
        btnCloseModalJurnal.addEventListener('click', closeConfirmJurnalModal);
    }

    if (btnCancelModalJurnal) {
        btnCancelModalJurnal.addEventListener('click', closeConfirmJurnalModal);
    }

    if (btnConfirmModalJurnal) {
        btnConfirmModalJurnal.addEventListener('click', function () {
            executeFinalSubmit();
        });
    }

    if (modalConfirmJurnal) {
        modalConfirmJurnal.addEventListener('click', function (e) {
            if (e.target === modalConfirmJurnal) {
                closeConfirmJurnalModal();
            }
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modalConfirmJurnal && modalConfirmJurnal.classList.contains('is-open')) {
            closeConfirmJurnalModal();
        }
    });

    // Initial state hydration
    recalcAllNominals();
    hydrateInitialPenyetorState();
    const initialKat = findKategoriById(hiddenKategoriId ? hiddenKategoriId.value : '');
    if (initialKat) {
        setKategoriBadge(true);
        syncCoaStatusUi(initialKat);
        syncWorkstationMode(initialKat.kode_kategori || '', true);
    } else {
        setKategoriBadge(false);
        syncCoaStatusUi(null);
        updateGrandTotal();
    }

    // Auto-Draft Manager (localStorage)
    const btnBannerHapusDraf = document.getElementById('btnBannerHapusDrafBkm');
    const btnDismissDraftBanner = document.getElementById('btnDismissDraftBannerBkm');
    const draftBanner = document.getElementById('erpDraftRestoreBanner');
    const draftRestoreText = document.getElementById('bkmDraftRestoreText');
    const inputCatatan = document.getElementById('catatan');

    const initialFormDefaults = {
        kasBankId: selectKasBank ? selectKasBank.value : '',
        tglTerima: inputTglTerima ? inputTglTerima.value : '',
        metodeTerima: selectMetode ? selectMetode.value : 'CASH',
        kategoriId: hiddenKategoriId ? hiddenKategoriId.value : '',
        kategoriKode: hiddenKategoriKode ? hiddenKategoriKode.value : '',
        kategoriNama: inputKategori ? inputKategori.value : '',
        coaId: hiddenCoaId ? hiddenCoaId.value : '',
        coaNama: inputCoa ? inputCoa.value : '',
        singleDeskripsi: singleDeskripsi ? singleDeskripsi.value : ''
    };

    function updateBkmDraftBannerText(savedAt) {
        if (!draftRestoreText) return;
        let timeText = '';
        if (savedAt) {
            const d = new Date(savedAt);
            const hours = String(d.getHours()).padStart(2, '0');
            const mins = String(d.getMinutes()).padStart(2, '0');
            const diffMins = Math.max(1, Math.round((Date.now() - savedAt) / 60000));
            timeText = ` (tersimpan pukul ${hours}:${mins} WIB - sekitar ${diffMins} menit lalu)`;
        }
        draftRestoreText.textContent = `Draf formulir Kas Masuk dipulihkan otomatis${timeText}. Draf otomatis kedaluwarsa jika tidak ada aktivitas selama 2 jam.`;
    }

    function resetBkmFormToInitial() {
        if (selectKasBank) selectKasBank.value = initialFormDefaults.kasBankId;
        if (inputTglTerima) inputTglTerima.value = initialFormDefaults.tglTerima;
        if (selectMetode) selectMetode.value = initialFormDefaults.metodeTerima;

        if (hiddenKategoriId) hiddenKategoriId.value = initialFormDefaults.kategoriId;
        if (hiddenKategoriKode) hiddenKategoriKode.value = initialFormDefaults.kategoriKode;
        if (inputKategori) inputKategori.value = initialFormDefaults.kategoriNama;
        if (btnClearKategori) {
            btnClearKategori.classList.toggle('is-hidden', !(initialFormDefaults.kategoriNama || '').trim());
        }

        if (hiddenCoaId) hiddenCoaId.value = initialFormDefaults.coaId;
        if (inputCoa) inputCoa.value = initialFormDefaults.coaNama;
        if (btnClearCoa) {
            btnClearCoa.classList.toggle('is-hidden', !(initialFormDefaults.coaNama || '').trim());
        }

        if (inputPenyetor) inputPenyetor.value = '';
        if (hiddenKaryawanId) hiddenKaryawanId.value = '';
        if (hiddenCustomerId) hiddenCustomerId.value = '';
        hydrateInitialPenyetorState();

        if (singleNominal) singleNominal.value = '';
        if (singleDeskripsi) singleDeskripsi.value = initialFormDefaults.singleDeskripsi;
        if (mode1NominalInput) mode1NominalInput.value = '';
        if (mode1DescInput) mode1DescInput.value = initialFormDefaults.singleDeskripsi;

        if (itemsContainer) {
            const rows = getItemRows();
            rows.forEach(function (row, idx) {
                if (idx > 0) row.remove();
            });
            const firstRow = getItemRows()[0];
            if (firstRow) {
                const uraianEl = firstRow.querySelector('.item-uraian');
                const qtyEl = firstRow.querySelector('.item-qty');
                const satuanEl = firstRow.querySelector('.item-satuan');
                const hargaEl = firstRow.querySelector('.item-harga');
                const nominalEl = firstRow.querySelector('.item-nominal');
                const panelEl = firstRow.querySelector('.bkm-item-expandable-panel');
                const toggleBtn = firstRow.querySelector('.btn-toggle-qty');
                const toggleIcon = firstRow.querySelector('.toggle-icon');
                const toggleText = firstRow.querySelector('.toggle-text');

                if (uraianEl) uraianEl.value = 'Penjualan Minyak Jelantah';
                if (qtyEl) qtyEl.value = '1';
                if (satuanEl) satuanEl.value = 'kg';
                if (hargaEl) hargaEl.value = '';
                if (nominalEl) nominalEl.value = '';
                if (panelEl) panelEl.classList.add('is-hidden');
                if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
                if (toggleIcon) toggleIcon.classList.remove('is-rotated');
                if (toggleText) toggleText.textContent = '+ Rincian Timbangan (Kg x Harga)';
            }
            updateRowNumbers();
        }

        if (inputCatatan) inputCatatan.value = '';

        const resetKat = findKategoriById(initialFormDefaults.kategoriId);
        setKategoriBadge(Boolean(resetKat));
        syncCoaStatusUi(resetKat);
        syncWorkstationMode(resetKat ? (resetKat.kode_kategori || '') : initialFormDefaults.kategoriKode, false);
        updateBankInfo();
        recalcAllNominals();
        updateGrandTotal();
        clearAllBkmValidationErrors();
        hideValidationNotice();

        if (typeof window.showErpToast === 'function') {
            window.showErpToast({
                type: 'info',
                title: 'Draf Dihapus',
                message: 'Draf penginputan Kas Masuk dihapus dan formulir dikembalikan ke kondisi awal.'
            });
        }
    }

    if (typeof window.initErpAutoDraft === 'function' && form) {
        const bkmDraftManager = window.initErpAutoDraft({
            formId: 'formKasMasuk',
            storageKey: 'erp_mirasa_draft_keuangan_bkm_create_v1',
            skipRestore: Boolean(appConfig.hasServerErrors),
            excludeNames: ['submit_action'],
            beforeRestore: function (draft) {
                const f = draft && draft.fields ? draft.fields : {};
                const katId = f.kategori_penerimaan_id || '';
                const katKode = f.kategori_penerimaan || (findKategoriById(katId)?.kode_kategori || '');
                if (katKode) {
                    syncWorkstationMode(katKode, false);
                }

                let maxIdx = -1;
                Object.keys(f).forEach(function (k) {
                    const m = k.match(/^items\[(\d+)\]/);
                    if (m) {
                        const idx = parseInt(m[1], 10);
                        if (idx > maxIdx) maxIdx = idx;
                    }
                });
                if (itemsContainer && maxIdx > 0) {
                    while (getItemRows().length <= maxIdx) {
                        addItemRow('', 'kg', false);
                    }
                }
            },
            onRestore: function (draft) {
                const f = draft && draft.fields ? draft.fields : {};
                const katId = hiddenKategoriId ? hiddenKategoriId.value : '';
                const restoredKat = findKategoriById(katId) || findKategoriByText(inputKategori ? inputKategori.value : '');
                if (restoredKat) {
                    if (hiddenKategoriId) hiddenKategoriId.value = String(restoredKat.kategori_id);
                    if (hiddenKategoriKode) hiddenKategoriKode.value = restoredKat.kode_kategori || '';
                    if (inputKategori) inputKategori.value = restoredKat.nama_kategori || '';
                    setKategoriBadge(true);
                    if (btnClearKategori) btnClearKategori.classList.remove('is-hidden');
                } else {
                    setKategoriBadge(false);
                    if (btnClearKategori) btnClearKategori.classList.add('is-hidden');
                }

                const katKode = restoredKat ? (restoredKat.kode_kategori || '') : (hiddenKategoriKode ? hiddenKategoriKode.value : '');
                syncWorkstationMode(katKode, false);

                if (isSingleModeActive()) {
                    if (singleDeskripsi && '#single_deskripsi' in f) {
                        singleDeskripsi.value = f['#single_deskripsi'] || '';
                    }
                    if (mode1DescInput && singleDeskripsi) {
                        mode1DescInput.value = singleDeskripsi.value;
                    }
                    if (singleNominal && '#single_nominal' in f) {
                        const rawSingle = parseNominal(f['#single_nominal']);
                        singleNominal.value = rawSingle > 0 ? rawSingle.toLocaleString('id-ID') : '';
                        if (mode1NominalInput) mode1NominalInput.value = rawSingle > 0 ? rawSingle : '';
                    }
                } else {
                    getItemRows().forEach(function (row) {
                        const qtyEl = row.querySelector('.item-qty');
                        const hargaEl = row.querySelector('.item-harga');
                        const panelEl = row.querySelector('.bkm-item-expandable-panel');
                        const toggleBtn = row.querySelector('.btn-toggle-qty');
                        const toggleIcon = row.querySelector('.toggle-icon');
                        const toggleText = row.querySelector('.toggle-text');
                        const qtyNum = parseFloat(qtyEl ? qtyEl.value : 1) || 1;
                        const hasHarga = Boolean(hargaEl && String(hargaEl.value).trim() !== '');
                        if (panelEl && (hasHarga || qtyNum > 1)) {
                            panelEl.classList.remove('is-hidden');
                            if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
                            if (toggleIcon) toggleIcon.classList.add('is-rotated');
                            if (toggleText) toggleText.textContent = 'Sembunyikan Rincian Timbangan';
                        }
                    });
                }

                if (hiddenCoaId && hiddenCoaId.value) {
                    const restoredCoa = findCoaById(hiddenCoaId.value);
                    if (restoredCoa) {
                        setCoaSelection(restoredCoa);
                    } else if (btnClearCoa) {
                        btnClearCoa.classList.remove('is-hidden');
                    }
                } else if (btnClearCoa) {
                    btnClearCoa.classList.add('is-hidden');
                }
                syncCoaStatusUi(restoredKat);

                hydrateInitialPenyetorState();
                updateBankInfo();
                recalcAllNominals();
                updateGrandTotal();
                updateBkmDraftBannerText(draft && draft.saved_at ? draft.saved_at : null);
            },
            onDiscard: function () {
                resetBkmFormToInitial();
            }
        });

        form.addEventListener('click', function (e) {
            if (e.target.closest('button') && bkmDraftManager) {
                setTimeout(function () {
                    bkmDraftManager.scheduleSave();
                }, 80);
            }
        });

        if (btnBannerHapusDraf) {
            btnBannerHapusDraf.addEventListener('click', function () {
                bkmDraftManager.discard();
            });
        }
        if (btnDismissDraftBanner && draftBanner) {
            btnDismissDraftBanner.addEventListener('click', function () {
                draftBanner.style.display = 'none';
            });
        }
    }
});
