// Monitoring & Rekonsiliasi Gas CNG - Tab switcher and adjustment detail toggles.

document.addEventListener('DOMContentLoaded', function () {
    const urlParams = new URLSearchParams(window.location.search);
    const initialTab = urlParams.get('tab') || 'rangkuman';
    switchCngTab(initialTab, false);

    bindCngTabEvents();
    bindRiwayatDetailToggles();
    bindCngPrintButtons();
});

function switchCngTab(tabName, updateUrl = true) {
    const validTabs = ['rangkuman', 'riwayat'];
    const targetTab = validTabs.includes(tabName) ? tabName : 'rangkuman';

    document.querySelectorAll('.cng-tab-btn[data-tab]').forEach(function (btn) {
        const isActive = btn.dataset.tab === targetTab;
        btn.classList.toggle('active', isActive);
        btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
    });

    document.querySelectorAll('.cng-tab-pane').forEach(function (pane) {
        const isActive = pane.id === 'pane_' + targetTab;
        pane.classList.toggle('active', isActive);
        pane.hidden = !isActive;
    });

    const filterTabInput = document.getElementById('cngFilterTabInput');
    if (filterTabInput) {
        filterTabInput.value = targetTab;
    }

    if (updateUrl && window.history && window.history.replaceState) {
        const url = new URL(window.location.href);
        url.searchParams.set('tab', targetTab);
        window.history.replaceState({}, '', url.toString());
    }
}

function bindCngTabEvents() {
    const tabs = Array.from(document.querySelectorAll('.cng-tab-btn[data-tab]'));
    if (tabs.length === 0) {
        return;
    }

    tabs.forEach(function (tabBtn, idx) {
        tabBtn.addEventListener('click', function (event) {
            // Allow browser default for new-tab modifier clicks.
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) {
                return;
            }
            event.preventDefault();
            switchCngTab(tabBtn.dataset.tab, true);
        });

        tabBtn.addEventListener('keydown', function (event) {
            let nextIdx = null;
            if (event.key === 'ArrowRight') {
                nextIdx = (idx + 1) % tabs.length;
            } else if (event.key === 'ArrowLeft') {
                nextIdx = (idx - 1 + tabs.length) % tabs.length;
            } else if (event.key === 'Home') {
                nextIdx = 0;
            } else if (event.key === 'End') {
                nextIdx = tabs.length - 1;
            }

            if (nextIdx !== null) {
                event.preventDefault();
                tabs[nextIdx].focus();
                switchCngTab(tabs[nextIdx].dataset.tab, true);
            }
        });
    });
}

function setRiwayatRowState(btn, shouldOpen) {
    const targetId = btn.getAttribute('data-riwayat-toggle');
    if (!targetId) {
        return;
    }
    const detailRow = document.getElementById(targetId);
    if (!detailRow) {
        return;
    }

    detailRow.classList.toggle('is-open', shouldOpen);
    detailRow.hidden = !shouldOpen;
    btn.classList.toggle('is-open', shouldOpen);
    btn.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
}

function syncToggleAllRiwayatButton() {
    const masterBtn = document.getElementById('btnToggleAllRiwayat');
    if (!masterBtn) {
        return;
    }

    const rowButtons = Array.from(document.querySelectorAll('[data-riwayat-toggle]'));
    if (rowButtons.length === 0) {
        masterBtn.hidden = true;
        return;
    }

    const allOpen = rowButtons.every(function (btn) {
        return btn.getAttribute('aria-expanded') === 'true';
    });

    masterBtn.dataset.state = allOpen ? 'expanded' : 'collapsed';
    masterBtn.setAttribute('aria-expanded', allOpen ? 'true' : 'false');
    const labelEl = masterBtn.querySelector('.cng-toggle-all-label');
    if (labelEl) {
        labelEl.textContent = allOpen ? 'Tutup Semua Rincian' : 'Buka Semua Rincian';
    }
}

function bindRiwayatDetailToggles() {
    const rowButtons = Array.from(document.querySelectorAll('[data-riwayat-toggle]'));
    rowButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const isCurrentlyOpen = btn.getAttribute('aria-expanded') === 'true';
            setRiwayatRowState(btn, !isCurrentlyOpen);
            syncToggleAllRiwayatButton();
        });
    });

    const masterBtn = document.getElementById('btnToggleAllRiwayat');
    if (masterBtn) {
        masterBtn.addEventListener('click', function () {
            const shouldOpenAll = masterBtn.dataset.state !== 'expanded';
            rowButtons.forEach(function (btn) {
                setRiwayatRowState(btn, shouldOpenAll);
            });
            syncToggleAllRiwayatButton();
        });
    }

    syncToggleAllRiwayatButton();
}

function bindCngPrintButtons() {
    document.querySelectorAll('[data-cng-print]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            printCngSummary();
        });
    });
}

function printCngSummary() {
    window.print();
}

window.switchCngTab = switchCngTab;
window.printCngSummary = printCngSummary;
