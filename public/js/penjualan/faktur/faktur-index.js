/**
 * FAKTUR PENJUALAN - INDEX JAVASCRIPT
 * PT Mirasa Food Industry
 */

var fkActiveDropdownMenu = null;

function closeAllActionDropdowns() {
    document.querySelectorAll('.action-dropdown-menu').forEach(function (menu) {
        menu.style.display = 'none';
    });
    fkActiveDropdownMenu = null;
}
window.closeAllActionDropdowns = closeAllActionDropdowns;

/**
 * Smart Action Dropdown dengan posisi fixed agar tidak terpotong overflow scroll tabel.
 * Standar wajib AGENTS.md ERP Mirasa.
 */
function toggleSmartActionDropdown(triggerBtn, event, menuId) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }

    const menu = document.getElementById(menuId);
    if (!menu) return;

    // Jika menu yang sama sedang terbuka, tutup
    if (fkActiveDropdownMenu === menu) {
        menu.style.display = 'none';
        fkActiveDropdownMenu = null;
        return;
    }

    // Tutup menu lain jika ada
    if (fkActiveDropdownMenu) {
        fkActiveDropdownMenu.style.display = 'none';
    }

    // Hitung posisi trigger button terhadap viewport
    const rect = triggerBtn.getBoundingClientRect();
    const menuWidth = 190;
    
    // Tampilkan sementara untuk mendapatkan tinggi aktual
    menu.style.visibility = 'hidden';
    menu.style.display = 'block';
    const menuHeight = menu.offsetHeight || 120;
    menu.style.visibility = 'visible';

    let top = rect.bottom + 4;
    let left = rect.right - menuWidth;

    // Jika melebihi batas bawah layar, munculkan ke atas tombol
    if (top + menuHeight > window.innerHeight) {
        top = Math.max(10, rect.top - menuHeight - 4);
    }

    // Pastikan tidak keluar batas kiri layar
    if (left < 10) {
        left = 10;
    }

    menu.style.position = 'fixed';
    menu.style.top = top + 'px';
    menu.style.left = left + 'px';
    menu.style.display = 'block';

    fkActiveDropdownMenu = menu;
}

// Tutup dropdown jika klik di luar atau saat window discroll
document.addEventListener('click', function (e) {
    if (fkActiveDropdownMenu && !fkActiveDropdownMenu.contains(e.target)) {
        fkActiveDropdownMenu.style.display = 'none';
        fkActiveDropdownMenu = null;
    }
});

window.addEventListener('scroll', function () {
    if (fkActiveDropdownMenu) {
        fkActiveDropdownMenu.style.display = 'none';
        fkActiveDropdownMenu = null;
    }
}, true);

/**
 * Modal Void Faktur Penjualan (Bahaya / Critical Action)
 */
function openVoidModal(fakturId, fakturNo) {
    const modal = document.getElementById('modalVoidFaktur');
    const form = document.getElementById('formVoidFaktur');
    const labelFakturNo = document.getElementById('voidFakturNoText');

    if (modal && form) {
        form.action = `/penjualan/faktur/${fakturId}/void`;
        if (labelFakturNo) {
            labelFakturNo.textContent = fakturNo;
        }
        modal.classList.add('active');
    }
}

function closeVoidModal() {
    const modal = document.getElementById('modalVoidFaktur');
    if (modal) {
        modal.classList.remove('active');
    }
}

/**
 * Modal Catat Pembayaran Faktur Penjualan (BKM Terpusat)
 */
let currentFakturSisaPiutang = 0;

function openFakturPaymentModal(fakturId, fakturNo, customerNm, totalTagihan, sisaPiutang) {
    const modal = document.getElementById('modalRecordFakturPayment');
    const form = document.getElementById('formRecordFakturPayment');
    const textFakturNo = document.getElementById('fkModalFakturNoText');
    const textCust = document.getElementById('fkModalCustomerNmText');
    const textTotal = document.getElementById('fkModalTotalTagihanText');
    const textSisa = document.getElementById('fkModalSisaPiutangText');
    const inputNominal = document.getElementById('fkModalNominalInput');
    const inputPenyetor = document.getElementById('fkModalPenyetorInput');
    const inputCatatan = document.getElementById('fkModalCatatanInput');
    const btnSetFull = document.getElementById('fkBtnSetFullPayment');

    if (!modal || !form) return;

    currentFakturSisaPiutang = parseFloat(sisaPiutang) || 0;

    form.action = `/penjualan/faktur/${fakturId}/record-payment`;
    if (textFakturNo) textFakturNo.textContent = fakturNo;
    if (textCust) textCust.textContent = customerNm || 'Pelanggan Umum';
    if (textTotal) textTotal.textContent = 'Rp ' + (parseFloat(totalTagihan) || 0).toLocaleString('id-ID');
    if (textSisa) textSisa.textContent = 'Rp ' + currentFakturSisaPiutang.toLocaleString('id-ID');
    
    if (inputNominal) {
        inputNominal.value = currentFakturSisaPiutang;
        inputNominal.max = currentFakturSisaPiutang;
    }

    if (btnSetFull) {
        btnSetFull.textContent = 'Set Bayar Penuh (Rp ' + currentFakturSisaPiutang.toLocaleString('id-ID') + ')';
    }

    if (inputPenyetor) inputPenyetor.value = customerNm || '';
    if (inputCatatan) inputCatatan.value = `Pelunasan Faktur ${fakturNo} - ${customerNm || ''}`;

    modal.style.display = 'flex';
}

