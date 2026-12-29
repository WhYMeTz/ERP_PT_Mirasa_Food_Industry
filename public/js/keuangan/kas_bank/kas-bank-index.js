/* Interaksi halaman Master Kas dan Rekening Bank */

let activeDropdownMenu = null;
let activeTriggerButton = null;
let lastFocusedElement = null;
const coaComboboxes = {};

function getConfig() {
    return window.appConfig || {};
}

function getBaseUrl() {
    const cfg = getConfig();
    if (cfg.baseUrl) {
        return String(cfg.baseUrl).replace(/\/+$/, '');
    }
    return '/keuangan/kas-bank';
}

function formatRupiah(nominal) {
    const num = Math.round(parseFloat(nominal) || 0);
    const sign = num < 0 ? '-' : '';
    const absStr = Math.abs(num).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return `${sign}Rp ${absStr}`;
}

function getAccountById(idOrEl) {
    const cfg = getConfig();
    const map = cfg.accountsById || {};

    if (idOrEl && (idOrEl instanceof HTMLElement || typeof idOrEl.getAttribute === 'function')) {
        const raw = idOrEl.getAttribute('data-account');
        if (raw) {
            try {
                return JSON.parse(raw);
            } catch (err) {
                return null;
            }
        }
    }

    if (idOrEl !== null && idOrEl !== undefined) {
        return map[String(idOrEl)] || map[Number(idOrEl)] || null;
    }

    return null;
}

function showPageAlert(type, message) {
    const container = document.getElementById('jsAlertContainer');
    if (!container) return;

    const alertEl = document.createElement('div');
    alertEl.className = `kb-alert kb-alert-${type}`;
    alertEl.setAttribute('role', type === 'danger' ? 'alert' : 'status');

    const content = document.createElement('div');
    content.className = 'kb-alert-content';
    const label = document.createElement('strong');
    label.textContent = type === 'danger' ? 'Gagal: ' : 'Informasi: ';
    content.appendChild(label);
    content.appendChild(document.createTextNode(message));

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'kb-alert-close';
    closeBtn.setAttribute('aria-label', 'Tutup pemberitahuan');
    closeBtn.textContent = '\u00D7';
    closeBtn.addEventListener('click', function () {
        alertEl.remove();
    });

    alertEl.appendChild(content);
    alertEl.appendChild(closeBtn);

    container.innerHTML = '';
    container.appendChild(alertEl);
    alertEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

/* Smart action dropdown dengan position fixed */
function toggleSmartActionDropdown(button, event, menuId) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }

    const menu = document.getElementById(menuId);
    if (!menu) return;

    if (activeDropdownMenu === menu && menu.style.display === 'block') {
        closeAllActionDropdowns();
        return;
    }

    closeAllActionDropdowns();

    menu.style.display = 'block';
    activeDropdownMenu = menu;
    activeTriggerButton = button;
    button.classList.add('active');
    button.setAttribute('aria-expanded', 'true');

    positionActionDropdown(button, menu);
}

