/*
 * Inline field messages for forms marked [data-inline-validate] (sign-in,
 * Create Account). Each control sits in a [data-field] wrapper; its message
 * goes into the wrapper's [data-field-error] element (rendered by the server
 * for server-side errors, created here otherwise) and is linked with
 * aria-describedby / aria-invalid. The browser's own checks (required, type,
 * min/max, maxlength) decide validity; the server validates everything again.
 * Optional per-control texts: data-error-required, data-error-invalid.
 */
(function () {
    function messageFor(control) {
        const validity = control.validity;
        if (validity.valueMissing) {
            return control.dataset.errorRequired || (control.tagName === 'SELECT' ? 'Please select an option.' : 'This field is required.');
        }
        if (validity.typeMismatch && control.type === 'email') return control.dataset.errorInvalid || 'Enter a valid email address, e.g. name@clsu.edu.ph.';
        if (validity.rangeOverflow && control.type === 'date') return control.dataset.errorInvalid || 'The date cannot be in the future.';
        return control.dataset.errorInvalid || control.validationMessage;
    }

    function errorBox(control, create) {
        const field = control.closest('[data-field]');
        if (!field) return null;
        let box = field.querySelector('[data-field-error]');
        if (!box && create) {
            box = document.createElement('p');
            box.className = 'auth-error';
            box.setAttribute('data-field-error', '');
            box.setAttribute('aria-live', 'polite');
            box.hidden = true;
            field.appendChild(box);
        }
        if (box && !box.id) box.id = `${control.id || control.name}-error`;
        return box;
    }

    function describe(control, id, on) {
        const ids = (control.getAttribute('aria-describedby') || '').split(/\s+/).filter((part) => part && part !== id);
        if (on) ids.push(id);
        if (ids.length) control.setAttribute('aria-describedby', ids.join(' '));
        else control.removeAttribute('aria-describedby');
    }

    function show(control, message) {
        const box = errorBox(control, true);
        if (!box) return;
        box.innerHTML = '<i class="bi bi-exclamation-circle" aria-hidden="true"></i><span></span>';
        box.querySelector('span').textContent = message;
        box.hidden = false;
        control.setAttribute('aria-invalid', 'true');
        describe(control, box.id, true);
    }

    function clear(control) {
        const box = errorBox(control, false);
        if (!box || box.hidden) return;
        box.hidden = true;
        control.removeAttribute('aria-invalid');
        describe(control, box.id, false);
    }

    const checkable = (control) => control.willValidate && control.closest('[data-field]') && control.type !== 'hidden';

    function wire(form) {
        if (form.dataset.inlineValidateReady) return;
        form.dataset.inlineValidateReady = '1';
        form.noValidate = true;

        // Server-rendered messages: link them to their controls.
        form.querySelectorAll('[data-field-error]:not([hidden])').forEach((box) => {
            const control = box.closest('[data-field]')?.querySelector('input, select, textarea');
            if (!control) return;
            if (!box.id) box.id = `${control.id || control.name}-error`;
            control.setAttribute('aria-invalid', 'true');
            describe(control, box.id, true);
        });

        // Capture phase: runs before other submit handlers (e.g. password-fields.js loading state).
        form.addEventListener('submit', (event) => {
            let first = null;
            Array.from(form.elements).forEach((control) => {
                if (!checkable(control)) return;
                control.dataset.touched = '1';
                if (control.checkValidity()) return;
                show(control, messageFor(control));
                first = first || control;
            });
            if (!first) return;
            event.preventDefault();
            event.stopImmediatePropagation();
            first.focus();
        }, true);

        const recheck = (event) => {
            const control = event.target;
            if (!checkable(control)) return;
            if (control.checkValidity()) clear(control);
            else if (event.type === 'focusout' && control.dataset.touched) show(control, messageFor(control));
        };
        form.addEventListener('input', recheck);
        form.addEventListener('change', (event) => { event.target.dataset.touched = '1'; recheck(event); });
        form.addEventListener('focusout', (event) => {
            if (event.target.value) event.target.dataset.touched = '1';
            recheck(event);
        });
    }

    const init = () => document.querySelectorAll('form[data-inline-validate]').forEach(wire);
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
