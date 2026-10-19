(function () {
    'use strict';

    const sourceSectionSelector = '#case-actions';

    const isUnavailable = (element, root) => {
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
        return `${sourceSectionSelector} > ${parts.join(' > ')}`;
    };

    const fetchSourceDocument = async (sourceUrl) => {
        const response = await fetch(sourceUrl, {
            credentials: 'same-origin',
            headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' }
        });
        if (!response.ok) throw new Error('Reformation actions could not be loaded.');
        const html = await response.text();
        const sourceDocument = new DOMParser().parseFromString(html, 'text/html');
        if (!sourceDocument.querySelector(sourceSectionSelector)) {
            throw new Error('The authorized Reformation action panel was not available.');
        }
        return sourceDocument;
    };

    const controlLabel = (element) => {
        const title = element.querySelector('.action-copy strong');
        if (title?.textContent.trim()) return title.textContent.trim();
        return (element.getAttribute('aria-label') || element.textContent)
            .replace(/\s+/g, ' ')
            .trim();
    };

    const controlGroup = (element) => {
        const group = element.closest('.reformation-action-group');
        return group?.getAttribute('aria-label')
            || group?.querySelector('.reformation-group-title')?.textContent.trim()
            || 'Reformation Management';
    };

    const collectControls = (sourceDocument) => {
        const panel = sourceDocument.querySelector(sourceSectionSelector);
        const seen = new Set();
        return [...panel.querySelectorAll('button, a[href]')]
            .filter((element) => {
                if (isUnavailable(element, panel)) return false;
                // Uploaded reports are viewed from View Details, not the Actions menu.
                if (element.closest('.reformation-reports')) return false;
                // A blocked Forward stays listed (disabled) so the coordinator sees what is pending.
                const disabled = element.matches(':disabled') || element.getAttribute('aria-disabled') === 'true';
                if (disabled && !element.hasAttribute('data-reformation-forward')) return false;
                if (element.tagName === 'A' && element.getAttribute('href').startsWith('#')) return false;
                return true;
            })
            .map((element) => {
                const selector = selectorFor(element, panel);
                const label = controlLabel(element);
                if (!label || seen.has(selector)) return null;
                seen.add(selector);
                const disabled = element.matches(':disabled');
                return {
                    selector,
                    action: element.getAttribute('value') || '',
                    label,
                    disabled,
                    group: controlGroup(element),
                    icon: element.querySelector('.action-icon i, i.bi')?.className || 'bi bi-arrow-right-circle',
                    description: (disabled && element.getAttribute('title'))
                        || element.querySelector('.action-copy small')?.textContent.trim() || '',
                    href: element.tagName === 'A' ? element.getAttribute('href') : '',
                    target: element.getAttribute('target') || ''
                };
            })
            .filter(Boolean);
    };

    const addMenuControls = (menu, controls) => {
        menu.querySelector('.case-actions-loading')?.remove();
        menu.querySelector('[data-reformation-action-error]')?.remove();
        if (!controls.length) {
            const empty = document.createElement('p');
            empty.className = 'case-actions-loading';
            empty.textContent = 'No reformation actions are currently available.';
            menu.append(empty);
            return;
        }

        const grouped = new Map();
        controls.forEach((control) => {
            if (!grouped.has(control.group)) grouped.set(control.group, []);
            grouped.get(control.group).push(control);
        });
        grouped.forEach((entries, title) => {
            const group = document.createElement('div');
            group.className = 'case-actions-group';
            group.setAttribute('role', 'group');
            group.setAttribute('aria-label', title);
            if (grouped.size > 1 || menu.querySelector('.case-actions-group')) {
                const heading = document.createElement('div');
                heading.className = 'case-actions-group-title';
                heading.textContent = title;
                group.append(heading);
            }
            entries.forEach((control) => {
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'case-actions-menu-item';
                item.setAttribute('role', 'menuitem');
                item.disabled = control.disabled;
                item.dataset.reformationSourceTrigger = control.selector;
                item.dataset.reformationSourceUrl = menu.dataset.reformationSourceUrl || '';
                if (control.href) item.dataset.reformationSourceHref = control.href;
                if (control.target) item.dataset.reformationSourceTarget = control.target;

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
        if (menu.dataset.reformationLoaded === 'true' || menu.dataset.reformationLoading === 'true') return;
        menu.dataset.reformationLoading = 'true';
        const sourceUrl = new URL(trigger.dataset.caseActionSource, window.location.href);
        menu.dataset.reformationSourceUrl = sourceUrl.toString();
        try {
            const sourceDocument = await fetchSourceDocument(sourceUrl);
            let controls = collectControls(sourceDocument);
            // Before the work begins, starting it is the only step offered here.
            if (menu.dataset.reformationCaseStatus === 'For Reformation') {
                controls = controls.filter((control) => control.action === 'reformation_start');
            }
            addMenuControls(menu, controls);
            menu.dataset.reformationLoaded = 'true';
        } catch (error) {
            const loading = menu.querySelector('.case-actions-loading');
            if (loading) {
                loading.textContent = error.message || 'Unable to load reformation actions.';
                loading.dataset.reformationActionError = 'true';
            } else {
                const message = document.createElement('p');
                message.className = 'case-actions-loading';
                message.dataset.reformationActionError = 'true';
                message.textContent = error.message || 'Unable to load reformation actions.';
                menu.append(message);
            }
        } finally {
            delete menu.dataset.reformationLoading;
        }
    };

    const workspace = () => {
        const dialog = document.getElementById('reformationWorkspaceDialog');
        const frame = dialog?.querySelector('iframe');
        return dialog && frame ? { dialog, frame } : null;
    };
    let actionLoadSequence = 0;

    document.getElementById('reformationWorkspaceDialog')?.addEventListener('close', () => {
        actionLoadSequence++;
    });

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;
        const trigger = event.target.closest('.case-actions-trigger[data-case-action-source]');
        if (!trigger) return;
        const menu = trigger.parentElement?.querySelector('.case-actions-menu[data-reformation-action-menu]');
        if (!menu) return;
        window.setTimeout(() => loadMenu(trigger, menu), 0);
    }, true);

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;
        const item = event.target.closest('[data-reformation-source-trigger]');
        if (!item) return;
        event.preventDefault();
        const sourceUrl = new URL(item.dataset.reformationSourceUrl, window.location.href);
        if (item.dataset.reformationSourceHref) {
            const targetUrl = new URL(item.dataset.reformationSourceHref, sourceUrl);
            if (item.dataset.reformationSourceTarget === '_blank') {
                window.open(targetUrl.toString(), '_blank', 'noopener');
            } else {
                window.location.assign(targetUrl.toString());
            }
            return;
        }

        const target = workspace();
        if (!target) {
            window.DARISAlert?.toast('error', 'Unable to Open Reformation Action', 'The Reformation workspace is unavailable.');
            return;
        }
        const embeddedUrl = new URL(sourceUrl);
        embeddedUrl.searchParams.set('embed_reformation', '1');
        embeddedUrl.hash = 'case-actions';
        const selector = item.dataset.reformationSourceTrigger;
        const sequence = ++actionLoadSequence;
        target.dialog.classList.add('reformation-action-host');
        target.frame.addEventListener('load', () => {
            if (sequence !== actionLoadSequence || !target.dialog.open) return;
            try {
                const control = target.frame.contentDocument?.querySelector(selector);
                if (!control || control.disabled) throw new Error('This reformation action is no longer available.');
                control.click();
            } catch (error) {
                window.DARISAlert?.toast('error', 'Unable to Open Reformation Action', error.message || 'Please refresh the case list and try again.');
            }
        }, { once: true });
        if (!target.dialog.open) target.dialog.show();
        target.frame.src = embeddedUrl.toString();
    });

    window.addEventListener('message', (event) => {
        const target = workspace();
        if (!target || event.origin !== window.location.origin || event.source !== target.frame.contentWindow) return;
        if (event.data?.type === 'daris:reformation-action-dismiss') {
            if (target.dialog.open) target.dialog.close();
            return;
        }
        if (event.data?.type !== 'daris:reformation-action-success') return;
        if (target.dialog.open) target.dialog.close();
        window.DARISCaseTableRefresh?.();
        window.DARISAlert?.toast(
            'success',
            event.data.title || 'Reformation Update Saved',
            event.data.message || 'The case has been updated.'
        );
    });
})();
