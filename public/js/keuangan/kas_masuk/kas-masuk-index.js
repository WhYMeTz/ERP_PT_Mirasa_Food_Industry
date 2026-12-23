/* Bukti Kas Masuk (BKM) index interactions, dropdown positioning, and modals */

(function () {
    'use strict';

    let activeDropdownMenu = null;
    let activeTriggerButton = null;
    let lastModalTriggerEl = null;
    let detailFetchController = null;
    let liveFilterRunner = null;

    const METODE_LABELS = {
        TRANSFER: 'Transfer Bank',
        CASH: 'Tunai / Cash',
        GIRO_CEK: 'Cek / Giro',
        EDC_QRIS: 'QRIS / EDC'
    };

    function getBaseUrl() {
        if (window.bkmConfig && window.bkmConfig.baseUrl) {
            return String(window.bkmConfig.baseUrl).replace(/\/+$/, '');
        }
        return '/keuangan/kas-masuk';
    }

    function escapeHtml(value) {
        if (value === null || typeof value === 'undefined') return '';
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatRupiah(value) {
        return 'Rp ' + Math.round(parseFloat(value) || 0).toLocaleString('id-ID');
    }

    function formatQty(qty) {
        const val = parseFloat(qty) || 0;
        const isWhole = Math.abs(val % 1) < 1e-6;
        return val.toLocaleString('id-ID', {
            minimumFractionDigits: isWhole ? 0 : 2,
            maximumFractionDigits: isWhole ? 0 : 2
        });
    }

    function formatDateId(dateStr, withTime) {
        if (!dateStr) return '-';
        const d = new Date(dateStr);
        if (isNaN(d.getTime())) return String(dateStr);
        const datePart = d.toLocaleDateString('id-ID', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        });
        if (!withTime) return datePart;
        const timePart = d.toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit'
        });
        return `${datePart} ${timePart}`;
    }

    function syncBodyScrollLock() {
        const hasOpenModal = Boolean(document.querySelector('.bkm-modal-backdrop.is-open'));
        document.body.style.overflow = hasOpenModal ? 'hidden' : '';
    }

    function restoreTriggerFocus() {
        if (lastModalTriggerEl && typeof lastModalTriggerEl.focus === 'function') {
            lastModalTriggerEl.focus();
        }
        lastModalTriggerEl = null;
    }

    /* Smart action dropdown with fixed viewport clamping */
    function positionActionDropdown(button, menu) {
        if (!button || !menu) return;

        const rect = button.getBoundingClientRect();
        const menuWidth = menu.offsetWidth || 210;
        const menuHeight = menu.offsetHeight || 160;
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

        activeDropdownMenu = null;

        if (restoreFocus && prevTrigger && typeof prevTrigger.focus === 'function') {
            prevTrigger.focus();
        }
    }

    function toggleSmartActionDropdown(button, event, menuId) {
        if (event) {
            event.stopPropagation();
            event.preventDefault();
        }

        const targetMenu = document.getElementById(menuId);
        if (!targetMenu || !button) return;

        if (activeDropdownMenu === targetMenu && targetMenu.classList.contains('show')) {
            closeAllActionDropdowns(false);
            return;
        }

        closeAllActionDropdowns(false);

        targetMenu.classList.add('show');
        activeDropdownMenu = targetMenu;
        activeTriggerButton = button;
        button.classList.add('active');
        button.setAttribute('aria-expanded', 'true');

        positionActionDropdown(button, targetMenu);
    }

    /* Pagination helpers */
    function changeBkmPerPage(size) {
        const perPageInput = document.getElementById('bkmFilterPerPage');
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

    function jumpToBkmPage(maxPage) {
        const input = document.getElementById('bkmJumpPageInput');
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

    /* Quick view detail modal */
    function showBkmDetailError(message) {
        const spinner = document.getElementById('bkmDetailLoadingSpinner');
        const content = document.getElementById('bkmDetailContentBody');
        const errorBox = document.getElementById('bkmDetailErrorState');
        const errorMsg = document.getElementById('bkmDetailErrorMessage');

        if (spinner) spinner.classList.add('is-hidden');
        if (content) content.classList.add('is-hidden');
        if (errorMsg) errorMsg.textContent = message || 'Gagal memuat rincian Bukti Kas Masuk.';
        if (errorBox) errorBox.classList.remove('is-hidden');
    }

    function renderBkmDetail(bkm) {
        const spinner = document.getElementById('bkmDetailLoadingSpinner');
        const content = document.getElementById('bkmDetailContentBody');
        const errorBox = document.getElementById('bkmDetailErrorState');

        if (spinner) spinner.classList.add('is-hidden');
        if (errorBox) errorBox.classList.add('is-hidden');
        if (content) content.classList.remove('is-hidden');

        const baseUrl = getBaseUrl();
        const urls = bkm.urls || {};
        const perms = bkm.permissions || {};
        const details = Array.isArray(bkm.details) ? bkm.details : [];
        const showUrl = urls.show || `${baseUrl}/${bkm.bkm_id}`;
        const printUrl = urls.print || `${showUrl}?print=true`;
        const metodeText = METODE_LABELS[bkm.metode_terima] || bkm.metode_terima || '-';
        const kasBankNm = bkm.kas_bank ? bkm.kas_bank.nama_akun : '-';
        const noRek = (bkm.kas_bank && bkm.kas_bank.nomor_rekening) ? bkm.kas_bank.nomor_rekening : 'Kas Fisik Kantor';
        const coaText = bkm.coa ? `${bkm.coa.kode_akun} - ${bkm.coa.nama_akun}` : 'Belum ditentukan';
        const totalRp = formatRupiah(bkm.total_terima);

        const elNo = document.getElementById('bkmDetailNo');
        if (elNo) elNo.textContent = bkm.bkm_no || '-';

        const badge = document.getElementById('bkmDetailStatusBadge');
        if (badge) {
            badge.classList.remove('is-posted', 'is-draft', 'is-void');
            if (bkm.status_cd === 'POSTED') {
                badge.textContent = 'Terverifikasi (POSTED)';
                badge.classList.add('is-posted');
            } else if (bkm.status_cd === 'DRAFT') {
                badge.textContent = 'Menunggu Verifikasi';
                badge.classList.add('is-draft');
            } else if (bkm.status_cd === 'VOID') {
                badge.textContent = 'Dibatalkan (VOID)';
                badge.classList.add('is-void');
            } else {
                badge.textContent = bkm.status_cd || '-';
            }
        }

        const banner = document.getElementById('bkmDetailStatusBanner');
        if (banner) {
            let bannerHtml = '';
            if (bkm.status_cd === 'VOID') {
                bannerHtml = `
                    <div class="mac-bkm-alert-banner is-danger">
                        <div>
                            <h4 class="mac-bkm-alert-title">Dokumen Bukti Kas Masuk Dibatalkan (VOID)</h4>
                            <p class="mac-bkm-alert-desc">
                                Alasan: <strong>${escapeHtml(bkm.alasan_void || '-')}</strong>
                                &middot; Oleh <strong>${escapeHtml(bkm.void_by || 'Sistem')}</strong>
                                ${bkm.void_dt ? ` &middot; ${escapeHtml(formatDateId(bkm.void_dt, true))}` : ''}
                            </p>
                        </div>
                    </div>
                `;
            } else if (bkm.status_cd === 'DRAFT') {
                bannerHtml = `
                    <div class="mac-bkm-alert-banner is-warning">
                        <div>
                            <h4 class="mac-bkm-alert-title">Menunggu Verifikasi Akuntansi</h4>
                            <p class="mac-bkm-alert-desc">
                                Saldo kas/bank sudah bertambah. Buka halaman voucher penuh untuk menerbitkan Jurnal Umum GL.
                            </p>
                        </div>
                    </div>
                `;
            } else if (bkm.status_cd === 'POSTED' && bkm.jurnal) {
                const jurnalAction = urls.jurnal
                    ? `<a href="${escapeHtml(urls.jurnal)}" class="btn-pill-outline">Lihat Jurnal Umum</a>`
                    : '';
                bannerHtml = `
                    <div class="mac-bkm-alert-banner is-success">
                        <div>
                            <h4 class="mac-bkm-alert-title">Jurnal Umum GL Terbit (${escapeHtml(bkm.jurnal.jurnal_no)})</h4>
                            <p class="mac-bkm-alert-desc">
                                Debet ${escapeHtml(kasBankNm)} &middot; Kredit ${escapeHtml(coaText)}
                            </p>
                        </div>
                        ${jurnalAction}
                    </div>
                `;
            }

            if (bannerHtml) {
                banner.innerHTML = bannerHtml;
                banner.classList.remove('is-hidden');
            } else {
                banner.innerHTML = '';
                banner.classList.add('is-hidden');
            }
        }

        const setText = function (id, text) {
            const el = document.getElementById(id);
            if (el) el.textContent = text;
        };

        setText('bkmDetailKpiTotal', totalRp);
        setText('bkmDetailKpiItems', `${details.length} baris rincian`);
        setText('bkmDetailKpiTgl', formatDateId(bkm.tgl_terima, false));
        setText('bkmDetailKpiMetode', metodeText);
        setText('bkmDetailKpiKategori', bkm.kategori_label || '-');
        setText('bkmDetailKpiCoa', bkm.coa ? `COA ${bkm.coa.kode_akun}` : 'Belum dipetakan');
        setText('bkmDetailKpiJurnal', bkm.jurnal ? bkm.jurnal.jurnal_no : 'Belum terbit');
        setText('bkmDetailKpiCreator', `Kasir: ${bkm.created_by || '-'}`);

        setText('bkmDetailPenyetor', bkm.penyetor_nama || '-');
        if (bkm.customer_nm) {
            setText('bkmDetailRelasi', `Customer: ${bkm.customer_nm}`);
        } else if (bkm.karyawan_nm) {
            setText('bkmDetailRelasi', `Karyawan: ${bkm.karyawan_nm}`);
        } else {
            setText('bkmDetailRelasi', 'Penyetor Langsung');
        }
        setText('bkmDetailKategori', bkm.kategori_label || '-');
        setText('bkmDetailRefBank', bkm.no_referensi_bank || '-');

        setText('bkmDetailKasBank', kasBankNm);
        setText('bkmDetailNoRek', noRek);
        setText('bkmDetailCoaFull', coaText);
        setText('bkmDetailCreatedBy', bkm.created_by || '-');

        setText('bkmDetailTableBadgeCount', `${details.length} Item`);
        setText('bkmDetailFooterInfo', `Menampilkan ${details.length} baris rincian`);
        setText('bkmDetailTerbilang', bkm.terbilang ? `# ${bkm.terbilang} #` : '-');
        setText('bkmDetailCatatan', bkm.catatan || 'Tidak ada catatan tambahan.');

        const tbody = document.getElementById('bkmDetailItemsTbody');
        if (tbody) {
            if (details.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="mac-bkm-table-empty">Tidak ada rincian penerimaan.</td></tr>';
            } else {
                tbody.innerHTML = details.map(function (item, idx) {
                    return `
                        <tr>
                            <td class="col-no tabular-nums">${idx + 1}</td>
                            <td class="mac-bkm-item-desc">${escapeHtml(item.uraian || '-')}</td>
                            <td class="col-right tabular-nums">${escapeHtml(formatQty(item.qty))}</td>
                            <td class="col-center">${escapeHtml(item.satuan || '-')}</td>
                            <td class="col-right tabular-nums">${escapeHtml(formatRupiah(item.harga_satuan))}</td>
                            <td class="col-right mac-bkm-subtotal-val tabular-nums">${escapeHtml(formatRupiah(item.nominal))}</td>
                        </tr>
                    `;
                }).join('');
            }
        }

        const btnFullHeader = document.getElementById('btnBkmDetailFullHeader');
        const btnFullFooter = document.getElementById('btnBkmDetailFullView');
        const btnPrint = document.getElementById('btnBkmDetailPrint');
        const btnVoid = document.getElementById('btnBkmDetailVoid');

        if (btnFullHeader) btnFullHeader.href = showUrl;
        if (btnFullFooter) btnFullFooter.href = showUrl;
        if (btnPrint) btnPrint.href = printUrl;

        if (btnVoid) {
            if (perms.can_void) {
                btnVoid.classList.remove('is-hidden');
                btnVoid.onclick = function () {
                    const savedTrigger = lastModalTriggerEl;
                    closeBkmDetailModal(true);
                    openModalVoidBkm(bkm.bkm_id, bkm.bkm_no, totalRp, kasBankNm, savedTrigger);
                };
            } else {
                btnVoid.classList.add('is-hidden');
                btnVoid.onclick = null;
            }
        }
    }

    function openBkmDetailModal(bkmId, triggerEl) {
        closeAllActionDropdowns(false);

        const modal = document.getElementById('modalDetailBkm');
        if (!modal) return;

        lastModalTriggerEl = triggerEl || document.activeElement;

        const spinner = document.getElementById('bkmDetailLoadingSpinner');
        const content = document.getElementById('bkmDetailContentBody');
        const errorBox = document.getElementById('bkmDetailErrorState');

        if (spinner) spinner.classList.remove('is-hidden');
        if (content) content.classList.add('is-hidden');
        if (errorBox) errorBox.classList.add('is-hidden');

        modal.classList.add('is-open');
        syncBodyScrollLock();

        const firstBtn = modal.querySelector('.mac-bkm-dot.red');
        if (firstBtn) firstBtn.focus();

        if (detailFetchController) {
            detailFetchController.abort();
        }
        detailFetchController = new AbortController();

        fetch(`${getBaseUrl()}/${bkmId}`, {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            signal: detailFetchController.signal
        })
            .then(async function (response) {
                const payload = await response.json().catch(function () {
                    return {};
                });
                if (!response.ok) {
                    throw new Error(payload.message || `HTTP ${response.status}`);
                }
                return payload;
            })
            .then(function (result) {
                if (result.status === 'success' && result.data) {
                    renderBkmDetail(result.data);
                } else {
                    showBkmDetailError(result.message || 'Gagal memuat rincian Bukti Kas Masuk.');
                }
            })
            .catch(function (err) {
                if (err && err.name === 'AbortError') return;
                showBkmDetailError('Terjadi kesalahan saat memuat dokumen BKM: ' + (err.message || 'Koneksi gagal'));
            });
    }

    function closeBkmDetailModal(skipRestoreFocus) {
        if (detailFetchController) {
            detailFetchController.abort();
            detailFetchController = null;
        }

        const modal = document.getElementById('modalDetailBkm');
        if (!modal || !modal.classList.contains('is-open')) return;

        modal.classList.remove('is-open');
        const dialog = modal.querySelector('.mac-bkm-dialog');
        if (dialog) dialog.classList.remove('is-maximized');
        syncBodyScrollLock();

        if (!skipRestoreFocus) {
            restoreTriggerFocus();
        }
    }

    function toggleBkmDetailMaximize() {
        const dialog = document.querySelector('#modalDetailBkm .mac-bkm-dialog');
        if (dialog) {
            dialog.classList.toggle('is-maximized');
        }
    }

    /* Verification modal (shared with show.blade.php) */
    function openModalVerifikasiBkm(bkmId, bkmNo, penyetor, kasBank, totalRp, tglTerima, triggerEl) {
        closeAllActionDropdowns(false);
        lastModalTriggerEl = triggerEl || document.activeElement;

        const modal = document.getElementById('modalVerifikasiBkm');
        const form = document.getElementById('formVerifikasiBkm');
        if (!modal || !form) return;

        form.action = `${getBaseUrl()}/${bkmId}/verifikasi-jurnal`;

        const labelBkmNo = document.getElementById('verifBkmNo');
        const labelTgl = document.getElementById('verifBkmTgl');
        const labelPenyetor = document.getElementById('verifBkmPenyetor');
        const labelKasBank = document.getElementById('verifBkmKasBank');
        const labelTotal = document.getElementById('verifBkmTotal');
        const selectCoa = document.getElementById('verifCoaId');
        const inputTgl = document.getElementById('verifTglJurnal');

        if (labelBkmNo) labelBkmNo.textContent = bkmNo || '-';
        if (labelTgl) labelTgl.textContent = tglTerima || '-';
        if (labelPenyetor) labelPenyetor.textContent = penyetor || '-';
        if (labelKasBank) labelKasBank.textContent = kasBank || '-';
        if (labelTotal) labelTotal.textContent = totalRp || 'Rp 0';
        if (selectCoa) selectCoa.value = '';
        if (inputTgl) inputTgl.value = '';

        modal.classList.add('is-open');
        syncBodyScrollLock();

        setTimeout(function () {
            if (selectCoa) selectCoa.focus();
        }, 50);
    }

    function closeModalVerifikasiBkm() {
        const modal = document.getElementById('modalVerifikasiBkm');
        if (!modal || !modal.classList.contains('is-open')) return;

        modal.classList.remove('is-open');
        syncBodyScrollLock();
        restoreTriggerFocus();
    }

    /* Void danger modal (shared with show.blade.php; kasBankNm and triggerEl optional) */
    function openModalVoidBkm(bkmId, bkmNo, totalRp, kasBankNm, triggerEl) {
        closeAllActionDropdowns(false);
        lastModalTriggerEl = triggerEl || document.activeElement;

        const modal = document.getElementById('modalVoidBkm');
        const form = document.getElementById('formVoidBkm');
        if (!modal || !form) return;

        form.action = `${getBaseUrl()}/${bkmId}/void`;

        const labelBkmNo = document.getElementById('voidBkmNo');
        const labelKasBank = document.getElementById('voidBkmKasBank');
        const rowKasBank = document.getElementById('voidBkmKasBankRow');
        const labelTotal = document.getElementById('voidBkmTotal');
        const inputAlasan = document.getElementById('voidAlasan');

        if (labelBkmNo) labelBkmNo.textContent = bkmNo || '-';
        if (labelTotal) labelTotal.textContent = totalRp || 'Rp 0';

        if (rowKasBank && labelKasBank) {
            if (kasBankNm) {
                labelKasBank.textContent = kasBankNm;
                rowKasBank.classList.remove('is-hidden');
            } else {
                rowKasBank.classList.add('is-hidden');
            }
        }

        if (inputAlasan) {
            inputAlasan.value = '';
        }

        modal.classList.add('is-open');
        syncBodyScrollLock();

        setTimeout(function () {
            if (inputAlasan) inputAlasan.focus();
        }, 50);
    }

    function closeModalVoidBkm() {
        const modal = document.getElementById('modalVoidBkm');
        if (!modal || !modal.classList.contains('is-open')) return;

        modal.classList.remove('is-open');
        syncBodyScrollLock();
        restoreTriggerFocus();
    }

    /* Live AJAX filter without page reload or losing search cursor focus */
    function initBkmLiveFilter() {
        const form = document.getElementById('bkmFilterForm');
        const wrapper = document.getElementById('bkmTableWrapper');
        if (!form || !wrapper) return;

        const searchInput = document.getElementById('bkmSearchInput');
        const statusInput = document.getElementById('bkmFilterStatus');
        const perPageInput = document.getElementById('bkmFilterPerPage');
        const resetBtn = document.getElementById('bkmResetFilterBtn');
        const totalBadgeEl = document.getElementById('bkmTotalBadgeCount');
        const loadingTextEl = document.getElementById('bkmLiveLoadingText');
        const errorBox = document.getElementById('bkmLiveFilterError');
        const errorText = document.getElementById('bkmLiveFilterErrorText');
        const retryBtn = document.getElementById('bkmLiveFilterRetry');
        const instantFields = form.querySelectorAll(
            'input[name="tgl_mulai"], input[name="tgl_selesai"], select[name="kategori"], select[name="kas_bank_id"], select[name="metode_terima"]'
        );

        const FILTER_KEYS = ['search', 'tgl_mulai', 'tgl_selesai', 'kategori', 'kas_bank_id', 'metode_terima'];
        const DEBOUNCE_MS = 350;

        let debounceTimer = null;
        let activeFilterController = null;
        let lastRequestedPage = 1;

        function getCleanBaseUrl() {
            const action = form.getAttribute('action') || getBaseUrl();
            return action.split('?')[0];
        }

        function buildQueryState(pageNumber) {
            const formData = new FormData(form);
            const cleanParams = new URLSearchParams();
            let hasActiveFilter = false;

            const statusVal = String(formData.get('status') || 'ALL').trim().toUpperCase() || 'ALL';
            if (statusVal !== 'ALL') {
                cleanParams.set('status', statusVal);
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
                activeStatus: statusVal
            };
        }

        function syncResetButton(hasActiveFilter) {
            if (!resetBtn) return;
            resetBtn.classList.toggle('is-hidden', !hasActiveFilter);
        }

        function syncStatusTabs(activeStatus, cleanParams, baseUrl, statusCounts) {
            document.querySelectorAll('.bkm-status-tab[data-bkm-status-tab]').forEach(function (tab) {
                const tabStatus = (tab.getAttribute('data-bkm-status-tab') || 'ALL').toUpperCase();
                const isActive = tabStatus === activeStatus;
                tab.classList.toggle('active', isActive);
                tab.setAttribute('aria-selected', isActive ? 'true' : 'false');

                const tabParams = new URLSearchParams(cleanParams);
                tabParams.delete('page');
                if (tabStatus === 'ALL') {
                    tabParams.delete('status');
                } else {
                    tabParams.set('status', tabStatus);
                }
                const tabQuery = tabParams.toString();
                tab.setAttribute('href', tabQuery ? `${baseUrl}?${tabQuery}` : baseUrl);
            });

            if (statusCounts && typeof statusCounts === 'object') {
                ['all', 'draft', 'posted', 'void'].forEach(function (key) {
                    if (Object.prototype.hasOwnProperty.call(statusCounts, key)) {
                        const countEl = document.querySelector(`[data-bkm-tab-count="${key}"]`);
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
                errorText.textContent = message || 'Gagal memuat daftar BKM. Periksa koneksi jaringan lalu coba lagi.';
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
                showErrorState('Gagal memperbarui daftar BKM: ' + (err && err.message ? err.message : 'Koneksi gagal'));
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
            if (statusInput) statusInput.value = 'ALL';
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

        document.querySelectorAll('.bkm-status-tab[data-bkm-status-tab]').forEach(function (tab) {
            tab.addEventListener('click', function (e) {
                if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button !== 0) return;
                e.preventDefault();
                if (debounceTimer) {
                    clearTimeout(debounceTimer);
                    debounceTimer = null;
                }
                if (statusInput) {
                    statusInput.value = (tab.getAttribute('data-bkm-status-tab') || 'ALL').toUpperCase();
                }
                executeLiveFilter(1);
            });
        });

        document.addEventListener('click', function (e) {
            const resetLink = e.target.closest('a[data-bkm-reset="true"]');
            if (resetLink && !e.ctrlKey && !e.metaKey && !e.shiftKey && !e.altKey && e.button === 0) {
                e.preventDefault();
                resetAllFilters();
            }
        });

        wrapper.addEventListener('click', function (e) {
            const pageLink = e.target.closest('a.bkm-page-btn, a.bkm-page-number');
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

    /* Global event wiring */
    document.addEventListener('DOMContentLoaded', function () {
        initBkmLiveFilter();
    });

    document.addEventListener('click', function (e) {
        const previewLink = e.target.closest('a[data-bkm-preview]');
        if (previewLink && !e.ctrlKey && !e.metaKey && !e.shiftKey && !e.altKey && e.button === 0) {
            const bkmId = previewLink.getAttribute('data-bkm-preview');
            if (bkmId && document.getElementById('modalDetailBkm')) {
                e.preventDefault();
                openBkmDetailModal(bkmId, previewLink);
                return;
            }
        }

        if (activeDropdownMenu && !e.target.closest('.btn-action-trigger') && !e.target.closest('.action-dropdown-menu')) {
            closeAllActionDropdowns(false);
        }

        const backdrop = e.target.closest('.bkm-modal-backdrop');
        if (backdrop && e.target === backdrop) {
            const kind = backdrop.getAttribute('data-modal-backdrop');
            if (kind === 'detail') closeBkmDetailModal(false);
            if (kind === 'void') closeModalVoidBkm();
            if (kind === 'verifikasi') closeModalVerifikasiBkm();
        }
    });

    window.addEventListener('scroll', function () {
        if (activeDropdownMenu) {
            closeAllActionDropdowns(false);
        }
    }, true);

    window.addEventListener('resize', function () {
        if (activeDropdownMenu) {
            closeAllActionDropdowns(false);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;

        if (activeDropdownMenu) {
            closeAllActionDropdowns(true);
            return;
        }

        const detailModal = document.getElementById('modalDetailBkm');
        if (detailModal && detailModal.classList.contains('is-open')) {
            closeBkmDetailModal(false);
            return;
        }

        const voidModal = document.getElementById('modalVoidBkm');
        if (voidModal && voidModal.classList.contains('is-open')) {
            closeModalVoidBkm();
            return;
        }

        const verifModal = document.getElementById('modalVerifikasiBkm');
        if (verifModal && verifModal.classList.contains('is-open')) {
            closeModalVerifikasiBkm();
        }
    });

    /* Expose handlers referenced by Blade attributes and show.blade.php */
    window.toggleSmartActionDropdown = toggleSmartActionDropdown;
    window.closeAllActionDropdowns = closeAllActionDropdowns;
    window.changeBkmPerPage = changeBkmPerPage;
    window.jumpToBkmPage = jumpToBkmPage;
    window.openBkmDetailModal = openBkmDetailModal;
    window.closeBkmDetailModal = closeBkmDetailModal;
    window.toggleBkmDetailMaximize = toggleBkmDetailMaximize;
    window.openModalVoidBkm = openModalVoidBkm;
    window.closeModalVoidBkm = closeModalVoidBkm;
    window.openModalVerifikasiBkm = openModalVerifikasiBkm;
    window.closeModalVerifikasiBkm = closeModalVerifikasiBkm;
})();
