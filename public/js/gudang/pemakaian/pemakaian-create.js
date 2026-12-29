/**
 * public/js/gudang/pemakaian/pemakaian-create.js
 * Logika Frontend Pemakaian Bahan Baku & Penolong (BPPB) - ERP PT Mirasa
 */

(function () {
    'use strict';

    const BARANG_LIST = window.appConfig?.barangList || [];
    const IS_EDIT = Boolean(window.appConfig?.isEdit);
    const PAKAI_ID = window.appConfig?.pakaiId ? Number(window.appConfig.pakaiId) : 0;
    const EXISTING_ITEMS = Array.isArray(window.appConfig?.existingItems) ? window.appConfig.existingItems : [];
    const SKIP_DRAFT_RESTORE = Boolean(window.appConfig?.skipRestore) || IS_EDIT;
    let rowIndex = 0;
    let allowFifoOverride = false;

    function getNoticeSvgIcon(type) {
        if (type === 'success') {
            return '<svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink:0;margin-top:1px;" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>';
        }
        if (type === 'info') {
            return '<svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink:0;margin-top:1px;" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>';
        }
        return '<svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink:0;margin-top:1px;" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>';
    }

    function showFallbackToast(title, message, type = 'error', items = []) {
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

        const detailHtml = Array.isArray(items) && items.length > 0
            ? `<ul style="margin:6px 0 0 16px;padding:0;">${items.map(item => `<li>${escapeHtmlSafe(String(item))}</li>`).join('')}</ul>`
            : `<div>${escapeHtmlSafe(String(message || ''))}</div>`;

        toast.innerHTML = `<div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;">
            <div>
                <div style="font-weight:700;margin-bottom:2px;">${escapeHtmlSafe(String(title || 'Informasi'))}</div>
                ${detailHtml}
            </div>
            <button type="button" onclick="this.closest('#pkFallbackToast').style.display='none'" style="background:none;border:none;color:inherit;font-size:1rem;cursor:pointer;line-height:1;padding:0 2px;" aria-label="Tutup pemberitahuan">&times;</button>
        </div>`;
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
                globalBanner.className = 'pk-validation-banner';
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

        targetEl.className = `pk-validation-banner${resolvedType !== 'error' ? ' is-' + resolvedType : ''}`;
        targetEl.style.display = 'block';
        targetEl.style.background = '';
        targetEl.style.border = '';
        targetEl.style.color = '';
        targetEl.style.borderRadius = '';
        targetEl.style.padding = '';
        targetEl.innerHTML = `
            <div class="pk-validation-banner-head">
                <div class="pk-validation-banner-title">
                    ${getNoticeSvgIcon(resolvedType)}
                    <span>${escapeHtmlSafe(String(message)).replace(/\n/g, '<br>')}</span>
                </div>
                <button type="button" class="pk-validation-banner-close" onclick="this.closest('.pk-validation-banner').style.display='none'" aria-label="Tutup pemberitahuan">&times;</button>
            </div>
        `;
        targetEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function clearPemakaianNotice(targetEl = null) {
        const banner = targetEl || document.getElementById('pemakaianValidationBanner');
        if (banner) {
            banner.className = 'pk-validation-banner';
            banner.style.display = 'none';
            banner.innerHTML = '';
        }
    }

    function clearFieldError(element) {
        if (!element) return;
        element.classList.remove('is-invalid', 'pk-input-error');
        element.style.borderColor = '';
        element.style.boxShadow = '';

        if (element._comboboxInput) {
            element._comboboxInput.classList.remove('is-invalid', 'pk-input-error');
            element._comboboxInput.style.borderColor = '';
            element._comboboxInput.style.boxShadow = '';
        }

        const anchor = element.closest('.pk-combobox-wrap') || element;
        const next = anchor.nextElementSibling;
        if (next && (next.classList.contains('pk-field-error-msg') || next.classList.contains('field-error-text'))) {
            next.remove();
        }
    }

    function applyFieldError(element, message, attachClearListeners = true) {
        if (!element) return;
        element.classList.add('is-invalid', 'pk-input-error');
        if (element._comboboxInput) {
            element._comboboxInput.classList.add('is-invalid', 'pk-input-error');
        }

        const anchor = element.closest('.pk-combobox-wrap') || element;
        let msgEl = anchor.nextElementSibling;
        if (!msgEl || (!msgEl.classList.contains('pk-field-error-msg') && !msgEl.classList.contains('field-error-text'))) {
            msgEl = document.createElement('div');
            msgEl.className = 'pk-field-error-msg';
            anchor.insertAdjacentElement('afterend', msgEl);
        }
        msgEl.textContent = message;

        if (attachClearListeners) {
            const clearHandler = function () {
                clearFieldError(element);
                element.removeEventListener('input', clearHandler);
                element.removeEventListener('change', clearHandler);
            };
            element.addEventListener('input', clearHandler);
            element.addEventListener('change', clearHandler);
        }
    }

    function clearAllPemakaianValidationErrors() {
        clearPemakaianNotice();
        document.querySelectorAll('#pemakaianForm .is-invalid, #pemakaianForm .pk-input-error').forEach(el => {
            el.classList.remove('is-invalid', 'pk-input-error');
            el.style.borderColor = '';
            el.style.boxShadow = '';
        });
        document.querySelectorAll('#pemakaianForm .pk-field-error-msg, #pemakaianForm .field-error-text').forEach(el => el.remove());
    }

    function showPemakaianValidationErrorBanner(errors) {
        const banner = document.getElementById('pemakaianValidationBanner');
        if (banner) {
            banner.className = 'pk-validation-banner';
            banner.style.display = 'none';
            banner.innerHTML = '';
        }

        const title = 'Terdapat ' + errors.length + ' data yang belum lengkap:';
        if (typeof window.showErpToast === 'function') {
            window.showErpToast({
                type: 'error',
                title: title,
                items: errors,
                duration: 7000
            });
        } else {
            showFallbackToast(title, '', 'error', errors);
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

    // Helper: Mendapatkan gudang yang dipilih di toolbar atas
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
        if (typeof triggerAutoSave === 'function') {
            triggerAutoSave();
        }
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

    // Helper: Update badge sidebar / ringkasan dokumen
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
    window.updateSidebarInfo = updateSidebarInfo;

    function onGudangTujuanChanged(selectEl) {
        const opt = selectEl && selectEl.options ? selectEl.options[selectEl.selectedIndex] : null;
        const pabrik = (opt && opt.dataset && opt.dataset.pabrik) ? opt.dataset.pabrik : 'MFI';
        const elPabrik = document.getElementById('lokasi_pabrik');
        const prevPabrik = elPabrik ? elPabrik.value : '';
        if (elPabrik) {
            elPabrik.value = pabrik;
        }
        const curPakaiNo = (document.getElementById('pakai_no')?.value || '').toUpperCase();
        const needsCodeSync = opt && opt.value && (pabrik !== prevPabrik || !curPakaiNo.includes('/BPPB/' + pabrik.toUpperCase() + '/'));
        if (needsCodeSync && typeof window.onLokasiPabrikChanged === 'function') {
            window.onLokasiPabrikChanged(pabrik);
        }
        updateSidebarInfo();
    }
    window.onGudangTujuanChanged = onGudangTujuanChanged;

    // Event Handler saat gudang asal diubah
    function onGudangChanged() {
        updateSidebarInfo();
        document.querySelectorAll('#itemsBody tr').forEach(row => {
            const barangSelect = row.querySelector('.barang-select');
            if (barangSelect && barangSelect.value) {
                // Reset tombol filter grade ke "Semua"
                const group = row.querySelector('.grade-pill-group');
                if (group) {
                    group.querySelectorAll('.btn-chip').forEach(b => b.classList.remove('active'));
                    group.children[0]?.classList.add('active');
                }
                fetchBatchesForRow(row, barangSelect.value, '');
            }
        });
    }

    // Render options dropdown barang (dinamis: Produksi WIP vs Lini Packaging)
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

    // Filter pill kategori bahan (Bahan Baku / Penolong / Kemasan)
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

    // Nomor urut tabel
    function updateRowNumbers() {
        document.querySelectorAll('#itemsBody tr').forEach((row, idx) => {
            const numEl = row.querySelector('.row-num');
            if (numEl) numEl.innerText = idx + 1;
        });
    }

    // Navigasi keyboard ala Excel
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

    // Filter pill grade per baris (dinamis dari grade batch yang tersedia di database)
    function setRowGradeFilter(btn, grade) {
        const group = btn.closest('.grade-pill-group');
        if (group) {
            group.querySelectorAll('.btn-chip').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        }

        const row = btn.closest('tr');
        const barangSelect = row.querySelector('.barang-select');

        const curBatch = row.querySelector('.batch-select')?.value;
        if ((!row._allBatches || row._allBatches.length === 0) && barangSelect && barangSelect.value) {
            fetchBatchesForRow(row, barangSelect.value, grade, curBatch);
            return;
        }

        renderBatchOptionsInRow(row, grade, curBatch);
    }

    // Tambah baris baru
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
                <div class="cat-pill-group" style="display: flex; gap: 0.35rem; margin-bottom: 0.45rem; align-items: center; flex-wrap: nowrap;">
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
            <td style="padding: 0.65rem 0.65rem; vertical-align: top;">
                <div class="grade-pill-group" style="display: none; gap: 0.35rem; margin-bottom: 0.45rem; align-items: center; flex-wrap: wrap;"></div>
                <input type="hidden" name="items[${rowIndex}][grade_cd]" class="grade-input" value="">
                <input type="hidden" name="items[${rowIndex}][stok_id]" class="stok-id-input" value="">
                <select name="items[${rowIndex}][batch_no]" class="form-control batch-select" required onchange="window.pemakaianApp.onBatchSelect(this)">
                    <option value="">-- Pilih Barang Dulu --</option>
                </select>
                <div class="batch-info" style="font-size: 0.775rem; color: #059669; font-weight: 600; margin-top: 0.35rem;"></div>
            </td>
            <td class="col-sisa-stok" style="padding: 0.65rem 0.5rem; text-align: center; vertical-align: top;">
                <div class="sisa-box-wrapper" style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 8px; padding: 0.45rem 0.5rem; min-height: 68px; display: flex; flex-direction: column; justify-content: center; align-items: center; box-sizing: border-box;">
                    <span style="font-size: 0.7rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.03em;">Sisa di Gudang</span>
                    <div class="sisa-val" style="font-size: 1.35rem; font-weight: 800; color: #94a3b8; font-family: monospace; line-height: 1.2; margin: 2px 0;">-</div>
                    <div class="sisa-sub" style="font-size: 0.7rem; color: #94a3b8; font-weight: 600;">Pilih Batch</div>
                </div>
            </td>
            <td style="padding: 0.65rem 0.65rem; vertical-align: top;">
                <input type="number" step="0.0001" min="0.0001" name="items[${rowIndex}][qty_keluar]" class="form-control qty-input" placeholder="0" required oninput="window.pemakaianApp.calcRow(this)" style="font-size: 1.15rem; font-weight: 800; font-family: monospace; text-align: right; height: 42px;">
                <div class="qty-warning" style="margin-top: 0.35rem;"></div>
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
        triggerAutoSave();
        return tr;
    }

    // Hapus baris
    function removeRow(btn) {
        const tbody = document.getElementById('itemsBody');
        if (tbody.children.length > 1) {
            const tr = btn.closest('tr');
            tr?.querySelector('.barang-select')?._destroyCombobox?.();
            tr?.remove();
            updateRowNumbers();
            calculateGrandTotal();
            triggerAutoSave();
            // Pulihkan kuantitas batch yang dilepas ke baris lain
            syncBatchOptionsAcrossRows();
        } else {
            showPemakaianNotice('Minimal harus ada 1 item barang yang dikeluarkan.', 'warning');
        }
    }

    // Reset tabel & bersihkan draft tersimpan
    function resetItemsTable() {
        showPemakaianConfirm(
            'Reset Tabel Pemakaian',
            'Apakah Anda yakin ingin mengosongkan semua baris dan mereset draft input ini?',
            function () {
                clearFormDraft();
                clearPemakaianNotice();
                const tbody = document.getElementById('itemsBody');
                cleanupTableComboboxes(tbody);
                tbody.innerHTML = '';
                rowIndex = 0;
                addRow('');
                calculateGrandTotal();
                const feedback = document.getElementById('resepFeedback');
                if (feedback) feedback.style.display = 'none';
            },
            'Ya, Kosongkan'
        );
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
        clearFormDraft();
        clearPemakaianNotice();
        const tbody = document.getElementById('itemsBody');
        if (tbody) {
            cleanupTableComboboxes(tbody);
            tbody.innerHTML = '';
            rowIndex = 0;
            addRow('');
            calculateGrandTotal();
        }
        const feedback = document.getElementById('resepFeedback');
        if (feedback) feedback.style.display = 'none';
        closeConfirmClearRowsModal();
        const firstFocus = tbody?.querySelector('.pk-combobox-input') || tbody?.querySelector('.barang-select');
        if (firstFocus) firstFocus.focus();
    }

    // ═══════════════════════════════════════════════════════════════════════════
    // FITUR AUTO-SAVE & PULIHKAN DRAFT BROWSER (ANTI-HILANG SAAT REFRESH / F5)
    // DILENGKAPI KADALUARSA OTOMATIS JIKA PINDAH HALAMAN > 1 MENIT
    // ═══════════════════════════════════════════════════════════════════════════
    const DRAFT_STORAGE_KEY = 'erp_mirasa_pemakaian_create_draft';
    const DRAFT_MAX_AWAY_MS = 60 * 1000; // 1 Menit (60.000 ms) batas kadaluarsa saat berpindah halaman
    let autoSaveTimer = null;
    let draftHeartbeatTimer = null;
    let isDraftPurged = false;

    function touchDraftTimestamp() {
        if (isDraftPurged || IS_EDIT || SKIP_DRAFT_RESTORE) return;
        try {
            const raw = localStorage.getItem(DRAFT_STORAGE_KEY);
            if (!raw) return;
            const data = JSON.parse(raw);
            if (!data) return;
            data.last_active_timestamp = Date.now();
            localStorage.setItem(DRAFT_STORAGE_KEY, JSON.stringify(data));
        } catch (e) {
            // Abaikan kesalahan minor storage
        }
    }

    function startDraftHeartbeat() {
        if (IS_EDIT || SKIP_DRAFT_RESTORE) return;
        if (draftHeartbeatTimer) clearInterval(draftHeartbeatTimer);
        // Perbarui timestamp keaktifan setiap 5 detik selama pengguna tetap di halaman form
        draftHeartbeatTimer = setInterval(() => {
            touchDraftTimestamp();
        }, 5000);
    }

    function stopDraftHeartbeat() {
        if (draftHeartbeatTimer) {
            clearInterval(draftHeartbeatTimer);
            draftHeartbeatTimer = null;
        }
    }

    // Rekam timestamp saat pengguna meninggalkan halaman (pindah URL / navigasi keluar)
    window.addEventListener('beforeunload', () => {
        touchDraftTimestamp();
    });

    // Hentikan heartbeat saat tab diminimalkan atau disembunyikan agar timer kadaluarsa berjalan presisi
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            touchDraftTimestamp();
            stopDraftHeartbeat();
        } else {
            touchDraftTimestamp();
            startDraftHeartbeat();
        }
    });

    function triggerAutoSave() {
        if (isDraftPurged || IS_EDIT || SKIP_DRAFT_RESTORE) return;
        if (autoSaveTimer) clearTimeout(autoSaveTimer);
        autoSaveTimer = setTimeout(() => {
            saveFormDraft();
        }, 350);
    }

    function saveFormDraft() {
        if (isDraftPurged || IS_EDIT || SKIP_DRAFT_RESTORE) return;
        try {
            const rows = [];
            document.querySelectorAll('#itemsBody tr').forEach(tr => {
                const barangSelect = tr.querySelector('.barang-select');
                const barangId = barangSelect?.value || '';
                const activeCatBtn = tr.querySelector('.cat-pill-group .btn-chip.active');
                let cat = '';
                if (activeCatBtn) {
                    if (activeCatBtn.textContent.includes('Bahan Baku')) cat = 'BAHAN_BAKU';
                    else if (activeCatBtn.textContent.includes('Bumbu')) cat = 'BAHAN_PENOLONG';
                    else if (activeCatBtn.textContent.includes('Kemasan')) cat = 'KEMASAN';
                }
                const gradeCd = tr.querySelector('.grade-input')?.value || 'A';
                const batchSelect = tr.querySelector('.batch-select');
                const batchNo = batchSelect?.value || '';
                const stokId = tr.querySelector('.stok-id-input')?.value || '';
                const qty = tr.querySelector('.qty-input')?.value || '';
                const harga = tr.querySelector('.harga-input')?.value || 0;
                const satuan = tr.querySelector('.row-satuan')?.textContent.trim() || '-';
                const allBatches = tr._allBatches || [];

                if (barangId || qty || batchNo) {
                    rows.push({
                        barang_id: barangId,
                        kategori: cat,
                        grade_cd: gradeCd,
                        batch_no: batchNo,
                        stok_id: stokId,
                        qty_keluar: qty,
                        harga_satuan: harga,
                        satuan_nm: satuan,
                        all_batches: allBatches
                    });
                }
            });

            const gdgVal = document.getElementById('gudang_id')?.value || '';
            const gdgTujuanVal = document.getElementById('gudang_tujuan_id')?.value || '';
            const tglVal = document.getElementById('pakai_tgl')?.value || '';
            const tujuanVal = document.getElementById('tujuan_pemakaian')?.value || '';
            const targetFgVal = document.getElementById('target_barang_jadi_id')?.value || '';
            const catVal = document.getElementById('catatan_txt')?.value || '';
            const bomVal = (document.getElementById('bom_select') || document.getElementById('bom_id'))?.value || '';
            const targetVal = document.getElementById('target_produksi_qty')?.value || '100';
            const filterVal = document.getElementById('bom_grade_filter')?.value || '';

            const now = Date.now();
            const data = {
                gudang_id: gdgVal,
                gudang_tujuan_id: gdgTujuanVal,
                pakai_tgl: tglVal,
                tujuan_pemakaian: tujuanVal,
                target_barang_jadi_id: targetFgVal,
                catatan_txt: catVal,
                bom_id: bomVal,
                target_produksi_qty: targetVal,
                bom_grade_filter: filterVal,
                items: rows,
                saved_at: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }),
                saved_timestamp: now,
                last_active_timestamp: now
            };

            // Simpan hanya jika pengguna sudah mengisi data
            if (rows.length > 0 || catVal || gdgTujuanVal || (tujuanVal && tujuanVal !== 'PRODUKSI BERKO')) {
                localStorage.setItem(DRAFT_STORAGE_KEY, JSON.stringify(data));
                updateDraftNoticeIndicator(true, false, data.saved_at);
            }
        } catch (e) {
            console.warn('Gagal menyimpan draft otomatis ke localStorage:', e);
        }
    }

    function clearFormDraft() {
        try {
            isDraftPurged = true;
            if (autoSaveTimer) {
                clearTimeout(autoSaveTimer);
                autoSaveTimer = null;
            }
            localStorage.removeItem(DRAFT_STORAGE_KEY);
            updateDraftNoticeIndicator(false);
        } catch (e) {
            console.warn('Gagal membersihkan draft localStorage:', e);
        }
    }

    function clearAndResetDraft() {
        clearFormDraft();
        // Bersihkan state dan muat ulang halaman bersih
        window.location.href = window.location.pathname;
    }

    function updateDraftNoticeIndicator(visible, isRestored = false, timeStr = '') {
        const badge = document.getElementById('draftAutoSaveBadge');
        const text = document.getElementById('draftAutoSaveText');
        if (!badge || !text) return;

        if (visible) {
            badge.style.display = 'flex';
            if (isRestored) {
                text.innerHTML = `<strong>Data input sebelumnya dipulihkan otomatis dari browser.</strong> Layar aman saat refresh (otomatis dibersihkan jika pindah halaman lain > 1 menit).`;
                badge.style.background = '#ecfdf5';
                badge.style.borderColor = '#a7f3d0';
                badge.style.color = '#065f46';
            } else {
                const atText = timeStr ? ` (pukul ${timeStr})` : '';
                text.innerHTML = `<strong>Draft tersimpan otomatis di browser${atText}.</strong> Aman saat refresh layar (otomatis dibersihkan jika pindah halaman lain > 1 menit).`;
                badge.style.background = '#f0f9ff';
                badge.style.borderColor = '#bae6fd';
                badge.style.color = '#0369a1';
            }
        } else {
            badge.style.display = 'none';
        }
    }

    function restoreFormDraft() {
        if (SKIP_DRAFT_RESTORE) return false;
        try {
            const raw = localStorage.getItem(DRAFT_STORAGE_KEY);
            if (!raw) return false;
            const data = JSON.parse(raw);
            if (!data) return false;

            // Validasi kadaluarsa saat berpindah halaman:
            // Jika pengguna meninggalkan halaman form pemakaian lebih dari 1 menit (60 detik),
            // maka draft dibersihkan agar form kembali kosong saat dibuka ulang.
            const now = Date.now();
            const lastActive = data.last_active_timestamp || data.saved_timestamp || 0;
            const awayDuration = now - lastActive;

            if (lastActive > 0 && awayDuration > DRAFT_MAX_AWAY_MS) {
                console.info(`Draft form pemakaian otomatis kadaluarsa (ditinggal ${Math.round(awayDuration / 1000)}s di halaman lain). Membersihkan form...`);
                clearFormDraft();
                return false;
            }
            if (!data) return false;

            const items = data.items || [];
            if (items.length === 0 && !data.catatan_txt && !data.tujuan_pemakaian) {
                return false;
            }

            // Restore field header
            if (data.gudang_id) {
                const gdg = document.getElementById('gudang_id');
                if (gdg) gdg.value = data.gudang_id;
            }
            if (data.gudang_tujuan_id) {
                const gdgTujuan = document.getElementById('gudang_tujuan_id');
                if (gdgTujuan) gdgTujuan.value = data.gudang_tujuan_id;
            }
            if (data.pakai_tgl) {
                const tgl = document.getElementById('pakai_tgl');
                if (tgl) tgl.value = data.pakai_tgl;
            }
            if (data.tujuan_pemakaian) {
                const tujuan = document.getElementById('tujuan_pemakaian');
                if (tujuan) tujuan.value = data.tujuan_pemakaian;
            }
            if (data.target_barang_jadi_id) {
                const targetFg = document.getElementById('target_barang_jadi_id');
                if (targetFg) targetFg.value = data.target_barang_jadi_id;
            }
            if (data.catatan_txt) {
                const cat = document.getElementById('catatan_txt');
                if (cat) cat.value = data.catatan_txt;
            }
            if (data.bom_id) {
                const bom = document.getElementById('bom_select') || document.getElementById('bom_id');
                if (bom) bom.value = data.bom_id;
            }
            if (data.target_produksi_qty) {
                const tgt = document.getElementById('target_produksi_qty');
                if (tgt) tgt.value = data.target_produksi_qty;
            }
            if (data.bom_grade_filter !== undefined) {
                const filterInput = document.getElementById('bom_grade_filter');
                if (filterInput) filterInput.value = data.bom_grade_filter;
                const btnAll = document.getElementById('btnBomGradeAll');
                const btnA = document.getElementById('btnBomGradeA');
                const btnB = document.getElementById('btnBomGradeB');
                [btnAll, btnA, btnB].forEach(b => b?.classList.remove('active'));
                if (data.bom_grade_filter === 'A' && btnA) btnA.classList.add('active');
                else if (data.bom_grade_filter === 'B' && btnB) btnB.classList.add('active');
                else if (btnAll) btnAll.classList.add('active');
            }

            // Restore rincian baris barang
            const tbody = document.getElementById('itemsBody');
            cleanupTableComboboxes(tbody);
            tbody.innerHTML = '';
            rowIndex = 0;

            if (items.length > 0) {
                items.forEach(it => {
                    addRowWithRestoredData(it);
                });
            } else {
                addRow();
            }

            calculateGrandTotal();
            updateSidebarInfo();
            updateDraftNoticeIndicator(true, true);
            return true;
        } catch (e) {
            console.error('Error saat memulihkan draft form pemakaian:', e);
            return false;
        }
    }

    // Tambah baris dari data yang dipulihkan dari localStorage
    function addRowWithRestoredData(item) {
        const tbody = document.getElementById('itemsBody');
        const tr = document.createElement('tr');
        tr.id = `row-${rowIndex}`;

        const itemObj = BARANG_LIST.find(b => parseInt(b.barang_id) === parseInt(item.barang_id));
        const itemCat = item.kategori || itemObj?.kategori_kelompok || '';
        const barangOptions = renderBarangOptions(item.barang_id, itemCat);

        tr._allBatches = item.all_batches || [];
        const curGrade = (item.grade_cd || 'A').toUpperCase();

        let batchesToShow = tr._allBatches;
        if (curGrade === 'A' || curGrade === 'B') {
            const gradeFiltered = batchesToShow.filter(b => (b.grade_cd || 'A').toUpperCase() === curGrade);
            if (gradeFiltered.length > 0) batchesToShow = gradeFiltered;
        }

        let batchOptions = '';
        if (batchesToShow.length === 0) {
            if (item.batch_no) {
                const exMeta = resolveGradeMeta(curGrade);
                batchOptions = `<option value="${escapeHtmlGrade(item.batch_no)}" data-grade="${escapeHtmlGrade(exMeta.code)}" data-grade-label="${escapeHtmlGrade(exMeta.label)}" data-grade-tone="${exMeta.tone}" selected>${escapeHtmlGrade(item.batch_no)} &middot; [${escapeHtmlGrade(exMeta.label)}]</option>`;
            } else {
                batchOptions = '<option value="">-- Pilih Barang Dulu --</option>';
            }
        } else {
            let firstAvailInBomRow = false;
            batchesToShow.forEach(b => {
                const sisaFisik = parseFloat(b.sisa_qty || 0);
                const sisaBebas = (b.sisa_bebas !== undefined) ? parseFloat(b.sisa_bebas) : sisaFisik;
                const draftQty = parseFloat(b.draft_qty || 0);
                const draftDocs = Array.isArray(b.draft_doc_nos) ? b.draft_doc_nos.join(', ') : (b.draft_doc_nos || '');
                const isFullyBooked = b.is_fully_booked || (sisaBebas <= 0.0001 && draftQty > 0);

                let isFifoTop = false;
                if (!isFullyBooked && sisaBebas > 0.0001 && !firstAvailInBomRow) {
                    isFifoTop = true;
                    firstAvailInBomRow = true;
                }

                const isSelected = (b.batch_no === item.batch_no && resolveGradeMeta(b.grade_cd, b.grade_label, b.grade_tone).code === resolveGradeMeta(curGrade).code) ? 'selected' : '';
                const prefix = isFifoTop ? '[FIFO Tertua] ' : '';
                const gMeta = resolveGradeMeta(b.grade_cd, b.grade_label, b.grade_tone);
                const gCd = gMeta.code;
                const gradeBadge = gMeta.label;
                const expInfo = b.expired_tgl ? ` | Exp: ${b.expired_tgl}` : '';
                const tglTerima = b.tgl_terima ? ` | Masuk: ${b.tgl_terima}` : '';

                let labelText = '';
                if (draftQty > 0) {
                    if (isFullyBooked) {
                        labelText = `[HABIS DIBOOKING DRAFT] ${b.batch_no} &middot; [${gradeBadge}] (Sisa Bebas: 0 | Fisik: ${sisaFisik.toLocaleString('id-ID')} | ${draftQty.toLocaleString('id-ID')} di Draft [${draftDocs}])`;
                    } else {
                        labelText = `[DRAFT ALLOCATED] ${prefix}${b.batch_no} &middot; [${gradeBadge}] Sisa Bebas: ${sisaBebas.toLocaleString('id-ID')} (Fisik: ${sisaFisik.toLocaleString('id-ID')} | ${draftQty.toLocaleString('id-ID')} di Draft [${draftDocs}])`;
                    }
                } else {
                    labelText = `${prefix}${b.batch_no} &middot; [${gradeBadge}] (Sisa: ${sisaFisik.toLocaleString('id-ID')})${tglTerima}${expInfo}`;
                }

                const disabledAttr = (isFullyBooked && sisaBebas <= 0.0001) ? 'disabled style="color: #94a3b8; background: #f8fafc;"' : '';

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
                    ${disabledAttr}
                    ${isSelected}>
                    ${labelText}
                </option>`;
            });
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
                <input type="hidden" name="items[${rowIndex}][grade_cd]" class="grade-input" value="${escapeHtmlGrade(resolveGradeMeta(curGrade).code)}">
                <input type="hidden" name="items[${rowIndex}][stok_id]" class="stok-id-input" value="${item.stok_id || ''}">
                <select name="items[${rowIndex}][batch_no]" class="form-control batch-select" required onchange="window.pemakaianApp.onBatchSelect(this)">
                    ${batchOptions}
                </select>
                <div class="batch-info" style="font-size: 0.775rem; color: #059669; font-weight: 600; margin-top: 0.35rem;"></div>
            </td>
            <td class="col-sisa-stok" style="padding: 0.65rem 0.5rem; text-align: center; vertical-align: top;">
                <div class="sisa-box-wrapper" style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 8px; padding: 0.45rem 0.5rem; min-height: 68px; display: flex; flex-direction: column; justify-content: center; align-items: center; box-sizing: border-box;">
                    <span style="font-size: 0.7rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.03em;">Sisa di Gudang</span>
                    <div class="sisa-val" style="font-size: 1.35rem; font-weight: 800; color: #94a3b8; font-family: monospace; line-height: 1.2; margin: 2px 0;">-</div>
                    <div class="sisa-sub" style="font-size: 0.7rem; color: #94a3b8; font-weight: 600;">Memuat Batch...</div>
                </div>
            </td>
            <td style="padding: 0.65rem 0.65rem; vertical-align: top;">
                <input type="number" step="0.0001" min="0.0001" name="items[${rowIndex}][qty_keluar]" class="form-control qty-input" value="${item.qty_keluar || ''}" placeholder="0" required oninput="window.pemakaianApp.calcRow(this)" style="font-size: 1.15rem; font-weight: 800; font-family: monospace; text-align: right; height: 42px;">
                <div class="qty-warning" style="margin-top: 0.35rem;"></div>
            </td>
            <td style="text-align: center; padding: 0.65rem 0.65rem;">
                <span class="row-satuan" style="font-weight: 800; color: #334155; font-size: 0.95rem;">${item.satuan_nm || itemObj?.satuan_dasar?.satuan_nm || '-'}</span>
                <input type="hidden" name="items[${rowIndex}][harga_satuan]" class="harga-input" value="${item.harga_satuan || 0}">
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

        if (item.barang_id) {
            // Selalu tarik ketersediaan batch fisik & status komitmen draft secara live dari server
            fetchBatchesForRow(tr, item.barang_id, curGrade, item.batch_no);
        } else if (item.batch_no) {
            calcRow(tr.querySelector('.qty-input'));
        }
    }

    // Tambah baris dari hasil alokasi resep (BOM)
    function addRowFromAllocation(item) {
        const tbody = document.getElementById('itemsBody');
        const tr = document.createElement('tr');
        tr.id = `row-${rowIndex}`;

        const itemObj = BARANG_LIST.find(b => parseInt(b.barang_id) === parseInt(item.barang_id));
        const itemCat = itemObj?.kategori_kelompok || '';
        const barangOptions = renderBarangOptions(item.barang_id, itemCat);

        tr._allBatches = item.all_batches || [];

        const curGrade = (item.grade_cd || 'A').toUpperCase();

        // Saring batch sesuai grade item jika ada (misal Grade A hanya tampil Grade A)
        let batchesToShow = item.all_batches || [];
        if (curGrade === 'A' || curGrade === 'B') {
            const gradeFiltered = batchesToShow.filter(b => (b.grade_cd || 'A').toUpperCase() === curGrade);
            if (gradeFiltered.length > 0) {
                batchesToShow = gradeFiltered;
            }
        }

        let batchOptions = '';
        if (batchesToShow.length === 0) {
            batchOptions = '<option value="">(Stok Fisik Habis di Gudang ini)</option>';
        } else {
            let firstAvailInBomRow = false;
            batchesToShow.forEach(b => {
                const sisaFisik = parseFloat(b.sisa_qty || 0);
                const sisaBebas = (b.sisa_bebas !== undefined) ? parseFloat(b.sisa_bebas) : sisaFisik;
                const draftQty = parseFloat(b.draft_qty || 0);
                const draftDocs = Array.isArray(b.draft_doc_nos) ? b.draft_doc_nos.join(', ') : (b.draft_doc_nos || '');
                const isFullyBooked = b.is_fully_booked || (sisaBebas <= 0.0001 && draftQty > 0);

                let isFifoTop = false;
                if (!isFullyBooked && sisaBebas > 0.0001 && !firstAvailInBomRow) {
                    isFifoTop = true;
                    firstAvailInBomRow = true;
                }

                const isSelected = (b.batch_no === item.batch_no && resolveGradeMeta(b.grade_cd, b.grade_label, b.grade_tone).code === resolveGradeMeta(curGrade).code) ? 'selected' : '';
                const prefix = isFifoTop ? '[FIFO Tertua] ' : '';
                const gMeta = resolveGradeMeta(b.grade_cd, b.grade_label, b.grade_tone);
                const gCd = gMeta.code;
                const gradeBadge = gMeta.label;
                const expInfo = b.expired_tgl ? ` | Exp: ${b.expired_tgl}` : '';
                const tglTerima = b.tgl_terima ? ` | Masuk: ${b.tgl_terima}` : '';

                let labelText = '';
                if (draftQty > 0) {
                    if (isFullyBooked) {
                        labelText = `[HABIS DIBOOKING DRAFT] ${b.batch_no} &middot; [${gradeBadge}] (Sisa Bebas: 0 | Fisik: ${sisaFisik.toLocaleString('id-ID')} | ${draftQty.toLocaleString('id-ID')} di Draft [${draftDocs}])`;
                    } else {
                        labelText = `[DRAFT ALLOCATED] ${prefix}${b.batch_no} &middot; [${gradeBadge}] Sisa Bebas: ${sisaBebas.toLocaleString('id-ID')} (Fisik: ${sisaFisik.toLocaleString('id-ID')} | ${draftQty.toLocaleString('id-ID')} di Draft [${draftDocs}])`;
                    }
                } else {
                    labelText = `${prefix}${b.batch_no} &middot; [${gradeBadge}] (Sisa: ${sisaFisik.toLocaleString('id-ID')})${tglTerima}${expInfo}`;
                }

                const disabledAttr = (isFullyBooked && sisaBebas <= 0.0001) ? 'disabled style="color: #94a3b8; background: #f8fafc;"' : '';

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
                    ${disabledAttr}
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
            <td class="col-sisa-stok" style="padding: 0.65rem 0.5rem; text-align: center; vertical-align: top;">
                <div class="sisa-box-wrapper" style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 8px; padding: 0.45rem 0.5rem; min-height: 68px; display: flex; flex-direction: column; justify-content: center; align-items: center; box-sizing: border-box;">
                    <span style="font-size: 0.7rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.03em;">Sisa di Gudang</span>
                    <div class="sisa-val" style="font-size: 1.35rem; font-weight: 800; color: #94a3b8; font-family: monospace; line-height: 1.2; margin: 2px 0;">-</div>
                    <div class="sisa-sub" style="font-size: 0.7rem; color: #94a3b8; font-weight: 600;">Memuat Batch...</div>
                </div>
            </td>
            <td style="padding: 0.65rem 0.65rem; vertical-align: top;">
                <input type="number" step="0.0001" min="0.0001" name="items[${rowIndex}][qty_keluar]" class="form-control qty-input" value="${item.qty_keluar}" placeholder="0" required oninput="window.pemakaianApp.calcRow(this)" style="font-size: 1.15rem; font-weight: 800; font-family: monospace; text-align: right; height: 42px;">
                <div class="qty-warning" style="margin-top: 0.35rem;"></div>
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

    // Filter pill grade BOM (Resep)
    function setBomGradeFilter(btn, grade) {
        const group = btn.closest('.grade-pill-group') || document.getElementById('bomGradePillGroup');
        if (group) {
            group.querySelectorAll('.btn-chip').forEach(b => b.classList.remove('active'));
        }
        btn.classList.add('active');
        const input = document.getElementById('bom_grade_filter');
        if (input) input.value = grade;
    }

    // Tarik alokasi bahan resep FIFO (BOM)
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
        const excludeParam = PAKAI_ID > 0 ? `&exclude_pakai_id=${encodeURIComponent(PAKAI_ID)}` : '';
        const url = `${baseUrl}?gudang_id=${encodeURIComponent(gudangId)}&bom_id=${encodeURIComponent(bomId)}&target_qty=${encodeURIComponent(targetQty)}&grade_filter=${encodeURIComponent(gradeFilter)}${excludeParam}`;

        fetch(url)
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(res => {
                if (btn) btn.disabled = false;
                if (btnText) btnText.innerHTML = 'Muat Batch FIFO Tertua';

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
                    triggerAutoSave();

                    let gradeBadgeHeader = '';
                    if (data.grade_filter === 'A') {
                        gradeBadgeHeader = `<span style="background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; padding: 2px 7px; border-radius: 4px; font-weight: 700; font-size: 0.75rem; margin-left: 0.4rem;">Khusus Grade A</span>`;
                    } else if (data.grade_filter === 'B') {
                        gradeBadgeHeader = `<span style="background: #fffbeb; color: #b45309; border: 1px solid #fde68a; padding: 2px 7px; border-radius: 4px; font-weight: 700; font-size: 0.75rem; margin-left: 0.4rem;">Khusus Grade B</span>`;
                    } else {
                        gradeBadgeHeader = `<span style="background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; padding: 2px 7px; border-radius: 4px; font-weight: 700; font-size: 0.75rem; margin-left: 0.4rem;">Campur / FIFO Bebas</span>`;
                    }

                    if (feedback) {
                        feedback.style.display = 'block';
                        if (data.is_lengkap) {
                            feedback.innerHTML = `
                                <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 6px; padding: 0.75rem 1rem; color: #065f46; display: flex; align-items: flex-start; gap: 0.65rem;">
                                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink: 0; color: #059669; margin-top: 2px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <div>
                                        <strong style="display: inline-flex; align-items: center; font-size: 0.875rem;">
                                            Alokasi Batch Tertua (FIFO) Berhasil Dimuat: ${gradeBadgeHeader}
                                        </strong>
                                        <span style="font-size: 0.8rem; line-height: 1.4; display: block; margin-top: 0.2rem;">
                                            Total <strong>${items.length} baris bahan</strong> telah dialokasikan otomatis untuk target <strong>${targetQty} ${data.satuan_target}</strong>.
                                            Operator gudang dapat memeriksa dan menyesuaikan angka timbangan aktual jika terdapat deviasi sebelum klik simpan.
                                        </span>
                                    </div>
                                </div>
                            `;
                        } else {
                            const peringatanItems = (data.peringatan || []).map(p => `<li>${p}</li>`).join('');
                            let switchCampurBtnHtml = '';
                            if (data.can_switch_to_campur && data.defisit_info) {
                                switchCampurBtnHtml = `
                                    <div style="margin-top: 0.75rem; padding-top: 0.65rem; border-top: 1px dashed #fde68a; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
                                        <span style="font-size: 0.8rem; font-weight: 600; color: #92400e;">
                                            Tersedia saldo fisik ${data.defisit_info.other_grade_label} sebanyak ${parseFloat(data.defisit_info.other_stock).toLocaleString('id-ID')} ${data.defisit_info.satuan_nm}!
                                        </span>
                                        <button type="button" onclick="window.pemakaianApp.switchBomGradeToCampurAndReload()" class="btn btn-warning btn-sm" style="background: #d97706; border-color: #d97706; color: #ffffff; font-weight: 700; font-size: 0.775rem; border-radius: 6px; padding: 0.35rem 0.75rem; display: inline-flex; align-items: center; gap: 0.35rem; box-shadow: 0 1px 2px rgba(217,119,6,0.25);">
                                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                            <span>Beralih ke Campur (Penuhi dari Grade Lain)</span>
                                        </button>
                                    </div>
                                `;
                            }

                            feedback.innerHTML = `
                                <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 6px; padding: 0.75rem 1rem; color: #92400e;">
                                    <div style="display: flex; align-items: flex-start; gap: 0.65rem; margin-bottom: 0.35rem;">
                                        <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink: 0; color: #d97706; margin-top: 2px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <div>
                                            <strong style="display: inline-flex; align-items: center; font-size: 0.875rem;">
                                                Perhatian: Ada Bahan Fisik yang Kurang di Gudang Ini ${gradeBadgeHeader}
                                            </strong>
                                            <span style="font-size: 0.8rem; display: block; margin-top: 0.2rem;">
                                                Sistem berhasil memuat batch yang tersedia, namun beberapa item tidak mencukupi untuk memenuhi seluruh kebutuhan resep (${targetQty} ${data.satuan_target}):
                                            </span>
                                        </div>
                                    </div>
                                    <ul style="margin: 0.35rem 0 0 1.75rem; font-size: 0.8rem; padding: 0; line-height: 1.5;">
                                        ${peringatanItems}
                                    </ul>
                                    ${switchCampurBtnHtml}
                                </div>
                            `;

                            if (data.can_switch_to_campur && data.defisit_info) {
                                openWarningGradeShortageModal(data);
                            }
                        }
                    }

                    document.getElementById('itemsTable')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                } else {
                    showPemakaianNotice('Gagal: ' + res.message, 'error', document.getElementById('resepFeedback'));
                }
            })
            .catch(err => {
                console.error(err);
                if (btn) btn.disabled = false;
                if (btnText) btnText.innerHTML = 'Muat Batch FIFO Tertua';
                showPemakaianNotice('Terjadi kesalahan koneksi saat menghitung alokasi resep.', 'error', document.getElementById('resepFeedback'));
            });
    }

    // Handler saat barang dipilih di dropdown tabel
    function onBarangSelect(selectEl) {
        const row = selectEl.closest('tr');
        const selectedOpt = selectEl.selectedOptions[0];
        const barangId = selectEl.value;
        const satuan = selectedOpt ? selectedOpt.getAttribute('data-satuan') : '';
        const defaultHarga = selectedOpt ? parseFloat(selectedOpt.getAttribute('data-harga') || 0) : 0;

        const satuanEl = row.querySelector('.row-satuan');
        if (satuanEl) satuanEl.textContent = satuan || '-';

        const hargaInput = row.querySelector('.harga-input');
        if (defaultHarga > 0) {
            hargaInput.value = defaultHarga;
        }

        if (barangId) {
            updateSisaStokCell(row, null);
            // Reset tombol filter grade ke "Semua" agar memuat seluruh batch secara default
            const group = row.querySelector('.grade-pill-group');
            if (group) {
                group.querySelectorAll('.btn-chip').forEach(b => b.classList.remove('active'));
                group.children[0]?.classList.add('active');
            }
            fetchBatchesForRow(row, barangId, '');
        } else {
            const batchSelect = row.querySelector('.batch-select');
            batchSelect.innerHTML = '<option value="">-- Pilih Barang Dulu --</option>';
            if (row.querySelector('.batch-info')) row.querySelector('.batch-info').textContent = '';
            row._allBatches = [];
            if (satuanEl) satuanEl.textContent = '-';
            updateSisaStokCell(row, null);
        }

        calcRow(selectEl);
        if (!isSyncingOtherRows) {
            syncBatchOptionsAcrossRows(row);
        }
    }

    let isSyncingOtherRows = false;
    // Sinkronisasi opsi batch ke baris-baris lain saat ada kuantitas yang diambil atau batch yang diubah
    function syncBatchOptionsAcrossRows(triggerRow = null) {
        if (isSyncingOtherRows) return;
        isSyncingOtherRows = true;
        try {
            const rows = document.querySelectorAll('#itemsBody tr');
            rows.forEach(r => {
                if (r !== triggerRow) {
                    const barangId = r.querySelector('.barang-select')?.value;
                    const batchSelect = r.querySelector('.batch-select');
                    const curBatch = batchSelect?.value;
                    const curGrade = (r.querySelector('.grade-input')?.value || 'A').toUpperCase();

                    if (barangId && r._allBatches && r._allBatches.length > 0) {
                        renderBatchOptionsInRow(r, curGrade, curBatch);
                    }
                }
            });
        } finally {
            isSyncingOtherRows = false;
        }
    }

    // Render options batch ke select row
    function renderBatchOptionsInRow(row, gradeFilter = '', preferredBatchNo = null) {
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

        // Hitung kuantitas batch yang sudah dipakai di baris-baris lain dalam form ini (khusus barang yang sama)
        const usedQtyByOtherRows = {};
        const usedDetailByOtherRows = {};
        const rowBarangId = row.querySelector('.barang-select')?.value || '';
        document.querySelectorAll('#itemsBody tr').forEach(r => {
            if (r !== row) {
                const barVal = r.querySelector('.barang-select')?.value || '';
                const bVal = r.querySelector('.batch-select')?.value;
                const gVal = (r.querySelector('.grade-input')?.value || '').toUpperCase();
                const qVal = parseFloat(r.querySelector('.qty-input')?.value || 0);
                const rNum = r.querySelector('.row-num')?.textContent.trim() || 'Baris';
                if (barVal && rowBarangId && parseInt(barVal) === parseInt(rowBarangId) && bVal && qVal > 0) {
                    const key = `${bVal}_${gVal}`;
                    usedQtyByOtherRows[key] = (usedQtyByOtherRows[key] || 0) + qVal;
                    usedQtyByOtherRows[bVal] = (usedQtyByOtherRows[bVal] || 0) + qVal;

                    if (!usedDetailByOtherRows[key]) usedDetailByOtherRows[key] = [];
                    usedDetailByOtherRows[key].push(`Baris #${rNum} (${qVal.toLocaleString('id-ID')})`);
                }
            }
        });

        let firstAvailableIdx = -1;
        filtered.forEach((b, idx) => {
            const gCd = (b.grade_cd || 'A').toUpperCase();
            const sisaFisik = parseFloat(b.sisa_qty || 0);
            const sisaBebasServer = (b.sisa_bebas !== undefined) ? parseFloat(b.sisa_bebas) : sisaFisik;
            const draftQty = parseFloat(b.draft_qty || 0);
            const usedByOthers = usedQtyByOtherRows[`${b.batch_no}_${gCd}`] || usedQtyByOtherRows[b.batch_no] || 0;
            const netSisaBebas = Math.max(0, sisaBebasServer - usedByOthers);
            const isUsedUp = (sisaBebasServer > 0.0001 && netSisaBebas <= 0.0001);
            const booked = b.is_fully_booked || (sisaBebasServer <= 0.0001 && draftQty > 0) || isUsedUp;

            if (!booked && netSisaBebas > 0.0001 && firstAvailableIdx === -1) {
                firstAvailableIdx = idx;
            }
        });

        // Tentukan batch mana yang terpilih
        let selectedIdx = -1;
        if (preferredBatchNo) {
            selectedIdx = filtered.findIndex(b => b.batch_no === preferredBatchNo);
            if (selectedIdx !== -1) {
                const b = filtered[selectedIdx];
                const gCd = (b.grade_cd || 'A').toUpperCase();
                const sisaBebasServer = (b.sisa_bebas !== undefined) ? parseFloat(b.sisa_bebas) : parseFloat(b.sisa_qty || 0);
                const usedByOthers = usedQtyByOtherRows[`${b.batch_no}_${gCd}`] || usedQtyByOtherRows[b.batch_no] || 0;
                const netSisaBebas = Math.max(0, sisaBebasServer - usedByOthers);
                if (netSisaBebas <= 0.0001) {
                    // Batch pilihan sudah habis dipakai di baris lain -> alihkan otomatis ke batch tertua berikutnya yang masih tersedia
                    selectedIdx = firstAvailableIdx;
                }
            }
        }

        if (selectedIdx === -1) {
            selectedIdx = firstAvailableIdx;
        }

        let html = '';
        if (firstAvailableIdx === -1) {
            html += `<option value="" disabled ${selectedIdx === -1 ? 'selected' : ''} style="color: #dc2626; font-weight: 700; background: #fee2e2;">SEMUA BATCH HABIS DIPAKAI DI BARIS LAIN</option>`;
        }

        filtered.forEach((b, idx) => {
            const isSelected = (idx === selectedIdx);
            const isTop = (idx === firstAvailableIdx);
            const prefix = isTop ? '[FIFO Tertua] ' : '';
            const gMeta = resolveGradeMeta(b.grade_cd, b.grade_label, b.grade_tone);
            const gCd = gMeta.code;
            const expInfo = b.expired_tgl ? ` | Exp: ${b.expired_tgl}` : '';
            
            const sisaFisik = parseFloat(b.sisa_qty || 0);
            const sisaBebasServer = (b.sisa_bebas !== undefined) ? parseFloat(b.sisa_bebas) : sisaFisik;
            const draftQty = parseFloat(b.draft_qty || 0);
            const draftDocs = (b.draft_doc_nos || []).join(', ');

            const usedByOthers = usedQtyByOtherRows[`${b.batch_no}_${gCd}`] || usedQtyByOtherRows[b.batch_no] || 0;
            const usedDetails = (usedDetailByOtherRows[`${b.batch_no}_${gCd}`] || []).join(', ');
            const netSisaBebas = Math.max(0, sisaBebasServer - usedByOthers);
            const isUsedUpInForm = (sisaBebasServer > 0.0001 && netSisaBebas <= 0.0001);
            const isFullyBooked = b.is_fully_booked || (sisaBebasServer <= 0.0001 && draftQty > 0) || isUsedUpInForm;

            let labelText = '';
            const gradeLabel = gMeta.label;

            if (isUsedUpInForm) {
                labelText = `${b.batch_no} &middot; [${gradeLabel}] (HABIS - Dipakai di ${usedDetails || 'baris lain'})`;
            } else if (b.is_fully_booked || (sisaBebasServer <= 0.0001 && draftQty > 0)) {
                labelText = `${b.batch_no} &middot; [${gradeLabel}] (HABIS di Draft [${draftDocs}])`;
            } else if (usedByOthers > 0) {
                labelText = `${prefix}${b.batch_no} &middot; [${gradeLabel}] (Sisa Bebas: ${netSisaBebas.toLocaleString('id-ID')} | ${usedByOthers.toLocaleString('id-ID')} dipakai di ${usedDetails || 'baris lain'})`;
            } else if (draftQty > 0) {
                labelText = `${prefix}${b.batch_no} &middot; [${gradeLabel}] (Sisa Bebas: ${netSisaBebas.toLocaleString('id-ID')})${expInfo}`;
            } else {
                labelText = `${prefix}${b.batch_no} &middot; [${gradeLabel}] (Sisa: ${netSisaBebas.toLocaleString('id-ID')})${expInfo}`;
            }

            const disabledAttr = (isFullyBooked && netSisaBebas <= 0.0001) 
                ? 'disabled style="color: #94a3b8; background: #f1f5f9; text-decoration: line-through; cursor: not-allowed;"' 
                : '';

            html += `<option value="${b.batch_no}" 
                data-stok-id="${b.stok_id || ''}" 
                data-grade="${gCd}" 
                data-grade-label="${escapeHtmlGrade(gMeta.label)}"
                data-grade-tone="${gMeta.tone}"
                data-sisa="${sisaFisik}" 
                data-sisa-bebas="${netSisaBebas}"
                data-draft-qty="${draftQty}"
                data-draft-docs="${draftDocs}"
                data-is-fully-booked="${(isFullyBooked && netSisaBebas <= 0.0001) ? 1 : 0}"
                data-harga="${b.harga_satuan || 0}" 
                data-masuk="${b.tgl_terima || '-'}" 
                data-exp="${b.expired_tgl || '-'}" 
                ${disabledAttr}
                ${isSelected ? 'selected' : ''}>
                ${labelText}
            </option>`;
        });
        batchSelect.innerHTML = html;

        onBatchSelect(batchSelect);
    }

    // Ambil data batch stok fisik dari backend AJAX
    function fetchBatchesForRow(row, barangId, forcedGrade = null, preferredBatchNo = null) {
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

        if (!preferredBatchNo && (!batchSelect.value || batchSelect.value === '')) {
            batchSelect.innerHTML = '<option value="">Memuat data batch FIFO...</option>';
            if (batchInfo) {
                batchInfo.innerHTML = '<span style="color: #64748b;">Memeriksa stok fisik & urutan batch FIFO di gudang...</span>';
            }
        }

        const baseUrl = window.appConfig?.batchesUrl || '/gudang/pemakaian/batches';
        const excludeParam = PAKAI_ID > 0 ? `&exclude_pakai_id=${encodeURIComponent(PAKAI_ID)}` : '';
        const url = `${baseUrl}?gudang_id=${encodeURIComponent(gudangId)}&barang_id=${encodeURIComponent(barangId)}${excludeParam}`;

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
                    renderBatchOptionsInRow(row, gradeFilter, preferredBatchNo);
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

    // Perbarui Tampilan Kolom "Sisa di Gudang" dengan Angka Jumbo & Tombol Ambil Semua
    function updateSisaStokCell(row, sisaBebas, sisaFisik, draftQty, draftDocs, isFullyBooked, satuan = '') {
        const sisaCell = row.querySelector('.col-sisa-stok');
        if (!sisaCell) return;

        if (sisaBebas === null || isNaN(sisaBebas)) {
            sisaCell.innerHTML = `
                <div class="sisa-box-wrapper" style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 8px; padding: 0.45rem 0.5rem; min-height: 68px; display: flex; flex-direction: column; justify-content: center; align-items: center; box-sizing: border-box;">
                    <span style="font-size: 0.7rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Sisa di Gudang</span>
                    <div style="font-size: 1.35rem; font-weight: 800; color: #94a3b8; font-family: monospace;">-</div>
                    <div style="font-size: 0.7rem; color: #94a3b8; font-weight: 600;">Pilih Batch Dulu</div>
                </div>
            `;
            return;
        }

        const satuanText = (satuan && satuan !== '-') ? ` ${satuan}` : '';
        const sisaFormatted = sisaBebas.toLocaleString('id-ID');

        if (isFullyBooked || sisaBebas <= 0.0001) {
            sisaCell.innerHTML = `
                <div class="sisa-box-wrapper" style="background: #fef2f2; border: 1.5px solid #f87171; border-radius: 8px; padding: 0.45rem 0.5rem; min-height: 68px; display: flex; flex-direction: column; justify-content: center; align-items: center; box-sizing: border-box;">
                    <span style="font-size: 0.685rem; font-weight: 800; color: #dc2626; text-transform: uppercase;">Stok Habis</span>
                    <div style="font-size: 1.35rem; font-weight: 800; color: #b91c1c; font-family: monospace;">0</div>
                    <div style="font-size: 0.685rem; color: #991b1b; font-weight: 600;">Terikat di Draft</div>
                </div>
            `;
        } else if (draftQty > 0) {
            sisaCell.innerHTML = `
                <div class="sisa-box-wrapper" style="background: #fffbeb; border: 1.5px solid #f59e0b; border-radius: 8px; padding: 0.4rem 0.5rem; min-height: 68px; display: flex; flex-direction: column; justify-content: center; align-items: center; box-sizing: border-box;">
                    <span style="font-size: 0.685rem; font-weight: 800; color: #b45309; text-transform: uppercase;">Sisa Bebas</span>
                    <div style="font-size: 1.35rem; font-weight: 800; color: #92400e; font-family: monospace; line-height: 1.15;">
                        ${sisaFormatted}<span style="font-size: 0.725rem; font-weight: 700; color: #b45309;">${satuanText}</span>
                    </div>
                    <div style="font-size: 0.685rem; color: #78350f; font-weight: 600; margin-top: 1px;">
                        (${draftQty.toLocaleString('id-ID')} di draft)
                    </div>
                    <button type="button" class="btn-fill-max" onclick="window.pemakaianApp.fillMaxQtyForRow(this)" style="background: #f59e0b; color: #ffffff; border: none; font-size: 0.7rem; font-weight: 700; padding: 3px 8px; border-radius: 4px; margin-top: 3px; cursor: pointer; box-shadow: 0 1px 2px rgba(0,0,0,0.15);" title="Salin seluruh sisa bebas ke Qty Keluar">
                        Ambil Bebas (${sisaFormatted})
                    </button>
                </div>
            `;
        } else {
            sisaCell.innerHTML = `
                <div class="sisa-box-wrapper" style="background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 8px; padding: 0.4rem 0.5rem; min-height: 68px; display: flex; flex-direction: column; justify-content: center; align-items: center; box-sizing: border-box;">
                    <span style="font-size: 0.685rem; font-weight: 800; color: #166534; text-transform: uppercase;">Stok Tersedia</span>
                    <div style="font-size: 1.35rem; font-weight: 800; color: #15803d; font-family: monospace; line-height: 1.15;">
                        ${sisaFormatted}<span style="font-size: 0.725rem; font-weight: 700; color: #166534;">${satuanText}</span>
                    </div>
                    <div style="font-size: 0.685rem; color: #166534; font-weight: 600; margin-top: 1px;">
                        Siap Digunakan
                    </div>
                    <button type="button" class="btn-fill-max" onclick="window.pemakaianApp.fillMaxQtyForRow(this)" style="background: #059669; color: #ffffff; border: none; font-size: 0.7rem; font-weight: 700; padding: 3px 8px; border-radius: 4px; margin-top: 3px; cursor: pointer; box-shadow: 0 1px 2px rgba(5,150,105,0.25);" title="Salin seluruh stok tersedia ke Qty Keluar">
                        Ambil Semua (${sisaFormatted})
                    </button>
                </div>
            `;
        }
    }

    // Tombol Ambil Semua: Otomatis mengisi nilai sisa bebas ke kolom Qty Keluar
    function fillMaxQtyForRow(btn) {
        const row = btn.closest('tr');
        if (!row) return;
        const batchSelect = row.querySelector('.batch-select');
        const selectedOpt = batchSelect ? batchSelect.selectedOptions[0] : null;
        if (!selectedOpt || !selectedOpt.value) return;

        const sisaFisik = parseFloat(selectedOpt.getAttribute('data-sisa') || 0);
        const sisaBebas = parseFloat(selectedOpt.getAttribute('data-sisa-bebas') !== null ? selectedOpt.getAttribute('data-sisa-bebas') : sisaFisik);

        const qtyInput = row.querySelector('.qty-input');
        if (qtyInput && sisaBebas > 0) {
            qtyInput.value = sisaBebas;
            calcRow(qtyInput);
            calculateGrandTotal();
            triggerAutoSave();
        }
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

    // Tampilkan rincian status batch normal / badge peringatan
    function renderNormalBatchInfo(row) {
        const batchSelect = row.querySelector('.batch-select');
        const batchInfo = row.querySelector('.batch-info');
        if (!batchSelect || !batchInfo) return;

        const selectedOpt = batchSelect.selectedOptions[0];
        if (!selectedOpt || !selectedOpt.value) {
            batchInfo.innerHTML = '';
            updateSisaStokCell(row, null);
            return;
        }

        const sisa = parseFloat(selectedOpt.getAttribute('data-sisa') || 0);
        const sisaBebas = parseFloat(selectedOpt.getAttribute('data-sisa-bebas') !== null ? selectedOpt.getAttribute('data-sisa-bebas') : sisa);
        const draftQty = parseFloat(selectedOpt.getAttribute('data-draft-qty') || 0);
        const draftDocs = selectedOpt.getAttribute('data-draft-docs') || '';
        const tglMasuk = selectedOpt.getAttribute('data-masuk') || '-';
        const grade = (row.querySelector('.grade-input')?.value || selectedOpt.getAttribute('data-grade') || '').toUpperCase();
        const gradeLabelAttr = selectedOpt.getAttribute('data-grade-label') || '';
        const gradeToneAttr = selectedOpt.getAttribute('data-grade-tone') || '';
        const satuanNm = row.querySelector('.row-satuan')?.textContent.trim() || '';
        const isFullyBooked = (selectedOpt.getAttribute('data-is-fully-booked') === '1') || (sisaBebas <= 0.0001 && draftQty > 0);

        // Perbarui Kolom Sisa di Gudang
        updateSisaStokCell(row, sisaBebas, sisa, draftQty, draftDocs, isFullyBooked, satuanNm);

        const gradeBadge = renderGradePillHtml(grade, gradeLabelAttr, gradeToneAttr);

        const oldestInfo = findOldestAvailableBatch(row, grade) || findOldestAvailableBatch(row, null);
        const isSameBatch = selectedOpt && oldestInfo && (selectedOpt.value === oldestInfo.batch_no);
        const oldestSisaBebas = oldestInfo ? oldestInfo.sisa_bebas : 0;
        const oldestBatchNo = oldestInfo ? oldestInfo.batch_no : '-';
        const oldestMasuk = oldestInfo ? oldestInfo.tgl_masuk : '-';

        // Melompati batch tertua HANYA jika ada batch terlama dengan sisa bebas > 0 yang posisinya mendahului batch terpilih
        const isSkippingOldest = oldestInfo && selectedOpt && (selectedOpt.index > oldestInfo.index);

        if (isSameBatch || !isSkippingOldest || !oldestInfo) {
            batchSelect.style.borderColor = '#cbd5e1';
            batchSelect.style.backgroundColor = '#ffffff';
            batchInfo.innerHTML = `
                <div style="display: flex; align-items: center; gap: 0.35rem; margin-top: 0.3rem;">
                    ${gradeBadge}
                    <span style="color: #065f46; font-weight: 700; background: #ecfdf5; padding: 0.15rem 0.5rem; border-radius: 4px; border: 1px solid #a7f3d0; font-size: 0.735rem;">
                        Urutan FIFO Tepat (Masuk: ${tglMasuk})
                    </span>
                </div>
            `;
        } else if (isSkippingOldest && oldestSisaBebas > 0) {
            batchSelect.style.borderColor = '#f59e0b';
            batchSelect.style.backgroundColor = '#fffdf5';
            batchInfo.innerHTML = `
                <div style="background: #fffbeb; border: 1.5px solid #f59e0b; border-radius: 6px; padding: 0.45rem 0.65rem; margin-top: 0.3rem; color: #92400e;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.4rem; flex-wrap: wrap;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 0.3rem; margin-bottom: 0.15rem;">
                                ${gradeBadge}
                                <strong style="color: #b45309; font-size: 0.775rem;">
                                    Ada Batch Lebih Lama: [${oldestBatchNo}]
                                </strong>
                            </div>
                            <div style="font-size: 0.72rem; color: #78350f;">
                                Masuk: <strong>${oldestMasuk}</strong> &middot; Sisa Bebas: <strong>${oldestSisaBebas.toLocaleString('id-ID')} unit</strong>
                            </div>
                        </div>
                        <button type="button" onclick="window.pemakaianApp.selectOldestBatchInRow(this)" style="background: #059669; color: #ffffff; font-weight: 700; font-size: 0.735rem; padding: 4px 10px; border: none; border-radius: 4px; cursor: pointer; white-space: nowrap; display: inline-flex; align-items: center; gap: 0.25rem; box-shadow: 0 1px 2px rgba(5,150,105,0.25);" title="Otomatis pilih batch tertua yang tersedia">
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span>Pakai Terlama Ini</span>
                        </button>
                    </div>
                </div>
            `;
        } else {
            batchSelect.style.borderColor = '#cbd5e1';
            batchSelect.style.backgroundColor = '#ffffff';
            batchInfo.innerHTML = `
                <div style="display: flex; align-items: center; gap: 0.35rem; margin-top: 0.3rem;">
                    ${gradeBadge}
                    <span style="color: #0369a1; font-weight: 600; background: #f0f9ff; padding: 0.15rem 0.5rem; border-radius: 4px; border: 1px solid #bae6fd; font-size: 0.735rem;">
                        Pilihan Manual &middot; Masuk: ${tglMasuk}
                    </span>
                </div>
            `;
        }
    }

    // Handler saat batch dipilih
    function onBatchSelect(selectEl) {
        const row = selectEl.closest('tr');
        let selectedOpt = selectEl.selectedOptions[0];
        if (!selectedOpt || !selectedOpt.value) {
            updateSisaStokCell(row, null);
            return;
        }

        // Mencegah pemilihan opsi disabled jika diklik paksa atau via panah keyboard
        if (selectedOpt.disabled) {
            let foundAvailable = false;
            for (let i = 0; i < selectEl.options.length; i++) {
                if (!selectEl.options[i].disabled && selectEl.options[i].value) {
                    selectEl.selectedIndex = i;
                    selectedOpt = selectEl.options[i];
                    foundAvailable = true;
                    break;
                }
            }
            if (!foundAvailable) {
                updateSisaStokCell(row, 0, 0, 0, '', true, '');
                return;
            }
        }

        const harga = parseFloat(selectedOpt.getAttribute('data-harga') || 0);
        const grade = (selectedOpt.getAttribute('data-grade') || 'A').toUpperCase();
        const stokId = selectedOpt.getAttribute('data-stok-id') || '';

        const gradeInput = row.querySelector('.grade-input');
        if (gradeInput) gradeInput.value = grade;
        const stokIdInput = row.querySelector('.stok-id-input');
        if (stokIdInput) stokIdInput.value = stokId;

        renderNormalBatchInfo(row);

        const hargaInput = row.querySelector('.harga-input');
        if (harga > 0) {
            hargaInput.value = harga;
        }

        calcRow(selectEl);
    }

    // Tombol jalan pintas memilih batch tertua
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

        // Fallback jika tidak terdeteksi via helper
        for (let i = 0; i < batchSelect.options.length; i++) {
            const opt = batchSelect.options[i];
            const sisaBebas = parseFloat(opt.getAttribute('data-sisa-bebas') !== null ? opt.getAttribute('data-sisa-bebas') : (opt.getAttribute('data-sisa') || 0));
            const isFullyBooked = (opt.getAttribute('data-is-fully-booked') === '1') || opt.disabled;
            if (opt.value && !isFullyBooked && sisaBebas > 0.0001) {
                batchSelect.selectedIndex = i;
                onBatchSelect(batchSelect);
                return;
            }
        }

        if (batchSelect.options.length > 0) {
            batchSelect.selectedIndex = 0;
            onBatchSelect(batchSelect);
        }
    }

    // Hitung total sisa bebas yang tersedia untuk barang pada baris ini (sama grade & semua grade)
    function calculateAvailableTotalsForRow(row, currentGrade) {
        const batchSelect = row.querySelector('.batch-select');
        const barangId = row.querySelector('.barang-select')?.value || '';
        const normGrade = (currentGrade || 'A').toUpperCase();

        const usedQtyByOtherRows = {};
        document.querySelectorAll('#itemsBody tr').forEach(r => {
            if (r !== row) {
                const barVal = r.querySelector('.barang-select')?.value || '';
                const bVal = r.querySelector('.batch-select')?.value || '';
                const gVal = (r.querySelector('.grade-input')?.value || '').toUpperCase();
                const qVal = parseFloat(r.querySelector('.qty-input')?.value || 0);
                if (barVal && barangId && parseInt(barVal) === parseInt(barangId) && bVal && qVal > 0) {
                    const key = `${bVal}_${gVal}`;
                    usedQtyByOtherRows[key] = (usedQtyByOtherRows[key] || 0) + qVal;
                }
            }
        });

        let batches = row._allBatches || [];
        if (batches.length === 0 && batchSelect && batchSelect.options.length > 0) {
            batches = Array.from(batchSelect.options).filter(opt => opt.value).map(opt => ({
                batch_no: opt.value,
                grade_cd: opt.getAttribute('data-grade') || 'A',
                sisa_qty: parseFloat(opt.getAttribute('data-sisa') || 0),
                sisa_bebas: opt.getAttribute('data-sisa-bebas') !== null ? parseFloat(opt.getAttribute('data-sisa-bebas')) : parseFloat(opt.getAttribute('data-sisa') || 0),
                draft_qty: parseFloat(opt.getAttribute('data-draft-qty') || 0),
                is_fully_booked: (opt.getAttribute('data-is-fully-booked') === '1') || opt.disabled
            }));
        }

        let totalAvailableSameGrade = 0;
        let totalAvailableAllGrades = 0;

        batches.forEach(b => {
            const bGrade = (b.grade_cd || 'A').toUpperCase();
            const sisaFisik = parseFloat(b.sisa_qty || 0);
            const sisaBebasServer = (b.sisa_bebas !== undefined && b.sisa_bebas !== null) ? parseFloat(b.sisa_bebas) : sisaFisik;
            const draftQty = parseFloat(b.draft_qty || 0);
            const isBooked = Boolean(b.is_fully_booked) || (sisaBebasServer <= 0.0001 && draftQty > 0);
            const usedOther = usedQtyByOtherRows[`${b.batch_no}_${bGrade}`] || 0;
            const netAvail = isBooked ? 0 : Math.max(0, sisaBebasServer - usedOther);

            totalAvailableAllGrades += netAvail;
            if (bGrade === normGrade) {
                totalAvailableSameGrade += netAvail;
            }
        });

        return {
            totalAvailableSameGrade,
            totalAvailableAllGrades
        };
    }

    // Ambil kuantitas maksimal yang tersedia di gudang dan pecah otomatis secara FIFO bila > 1 batch
    function takeMaxAllBatches(row, maxQty, splitMode = 'ALL') {
        if (!row) return;
        const qtyInput = row.querySelector('.qty-input');
        const batchSelect = row.querySelector('.batch-select');
        if (!qtyInput || !batchSelect) return;

        const safeMax = Math.max(0, parseFloat(maxQty) || 0);
        qtyInput.value = safeMax;

        if (safeMax <= 0.0001) {
            calcRow(qtyInput);
            return;
        }

        const selectedOpt = batchSelect.selectedOptions[0];
        const sisaFisik = selectedOpt ? parseFloat(selectedOpt.getAttribute('data-sisa') || 0) : 0;
        const sisaBebasCurrent = selectedOpt
            ? (selectedOpt.getAttribute('data-sisa-bebas') !== null ? parseFloat(selectedOpt.getAttribute('data-sisa-bebas')) : sisaFisik)
            : 0;

        if (safeMax > sisaBebasCurrent + 0.0001) {
            autoSplitFifoStrict(row, splitMode);
        } else {
            calcRow(qtyInput);
        }
    }

    // Auto-split batch dengan prioritas ketat mulai dari batch tertua (FIFO)
    function autoSplitFifoStrict(row, splitMode = 'SAME_GRADE') {
        if (!row) return;
        const barangSelect = row.querySelector('.barang-select');
        const batchSelect = row.querySelector('.batch-select');
        const qtyInput = row.querySelector('.qty-input');
        const gradeInput = row.querySelector('.grade-input');

        if (!barangSelect || !barangSelect.value || !batchSelect) return;

        const totalRequested = parseFloat(qtyInput?.value || 0);
        if (totalRequested <= 0) return;

        if (splitMode !== 'SAME_GRADE' && row._allBatches && row._allBatches.length > 0) {
            const group = row.querySelector('.grade-pill-group');
            if (group) {
                group.querySelectorAll('.btn-chip').forEach(b => b.classList.remove('active'));
                group.children[0]?.classList.add('active');
            }
            renderBatchOptionsInRow(row, '', batchSelect.value);
        }

        const grade = (gradeInput?.value || 'A').toUpperCase();
        const oldestInfo = findOldestAvailableBatch(row, (splitMode === 'SAME_GRADE' ? grade : null)) || findOldestAvailableBatch(row, null);

        if (oldestInfo && oldestInfo.opt) {
            batchSelect.selectedIndex = oldestInfo.index;
            onBatchSelect(batchSelect);
            qtyInput.value = totalRequested;
        }

        autoSplitBatchForRow(row, splitMode);
    }

    // Kalkulasi kuantitas baris & validasi komitmen draft / limit stok
    function calcRow(el) {
        const row = el.closest('tr');
        const qtyInput = row.querySelector('.qty-input');
        const hargaInput = row.querySelector('.harga-input');
        const batchSelect = row.querySelector('.batch-select');
        const batchInfo = row.querySelector('.batch-info');
        const selectedBatchOpt = batchSelect ? batchSelect.selectedOptions[0] : null;

        const qty = parseFloat(qtyInput?.value) || 0;
        const sisaFisik = selectedBatchOpt ? parseFloat(selectedBatchOpt.getAttribute('data-sisa') || 0) : Infinity;
        const sisaBebas = selectedBatchOpt ? parseFloat(selectedBatchOpt.getAttribute('data-sisa-bebas') || sisaFisik) : Infinity;
        const draftQty = selectedBatchOpt ? parseFloat(selectedBatchOpt.getAttribute('data-draft-qty') || 0) : 0;
        const draftDocs = selectedBatchOpt ? selectedBatchOpt.getAttribute('data-draft-docs') || '' : '';
        const grade = (selectedBatchOpt?.getAttribute('data-grade') || row.querySelector('.grade-input')?.value || '').toUpperCase();
        const gradeLabelAttr = selectedBatchOpt?.getAttribute('data-grade-label') || '';
        const gradeToneAttr = selectedBatchOpt?.getAttribute('data-grade-tone') || '';
        const gradeBadge = renderGradePillHtml(grade, gradeLabelAttr, gradeToneAttr);

        const qtyWarning = row.querySelector('.qty-warning');
        const sisaBox = row.querySelector('.col-sisa-stok .sisa-box-wrapper');
        const satuanNm = row.querySelector('.row-satuan')?.textContent.trim() || '';

        if (selectedBatchOpt && selectedBatchOpt.value && qty > sisaBebas) {
            qtyInput.style.borderColor = '#dc2626';
            qtyInput.style.backgroundColor = '#fef2f2';

            if (sisaBox) {
                sisaBox.style.borderColor = '#f87171';
                sisaBox.style.backgroundColor = '#fef2f2';
            }

            const selisih = qty - sisaBebas;
            const { totalAvailableSameGrade, totalAvailableAllGrades } = calculateAvailableTotalsForRow(row, grade);
            const oldestInfo = findOldestAvailableBatch(row, grade) || findOldestAvailableBatch(row, null);
            const isSkippingOldest = oldestInfo && selectedBatchOpt && (selectedBatchOpt.index > oldestInfo.index) && (oldestInfo.sisa_bebas > 0);
            const isTotalAllGradesInsufficient = qty > totalAvailableAllGrades + 0.0001;
            const isSameGradeInsufficientOnly = !isTotalAllGradesInsufficient && (qty > totalAvailableSameGrade + 0.0001);

            if (qtyWarning) {
                if (isTotalAllGradesInsufficient) {
                    const kurangAll = Math.max(0, qty - totalAvailableAllGrades);
                    const maxAllVal = Number(totalAvailableAllGrades.toFixed(4));
                    qtyWarning.innerHTML = `
                        <div style="background: #fef2f2; border: 1.5px solid #f87171; border-radius: 6px; padding: 0.35rem 0.5rem; color: #991b1b; text-align: left;">
                            <div style="font-weight: 800; font-size: 0.74rem; color: #dc2626; display: flex; align-items: center; gap: 0.25rem;">
                                Stok Gudang Habis!
                            </div>
                            <div style="font-size: 0.7rem; color: #7f1d1d; margin-top: 2px; line-height: 1.3;">
                                Total semua batch hanya <strong>${totalAvailableAllGrades.toLocaleString('id-ID')} ${satuanNm}</strong>, kurang <strong>${kurangAll.toLocaleString('id-ID')} ${satuanNm}</strong>.
                            </div>
                            ${totalAvailableAllGrades > 0.0001 ? `
                            <div style="margin-top: 0.35rem;">
                                <button type="button" onclick="window.pemakaianApp.takeMaxAllBatches(this.closest('tr'), ${maxAllVal}, 'ALL')" style="background: #dc2626; color: #ffffff; font-weight: 700; font-size: 0.715rem; padding: 3px 8px; border: none; border-radius: 4px; cursor: pointer; display: inline-flex; align-items: center; gap: 0.25rem;" title="Ambil maksimal sesuai total stok tersedia di semua batch">
                                    Ambil Maksimal (${totalAvailableAllGrades.toLocaleString('id-ID')})
                                </button>
                            </div>` : ''}
                        </div>
                    `;
                } else if (isSameGradeInsufficientOnly) {
                    const kurangGrade = Math.max(0, qty - totalAvailableSameGrade);
                    const maxGradeVal = Number(totalAvailableSameGrade.toFixed(4));
                    qtyWarning.innerHTML = `
                        <div style="background: #fffbeb; border: 1.5px solid #f59e0b; border-radius: 6px; padding: 0.35rem 0.5rem; color: #92400e; text-align: left;">
                            <div style="font-weight: 800; font-size: 0.74rem; color: #b45309; display: flex; align-items: center; gap: 0.25rem;">
                                Stok Grade ${grade} Kurang!
                            </div>
                            <div style="font-size: 0.7rem; color: #78350f; margin-top: 2px; line-height: 1.3;">
                                Grade ${grade} hanya <strong>${totalAvailableSameGrade.toLocaleString('id-ID')} ${satuanNm}</strong> (kurang <strong>${kurangGrade.toLocaleString('id-ID')} ${satuanNm}</strong>). Total semua grade: <strong>${totalAvailableAllGrades.toLocaleString('id-ID')} ${satuanNm}</strong>.
                            </div>
                            <div style="margin-top: 0.35rem; display: flex; gap: 0.25rem; flex-wrap: wrap;">
                                <button type="button" onclick="window.pemakaianApp.autoSplitFifoStrict(this.closest('tr'), 'ALL')" style="background: #dc2626; color: #ffffff; font-weight: 700; font-size: 0.715rem; padding: 3px 8px; border: none; border-radius: 4px; cursor: pointer;" title="Pecah campur dari semua grade secara FIFO">
                                    Pecah Campur
                                </button>
                                ${totalAvailableSameGrade > 0.0001 ? `
                                <button type="button" onclick="window.pemakaianApp.takeMaxAllBatches(this.closest('tr'), ${maxGradeVal}, 'SAME_GRADE')" style="background: #d97706; color: #ffffff; font-weight: 700; font-size: 0.715rem; padding: 3px 8px; border: none; border-radius: 4px; cursor: pointer;" title="Ambil maksimal yang tersedia pada Grade ${grade}">
                                    Maks Grade ${grade} (${totalAvailableSameGrade.toLocaleString('id-ID')})
                                </button>` : ''}
                            </div>
                        </div>
                    `;
                } else if (isSkippingOldest) {
                    qtyWarning.innerHTML = `
                        <div style="background: #fffbeb; border: 1.5px solid #f59e0b; border-radius: 6px; padding: 0.35rem 0.5rem; color: #92400e; text-align: left;">
                            <div style="font-weight: 800; font-size: 0.74rem; color: #b45309; display: flex; align-items: center; gap: 0.25rem;">
                                Bukan Batch Tertua!
                            </div>
                            <div style="font-size: 0.7rem; color: #78350f; margin-top: 2px; line-height: 1.3;">
                                Ada <strong>${oldestInfo.batch_no}</strong> (Sisa: ${oldestInfo.sisa_bebas.toLocaleString('id-ID')}).
                            </div>
                            <div style="margin-top: 0.35rem; display: flex; gap: 0.25rem; flex-wrap: wrap;">
                                <button type="button" onclick="window.pemakaianApp.selectOldestBatchInRow(this)" style="background: #059669; color: #ffffff; font-weight: 700; font-size: 0.715rem; padding: 3px 6px; border: none; border-radius: 4px; cursor: pointer;" title="Alihkan ke batch tertua">
                                    Pakai ${oldestInfo.batch_no}
                                </button>
                            </div>
                        </div>
                    `;
                } else {
                    qtyWarning.innerHTML = `
                        <div style="background: #fef2f2; border: 1.5px solid #f87171; border-radius: 6px; padding: 0.35rem 0.5rem; color: #991b1b; text-align: left;">
                            <div style="font-weight: 800; font-size: 0.74rem; color: #dc2626; display: flex; align-items: center; gap: 0.25rem;">
                                Melebihi Sisa!
                            </div>
                            <div style="font-size: 0.7rem; color: #7f1d1d; margin-top: 2px; line-height: 1.3;">
                                Kurang <strong>${selisih.toLocaleString('id-ID')} ${satuanNm}</strong>.
                            </div>
                            <div style="margin-top: 0.35rem;">
                                <button type="button" onclick="window.pemakaianApp.autoSplitBatchForRow(this.closest('tr'), 'SAME_GRADE')" style="background: #dc2626; color: #ffffff; font-weight: 700; font-size: 0.715rem; padding: 3px 8px; border: none; border-radius: 4px; cursor: pointer; display: inline-flex; align-items: center; gap: 0.25rem; box-shadow: 0 1px 2px rgba(220,38,38,0.25);" title="Pecah otomatis">
                                    Pecah Otomatis
                                </button>
                            </div>
                        </div>
                    `;
                }
            }

            const isDraftConflict = (qty <= sisaFisik && draftQty > 0);

            if (isTotalAllGradesInsufficient) {
                const kurangAll = Math.max(0, qty - totalAvailableAllGrades);
                const maxAllVal = Number(totalAvailableAllGrades.toFixed(4));
                batchInfo.innerHTML = `
                    <div style="background: #fef2f2; border: 1.5px solid #dc2626; border-radius: 6px; padding: 0.55rem 0.75rem; margin-top: 0.35rem; color: #991b1b;">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.6rem; flex-wrap: wrap;">
                            <div style="flex: 1; min-width: 260px;">
                                <div style="display: flex; align-items: center; gap: 0.35rem; margin-bottom: 0.2rem;">
                                    ${gradeBadge}
                                    <strong style="color: #dc2626; font-size: 0.8rem;">
                                        Total Stok Seluruh Batch Tidak Mencukupi!
                                    </strong>
                                </div>
                                <div style="font-size: 0.74rem; color: #7f1d1d; line-height: 1.4;">
                                    Total sisa bebas seluruh batch barang ini di gudang hanya <strong>${totalAvailableAllGrades.toLocaleString('id-ID')} ${satuanNm}</strong>, kurang <strong>${kurangAll.toLocaleString('id-ID')} ${satuanNm}</strong> dari kebutuhan <strong>${qty.toLocaleString('id-ID')} ${satuanNm}</strong>.
                                </div>
                            </div>
                            ${totalAvailableAllGrades > 0.0001 ? `
                            <div style="display: flex; gap: 0.35rem; align-items: center; flex-wrap: wrap;">
                                <button type="button" onclick="window.pemakaianApp.takeMaxAllBatches(this.closest('tr'), ${maxAllVal}, 'ALL')" style="background: #dc2626; color: #ffffff; font-weight: 700; font-size: 0.735rem; padding: 6px 12px; border: none; border-radius: 5px; cursor: pointer; white-space: nowrap; display: inline-flex; align-items: center; gap: 0.35rem;" title="Atur kuantitas ke total sisa bebas seluruh batch dan pecah secara FIFO jika lebih dari 1 batch">
                                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    <span>Ambil Maksimal Semua Batch (${totalAvailableAllGrades.toLocaleString('id-ID')})</span>
                                </button>
                            </div>` : ''}
                        </div>
                    </div>
                `;
            } else if (isSameGradeInsufficientOnly) {
                const kurangGrade = Math.max(0, qty - totalAvailableSameGrade);
                const maxGradeVal = Number(totalAvailableSameGrade.toFixed(4));
                batchInfo.innerHTML = `
                    <div style="background: #fffbeb; border: 1.5px solid #f59e0b; border-radius: 6px; padding: 0.55rem 0.75rem; margin-top: 0.35rem; color: #92400e;">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.6rem; flex-wrap: wrap;">
                            <div style="flex: 1; min-width: 260px;">
                                <div style="display: flex; align-items: center; gap: 0.35rem; margin-bottom: 0.2rem;">
                                    ${gradeBadge}
                                    <strong style="color: #b45309; font-size: 0.8rem;">
                                        Stok Grade ${grade} Tidak Mencukupi (Tersedia Jika Campur Grade)
                                    </strong>
                                </div>
                                <div style="font-size: 0.74rem; color: #78350f; line-height: 1.4;">
                                    Total sisa bebas Grade ${grade} hanya <strong>${totalAvailableSameGrade.toLocaleString('id-ID')} ${satuanNm}</strong> (kurang <strong>${kurangGrade.toLocaleString('id-ID')} ${satuanNm}</strong>). Namun total seluruh grade di gudang masih tersedia <strong>${totalAvailableAllGrades.toLocaleString('id-ID')} ${satuanNm}</strong>.
                                </div>
                            </div>
                            <div style="display: flex; gap: 0.35rem; align-items: center; flex-wrap: wrap;">
                                <button type="button" onclick="window.pemakaianApp.autoSplitFifoStrict(this.closest('tr'), 'ALL')" style="background: #dc2626; color: #ffffff; font-weight: 700; font-size: 0.725rem; padding: 5px 10px; border: none; border-radius: 4px; cursor: pointer; white-space: nowrap; display: inline-flex; align-items: center; gap: 0.35rem;" title="Pecah dan ambil dari semua grade secara FIFO">
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    <span>Pecah Campur (Semua Grade)</span>
                                </button>
                                ${totalAvailableSameGrade > 0.0001 ? `
                                <button type="button" onclick="window.pemakaianApp.takeMaxAllBatches(this.closest('tr'), ${maxGradeVal}, 'SAME_GRADE')" style="background: #d97706; color: #ffffff; font-weight: 700; font-size: 0.725rem; padding: 5px 10px; border: none; border-radius: 4px; cursor: pointer; white-space: nowrap; display: inline-flex; align-items: center; gap: 0.35rem;" title="Ambil maksimal sesuai sisa bebas Grade ${grade}">
                                    <span>Ambil Maksimal Grade ${grade} (${totalAvailableSameGrade.toLocaleString('id-ID')})</span>
                                </button>` : ''}
                            </div>
                        </div>
                    </div>
                `;
            } else if (isSkippingOldest) {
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
                                <button type="button" onclick="window.pemakaianApp.autoSplitFifoStrict(this.closest('tr'), 'SAME_GRADE')" style="background: #0284c7; color: #ffffff; font-weight: 700; font-size: 0.735rem; padding: 6px 12px; border: none; border-radius: 5px; cursor: pointer; white-space: nowrap; display: inline-flex; align-items: center; gap: 0.35rem; box-shadow: 0 1px 3px rgba(2,132,199,0.3);" title="Alokasikan mulai dari batch tertua secara otomatis sesuai urutan FIFO">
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
        } else if (selectedBatchOpt && selectedBatchOpt.value) {
            qtyInput.style.borderColor = '#cbd5e1';
            qtyInput.style.backgroundColor = '#ffffff';
            if (qtyWarning) qtyWarning.innerHTML = '';
            renderNormalBatchInfo(row);
        }

        calculateGrandTotal();
        triggerAutoSave();

        // Sinkronisasi opsi batch dan sisa stok secara real-time ke baris lain yang memakai barang yang sama
        if (!isSyncingOtherRows) {
            syncBatchOptionsAcrossRows(row);
        }
    }

    // Kalkulasi total kuantitas seluruh baris & rekap dinamis per grade
    function calculateGrandTotal() {
        let totalQty = 0;
        let totalNilai = 0;
        let activeItems = 0;
        const gradeTotals = new Map();

        document.querySelectorAll('#itemsBody tr').forEach(row => {
            const barangSelect = row.querySelector('.barang-select');
            if (barangSelect && barangSelect.value) {
                activeItems++;
            }
            const qty = parseFloat(row.querySelector('.qty-input')?.value || 0);
            const harga = parseFloat(row.querySelector('.harga-input')?.value || 0);
            const selectedOpt = row.querySelector('.batch-select')?.selectedOptions[0];
            const rawGrade = row.querySelector('.grade-input')?.value || selectedOpt?.getAttribute('data-grade') || '';
            const meta = resolveGradeMeta(rawGrade, selectedOpt?.getAttribute('data-grade-label'), selectedOpt?.getAttribute('data-grade-tone'));

            totalQty += qty;
            totalNilai += (qty * harga);

            if (qty > 0) {
                const prev = gradeTotals.get(meta.code) || { label: meta.label, tone: meta.tone, qty: 0 };
                prev.qty += qty;
                gradeTotals.set(meta.code, prev);
            }
        });

        const grandTotalQty = document.getElementById('grandTotalQty');
        const grandTotalNilai = document.getElementById('grandTotalNilai');
        if (grandTotalQty) grandTotalQty.textContent = totalQty.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        if (grandTotalNilai) grandTotalNilai.textContent = 'Rp ' + totalNilai.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        const footBreakdown = document.getElementById('footGradeBreakdown');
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

        const sideGrandTotal = document.getElementById('sideGrandTotal');
        const sideTotalQty = document.getElementById('sideTotalQty');
        const sideTotalQtyLarge = document.getElementById('sideTotalQtyLarge');
        const botBarTotalQty = document.getElementById('botBarTotalQty');
        const sideTotalItems = document.getElementById('sideTotalItems');
        const sideBreakdown = document.getElementById('sideGradeBreakdown');
        if (sideGrandTotal) sideGrandTotal.textContent = 'Rp ' + totalNilai.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        if (sideTotalQty) sideTotalQty.textContent = totalQty.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        if (sideTotalQtyLarge) sideTotalQtyLarge.textContent = totalQty.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        if (botBarTotalQty) botBarTotalQty.textContent = totalQty.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' Kg';
        if (sideTotalItems) sideTotalItems.textContent = activeItems;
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
    }

    // Auto-split batch saat kuantitas melebihi sisa fisik (mode: 'SAME_GRADE' atau 'CAMPUR')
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
        if (totalRequested <= sisaCurrentBebas) {
            calcRow(qtyInput);
            return;
        }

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

        // Tentukan kandidat batch berdasarkan splitMode
        let candidateBatches = [];
        if (splitMode === 'SAME_GRADE') {
            candidateBatches = allBatches.filter(b => (b.grade_cd || 'A').toUpperCase() === currentGrade);
        } else {
            // Mode 'CAMPUR' / FIFO bebas: seluruh batch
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

        // Jika memilih SAME_GRADE tetapi kuantitas masih belum cukup dan di grade lain masih ada stok fisik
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
                        syncBatchOptionsAcrossRows();
                        if (remainingQty > 0) {
                            showPemakaianNotice(`Berhasil memecah ke ${addedRows} baris batch lanjutan, namun sisa bebas barang ini di seluruh batch gudang sudah habis. Masih kurang ${remainingQty.toLocaleString('id-ID')} unit.`, 'warning');
                        }
                    },
                    'Ya, Lanjutkan Campur'
                );
                calculateGrandTotal();
                syncBatchOptionsAcrossRows();
                return;
            }
        }

        calculateGrandTotal();
        syncBatchOptionsAcrossRows();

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

    // Modal Stock Limit & Draft Collision
    function openWarningStockLimitModal(violations) {
        const tbody = document.getElementById('stockLimitWarningListBody');
        if (!tbody) return;

        let html = '';
        violations.forEach((v, idx) => {
            const gradeBadge = renderGradePillHtml(v.grade, '', '', true);

            const isFullyBooked = v.isFullyBooked || (v.sisaBatch <= 0.0001 && v.draftQty > 0);
            const isDraftConflict = (v.draftQty > 0);

            let sisaBebasHtml = '';
            if (isFullyBooked) {
                sisaBebasHtml = `<span style="color:#dc2626; font-weight:800;">0 (Habis)</span>
                    <div style="font-size:0.68rem; color:#b45309; font-weight:600; font-family:sans-serif; margin-top:2px;">${v.draftQty.toLocaleString('id-ID')} di Draft [${v.draftDocs}]</div>`;
            } else if (isDraftConflict) {
                sisaBebasHtml = `<span style="color:#059669; font-weight:700;">${v.sisaBatch.toLocaleString('id-ID')}</span>
                    <div style="font-size:0.68rem; color:#b45309; font-weight:600; font-family:sans-serif; margin-top:2px;">${v.draftQty.toLocaleString('id-ID')} di Draft [${v.draftDocs}] (Fisik: ${v.sisaFisik.toLocaleString('id-ID')})</div>`;
            } else {
                sisaBebasHtml = `<span style="color:#059669; font-weight:700;">${v.sisaBatch.toLocaleString('id-ID')}</span>`;
            }

            const totalInfo = (v.totalRequested && v.totalRequested !== v.qtyRequested)
                ? `<div style="font-size:0.68rem; color:#64748b; margin-top:2px;">Total akumulasi: ${v.totalRequested.toLocaleString('id-ID')}</div>`
                : '';

            html += `
                <tr style="border-bottom: 1px solid #e2e8f0; ${idx % 2 === 1 ? 'background:#fafafa;' : ''}">
                    <td style="padding: 0.55rem 0.65rem;">
                        <div style="font-weight: 600; color: #0f172a;">${v.barangNm}</div>
                        <div style="font-size: 0.72rem; color: #64748b; margin-top: 2px;">Baris #${v.rowNum} &bull; ${gradeBadge}</div>
                    </td>
                    <td style="padding: 0.55rem 0.65rem;">
                        <strong style="color: #b45309; font-family: monospace;">${v.batchNo}</strong>
                        ${isFullyBooked ? `<div style="font-size:0.68rem; color:#dc2626; font-weight:700; margin-top:1px;">Habis Ter-booking</div>` : ''}
                    </td>
                    <td style="padding: 0.55rem 0.65rem; text-align: right; font-weight: 700; color: #dc2626; font-family: monospace;">
                        ${v.qtyRequested.toLocaleString('id-ID')}
                        ${totalInfo}
                    </td>
                    <td style="padding: 0.55rem 0.65rem; text-align: right; font-family: monospace;">
                        ${sisaBebasHtml}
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

    // Pengecekan Pelanggaran FIFO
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
                    if (isFullyBooked) continue; // Abaikan batch lama yang sudah 0 / 100% dibooking dokumen draft lain

                    const realAvailableOlder = stockInWarehouse - usedInForm;

                    if (realAvailableOlder > 0.01) {
                        const vKey = `${item.barangId}_${item.grade}_${item.batchNo}_vs_${older.batch_no}`;
                        if (!flaggedKeys.has(vKey)) {
                            flaggedKeys.add(vKey);
                            violations.push({
                                barangNm: item.barangNm,
                                grade: item.grade,
                                chosenBatch: item.batchNo,
                                chosenMasuk: item.chosenOpt.getAttribute('data-masuk') || '-',
                                oldestBatch: older.batch_no,
                                oldestMasuk: older.tgl_terima || older.created_at || '-',
                                oldestSisa: realAvailableOlder.toLocaleString('id-ID')
                            });
                        }
                        break;
                    }
                }
            }
        });

        return violations;
    }

    // Modal Peringatan FIFO
    function openWarningFifoModal(violations) {
        const tbody = document.getElementById('fifoWarningListBody');
        if (!tbody) return;

        let html = '';
        violations.forEach((v, idx) => {
            const gradeBadge = renderGradePillHtml(v.grade, '', '', true);

            html += `
                <tr style="border-bottom: 1px solid #e2e8f0; ${idx % 2 === 1 ? 'background:#fafafa;' : ''}">
                    <td style="padding: 0.55rem 0.65rem;">
                        <div style="font-weight: 600; color: #0f172a;">${v.barangNm}</div>
                        <div style="margin-top: 2px;">${gradeBadge}</div>
                    </td>
                    <td style="padding: 0.55rem 0.65rem;">
                        <strong style="color: #b45309; font-family: monospace;">${v.chosenBatch}</strong>
                        <div style="font-size: 0.72rem; color: #64748b;">Masuk: ${v.chosenMasuk}</div>
                    </td>
                    <td style="padding: 0.55rem 0.65rem; background: #f0fdf4;">
                        <strong style="color: #065f46; font-family: monospace;">${v.oldestBatch}</strong>
                        <div style="font-size: 0.72rem; color: #047857;">Sisa: ${v.oldestSisa} unit &middot; Masuk: ${v.oldestMasuk}</div>
                    </td>
                </tr>
            `;
        });
        tbody.innerHTML = html;

        const modal = document.getElementById('modalWarningFifo');
        if (modal) modal.style.display = 'flex';
    }

    function closeWarningFifoModal() {
        const modal = document.getElementById('modalWarningFifo');
        if (modal) modal.style.display = 'none';
    }

    function applyFixAllToOldestBatch() {
        document.querySelectorAll('#itemsBody tr').forEach(row => {
            const batchSelect = row.querySelector('.batch-select');
            if (batchSelect && batchSelect.options.length > 0 && batchSelect.selectedIndex > 0) {
                batchSelect.selectedIndex = 0;
                onBatchSelect(batchSelect);
            }
        });

        closeWarningFifoModal();
        calculateGrandTotal();
    }

    function syncFifoOverrideHiddenInput(reason) {
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                const modal = document.getElementById('modalConfirmClearRowsPemakaian');
                if (modal && modal.style.display === 'flex') {
                    closeConfirmClearRowsModal();
                }
            }
        });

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

    function proceedOverrideFifoSubmit() {
        if (isSubmitting) return;

        const reasonInput = document.getElementById('override_reason_input');
        const reason = reasonInput ? reasonInput.value.trim() : '';

        if (!reason) {
            const errEl = document.getElementById('overrideReasonError');
            if (errEl) {
                errEl.textContent = 'Harap tuliskan alasan singkat mengapa melompati batch terlama (misal: batch lama rusak / di-karantina).';
                errEl.style.display = 'block';
            }
            reasonInput?.focus();
            return;
        }
        const errEl = document.getElementById('overrideReasonError');
        if (errEl) errEl.style.display = 'none';

        syncFifoOverrideHiddenInput(reason);

        const catatanInput = document.getElementById('catatan_txt');
        if (catatanInput) {
            const prev = catatanInput.value.trim();
            if (!prev.includes(`[OVERRIDE FIFO: ${reason}]`)) {
                catatanInput.value = prev ? `${prev} [OVERRIDE FIFO: ${reason}]` : `[OVERRIDE FIFO: ${reason}]`;
            }
        }

        allowFifoOverride = true;
        closeWarningFifoModal();

        // Jika memerlukan konfirmasi periode bulan sebelumnya, serahkan ke validasi form submit
        if (!previousMonthConfirmed) {
            document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                const modal = document.getElementById('modalConfirmClearRowsPemakaian');
                if (modal && modal.style.display === 'flex') {
                    closeConfirmClearRowsModal();
                }
            }
        });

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

        setSubmittingState(true, 'Menyimpan BPPB...');
        clearFormDraft();
        document.getElementById('pemakaianForm').submit();
    }

    // Modal Grade Shortage (Defisit Grade)
    function openWarningGradeShortageModal(data) {
        const content = document.getElementById('gradeShortageModalContent');
        if (!content) return;

        const info = data.defisit_info;
        if (info) {
            content.innerHTML = `
                <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 0.85rem 1rem; margin-bottom: 0.85rem;">
                    <div style="display: flex; gap: 0.5rem; align-items: flex-start;">
                        <svg width="18" height="18" fill="none" stroke="#d97706" viewBox="0 0 24 24" style="flex-shrink:0;margin-top:2px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <div>
                            <strong style="color: #92400e; font-size: 0.875rem; display: block; margin-bottom: 0.25rem;">
                                Defisit Bahan: ${info.barang_nm} (${info.barang_cd})
                            </strong>
                            <span style="font-size: 0.825rem; color: #78350f; line-height: 1.45; display: block;">
                                Anda memilih alokasi <strong>Khusus Grade ${info.chosen_grade} Saja</strong>, namun saldo fisik Grade ${info.chosen_grade} di gudang ini telah habis sebelum seluruh target produksi tercapai.
                            </span>
                        </div>
                    </div>
                </div>

                <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 0.85rem 1rem;">
                    <div style="display: flex; gap: 0.5rem; align-items: flex-start;">
                        <svg width="18" height="18" fill="none" stroke="#059669" viewBox="0 0 24 24" style="flex-shrink:0;margin-top:2px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <div>
                            <strong style="color: #166534; font-size: 0.875rem; display: block; margin-bottom: 0.25rem;">
                                Stok Fisik di Grade Lain Tersedia:
                            </strong>
                            <span style="font-size: 0.825rem; color: #14532d; line-height: 1.45; display: block;">
                                Di gudang ini masih tersedia saldo fisik <strong>${info.other_grade_label}</strong> sebanyak <strong>${parseFloat(info.other_stock).toLocaleString('id-ID')} ${info.satuan_nm}</strong>.
                            </span>
                        </div>
                    </div>
                </div>
            `;
        }

        const modal = document.getElementById('modalWarningGradeShortage');
        if (modal) modal.style.display = 'flex';
    }

    function closeWarningGradeShortageModal() {
        const modal = document.getElementById('modalWarningGradeShortage');
        if (modal) modal.style.display = 'none';
    }

    function switchBomGradeToCampurAndReload() {
        const btnAll = document.getElementById('btnBomGradeAll');
        if (btnAll) {
            setBomGradeFilter(btnAll, '');
        }
        closeWarningGradeShortageModal();
        tarikBahanResepFifo();
    }

    // Floating Widget Scroll Handler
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

    // Validasi Terpadu Sebelum Submit Form (Header + Baris Item + Stok/FIFO/Periode)
    function validateFormBeforeSubmit() {
        normalizePakaiNoInputValue();
        if (typeof refreshPakaiNoWarningUI === 'function') {
            refreshPakaiNoWarningUI();
        }
        clearAllPemakaianValidationErrors();

        const errors = [];
        let firstErrorElement = null;

        function markError(element, message) {
            if (!element) {
                errors.push(message);
                return;
            }
            applyFieldError(element, message, true);
            errors.push(message);
            if (!firstErrorElement) {
                firstErrorElement = element;
            }
        }

        // 1. Validasi Header Wajib
        const pakaiNoEl = document.getElementById('pakai_no');
        if (!pakaiNoEl || !pakaiNoEl.value.trim()) {
            markError(pakaiNoEl, 'Nomor BPPB wajib diisi.');
        }

        const pakaiTglEl = document.getElementById('pakai_tgl');
        if (!pakaiTglEl || !pakaiTglEl.value) {
            markError(pakaiTglEl, 'Tanggal Produksi wajib diisi.');
        }

        const shiftEl = document.getElementById('shift_cd');
        if (!shiftEl || !shiftEl.value) {
            markError(shiftEl, 'Shift produksi wajib dipilih.');
        }

        const gudangEl = document.getElementById('gudang_id');
        if (gudangEl && !gudangEl.disabled && !gudangEl.value) {
            markError(gudangEl.tagName === 'SELECT' ? gudangEl : null, 'Gudang Asal Barang wajib dipilih.');
        }

        const gudangTujuanEl = document.getElementById('gudang_tujuan_id');
        if (!gudangTujuanEl || !gudangTujuanEl.value) {
            markError(gudangTujuanEl, 'Pabrik Tujuan wajib dipilih.');
        }

        const tujuanEl = document.getElementById('tujuan_pemakaian');
        if (!tujuanEl || !tujuanEl.value) {
            markError(tujuanEl, 'Tujuan Lini Produksi wajib dipilih.');
        }

        if (isPackagingMode()) {
            const targetFgEl = document.getElementById('target_barang_jadi_id');
            if (!targetFgEl || !targetFgEl.value) {
                markError(targetFgEl, 'Target Produk FG wajib dipilih untuk lini pengemasan.');
            }
        }

        // 2. Validasi Baris Item
        const rows = document.querySelectorAll('#itemsBody tr');
        if (rows.length === 0) {
            errors.push('Minimal harus ada 1 baris bahan yang dikeluarkan.');
        } else {
            const seenKeys = new Set();

            rows.forEach((r, idx) => {
                const rowNum = idx + 1;
                const barangSelect = r.querySelector('.barang-select');
                const batchSelect = r.querySelector('.batch-select');
                const gradeInput = r.querySelector('.grade-input');
                const qtyInput = r.querySelector('.qty-input');

                if (!barangSelect || !barangSelect.value) {
                    markError(barangSelect, `Baris #${rowNum}: Nama bahan produksi wajib dipilih.`);
                    return;
                }

                const barangNm = barangSelect.selectedOptions[0]?.textContent?.trim() || 'Barang';
                if (!batchSelect || !batchSelect.value) {
                    markError(batchSelect, `Baris #${rowNum}: Batch & grade untuk "${barangNm}" wajib dipilih.`);
                } else {
                    const gradeCd = (gradeInput?.value || 'A').trim().toUpperCase();
                    const compositeKey = `${barangSelect.value}|${batchSelect.value.trim().toUpperCase()}|${gradeCd}`;
                    if (seenKeys.has(compositeKey)) {
                        markError(batchSelect, `Baris #${rowNum}: Duplikat bahan "${barangNm}" (Batch ${batchSelect.value}, Grade ${gradeCd}). Harap gabungkan kuantitas ke satu baris saja.`);
                    } else {
                        seenKeys.add(compositeKey);
                    }
                }

                const qty = parseFloat(qtyInput?.value || 0);
                if (!qtyInput || isNaN(qty) || qty <= 0) {
                    markError(qtyInput, `Baris #${rowNum}: Qty keluar untuk "${barangNm}" harus lebih besar dari 0.`);
                }
            });
        }

        if (errors.length > 0) {
            showPemakaianValidationErrorBanner(errors);
            if (firstErrorElement) {
                const focusTarget = firstErrorElement._comboboxInput || firstErrorElement;
                focusTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });
                try {
                    focusTarget.focus({ preventScroll: true });
                } catch (err) {
                    try { focusTarget.focus(); } catch (err2) {}
                }
            }
            return false;
        }

        // 3. Cek Pelanggaran Saldo Stok & Komitmen Draft (Hard Stop!)
        const stockViolations = checkStockLimitViolations();
        if (stockViolations.length > 0) {
            openWarningStockLimitModal(stockViolations);
            return false;
        }

        // 4. Cek Pelanggaran Urutan FIFO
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
            const suggestedParts = parsePakaiNoParts(lastSystemSuggestedPakaiNo);
            const isManualSequence = Boolean(
                !currentParts || !suggestedParts || 
                (currentParts.seq !== suggestedParts.seq) || 
                (pakaiNoVal !== lastSystemSuggestedPakaiNo)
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
                    title = 'Peringatan: Nomor Urut Depan BPPB Diubah Manual';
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
                    question: 'Apakah Anda yakin data ini sudah benar dan tetap ingin menyimpan dokumen BPPB ini?'
                });

                return false;
            }
        }

        return true;
    }

    /**
     * =========================================================================
     * PROTEKSI PERIODE BULAN SEBELUMNYA & LIVE SYNC NOMOR BPPB DENGAN BULAN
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

    function initCreatePakaiDateNumberSync() {
        const pakaiTglInput = document.getElementById('pakai_tgl');
        const pakaiNoInput = document.getElementById('pakai_no');
        const pakaiNoHelp = document.getElementById('pakai_no_help');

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
                const isSeqChanged = (currentParts.seq !== suggestedParts.seq);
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
            } else if (currentVal !== lastSystemSuggestedPakaiNo) {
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

            const elPabrik = document.getElementById('lokasi_pabrik');
            const pabrikVal = elPabrik && elPabrik.value ? elPabrik.value : 'MFI';
            const excludeCodeParam = (IS_EDIT && PAKAI_ID > 0) ? `&exclude_id=${encodeURIComponent(PAKAI_ID)}` : '';

            fetch(`/ajax/generate-code?type=bppb&date=${encodeURIComponent(targetDateStr)}&pabrik=${encodeURIComponent(pabrikVal)}${excludeCodeParam}`)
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
            checkAndRenderPakaiNoWarning(); // Live render instan saat ngetik digit depan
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

        // 3. KETIKA TUJUAN PABRIK PRODUKSI DIPILIH (MFI vs BMB)
        window.onLokasiPabrikChanged = function (pabrikVal) {
            if (!pabrikVal) return;
            const tglVal = pakaiTglInput ? pakaiTglInput.value : '';
            fetchAndApplyPakaiCode(tglVal || new Date().toISOString().slice(0, 10), `tujuan ${pabrikVal}`);
        };

        // Inisialisasi status warning nomor BPPB saat form pertama kali dimuat
        checkAndRenderPakaiNoWarning();
    }

    /**
     * =========================================================================
     * ANTI DOUBLE SUBMISSION & SCREEN LOCK LOADING STATE
     * =========================================================================
     */
    let isSubmitting = false;
    let submitSafetyTimeout = null;
    let duplicateBppbConfirmed = false;

    function escapeHtmlSafe(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function openDuplicateWarningModal(matches) {
        const modal = document.getElementById('modalWarningDuplicatePemakaian');
        const listEl = document.getElementById('mwdMatchesList');
        const summaryEl = document.getElementById('mwdSummaryText');
        if (!modal || !listEl) return;

        const selectedTargetFgId = parseInt(document.getElementById('target_barang_jadi_id')?.value || '0', 10) || 0;
        const sortedMatches = [...matches].sort((a, b) => {
            if (!selectedTargetFgId) return 0;
            const aMatch = Number(a.target_barang_jadi_id || 0) === selectedTargetFgId ? 1 : 0;
            const bMatch = Number(b.target_barang_jadi_id || 0) === selectedTargetFgId ? 1 : 0;
            return bMatch - aMatch;
        });

        if (summaryEl) {
            summaryEl.textContent = selectedTargetFgId > 0
                ? `Ditemukan ${sortedMatches.length} dokumen BPPB aktif dengan tanggal, shift, tujuan, dan target produk FG yang sama:`
                : `Ditemukan ${sortedMatches.length} dokumen BPPB aktif dengan tanggal, shift, dan tujuan yang sama:`;
        }

        listEl.innerHTML = sortedMatches.map(m => {
            const targetFgLabel = m.target_fg_label || m.target_barang_nm || '';
            const targetHtml = targetFgLabel
                ? `<div style="font-size: 0.78rem; color: #334155; font-weight: 600; margin-top: 4px;">Target Produk FG: <span style="color: #0f172a;">${escapeHtmlSafe(targetFgLabel)}</span></div>`
                : '';

            const creatorName = m.creator_name || m.created_by || 'Sistem';

            const itemsHtml = (m.items || []).map(it => {
                const qtyFmt = Number(it.qty || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });
                return `<span style="display: inline-block; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 6px; padding: 2px 7px; font-size: 0.74rem; color: #334155;">${escapeHtmlSafe(it.barang_nm)} <strong style="color: #0f172a;">${qtyFmt} ${escapeHtmlSafe(it.satuan)}</strong></span>`;
            }).join(' ');

            const extraCount = (m.total_items || 0) - (m.items || []).length;
            const moreHtml = extraCount > 0
                ? `<span style="font-size: 0.73rem; color: #64748b;">+${extraCount} bahan lainnya</span>`
                : '';

            return `
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.85rem 1rem;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.75rem;">
                        <div>
                            <a href="${escapeHtmlSafe(m.show_url)}" target="_blank" rel="noopener" style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-weight: 700; font-size: 0.9rem; color: #0f172a; text-decoration: underline;">
                                ${escapeHtmlSafe(m.pakai_no)}
                            </a>
                            <span style="margin-left: 0.4rem; font-size: 0.72rem; font-weight: 600; color: #334155; background: #ffffff; border: 1px solid #e2e8f0; padding: 2px 6px; border-radius: 5px;">
                                ${escapeHtmlSafe(m.status_label)}
                            </span>
                            ${targetHtml}
                        </div>
                        <div style="text-align: right; font-size: 0.74rem; color: #64748b; white-space: nowrap; line-height: 1.4;">
                            <div>Shift ${escapeHtmlSafe(m.shift_cd)} &bull; ${escapeHtmlSafe(m.lokasi_pabrik)}</div>
                            <div>Input ${escapeHtmlSafe(m.created_at)} oleh ${escapeHtmlSafe(creatorName)}</div>
                        </div>
                    </div>
                    <div style="margin-top: 0.5rem; display: flex; flex-wrap: wrap; gap: 0.35rem; align-items: center;">
                        ${itemsHtml} ${moreHtml}
                    </div>
                </div>
            `;
        }).join('');

        modal.style.display = 'flex';
    }

    function closeDuplicateWarningModal() {
        const modal = document.getElementById('modalWarningDuplicatePemakaian');
        if (modal) modal.style.display = 'none';
    }

    async function checkDuplicateBppbBeforeSubmit(form) {
        const checkUrl = window.appConfig?.checkDuplicateUrl;
        if (!checkUrl) {
            duplicateBppbConfirmed = true;
            setSubmittingState(true, 'Menyimpan BPPB...');
            clearFormDraft();
            form.submit();
            return;
        }

        const pakaiTgl = document.getElementById('pakai_tgl')?.value || '';
        const shiftCd = document.getElementById('shift_cd')?.value || '';
        const lokasiPabrik = document.getElementById('lokasi_pabrik')?.value || '';
        const gudangTujuanId = document.getElementById('gudang_tujuan_id')?.value || '';
        const tujuanPemakaian = document.getElementById('tujuan_pemakaian')?.value || '';
        const targetBarangJadiId = document.getElementById('target_barang_jadi_id')?.value || '';

        const params = new URLSearchParams({
            pakai_tgl: pakaiTgl,
            shift_cd: shiftCd,
            lokasi_pabrik: lokasiPabrik,
            gudang_tujuan_id: gudangTujuanId,
            tujuan_pemakaian: tujuanPemakaian,
            target_barang_jadi_id: targetBarangJadiId,
        });
        if (PAKAI_ID > 0) {
            params.set('exclude_pakai_id', String(PAKAI_ID));
        }

        setSubmittingState(true, 'Memeriksa duplikat...');

        try {
            const resp = await fetch(`${checkUrl}?${params.toString()}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!resp.ok) {
                throw new Error('Duplicate check HTTP ' + resp.status);
            }

            const data = await resp.json();
            if (data && data.exists && Array.isArray(data.matches) && data.matches.length > 0) {
                setSubmittingState(false);
                openDuplicateWarningModal(data.matches);
                return;
            }
        } catch (err) {
            console.warn('Gagal memeriksa duplikat BPPB, melanjutkan penyimpanan:', err);
        }

        duplicateBppbConfirmed = true;
        setSubmittingState(true, 'Menyimpan BPPB...');
        clearFormDraft();
        form.submit();
    }

    function setSubmittingState(isSubmittingNow, customText = 'Menyimpan BPPB...') {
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

        // Overlay pelindung seluruh layar agar tidak bisa diklik dobel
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
                            <strong style="color: #0f172a; font-size: 0.95rem; display: block;">Sedang Menyimpan Data BPPB...</strong>
                            <span style="color: #64748b; font-size: 0.8rem;">Mohon tunggu, sistem sedang memproses dokumen &amp; alokasi stok. Jangan menutup jendela.</span>
                        </div>
                    </div>
                `;
                document.body.appendChild(overlay);
            } else {
                overlay.style.display = 'flex';
            }

            // Safety timeout 20 detik jika terjadi kendala jaringan agar UI tidak terkunci permanen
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

    function addExistingItemRow(item) {
        const itemObj = BARANG_LIST.find(b => parseInt(b.barang_id, 10) === parseInt(item.barang_id, 10));
        const itemCat = item.kategori || itemObj?.kategori_kelompok || '';
        const tr = addRow(itemCat);

        const barangSelect = tr.querySelector('.barang-select');
        const batchSelect = tr.querySelector('.batch-select');
        const qtyInput = tr.querySelector('.qty-input');
        const hargaInput = tr.querySelector('.harga-input');
        const gradeInput = tr.querySelector('.grade-input');
        const stokIdInput = tr.querySelector('.stok-id-input');
        const satuanEl = tr.querySelector('.row-satuan');

        if (barangSelect) {
            barangSelect.value = item.barang_id;
            syncSearchableSelect(barangSelect);
            const opt = barangSelect.options[barangSelect.selectedIndex];
            if (satuanEl) {
                satuanEl.innerText = opt?.getAttribute('data-satuan') || item.satuan || '-';
            }
        }

        const resolvedGrade = item.grade_cd || item.grade || 'A';
        if (qtyInput && item.qty_keluar !== undefined && item.qty_keluar !== null) {
            qtyInput.value = parseFloat(item.qty_keluar);
        }
        if (hargaInput) hargaInput.value = item.harga_satuan || 0;
        if (gradeInput) gradeInput.value = resolvedGrade;
        if (stokIdInput) stokIdInput.value = item.stok_id || '';

        const gudangId = getSelectedGudangId();
        if (!gudangId || !item.barang_id) {
            calcRow(qtyInput || barangSelect);
            return;
        }

        const baseUrl = window.appConfig?.batchesUrl || '/gudang/pemakaian/batches';
        const excludeParam = PAKAI_ID > 0 ? `&exclude_pakai_id=${encodeURIComponent(PAKAI_ID)}` : '';
        const url = `${baseUrl}?gudang_id=${encodeURIComponent(gudangId)}&barang_id=${encodeURIComponent(item.barang_id)}${excludeParam}`;

        fetch(url)
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(res => {
                if (res.status === 'success') {
                    tr._allBatches = res.batches || [];
                    renderRowGradeFilterPills(tr, tr._allBatches, '');
                    renderBatchOptionsInRow(tr, '', item.batch_no || null);

                    if (batchSelect && item.batch_no && batchSelect.value !== item.batch_no) {
                        const exMeta = resolveGradeMeta(resolvedGrade);
                        const fallbackOpt = document.createElement('option');
                        fallbackOpt.value = item.batch_no;
                        fallbackOpt.dataset.stokId = item.stok_id || '';
                        fallbackOpt.dataset.grade = exMeta.code;
                        fallbackOpt.dataset.gradeLabel = exMeta.label;
                        fallbackOpt.dataset.gradeTone = exMeta.tone;
                        fallbackOpt.dataset.sisa = String(parseFloat(item.qty_keluar || 0));
                        fallbackOpt.dataset.sisaBebas = String(parseFloat(item.qty_keluar || 0));
                        fallbackOpt.dataset.draftQty = '0';
                        fallbackOpt.dataset.harga = String(item.harga_satuan || 0);
                        fallbackOpt.selected = true;
                        fallbackOpt.textContent = `${item.batch_no} · [${exMeta.label}] (Batch Eksisting Dokumen)`;
                        batchSelect.insertBefore(fallbackOpt, batchSelect.firstChild);
                        batchSelect.value = item.batch_no;
                    }

                    if (qtyInput && item.qty_keluar !== undefined && item.qty_keluar !== null) {
                        qtyInput.value = parseFloat(item.qty_keluar);
                    }
                    if (batchSelect) {
                        onBatchSelect(batchSelect);
                        if (qtyInput && item.qty_keluar !== undefined && item.qty_keluar !== null) {
                            qtyInput.value = parseFloat(item.qty_keluar);
                        }
                    }
                    calcRow(qtyInput || batchSelect);
                    calculateGrandTotal();
                }
            })
            .catch(err => {
                console.error(err);
                if (batchSelect && item.batch_no) {
                    batchSelect.innerHTML = `<option value="${escapeHtmlGrade(item.batch_no)}" selected>${escapeHtmlGrade(item.batch_no)}</option>`;
                }
                calcRow(qtyInput || batchSelect);
            });
    }

    // Inisialisasi awal saat dokumen siap (dengan hidrasi edit atau pemulihan draft otomatis)
    function init() {
        if (IS_EDIT && EXISTING_ITEMS.length > 0) {
            EXISTING_ITEMS.forEach(item => addExistingItemRow(item));
        } else {
            const restored = restoreFormDraft();
            if (!restored) {
                addRow();
            }
        }
        if (!IS_EDIT && !SKIP_DRAFT_RESTORE) {
            startDraftHeartbeat();
            touchDraftTimestamp();
        }
        updateSidebarInfo();
        initSearchableSelect('tujuan_pemakaian', { placeholder: '-- Pilih Lini Produksi --' });
        initSearchableSelect('target_barang_jadi_id', { placeholder: '-- Pilih Target Produk FG --' });
        initSearchableSelect('bom_select', { placeholder: '-- Pilih Formula Resep Standar --', minDropdownWidth: 380 });
        filterBomOptionsByContext({ autoSelectSingle: false });
        initFloatingWidget();
        initCreatePakaiDateNumberSync();

        const btnConfirmPrev = document.getElementById('btnConfirmSubmitPreviousMonth');
        if (btnConfirmPrev) {
            btnConfirmPrev.addEventListener('click', function () {
                if (isSubmitting) return;
                previousMonthConfirmed = true;
                closePreviousMonthModal();
                clearFormDraft();
                setSubmittingState(true, 'Menyimpan BPPB...');
                document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                const modal = document.getElementById('modalConfirmClearRowsPemakaian');
                if (modal && modal.style.display === 'flex') {
                    closeConfirmClearRowsModal();
                }
            }
        });

        const form = document.getElementById('pemakaianForm');
                if (form) {
                    form.submit();
                }
            });
        }

        document.getElementById('tujuan_pemakaian')?.addEventListener('change', () => {
            updateSidebarInfo();
            triggerAutoSave();
        });
        document.getElementById('tujuan_pemakaian')?.addEventListener('input', () => {
            updateSidebarInfo();
            triggerAutoSave();
        });
        document.getElementById('target_barang_jadi_id')?.addEventListener('change', () => {
            filterBomOptionsByContext({ autoSelectSingle: true });
            triggerAutoSave();
        });
        (document.getElementById('bom_select') || document.getElementById('bom_id'))?.addEventListener('change', () => {
            syncBomTargetUnitLabel();
            triggerAutoSave();
        });
        syncBomTargetUnitLabel();
        document.getElementById('gudang_tujuan_id')?.addEventListener('change', () => {
            updateSidebarInfo();
            triggerAutoSave();
        });
        document.getElementById('gudang_id')?.addEventListener('change', (e) => {
            onGudangChanged(e);
            triggerAutoSave();
        });

        // Auto-save debounced listener pada perubahan form
        document.getElementById('pemakaianForm')?.addEventListener('input', () => {
            triggerAutoSave();
        });
        document.getElementById('pemakaianForm')?.addEventListener('change', () => {
            triggerAutoSave();
        });

        // Simpan langsung saat window sebelum unload (refresh / F5 / pindah tab)
        window.addEventListener('beforeunload', () => {
            if (!isDraftPurged) {
                saveFormDraft();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                const modal = document.getElementById('modalConfirmClearRowsPemakaian');
                if (modal && modal.style.display === 'flex') {
                    closeConfirmClearRowsModal();
                }
            }
        });

        const form = document.getElementById('pemakaianForm');
        if (form) {
            ['pakai_tgl', 'shift_cd', 'gudang_tujuan_id', 'tujuan_pemakaian', 'target_barang_jadi_id'].forEach(fieldId => {
                document.getElementById(fieldId)?.addEventListener('change', () => {
                    duplicateBppbConfirmed = false;
                });
            });

            const btnConfirmDuplicate = document.getElementById('btnConfirmSubmitDuplicate');
            if (btnConfirmDuplicate) {
                btnConfirmDuplicate.addEventListener('click', () => {
                    if (isSubmitting) return;
                    closeDuplicateWarningModal();
                    duplicateBppbConfirmed = true;
                    setSubmittingState(true, 'Menyimpan BPPB...');
                    clearFormDraft();
                    form.submit();
                });
            }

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

                if (!duplicateBppbConfirmed && window.appConfig?.checkDuplicateUrl) {
                    e.preventDefault();
                    e.stopPropagation();
                    checkDuplicateBppbBeforeSubmit(form);
                    return false;
                }

                setSubmittingState(true, 'Menyimpan BPPB...');
                // Bersihkan draft tersimpan saat berhasil submit
                clearFormDraft();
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

    // Ekspos fungsi ke global namespace agar dapat dipanggil dari inline HTML onclick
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
        calcRow,
        calculateGrandTotal,
        autoSplitBatchForRow,
        splitSpecificRowFromModal,
        applyAutoSplitAllViolations,
        closeWarningStockLimitModal,
        closeWarningFifoModal,
        applyFixAllToOldestBatch,
        proceedOverrideFifoSubmit,
        closeWarningGradeShortageModal,
        switchBomGradeToCampurAndReload,
        clearAndResetDraft,
        saveFormDraft,
        restoreFormDraft,
        clearFormDraft,
        closePreviousMonthModal,
        closeDuplicateWarningModal,
        openConfirmClearRowsModal,
        closeConfirmClearRowsModal,
        executeClearAllRows,
        fillMaxQtyForRow,
        updateSisaStokCell,
        autoSplitFifoStrict,
        takeMaxAllBatches,
    };

    // Alias global untuk fungsi-fungsi lama agar kompatibel
    window.fillMaxQtyForRow = fillMaxQtyForRow;
    window.updateSisaStokCell = updateSisaStokCell;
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
    window.takeMaxAllBatches = takeMaxAllBatches;
    window.calcRow = calcRow;
    window.autoSplitBatchForRow = autoSplitBatchForRow;
    window.splitSpecificRowFromModal = splitSpecificRowFromModal;
    window.applyAutoSplitAllViolations = applyAutoSplitAllViolations;
    window.closeWarningStockLimitModal = closeWarningStockLimitModal;
    window.closeWarningFifoModal = closeWarningFifoModal;
    window.applyFixAllToOldestBatch = applyFixAllToOldestBatch;
    window.proceedOverrideFifoSubmit = proceedOverrideFifoSubmit;
    window.closeWarningGradeShortageModal = closeWarningGradeShortageModal;
    window.switchBomGradeToCampurAndReload = switchBomGradeToCampurAndReload;
    window.clearAndResetDraft = clearAndResetDraft;
    window.closePreviousMonthModal = closePreviousMonthModal;
    window.openConfirmClearRowsModal = openConfirmClearRowsModal;
    window.closeConfirmClearRowsModal = closeConfirmClearRowsModal;
    window.executeClearAllRows = executeClearAllRows;

})();
