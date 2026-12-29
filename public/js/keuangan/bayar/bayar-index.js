/**
 * JavaScript Riwayat Pembayaran Hutang / BKK - ERP PT Mirasa
 * Sesuai Standar AGENTS.md (Smart Action Dropdown dengan position: fixed & Auto-Filter)
 */

let activeDropdownMenu = null;
let lastVoidBayarTriggerEl = null;
let lastBatalPengajuanTriggerEl = null;
let lastDetailPengajuanTriggerEl = null;

document.addEventListener('DOMContentLoaded', function () {
    initModeTabs();
    initOpenQueueAutoFilter();
    initAutoFilters();
    initPaginationControls();
    initRowDoubleClick();

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.btn-action-trigger') && !e.target.closest('.action-dropdown-menu')) {
            closeAllActionDropdowns();
        }

        const modal = document.getElementById('modalVoidBayar');
        if (modal && modal.style.display === 'flex' && e.target === modal) {
            closeModalVoid();
        }

        const modalPengajuan = document.getElementById('modalDetailPengajuanBayar');
        if (modalPengajuan && modalPengajuan.style.display === 'flex' && e.target === modalPengajuan) {
            closeDetailPengajuanModal();
        }

        const modalBatal = document.getElementById('modalBatalPengajuan');
        if (modalBatal && modalBatal.style.display === 'flex' && e.target === modalBatal) {
            closeModalBatalPengajuan();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeAllActionDropdowns();
            const modal = document.getElementById('modalVoidBayar');
            if (modal && modal.style.display === 'flex') {
                closeModalVoid();
            }
            const modalPengajuan = document.getElementById('modalDetailPengajuanBayar');
            if (modalPengajuan && modalPengajuan.style.display === 'flex') {
                closeDetailPengajuanModal();
            }
            const modalBatal = document.getElementById('modalBatalPengajuan');
            if (modalBatal && modalBatal.style.display === 'flex') {
                closeModalBatalPengajuan();
            }
        }
    });

    window.addEventListener('scroll', closeAllActionDropdowns, true);
});

function initRowDoubleClick() {
    document.addEventListener('dblclick', function (e) {
        if (e.target.closest('a, button, input, select, textarea, label, .action-dropdown-menu, .btn-action-trigger')) {
            return;
        }

        const pengajuanRow = e.target.closest('tr.row-pengajuan-clickable[data-pengajuan]');
        if (pengajuanRow) {
            const raw = pengajuanRow.getAttribute('data-pengajuan');
            if (raw) {
                try {
                    openDetailPengajuanModal(JSON.parse(raw));
                } catch (err) {
                    // abaikan jika JSON tidak valid
                }
            }
            return;
        }

        const row = e.target.closest('tr.row-clickable[data-href]');
        if (!row) return;

        const href = row.getAttribute('data-href');
        if (href) {
            window.location.href = href;
        }
    });
}

function initModeTabs() {
    const tabsContainer = document.getElementById('hutangModeTabs');
    const openPane = document.getElementById('hutangOpenPane');
    const riwayatPane = document.getElementById('hutangRiwayatPane');
    if (!tabsContainer || !openPane || !riwayatPane) return;

    tabsContainer.addEventListener('click', function (e) {
        const tabBtn = e.target.closest('.erp-mode-tab');
        if (!tabBtn) return;

        const targetTab = tabBtn.getAttribute('data-tab');
        if (!targetTab) return;

        const isOpen = targetTab === 'open';
        tabsContainer.querySelectorAll('.erp-mode-tab').forEach(function (btn) {
            const active = btn.getAttribute('data-tab') === targetTab;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        });

        openPane.classList.toggle('is-active', isOpen);
        openPane.hidden = !isOpen;

        riwayatPane.classList.toggle('is-active', !isOpen);
        riwayatPane.hidden = isOpen;

        if (window.history && typeof window.history.replaceState === 'function') {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', isOpen ? 'open' : 'riwayat');
            window.history.replaceState({}, '', url.toString());
        }
    });
}

function initOpenQueueAutoFilter() {
    const form = document.getElementById('formOpenHutangFilter');
    if (!form) return;

    const resetOpenPageAndSubmit = function () {
        const pageInput = form.querySelector('input[name="open_page"]');
        if (pageInput) {
            pageInput.value = '1';
        }
        form.submit();
    };

    const searchInput = document.getElementById('openSearchInput');
    if (searchInput) {
        let searchTimer = null;
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(resetOpenPageAndSubmit, 400);
        });
    }

    form.querySelectorAll('select').forEach(function (selectEl) {
        selectEl.addEventListener('change', resetOpenPageAndSubmit);
    });
}

