/**
 * public/js/gudang/pemakaian/pemakaian-edit.js
 * Logika Frontend Edit Pemakaian Bahan Baku & Penolong (BPPB) - ERP PT Mirasa
 */

(function () {
    'use strict';

    const BARANG_LIST = window.appConfig?.barangList || [];
    const EXISTING_DETAILS = window.appConfig?.existingDetails || [];
    let rowIndex = 0;
    let allowFifoOverride = false;

    function showFallbackToast(title, message, type = 'error') {
        let toast = document.getElementById('pkFallbackToast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'pkFallbackToast';
            toast.setAttribute('role', 'alert');
            toast.style.cssText = 'position:fixed;top:16px;right:16px;z-index:9999;max-width:380px;padding:12px 14px;border-radius:10px;border:1px solid #cbd5e1;background:#ffffff;color:#0f172a;box-shadow:0 10px 25px rgba(15,23,42,0.12);font-size:0.8125rem;line-height:1.45;';
            document.body.appendChild(toast);
        }
        const palette = {
            error: { border: '#fecaca', bg: '#fef2f2', color: '#991b1b' },
            warning: { border: '#fde68a', bg: '#fffbeb', color: '#92400e' },
            info: { border: '#cbd5e1', bg: '#f8fafc', color: '#334155' },
            success: { border: '#a7f3d0', bg: '#ecfdf5', color: '#065f46' }
        }[type] || { border: '#fecaca', bg: '#fef2f2', color: '#991b1b' };

        toast.style.borderColor = palette.border;
        toast.style.background = palette.bg;
        toast.style.color = palette.color;
        toast.innerHTML = '';

        const wrapper = document.createElement('div');
        wrapper.style.cssText = 'display:flex;align-items:flex-start;justify-content:space-between;gap:10px;';

        const content = document.createElement('div');
        const titleEl = document.createElement('div');
        titleEl.style.cssText = 'font-weight:700;margin-bottom:2px;';
        titleEl.textContent = String(title || 'Informasi');
        const msgEl = document.createElement('div');
        msgEl.textContent = String(message || '');
        content.appendChild(titleEl);
        content.appendChild(msgEl);

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.textContent = '\u00D7';
        closeBtn.setAttribute('aria-label', 'Tutup pemberitahuan');
        closeBtn.style.cssText = 'background:none;border:none;color:inherit;font-size:1rem;cursor:pointer;line-height:1;padding:0 2px;';
        closeBtn.onclick = function () { toast.style.display = 'none'; };

        wrapper.appendChild(content);
        wrapper.appendChild(closeBtn);
        toast.appendChild(wrapper);
        toast.style.display = 'block';
    }

    function showPemakaianNotice(message, type = 'error', targetEl = null) {
        const resolvedType = ['error', 'warning', 'info', 'success'].includes(type) ? type : 'error';
        const titleMap = {
            error: 'Validasi Pemakaian Bahan',
            warning: 'Perhatian Pemakaian Bahan',
            info: 'Informasi',
            success: 'Berhasil'
        };

        if (!targetEl) {
            const globalBanner = document.getElementById('pemakaianValidationBanner');
            if (globalBanner) {
                globalBanner.style.display = 'none';
                globalBanner.innerHTML = '';
            }
            if (typeof window.showErpToast === 'function') {
                window.showErpToast({
                    type: resolvedType,
                    title: titleMap[resolvedType] || 'Informasi',
                    message: String(message),
                    duration: resolvedType === 'error' ? 6500 : 4500
                });
            } else {
                showFallbackToast(titleMap[resolvedType] || 'Informasi', String(message), resolvedType);
            }
            return;
        }

        const styles = {
            error: { bg: '#fef2f2', border: '#fecaca', color: '#991b1b' },
            warning: { bg: '#fffbeb', border: '#fde68a', color: '#92400e' },
            info: { bg: '#f8fafc', border: '#cbd5e1', color: '#334155' },
            success: { bg: '#ecfdf5', border: '#a7f3d0', color: '#065f46' }
        };
        const st = styles[resolvedType] || styles.error;
        targetEl.style.display = 'block';
        targetEl.style.background = st.bg;
        targetEl.style.border = `1px solid ${st.border}`;
        targetEl.style.color = st.color;
        targetEl.style.borderRadius = '10px';
        targetEl.style.padding = '0.75rem 1rem';
        targetEl.innerHTML = `<div style="display:flex;align-items:flex-start;justify-content:space-between;gap:0.75rem;">
            <span style="font-size:0.825rem;font-weight:600;line-height:1.45;">${String(message).replace(/\n/g, '<br>')}</span>
            <button type="button" onclick="this.closest('[id]').style.display='none'" style="background:none;border:none;color:${st.color};font-size:1.1rem;cursor:pointer;line-height:1;padding:0 2px;">&times;</button>
        </div>`;
        targetEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function clearPemakaianNotice() {
        const banner = document.getElementById('pemakaianValidationBanner');
        if (banner) {
            banner.style.display = 'none';
            banner.innerHTML = '';
        }
    }

    function showPemakaianConfirm(title, message, onConfirm, confirmLabel = 'Ya, Lanjutkan') {
        let modal = document.getElementById('modalPemakaianInlineConfirm');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'modalPemakaianInlineConfirm';
            modal.className = 'pk-modal-overlay';
            modal.innerHTML = `
                <div class="pk-modal-box is-warning" style="max-width:480px;">
                    <div class="pk-modal-head is-warning">
                        <div class="pk-modal-head-left">
                            <div class="pk-modal-head-icon is-warning">
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            </div>
                            <div>
                                <h3 id="pkInlineConfirmTitle" class="pk-modal-head-title">Konfirmasi</h3>
                            </div>
                        </div>
                        <button type="button" id="pkInlineConfirmClose" class="pk-modal-close-btn" title="Tutup">&times;</button>
                    </div>
                    <div class="pk-modal-body-pad">
                        <p id="pkInlineConfirmMsg" style="font-size:0.85rem;color:#334155;line-height:1.5;margin:0 0 1.15rem 0;"></p>
                        <div class="pk-modal-footer-end">
                            <button type="button" id="pkInlineConfirmCancel" class="btn-modal-outline">Batal</button>
                            <button type="button" id="pkInlineConfirmOk" class="btn-modal-dark">Ya, Lanjutkan</button>
                        </div>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        }
        document.getElementById('pkInlineConfirmTitle').textContent = title;
        document.getElementById('pkInlineConfirmMsg').innerHTML = String(message).replace(/\n/g, '<br>');
        const okBtn = document.getElementById('pkInlineConfirmOk');
        const cancelBtn = document.getElementById('pkInlineConfirmCancel');
        const closeBtn = document.getElementById('pkInlineConfirmClose');
        okBtn.textContent = confirmLabel;
        const closeModal = () => { modal.style.display = 'none'; };
        cancelBtn.onclick = closeModal;
        closeBtn.onclick = closeModal;
        okBtn.onclick = () => {
            closeModal();
            if (typeof onConfirm === 'function') onConfirm();
        };
        modal.style.display = 'flex';
    }

    function getSelectedGudangId() {
        const el = document.getElementById('gudang_id');
        return el ? el.value : '';
    }

    function isPackagingOption(opt) {
        if (!opt || !opt.value) return false;
        const valUpper = (opt.value || '').toUpperCase();
        const groupLabelUpper = (opt.parentElement && opt.parentElement.tagName === 'OPTGROUP' ? opt.parentElement.label : '').toUpperCase();
        return valUpper.includes('PACKAGING') || valUpper.includes('PENGEMASAN') || valUpper.includes('PACKING')
            || groupLabelUpper.includes('PENGEMASAN') || groupLabelUpper.includes('FG');
    }

    function isPackagingMode() {
        const tujuanInput = document.getElementById('tujuan_pemakaian');
        if (!tujuanInput) return false;
        if (tujuanInput.tagName === 'SELECT' && tujuanInput.selectedIndex >= 0) {
            const opt = tujuanInput.options[tujuanInput.selectedIndex];
            if (opt && typeof opt.dataset.isPackaging !== 'undefined') {
                return opt.dataset.isPackaging === '1';
            }
            if (opt && opt.value) return isPackagingOption(opt);
        }
        const tujuanUpper = (tujuanInput.value || '').toUpperCase();
        if (tujuanUpper) {
            return tujuanUpper.includes('PACKAGING') || tujuanUpper.includes('PENGEMASAN') || tujuanUpper.includes('PACKING');
        }
        return document.getElementById('btnModeFg')?.classList.contains('active') || false;
    }

    function syncSearchableSelect(selectElOrId) {
        const selectEl = typeof selectElOrId === 'string'
            ? document.getElementById(selectElOrId)
            : selectElOrId;
        if (selectEl && typeof selectEl._syncCombobox === 'function') {
            selectEl._syncCombobox();
        }
    }

    function closeAllSearchableComboboxes(exceptDropdown = null) {
        document.querySelectorAll('.pk-combobox-dropdown.is-open').forEach(dd => {
            if (dd !== exceptDropdown && typeof dd._closeOwner === 'function') {
                dd._closeOwner(true);
            }
        });
    }

    function initSearchableSelect(selectElOrId, { placeholder = 'Ketik untuk mencari...', minDropdownWidth = 0 } = {}) {
        const selectEl = typeof selectElOrId === 'string'
            ? document.getElementById(selectElOrId)
            : selectElOrId;
        if (!selectEl || selectEl.tagName !== 'SELECT') return;
        if (selectEl.dataset.comboboxReady === '1') {
            syncSearchableSelect(selectEl);
            return;
        }
        selectEl.dataset.comboboxReady = '1';

        const wrap = document.createElement('div');
        wrap.className = 'pk-combobox-wrap';
        selectEl.parentNode.insertBefore(wrap, selectEl);
        wrap.appendChild(selectEl);

        selectEl.classList.add('pk-combobox-native-hidden');
        selectEl.tabIndex = -1;
        selectEl.setAttribute('aria-hidden', 'true');

        const defaultOpt = selectEl.querySelector('option[value=""]');
        const resolvedPlaceholder = (defaultOpt ? defaultOpt.textContent.trim() : '') || placeholder;

        const isRequired = selectEl.required || selectEl.hasAttribute('required');
        if (isRequired) {
            selectEl.dataset.wasRequired = '1';
            selectEl.required = false;
        }

        const input = document.createElement('input');
        input.type = 'text';
        input.className = 'toolbar-input pk-combobox-input';
        input.placeholder = resolvedPlaceholder;
        if (isRequired) {
            input.required = true;
        }
        input.autocomplete = 'off';
        input.spellcheck = false;
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-expanded', 'false');

        const chevronBtn = document.createElement('button');
        chevronBtn.type = 'button';
        chevronBtn.className = 'pk-combobox-chevron';
        chevronBtn.tabIndex = -1;
        chevronBtn.setAttribute('aria-label', 'Buka daftar pilihan');
        chevronBtn.innerHTML = '<svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>';

        wrap.appendChild(input);
        wrap.appendChild(chevronBtn);

        const dropdown = document.createElement('div');
        dropdown.className = 'pk-combobox-dropdown';
        dropdown.setAttribute('role', 'listbox');
        document.body.appendChild(dropdown);

        let renderedItems = [];
        let highlightedIdx = -1;

        function getSelectedText() {
            const opt = selectEl.options[selectEl.selectedIndex];
            if (!opt || opt.value === '' || opt.hidden || opt.disabled) return '';
            return opt.textContent.trim();
        }

        function syncFromSelect() {
            const curDefaultOpt = selectEl.querySelector('option[value=""]');
            const nextPlaceholder = (curDefaultOpt ? curDefaultOpt.textContent.trim() : '') || placeholder;
            if (nextPlaceholder) {
                input.placeholder = nextPlaceholder;
            }
            if (!dropdown.classList.contains('is-open')) {
                input.value = getSelectedText();
            }
            const hasErr = selectEl.classList.contains('is-invalid') || selectEl.classList.contains('pk-input-error');
            input.classList.toggle('is-invalid', hasErr);
            input.classList.toggle('pk-input-error', hasErr);
            if (dropdown.classList.contains('is-open')) {
                renderOptions(input.value === getSelectedText() ? '' : input.value);
            }
        }

        function positionDropdown() {
            const rect = input.getBoundingClientRect();
            const viewportH = window.innerHeight;
            const viewportW = window.innerWidth;
            const desiredWidth = Math.max(rect.width, minDropdownWidth || 0);
            const finalWidth = Math.min(desiredWidth, viewportW - 16);
            let left = rect.left;
            if (left + finalWidth > viewportW - 8) {
                left = Math.max(8, viewportW - finalWidth - 8);
            }

            dropdown.style.width = finalWidth + 'px';
            dropdown.style.left = left + 'px';

            const spaceBelow = viewportH - rect.bottom - 8;
            const spaceAbove = rect.top - 8;
            const maxH = 280;
            if (spaceBelow < 180 && spaceAbove > spaceBelow) {
                const availH = Math.min(maxH, spaceAbove);
                dropdown.style.maxHeight = availH + 'px';
                dropdown.style.top = 'auto';
                dropdown.style.bottom = (viewportH - rect.top + 4) + 'px';
            } else {
                const availH = Math.min(maxH, Math.max(140, spaceBelow));
                dropdown.style.maxHeight = availH + 'px';
                dropdown.style.bottom = 'auto';
                dropdown.style.top = (rect.bottom + 4) + 'px';
            }
        }

        function highlightAt(idx) {
            const optionEls = Array.from(dropdown.querySelectorAll('.pk-combobox-option'));
            optionEls.forEach(el => el.classList.remove('is-highlighted'));
            if (idx < 0 || idx >= optionEls.length) {
                highlightedIdx = -1;
                return;
            }
            highlightedIdx = idx;
            const target = optionEls[idx];
            target.classList.add('is-highlighted');
            target.scrollIntoView({ block: 'nearest' });
        }

        function selectValue(val) {
            selectEl.value = val;
            input.value = getSelectedText();
            selectEl.classList.remove('is-invalid', 'pk-input-error');
            input.classList.remove('is-invalid', 'pk-input-error');
            closeDropdown(true);
            selectEl.dispatchEvent(new Event('change', { bubbles: true }));
        }

        function renderOptions(queryText) {
            const tokens = (queryText || '').trim().toLowerCase().split(/\s+/).filter(Boolean);
            const allOptions = Array.from(selectEl.options);
            const currentVal = selectEl.value;

            dropdown.innerHTML = '';
            renderedItems = [];
            let lastGroupLabel = null;

            allOptions.forEach(opt => {
                if (opt.hidden || opt.disabled) return;
                if (opt.value === '' && tokens.length > 0) return;

                const text = opt.textContent.trim();
                const searchHaystack = (
                    text + ' ' +
                    (opt.dataset.nomor || '') + ' ' +
                    (opt.dataset.nama || '')
                ).toLowerCase();

                if (tokens.length > 0 && !tokens.every(t => searchHaystack.includes(t))) {
                    return;
                }

                const parentGroup = opt.parentElement && opt.parentElement.tagName === 'OPTGROUP'
                    ? opt.parentElement
                    : null;
                if (parentGroup && !parentGroup.hidden && !parentGroup.disabled) {
                    const gLabel = parentGroup.label || '';
                    if (gLabel && gLabel !== lastGroupLabel) {
                        const groupEl = document.createElement('div');
                        groupEl.className = 'pk-combobox-group-label';
                        groupEl.textContent = gLabel;
                        dropdown.appendChild(groupEl);
                        lastGroupLabel = gLabel;
                    }
                }

                const itemEl = document.createElement('div');
                itemEl.className = 'pk-combobox-option';
                if (opt.value === '') itemEl.classList.add('is-placeholder');
                if (opt.value === currentVal && currentVal !== '') itemEl.classList.add('is-selected');
                itemEl.setAttribute('role', 'option');
                itemEl.setAttribute('aria-selected', opt.value === currentVal ? 'true' : 'false');
                itemEl.dataset.value = opt.value;
                itemEl.textContent = text;

                itemEl.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    selectValue(opt.value);
                });

                dropdown.appendChild(itemEl);
                renderedItems.push({ opt, el: itemEl });
            });

            if (renderedItems.length === 0) {
                const emptyEl = document.createElement('div');
                emptyEl.className = 'pk-combobox-empty';
                emptyEl.textContent = 'Tidak ada data yang cocok.';
                dropdown.appendChild(emptyEl);
                highlightedIdx = -1;
            } else {
                const selectedIdx = renderedItems.findIndex(x => x.opt.value === currentVal && currentVal !== '');
                const firstNonPlaceholderIdx = renderedItems.findIndex(x => x.opt.value !== '');
                const initIdx = selectedIdx >= 0 ? selectedIdx : (firstNonPlaceholderIdx >= 0 ? firstNonPlaceholderIdx : 0);
                highlightAt(initIdx);
            }
        }

        function openDropdown(showAll = false) {
            closeAllSearchableComboboxes(dropdown);
            renderOptions(showAll ? '' : input.value);
            positionDropdown();
            dropdown.classList.add('is-open');
            input.classList.add('is-open');
            input.setAttribute('aria-expanded', 'true');
        }

        function closeDropdown(restoreText = true) {
            dropdown.classList.remove('is-open');
            input.classList.remove('is-open');
            input.setAttribute('aria-expanded', 'false');
            highlightedIdx = -1;
            if (restoreText) {
                input.value = getSelectedText();
            }
        }

        dropdown._closeOwner = closeDropdown;
        selectEl._syncCombobox = syncFromSelect;
        selectEl._comboboxInput = input;

        input.addEventListener('focus', () => {
            openDropdown(true);
            try { input.select(); } catch (e) {}
        });

        input.addEventListener('click', () => {
            if (!dropdown.classList.contains('is-open')) {
                openDropdown(true);
                try { input.select(); } catch (e) {}
            }
        });

        input.addEventListener('input', () => {
            if (!dropdown.classList.contains('is-open')) {
                openDropdown(false);
            } else {
                renderOptions(input.value);
                positionDropdown();
            }
        });

        input.addEventListener('keydown', (e) => {
            const isOpen = dropdown.classList.contains('is-open');
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (!isOpen) {
                    openDropdown(true);
                } else if (renderedItems.length > 0) {
                    highlightAt((highlightedIdx + 1) % renderedItems.length);
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (!isOpen) {
                    openDropdown(true);
                } else if (renderedItems.length > 0) {
                    highlightAt((highlightedIdx - 1 + renderedItems.length) % renderedItems.length);
                }
            } else if (e.key === 'Enter') {
                if (isOpen) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (highlightedIdx >= 0 && renderedItems[highlightedIdx]) {
                        selectValue(renderedItems[highlightedIdx].opt.value);
                    } else if (renderedItems.length === 1) {
                        selectValue(renderedItems[0].opt.value);
                    }
                }
            } else if (e.key === 'Escape') {
                if (isOpen) {
                    e.preventDefault();
                    e.stopPropagation();
                    closeDropdown(true);
                }
            } else if (e.key === 'Tab') {
                closeDropdown(true);
            }
        });

        chevronBtn.addEventListener('mousedown', (e) => {
            e.preventDefault();
        });

        chevronBtn.addEventListener('click', () => {
            if (dropdown.classList.contains('is-open')) {
                closeDropdown(true);
            } else {
                input.focus();
                openDropdown(true);
            }
        });

        function onDocMouseDown(e) {
            if (!document.body.contains(selectEl)) {
                destroyCombobox();
                return;
            }
            if (!wrap.contains(e.target) && !dropdown.contains(e.target)) {
                if (dropdown.classList.contains('is-open')) {
                    closeDropdown(true);
                }
            }
        }

        function onWinScroll(e) {
            if (!document.body.contains(selectEl)) {
                destroyCombobox();
                return;
            }
            if (dropdown.classList.contains('is-open') && e.target !== dropdown && !dropdown.contains(e.target)) {
                positionDropdown();
            }
        }

        function onWinResize() {
            if (!document.body.contains(selectEl)) {
                destroyCombobox();
                return;
            }
            if (dropdown.classList.contains('is-open')) {
                positionDropdown();
            }
        }

        function destroyCombobox() {
            document.removeEventListener('mousedown', onDocMouseDown);
            window.removeEventListener('scroll', onWinScroll, true);
            window.removeEventListener('resize', onWinResize);
            dropdown.remove();
            delete selectEl._destroyCombobox;
        }

        selectEl._destroyCombobox = destroyCombobox;

        document.addEventListener('mousedown', onDocMouseDown);
        window.addEventListener('scroll', onWinScroll, true);
        window.addEventListener('resize', onWinResize);

        syncFromSelect();
    }

    function cleanupTableComboboxes(tbody) {
        if (!tbody) return;
        tbody.querySelectorAll('.barang-select').forEach(sel => {
            if (typeof sel._destroyCombobox === 'function') {
                sel._destroyCombobox();
            }
        });
    }

    function initRowBarangCombobox(tr) {
        const barangSelect = tr?.querySelector('.barang-select');
        if (!barangSelect) return;
        initSearchableSelect(barangSelect, {
            placeholder: isPackagingMode() ? '-- Pilih WIP / Kemasan / Bumbu --' : '-- Pilih Bahan Produksi --',
            minDropdownWidth: 360
        });
    }

    function filterTujuanLiniByMode(isPack) {
        const tujuanSelect = document.getElementById('tujuan_pemakaian');
        if (!tujuanSelect || tujuanSelect.tagName !== 'SELECT') return;

        const activeMode = isPack ? 'FG' : 'WIP';
        Array.from(tujuanSelect.querySelectorAll('option')).forEach(opt => {
            if (!opt.value) {
                opt.hidden = false;
                opt.disabled = false;
                return;
            }
            const optMode = (opt.dataset.mode || (isPackagingOption(opt) ? 'FG' : 'WIP')).toUpperCase();
            const isVisible = optMode === activeMode;
            opt.hidden = !isVisible;
            opt.disabled = !isVisible;
        });

        Array.from(tujuanSelect.querySelectorAll('optgroup')).forEach(group => {
            const hasVisible = Array.from(group.querySelectorAll('option')).some(o => o.value !== '' && !o.hidden && !o.disabled);
            group.hidden = !hasVisible;
            group.disabled = !hasVisible;
        });

        syncSearchableSelect(tujuanSelect);
    }

    function syncModeSwitcherUI(isPack) {
        const btnWip = document.getElementById('btnModeWip');
        const btnFg = document.getElementById('btnModeFg');
        if (btnWip) {
            btnWip.classList.toggle('active', !isPack);
            btnWip.setAttribute('aria-pressed', !isPack ? 'true' : 'false');
        }
        if (btnFg) {
            btnFg.classList.toggle('active', isPack);
            btnFg.setAttribute('aria-pressed', isPack ? 'true' : 'false');
        }
    }

    function findFirstLiniOption(tujuanSelect, mode) {
        if (!tujuanSelect) return null;
        const optgroups = Array.from(tujuanSelect.querySelectorAll('optgroup'));
        const targetGroup = optgroups.find(group => {
            const lbl = (group.label || '').toUpperCase();
            return mode === 'FG'
                ? (lbl.includes('PENGEMASAN') || lbl.includes('FG'))
                : lbl.includes('WIP');
        });
        if (targetGroup) {
            const firstOpt = Array.from(targetGroup.querySelectorAll('option')).find(o => o.value !== '');
            if (firstOpt) return firstOpt;
        }
        return Array.from(tujuanSelect.options).find(o => {
            if (!o.value) return false;
            return mode === 'FG' ? isPackagingOption(o) : !isPackagingOption(o);
        }) || null;
    }

    function setPemakaianMode(mode) {
        const tujuanSelect = document.getElementById('tujuan_pemakaian');
        if (tujuanSelect) {
            const currentlyPack = isPackagingMode();
            if (mode === 'FG' && !currentlyPack) {
                const firstFgOpt = findFirstLiniOption(tujuanSelect, 'FG');
                if (firstFgOpt) {
                    tujuanSelect.value = firstFgOpt.value;
                }
            } else if (mode === 'WIP' && (currentlyPack || !tujuanSelect.value)) {
                const firstWipOpt = findFirstLiniOption(tujuanSelect, 'WIP');
                if (firstWipOpt) {
                    tujuanSelect.value = firstWipOpt.value;
                }
            }
        }
        updateSidebarInfo();
    }
    window.setPemakaianMode = setPemakaianMode;

    function filterBomOptionsByContext({ autoSelectSingle = true } = {}) {
        const bomSelect = document.getElementById('bom_select') || document.getElementById('bom_id');
        if (!bomSelect) return;

        const isPack = isPackagingMode();
        const targetFgId = document.getElementById('target_barang_jadi_id')?.value || '';
        const options = Array.from(bomSelect.options).filter(opt => opt.value !== '');
        const hasFgBom = options.some(opt => (opt.dataset.jenisBom || '').toUpperCase() === 'FG');
        const hasNonFgBom = options.some(opt => (opt.dataset.jenisBom || '').toUpperCase() !== 'FG');

        const visibleOptions = [];
        options.forEach(opt => {
            const optBarangJadiId = opt.dataset.barangJadiId || '';
            const optJenisBom = (opt.dataset.jenisBom || '').toUpperCase();
            let isVisible = true;

            if (isPack) {
                if (targetFgId !== '') {
                    isVisible = (optBarangJadiId === String(targetFgId));
                } else if (hasFgBom) {
                    isVisible = (optJenisBom === 'FG');
                }
            } else if (hasNonFgBom) {
                isVisible = (optJenisBom !== 'FG');
            }

            opt.hidden = !isVisible;
            opt.disabled = !isVisible;
            if (isVisible) {
                visibleOptions.push(opt);
            }
        });

        const selectedOpt = bomSelect.options[bomSelect.selectedIndex];
        if (bomSelect.value && selectedOpt && (selectedOpt.hidden || selectedOpt.disabled)) {
            bomSelect.value = '';
        }

        if (isPack && targetFgId !== '' && autoSelectSingle && visibleOptions.length === 1) {
            bomSelect.value = visibleOptions[0].value;
        }
        syncBomTargetUnitLabel();
        syncSearchableSelect(bomSelect);
    }

    function syncBomTargetUnitLabel() {
        const bomSelect = document.getElementById('bom_select') || document.getElementById('bom_id');
        const unitLabel = document.getElementById('bomTargetUnitLabel');
        if (!bomSelect || !unitLabel) return;

        const selectedOpt = bomSelect.options[bomSelect.selectedIndex];
        const unit = (selectedOpt && selectedOpt.value && selectedOpt.dataset.satuanTarget)
            ? selectedOpt.dataset.satuanTarget
            : 'Ktn';
        unitLabel.textContent = unit;
    }

    function syncPackagingModeRows(isPack) {
        document.querySelectorAll('[data-mode-cat="WIP"]').forEach(el => {
            el.style.display = isPack ? '' : 'none';
        });
        document.querySelectorAll('[data-mode-cat="BAHAN_BAKU"]').forEach(el => {
            el.style.display = isPack ? 'none' : '';
        });

        document.querySelectorAll('#itemsBody tr').forEach(row => {
            const sel = row.querySelector('.barang-select');
            if (!sel) return;
            const currentVal = sel.value || '';
            const activeChip = row.querySelector('.cat-pill-group .btn-chip.active');
            let activeCat = '';
            if (activeChip) {
                const onclickStr = activeChip.getAttribute('onclick') || '';
                const m = onclickStr.match(/setRowCategory\(this,\s*'([^']*)'\)/);
                if (m) activeCat = m[1];
                if ((isPack && activeCat === 'BAHAN_BAKU') || (!isPack && activeCat === 'WIP')) {
                    activeCat = '';
                    row.querySelectorAll('.cat-pill-group .btn-chip').forEach(c => c.classList.remove('active'));
                    row.querySelector('.cat-pill-group .btn-chip')?.classList.add('active');
                }
            }
            sel.innerHTML = renderBarangOptions(currentVal, activeCat);
            if (currentVal && !sel.querySelector(`option[value="${currentVal}"]`)) {
                sel.value = '';
            }
            syncSearchableSelect(sel);
        });
    }

    function updateSidebarInfo() {
        const gdgSelect = document.getElementById('gudang_id');
        const sideGdg = document.getElementById('sideGudangName');
        if (sideGdg && gdgSelect) {
            if (gdgSelect.tagName === 'SELECT') {
                const opt = gdgSelect.options[gdgSelect.selectedIndex];
                sideGdg.innerText = (opt && opt.value) ? opt.text : '- Belum Dipilih -';
            } else {
                sideGdg.innerText = gdgSelect.value ? gdgSelect.value : '- Belum Dipilih -';
            }
        }

        const tujuanInput = document.getElementById('tujuan_pemakaian');
        const sideTujuan = document.getElementById('sideTujuanName');
        if (sideTujuan && tujuanInput) {
            sideTujuan.innerText = tujuanInput.value ? tujuanInput.value : '- Belum Diisi -';
        }

        const statusBadge = document.getElementById('pemakaianStatusBadge');
        const bottomTitle = document.querySelector('.pk-bottom-title');
        const targetFgWrap = document.getElementById('targetFgWrapper');
        const targetFgSel = document.getElementById('target_barang_jadi_id');
        if (tujuanInput) {
            const isPack = isPackagingMode();
            if (statusBadge) {
                statusBadge.textContent = isPack ? 'PROSES PACKAGING' : 'PROSES PRODUKSI';
                statusBadge.style.background = isPack ? '#e0f2fe' : '#fef3c7';
                statusBadge.style.color = isPack ? '#0369a1' : '#92400e';
                statusBadge.style.borderColor = isPack ? '#bae6fd' : '#fde68a';
            }
            if (bottomTitle) {
                bottomTitle.textContent = isPack
                    ? 'Dokumen Pengeluaran Bahan & WIP Pengemasan (FG)'
                    : 'Dokumen Pengeluaran Bahan Baku Produksi';
            }
            if (targetFgWrap) {
                targetFgWrap.style.display = isPack ? 'flex' : 'none';
            }
            if (targetFgSel) {
                targetFgSel.required = isPack;
                if (!isPack) targetFgSel.value = '';
                syncSearchableSelect(targetFgSel);
            }
            syncModeSwitcherUI(isPack);
            filterTujuanLiniByMode(isPack);
            syncPackagingModeRows(isPack);
            filterBomOptionsByContext({ autoSelectSingle: true });
        }
    }

    function onGudangTujuanChanged(selectEl) {
        const opt = selectEl && selectEl.options ? selectEl.options[selectEl.selectedIndex] : null;
        const pabrik = (opt && opt.dataset && opt.dataset.pabrik) ? opt.dataset.pabrik : 'MFI';
        const elPabrik = document.getElementById('lokasi_pabrik');
        if (elPabrik) {
            elPabrik.value = pabrik;
        }
        updateSidebarInfo();
    }
    window.onGudangTujuanChanged = onGudangTujuanChanged;

    function onGudangChanged() {
        updateSidebarInfo();
        document.querySelectorAll('#itemsBody tr').forEach(row => {
            const barangSelect = row.querySelector('.barang-select');
            if (barangSelect && barangSelect.value) {
                const group = row.querySelector('.grade-pill-group');
                if (group) {
                    group.querySelectorAll('.btn-chip').forEach(b => b.classList.remove('active'));
                    group.children[0]?.classList.add('active');
                }
                fetchBatchesForRow(row, barangSelect.value, '');
            }
        });
    }

    function renderBarangOptions(selectedBarangId = '', categoryFilter = '') {
        const isPack = isPackagingMode();
        const filtered = categoryFilter
            ? BARANG_LIST.filter(b => b.kategori_kelompok === categoryFilter)
            : BARANG_LIST.filter(b => isPack ? b.kategori_kelompok !== 'BAHAN_BAKU' : b.kategori_kelompok !== 'WIP');

        let html = isPack
            ? '<option value="">-- Pilih WIP / Kemasan / Bumbu --</option>'
            : '<option value="">-- Pilih Bahan Produksi --</option>';

        if (categoryFilter) {
            filtered.forEach(b => {
                const jenis = b.jenis_barang ? b.jenis_barang.jenis_barang_cd : '';
                const harga = b.harga_beli_standar || 0;
                const isSelected = (parseInt(b.barang_id) === parseInt(selectedBarangId)) ? 'selected' : '';
                html += `<option value="${b.barang_id}" data-harga="${harga}" data-satuan="${b.satuan_dasar?.satuan_nm || ''}" data-kategori="${b.kategori_kelompok}" ${isSelected}>[${b.barang_cd}] ${b.barang_nm} (${jenis})</option>`;
            });
        } else {
            const groups = isPack
                ? {
                    'WIP': { label: 'Keripik Curah (WIP)', items: [] },
                    'KEMASAN': { label: 'Kemasan & Packaging (Karton, Plastik, Lakban)', items: [] },
                    'BAHAN_PENOLONG': { label: 'Bumbu & Bahan Penolong', items: [] },
                }
                : {
                    'BAHAN_BAKU': { label: 'Bahan Baku (Singkong, Ubi, Opak, Puyur)', items: [] },
                    'BAHAN_PENOLONG': { label: 'Bahan Penolong & Bumbu (Minyak, Bumbu, dll)', items: [] },
                    'KEMASAN': { label: 'Kemasan & Packaging (Karton, Plastik, Lakban)', items: [] },
                };

            filtered.forEach(b => {
                const grp = b.kategori_kelompok || 'BAHAN_PENOLONG';
                if (groups[grp]) {
                    groups[grp].items.push(b);
                } else if (groups['BAHAN_PENOLONG']) {
                    groups['BAHAN_PENOLONG'].items.push(b);
                }
            });

            for (const [key, grp] of Object.entries(groups)) {
                if (grp.items.length > 0) {
                    html += `<optgroup label="${grp.label}">`;
                    grp.items.forEach(b => {
                        const jenis = b.jenis_barang ? b.jenis_barang.jenis_barang_cd : '';
                        const harga = b.harga_beli_standar || 0;
                        const isSelected = (parseInt(b.barang_id) === parseInt(selectedBarangId)) ? 'selected' : '';
                        html += `<option value="${b.barang_id}" data-harga="${harga}" data-satuan="${b.satuan_dasar?.satuan_nm || ''}" data-kategori="${b.kategori_kelompok}" ${isSelected}>[${b.barang_cd}] ${b.barang_nm} (${jenis})</option>`;
                    });
                    html += `</optgroup>`;
                }
            }
        }

        return html;
    }

    function setRowCategory(btn, cat) {
        const group = btn.closest('.cat-pill-group');
        if (group) {
            group.querySelectorAll('.btn-chip').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        }

        const row = btn.closest('tr');
        const barangSelect = row.querySelector('.barang-select');
        const currentVal = barangSelect.value;
        barangSelect.innerHTML = renderBarangOptions(currentVal, cat);
        if (currentVal && !barangSelect.value) {
            onBarangSelect(barangSelect);
        }
        syncSearchableSelect(barangSelect);
    }

    function updateRowNumbers() {
        document.querySelectorAll('#itemsBody tr').forEach((row, idx) => {
            const numEl = row.querySelector('.row-num');
            if (numEl) numEl.innerText = idx + 1;
        });
    }

    function attachExcelKeyboardEvents(rowElement) {
        const inputs = rowElement.querySelectorAll('input, select');
        inputs.forEach(input => {
            input.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const allRows = Array.from(document.querySelectorAll('#itemsBody tr'));
                    const currentRowIdx = allRows.indexOf(rowElement);

                    if (input.classList.contains('qty-input') || input.classList.contains('harga-input')) {
                        if (currentRowIdx === allRows.length - 1) {
                            addRow();
                            const newRows = document.querySelectorAll('#itemsBody tr');
                            const lastRow = newRows[newRows.length - 1];
                            const barangSel = lastRow?.querySelector('.barang-select');
                            (barangSel?._comboboxInput || barangSel)?.focus();
                        } else {
                            const nextRow = allRows[currentRowIdx + 1];
                            const targetClass = input.classList.contains('qty-input') ? '.qty-input' : '.harga-input';
                            const target = nextRow.querySelector(targetClass);
                            if (target) target.focus();
                        }
                    }
                }
            });
        });
    }

    function escapeHtmlGrade(val) {
        return String(val ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function resolveGradeMeta(gradeCd, gradeLabel, gradeTone) {
        if (gradeLabel && gradeTone) {
            const safeTone = ['a', 'b', 'reject', 'none'].includes(String(gradeTone)) ? String(gradeTone) : 'a';
            const rawCode = String(gradeCd || '').trim().toUpperCase();
            return { code: rawCode || 'NON-GRADE', label: String(gradeLabel), tone: safeTone };
        }
        const g = String(gradeCd || '').trim().toUpperCase();
        if (!g || ['NON-GRADE', 'NON_GRADE', 'NON GRADE', 'NON'].includes(g)) {
            return { code: 'NON-GRADE', label: 'Non-Grade', tone: 'none' };
        }
        if (g === 'RILIS' || g === 'KW1' || g === 'KW 1') return { code: 'RILIS', label: 'Rilis', tone: 'a' };
        if (g === 'KW2' || g === 'KW 2') return { code: 'KW2', label: 'KW 2', tone: 'b' };
        if (g === 'HOLD') return { code: 'HOLD', label: 'Hold QC', tone: 'b' };
        if (g === 'AFKIR' || g === 'REJECT' || g === 'R') return { code: g, label: 'Afkir', tone: 'reject' };
        if (g === 'RETUR') return { code: 'RETUR', label: 'Retur', tone: 'b' };
        if (g === 'A') return { code: 'A', label: 'Grade A', tone: 'a' };
        if (g === 'B') return { code: 'B', label: 'Grade B', tone: 'b' };
        return { code: g, label: g, tone: 'a' };
    }

    function renderGradePillHtml(gradeCd, gradeLabel, gradeTone, compact = false) {
        const meta = resolveGradeMeta(gradeCd, gradeLabel, gradeTone);
        const pad = compact ? '1px 5px; border-radius: 3px; font-size: 0.7rem;' : '1px 6px; border-radius: 4px; font-size: 0.725rem;';
        const styles = {
            a: 'background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; font-weight: 700;',
            b: 'background: #fffbeb; color: #b45309; border: 1px solid #fde68a; font-weight: 700;',
            reject: 'background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; font-weight: 700;',
            none: 'background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; font-weight: 600;',
        };
        const st = styles[meta.tone] || styles.a;
        return `<span style="${st} padding: ${pad} white-space: nowrap;">${escapeHtmlGrade(meta.label)}</span>`;
    }

    function renderRowGradeFilterPills(row, batches, activeGrade = '') {
        const group = row?.querySelector('.grade-pill-group');
        if (!group) return;

        const seen = new Map();
        (batches || []).forEach(b => {
            const meta = resolveGradeMeta(b.grade_cd, b.grade_label, b.grade_tone);
            if (!seen.has(meta.code)) {
                seen.set(meta.code, meta);
            }
        });

        if (seen.size <= 1) {
            group.innerHTML = '';
            group.style.display = 'none';
            return;
        }

        const normActive = activeGrade ? resolveGradeMeta(activeGrade).code : '';
        const isAllActive = !normActive || !seen.has(normActive);
        let html = `<button type="button" class="btn-chip ${isAllActive ? 'active' : ''}" data-grade="" onclick="window.pemakaianApp.setRowGradeFilter(this, '')">Semua</button>`;
        seen.forEach(meta => {
            const toneCls = meta.tone === 'a' ? 'btn-chip-grade-a' : (meta.tone === 'b' ? 'btn-chip-grade-b' : '');
            const activeCls = (!isAllActive && normActive === meta.code) ? 'active' : '';
            html += `<button type="button" class="btn-chip ${toneCls} ${activeCls}" data-grade="${escapeHtmlGrade(meta.code)}" onclick="window.pemakaianApp.setRowGradeFilter(this, '${escapeHtmlGrade(meta.code)}')">${escapeHtmlGrade(meta.label)}</button>`;
        });

        group.innerHTML = html;
        group.style.display = 'flex';
    }

    function setRowGradeFilter(btn, grade) {
        const group = btn.closest('.grade-pill-group');
        if (group) {
            group.querySelectorAll('.btn-chip').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        }

        const row = btn.closest('tr');
        const barangSelect = row.querySelector('.barang-select');

        if ((!row._allBatches || row._allBatches.length === 0) && barangSelect && barangSelect.value) {
            fetchBatchesForRow(row, barangSelect.value, grade);
            return;
        }

        renderBatchOptionsInRow(row, grade);
    }

    function addRow(initialCategory = '') {
        const tbody = document.getElementById('itemsBody');
        const tr = document.createElement('tr');
        tr.id = `row-${rowIndex}`;

        const barangOptions = renderBarangOptions('', initialCategory);

        tr.innerHTML = `
            <td class="row-num" style="font-weight: 800; text-align: center; color: #475569; background: #f8fafc; font-size: 0.95rem;">
                ${tbody.children.length + 1}
            </td>
            <td style="padding: 0.65rem 0.65rem;">
                <div class="cat-pill-group" style="display: flex; gap: 0.35rem; margin-bottom: 0.45rem; align-items: center; flex-wrap: wrap;">
                    <button type="button" class="btn-chip ${initialCategory === '' ? 'active' : ''}" onclick="window.pemakaianApp.setRowCategory(this, '')">Semua</button>
                    <button type="button" data-mode-cat="WIP" style="display:${isPackagingMode() ? '' : 'none'};" class="btn-chip ${initialCategory === 'WIP' ? 'active' : ''}" onclick="window.pemakaianApp.setRowCategory(this, 'WIP')">WIP</button>
                    <button type="button" data-mode-cat="BAHAN_BAKU" style="display:${isPackagingMode() ? 'none' : ''};" class="btn-chip ${initialCategory === 'BAHAN_BAKU' ? 'active' : ''}" onclick="window.pemakaianApp.setRowCategory(this, 'BAHAN_BAKU')">Bahan Baku</button>
                    <button type="button" class="btn-chip ${initialCategory === 'BAHAN_PENOLONG' ? 'active' : ''}" onclick="window.pemakaianApp.setRowCategory(this, 'BAHAN_PENOLONG')">Bumbu / Penolong</button>
                    <button type="button" class="btn-chip ${initialCategory === 'KEMASAN' ? 'active' : ''}" onclick="window.pemakaianApp.setRowCategory(this, 'KEMASAN')">Kemasan</button>
                </div>
                <select name="items[${rowIndex}][barang_id]" class="form-control barang-select" required onchange="window.pemakaianApp.onBarangSelect(this)">
                    ${barangOptions}
                </select>
            </td>
            <td style="padding: 0.65rem 0.65rem;">
                <div class="grade-pill-group" style="display: none; gap: 0.35rem; margin-bottom: 0.45rem; align-items: center; flex-wrap: wrap;"></div>
                <input type="hidden" name="items[${rowIndex}][grade_cd]" class="grade-input" value="">
                <input type="hidden" name="items[${rowIndex}][stok_id]" class="stok-id-input" value="">
                <select name="items[${rowIndex}][batch_no]" class="form-control batch-select" required onchange="window.pemakaianApp.onBatchSelect(this)">
                    <option value="">-- Pilih Barang Dulu --</option>
                </select>
                <div class="batch-info" style="font-size: 0.775rem; color: #059669; font-weight: 600; margin-top: 0.35rem;"></div>
            </td>
            <td style="padding: 0.65rem 0.65rem;">
                <input type="number" step="0.0001" min="0.0001" name="items[${rowIndex}][qty_keluar]" class="form-control qty-input" placeholder="0" required oninput="window.pemakaianApp.calcRow(this)">
            </td>
            <td style="text-align: center; padding: 0.65rem 0.65rem;">
                <span class="row-satuan" style="font-weight: 800; color: #334155; font-size: 0.95rem;">-</span>
                <input type="hidden" name="items[${rowIndex}][harga_satuan]" class="harga-input" value="0">
            </td>
            <td style="padding: 0.65rem 0.65rem; text-align: center;">
                <button type="button" onclick="window.pemakaianApp.removeRow(this)" style="width: 38px; height: 38px; display: inline-flex; align-items: center; justify-content: center; font-size: 1.25rem; font-weight: 700; color: #dc2626; background: #fef2f2; border: 1.5px solid #fecaca; border-radius: 6px; cursor: pointer; transition: all 0.15s ease;" title="Hapus Baris">&times;</button>
            </td>
        `;

        tbody.appendChild(tr);
        initRowBarangCombobox(tr);
        attachExcelKeyboardEvents(tr);
        rowIndex++;
        updateRowNumbers();
        calculateGrandTotal();
        return tr;
    }

    function addExistingRow(detail) {
        const tr = addRow();
        const barangSelect = tr.querySelector('.barang-select');
        const qtyInput = tr.querySelector('.qty-input');
        const hargaInput = tr.querySelector('.harga-input');
        const gradeInput = tr.querySelector('.grade-input');
        const stokIdInput = tr.querySelector('.stok-id-input');

        barangSelect.value = detail.barang_id;
        syncSearchableSelect(barangSelect);
        qtyInput.value = parseFloat(detail.qty_keluar);
        hargaInput.value = detail.harga_satuan || 0;
        gradeInput.value = detail.grade_cd || 'A';
        stokIdInput.value = detail.stok_id || '';

        const opt = barangSelect.options[barangSelect.selectedIndex];
        if (opt) {
            tr.querySelector('.row-satuan').innerText = opt.getAttribute('data-satuan') || '-';
        }

        const gudangId = getSelectedGudangId();
        const batchSelect = tr.querySelector('.batch-select');

        const baseUrl = window.appConfig?.batchesUrl || '/gudang/pemakaian/batches';
        const excludePakaiId = window.appConfig?.pakaiId || 0;
        const url = `${baseUrl}?gudang_id=${encodeURIComponent(gudangId)}&barang_id=${encodeURIComponent(detail.barang_id)}&exclude_pakai_id=${encodeURIComponent(excludePakaiId)}`;

        fetch(url)
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(res => {
                if (res.status === 'success') {
                    tr._allBatches = res.batches || [];
                    let html = '';
                    let matched = false;

                    if (res.batches && res.batches.length > 0) {
                        const detailMeta = resolveGradeMeta(detail.grade_cd);
                        res.batches.forEach((b, idx) => {
                            const gMeta = resolveGradeMeta(b.grade_cd, b.grade_label, b.grade_tone);
                            const isSelected = (b.batch_no === detail.batch_no && gMeta.code === detailMeta.code);
                            if (isSelected) matched = true;
                            const prefix = (idx === 0) ? '[FIFO Tertua] ' : '';
                            const gCd = gMeta.code;
                            const gradeBadge = gMeta.label;
                            
                            const sisaFisik = parseFloat(b.sisa_qty || 0);
                            const sisaBebas = (b.sisa_bebas !== undefined) ? parseFloat(b.sisa_bebas) : sisaFisik;
                            const draftQty = parseFloat(b.draft_qty || 0);
                            const draftDocs = (b.draft_doc_nos || []).join(', ');
                            const isFullyBooked = b.is_fully_booked || (sisaBebas <= 0.0001 && draftQty > 0);

                            let labelText = '';
                            if (draftQty > 0) {
                                if (isFullyBooked) {
                                    labelText = `[HABIS DIBOOKING DRAFT] ${prefix}${b.batch_no} &middot; [${gradeBadge}] (Sisa Bebas: 0 | Fisik: ${sisaFisik.toLocaleString('id-ID')} | ${draftQty.toLocaleString('id-ID')} di Draft ${draftDocs})`;
                                } else {
                                    labelText = `[DRAFT ALLOCATED] ${prefix}${b.batch_no} &middot; [${gradeBadge}] Sisa Bebas: ${sisaBebas.toLocaleString('id-ID')} (Fisik: ${sisaFisik.toLocaleString('id-ID')} | ${draftQty.toLocaleString('id-ID')} di Draft ${draftDocs})`;
                                }
                            } else {
                                labelText = `${prefix}${b.batch_no} &middot; [${gradeBadge}] (Sisa: ${sisaFisik.toLocaleString('id-ID')})`;
                            }

                            html += `<option value="${b.batch_no}" 
                                data-stok-id="${b.stok_id || ''}" 
                                data-grade="${gCd}" 
                                data-grade-label="${escapeHtmlGrade(gMeta.label)}"
                                data-grade-tone="${gMeta.tone}"
                                data-sisa="${sisaFisik}" 
                                data-sisa-bebas="${sisaBebas}"
                                data-draft-qty="${draftQty}"
                                data-draft-docs="${draftDocs}"
                                data-is-fully-booked="${isFullyBooked ? 1 : 0}"
                                data-harga="${b.harga_satuan || 0}" 
                                data-masuk="${b.tgl_terima || '-'}" 
                                data-exp="${b.expired_tgl || '-'}" 
                                ${isSelected ? 'selected' : ''}>
                                ${labelText}
                            </option>`;
                        });
                    }

                    if (!matched && detail.batch_no) {
                        const exMeta = resolveGradeMeta(detail.grade_cd);
                        html = `<option value="${escapeHtmlGrade(detail.batch_no)}" data-stok-id="${detail.stok_id || ''}" data-grade="${escapeHtmlGrade(exMeta.code)}" data-grade-label="${escapeHtmlGrade(exMeta.label)}" data-grade-tone="${exMeta.tone}" data-sisa="0" data-sisa-bebas="0" data-draft-qty="0" data-harga="${detail.harga_satuan || 0}" selected>
                            ${escapeHtmlGrade(detail.batch_no)} &middot; [${escapeHtmlGrade(exMeta.label)}] (Batch Eksisting Dokumen)
                        </option>` + html;
                    }

                    batchSelect.innerHTML = html;
                    renderRowGradeFilterPills(tr, tr._allBatches, '');
                    renderNormalBatchInfo(tr);
                    calculateGrandTotal();
                }
            })
            .catch(err => {
                console.error(err);
                batchSelect.innerHTML = `<option value="${detail.batch_no}" selected>${detail.batch_no}</option>`;
            });
    }

    function removeRow(btn) {
        const tbody = document.getElementById('itemsBody');
        if (tbody.children.length > 1) {
            const tr = btn.closest('tr');
            tr?.querySelector('.barang-select')?._destroyCombobox?.();
            tr?.remove();
            updateRowNumbers();
            calculateGrandTotal();
        } else {
            showPemakaianNotice('Minimal harus ada 1 item barang yang dikeluarkan.', 'warning');
        }
    }

    function resetItemsTable() {
        const tbody = document.getElementById('itemsBody');
        cleanupTableComboboxes(tbody);
        tbody.innerHTML = '';
        rowIndex = 0;
        addRow('');
        calculateGrandTotal();
        const feedback = document.getElementById('resepFeedback');
        if (feedback) feedback.style.display = 'none';
    }

    function hasFilledItemRows() {
        const tbody = document.getElementById('itemsBody');
        if (!tbody) return false;
        const rows = Array.from(tbody.querySelectorAll('tr'));
        if (rows.length === 0) return false;
        if (rows.length > 1) return true;

        const row = rows[0];
        const barangVal = row.querySelector('.barang-select')?.value || '';
        const batchVal = row.querySelector('.batch-select')?.value || '';
        const qtyVal = (row.querySelector('.qty-input')?.value || '').trim();
        return barangVal !== '' || batchVal !== '' || (qtyVal !== '' && parseFloat(qtyVal) > 0);
    }

    function openConfirmClearRowsModal() {
        const tbody = document.getElementById('itemsBody');
        if (!tbody) return;

        if (!hasFilledItemRows()) {
            clearPemakaianNotice();
            if (tbody.children.length === 0) {
                rowIndex = 0;
                addRow('');
                calculateGrandTotal();
            }
            const firstFocus = tbody.querySelector('.pk-combobox-input') || tbody.querySelector('.barang-select');
            if (firstFocus) firstFocus.focus();
            if (typeof window.showErpToast === 'function') {
                window.showErpToast({
                    type: 'info',
                    title: 'Tabel Sudah Kosong',
                    message: 'Saat ini hanya terdapat 1 baris kosong pada tabel pemakaian.',
                    duration: 3000
                });
            }
            return;
        }

        const modal = document.getElementById('modalConfirmClearRowsPemakaian');
        if (modal) {
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
    }

    function closeConfirmClearRowsModal() {
        const modal = document.getElementById('modalConfirmClearRowsPemakaian');
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = '';
        }
    }

    function executeClearAllRows() {
        clearPemakaianNotice();
        resetItemsTable();
        closeConfirmClearRowsModal();
        const tbody = document.getElementById('itemsBody');
        const firstFocus = tbody?.querySelector('.pk-combobox-input') || tbody?.querySelector('.barang-select');
        if (firstFocus) firstFocus.focus();
    }

    function addRowFromAllocation(item) {
        const tbody = document.getElementById('itemsBody');
        const tr = document.createElement('tr');
        tr.id = `row-${rowIndex}`;

        const itemObj = BARANG_LIST.find(b => parseInt(b.barang_id) === parseInt(item.barang_id));
        const itemCat = itemObj?.kategori_kelompok || '';
        const barangOptions = renderBarangOptions(item.barang_id, itemCat);

        tr._allBatches = item.all_batches || [];

        const curGrade = (item.grade_cd || 'A').toUpperCase();

        let batchOptions = '';
        if (!item.all_batches || item.all_batches.length === 0) {
            batchOptions = '<option value="">(Stok Fisik Habis di Gudang ini)</option>';
        } else {
            let batchesToShow = item.all_batches;
            if (curGrade === 'A' || curGrade === 'B') {
                const gradeFiltered = batchesToShow.filter(b => (b.grade_cd || 'A').toUpperCase() === curGrade);
                if (gradeFiltered.length > 0) batchesToShow = gradeFiltered;
            }

            batchesToShow.forEach(b => {
                const gMeta = resolveGradeMeta(b.grade_cd, b.grade_label, b.grade_tone);
                const isSelected = (b.batch_no === item.batch_no && gMeta.code === resolveGradeMeta(curGrade).code) ? 'selected' : '';
                const prefix = b.is_fifo_top ? '[FIFO Tertua] ' : '';
                const gCd = gMeta.code;
                const gradeBadge = gMeta.label;
                const expInfo = b.expired_tgl ? ` | Exp: ${b.expired_tgl}` : '';
                const tglTerima = b.tgl_terima ? ` | Masuk: ${b.tgl_terima}` : '';

                const sisaFisik = parseFloat(b.sisa_qty || 0);
                const sisaBebas = (b.sisa_bebas !== undefined) ? parseFloat(b.sisa_bebas) : sisaFisik;
                const draftQty = parseFloat(b.draft_qty || 0);
                const draftDocs = Array.isArray(b.draft_doc_nos) ? b.draft_doc_nos.join(', ') : (b.draft_doc_nos || '');
                const isFullyBooked = b.is_fully_booked || (sisaBebas <= 0.0001 && draftQty > 0);

                let labelText = '';
                if (draftQty > 0) {
                    if (isFullyBooked) {
                        labelText = `[HABIS DIBOOKING DRAFT] ${prefix}${b.batch_no} &middot; [${gradeBadge}] (Sisa Bebas: 0 | Fisik: ${sisaFisik.toLocaleString('id-ID')} | ${draftQty.toLocaleString('id-ID')} di Draft [${draftDocs}])`;
                    } else {
                        labelText = `[DRAFT ALLOCATED] ${prefix}${b.batch_no} &middot; [${gradeBadge}] Sisa Bebas: ${sisaBebas.toLocaleString('id-ID')} (Fisik: ${sisaFisik.toLocaleString('id-ID')} | ${draftQty.toLocaleString('id-ID')} di Draft [${draftDocs}])`;
                    }
                } else {
                    labelText = `${prefix}${b.batch_no} &middot; [${gradeBadge}] (Sisa: ${sisaFisik.toLocaleString('id-ID')})${tglTerima}${expInfo}`;
                }

                batchOptions += `<option value="${b.batch_no}" 
                    data-stok-id="${b.stok_id || ''}" 
                    data-grade="${gCd}" 
                    data-grade-label="${escapeHtmlGrade(gMeta.label)}"
                    data-grade-tone="${gMeta.tone}"
                    data-sisa="${sisaFisik}" 
                    data-sisa-bebas="${sisaBebas}"
                    data-draft-qty="${draftQty}"
                    data-draft-docs="${draftDocs}"
                    data-is-fully-booked="${isFullyBooked ? 1 : 0}"
                    data-harga="${b.harga_satuan || 0}" 
                    data-masuk="${b.tgl_terima || '-'}" 
                    data-exp="${b.expired_tgl || '-'}" 
                    ${isSelected}>
                    ${labelText}
                </option>`;
            });
        }

        let badgeHtml = '';
        const gradeBadgeItem = renderGradePillHtml(curGrade, item.grade_label, item.grade_tone);

        if (item.is_allocated) {
            const badgeBg = item.is_split ? '#fef3c7' : '#ecfdf5';
            const badgeColor = item.is_split ? '#92400e' : '#065f46';
            const badgeBorder = item.is_split ? '#fde68a' : '#a7f3d0';
            badgeHtml = `<div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                ${gradeBadgeItem}
                <span style="color: ${badgeColor}; font-weight: 700; background: ${badgeBg}; padding: 0.15rem 0.5rem; border-radius: 4px; border: 1px solid ${badgeBorder}; display: inline-flex; align-items: center; gap: 0.25rem;">
                    ${item.catatan_fifo} &middot; Sisa: ${item.sisa_batch.toLocaleString('id-ID')} unit
                </span>
            </div>`;
        } else {
            badgeHtml = `<div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                ${gradeBadgeItem}
                <span style="color: #dc2626; font-weight: 700; background: #fee2e2; padding: 0.15rem 0.5rem; border-radius: 4px; border: 1px solid #fecaca; display: inline-block;">
                    ${item.catatan_fifo}
                </span>
            </div>`;
        }

        tr.innerHTML = `
            <td class="row-num" style="font-weight: 800; text-align: center; color: #475569; background: #f8fafc; font-size: 0.95rem;">
                ${tbody.children.length + 1}
            </td>
            <td style="padding: 0.65rem 0.65rem;">
                <div class="cat-pill-group" style="display: flex; gap: 0.35rem; margin-bottom: 0.45rem; align-items: center; flex-wrap: wrap;">
                    <button type="button" class="btn-chip ${itemCat === '' ? 'active' : ''}" onclick="window.pemakaianApp.setRowCategory(this, '')">Semua</button>
                    <button type="button" data-mode-cat="WIP" style="display:${isPackagingMode() ? '' : 'none'};" class="btn-chip ${itemCat === 'WIP' ? 'active' : ''}" onclick="window.pemakaianApp.setRowCategory(this, 'WIP')">WIP</button>
                    <button type="button" data-mode-cat="BAHAN_BAKU" style="display:${isPackagingMode() ? 'none' : ''};" class="btn-chip ${itemCat === 'BAHAN_BAKU' ? 'active' : ''}" onclick="window.pemakaianApp.setRowCategory(this, 'BAHAN_BAKU')">Bahan Baku</button>
                    <button type="button" class="btn-chip ${itemCat === 'BAHAN_PENOLONG' ? 'active' : ''}" onclick="window.pemakaianApp.setRowCategory(this, 'BAHAN_PENOLONG')">Bumbu / Penolong</button>
                    <button type="button" class="btn-chip ${itemCat === 'KEMASAN' ? 'active' : ''}" onclick="window.pemakaianApp.setRowCategory(this, 'KEMASAN')">Kemasan</button>
                </div>
                <select name="items[${rowIndex}][barang_id]" class="form-control barang-select" required onchange="window.pemakaianApp.onBarangSelect(this)">
                    ${barangOptions}
                </select>
            </td>
            <td style="padding: 0.65rem 0.65rem;">
                <div class="grade-pill-group" style="display: none; gap: 0.35rem; margin-bottom: 0.45rem; align-items: center; flex-wrap: wrap;"></div>
                <input type="hidden" name="items[${rowIndex}][grade_cd]" class="grade-input" value="${escapeHtmlGrade(item.grade_cd || '')}">
                <input type="hidden" name="items[${rowIndex}][stok_id]" class="stok-id-input" value="${item.stok_id || ''}">
                <select name="items[${rowIndex}][batch_no]" class="form-control batch-select" required onchange="window.pemakaianApp.onBatchSelect(this)">
                    ${batchOptions}
                </select>
                <div class="batch-info" style="font-size: 0.775rem; color: #059669; font-weight: 600; margin-top: 0.35rem;">
                    ${badgeHtml}
                </div>
            </td>
            <td style="padding: 0.65rem 0.65rem;">
                <input type="number" step="0.0001" min="0.0001" name="items[${rowIndex}][qty_keluar]" class="form-control qty-input" value="${item.qty_keluar}" placeholder="0" required oninput="window.pemakaianApp.calcRow(this)">
            </td>
            <td style="text-align: center; padding: 0.65rem 0.65rem;">
                <span class="row-satuan" style="font-weight: 800; color: #334155; font-size: 0.95rem;">${item.satuan_nm}</span>
                <input type="hidden" name="items[${rowIndex}][harga_satuan]" class="harga-input" value="${item.harga_satuan || 0}">
            </td>
            <td style="padding: 0.65rem 0.65rem; text-align: center;">
                <button type="button" onclick="window.pemakaianApp.removeRow(this)" style="width: 38px; height: 38px; display: inline-flex; align-items: center; justify-content: center; font-size: 1.25rem; font-weight: 700; color: #dc2626; background: #fef2f2; border: 1.5px solid #fecaca; border-radius: 6px; cursor: pointer; transition: all 0.15s ease;" title="Hapus Baris">&times;</button>
            </td>
        `;

        tbody.appendChild(tr);
        renderRowGradeFilterPills(tr, tr._allBatches || [], curGrade);
        initRowBarangCombobox(tr);
        attachExcelKeyboardEvents(tr);
        rowIndex++;
        updateRowNumbers();

        if (item.batch_no) {
            calcRow(tr.querySelector('.qty-input'));
        }
    }

    function setBomGradeFilter(btn, grade) {
        const group = btn.closest('.grade-pill-group') || document.getElementById('bomGradePillGroup');
        if (group) {
            group.querySelectorAll('.btn-chip').forEach(b => b.classList.remove('active'));
        }
        btn.classList.add('active');
        const input = document.getElementById('bom_grade_filter');
        if (input) input.value = grade;
    }

    function tarikBahanResepFifo() {
        const gudangId = getSelectedGudangId();
        if (!gudangId) {
            showPemakaianNotice('Harap pilih Lokasi Gudang Asal Barang terlebih dahulu.', 'warning', document.getElementById('resepFeedback'));
            document.getElementById('gudang_id')?.focus();
            return;
        }

        const bomSelect = document.getElementById('bom_select') || document.getElementById('bom_id');
        const bomId = bomSelect ? bomSelect.value : '';
        if (!bomId) {
            showPemakaianNotice('Harap pilih Formula Resep Produk (BOM) terlebih dahulu.', 'warning', document.getElementById('resepFeedback'));
            bomSelect?.focus();
            return;
        }

        const targetQty = parseFloat(document.getElementById('target_produksi_qty')?.value) || 0;
        if (targetQty <= 0) {
            showPemakaianNotice('Target Rencana Produksi harus lebih dari 0 karton.', 'warning', document.getElementById('resepFeedback'));
            document.getElementById('target_produksi_qty')?.focus();
            return;
        }

        const gradeFilter = document.getElementById('bom_grade_filter')?.value || '';
        const gradeLabelText = (gradeFilter === 'A') 
            ? ' (Khusus Grade A Saja)' 
            : ((gradeFilter === 'B') ? ' (Khusus Grade B Saja)' : '');

        const btn = document.getElementById('btnTarikResep');
        const btnText = document.getElementById('btnTarikText');
        const feedback = document.getElementById('resepFeedback');

        if (btn) btn.disabled = true;
        if (btnText) btnText.innerHTML = `Menghitung Batch FIFO${gradeLabelText}...`;
        if (feedback) feedback.style.display = 'none';

        const baseUrl = window.appConfig?.alokasiResepUrl || '/gudang/pemakaian/alokasi-resep';
        const url = `${baseUrl}?gudang_id=${encodeURIComponent(gudangId)}&bom_id=${encodeURIComponent(bomId)}&target_qty=${encodeURIComponent(targetQty)}&grade_filter=${encodeURIComponent(gradeFilter)}`;

        fetch(url)
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(res => {
                if (btn) btn.disabled = false;
                if (btnText) btnText.innerHTML = 'Muat Ulang Resep';

                if (res.status === 'success') {
                    const data = res.data;
                    const items = data.items || [];

                    if (items.length === 0) {
                        showPemakaianNotice('Resep ini belum memiliki rincian bahan baku terdaftar.', 'warning', document.getElementById('resepFeedback'));
                        return;
                    }

                    const selectedBomOpt = bomSelect?.options?.[bomSelect.selectedIndex];
                    const jenisBom = (selectedBomOpt?.dataset?.jenisBom || '').toUpperCase();
                    const tujuanInput = document.getElementById('tujuan_pemakaian');
                    if (tujuanInput && !tujuanInput.value) {
                        if (jenisBom === 'FG' && typeof setPemakaianMode === 'function') {
                            setPemakaianMode('FG');
                        } else {
                            tujuanInput.value = 'PRODUKSI BERKO';
                            updateSidebarInfo();
                        }
                    }

                    const tbody = document.getElementById('itemsBody');
                    cleanupTableComboboxes(tbody);
                    tbody.innerHTML = '';
                    rowIndex = 0;

                    items.forEach(item => {
                        addRowFromAllocation(item);
                    });

                    calculateGrandTotal();

                    if (feedback) {
                        feedback.style.display = 'block';
                        feedback.innerHTML = `
                            <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 6px; padding: 0.65rem 1rem; color: #065f46; font-size: 0.85rem; display: flex; align-items: center; gap: 0.5rem;">
                                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span><strong>Resep Berhasil Dimuat:</strong> Alokasi batch FIFO telah diperbarui untuk ${items.length} baris bahan.</span>
                            </div>
                        `;
                    }

                    document.getElementById('itemsTable')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                } else {
                    showPemakaianNotice(res.message || 'Gagal mengalkulasi resep BOM.', 'error', document.getElementById('resepFeedback'));
                }
            })
            .catch(err => {
                console.error(err);
                if (btn) btn.disabled = false;
                if (btnText) btnText.innerHTML = 'Muat Ulang Resep';
                showPemakaianNotice('Terjadi kesalahan koneksi saat menghitung alokasi resep.', 'error', document.getElementById('resepFeedback'));
            });
    }

    function onBarangSelect(select) {
        const row = select.closest('tr');
        const barangId = select.value;
        const opt = select.selectedOptions[0];

        if (!barangId) {
            row.querySelector('.row-satuan').innerText = '-';
            row.querySelector('.harga-input').value = 0;
            row.querySelector('.batch-select').innerHTML = '<option value="">-- Pilih Barang Dulu --</option>';
            row.querySelector('.batch-info').innerHTML = '';
            calcRow(select);
            return;
        }

        row.querySelector('.row-satuan').innerText = opt.getAttribute('data-satuan') || '-';

        const group = row.querySelector('.grade-pill-group');
        if (group) {
            group.querySelectorAll('.btn-chip').forEach(b => b.classList.remove('active'));
            group.children[0]?.classList.add('active');
        }

        fetchBatchesForRow(row, barangId, '');
    }

    function renderBatchOptionsInRow(row, gradeFilter = '') {
        const batchSelect = row.querySelector('.batch-select');
        const batchInfo = row.querySelector('.batch-info');
        if (!batchSelect) return;

        const batches = row._allBatches || [];

        if (batches.length === 0) {
            batchSelect.innerHTML = '<option value="">(Stok Fisik Kosong / Habis di Gudang ini)</option>';
            if (batchInfo) {
                batchInfo.innerHTML = '<span style="color: #dc2626; font-weight: 700; background: #fee2e2; padding: 0.2rem 0.5rem; border-radius: 4px;">Stok fisik bahan ini habis di gudang terpilih.</span>';
            }
            row.querySelector('.harga-input').value = 0;
            row.querySelector('.stok-id-input').value = '';
            calcRow(batchSelect);
            return;
        }

        let filtered = gradeFilter 
            ? batches.filter(b => (b.grade_cd || 'A').toUpperCase() === gradeFilter.toUpperCase())
            : batches;

        if (filtered.length === 0) {
            filtered = batches;
            const group = row.querySelector('.grade-pill-group');
            if (group) {
                group.querySelectorAll('.btn-chip').forEach(b => b.classList.remove('active'));
                group.children[0]?.classList.add('active');
            }
        }

        let html = '';
        filtered.forEach((b, idx) => {
            const isTop = (idx === 0);
            const prefix = isTop ? '[FIFO Tertua] ' : '';
            const gMeta = resolveGradeMeta(b.grade_cd, b.grade_label, b.grade_tone);
            const gCd = gMeta.code;
            const gradeBadge = gMeta.label;
            const expInfo = b.expired_tgl ? ` | Exp: ${b.expired_tgl}` : '';
            const tglTerima = b.tgl_terima ? ` | Masuk: ${b.tgl_terima}` : '';
            
            const sisaFisik = parseFloat(b.sisa_qty || 0);
            const sisaBebas = (b.sisa_bebas !== undefined) ? parseFloat(b.sisa_bebas) : sisaFisik;
            const draftQty = parseFloat(b.draft_qty || 0);
            const draftDocs = (b.draft_doc_nos || []).join(', ');
            const isFullyBooked = b.is_fully_booked || (sisaBebas <= 0.0001 && draftQty > 0);

            let labelText = '';
            if (draftQty > 0) {
                if (isFullyBooked) {
                    labelText = `[HABIS DIBOOKING DRAFT] ${prefix}${b.batch_no} &middot; [${gradeBadge}] (Sisa Bebas: 0 | Fisik: ${sisaFisik.toLocaleString('id-ID')} | ${draftQty.toLocaleString('id-ID')} di Draft ${draftDocs})`;
                } else {
                    labelText = `[DRAFT ALLOCATED] ${prefix}${b.batch_no} &middot; [${gradeBadge}] Sisa Bebas: ${sisaBebas.toLocaleString('id-ID')} (Fisik: ${sisaFisik.toLocaleString('id-ID')} | ${draftQty.toLocaleString('id-ID')} di Draft ${draftDocs})`;
                }
            } else {
                labelText = `${prefix}${b.batch_no} &middot; [${gradeBadge}] (Sisa: ${sisaFisik.toLocaleString('id-ID')})${tglTerima}${expInfo}`;
            }

            html += `<option value="${b.batch_no}" 
                data-stok-id="${b.stok_id || ''}" 
                data-grade="${gCd}" 
                data-grade-label="${escapeHtmlGrade(gMeta.label)}"
                data-grade-tone="${gMeta.tone}"
                data-sisa="${sisaFisik}" 
                data-sisa-bebas="${sisaBebas}"
                data-draft-qty="${draftQty}"
                data-draft-docs="${draftDocs}"
                data-is-fully-booked="${isFullyBooked ? 1 : 0}"
                data-harga="${b.harga_satuan || 0}" 
                data-masuk="${b.tgl_terima || '-'}" 
                data-exp="${b.expired_tgl || '-'}" 
                ${isTop ? 'selected' : ''}>
                ${labelText}
            </option>`;
        });
        batchSelect.innerHTML = html;

        onBatchSelect(batchSelect);
    }

    function fetchBatchesForRow(row, barangId, forcedGrade = null) {
        const gudangId = getSelectedGudangId();
        const batchSelect = row.querySelector('.batch-select');
        const batchInfo = row.querySelector('.batch-info');

        if (!gudangId) {
            batchSelect.innerHTML = '<option value="">-- Pilih Gudang di Atas Terlebih Dahulu --</option>';
            if (batchInfo) {
                batchInfo.innerHTML = '<span style="color: #dc2626; font-weight: 600;">Harap pilih Gudang Asal Barang di bagian atas terlebih dahulu.</span>';
            }
            return;
        }

        batchSelect.innerHTML = '<option value="">Memuat data batch FIFO...</option>';
        if (batchInfo) {
            batchInfo.innerHTML = '<span style="color: #64748b;">Memeriksa stok fisik & urutan batch FIFO di gudang...</span>';
        }

        const baseUrl = window.appConfig?.batchesUrl || '/gudang/pemakaian/batches';
        const excludePakaiId = window.appConfig?.pakaiId || 0;
        const url = `${baseUrl}?gudang_id=${encodeURIComponent(gudangId)}&barang_id=${encodeURIComponent(barangId)}&exclude_pakai_id=${encodeURIComponent(excludePakaiId)}`;

        fetch(url)
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(res => {
                if (res.status === 'success') {
                    row._allBatches = res.batches || [];

                    let gradeFilter = '';
                    if (forcedGrade !== null) {
                        gradeFilter = forcedGrade;
                    } else {
                        const activeGradeBtn = row.querySelector('.grade-pill-group .btn-chip.active');
                        if (activeGradeBtn) {
                            gradeFilter = activeGradeBtn.getAttribute('data-grade') || '';
                        }
                    }

                    renderRowGradeFilterPills(row, row._allBatches, gradeFilter);
                    renderBatchOptionsInRow(row, gradeFilter);
                } else {
                    batchSelect.innerHTML = '<option value="">Gagal memuat batch</option>';
                    if (batchInfo) {
                        batchInfo.innerHTML = `<span style="color: #dc2626;">${res.message || 'Gagal memuat batch.'}</span>`;
                    }
                }
            })
            .catch(err => {
                console.error(err);
                batchSelect.innerHTML = '<option value="">Gagal memuat batch</option>';
                if (batchInfo) {
                    batchInfo.innerHTML = '<span style="color: #dc2626;">Koneksi gagal saat mengambil batch stok.</span>';
                }
            });
    }

    // Helper menemukan batch terlama dengan sisa bebas > 0
    function findOldestAvailableBatch(row, targetGrade = null) {
        const batchSelect = row.querySelector('.batch-select');
        if (!batchSelect || batchSelect.options.length === 0) return null;

        const usedQtyByOtherRows = {};
        document.querySelectorAll('#itemsBody tr').forEach(r => {
            if (r !== row) {
                const bVal = r.querySelector('.batch-select')?.value;
                const gVal = (r.querySelector('.grade-input')?.value || '').toUpperCase();
                const qVal = parseFloat(r.querySelector('.qty-input')?.value || 0);
                if (bVal && qVal > 0) {
                    const key = bVal + '_' + gVal;
                    usedQtyByOtherRows[key] = (usedQtyByOtherRows[key] || 0) + qVal;
                    usedQtyByOtherRows[bVal] = (usedQtyByOtherRows[bVal] || 0) + qVal;
                }
            }
        });

        for (let i = 0; i < batchSelect.options.length; i++) {
            const opt = batchSelect.options[i];
            if (!opt.value) continue;

            const optGrade = (opt.getAttribute('data-grade') || 'A').toUpperCase();
            if (targetGrade && optGrade !== targetGrade) continue;

            const optSisaBebas = parseFloat(opt.getAttribute('data-sisa-bebas') !== null ? opt.getAttribute('data-sisa-bebas') : (opt.getAttribute('data-sisa') || 0));
            const optFullyBooked = (opt.getAttribute('data-is-fully-booked') === '1') || opt.disabled;
            const usedOther = usedQtyByOtherRows[opt.value + '_' + optGrade] || usedQtyByOtherRows[opt.value] || 0;
            const netAvailable = optSisaBebas - usedOther;

            if (!optFullyBooked && netAvailable > 0.0001) {
                return {
                    opt: opt,
                    index: i,
                    batch_no: opt.value,
                    grade: optGrade,
                    tgl_masuk: opt.getAttribute('data-masuk') || '-',
                    sisa_bebas: netAvailable,
                    sisa_fisik: parseFloat(opt.getAttribute('data-sisa') || 0),
                    harga: parseFloat(opt.getAttribute('data-harga') || 0),
                    stok_id: opt.getAttribute('data-stok-id') || ''
                };
            }
        }
        return null;
    }

    function renderNormalBatchInfo(row) {
        const batchSelect = row.querySelector('.batch-select');
        const batchInfo = row.querySelector('.batch-info');
        if (!batchSelect || !batchInfo) return;

        const opt = batchSelect.selectedOptions[0];
        if (!opt || !opt.value) {
            batchInfo.innerHTML = '';
            return;
        }

        const sisa = parseFloat(opt.getAttribute('data-sisa') || 0);
        const sisaBebas = parseFloat(opt.getAttribute('data-sisa-bebas') !== null ? opt.getAttribute('data-sisa-bebas') : sisa);
        const draftQty = parseFloat(opt.getAttribute('data-draft-qty') || 0);
        const draftDocs = opt.getAttribute('data-draft-docs') || '';
        const tglMasuk = opt.getAttribute('data-masuk') || '-';
        const grade = (row.querySelector('.grade-input')?.value || opt.getAttribute('data-grade') || '').toUpperCase();
        const gradeBadge = renderGradePillHtml(grade, opt.getAttribute('data-grade-label'), opt.getAttribute('data-grade-tone'));

        const oldestInfo = findOldestAvailableBatch(row, grade) || findOldestAvailableBatch(row, null);
        const isSame = oldestInfo && (opt.value === oldestInfo.batch_no);
        const oldestSisaBebas = oldestInfo ? oldestInfo.sisa_bebas : 0;
        const oldestBatchNo = oldestInfo ? oldestInfo.batch_no : '-';
        const oldestMasuk = oldestInfo ? oldestInfo.tgl_masuk : '-';
        const isSkippingOldest = oldestInfo && opt && (opt.index > oldestInfo.index);

        let draftWarningNotice = '';
        if (draftQty > 0) {
            draftWarningNotice = `
                <div style="background: #fffbeb; border: 1.5px solid #f59e0b; border-radius: 6px; padding: 0.35rem 0.6rem; margin-top: 0.3rem; color: #92400e;">
                    <div style="display: flex; align-items: center; gap: 0.35rem; font-weight: 700; font-size: 0.74rem;">
                        <span>Terikat Dokumen DRAFT: [${draftDocs}]</span>
                    </div>
                    <div style="font-size: 0.72rem; color: #78350f; margin-top: 2px;">
                        Kuantitas dibooking draft lain: <strong>${draftQty.toLocaleString('id-ID')} unit</strong>. Sisa bebas unallocated: <strong style="color: #065f46;">${sisaBebas.toLocaleString('id-ID')} unit</strong> (dari fisik ${sisa.toLocaleString('id-ID')} unit).
                    </div>
                </div>
            `;
        }

        if (isSame || !isSkippingOldest || !oldestInfo) {
            batchSelect.style.borderColor = '#cbd5e1';
            batchSelect.style.backgroundColor = '#ffffff';
            batchInfo.innerHTML = `
                <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                    ${gradeBadge}
                    <span style="color: #065f46; font-weight: 600; background: #ecfdf5; padding: 0.15rem 0.5rem; border-radius: 4px; border: 1px solid #a7f3d0; font-size: 0.75rem;">
                        FIFO Terverifikasi &middot; Masuk: ${tglMasuk} &middot; Sisa Bebas: ${sisaBebas.toLocaleString('id-ID')} unit (Fisik: ${sisa.toLocaleString('id-ID')})
                    </span>
                </div>
                ${draftWarningNotice}
            `;
        } else if (isSkippingOldest && oldestSisaBebas > 0) {
            batchSelect.style.borderColor = '#f59e0b';
            batchSelect.style.backgroundColor = '#fffdf5';
            batchInfo.innerHTML = `
                <div style="background: #fffbeb; border: 1.5px solid #f59e0b; border-radius: 6px; padding: 0.45rem 0.65rem; margin-top: 0.25rem; color: #92400e;">
                    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 0.35rem; margin-bottom: 0.2rem;">
                                ${gradeBadge}
                                <strong style="color: #b45309; font-size: 0.775rem;">Melompati Batch Tertua!</strong>
                            </div>
                            <div style="font-size: 0.735rem; color: #78350f; line-height: 1.35;">
                                Batch <strong>${opt.value}</strong> lebih baru. Masih ada Batch Terlama <strong>[${oldestBatchNo}]</strong> (Masuk: <strong>${oldestMasuk}</strong>, Sisa Bebas: <strong>${oldestSisaBebas.toLocaleString('id-ID')} unit</strong>) yang harus dihabiskan dahulu!
                            </div>
                        </div>
                        <button type="button" onclick="window.pemakaianApp.selectOldestBatchInRow(this)" style="background: #059669; color: #ffffff; font-weight: 700; font-size: 0.735rem; padding: 4px 10px; border: none; border-radius: 4px; cursor: pointer; white-space: nowrap; display: inline-flex; align-items: center; gap: 0.25rem; box-shadow: 0 1px 2px rgba(5,150,105,0.25);" title="Otomatis pilih batch tertua yang tersedia">
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span>Pakai Terlama Ini</span>
                        </button>
                    </div>
                </div>
                ${draftWarningNotice}
            `;
        } else {
            batchSelect.style.borderColor = '#cbd5e1';
            batchSelect.style.backgroundColor = '#ffffff';
            batchInfo.innerHTML = `
                <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                    ${gradeBadge}
                    <span style="color: #0369a1; font-weight: 600; background: #f0f9ff; padding: 0.15rem 0.5rem; border-radius: 4px; border: 1px solid #bae6fd; font-size: 0.75rem;">
                        Pilihan Manual &middot; Masuk ${tglMasuk} &middot; Sisa Bebas: ${sisaBebas.toLocaleString('id-ID')} unit (Fisik: ${sisa.toLocaleString('id-ID')})
                    </span>
                </div>
                ${draftWarningNotice}
            `;
        }
    }

    function selectOldestBatchInRow(btn) {
        const row = btn.closest('tr');
        const batchSelect = row.querySelector('.batch-select');
        const gradeInput = row.querySelector('.grade-input');
        if (!batchSelect) return;

        const grade = (gradeInput?.value || 'A').toUpperCase();
        let oldestInfo = findOldestAvailableBatch(row, grade) || findOldestAvailableBatch(row, null);
        if (oldestInfo && oldestInfo.opt) {
            batchSelect.selectedIndex = oldestInfo.index;
            onBatchSelect(batchSelect);
            return;
        }

        for (let i = 0; i < batchSelect.options.length; i++) {
            const o = batchSelect.options[i];
            const sisaBebas = parseFloat(o.getAttribute('data-sisa-bebas') !== null ? o.getAttribute('data-sisa-bebas') : (o.getAttribute('data-sisa') || 0));
            const isFullyBooked = (o.getAttribute('data-is-fully-booked') === '1') || o.disabled;
            if (o.value && !isFullyBooked && sisaBebas > 0.0001) {
                batchSelect.selectedIndex = i;
                onBatchSelect(batchSelect);
                return;
            }
        }
    }

    function autoSplitFifoStrict(row, splitMode = 'SAME_GRADE') {
        if (!row) return;
        const barangSelect = row.querySelector('.barang-select');
        const batchSelect = row.querySelector('.batch-select');
        const qtyInput = row.querySelector('.qty-input');
        const gradeInput = row.querySelector('.grade-input');

        if (!barangSelect || !barangSelect.value || !batchSelect) return;

        const totalRequested = parseFloat(qtyInput?.value || 0);
        if (totalRequested <= 0) return;

        const grade = (gradeInput?.value || 'A').toUpperCase();
        const oldestInfo = findOldestAvailableBatch(row, (splitMode === 'SAME_GRADE' ? grade : null)) || findOldestAvailableBatch(row, null);

        if (oldestInfo && oldestInfo.opt) {
            batchSelect.selectedIndex = oldestInfo.index;
            onBatchSelect(batchSelect);
            qtyInput.value = totalRequested;
        }

        autoSplitBatchForRow(row, splitMode);
    }

    function onBatchSelect(select) {
        const row = select.closest('tr');
        const opt = select.selectedOptions[0];

        if (!opt || !opt.value) {
            row.querySelector('.harga-input').value = 0;
            row.querySelector('.stok-id-input').value = '';
            renderNormalBatchInfo(row);
            calcRow(select);
            return;
        }

        const harga = parseFloat(opt.getAttribute('data-harga') || 0);
        const stokId = opt.getAttribute('data-stok-id') || '';
        const grade = (opt.getAttribute('data-grade') || 'A').toUpperCase();

        row.querySelector('.harga-input').value = harga;
        row.querySelector('.stok-id-input').value = stokId;
        row.querySelector('.grade-input').value = grade;

        renderNormalBatchInfo(row);
        calcRow(select);
    }

    function calcRow(el) {
        const row = el.closest('tr');
        const qty = parseFloat(row.querySelector('.qty-input')?.value || 0);
        const batchSelect = row.querySelector('.batch-select');
        const batchInfo = row.querySelector('.batch-info');
        const selectedBatchOpt = batchSelect?.selectedOptions[0];
        const sisaFisik = selectedBatchOpt ? parseFloat(selectedBatchOpt.getAttribute('data-sisa') || 0) : 0;
        const sisaBebas = selectedBatchOpt ? parseFloat(selectedBatchOpt.getAttribute('data-sisa-bebas') || sisaFisik) : 0;
        const draftQty = selectedBatchOpt ? parseFloat(selectedBatchOpt.getAttribute('data-draft-qty') || 0) : 0;
        const draftDocs = selectedBatchOpt ? selectedBatchOpt.getAttribute('data-draft-docs') || '' : '';
        const qtyInput = row.querySelector('.qty-input');
        const grade = (row.querySelector('.grade-input')?.value || selectedBatchOpt?.getAttribute('data-grade') || '').toUpperCase();
        const gradeBadge = renderGradePillHtml(grade, selectedBatchOpt?.getAttribute('data-grade-label'), selectedBatchOpt?.getAttribute('data-grade-tone'));

        if (selectedBatchOpt && selectedBatchOpt.value && qty > sisaBebas) {
            qtyInput.style.borderColor = '#dc2626';
            qtyInput.style.backgroundColor = '#fef2f2';

            const oldestInfo = findOldestAvailableBatch(row, grade) || findOldestAvailableBatch(row, null);
            const isSkippingOldest = oldestInfo && selectedBatchOpt && (selectedBatchOpt.index > oldestInfo.index) && (oldestInfo.sisa_bebas > 0);

            const isDraftConflict = (qty <= sisaFisik && draftQty > 0);

            if (batchInfo) {
                if (isSkippingOldest) {
                    batchInfo.innerHTML = `
                        <div style="background: #fffbeb; border: 1.5px solid #f59e0b; border-radius: 6px; padding: 0.55rem 0.75rem; margin-top: 0.35rem; color: #92400e; box-shadow: 0 1px 3px rgba(245,158,11,0.15);">
                            <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 0.6rem; flex-wrap: wrap;">
                                <div style="flex: 1; min-width: 280px;">
                                    <div style="display: flex; align-items: center; gap: 0.35rem; margin-bottom: 0.25rem;">
                                        ${gradeBadge}
                                        <strong style="color: #b45309; font-size: 0.8rem; display: inline-flex; align-items: center; gap: 0.3rem;">
                                            Prioritas FIFO: Masih Ada Batch Lebih Lama [${oldestInfo.batch_no}]!
                                        </strong>
                                    </div>
                                    <div style="font-size: 0.74rem; color: #78350f; line-height: 1.4;">
                                        Batch yang dipilih (<strong>${selectedBatchOpt.value}</strong>) bukan batch tertua dan stoknya tidak mencukupi (sisa <strong>${sisaBebas.toLocaleString('id-ID')} unit</strong> dari kebutuhan <strong>${qty.toLocaleString('id-ID')} unit</strong>).<br>
                                        Sesuai aturan FIFO, batch tertua <strong>[${oldestInfo.batch_no}]</strong> (Masuk: <strong>${oldestInfo.tgl_masuk}</strong>, Sisa Bebas: <strong>${oldestInfo.sisa_bebas.toLocaleString('id-ID')} unit</strong>) wajib dihabiskan terlebih dahulu!
                                    </div>
                                </div>
                                <div style="display: flex; gap: 0.35rem; align-items: center; flex-wrap: wrap;">
                                    <button type="button" onclick="window.pemakaianApp.selectOldestBatchInRow(this)" style="background: #059669; color: #ffffff; font-weight: 700; font-size: 0.735rem; padding: 6px 12px; border: none; border-radius: 5px; cursor: pointer; white-space: nowrap; display: inline-flex; align-items: center; gap: 0.35rem; box-shadow: 0 1px 3px rgba(5,150,105,0.3);" title="Ganti pilihan baris ini ke batch tertua">
                                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        <span>Alihkan ke Batch Tertua (${oldestInfo.batch_no})</span>
                                    </button>
                                    <button type="button" onclick="window.pemakaianApp.autoSplitFifoStrict(this.closest('tr'), 'SAME_GRADE')" style="background: #0284c7; color: #ffffff; font-weight: 700; font-size: 0.735rem; padding: 6px 12px; border: none; border-radius: 5px; cursor: pointer; white-space: nowrap; display: inline-flex; align-items: center; gap: 0.35rem; box-shadow: 0 1px 3px rgba(220,38,38,0.25);" title="Alokasikan mulai dari batch tertua secara otomatis sesuai urutan FIFO">
                                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                        <span>Pecah Mulai dari Tertua (FIFO)</span>
                                    </button>
                                    <button type="button" onclick="window.pemakaianApp.autoSplitBatchForRow(this.closest('tr'), 'SAME_GRADE')" style="background: #ffffff; color: #dc2626; border: 1.5px solid #f87171; font-weight: 700; font-size: 0.715rem; padding: 5px 9px; border-radius: 5px; cursor: pointer; white-space: nowrap;" title="Abaikan rekomendasi FIFO dan tetap pecah mulai dari batch ini">
                                        <span>Bypass FIFO (Pecah dari ${selectedBatchOpt.value})</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                } else {
                    const titleMsg = isDraftConflict
                        ? `Melebihi Sisa Bebas! Terikat di DRAFT Lain`
                        : (sisaBebas <= 0.0001 && draftQty > 0 ? `Batch Habis Ter-booking di DRAFT Lain!` : `Kuantitas Melebihi Sisa Fisik Batch!`);

                    const descMsg = isDraftConflict
                        ? `Batch <strong>${selectedBatchOpt.value}</strong> memiliki fisik <strong>${sisaFisik.toLocaleString('id-ID')} unit</strong>, namun <strong>${draftQty.toLocaleString('id-ID')} unit</strong> telah dibooking di draft <strong>[${draftDocs}]</strong>. Sisa bebas hanya <strong>${sisaBebas.toLocaleString('id-ID')} unit</strong>. Sisa <strong>${(qty - sisaBebas).toLocaleString('id-ID')} unit</strong> harus diambil dari batch lain!`
                        : (sisaBebas <= 0.0001 && draftQty > 0
                            ? `Batch <strong>${selectedBatchOpt.value}</strong> memiliki fisik <strong>${sisaFisik.toLocaleString('id-ID')} unit</strong>, tapi seluruhnya telah di-booking di dokumen DRAFT <strong>[${draftDocs}]</strong> yang belum di-acc/potong stok. Sisa bebas: <strong>0 unit</strong>.`
                            : `Batch <strong>${selectedBatchOpt.value}</strong> hanya bersisa <strong>${sisaFisik.toLocaleString('id-ID')} unit</strong>. Sisa <strong>${(qty - sisaFisik).toLocaleString('id-ID')} unit</strong> harus diambil dari batch lain!`);

                    batchInfo.innerHTML = `
                        <div style="background: #fef2f2; border: 1.5px solid #f87171; border-radius: 6px; padding: 0.5rem 0.75rem; margin-top: 0.35rem; color: #991b1b;">
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap;">
                                <div>
                                    <div style="display: flex; align-items: center; gap: 0.35rem; margin-bottom: 0.2rem;">
                                        ${gradeBadge}
                                        <strong style="color: #dc2626; font-size: 0.775rem; display: inline-flex; align-items: center; gap: 0.25rem;">
                                            ${titleMsg}
                                        </strong>
                                    </div>
                                    <div style="font-size: 0.735rem; color: #7f1d1d; line-height: 1.35;">
                                        ${descMsg}
                                    </div>
                                </div>
                                <div style="display: flex; gap: 0.35rem; align-items: center; flex-wrap: wrap;">
                                    <button type="button" onclick="window.pemakaianApp.autoSplitBatchForRow(this.closest('tr'), 'SAME_GRADE')" style="background: ${grade === 'A' ? '#059669' : '#d97706'}; color: #ffffff; font-weight: 700; font-size: 0.725rem; padding: 5px 10px; border: none; border-radius: 4px; cursor: pointer; white-space: nowrap; display: inline-flex; align-items: center; gap: 0.35rem; box-shadow: 0 1px 3px rgba(0,0,0,0.15);" title="Pecah dan ambil lanjutan HANYA dari sesama Grade ${grade}">
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                        <span>Pecah (Grade ${grade} Saja)</span>
                                    </button>
                                    <button type="button" onclick="window.pemakaianApp.autoSplitBatchForRow(this.closest('tr'), 'CAMPUR')" style="background: #dc2626; color: #ffffff; font-weight: 700; font-size: 0.725rem; padding: 5px 10px; border: none; border-radius: 4px; cursor: pointer; white-space: nowrap; display: inline-flex; align-items: center; gap: 0.35rem; box-shadow: 0 1px 3px rgba(220,38,38,0.25);" title="Pecah dan ambil lanjutan dari batch tertua apa saja (Campur / Bebas Grade)">
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                        <span>Pecah Campur (Semua Grade)</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                }
            }
        } else if (selectedBatchOpt && selectedBatchOpt.value) {
            qtyInput.style.borderColor = '#cbd5e1';
            qtyInput.style.backgroundColor = '#ffffff';
            renderNormalBatchInfo(row);
        }

        calculateGrandTotal();
    }

    function calculateGrandTotal() {
        let totalQty = 0;
        let count = 0;
        const gradeTotals = new Map();

        document.querySelectorAll('#itemsBody tr').forEach(row => {
            const qty = parseFloat(row.querySelector('.qty-input')?.value || 0);
            const selectedOpt = row.querySelector('.batch-select')?.selectedOptions[0];
            const rawGrade = row.querySelector('.grade-input')?.value || selectedOpt?.getAttribute('data-grade') || '';
            const meta = resolveGradeMeta(rawGrade, selectedOpt?.getAttribute('data-grade-label'), selectedOpt?.getAttribute('data-grade-tone'));

            if (qty > 0) {
                totalQty += qty;
                count++;
                const prev = gradeTotals.get(meta.code) || { label: meta.label, tone: meta.tone, qty: 0 };
                prev.qty += qty;
                gradeTotals.set(meta.code, prev);
            }
        });

        const totalQtyEl = document.getElementById('sideTotalQty');
        const totalQtyLargeEl = document.getElementById('sideTotalQtyLarge');
        const botBarTotalQtyEl = document.getElementById('botBarTotalQty');
        const sideBreakdown = document.getElementById('sideGradeBreakdown');
        const footBreakdown = document.getElementById('footGradeBreakdown');
        const totalItemsEl = document.getElementById('sideTotalItems');

        if (totalQtyEl) totalQtyEl.innerText = totalQty.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        if (totalQtyLargeEl) totalQtyLargeEl.innerText = totalQty.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        if (botBarTotalQtyEl) botBarTotalQtyEl.innerText = totalQty.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' Kg';
        if (totalItemsEl) totalItemsEl.innerText = count;

        if (sideBreakdown) {
            if (gradeTotals.size === 0) {
                sideBreakdown.innerHTML = '<span style="font-size: 0.72rem; color: #94a3b8;">Belum ada alokasi</span>';
            } else {
                const parts = [];
                gradeTotals.forEach(entry => {
                    const cls = entry.tone === 'a' ? 'live-kpi-grade-a' : (entry.tone === 'b' ? 'live-kpi-grade-b' : 'live-kpi-grade-none');
                    parts.push(`<div class="${cls}">${escapeHtmlGrade(entry.label)}: <strong class="text-mono">${entry.qty.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</strong></div>`);
                });
                sideBreakdown.innerHTML = parts.join('');
            }
        }
        if (footBreakdown) {
            if (gradeTotals.size === 0) {
                footBreakdown.innerHTML = '';
            } else {
                const parts = [];
                gradeTotals.forEach(entry => {
                    const cls = entry.tone === 'a' ? 'pk-tfoot-grade-a' : (entry.tone === 'b' ? 'pk-tfoot-grade-b' : 'pk-tfoot-grade-none');
                    parts.push(`<span class="${cls}">${escapeHtmlGrade(entry.label)}: <strong class="text-mono">${entry.qty.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</strong></span>`);
                });
                footBreakdown.innerHTML = parts.join('');
            }
        }
    }

    function autoSplitBatchForRow(row, splitMode = 'SAME_GRADE') {
        if (!row) return;
        const barangSelect = row.querySelector('.barang-select');
        const batchSelect = row.querySelector('.batch-select');
        const qtyInput = row.querySelector('.qty-input');
        const gradeInput = row.querySelector('.grade-input');

        if (!barangSelect || !barangSelect.value || !batchSelect || !batchSelect.value) return;

        const barangId = barangSelect.value;
        const totalRequested = parseFloat(qtyInput?.value || 0);
        if (totalRequested <= 0) return;

        const selectedOpt = batchSelect.selectedOptions[0];
        if (!selectedOpt) return;

        const sisaCurrentFisik = parseFloat(selectedOpt.getAttribute('data-sisa') || 0);
        const sisaCurrentBebas = parseFloat(selectedOpt.getAttribute('data-sisa-bebas') || sisaCurrentFisik);
        if (totalRequested <= sisaCurrentBebas) return;

        let allBatches = row._allBatches || [];
        if (allBatches.length === 0 && batchSelect.options.length > 0) {
            allBatches = Array.from(batchSelect.options).filter(opt => opt.value).map(opt => ({
                batch_no: opt.value,
                stok_id: opt.getAttribute('data-stok-id') || '',
                grade_cd: opt.getAttribute('data-grade') || 'A',
                sisa_qty: parseFloat(opt.getAttribute('data-sisa') || 0),
                sisa_bebas: parseFloat(opt.getAttribute('data-sisa-bebas') || opt.getAttribute('data-sisa') || 0),
                draft_qty: parseFloat(opt.getAttribute('data-draft-qty') || 0),
                draft_doc_nos: (opt.getAttribute('data-draft-docs') || '').split(',').map(s => s.trim()).filter(Boolean),
                harga_satuan: parseFloat(opt.getAttribute('data-harga') || 0),
                tgl_terima: opt.getAttribute('data-masuk') || '',
                expired_tgl: opt.getAttribute('data-exp') || ''
            }));
            row._allBatches = allBatches;
        }

        const currentGrade = (gradeInput?.value || selectedOpt.getAttribute('data-grade') || 'A').toUpperCase();

        const takeCurrent = Math.min(totalRequested, sisaCurrentBebas);
        qtyInput.value = takeCurrent;
        calcRow(qtyInput);

        let remainingQty = totalRequested - takeCurrent;

        const usedBatchMap = {};
        document.querySelectorAll('#itemsBody tr').forEach(r => {
            const bId = r.querySelector('.barang-select')?.value;
            const bNo = r.querySelector('.batch-select')?.value;
            const gCd = (r.querySelector('.grade-input')?.value || 'A').toUpperCase();
            const qVal = parseFloat(r.querySelector('.qty-input')?.value || 0);
            if (bId === barangId && bNo) {
                const key = `${bNo}_${gCd}`;
                usedBatchMap[key] = (usedBatchMap[key] || 0) + qVal;
            }
        });

        let candidateBatches = [];
        if (splitMode === 'SAME_GRADE') {
            candidateBatches = allBatches.filter(b => (b.grade_cd || 'A').toUpperCase() === currentGrade);
        } else {
            candidateBatches = allBatches;
        }

        let addedRows = 0;
        for (const b of candidateBatches) {
            if (remainingQty <= 0) break;
            const bGrade = (b.grade_cd || 'A').toUpperCase();
            const key = `${b.batch_no}_${bGrade}`;
            const alreadyUsed = usedBatchMap[key] || 0;
            const sisaBebasB = (b.sisa_bebas !== undefined) ? parseFloat(b.sisa_bebas) : parseFloat(b.sisa_qty);
            const availableInBatch = Math.max(0, sisaBebasB - alreadyUsed);

            if (availableInBatch > 0) {
                const takeFromThis = Math.min(remainingQty, availableInBatch);
                remainingQty -= takeFromThis;
                usedBatchMap[key] = alreadyUsed + takeFromThis;

                const itemObj = BARANG_LIST.find(bl => parseInt(bl.barang_id) === parseInt(barangId));
                addRowFromAllocation({
                    barang_id: barangId,
                    batch_no: b.batch_no,
                    grade_cd: bGrade,
                    stok_id: b.stok_id || '',
                    qty_keluar: takeFromThis,
                    harga_satuan: b.harga_satuan || 0,
                    satuan_nm: row.querySelector('.row-satuan')?.textContent || itemObj?.satuan_dasar?.satuan_nm || 'Kg',
                    is_allocated: true,
                    is_split: true,
                    catatan_fifo: splitMode === 'SAME_GRADE' ? `Pecahan Khusus Grade ${bGrade}` : `Pecahan Campur (FIFO)`,
                    sisa_batch: sisaBebasB,
                    all_batches: allBatches
                });
                addedRows++;
            }
        }

        if (splitMode === 'SAME_GRADE' && remainingQty > 0) {
            const otherBatches = allBatches.filter(b => (b.grade_cd || 'A').toUpperCase() !== currentGrade);
            let otherAvailable = 0;
            otherBatches.forEach(b => {
                const bGrade = (b.grade_cd || 'A').toUpperCase();
                const key = `${b.batch_no}_${bGrade}`;
                const alreadyUsed = usedBatchMap[key] || 0;
                const sisaBebasOther = (b.sisa_bebas !== undefined) ? parseFloat(b.sisa_bebas) : parseFloat(b.sisa_qty);
                otherAvailable += Math.max(0, sisaBebasOther - alreadyUsed);
            });

            if (otherAvailable > 0) {
                const msg = `Sisa bebas Grade ${currentGrade} telah habis terpakai. Masih kurang ${remainingQty.toLocaleString('id-ID')} unit yang belum terpenuhi.\nDi gudang ini masih tersedia saldo bebas Grade lain sebanyak ${otherAvailable.toLocaleString('id-ID')} unit.\nApakah Anda ingin melanjutkan alokasi sisa kekurangan tersebut dari Grade lain (Campur)?`;
                showPemakaianConfirm(
                    'Alokasi Sisa ke Grade Lain',
                    msg,
                    function () {
                        for (const b of otherBatches) {
                            if (remainingQty <= 0) break;
                            const bGrade = (b.grade_cd || 'A').toUpperCase();
                            const key = `${b.batch_no}_${bGrade}`;
                            const alreadyUsed = usedBatchMap[key] || 0;
                            const sisaBebasOther = (b.sisa_bebas !== undefined) ? parseFloat(b.sisa_bebas) : parseFloat(b.sisa_qty);
                            const availableInBatch = Math.max(0, sisaBebasOther - alreadyUsed);

                            if (availableInBatch > 0) {
                                const takeFromThis = Math.min(remainingQty, availableInBatch);
                                remainingQty -= takeFromThis;
                                usedBatchMap[key] = alreadyUsed + takeFromThis;

                                const itemObj = BARANG_LIST.find(bl => parseInt(bl.barang_id) === parseInt(barangId));
                                addRowFromAllocation({
                                    barang_id: barangId,
                                    batch_no: b.batch_no,
                                    grade_cd: bGrade,
                                    stok_id: b.stok_id || '',
                                    qty_keluar: takeFromThis,
                                    harga_satuan: b.harga_satuan || 0,
                                    satuan_nm: row.querySelector('.row-satuan')?.textContent || itemObj?.satuan_dasar?.satuan_nm || 'Kg',
                                    is_allocated: true,
                                    is_split: true,
                                    catatan_fifo: `Pecahan Campur (Grade ${bGrade})`,
                                    sisa_batch: sisaBebasOther,
                                    all_batches: allBatches
                                });
                                addedRows++;
                            }
                        }
                        calculateGrandTotal();
                        if (remainingQty > 0) {
                            showPemakaianNotice(`Berhasil memecah ke ${addedRows} baris batch lanjutan, namun sisa bebas barang ini di seluruh batch gudang sudah habis. Masih kurang ${remainingQty.toLocaleString('id-ID')} unit.`, 'warning');
                        }
                    },
                    'Ya, Lanjutkan Campur'
                );
                calculateGrandTotal();
                return;
            }
        }

        calculateGrandTotal();

        if (remainingQty > 0) {
            showPemakaianNotice(`Berhasil memecah ke ${addedRows} baris batch lanjutan, namun sisa bebas barang ini di seluruh batch gudang sudah habis. Masih kurang ${remainingQty.toLocaleString('id-ID')} unit yang tidak dapat dialokasikan.`, 'warning');
        }
    }

    // Pengecekan Stock Limit & Komitmen Draft (Mencegah submit jika kuantitas melebihi sisa bebas / bentrok draft)
    function checkStockLimitViolations() {
        const violations = [];
        const batchUsage = {};

        // Pass 1: Kumpulkan akumulasi kuantitas per batch
        document.querySelectorAll('#itemsBody tr').forEach(row => {
            const barangSelect = row.querySelector('.barang-select');
            const batchSelect = row.querySelector('.batch-select');
            const qtyInput = row.querySelector('.qty-input');

            if (!barangSelect || !barangSelect.value || !batchSelect || !batchSelect.value) return;

            const qty = parseFloat(qtyInput?.value || 0);
            if (qty <= 0) return;

            const selectedOpt = batchSelect.selectedOptions[0];
            if (!selectedOpt) return;

            const sisaFisik = parseFloat(selectedOpt.getAttribute('data-sisa') || 0);
            const sisaBebasAttr = selectedOpt.getAttribute('data-sisa-bebas');
            const sisaBebas = (sisaBebasAttr !== null && sisaBebasAttr !== '') ? parseFloat(sisaBebasAttr) : sisaFisik;
            const draftQty = parseFloat(selectedOpt.getAttribute('data-draft-qty') || 0);
            const draftDocs = selectedOpt.getAttribute('data-draft-docs') || '';
            const grade = (row.querySelector('.grade-input')?.value || selectedOpt.getAttribute('data-grade') || 'A').toUpperCase();
            const isFullyBooked = selectedOpt.getAttribute('data-is-fully-booked') === '1' || (sisaBebas <= 0.0001 && draftQty > 0);

            const key = `${barangSelect.value}_${selectedOpt.value}_${grade}`;
            if (!batchUsage[key]) {
                batchUsage[key] = {
                    totalQty: 0,
                    sisaBebas: sisaBebas,
                    sisaFisik: sisaFisik,
                    draftQty: draftQty,
                    draftDocs: draftDocs,
                    isFullyBooked: isFullyBooked,
                    batchNo: selectedOpt.value,
                    grade: grade,
                    rows: []
                };
            }
            batchUsage[key].totalQty += qty;
            batchUsage[key].rows.push({ row, qty });
        });

        // Pass 2: Deteksi pelanggaran batas stok fisik maupun alokasi draft lain
        Object.keys(batchUsage).forEach(key => {
            const b = batchUsage[key];
            if (b.totalQty > b.sisaBebas || b.isFullyBooked || (b.sisaBebas <= 0.0001 && b.draftQty > 0)) {
                b.rows.forEach(item => {
                    const row = item.row;
                    const barangSelect = row.querySelector('.barang-select');
                    const barangOpt = barangSelect ? barangSelect.selectedOptions[0] : null;
                    const barangNm = barangOpt ? barangOpt.textContent.trim() : 'Bahan Produksi';
                    const rowNum = row.querySelector('.row-num')?.textContent.trim() || '-';

                    violations.push({
                        row: row,
                        rowNum: rowNum,
                        barangNm: barangNm,
                        batchNo: b.batchNo,
                        grade: b.grade,
                        qtyRequested: item.qty,
                        totalRequested: b.totalQty,
                        sisaBatch: b.sisaBebas,
                        sisaFisik: b.sisaFisik,
                        draftQty: b.draftQty,
                        draftDocs: b.draftDocs,
                        isFullyBooked: b.isFullyBooked,
                        selisih: Math.max(0, b.totalQty - b.sisaBebas)
                    });
                });
            }
        });

        return violations;
    }

    function checkFifoViolations() {
        const violations = [];
        
        const totalUsedPerStokId = {};
        const totalUsedPerKeyGrade = {};
        const totalUsedPerBatchNo = {};
        const rowsData = [];

        document.querySelectorAll('#itemsBody tr').forEach(row => {
            const barangSelect = row.querySelector('.barang-select');
            const batchSelect = row.querySelector('.batch-select');
            const qtyInput = row.querySelector('.qty-input');
            const gradeInput = row.querySelector('.grade-input');
            const stokIdInput = row.querySelector('.stok-id-input');

            if (!barangSelect || !barangSelect.value || !batchSelect || !batchSelect.value) return;

            const qty = parseFloat(qtyInput?.value || 0);
            if (qty <= 0) return;

            const barangId = barangSelect.value;
            const chosenOpt = batchSelect.selectedOptions[0];
            if (!chosenOpt || !chosenOpt.value) return;

            const batchNo = chosenOpt.value;
            const grade = (gradeInput?.value || chosenOpt.getAttribute('data-grade') || 'A').toUpperCase();
            const stokId = stokIdInput?.value || chosenOpt.getAttribute('data-stok-id') || '';

            if (stokId) {
                totalUsedPerStokId[stokId] = (totalUsedPerStokId[stokId] || 0) + qty;
            }

            const keyGrade = `${barangId}_${batchNo}_${grade}`;
            totalUsedPerKeyGrade[keyGrade] = (totalUsedPerKeyGrade[keyGrade] || 0) + qty;

            const keyBatch = `${barangId}_${batchNo}`;
            totalUsedPerBatchNo[keyBatch] = (totalUsedPerBatchNo[keyBatch] || 0) + qty;

            rowsData.push({
                row: row,
                barangId: barangId,
                barangNm: barangSelect.selectedOptions[0]?.textContent.trim() || 'Bahan Produksi',
                batchNo: batchNo,
                stokId: stokId,
                grade: grade,
                qty: qty,
                chosenOpt: chosenOpt,
                batchSelect: batchSelect,
                allBatches: row._allBatches || []
            });
        });

        const flaggedKeys = new Set();

        rowsData.forEach(item => {
            let candidateBatches = [];

            if (item.allBatches && item.allBatches.length > 0) {
                candidateBatches = item.allBatches;
            } else {
                const opts = Array.from(item.batchSelect.options);
                candidateBatches = opts.map(opt => ({
                    stok_id: opt.getAttribute('data-stok-id') || '',
                    batch_no: opt.value,
                    grade_cd: opt.getAttribute('data-grade') || 'A',
                    sisa_qty: parseFloat(opt.getAttribute('data-sisa') || 0),
                    sisa_bebas: parseFloat(opt.getAttribute('data-sisa-bebas') !== null ? opt.getAttribute('data-sisa-bebas') : (opt.getAttribute('data-sisa') || 0)),
                    is_fully_booked: (opt.getAttribute('data-is-fully-booked') === '1') || opt.disabled,
                    tgl_terima: opt.getAttribute('data-masuk') || '-'
                })).filter(b => b.batch_no);
            }

            if (candidateBatches.length <= 1) return;

            const sameGradeBatches = candidateBatches.filter(b => {
                const bGrade = (b.grade_cd || 'A').toUpperCase();
                return bGrade === item.grade;
            });

            if (sameGradeBatches.length <= 1) return;

            const chosenIdx = sameGradeBatches.findIndex(b => 
                (item.stokId && b.stok_id && String(b.stok_id) === String(item.stokId)) ||
                (b.batch_no === item.batchNo)
            );

            if (chosenIdx > 0) {
                for (let i = 0; i < chosenIdx; i++) {
                    const older = sameGradeBatches[i];
                    if (!older || !older.batch_no) continue;

                    if (older.batch_no === item.batchNo) continue;
                    if (item.stokId && older.stok_id && String(older.stok_id) === String(item.stokId)) continue;

                    const olderGrade = (older.grade_cd || 'A').toUpperCase();
                    const olderKeyGrade = `${item.barangId}_${older.batch_no}_${olderGrade}`;
                    const olderKeyBatch = `${item.barangId}_${older.batch_no}`;

                    let usedInForm = 0;
                    if (older.stok_id && totalUsedPerStokId[older.stok_id] !== undefined) {
                        usedInForm = totalUsedPerStokId[older.stok_id];
                    } else if (totalUsedPerKeyGrade[olderKeyGrade] !== undefined) {
                        usedInForm = totalUsedPerKeyGrade[olderKeyGrade];
                    } else {
                        usedInForm = totalUsedPerBatchNo[olderKeyBatch] || 0;
                    }

                    const stockInWarehouse = parseFloat((older.sisa_bebas !== undefined ? older.sisa_bebas : older.sisa_qty) || 0);
                    const isFullyBooked = older.is_fully_booked || (stockInWarehouse <= 0.0001);
                    if (isFullyBooked) continue; // Jangan tandai jika batch lama sudah habis / dibooking draft lain

                    const realAvailableOlder = stockInWarehouse - usedInForm;

                    if (realAvailableOlder > 0.01) {
                        const vKey = `${item.barangId}_${item.grade}_${item.batchNo}_vs_${older.batch_no}`;
                        if (!flaggedKeys.has(vKey)) {
                            flaggedKeys.add(vKey);
                            violations.push({
                                barang_nm: item.barangNm,
                                selected_batch: item.batchNo,
                                fifo_batch: older.batch_no,
                                fifo_sisa: realAvailableOlder,
                                fifo_masuk: older.tgl_terima || older.created_at || '-'
                            });
                        }
                        break;
                    }
                }
            }
        });

        return violations;
    }

    function openWarningStockLimitModal(violations) {
        const tbody = document.getElementById('stockLimitWarningListBody');
        if (!tbody) return;

        let html = '';
        violations.forEach((v, idx) => {
            const gradeBadge = renderGradePillHtml(v.grade, '', '', true);

            html += `
                <tr style="border-bottom: 1px solid #e2e8f0; ${idx % 2 === 1 ? 'background:#fafafa;' : ''}">
                    <td style="padding: 0.55rem 0.65rem;">
                        <div style="font-weight: 600; color: #0f172a;">${v.barangNm}</div>
                        <div style="font-size: 0.72rem; color: #64748b; margin-top: 2px;">Baris #${v.rowNum} &bull; ${gradeBadge}</div>
                    </td>
                    <td style="padding: 0.55rem 0.65rem;">
                        <strong style="color: #b45309; font-family: monospace;">${v.batchNo}</strong>
                    </td>
                    <td style="padding: 0.55rem 0.65rem; text-align: right; font-weight: 700; color: #dc2626; font-family: monospace;">
                        ${v.qtyRequested.toLocaleString('id-ID')}
                    </td>
                    <td style="padding: 0.55rem 0.65rem; text-align: right; font-weight: 700; color: #059669; font-family: monospace;">
                        ${v.sisaBatch.toLocaleString('id-ID')}
                        ${v.draftQty > 0 ? `<div style="font-size:0.68rem; color:#b45309; font-weight:600; font-family:sans-serif;">${v.draftQty.toLocaleString('id-ID')} di Draft [${v.draftDocs}]</div>` : ''}
                    </td>
                    <td style="padding: 0.55rem 0.65rem; text-align: center;">
                        <div style="display:inline-flex; gap:0.3rem;">
                            <button type="button" onclick="window.pemakaianApp.splitSpecificRowFromModal(${idx}, 'SAME_GRADE')" style="background:${v.grade === 'A' ? '#059669' : '#d97706'}; color:#ffffff; font-weight:700; font-size:0.72rem; padding:4px 8px; border:none; border-radius:4px; cursor:pointer;" title="Pecah khusus Grade ${v.grade}">
                                Grade ${v.grade}
                            </button>
                            <button type="button" onclick="window.pemakaianApp.splitSpecificRowFromModal(${idx}, 'CAMPUR')" style="background:#dc2626; color:#ffffff; font-weight:700; font-size:0.72rem; padding:4px 8px; border:none; border-radius:4px; cursor:pointer;" title="Pecah Campur (Semua Grade / FIFO)">
                                Campur
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        });
        tbody.innerHTML = html;

        window._currentStockViolations = violations;

        const modal = document.getElementById('modalWarningStockLimit');
        if (modal) modal.style.display = 'flex';
    }

    function closeWarningStockLimitModal() {
        const modal = document.getElementById('modalWarningStockLimit');
        if (modal) modal.style.display = 'none';
    }

    function splitSpecificRowFromModal(idx, splitMode = 'SAME_GRADE') {
        if (window._currentStockViolations && window._currentStockViolations[idx]) {
            const v = window._currentStockViolations[idx];
            autoSplitBatchForRow(v.row, splitMode);
            const remaining = checkStockLimitViolations();
            if (remaining.length > 0) {
                openWarningStockLimitModal(remaining);
            } else {
                closeWarningStockLimitModal();
            }
        }
    }

    function applyAutoSplitAllViolations(splitMode = 'SAME_GRADE') {
        const violations = checkStockLimitViolations();
        violations.forEach(v => {
            autoSplitBatchForRow(v.row, splitMode);
        });
        closeWarningStockLimitModal();
        calculateGrandTotal();
    }

    function openWarningFifoModal(violations) {
        const listContainer = document.getElementById('fifoViolationList');
        if (!listContainer) return;

        let html = '';
        violations.forEach(v => {
            html += `
                <div style="background: #ffffff; border: 1.5px solid #fde68a; border-radius: 8px; padding: 0.85rem; margin-bottom: 0.65rem;">
                    <div style="font-weight: 700; color: #92400e; font-size: 0.875rem;">${v.barang_nm}</div>
                    <div style="font-size: 0.8rem; color: #475569; margin-top: 0.25rem;">
                        Batch Dipilih: <code style="font-weight: 700; color: #dc2626;">${v.selected_batch}</code> (Bukan batch tertua)
                    </div>
                    <div style="font-size: 0.8rem; color: #059669; font-weight: 600; margin-top: 0.2rem;">
                        Batch FIFO Tertua: <code style="font-weight: 700; color: #047857;">${v.fifo_batch}</code> (Sisa: ${parseFloat(v.fifo_sisa).toLocaleString('id-ID')} unit, Masuk: ${v.fifo_masuk})
                    </div>
                </div>
            `;
        });
        listContainer.innerHTML = html;
        document.getElementById('modalWarningFifo').style.display = 'flex';
    }

    function closeWarningFifoModal() {
        const modal = document.getElementById('modalWarningFifo');
        if (modal) modal.style.display = 'none';
    }

    function syncFifoOverrideHiddenInput(reason) {
        const form = document.getElementById('pemakaianForm');
        if (!form) return;
        let hidden = document.getElementById('fifo_override_reason');
        if (!hidden) {
            hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.id = 'fifo_override_reason';
            hidden.name = 'fifo_override_reason';
            form.appendChild(hidden);
        }
        hidden.value = reason || '';
    }

    function proceedOverrideFifo() {
        if (isSubmitting) return;

        const reasonInput = document.getElementById('override_reason_input');
        const reason = reasonInput ? reasonInput.value.trim() : '';
        if (reasonInput && !reason) {
            const errEl = document.getElementById('overrideReasonError');
            if (errEl) {
                errEl.textContent = 'Harap tuliskan alasan singkat mengapa melompati batch terlama (misal: batch lama rusak / di-karantina).';
                errEl.style.display = 'block';
            }
            reasonInput.focus();
            return;
        }
        const errEl = document.getElementById('overrideReasonError');
        if (errEl) errEl.style.display = 'none';

        if (reason) {
            syncFifoOverrideHiddenInput(reason);
            const catatanInput = document.getElementById('catatan_txt');
            if (catatanInput) {
                const prev = catatanInput.value.trim();
                if (!prev.includes(`[OVERRIDE FIFO: ${reason}]`)) {
                    catatanInput.value = prev ? `${prev} [OVERRIDE FIFO: ${reason}]` : `[OVERRIDE FIFO: ${reason}]`;
                }
            }
        }

        allowFifoOverride = true;
        closeWarningFifoModal();

        if (!previousMonthConfirmed) {
            const form = document.getElementById('pemakaianForm');
            if (form) {
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            }
            return;
        }

        setSubmittingState(true, 'Menyimpan Perubahan BPPB...');
        document.getElementById('pemakaianForm').submit();
    }

    function initFloatingWidget() {
        const widget = document.getElementById('liveTotalWidget');
        const wrapper = document.getElementById('liveTotalWidgetWrapper');
        if (!widget || !wrapper) return;

        function checkScroll() {
            const rect = wrapper.getBoundingClientRect();
            if (rect.top < 56) {
                widget.classList.add('is-floating');
            } else {
                widget.classList.remove('is-floating');
            }
        }

        window.addEventListener('scroll', checkScroll, { passive: true });
        checkScroll();
    }

    // Validasi Terpadu Sebelum Submit Form (Mencegah submit jika ada pelanggaran stok, draft collision, atau batch kosong)
    function validateFormBeforeSubmit() {
        normalizePakaiNoInputValue();
        if (typeof refreshPakaiNoWarningUI === 'function') {
            refreshPakaiNoWarningUI();
        }
        clearPemakaianNotice();
        const rows = document.querySelectorAll('#itemsBody tr');
        if (rows.length === 0) {
            showPemakaianNotice('Minimal harus ada 1 baris bahan yang dikeluarkan.', 'error');
            return false;
        }

        let hasEmptyBarang = false;
        let hasEmptyBatch = false;
        let emptyBatchItemName = '';
        let hasZeroQty = false;
        let duplicateBatchMsg = '';
        const seenKeys = new Set();

        rows.forEach(r => {
            const barangSelect = r.querySelector('.barang-select');
            const batchSelect = r.querySelector('.batch-select');
            const gradeInput = r.querySelector('.grade-input');
            const qtyInput = r.querySelector('.qty-input');
            const qty = parseFloat(qtyInput?.value || 0);

            if (!barangSelect || !barangSelect.value) {
                hasEmptyBarang = true;
                if (barangSelect) {
                    barangSelect.classList.add('is-invalid', 'pk-input-error');
                    if (barangSelect._comboboxInput) {
                        barangSelect._comboboxInput.classList.add('is-invalid', 'pk-input-error');
                    }
                }
                return;
            }

            if (barangSelect && barangSelect.value) {
                barangSelect.classList.remove('is-invalid', 'pk-input-error');
                if (barangSelect._comboboxInput) {
                    barangSelect._comboboxInput.classList.remove('is-invalid', 'pk-input-error');
                }
                const barangNm = barangSelect.selectedOptions[0]?.textContent?.trim() || 'Barang';
                if (!batchSelect || !batchSelect.value) {
                    hasEmptyBatch = true;
                    emptyBatchItemName = barangNm;
                } else {
                    const gradeCd = (gradeInput?.value || 'A').trim().toUpperCase();
                    const compositeKey = `${barangSelect.value}|${batchSelect.value.trim().toUpperCase()}|${gradeCd}`;
                    if (seenKeys.has(compositeKey)) {
                        duplicateBatchMsg = `Terdapat baris duplikat untuk bahan "${barangNm}" (Batch ${batchSelect.value}, Grade ${gradeCd}). Harap gabungkan kuantitas ke satu baris saja.`;
                    } else {
                        seenKeys.add(compositeKey);
                    }
                }
                if (qty <= 0) {
                    hasZeroQty = true;
                }
            }
        });

        if (hasEmptyBarang) {
            showPemakaianNotice('Harap pilih Komponen Bahan pada setiap baris yang tersedia.', 'error');
            return false;
        }

        if (hasEmptyBatch) {
            showPemakaianNotice(`Bahan "${emptyBatchItemName}" belum memiliki batch yang valid (stok fisik di gudang kosong atau habis terikat draft lain). Harap pilih batch lain yang tersedia atau hapus baris ini terlebih dahulu.`, 'error');
            return false;
        }

        if (duplicateBatchMsg) {
            showPemakaianNotice(duplicateBatchMsg, 'error');
            return false;
        }

        if (hasZeroQty) {
            showPemakaianNotice('Harap pastikan semua kuantitas pengeluaran bahan yang diisi lebih besar dari 0.', 'error');
            return false;
        }

        // 1. Cek Pelanggaran Saldo Stok & Komitmen Draft (Hard Stop!)
        const stockViolations = checkStockLimitViolations();
        if (stockViolations.length > 0) {
            openWarningStockLimitModal(stockViolations);
            return false;
        }

        // 2. Cek Pelanggaran Urutan FIFO
        if (!allowFifoOverride) {
            const violations = checkFifoViolations();
            if (violations.length > 0) {
                openWarningFifoModal(violations);
                return false;
            }
        }

        // 3. Proteksi Periode Bulan Berbeda & Perubahan Nomor Urut Depan BPPB Manual
        if (!previousMonthConfirmed) {
            const pakaiTglInput = document.getElementById('pakai_tgl');
            const pakaiNoInput = document.getElementById('pakai_no');
            const pakaiTglVal = pakaiTglInput ? pakaiTglInput.value : '';
            const pakaiNoVal = pakaiNoInput ? pakaiNoInput.value.trim() : '';
            const currentServerYM = window.currentServerYearMonth || (new Date().toISOString().slice(0, 7));

            const docYM = pakaiTglVal ? pakaiTglVal.slice(0, 7) : '';
            const isMonthChanged = Boolean(docYM && docYM !== currentServerYM);

            const currentParts = parsePakaiNoParts(pakaiNoVal);
            const originalParts = parsePakaiNoParts(window.originalPakaiNo || '');
            const suggestedParts = parsePakaiNoParts(lastSystemSuggestedPakaiNo);
            const isManualSequence = Boolean(
                !currentParts || !suggestedParts ||
                (currentParts.seq !== suggestedParts.seq && (!originalParts || currentParts.seq !== originalParts.seq)) ||
                (pakaiNoVal !== lastSystemSuggestedPakaiNo && (!window.originalPakaiNo || pakaiNoVal !== window.originalPakaiNo))
            );

            if (isMonthChanged || isManualSequence) {
                let title = '';
                let subtitle = '';
                let alerts = [];

                if (isMonthChanged && isManualSequence) {
                    title = 'Peringatan: Perubahan Bulan & Nomor Urut BPPB';
                    subtitle = 'Dua penyesuaian khusus (nomor urut depan & periode bulan) terdeteksi pada dokumen pengeluaran ini';
                } else if (isMonthChanged) {
                    title = 'Peringatan: Periode Tanggal / Bulan Diubah';
                    subtitle = 'Dokumen pengeluaran ditujukan untuk periode bulan yang berbeda dari bulan aktif saat ini';
                } else {
                    title = 'Peringatan: Nomor Urut Depan BPPB Telah Diubah Manual';
                    subtitle = 'Nomor urut depan berbeda dari nomor urut standar rekomendasi sistem';
                }

                let alertIdx = 1;
                if (isMonthChanged) {
                    const isPrevious = docYM < currentServerYM;
                    const statusBulanText = isPrevious ? 'Bulan Sebelumnya' : 'Bulan Mendatang';
                    alerts.push(`
                        <div style="margin-bottom: ${isManualSequence ? '0.65rem; padding-bottom: 0.65rem; border-bottom: 1px dashed #fde68a;' : '0.35rem;'}">
                            <strong>${alertIdx++}. Periode Bulan Diubah (${statusBulanText}):</strong> Dokumen pengeluaran ini dicatat pada tanggal <strong>${formatTanggalIndo(pakaiTglVal)}</strong> (Bulan ${formatTanggalIndo(docYM)}), sedangkan periode aktif saat ini adalah <strong>${formatTanggalIndo(currentServerYM)}</strong>. Pastikan mutasi fisik bahan baku memang sesuai untuk periode bulan tersebut.
                        </div>
                    `);
                }

                if (isManualSequence) {
                    const userSeq = currentParts ? currentParts.seq : pakaiNoVal;
                    const sysSeq = suggestedParts ? suggestedParts.seq : lastSystemSuggestedPakaiNo;
                    alerts.push(`
                        <div style="margin-bottom: 0.35rem;">
                            <strong>${alertIdx++}. Nomor Urut Depan Diubah Manual:</strong> Anda memasukkan nomor depan <strong>${userSeq}</strong> (dokumen: <code>${pakaiNoVal}</code>), sedangkan nomor urut otomatis yang disarankan sistem untuk periode ini adalah <strong>${sysSeq}</strong> (dokumen: <code>${lastSystemSuggestedPakaiNo}</code>). Perubahan manual berisiko menyebabkan nomor loncat atau potensi duplikasi arsip di masa mendatang.
                        </div>
                    `);
                }

                openPreviousMonthModal({
                    pakaiNo: pakaiNoVal,
                    pakaiTgl: pakaiTglVal,
                    title: title,
                    subtitle: subtitle,
                    contentHtml: alerts.join(''),
                    question: 'Apakah Anda yakin data ini sudah benar dan tetap ingin memperbarui dokumen BPPB ini?'
                });

                return false;
            }
        }

        return true;
    }

    /**
     * =========================================================================
     * PROTEKSI PERIODE BULAN SEBELUMNYA & LIVE SYNC NOMOR BPPB DENGAN BULAN (EDIT)
     * =========================================================================
     */
    function formatTanggalIndo(dateStr) {
        if (!dateStr) return '-';
        const months = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        const parts = dateStr.split('-');
        if (parts.length === 3) {
            const year = parts[0];
            const monthIdx = parseInt(parts[1], 10) - 1;
            const day = parseInt(parts[2], 10);
            return `${day} ${months[monthIdx] || ''} ${year}`;
        }
        if (parts.length === 2) {
            const year = parts[0];
            const monthIdx = parseInt(parts[1], 10) - 1;
            return `${months[monthIdx] || ''} ${year}`;
        }
        return dateStr;
    }

    function openPreviousMonthModal(options) {
        const modal = document.getElementById('modalConfirmPreviousMonth');
        if (!modal) return;
        const elPakaiNo = document.getElementById('mcpmPakaiNo');
        const elPakaiTgl = document.getElementById('mcpmPakaiTgl');
        const elTitle = document.getElementById('mcpmTitle');
        const elSubtitle = document.getElementById('mcpmSubtitle');
        const elContent = document.getElementById('mcpmAlertContent');
        const elQuestion = document.getElementById('mcpmQuestion');

        if (elPakaiNo) elPakaiNo.textContent = options.pakaiNo || '-';
        if (elPakaiTgl) elPakaiTgl.textContent = formatTanggalIndo(options.pakaiTgl);
        if (elTitle) elTitle.textContent = options.title || 'Peringatan Dokumen Pengeluaran (BPPB)';
        if (elSubtitle) elSubtitle.textContent = options.subtitle || 'Perhatian khusus penomoran dokumen & periode pembukuan pemakaian';
        if (elContent) elContent.innerHTML = options.contentHtml || '';
        if (elQuestion) elQuestion.textContent = options.question || 'Apakah Anda yakin ingin melanjutkan penyimpanan?';

        modal.style.display = 'flex';
    }

    function closePreviousMonthModal() {
        const modal = document.getElementById('modalConfirmPreviousMonth');
        if (modal) modal.style.display = 'none';
    }

    function normalizeDocNoSequence(rawVal, baselineDocNo) {
        const trimmed = String(rawVal ?? '').trim();
        if (!trimmed) return trimmed;

        const slashMatch = trimmed.match(/^(\d+)\/(.+)$/);
        if (slashMatch) {
            const digits = slashMatch[1];
            const rest = slashMatch[2];
            if (digits === '') return trimmed;
            const num = parseInt(digits, 10);
            if (isNaN(num) || num < 0) return trimmed;
            const paddedSeq = String(num).padStart(3, '0');
            return `${paddedSeq}/${rest}`;
        }

        if (/^\d+$/.test(trimmed)) {
            const baselineTrimmed = String(baselineDocNo ?? '').trim();
            const baselineMatch = baselineTrimmed.match(/^\d+\/(.+)$/);
            if (baselineMatch && baselineMatch[1]) {
                const num = parseInt(trimmed, 10);
                if (!isNaN(num) && num >= 0) {
                    const paddedSeq = String(num).padStart(3, '0');
                    return `${paddedSeq}/${baselineMatch[1]}`;
                }
            }
        }

        return trimmed;
    }

    function normalizePakaiNoInputValue() {
        const pakaiNoInput = document.getElementById('pakai_no');
        if (!pakaiNoInput || pakaiNoInput.readOnly || pakaiNoInput.disabled) return;
        const baselineNo = lastSystemSuggestedPakaiNo || window.originalPakaiNo || '';
        const normalized = normalizeDocNoSequence(pakaiNoInput.value, baselineNo);
        if (normalized !== pakaiNoInput.value) {
            pakaiNoInput.value = normalized;
        }
    }

    function parsePakaiNoParts(val) {
        if (!val) return null;
        const match = val.trim().match(/^(\d+)\/BPPB\/([A-Z0-9_-]+)\/(\d{1,2})\/(\d{2,4})$/i);
        if (match) {
            const rawYear = match[4];
            const year2 = rawYear.length === 4 ? rawYear.slice(-2) : rawYear.padStart(2, '0');
            return {
                seq: match[1],
                entity: match[2].toUpperCase(),
                month: match[3].padStart(2, '0'),
                year: year2,
            };
        }
        return null;
    }

    let lastSystemSuggestedPakaiNo = '';
    let previousMonthConfirmed = false;
    let refreshPakaiNoWarningUI = null;

    function initEditPakaiDateNumberSync() {
        const pakaiTglInput = document.getElementById('pakai_tgl');
        const pakaiNoInput = document.getElementById('pakai_no');
        const pakaiNoHelp = document.getElementById('pakai_no_help');
        const pakaiId = window.appConfig?.pakaiId || '';

        if (!pakaiTglInput || !pakaiNoInput) return;

        lastSystemSuggestedPakaiNo = pakaiNoInput.value.trim();
        let initialParts = parsePakaiNoParts(pakaiNoInput.value);
        let activeMonthYear = initialParts 
            ? `${initialParts.year}-${initialParts.month}` 
            : (pakaiTglInput.value ? pakaiTglInput.value.slice(2, 4) + '-' + pakaiTglInput.value.slice(5, 7) : '');

        window.resetPakaiNoToSuggested = function () {
            if (lastSystemSuggestedPakaiNo && pakaiNoInput) {
                pakaiNoInput.value = lastSystemSuggestedPakaiNo;
                checkAndRenderPakaiNoWarning();
            }
        };

        window.resetPakaiTglToToday = function () {
            if (pakaiTglInput) {
                const todayStr = window.originalPakaiTgl || (new Date().toISOString().slice(0, 10));
                pakaiTglInput.value = todayStr;
                pakaiTglInput.dispatchEvent(new Event('change', { bubbles: true }));
            }
        };

        function checkAndRenderPakaiNoWarning() {
            if (!pakaiNoHelp || !pakaiNoInput) return;

            const currentVal = pakaiNoInput.value.trim();
            const currentParts = parsePakaiNoParts(currentVal);
            const originalParts = parsePakaiNoParts(window.originalPakaiNo || '');
            const suggestedParts = parsePakaiNoParts(lastSystemSuggestedPakaiNo);
            const currentServerYM = window.currentServerYearMonth || (new Date().toISOString().slice(0, 7));

            const infoIconSvg = `<svg class="pk-no-help-icon" width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`;
            const checkIconSvg = `<svg class="pk-no-help-icon" width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`;
            const refreshIconSvg = `<svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>`;

            // Jika kosong
            if (!currentVal) {
                pakaiNoHelp.style.display = 'block';
                pakaiNoHelp.innerHTML = `<div class="pk-no-help-row pk-no-help-row--error">${infoIconSvg}<span class="pk-no-help-label">Nomor BPPB wajib diisi.</span></div>`;
                pakaiNoInput.style.borderColor = '#ef4444';
                pakaiNoInput.style.backgroundColor = '#fef2f2';
                return;
            }

            // 1. Cek apakah nomor urut depan diubah manual ATAU bulan berbeda
            if (currentParts && suggestedParts) {
                const isSeqChanged = (currentParts.seq !== suggestedParts.seq && (!originalParts || currentParts.seq !== originalParts.seq));
                const isDifferentMonth = (currentParts.year !== currentServerYM.slice(2, 4) || currentParts.month !== currentServerYM.slice(5, 7));
                const monthName = formatTanggalIndo(`20${currentParts.year}-${currentParts.month}`);
                const activeMonthName = formatTanggalIndo(currentServerYM);

                if (isSeqChanged && isDifferentMonth) {
                    pakaiNoHelp.style.display = 'block';
                    pakaiNoHelp.innerHTML = `
                        <div class="pk-no-help-row">
                            ${infoIconSvg}
                            <span class="pk-no-help-label">Manual: <span class="pk-no-help-code">${currentParts.seq}</span> <span class="pk-no-help-muted">|</span> Periode: <strong style="color:#0f172a;">${monthName}</strong></span>
                            <button type="button" class="pk-no-help-btn" onclick="window.resetPakaiNoToSuggested()" title="Kembalikan nomor urut ke rekomendasi sistem (${suggestedParts.seq})">${refreshIconSvg}<span>Pakai ${suggestedParts.seq}</span></button>
                            <button type="button" class="pk-no-help-btn" onclick="window.resetPakaiTglToToday()" title="Kembalikan tanggal ke hari ini (${activeMonthName})">${refreshIconSvg}<span>Reset Periode</span></button>
                        </div>
                    `;
                    pakaiNoInput.style.borderColor = '#94a3b8';
                    pakaiNoInput.style.backgroundColor = '#ffffff';
                    return;
                }

                if (isSeqChanged) {
                    pakaiNoHelp.style.display = 'block';
                    pakaiNoHelp.innerHTML = `
                        <div class="pk-no-help-row" title="Nomor urut depan diubah manual menjadi ${currentParts.seq} (Rekomendasi sistem: ${suggestedParts.seq}). Konfirmasi akan diminta saat menyimpan.">
                            ${infoIconSvg}
                            <span class="pk-no-help-label">Manual: <span class="pk-no-help-code">${currentParts.seq}</span> <span class="pk-no-help-muted">(Saran: <span class="pk-no-help-code">${suggestedParts.seq}</span>)</span></span>
                            <button type="button" class="pk-no-help-btn" onclick="window.resetPakaiNoToSuggested()" title="Kembalikan nomor urut ke rekomendasi sistem (${suggestedParts.seq})">${refreshIconSvg}<span>Pakai ${suggestedParts.seq}</span></button>
                        </div>
                    `;
                    pakaiNoInput.style.borderColor = '#94a3b8';
                    pakaiNoInput.style.backgroundColor = '#ffffff';
                    return;
                }

                if (isDifferentMonth) {
                    pakaiNoHelp.style.display = 'block';
                    pakaiNoHelp.innerHTML = `
                        <div class="pk-no-help-row" title="Dokumen dialokasikan untuk periode ${monthName} (Bulan aktif saat ini: ${activeMonthName})">
                            ${infoIconSvg}
                            <span class="pk-no-help-label">Periode: <strong style="color:#0f172a;">${monthName}</strong></span>
                            <button type="button" class="pk-no-help-btn" onclick="window.resetPakaiTglToToday()" title="Kembalikan tanggal ke hari ini (${activeMonthName})">${refreshIconSvg}<span>Reset Periode</span></button>
                        </div>
                    `;
                    pakaiNoInput.style.borderColor = '#94a3b8';
                    pakaiNoInput.style.backgroundColor = '#ffffff';
                    return;
                }
            } else if (currentVal !== lastSystemSuggestedPakaiNo && (!window.originalPakaiNo || currentVal !== window.originalPakaiNo)) {
                // Format manual non-standar
                pakaiNoHelp.style.display = 'block';
                pakaiNoHelp.innerHTML = `
                    <div class="pk-no-help-row pk-no-help-row--error" title="Format BPPB manual di luar standar sistem (Saran sistem: ${lastSystemSuggestedPakaiNo})">
                        ${infoIconSvg}
                        <span class="pk-no-help-label">Format Manual <span class="pk-no-help-muted">(Saran: <span class="pk-no-help-code">${lastSystemSuggestedPakaiNo}</span>)</span></span>
                        <button type="button" class="pk-no-help-btn" onclick="window.resetPakaiNoToSuggested()" title="Kembalikan ke format standar sistem">${refreshIconSvg}<span>Reset</span></button>
                    </div>
                `;
                pakaiNoInput.style.borderColor = '#ef4444';
                pakaiNoInput.style.backgroundColor = '#fef2f2';
                return;
            }

            // Normal / Sesuai saran sistem
            pakaiNoInput.style.borderColor = '';
            pakaiNoInput.style.backgroundColor = '#ffffff';
            if (lastSystemSuggestedPakaiNo) {
                const parts = parsePakaiNoParts(lastSystemSuggestedPakaiNo);
                const reason = parts ? `bulan ${parts.month} tahun 20${parts.year}` : 'otomatis';
                pakaiNoHelp.style.display = 'block';
                pakaiNoHelp.innerHTML = `
                    <div class="pk-no-help-row" title="Nomor BPPB disesuaikan otomatis (${reason}): ${lastSystemSuggestedPakaiNo}">
                        ${checkIconSvg}
                        <span class="pk-no-help-label">Otomatis sistem</span>
                    </div>
                `;
            }
        }

        function fetchAndApplyPakaiCode(targetDateStr, reasonText) {
            pakaiNoInput.style.opacity = '0.5';
            pakaiNoInput.style.pointerEvents = 'none';
            if (pakaiNoHelp) {
                pakaiNoHelp.style.display = 'block';
                pakaiNoHelp.innerHTML = `<span style="color:#0284c7;">Memeriksa urutan nomor BPPB untuk periode ${formatTanggalIndo(targetDateStr)}...</span>`;
            }

            fetch(`/ajax/generate-code?type=bppb&date=${encodeURIComponent(targetDateStr)}&exclude_id=${encodeURIComponent(pakaiId)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success' && data.code) {
                        pakaiNoInput.value = data.code;
                        lastSystemSuggestedPakaiNo = data.code;
                        const newParts = parsePakaiNoParts(data.code);
                        if (newParts) {
                            activeMonthYear = `${newParts.year}-${newParts.month}`;
                        }

                        // Visual highlight lembut
                        pakaiNoInput.style.background = '#f0fdf4';
                        setTimeout(() => {
                            checkAndRenderPakaiNoWarning();
                        }, 500);

                        checkAndRenderPakaiNoWarning();
                    }
                })
                .catch(err => {
                    console.error('Gagal generate nomor BPPB:', err);
                    if (pakaiNoHelp) {
                        pakaiNoHelp.style.display = 'block';
                        pakaiNoHelp.innerHTML = `<span style="color:#dc2626;">Gagal menyinkronkan nomor urut otomatis. Anda dapat mengetiknya secara manual.</span>`;
                    }
                })
                .finally(() => {
                    pakaiNoInput.style.opacity = '1';
                    pakaiNoInput.style.pointerEvents = 'auto';
                });
        }

        // 1. KETIKA TANGGAL PEMAKAIAN DIUBAH PENGGUNA (LANGSUNG LIVE)
        ['change', 'input'].forEach(evtName => {
            pakaiTglInput.addEventListener(evtName, function () {
                previousMonthConfirmed = false;
                const newDate = this.value;
                if (!newDate) return;

                const newYM = newDate.slice(2, 4) + '-' + newDate.slice(5, 7);
                if (newYM !== activeMonthYear) {
                    fetchAndApplyPakaiCode(newDate, `urutan bulan ${formatTanggalIndo(newDate)}`);
                } else {
                    checkAndRenderPakaiNoWarning();
                }
            });
        });

        // 2. KETIKA BULAN/TAHUN ATAU NOMOR DEPAN PADA INPUT NOMOR BPPB DIUBAH LANGSUNG
        let pakaiNoDebounceTimer = null;

        function handlePakaiNoInputSync() {
            const parts = parsePakaiNoParts(pakaiNoInput.value);
            if (parts) {
                const mNum = parseInt(parts.month, 10);
                if (!isNaN(mNum) && mNum >= 1 && mNum <= 12) {
                    const typedYM = `${parts.year}-${parts.month}`;
                    if (typedYM !== activeMonthYear) {
                        const targetDate = `20${parts.year}-${parts.month}-01`;
                        
                        if (pakaiTglInput.value) {
                            const currentDay = pakaiTglInput.value.slice(8, 10);
                            const safeDate = `20${parts.year}-${parts.month}-${currentDay}`;
                            const testD = new Date(safeDate);
                            pakaiTglInput.value = (!isNaN(testD.getTime())) ? safeDate : targetDate;
                        } else {
                            pakaiTglInput.value = targetDate;
                        }

                        fetchAndApplyPakaiCode(targetDate, `bulan ${parts.month} tahun 20${parts.year}`);
                        return;
                    }
                }
            }

            checkAndRenderPakaiNoWarning();
        }

        pakaiNoInput.addEventListener('input', function () {
            previousMonthConfirmed = false;
            checkAndRenderPakaiNoWarning();
            clearTimeout(pakaiNoDebounceTimer);
            pakaiNoDebounceTimer = setTimeout(handlePakaiNoInputSync, 300);
        });

        ['change', 'blur'].forEach(evtName => {
            pakaiNoInput.addEventListener(evtName, function () {
                previousMonthConfirmed = false;
                normalizePakaiNoInputValue();
                clearTimeout(pakaiNoDebounceTimer);
                handlePakaiNoInputSync();
            });
        });

        refreshPakaiNoWarningUI = checkAndRenderPakaiNoWarning;

        // Inisialisasi awal
        checkAndRenderPakaiNoWarning();
    }

    /**
     * =========================================================================
     * ANTI DOUBLE SUBMISSION & SCREEN LOCK LOADING STATE (EDIT)
     * =========================================================================
     */
    let isSubmitting = false;
    let submitSafetyTimeout = null;

    function setSubmittingState(isSubmittingNow, customText = 'Menyimpan Perubahan BPPB...') {
        isSubmitting = isSubmittingNow;

        const btnSubmit = document.getElementById('btnSubmitPemakaian');
        const btnConfirmPrev = document.getElementById('btnConfirmSubmitPreviousMonth');
        const allSubmitButtons = [btnSubmit, btnConfirmPrev].filter(Boolean);

        allSubmitButtons.forEach(btn => {
            btn.disabled = isSubmittingNow;
            if (isSubmittingNow) {
                if (!btn.dataset.originalHtml) {
                    btn.dataset.originalHtml = btn.innerHTML;
                }
                btn.classList.add('btn-is-submitting');
                btn.innerHTML = `
                    <svg class="submit-spinner-icon" width="18" height="18" fill="none" viewBox="0 0 24 24">
                        <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>${customText}</span>
                `;
            } else {
                if (btn.dataset.originalHtml) {
                    btn.innerHTML = btn.dataset.originalHtml;
                }
                btn.classList.remove('btn-is-submitting');
            }
        });

        // Overlay pelindung seluruh layar
        let overlay = document.getElementById('screenSubmissionLockOverlay');
        if (isSubmittingNow) {
            if (!overlay) {
                overlay = document.createElement('div');
                overlay.id = 'screenSubmissionLockOverlay';
                overlay.style.cssText = 'position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45); z-index: 100000; cursor: wait; display: flex; align-items: center; justify-content: center; backdrop-filter: blur(2px);';
                overlay.innerHTML = `
                    <div style="background: #ffffff; padding: 1.35rem 2rem; border-radius: 12px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); display: flex; align-items: center; gap: 1rem; border: 1.5px solid #059669; animation: slideDownFloatingWidget 0.2s ease-out;">
                        <div style="width: 32px; height: 32px; border: 3px solid #e2e8f0; border-top-color: #059669; border-radius: 50%; animation: mirasaSpin 0.8s linear infinite; flex-shrink: 0;"></div>
                        <div>
                            <strong style="color: #0f172a; font-size: 0.95rem; display: block;">Sedang Menyimpan Perubahan Data BPPB...</strong>
                            <span style="color: #64748b; font-size: 0.8rem;">Mohon tunggu, sistem sedang memperbarui dokumen &amp; alokasi stok. Jangan menutup jendela.</span>
                        </div>
                    </div>
                `;
                document.body.appendChild(overlay);
            } else {
                overlay.style.display = 'flex';
            }

            clearTimeout(submitSafetyTimeout);
            submitSafetyTimeout = setTimeout(() => {
                if (isSubmitting) {
                    setSubmittingState(false);
                    console.warn('Submission state reset due to timeout fallback.');
                }
            }, 20000);
        } else {
            clearTimeout(submitSafetyTimeout);
            if (overlay) {
                overlay.style.display = 'none';
            }
        }
    }

    function init() {
        if (EXISTING_DETAILS && EXISTING_DETAILS.length > 0) {
            EXISTING_DETAILS.forEach(it => {
                addExistingRow(it);
            });
        } else {
            addRow();
        }

        updateSidebarInfo();
        initSearchableSelect('tujuan_pemakaian', { placeholder: '-- Pilih Lini Produksi --' });
        initSearchableSelect('target_barang_jadi_id', { placeholder: '-- Pilih Target Produk FG --' });
        initSearchableSelect('bom_select', { placeholder: '-- Pilih Formula Resep Standar --', minDropdownWidth: 380 });
        initFloatingWidget();
        initEditPakaiDateNumberSync();

        const btnConfirmPrev = document.getElementById('btnConfirmSubmitPreviousMonth');
        if (btnConfirmPrev) {
            btnConfirmPrev.addEventListener('click', function () {
                if (isSubmitting) return;
                previousMonthConfirmed = true;
                closePreviousMonthModal();
                setSubmittingState(true, 'Menyimpan Perubahan BPPB...');
                const form = document.getElementById('pemakaianForm');
                if (form) {
                    form.submit();
                }
            });
        }

        document.getElementById('tujuan_pemakaian')?.addEventListener('change', updateSidebarInfo);
        document.getElementById('tujuan_pemakaian')?.addEventListener('input', updateSidebarInfo);
        document.getElementById('target_barang_jadi_id')?.addEventListener('change', () => {
            filterBomOptionsByContext({ autoSelectSingle: true });
        });
        (document.getElementById('bom_select') || document.getElementById('bom_id'))?.addEventListener('change', syncBomTargetUnitLabel);
        syncBomTargetUnitLabel();
        document.getElementById('gudang_tujuan_id')?.addEventListener('change', updateSidebarInfo);
        document.getElementById('gudang_id')?.addEventListener('change', onGudangChanged);

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                const modal = document.getElementById('modalConfirmClearRowsPemakaian');
                if (modal && modal.style.display === 'flex') {
                    closeConfirmClearRowsModal();
                }
            }
        });

        // Tangani bfcache (Back-Forward Cache): Jika pengguna menekan tombol "Back / Kembali" di browser
        window.addEventListener('pageshow', (event) => {
            setSubmittingState(false);
            previousMonthConfirmed = false;
        });

        const form = document.getElementById('pemakaianForm');
        if (form) {
            form.addEventListener('submit', function(e) {
                if (isSubmitting) {
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                }

                if (!validateFormBeforeSubmit()) {
                    e.preventDefault();
                    e.stopPropagation();
                    setSubmittingState(false);
                    return false;
                }

                setSubmittingState(true, 'Menyimpan Perubahan BPPB...');
            });
        }

        // Intersepsi langsung pada tombol Simpan (Save Button Integration)
        const btnSubmit = document.getElementById('btnSubmitPemakaian');
        if (btnSubmit) {
            btnSubmit.addEventListener('click', function(e) {
                if (isSubmitting) {
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                }
                if (!form) return;
                if (!form.checkValidity()) {
                    form.reportValidity();
                    return;
                }
                if (!validateFormBeforeSubmit()) {
                    e.preventDefault();
                    e.stopPropagation();
                    setSubmittingState(false);
                    return false;
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    window.pemakaianApp = {
        setRowCategory,
        setRowGradeFilter,
        addRow,
        removeRow,
        resetItemsTable,
        setBomGradeFilter,
        tarikBahanResepFifo,
        onBarangSelect,
        onBatchSelect,
        selectOldestBatchInRow,
        autoSplitFifoStrict,
        calcRow,
        calculateGrandTotal,
        autoSplitBatchForRow,
        splitSpecificRowFromModal,
        applyAutoSplitAllViolations,
        closeWarningStockLimitModal,
        closeWarningFifoModal,
        proceedOverrideFifo,
        closePreviousMonthModal,
        openConfirmClearRowsModal,
        closeConfirmClearRowsModal,
        executeClearAllRows,
    };

    window.setRowCategory = setRowCategory;
    window.setRowGradeFilter = setRowGradeFilter;
    window.addRow = addRow;
    window.removeRow = removeRow;
    window.resetItemsTable = resetItemsTable;
    window.setBomGradeFilter = setBomGradeFilter;
    window.tarikBahanResepFifo = tarikBahanResepFifo;
    window.onBarangSelect = onBarangSelect;
    window.onBatchSelect = onBatchSelect;
    window.selectOldestBatchInRow = selectOldestBatchInRow;
    window.autoSplitFifoStrict = autoSplitFifoStrict;
    window.calcRow = calcRow;
    window.autoSplitBatchForRow = autoSplitBatchForRow;
    window.splitSpecificRowFromModal = splitSpecificRowFromModal;
    window.applyAutoSplitAllViolations = applyAutoSplitAllViolations;
    window.closeWarningStockLimitModal = closeWarningStockLimitModal;
    window.closeWarningFifoModal = closeWarningFifoModal;
    window.proceedOverrideFifo = proceedOverrideFifo;
    window.closePreviousMonthModal = closePreviousMonthModal;
    window.openConfirmClearRowsModal = openConfirmClearRowsModal;
    window.closeConfirmClearRowsModal = closeConfirmClearRowsModal;
    window.executeClearAllRows = executeClearAllRows;

})();
