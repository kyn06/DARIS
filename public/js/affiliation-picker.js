/*
 * Two-step College / Institute / Office picker
 * (resources/views/components/forms/affiliation-select.blade.php).
 *
 * [data-affiliation-value] is the real, named, visually hidden field.
 * [data-affiliation-main] picks a college or an office category;
 * [data-affiliation-sub] then lists that college's departments (optional)
 * or that category's specific offices (required). Choosing in either visible
 * dropdown writes the combined value into the real field; changing the first
 * one clears the second.
 *
 * The other direction is kept in sync too: values set by scripts
 * (field.value = ...), form resets, and the real field's disabled / required /
 * aria-invalid state. Pickers added later (cloned respondent and witness rows,
 * popups copied from the case page) are set up automatically.
 */
(function () {
    if (window.DarisAffiliationPicker) return;

    const CATEGORY_PREFIX = 'group:';
    const LEGACY = '__legacy__';
    const nativeValue = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');

    function init(picker) {
        if (picker.__affiliationReady) return;
        const real = picker.querySelector('[data-affiliation-value]');
        const main = picker.querySelector('[data-affiliation-main]');
        const sub = picker.querySelector('[data-affiliation-sub]');
        const wrap = picker.querySelector('[data-affiliation-sub-wrap]');
        const subLabel = picker.querySelector('[data-affiliation-sub-label]');
        if (!real || !main || !sub || !wrap) return;
        picker.__affiliationReady = true;

        let map = {};
        try { map = JSON.parse(picker.dataset.affiliationMap || '{}'); } catch (error) { map = {}; }
        // Registration: a college alone is not enough; one of its departments must be chosen.
        const departmentRequired = picker.hasAttribute('data-require-department');
        const collegeAloneValue = (key) => (departmentRequired && map[key]?.kind === 'department' ? '' : key);
        const legacyOption = main.querySelector(`option[value="${LEGACY}"]`);
        const legacyValue = legacyOption ? legacyOption.textContent.replace(/\s*\(previously recorded\)\s*$/, '').trim() : '';

        const readReal = () => nativeValue.get.call(real);
        const writeReal = (value) => {
            if (readReal() === value) return;
            nativeValue.set.call(real, value);
            real.dispatchEvent(new Event('input', { bubbles: true }));
            real.dispatchEvent(new Event('change', { bubbles: true }));
        };

        const renderSub = (key, selected) => {
            const entry = map[key];
            sub.replaceChildren();
            if (!entry) {
                wrap.hidden = true;
                sub.disabled = true;
                sub.required = false;
                return;
            }
            const placeholder = new Option(entry.placeholder, '');
            sub.append(placeholder);
            entry.options.forEach((option) => {
                const element = new Option(option.label, option.value, false, option.value === selected);
                if (option.keywords) element.dataset.keywords = option.keywords;
                sub.append(element);
            });
            if (!selected) sub.value = '';
            if (subLabel) subLabel.textContent = entry.label;
            sub.setAttribute('aria-label', entry.label);
            sub.required = entry.kind === 'office' || departmentRequired;
            sub.disabled = real.disabled;
            wrap.hidden = false;
        };

        /* Show the real field's value in the two visible dropdowns. */
        const fromReal = () => {
            const value = readReal();
            let key = '';
            let selected = '';
            if (value !== '') {
                if (main.querySelector(`option[value="${CSS.escape(value)}"]`) && !value.startsWith(CATEGORY_PREFIX)) {
                    key = value; // a college on its own
                } else {
                    for (const [candidate, entry] of Object.entries(map)) {
                        if (entry.options.some((option) => option.value === value)) {
                            key = candidate;
                            selected = value;
                            break;
                        }
                    }
                    if (!key && legacyOption && value === legacyValue) key = LEGACY;
                }
            }
            main.value = key;
            renderSub(key, selected);
        };

        main.addEventListener('change', () => {
            const key = main.value;
            renderSub(key, '');
            if (key === LEGACY) writeReal(legacyValue);
            else if (key === '' || key.startsWith(CATEGORY_PREFIX)) writeReal(''); // a category needs its specific office
            else writeReal(collegeAloneValue(key)); // a college; its department is optional unless required
        });

        sub.addEventListener('change', () => {
            const key = main.value;
            if (sub.value) writeReal(sub.value);
            else writeReal(key && !key.startsWith(CATEGORY_PREFIX) && key !== LEGACY ? collegeAloneValue(key) : '');
        });

        // Values set by scripts (e.g. filling the Update Respondent form).
        Object.defineProperty(real, 'value', {
            configurable: true,
            get: readReal,
            set(value) { nativeValue.set.call(real, value); fromReal(); },
        });
        real.form?.addEventListener('reset', () => window.setTimeout(fromReal, 0));

        // Mirror the real field's state (type switches toggle disabled / required).
        const syncState = () => {
            main.disabled = real.disabled;
            sub.disabled = real.disabled || !map[main.value];
            const invalid = real.getAttribute('aria-invalid');
            if (invalid) main.setAttribute('aria-invalid', invalid);
            else main.removeAttribute('aria-invalid');
        };
        new MutationObserver(syncState).observe(real, { attributes: true, attributeFilter: ['disabled', 'required', 'aria-invalid'] });

        fromReal();
        syncState();
    }

    const initWithin = (root) => {
        if (!root || root.nodeType !== 1) return;
        if (root.matches('[data-affiliation-picker]')) init(root);
        root.querySelectorAll('[data-affiliation-picker]').forEach(init);
    };

    // The field's <label for> points at the hidden real field; send it to the first dropdown.
    document.addEventListener('click', (event) => {
        const label = event.target.closest && event.target.closest('label[for]');
        if (!label) return;
        const real = document.getElementById(label.htmlFor);
        const main = real?.matches('[data-affiliation-value]') ? real.closest('[data-affiliation-picker]')?.querySelector('[data-affiliation-main]') : null;
        if (!main) return;
        event.preventDefault();
        main.focus();
    });

    const start = () => {
        initWithin(document.body);
        new MutationObserver((mutations) => {
            mutations.forEach((mutation) => mutation.addedNodes.forEach(initWithin));
        }).observe(document.body, { childList: true, subtree: true });
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true });
    else start();

    window.DarisAffiliationPicker = { init: initWithin };
})();
