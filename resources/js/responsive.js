/**
 * Mobile/tablet navigation drawer behaviour.
 *
 * The topbar's own inline script still owns the `.sidebar-toggle` click and
 * the `body.sidebar-open` class; this file never re-binds that button. It only
 * adds what the drawer was missing below the desktop breakpoint: a backdrop,
 * closing on backdrop tap / Esc / nav-link tap / resize to desktop, a page
 * scroll lock and focus handling. Pages without the shared topbar (the
 * dashboard) mark their toggle with `data-responsive-toggle` so it is bound
 * here instead.
 */
(() => {
    const DRAWER_QUERY = window.matchMedia('(max-width: 991.98px)');

    const start = () => {
        const sidebar = document.getElementById('app-sidebar');
        if (!sidebar) return;

        const body = document.body;
        const root = document.documentElement;
        const backdrop = document.createElement('div');
        backdrop.className = 'sicms-sidebar-backdrop';
        backdrop.setAttribute('aria-hidden', 'true');
        body.appendChild(backdrop);

        let lastToggle = null;
        let wasOpen = false;

        const isOpen = () => body.classList.contains('sidebar-open');
        const close = () => body.classList.remove('sidebar-open');

        // Other scripts toggle body classes too (protection shield, crop modal),
        // so only react when the drawer's open state actually changes.
        const sync = () => {
            const open = isOpen() && DRAWER_QUERY.matches;
            if (open === wasOpen) return;
            wasOpen = open;

            root.classList.toggle('sicms-drawer-lock', open);
            backdrop.classList.toggle('is-visible', open);
            document.querySelectorAll('.sidebar-toggle').forEach((toggle) => {
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });

            if (open) {
                const firstLink = sidebar.querySelector('.nav-link, a, button');
                if (firstLink && !sidebar.contains(document.activeElement)) {
                    firstLink.focus({ preventScroll: true });
                }
            } else if (sidebar.contains(document.activeElement) && lastToggle) {
                lastToggle.focus({ preventScroll: true });
            }
        };

        document.querySelectorAll('.sidebar-toggle').forEach((toggle) => {
            toggle.addEventListener('click', () => { lastToggle = toggle; });
        });

        document.querySelectorAll('[data-responsive-toggle]').forEach((toggle) => {
            toggle.addEventListener('click', () => {
                body.classList.toggle('sidebar-open');
            });
        });

        backdrop.addEventListener('click', close);

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && isOpen() && DRAWER_QUERY.matches) close();
        });

        sidebar.addEventListener('click', (event) => {
            if (DRAWER_QUERY.matches && event.target.closest('a[href]')) close();
        });

        const onBreakpointChange = () => {
            if (!DRAWER_QUERY.matches) close();
            sync();
        };
        if (DRAWER_QUERY.addEventListener) {
            DRAWER_QUERY.addEventListener('change', onBreakpointChange);
        } else if (DRAWER_QUERY.addListener) {
            DRAWER_QUERY.addListener(onBreakpointChange);
        }

        new MutationObserver(sync).observe(body, { attributes: true, attributeFilter: ['class'] });
        sync();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start, { once: true });
    } else {
        start();
    }
})();
