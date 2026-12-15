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
