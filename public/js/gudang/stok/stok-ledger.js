/**
 * =========================================================================
 * ERP PT MIRASA - KARTU STOK BAHAN (LEDGER) JAVASCRIPT
 * Live AJAX Filter, Pagination Intercept, & Export Link Sync
 * =========================================================================
 */

(function () {
    'use strict';

    function initLedgerLiveFilter() {
        const form = document.getElementById('formLedgerFilter');
        const wrapper = document.getElementById('ledgerTableWrapper');
        if (!form || !wrapper) return;

        const kpiWrapper = document.getElementById('ledgerKpiWrapper');
        const barangSelect = document.getElementById('ledgerBarangSelect');
        const gudangSelect = document.getElementById('ledgerGudangSelect');
        const startDateInput = document.getElementById('ledgerStartDate');
        const endDateInput = document.getElementById('ledgerEndDate');
        const resetBtn = document.getElementById('ledgerResetFilterBtn');
        const totalBadgeEl = document.getElementById('ledgerTotalBadgeCount');
        const loadingTextEl = document.getElementById('ledgerLiveLoadingText');
        const errorBox = document.getElementById('ledgerLiveFilterError');
        const errorText = document.getElementById('ledgerLiveFilterErrorText');
        const retryBtn = document.getElementById('ledgerLiveFilterRetry');
        const exportExcelBtn = document.getElementById('ledgerExportExcelBtn');
        const exportPdfBtn = document.getElementById('ledgerExportPdfBtn');

        const instantFields = [barangSelect, gudangSelect, startDateInput, endDateInput].filter(Boolean);

        let activeController = null;
        let lastRequestedPage = 1;

        function getCleanBaseUrl() {
            const action = form.getAttribute('action') || '/gudang/stok/ledger';
            return action.split('?')[0];
        }

        function buildQueryState(pageNumber) {
            const formData = new FormData(form);
            const cleanParams = new URLSearchParams();
            let hasActiveFilter = false;

            const barangVal = String(formData.get('barang_id') || '').trim();
            if (barangVal !== '') {
                cleanParams.set('barang_id', barangVal);
            }

            ['gudang_id', 'start_date', 'end_date'].forEach((key) => {
                const raw = formData.get(key);
                const val = raw !== null ? String(raw).trim() : '';
                if (val !== '') {
                    cleanParams.set(key, val);
                    hasActiveFilter = true;
                }
            });

            const pageNum = parseInt(String(pageNumber || 1), 10);
            if (!isNaN(pageNum) && pageNum > 1) {
                cleanParams.set('page', String(pageNum));
            }

            return {
                cleanParams,
                hasActiveFilter,
                barangVal,
            };
        }

        function syncResetButton(hasActiveFilter, barangVal, baseUrl) {
            if (!resetBtn) return;
            resetBtn.classList.toggle('is-hidden', !hasActiveFilter);
            const resetHref = barangVal ? `${baseUrl}?barang_id=${encodeURIComponent(barangVal)}` : baseUrl;
            resetBtn.setAttribute('href', resetHref);
        }

        function syncExportLinks(cleanParams) {
            const exportParams = new URLSearchParams(cleanParams);
            exportParams.delete('page');
            const qs = exportParams.toString();

            if (exportExcelBtn && window.appConfig && window.appConfig.exportExcelBaseUrl) {
                exportExcelBtn.setAttribute('href', qs ? `${window.appConfig.exportExcelBaseUrl}?${qs}` : window.appConfig.exportExcelBaseUrl);
            }
            if (exportPdfBtn && window.appConfig && window.appConfig.exportPdfBaseUrl) {
                exportPdfBtn.setAttribute('href', qs ? `${window.appConfig.exportPdfBaseUrl}?${qs}` : window.appConfig.exportPdfBaseUrl);
            }
        }

        function setLoadingState(isLoading) {
            wrapper.classList.toggle('is-loading', isLoading);
            wrapper.setAttribute('aria-busy', isLoading ? 'true' : 'false');
            if (loadingTextEl) {
                loadingTextEl.classList.toggle('is-hidden', !isLoading);
            }
        }

        function hideErrorState() {
            if (errorBox) errorBox.classList.add('is-hidden');
        }

        function showErrorState(message) {
            if (errorText) {
                errorText.textContent = message || 'Gagal memuat Kartu Stok. Periksa koneksi jaringan lalu coba lagi.';
            }
            if (errorBox) errorBox.classList.remove('is-hidden');
        }

        async function executeLiveFilter(pageNumber) {
            const targetPage = parseInt(String(pageNumber || 1), 10) || 1;
            lastRequestedPage = targetPage;

            if (activeController) {
                activeController.abort();
            }
            const controller = new AbortController();
            activeController = controller;

            const state = buildQueryState(targetPage);
            const baseUrl = getCleanBaseUrl();
            const cleanQuery = state.cleanParams.toString();
            const cleanUrl = cleanQuery ? `${baseUrl}?${cleanQuery}` : baseUrl;

            const fetchParams = new URLSearchParams(state.cleanParams);
            fetchParams.set('ajax_refresh', '1');

            hideErrorState();
            setLoadingState(true);

            try {
                const response = await fetch(`${baseUrl}?${fetchParams.toString()}`, {
                    method: 'GET',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: controller.signal,
                    cache: 'no-store',
                });

                const payload = await response.json().catch(() => null);
                if (!response.ok || !payload || typeof payload.html !== 'string') {
                    throw new Error((payload && payload.message) || `HTTP ${response.status}`);
                }

                if (typeof window.closeAllActionDropdowns === 'function') {
                    window.closeAllActionDropdowns();
                }

                wrapper.innerHTML = payload.html;

                if (kpiWrapper && typeof payload.kpi_html === 'string') {
                    kpiWrapper.innerHTML = payload.kpi_html;
                }

                if (totalBadgeEl && typeof payload.total === 'number') {
                    totalBadgeEl.textContent = Math.round(payload.total).toLocaleString('id-ID');
                }

                const hasFilter = typeof payload.has_filter === 'boolean'
                    ? payload.has_filter
                    : state.hasActiveFilter;

                syncResetButton(hasFilter, state.barangVal, baseUrl);
                syncExportLinks(state.cleanParams);
                window.history.replaceState({}, '', cleanUrl);
            } catch (err) {
                if (err && err.name === 'AbortError') return;
                showErrorState('Gagal memperbarui Kartu Stok: ' + (err && err.message ? err.message : 'Koneksi gagal'));
            } finally {
                if (activeController === controller) {
                    activeController = null;
                    setLoadingState(false);
                }
            }
        }

        function resetAllFilters() {
            if (gudangSelect) gudangSelect.value = '';
            if (startDateInput) startDateInput.value = '';
            if (endDateInput) endDateInput.value = '';
            if (typeof syncPickerButtonText === 'function' && barangSelect) {
                syncPickerButtonText(barangSelect.value);
            }
            executeLiveFilter(1);
        }

        instantFields.forEach((field) => {
            field.addEventListener('change', () => {
                executeLiveFilter(1);
            });
        });

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            executeLiveFilter(1);
        });

        if (resetBtn) {
            resetBtn.addEventListener('click', (e) => {
                e.preventDefault();
                resetAllFilters();
            });
        }

        if (retryBtn) {
            retryBtn.addEventListener('click', () => {
                executeLiveFilter(lastRequestedPage);
            });
        }

        wrapper.addEventListener('click', (e) => {
            const pageLink = e.target.closest('.stok-pagination-footer a[href]');
            if (!pageLink) return;

            e.preventDefault();
            try {
                const targetUrl = new URL(pageLink.getAttribute('href'), window.location.origin);
                const targetPage = parseInt(targetUrl.searchParams.get('page') || '1', 10) || 1;
                executeLiveFilter(targetPage);
            } catch (_err) {
                window.location.href = pageLink.getAttribute('href');
            }
        });

        // Searchable Barang Picker (Floating Portal)
        const pickerBtn = document.getElementById('ledgerBarangPickerBtn');
        const pickerTextEl = pickerBtn ? pickerBtn.querySelector('.ledger-barang-picker-text') : null;
        const barangList = Array.isArray(window.appConfig && window.appConfig.barangList)
            ? window.appConfig.barangList
            : [];

        let floatingDropdown = null;
        let searchInputEl = null;
        let listContainerEl = null;
        let filteredItems = [];
        let highlightedIndex = -1;

        function syncPickerButtonText(barangId) {
            if (!pickerTextEl) return;
            const match = barangList.find((item) => String(item.id) === String(barangId || ''));
            pickerTextEl.textContent = match
                ? `${match.nama} (${match.kode})`
                : 'Pilih Bahan Baku / Penolong';
        }

        function updateHighlight(nextIndex) {
            if (!listContainerEl) return;
            const itemEls = listContainerEl.querySelectorAll('.ledger-barang-dropdown-item');
            if (itemEls.length === 0) {
                highlightedIndex = -1;
                return;
            }
            const clamped = Math.max(0, Math.min(nextIndex, itemEls.length - 1));
            highlightedIndex = clamped;

            itemEls.forEach((el, idx) => {
                el.classList.toggle('is-highlighted', idx === clamped);
            });

            const activeEl = itemEls[clamped];
            if (activeEl) {
                activeEl.scrollIntoView({ block: 'nearest' });
            }
        }

        function selectBarang(item) {
            if (!item || !barangSelect) return;
            const changed = String(barangSelect.value) !== String(item.id);
            barangSelect.value = item.id;
            syncPickerButtonText(item.id);
            closeDropdown(true);

            if (changed) {
                barangSelect.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        function renderDropdownItems(query) {
            if (!listContainerEl) return;
            const q = String(query || '').trim().toLowerCase();

            filteredItems = q === ''
                ? barangList.slice()
                : barangList.filter((item) => {
                    const nama = String(item.nama || '').toLowerCase();
                    const kode = String(item.kode || '').toLowerCase();
                    return nama.includes(q) || kode.includes(q);
                });

            listContainerEl.textContent = '';

            if (filteredItems.length === 0) {
                const emptyEl = document.createElement('div');
                emptyEl.className = 'ledger-barang-dropdown-empty';
                emptyEl.textContent = 'Barang tidak ditemukan.';
                listContainerEl.appendChild(emptyEl);
                highlightedIndex = -1;
                return;
            }

            const currentId = barangSelect ? String(barangSelect.value) : '';
            let selectedIdx = -1;

            filteredItems.forEach((item, idx) => {
                const isSelected = String(item.id) === currentId;
                if (isSelected) selectedIdx = idx;

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'ledger-barang-dropdown-item' + (isSelected ? ' is-selected' : '');
                btn.setAttribute('role', 'option');
                btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');

                const nameSpan = document.createElement('span');
                nameSpan.className = 'ledger-barang-item-name';
                nameSpan.textContent = item.nama || '';

                const codeSpan = document.createElement('span');
                codeSpan.className = 'ledger-barang-item-code';
                codeSpan.textContent = item.kode || '';

                btn.appendChild(nameSpan);
                btn.appendChild(codeSpan);

                btn.addEventListener('mouseenter', () => {
                    updateHighlight(idx);
                });
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    selectBarang(item);
                });

                listContainerEl.appendChild(btn);
            });

            updateHighlight(selectedIdx >= 0 ? selectedIdx : 0);
        }

        function positionDropdown() {
            if (!floatingDropdown || !pickerBtn) return;
            const rect = pickerBtn.getBoundingClientRect();
            const viewportW = window.innerWidth;
            const viewportH = window.innerHeight;
            const width = Math.min(Math.max(rect.width, 280), viewportW - 16);
            const left = Math.min(Math.max(8, rect.left), viewportW - width - 8);

            floatingDropdown.style.width = `${width}px`;
            floatingDropdown.style.left = `${left}px`;

            const spaceBelow = viewportH - rect.bottom - 8;
            const spaceAbove = rect.top - 8;
            const dropdownHeight = floatingDropdown.offsetHeight || 310;

            if (spaceBelow < 220 && spaceAbove > spaceBelow) {
                const top = Math.max(8, rect.top - dropdownHeight - 4);
                floatingDropdown.style.top = `${top}px`;
            } else {
                floatingDropdown.style.top = `${rect.bottom + 4}px`;
            }
        }

        function handleOutsidePointer(e) {
            if (!floatingDropdown) return;
            if (floatingDropdown.contains(e.target) || (pickerBtn && pickerBtn.contains(e.target))) {
                return;
            }
            closeDropdown(false);
        }

        function handleOutsideScroll(e) {
            if (!floatingDropdown) return;
            if (floatingDropdown.contains(e.target)) return;
            closeDropdown(false);
        }

        function handleWindowResize() {
            if (!floatingDropdown) return;
            closeDropdown(false);
        }

        function closeDropdown(restoreFocus) {
            if (!floatingDropdown) return;
            floatingDropdown.remove();
            floatingDropdown = null;
            searchInputEl = null;
            listContainerEl = null;
            filteredItems = [];
            highlightedIndex = -1;

            if (pickerBtn) {
                pickerBtn.setAttribute('aria-expanded', 'false');
                if (restoreFocus) {
                    pickerBtn.focus();
                }
            }

            document.removeEventListener('mousedown', handleOutsidePointer, true);
            window.removeEventListener('scroll', handleOutsideScroll, true);
            window.removeEventListener('resize', handleWindowResize);
        }

        function openDropdown() {
            if (!pickerBtn) return;
            if (floatingDropdown) {
                closeDropdown(false);
                return;
            }

            const dropdown = document.createElement('div');
            dropdown.id = 'ledgerFloatingBarangDropdown';

            const searchWrap = document.createElement('div');
            searchWrap.className = 'ledger-barang-search-wrap';
            searchWrap.innerHTML = '<svg class="ledger-barang-search-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>';

            const input = document.createElement('input');
            input.type = 'text';
            input.className = 'ledger-barang-search-input';
            input.placeholder = 'Cari nama atau kode barang...';
            input.setAttribute('aria-label', 'Cari nama atau kode barang');
            searchWrap.appendChild(input);

            const list = document.createElement('div');
            list.className = 'ledger-barang-dropdown-list';
            list.setAttribute('role', 'listbox');

            dropdown.appendChild(searchWrap);
            dropdown.appendChild(list);
            document.body.appendChild(dropdown);

            floatingDropdown = dropdown;
            searchInputEl = input;
            listContainerEl = list;

            pickerBtn.setAttribute('aria-expanded', 'true');
            renderDropdownItems('');
            positionDropdown();

            input.addEventListener('input', () => {
                renderDropdownItems(input.value);
                positionDropdown();
            });

            input.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    updateHighlight(highlightedIndex + 1);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    updateHighlight(highlightedIndex - 1);
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (highlightedIndex >= 0 && filteredItems[highlightedIndex]) {
                        selectBarang(filteredItems[highlightedIndex]);
                    }
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    closeDropdown(true);
                }
            });

            document.addEventListener('mousedown', handleOutsidePointer, true);
            window.addEventListener('scroll', handleOutsideScroll, true);
            window.addEventListener('resize', handleWindowResize);

            input.focus();
        }

        if (pickerBtn) {
            pickerBtn.addEventListener('click', (e) => {
                e.preventDefault();
                if (floatingDropdown) {
                    closeDropdown(false);
                } else {
                    openDropdown();
                }
            });

            pickerBtn.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') {
                    if (!floatingDropdown) {
                        e.preventDefault();
                        openDropdown();
                    }
                } else if (e.key === 'Escape' && floatingDropdown) {
                    e.preventDefault();
                    closeDropdown(true);
                }
            });
        }
    }

    document.addEventListener('DOMContentLoaded', initLedgerLiveFilter);
})();
