/**
 * ==============================================================
 * PENGELUARAN BARANG / SURAT JALAN - INDEX JAVASCRIPT
 * PT Mirasa Food Industry (Cap Payung)
 * ==============================================================
 */

// Toggle Smart Action Dropdown (AGENTS.md Standard)
window.toggleSmartActionDropdown = function(button, event, menuId) {
    if (event) {
        event.stopPropagation();
    }

    const targetMenu = document.getElementById(menuId);
    if (!targetMenu) return;

    const isCurrentlyShown = targetMenu.classList.contains('show');

    // Close all other dropdowns
    document.querySelectorAll('.action-dropdown-menu').forEach(m => {
        m.classList.remove('show');
    });

    if (!isCurrentlyShown) {
        const rect = button.getBoundingClientRect();
        targetMenu.style.position = 'fixed';
        targetMenu.style.top = (rect.bottom + 4) + 'px';
        
        // Align right
        const menuWidth = 190;
        let leftPos = rect.right - menuWidth;
        if (leftPos < 10) leftPos = 10;
        targetMenu.style.left = leftPos + 'px';

        targetMenu.classList.add('show');
    }
};

// Global click to close dropdowns
document.addEventListener('click', function(e) {
    if (!e.target.closest('.action-dropdown-menu') && !e.target.closest('.btn-action-trigger')) {
        document.querySelectorAll('.action-dropdown-menu').forEach(m => {
            m.classList.remove('show');
        });
    }
});

// Close dropdowns on table scroll
window.addEventListener('scroll', function() {
    document.querySelectorAll('.action-dropdown-menu').forEach(m => {
        m.classList.remove('show');
    });
}, true);

// Open Modal Void Surat Jalan
window.openVoidModal = function(pengeluaranId, pengeluaranNo) {
    const modal = document.getElementById('modalVoidPengeluaran');
    if (!modal) return;

    const form = document.getElementById('formVoidPengeluaran');
    if (form) {
        form.action = `/penjualan/pengeluaran/${pengeluaranId}/void`;
    }

    const noSpan = document.getElementById('voidSuratJalanNoSpan');
    if (noSpan) {
        noSpan.textContent = pengeluaranNo;
    }

    const reasonInput = document.getElementById('voidReasonInput');
    if (reasonInput) {
        reasonInput.value = '';
    }

    modal.style.display = 'flex';
};

// Close Modal Void
window.closeVoidModal = function() {
    const modal = document.getElementById('modalVoidPengeluaran');
    if (modal) {
        modal.style.display = 'none';
    }
};

// Switch Tab (Antrean PO Siap Kirim vs Daftar Dokumen Surat Jalan)
window.switchSjTab = function(tabName) {
    const paneSj = document.getElementById('paneSj');
    const paneAntrean = document.getElementById('paneAntrean');
    const btnSj = document.getElementById('tabBtnSj');
    const btnAntrean = document.getElementById('tabBtnAntrean');
    const antreanSearchBar = document.getElementById('sjAntreanSearchBar');
    const sjFilterForm = document.getElementById('sjFilterForm');
    const totalWrap = document.getElementById('sjTotalBadgeWrap');
    const totalVal = document.getElementById('sjTotalCountValue');
    const totalUnit = document.getElementById('sjTotalCountUnit');

    if (!paneSj || !paneAntrean) return;

    if (tabName === 'sj') {
        paneSj.style.display = 'block';
        paneAntrean.style.display = 'none';
        if (antreanSearchBar) antreanSearchBar.style.display = 'none';
        if (sjFilterForm) sjFilterForm.style.display = 'flex';
        if (btnSj) btnSj.classList.add('active');
        if (btnAntrean) btnAntrean.classList.remove('active');

        if (totalWrap && totalVal && totalUnit) {
            const sjCount = parseInt(totalWrap.dataset.sjCount || '0', 10);
            totalVal.textContent = sjCount.toLocaleString('id-ID');
            totalUnit.textContent = 'dokumen';
        }

        // Update URL query string with ?tab=sj
        const url = new URL(window.location);
        url.searchParams.set('tab', 'sj');
        window.history.replaceState({}, '', url);
    } else {
        paneSj.style.display = 'none';
        paneAntrean.style.display = 'block';
        if (antreanSearchBar) antreanSearchBar.style.display = 'flex';
        if (sjFilterForm) sjFilterForm.style.display = 'none';
        if (btnSj) btnSj.classList.remove('active');
        if (btnAntrean) btnAntrean.classList.add('active');

        if (totalWrap && totalVal && totalUnit) {
            const antreanCount = parseInt(totalWrap.dataset.antreanCount || '0', 10);
            totalVal.textContent = antreanCount.toLocaleString('id-ID');
            totalUnit.textContent = 'antrean';
        }

        // Default tab is antrean, so remove tab parameter
        const url = new URL(window.location);
        url.searchParams.delete('tab');
        window.history.replaceState({}, '', url);
    }
};

