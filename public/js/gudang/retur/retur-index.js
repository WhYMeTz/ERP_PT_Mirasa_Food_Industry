/**
 * ERP PT MIRASA - RETUR PEMBELIAN (INDEX)
 * Smart Action Dropdown & Void Confirmation Modal Controller
 */
(function (window, document) {
    'use strict';

    let returLiveFilterRunner = null;

    function closeAllActionDropdowns() {
        document.querySelectorAll('.action-dropdown-menu').forEach(function (m) {
            m.style.display = 'none';
        });
        document.querySelectorAll('.btn-action-trigger').forEach(function (b) {
            b.classList.remove('active');
        });
    }

    window.toggleSmartActionDropdown = function (btn, e, menuId) {
        if (e) e.stopPropagation();

        const menu = document.getElementById(menuId);
        if (!menu) return;

        const isVisible = menu.style.display === 'block';

        document.querySelectorAll('.action-dropdown-menu').forEach(function (m) {
            m.style.display = 'none';
        });
        document.querySelectorAll('.btn-action-trigger').forEach(function (b) {
            b.classList.remove('active');
        });

        if (!isVisible) {
            const rect = btn.getBoundingClientRect();
            const menuWidth = 215;
            const menuHeight = 140;

            let left = rect.right - menuWidth;
            if (left < 10) left = rect.left;

            let top = rect.bottom + 4;
            if (top + menuHeight > window.innerHeight) {
                top = Math.max(10, rect.top - menuHeight - 4);
            }

            menu.style.top = top + 'px';
            menu.style.left = left + 'px';
            menu.style.display = 'block';
            btn.classList.add('active');
        }
    };

    window.openVoidReturModal = function (returId, returNo) {
        document.querySelectorAll('.action-dropdown-menu').forEach(function (m) {
            m.style.display = 'none';
        });
        document.querySelectorAll('.btn-action-trigger').forEach(function (b) {
            b.classList.remove('active');
        });

        const modal = document.getElementById('modalVoidRetur');
        const form = document.getElementById('formVoidRetur');
        const lbl = document.getElementById('modalVoidReturNoLabel');
        const alasan = document.getElementById('voidAlasanInput');

        if (!modal || !form) return;

        const baseUrl = (window.returIndexConfig && window.returIndexConfig.voidBaseUrl)
            ? window.returIndexConfig.voidBaseUrl
            : '/gudang/retur';

        form.action = baseUrl + '/' + returId + '/void';
        if (lbl) lbl.textContent = 'Dokumen: ' + (returNo || '-');
        if (alasan) alasan.value = '';

        modal.style.display = 'flex';
        if (alasan) {
            setTimeout(function () { alasan.focus(); }, 50);
        }
    };

    window.closeVoidReturModal = function () {
        const modal = document.getElementById('modalVoidRetur');
        if (modal) modal.style.display = 'none';
    };

    window.changeReturPerPage = function (size) {
        const perPageInput = document.getElementById('returFilterPerPage')
            || document.querySelector('.retur-filter-form input[name="per_page"]');
        if (perPageInput) {
            perPageInput.value = String(size);
        }

        if (returLiveFilterRunner && perPageInput) {
            returLiveFilterRunner(1);
            return;
        }

        const url = new URL(window.location.href);
        url.searchParams.set('per_page', size);
        url.searchParams.set('page', '1');
        window.location.href = url.toString();
    };

    window.jumpToReturPage = function (maxPage) {
        const input = document.getElementById('returJumpPageInput');
        if (!input) return;

        let page = parseInt(input.value, 10);
        if (isNaN(page) || page < 1) page = 1;
        if (maxPage && page > maxPage) page = maxPage;

        if (returLiveFilterRunner) {
            returLiveFilterRunner(page);
            return;
        }

        const url = new URL(window.location.href);
        url.searchParams.set('page', String(page));
        window.location.href = url.toString();
    };

    document.addEventListener('click', function () {
        document.querySelectorAll('.action-dropdown-menu').forEach(function (m) {
            m.style.display = 'none';
        });
        document.querySelectorAll('.btn-action-trigger').forEach(function (b) {
            b.classList.remove('active');
        });
    });

    window.openReturBeritaAcaraModal = function (returId, returNo) {
        document.querySelectorAll('.action-dropdown-menu').forEach(function (m) {
            m.style.display = 'none';
        });
        document.querySelectorAll('.btn-action-trigger').forEach(function (b) {
            b.classList.remove('active');
        });

        const modal = document.getElementById('modalBeritaAcaraPreview');
        const iframe = document.getElementById('beritaAcaraPreviewIframe');
        const title = document.getElementById('modalBeritaAcaraTitle');
        const loading = document.getElementById('modalBeritaAcaraLoading');
        const editLabel = document.getElementById('modalBaEditBtnLabel');
        const editBtn = document.getElementById('modalBaEditBtn');

        const baseUrl = (window.returIndexConfig && window.returIndexConfig.voidBaseUrl)
            ? window.returIndexConfig.voidBaseUrl
            : '/gudang/retur';

        if (!modal || !iframe) {
            window.location.href = baseUrl + '/' + returId + '/berita-acara';
            return;
        }

        if (title) title.textContent = 'Berita Acara Penolakan: #' + (returNo || returId);
        if (editLabel) editLabel.textContent = 'Mode Edit Dokumen';
        if (editBtn) editBtn.classList.remove('is-active');
        if (loading) loading.style.display = 'flex';

        iframe.src = baseUrl + '/' + returId + '/berita-acara?popup=1';

        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    };

    window.closeBeritaAcaraModal = function () {
        const modal = document.getElementById('modalBeritaAcaraPreview');
        const iframe = document.getElementById('beritaAcaraPreviewIframe');
        if (modal) modal.style.display = 'none';
        if (iframe) iframe.src = 'about:blank';
        document.body.style.overflow = '';
    };

    window.onBeritaAcaraIframeLoaded = function () {
        const loading = document.getElementById('modalBeritaAcaraLoading');
        const iframe = document.getElementById('beritaAcaraPreviewIframe');
        if (loading && iframe && iframe.src !== 'about:blank') {
            loading.style.display = 'none';
        }
    };

    window.printBeritaAcaraModalIframe = function () {
        const iframe = document.getElementById('beritaAcaraPreviewIframe');
        if (iframe && iframe.contentWindow) {
            try {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
            } catch (e) {
                console.error('Print modal iframe error:', e);
            }
        }
    };

    window.toggleBeritaAcaraModalEdit = function () {
        const iframe = document.getElementById('beritaAcaraPreviewIframe');
        if (iframe && iframe.contentWindow && typeof iframe.contentWindow.toggleBaEditMode === 'function') {
            iframe.contentWindow.toggleBaEditMode();
        } else if (iframe && iframe.contentWindow) {
            iframe.contentWindow.postMessage({ action: 'toggle_edit' }, '*');
        }
    };

    window.resetBeritaAcaraModalIframe = function () {
        const iframe = document.getElementById('beritaAcaraPreviewIframe');
        if (iframe && iframe.contentWindow && typeof iframe.contentWindow.resetBaDefaults === 'function') {
            iframe.contentWindow.resetBaDefaults();
        } else if (iframe && iframe.contentWindow) {
            iframe.contentWindow.postMessage({ action: 'reset_default' }, '*');
        }
    };

    window.addEventListener('message', function (event) {
        if (!event.data || typeof event.data !== 'object') return;
        if (event.data.type === 'ba_edit_mode_changed') {
            const editLabel = document.getElementById('modalBaEditBtnLabel');
            const editBtn = document.getElementById('modalBaEditBtn');
            if (editLabel) {
                editLabel.textContent = event.data.isEditMode ? 'Selesai Edit' : 'Mode Edit Dokumen';
            }
            if (editBtn) {
                if (event.data.isEditMode) {
                    editBtn.classList.add('is-active');
                } else {
                    editBtn.classList.remove('is-active');
                }
            }
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            window.closeVoidReturModal();
            window.closeBeritaAcaraModal();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        const baModal = document.getElementById('modalBeritaAcaraPreview');
        if (baModal) {
            baModal.addEventListener('click', function (e) {
                if (e.target === baModal) {
                    window.closeBeritaAcaraModal();
                }
            });
        }
        const modal = document.getElementById('modalVoidRetur');
        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) {
                    window.closeVoidReturModal();
                }
            });
        }

        const form = document.getElementById('formVoidRetur');
        if (form) {
            form.addEventListener('submit', function () {
                const btn = document.getElementById('btnConfirmVoidRetur');
                if (btn) {
                    btn.disabled = true;
                    btn.textContent = 'Memproses Void...';
                }
            });
        }

        initReturLiveFilter();
    });

    function initReturLiveFilter() {
        const form = document.getElementById('formReturFilter');
        const wrapper = document.getElementById('returTableWrapper');
        if (!form || !wrapper) return;

        const searchInput = document.getElementById('returSearchInput');
        const viewInput = document.getElementById('returFilterView');
        const kategoriInput = document.getElementById('returFilterKategori');
        const perPageInput = document.getElementById('returFilterPerPage');
        const resetBtn = document.getElementById('returResetFilterBtn');
        const totalBadgeEl = document.getElementById('returTotalBadgeCount');
        const totalUnitEl = document.getElementById('returTotalUnitLabel');
        const loadingTextEl = document.getElementById('returLiveLoadingText');
        const errorBox = document.getElementById('returLiveFilterError');
        const errorText = document.getElementById('returLiveFilterErrorText');
        const retryBtn = document.getElementById('returLiveFilterRetry');
        const exportCsvBtn = document.getElementById('returExportCsvBtn');

        const instantFields = form.querySelectorAll(
            'input[name="start_date"], input[name="end_date"], select[name="barang_id"], select[name="supplier_id"], select[name="tindakan"], select[name="status"], select[name="claim_status"], select[name="gudang_id"]'
        );

        const FILTER_KEYS = [
            'search',
            'start_date',
            'end_date',
            'barang_id',
            'supplier_id',
            'tindakan',
            'status',
            'claim_status',
            'gudang_id'
        ];
        const DEBOUNCE_MS = 350;

        let debounceTimer = null;
        let activeFilterController = null;
        let lastRequestedPage = 1;

        function getCleanBaseUrl() {
            const action = form.getAttribute('action') || '/gudang/retur';
            return action.split('?')[0];
        }

        function buildQueryState(pageNumber) {
            const formData = new FormData(form);
            const cleanParams = new URLSearchParams();
            let hasActiveFilter = false;

            const viewVal = String(formData.get('view') || 'item').trim();
            if (viewVal === 'header') {
                cleanParams.set('view', 'header');
            }

            const kategoriVal = String(formData.get('kategori') || '').trim();
            if (kategoriVal !== '') {
                cleanParams.set('kategori', kategoriVal);
                hasActiveFilter = true;
            }

            FILTER_KEYS.forEach(function (key) {
                const raw = formData.get(key);
                const val = raw !== null ? String(raw).trim() : '';
                if (val !== '') {
                    cleanParams.set(key, val);
                    hasActiveFilter = true;
                }
            });

            const perPageVal = String(formData.get('per_page') || '').trim();
            if (perPageVal !== '' && perPageVal !== '15') {
                cleanParams.set('per_page', perPageVal);
            }

            const pageNum = parseInt(String(pageNumber || 1), 10);
            if (!isNaN(pageNum) && pageNum > 1) {
                cleanParams.set('page', String(pageNum));
            }

            return {
                cleanParams: cleanParams,
                hasActiveFilter: hasActiveFilter,
                activeView: viewVal === 'header' ? 'header' : 'item',
                activeKategori: kategoriVal
            };
        }

        function syncResetButton(hasActiveFilter, activeView, baseUrl) {
            if (!resetBtn) return;
            resetBtn.classList.toggle('is-hidden', !hasActiveFilter);
            resetBtn.setAttribute('href', activeView === 'header' ? baseUrl + '?view=header' : baseUrl);
        }

        function syncExportLinks(cleanParams) {
            if (!exportCsvBtn || !window.returIndexConfig || !window.returIndexConfig.exportCsvBaseUrl) return;
            const exportParams = new URLSearchParams(cleanParams);
            exportParams.delete('page');
            const qs = exportParams.toString();
            exportCsvBtn.setAttribute(
                'href',
                qs ? window.returIndexConfig.exportCsvBaseUrl + '?' + qs : window.returIndexConfig.exportCsvBaseUrl
            );
        }

        function syncTabsAndViewSwitcher(activeKategori, activeView, cleanParams, baseUrl) {
            document.querySelectorAll('.retur-status-tab[data-retur-kategori]').forEach(function (tab) {
                const tabKat = tab.getAttribute('data-retur-kategori') || '';
                tab.classList.toggle('active', tabKat === activeKategori);

                const tabParams = new URLSearchParams(cleanParams);
                tabParams.delete('page');
                if (tabKat === '') {
                    tabParams.delete('kategori');
                } else {
                    tabParams.set('kategori', tabKat);
                }
                const tabQuery = tabParams.toString();
                tab.setAttribute('href', tabQuery ? baseUrl + '?' + tabQuery : baseUrl);
            });

            document.querySelectorAll('.retur-view-btn[data-retur-view]').forEach(function (btn) {
                const btnView = btn.getAttribute('data-retur-view') || 'item';
                btn.classList.toggle('active', btnView === activeView);

                const viewParams = new URLSearchParams(cleanParams);
                viewParams.delete('page');
                if (btnView === 'header') {
                    viewParams.set('view', 'header');
                } else {
                    viewParams.delete('view');
                }
                const viewQuery = viewParams.toString();
                btn.setAttribute('href', viewQuery ? baseUrl + '?' + viewQuery : baseUrl);
            });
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
                errorText.textContent = message || 'Gagal memuat daftar Retur Pembelian. Periksa koneksi jaringan lalu coba lagi.';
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
            const cleanUrl = cleanQuery ? baseUrl + '?' + cleanQuery : baseUrl;

            const fetchParams = new URLSearchParams(state.cleanParams);
            fetchParams.set('ajax_refresh', '1');

            const wasSearchFocused = Boolean(searchInput && document.activeElement === searchInput);
            const selStart = wasSearchFocused ? searchInput.selectionStart : null;
            const selEnd = wasSearchFocused ? searchInput.selectionEnd : null;

            hideErrorState();
            setLoadingState(true);

            try {
                const response = await fetch(baseUrl + '?' + fetchParams.toString(), {
                    method: 'GET',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    signal: controller.signal,
                    cache: 'no-store'
                });

                const payload = await response.json().catch(function () { return null; });
                if (!response.ok || !payload || typeof payload.html !== 'string') {
                    throw new Error((payload && payload.message) || ('HTTP ' + response.status));
                }

                closeAllActionDropdowns();
                wrapper.innerHTML = payload.html;

                if (totalBadgeEl && typeof payload.total === 'number') {
                    totalBadgeEl.textContent = Math.round(payload.total).toLocaleString('id-ID');
                }
                if (totalUnitEl) {
                    totalUnitEl.textContent = state.activeView === 'item' ? 'baris' : 'dokumen';
                }

                const hasFilter = typeof payload.has_filter === 'boolean'
                    ? payload.has_filter
                    : state.hasActiveFilter;

                syncResetButton(hasFilter, state.activeView, baseUrl);
                syncExportLinks(state.cleanParams);
                syncTabsAndViewSwitcher(state.activeKategori, state.activeView, state.cleanParams, baseUrl);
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
                showErrorState('Gagal memperbarui daftar Retur Pembelian: ' + (err && err.message ? err.message : 'Koneksi gagal'));
            } finally {
                if (activeFilterController === controller) {
                    activeFilterController = null;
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
            if (kategoriInput) kategoriInput.value = '';
            instantFields.forEach(function (field) {
                field.value = '';
            });
            executeLiveFilter(1);
        }

        returLiveFilterRunner = executeLiveFilter;

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                if (debounceTimer) {
                    clearTimeout(debounceTimer);
                }
                debounceTimer = setTimeout(function () {
                    debounceTimer = null;
                    executeLiveFilter(1);
                }, DEBOUNCE_MS);
            });
        }

        instantFields.forEach(function (field) {
            field.addEventListener('change', function () {
                executeLiveFilter(1);
            });
        });

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (debounceTimer) {
                clearTimeout(debounceTimer);
                debounceTimer = null;
            }
            executeLiveFilter(1);
        });

        document.querySelectorAll('.retur-status-tab[data-retur-kategori]').forEach(function (tab) {
            tab.addEventListener('click', function (e) {
                e.preventDefault();
                if (kategoriInput) {
                    kategoriInput.value = tab.getAttribute('data-retur-kategori') || '';
                }
                executeLiveFilter(1);
            });
        });

        document.querySelectorAll('.retur-view-btn[data-retur-view]').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                if (viewInput) {
                    viewInput.value = btn.getAttribute('data-retur-view') || 'item';
                }
                if (perPageInput) {
                    perPageInput.value = '15';
                }
                executeLiveFilter(1);
            });
        });

        if (resetBtn) {
            resetBtn.addEventListener('click', function (e) {
                e.preventDefault();
                resetAllFilters();
            });
        }

        if (retryBtn) {
            retryBtn.addEventListener('click', function () {
                executeLiveFilter(lastRequestedPage);
            });
        }

        wrapper.addEventListener('click', function (e) {
            const pageLink = e.target.closest('.retur-pagination-nav a[href]');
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
})(window, document);
