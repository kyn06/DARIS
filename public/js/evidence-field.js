/*
 * The Supporting Evidence field (resources/views/components/forms/evidence-field.blade.php):
 * a multi-file input with a removable list of the selected files, and a list of
 * Evidence Links. The rules mirror FileUploadService / EvidenceLinks on the
 * server, which checks everything again.
 *
 *   DARISEvidence.setRequired(field, true)  require at least one file or link ("Yes, I have evidence")
 *   DARISEvidence.setEnabled(field, false)  disable every control (nothing is submitted)
 *   DARISEvidence.summarize(field)          { files: [{ name, size, docType }], links: [url] } for review screens
 *   DARISEvidence.validate(field)           re-checks and returns true when valid
 *
 * Fields are initialised automatically; DARISEvidence.init(field) is idempotent.
 */
(function () {
    'use strict';

    const MB = 1024 * 1024;
    const fileInput = (field) => field.querySelector('[data-evidence-input]');
    const linkInputs = (field) => Array.from(field.querySelectorAll('[data-evidence-link]'));
    const fileKey = (file) => [file.name, file.size, file.lastModified].join(':');
    const docTypeLabels = { supporting: 'Supporting', resolution: 'Resolution' };

    function formatSize(bytes) {
        return bytes >= MB ? `${(bytes / MB).toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`;
    }

    function rules(field) {
        const input = fileInput(field);
        return {
            maxMb: Number(input.dataset.sicmsSizeMb) || 0,
            maxFiles: Number(input.dataset.sicmsMaxFiles) || 0,
            totalMb: Number(input.dataset.sicmsTotalMb) || 0,
            extensions: String(input.dataset.sicmsAcceptExt || '').split(',').map((ext) => ext.trim().replace(/^\./, '').toLowerCase()).filter(Boolean),
        };
    }

    /** "facebook.com/post" -> "https://facebook.com/post"; '' when empty. */
    function normalizeLink(value) {
        value = String(value || '').trim();
        if (value && !/^[a-z][a-z0-9+.-]*:\/\//i.test(value) && /^[a-z0-9][a-z0-9.-]*\.[a-z]{2,}(?:[:/?#]|$)/i.test(value)) {
            value = `https://${value}`;
        }
        return value;
    }

    function validLink(value) {
        if (!value || /[\s<>"]/.test(value) || value.length > 2048) return false;
        try {
            const url = new URL(value);
            return (url.protocol === 'http:' || url.protocol === 'https:') && url.hostname.includes('.')
                && !url.hostname.endsWith('.') && !url.username && !url.password;
        } catch (error) {
            return false;
        }
    }

    function fileProblem(field) {
        const files = Array.from(fileInput(field).files || []);
        const rule = rules(field);
        if (rule.maxFiles && files.length > rule.maxFiles) return `You can attach up to ${rule.maxFiles} files at a time.`;
        if (rule.totalMb && files.reduce((sum, file) => sum + file.size, 0) > rule.totalMb * MB) {
            return `The selected files add up to more than ${rule.totalMb} MB. Please attach fewer or smaller files.`;
        }
        for (const file of files) {
            const extension = (file.name.split('.').pop() || '').toLowerCase();
            if (!rule.extensions.includes(extension)) {
                return `${file.name} is not an allowed file type. Allowed: ${rule.extensions.map((ext) => ext.toUpperCase()).join(', ').replace(/, ([^,]+)$/, ' or $1')}.`;
            }
            if (rule.maxMb && file.size > rule.maxMb * MB) return `${file.name} is larger than ${rule.maxMb} MB.`;
        }
        return '';
    }

    /* system.js removes .field-error boxes when it clears a field, so the box is re-created when needed. */
    function errorBox(field, attribute, hostSelector) {
        const host = field.querySelector(hostSelector);
        let box = field.querySelector(`[${attribute}]`) || host?.querySelector(':scope > .field-error');
        if (box) box.setAttribute(attribute, '');
        if (!box && host) {
            box = document.createElement('div');
            box.className = 'field-error evidence-error';
            box.setAttribute(attribute, '');
            box.setAttribute('role', 'alert');
            host.appendChild(box);
        }
        return box;
    }

    function validate(field) {
        const input = fileInput(field);
        if (!input) return true;
        let linkError = '';
        linkInputs(field).forEach((link) => {
            const message = link.disabled || !link.value.trim() || validLink(normalizeLink(link.value))
                ? '' : 'Enter a full web address, for example https://drive.google.com/...';
            link.setCustomValidity(message);
            link.classList.toggle('is-invalid', !!message);
            if (message && !linkError) linkError = message;
        });
        const links = summarize(field).links;
        let message = input.disabled ? '' : fileProblem(field);
        if (!message && !input.disabled && field.dataset.evidenceRequired === '1' && !input.files.length && !links.length && !linkError) {
            message = 'Attach at least one supporting evidence file or add an evidence link.';
        }
        input.setCustomValidity(message);
        const fileError = message || field.querySelector('[data-evidence-error]') ? errorBox(field, 'data-evidence-error', '.evidence-files') : null;
        if (fileError) fileError.textContent = message;
        const linkErrorBox = linkError || field.querySelector('[data-evidence-link-error]') ? errorBox(field, 'data-evidence-link-error', '[data-evidence-links]') : null;
        if (linkErrorBox) linkErrorBox.textContent = linkError;
        return !message && !linkError;
    }

    function render(field) {
        const input = fileInput(field);
        const list = field.querySelector('[data-evidence-selected]');
        if (!input || !list) return;
        const withDocTypes = field.hasAttribute('data-evidence-doc-types');
        const docTypes = field._evidenceDocTypes || (field._evidenceDocTypes = new Map());
        list.replaceChildren();
        Array.from(input.files || []).forEach((file, index) => {
            const item = document.createElement('li');
            item.className = 'evidence-selected-item';
            const icon = document.createElement('i');
            icon.className = /\.(jpe?g|png)$/i.test(file.name) ? 'bi bi-file-earmark-image' : 'bi bi-file-earmark-text';
            icon.setAttribute('aria-hidden', 'true');
            const name = document.createElement('span');
            name.className = 'evidence-selected-name';
            name.textContent = file.name;
            const size = document.createElement('span');
            size.className = 'evidence-selected-size';
            size.textContent = formatSize(file.size);
            item.append(icon, name, size);

            if (withDocTypes) {
                // evidence_doc_type[i] belongs to the i-th file of the input; rebuilt whenever the list changes.
                const select = document.createElement('select');
                select.name = `evidence_doc_type[${index}]`;
                select.setAttribute('aria-label', `Document type for ${file.name}`);
                select.disabled = input.disabled;
                select.add(new Option('Document type', ''));
                Object.entries(docTypeLabels).forEach(([value, label]) => select.add(new Option(label, value)));
                select.value = docTypes.get(fileKey(file)) || '';
                select.addEventListener('change', () => docTypes.set(fileKey(file), select.value));
                item.append(select);
            }

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'evidence-selected-remove';
            remove.setAttribute('aria-label', `Remove ${file.name}`);
            remove.innerHTML = '<i class="bi bi-x-lg" aria-hidden="true"></i>';
            remove.disabled = input.disabled;
            remove.addEventListener('click', () => removeFile(field, index));
            item.append(remove);
            list.appendChild(item);
        });
    }

    function removeFile(field, index) {
        const input = fileInput(field);
        const transfer = new DataTransfer();
        Array.from(input.files).forEach((file, position) => { if (position !== index) transfer.items.add(file); });
        input.files = transfer.files;
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function addLink(field, value = '') {
        const list = field.querySelector('[data-evidence-link-list]');
        const template = field.querySelector('[data-evidence-link-template]');
        const box = field.querySelector('[data-evidence-links]');
        if (!list || !template) return null;
        const max = Number(box?.dataset.maxLinks) || 10;
        if (list.querySelectorAll('[data-evidence-link-row]').length >= max) return null;
        const row = template.content.firstElementChild.cloneNode(true);
        const link = row.querySelector('[data-evidence-link]');
        link.value = value;
        list.appendChild(row);
        syncLinkButtons(field);
        return link;
    }

    function syncLinkButtons(field) {
        const box = field.querySelector('[data-evidence-links]');
        const add = field.querySelector('[data-evidence-link-add]');
        if (!box || !add) return;
        const disabled = fileInput(field)?.disabled;
        add.hidden = field.querySelectorAll('[data-evidence-link-row]').length >= (Number(box.dataset.maxLinks) || 10);
        add.disabled = !!disabled;
        field.querySelectorAll('[data-evidence-link-row]').forEach((row) => {
            row.querySelectorAll('input, button').forEach((control) => { control.disabled = !!disabled; });
        });
    }

    function summarize(field) {
        const input = fileInput(field);
        const docTypes = field._evidenceDocTypes || new Map();
        const links = [];
        linkInputs(field).forEach((link) => {
            const value = normalizeLink(link.value);
            if (!link.disabled && value && validLink(value) && !links.some((existing) => existing.toLowerCase() === value.toLowerCase())) links.push(value);
        });
        return {
            files: input && !input.disabled ? Array.from(input.files || []).map((file) => ({
                name: file.name, size: formatSize(file.size), docType: docTypeLabels[docTypes.get(fileKey(file))] || '',
            })) : [],
            links,
        };
    }

    /** Review-screen text: one line per file / link. */
    function describe(field) {
        const summary = summarize(field);
        return {
            files: summary.files.map((file) => `${file.name} (${file.size}${file.docType ? `, ${file.docType}` : ''})`),
            links: summary.links,
        };
    }

    function setRequired(field, required) {
        if (!field) return;
        field.dataset.evidenceRequired = required ? '1' : '';
        validate(field);
    }

    function setEnabled(field, enabled) {
        if (!field) return;
        const input = fileInput(field);
        if (input) input.disabled = !enabled;
        field.querySelectorAll('[data-evidence-selected] select, [data-evidence-selected] button').forEach((control) => { control.disabled = !enabled; });
        syncLinkButtons(field);
        validate(field);
    }

    /** Clears the selected files (e.g. when the user answers "No evidence"). Links are kept. */
    function clearFiles(field) {
        const input = fileInput(field);
        if (!input || !input.files.length) return;
        input.value = '';
        render(field);
        validate(field);
    }

    function init(field) {
        if (!field || field._evidenceReady) return;
        field._evidenceReady = true;
        const input = fileInput(field);
        input?.addEventListener('change', () => { render(field); validate(field); });
        field.addEventListener('change', (event) => {
            if (!event.target.matches('[data-evidence-link]')) return;
            const normalized = normalizeLink(event.target.value);
            if (normalized !== event.target.value) event.target.value = normalized;
            validate(field);
        });
        field.addEventListener('input', (event) => { if (event.target.matches('[data-evidence-link]')) validate(field); });
        field.addEventListener('click', (event) => {
            if (event.target.closest('[data-evidence-link-add]')) {
                event.preventDefault();
                addLink(field)?.focus();
                return;
            }
            const remove = event.target.closest('[data-evidence-link-remove]');
            if (remove) {
                event.preventDefault();
                const rows = field.querySelectorAll('[data-evidence-link-row]');
                const row = remove.closest('[data-evidence-link-row]');
                if (rows.length > 1) row.remove(); else row.querySelector('[data-evidence-link]').value = '';
                syncLinkButtons(field);
                validate(field);
                field.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
        render(field);
        syncLinkButtons(field);
        validate(field);
    }

    function initAll(root = document) {
        root.querySelectorAll('[data-evidence-field]').forEach(init);
    }

    window.DARISEvidence = { init, initAll, validate, summarize, describe, setRequired, setEnabled, clearFiles, addLink, normalizeLink, validLink };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => initAll());
    else initAll();
})();
