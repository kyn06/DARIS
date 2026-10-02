/*
 * "Specify [Field]" inputs for Other/Others choices
 * (resources/views/components/forms/other-specify.blade.php).
 *
 * A field with data-other-for="<selector>" is shown when the controlling
 * select (or checked radio) has one of data-other-values, and that control is
 * itself enabled and visible. While hidden, the input is disabled (so it is not
 * submitted) and not required; while shown it is required if data-required="1".
 * Works for items added later (dynamic respondent/witness lists, modals).
 */
(function () {
    'use strict';

    function scopeOf(field) {
        // A repeated row (e.g. one respondent/witness) is its own scope, so each row follows its own choice.
        return field.closest('[data-other-scope], .dynamic-item') || field.closest('form') || document;
    }

    function controlValue(field) {
        const controls = Array.from(scopeOf(field).querySelectorAll(field.dataset.otherFor));
        if (!controls.length) return { value: '', usable: false };
        const control = controls[0].type === 'radio' ? controls.find((radio) => radio.checked) : controls[0];
        if (!control) return { value: '', usable: !controls[0].disabled };
        // Not usable while disabled or not rendered (hidden attribute, display:none section, closed modal).
        const usable = !control.disabled && control.getClientRects().length > 0;
        return { value: control.value, usable };
    }

    function sync(field) {
        const { value, usable } = controlValue(field);
        const shown = usable && (field.dataset.otherValues || 'Other,Others').split(',').includes(value);
        field.hidden = !shown;
        const keepEnabled = field.dataset.otherKeepEnabled === '1';
        field.querySelectorAll('input, textarea, select').forEach((input) => {
            if (keepEnabled) {
                // List-style field: always posted (keeps rows aligned). Emptied only when its own
                // choice is visible and not Other, never just because a section is collapsed.
                input.disabled = false;
                if (!shown && usable) input.value = '';
            } else {
                input.disabled = !shown;
            }
            input.required = shown && input.dataset.required === '1';
        });
    }

    function syncAll(root = document) {
        root.querySelectorAll('[data-other-specify-field][data-other-for]').forEach(sync);
    }

    // Runs after field-specific handlers (they listen on the control itself or the form).
    document.addEventListener('change', () => syncAll());
    document.addEventListener('daris:ajax-success', () => syncAll());
    document.addEventListener('DOMContentLoaded', () => {
        syncAll();
        new MutationObserver((mutations) => {
            if (mutations.some((mutation) => Array.from(mutation.addedNodes).some((node) => node.nodeType === 1))) syncAll();
        }).observe(document.body, { childList: true, subtree: true });
    });

    window.DARISOtherSpecify = { sync, syncAll };
})();