function positionActionDropdown(button, menu) {
    if (!button || !menu) return;

    const rect = button.getBoundingClientRect();
    const menuWidth = menu.offsetWidth || 205;
    const menuHeight = menu.offsetHeight || 220;
    const viewportHeight = window.innerHeight;
    const viewportWidth = window.innerWidth;

    const spaceBelow = viewportHeight - rect.bottom;
    const spaceAbove = rect.top;

    if (spaceBelow < menuHeight + 8 && spaceAbove > spaceBelow) {
        menu.style.top = `${Math.max(10, rect.top - menuHeight - 4)}px`;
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
    document.querySelectorAll('.action-dropdown-menu').forEach(function (m) {
        m.style.display = 'none';
    });
    document.querySelectorAll('.btn-action-trigger').forEach(function (b) {
        b.classList.remove('active');
        b.setAttribute('aria-expanded', 'false');
    });
    activeDropdownMenu = null;
    activeTriggerButton = null;
}

/* Modal controller */
function openModal(modalId, triggerEl) {
    closeAllActionDropdowns();
    const modal = document.getElementById(modalId);
    if (!modal) return;

    if (triggerEl || document.activeElement) {
        lastFocusedElement = triggerEl || document.activeElement;
    }

    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';

    setTimeout(function () {
        const firstControl = modal.querySelector('input:not([type="hidden"]):not(:disabled), select:not(:disabled), textarea:not(:disabled), button.kb-btn-modal-danger, button.kb-btn-close-modal');
        if (firstControl) {
            firstControl.focus();
        }
    }, 40);
}

function closeModal(modalId, restoreFocus = true) {
    const modal = document.getElementById(modalId);
    if (!modal) return;

    Object.keys(coaComboboxes).forEach(function (prefix) {
        coaComboboxes[prefix].closeDropdown();
    });

    modal.style.display = 'none';

    const anyOpen = Array.from(document.querySelectorAll('.kb-modal-overlay')).some(function (el) {
        return el.style.display === 'flex';
    });
    if (!anyOpen) {
        document.body.style.overflow = '';
    }

    if (restoreFocus && lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
        lastFocusedElement.focus();
        lastFocusedElement = null;
    }
}

/* Searchable COA combobox untuk modal create dan edit */
function initCoaCombobox(prefix) {
    const wrapper = document.getElementById(`${prefix}_coa_combobox`);
    const searchInput = document.getElementById(`${prefix}_coa_search`);
    const hiddenInput = document.getElementById(`${prefix}_coa_id`);
    const clearBtn = document.getElementById(`${prefix}_coa_clear`);
    const dropdown = document.getElementById(`${prefix}_coa_dropdown`);
    const listEl = document.getElementById(`${prefix}_coa_list`);
    const statusBadge = document.getElementById(`${prefix}_coa_status`);

    if (!wrapper || !searchInput || !hiddenInput || !dropdown || !listEl) {
        return null;
    }

    const coaList = Array.isArray(getConfig().coaList) ? getConfig().coaList : [];
    let isOpen = false;
    let highlightedIndex = -1;
    let renderedOptions = [];

    function formatCoaLabel(coa) {
        return `[${coa.kode_akun}] ${coa.nama_akun}`;
    }

    function findCoaById(coaId) {
        if (!coaId) return null;
        const target = Number(coaId);
        return coaList.find(function (c) {
            return Number(c.coa_id) === target;
        }) || null;
    }

    function updateSelectionUi(coa) {
        if (coa) {
            hiddenInput.value = String(coa.coa_id);
            searchInput.value = formatCoaLabel(coa);
            if (clearBtn) clearBtn.classList.remove('is-hidden');
            if (statusBadge) {
                statusBadge.textContent = 'Terhubung';
                statusBadge.classList.add('is-selected');
            }
        } else {
            hiddenInput.value = '';
            searchInput.value = '';
            if (clearBtn) clearBtn.classList.add('is-hidden');
            if (statusBadge) {
                statusBadge.textContent = 'Opsional';
                statusBadge.classList.remove('is-selected');
            }
        }
    }

    function renderList(queryText) {
        const keyword = String(queryText || '').trim().toLowerCase();
        const selectedId = hiddenInput.value ? Number(hiddenInput.value) : null;

        const matches = coaList.filter(function (coa) {
            if (!keyword) return true;
            const hay = `${coa.kode_akun} ${coa.nama_akun} ${coa.kategori_akun || ''} ${coa.sub_kategori || ''}`.toLowerCase();
            return hay.includes(keyword);
        });

        const kasBankItems = matches.filter(function (c) { return Boolean(c.is_kas_bank); });
        const otherItems = matches.filter(function (c) { return !c.is_kas_bank; });

        listEl.innerHTML = '';
        renderedOptions = [];
        highlightedIndex = -1;

        if (matches.length === 0) {
            const emptyDiv = document.createElement('div');
            emptyDiv.className = 'kb-combobox-empty';
            emptyDiv.textContent = 'Akun COA tidak ditemukan untuk kata kunci tersebut.';
            listEl.appendChild(emptyDiv);
            return;
        }

        function appendGroup(title, items) {
            if (items.length === 0) return;

            const groupHeader = document.createElement('div');
            groupHeader.className = 'kb-combobox-group-label';
            groupHeader.textContent = title;
            listEl.appendChild(groupHeader);

            items.forEach(function (coa) {
                const optionIndex = renderedOptions.length;
                const isSelected = selectedId !== null && Number(coa.coa_id) === selectedId;

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'kb-combobox-option' + (isSelected ? ' is-selected' : '');
                btn.setAttribute('role', 'option');
                btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');

                const mainSpan = document.createElement('span');
                mainSpan.className = 'kb-combobox-opt-main';

                const codeSpan = document.createElement('span');
                codeSpan.className = 'kb-combobox-opt-code';
                codeSpan.textContent = coa.kode_akun;

                const nameSpan = document.createElement('span');
                nameSpan.className = 'kb-combobox-opt-name';
                nameSpan.textContent = coa.nama_akun;

                mainSpan.appendChild(codeSpan);
                mainSpan.appendChild(nameSpan);

                const catSpan = document.createElement('span');
                catSpan.className = 'kb-combobox-opt-cat';
                catSpan.textContent = coa.sub_kategori || coa.kategori_akun || '';

                btn.appendChild(mainSpan);
                btn.appendChild(catSpan);

                btn.addEventListener('mousedown', function (e) {
                    e.preventDefault();
                    selectCoa(coa);
                });

                btn.addEventListener('mouseenter', function () {
                    setHighlight(optionIndex);
                });

                listEl.appendChild(btn);
                renderedOptions.push({ button: btn, coa: coa });
            });
        }

        appendGroup('Akun Kas & Bank (Prioritas)', kasBankItems);
        appendGroup('Akun COA Lainnya', otherItems);
    }

    function setHighlight(index) {
        renderedOptions.forEach(function (item, idx) {
            if (idx === index) {
                item.button.classList.add('is-highlighted');
                item.button.scrollIntoView({ block: 'nearest' });
            } else {
                item.button.classList.remove('is-highlighted');
            }
        });
        highlightedIndex = index;
    }

    function openDropdown(queryOverride) {
        const selectedCoa = findCoaById(hiddenInput.value);
        const query = queryOverride !== undefined
            ? queryOverride
            : (selectedCoa && searchInput.value === formatCoaLabel(selectedCoa) ? '' : searchInput.value);

        renderList(query);
        dropdown.classList.remove('is-hidden');
        searchInput.setAttribute('aria-expanded', 'true');
        isOpen = true;
    }

    function closeDropdown() {
        if (!isOpen) return;
        dropdown.classList.add('is-hidden');
        searchInput.setAttribute('aria-expanded', 'false');
        isOpen = false;
        highlightedIndex = -1;
    }

    function selectCoa(coa) {
        updateSelectionUi(coa);
        closeDropdown();
    }

    searchInput.addEventListener('focus', function () {
        openDropdown();
    });

    searchInput.addEventListener('input', function () {
        const typed = searchInput.value.trim();
        if (typed === '') {
            hiddenInput.value = '';
            if (clearBtn) clearBtn.classList.add('is-hidden');
            if (statusBadge) {
                statusBadge.textContent = 'Opsional';
                statusBadge.classList.remove('is-selected');
            }
        }
        openDropdown(typed);
    });

    searchInput.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (!isOpen) {
                openDropdown();
                return;
            }
            if (renderedOptions.length > 0) {
                const next = highlightedIndex < renderedOptions.length - 1 ? highlightedIndex + 1 : 0;
                setHighlight(next);
            }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (!isOpen) {
                openDropdown();
                return;
            }
            if (renderedOptions.length > 0) {
                const prev = highlightedIndex > 0 ? highlightedIndex - 1 : renderedOptions.length - 1;
                setHighlight(prev);
            }
        } else if (e.key === 'Enter' && isOpen) {
            e.preventDefault();
            if (highlightedIndex >= 0 && renderedOptions[highlightedIndex]) {
                selectCoa(renderedOptions[highlightedIndex].coa);
            } else if (renderedOptions.length === 1) {
                selectCoa(renderedOptions[0].coa);
            }
        } else if (e.key === 'Escape' && isOpen) {
            e.preventDefault();
            e.stopPropagation();
            const currentCoa = findCoaById(hiddenInput.value);
            updateSelectionUi(currentCoa);
            closeDropdown();
        }
    });

    searchInput.addEventListener('blur', function () {
        setTimeout(function () {
            if (!wrapper.contains(document.activeElement)) {
                const currentCoa = findCoaById(hiddenInput.value);
                updateSelectionUi(currentCoa);
                closeDropdown();
            }
        }, 120);
    });

    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            updateSelectionUi(null);
            searchInput.focus();
            openDropdown('');
        });
    }

    const controller = {
        setValue: function (coaId) {
            updateSelectionUi(findCoaById(coaId));
            closeDropdown();
        },
        closeDropdown: closeDropdown,
        isDropdownOpen: function () {
            return isOpen;
        }
    };

    coaComboboxes[prefix] = controller;
    return controller;
}

