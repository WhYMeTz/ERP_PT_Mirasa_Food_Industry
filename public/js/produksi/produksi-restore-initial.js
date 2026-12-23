(function () {
    'use strict';

    let lastTriggerElement = null;

    function getModalElement() {
        return document.getElementById('modalRestoreInitial');
    }

    function getFocusableElements(container) {
        return Array.from(
            container.querySelectorAll(
                'button:not([disabled]), [href], input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
            )
        ).filter(function (el) {
            return el.offsetParent !== null;
        });
    }

    function openRestoreInitialModal(options) {
        const modal = getModalElement();
        if (!modal) {
            return;
        }

        const cfg = options || {};
        const form = document.getElementById('formRestoreInitial');
        const spkNoEl = document.getElementById('restoreSpkNoText');
        const spkMetaEl = document.getElementById('restoreSpkMetaText');
        const compWrap = document.getElementById('restoreComparisonWrap');
        const currBiayaEl = document.getElementById('restoreCurrentBiayaText');
        const baseBiayaEl = document.getElementById('restoreBaselineBiayaText');
        const currHppEl = document.getElementById('restoreCurrentHppText');
        const baseHppEl = document.getElementById('restoreBaselineHppText');
        const reasonInput = document.getElementById('restoreInitialReason');
        const returnTabInput = document.getElementById('restoreReturnTab');
        const submitBtn = document.getElementById('btnConfirmRestoreInitial');

        if (form && cfg.actionUrl) {
            form.action = cfg.actionUrl;
        }
        if (spkNoEl) {
            spkNoEl.textContent = cfg.spkNo || '-';
        }
        if (spkMetaEl) {
            spkMetaEl.textContent = cfg.spkMeta || '';
            spkMetaEl.hidden = !cfg.spkMeta;
        }
        if (returnTabInput) {
            returnTabInput.value = cfg.returnTab || '';
        }

        const hasComparison = Boolean(cfg.currentBiaya && cfg.baselineBiaya && cfg.currentHpp && cfg.baselineHpp);
        if (compWrap) {
            compWrap.hidden = !hasComparison;
        }
        if (hasComparison) {
            if (currBiayaEl) currBiayaEl.textContent = cfg.currentBiaya;
            if (baseBiayaEl) baseBiayaEl.textContent = cfg.baselineBiaya;
            if (currHppEl) currHppEl.textContent = cfg.currentHpp;
            if (baseHppEl) baseHppEl.textContent = cfg.baselineHpp;
        }

        if (reasonInput) {
            reasonInput.value = '';
        }

        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.removeAttribute('aria-busy');
            const labelEl = submitBtn.querySelector('.btn-restore-confirm-label');
            if (labelEl) {
                labelEl.textContent = 'Konfirmasi Kembalikan ke Data Awal';
            }
        }

        lastTriggerElement = cfg.triggerEl || document.activeElement;
        modal.hidden = false;
        document.body.classList.add('restore-modal-open');

        if (reasonInput) {
            reasonInput.focus();
        } else if (submitBtn) {
            submitBtn.focus();
        }
    }

    function closeRestoreInitialModal() {
        const modal = getModalElement();
        if (!modal || modal.hidden) {
            return;
        }

        modal.hidden = true;
        document.body.classList.remove('restore-modal-open');

        if (lastTriggerElement && typeof lastTriggerElement.focus === 'function') {
            lastTriggerElement.focus();
        }
        lastTriggerElement = null;
    }

    function handleModalKeydown(event) {
        const modal = getModalElement();
        if (!modal || modal.hidden) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            closeRestoreInitialModal();
            return;
        }

        if (event.key === 'Tab') {
            const focusables = getFocusableElements(modal);
            if (focusables.length === 0) {
                return;
            }
            const first = focusables[0];
            const last = focusables[focusables.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const modal = getModalElement();
        if (!modal) {
            return;
        }

        document.addEventListener('click', function (event) {
            const trigger = event.target.closest('[data-restore-initial-trigger]');
            if (trigger) {
                event.preventDefault();
                openRestoreInitialModal({
                    actionUrl: trigger.getAttribute('data-restore-url') || '',
                    spkNo: trigger.getAttribute('data-spk-no') || '-',
                    spkMeta: trigger.getAttribute('data-spk-meta') || '',
                    currentBiaya: trigger.getAttribute('data-current-biaya') || '',
                    baselineBiaya: trigger.getAttribute('data-baseline-biaya') || '',
                    currentHpp: trigger.getAttribute('data-current-hpp') || '',
                    baselineHpp: trigger.getAttribute('data-baseline-hpp') || '',
                    returnTab: trigger.getAttribute('data-return-tab') || '',
                    triggerEl: trigger
                });
                return;
            }

            if (event.target.closest('[data-restore-close]')) {
                event.preventDefault();
                closeRestoreInitialModal();
                return;
            }

            if (event.target === modal) {
                closeRestoreInitialModal();
            }
        });

        document.addEventListener('keydown', handleModalKeydown);

        const form = document.getElementById('formRestoreInitial');
        if (form) {
            form.addEventListener('submit', function () {
                const submitBtn = document.getElementById('btnConfirmRestoreInitial');
                if (!submitBtn || submitBtn.disabled) {
                    return;
                }
                submitBtn.disabled = true;
                submitBtn.setAttribute('aria-busy', 'true');
                const labelEl = submitBtn.querySelector('.btn-restore-confirm-label');
                if (labelEl) {
                    labelEl.textContent = 'Memproses pemulihan...';
                }
            });
        }
    });

    window.openRestoreInitialModal = openRestoreInitialModal;
    window.closeRestoreInitialModal = closeRestoreInitialModal;
})();