function closeFakturPaymentModal() {
    const modal = document.getElementById('modalRecordFakturPayment');
    if (modal) modal.style.display = 'none';
}

function fillFakturFullPayment() {
    const inputNominal = document.getElementById('fkModalNominalInput');
    if (inputNominal && currentFakturSisaPiutang > 0) {
        inputNominal.value = currentFakturSisaPiutang;
    }
}

// Tutup modal jika klik di latar belakang
window.addEventListener('click', function(e) {
    const modalPayment = document.getElementById('modalRecordFakturPayment');
    if (e.target === modalPayment) {
        closeFakturPaymentModal();
    }
});

// =========================================================================
// SMART LIVE SEARCH & AUTO-FILTER FAKTUR PENJUALAN (TANPA TOMBOL FILTER)
// =========================================================================
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('fkFilterForm');
    const tableCard = document.getElementById('fkTableCardContainer');
    const tabInput = document.getElementById('fkActiveTabInput');
    const tabBtnBelumLunas = document.getElementById('fkTabBtnBelumLunas');
    const tabBtnTakTertagih = document.getElementById('fkTabBtnTakTertagih');
    const tabBtnSemua = document.getElementById('fkTabBtnSemua');
    const statusFilterWrap = document.getElementById('fkStatusFilterWrap');
    const searchInput = document.getElementById('search');
    const statusSelect = document.getElementById('status');
    const dateFrom = document.getElementById('date_from');
    const dateTo = document.getElementById('date_to');
    const resetBtn = document.getElementById('btnResetFkFilter');

    if (!form || !tableCard) return;

    let debounceTimer = null;
    let activeController = null;

    const updateTabVisuals = (tabName) => {
        if (tabBtnBelumLunas) {
            tabBtnBelumLunas.classList.toggle('active', tabName === 'belum_lunas');
        }
        if (tabBtnTakTertagih) {
            tabBtnTakTertagih.classList.toggle('active', tabName === 'tak_tertagih');
        }
        if (tabBtnSemua) {
            tabBtnSemua.classList.toggle('active', tabName === 'semua');
        }
        if (statusFilterWrap) {
            statusFilterWrap.style.display = tabName === 'semua' ? '' : 'none';
        }
    };

    const runFilter = () => {
        if (activeController) activeController.abort();
        activeController = new AbortController();

        const currentTab = tabInput ? tabInput.value : 'semua';
        const params = new URLSearchParams();
        const currentPerPage = new URLSearchParams(window.location.search).get('per_page');
        if (currentPerPage) params.set('per_page', currentPerPage);
        if (currentTab) params.set('tab', currentTab);
        if (searchInput && searchInput.value.trim()) params.set('search', searchInput.value.trim());
        if (currentTab === 'semua' && statusSelect && statusSelect.value) params.set('status', statusSelect.value);
        if (dateFrom && dateFrom.value) params.set('date_from', dateFrom.value);
        if (dateTo && dateTo.value) params.set('date_to', dateTo.value);

        const baseUrl = form.getAttribute('action') || window.location.pathname;
        const targetUrl = params.toString() ? `${baseUrl}?${params.toString()}` : baseUrl;

        tableCard.style.opacity = '0.55';
        tableCard.style.transition = 'opacity 0.15s ease';

        fetch(targetUrl, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            signal: activeController.signal
        })
            .then(res => res.text())
            .then(html => {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const newCard = doc.getElementById('fkTableCardContainer');
                if (newCard) {
                    tableCard.innerHTML = newCard.innerHTML;
                }
                const newTotal = doc.getElementById('fkTotalCountValue');
                const currTotal = document.getElementById('fkTotalCountValue');
                if (newTotal && currTotal) {
                    currTotal.textContent = newTotal.textContent;
                }
                window.history.replaceState({}, '', targetUrl);
            })
            .catch(err => {
                if (err.name !== 'AbortError') console.error('Faktur live filter error:', err);
            })
            .finally(() => {
                tableCard.style.opacity = '1';
            });
    };

    window.switchFakturTab = function (tabName) {
        if (!tabInput) return;
        tabInput.value = tabName;
        if (tabName !== 'semua' && statusSelect) {
            statusSelect.value = '';
        }
        updateTabVisuals(tabName);
        clearTimeout(debounceTimer);
        runFilter();
    };

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(runFilter, 250);
        });
    }

    [statusSelect, dateFrom, dateTo].forEach(el => {
        if (el) {
            el.addEventListener('change', () => {
                clearTimeout(debounceTimer);
                runFilter();
            });
        }
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            if (searchInput) searchInput.value = '';
            if (statusSelect) statusSelect.value = '';
            if (dateFrom) dateFrom.value = '';
            if (dateTo) dateTo.value = '';
            clearTimeout(debounceTimer);
            runFilter();
        });
    }
});
