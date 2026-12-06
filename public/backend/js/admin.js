(() => {
    const root = document.documentElement;
    const desktop = window.matchMedia('(min-width: 992px)');
    const drawer = document.getElementById('mobile-sidebar');
    const overlay = document.getElementById('mobile-sidebar-overlay');
    const toggle = document.getElementById('sidebar-toggle');
    const close = document.getElementById('mobile-sidebar-close');

    if (!drawer || !overlay || !toggle || !close) return;

    function setDrawer(open) {
        drawer.inert = !open;
        drawer.classList.toggle('-translate-x-full', !open);
        overlay.classList.toggle('hidden', !open);
        overlay.classList.toggle('opacity-0', !open);
        syncToggle();
    }

    function syncToggle() {
        toggle.setAttribute('aria-controls', desktop.matches ? 'sidebar' : drawer.id);
        toggle.setAttribute('aria-expanded', String(
            desktop.matches ? !root.classList.contains('sidebar-collapsed') : !drawer.inert,
        ));
    }

    function closeDrawer() {
        if (drawer.inert) {
            return;
        }
        setDrawer(false);
        toggle.focus();
    }

    toggle.addEventListener('click', () => {
        if (desktop.matches) {
            const collapsed = root.classList.toggle('sidebar-collapsed');
            try {
                localStorage.setItem('TaskFlow-sidebar', collapsed ? 'collapsed' : 'expanded');
            } catch {
                // The current page still works if storage is unavailable.
            }
            syncToggle();
        } else if (drawer.inert) {
            setDrawer(true);
            close.focus();
        } else {
            closeDrawer();
        }
    });

    close.addEventListener('click', closeDrawer);
    overlay.addEventListener('click', closeDrawer);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeDrawer();
        }
    });
    desktop.addEventListener('change', () => setDrawer(false));
    syncToggle();

    const account = document.getElementById('user-dropdown');
    if (!account) return;
    const accountButtons = [
        document.getElementById('user-btn'),
        document.getElementById('sidebar-user-btn'),
    ].filter(Boolean);
    let accountOpener;

    function setAccount(open, opener) {
        account.hidden = !open;
        accountButtons.forEach((button) => button.setAttribute('aria-expanded', String(open)));
        accountOpener = open ? opener : undefined;
    }

    accountButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const opening = account.hidden || accountOpener !== button;
            setAccount(opening, button);
            if (opening) {
                account.querySelector('button').focus();
            }
        });
    });

    document.addEventListener('click', (event) => {
        if (!account.hidden && !account.contains(event.target)
            && !accountButtons.some((button) => button.contains(event.target))) {
            setAccount(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !account.hidden) {
            const opener = accountOpener;
            setAccount(false);
            opener?.focus();
        }
    });
})();

(() => {
    const reorderForms = new Map(Array.from(document.querySelectorAll('[data-sort-form]'), (form) => [form.dataset.sortForm, form]));

    document.querySelectorAll('[data-sort-rows]').forEach((rows) => {
        const reorderForm = reorderForms.get(rows.dataset.sortRows);
        if (!reorderForm) return;

        let drag;
        function clearTarget() {
            if (!drag?.target) return;
            drag.target.style.boxShadow = '';
            drag.target = null;
        }
        rows.addEventListener('pointerdown', (event) => {
            const handle = event.target.closest('[data-sort-handle]');
            if (!handle || !event.isPrimary || event.button !== 0) return;
            drag = { row: handle.closest('[data-sort-id]'), pointer: event.pointerId, target: null };
            handle.setPointerCapture(event.pointerId);
        });
        rows.addEventListener('pointermove', (event) => {
            if (drag?.pointer !== event.pointerId) return;
            const target = document.elementFromPoint(event.clientX, event.clientY)?.closest('[data-sort-id]');
            clearTarget();
            if (!target || target === drag.row || !rows.contains(target)) return;
            const bounds = target.getBoundingClientRect();
            drag.target = target;
            drag.after = event.clientY > bounds.top + bounds.height / 2;
            target.style.boxShadow = drag.after ? 'inset 0 -2px #0f766e' : 'inset 0 2px #0f766e';
        });
        rows.addEventListener('pointerup', (event) => {
            if (drag?.pointer !== event.pointerId) return;
            if (drag.target) {
                reorderForm.elements.moved_id.value = drag.row.dataset.sortId;
                reorderForm.elements.target_id.value = drag.target.dataset.sortId;
                reorderForm.elements.place_after.value = drag.after ? '1' : '0';
                reorderForm.requestSubmit();
            }
            clearTarget();
            drag = null;
        });
        rows.addEventListener('lostpointercapture', (event) => {
            if (drag?.pointer !== event.pointerId) return;
            clearTarget();
            drag = null;
        });
    });
})();

