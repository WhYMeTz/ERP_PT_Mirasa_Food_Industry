/* Bukti Kas Keluar (BKK) index interactions, live AJAX filter, dropdown positioning, and void modal */

(function () {
    'use strict';

    let activeKasKeluarDropdown = null;
    let activeTriggerButton = null;
    let lastVoidTriggerEl = null;
    let liveFilterRunner = null;

    function getBaseUrl() {
        if (window.appConfig && window.appConfig.baseUrl) {
            return String(window.appConfig.baseUrl).replace(/\/+$/, '');
        }
        return '';
    }

    function syncBodyScrollLock() {
        const hasOpenModal = Boolean(document.querySelector('.bkk-modal-backdrop.is-open'));
        document.body.style.overflow = hasOpenModal ? 'hidden' : '';
    }

    /* Smart action dropdown with fixed viewport clamping */
    function positionActionDropdown(button, menu) {
        if (!button || !menu) return;

        const rect = button.getBoundingClientRect();
        const menuWidth = menu.offsetWidth || 195;
        const menuHeight = menu.offsetHeight || 130;
        const viewportHeight = window.innerHeight;
        const viewportWidth = window.innerWidth;

        const spaceBelow = viewportHeight - rect.bottom;
        const spaceAbove = rect.top;

        if (spaceBelow < menuHeight + 8 && spaceAbove > spaceBelow) {
            menu.style.top = `${Math.max(8, rect.top - menuHeight - 4)}px`;
        } else {
            menu.style.top = `${Math.min(viewportHeight - menuHeight - 8, rect.bottom + 4)}px`;
        }

        let leftPos = rect.right - menuWidth;
        if (leftPos < 8) {
            leftPos = 8;
        }
        if (leftPos + menuWidth > viewportWidth - 8) {
            leftPos = viewportWidth - menuWidth - 8;
        }

        menu.style.left = `${leftPos}px`;
    }

    function closeAllActionDropdowns(restoreFocus) {
        const prevTrigger = activeTriggerButton;

        document.querySelectorAll('.action-dropdown-menu.show').forEach(function (menu) {
            menu.classList.remove('show');
        });

        if (activeTriggerButton) {
            activeTriggerButton.classList.remove('active');
            activeTriggerButton.setAttribute('aria-expanded', 'false');
            activeTriggerButton = null;
        }

        activeKasKeluarDropdown = null;

        if (restoreFocus && prevTrigger && typeof prevTrigger.focus === 'function') {
            prevTrigger.focus();
        }
    }

    function toggleSmartActionDropdown(button, event, menuId) {
        if (event) {
            event.stopPropagation();
            event.preventDefault();
        }

        const menu = document.getElementById(menuId);
        if (!menu || !button) return;

        if (activeKasKeluarDropdown === menu && menu.classList.contains('show')) {
            closeAllActionDropdowns(false);
            return;
        }

        closeAllActionDropdowns(false);

        menu.classList.add('show');
        activeKasKeluarDropdown = menu;
        activeTriggerButton = button;
        button.classList.add('active');
        button.setAttribute('aria-expanded', 'true');

        positionActionDropdown(button, menu);
    }

    /* Pagination helpers */
    function changeBkkPerPage(size) {
        const perPageInput = document.getElementById('bkkFilterPerPage');
        if (liveFilterRunner && perPageInput) {
            perPageInput.value = String(size);
            liveFilterRunner(1);
            return;
        }

        const url = new URL(window.location.href);
        url.searchParams.set('per_page', size);
        url.searchParams.set('page', '1');
        window.location.href = url.toString();
    }

    function jumpToBkkPage(maxPage) {
        const input = document.getElementById('bkkJumpPageInput');
        if (!input) return;

        let page = parseInt(input.value, 10);
        if (isNaN(page) || page < 1) page = 1;
        if (maxPage && page > maxPage) page = maxPage;

        const url = new URL(window.location.href);
        const currentPage = parseInt(url.searchParams.get('page') || '1', 10);
        if (page === currentPage) return;

        if (liveFilterRunner) {
            liveFilterRunner(page);
            return;
        }

        url.searchParams.set('page', String(page));
        window.location.href = url.toString();
    }

    /* Void confirmation danger modal */
    function openModalVoidKasKeluar(bkkId, bkkNo, totalRupiah, kasName, triggerEl) {
        closeAllActionDropdowns(false);
        lastVoidTriggerEl = triggerEl || document.activeElement;

        const modal = document.getElementById('modalVoidKasKeluar');
        const form = document.getElementById('formVoidKasKeluar');
        const noEl = document.getElementById('voidBkkNoText');
        const nominalEl = document.getElementById('voidBkkNominalText');
        const kasEl = document.getElementById('voidBkkKasText');
        const alasanInput = document.getElementById('alasanVoidKasKeluar');

        if (!modal || !form) return;

        form.action = `${getBaseUrl()}/keuangan/kas-keluar/${bkkId}/void`;
        if (noEl) noEl.textContent = bkkNo || '-';
        if (nominalEl) nominalEl.textContent = totalRupiah || 'Rp 0';
        if (kasEl) kasEl.textContent = kasName || 'Kas/Bank';
        if (alasanInput) {
            alasanInput.value = '';
        }

        modal.classList.add('is-open');
        syncBodyScrollLock();

        setTimeout(function () {
            if (alasanInput) alasanInput.focus();
        }, 50);
    }

    function closeModalVoidKasKeluar() {
        const modal = document.getElementById('modalVoidKasKeluar');
        if (!modal || !modal.classList.contains('is-open')) return;

        modal.classList.remove('is-open');
        syncBodyScrollLock();

        if (lastVoidTriggerEl && typeof lastVoidTriggerEl.focus === 'function') {
            lastVoidTriggerEl.focus();
        }
        lastVoidTriggerEl = null;
    }

    function switchStatusFilter(status) {
        const statusInput = document.getElementById('inputFilterStatusCd');
        const form = document.getElementById('formBkkFilter');
        const normalized = String(status || '').trim().toUpperCase();

        if (statusInput) {
            statusInput.value = normalized;
        }
        if (liveFilterRunner) {
            liveFilterRunner(1);
            return;
        }
        if (form) {
            form.submit();
        }
    }

    /* Live AJAX filter without page reload or losing search cursor focus */
    function initBkkLiveFilter() {
        const form = document.getElementById('formBkkFilter');
        const wrapper = document.getElementById('bkkTableWrapper');
        if (!form || !wrapper) return;

        const searchInput = document.getElementById('bkkSearchInput');
        const statusInput = document.getElementById('inputFilterStatusCd');
        const resetBtn = document.getElementById('bkkResetFilterBtn');
        const totalBadgeEl = document.getElementById('bkkTotalBadgeCount');
        const loadingTextEl = document.getElementById('bkkLiveLoadingText');
        const errorBox = document.getElementById('bkkLiveFilterError');
        const errorText = document.getElementById('bkkLiveFilterErrorText');
        const retryBtn = document.getElementById('bkkLiveFilterRetry');
        const instantFields = form.querySelectorAll(
            'input[name="tgl_mulai"], input[name="tgl_selesai"], select[name="kategori"], select[name="kas_bank_id"]'
        );

        const FILTER_KEYS = ['search', 'tgl_mulai', 'tgl_selesai', 'kategori', 'kas_bank_id'];
        const DEBOUNCE_MS = 350;

        let debounceTimer = null;
        let activeFilterController = null;
        let lastRequestedPage = 1;

        function getCleanBaseUrl() {
            const action = form.getAttribute('action') || `${getBaseUrl()}/keuangan/kas-keluar`;
            return action.split('?')[0];
        }

        function buildQueryState(pageNumber) {
            const formData = new FormData(form);
            const cleanParams = new URLSearchParams();
            let hasActiveFilter = false;

            const statusVal = String(formData.get('status_cd') || '').trim().toUpperCase();
            if (statusVal !== '' && statusVal !== 'ALL') {
                cleanParams.set('status_cd', statusVal);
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
                activeStatus: statusVal === 'ALL' ? '' : statusVal
            };
        }

        function syncResetButton(hasActiveFilter) {
            if (!resetBtn) return;
            resetBtn.classList.toggle('is-hidden', !hasActiveFilter);
        }

        function syncStatusTabs(activeStatus, cleanParams, baseUrl, statusCounts) {
            document.querySelectorAll('.bkk-status-tab[data-bkk-status-tab]').forEach(function (tab) {
                const tabStatus = (tab.getAttribute('data-bkk-status-tab') || '').toUpperCase();
                const isActive = tabStatus === activeStatus;
                tab.classList.toggle('active', isActive);
                tab.setAttribute('aria-selected', isActive ? 'true' : 'false');

                const tabParams = new URLSearchParams(cleanParams);
                tabParams.delete('page');
                if (tabStatus === '') {
                    tabParams.delete('status_cd');
                } else {
                    tabParams.set('status_cd', tabStatus);
                }
                const tabQuery = tabParams.toString();
                tab.setAttribute('href', tabQuery ? `${baseUrl}?${tabQuery}` : baseUrl);
            });

            if (statusCounts && typeof statusCounts === 'object') {
                ['all', 'draft', 'posted', 'void'].forEach(function (key) {
                    if (Object.prototype.hasOwnProperty.call(statusCounts, key)) {
                        const countEl = document.querySelector(`[data-bkk-tab-count="${key}"]`);
                        if (countEl) {
                            countEl.textContent = String(parseInt(statusCounts[key], 10) || 0);
                        }
                    }
                });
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
                errorText.textContent = message || 'Gagal memuat daftar Kas Keluar. Periksa koneksi jaringan lalu coba lagi.';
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
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    signal: controller.signal,
                    cache: 'no-store'
                });

                const payload = await response.json().catch(function () {
                    return null;
                });

                if (!response.ok || !payload || typeof payload.html !== 'string') {
                    throw new Error((payload && payload.message) || `HTTP ${response.status}`);
                }

                closeAllActionDropdowns(false);
                wrapper.innerHTML = payload.html;

                if (totalBadgeEl && typeof payload.total === 'number') {
                    totalBadgeEl.textContent = Math.round(payload.total).toLocaleString('id-ID');
                }

                const hasFilter = typeof payload.has_filter === 'boolean'
                    ? payload.has_filter
                    : state.hasActiveFilter;

                syncResetButton(hasFilter);
                syncStatusTabs(state.activeStatus, state.cleanParams, baseUrl, payload.status_counts);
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
                showErrorState('Gagal memperbarui daftar Kas Keluar: ' + (err && err.message ? err.message : 'Koneksi gagal'));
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
            if (statusInput) statusInput.value = '';
            instantFields.forEach(function (field) {
                field.value = '';
            });
            executeLiveFilter(1);
        }

        liveFilterRunner = executeLiveFilter;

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

            searchInput.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (debounceTimer) {
                        clearTimeout(debounceTimer);
                        debounceTimer = null;
                    }
                    executeLiveFilter(1);
                }
            });
        }

        instantFields.forEach(function (field) {
            field.addEventListener('change', function () {
                if (debounceTimer) {
                    clearTimeout(debounceTimer);
                    debounceTimer = null;
                }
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

        document.querySelectorAll('.bkk-status-tab[data-bkk-status-tab]').forEach(function (tab) {
            tab.addEventListener('click', function (e) {
                if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button !== 0) return;
                e.preventDefault();
                if (debounceTimer) {
                    clearTimeout(debounceTimer);
                    debounceTimer = null;
                }
                if (statusInput) {
                    statusInput.value = (tab.getAttribute('data-bkk-status-tab') || '').toUpperCase();
                }
                executeLiveFilter(1);
            });
        });

        document.addEventListener('click', function (e) {
            const resetLink = e.target.closest('a[data-bkk-reset="true"]');
            if (resetLink && !e.ctrlKey && !e.metaKey && !e.shiftKey && !e.altKey && e.button === 0) {
                e.preventDefault();
                resetAllFilters();
            }
        });

        wrapper.addEventListener('click', function (e) {
            const pageLink = e.target.closest('a.bkk-page-btn, a.bkk-page-number');
            if (!pageLink || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button !== 0) return;
            const href = pageLink.getAttribute('href');
            if (!href) return;

            e.preventDefault();
            let targetPage = 1;
            try {
                const parsed = new URL(href, window.location.origin);
                targetPage = parseInt(parsed.searchParams.get('page') || '1', 10) || 1;
            } catch (_err) {
                targetPage = 1;
            }
            executeLiveFilter(targetPage);
        });

        if (retryBtn) {
            retryBtn.addEventListener('click', function () {
                executeLiveFilter(lastRequestedPage);
            });
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        initBkkLiveFilter();
    });

    document.addEventListener('click', function (e) {
        if (activeKasKeluarDropdown && !e.target.closest('.btn-action-trigger') && !e.target.closest('.action-dropdown-menu')) {
            closeAllActionDropdowns(false);
        }

        const backdrop = e.target.closest('.bkk-modal-backdrop');
        if (backdrop && e.target === backdrop) {
            if (backdrop.getAttribute('data-modal-backdrop') === 'void') {
                closeModalVoidKasKeluar();
            }
        }
    });

    window.addEventListener('scroll', function () {
        if (activeKasKeluarDropdown) {
            closeAllActionDropdowns(false);
        }
    }, true);

    window.addEventListener('resize', function () {
        if (activeKasKeluarDropdown) {
            closeAllActionDropdowns(false);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;

        if (activeKasKeluarDropdown) {
            closeAllActionDropdowns(true);
            return;
        }

        const voidModal = document.getElementById('modalVoidKasKeluar');
        if (voidModal && voidModal.classList.contains('is-open')) {
            closeModalVoidKasKeluar();
        }
    });

    window.toggleSmartActionDropdown = toggleSmartActionDropdown;
    window.closeAllActionDropdowns = closeAllActionDropdowns;
    window.changeBkkPerPage = changeBkkPerPage;
    window.jumpToBkkPage = jumpToBkkPage;
    window.openModalVoidKasKeluar = openModalVoidKasKeluar;
    window.closeModalVoidKasKeluar = closeModalVoidKasKeluar;
    window.switchStatusFilter = switchStatusFilter;
})();