function bindPaginationControlGroup(perPageId, jumpInputId, perPageParam, pageParam, tabName) {
    const perPageSelect = document.getElementById(perPageId);
    if (perPageSelect) {
        perPageSelect.addEventListener('change', function () {
            const url = new URL(window.location.href);
            url.searchParams.set(perPageParam, this.value);
            url.searchParams.set(pageParam, '1');
            url.searchParams.set('tab', tabName);
            window.location.href = url.toString();
        });
    }

    const jumpInput = document.getElementById(jumpInputId);
    if (jumpInput) {
        const navigateToPage = function () {
            const lastPage = parseInt(jumpInput.getAttribute('data-last-page') || '1', 10);
            let targetPage = parseInt(jumpInput.value || '1', 10);
            if (isNaN(targetPage) || targetPage < 1) targetPage = 1;
            if (targetPage > lastPage) targetPage = lastPage;

            const url = new URL(window.location.href);
            url.searchParams.set(pageParam, String(targetPage));
            url.searchParams.set('tab', tabName);
            window.location.href = url.toString();
        };

        jumpInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                navigateToPage();
            }
        });

        jumpInput.addEventListener('change', navigateToPage);
    }
}

function initPaginationControls() {
    bindPaginationControlGroup('bayarHutangPerPageSelect', 'bayarHutangJumpPageInput', 'per_page', 'page', 'riwayat');
    bindPaginationControlGroup('openHutangPerPageSelect', 'openHutangJumpPageInput', 'open_per_page', 'open_page', 'open');
}

function initAutoFilters() {
    const form = document.getElementById('formBayarFilter');
    if (!form) return;

    const searchInput = document.getElementById('bayarSearch');
    let searchTimer = null;

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                form.submit();
            }, 400);
        });
    }

    const autoSubmitIds = [
        'bayarSupplier',
        'bayarKasBank',
        'bayarMetode',
        'bayarTglMulai',
        'bayarTglSelesai'
    ];

    autoSubmitIds.forEach(function (id) {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('change', function () {
                form.submit();
            });
        }
    });
}

window.switchStatusFilter = function (status) {
    const inputStatus = document.getElementById('inputFilterStatusCd');
    const form = document.getElementById('formBayarFilter');
    if (inputStatus && form) {
        inputStatus.value = status;
        form.submit();
    }
};

window.toggleSmartActionDropdown = function (button, event, menuId) {
    event.stopPropagation();
    event.preventDefault();

    const menu = document.getElementById(menuId);
    if (!menu) return;

    if (activeDropdownMenu && activeDropdownMenu === menu) {
        closeAllActionDropdowns();
        return;
    }

    closeAllActionDropdowns();

    const rect = button.getBoundingClientRect();
    menu.style.display = 'block';
    menu.style.position = 'fixed';

    const menuWidth = 180;
    const menuHeight = menu.offsetHeight || 100;
    const windowHeight = window.innerHeight;

    let top = rect.bottom + 4;
    let left = rect.right - menuWidth;

    if (top + menuHeight > windowHeight - 10) {
        top = rect.top - menuHeight - 4;
    }

    if (left < 10) {
        left = 10;
    }

    menu.style.top = `${top}px`;
    menu.style.left = `${left}px`;

    activeDropdownMenu = menu;
};

function closeAllActionDropdowns() {
    document.querySelectorAll('.action-dropdown-menu').forEach(m => {
        m.style.display = 'none';
    });
    activeDropdownMenu = null;
}

window.openModalVoid = function (bayarId, bayarNo, totalRupiah) {
    closeAllActionDropdowns();
    lastVoidBayarTriggerEl = document.activeElement;

    const modal = document.getElementById('modalVoidBayar');
    const form = document.getElementById('formVoidBayar');
    const noEl = document.getElementById('voidBayarNoText');
    const nominalEl = document.getElementById('voidNominalText');
    const alasanInput = document.getElementById('inputAlasanVoidBayar');

    if (!modal || !form) return;

    form.action = `${window.appConfig.baseUrl}/keuangan/bayar/${bayarId}/void`;
    if (noEl) noEl.textContent = bayarNo;
    if (nominalEl) nominalEl.textContent = totalRupiah;
    if (alasanInput) alasanInput.value = '';

    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';

    if (alasanInput) {
        setTimeout(() => alasanInput.focus(), 50);
    }
};

window.closeModalVoid = function () {
    const modal = document.getElementById('modalVoidBayar');
    if (!modal) return;
    modal.style.display = 'none';
    document.body.style.overflow = '';

    if (lastVoidBayarTriggerEl && typeof lastVoidBayarTriggerEl.focus === 'function') {
        lastVoidBayarTriggerEl.focus();
        lastVoidBayarTriggerEl = null;
    }
};

function formatRupiahModal(nominal) {
    const num = Number(nominal) || 0;
    const prefix = num < 0 ? '-Rp ' : 'Rp ';
    return prefix + new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(Math.abs(Math.round(num)));
}