function setCoaComboboxValue(prefix, coaId) {
    if (coaComboboxes[prefix]) {
        coaComboboxes[prefix].setValue(coaId);
    }
}

/* Toggle field perbankan berdasarkan tipe akun */
function toggleBankFields(tipe, prefix) {
    const bankSection = document.getElementById(`${prefix}_bank_section`);
    const bankNamaInput = document.getElementById(`${prefix}_bank_nama`);
    const noRekInput = document.getElementById(`${prefix}_nomor_rekening`);

    if (!bankSection) return;

    if (tipe === 'KAS') {
        bankSection.classList.add('is-hidden');
        if (bankNamaInput) bankNamaInput.value = 'TUNAI';
        if (noRekInput) noRekInput.value = '';
    } else {
        bankSection.classList.remove('is-hidden');
        if (bankNamaInput && bankNamaInput.value === 'TUNAI') {
            bankNamaInput.value = '';
        }
    }
}

function openCreateModal(triggerEl) {
    const tipeEl = document.getElementById('create_tipe_akun');
    if (tipeEl) {
        toggleBankFields(tipeEl.value, 'create');
    }
    const hiddenCoa = document.getElementById('create_coa_id');
    if (hiddenCoa) {
        setCoaComboboxValue('create', hiddenCoa.value || null);
    }
    openModal('modalCreateKasBank', triggerEl);
}

