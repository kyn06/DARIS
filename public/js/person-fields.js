/*
 * Respondent / witness editors (resources/views/complaints/partials/person-item.blade.php)
 * used by the online, staff-assisted and revision complaint forms.
 *
 * - Known / Unknown identity per person: the hidden section's controls are
 *   disabled (not submitted) and lose "required", so they never block submit.
 * - Type-specific fields (Student / Employee / Other) follow the same rule.
 * - Witnesses: No Witness / Known Witness / Unknown Witness.
 * - Each new item gets its own key, so its fields post as e.g. respondent_name[n3].
 *
 * Requires window.DARIS_PROGRAMS_BY_COLLEGE ({ college: [programs] }).
 */
(function () {
    'use strict';

    let nextKey = 1;
    const programs = () => window.DARIS_PROGRAMS_BY_COLLEGE || {};
    const controlsIn = (element) => Array.from(element ? element.querySelectorAll('input, select, textarea') : []);

    function populatePrograms(collegeSelect, courseSelect, preserveSelection) {
        if (!collegeSelect || !courseSelect) return;
        const previous = preserveSelection ? courseSelect.value : '';
        const list = programs()[collegeSelect.value] || [];
        courseSelect.replaceChildren(new Option(list.length ? 'Select Course/Program' : 'Select a college first', ''));
        list.forEach((program) => courseSelect.add(new Option(program, program)));
        courseSelect.disabled = collegeSelect.disabled || list.length === 0;
        if (previous && list.includes(previous)) courseSelect.value = previous;
    }

    function setEnabled(element, enabled) {
        controlsIn(element).forEach((control) => {
            control.disabled = !enabled;
            if (control.dataset.required === '1') control.required = enabled;
        });
    }

    function identityOf(item) {
        return item.querySelector('[data-person-identity]:checked')?.value
            || item.querySelector('[data-person-identity-value]')?.value
            || (item.dataset.personItem === 'witness' ? witnessMode() : 'known');
    }

    function updateItem(item, editorEnabled = true) {
        if (!item) return;
        const kind = item.dataset.personItem;
        const known = identityOf(item) === 'known';
        const knownBox = item.querySelector('[data-identity-section="known"]');
        const unknownBox = item.querySelector('[data-identity-section="unknown"]');

        // Identity radios, id and statement follow the editor (off when "No Witness").
        controlsIn(item).filter((control) => !knownBox.contains(control) && !unknownBox.contains(control))
            .forEach((control) => { if (!control.dataset.lockedDisabled) control.disabled = !editorEnabled; });

        knownBox.hidden = !known;
        unknownBox.hidden = known;
        setEnabled(unknownBox, editorEnabled && !known);
        setEnabled(knownBox, editorEnabled && known);
        if (!editorEnabled || !known) return;

        const typeSelect = item.querySelector('[data-person-type]');
        const type = typeSelect?.value || (kind === 'witness' ? 'Student' : '');
        knownBox.querySelectorAll(`[data-${kind}-types]`).forEach((field) => {
            const visible = field.dataset[`${kind}Types`].split(',').includes(type);
            field.hidden = !visible;
            controlsIn(field).forEach((control) => {
                control.disabled = !visible;
                // e.g. "Specify Respondent Type" is required only while type Other is selected.
                if (control.dataset.required === '1') control.required = visible;
            });
        });
        const college = item.querySelector('[data-college-select]');
        const course = item.querySelector('[data-course-select]');
        if (college && course) {
            if (college.disabled) course.disabled = true;
            else populatePrograms(college, course, true);
        }
    }

    function addPerson(kind, identity) {
        const list = document.querySelector(`[data-person-list="${kind}"]`);
        const template = document.getElementById(`${kind}-item-template`);
        if (!list || !template) return null;
        const holder = document.createElement('div');
        holder.innerHTML = template.innerHTML.replace(/__KEY__/g, `n${Date.now().toString(36)}${nextKey++}`);
        const item = holder.firstElementChild;
        list.appendChild(item);
        const radio = item.querySelector(`[data-person-identity][value="${identity === 'unknown' ? 'unknown' : 'known'}"]`);
        if (radio) radio.checked = true;
        const identityField = item.querySelector('[data-person-identity-value]');
        if (identityField) identityField.value = identity === 'unknown' ? 'unknown' : 'known';
        updateItem(item, true);
        return item;
    }

    function witnessMode() {
        return document.querySelector('[data-witness-mode-group] input[name="witness_mode"]:checked')?.value || '';
    }

    function applyWitnessMode(fromUser) {
        const editor = document.querySelector('[data-people-editor="witness"]');
        if (!editor) return;
        const mode = witnessMode();
        const entries = editor.querySelector('[data-witness-entries]');
        const active = mode === 'known' || mode === 'unknown';
        if (entries) entries.hidden = !active;
        const items = Array.from(editor.querySelectorAll('[data-person-item="witness"]'));
        if (active) {
            // The section choice sets the identity for each witness.
            items.forEach((item) => {
                const radio = item.querySelector(`[data-person-identity][value="${mode}"]`);
                if (fromUser && radio && !radio.disabled) radio.checked = true;
                const identityField = item.querySelector('[data-person-identity-value]');
                if (identityField) identityField.value = mode;
            });
        }
        items.forEach((item) => updateItem(item, active));
        if (active && items.length === 0) addPerson('witness', mode);
    }

    /* One line per person for review screens. */
    function summarize(kind) {
        const value = (item, field) => item.querySelector(`[name^="${kind}_${field}["]`)?.value?.trim() || '';
        if (kind === 'witness' && witnessMode() === 'none') return ['No witness'];
        return Array.from(document.querySelectorAll(`[data-person-item="${kind}"]`)).map((item) => {
            if (identityOf(item) === 'unknown') {
                const sexSelect = item.querySelector(`[name^="${kind}_observed_sex["]`);
                const sex = sexSelect ? sexSelect.options[sexSelect.selectedIndex]?.text : 'Unknown';
                const description = value(item, 'description');
                return `Unknown ${kind} (observed sex: ${sex})${description ? ` — ${description}` : ''}`;
            }
            const name = value(item, 'name');
            if (!name) return '';
            const type = value(item, 'type') || (kind === 'witness' ? 'Student' : '');
            const details = type === 'Student' ? [value(item, 'student_no'), value(item, 'course'), value(item, 'section')]
                : type === 'Employee' ? [value(item, 'employee_no'), value(item, 'department'), value(item, 'position')]
                : type === 'Other' ? [value(item, 'affiliation')] : [];
            const typeLabel = type === 'Other' && value(item, 'type_other') ? `Other: ${value(item, 'type_other')}` : type;
            const parts = [typeLabel, value(item, 'gender') && `Sex: ${value(item, 'gender')}`, ...details, value(item, 'contact'), value(item, 'email')].filter(Boolean);
            return name + (parts.length ? ` (${parts.join(', ')})` : '');
        }).filter(Boolean);
    }

    function statements() {
        const lines = [];
        document.querySelectorAll('[data-person-item]').forEach((item) => {
            const kind = item.dataset.personItem;
            if (kind === 'witness' && witnessMode() === 'none') return;
            const text = item.querySelector(`[name^="${kind}_${kind === 'witness' ? 'statement' : 'details'}["]`);
            if (!text || text.disabled || !text.value.trim()) return;
            const who = identityOf(item) === 'unknown' ? `Unknown ${kind}` : (item.querySelector(`[name^="${kind}_name["]`)?.value.trim() || kind);
            lines.push(`${who}: ${text.value.trim()}`);
        });
        return lines;
    }

    function init(root = document) {
        root.addEventListener('change', (event) => {
            const item = event.target.closest('[data-person-item]');
            if (event.target.matches('[data-person-identity], [data-person-type]') && item) {
                // Switching an unknown person to known carries the observed sex into Sex.
                if (event.target.matches('[data-person-identity][value="known"]')) {
                    const observed = item.querySelector('[name*="_observed_sex["]');
                    const sex = item.querySelector('[data-identity-section="known"] [name*="_gender["]');
                    if (observed && sex && !sex.value && observed.value) sex.value = observed.value;
                }
                updateItem(item, true);
            } else if (event.target.matches('[data-college-select]') && item) {
                populatePrograms(event.target, item.querySelector('[data-course-select]'), false);
            } else if (event.target.matches('[data-witness-mode-group] input[name="witness_mode"]')) {
                applyWitnessMode(true);
            } else if (event.target.matches('[data-year-section]')) {
                event.target.value = event.target.value.toUpperCase().replace(/\s+/g, ' ').trim();
            }
        });
        root.addEventListener('click', (event) => {
            const add = event.target.closest('[data-add-person]');
            if (add) {
                event.preventDefault();
                addPerson(add.dataset.addPerson, add.dataset.identity);
                return;
            }
            const remove = event.target.closest('[data-person-item] [data-remove-item]');
            if (remove) {
                event.preventDefault();
                remove.closest('[data-person-item]').remove();
            }
        });

        document.querySelectorAll('[data-person-item="respondent"]').forEach((item) => updateItem(item, true));
        const respondentEditor = document.querySelector('[data-people-editor="respondent"]');
        if (respondentEditor && !respondentEditor.querySelector('[data-person-item]')) addPerson('respondent', 'known');
        applyWitnessMode(false);
    }

    window.DARISPeople = { init, addPerson, updateItem, populatePrograms, summarize, statements, witnessMode };
})();
