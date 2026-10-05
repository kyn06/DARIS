/*
 * Three-dot row Actions menus (<details class="row-actions-menu"> + .case-actions-menu).
 *
 * The menus sit in table cells inside horizontally scrollable wrappers (overflow-x: auto makes the vertical
 * axis scrollable too) and in panels that may be transformed on hover, so an absolutely positioned menu was
 * clipped or added an inner scrollbar. While open, the menu is moved to <body> and positioned (fixed) against
 * its three-dot button: it floats above every container, never changes their height, opens upward when there
 * is no room below, follows scrolling, and closes on an outside click, Escape, or when another menu opens.
 * The menu's links (and each role's actions) are untouched; it is put back in place when it closes.
 */
(function () {
    'use strict';

    const GAP = 6;
    const EDGE = 8;
    let current = null; // { details, menu, placeholder }

    function position() {
        if (!current) return;
        const trigger = current.details.querySelector('summary');
        const rect = trigger.getBoundingClientRect();
        // The trigger scrolled out of view (page or table): close instead of floating detached.
        if (rect.bottom < 0 || rect.top > window.innerHeight || rect.right < 0 || rect.left > window.innerWidth) {
            close();
            return;
        }
        const menu = current.menu;
        const width = menu.offsetWidth;
        const height = menu.offsetHeight;
        // Right edges aligned with the button (as before), kept inside the viewport.
        const left = Math.min(Math.max(EDGE, rect.right - width), window.innerWidth - width - EDGE);
        let top = rect.bottom + GAP;
        const roomBelow = window.innerHeight - rect.bottom - GAP - EDGE;
        const roomAbove = rect.top - GAP - EDGE;
        let placement = 'below';
        if (height > roomBelow && roomAbove > roomBelow) {
            top = Math.max(EDGE, rect.top - GAP - height);
            placement = 'above';
        }
        menu.style.left = Math.round(left) + 'px';
        menu.style.top = Math.round(top) + 'px';
        menu.dataset.placement = placement;
    }

    function open(details) {
        if (current && current.details !== details) close();
        const menu = details.querySelector('.case-actions-menu');
        if (!menu) return;
        const placeholder = document.createComment('row-actions-menu');
        menu.after(placeholder);
        document.body.appendChild(menu);
        menu.classList.add('is-floating');
        current = { details, menu, placeholder };
        position();
    }

    function restore(entry) {
        entry.menu.classList.remove('is-floating');
        entry.menu.style.left = entry.menu.style.top = '';
        delete entry.menu.dataset.placement;
        if (entry.placeholder.parentNode) entry.placeholder.replaceWith(entry.menu);
        else entry.menu.remove(); // the row was re-rendered (filter/pagination): drop the stale menu
    }

    function close() {
        if (!current) return;
        const entry = current;
        current = null;
        restore(entry);
        if (entry.details.open) entry.details.open = false;
    }

    // <details> toggle does not bubble; listen in the capture phase.
    document.addEventListener('toggle', (event) => {
        const details = event.target;
        if (!(details instanceof HTMLDetailsElement) || !details.classList.contains('row-actions-menu')) return;
        if (details.open) open(details);
        else if (current && current.details === details) close();
    }, true);

    // Outside click (the menu itself and its own button are inside).
    document.addEventListener('pointerdown', (event) => {
        if (!current) return;
        if (current.menu.contains(event.target) || current.details.contains(event.target)) return;
        close();
    }, true);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && current) {
            const trigger = current.details.querySelector('summary');
            close();
            trigger?.focus();
        }
    });

    // Any scroll (page or a scrollable table) and resizes keep the menu attached to its button.
    window.addEventListener('scroll', position, { capture: true, passive: true });
    window.addEventListener('resize', position);
    // Content refreshed by AJAX (filters, pagination) may remove the open row.
    document.addEventListener('daris:ajax-success', close);
})();