/* Modal detail rekening */
function openDetailModal(accountId, triggerEl) {
    const acc = getAccountById(accountId);
    if (!acc) {
        closeAllActionDropdowns();
        showPageAlert('danger', 'Data detail rekening tidak ditemukan. Muat ulang halaman lalu coba lagi.');
        return;
    }

    const titleEl = document.getElementById('modalDetailTitle');
    if (titleEl) titleEl.textContent = acc.nama_akun;

    const kodeBadge = document.getElementById('detail_kode_badge');
    if (kodeBadge) kodeBadge.textContent = acc.kode_akun || '-';

    const tipeBadge = document.getElementById('detail_tipe_badge');
    if (tipeBadge) {
        tipeBadge.textContent = acc.tipe_akun === 'KAS' ? 'Kas Tunai' : 'Rekening Bank';
        tipeBadge.className = 'kb-type-badge ' + (acc.tipe_akun === 'KAS' ? 'kb-type-kas' : 'kb-type-bank');
    }

    const saldoAwalEl = document.getElementById('detail_saldo_awal');
    if (saldoAwalEl) saldoAwalEl.textContent = formatRupiah(acc.saldo_awal);

    const saldoBerjalanEl = document.getElementById('detail_saldo_berjalan');
    if (saldoBerjalanEl) saldoBerjalanEl.textContent = formatRupiah(acc.saldo_berjalan);

    const stats = acc.stats || { total_mutasi: 0, total_masuk: 0, total_keluar: 0 };
    const totalMutasiEl = document.getElementById('detail_total_mutasi');
    if (totalMutasiEl) totalMutasiEl.textContent = `${stats.total_mutasi} Transaksi`;

    const mutasiFlowEl = document.getElementById('detail_mutasi_flow');
    if (mutasiFlowEl) {
        mutasiFlowEl.textContent = `+${formatRupiah(stats.total_masuk)} / -${formatRupiah(stats.total_keluar)}`;
    }

    const coaCard = document.getElementById('detail_coa_card');
    const coaCode = document.getElementById('detail_coa_code');
    const coaName = document.getElementById('detail_coa_name');
    const coaMeta = document.getElementById('detail_coa_meta');

    if (acc.coa) {
        if (coaCard) coaCard.classList.remove('is-unmapped');
        if (coaCode) coaCode.textContent = `[${acc.coa.kode_akun}]`;
        if (coaName) coaName.textContent = acc.coa.nama_akun;
        if (coaMeta) {
            const parts = [acc.coa.kategori_akun, acc.coa.sub_kategori].filter(Boolean);
            coaMeta.textContent = parts.join(' - ') || 'Terhubung ke jurnal BKM & BKK';
        }
    } else {
        if (coaCard) coaCard.classList.add('is-unmapped');
        if (coaCode) coaCode.textContent = `[${acc.effective_coa_kode || '1100'}]`;
        if (coaName) coaName.textContent = 'Belum dipetakan secara eksplisit';
        if (coaMeta) coaMeta.textContent = 'Menggunakan kode fallback otomatis';
    }

    const fieldMap = {
        detail_nama_akun: acc.nama_akun || '-',
        detail_bank_nama: acc.bank_nama || (acc.tipe_akun === 'KAS' ? 'TUNAI' : '-'),
        detail_nomor_rekening: acc.nomor_rekening || (acc.tipe_akun === 'KAS' ? 'Kas Tunai Operasional' : '-'),
        detail_atas_nama: acc.atas_nama || '-',
        detail_cabang: acc.cabang || '-',
        detail_updated_at: acc.updated_at_fmt || '-',
        detail_keterangan: acc.keterangan || '-'
    };

    Object.keys(fieldMap).forEach(function (id) {
        const el = document.getElementById(id);
        if (el) el.textContent = fieldMap[id];
    });

    const tbody = document.getElementById('detail_recent_mutasi_body');
    if (tbody) {
        tbody.innerHTML = '';
        const list = Array.isArray(acc.recent_mutasi) ? acc.recent_mutasi : [];

        if (list.length === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 4;
            td.className = 'kb-detail-empty';
            td.textContent = 'Belum ada mutasi tercatat pada rekening ini.';
            tr.appendChild(td);
            tbody.appendChild(tr);
        } else {
            list.forEach(function (m) {
                const tr = document.createElement('tr');

                const tdDate = document.createElement('td');
                tdDate.className = 'font-mono';
                tdDate.textContent = m.tgl_mutasi || '-';

                const tdRef = document.createElement('td');
                const refDiv = document.createElement('div');
                refDiv.className = 'kb-detail-mutasi-ref font-mono';
                refDiv.textContent = m.ref_no || '-';
                const ketDiv = document.createElement('div');
                ketDiv.className = 'kb-detail-mutasi-ket';
                ketDiv.textContent = m.keterangan || '-';
                tdRef.appendChild(refDiv);
                tdRef.appendChild(ketDiv);

                const tdArah = document.createElement('td');
                const pill = document.createElement('span');
                const isMasuk = m.tipe_mutasi === 'MASUK';
                pill.className = 'kb-mini-pill ' + (isMasuk ? 'kb-mini-pill--masuk' : 'kb-mini-pill--keluar');
                pill.textContent = isMasuk ? 'Masuk' : 'Keluar';
                tdArah.appendChild(pill);

                const tdNom = document.createElement('td');
                tdNom.className = 'text-right font-mono ' + (isMasuk ? 'is-surplus' : 'is-deficit');
                tdNom.textContent = (isMasuk ? '+' : '-') + formatRupiah(m.nominal);

                tr.appendChild(tdDate);
                tr.appendChild(tdRef);
                tr.appendChild(tdArah);
                tr.appendChild(tdNom);
                tbody.appendChild(tr);
            });
        }
    }

    const cfg = getConfig();
    const rkLink = document.getElementById('detail_link_rk');
    if (rkLink && cfg.rekeningKoranUrl) {
        rkLink.href = `${cfg.rekeningKoranUrl}?kas_bank_id=${encodeURIComponent(acc.kas_bank_id)}`;
    }

    const mutasiLink = document.getElementById('detail_link_mutasi');
    if (mutasiLink && cfg.mutasiUrl) {
        mutasiLink.href = `${cfg.mutasiUrl}?kas_bank_id=${encodeURIComponent(acc.kas_bank_id)}`;
    }

    const editBtn = document.getElementById('detail_btn_edit');
    if (editBtn) {
        editBtn.onclick = function () {
            closeModal('modalDetailKasBank', false);
            openEditModal(acc.kas_bank_id, triggerEl);
        };
    }

    openModal('modalDetailKasBank', triggerEl);
}

