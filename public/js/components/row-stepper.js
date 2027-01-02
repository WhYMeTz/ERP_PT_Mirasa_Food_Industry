(function () {
    if (window.__rowStepperInit) {
        return;
    }
    window.__rowStepperInit = true;

    let tooltipEl = null;
    let activeTarget = null;

    function ensureTooltip() {
        if (tooltipEl) {
            return tooltipEl;
        }
        tooltipEl = document.createElement('div');
        tooltipEl.className = 'row-stepper-tooltip';
        tooltipEl.setAttribute('role', 'tooltip');
        tooltipEl.setAttribute('aria-hidden', 'true');
        document.body.appendChild(tooltipEl);
        return tooltipEl;
    }

    function positionTooltip(target) {
        if (!tooltipEl || !target) {
            return;
        }

        const rect = target.getBoundingClientRect();
        const tipRect = tooltipEl.getBoundingClientRect();
        const margin = 8;
        const gap = 6;

        let left = rect.left + (rect.width / 2) - (tipRect.width / 2);
        left = Math.max(margin, Math.min(left, window.innerWidth - tipRect.width - margin));

        let top = rect.top - tipRect.height - gap;
        if (top < margin) {
            top = rect.bottom + gap;
        }

        tooltipEl.style.left = Math.round(left) + 'px';
        tooltipEl.style.top = Math.round(top) + 'px';
    }

    function showTooltip(target) {
        const text = target ? target.getAttribute('data-stepper-tooltip') : '';
        if (!text) {
            return;
        }
        const el = ensureTooltip();
        activeTarget = target;
        el.textContent = text;
        el.setAttribute('aria-hidden', 'false');
        el.classList.add('is-visible');
        positionTooltip(target);
    }

    function hideTooltip() {
        activeTarget = null;
        if (!tooltipEl) {
            return;
        }
        tooltipEl.classList.remove('is-visible');
        tooltipEl.setAttribute('aria-hidden', 'true');
    }

    document.addEventListener('mouseenter', function (event) {
        const target = event.target instanceof Element ? event.target.closest('[data-stepper-tooltip]') : null;
        if (target) {
            showTooltip(target);
        }
    }, true);

    document.addEventListener('mouseleave', function (event) {
        const target = event.target instanceof Element ? event.target.closest('[data-stepper-tooltip]') : null;
        if (target && target === activeTarget) {
            hideTooltip();
        }
    }, true);

    document.addEventListener('focusin', function (event) {
        const target = event.target instanceof Element ? event.target.closest('[data-stepper-tooltip]') : null;
        if (target) {
            showTooltip(target);
        }
    });

    document.addEventListener('focusout', function (event) {
        const target = event.target instanceof Element ? event.target.closest('[data-stepper-tooltip]') : null;
        if (target && target === activeTarget) {
            hideTooltip();
        }
    });

    document.addEventListener('scroll', hideTooltip, true);
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            hideTooltip();
        }
    });
})();