window.openDetailPengajuanFromRow = function (el, event) {
    if (event) {
        event.stopPropagation();
    }
    const row = el ? el.closest('tr[data-pengajuan]') : null;
    if (!row) return;

    const raw = row.getAttribute('data-pengajuan');
    if (!raw) return;

    try {
        const data = JSON.parse(raw);
        openDetailPengajuanModal(data);
    } catch (err) {
        // abaikan jika JSON tidak valid
    }
};

window.openDetailPengajuanModal = function (data) {
    closeAllActionDropdowns();
    lastDetailPengajuanTriggerEl = document.activeElement;

    const modal = document.getElementById('modalDetailPengajuanBayar');
    if (!modal || !data) return;

    const isDitolak = String(data.status || '').toUpperCase() === 'DITOLAK';

    const headerEl = document.getElementById('detailPengajuanHeader');
    if (headerEl) {
        headerEl.classList.toggle('is-rejected', isDitolak);
        headerEl.classList.toggle('is-pending', !isDitolak);
    }

    const noEl = document.getElementById('detailPengajuanNoText');
    if (noEl) {
        noEl.textContent = `PENGAJUAN #${data.pengajuan_id || '-'}`;
    }

    const badgeEl = document.getElementById('detailPengajuanStatusBadge');
    const badgeTextEl = document.getElementById('detailPengajuanStatusText');
    if (badgeEl) {
        badgeEl.classList.remove('pill-status-void', 'pill-status-pending');
        badgeEl.classList.add(isDitolak ? 'pill-status-void' : 'pill-status-pending');
    }
    if (badgeTextEl) {
        badgeTextEl.textContent = isDitolak ? 'Ditolak' : 'Menunggu Approval';
    }

    const rejectBox = document.getElementById('detailPengajuanRejectBox');
    if (rejectBox) {
        rejectBox.style.display = isDitolak ? 'block' : 'none';
    }
    if (isDitolak) {
        const alasanEl = document.getElementById('detailPengajuanAlasanTolak');
        const pemrosesEl = document.getElementById('detailPengajuanPemroses');
        const diprosesPadaEl = document.getElementById('detailPengajuanDiprosesPada');
        if (alasanEl) {
            alasanEl.textContent = data.alasan_tolak && String(data.alasan_tolak).trim() !== ''
                ? data.alasan_tolak
                : 'Tidak ada catatan alasan penolakan.';
        }
        if (pemrosesEl) {
            pemrosesEl.textContent = data.pemroses_nama || '-';
        }
        if (diprosesPadaEl) {
            diprosesPadaEl.textContent = data.diproses_pada || '-';
        }
    }

    const setText = function (id, value) {
        const el = document.getElementById(id);
        if (el) el.textContent = value;
    };

    setText('detailPengajuanPengaju', data.pengaju_nama || '-');
    setText('detailPengajuanTglPengajuan', data.tgl_pengajuan || '-');
    setText('detailPengajuanSupplier', data.supplier_nama || '-');
    setText('detailPengajuanTglBayar', data.tgl_bayar || '-');

    const kasMetode = [data.kas_bank_nama || '-', data.metode_bayar || ''].filter(Boolean).join(' • ');
    setText('detailPengajuanKasMetode', kasMetode);
    setText('detailPengajuanNoRef', data.no_referensi_bank && String(data.no_referensi_bank).trim() !== '' ? data.no_referensi_bank : '-');
    setText('detailPengajuanCatatan', data.catatan && String(data.catatan).trim() !== '' ? data.catatan : '-');
    setText('detailPengajuanTotalBayar', formatRupiahModal(data.total_bayar));

    const biayaAdmin = Number(data.biaya_admin_bank) || 0;
    const potongan = Number(data.potongan_pelunasan) || 0;
    const selisih = Number(data.selisih_pembulatan) || 0;
    const hasAdjustments = biayaAdmin !== 0 || potongan !== 0 || selisih !== 0;

    const adjWrap = document.getElementById('detailPengajuanAdjustmentsWrap');
    if (adjWrap) adjWrap.style.display = hasAdjustments ? 'block' : 'none';

    const toggleAdjRow = function (rowId, valId, val) {
        const rowEl = document.getElementById(rowId);
        if (!rowEl) return;
        rowEl.style.display = val !== 0 ? 'flex' : 'none';
        if (val !== 0) {
            setText(valId, formatRupiahModal(val));
        }
    };

    toggleAdjRow('detailAdjBiayaAdminRow', 'detailAdjBiayaAdminVal', biayaAdmin);
    toggleAdjRow('detailAdjPotonganRow', 'detailAdjPotonganVal', potongan);
    toggleAdjRow('detailAdjSelisihRow', 'detailAdjSelisihVal', selisih);

    const allocations = Array.isArray(data.allocations) ? data.allocations : [];
    setText('detailPengajuanAllocCount', String(allocations.length));

    const tbody = document.getElementById('detailPengajuanAllocBody');
    if (tbody) {
        tbody.textContent = '';
        if (allocations.length === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 2;
            td.className = 'pengajuan-alloc-empty';
            td.textContent = 'Tidak ada data alokasi tagihan.';
            tr.appendChild(td);
            tbody.appendChild(tr);
        } else {
            allocations.forEach(function (item) {
                const tr = document.createElement('tr');

                const tdNo = document.createElement('td');
                tdNo.className = 'pengajuan-mono';
                tdNo.textContent = item.hutang_no || '-';

                const tdNom = document.createElement('td');
                tdNom.className = 'col-right pengajuan-alloc-nom';
                tdNom.textContent = formatRupiahModal(item.nominal_bayar);

                tr.appendChild(tdNo);
                tr.appendChild(tdNom);
                tbody.appendChild(tr);
            });
        }
    }

    const btnAjukanUlang = document.getElementById('btnAjukanUlangPengajuan');
    if (btnAjukanUlang) {
        if (isDitolak && data.ajukan_ulang_url) {
            btnAjukanUlang.setAttribute('href', data.ajukan_ulang_url);
            btnAjukanUlang.style.display = 'inline-flex';
        } else {
            btnAjukanUlang.setAttribute('href', '#');
            btnAjukanUlang.style.display = 'none';
        }
    }

    const btnEditPengajuan = document.getElementById('btnEditPengajuanModal');
    if (btnEditPengajuan) {
        if (!isDitolak && data.edit_url) {
            btnEditPengajuan.setAttribute('href', data.edit_url);
            btnEditPengajuan.style.display = 'inline-flex';
        } else {
            btnEditPengajuan.setAttribute('href', '#');
            btnEditPengajuan.style.display = 'none';
        }
    }

    const btnBatalPengajuan = document.getElementById('btnBatalPengajuanModal');
    if (btnBatalPengajuan) {
        if (!isDitolak && data.can_batal) {
            btnBatalPengajuan.style.display = 'inline-flex';
            btnBatalPengajuan.onclick = function () {
                closeDetailPengajuanModal();
                openModalBatalPengajuan(
                    data.pengajuan_id,
                    data.total_bayar_formatted || formatRupiahModal(data.total_bayar),
                    data.supplier_short_nama || data.supplier_nama || '-'
                );
            };
        } else {
            btnBatalPengajuan.style.display = 'none';
            btnBatalPengajuan.onclick = null;
        }
    }

    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
};

