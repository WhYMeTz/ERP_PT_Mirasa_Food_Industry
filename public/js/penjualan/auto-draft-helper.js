/**
 * Shared Auto-Save & Restore Draft Manager for Penjualan Forms
 * ERP PT Mirasa Food Industry
 */
window.initPenjualanAutoDraft = function (config) {
    if (!config || !config.storageKey || !config.formId) return null;

    const storageKey = config.storageKey;
    const form = document.getElementById(config.formId);
    const banner = document.getElementById(config.bannerId || 'erpDraftRestoreBanner');
    const badge = document.getElementById(config.badgeId || 'erpDraftBadge');
    const maxAgeMs = config.maxAgeMs || (2 * 60 * 60 * 1000);
    if (!form) return null;

    let saveTimer = null;
    let isRestoring = false;

    const showBadge = (visible) => {
        if (badge) badge.style.display = visible ? 'inline-flex' : 'none';
    };

    const showBanner = (visible) => {
        if (banner) banner.style.display = visible ? 'flex' : 'none';
    };

    const clearStorage = () => {
        try {
            localStorage.removeItem(storageKey);
        } catch (e) {}
        showBadge(false);
        showBanner(false);
    };

    const saveNow = () => {
        if (isRestoring || typeof config.serialize !== 'function') return;
        try {
            const payload = config.serialize(form);
            if (!payload) {
                try { localStorage.removeItem(storageKey); } catch (e) {}
                showBadge(false);
                return;
            }
            payload.saved_at = Date.now();
            localStorage.setItem(storageKey, JSON.stringify(payload));
            showBadge(true);
        } catch (e) {}
    };

    const scheduleSave = () => {
        if (isRestoring) return;
        clearTimeout(saveTimer);
        saveTimer = setTimeout(saveNow, 350);
    };

    const restoreNow = () => {
        if (config.skipRestore) return false;
        let raw = null;
        try {
            raw = localStorage.getItem(storageKey);
        } catch (e) {}
        if (!raw) return false;

        let draft = null;
        try {
            draft = JSON.parse(raw);
        } catch (e) {
            clearStorage();
            return false;
        }

        if (!draft || typeof draft !== 'object') {
            clearStorage();
            return false;
        }
        if (draft.saved_at && (Date.now() - draft.saved_at > maxAgeMs)) {
            clearStorage();
            return false;
        }

        isRestoring = true;
        try {
            const restored = typeof config.restore === 'function' ? config.restore(draft, form) : false;
            if (restored) {
                showBanner(true);
                showBadge(true);
            }
            return Boolean(restored);
        } finally {
            isRestoring = false;
        }
    };

    form.addEventListener('input', scheduleSave);
    form.addEventListener('change', scheduleSave);

    const manager = {
        scheduleSave,
        saveNow,
        clearStorage,
        discard: () => {
            clearStorage();
            if (typeof config.onDiscard === 'function') {
                config.onDiscard(form);
            } else {
                window.location.reload();
            }
        }
    };

    window.discardErpFormDraft = manager.discard;
    window.__activePenjualanDraftManager = manager;

    restoreNow();
    return manager;
};

/**
 * Generic Auto-Save & Restore Draft Manager for ERP Forms (Produksi, Rework, Packaging, HPP, dll.)
 */