/* Modal edit rekening */
function openEditModal(accountIdOrEl, triggerEl) {
    const acc = getAccountById(accountIdOrEl);
    if (!acc) {
        closeAllActionDropdowns();
        showPageAlert('danger', 'Data rekening untuk diubah tidak ditemukan.');
        return;
    }

    const form = document.getElementById('formEditKasBank');
    if (!form) return;

    form.action = `${getBaseUrl()}/${acc.kas_bank_id}`;

    const codeEl = document.getElementById('edit_kode_akun_display');
    if (codeEl) codeEl.textContent = acc.kode_akun || '-';

    const tipeEl = document.getElementById('edit_tipe_akun_display');
    if (tipeEl) tipeEl.textContent = acc.tipe_akun === 'KAS' ? 'Kas Tunai' : 'Rekening Bank';

    const saldoEl = document.getElementById('edit_saldo_berjalan_display');
    if (saldoEl) saldoEl.textContent = formatRupiah(acc.saldo_berjalan || 0);

    const namaEl = document.getElementById('edit_nama_akun');
    if (namaEl) namaEl.value = acc.nama_akun || '';

    const bankEl = document.getElementById('edit_bank_nama');
    if (bankEl) bankEl.value = acc.bank_nama || '';

    const rekEl = document.getElementById('edit_nomor_rekening');
    if (rekEl) rekEl.value = acc.nomor_rekening || '';

    const anEl = document.getElementById('edit_atas_nama');
    if (anEl) anEl.value = acc.atas_nama || '';

    const cabEl = document.getElementById('edit_cabang');
    if (cabEl) cabEl.value = acc.cabang || '';

    const ketEl = document.getElementById('edit_keterangan');
    if (ketEl) ketEl.value = acc.keterangan || '';

    setCoaComboboxValue('edit', acc.coa_id || null);
    toggleBankFields(acc.tipe_akun, 'edit');
    openModal('modalEditKasBank', triggerEl);
}

