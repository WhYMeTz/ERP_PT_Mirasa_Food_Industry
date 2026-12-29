/**
 * =========================================================================
 * ERP PT MIRASA - KARTU STOK HASIL PRODUKSI (WIP & FG) LIVE FILTER SCRIPT
 * =========================================================================
 */

document.addEventListener('DOMContentLoaded', () => {
    initProduksiLedgerLiveFilter();
});

function initProduksiLedgerLiveFilter() {
    const form = document.getElementById('formLedgerFilter');
    const wrapper = document.getElementById('ledgerTableWrapper');
    if (!form || !wrapper) return;

    const barangSelect = document.getElementById('ledgerBarangSelect');
    const barangPickerBtn = document.getElementById('ledgerBarangPickerBtn');
    const gudangSelect = document.getElementById('ledgerGudangSelect');
    const startDateInput = document.getElementById('ledgerStartDate');
    const endDateInput = document.getElementById('ledgerEndDate');
    const resetBtn = document.getElementById('ledgerResetFilterBtn');
    const totalBadgeEl = document.getElementById('ledgerTotalBadgeCount');
    const kpiTotalEl = document.getElementById('ledgerKpiTotalMutasi');
    const loadingTextEl = document.getElementById('ledgerLiveLoadingText');
    const errorBox = document.getElementById('ledgerLiveFilterError');
    const errorText = document.getElementById('ledgerLiveFilterErrorText');
    const retryBtn = document.getElementById('ledgerLiveFilterRetry');

    const instantFields = [barangSelect, gudangSelect, startDateInput, endDateInput].filter(Boolean);
    const FILTER_KEYS = ['barang_id', 'gudang_id', 'start_date', 'end_date'];

    let activeFilterController = null;
    let lastRequestedPage = 1;

    function getCleanBaseUrl() {
        const action = form.getAttribute('action') || '/produksi/stok/ledger';
        return action.split('?')[0];
    }

    function buildQueryState(pageNumber) {
        const formData = new FormData(form);
        const cleanParams = new URLSearchParams();
        let hasActiveFilter = false;

        FILTER_KEYS.forEach((key) => {
            const raw = formData.get(key);
            const val = raw !== null ? String(raw).trim() : '';
            if (val !== '') {
                cleanParams.set(key, val);
                if (key !== 'barang_id') {
                    hasActiveFilter = true;
                }
            }
        });

        const pageNum = parseInt(String(pageNumber || 1), 10);
        if (!isNaN(pageNum) && pageNum > 1) {
            cleanParams.set('page', String(pageNum));
        }

        const activeBarangId = String(formData.get('barang_id') || '').trim();

        return {
            cleanParams,
            hasActiveFilter,
            activeBarangId,
        };
    }

    function syncResetButton(hasActiveFilter, baseUrl, activeBarangId) {
        if (!resetBtn) return;
        resetBtn.classList.toggle('is-hidden', !hasActiveFilter);
        resetBtn.setAttribute(
            'href',
            activeBarangId ? `${baseUrl}?barang_id=${encodeURIComponent(activeBarangId)}` : baseUrl
        );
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
            errorText.textContent = message || 'Gagal memuat Kartu Stok WIP & FG. Periksa koneksi jaringan lalu coba lagi.';
        }
        if (errorBox) errorBox.classList.remove('is-hidden');
    }

    async function executeLiveFilter(pageNumber) {
        const targetPage = parseInt(String(pageNumber || 1), 10) || 1;
        lastRequestedPage = targetPage;

        if (activeFilterController) {
            activeFilterController.abort();
        }
        const controller = new AbortController();
        activeFilterController = controller;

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

            if (typeof payload.total === 'number') {
                const formattedTotal = Math.round(payload.total).toLocaleString('id-ID');
                if (totalBadgeEl) {
                    totalBadgeEl.textContent = formattedTotal;
                }
                if (kpiTotalEl) {
                    kpiTotalEl.innerHTML = `${formattedTotal} <span class="ledger-metric-unit">Transaksi</span>`;
                }
            }

            const hasFilter = typeof payload.has_filter === 'boolean'
                ? payload.has_filter
                : state.hasActiveFilter;

            syncResetButton(hasFilter, baseUrl, state.activeBarangId);
            window.history.replaceState({}, '', cleanUrl);
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            showErrorState('Gagal memperbarui Kartu Stok WIP & FG: ' + (err && err.message ? err.message : 'Koneksi gagal'));
        } finally {
            if (activeFilterController === controller) {
                activeFilterController = null;
                setLoadingState(false);
            }
        }
    }

    function formatBarangLabel(item) {
        if (!item) return 'Pilih Barang...';
        const jenisPrefix = item.jenis ? `[${item.jenis}] ` : '';
        return `${jenisPrefix}${item.nama} (${item.kode})`;
    }

    function syncBarangPickerButtonText() {
        if (!barangPickerBtn || !barangSelect) return;
        const barangList = Array.isArray(window.appConfig?.barangList) ? window.appConfig.barangList : [];
        const currentId = String(barangSelect.value || '').trim();
        const found = barangList.find((item) => String(item.id) === currentId);
        const textSpan = barangPickerBtn.querySelector('.ledger-picker-btn-text');
        if (textSpan) {
            textSpan.textContent = found ? formatBarangLabel(found) : 'Pilih Barang...';
        }
    }

    function initSearchableBarangPicker() {
        if (!barangPickerBtn || !barangSelect) return;

        const barangList = Array.isArray(window.appConfig?.barangList) ? window.appConfig.barangList : [];
        let dropdownEl = null;
        let searchInput = null;
        let listEl = null;
        let isOpen = false;
        let filteredItems = barangList.slice();
        let activeIndex = -1;

        function ensureDropdownPortal() {
            if (dropdownEl) return;

            dropdownEl = document.createElement('div');
            dropdownEl.id = 'ledgerFloatingBarangDropdown';
            dropdownEl.className = 'is-hidden';
            dropdownEl.setAttribute('role', 'dialog');
            dropdownEl.setAttribute('aria-label', 'Cari dan Pilih Barang');

            const searchWrap = document.createElement('div');
            searchWrap.className = 'ledger-picker-search-wrap';

            searchInput = document.createElement('input');
            searchInput.type = 'text';
            searchInput.className = 'ledger-picker-search-input';
            searchInput.placeholder = 'Ketik nama atau kode barang...';
            searchInput.setAttribute('autocomplete', 'off');
            searchInput.setAttribute('aria-label', 'Cari nama atau kode barang');
            searchWrap.appendChild(searchInput);

            listEl = document.createElement('ul');
            listEl.className = 'ledger-picker-list';
            listEl.setAttribute('role', 'listbox');

            dropdownEl.appendChild(searchWrap);
            dropdownEl.appendChild(listEl);
            document.body.appendChild(dropdownEl);

            searchInput.addEventListener('input', () => {
                applyFilter(searchInput.value);
            });

            searchInput.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    if (filteredItems.length > 0) {
                        activeIndex = activeIndex < filteredItems.length - 1 ? activeIndex + 1 : 0;
                        updateActiveItemHighlight();
                    }
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    if (filteredItems.length > 0) {
                        activeIndex = activeIndex > 0 ? activeIndex - 1 : filteredItems.length - 1;
                        updateActiveItemHighlight();
                    }
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (activeIndex >= 0 && activeIndex < filteredItems.length) {
                        selectItem(filteredItems[activeIndex]);
                    }
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    closeDropdown(true);
                } else if (e.key === 'Tab') {
                    closeDropdown(false);
                }
            });

            listEl.addEventListener('click', (e) => {
                const itemEl = e.target.closest('.ledger-picker-item[data-id]');
                if (!itemEl) return;
                const selectedId = itemEl.getAttribute('data-id');
                const item = barangList.find((b) => String(b.id) === String(selectedId));
                if (item) {
                    selectItem(item);
                }
            });
        }

        function updateActiveItemHighlight() {
            if (!listEl) return;
            const items = listEl.querySelectorAll('.ledger-picker-item[data-index]');
            items.forEach((el) => {
                const idx = parseInt(el.getAttribute('data-index'), 10);
                const isActive = idx === activeIndex;
                el.classList.toggle('is-active', isActive);
                if (isActive) {
                    el.scrollIntoView({ block: 'nearest' });
                }
            });
        }

        function renderList() {
            if (!listEl) return;
            listEl.innerHTML = '';

            if (filteredItems.length === 0) {
                const emptyLi = document.createElement('li');
                emptyLi.className = 'ledger-picker-empty';
                emptyLi.textContent = 'Barang tidak ditemukan';
                listEl.appendChild(emptyLi);
                activeIndex = -1;
                return;
            }

            const currentId = String(barangSelect.value || '').trim();
            const fragment = document.createDocumentFragment();

            filteredItems.forEach((item, index) => {
                const li = document.createElement('li');
                li.className = 'ledger-picker-item';
                li.setAttribute('role', 'option');
                li.setAttribute('data-id', String(item.id));
                li.setAttribute('data-index', String(index));

                const isSelected = String(item.id) === currentId;
                if (isSelected) {
                    li.classList.add('is-selected');
                    li.setAttribute('aria-selected', 'true');
                } else {
                    li.setAttribute('aria-selected', 'false');
                }

                if (index === activeIndex) {
                    li.classList.add('is-active');
                }

                const mainSpan = document.createElement('span');
                mainSpan.className = 'ledger-picker-item-main';
                const jenisPrefix = item.jenis ? `[${item.jenis}] ` : '';
                mainSpan.textContent = `${jenisPrefix}${item.nama}`;

                const codeSpan = document.createElement('span');
                codeSpan.className = 'ledger-picker-item-code';
                codeSpan.textContent = item.kode;

                li.appendChild(mainSpan);
                li.appendChild(codeSpan);
                fragment.appendChild(li);
            });

            listEl.appendChild(fragment);
        }

        function applyFilter(queryText) {
            const keyword = String(queryText || '').trim().toLowerCase();
            if (!keyword) {
                filteredItems = barangList.slice();
            } else {
                filteredItems = barangList.filter((item) => {
                    const nama = String(item.nama || '').toLowerCase();
                    const kode = String(item.kode || '').toLowerCase();
                    const jenis = String(item.jenis || '').toLowerCase();
                    return nama.includes(keyword) || kode.includes(keyword) || jenis.includes(keyword);
                });
            }

            const currentId = String(barangSelect.value || '').trim();
            const selectedIdx = filteredItems.findIndex((item) => String(item.id) === currentId);
            activeIndex = selectedIdx >= 0 ? selectedIdx : (filteredItems.length > 0 ? 0 : -1);

            renderList();
            updateActiveItemHighlight();
        }

        function positionDropdown() {
            if (!dropdownEl || !barangPickerBtn) return;

            const rect = barangPickerBtn.getBoundingClientRect();
            const viewportWidth = window.innerWidth;
            const viewportHeight = window.innerHeight;
            const dropdownWidth = Math.min(Math.max(rect.width, 320), viewportWidth - 16);

            let left = rect.left;
            if (left + dropdownWidth > viewportWidth - 8) {
                left = Math.max(8, viewportWidth - dropdownWidth - 8);
            }
            if (left < 8) {
                left = 8;
            }

            dropdownEl.style.width = `${dropdownWidth}px`;
            dropdownEl.style.left = `${left}px`;

            const estimatedHeight = Math.min(dropdownEl.offsetHeight || 315, 320);
            const spaceBelow = viewportHeight - rect.bottom - 8;
            const spaceAbove = rect.top - 8;

            if (spaceBelow < estimatedHeight && spaceAbove > spaceBelow) {
                dropdownEl.style.top = `${Math.max(8, rect.top - estimatedHeight - 4)}px`;
            } else {
                dropdownEl.style.top = `${rect.bottom + 4}px`;
            }
        }

        function openDropdown() {
            ensureDropdownPortal();
            isOpen = true;
            barangPickerBtn.setAttribute('aria-expanded', 'true');

            searchInput.value = '';
            applyFilter('');

            dropdownEl.classList.remove('is-hidden');
            positionDropdown();

            window.requestAnimationFrame(() => {
                positionDropdown();
                searchInput.focus();
            });
        }

        function closeDropdown(returnFocus) {
            if (!isOpen) return;
            isOpen = false;
            barangPickerBtn.setAttribute('aria-expanded', 'false');
            if (dropdownEl) {
                dropdownEl.classList.add('is-hidden');
            }
            if (returnFocus) {
                barangPickerBtn.focus();
            }
        }

        function selectItem(item) {
            if (!item) return;
            const prevValue = String(barangSelect.value || '').trim();
            const nextValue = String(item.id);

            barangSelect.value = nextValue;
            syncBarangPickerButtonText();
            closeDropdown(true);

            if (prevValue !== nextValue) {
                barangSelect.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        barangPickerBtn.addEventListener('click', (e) => {
            e.preventDefault();
            if (isOpen) {
                closeDropdown(false);
            } else {
                openDropdown();
            }
        });

        barangPickerBtn.addEventListener('keydown', (e) => {
            if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(e.key)) {
                e.preventDefault();
                if (!isOpen) {
                    openDropdown();
                }
            }
        });

        document.addEventListener('mousedown', (e) => {
            if (!isOpen) return;
            if (dropdownEl && dropdownEl.contains(e.target)) return;
            if (barangPickerBtn.contains(e.target)) return;
            closeDropdown(false);
        });

        window.addEventListener('scroll', (e) => {
            if (!isOpen) return;
            if (dropdownEl && e.target instanceof Node && dropdownEl.contains(e.target)) return;
            closeDropdown(false);
        }, true);

        window.addEventListener('resize', () => {
            if (isOpen) {
                positionDropdown();
            }
        });

        syncBarangPickerButtonText();
    }

    function resetFilters() {
        if (gudangSelect) gudangSelect.value = '';
        if (startDateInput) startDateInput.value = '';
        if (endDateInput) endDateInput.value = '';
        syncBarangPickerButtonText();
        executeLiveFilter(1);
    }

    initSearchableBarangPicker();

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
            resetFilters();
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
}
