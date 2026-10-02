/*
 * Year & Section fields ([data-year-section], resources/views/components/forms/year-section-input.blade.php).
 *
 * While typing, a hyphen is added after the year-level digit: "41" -> "4-1", "4bsit2" -> "4-BSIT2",
 * "BSIT 42" -> "BSIT 4-2". Deleting never re-adds it, so a hyphen can be removed and retyped.
 * Pasted text and the value on leaving the field get the full tidy-up that the server applies
 * (App\Helpers\Courses::normalizeSection): upper case, single spaces, "<year>-<section>".
 * Values that do not look like a Year & Section (e.g. older saved values) are left as they are.
 */
(function () {
    'use strict';

    const PROGRAM = '(?:[A-Za-z]{2,10}(?:\\s+[A-Za-z]{2,6})?\\s+)?';
    const TYPING = new RegExp(`^(\\s*${PROGRAM})([1-6])([A-Za-z0-9])`);
    const FULL = /^((?:[A-Z]{2,10}(?: [A-Z]{2,6})?) ?)?([1-6]) ?-? ?([A-Z0-9]{1,10})$/;

    function normalize(value) {
        const tidy = String(value).toUpperCase().replace(/\s+/g, ' ').trim();
        const match = tidy.match(FULL);
        if (!match) return tidy;
        const program = (match[1] || '').trim();
        return `${program ? program + ' ' : ''}${match[2]}-${match[3]}`;
    }

    function onInput(event) {
        const input = event.target;
        if (!input.matches?.('[data-year-section]') || input.readOnly || input.disabled) return;
        const type = event.inputType || '';
        if (type.startsWith('delete') || type === 'historyUndo' || type === 'historyRedo') return;
        if (type === 'insertFromPaste' || type === 'insertFromDrop') {
            input.value = normalize(input.value);
            input.setSelectionRange(input.value.length, input.value.length);
            return;
        }
        const caret = input.selectionStart ?? input.value.length;
        const match = input.value.match(TYPING);
        let value = input.value.toUpperCase();
        let position = caret;
        if (match) {
            const at = match[1].length + 1; // right after the year digit
            value = value.slice(0, at) + '-' + value.slice(at);
            if (caret >= at) position += 1;
        }
        if (value !== input.value) {
            input.value = value;
            input.setSelectionRange(position, position);
        }
    }

    function onChange(event) {
        const input = event.target;
        if (!input.matches?.('[data-year-section]') || input.readOnly || input.disabled) return;
        const value = normalize(input.value);
        if (value !== input.value) input.value = value;
    }

    document.addEventListener('input', onInput, true);
    document.addEventListener('change', onChange, true);
    window.DARISYearSection = { normalize };
})();