/* Modal transfer dana */
function openTransferModal(selectedAsalId, triggerEl) {
    const selectAsal = document.getElementById('transfer_kas_asal_id');
    const selectTujuan = document.getElementById('transfer_kas_tujuan_id');
    const inputNominal = document.getElementById('transfer_nominal');
    const inputKet = document.getElementById('transfer_keterangan');

    if (selectAsal) {
        selectAsal.value = selectedAsalId ? String(selectedAsalId) : '';
    }
    if (selectTujuan && selectedAsalId && selectTujuan.value === String(selectedAsalId)) {
        selectTujuan.value = '';
    }
    if (inputNominal) inputNominal.value = '';
    if (inputKet) inputKet.value = '';

    updateTransferCalculation();
    openModal('modalTransferDana', triggerEl);
}

function updateTransferCalculation() {
    const selectAsal = document.getElementById('transfer_kas_asal_id');
    const selectTujuan = document.getElementById('transfer_kas_tujuan_id');
    const inputNominal = document.getElementById('transfer_nominal');
    const calcAsalSaldo = document.getElementById('calc_asal_saldo');
    const calcSisaSaldo = document.getElementById('calc_sisa_saldo');
    const btnSubmit = document.getElementById('btnSubmitTransfer');
    const warnBox = document.getElementById('transfer_warning_box');

    if (!selectAsal || !inputNominal) return;

    const asalVal = selectAsal.value;
    const tujuanVal = selectTujuan ? selectTujuan.value : '';
    const optAsal = selectAsal.options[selectAsal.selectedIndex];
    const optTujuan = selectTujuan ? selectTujuan.options[selectTujuan.selectedIndex] : null;
    const saldoAsal = optAsal ? parseFloat(optAsal.getAttribute('data-saldo') || 0) : 0;
    const coaAsal = optAsal ? (optAsal.getAttribute('data-coa') || '').trim() : '';
    const coaTujuan = optTujuan ? (optTujuan.getAttribute('data-coa') || '').trim() : '';
    const nominal = parseFloat(inputNominal.value || 0);

    const coaKreditEl = document.getElementById('transfer_coa_kredit');
    const coaDebetEl = document.getElementById('transfer_coa_debet');
    if (coaKreditEl) {
        if (!asalVal) {
            coaKreditEl.textContent = '-';
            coaKreditEl.className = 'kb-coa-preview-val font-mono';
        } else if (coaAsal) {
            coaKreditEl.textContent = coaAsal;
            coaKreditEl.className = 'kb-coa-preview-val font-mono';
        } else {
            coaKreditEl.textContent = 'COA belum terhubung';
            coaKreditEl.className = 'kb-coa-preview-val font-mono is-missing';
        }
    }
    if (coaDebetEl) {
        if (!tujuanVal) {
            coaDebetEl.textContent = '-';
            coaDebetEl.className = 'kb-coa-preview-val font-mono';
        } else if (coaTujuan) {
            coaDebetEl.textContent = coaTujuan;
            coaDebetEl.className = 'kb-coa-preview-val font-mono';
        } else {
            coaDebetEl.textContent = 'COA belum terhubung';
            coaDebetEl.className = 'kb-coa-preview-val font-mono is-missing';
        }
    }

    if (calcAsalSaldo) calcAsalSaldo.textContent = formatRupiah(saldoAsal);

    let warningMessage = '';
    let disableSubmit = false;

    if (asalVal && tujuanVal && asalVal === tujuanVal) {
        warningMessage = 'Rekening sumber dan rekening tujuan tidak boleh sama.';
        disableSubmit = true;
    }

    if (nominal > 0) {
        const sisa = saldoAsal - nominal;
        if (calcSisaSaldo) {
            calcSisaSaldo.textContent = formatRupiah(sisa);
            calcSisaSaldo.className = 'kb-calc-val font-mono ' + (sisa < 0 ? 'is-deficit' : 'is-surplus');
        }
        if (sisa < 0) {
            warningMessage = 'Nominal transfer melebihi saldo rekening sumber yang tersedia.';
            disableSubmit = true;
        }
    } else if (calcSisaSaldo) {
        calcSisaSaldo.textContent = formatRupiah(saldoAsal);
        calcSisaSaldo.className = 'kb-calc-val font-mono is-neutral';
    }

    if (warnBox) {
        if (warningMessage) {
            warnBox.textContent = warningMessage;
            warnBox.classList.remove('is-hidden');
        } else {
            warnBox.textContent = '';
            warnBox.classList.add('is-hidden');
        }
    }

    if (btnSubmit) {
        btnSubmit.disabled = disableSubmit;
    }
}

