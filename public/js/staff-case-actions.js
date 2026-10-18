(function () {
    'use strict';

    const dialog = document.getElementById('reformationWorkspaceDialog');
    const frame = dialog?.querySelector('iframe');
    if (!dialog || !frame) return;

    const sourceSections = ['#case-actions'];
    let loadSequence = 0;

    const getRoot = (element) => element.closest(sourceSections.join(','));

    const isHidden = (element, root) => {
        for (let current = element; current && current !== root; current = current.parentElement) {
            if (current.hidden || current.getAttribute('aria-hidden') === 'true') return true;
        }
        return false;
    };

    const selectorFor = (element, root) => {
        if (element.id) return `#${CSS.escape(element.id)}`;
        const parts = [];
        for (let current = element; current && current !== root; current = current.parentElement) {
            const sameTag = [...current.parentElement.children]
                .filter((sibling) => sibling.tagName === current.tagName);
            parts.unshift(`${current.tagName.toLowerCase()}:nth-of-type(${sameTag.indexOf(current) + 1})`);
        }
        return `#${root.id} > ${parts.join(' > ')}`;
    };

    const labelFor = (control) => {
        const strong = control.querySelector('.action-copy strong');
        if (strong?.textContent.trim()) return strong.textContent.trim();
        return (control.getAttribute('aria-label') || control.textContent).replace(/\s+/g, ' ').trim();
    };

    const groupFor = (control, root) => {
        const group = control.closest('.case-action-group');
        if (group) return group.querySelector('.case-action-label')?.textContent.trim() || 'Case Actions';
        if (root.id === 'respondents') return 'Respondents';
        if (root.id === 'witnesses') return 'Witnesses';
        if (root.id === 'case-intake') return 'Staff-Assisted Intake';
        return 'Case Actions';
    };

    const collectControls = (sourceDocument) => {
        const selectors = [
            '#case-actions #openUpdateModal:not(:disabled)',
            '#case-actions [name="case_action"][value="classify"]:not(:disabled)',
            '#case-actions .case-chat-action[href]'
        ];
        const seen = new Set();
        const controls = [];
        sourceDocument.querySelectorAll(selectors.join(',')).forEach((control) => {
            const root = getRoot(control);
            if (!root || root.hidden || isHidden(control, root)) return;
            const selector = selectorFor(control, root);
            const label = labelFor(control);
            if (!label || seen.has(selector)) return;
            seen.add(selector);
            controls.push({
                selector,
                label,
                group: groupFor(control, root),
                icon: control.querySelector('i.bi')?.className || 'bi bi-arrow-right-circle',
                description: control.querySelector('.action-copy small')?.textContent.trim() || '',
                href: control.matches('a[href]') ? control.getAttribute('href') : ''
            });
        });
        return controls;
    };

    const buildStatusActions = (menu, controls, sourceUrl) => {
        const update = controls.find((control) => control.selector === '#openUpdateModal');
        const classification = controls.find((control) => control.selector.includes('[value="classify"]'));
        const chat = controls.find((control) => control.href);
        const detailsUrl = new URL(sourceUrl, window.location.href);
        const section = (label, icon, id) => {
            const url = new URL(detailsUrl);
            url.hash = id;
            return { label, icon, href: url.toString(), group: 'Case Details' };
        };
        const updateAction = (label, presetUpdateType = '') => update ? {
            ...update,
            label,
            icon: 'bi bi-plus-circle',
            group: 'Case Updates',
            presetUpdateType
        } : null;
        const classificationAction = classification ? {
            ...classification,
            label: 'Update Case Classification',
            icon: 'bi bi-pencil-square',
            group: 'Case Classification'
        } : null;

        const actionsByStatus = {
            Submitted: [
                classificationAction,
                updateAction('Add Case Update'),
                updateAction('Request Additional Information', 'clarification')
            ],
            Verified: [
                classificationAction,
                updateAction('Add Case Update'),
                section('View Assignment Details', 'bi bi-person-badge', 'case-overview')
            ],
            'Under Investigation': [
                classificationAction,
                updateAction('Add Case Update'),
                chat ? {
                    label: 'Assist with Respondent Communication',
                    icon: 'bi bi-chat-dots',
                    href: new URL(chat.href, detailsUrl).toString(),
                    group: 'Communication'
                } : null,
                section('View Hearing Schedule', 'bi bi-calendar-event', 'hearings')
            ],
            Rejected: [
                section('View Rejection Details', 'bi bi-file-earmark-text', 'case-timeline')
            ],
            Escalated: [
                section('View Escalation Details', 'bi bi-exclamation-triangle', 'case-timeline')
            ]
        };

        return (actionsByStatus[menu.dataset.staffCaseStatus] || []).filter(Boolean);
    };

    const renderMenu = (menu, controls, sourceUrl) => {
        menu.replaceChildren();
        if (!controls.length) {
            const empty = document.createElement('p');
            empty.className = 'case-actions-loading';
            empty.textContent = 'No staff actions are currently available.';
            menu.append(empty);
            return;
        }

        const groups = new Map();
        controls.forEach((control) => {
            if (!groups.has(control.group)) groups.set(control.group, []);
            groups.get(control.group).push(control);
        });
        groups.forEach((entries, title) => {
            const group = document.createElement('div');
            group.className = 'case-actions-group';
            group.setAttribute('role', 'group');
            group.setAttribute('aria-label', title);
            if (groups.size > 1) {
                const heading = document.createElement('div');
                heading.className = 'case-actions-group-title';
                heading.textContent = title;
                group.append(heading);
            }
            entries.forEach((control) => {
                const item = control.href ? document.createElement('a') : document.createElement('button');
                if (!control.href) item.type = 'button';
                item.className = 'case-actions-menu-item';
                item.setAttribute('role', 'menuitem');
                if (control.href) {
                    item.href = control.href;
                } else {
                    item.dataset.staffSourceTrigger = control.selector;
                    item.dataset.staffSourceUrl = sourceUrl;
                    if (control.presetUpdateType) item.dataset.staffPresetUpdateType = control.presetUpdateType;
                    if (control.selector.includes('[value="classify"]')) item.dataset.staffActionTitle = control.label;
                }
                const icon = document.createElement('i');
                icon.className = control.icon.startsWith('bi ') ? control.icon : 'bi bi-arrow-right-circle';
                icon.setAttribute('aria-hidden', 'true');
                item.append(icon);
                const content = document.createElement('span');
                content.className = 'case-actions-item-content';
                const label = document.createElement('span');
                label.className = 'case-actions-item-label';
                label.textContent = control.label;
                content.append(label);
                if (control.description) {
                    const description = document.createElement('small');
                    description.textContent = control.description;
                    content.append(description);
                }
                item.append(content);
                group.append(item);
            });
            menu.append(group);
        });
    };

    const loadMenu = async (trigger, menu) => {
        if (menu.dataset.staffLoaded === 'true' || menu.dataset.staffLoading === 'true') return;
        menu.dataset.staffLoading = 'true';
        try {
            const sourceUrl = new URL(trigger.dataset.caseActionSource, window.location.href);
            const response = await fetch(sourceUrl, {
                credentials: 'same-origin',
                headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!response.ok) throw new Error('Staff actions could not be loaded.');
            const sourceDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (!sourceDocument.querySelector('#case-actions')) {
                throw new Error('The authorized case actions were not available.');
            }
            const controls = collectControls(sourceDocument);
            renderMenu(menu, buildStatusActions(menu, controls, trigger.dataset.caseActionSource), trigger.dataset.caseActionSource);
            menu.dataset.staffLoaded = 'true';
        } catch (error) {
            const message = document.createElement('p');
            message.className = 'case-actions-loading';
            message.textContent = error.message || 'Unable to load staff actions.';
            menu.replaceChildren(message);
        } finally {
            delete menu.dataset.staffLoading;
        }
    };

    const showWorkspace = (sourceUrl, selector, presetUpdateType = '', workspaceTitle = 'Case Actions') => {
        const url = new URL(sourceUrl, window.location.href);
        url.searchParams.set('embed_case_actions', '1');
        url.hash = 'case-actions';
        const sequence = ++loadSequence;
        dialog.classList.add('staff-modal-workspace');
        dialog.querySelector('h2').textContent = workspaceTitle;
        frame.title = 'Staff case action form';
        frame.addEventListener('load', () => {
            if (sequence !== loadSequence || !dialog.open) return;
            try {
                const control = frame.contentDocument?.querySelector(selector);
                if (!control || control.matches(':disabled')) throw new Error('This staff action is no longer available.');
                const form = control.form;
                if (form && !form.checkValidity()) {
                    const invalidControl = [...form.elements]
                        .find((element) => !element.disabled && !element.checkValidity());
                    invalidControl?.focus();
                    return;
                }
                control.click();
                if (presetUpdateType) {
                    const updateType = frame.contentDocument?.querySelector('#caseUpdateType');
                    if (!updateType || ![...updateType.options].some((option) => option.value === presetUpdateType)) {
                        throw new Error('The requested case update type is not available.');
                    }
                    updateType.value = presetUpdateType;
                    updateType.dispatchEvent(new Event('change', { bubbles: true }));
                }
            } catch (error) {
                window.DARISAlert?.toast('error', 'Unable to Open Staff Action', error.message || 'Refresh the case list and try again.');
            }
        }, { once: true });
        if (!dialog.open) dialog.show();
        frame.src = url.toString();
    };

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;
        const trigger = event.target.closest('.case-actions-trigger[data-case-action-source]');
        const menu = trigger?.parentElement?.querySelector('.case-actions-menu[data-staff-action-menu]');
        if (trigger && menu) window.setTimeout(() => loadMenu(trigger, menu), 0);
    }, true);

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;
        const item = event.target.closest('[data-staff-source-trigger]');
        if (!item) return;
        event.preventDefault();
        const sourceUrl = new URL(item.dataset.staffSourceUrl, window.location.href);
        showWorkspace(sourceUrl, item.dataset.staffSourceTrigger, item.dataset.staffPresetUpdateType || '', item.dataset.staffActionTitle || 'Case Actions');
    });

    dialog.addEventListener('close', () => {
        loadSequence++;
        frame.src = 'about:blank';
        dialog.classList.remove('staff-modal-workspace');
    });

    window.addEventListener('message', (event) => {
        if (event.origin !== window.location.origin || event.source !== frame.contentWindow) return;
        if (event.data?.type === 'daris:staff-case-action-dismiss'
            || event.data?.type === 'daris:staff-case-action-success') {
            if (dialog.open) dialog.close();
        }
        if (event.data?.type === 'daris:staff-case-action-success') {
            window.DARISCaseTableRefresh?.();
            window.DARISAlert?.toast(
                'success',
                event.data.title || 'Case Update Saved',
                event.data.message || 'The case has been updated.'
            );
        }
    });
})();
