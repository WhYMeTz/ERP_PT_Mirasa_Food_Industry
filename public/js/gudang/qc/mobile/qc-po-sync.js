(function () {
    'use strict';

    const POLL_INTERVAL_MS = 5000;
    const AWAY_THRESHOLD_MS = 4000;

    function initQcPoSync() {
        const poSelect = document.getElementById('poSelect');
        if (!poSelect) {
            return;
        }

        if (window.qcConfig && window.qcConfig.isEdit) {
            return;
        }

        const syncCfg = window.qcPoSyncConfig || {};
        const syncUrl = poSelect.getAttribute('data-po-sync-url') || syncCfg.url || '';
        const komoditas = poSelect.getAttribute('data-komoditas') || syncCfg.komoditas || '';

        if (!syncUrl) {
            return;
        }

        if (typeof window.poDataMap === 'undefined') {
            window.poDataMap = (window.qcConfig && window.qcConfig.poList)
                || (window.appConfig && window.appConfig.poListData)
                || {};
        }

        let currentSig = '';
        let prevCount = Math.max(0, poSelect.querySelectorAll('option[value]:not([value=""])').length);
        let isFirstSync = true;
        let isFetching = false;
        let activeController = null;
        let lastHiddenAt = 0;

        function syncMapObject(target, posArray) {
            if (!target || typeof target !== 'object') {
                return;
            }
            Object.keys(target).forEach(function (key) {
                delete target[key];
            });
            posArray.forEach(function (po) {
                target[String(po.po_id)] = po;
            });
        }

        function updatePoMaps(posArray) {
            if (window.qcConfig) {
                if (!window.qcConfig.poList || typeof window.qcConfig.poList !== 'object') {
                    window.qcConfig.poList = {};
                }
                syncMapObject(window.qcConfig.poList, posArray);

                if (window.qcConfig.poListData && typeof window.qcConfig.poListData === 'object') {
                    syncMapObject(window.qcConfig.poListData, posArray);
                }
            }

            if (window.appConfig) {
                if (window.appConfig.poListData && typeof window.appConfig.poListData === 'object') {
                    syncMapObject(window.appConfig.poListData, posArray);
                }
                if (window.appConfig.poList && typeof window.appConfig.poList === 'object') {
                    syncMapObject(window.appConfig.poList, posArray);
                }
            }

            if (window.poDataMap && typeof window.poDataMap === 'object') {
                syncMapObject(window.poDataMap, posArray);
            }
        }

        function rebuildPoSelect(posArray) {
            const selectedVal = poSelect.value;

            let emptyOption = poSelect.querySelector('option[value=""]');
            if (!emptyOption) {
                emptyOption = document.createElement('option');
                emptyOption.value = '';
                emptyOption.textContent = '-- Tanpa PO / Kiriman Langsung --';
            } else {
                const emptyText = emptyOption.textContent || '';
                if (/\(\s*\d+\s+PO Tersedia\s*\)/i.test(emptyText)) {
                    emptyOption.textContent = emptyText.replace(/\(\s*\d+\s+PO Tersedia\s*\)/i, '(' + posArray.length + ' PO Tersedia)');
                }
            }

            const fragment = document.createDocumentFragment();
            fragment.appendChild(emptyOption);

            let hasSelected = false;
            posArray.forEach(function (po) {
                const opt = document.createElement('option');
                const poIdStr = String(po.po_id);
                opt.value = poIdStr;
                opt.textContent = po.option_label || (po.po_no + ' • ' + (po.supplier_nm || ''));
                opt.dataset.komoditas = Array.isArray(po.komoditas) ? po.komoditas.join(',') : (po.komoditas || '');
                opt.dataset.supplierId = po.supplier_id != null ? String(po.supplier_id) : '';
                opt.dataset.supplierNm = po.supplier_nm || '';
                opt.dataset.gudangId = po.gudang_id != null ? String(po.gudang_id) : '';
                opt.dataset.hasOpenReplace = po.has_open_replace ? '1' : '0';
                opt.dataset.openReplaceQty = po.open_replace_qty != null ? String(po.open_replace_qty) : '0';
                opt.dataset.search = po.search || '';

                if (selectedVal && poIdStr === String(selectedVal)) {
                    opt.selected = true;
                    hasSelected = true;
                }

                fragment.appendChild(opt);
            });

            poSelect.innerHTML = '';
            poSelect.appendChild(fragment);
            poSelect.value = hasSelected ? selectedVal : '';
        }

        function shouldPause() {
            if (document.visibilityState !== 'visible') {
                return true;
            }
            if (typeof navigator !== 'undefined' && navigator.onLine === false) {
                return true;
            }
            if (document.activeElement === poSelect) {
                return true;
            }
            return false;
        }

        function pollOpenPos() {
            if (isFetching || shouldPause()) {
                return;
            }

            if (activeController) {
                activeController.abort();
            }
            activeController = new AbortController();
            isFetching = true;

            const params = new URLSearchParams();
            if (komoditas) {
                params.set('komoditas', komoditas);
            }
            if (currentSig) {
                params.set('sig', currentSig);
            }
            if (poSelect.value) {
                params.set('po_id', poSelect.value);
            }

            const separator = syncUrl.indexOf('?') === -1 ? '?' : '&';
            const requestUrl = syncUrl + separator + params.toString();

            fetch(requestUrl, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                signal: activeController.signal
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }
                    return response.json();
                })
                .then(function (res) {
                    if (!res || typeof res !== 'object') {
                        return;
                    }

                    if (res.sig) {
                        currentSig = res.sig;
                    }

                    if (res.changed === true && Array.isArray(res.pos)) {
                        const newCount = res.pos.length;
                        updatePoMaps(res.pos);
                        rebuildPoSelect(res.pos);

                        if (!isFirstSync && newCount > prevCount && typeof window.showErpToast === 'function') {
                            window.showErpToast('Daftar PO diperbarui (' + newCount + ' PO tersedia)', 'info');
                        }
                        prevCount = newCount;
                    }

                    isFirstSync = false;
                })
                .catch(function (err) {
                    if (err && err.name === 'AbortError') {
                        return;
                    }
                })
                .finally(function () {
                    isFetching = false;
                });
        }

        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'hidden') {
                lastHiddenAt = Date.now();
                if (activeController) {
                    activeController.abort();
                }
            } else if (document.visibilityState === 'visible') {
                if (lastHiddenAt > 0 && Date.now() - lastHiddenAt >= AWAY_THRESHOLD_MS) {
                    pollOpenPos();
                }
            }
        });

        window.addEventListener('beforeunload', function () {
            if (activeController) {
                activeController.abort();
            }
        });

        pollOpenPos();
        window.setInterval(pollOpenPos, POLL_INTERVAL_MS);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initQcPoSync);
    } else {
        initQcPoSync();
    }
})();