/* Modal penyesuaian saldo */
function openPenyesuaianModal(accountIdOrEl, triggerEl) {
    const acc = getAccountById(accountIdOrEl);
    if (!acc) {
        closeAllActionDropdowns();
        showPageAlert('danger', 'Data rekening untuk penyesuaian saldo tidak ditemukan.');
        return;
    }

    const idInput = document.getElementById('penyesuaian_kas_bank_id');
    if (idInput) idInput.value = acc.kas_bank_id;

    const namaText = document.getElementById('penyesuaian_nama_akun');
    if (namaText) namaText.textContent = `${acc.nama_akun} (${acc.kode_akun})`;

    const sistemInput = document.getElementById('penyesuaian_saldo_sistem');
    if (sistemInput) sistemInput.value = acc.saldo_berjalan;

    const dispText = document.getElementById('penyesuaian_saldo_sistem_disp');
    if (dispText) dispText.textContent = formatRupiah(acc.saldo_berjalan);

    const inputFisik = document.getElementById('penyesuaian_saldo_fisik');
    if (inputFisik) inputFisik.value = '';

    const inputKet = document.getElementById('penyesuaian_keterangan');
    if (inputKet) inputKet.value = '';

    updatePenyesuaianCalculation();
    openModal('modalPenyesuaianSaldo', triggerEl);
}

function updatePenyesuaianCalculation() {
    const saldoSistemEl = document.getElementById('penyesuaian_saldo_sistem');
    const inputFisik = document.getElementById('penyesuaian_saldo_fisik');
    const calcSelisih = document.getElementById('calc_selisih_saldo');
    const calcStatus = document.getElementById('calc_status_selisih');
    const btnSubmit = document.getElementById('btnSubmitPenyesuaian');

    if (!saldoSistemEl || !inputFisik) return;

    const saldoSistem = parseFloat(saldoSistemEl.value || 0);
    const valFisik = inputFisik.value.trim();

    if (valFisik === '') {
        if (calcSelisih) {
            calcSelisih.textContent = 'Rp 0';
            calcSelisih.className = 'kb-calc-val font-mono is-neutral';
        }
        if (calcStatus) {
            calcStatus.textContent = '-';
            calcStatus.className = 'kb-calc-status is-neutral';
        }
        if (btnSubmit) btnSubmit.disabled = true;
        return;
    }

    const saldoFisik = parseFloat(valFisik);
    const selisih = saldoFisik - saldoSistem;

    if (btnSubmit) {
        btnSubmit.disabled = (Number.isNaN(saldoFisik) || selisih === 0);
    }

    if (calcSelisih) {
        const sign = selisih > 0 ? '+' : (selisih < 0 ? '-' : '');
        calcSelisih.textContent = `${sign}${formatRupiah(Math.abs(selisih))}`;
        calcSelisih.className = 'kb-calc-val font-mono ' + (selisih > 0 ? 'is-surplus' : (selisih < 0 ? 'is-deficit' : 'is-neutral'));
    }

    if (calcStatus) {
        if (selisih > 0) {
            calcStatus.textContent = 'Surplus Kas (Mutasi Masuk)';
            calcStatus.className = 'kb-calc-status is-surplus';
        } else if (selisih < 0) {
            calcStatus.textContent = 'Defisit Kas (Mutasi Keluar)';
            calcStatus.className = 'kb-calc-status is-deficit';
        } else {
            calcStatus.textContent = 'Saldo fisik sama dengan catatan sistem';
            calcStatus.className = 'kb-calc-status is-neutral';
        }
    }
}

