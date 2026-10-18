(() => {
    const config = window.SICMS_PROTECTION;
    if (!config || !config.endpoint) return;

    const THROTTLE_MS = 30000;
    const lastSent = {};
    const platform = navigator.userAgentData?.platform || navigator.platform || navigator.userAgent || '';
    const isApplePlatform = /mac|iphone|ipad|ipod/i.test(platform);
    let toastTimer = null;
    let verifying = false;

    // =================================================================
    // HISTORY-RESTORE GUARD
    // -----------------------------------------------------------------
    // Responses are sent uncacheable, so a Back press normally re-runs the
    // request and the server answers 302. Browsers may still restore a
    // protected page from the back/forward cache, which replays the old DOM
    // without asking the server whether the session survived. Two things
    // close that gap:
    //   1. logout leaves a flag in this browser, so the verdict needs no
    //      network at all;
    //   2. otherwise the server is asked over a no-store request.
    // The page is kept shielded from pagehide until that verdict lands, so
    // protected content is never painted in the meantime.
    // =================================================================
    const LOGOUT_FLAG = config.logoutFlag || 'sicms:logged-out';
    const LOGIN_URL = config.loginUrl || '/login.php';
    const SESSION_ENDPOINT = config.sessionEndpoint || '';

    const readLogoutFlag = () => {
        try {
            if (window.sessionStorage.getItem(LOGOUT_FLAG)) return true;
        } catch (_) {}
        try {
            if (window.localStorage.getItem(LOGOUT_FLAG)) return true;
        } catch (_) {}
        return false;
    };

    const clearLogoutFlag = () => {
        try { window.sessionStorage.removeItem(LOGOUT_FLAG); } catch (_) {}
        try { window.localStorage.removeItem(LOGOUT_FLAG); } catch (_) {}
    };

    // The server let this document render, so whatever flag was here is stale.
    clearLogoutFlag();

    const leaveForLogin = () => {
        // replace(), not assign(): the protected URL must leave the history
        // stack so Back cannot return to it.
        window.location.replace(LOGIN_URL);
    };

    const probeSession = () => {
        if (!SESSION_ENDPOINT) return Promise.resolve(false);

        const controller = typeof AbortController === 'function' ? new AbortController() : null;
        const timer = setTimeout(() => { if (controller) controller.abort(); }, 5000);

        return fetch(SESSION_ENDPOINT, {
            method: 'GET',
            cache: 'no-store',
            credentials: 'same-origin',
            redirect: 'follow',
            signal: controller ? controller.signal : undefined,
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
            .then((res) => res.ok)
            .catch(() => false)
            .then((alive) => { clearTimeout(timer); return alive; });
    };

    const verifyRestoredPage = () => {
        if (readLogoutFlag()) {
            leaveForLogin();
            return;
        }

        // Hold the shield for the whole round trip: blur/focus and tab-switch
        // must not uncover a page that is still being re-authorised.
        verifying = true;

        probeSession().then((alive) => {
            verifying = false;
            if (!alive) {
                leaveForLogin();
                return;
            }
            if (shieldEnabled) shieldOff();
        });
    };

    const showToast = (text) => {
        let el = document.querySelector('.sicms-guard-toast');
        if (!el) {
            el = document.createElement('div');
            el.className = 'sicms-guard-toast';
            el.setAttribute('role', 'alert');
            document.body.appendChild(el);
        }
        el.textContent = text;
        el.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => el.classList.remove('show'), 4000);
    };

    const report = (event) => {
        const now = Date.now();
        if (lastSent[event] && now - lastSent[event] < THROTTLE_MS) return;
        lastSent[event] = now;
        try {
            fetch(config.endpoint, {
                method: 'POST',
                keepalive: true,
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': config.token || ''
                },
                body: JSON.stringify({ event, page: location.pathname })
            }).catch(() => {});
        } catch (_) {}
    };

    const shieldOn = () => document.body.classList.add('sicms-shielded');
    const shieldOff = () => { if (!verifying) document.body.classList.remove('sicms-shielded'); };
    const shieldEnabled = !!config.shield;

    if (shieldEnabled) {
        window.addEventListener('blur', shieldOn);
        window.addEventListener('focus', shieldOff);
        // Shield on the way out so a back/forward cache restore has nothing
        // readable on screen while the session is being verified.
        window.addEventListener('pagehide', shieldOn);
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) shieldOn(); else shieldOff();
        });
    }

    // A persisted pageshow is a back/forward cache restore: the DOM came back
    // from this browser, not from the server, so it must be re-authorised
    // before it is allowed to be seen.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            if (shieldEnabled) shieldOn();
            verifyRestoredPage();
            return;
        }

        if (!document.hidden && shieldEnabled) shieldOff();
    });

    document.addEventListener('keyup', (e) => {
        if (e.key === 'PrintScreen' || e.keyCode === 44) {
            if (shieldEnabled) {
                shieldOn();
                setTimeout(shieldOff, 900);
            }
            report('printscreen');
            showToast('Screen capture attempt detected. This action has been logged.');
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(' ').catch(() => {});
            }
        }
    });

    document.addEventListener('keydown', (e) => {
        // macOS/iPadOS screenshot shortcuts. The OS may consume these before
        // the browser sees them, so this only logs shortcuts delivered to JS.
        if (isApplePlatform && e.metaKey && e.shiftKey && !e.ctrlKey && !e.altKey
            && ['Digit3', 'Digit4', 'Digit5'].includes(e.code)) {
            report('apple_screenshot');
            showToast('Screenshot shortcut detected. This action has been logged.');
        }

        if ((e.ctrlKey || e.metaKey) && !e.shiftKey && !e.altKey
            && String(e.key).toLowerCase() === 'p') {
            e.preventDefault();
            report('print_attempt');
            showToast('Printing is disabled for this page.');
        }
    });

    window.addEventListener('beforeprint', () => report('print_attempt'));
})();
