(function () {
    'use strict';

    function getSidebarEls() {
        return {
            sidebar: document.getElementById('sbSidebar'),
            nav: document.getElementById('sbNav'),
            searchInput: document.getElementById('sbSearchInput'),
            searchBox: document.getElementById('sbSearchBox'),
            searchClear: document.getElementById('sbSearchClear'),
            searchEmpty: document.getElementById('sbSearchEmpty'),
            profileTrigger: document.getElementById('sbProfileTrigger'),
            profileMenu: document.getElementById('sbProfileMenu'),
        };
    }

    // Sidebar Collapse / Expand & Mobile Drawer
    window.toggleSidebar = function () {
        const isClosed = document.body.classList.toggle('sb-closed');
        if (window.innerWidth > 900) {
            try {
                localStorage.setItem('sbClosed', isClosed ? '1' : '0');
            } catch (e) {
                // Ignore storage errors
            }
        }
        closeProfileMenu();
    };

    // Single-Open Accordion
    function setAccordionState(acc, open) {
        if (!acc) return;
        acc.classList.toggle('is-open', open);
        const btn = acc.querySelector('.sb-acc-trigger');
        if (btn) {
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
    }

    function assignAccordionKeys(nav) {
        if (!nav) return;
        nav.querySelectorAll('.sb-acc').forEach(function (acc, index) {
            if (!acc.hasAttribute('data-acc-key')) {
                acc.setAttribute('data-acc-key', 'acc-' + index);
            }
        });
    }

    function openInitialActiveAccordion() {
        const els = getSidebarEls();
        if (!els.nav) return;

        assignAccordionKeys(els.nav);

        let activeAcc = null;
        els.nav.querySelectorAll('.sb-acc').forEach(function (acc) {
            const hasActiveChild = !!acc.querySelector('.sb-tree-item.active');
            acc.classList.toggle('has-active', hasActiveChild);
            if (hasActiveChild && !activeAcc) {
                activeAcc = acc;
            }
            setAccordionState(acc, hasActiveChild && acc === activeAcc);
        });
    }

    function initActiveTreeRail(nav) {
        if (!nav) return;

        const activeItem = nav.querySelector('.sb-tree-item.active');
        if (!activeItem) return;

        const activeNode = activeItem.closest('.sb-tree-node');
        const treeList = activeItem.closest('.sb-tree-list');
        if (!activeNode || !treeList) return;

        const elbowY = activeNode.offsetTop + 17;
        const turnX = 13;
        const svgNS = 'http://www.w3.org/2000/svg';
        const acc = activeItem.closest('.sb-acc');
        const currAccKey = acc ? (acc.getAttribute('data-acc-key') || '') : '';

        let prev = null;
        try {
            const rawPrev = sessionStorage.getItem('sbActiveRail');
            if (rawPrev) {
                prev = JSON.parse(rawPrev);
            }
        } catch (e) {
            prev = null;
        }

        try {
            sessionStorage.setItem('sbActiveRail', JSON.stringify({
                accKey: currAccKey,
                elbowY: elbowY
            }));
        } catch (e) {
            // Ignore storage errors
        }

        let svg = treeList.querySelector('.sb-tree-active-svg');
        let path;
        if (!svg) {
            svg = document.createElementNS(svgNS, 'svg');
            svg.setAttribute('class', 'sb-tree-active-svg');
            svg.setAttribute('aria-hidden', 'true');
            path = document.createElementNS(svgNS, 'path');
            path.setAttribute('class', 'sb-tree-active-path');
            svg.appendChild(path);
            treeList.insertBefore(svg, treeList.firstChild);
        } else {
            path = svg.querySelector('.sb-tree-active-path');
            if (!path) {
                path = document.createElementNS(svgNS, 'path');
                path.setAttribute('class', 'sb-tree-active-path');
                svg.appendChild(path);
            }
        }

        svg.querySelectorAll('.sb-tree-retract-line').forEach(function (el) {
            el.remove();
        });

        const svgHeight = elbowY + 4;
        svg.setAttribute('width', '14');
        svg.setAttribute('height', String(svgHeight));
        svg.style.setProperty('width', '14px', 'important');
        svg.style.setProperty('height', svgHeight + 'px', 'important');
        svg.setAttribute('viewBox', '0 0 14 ' + svgHeight);

        const d = elbowY > 8
            ? 'M 1.5 0 L 1.5 ' + (elbowY - 6) + ' Q 1.5 ' + elbowY + ' 7.5 ' + elbowY + ' L ' + turnX + ' ' + elbowY
            : 'M 1.5 0 Q 1.5 ' + elbowY + ' 7.5 ' + elbowY + ' L ' + turnX + ' ' + elbowY;
        path.setAttribute('d', d);

        const totalLen = path.getTotalLength();
        const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        path.style.strokeDasharray = '';
        path.style.strokeDashoffset = '';
        path.style.opacity = '';

        if (prefersReducedMotion || typeof path.animate !== 'function') {
            return;
        }

        const isSameAcc = !!(prev && prev.accKey === currAccKey && typeof prev.elbowY === 'number');

        if (isSameAcc) {
            if (prev.elbowY === elbowY) {
                return;
            }

            if (elbowY > prev.elbowY) {
                path.style.strokeDasharray = String(totalLen);
                path.animate([
                    { strokeDashoffset: Math.max(0, totalLen - prev.elbowY) },
                    { strokeDashoffset: 0 }
                ], {
                    duration: 320,
                    easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                    fill: 'forwards'
                });
                return;
            }

            // elbowY < prev.elbowY: pindah ke submenu lebih atas
            path.style.strokeDasharray = String(totalLen);
            path.animate([
                { strokeDashoffset: Math.min(14, totalLen) },
                { strokeDashoffset: 0 }
            ], {
                duration: 280,
                easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                fill: 'forwards'
            });

            const tempHeight = Math.max(svgHeight, prev.elbowY + 4);
            svg.setAttribute('height', String(tempHeight));
            svg.style.setProperty('height', tempHeight + 'px', 'important');
            svg.setAttribute('viewBox', '0 0 14 ' + tempHeight);

            const retractLine = document.createElementNS(svgNS, 'line');
            retractLine.setAttribute('class', 'sb-tree-retract-line');
            retractLine.setAttribute('x1', '1.5');
            retractLine.setAttribute('y1', String(elbowY));
            retractLine.setAttribute('x2', '1.5');
            retractLine.setAttribute('y2', String(prev.elbowY));

            const retractLen = Math.max(0, prev.elbowY - elbowY);
            retractLine.style.strokeDasharray = String(retractLen);
            svg.appendChild(retractLine);

            const retractAnim = retractLine.animate([
                { strokeDashoffset: 0 },
                { strokeDashoffset: retractLen }
            ], {
                duration: 280,
                easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                fill: 'forwards'
            });

            retractAnim.onfinish = function () {
                retractLine.remove();
                svg.setAttribute('height', String(svgHeight));
                svg.style.setProperty('height', svgHeight + 'px', 'important');
                svg.setAttribute('viewBox', '0 0 14 ' + svgHeight);
            };
            return;
        }

        // Accordion berbeda atau kunjungan pertama
        path.style.strokeDasharray = String(totalLen);
        path.animate([
            { strokeDashoffset: totalLen, opacity: 0.35 },
            { strokeDashoffset: 0, opacity: 1 }
        ], {
            duration: 280,
            easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
            fill: 'forwards'
        });
    }

    window.toggleSbAccordion = function (btn) {
        const acc = btn ? btn.closest('.sb-acc') : null;
        if (!acc) return;

        const isSearching = !!(getSidebarEls().searchInput && getSidebarEls().searchInput.value.trim() !== '');
        const willOpen = !acc.classList.contains('is-open');

        if (!isSearching && willOpen) {
            document.querySelectorAll('#sbNav .sb-acc.is-open').forEach(function (other) {
                if (other !== acc) {
                    setAccordionState(other, false);
                }
            });
        }

        setAccordionState(acc, willOpen);
    };

    // Live Search Menu
    function applySearchFilter(rawQuery) {
        const els = getSidebarEls();
        if (!els.nav) return;

        const query = rawQuery.trim().toLowerCase();
        if (els.searchBox) {
            els.searchBox.classList.toggle('has-query', query.length > 0);
        }

        const sections = els.nav.querySelectorAll('.sb-section');

        if (!query) {
            sections.forEach(function (sec) {
                sec.style.display = '';
                sec.querySelectorAll('.sb-nav-item, .sb-acc, .sb-tree-node').forEach(function (el) {
                    el.style.display = '';
                });
            });
            if (els.searchEmpty) {
                els.searchEmpty.classList.remove('is-visible');
            }
            openInitialActiveAccordion();
            initActiveTreeRail(els.nav);
            return;
        }

        let totalVisible = 0;

        sections.forEach(function (sec) {
            let sectionVisible = 0;

            // Direct links in section (e.g. UTAMA)
            sec.querySelectorAll(':scope > .sb-nav-item').forEach(function (item) {
                const text = (item.textContent || '').toLowerCase();
                const match = text.includes(query);
                item.style.display = match ? '' : 'none';
                if (match) {
                    sectionVisible++;
                    totalVisible++;
                }
            });

            // Accordions in section
            sec.querySelectorAll(':scope > .sb-acc').forEach(function (acc) {
                const triggerLabel = (acc.querySelector('.sb-acc-trigger .sb-nav-label')?.textContent || '').toLowerCase();
                const groupMatch = triggerLabel.includes(query);
                const nodes = acc.querySelectorAll('.sb-tree-node');
                let matchedNodes = 0;

                nodes.forEach(function (node) {
                    const nodeText = (node.textContent || '').toLowerCase();
                    const nodeMatch = groupMatch || nodeText.includes(query);
                    node.style.display = nodeMatch ? '' : 'none';
                    if (nodeMatch) {
                        matchedNodes++;
                    }
                });

                if (matchedNodes > 0) {
                    acc.style.display = '';
                    setAccordionState(acc, true);
                    sectionVisible++;
                    totalVisible++;
                } else {
                    acc.style.display = 'none';
                    setAccordionState(acc, false);
                }
            });

            sec.style.display = sectionVisible > 0 ? '' : 'none';
        });

        if (els.searchEmpty) {
            els.searchEmpty.classList.toggle('is-visible', totalVisible === 0);
        }
    }

    function clearSearch(focusAfter) {
        const els = getSidebarEls();
        if (!els.searchInput) return;
        els.searchInput.value = '';
        applySearchFilter('');
        if (focusAfter) {
            els.searchInput.focus();
        } else {
            els.searchInput.blur();
        }
    }

    // Profile Popup Menu
    function positionProfileMenu() {
        const els = getSidebarEls();
        if (!els.profileTrigger || !els.profileMenu) return;

        const rect = els.profileTrigger.getBoundingClientRect();
        const menuWidth = Math.min(288, window.innerWidth - 20);
        els.profileMenu.style.width = menuWidth + 'px';
        els.profileMenu.style.left = Math.max(10, Math.min(rect.left, window.innerWidth - menuWidth - 10)) + 'px';
        els.profileMenu.style.bottom = (window.innerHeight - rect.top + 8) + 'px';
        els.profileMenu.style.maxHeight = Math.max(180, rect.top - 24) + 'px';
        els.profileMenu.style.overflowY = 'auto';
    }

    function openProfileMenu() {
        const els = getSidebarEls();
        if (!els.profileTrigger || !els.profileMenu) return;
        positionProfileMenu();
        els.profileMenu.classList.add('is-open');
        els.profileTrigger.setAttribute('aria-expanded', 'true');
    }

    function closeProfileMenu() {
        const els = getSidebarEls();
        if (!els.profileTrigger || !els.profileMenu) return;
        els.profileMenu.classList.remove('is-open');
        els.profileTrigger.setAttribute('aria-expanded', 'false');
    }

    window.toggleProfileMenu = function (event) {
        if (event) {
            event.stopPropagation();
            event.preventDefault();
        }
        const els = getSidebarEls();
        if (!els.profileMenu) return;
        if (els.profileMenu.classList.contains('is-open')) {
            closeProfileMenu();
        } else {
            openProfileMenu();
        }
    };

    function saveNavScroll() {
        const els = getSidebarEls();
        if (!els.nav) return;
        try {
            sessionStorage.setItem('sbNavScrollTop', String(els.nav.scrollTop));
        } catch (e) {
            // Ignore storage errors
        }
    }

    function restoreNavScroll() {
        const els = getSidebarEls();
        if (!els.nav) return;
        try {
            const savedScrollTop = sessionStorage.getItem('sbNavScrollTop');
            if (savedScrollTop !== null) {
                const parsedScroll = parseInt(savedScrollTop, 10);
                if (!Number.isNaN(parsedScroll)) {
                    els.nav.scrollTop = parsedScroll;
                }
            }
        } catch (e) {
            // Ignore storage errors
        }
    }

    // Init & Global Listeners
    document.addEventListener('DOMContentLoaded', function () {
        const els = getSidebarEls();

        if (els.sidebar) {
            els.sidebar.classList.add('sb-no-transition');
        }

        openInitialActiveAccordion();
        initActiveTreeRail(els.nav);

        // Restore sidebar scroll position immediately, then ensure active item is in view if needed
        if (els.nav) {
            restoreNavScroll();

            const activeItem = els.nav.querySelector('.sb-tree-item.active, .sb-nav-item.active');
            if (activeItem && activeItem.scrollIntoView) {
                const navRect = els.nav.getBoundingClientRect();
                const itemRect = activeItem.getBoundingClientRect();
                const isOutOfView = itemRect.top < navRect.top || itemRect.bottom > navRect.bottom;
                if (isOutOfView) {
                    activeItem.scrollIntoView({
                        block: 'nearest',
                        behavior: 'auto',
                    });
                }
            }

            els.nav.addEventListener('click', function (e) {
                if (e.target && e.target.closest('a')) {
                    saveNavScroll();
                }
            });
        }

        if (els.sidebar) {
            requestAnimationFrame(function () {
                els.sidebar.classList.remove('sb-no-transition');
            });
        }

        // Live search input
        if (els.searchInput) {
            els.searchInput.addEventListener('input', function () {
                applySearchFilter(els.searchInput.value);
            });

            els.searchInput.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    clearSearch(false);
                }
            });
        }

        if (els.searchClear) {
            els.searchClear.addEventListener('click', function () {
                clearSearch(true);
            });
        }
    });

    // Global keyboard shortcuts: Ctrl+K / Cmd+K (Search), Ctrl+B / Cmd+B (Toggle Sidebar), Escape (Close profile)
    document.addEventListener('keydown', function (e) {
        const key = (e.key || '').toLowerCase();

        if ((e.ctrlKey || e.metaKey) && key === 'k') {
            e.preventDefault();
            const els = getSidebarEls();
            if (!els.searchInput) return;

            if (document.body.classList.contains('sb-closed')) {
                window.toggleSidebar();
            }
            els.searchInput.focus();
            els.searchInput.select();
            return;
        }

        if ((e.ctrlKey || e.metaKey) && key === 'b') {
            const tag = (document.activeElement && document.activeElement.tagName) || '';
            if (tag === 'INPUT' || tag === 'TEXTAREA' || document.activeElement?.isContentEditable) {
                return;
            }
            e.preventDefault();
            window.toggleSidebar();
            return;
        }

        if (e.key === 'Escape') {
            closeProfileMenu();
        }
    });

    // Close profile menu on outside click
    document.addEventListener('click', function (e) {
        const els = getSidebarEls();
        if (!els.profileMenu || !els.profileMenu.classList.contains('is-open')) return;

        if (!els.profileMenu.contains(e.target) && !(els.profileTrigger && els.profileTrigger.contains(e.target))) {
            closeProfileMenu();
        }
    });

    // Close profile menu on outside scroll or resize
    window.addEventListener('scroll', function (e) {
        const els = getSidebarEls();
        if (!els.profileMenu || !els.profileMenu.classList.contains('is-open')) return;
        if (e.target && els.profileMenu.contains(e.target)) return;
        closeProfileMenu();
    }, true);

    window.addEventListener('resize', function () {
        closeProfileMenu();
    });

    window.addEventListener('pagehide', saveNavScroll);
    window.addEventListener('beforeunload', saveNavScroll);
})();
