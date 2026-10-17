(() => {
    const form = document.querySelector('form[data-complaint-wizard]');
    if (!form) return;

    const steps = [...form.querySelectorAll('[data-wizard-step]')].sort((a, b) => Number(a.dataset.wizardStep) - Number(b.dataset.wizardStep));
    if (steps.length !== 6) return;

    const labels = ['Complainant', 'Incident', 'Respondent', 'Witness', 'Evidence', 'Review'];
    const progress = document.createElement('nav');
    progress.className = 'wizard-progress';
    progress.setAttribute('aria-label', 'Complaint form progress');
    progress.innerHTML = labels.map((label, index) => `<button type="button" class="wizard-progress-step" data-wizard-target="${index + 1}" aria-label="Step ${index + 1}: ${label}"><span>${index + 1}</span><b>${label}</b></button>`).join('');
    form.insertBefore(progress, form.firstElementChild?.nextElementSibling || form.firstChild);

    const navigation = document.createElement('div');
    navigation.className = 'wizard-navigation';
    navigation.innerHTML = '<button type="button" class="btn-secondary wizard-back"><i class="bi bi-arrow-left"></i> Back</button><span class="wizard-position" aria-live="polite"></span><button type="button" class="btn-submit wizard-next">Next <i class="bi bi-arrow-right"></i></button>';
    form.appendChild(navigation);

    let current = 1;
    const errorId = control => `wizard-error-${String(control.id || control.name || 'field').replace(/[^a-zA-Z0-9_-]/g, '-')}`;
    const innerHidden = (control, step) => {
        const hidden = control.closest('[hidden]');
        return hidden && hidden !== step;
    };
    const stepControls = step => [...step.querySelectorAll('input, select, textarea')]
        .filter(control => !control.disabled && control.type !== 'hidden' && !innerHidden(control, step));
    const validationMessage = control => {
        const validity = control.validity;
        if (validity.valueMissing) return control.tagName === 'SELECT' ? 'Please select an option.' : 'This field is required.';
        if (validity.typeMismatch && control.type === 'email') return 'Enter a valid email address.';
        if (validity.typeMismatch && control.type === 'url') return 'Enter a valid web address.';
        if (validity.rangeOverflow && ['date', 'datetime-local'].includes(control.type)) return 'The date cannot be in the future.';
        if (validity.rangeUnderflow || validity.rangeOverflow) return `Enter a value between ${control.min || 'the minimum'} and ${control.max || 'the maximum'}.`;
        if (validity.patternMismatch) return control.title || 'Enter a valid value.';
        if (validity.tooLong) return `Use no more than ${control.maxLength} characters.`;
        return control.validationMessage || 'Enter a valid value.';
    };
    const fieldHost = control => control.closest('.field') || control.closest('.check-row') || control.closest('.radio-group') || control.closest('.dynamic-item') || control.parentElement;
    const relatedControls = control => control.name && ['radio', 'checkbox'].includes(control.type)
        ? [...form.elements].filter(item => item.name === control.name)
        : [control];
    const errorBox = (control, create = false) => {
        const host = fieldHost(control);
        if (!host) return null;
        let box = host.querySelector(':scope > .wizard-field-error, :scope > .field-error');
        if (!box && create) {
            box = document.createElement('div');
            box.className = 'wizard-field-error';
            box.id = errorId(control);
            box.setAttribute('role', 'alert');
            host.appendChild(box);
        }
        if (box && !box.id) box.id = errorId(control);
        return box;
    };
    const describe = (control, id, add) => {
        const ids = (control.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean).filter(value => value !== id);
        if (add) ids.push(id);
        if (ids.length) control.setAttribute('aria-describedby', ids.join(' '));
        else control.removeAttribute('aria-describedby');
    };
    const showError = (control, message) => {
        const box = errorBox(control, true);
        if (!box) return;
        box.textContent = message;
        fieldHost(control)?.classList.add('wizard-invalid');
        relatedControls(control).forEach(item => {
            item.setAttribute('aria-invalid', 'true');
            describe(item, box.id, true);
            item.dataset.wizardTouched = '1';
        });
    };
    const clearError = control => {
        const box = errorBox(control);
        const id = box?.id || errorId(control);
        if (box?.classList.contains('wizard-field-error')) box.remove();
        else if (box && !box.hasAttribute('data-section-error')) box.textContent = '';
        fieldHost(control)?.classList.remove('wizard-invalid', 'is-invalid');
        control.classList.remove('is-invalid');
        relatedControls(control).forEach(item => {
            item.removeAttribute('aria-invalid');
            item.classList.remove('is-invalid');
            describe(item, id, false);
        });
    };
    const validateControl = control => {
        const value = String(control.value || '').trim();
        const customMessage = control.hasAttribute('data-sicms-phone') && value && window.SICMSValidation?.normalizePhone(value) === null
            ? 'Enter a valid Philippine mobile number.' : '';
        if (control.checkValidity() && !customMessage) {
            clearError(control);
            return true;
        }
        showError(control, customMessage || validationMessage(control));
        return false;
    };
    const updateStepErrors = () => {
        progress.querySelectorAll('.wizard-progress-step').forEach((button, index) => {
            const step = steps[index];
            const hasErrors = !!step.querySelector('.wizard-invalid, input.is-invalid, select.is-invalid, textarea.is-invalid, [aria-invalid="true"], .field-error:not(:empty), [data-section-error]:not(:empty)');
            button.classList.toggle('has-error', hasErrors);
            const base = `Step ${index + 1}: ${labels[index]}`;
            button.setAttribute('aria-label', hasErrors ? `${base}, contains errors` : base);
        });
    };
    const focusInvalid = control => {
        control.scrollIntoView({ behavior: 'smooth', block: 'center' });
        setTimeout(() => control.focus({ preventScroll: true }), 180);
    };
    const validateStep = (step, focus = true) => {
        if (step.dataset.wizardStep === '5') {
            const evidence = step.querySelector('[data-evidence-field]');
            if (evidence && window.DARISEvidence) window.DARISEvidence.validate(evidence);
        }
        const controls = stepControls(step);
        const handledGroups = new Set();
        let firstInvalid = null;
        controls.forEach(control => {
            const groupKey = ['radio', 'checkbox'].includes(control.type) && control.name ? control.name : null;
            if (groupKey && handledGroups.has(groupKey)) return;
            if (groupKey) handledGroups.add(groupKey);
            control.dataset.wizardTouched = '1';
            if (!validateControl(control) && !firstInvalid) firstInvalid = control;
        });
        if (!firstInvalid) step.querySelectorAll('.is-invalid').forEach(element => element.classList.remove('is-invalid'));
        updateStepErrors();
        if (firstInvalid && focus) focusInvalid(firstInvalid);
        return !firstInvalid;
    };
    const validateAll = () => {
        let firstStep = 0;
        let firstControl = null;
        steps.forEach((step, index) => {
            if (step.dataset.wizardStep === '5') {
                const evidence = step.querySelector('[data-evidence-field]');
                if (evidence && window.DARISEvidence) window.DARISEvidence.validate(evidence);
            }
            const handledGroups = new Set();
            let stepInvalid = false;
            stepControls(step).forEach(control => {
                const groupKey = ['radio', 'checkbox'].includes(control.type) && control.name ? control.name : null;
                if (groupKey && handledGroups.has(groupKey)) return;
                if (groupKey) handledGroups.add(groupKey);
                control.dataset.wizardTouched = '1';
                if (!validateControl(control)) {
                    stepInvalid = true;
                    if (!firstControl) {
                        firstStep = index + 1;
                        firstControl = control;
                    }
                }
            });
            if (!stepInvalid) step.querySelectorAll('.is-invalid').forEach(element => element.classList.remove('is-invalid'));
        });
        updateStepErrors();
        if (!firstControl) return true;
        show(firstStep);
        focusInvalid(firstControl);
        return false;
    };

    const show = (number, validate = false) => {
        if (validate && number > current && !validateStep(steps[current - 1])) return false;
        current = Math.max(1, Math.min(6, number));
        steps.forEach((step, index) => {
            const active = index + 1 === current;
            step.hidden = !active;
            step.classList.toggle('is-active', active);
        });
        progress.querySelectorAll('.wizard-progress-step').forEach((button, index) => {
            button.classList.toggle('is-active', index + 1 === current);
            button.classList.toggle('is-complete', index + 1 < current);
            button.setAttribute('aria-current', index + 1 === current ? 'step' : 'false');
        });
        navigation.hidden = current === 6;
        navigation.querySelector('.wizard-back').hidden = current === 1;
        navigation.querySelector('.wizard-next').hidden = current === 6;
        navigation.querySelector('.wizard-position').textContent = `Step ${current} of 6`;
        if (current === 6) form.dispatchEvent(new CustomEvent('complaint-wizard-review'));
        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        return true;
    };

    navigation.querySelector('.wizard-back').addEventListener('click', () => show(current - 1));
    navigation.querySelector('.wizard-next').addEventListener('click', () => show(current + 1, true));
    form.addEventListener('submit', event => {
        if (current < 6) {
            event.preventDefault();
            event.stopImmediatePropagation();
            show(current + 1, true);
            return;
        }
        if (!validateAll()) {
            event.preventDefault();
            event.stopImmediatePropagation();
            form.dispatchEvent(new CustomEvent('complaint-wizard-invalid'));
            if (event.submitter) event.submitter.disabled = false;
        }
    }, true);
    progress.addEventListener('click', event => {
        const button = event.target.closest('[data-wizard-target]');
        if (!button) return;
        const target = Number(button.dataset.wizardTarget);
        if (target <= current || target === current + 1) show(target, target > current);
    });

    form.querySelectorAll('[data-wizard-edit]').forEach(button => button.addEventListener('click', () => show(Number(button.dataset.wizardEdit))));
    window.DARISComplaintWizard = { show, current: () => current, validateStep: () => validateStep(steps[current - 1]), validateAll };

    const liveRecheck = event => {
        const control = event.target;
        if (!control.matches?.('input, select, textarea') || !control.dataset.wizardTouched) return;
        validateControl(control);
        updateStepErrors();
    };
    form.addEventListener('input', liveRecheck);
    form.addEventListener('change', liveRecheck);
    form.addEventListener('focusout', event => {
        const control = event.target;
        if (!control.matches?.('input, select, textarea') || !control.dataset.wizardTouched) return;
        validateControl(control);
        updateStepErrors();
    });

    const review = form.querySelector('#wizardReviewContent');
    const fieldValue = control => {
        if (control.type === 'checkbox' || control.type === 'radio') return control.checked ? (control.closest('label')?.innerText.trim() || control.value) : '';
        if (control.type === 'file') return [...control.files].map(file => file.name).join(', ');
        if (control.tagName === 'SELECT') return control.selectedOptions[0]?.text.trim() || '';
        return String(control.value || '').trim();
    };
    const buildGenericReview = () => {
        if (!review) return;
        review.replaceChildren();
        steps.slice(0, 5).forEach((step, index) => {
            const card = document.createElement('section');
            const heading = document.createElement('h3');
            heading.textContent = `${index + 1}. ${labels[index]} Information`;
            const edit = document.createElement('button');
            edit.type = 'button';
            edit.className = 'review-edit';
            edit.innerHTML = '<i class="bi bi-pencil-square" aria-hidden="true"></i><span>Edit</span>';
            edit.addEventListener('click', () => show(index + 1));
            card.append(heading, edit);
            const seen = new Set();
            [...step.querySelectorAll('input, select, textarea')].forEach(control => {
                const hiddenContainer = control.closest('[hidden]');
                if (!control.name || control.disabled || control.type === 'hidden' || (hiddenContainer && hiddenContainer !== step) || seen.has(control.name)) return;
                const related = [...step.querySelectorAll(`[name="${CSS.escape(control.name)}"]`)];
                const values = related.map(fieldValue).filter(Boolean);
                seen.add(control.name);
                if (!values.length && !control.required) return;
                const row = document.createElement('div');
                row.className = 'review-row';
                const label = document.createElement('span');
                label.textContent = control.closest('.field')?.querySelector('label')?.innerText.replace('*', '').trim() || control.name.replaceAll('_', ' ').replace(/\[.*$/, '');
                const value = document.createElement('strong');
                value.textContent = values.join(', ') || 'Required information is incomplete';
                if (!values.length) value.className = 'review-missing';
                row.append(label, value);
                card.appendChild(row);
            });
            review.appendChild(card);
        });
    };
    form.addEventListener('complaint-wizard-review', buildGenericReview);

    form.querySelectorAll('.field-error:not(:empty), [data-section-error]').forEach(box => {
        const control = box.closest('.field, .check-row, .dynamic-item')?.querySelector('input:not([type="hidden"]), select, textarea');
        if (!control) return;
        control.dataset.wizardTouched = '1';
        control.setAttribute('aria-invalid', 'true');
        if (!box.id) box.id = errorId(control);
        describe(control, box.id, true);
    });
    const errorStep = steps.findIndex(step => step.querySelector('.field-error:not(:empty), [data-section-error]')) + 1;
    show(errorStep || 1);
    updateStepErrors();
})();