(() => {
    function initializeTabs(tablist) {
        if (tablist.dataset.tabsInitialized) return;

        const tabs = Array.from(tablist.querySelectorAll(':scope > [role="tab"]'));
        const panels = tabs.map((tab) => document.getElementById(tab.getAttribute('aria-controls')));

        if (!tabs.length || panels.some((panel) => !panel)) return;
        tablist.dataset.tabsInitialized = 'true';

        function activate(index, focus = false) {
            tabs.forEach((tab, position) => {
                const active = index === position;
                tab.setAttribute('aria-selected', String(active));
                tab.tabIndex = active ? 0 : -1;
                tab.classList.toggle('border-primary', active);
                tab.classList.toggle('border-transparent', !active);
                tab.classList.toggle('text-primary', active);
                panels[position].hidden = !active;
                panels[position].style.display = active ? '' : 'none';
            });
            if (focus) tabs[index].focus();
        }

        tabs.forEach((tab, index) => {
            const panel = panels[index];
            panel.setAttribute('role', 'tabpanel');
            panel.setAttribute('aria-labelledby', tab.id);
            const heading = panel.querySelector(':scope > [data-tab-heading]');
            if (heading) heading.hidden = true;
            tab.addEventListener('click', () => activate(index));
            tab.addEventListener('keydown', (event) => {
                const destinations = {
                    ArrowRight: (index + 1) % tabs.length,
                    ArrowLeft: (index + tabs.length - 1) % tabs.length,
                    Home: 0,
                    End: tabs.length - 1,
                };
                if (!(event.key in destinations)) return;
                event.preventDefault();
                activate(destinations[event.key], true);
            });
            panel.addEventListener('invalid', () => {
                if (panel.hidden) activate(index);
            }, true);
        });

        tablist.hidden = false;
        const invalid = panels.findIndex((panel) => panel.querySelector('[aria-invalid="true"]'));
        activate(Math.max(0, invalid));
    }

    document.querySelectorAll('[data-tabs]').forEach(initializeTabs);
    document.addEventListener('admin:tabs-added', (event) => {
        event.detail.querySelectorAll('[data-tabs]').forEach(initializeTabs);
    });
})();

(() => {
    function formatPrice(input) {
        const value = input.value;
        if (!/^[\d,]*$/.test(value)) return;

        const caret = input.selectionStart;
        const digitsBeforeCaret = value.slice(0, caret).replaceAll(',', '').length;
        input.value = value.replaceAll(',', '').replace(/\B(?=(\d{3})+(?!\d))/g, ',');

        if (caret === null || caret === value.length) return;
        let position = 0;
        let digits = 0;
        while (digits < digitsBeforeCaret && position < input.value.length) {
            if (input.value[position++] !== ',') digits++;
        }
        input.setSelectionRange(position, position);
    }

    document.querySelectorAll('input.price').forEach(formatPrice);
    document.addEventListener('input', ({ target }) => {
        if (target.matches('input.price')) formatPrice(target);
    });
})();

document.querySelectorAll('[data-admin-toast]').forEach((toast) => {
    const dismiss = () => toast.remove();
    let timeout;
    const pause = () => window.clearTimeout(timeout);
    const resume = () => {
        pause();
        if (!toast.matches(':hover, :focus-within')) {
            timeout = window.setTimeout(dismiss, 4000);
        }
    };
    toast.querySelector('button').addEventListener('click', dismiss);
    toast.addEventListener('pointerenter', pause);
    toast.addEventListener('pointerleave', resume);
    toast.addEventListener('focusin', pause);
    toast.addEventListener('focusout', () => window.setTimeout(resume, 0));
    resume();
});

document.querySelectorAll('[data-question-type]').forEach((type) => {
    const groups = type.form.querySelectorAll('[data-question-mode]');
    const sync = () => {
        groups.forEach((group) => {
            const enabled = group.dataset.questionMode === type.value;
            group.hidden = !enabled;
            group.style.display = enabled ? '' : 'none';
            group.querySelectorAll('input, textarea').forEach((control) => {
                control.disabled = !enabled;
            });
        });
    };
    type.addEventListener('change', sync);
    sync();
});

document.querySelectorAll('form input[name^="details["][name$="[name]"]').forEach((name) => {
    const slug = name.form.elements.namedItem(name.name.replace(/\[name\]$/, '[slug]'));
    if (!(slug instanceof HTMLInputElement)) return;

    name.addEventListener('input', () => {
        slug.value = name.value
            .toLowerCase()
            .normalize('NFD')
            .replace(/\p{M}/gu, '')
            .replace(/\u0111/g, 'd')
            .replace(/[^a-z0-9]+/g, '-')
            .slice(0, slug.maxLength)
            .replace(/^-|-$/g, '');
    });
});

/*
 * Sidebar groups (`[data-nav-group]`, see nav-items.blade.php).
 * Expanded sidebar: the trigger opens or closes the submenu in place.
 * Collapsed sidebar: CSS shows the submenu as a flyout on hover/focus; it is
 * `position: fixed` (the nav scrolls and would clip it), so it is placed here.
 */
(() => {
    const isCollapsed = () => document.documentElement.classList.contains('sidebar-collapsed')
        && window.matchMedia('(min-width: 992px)').matches;

    document.querySelectorAll('[data-nav-group]').forEach((group) => {
        const trigger = group.querySelector('[data-nav-trigger]');
        const menu = group.querySelector('[data-nav-menu]');
        if (!trigger || !menu) return;

        trigger.addEventListener('click', () => {
            if (isCollapsed()) return;
            const open = menu.classList.contains('hidden');
            menu.classList.toggle('hidden', !open);
            trigger.setAttribute('aria-expanded', String(open));
        });

        const placeFlyout = () => {
            if (!isCollapsed()) return;
            const rect = trigger.getBoundingClientRect();
            menu.style.left = `${rect.right + 12}px`;
            menu.style.top = `${rect.top}px`;
        };

        group.addEventListener('mouseenter', placeFlyout);
        group.addEventListener('focusin', placeFlyout);
    });
})();
