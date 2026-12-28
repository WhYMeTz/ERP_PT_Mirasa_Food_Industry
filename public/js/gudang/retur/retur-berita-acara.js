/**
 * BERITA ACARA PENOLAKAN RETUR PEMBELIAN - PT MIRASA FOOD INDUSTRY
 * JavaScript untuk interaksi edit dokumen, auto-save localStorage, dan sinkronisasi cetak
 */

(function () {
    'use strict';

    const returId = window.baReturConfig && window.baReturConfig.returId;
    if (!returId) return;

    const storageKey = 'mirasa_retur_ba_data_' + returId;
    let isEditMode = false;

    const toggleBtn = document.getElementById('btnToggleBaEdit');
    const editableElements = document.querySelectorAll('.ba-editable');

    function loadSavedEdits() {
        try {
            const raw = localStorage.getItem(storageKey);
            if (!raw) return;
            const data = JSON.parse(raw);
            if (typeof data !== 'object' || data === null) return;

            editableElements.forEach(function (el) {
                const field = el.getAttribute('data-field');
                if (field && data[field] !== undefined) {
                    el.innerText = data[field];
                }
            });
        } catch (e) {
            console.error('Error loading saved Retur Berita Acara edits:', e);
        }
    }

    function saveEdits() {
        try {
            const data = {};
            editableElements.forEach(function (el) {
                const field = el.getAttribute('data-field');
                if (field) {
                    data[field] = el.innerText.trim();
                }
            });
            localStorage.setItem(storageKey, JSON.stringify(data));
        } catch (e) {
            console.error('Error saving Retur Berita Acara edits:', e);
        }
    }

    function toggleEditMode(forceState) {
        if (typeof forceState === 'boolean') {
            isEditMode = forceState;
        } else {
            isEditMode = !isEditMode;
        }

        if (isEditMode) {
            document.body.classList.add('edit-mode-active');
            editableElements.forEach(function (el) {
                el.setAttribute('contenteditable', 'true');
            });
            if (toggleBtn) {
                toggleBtn.innerHTML = '<svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg><span>Selesai Edit</span>';
                toggleBtn.classList.remove('ba-btn-secondary', 'btn-secondary');
                toggleBtn.classList.add('ba-btn-success');
            }
        } else {
            document.body.classList.remove('edit-mode-active');
            editableElements.forEach(function (el) {
                el.removeAttribute('contenteditable');
            });
            if (toggleBtn) {
                toggleBtn.innerHTML = '<svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg><span>Mode Edit Dokumen</span>';
                toggleBtn.classList.remove('ba-btn-success');
                toggleBtn.classList.add('ba-btn-secondary');
            }
        }

        if (window.parent && window.parent !== window) {
            try {
                window.parent.postMessage({
                    type: 'ba_edit_mode_changed',
                    isEditMode: isEditMode
                }, '*');
            } catch (err) {}
        }
    }

    function resetDefaults() {
        try {
            localStorage.removeItem(storageKey);
        } catch (e) {}
        window.location.reload();
    }

    editableElements.forEach(function (el) {
        el.addEventListener('input', function () {
            saveEdits();
        });

        el.addEventListener('paste', function (e) {
            e.preventDefault();
            const text = (e.originalEvent || e).clipboardData.getData('text/plain');
            document.execCommand('insertText', false, text);
        });
    });

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            toggleEditMode();
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        loadSavedEdits();
    });

    window.toggleBaEditMode = toggleEditMode;
    window.resetBaDefaults = resetDefaults;

    window.addEventListener('message', function (event) {
        if (!event.data || typeof event.data !== 'object') return;
        if (event.data.action === 'toggle_edit') {
            toggleEditMode();
        } else if (event.data.action === 'reset_default') {
            resetDefaults();
        } else if (event.data.action === 'print') {
            window.print();
        }
    });
})();
