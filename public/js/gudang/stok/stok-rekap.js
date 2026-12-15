(function () {
    'use strict';

    let activeMenu = null;
    let activeTrigger = null;

    function closeActiveDropdown() {
        if (activeMenu) {
            activeMenu.style.display = 'none';
            activeMenu = null;
        }
        if (activeTrigger) {
            activeTrigger.classList.remove('active');
            activeTrigger = null;
        }
    }

    window.toggleSmartActionDropdown = function (triggerEl, event, menuId) {
        event.stopPropagation();

        const menuEl = document.getElementById(menuId);
        if (!menuEl) return;

        const isSameMenuOpen = activeMenu === menuEl && menuEl.style.display === 'block';
        closeActiveDropdown();

        if (isSameMenuOpen) {
            return;
        }

        const rect = triggerEl.getBoundingClientRect();
        const menuWidth = 195;
        const menuHeight = 90;

        let left = rect.right - menuWidth;
        if (left < 10) left = 10;

        let top = rect.bottom + 4;
        if (top + menuHeight > window.innerHeight) {
            top = rect.top - menuHeight - 4;
        }

        menuEl.style.position = 'fixed';
        menuEl.style.top = `${top}px`;
        menuEl.style.left = `${left}px`;
        menuEl.style.display = 'block';

        triggerEl.classList.add('active');
        activeMenu = menuEl;
        activeTrigger = triggerEl;
    };

    document.addEventListener('click', function () {
        closeActiveDropdown();
    });

    window.addEventListener('scroll', function () {
        closeActiveDropdown();
    }, true);

    document.addEventListener('DOMContentLoaded', function () {
        const filterForm = document.getElementById('tableFilterForm');
        const autoSubmitIds = [
            'rekapDatePicker',
            'rekapGudangSelect',
            'rekapJenisSelect',
            'rekapStatusSelect'
        ];

        autoSubmitIds.forEach(function (id) {
            const el = document.getElementById(id);
            if (!el) return;

            el.addEventListener('change', function () {
                if (id === 'rekapDatePicker' && !this.value) {
                    return;
                }
                if (filterForm) {
                    filterForm.submit();
                }
            });
        });
    });
})();
