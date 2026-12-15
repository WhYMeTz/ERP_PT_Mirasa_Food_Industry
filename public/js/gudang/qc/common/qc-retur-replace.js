(function () {
    'use strict';

    function initQcReturReplace() {
        const wrap = document.getElementById('qcReturReplaceWrap');
        const select = document.getElementById('qcReturSelect');
        if (!wrap || !select) {
            return;
        }

        const openReplaceUrl = select.getAttribute('data-open-replace-url') || '';
        const initialReturId = select.getAttribute('data-initial-retur-id') || '';
        const infoEl = document.getElementById('qcReturReplaceInfo');
        const bannerEl = document.getElementById('qcReturInfoBanner');
        const hiddenLockedInput = document.getElementById('qcReturIdLockedHidden');
        const lockedBadgeEl = document.getElementById('qcReturLockedBadge');
        const supplierSelect = document.querySelector('select[name="supplier_id"]');
        const poSelect = document.querySelector('select[name="po_id"]');

        if (!openReplaceUrl || !supplierSelect) {
            return;
        }

        let lastReturs = [];
        let fetchTimer = null;

        function setVisible(el, visible) {
            if (!el) return;
            el.classList.toggle('is-hidden', !visible);
            el.style.display = visible ? 'block' : 'none';
        }

        function setSelectLocked(isLocked, lockedVal = '') {
            if (isLocked) {
                const val = (lockedVal !== undefined && lockedVal !== null && lockedVal !== '')
                    ? String(lockedVal)
                    : String(select.value || '');
                if (val && Array.from(select.options).some(o => o.value === val)) {
                    select.value = val;
                }
                select.disabled = true;
                select.classList.add('is-locked-field');
                select.removeAttribute('name');
                if (hiddenLockedInput) {
                    hiddenLockedInput.setAttribute('name', 'retur_id');
                    hiddenLockedInput.value = val;
                }
                if (lockedBadgeEl) {
                    lockedBadgeEl.classList.remove('is-hidden');
                }
            } else {
                select.disabled = false;
                select.classList.remove('is-locked-field');
                select.setAttribute('name', 'retur_id');
                if (hiddenLockedInput) {
                    hiddenLockedInput.removeAttribute('name');
                    hiddenLockedInput.value = '';
                }
                if (lockedBadgeEl) {
                    lockedBadgeEl.classList.add('is-hidden');
                }
            }
        }

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function renderBanner(returObj) {
            if (!bannerEl) return;
            if (!returObj) {
                bannerEl.innerHTML = '';
                setVisible(bannerEl, false);
                return;
            }

            const items = Array.isArray(returObj.items) ? returObj.items : [];
            const itemsHtml = items.map(item => {
                const qtyFmt = Number(item.sisa_replace_qty || 0).toLocaleString('id-ID');
                const satuan = item.satuan || 'Unit';
                return `<li><strong>${escapeHtml(item.barang_nm)}</strong> &mdash; Sisa pengganti: ${escapeHtml(qtyFmt)} ${escapeHtml(satuan)}</li>`;
            }).join('');

            bannerEl.innerHTML = `
                <div class="qc-retur-info-banner-head">
                    <span class="qc-retur-info-banner-title">Barang Pengganti Retur: ${escapeHtml(returObj.retur_no || '-')}</span>
                    <span class="qc-retur-info-banner-date">Tgl Retur: ${escapeHtml(returObj.retur_tgl_fmt || '-')}</span>
                </div>
                ${itemsHtml ? `<ul class="qc-retur-info-banner-items">${itemsHtml}</ul>` : ''}
            `;
            setVisible(bannerEl, true);
        }

        function syncBannerFromSelection() {
            const selectedId = select.value;
            if (!selectedId) {
                renderBanner(null);
                return;
            }
            const matched = lastReturs.find(r => String(r.retur_id) === String(selectedId)) || null;
            renderBanner(matched);
        }

        function fetchReturs() {
            const supplierId = supplierSelect.value;
            const poId = poSelect ? poSelect.value : '';

            if (!supplierId) {
                const keepSelected = initialReturId && select.value === initialReturId;
                if (!keepSelected) {
                    lastReturs = [];
                    setSelectLocked(false, '');
                    select.innerHTML = '<option value="">-- Tidak Ditautkan ke Retur --</option>';
                    select.value = '';
                    setVisible(wrap, false);
                    if (infoEl) infoEl.textContent = '';
                    renderBanner(null);
                }
                return;
            }

            const params = new URLSearchParams({ supplier_id: String(supplierId) });
            if (poId) {
                params.set('po_id', String(poId));
            }

            fetch(`${openReplaceUrl}?${params.toString()}`, { headers: { 'Accept': 'application/json' } })
                .then(res => res.json())
                .then(json => {
                    const returs = Array.isArray(json.returs) ? json.returs : [];
                    lastReturs = returs;

                    const currentVal = select.value || initialReturId || '';
                    const preservedOpt = currentVal
                        ? Array.from(select.options).find(o => o.value === String(currentVal))
                        : null;
                    const preservedText = preservedOpt ? preservedOpt.textContent : '';

                    select.innerHTML = '<option value="">-- Tidak Ditautkan ke Retur --</option>';
                    let foundSelected = false;

                    returs.forEach(r => {
                        const opt = document.createElement('option');
                        opt.value = String(r.retur_id);
                        const poTag = r.po_no ? `PO ${r.po_no}` : 'Non-PO';
                        opt.textContent = `${r.retur_no} • ${poTag} (${r.retur_tgl_fmt || '-'} | Sisa: ${Number(r.total_sisa_qty || 0).toLocaleString('id-ID')})`;
                        if (currentVal && String(r.retur_id) === String(currentVal)) {
                            opt.selected = true;
                            foundSelected = true;
                        }
                        select.appendChild(opt);
                    });

                    // Auto-select retur REPLACE terbuka pertama jika PO terisi dan belum ada retur yang dipilih
                    if (!foundSelected && !currentVal && poId && returs.length === 1) {
                        select.value = String(returs[0].retur_id);
                        foundSelected = true;
                    }

                    if (currentVal && !foundSelected && preservedText) {
                        const opt = document.createElement('option');
                        opt.value = String(currentVal);
                        opt.textContent = preservedText;
                        opt.selected = true;
                        select.appendChild(opt);
                        foundSelected = true;
                    }

                    const shouldLock = Boolean(poId) && Boolean(select.value) && (
                        returs.length === 1 || Boolean(initialReturId)
                    );
                    setSelectLocked(shouldLock, select.value);

                    setVisible(wrap, returs.length > 0 || foundSelected);
                    if (infoEl) {
                        infoEl.textContent = returs.length > 0
                            ? `${returs.length} retur REPLACE terbuka ditemukan.`
                            : '';
                    }
                    syncBannerFromSelection();
                })
                .catch(() => {});
        }

        function scheduleFetchReturs() {
            if (fetchTimer) {
                clearTimeout(fetchTimer);
            }
            fetchTimer = setTimeout(fetchReturs, 0);
        }

        function hookSupplierHandler() {
            if (typeof window.onSupplierSelected === 'function' && !window.onSupplierSelected.__qcReturHooked) {
                const orig = window.onSupplierSelected;
                const wrapped = function () {
                    const res = orig.apply(this, arguments);
                    scheduleFetchReturs();
                    return res;
                };
                wrapped.__qcReturHooked = true;
                window.onSupplierSelected = wrapped;
            }
        }

        window.refreshQcReturReplace = scheduleFetchReturs;

        supplierSelect.addEventListener('change', scheduleFetchReturs);
        if (poSelect) {
            poSelect.addEventListener('change', scheduleFetchReturs);
        }
        select.addEventListener('change', syncBannerFromSelection);

        hookSupplierHandler();
        setTimeout(hookSupplierHandler, 50);

        if (supplierSelect.value) {
            fetchReturs();
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initQcReturReplace);
    } else {
        initQcReturReplace();
    }
})();
