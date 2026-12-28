/**
 * =========================================================================
 * ERP PT MIRASA - REKAP STOK HARIAN & NILAI PERSEDIAAN JAVASCRIPT
 * Smart Action Dropdown, Live AJAX Filter, Tab & Date Nav Intercept
 * =========================================================================
 */

(function () {
    'use strict';

    let activeMenu = null;
    let activeTrigger = null;

    function closeActiveDropdown() {
        if (activeMenu) {
            activeMenu.style.display = 'none';
            activeMenu = null;
        }
        if (activeTrigger) {
            activeTrigger.classList.remove('active');
            activeTrigger = null;
        }
    }

    window.toggleSmartActionDropdown = function (triggerEl, event, menuId) {
        event.stopPropagation();

        const menuEl = document.getElementById(menuId);
        if (!menuEl) return;

        const isSameMenuOpen = activeMenu === menuEl && menuEl.style.display === 'block';
        closeActiveDropdown();

        if (isSameMenuOpen) {
            return;
        }

        const rect = triggerEl.getBoundingClientRect();
        const menuWidth = 195;
        const menuHeight = 90;

        let left = rect.right - menuWidth;
        if (left < 10) left = 10;

        let top = rect.bottom + 4;
        if (top + menuHeight > window.innerHeight) {
            top = rect.top - menuHeight - 4;
        }

        menuEl.style.position = 'fixed';
        menuEl.style.top = `${top}px`;
        menuEl.style.left = `${left}px`;
        menuEl.style.display = 'block';

        triggerEl.classList.add('active');
        activeMenu = menuEl;
        activeTrigger = triggerEl;
    };

    document.addEventListener('click', function () {
        closeActiveDropdown();
    });

    window.addEventListener('scroll', function () {
        closeActiveDropdown();
    }, true);

    function initRekapLiveFilter() {
        const form = document.getElementById('tableFilterForm');
        const wrapper = document.getElementById('rekapTableWrapper');
        if (!form || !wrapper) return;

        const kpiWrapper = document.getElementById('rekapKpiWrapper');
        const tabInput = document.getElementById('rekapFilterTab');
        const searchInput = document.getElementById('rekapSearchInput');
        const dateInput = document.getElementById('rekapDatePicker');
        const gudangSelect = document.getElementById('rekapGudangSelect');
        const jenisSelect = document.getElementById('rekapJenisSelect');
        const statusSelect = document.getElementById('rekapStatusSelect');
        const resetBtn = document.getElementById('rekapResetFilterBtn');
        const totalBadgeEl = document.getElementById('rekapTotalBadgeCount');
        const loadingTextEl = document.getElementById('rekapLiveLoadingText');
        const errorBox = document.getElementById('rekapLiveFilterError');
        const errorText = document.getElementById('rekapLiveFilterErrorText');
        const retryBtn = document.getElementById('rekapLiveFilterRetry');
        const exportExcelBtn = document.getElementById('rekapExportExcelBtn');
        const exportPdfBtn = document.getElementById('rekapExportPdfBtn');
        const dateDisplayEl = document.getElementById('rekapDateDisplayText');
        const prevDateBtn = document.getElementById('rekapPrevDateBtn');
        const nextDateBtn = document.getElementById('rekapNextDateBtn');
        const todayDateBtn = document.getElementById('rekapTodayDateBtn');

        const instantFields = [dateInput, gudangSelect, jenisSelect, statusSelect].filter(Boolean);
        const DEBOUNCE_MS = 350;

        let debounceTimer = null;
        let activeController = null;
        let lastRequestedPage = 1;

        function getCleanBaseUrl() {
            const action = form.getAttribute('action') || '/gudang/stok/rekap';
            return action.split('?')[0];
        }

        function buildQueryState(pageNumber) {
            const formData = new FormData(form);
            const cleanParams = new URLSearchParams();
            let hasActiveFilter = false;

            const tabVal = String(formData.get('tab') || 'hasil_produksi').trim();
            cleanParams.set('tab', tabVal);

            const tanggalVal = String(formData.get('tanggal') || '').trim();
            if (tanggalVal !== '') {
                cleanParams.set('tanggal', tanggalVal);
            }

            const searchVal = String(formData.get('search') || '').trim();
            if (searchVal !== '') {
                cleanParams.set('search', searchVal);
                hasActiveFilter = true;
            }

            const gudangVal = String(formData.get('gudang_id') || '').trim();
            if (gudangVal !== '') {
                cleanParams.set('gudang_id', gudangVal);
                hasActiveFilter = true;
            }

            const jenisVal = String(formData.get('jenis_cd') || 'all').trim();
            if (jenisVal !== '' && jenisVal !== 'all') {
                cleanParams.set('jenis_cd', jenisVal);
                hasActiveFilter = true;
            }

            const statusVal = String(formData.get('status') || 'all').trim();
            if (statusVal !== '' && statusVal !== 'all') {
                cleanParams.set('status', statusVal);
                hasActiveFilter = true;
            }

            const pageNum = parseInt(String(pageNumber || 1), 10);
            if (!isNaN(pageNum) && pageNum > 1) {
                cleanParams.set('page', String(pageNum));
            }

            return {
                cleanParams,
                hasActiveFilter,
                activeTab: tabVal,
                activeTanggal: tanggalVal,
            };
        }

        function rebuildJenisOptionsForTab(tab) {
            if (!jenisSelect) return;
            const currentVal = jenisSelect.value;
            const options = tab === 'hasil_produksi'
                ? [
                    { value: 'all', label: 'Semua Hasil Produksi' },
                    { value: 'FG', label: 'Barang Jadi (FG)' },
                    { value: 'WIP', label: 'Setengah Jadi / Berko (WIP)' },
                ]
                : [
                    { value: 'all', label: 'Semua Bahan' },
                    { value: 'BB', label: 'Bahan Baku (BB)' },
                    { value: 'BP', label: 'Penolong (BP)' },
                    { value: 'PACK', label: 'Kemasan (PACK)' },
                    { value: 'SUPP', label: 'Bumbu (SUPP)' },
                ];

            jenisSelect.innerHTML = '';
            options.forEach((opt) => {
                const optionEl = document.createElement('option');
                optionEl.value = opt.value;
                optionEl.textContent = opt.label;
                if (opt.value === currentVal) {
                    optionEl.selected = true;
                }
                jenisSelect.appendChild(optionEl);
            });

            if (!options.some((opt) => opt.value === jenisSelect.value)) {
                jenisSelect.value = 'all';
            }
        }

        function syncTabsAndDateNav(activeTab, cleanParams, baseUrl, meta) {
            document.querySelectorAll('.po-status-tab[data-rekap-tab]').forEach((tabEl) => {
                const tabName = tabEl.getAttribute('data-rekap-tab') || '';
                const isActive = tabName === activeTab;
                tabEl.classList.toggle('active', isActive);
                tabEl.setAttribute('aria-selected', isActive ? 'true' : 'false');

                const tabParams = new URLSearchParams(cleanParams);
                tabParams.delete('page');
                tabParams.delete('status');
                tabParams.set('tab', tabName);
                tabParams.set('jenis_cd', 'all');
                tabEl.setAttribute('href', `${baseUrl}?${tabParams.toString()}`);
            });

            if (meta) {
                if (dateDisplayEl && meta.formatted_date_indo) {
                    dateDisplayEl.textContent = meta.formatted_date_indo;
                }
                if (prevDateBtn && meta.prev_date) {
                    prevDateBtn.setAttribute('data-rekap-date', meta.prev_date);
                    prevDateBtn.setAttribute('title', `Mundur satu hari (${meta.prev_date})`);
                    const prevParams = new URLSearchParams(cleanParams);
                    prevParams.delete('page');
                    prevParams.set('tanggal', meta.prev_date);
                    prevDateBtn.setAttribute('href', `${baseUrl}?${prevParams.toString()}`);
                }
                if (nextDateBtn && meta.next_date) {
                    nextDateBtn.setAttribute('data-rekap-date', meta.next_date);
                    nextDateBtn.setAttribute('title', `Maju satu hari (${meta.next_date})`);
                    const nextParams = new URLSearchParams(cleanParams);
                    nextParams.delete('page');
                    nextParams.set('tanggal', meta.next_date);
                    nextDateBtn.setAttribute('href', `${baseUrl}?${nextParams.toString()}`);
                }
                if (todayDateBtn) {
                    todayDateBtn.classList.toggle('is-hidden', Boolean(meta.is_today));
                    if (meta.today_date) {
                        todayDateBtn.setAttribute('data-rekap-date', meta.today_date);
                        const todayParams = new URLSearchParams(cleanParams);
                        todayParams.delete('page');
                        todayParams.set('tanggal', meta.today_date);
                        todayDateBtn.setAttribute('href', `${baseUrl}?${todayParams.toString()}`);
                    }
                }
                if (statusSelect) {
                    const optHabis = statusSelect.querySelector('option[value="habis"]');
                    const optRendah = statusSelect.querySelector('option[value="rendah"]');
                    if (optHabis && typeof meta.sku_habis === 'number') {
                        optHabis.textContent = `Habis (${meta.sku_habis})`;
                    }
                    if (optRendah && typeof meta.sku_rendah === 'number') {
                        optRendah.textContent = `Rendah (${meta.sku_rendah})`;
                    }
                }
            }
        }

        function syncResetButton(hasActiveFilter, activeTab, activeTanggal, baseUrl) {
            if (!resetBtn) return;
            resetBtn.classList.toggle('is-hidden', !hasActiveFilter);
            const resetParams = new URLSearchParams();
            resetParams.set('tab', activeTab);
            if (activeTanggal) resetParams.set('tanggal', activeTanggal);
            resetBtn.setAttribute('href', `${baseUrl}?${resetParams.toString()}`);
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
                errorText.textContent = message || 'Gagal memuat Rekap Stok. Periksa koneksi jaringan lalu coba lagi.';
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

            const wasSearchFocused = Boolean(searchInput && document.activeElement === searchInput);
            const selStart = wasSearchFocused ? searchInput.selectionStart : null;
            const selEnd = wasSearchFocused ? searchInput.selectionEnd : null;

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

                closeActiveDropdown();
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

                syncResetButton(hasFilter, state.activeTab, state.activeTanggal, baseUrl);
                syncExportLinks(state.cleanParams);
                syncTabsAndDateNav(state.activeTab, state.cleanParams, baseUrl, payload.meta || null);
                window.history.replaceState({}, '', cleanUrl);

                if (wasSearchFocused && searchInput && document.activeElement !== searchInput) {
                    searchInput.focus({ preventScroll: true });
                    if (selStart !== null && selEnd !== null) {
                        try {
                            searchInput.setSelectionRange(selStart, selEnd);
                        } catch (_err) {
                            // Ignore inputs that do not support selection ranges.
                        }
                    }
                }
            } catch (err) {
                if (err && err.name === 'AbortError') return;
                showErrorState('Gagal memperbarui Rekap Stok: ' + (err && err.message ? err.message : 'Koneksi gagal'));
            } finally {
                if (activeController === controller) {
                    activeController = null;
                    setLoadingState(false);
                }
            }
        }

        function resetAllFilters() {
            if (debounceTimer) {
                clearTimeout(debounceTimer);
                debounceTimer = null;
            }
            if (searchInput) searchInput.value = '';
            if (gudangSelect) gudangSelect.value = '';
            if (jenisSelect) jenisSelect.value = 'all';
            if (statusSelect) statusSelect.value = 'all';
            executeLiveFilter(1);
        }

        if (searchInput) {
            searchInput.addEventListener('input', () => {
                if (debounceTimer) {
                    clearTimeout(debounceTimer);
                }
                debounceTimer = setTimeout(() => {
                    debounceTimer = null;
                    executeLiveFilter(1);
                }, DEBOUNCE_MS);
            });
        }

        instantFields.forEach((field) => {
            field.addEventListener('change', () => {
                if (field === dateInput && !field.value) {
                    return;
                }
                executeLiveFilter(1);
            });
        });

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            if (debounceTimer) {
                clearTimeout(debounceTimer);
                debounceTimer = null;
            }
            executeLiveFilter(1);
        });

        document.querySelectorAll('.po-status-tab[data-rekap-tab]').forEach((tabEl) => {
            tabEl.addEventListener('click', (e) => {
                e.preventDefault();
                const nextTab = tabEl.getAttribute('data-rekap-tab') || 'hasil_produksi';
                if (tabInput) {
                    tabInput.value = nextTab;
                }
                if (jenisSelect) {
                    jenisSelect.value = 'all';
                }
                if (statusSelect) {
                    statusSelect.value = 'all';
                }
                rebuildJenisOptionsForTab(nextTab);
                executeLiveFilter(1);
            });
        });

        [prevDateBtn, nextDateBtn, todayDateBtn].filter(Boolean).forEach((dateBtn) => {
            dateBtn.addEventListener('click', (e) => {
                e.preventDefault();
                const targetDate = dateBtn.getAttribute('data-rekap-date');
                if (dateInput && targetDate) {
                    dateInput.value = targetDate;
                    executeLiveFilter(1);
                }
            });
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
            const pageLink = e.target.closest('.rekap-pagination-nav a[href]');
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

    document.addEventListener('DOMContentLoaded', initRekapLiveFilter);
})();