window.openModalBatalPengajuan = function (pengajuanId, totalRupiah, supplierNama) {
    closeAllActionDropdowns();
    lastBatalPengajuanTriggerEl = document.activeElement;

    const modal = document.getElementById('modalBatalPengajuan');
    const form = document.getElementById('formBatalPengajuan');
    const noEl = document.getElementById('batalPengajuanNoText');
    const suppEl = document.getElementById('batalPengajuanSupplierText');
    const nominalEl = document.getElementById('batalPengajuanNominalText');
    const alasanInput = document.getElementById('inputAlasanBatalPengajuan');

    if (!modal || !form) return;

    form.action = `${window.appConfig.baseUrl}/keuangan/bayar/pengajuan/${pengajuanId}/batal`;
    if (noEl) noEl.textContent = `PENGAJUAN #${pengajuanId}`;
    if (suppEl) suppEl.textContent = supplierNama || '-';
    if (nominalEl) nominalEl.textContent = totalRupiah || 'Rp 0';
    if (alasanInput) alasanInput.value = '';

    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';

    if (alasanInput) {
        setTimeout(() => alasanInput.focus(), 50);
    }
};

window.closeModalBatalPengajuan = function () {
    const modal = document.getElementById('modalBatalPengajuan');
    if (!modal) return;
    modal.style.display = 'none';
    document.body.style.overflow = '';

    if (lastBatalPengajuanTriggerEl && typeof lastBatalPengajuanTriggerEl.focus === 'function') {
        lastBatalPengajuanTriggerEl.focus();
        lastBatalPengajuanTriggerEl = null;
    }
};

window.closeDetailPengajuanModal = function () {
    const modal = document.getElementById('modalDetailPengajuanBayar');
    if (!modal) return;
    modal.style.display = 'none';
    document.body.style.overflow = '';

    if (lastDetailPengajuanTriggerEl && typeof lastDetailPengajuanTriggerEl.focus === 'function') {
        lastDetailPengajuanTriggerEl.focus();
        lastDetailPengajuanTriggerEl = null;
    }
};
