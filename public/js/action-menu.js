/*
 * Case-row buttons and legacy <details> action menus use the same floating menu behavior.
 *
 * The menus sit in table cells inside horizontally scrollable wrappers (overflow-x: auto makes the vertical
 * axis scrollable too) and in panels that may be transformed on hover, so an absolutely positioned menu was
 * clipped or added an inner scrollbar. While open, the menu is moved to <body> and positioned (fixed) against
 * its Actions button: it floats above every container, never changes their height, opens upward when there
 * is no room below, follows scrolling, and closes on an outside click, Escape, or when another menu opens.
 * The menu's links (and each role's actions) are untouched; it is put back in place when it closes.
 */
(function () {
    'use strict';

    const GAP = 6;
    const EDGE = 8;
    let current = null; // { container, trigger, menu, placeholder }

    function position() {
        if (!current) return;
        const rect = current.trigger.getBoundingClientRect();
        // The trigger scrolled out of view (page or table): close instead of floating detached.
        if (rect.bottom < 0 || rect.top > window.innerHeight || rect.right < 0 || rect.left > window.innerWidth) {
            close();
            return;
        }
        const menu = current.menu;
        const viewportRoom = window.innerHeight - EDGE * 2;
        menu.style.maxHeight = viewportRoom + 'px';
        const width = menu.offsetWidth;
        const height = menu.offsetHeight;
        // Right edges aligned with the button (as before), kept inside the viewport.
        const left = Math.min(Math.max(EDGE, rect.right - width), window.innerWidth - width - EDGE);
        const roomBelow = window.innerHeight - rect.bottom - GAP - EDGE;
        const roomAbove = rect.top - GAP - EDGE;
        let top = rect.bottom + GAP;
        let placement = 'below';
        if (height > roomBelow && height <= roomAbove) {
            top = rect.top - GAP - height;
            placement = 'above';
        } else if (height > roomBelow) {
            // Fits neither side of the button: keep the whole menu on screen (it may cover the button).
            // It only scrolls inside itself when it is taller than the window.
            top = Math.max(EDGE, window.innerHeight - EDGE - height);
            placement = 'viewport';
        }
        menu.style.left = Math.round(left) + 'px';
        menu.style.top = Math.round(top) + 'px';
        menu.dataset.placement = placement;
    }

    function open(container, trigger) {
        if (current && current.container === container) return;
        if (current) close();
        const menu = container.querySelector('.case-actions-menu');
        if (!menu || !trigger) return;
        const placeholder = document.createComment('row-actions-menu');
        menu.after(placeholder);
        document.body.appendChild(menu);
        menu.classList.add('is-floating');
        // Role menus fill in after opening (fetched actions); re-place the menu whenever its size changes.
        const observer = 'ResizeObserver' in window ? new ResizeObserver(() => position()) : null;
        observer?.observe(menu);
        current = { container, trigger, menu, placeholder, observer };
        container.classList.add('is-open');
        trigger.setAttribute('aria-expanded', 'true');
        position();
    }

    function restore(entry) {
        entry.observer?.disconnect();
        entry.menu.classList.remove('is-floating');
        entry.menu.style.left = entry.menu.style.top = entry.menu.style.maxHeight = '';
        delete entry.menu.dataset.placement;
        if (entry.placeholder.parentNode) entry.placeholder.replaceWith(entry.menu);
        else entry.menu.remove(); // the row was re-rendered (filter/pagination): drop the stale menu
        entry.container.classList.remove('is-open');
        entry.trigger.setAttribute('aria-expanded', 'false');
    }

    function close() {
        if (!current) return;
        const entry = current;
        current = null;
        restore(entry);
        if (entry.container instanceof HTMLDetailsElement && entry.container.open) entry.container.open = false;
    }

    // <details> toggle does not bubble; listen in the capture phase.
    document.addEventListener('toggle', (event) => {
        const details = event.target;
        if (!(details instanceof HTMLDetailsElement) || !details.classList.contains('row-actions-menu')) return;
        if (details.open) open(details, details.querySelector('summary'));
        else if (current && current.container === details) close();
    }, true);

    // Case-row actions use a real button; legacy <details> menus still toggle natively.
    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;
        const trigger = event.target.closest('.row-actions-menu > .case-actions-trigger');
        if (trigger instanceof HTMLButtonElement && !trigger.disabled) {
            const container = trigger.parentElement;
            if (current && current.container === container) close();
            else open(container, trigger);
            return;
        }
        if (current && current.menu.contains(event.target) && event.target.closest('[role="menuitem"]')) {
            close();
        }
    });

    // Outside click (the menu itself and its own button are inside).
    document.addEventListener('pointerdown', (event) => {
        if (!current) return;
        if (current.menu.contains(event.target) || current.container.contains(event.target)) return;
        close();
    }, true);

    document.addEventListener('keydown', (event) => {
        if (!(event.target instanceof Element)) return;
        const trigger = event.target.closest('.row-actions-menu > .case-actions-trigger');
        if (trigger instanceof HTMLButtonElement && !trigger.disabled && ['ArrowDown', 'ArrowUp'].includes(event.key)) {
            event.preventDefault();
            open(trigger.parentElement, trigger);
            const items = current?.menu.querySelectorAll('[role="menuitem"]');
            if (items?.length) items[event.key === 'ArrowDown' ? 0 : items.length - 1].focus();
            return;
        }
        if (current && current.menu.contains(event.target)) {
            const items = [...current.menu.querySelectorAll('[role="menuitem"]')];
            const index = items.indexOf(event.target.closest('[role="menuitem"]'));
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                if (items.length) items[(index + (event.key === 'ArrowDown' ? 1 : items.length - 1)) % items.length].focus();
                return;
            }
            if (event.key === 'Home' || event.key === 'End') {
                event.preventDefault();
                items[event.key === 'Home' ? 0 : items.length - 1]?.focus();
                return;
            }
        }
        if (event.key === 'Escape' && current) {
            const trigger = current.trigger;
            close();
            trigger.focus();
        }
    });

    // Any scroll (page or a scrollable table) and resizes keep the menu attached to its button.
    window.addEventListener('scroll', position, { capture: true, passive: true });
    window.addEventListener('resize', position);
    // Content refreshed by AJAX (filters, pagination) may remove the open row.
    document.addEventListener('daris:ajax-success', close);
})();
