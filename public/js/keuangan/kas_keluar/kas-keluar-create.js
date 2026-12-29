/* JavaScript Form Bukti Kas Keluar (BKK Operasional) - PT Mirasa Food Industry */

document.addEventListener('DOMContentLoaded', function () {
    const appConfig = window.appConfig || {};
    const kasBanksList = Array.isArray(appConfig.kasBanks) ? appConfig.kasBanks : [];
    const defaultKasCoa = appConfig.defaultKasCoa || null;
    const defaultBebanCoa = appConfig.defaultBebanCoa || null;
    const bkkTemplateKet = appConfig.bkkTemplateKet || '{uraian}';
    const coaList = Array.isArray(appConfig.coaList) ? appConfig.coaList : [];
    const karyawanList = Array.isArray(appConfig.karyawanList) ? appConfig.karyawanList : [];
    const kategoriMasterList = Array.isArray(appConfig.kategoriMasterList) ? appConfig.kategoriMasterList : [];
    const canAccessMasterKategori = Boolean(appConfig.canAccessMasterKategori);

    const formKasKeluar = document.getElementById('formKasKeluar');
    const btnSubmit = document.getElementById('btnSubmitBkk');
    const itemsContainer = document.getElementById('bkkItemsList');
    const btnAddRow = document.getElementById('btnAddRow');
    const btnAddRowLarge = document.getElementById('btnAddRowLarge');
    const totalDisplay = document.getElementById('bkkTotalDisplay');
    const terbilangDisplay = document.getElementById('bkkTerbilangDisplay');

    const selectKasBank = document.getElementById('kas_bank_id');
    const saldoDisplay = document.getElementById('liveSaldoDisplay');
    const sisaSaldoDisplay = document.getElementById('sisaSaldoDisplay');
    const inputTglKeluar = document.getElementById('tgl_keluar');
    const selectMetode = document.getElementById('metode_bayar');

    // Smart Kategori elements
    const smartKatContainer = document.getElementById('smartKategoriContainer');
    const inputKategori = document.getElementById('kategori_input');
    const hiddenKategoriId = document.getElementById('kategori_id');
    const hiddenKategoriKode = document.getElementById('kategori_pengeluaran');
    const btnClearKategori = document.getElementById('btnClearKategori');
    const kategoriDropdown = document.getElementById('kategoriDropdown');
    const kategoriSuggestionsList = document.getElementById('kategoriSuggestionsList');
    const badgeKategori = document.getElementById('kategoriSelectedBadge');

    // Smart COA Beban (Debet) elements
    const smartCoaContainer = document.getElementById('smartCoaContainer');
    const inputCoa = document.getElementById('coa_input');
    const hiddenCoaId = document.getElementById('coa_id_bkk');
    const btnClearCoa = document.getElementById('btnClearCoa');
    const coaDropdown = document.getElementById('coaDropdown');
    const coaSuggestionsList = document.getElementById('coaSuggestionsList');
    const coaSourceBadge = document.getElementById('coaSourceBadge');
    const coaHintBkk = document.getElementById('coaHintBkk');

    // Smart Recipient elements
    const smartRecipientContainer = document.getElementById('smartRecipientContainer');
    const inputPenerima = document.getElementById('penerima_nama');
    const inputPemohonId = document.getElementById('pemohon_karyawan_id');
    const inputDept = document.getElementById('departemen_pemohon');
    const inputTipe = document.getElementById('tipe_penerima');
    const badgeRecipient = document.getElementById('recipientTypeBadge');
    const btnClearRecipient = document.getElementById('btnClearRecipient');
    const recipientDropdown = document.getElementById('recipientDropdown');
    const recipientSuggestionsList = document.getElementById('recipientSuggestionsList');

    // Validation notice and row notice elements
    const validationNotice = document.getElementById('bkkValidationNotice');
    const validationNoticeText = document.getElementById('bkkValidationNoticeText');
    const validationMasterLink = document.getElementById('bkkValidationMasterLink');
    const btnCloseValidationNotice = document.getElementById('btnCloseValidationNotice');
    const rowNotice = document.getElementById('bkkRowNotice');

    // Modal Preview Jurnal BKK elements
    const modalConfirmJurnal = document.getElementById('modalConfirmJurnalBkk');
    const btnCloseModalJurnal = document.getElementById('btnCloseModalJurnalBkk');
    const btnCancelModalJurnal = document.getElementById('btnCancelModalJurnalBkk');
    const btnConfirmModalJurnal = document.getElementById('btnConfirmModalJurnalBkk');

    let currentKasSaldo = null;
    let currentKasTipe = '';
    let currentGrandTotal = 0;
    let activeKatIndex = -1;
    let filteredKatItems = [];
    let activeCoaIndex = -1;
    let filteredCoaItems = [];
    let activeRecipientIndex = -1;
    let filteredRecipientOptions = [];
    let rowNoticeTimer = null;
    let isSubmitting = false;

    function escapeHtml(text) {
        if (text === null || text === undefined) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return text.toString().replace(/[&<>"']/g, function (m) { return map[m]; });
    }

    function formatRupiah(amount) {
        const num = Number(amount || 0);
        return 'Rp ' + num.toLocaleString('id-ID', { maximumFractionDigits: 2 });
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

    function findKasBankById(id) {
        if (!id) return null;
        return kasBanksList.find(function (kb) {
            return String(kb.kas_bank_id) === String(id);
        }) || null;
    }

    function findKategoriById(id) {
        if (!id) return null;
        return kategoriMasterList.find(function (k) {
            return String(k.kategori_id) === String(id);
        }) || null;
    }

    function findKategoriByText(text) {
        const normalized = (text || '').trim().toLowerCase();
        if (!normalized) return null;
        return kategoriMasterList.find(function (k) {
            return (k.nama_kategori || '').trim().toLowerCase() === normalized
                || (k.kode_kategori || '').trim().toLowerCase() === normalized;
        }) || null;
    }

    function findCoaById(id) {
        if (!id) return null;
        const target = String(id);
        const fromList = coaList.find(function (c) {
            return String(c.coa_id) === target;
        });
        if (fromList) return fromList;

        const fromKat = kategoriMasterList.find(function (k) {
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
        return karyawanList.find(function (k) {
            return String(k.karyawan_id) === String(id);
        }) || null;
    }

    // Inline fallback notice helpers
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

    // Monitoring saldo rekening sumber
    function updateSisaSaldoPreview() {
        if (!sisaSaldoDisplay) return;
        if (currentKasSaldo === null) {
            sisaSaldoDisplay.textContent = 'Pilih akun Kas/Bank untuk estimasi sisa saldo';
            sisaSaldoDisplay.classList.remove('dock-saldo-warn');
            return;
        }

        const sisa = currentKasSaldo - currentGrandTotal;
        const prefix = sisa < 0 ? '-Rp ' : 'Rp ';
        const formattedSaldo = formatRupiah(currentKasSaldo);
        const formattedSisa = prefix + Math.abs(sisa).toLocaleString('id-ID', { maximumFractionDigits: 2 });

        sisaSaldoDisplay.textContent = `Awal: ${formattedSaldo} | Estimasi Sisa: ${formattedSisa}`;

        if (sisa < 0 && currentKasTipe === 'KAS') {
            sisaSaldoDisplay.classList.add('dock-saldo-warn');
            sisaSaldoDisplay.textContent += ' (Saldo Fisik Kurang)';
        } else {
            sisaSaldoDisplay.classList.remove('dock-saldo-warn');
        }
    }

    function updateLiveSaldo() {
        if (!selectKasBank || !saldoDisplay) return;
        const selectedOption = selectKasBank.options[selectKasBank.selectedIndex];

        if (selectedOption && selectedOption.value && selectedOption.dataset.saldo !== undefined) {
            const saldo = parseFloat(selectedOption.dataset.saldo) || 0;
            currentKasSaldo = saldo;
            currentKasTipe = (selectedOption.dataset.tipe || '').toUpperCase();
            saldoDisplay.textContent = formatRupiah(saldo);
        } else {
            currentKasSaldo = null;
            currentKasTipe = '';
            saldoDisplay.textContent = 'Rp 0';
        }
        updateSisaSaldoPreview();
    }

    if (selectKasBank) {
        selectKasBank.addEventListener('change', function () {
            hideValidationNotice();
            updateLiveSaldo();
        });
        updateLiveSaldo();
    }

    // Smart searchable autocomplete: Kategori Pengeluaran
    function setKategoriBadge(isSelected) {
        if (!badgeKategori) return;
        badgeKategori.className = 'recipient-pill-badge';
        if (isSelected) {
            badgeKategori.classList.add('badge-karyawan');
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

        if (coaHintBkk) {
            if (selectedVal !== '' && selectedVal !== defaultCoaId) {
                coaHintBkk.textContent = 'Akun COA diganti khusus untuk transaksi ini';
            } else if (kat && !defaultCoaId && selectedVal === '') {
                coaHintBkk.textContent = 'Kategori belum punya COA default, ketik untuk pilih akun atau ikuti sistem';
            } else if (selectedVal === '') {
                coaHintBkk.textContent = 'Mengikuti default kategori / sistem saat transaksi disimpan';
            } else {
                coaHintBkk.textContent = 'Otomatis dari kategori, dapat diganti per transaksi';
            }
        }
    }

    function setActiveKatSuggestion(index) {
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
        activeKatIndex = index;
    }

    function renderKategoriSuggestions(query) {
        if (!kategoriSuggestionsList) return;
        kategoriSuggestionsList.innerHTML = '';
        activeKatIndex = -1;

        const cleanQuery = (query || '').toLowerCase().trim();
        filteredKatItems = cleanQuery === ''
            ? kategoriMasterList
            : kategoriMasterList.filter(function (k) {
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

        if (filteredKatItems.length === 0) {
            kategoriSuggestionsList.innerHTML = `<div class="autocomplete-empty-hint">Kategori "${escapeHtml(query)}" tidak ditemukan.</div>`;
            return;
        }

        const currentId = hiddenKategoriId ? hiddenKategoriId.value : '';

        filteredKatItems.forEach(function (k, idx) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'autocomplete-item';
            btn.setAttribute('role', 'option');

            const isCurrent = currentId && String(k.kategori_id) === String(currentId);
            if (isCurrent) {
                btn.classList.add('active');
                btn.setAttribute('aria-selected', 'true');
                activeKatIndex = idx;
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
        closeRecipientDropdown();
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

    function selectKategoriItem(kat, shouldApplyCoaDefault) {
        if (!kat) return;
        if (inputKategori) inputKategori.value = kat.nama_kategori;
        if (hiddenKategoriId) hiddenKategoriId.value = kat.kategori_id;
        if (hiddenKategoriKode) hiddenKategoriKode.value = kat.kode_kategori;

        if (shouldApplyCoaDefault || !hiddenCoaId || !hiddenCoaId.value) {
            setCoaById(
                hasValidCoaDefault(kat) ? kat.coa_id_default : '',
                hasValidCoaDefault(kat) ? kat.coa_default : null
            );
            clearBkkFieldError(inputCoa);
        }

        syncCoaStatusUi(kat);
        setKategoriBadge(true);
        clearBkkFieldError(inputKategori);
        hideValidationNotice();
        if (btnClearKategori) btnClearKategori.classList.remove('is-hidden');
        closeKategoriDropdown();
    }

    function clearKategoriSelection() {
        if (inputKategori) inputKategori.value = '';
        if (hiddenKategoriId) hiddenKategoriId.value = '';
        if (hiddenKategoriKode) hiddenKategoriKode.value = '';
        setCoaSelection(null);
        syncCoaStatusUi(null);
        setKategoriBadge(false);
        hideValidationNotice();
        if (btnClearKategori) btnClearKategori.classList.add('is-hidden');
        openKategoriDropdown(true);
        if (inputKategori) inputKategori.focus();
    }

    if (inputKategori) {
        inputKategori.addEventListener('focus', function () {
            const selected = findKategoriById(hiddenKategoriId ? hiddenKategoriId.value : '');
            const isExactSelected = Boolean(selected && selected.nama_kategori === this.value);
            openKategoriDropdown(isExactSelected);
        });

        inputKategori.addEventListener('click', function () {
            if (kategoriDropdown && kategoriDropdown.classList.contains('is-hidden')) {
                const selected = findKategoriById(hiddenKategoriId ? hiddenKategoriId.value : '');
                const isExactSelected = Boolean(selected && selected.nama_kategori === this.value);
                openKategoriDropdown(isExactSelected);
            }
        });

        inputKategori.addEventListener('input', function () {
            const val = this.value;
            closeCoaDropdown();
            closeRecipientDropdown();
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
                if (!isOpen) openKategoriDropdown(false);
                if (filteredKatItems.length > 0) {
                    setActiveKatSuggestion((activeKatIndex + 1) % filteredKatItems.length);
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (!isOpen) openKategoriDropdown(false);
                if (filteredKatItems.length > 0) {
                    const prevIdx = activeKatIndex <= 0 ? filteredKatItems.length - 1 : activeKatIndex - 1;
                    setActiveKatSuggestion(prevIdx);
                }
            } else if (e.key === 'Enter' && isOpen) {
                e.preventDefault();
                if (activeKatIndex >= 0 && filteredKatItems[activeKatIndex]) {
                    selectKategoriItem(filteredKatItems[activeKatIndex], true);
                } else if (filteredKatItems.length === 1) {
                    selectKategoriItem(filteredKatItems[0], true);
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

    // Smart searchable autocomplete: Akun COA Beban (Debet)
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
        activeCoaIndex = index;
    }

    function renderCoaSuggestions(query) {
        if (!coaSuggestionsList) return;
        coaSuggestionsList.innerHTML = '';
        activeCoaIndex = -1;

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
                activeCoaIndex = idx;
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
        closeRecipientDropdown();
        const query = showAll ? '' : inputCoa.value;
        renderCoaSuggestions(query);
        coaDropdown.classList.remove('is-hidden');
        inputCoa.setAttribute('aria-expanded', 'true');
        if (activeCoaIndex >= 0 && coaSuggestionsList) {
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
        clearBkkFieldError(inputCoa);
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
            closeRecipientDropdown();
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
                if (!isOpen) openCoaDropdown(shouldShowAllCoa());
                if (filteredCoaItems.length > 0) {
                    setActiveCoaSuggestion((activeCoaIndex + 1) % filteredCoaItems.length);
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (!isOpen) openCoaDropdown(shouldShowAllCoa());
                if (filteredCoaItems.length > 0) {
                    const prevIdx = activeCoaIndex <= 0 ? filteredCoaItems.length - 1 : activeCoaIndex - 1;
                    setActiveCoaSuggestion(prevIdx);
                }
            } else if (e.key === 'Enter' && isOpen) {
                e.preventDefault();
                if (activeCoaIndex >= 0 && filteredCoaItems[activeCoaIndex]) {
                    selectCoaItem(filteredCoaItems[activeCoaIndex]);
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

    // Smart searchable autocomplete: Dibayarkan / Diserahkan (Karyawan atau Vendor)
    function setRecipientBadge(type, label) {
        if (!badgeRecipient) return;
        badgeRecipient.className = 'recipient-pill-badge';
        if (type === 'KARYAWAN') {
            badgeRecipient.classList.add('badge-karyawan');
            badgeRecipient.textContent = `Karyawan (${label || 'Staff'})`;
        } else if (type === 'PIHAK_KETIGA') {
            badgeRecipient.classList.add('badge-vendor');
            badgeRecipient.textContent = 'Pihak Luar / Vendor';
        } else {
            badgeRecipient.classList.add('badge-neutral');
            badgeRecipient.textContent = 'Karyawan / Vendor';
        }
    }

    function selectEmployee(karyawan) {
        if (!inputPenerima || !karyawan) return;
        inputPenerima.value = karyawan.karyawan_nm || '';
        if (inputPemohonId) inputPemohonId.value = String(karyawan.karyawan_id);
        const dept = karyawan.departemen_cd || karyawan.jabatan_nm || 'Staff';
        if (inputDept) inputDept.value = dept;
        if (inputTipe) inputTipe.value = 'KARYAWAN';

        setRecipientBadge('KARYAWAN', dept);
        if (btnClearRecipient) btnClearRecipient.classList.remove('is-hidden');
        clearBkkFieldError(inputPenerima);
        hideValidationNotice();
        closeRecipientDropdown();
    }

    function markAsVendor(customName, shouldClose) {
        if (inputPemohonId) inputPemohonId.value = '';
        if (inputDept) inputDept.value = '';
        if (inputTipe) inputTipe.value = 'PIHAK_KETIGA';

        const trimmed = (customName || '').trim();
        if (trimmed.length > 0) {
            setRecipientBadge('PIHAK_KETIGA');
            if (btnClearRecipient) btnClearRecipient.classList.remove('is-hidden');
        } else {
            setRecipientBadge('NEUTRAL');
            if (btnClearRecipient) btnClearRecipient.classList.add('is-hidden');
        }

        if (shouldClose) {
            if (inputPenerima && trimmed.length > 0) {
                inputPenerima.value = trimmed;
            }
            clearBkkFieldError(inputPenerima);
            closeRecipientDropdown();
        }
    }

    function setActiveRecipientSuggestion(index) {
        if (!recipientSuggestionsList) return;
        const buttons = recipientSuggestionsList.querySelectorAll('.autocomplete-item');
        buttons.forEach(function (btn, idx) {
            const isActive = idx === index;
            btn.classList.toggle('active', isActive);
            btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
            if (isActive) {
                btn.scrollIntoView({ block: 'nearest' });
            }
        });
        activeRecipientIndex = index;
    }

    function renderRecipientSuggestions(query) {
        if (!recipientSuggestionsList) return;
        recipientSuggestionsList.innerHTML = '';
        activeRecipientIndex = -1;
        filteredRecipientOptions = [];

        const rawQuery = (query || '').trim();
        const cleanQuery = rawQuery.toLowerCase();
        const filtered = cleanQuery === ''
            ? karyawanList.slice(0, 12)
            : karyawanList.filter(function (k) {
                const name = (k.karyawan_nm || '').toLowerCase();
                const dept = (k.departemen_cd || '').toLowerCase();
                const jab = (k.jabatan_nm || '').toLowerCase();
                return name.includes(cleanQuery) || dept.includes(cleanQuery) || jab.includes(cleanQuery);
            }).slice(0, 15);

        const currentPemohonId = inputPemohonId ? inputPemohonId.value.trim() : '';

        filtered.forEach(function (k) {
            const optionIdx = filteredRecipientOptions.length;
            filteredRecipientOptions.push({ type: 'KARYAWAN', data: k });

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'autocomplete-item';
            btn.setAttribute('role', 'option');

            const isCurrent = currentPemohonId !== '' && String(k.karyawan_id) === currentPemohonId;
            if (isCurrent) {
                btn.classList.add('active');
                btn.setAttribute('aria-selected', 'true');
                activeRecipientIndex = optionIdx;
            } else {
                btn.setAttribute('aria-selected', 'false');
            }

            const initial = (k.karyawan_nm || 'K').charAt(0).toUpperCase();
            const dept = k.departemen_cd || k.jabatan_nm || 'Staff';

            btn.innerHTML = `
                <div class="emp-info-wrap">
                    <div class="emp-avatar-initial" aria-hidden="true">${escapeHtml(initial)}</div>
                    <span class="emp-name-text">${escapeHtml(k.karyawan_nm)}</span>
                </div>
                <span class="emp-dept-pill">${escapeHtml(dept)}</span>
            `;

            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                selectEmployee(k);
            });

            recipientSuggestionsList.appendChild(btn);
        });

        if (rawQuery.length > 0) {
            filteredRecipientOptions.push({ type: 'VENDOR', data: rawQuery });

            const vendorBtn = document.createElement('button');
            vendorBtn.type = 'button';
            vendorBtn.className = 'autocomplete-item autocomplete-item-manual';
            vendorBtn.setAttribute('role', 'option');
            vendorBtn.setAttribute('aria-selected', 'false');

            vendorBtn.innerHTML = `
                <div class="emp-info-wrap">
                    <div class="kat-avatar-initial recipient-avatar-manual" aria-hidden="true">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </div>
                    <span class="emp-name-text">Gunakan pihak luar: "${escapeHtml(rawQuery)}"</span>
                </div>
                <span class="emp-dept-pill">Vendor Luar</span>
            `;

            vendorBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                markAsVendor(rawQuery, true);
            });

            recipientSuggestionsList.appendChild(vendorBtn);
        } else if (filtered.length === 0) {
            recipientSuggestionsList.innerHTML = '<div class="autocomplete-empty-hint">Ketik nama karyawan atau pihak ketiga...</div>';
        }
    }

    function openRecipientDropdown(showAll) {
        if (!recipientDropdown || !inputPenerima) return;
        closeKategoriDropdown();
        closeCoaDropdown();
        const query = showAll ? '' : inputPenerima.value;
        renderRecipientSuggestions(query);
        recipientDropdown.classList.remove('is-hidden');
        inputPenerima.setAttribute('aria-expanded', 'true');
    }

    function closeRecipientDropdown() {
        if (!recipientDropdown) return;
        recipientDropdown.classList.add('is-hidden');
        if (inputPenerima) {
            inputPenerima.setAttribute('aria-expanded', 'false');
        }
    }

    if (inputPenerima) {
        inputPenerima.addEventListener('focus', function () {
            const matched = findKaryawanById(inputPemohonId ? inputPemohonId.value : '');
            const isExactSelected = Boolean(matched && (matched.karyawan_nm || '') === this.value);
            openRecipientDropdown(isExactSelected);
        });

        inputPenerima.addEventListener('click', function () {
            if (recipientDropdown && recipientDropdown.classList.contains('is-hidden')) {
                const matched = findKaryawanById(inputPemohonId ? inputPemohonId.value : '');
                const isExactSelected = Boolean(matched && (matched.karyawan_nm || '') === this.value);
                openRecipientDropdown(isExactSelected);
            }
        });

        inputPenerima.addEventListener('input', function () {
            const val = this.value;
            closeKategoriDropdown();
            closeCoaDropdown();

            if (inputPemohonId && inputPemohonId.value) {
                const match = findKaryawanById(inputPemohonId.value);
                if (!match || (match.karyawan_nm || '') !== val) {
                    markAsVendor(val, false);
                }
            } else {
                markAsVendor(val, false);
            }

            renderRecipientSuggestions(val);
            if (recipientDropdown) {
                recipientDropdown.classList.remove('is-hidden');
                inputPenerima.setAttribute('aria-expanded', 'true');
            }
        });

        inputPenerima.addEventListener('keydown', function (e) {
            const isOpen = recipientDropdown && !recipientDropdown.classList.contains('is-hidden');

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (!isOpen) openRecipientDropdown(false);
                if (filteredRecipientOptions.length > 0) {
                    setActiveRecipientSuggestion((activeRecipientIndex + 1) % filteredRecipientOptions.length);
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (!isOpen) openRecipientDropdown(false);
                if (filteredRecipientOptions.length > 0) {
                    const prevIdx = activeRecipientIndex <= 0 ? filteredRecipientOptions.length - 1 : activeRecipientIndex - 1;
                    setActiveRecipientSuggestion(prevIdx);
                }
            } else if (e.key === 'Enter' && isOpen) {
                e.preventDefault();
                const picked = activeRecipientIndex >= 0
                    ? filteredRecipientOptions[activeRecipientIndex]
                    : (filteredRecipientOptions.length === 1 ? filteredRecipientOptions[0] : null);
                if (picked) {
                    if (picked.type === 'KARYAWAN') {
                        selectEmployee(picked.data);
                    } else {
                        markAsVendor(picked.data, true);
                    }
                } else {
                    closeRecipientDropdown();
                }
            } else if (e.key === 'Escape' && isOpen) {
                e.preventDefault();
                closeRecipientDropdown();
            } else if (e.key === 'Tab' && isOpen) {
                closeRecipientDropdown();
            }
        });

        if (btnClearRecipient) {
            btnClearRecipient.addEventListener('click', function (e) {
                e.stopPropagation();
                inputPenerima.value = '';
                if (inputPemohonId) inputPemohonId.value = '';
                if (inputDept) inputDept.value = '';
                if (inputTipe) inputTipe.value = 'PIHAK_KETIGA';
                setRecipientBadge('NEUTRAL');
                btnClearRecipient.classList.add('is-hidden');
                openRecipientDropdown(true);
                inputPenerima.focus();
            });
        }

        document.addEventListener('click', function (e) {
            if (smartRecipientContainer && !smartRecipientContainer.contains(e.target)) {
                closeRecipientDropdown();
            }
        });
    }

    // Multi-item workstation row management
    function getItemRows() {
        if (!itemsContainer) return [];
        return Array.from(itemsContainer.querySelectorAll('.bkk-item-card'));
    }

    function updateRowNumbers() {
        const rows = getItemRows();
        rows.forEach(function (row, idx) {
            const currentNum = idx + 1;
            row.setAttribute('data-row-index', idx);

            const numCol = row.querySelector('.row-num-cell');
            if (numCol) numCol.textContent = currentNum;

            const itemNumWrap = row.querySelector('.bkk-item-num');
            if (itemNumWrap) itemNumWrap.setAttribute('title', `Baris ${currentNum}`);

            const deleteBtn = row.querySelector('.btn-delete-row');
            if (deleteBtn) deleteBtn.setAttribute('aria-label', `Hapus baris ${currentNum}`);

            const mappings = [
                { selector: '.item-uraian', idPrefix: 'item_uraian_', nameKey: 'uraian' },
                { selector: '.item-qty', idPrefix: 'item_qty_', nameKey: 'qty' },
                { selector: '.item-satuan', idPrefix: 'item_satuan_', nameKey: 'satuan' },
                { selector: '.item-harga', idPrefix: 'item_harga_', nameKey: 'harga_satuan' },
                { selector: '.item-nominal', idPrefix: 'item_nominal_', nameKey: 'nominal' }
            ];

            mappings.forEach(function (m) {
                const el = row.querySelector(m.selector);
                if (!el) return;
                const oldId = el.id;
                const newId = `${m.idPrefix}${idx}`;
                el.id = newId;
                el.setAttribute('name', `items[${idx}][${m.nameKey}]`);
                if (oldId) {
                    const lbl = row.querySelector(`label[for="${oldId}"]`);
                    if (lbl) lbl.setAttribute('for', newId);
                }
            });
        });
    }

    function recalculateTotals() {
        let grandTotal = 0;
        getItemRows().forEach(function (row) {
            const nominalInput = row.querySelector('.item-nominal');
            const nominal = parseFloat(nominalInput ? nominalInput.value : 0) || 0;
            if (nominal > 0) grandTotal += nominal;
        });

        currentGrandTotal = grandTotal;

        if (totalDisplay) {
            totalDisplay.textContent = formatRupiah(grandTotal);
        }

        if (terbilangDisplay) {
            terbilangDisplay.textContent = grandTotal > 0
                ? `# ${terbilang(grandTotal)} Rupiah #`
                : '# Nol Rupiah #';
        }

        updateSisaSaldoPreview();
    }

    function addNewRow(initialUraian, initialNominal, initialQty, initialSatuan, initialHarga) {
        if (!itemsContainer) return;
        const currentRows = getItemRows();
        const currentCount = currentRows.length + 1;
        const idx = currentRows.length;

        const uraianVal = initialUraian || '';
        const nominalVal = initialNominal || '';
        const qtyVal = initialQty !== undefined ? initialQty : 1;
        const satuanVal = initialSatuan || 'LS';
        const hargaVal = initialHarga || '';

        const card = document.createElement('div');
        card.className = 'bkk-item-card';
        card.setAttribute('data-row-index', idx);
        card.innerHTML = `
            <div class="bkk-item-main-row">
                <div class="bkk-item-num" title="Baris ${currentCount}">
                    <span class="row-num-cell">${currentCount}</span>
                </div>

                <div class="bkk-item-col-uraian">
                    <label class="bkk-mobile-label" for="item_uraian_${idx}">
                        Uraian / Keperluan Pengeluaran <span class="req-star">*</span>
                    </label>
                    <input type="text"
                           name="items[${idx}][uraian]"
                           id="item_uraian_${idx}"
                           class="form-control-item item-uraian"
                           value="${escapeHtml(uraianVal)}"
                           placeholder="Ketik keperluan pengeluaran (contoh: Biaya operasional servis, bensin, konsumsi)..."
                           required
                           autocomplete="off">

                    <div class="bkk-item-sub-actions">
                        <button type="button" class="btn-toggle-qty" aria-expanded="false">
                            <svg class="toggle-icon" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                            </svg>
                            <span class="toggle-text">+ Rincian Qty &amp; Satuan (Opsional)</span>
                        </button>
                        <span class="bkk-uraian-hint">Masuk ke keterangan Jurnal Umum</span>
                    </div>

                    <div class="bkk-item-expandable-panel is-hidden">
                        <div class="bkk-details-grid">
                            <div class="detail-field">
                                <label class="detail-label" for="item_qty_${idx}">Qty / Jumlah</label>
                                <input type="number"
                                       step="any"
                                       name="items[${idx}][qty]"
                                       id="item_qty_${idx}"
                                       class="form-control-detail item-qty"
                                       value="${escapeHtml(qtyVal)}"
                                       min="0.01"
                                       placeholder="1">
                            </div>
                            <div class="detail-field">
                                <label class="detail-label" for="item_satuan_${idx}">Satuan</label>
                                <input type="text"
                                       name="items[${idx}][satuan]"
                                       id="item_satuan_${idx}"
                                       class="form-control-detail item-satuan"
                                       value="${escapeHtml(satuanVal)}"
                                       placeholder="LS / Pcs / Liter">
                            </div>
                            <div class="detail-field">
                                <label class="detail-label" for="item_harga_${idx}">Harga Satuan (Rp)</label>
                                <div class="detail-input-prefix">
                                    <span class="prefix-text" aria-hidden="true">Rp</span>
                                    <input type="number"
                                           step="any"
                                           name="items[${idx}][harga_satuan]"
                                           id="item_harga_${idx}"
                                           class="form-control-detail item-harga with-prefix"
                                           value="${escapeHtml(hargaVal)}"
                                           placeholder="0">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bkk-item-col-nominal">
                    <label class="bkk-mobile-label" for="item_nominal_${idx}">
                        Nominal Keluar (Rp) <span class="req-star">*</span>
                    </label>
                    <div class="bkk-nominal-input-wrap">
                        <span class="nominal-prefix" aria-hidden="true">Rp</span>
                        <input type="number"
                               step="any"
                               min="0"
                               name="items[${idx}][nominal]"
                               id="item_nominal_${idx}"
                               class="form-control-nominal item-nominal"
                               value="${escapeHtml(nominalVal)}"
                               placeholder="0"
                               required
                               autocomplete="off">
                    </div>
                </div>

                <div class="bkk-item-col-action">
                    <button type="button" class="btn-delete-row" title="Hapus baris pengeluaran" aria-label="Hapus baris ${currentCount}">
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

        const inputUraian = card.querySelector('.item-uraian');
        if (inputUraian) inputUraian.focus();
    }

    function attachRowListeners(row) {
        const qty = row.querySelector('.item-qty');
        const harga = row.querySelector('.item-harga');
        const nominal = row.querySelector('.item-nominal');
        const btnRemove = row.querySelector('.btn-delete-row');
        const btnToggleQty = row.querySelector('.btn-toggle-qty');
        const expandablePanel = row.querySelector('.bkk-item-expandable-panel');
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
                        ? 'Sembunyikan Rincian Qty'
                        : '+ Rincian Qty & Satuan (Opsional)';
                }
                if (isHidden && qty) qty.focus();
            });
        }

        if (nominal) {
            nominal.addEventListener('input', function () {
                const nomVal = parseFloat(nominal.value) || 0;
                const qtyVal = parseFloat(qty ? qty.value : 1) || 1;
                if (harga && !harga.value && qtyVal > 1 && nomVal > 0) {
                    harga.placeholder = (nomVal / qtyVal).toFixed(0);
                }
                recalculateTotals();
            });

            nominal.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && !e.ctrlKey && !e.metaKey) {
                    e.preventDefault();
                    const allRows = getItemRows();
                    if (row === allRows[allRows.length - 1] && (parseFloat(nominal.value) || 0) > 0) {
                        addNewRow();
                        recalculateTotals();
                    }
                }
            });
        }

        if (harga) {
            harga.addEventListener('input', function () {
                const hargaVal = parseFloat(harga.value) || 0;
                const qtyVal = parseFloat(qty ? qty.value : 1) || 1;
                if (hargaVal > 0 && nominal) {
                    nominal.value = Math.round(hargaVal * qtyVal);
                }
                recalculateTotals();
            });
        }

        if (qty) {
            qty.addEventListener('input', function () {
                const qtyVal = parseFloat(qty.value) || 1;
                const hargaVal = parseFloat(harga ? harga.value : 0) || 0;
                if (hargaVal > 0 && nominal) {
                    nominal.value = Math.round(hargaVal * qtyVal);
                }
                recalculateTotals();
            });
        }

        if (btnRemove) {
            btnRemove.addEventListener('click', function () {
                if (getItemRows().length <= 1) {
                    showRowNotice('Minimal harus ada 1 baris rincian pengeluaran kas.');
                    return;
                }
                row.remove();
                updateRowNumbers();
                recalculateTotals();
            });
        }
    }

    if (btnAddRow) {
        btnAddRow.addEventListener('click', function () {
            addNewRow();
            recalculateTotals();
        });
    }

    if (btnAddRowLarge) {
        btnAddRowLarge.addEventListener('click', function () {
            addNewRow();
            recalculateTotals();
        });
    }

    getItemRows().forEach(attachRowListeners);
    updateRowNumbers();
    recalculateTotals();

    // Client-side validation (PO Pembelian style, zero native alert/confirm)
    function getBkkFieldErrorAnchor(element) {
        if (!element) return null;
        const iconWrap = element.closest('.input-with-icon');
        if (iconWrap) return iconWrap;
        const nominalWrap = element.closest('.bkk-nominal-input-wrap');
        if (nominalWrap) return nominalWrap;
        return element;
    }

    function clearBkkFieldError(element) {
        if (!element) return;
        element.classList.remove('bkk-input-error');
        const anchor = getBkkFieldErrorAnchor(element);
        if (anchor && anchor.nextElementSibling && anchor.nextElementSibling.classList.contains('bkk-field-error-msg')) {
            anchor.nextElementSibling.remove();
        }
    }

    function applyBkkFieldError(element, message) {
        if (!element) return;
        element.classList.add('bkk-input-error');

        const anchor = getBkkFieldErrorAnchor(element);
        if (anchor) {
            let msgEl = anchor.nextElementSibling;
            if (!msgEl || !msgEl.classList.contains('bkk-field-error-msg')) {
                msgEl = document.createElement('div');
                msgEl.className = 'bkk-field-error-msg';
                anchor.insertAdjacentElement('afterend', msgEl);
            }
            msgEl.textContent = message;
        }

        const clearHandler = function () {
            clearBkkFieldError(element);
            element.removeEventListener('input', clearHandler);
            element.removeEventListener('change', clearHandler);
            element.removeEventListener('click', clearHandler);
        };
        element.addEventListener('input', clearHandler);
        element.addEventListener('change', clearHandler);
        element.addEventListener('click', clearHandler);
    }

    function clearAllBkkValidationErrors() {
        hideValidationNotice();
        document.querySelectorAll('.bkk-input-error').forEach(function (el) {
            el.classList.remove('bkk-input-error');
        });
        document.querySelectorAll('.bkk-field-error-msg').forEach(function (el) {
            el.remove();
        });
    }

    function showBkkValidationToast(errors) {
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

    function resolveCoaBebanObj(selectedKat) {
        const selectedCoa = findCoaById(hiddenCoaId ? hiddenCoaId.value : '');
        if (selectedCoa) return selectedCoa;
        if (selectedKat && hasValidCoaDefault(selectedKat)) {
            return selectedKat.coa_default;
        }
        return defaultBebanCoa || null;
    }

    function renderBkkTemplate(template, vars) {
        let result = String(template || '{uraian}');
        const replacements = {
            '{uraian}': (vars.uraian || '').trim(),
            '{kategori}': (vars.kategori || '').trim(),
            '{penerima}': (vars.penerima || '').trim(),
            '{no_bkk}': (vars.no_bkk || '').trim(),
            '{kas_bank}': (vars.kas_bank || '').trim()
        };
        Object.keys(replacements).forEach(function (token) {
            result = result.split(token).join(replacements[token]);
        });
        result = result.trim();
        if (!result) {
            result = replacements['{uraian}'] || ('BKK ' + replacements['{no_bkk}']);
        }
        if (result.length > 255) {
            result = result.slice(0, 252).trimEnd() + '...';
        }
        return result;
    }

    function buildGabunganUraian(uraians, fallback) {
        const seen = {};
        const clean = [];
        uraians.forEach(function (u) {
            const trimmed = (u || '').trim();
            if (trimmed && !seen[trimmed]) {
                seen[trimmed] = true;
                clean.push(trimmed);
            }
        });
        return clean.length > 0 ? clean.join(', ') : fallback;
    }

    function validateBkkForm() {
        clearAllBkkValidationErrors();

        const errors = [];
        let firstErrorElement = null;

        function markError(element, message) {
            if (!element) {
                errors.push(message);
                return;
            }
            applyBkkFieldError(element, message);
            errors.push(message);
            if (!firstErrorElement) {
                firstErrorElement = element;
            }
        }

        if (selectKasBank && !selectKasBank.value) {
            markError(selectKasBank, 'Sumber Kas / Bank wajib dipilih.');
        }

        let selectedKat = findKategoriById(hiddenKategoriId ? hiddenKategoriId.value : '');
        if (!selectedKat && inputKategori && inputKategori.value.trim() !== '') {
            selectedKat = findKategoriByText(inputKategori.value);
            if (selectedKat) {
                selectKategoriItem(selectedKat, false);
            }
        }
        if (!selectedKat) {
            markError(inputKategori, 'Kategori Pengeluaran wajib dipilih dari daftar.');
        }

        if (inputCoa && inputCoa.value.trim() !== '' && (!hiddenCoaId || !hiddenCoaId.value)) {
            const matchedCoa = findCoaByText(inputCoa.value);
            if (matchedCoa) {
                selectCoaItem(matchedCoa);
            } else {
                markError(inputCoa, 'Akun COA Beban tidak valid. Pilih dari daftar atau reset.');
            }
        } else {
            const resolvedCoaBeban = resolveCoaBebanObj(selectedKat);
            if (!resolvedCoaBeban) {
                markError(inputCoa, 'Akun COA Beban wajib terisi.');
            }
        }

        if (!inputPenerima || inputPenerima.value.trim() === '') {
            markError(inputPenerima, 'Dibayarkan / Diserahkan (Penerima) wajib diisi.');
        } else if (inputPemohonId && inputPemohonId.value.trim() !== '') {
            const matchedEmp = findKaryawanById(inputPemohonId.value.trim());
            if (!matchedEmp || (matchedEmp.karyawan_nm || '').trim() !== inputPenerima.value.trim()) {
                inputPemohonId.value = '';
                if (inputDept) inputDept.value = '';
                if (inputTipe) inputTipe.value = 'PIHAK_KETIGA';
            }
        }

        if (!inputTglKeluar || !inputTglKeluar.value) {
            markError(inputTglKeluar, 'Tanggal Keluar wajib diisi.');
        }

        const rows = getItemRows();
        const validItems = [];
        if (rows.length === 0) {
            errors.push('Tambahkan minimal 1 baris rincian pengeluaran dengan nominal lebih besar dari Rp 0.');
        } else {
            rows.forEach(function (row, idx) {
                const rowNum = idx + 1;
                const uraianEl = row.querySelector('.item-uraian');
                const nominalEl = row.querySelector('.item-nominal');
                const uraianVal = (uraianEl ? uraianEl.value : '').trim();
                const nomVal = parseFloat(nominalEl ? nominalEl.value : 0) || 0;

                if (!uraianVal) {
                    markError(uraianEl, `Baris #${rowNum}: Uraian / keperluan pengeluaran wajib diisi.`);
                }
                if (nomVal <= 0) {
                    markError(nominalEl, `Baris #${rowNum}: Nominal keluar harus lebih besar dari Rp 0.`);
                }
                if (uraianVal && nomVal > 0) {
                    validItems.push({ uraian: uraianVal, nominal: nomVal });
                }
            });
        }

        return {
            isValid: errors.length === 0,
            errors: errors,
            firstErrorElement: firstErrorElement,
            selectedKat: selectedKat,
            validItems: validItems
        };
    }

    // Modal Preview & Konfirmasi Jurnal Umum BKK
    function openConfirmJurnalModal(selectedKat, validItems) {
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

        const penerimaVal = inputPenerima ? inputPenerima.value.trim() : '-';
        const tglVal = inputTglKeluar ? inputTglKeluar.value : '';
        const katLabel = selectedKat
            ? (selectedKat.nama_kategori || selectedKat.kode_kategori || '-')
            : '-';

        const noBkk = appConfig.suggestedBkkNo || '-';
        const kasBankNama = kasBankObj ? kasBankObj.nama_akun : kasBankLabel;

        const coaBeban = resolveCoaBebanObj(selectedKat) || { kode_akun: '-', nama_akun: '-' };
        const kasBankCoa = resolveKasBankCoaInfo(kasBankObj);

        let totalDebet = 0;
        const itemUraians = [];
        const rowsHtml = [];

        validItems.forEach(function (item) {
            totalDebet += item.nominal;
            itemUraians.push(item.uraian);

            const ketDebet = renderBkkTemplate(bkkTemplateKet, {
                uraian: item.uraian,
                kategori: katLabel,
                penerima: penerimaVal,
                no_bkk: noBkk,
                kas_bank: kasBankNama
            });

            rowsHtml.push(`
                <tr>
                    <td><span class="bkk-modal-pos-badge">DEBET</span></td>
                    <td class="bkk-modal-mono">${escapeHtml(coaBeban.kode_akun || '-')}</td>
                    <td>${escapeHtml(coaBeban.nama_akun || '-')}</td>
                    <td>${escapeHtml(ketDebet)}</td>
                    <td class="text-right bkk-modal-mono">${escapeHtml(formatRupiah(item.nominal))}</td>
                    <td class="text-right bkk-modal-mono">-</td>
                </tr>
            `);
        });

        const uraianGabungan = buildGabunganUraian(itemUraians, katLabel !== '-' ? katLabel : `BKK ${noBkk}`);
        const ketKredit = renderBkkTemplate(bkkTemplateKet, {
            uraian: uraianGabungan,
            kategori: katLabel,
            penerima: penerimaVal,
            no_bkk: noBkk,
            kas_bank: kasBankNama
        });

        rowsHtml.push(`
            <tr>
                <td><span class="bkk-modal-pos-badge is-kredit">KREDIT</span></td>
                <td class="bkk-modal-mono">${escapeHtml(kasBankCoa.kode_akun || '-')}</td>
                <td>${escapeHtml(kasBankCoa.nama_akun || '-')}</td>
                <td>${escapeHtml(ketKredit)}</td>
                <td class="text-right bkk-modal-mono">-</td>
                <td class="text-right bkk-modal-mono">${escapeHtml(formatRupiah(totalDebet))}</td>
            </tr>
        `);

        const formattedTotal = formatRupiah(totalDebet);

        const elNo = document.getElementById('modalBkkNo');
        const elTgl = document.getElementById('modalBkkTanggal');
        const elMetode = document.getElementById('modalBkkMetode');
        const elKasBank = document.getElementById('modalBkkKasBank');
        const elPenerima = document.getElementById('modalBkkPenerima');
        const elKategori = document.getElementById('modalBkkKategori');
        const elTotalNom = document.getElementById('modalBkkTotalNominal');
        const elJurnalBody = document.getElementById('modalBkkJurnalBody');
        const elTotalDebet = document.getElementById('modalBkkTotalDebet');
        const elTotalKredit = document.getElementById('modalBkkTotalKredit');
        const elSaldoWarn = document.getElementById('modalBkkSaldoWarn');
        const elSaldoWarnText = document.getElementById('modalBkkSaldoWarnText');

        if (elNo) elNo.textContent = noBkk;
        if (elTgl) elTgl.textContent = formatTanggalIndo(tglVal);
        if (elMetode) elMetode.textContent = metodeText;
        if (elKasBank) elKasBank.textContent = kasBankLabel;
        if (elPenerima) elPenerima.textContent = penerimaVal || '-';
        if (elKategori) elKategori.textContent = katLabel;
        if (elTotalNom) elTotalNom.textContent = formattedTotal;
        if (elJurnalBody) elJurnalBody.innerHTML = rowsHtml.join('');
        if (elTotalDebet) elTotalDebet.textContent = formattedTotal;
        if (elTotalKredit) elTotalKredit.textContent = formattedTotal;

        if (elSaldoWarn && elSaldoWarnText) {
            const isKasInsufficient = currentKasSaldo !== null && currentKasTipe === 'KAS' && totalDebet > currentKasSaldo;
            elSaldoWarn.classList.toggle('is-hidden', !isKasInsufficient);
            if (isKasInsufficient) {
                elSaldoWarnText.textContent = `Perhatian: Saldo akun kas fisik saat ini (${formatRupiah(currentKasSaldo)}) lebih kecil dari total pengeluaran (${formattedTotal}). Penyimpanan akan ditolak oleh sistem jika saldo kas tidak mencukupi.`;
            }
        }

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
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="bkk-spinner" aria-hidden="true">
                <circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle>
                <path d="M12 2a10 10 0 0 1 10 10" stroke-linecap="round"></path>
            </svg>
        `;
        if (btnSubmit) {
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = `${spinnerSvg}<span>Menyimpan BKK...</span>`;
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
        if (!formKasKeluar || isSubmitting) return;
        const validation = validateBkkForm();
        if (!validation.isValid) {
            showBkkValidationToast(validation.errors);
            if (validation.firstErrorElement) {
                const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                validation.firstErrorElement.scrollIntoView({
                    behavior: prefersReduced ? 'auto' : 'smooth',
                    block: 'center'
                });
                try { validation.firstErrorElement.focus(); } catch (err) {}
            }
            return;
        }

        openConfirmJurnalModal(validation.selectedKat, validation.validItems);
    }

    function executeFinalSubmit() {
        if (!formKasKeluar || isSubmitting) return;
        setSubmitLoadingState();
        if (window.__activeErpDraftManager && typeof window.__activeErpDraftManager.clearStorage === 'function') {
            window.__activeErpDraftManager.clearStorage();
        }
        formKasKeluar.submit();
    }

    if (btnSubmit) {
        btnSubmit.addEventListener('click', function (e) {
            e.preventDefault();
            handleSaveTrigger();
        });
    }

    if (formKasKeluar) {
        formKasKeluar.addEventListener('submit', function (e) {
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
        btnConfirmModalJurnal.addEventListener('click', executeFinalSubmit);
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

    // Terbilang Rupiah
    function terbilang(bilangan) {
        bilangan = Math.abs(Math.floor(bilangan));
        if (bilangan === 0) return 'Nol';
        const angka = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
        let temp = '';

        if (bilangan < 12) {
            temp = ' ' + angka[bilangan];
        } else if (bilangan < 20) {
            temp = terbilang(bilangan - 10) + ' Belas';
        } else if (bilangan < 100) {
            temp = terbilang(Math.floor(bilangan / 10)) + ' Puluh' + terbilang(bilangan % 10);
        } else if (bilangan < 200) {
            temp = ' Seratus' + terbilang(bilangan - 100);
        } else if (bilangan < 1000) {
            temp = terbilang(Math.floor(bilangan / 100)) + ' Ratus' + terbilang(bilangan % 100);
        } else if (bilangan < 2000) {
            temp = ' Seribu' + terbilang(bilangan - 1000);
        } else if (bilangan < 1000000) {
            temp = terbilang(Math.floor(bilangan / 1000)) + ' Ribu' + terbilang(bilangan % 1000);
        } else if (bilangan < 1000000000) {
            temp = terbilang(Math.floor(bilangan / 1000000)) + ' Juta' + terbilang(bilangan % 1000000);
        } else if (bilangan < 1000000000000) {
            temp = terbilang(Math.floor(bilangan / 1000000000)) + ' Miliar' + terbilang(bilangan % 1000000000);
        } else if (bilangan < 1000000000000000) {
            temp = terbilang(Math.floor(bilangan / 1000000000000)) + ' Triliun' + terbilang(bilangan % 1000000000000);
        }

        return temp.trim();
    }

    // Initial state hydration
    const initialKat = findKategoriById(hiddenKategoriId ? hiddenKategoriId.value : '');
    setKategoriBadge(Boolean(initialKat));
    syncCoaStatusUi(initialKat);

    if (inputPemohonId && inputPemohonId.value) {
        const foundEmp = findKaryawanById(inputPemohonId.value);
        if (foundEmp) {
            setRecipientBadge('KARYAWAN', foundEmp.departemen_cd || foundEmp.jabatan_nm);
            if (btnClearRecipient) btnClearRecipient.classList.remove('is-hidden');
        }
    } else if (inputPenerima && inputPenerima.value.trim().length > 0) {
        setRecipientBadge('PIHAK_KETIGA');
        if (btnClearRecipient) btnClearRecipient.classList.remove('is-hidden');
    }

    // Auto-Draft Manager (localStorage)
    const btnBannerHapusDraf = document.getElementById('btnBannerHapusDrafBkk');
    const btnDismissDraftBanner = document.getElementById('btnDismissDraftBannerBkk');
    const draftBanner = document.getElementById('erpDraftRestoreBanner');
    const draftRestoreText = document.getElementById('bkkDraftRestoreText');
    const inputCatatan = document.getElementById('catatan');

    const initialFormDefaults = {
        kasBankId: selectKasBank ? selectKasBank.value : '',
        tglKeluar: inputTglKeluar ? inputTglKeluar.value : '',
        metodeBayar: selectMetode ? selectMetode.value : 'CASH',
        kategoriId: hiddenKategoriId ? hiddenKategoriId.value : '',
        kategoriKode: hiddenKategoriKode ? hiddenKategoriKode.value : '',
        kategoriNama: inputKategori ? inputKategori.value : '',
        coaId: hiddenCoaId ? hiddenCoaId.value : '',
        coaNama: inputCoa ? inputCoa.value : ''
    };

    function updateBkkDraftBannerText(savedAt) {
        if (!draftRestoreText) return;
        let timeText = '';
        if (savedAt) {
            const d = new Date(savedAt);
            const hours = String(d.getHours()).padStart(2, '0');
            const mins = String(d.getMinutes()).padStart(2, '0');
            const diffMins = Math.max(1, Math.round((Date.now() - savedAt) / 60000));
            timeText = ` (tersimpan pukul ${hours}:${mins} WIB - sekitar ${diffMins} menit lalu)`;
        }
        draftRestoreText.textContent = `Draf formulir Kas Keluar dipulihkan otomatis${timeText}. Draf otomatis kedaluwarsa jika tidak ada aktivitas selama 2 jam.`;
    }

    function syncRecipientStateFromInputs() {
        const pemohonId = inputPemohonId ? inputPemohonId.value.trim() : '';
        const penerimaText = inputPenerima ? inputPenerima.value.trim() : '';

        if (pemohonId !== '') {
            const foundEmp = findKaryawanById(pemohonId);
            if (foundEmp) {
                const dept = (inputDept && inputDept.value.trim())
                    ? inputDept.value.trim()
                    : (foundEmp.departemen_cd || foundEmp.jabatan_nm || 'Staff');
                if (inputDept) inputDept.value = dept;
                if (inputTipe) inputTipe.value = 'KARYAWAN';
                if (inputPenerima && !penerimaText) inputPenerima.value = foundEmp.karyawan_nm || '';
                setRecipientBadge('KARYAWAN', dept);
                if (btnClearRecipient) btnClearRecipient.classList.remove('is-hidden');
                return;
            }
        }

        if (penerimaText !== '') {
            if (inputPemohonId) inputPemohonId.value = '';
            if (inputDept) inputDept.value = '';
            if (inputTipe) inputTipe.value = 'PIHAK_KETIGA';
            setRecipientBadge('PIHAK_KETIGA');
            if (btnClearRecipient) btnClearRecipient.classList.remove('is-hidden');
        } else {
            if (inputPemohonId) inputPemohonId.value = '';
            if (inputDept) inputDept.value = '';
            if (inputTipe) inputTipe.value = 'PIHAK_KETIGA';
            setRecipientBadge('NEUTRAL');
            if (btnClearRecipient) btnClearRecipient.classList.add('is-hidden');
        }
    }

    function resetBkkFormToInitial() {
        if (selectKasBank) selectKasBank.value = initialFormDefaults.kasBankId;
        if (inputTglKeluar) inputTglKeluar.value = initialFormDefaults.tglKeluar;
        if (selectMetode) selectMetode.value = initialFormDefaults.metodeBayar;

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

        if (inputPenerima) inputPenerima.value = '';
        if (inputPemohonId) inputPemohonId.value = '';
        if (inputDept) inputDept.value = '';
        if (inputTipe) inputTipe.value = 'PIHAK_KETIGA';
        syncRecipientStateFromInputs();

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
                const panelEl = firstRow.querySelector('.bkk-item-expandable-panel');
                const toggleBtn = firstRow.querySelector('.btn-toggle-qty');
                const toggleIcon = firstRow.querySelector('.toggle-icon');
                const toggleText = firstRow.querySelector('.toggle-text');

                if (uraianEl) uraianEl.value = '';
                if (qtyEl) qtyEl.value = '1';
                if (satuanEl) satuanEl.value = 'LS';
                if (hargaEl) hargaEl.value = '';
                if (nominalEl) nominalEl.value = '';
                if (panelEl) panelEl.classList.add('is-hidden');
                if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
                if (toggleIcon) toggleIcon.classList.remove('is-rotated');
                if (toggleText) toggleText.textContent = '+ Rincian Qty & Satuan (Opsional)';
            }
            updateRowNumbers();
        }

        if (inputCatatan) inputCatatan.value = '';

        const resetKat = findKategoriById(initialFormDefaults.kategoriId);
        setKategoriBadge(Boolean(resetKat));
        syncCoaStatusUi(resetKat);
        updateLiveSaldo();
        recalculateTotals();
        clearAllBkkValidationErrors();
        hideValidationNotice();

        if (typeof window.showErpToast === 'function') {
            window.showErpToast({
                type: 'info',
                title: 'Draf Dihapus',
                message: 'Draf penginputan Kas Keluar dihapus dan formulir dikembalikan ke kondisi awal.'
            });
        }
    }

    if (typeof window.initErpAutoDraft === 'function' && formKasKeluar) {
        const bkkDraftManager = window.initErpAutoDraft({
            formId: 'formKasKeluar',
            storageKey: 'erp_mirasa_draft_keuangan_bkk_create_v1',
            skipRestore: Boolean(appConfig.hasServerErrors),
            beforeRestore: function (draft) {
                const f = draft && draft.fields ? draft.fields : {};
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
                        addNewRow();
                    }
                }
            },
            onRestore: function (draft) {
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

                syncRecipientStateFromInputs();

                getItemRows().forEach(function (row) {
                    const qtyEl = row.querySelector('.item-qty');
                    const hargaEl = row.querySelector('.item-harga');
                    const panelEl = row.querySelector('.bkk-item-expandable-panel');
                    const toggleBtn = row.querySelector('.btn-toggle-qty');
                    const toggleIcon = row.querySelector('.toggle-icon');
                    const toggleText = row.querySelector('.toggle-text');
                    const qtyNum = parseFloat(qtyEl ? qtyEl.value : 1) || 1;
                    const hasHarga = Boolean(hargaEl && String(hargaEl.value).trim() !== '');
                    if (panelEl && (hasHarga || qtyNum > 1)) {
                        panelEl.classList.remove('is-hidden');
                        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
                        if (toggleIcon) toggleIcon.classList.add('is-rotated');
                        if (toggleText) toggleText.textContent = 'Sembunyikan Rincian Qty';
                    }
                });

                updateLiveSaldo();
                recalculateTotals();
                updateBkkDraftBannerText(draft && draft.saved_at ? draft.saved_at : null);
            },
            onDiscard: function () {
                resetBkkFormToInitial();
            }
        });

        formKasKeluar.addEventListener('click', function (e) {
            if (e.target.closest('button') && bkkDraftManager) {
                setTimeout(function () {
                    bkkDraftManager.scheduleSave();
                }, 80);
            }
        });

        if (btnBannerHapusDraf) {
            btnBannerHapusDraf.addEventListener('click', function () {
                bkkDraftManager.discard();
            });
        }
        if (btnDismissDraftBanner && draftBanner) {
            btnDismissDraftBanner.addEventListener('click', function () {
                draftBanner.style.display = 'none';
            });
        }
    }
});