window.initErpAutoDraft = function (config) {
    if (!config || !config.storageKey || !config.formId) return null;

    const storageKey = config.storageKey;
    const form = document.getElementById(config.formId);
    const banner = document.getElementById(config.bannerId || 'erpDraftRestoreBanner');
    const badge = document.getElementById(config.badgeId || 'erpDraftBadge');
    const maxAgeMs = config.maxAgeMs || (2 * 60 * 60 * 1000);
    if (!form) return null;

    const excludeNames = new Set(['_token', '_method', ...(config.excludeNames || [])]);
    let saveTimer = null;
    let isRestoring = false;
    let isInitializing = true;
    setTimeout(() => { isInitializing = false; }, 250);

    const showBadge = (visible) => {
        if (badge) badge.style.display = visible ? 'inline-flex' : 'none';
    };

    const showBanner = (visible) => {
        if (banner) banner.style.display = visible ? 'flex' : 'none';
    };

    const clearStorage = () => {
        try {
            localStorage.removeItem(storageKey);
        } catch (e) {}
        showBadge(false);
        showBanner(false);
    };

    const serializeForm = () => {
        const fields = {};
        const elements = form.querySelectorAll('input, select, textarea');
        elements.forEach((el) => {
            if (!el || el.dataset.noDraft === 'true') return;
            const type = (el.type || '').toLowerCase();
            if (type === 'file' || type === 'password' || type === 'submit' || type === 'button' || type === 'reset') return;

            const key = el.name ? el.name : (el.id ? ('#' + el.id) : null);
            if (!key || excludeNames.has(key)) return;

            if (type === 'radio') {
                if (el.checked) fields[key] = el.value;
            } else if (type === 'checkbox') {
                if (key.endsWith('[]')) {
                    if (!Array.isArray(fields[key])) fields[key] = [];
                    if (el.checked) fields[key].push(el.value);
                } else {
                    fields[key] = Boolean(el.checked);
                }
            } else if (el.tagName === 'SELECT' && el.multiple) {
                fields[key] = Array.from(el.selectedOptions).map((opt) => opt.value);
            } else {
                fields[key] = el.value;
            }
        });

        const payload = {
            fields,
            saved_at: Date.now()
        };

        if (typeof config.getMeta === 'function') {
            payload.meta = config.getMeta(form);
        }
        return payload;
    };

    const saveNow = () => {
        if (isRestoring || isInitializing) return;
        try {
            const payload = serializeForm();
            localStorage.setItem(storageKey, JSON.stringify(payload));
            showBadge(true);
        } catch (e) {}
    };

    const scheduleSave = () => {
        if (isRestoring || isInitializing) return;
        clearTimeout(saveTimer);
        saveTimer = setTimeout(saveNow, 350);
    };

    const restoreNow = () => {
        if (config.skipRestore) return false;
        let raw = null;
        try {
            raw = localStorage.getItem(storageKey);
        } catch (e) {}
        if (!raw) return false;

        let draft = null;
        try {
            draft = JSON.parse(raw);
        } catch (e) {
            clearStorage();
            return false;
        }

        if (!draft || typeof draft !== 'object' || !draft.fields) {
            clearStorage();
            return false;
        }
        if (draft.saved_at && (Date.now() - draft.saved_at > maxAgeMs)) {
            clearStorage();
            return false;
        }

        isRestoring = true;
        try {
            if (typeof config.beforeRestore === 'function') {
                config.beforeRestore(draft, form);
            }

            const fields = draft.fields;
            const elements = form.querySelectorAll('input, select, textarea');
            elements.forEach((el) => {
                if (!el || el.dataset.noDraft === 'true') return;
                const type = (el.type || '').toLowerCase();
                if (type === 'file' || type === 'password' || type === 'submit' || type === 'button' || type === 'reset') return;

                const key = el.name ? el.name : (el.id ? ('#' + el.id) : null);
                if (!key || excludeNames.has(key) || !(key in fields)) return;

                const val = fields[key];
                if (type === 'radio') {
                    el.checked = (el.value === String(val));
                } else if (type === 'checkbox') {
                    if (key.endsWith('[]') && Array.isArray(val)) {
                        el.checked = val.includes(el.value);
                    } else {
                        el.checked = Boolean(val);
                    }
                } else if (el.tagName === 'SELECT' && el.multiple && Array.isArray(val)) {
                    Array.from(el.options).forEach((opt) => {
                        opt.selected = val.includes(opt.value);
                    });
                } else {
                    el.value = val !== null && val !== undefined ? String(val) : '';
                }

                if (config.triggerChangeOnRestore !== false) {
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });

            if (typeof config.onRestore === 'function') {
                config.onRestore(draft, form);
            }

            showBanner(true);
            showBadge(true);
            return true;
        } finally {
            isRestoring = false;
        }
    };

    form.addEventListener('input', scheduleSave);
    form.addEventListener('change', scheduleSave);

    // Hapus draft saat form benar-benar disubmit (baik submit normal maupun form.submit() dari modal konfirmasi)
    const origSubmit = form.submit.bind(form);
    form.submit = function () {
        clearStorage();
        return origSubmit();
    };
    form.addEventListener('submit', function (e) {
        if (!e.defaultPrevented) {
            clearStorage();
        }
    });

    const manager = {
        scheduleSave,
        saveNow,
        clearStorage,
        discard: () => {
            clearStorage();
            if (typeof config.onDiscard === 'function') {
                config.onDiscard(form);
            } else {
                window.location.reload();
            }
        }
    };

    window.discardErpFormDraft = manager.discard;
    window.__activeErpDraftManager = manager;

    restoreNow();
    return manager;
};
