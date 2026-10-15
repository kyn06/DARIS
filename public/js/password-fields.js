/*
 * New-password fields for forms marked [data-password-form]
 * (Create Account, respondent invitation). Markup inside the form:
 *   #password + .password-toggle[aria-controls="password"]
 *   [data-password-meter] with five [data-rule] segments, [data-password-hint], [data-password-status]
 *   #confirm_password + its toggle, [data-password-mismatch]
 *   optional [data-submit-button] (data-loading-label) for the loading state.
 * The rules mirror App\Helpers\Security::strongPasswordErrors(); the server
 * checks them again, so this only gives earlier feedback.
 */
(function () {
    const RULES = {
        length: { test: (value) => value.length >= 12, label: 'at least 12 characters' },
        upper: { test: (value) => /[A-Z]/.test(value), label: 'an uppercase letter' },
        lower: { test: (value) => /[a-z]/.test(value), label: 'a lowercase letter' },
        number: { test: (value) => /\d/.test(value), label: 'a number' },
        special: { test: (value) => /[^A-Za-z0-9]/.test(value), label: 'a special character' },
    };

    function wire(form) {
        // Each eye button controls only its own field; passwords start hidden.
        form.querySelectorAll('.password-toggle[aria-controls]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.getAttribute('aria-controls'));
                if (!input) return;
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                const icon = button.querySelector('i');
                if (icon) icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
                button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                button.setAttribute('aria-pressed', show ? 'true' : 'false');
            });
        });

        const password = form.querySelector('#password');
        const confirm = form.querySelector('#confirm_password');
        const meter = form.querySelector('[data-password-meter]');
        const hint = form.querySelector('[data-password-hint]');
        const status = form.querySelector('[data-password-status]');
        const mismatch = form.querySelector('[data-password-mismatch]');
        const submit = form.querySelector('[data-submit-button]');
        if (!password || !confirm) return;

        const missing = () => Object.keys(RULES).filter((rule) => !RULES[rule].test(password.value));

        const syncMeter = () => {
            const unmet = missing();
            const typed = password.value !== '';
            if (meter) {
                meter.querySelectorAll('[data-rule]').forEach((segment) => {
                    segment.classList.toggle('is-met', typed && !unmet.includes(segment.dataset.rule));
                });
                meter.classList.toggle('is-weak', typed && unmet.length > 0);
            }
            if (hint) {
                hint.classList.toggle('is-weak', typed && unmet.length > 0);
                hint.classList.toggle('is-strong', unmet.length === 0);
            }
            if (status) {
                status.textContent = !typed ? '' : (unmet.length === 0
                    ? 'All password requirements met.'
                    : 'Password still needs ' + unmet.map((rule) => RULES[rule].label).join(', ') + '.');
            }
            return unmet.length === 0;
        };

        // The mismatch message appears once something is typed in Confirm Password (or on submit).
        const syncMatch = (force) => {
            const isMismatch = confirm.value !== password.value && (force || confirm.value !== '');
            if (mismatch) mismatch.hidden = !isMismatch;
            confirm.setAttribute('aria-invalid', isMismatch ? 'true' : 'false');
            return !isMismatch;
        };

        password.addEventListener('input', () => {
            password.setAttribute('aria-invalid', 'false');
            syncMeter();
            syncMatch(false);
        });
        confirm.addEventListener('input', () => syncMatch(false));

        const originalLabel = submit ? submit.innerHTML : '';
        const resetSubmit = () => {
            delete form.dataset.submitting;
            if (!submit) return;
            submit.disabled = false;
            submit.removeAttribute('aria-busy');
            submit.innerHTML = originalLabel;
        };

        form.addEventListener('submit', (event) => {
            // A second click while the first request is on its way is ignored.
            if (form.dataset.submitting) {
                event.preventDefault();
                return;
            }
            const strong = syncMeter();
            const matches = syncMatch(true);
            password.setAttribute('aria-invalid', strong ? 'false' : 'true');
            if (!strong || !matches) {
                event.preventDefault();
                if (!strong) {
                    if (hint) hint.classList.add('is-weak');
                    if (meter) meter.classList.add('is-weak');
                    password.focus();
                } else {
                    confirm.focus();
                }
                return;
            }
            form.dataset.submitting = '1';
            if (submit) {
                submit.disabled = true;
                submit.setAttribute('aria-busy', 'true');
                const label = submit.dataset.loadingLabel || 'Please wait...';
                submit.innerHTML = '<span class="submit-spinner" aria-hidden="true"></span>' + label.replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
            }
        });

        // Coming back with the browser's Back button must not leave the button stuck.
        window.addEventListener('pageshow', (event) => { if (event.persisted) resetSubmit(); });
        syncMeter();
    }

    function init() {
        document.querySelectorAll('form[data-password-form]').forEach((form) => {
            if (form.dataset.passwordWired) return;
            form.dataset.passwordWired = '1';
            wire(form);
        });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