// Smart Live Search & Auto-Filter (Tanpa Tombol Filter)
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('sjFilterForm');
    const searchInput = document.getElementById('search');
    const statusSelect = document.getElementById('status');
    const dateInput = document.getElementById('date');
    const resetBtn = document.getElementById('btnResetSjFilter');
    const tableContainer = document.getElementById('sjTableCardContainer');

    if (!form || !tableContainer) return;

    let debounceTimer = null;
    let activeController = null;

    function updateResetVisibility() {
        if (!resetBtn) return;
        const hasFilter = Boolean(
            (searchInput && searchInput.value.trim() !== '') ||
            (statusSelect && statusSelect.value !== '') ||
            (dateInput && dateInput.value !== '')
        );
        resetBtn.style.borderColor = hasFilter ? '#0f172a' : '#cbd5e1';
        resetBtn.style.color = hasFilter ? '#0f172a' : '#475569';
    }

    function fetchFilteredTable() {
        updateResetVisibility();

        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();

        const params = new URLSearchParams();
        const currentPerPage = new URLSearchParams(window.location.search).get('per_page');
        if (currentPerPage) params.set('per_page', currentPerPage);
        params.set('tab', 'sj');
        if (searchInput && searchInput.value.trim() !== '') params.set('search', searchInput.value.trim());
        if (statusSelect && statusSelect.value !== '') params.set('status', statusSelect.value);
        if (dateInput && dateInput.value !== '') params.set('date', dateInput.value);

        const targetUrl = `${form.action}?${params.toString()}`;
        window.history.replaceState({}, '', targetUrl);

        tableContainer.style.opacity = '0.55';
        tableContainer.style.transition = 'opacity 0.15s ease';

        fetch(targetUrl, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            signal: activeController.signal
        })
            .then(res => res.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newCard = doc.getElementById('sjTableCardContainer');
                if (newCard) {
                    tableContainer.innerHTML = newCard.innerHTML;
                }
                const newBadge = doc.getElementById('sjRiwayatTabBadge');
                const curBadge = document.getElementById('sjRiwayatTabBadge');
                if (newBadge && curBadge) {
                    curBadge.textContent = newBadge.textContent;
                }
                const newTotalWrap = doc.getElementById('sjTotalBadgeWrap');
                const curTotalWrap = document.getElementById('sjTotalBadgeWrap');
                const curTotalVal = document.getElementById('sjTotalCountValue');
                if (newTotalWrap && curTotalWrap && curTotalVal) {
                    const updatedSjCount = parseInt(newTotalWrap.dataset.sjCount || '0', 10);
                    curTotalWrap.dataset.sjCount = String(updatedSjCount);
                    curTotalVal.textContent = updatedSjCount.toLocaleString('id-ID');
                }
            })
            .catch(err => {
                if (err.name !== 'AbortError') {
                    console.error('Error live-filtering Pengeluaran Barang:', err);
                }
            })
            .finally(() => {
                tableContainer.style.opacity = '1';
            });
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(fetchFilteredTable, 260);
        });
    }

    if (statusSelect) {
        statusSelect.addEventListener('change', fetchFilteredTable);
    }

    if (dateInput) {
        dateInput.addEventListener('change', fetchFilteredTable);
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            if (searchInput) searchInput.value = '';
            if (statusSelect) statusSelect.value = '';
            if (dateInput) dateInput.value = '';
            fetchFilteredTable();
        });
    }

    // Live Client-Side Search, Filter & Pagination untuk Tab Antrean Pengeluaran
    const antreanSearchInput = document.getElementById('sjAntreanSearchInput');
    const antreanStockFilter = document.getElementById('sjAntreanStockFilter');
    const antreanDateFilter = document.getElementById('sjAntreanDateFilter');
    const antreanResetBtn = document.getElementById('btnResetAntreanFilter');
    const antreanPerPageSel = document.getElementById('sjAntreanPerPage');
    const antreanTable = document.getElementById('sjAntreanTable');
    const antreanNoMatch = document.getElementById('sjAntreanNoMatch');
    const antreanPageInfo = document.getElementById('sjAntreanPageInfo');
    const antreanPageButtons = document.getElementById('sjAntreanPageButtons');

    const antreanPaginationBar = document.getElementById('sjAntreanPaginationBar');

    if (antreanTable) {
        const allRows = Array.from(antreanTable.querySelectorAll('tbody tr.sj-antrean-row'));
        let currentPage = 1;

        function renderAntreanPage() {
            const keyword = (antreanSearchInput?.value || '').trim().toLowerCase();
            const stockVal = antreanStockFilter?.value || '';
            const dateVal = antreanDateFilter?.value || '';
            const perPage = parseInt(antreanPerPageSel?.value || '15', 10) || 15;

            const hasFilter = keyword !== '' || stockVal !== '' || dateVal !== '';
            if (antreanResetBtn) {
                antreanResetBtn.style.borderColor = hasFilter ? '#0f172a' : '#cbd5e1';
                antreanResetBtn.style.color = hasFilter ? '#0f172a' : '#475569';
            }

            const matched = allRows.filter(function (row) {
                const text = row.textContent.toLowerCase();
                const rowStock = row.getAttribute('data-stock-status') || '';
                const rowDate = row.getAttribute('data-so-tgl') || '';
                if (keyword !== '' && !text.includes(keyword)) return false;
                if (stockVal !== '' && rowStock !== stockVal) return false;
                if (dateVal !== '' && rowDate !== dateVal) return false;
                return true;
            });

            const totalMatched = matched.length;
            const totalPages = Math.max(1, Math.ceil(totalMatched / perPage));
            if (currentPage > totalPages) currentPage = totalPages;
            const startIdx = (currentPage - 1) * perPage;
            const endIdx = startIdx + perPage;

            allRows.forEach(row => { row.style.display = 'none'; });
            matched.slice(startIdx, endIdx).forEach(row => { row.style.display = ''; });

            if (antreanNoMatch) {
                antreanNoMatch.style.display = (allRows.length > 0 && totalMatched === 0) ? 'block' : 'none';
            }
            if (antreanPaginationBar) {
                antreanPaginationBar.style.display = totalMatched > 0 ? '' : 'none';
            }

            const totalVal = document.getElementById('sjTotalCountValue');
            const totalWrap = document.getElementById('sjTotalBadgeWrap');
            if (totalWrap) totalWrap.dataset.antreanCount = String(totalMatched);
            if (totalVal && (!document.getElementById('paneSj') || document.getElementById('paneSj').style.display === 'none')) {
                totalVal.textContent = totalMatched.toLocaleString('id-ID');
            }

            if (antreanPageInfo) {
                const from = totalMatched > 0 ? startIdx + 1 : 0;
                const to = Math.min(endIdx, totalMatched);
                antreanPageInfo.innerHTML = `Menampilkan <strong>${from}</strong> &ndash; <strong>${to}</strong> dari <strong>${totalMatched.toLocaleString('id-ID')}</strong> antrean`;
            }

            if (antreanPageButtons) {
                antreanPageButtons.innerHTML = '';

                const prevSvg = '<svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>';
                const nextSvg = '<svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>';

                // Prev button
                if (currentPage <= 1) {
                    const prevEl = document.createElement('span');
                    prevEl.className = 'pj-page-btn disabled';
                    prevEl.setAttribute('aria-disabled', 'true');
                    prevEl.innerHTML = `${prevSvg}<span>Prev</span>`;
                    antreanPageButtons.appendChild(prevEl);
                } else {
                    const prevEl = document.createElement('button');
                    prevEl.type = 'button';
                    prevEl.className = 'pj-page-btn';
                    prevEl.style.cursor = 'pointer';
                    prevEl.innerHTML = `${prevSvg}<span>Prev</span>`;
                    prevEl.addEventListener('click', () => { currentPage--; renderAntreanPage(); });
                    antreanPageButtons.appendChild(prevEl);
                }

                // Sliding window page numbers (identik pagination-modern.blade.php)
                const numWrap = document.createElement('div');
                numWrap.className = 'pj-page-numbers';
                let start = Math.max(1, currentPage - 1);
                let end = Math.min(totalPages, currentPage + 1);
                if (currentPage <= 2) end = Math.min(totalPages, 4);
                if (currentPage >= totalPages - 1) start = Math.max(1, totalPages - 3);

                const addPageBtn = (p) => {
                    if (p === currentPage) {
                        const sp = document.createElement('span');
                        sp.className = 'pj-page-number active';
                        sp.textContent = String(p);
                        numWrap.appendChild(sp);
                    } else {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'pj-page-number';
                        btn.style.cursor = 'pointer';
                        btn.textContent = String(p);
                        btn.addEventListener('click', () => { currentPage = p; renderAntreanPage(); });
                        numWrap.appendChild(btn);
                    }
                };
                const addDots = () => {
                    const d = document.createElement('span');
                    d.className = 'pj-page-dots';
                    d.innerHTML = '&hellip;';
                    numWrap.appendChild(d);
                };

                if (start > 1) {
                    addPageBtn(1);
                    if (start > 2) addDots();
                }
                for (let p = start; p <= end; p++) addPageBtn(p);
                if (end < totalPages) {
                    if (end < totalPages - 1) addDots();
                    addPageBtn(totalPages);
                }
                antreanPageButtons.appendChild(numWrap);

                // Next button
                if (currentPage >= totalPages) {
                    const nextEl = document.createElement('span');
                    nextEl.className = 'pj-page-btn disabled';
                    nextEl.setAttribute('aria-disabled', 'true');
                    nextEl.innerHTML = `<span>Next</span>${nextSvg}`;
                    antreanPageButtons.appendChild(nextEl);
                } else {
                    const nextEl = document.createElement('button');
                    nextEl.type = 'button';
                    nextEl.className = 'pj-page-btn';
                    nextEl.style.cursor = 'pointer';
                    nextEl.innerHTML = `<span>Next</span>${nextSvg}`;
                    nextEl.addEventListener('click', () => { currentPage++; renderAntreanPage(); });
                    antreanPageButtons.appendChild(nextEl);
                }

                // Quick Jump (muncul jika > 1 halaman)
                if (totalPages > 1) {
                    const jumpWrap = document.createElement('div');
                    jumpWrap.className = 'pj-page-jump';
                    jumpWrap.innerHTML = `<span class="pj-jump-label">Ke:</span>`;
                    const jumpInp = document.createElement('input');
                    jumpInp.type = 'number';
                    jumpInp.className = 'pj-jump-input';
                    jumpInp.min = '1';
                    jumpInp.max = String(totalPages);
                    jumpInp.value = String(currentPage);
                    const goJump = () => {
                        let target = parseInt(jumpInp.value, 10);
                        if (isNaN(target) || target < 1) target = 1;
                        if (target > totalPages) target = totalPages;
                        currentPage = target;
                        renderAntreanPage();
                    };
                    jumpInp.addEventListener('change', goJump);
                    jumpInp.addEventListener('keydown', (e) => {
                        if (e.key === 'Enter') { e.preventDefault(); goJump(); }
                    });
                    const jumpTot = document.createElement('span');
                    jumpTot.className = 'pj-jump-total';
                    jumpTot.textContent = `/ ${totalPages}`;
                    jumpWrap.appendChild(jumpInp);
                    jumpWrap.appendChild(jumpTot);
                    antreanPageButtons.appendChild(jumpWrap);
                }
            }
        }

        if (antreanSearchInput) {
            antreanSearchInput.addEventListener('input', () => { currentPage = 1; renderAntreanPage(); });
        }
        if (antreanStockFilter) {
            antreanStockFilter.addEventListener('change', () => { currentPage = 1; renderAntreanPage(); });
        }
        if (antreanDateFilter) {
            antreanDateFilter.addEventListener('change', () => { currentPage = 1; renderAntreanPage(); });
        }
        if (antreanPerPageSel) {
            antreanPerPageSel.addEventListener('change', () => { currentPage = 1; renderAntreanPage(); });
        }
        if (antreanResetBtn) {
            antreanResetBtn.addEventListener('click', () => {
                if (antreanSearchInput) antreanSearchInput.value = '';
                if (antreanStockFilter) antreanStockFilter.value = '';
                if (antreanDateFilter) antreanDateFilter.value = '';
                currentPage = 1;
                renderAntreanPage();
            });
        }

        renderAntreanPage();
    }
});


