/**
 * =========================================================================
 * ERP PT MIRASA - GLOBAL TOAST NOTIFICATION SYSTEM
 * Reusable across all modules. XSS-safe (textContent only for dynamic text).
 * =========================================================================
 */
(function (window, document) {
    'use strict';

    const MAX_CONCURRENT_TOASTS = 4;
    const VALID_TYPES = ['success', 'error', 'warning', 'info'];

    const ICON_PATHS = {
        success: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        error: 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        warning: 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
        info: 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'
    };

    function getOrCreateContainer() {
        let container = document.getElementById('erpToastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'erpToastContainer';
            container.setAttribute('aria-live', 'polite');
            container.setAttribute('aria-label', 'Notifikasi Sistem');
            document.body.appendChild(container);
        }
        return container;
    }

    function createSvgIcon(pathD, size) {
        const svgNS = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(svgNS, 'svg');
        svg.setAttribute('width', String(size));
        svg.setAttribute('height', String(size));
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('aria-hidden', 'true');

        const path = document.createElementNS(svgNS, 'path');
        path.setAttribute('stroke-linecap', 'round');
        path.setAttribute('stroke-linejoin', 'round');
        path.setAttribute('stroke-width', '2');
        path.setAttribute('d', pathD);

        svg.appendChild(path);
        return svg;
    }

    function dismissToast(toastEl) {
        if (!toastEl || toastEl.dataset.leaving === '1') return;
        toastEl.dataset.leaving = '1';

        if (toastEl._erpTimerId) {
            clearTimeout(toastEl._erpTimerId);
            toastEl._erpTimerId = null;
        }

        toastEl.classList.remove('is-visible');
        toastEl.classList.add('is-leaving');

        setTimeout(function () {
            if (toastEl.parentNode) {
                toastEl.parentNode.removeChild(toastEl);
            }
        }, 220);
    }

    function enforceMaxToasts(container) {
        const activeToasts = Array.from(container.querySelectorAll('.erp-toast:not(.is-leaving)'));
        while (activeToasts.length >= MAX_CONCURRENT_TOASTS) {
            const oldest = activeToasts.shift();
            if (oldest) {
                dismissToast(oldest);
            }
        }
    }

    function stripEmoji(text) {
        if (text === null || text === undefined) {
            return '';
        }
        return String(text)
            .replace(/[\u{1F000}-\u{1FAFF}\u{2600}-\u{27BF}\uFE0F\u200D]/gu, '')
            .replace(/\p{Extended_Pictographic}/gu, '')
            .replace(/[ \t]{2,}/g, ' ')
            .trim();
    }

    /**
     * Tampilkan Global Toast Notification
     * @param {Object} options
     * @param {'success'|'error'|'warning'|'info'} [options.type='info']
     * @param {string} [options.title='']
     * @param {string} [options.message='']
     * @param {string[]} [options.items=[]]
     * @param {number} [options.duration]
     */
    function showErpToast(options) {
        const opts = options && typeof options === 'object' ? options : {};
        const type = VALID_TYPES.indexOf(opts.type) !== -1 ? opts.type : 'info';
        const title = opts.title ? stripEmoji(opts.title) : '';
        const message = opts.message ? stripEmoji(opts.message) : '';
        const items = Array.isArray(opts.items)
            ? opts.items
                .map(function (i) { return (i !== null && i !== undefined) ? stripEmoji(i) : ''; })
                .filter(function (i) { return i !== ''; })
            : [];

        let duration;
        if (typeof opts.duration === 'number' && !isNaN(opts.duration)) {
            duration = opts.duration;
        } else {
            duration = (type === 'error' && items.length > 0) ? 7000 : 4500;
        }

        const container = getOrCreateContainer();
        enforceMaxToasts(container);

        const toast = document.createElement('div');
        toast.className = 'erp-toast erp-toast--' + type;
        toast.setAttribute('role', (type === 'error' || type === 'warning') ? 'alert' : 'status');

        const iconWrap = document.createElement('div');
        iconWrap.className = 'erp-toast-icon';
        iconWrap.appendChild(createSvgIcon(ICON_PATHS[type], 18));

        const body = document.createElement('div');
        body.className = 'erp-toast-body';

        if (title) {
            const titleEl = document.createElement('div');
            titleEl.className = 'erp-toast-title';
            titleEl.textContent = title;
            body.appendChild(titleEl);
        }

        if (message) {
            const msgEl = document.createElement('div');
            msgEl.className = 'erp-toast-message';
            msgEl.textContent = message;
            body.appendChild(msgEl);
        }

        if (items.length > 0) {
            const listEl = document.createElement('ul');
            listEl.className = 'erp-toast-list';
            items.forEach(function (itemText) {
                const li = document.createElement('li');
                li.textContent = String(itemText);
                listEl.appendChild(li);
            });
            body.appendChild(listEl);
        }

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'erp-toast-close';
        closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
        closeBtn.appendChild(createSvgIcon('M6 18L18 6M6 6l12 12', 14));
        closeBtn.addEventListener('click', function () {
            dismissToast(toast);
        });

        toast.appendChild(iconWrap);
        toast.appendChild(body);
        toast.appendChild(closeBtn);
        container.appendChild(toast);

        // Trigger enter transition
        window.requestAnimationFrame(function () {
            window.requestAnimationFrame(function () {
                toast.classList.add('is-visible');
            });
        });

        // Auto-dismiss with pause on hover
        if (duration > 0) {
            let remaining = duration;
            let startTime = Date.now();

            const startTimer = function () {
                startTime = Date.now();
                toast._erpTimerId = setTimeout(function () {
                    dismissToast(toast);
                }, remaining);
            };

            const pauseTimer = function () {
                if (toast._erpTimerId) {
                    clearTimeout(toast._erpTimerId);
                    toast._erpTimerId = null;
                    remaining = Math.max(0, remaining - (Date.now() - startTime));
                }
            };

            toast.addEventListener('mouseenter', pauseTimer);
            toast.addEventListener('mouseleave', function () {
                if (toast.dataset.leaving !== '1' && remaining > 0) {
                    startTimer();
                }
            });

            startTimer();
        }

        return toast;
    }

    function makeVariantHelper(type) {
        return function (titleOrMessage, messageOrOptions, extraOptions) {
            if (titleOrMessage && typeof titleOrMessage === 'object') {
                return showErpToast(Object.assign({}, titleOrMessage, { type: type }));
            }
            const opts = (extraOptions && typeof extraOptions === 'object') ? Object.assign({}, extraOptions) : {};
            opts.type = type;
            if (typeof messageOrOptions === 'string') {
                opts.title = titleOrMessage || '';
                opts.message = messageOrOptions;
            } else {
                if (messageOrOptions && typeof messageOrOptions === 'object') {
                    Object.assign(opts, messageOrOptions);
                }
                opts.message = titleOrMessage ? String(titleOrMessage) : (opts.message || '');
            }
            return showErpToast(opts);
        };
    }

    window.showErpToast = showErpToast;
    window.erpToast = {
        success: makeVariantHelper('success'),
        error: makeVariantHelper('error'),
        warning: makeVariantHelper('warning'),
        info: makeVariantHelper('info')
    };

    function flushErpFlashMessages() {
        const flash = window.erpFlashMessages;
        if (!flash || typeof flash !== 'object') {
            return;
        }

        if (flash.success) {
            showErpToast({
                type: 'success',
                title: 'Berhasil',
                message: flash.success,
                duration: 5000
            });
        }

        if (flash.warning) {
            showErpToast({
                type: 'warning',
                title: 'Perhatian',
                message: flash.warning,
                duration: 6000
            });
        }

        if (flash.error) {
            showErpToast({
                type: 'error',
                title: 'Terjadi Kesalahan',
                message: flash.error,
                duration: 7000
            });
        }

        if (Array.isArray(flash.errors) && flash.errors.length > 0) {
            showErpToast({
                type: 'error',
                title: 'Silakan periksa kembali input formulir Anda:',
                items: flash.errors,
                duration: 7500
            });
        }

        window.erpFlashMessages = null;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', flushErpFlashMessages);
    } else {
        flushErpFlashMessages();
    }
})(window, document);
