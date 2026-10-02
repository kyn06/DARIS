/*
 * Respondent / witness rows on the Migrated Cases create and edit forms
 * (resources/views/legacy_cases/partials/person-row.blade.php).
 *
 * Same approach as the complaint forms (public/js/person-fields.js): every
 * field of a row is posted under that row's own key (respondent_name[n3]), so
 * hidden type-specific fields can be disabled without shifting other people's
 * values. Type-specific groups use data-legacy-types="Student" or
 * "Private Individual|Other" ("|"-separated, because types contain spaces).
 *
 * Requires window.DARIS_PROGRAMS_BY_COLLEGE ({ college: [programs] }).
 */
(function () {
    'use strict';

    let counter = 0;
    const programs = () => window.DARIS_PROGRAMS_BY_COLLEGE || {};

    function applyType(row) {
        const type = row.querySelector('[data-legacy-type]')?.value || '';
        row.querySelectorAll('[data-legacy-types]').forEach((group) => {
            const visible = group.dataset.legacyTypes.split('|').includes(type);
            group.hidden = !visible;
            group.querySelectorAll('input, select, textarea').forEach((control) => { control.disabled = !visible; });
        });
        const college = row.querySelector('[data-legacy-college]');
        const course = row.querySelector('[data-legacy-course]');
        if (college && course && college.disabled) course.disabled = true;
    }

    function loadPrograms(row, keepSelection) {
        const college = row.querySelector('[data-legacy-college]');
        const course = row.querySelector('[data-legacy-course]');
        if (!college || !course) return;
        const previous = keepSelection ? course.value : '';
        const list = programs()[college.value] || [];
        course.replaceChildren(new Option(list.length ? 'Select Program' : 'Select a college first', ''));
        list.forEach((program) => course.add(new Option(program, program)));
        if (previous && list.includes(previous)) course.value = previous;
        course.disabled = college.disabled || list.length === 0;
    }

    function addRow(kind) {
        const list = document.querySelector(`[data-legacy-list="${kind}"]`);
        const template = document.getElementById(`legacy-${kind}-template`);
        if (!list || !template) return null;
        const holder = document.createElement('div');
        holder.innerHTML = template.innerHTML.replace(/__KEY__/g, `n${Date.now().toString(36)}${++counter}`);
        const row = holder.firstElementChild;
        list.appendChild(row);
        applyType(row);
        window.DARISOtherSpecify?.syncAll(row);
        return row;
    }

    /** One review entry per person, so each detail is shown with its own person. */
    function summarize(kind) {
        return Array.from(document.querySelectorAll(`[data-legacy-person="${kind}"]`)).map((row, index) => {
            const field = (name) => row.querySelector(`[name^="${kind}_${name}["]`);
            const value = (name) => {
                const control = field(name);
                if (!control || control.disabled) return '';
                return control.tagName === 'SELECT' && control.value ? control.options[control.selectedIndex].text.trim() : control.value.trim();
            };
            const name = value('name');
            if (!name) return null;
            const type = value('type');
            const typeLabel = type === 'Other' && value('type_other') ? `Other: ${value('type_other')}` : type;
            const details = [
                ['Type', typeLabel], ['Sex', value('gender')], ['Student No.', value('student_no')], ['College', value('college')],
                ['Course', value('course')], ['Year & Section', value('section')], ['Employee No.', value('employee_no')],
                ['Department', value('department')], ['Position', value('position')], ['Affiliation', value('affiliation')],
                ['Contact', value('contact')], [kind === 'witness' ? 'Statement' : 'Details', value(kind === 'witness' ? 'statement' : 'details')],
            ].filter(([, text]) => text);
            return { title: `${kind === 'witness' ? 'Witness' : 'Respondent'} ${index + 1}: ${name}`, details };
        }).filter(Boolean);
    }

    function init(root = document) {
        // Course lists are rendered by the server (including a recorded program outside the list),
        // so they are only rebuilt when the college changes.
        root.querySelectorAll('[data-legacy-person]').forEach(applyType);
        root.addEventListener('change', (event) => {
            const row = event.target.closest('[data-legacy-person]');
            if (!row) return;
            if (event.target.matches('[data-legacy-type]')) applyType(row);
            if (event.target.matches('[data-legacy-college]')) loadPrograms(row, false);
            // Same tidy-up as the complaint forms: "bsit 4-2" -> "BSIT 4-2".
            if (event.target.matches('[data-year-section]')) event.target.value = event.target.value.toUpperCase().replace(/\s+/g, ' ').trim();
        });
        root.addEventListener('click', (event) => {
            const add = event.target.closest('[data-legacy-add]');
            if (add) { event.preventDefault(); addRow(add.dataset.legacyAdd); return; }
            const remove = event.target.closest('[data-legacy-remove]');
            if (remove) { event.preventDefault(); remove.closest('[data-legacy-person]')?.remove(); }
        });
    }

    window.DARISLegacyPeople = { init, addRow, applyType, summarize };
})();
