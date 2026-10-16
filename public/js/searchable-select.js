/*
 * Search panel for long dropdowns: <select data-searchable> (e.g. the
 * College/Office/Department field, resources/views/components/forms/affiliation-select).
 *
 * The native <select> stays the real control: it keeps the page's styling,
 * label, required/disabled state, validation and the submitted value. On a
 * mouse/keyboard device, opening it shows a panel with a search box and the
 * grouped options instead of the native list; touch devices keep the native
 * picker. Handled with document-level listeners, so selects added later
 * (cloned respondent/witness rows) work without setup.
 *
 * Keyboard: on the select, Enter/Space/ArrowDown/Alt+ArrowDown/F4 open the
 * panel and typing a letter opens it already filtered. In the panel,
 * ArrowUp/ArrowDown/PageUp/PageDown move, Enter selects, Escape closes,
 * Tab closes and continues to the next field.
 * Optional attributes: data-search-placeholder, data-search-empty;
 * option[data-keywords] adds search terms (abbreviations, short names).
 */
(function () {
    if (window.DarisSearchableSelect) return;

    let panel = null, search = null, list = null, empty = null, status = null;
    let current = null, items = [], visible = [], active = -1, uid = 0;

    const normalize = (text) => String(text || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/\s+/g, ' ').trim();
    const usesNativePicker = () => window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
    const isUsable = (select) => select && select.matches('select[data-searchable]') && !select.matches(':disabled');

    function build() {
        if (panel) return;
        panel = document.createElement('div');
        panel.className = 'ss-panel';
        panel.hidden = true;
        panel.innerHTML = '<div class="ss-search-wrap"><i class="bi bi-search" aria-hidden="true"></i>'
            + '<input type="text" class="ss-search" role="combobox" aria-expanded="true" aria-autocomplete="list" autocomplete="off" spellcheck="false"></div>'
            + '<ul class="ss-list" role="listbox"></ul><p class="ss-empty" hidden></p><div class="ss-status" aria-live="polite"></div>';
        document.body.appendChild(panel);
        search = panel.querySelector('.ss-search');
        list = panel.querySelector('.ss-list');
        empty = panel.querySelector('.ss-empty');
        status = panel.querySelector('.ss-status');
        list.id = 'ss-list';
        search.setAttribute('aria-controls', list.id);

        search.addEventListener('input', () => render(search.value));
        search.addEventListener('keydown', onSearchKey);
        list.addEventListener('mousedown', (event) => {
            event.preventDefault(); // keep focus in the search box
            const option = event.target.closest('[role="option"]');
            if (option) choose(Number(option.dataset.index));
        });
        list.addEventListener('mousemove', (event) => {
            const option = event.target.closest('[role="option"]');
            if (option) setActive(visible.indexOf(Number(option.dataset.index)), false);
        });
    }

    function labelFor(select) {
        if (select.getAttribute('aria-label')) return select.getAttribute('aria-label');
        const label = select.id ? document.querySelector(`label[for="${CSS.escape(select.id)}"]`) : select.closest('label');
        return label ? label.textContent.replace(/\*/g, '').replace(/\(.*?\)/g, '').trim() : 'options';
    }

    /* Options of the select as panel rows; the blank placeholder is offered as "clear" only when the field is optional. */
    function collect(select) {
        const rows = [];
        const add = (option, group) => {
            if (option.disabled) return;
            if (option.value === '' && select.required) return;
            rows.push({
                value: option.value,
                label: option.textContent.trim(),
                group,
                haystack: normalize(`${option.textContent} ${option.dataset.keywords || ''} ${group}`),
            });
        };
        Array.from(select.children).forEach((child) => {
            if (child.tagName === 'OPTGROUP') Array.from(child.children).forEach((option) => add(option, child.label));
            else if (child.tagName === 'OPTION') add(child, '');
        });
        return rows;
    }

    function render(query) {
        const words = normalize(query).split(' ').filter(Boolean);
        visible = [];
        list.innerHTML = '';
        let lastGroup = null;
        items.forEach((item, index) => {
            if (words.length && (item.value === '' || !words.every((word) => item.haystack.includes(word)))) return;
            if (item.group && item.group !== lastGroup) {
                const header = document.createElement('li');
                header.className = 'ss-group';
                header.setAttribute('role', 'presentation');
                header.textContent = item.group;
                list.appendChild(header);
            }
            lastGroup = item.group;
            const row = document.createElement('li');
            row.className = 'ss-option' + (item.value === '' ? ' ss-option-clear' : '');
            row.id = `ss-opt-${uid}-${index}`;
            row.setAttribute('role', 'option');
            row.dataset.index = String(index);
            row.textContent = item.value === '' ? `${item.label} (clear selection)` : item.label;
            const selected = item.value === current.value;
            row.setAttribute('aria-selected', selected ? 'true' : 'false');
            if (selected) row.classList.add('is-selected');
            list.appendChild(row);
            visible.push(index);
        });
        empty.hidden = visible.length > 0;
        list.hidden = visible.length === 0;
        status.textContent = visible.length ? `${visible.length} option${visible.length === 1 ? '' : 's'} available.` : empty.textContent;
        const selectedPosition = visible.findIndex((index) => items[index].value === current.value && items[index].value !== '');
        setActive(words.length ? 0 : Math.max(0, selectedPosition), true);
    }

    function setActive(position, scroll) {
        list.querySelectorAll('.is-active').forEach((row) => row.classList.remove('is-active'));
        active = visible.length ? Math.min(Math.max(position, 0), visible.length - 1) : -1;
        if (active < 0) {
            search.removeAttribute('aria-activedescendant');
            return;
        }
        const row = document.getElementById(`ss-opt-${uid}-${visible[active]}`);
        if (!row) return;
        row.classList.add('is-active');
        search.setAttribute('aria-activedescendant', row.id);
        if (scroll) row.scrollIntoView({ block: 'nearest' });
    }

    function position() {
        if (!current) return;
        const rect = current.getBoundingClientRect();
        if (rect.bottom < 0 || rect.top > window.innerHeight) return close(false);
        const width = Math.min(Math.max(rect.width, 280), window.innerWidth - 16);
        const left = Math.min(Math.max(8, rect.left), window.innerWidth - width - 8);
        const below = window.innerHeight - rect.bottom - 8;
        const above = rect.top - 8;
        const openUp = below < 260 && above > below;
        const room = Math.max(160, Math.min(360, openUp ? above : below));
        panel.style.width = `${width}px`;
        panel.style.left = `${left}px`;
        panel.style.maxHeight = `${room}px`;
        panel.style.top = openUp ? '' : `${rect.bottom + 4}px`;
        panel.style.bottom = openUp ? `${window.innerHeight - rect.top + 4}px` : '';
        panel.classList.toggle('is-up', openUp);
    }

    function open(select, seed) {
        build();
        if (current && current !== select) close(false);
        current = select;
        uid += 1;
        items = collect(select);
        const label = labelFor(select);
        search.placeholder = select.dataset.searchPlaceholder || 'Search';
        search.setAttribute('aria-label', `Search ${label}`);
        list.setAttribute('aria-label', label);
        empty.textContent = select.dataset.searchEmpty || 'No matching options.';
        search.value = seed || '';
        panel.hidden = false;
        select.setAttribute('aria-expanded', 'true');
        render(search.value);
        position();
        search.focus();
    }

    function close(restoreFocus) {
        if (!current) return;
        const select = current;
        current = null;
        panel.hidden = true;
        select.setAttribute('aria-expanded', 'false');
        if (restoreFocus) select.focus();
    }

    function choose(index) {
        const item = items[index];
        const select = current;
        if (!item || !select) return;
        const changed = select.value !== item.value;
        select.value = item.value;
        close(true);
        if (changed) {
            select.dispatchEvent(new Event('input', { bubbles: true }));
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    function onSearchKey(event) {
        const page = Math.max(1, Math.floor(list.clientHeight / 36));
        switch (event.key) {
            case 'ArrowDown': event.preventDefault(); setActive(active + 1, true); break;
            case 'ArrowUp': event.preventDefault(); setActive(active - 1, true); break;
            case 'PageDown': event.preventDefault(); setActive(active + page, true); break;
            case 'PageUp': event.preventDefault(); setActive(active - page, true); break;
            case 'Enter':
                event.preventDefault(); // never submit the form from the search box
                if (active >= 0) choose(visible[active]);
                break;
            case 'Escape': event.preventDefault(); event.stopPropagation(); close(true); break;
            case 'Tab': close(true); break; // focus is back on the select, so Tab continues from it
            default: break;
        }
    }

    document.addEventListener('mousedown', (event) => {
        const select = event.target.closest && event.target.closest('select[data-searchable]');
        if (select && isUsable(select) && !usesNativePicker()) {
            event.preventDefault();
            if (current === select) close(true);
            else { select.focus(); open(select); }
            return;
        }
        if (current && panel && !panel.contains(event.target)) close(false);
    }, true);

    document.addEventListener('keydown', (event) => {
        const select = event.target;
        if (!(select instanceof HTMLSelectElement) || !isUsable(select) || usesNativePicker()) return;
        const opens = ['Enter', ' ', 'ArrowDown', 'ArrowUp', 'F4'].includes(event.key) || (event.altKey && event.key === 'ArrowDown');
        const typed = event.key.length === 1 && event.key !== ' ' && !event.ctrlKey && !event.metaKey && !event.altKey;
        if (!opens && !typed) return;
        event.preventDefault();
        open(select, typed ? event.key : '');
    }, true);

    window.addEventListener('resize', () => position());
    document.addEventListener('scroll', (event) => {
        if (current && panel && !panel.contains(event.target)) position();
    }, true);

    window.DarisSearchableSelect = { close: () => close(false) };
})();