/* Modal hapus / nonaktifkan */
function openDeleteModal(accId, accKode, accNama, triggerEl) {
    const form = document.getElementById('formDeleteKasBank');
    if (!form) return;

    form.action = `${getBaseUrl()}/${accId}`;

    const kodeEl = document.getElementById('delete_kode_akun');
    if (kodeEl) kodeEl.textContent = accKode || '-';

    const namaEl = document.getElementById('delete_nama_akun');
    if (namaEl) namaEl.textContent = accNama || '-';

    openModal('modalDeleteKasBank', triggerEl);
}

/* Global listeners */
document.addEventListener('click', function (e) {
    if (e.target && e.target.classList.contains('kb-modal-overlay')) {
        closeModal(e.target.id);
    }
    if (!e.target.closest('.action-dropdown-menu') && !e.target.closest('.btn-action-trigger')) {
        closeAllActionDropdowns();
    }
});

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        const openCombobox = Object.values(coaComboboxes).find(function (cb) {
            return cb && cb.isDropdownOpen();
        });
        if (openCombobox) {
            openCombobox.closeDropdown();
            return;
        }

        document.querySelectorAll('.kb-modal-overlay').forEach(function (modal) {
            if (modal.style.display === 'flex') {
                closeModal(modal.id);
            }
        });
        closeAllActionDropdowns();
    }
});

window.addEventListener('scroll', function () {
    if (activeDropdownMenu && activeTriggerButton) {
        positionActionDropdown(activeTriggerButton, activeDropdownMenu);
    }
}, true);

window.addEventListener('resize', closeAllActionDropdowns);

document.addEventListener('DOMContentLoaded', function () {
    initCoaCombobox('create');
    initCoaCombobox('edit');

    const createTipe = document.getElementById('create_tipe_akun');
    if (createTipe) {
        createTipe.addEventListener('change', function () {
            toggleBankFields(this.value, 'create');
        });
        toggleBankFields(createTipe.value, 'create');
    }

    const oldCreateCoaId = getConfig().oldCreateCoaId;
    if (oldCreateCoaId) {
        setCoaComboboxValue('create', oldCreateCoaId);
    }

    const selectAsal = document.getElementById('transfer_kas_asal_id');
    const selectTujuan = document.getElementById('transfer_kas_tujuan_id');
    const inputNominal = document.getElementById('transfer_nominal');
    if (selectAsal) selectAsal.addEventListener('change', updateTransferCalculation);
    if (selectTujuan) selectTujuan.addEventListener('change', updateTransferCalculation);
    if (inputNominal) inputNominal.addEventListener('input', updateTransferCalculation);

    const inputFisik = document.getElementById('penyesuaian_saldo_fisik');
    if (inputFisik) inputFisik.addEventListener('input', updatePenyesuaianCalculation);
});

window.toggleSmartActionDropdown = toggleSmartActionDropdown;
window.closeAllActionDropdowns = closeAllActionDropdowns;
window.openModal = openModal;
window.closeModal = closeModal;
window.openCreateModal = openCreateModal;
window.openDetailModal = openDetailModal;
window.openEditModal = openEditModal;
window.openModalEdit = openEditModal;
window.openTransferModal = openTransferModal;
window.openPenyesuaianModal = openPenyesuaianModal;
window.openModalPenyesuaian = openPenyesuaianModal;
window.openDeleteModal = openDeleteModal;
window.openModalDelete = openDeleteModal;
window.formatRupiah = formatRupiah;
