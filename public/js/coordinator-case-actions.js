(function () {
    'use strict';

    const allowedActions = new Set([
        'start_investigation',
        'case_update',
        'classify',
        'create_respondent_account',
        'link_respondent_account',
        'resend_respondent_invite',
        'forward_to_respondents',
        'forward_case_to_respondent',
        'confirm_forward_case_to_respondent',
        'cancel_forward_case_to_respondent',
        'request_counter_revision',
        'proceed_counter_statement',
        'forward_counter_statement',
        'resolve',
        'reopen',
        'archive',
        'unarchive',
        'escalate',
        'withdraw_escalation'
    ]);
    const actionGuides = {
        start_investigation: 'Begin investigating this verified case.',
        case_update: 'Record a progress note on the case.',
        classify: 'Review or correct the offense classification.',
        create_respondent_account: 'Create a portal account for the respondent.',
        link_respondent_account: 'Link the respondent to an existing account.',
        resend_respondent_invite: 'Send the account invitation email again.',
        forward_to_respondents: 'Share the complaint with the respondents.',
        forward_case_to_respondent: 'Share the complaint with this respondent.',
        confirm_forward_case_to_respondent: 'Confirm sending the complaint to this respondent.',
        cancel_forward_case_to_respondent: 'Cancel the pending forward to this respondent.',
        request_counter_revision: 'Ask the respondent to revise their statement.',
        proceed_counter_statement: 'Accept the counter-statement and continue.',
        forward_counter_statement: 'Share the counter-statement with the complainant.',
        resolve: 'Send a resolution to the Head for approval.',
        reopen: 'Reopen the case for further investigation.',
        escalate: 'Send an escalation request to the Head.',
        withdraw_escalation: 'Cancel the escalation and continue the case.',
        archive: 'Close the case and move it to the archive.',
        unarchive: 'Restore the case to the active case list.'
    };
    const menus = new WeakMap();
    const host = document.createElement('div');
    host.id = 'coordinatorCaseActionHost';
    document.body.appendChild(host);
    let activeOverlay = null;

    const ensureModalStyles = (sourceDocument) => {
        if (document.getElementById('coordinatorCaseActionStyles')) return;
        const style = document.createElement('style');
        style.id = 'coordinatorCaseActionStyles';
        const relevant = /case-modal|forward-|respondent-account|case-update-|respondent-update-|student-number|student-account|find-student|create-account-note|revision-field|upload-input|upload-field|person-identity|required/;
        const rules = [];
        const collectRules = (cssRules) => {
            for (const rule of Array.from(cssRules || [])) {
                if (rule.cssRules) {
                    const nested = [];
                    const originalLength = rules.length;
                    collectRules(rule.cssRules);
                    nested.push(...rules.splice(originalLength));
                    if (nested.length) rules.push(`${rule.conditionText ? `@media ${rule.conditionText}` : rule.cssText.split('{')[0]} {\n${nested.join('\n')}\n}`);
                } else if (rule.selectorText && relevant.test(rule.selectorText)) {
                    rules.push(rule.cssText);
                } else if (rule.name === 'sicmsModalIn') {
                    rules.push(rule.cssText);
                }
            }
        };

        for (const sheet of Array.from(sourceDocument.styleSheets)) {
            try {
                collectRules(sheet.cssRules);
            } catch {
                continue;
            }
        }
        style.textContent = rules.join('\n');
        document.head.appendChild(style);
    };

    // The coordinator opens a cloned modal in #coordinatorCaseActionHost,
    // unlike Staff, which opens the source case page in an iframe.  Give the
    // clone an explicit layout contract instead of depending on CSS-rule
    // extraction from the fetched document.
    const ensureCoordinatorRespondentUpdateStyles = () => {
        if (document.getElementById('coordinatorRespondentUpdateStyles')) return;
        const style = document.createElement('style');
        style.id = 'coordinatorRespondentUpdateStyles';
        style.textContent = `
            #coordinatorCaseActionHost .coordinator-respondent-update .case-modal { display:flex; flex-direction:column; overflow:hidden; padding:16px; transition:width .2s ease; width:min(720px, calc(100vw - 28px)); }
            #coordinatorCaseActionHost .coordinator-respondent-update.is-respondent-update .case-modal { width:min(1280px, calc(100vw - 28px)); }
            #coordinatorCaseActionHost .coordinator-respondent-update .action-form { display:flex; flex:1 1 auto; flex-direction:column; min-height:0; }
            #coordinatorCaseActionHost .coordinator-respondent-update .case-modal-body { max-height:none; min-height:0; overflow-y:auto; padding:0 5px 2px 0; }
            #coordinatorCaseActionHost .coordinator-respondent-update .case-update-respondent-grid { display:grid; gap:8px 10px; grid-template-columns:repeat(4, minmax(0, 1fr)); }
            #coordinatorCaseActionHost .coordinator-respondent-update .respondent-update-form { display:grid; gap:8px; grid-template-columns:1fr; margin-top:6px; }
            #coordinatorCaseActionHost .coordinator-respondent-update .respondent-update-section { background:#fcfefc; border:1px solid #dce8dc; border-radius:7px; padding:8px 10px 10px; }
            #coordinatorCaseActionHost .coordinator-respondent-update .respondent-update-section-title { align-items:center; color:#176b38; display:flex; font-size:13px; font-weight:700; gap:6px; margin:0 0 6px; }
            #coordinatorCaseActionHost .coordinator-respondent-update .respondent-update-field { min-width:0; }
            #coordinatorCaseActionHost .coordinator-respondent-update .respondent-update-field label { color:#34443a; display:block; font-size:12px; font-weight:600; margin:0 0 3px; }
            #coordinatorCaseActionHost .coordinator-respondent-update .respondent-update-field input, #coordinatorCaseActionHost .coordinator-respondent-update .respondent-update-field select, #coordinatorCaseActionHost .coordinator-respondent-update .respondent-update-field textarea { box-sizing:border-box; min-height:38px; width:100%; }
            #coordinatorCaseActionHost .coordinator-respondent-update .respondent-update-field.is-wide, #coordinatorCaseActionHost .coordinator-respondent-update .student-account-results { grid-column:1 / -1; }
            #coordinatorCaseActionHost .coordinator-respondent-update .case-modal-actions { align-items:center; background:#fff; border-top:1px solid #e1e9e1; bottom:0; justify-content:flex-end; margin:8px -16px -16px; padding:10px 16px; position:sticky; z-index:2; }
            #coordinatorCaseActionHost .coordinator-respondent-update .case-modal-actions .btn { align-items:center; border-radius:8px; display:inline-flex; gap:7px; justify-content:center; min-height:40px; min-width:132px; padding:0 16px; }
            #coordinatorCaseActionHost .coordinator-respondent-update .case-modal-actions .btn-assign { background:#16803b; border-color:#16803b; box-shadow:0 2px 5px rgba(23, 107, 56, .24); color:#fff; margin-left:0; }
            #coordinatorCaseActionHost .coordinator-respondent-update .case-modal-actions .btn-assign:hover { background:#0f6830; border-color:#0f6830; }
            html[data-theme="dark"] #coordinatorCaseActionHost .coordinator-respondent-update .respondent-update-section { background:var(--surface-secondary, #1c2920); border-color:var(--border-primary, #395142); }
            html[data-theme="dark"] #coordinatorCaseActionHost .coordinator-respondent-update .respondent-update-section-title { color:#8fe29d; }
            html[data-theme="dark"] #coordinatorCaseActionHost .coordinator-respondent-update .respondent-update-field label { color:var(--text-primary, #edf6ee); }
            html[data-theme="dark"] #coordinatorCaseActionHost .coordinator-respondent-update .case-modal-actions { background:var(--surface-primary, #162119); border-color:var(--border-primary, #395142); }
            html[data-theme="dark"] #coordinatorCaseActionHost .coordinator-respondent-update .case-modal-actions .btn-assign { background:#24934b; border-color:#38b761; color:#fff; }
            #coordinatorCaseActionHost .case-decision-modal .case-modal-actions { align-items:center; display:flex; gap:10px; justify-content:flex-end; margin-top:18px; }
            #coordinatorCaseActionHost .case-decision-modal .case-modal-actions .btn { align-items:center; border-radius:8px; display:inline-flex; font-weight:700; gap:7px; justify-content:center; min-height:40px; padding:0 16px; transition:background-color .15s ease, border-color .15s ease, box-shadow .15s ease; }
            #coordinatorCaseActionHost .case-decision-modal .case-modal-actions .btn-secondary { background:transparent; border:1px solid #9fb5a2; color:#31503a; }
            #coordinatorCaseActionHost .case-decision-modal .case-modal-actions .btn-secondary:hover { background:#edf6ee; border-color:#4c8b5b; }
            #coordinatorCaseActionHost .case-decision-modal .case-modal-actions .btn-resolve { background:#16803b; border-color:#16803b; box-shadow:0 2px 5px rgba(23,107,56,.22); color:#fff; }
            #coordinatorCaseActionHost .case-decision-modal .case-modal-actions .btn-resolve:hover { background:#0f6830; border-color:#0f6830; }
            #coordinatorCaseActionHost .case-decision-modal .case-modal-actions .btn-escalate { background:#d97706; border-color:#d97706; box-shadow:0 2px 5px rgba(180,83,9,.22); color:#fff; }
            #coordinatorCaseActionHost .case-decision-modal .case-modal-actions .btn-escalate:hover { background:#b45309; border-color:#b45309; }
            #coordinatorCaseActionHost .case-decision-modal .case-modal-actions .btn:focus-visible { outline:3px solid rgba(26,157,0,.3); outline-offset:2px; }
            #coordinatorCaseActionHost .case-decision-modal .case-modal-actions .btn-escalate:focus-visible { outline-color:rgba(217,119,6,.38); }
            #coordinatorCaseActionHost .case-decision-modal .case-modal-actions .btn:disabled { cursor:not-allowed; opacity:.62; }
            html[data-theme="dark"] #coordinatorCaseActionHost .case-decision-modal .case-modal-actions .btn-secondary { border-color:#587060; color:#dce9df; }
            html[data-theme="dark"] #coordinatorCaseActionHost .case-decision-modal .case-modal-actions .btn-secondary:hover { background:#26392b; border-color:#73c784; }
            html[data-theme="dark"] #coordinatorCaseActionHost .case-decision-modal .case-modal-actions .btn-resolve { background:#24934b; border-color:#38b761; }
            html[data-theme="dark"] #coordinatorCaseActionHost .case-decision-modal .case-modal-actions .btn-escalate { background:#d98216; border-color:#f1a23b; }
            @media (max-width:480px) { #coordinatorCaseActionHost .case-decision-modal .case-modal-actions .btn { flex:1 1 0; min-width:0; padding:0 10px; } }
            @media (max-width:980px) { #coordinatorCaseActionHost .coordinator-respondent-update .case-update-respondent-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
            @media (max-width:640px) { #coordinatorCaseActionHost .coordinator-respondent-update .case-modal { width:calc(100vw - 18px); } #coordinatorCaseActionHost .coordinator-respondent-update .case-update-respondent-grid { grid-template-columns:1fr; } #coordinatorCaseActionHost .coordinator-respondent-update .case-modal-actions .btn { flex:1 1 0; min-width:0; } }
        `;
        document.head.appendChild(style);
    };

    const sectionTitle = (section, fallback) => {
        const heading = section.querySelector('h2, h3');
        return heading?.textContent.trim() || fallback;
    };

    const addEntry = (entries, entry, seen) => {
        const key = `${entry.kind}:${entry.action || entry.modal}:${entry.key || ''}:${entry.label}`;
        if (seen.has(key)) return;
        seen.add(key);
        entries.push(entry);
    };

    const actionFromForm = (form, submitter) => {
        if (submitter?.name === 'case_action' && submitter.value) return submitter.value;
        return form.querySelector('[name="case_action"]')?.value
            || form.querySelector('[name="hearing_action"]')?.value
            || '';
    };

    const collectActions = (sourceDocument, coordinatorAllowedActions) => {
        const entries = [];
        const seen = new Set();
        const sections = [
            ['case-actions', 'Case Workflow'],
            ['respondents', 'Respondents'],
            ['counter-statements', 'Statement Exchange'],
            ['hearings', 'Hearings']
        ];

        for (const [sectionId, fallback] of sections) {
            const section = sourceDocument.getElementById(sectionId);
            if (!section || section.hidden) continue;
            const group = sectionTitle(section, fallback);

            for (const button of section.querySelectorAll('button:not([type="submit"])')) {
                if (button.disabled) continue;
                let modal = '';
                if (button.id === 'openUpdateModal') modal = 'updateModalOverlay';
                else if (button.id === 'openForwardModal') modal = 'forwardModalOverlay';
                else if (button.hasAttribute('data-create-respondent-account')) modal = 'createRespondentAccountModalOverlay';
                else if (button.hasAttribute('data-link-respondent-account')) modal = 'linkRespondentAccountModalOverlay';
                if (!modal) continue;
                const action = {
                    updateModalOverlay: 'case_update',
                    forwardModalOverlay: 'forward_to_respondents',
                    createRespondentAccountModalOverlay: 'create_respondent_account',
                    linkRespondentAccountModalOverlay: 'link_respondent_account'
                }[modal];
                if (!coordinatorAllowedActions.has(action)) continue;

                const respondentId = button.dataset.respondentId || '';
                const label = button.textContent.trim();
                const respondentName = button.dataset.fullName || '';
                addEntry(entries, {
                    kind: 'modal',
                    modal,
                    action,
                    group: modal.includes('Respondent') ? 'Respondents' : group,
                    label: respondentName ? `${label} — ${respondentName}` : label,
                    trigger: button,
                    key: respondentId
                }, seen);
            }

            for (const form of section.querySelectorAll('form')) {
                if (form.closest('.case-modal-overlay')) continue;
                const submitters = [...form.querySelectorAll('button[type="submit"], input[type="submit"]')];
                for (const submitter of submitters) {
                    if (submitter.disabled) continue;
                    const action = actionFromForm(form, submitter);
                    if (!allowedActions.has(action) || !coordinatorAllowedActions.has(action)) continue;

                    const respondent = form.closest('.respondent-details-card')
                        ?.querySelector('.detail .value strong')?.textContent.trim();
                    const label = action === 'classify'
                        ? 'Update Case Classification'
                        : (submitter.textContent.trim() || submitter.value || action.replaceAll('_', ' '));
                    const prefixedLabel = respondent && sectionId === 'counter-statements'
                        ? `${label} — ${respondent}`
                        : label;
                    addEntry(entries, {
                        kind: 'form',
                        action,
                        group,
                        label: prefixedLabel,
                        form,
                        submitter,
                        key: form.querySelector('[name="counter_statement_id"]')?.value || ''
                    }, seen);
                }
            }
        }
        return entries;
    };

    const renderMenu = (menu, sourceDocument, entries, detailsLink) => {
        menu.replaceChildren();
        if (detailsLink) menu.appendChild(detailsLink);
        menus.set(menu, { sourceDocument, entries });
        if (!entries.length) {
            const empty = document.createElement('p');
            empty.className = 'case-actions-loading';
            empty.textContent = 'No actions are currently available.';
            menu.appendChild(empty);
            return;
        }

        const grouped = new Map();
        for (const entry of entries) {
            if (!grouped.has(entry.group)) grouped.set(entry.group, []);
            grouped.get(entry.group).push(entry);
        }
        for (const [title, groupEntries] of grouped) {
            const group = document.createElement('div');
            group.className = 'case-actions-group';
            group.setAttribute('role', 'group');
            group.setAttribute('aria-label', title);
            if (grouped.size > 1) {
                const heading = document.createElement('div');
                heading.className = 'case-actions-group-title';
                heading.textContent = title;
                group.appendChild(heading);
            }
            for (const [index, entry] of groupEntries.entries()) {
                const item = document.createElement('button');
                item.type = 'button';
                item.setAttribute('role', 'menuitem');
                item.className = 'case-actions-menu-item';
                item.dataset.originalActionIndex = String(entries.indexOf(entry));
                const icon = entry.trigger?.querySelector('i, .bi') || entry.submitter?.querySelector('i, .bi');
                if (icon) {
                    const iconCopy = document.createElement('i');
                    iconCopy.className = icon.className;
                    iconCopy.setAttribute('aria-hidden', 'true');
                    item.appendChild(iconCopy);
                }
                const content = document.createElement('span');
                content.className = 'case-actions-item-content';
                const label = document.createElement('span');
                label.className = 'case-actions-item-label';
                label.textContent = entry.label;
                content.appendChild(label);
                if (actionGuides[entry.action]) {
                    const guide = document.createElement('small');
                    guide.textContent = actionGuides[entry.action];
                    content.appendChild(guide);
                }
                item.appendChild(content);
                group.appendChild(item);
            }
            menu.appendChild(group);
        }
        window.dispatchEvent(new Event('resize'));
    };

    const hydrateMenu = async (trigger) => {
        const menu = trigger.parentElement?.querySelector('.case-actions-menu');
        const sourceUrl = trigger.dataset.caseActionSource;
        if (!menu || !sourceUrl || menu.dataset.loading === 'true') return;
        const detailsLink = menu.querySelector('a[aria-label^="View details for"]')?.cloneNode(true);
        menu.dataset.loading = 'true';
        const loading = document.createElement('p');
        loading.className = 'case-actions-loading';
        loading.setAttribute('role', 'status');
        loading.textContent = 'Loading available actions…';
        menu.replaceChildren();
        if (detailsLink) menu.appendChild(detailsLink);
        menu.appendChild(loading);
        try {
            const workspaceUrl = new URL(sourceUrl, window.location.href);
            workspaceUrl.searchParams.set('embed_case_actions', '1');
            const response = await fetch(workspaceUrl, {
                credentials: 'same-origin',
                headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!response.ok) throw new Error(`Unable to load the original case actions (HTTP ${response.status}).`);
            const sourceDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (!sourceDocument.querySelector('#case-actions')) throw new Error('The case action form could not be loaded.');
            ensureModalStyles(sourceDocument);
            const allowedActionsForCase = new Set(
                (trigger.dataset.coordinatorAllowedActions || '').split(',').filter(Boolean)
            );
            renderMenu(menu, sourceDocument, collectActions(sourceDocument, allowedActionsForCase), detailsLink);
            menu.dataset.loadedCaseId = new URL(sourceUrl, location.href).searchParams.get('id') || '';
        } catch (error) {
            menu.replaceChildren();
            if (detailsLink) menu.appendChild(detailsLink);
            const message = document.createElement('p');
            message.className = 'case-actions-loading';
            message.setAttribute('role', 'alert');
            message.textContent = error.message || 'Unable to load case actions.';
            menu.appendChild(message);
            window.DARISAlert?.toast('error', 'Unable to Load Actions', message.textContent);
        } finally {
            delete menu.dataset.loading;
            window.dispatchEvent(new Event('resize'));
        }
    };

    const closeOverlay = (overlay) => {
        if (!overlay) return;
        overlay.classList.remove('open');
        overlay.hidden = true;
        overlay.remove();
        if (activeOverlay === overlay) activeOverlay = null;
    };

    const openOverlay = (overlay) => {
        if (activeOverlay) closeOverlay(activeOverlay);
        overlay.hidden = false;
        overlay.classList.add('open');
        host.appendChild(overlay);
        activeOverlay = overlay;
        overlay.querySelector('input:not([type="hidden"]), select, textarea')?.focus();
    };

    const cloneOriginalModal = (entry, sourceDocument) => {
        const source = sourceDocument.getElementById(entry.modal);
        if (!source) throw new Error('The original case form is not available for this action.');
        const overlay = source.cloneNode(true);
        overlay.hidden = false;
        if (entry.modal === 'updateModalOverlay') {
            overlay.classList.add('coordinator-respondent-update');
            ensureCoordinatorRespondentUpdateStyles();
        }

        const form = overlay.querySelector('form');
        const trigger = entry.trigger;
        if (entry.modal === 'createRespondentAccountModalOverlay' && form && trigger) {
            form.reset();
            form.querySelector('#createAccountRespondentId').value = trigger.dataset.respondentId || '';
            form.querySelector('#createAccountEmail').value = trigger.dataset.email || '';
            overlay.querySelector('[data-create-account-name]').textContent = trigger.dataset.fullName || 'this respondent';
        }
        if (entry.modal === 'linkRespondentAccountModalOverlay' && form && trigger) {
            form.reset();
            form.querySelector('#linkAccountRespondentId').value = trigger.dataset.respondentId || '';
            form.querySelector('#linkAccountSearch').value = trigger.dataset.email || '';
            overlay.querySelector('[data-link-account-name]').textContent = trigger.dataset.fullName || 'this respondent';
            overlay.querySelector('[data-link-account-email]').textContent = trigger.dataset.email || 'none recorded';
        }
        openOverlay(overlay);
        if (entry.modal === 'updateModalOverlay') initializeUpdateForm(overlay);
    };

    const openFormModal = (entry) => {
        const form = entry.form.cloneNode(true);
        const submitter = entry.submitter.cloneNode(true);
        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((button) => button.remove());
        if (submitter.name === 'case_action') form.querySelectorAll('[name="case_action"]').forEach((field) => {
            if (field.type === 'hidden') field.remove();
        });
        form.appendChild(submitter);
        form.dataset.coordinatorTableActionForm = 'true';

        const overlay = document.createElement('div');
        overlay.className = 'case-modal-overlay case-action-modal-overlay';
        overlay.hidden = true;
        const dialog = document.createElement('section');
        dialog.className = 'case-modal';
        dialog.setAttribute('role', 'dialog');
        dialog.setAttribute('aria-modal', 'true');
        dialog.setAttribute('aria-label', entry.label);
        const header = document.createElement('div');
        header.className = 'case-modal-header';
        const title = document.createElement('h3');
        title.textContent = entry.label;
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'case-modal-close';
        close.setAttribute('data-coordinator-close-modal', '');
        close.setAttribute('aria-label', 'Close');
        close.textContent = '×';
        header.append(title, close);
        dialog.append(header, form);
        overlay.appendChild(dialog);
        openOverlay(overlay);
    };

    const openDecisionModal = (entry) => {
        // Decision-modal styling used to be installed only after opening an
        // Add Case Update form.  Resolve/Escalate can be the first action a
        // coordinator selects, so install the shared popup styles here too.
        ensureCoordinatorRespondentUpdateStyles();
        const isResolve = entry.action === 'resolve';
        const fieldName = isResolve ? 'outcome' : 'remarks';
        const fieldId = isResolve ? 'coordinatorResolutionOutcome' : 'coordinatorEscalationReason';
        const titleText = isResolve ? 'Mark as Resolved' : 'Mark as Escalated';
        const labelText = isResolve ? 'Resolution outcome / reason' : 'Reason for escalation';
        const placeholder = isResolve
            ? 'Explain why this case is being resolved and record the final outcome.'
            : 'Explain why this case is being escalated.';

        const overlay = document.createElement('div');
        overlay.className = 'case-modal-overlay case-action-modal-overlay case-decision-modal';
        overlay.hidden = true;
        const dialog = document.createElement('section');
        dialog.className = 'case-modal';
        dialog.setAttribute('role', 'dialog');
        dialog.setAttribute('aria-modal', 'true');
        dialog.setAttribute('aria-labelledby', `${fieldId}Title`);
        const header = document.createElement('div');
        header.className = 'case-modal-header';
        const heading = document.createElement('h3');
        heading.id = `${fieldId}Title`;
        heading.textContent = titleText;
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'case-modal-close';
        close.setAttribute('data-coordinator-close-modal', '');
        close.setAttribute('aria-label', 'Close');
        close.textContent = '×';
        header.append(heading, close);

        const form = document.createElement('form');
        form.method = entry.form.method || 'POST';
        form.action = entry.form.action;
        form.dataset.coordinatorTableActionForm = 'true';
        entry.form.querySelectorAll('input[type="hidden"]').forEach((input) => form.append(input.cloneNode(true)));
        const body = document.createElement('div');
        body.className = 'case-modal-body';
        const label = document.createElement('label');
        label.className = 'case-modal-label';
        label.htmlFor = fieldId;
        label.textContent = labelText;
        const textarea = document.createElement('textarea');
        textarea.id = fieldId;
        textarea.name = fieldName;
        textarea.required = true;
        textarea.placeholder = placeholder;
        body.append(label, textarea);
        const actions = document.createElement('div');
        actions.className = 'case-modal-actions';
        const cancel = document.createElement('button');
        cancel.type = 'button';
        cancel.className = 'btn btn-secondary';
        cancel.setAttribute('data-coordinator-close-modal', '');
        cancel.innerHTML = '<i class="bi bi-x-lg" aria-hidden="true"></i> Cancel';
        const submit = document.createElement('button');
        submit.type = 'submit';
        submit.className = isResolve ? 'btn btn-resolve' : 'btn btn-escalate';
        submit.name = 'case_action';
        submit.value = entry.action;
        submit.dataset.swalConfirm = isResolve
            ? 'Submit this resolution for Head SDRU approval?'
            : 'Submit this escalation for Head SDRU approval?';
        submit.innerHTML = isResolve
            ? '<i class="bi bi-check2-circle" aria-hidden="true"></i> Submit Resolution'
            : '<i class="bi bi-exclamation-triangle" aria-hidden="true"></i> Confirm Escalation';
        actions.append(cancel, submit);
        form.append(body, actions);
        dialog.append(header, form);
        overlay.append(dialog);
        openOverlay(overlay);
    };

    const setValue = (form, name, value) => {
        const field = form.querySelector(`[name="${name}"]`);
        if (field) field.value = value ?? '';
    };

    const initializeUpdateForm = (overlay) => {
        if (overlay.dataset.coordinatorUpdateBound === 'true') return;
        overlay.dataset.coordinatorUpdateBound = 'true';
        const form = overlay.querySelector('form');
        const type = form?.querySelector('#caseUpdateType');
        const otherWrap = form?.querySelector('#caseUpdateTypeOtherWrap');
        const other = form?.querySelector('#caseUpdateTypeOther');
        const respondentFields = form?.querySelector('#respondentUpdateFields');
        const standardFields = form?.querySelector('#standardCaseUpdateFields');
        const respondentId = form?.querySelector('#respondentId');
        const respondentType = form?.querySelector('[name="respondent_type"]');
        const details = form?.querySelector('#caseUpdateDetails');
        const linkedAccount = form?.querySelector('[name="respondent_linked_account_id"]');
        const studentResults = form?.querySelector('[data-student-results]');
        const studentNumber = form?.querySelector('[name="respondent_student_no"]');
        const findButton = form?.querySelector('[data-find-student]');
        const submitLabel = form?.querySelector('#submitCaseUpdateLabel');
        const submitButton = form?.querySelector('#submitCaseUpdate');
        const respondentCollege = form?.querySelector('[data-respondent-college]');
        const respondentCourse = form?.querySelector('[data-respondent-course]');
        const respondentInfoTitle = form?.querySelector('[data-respondent-info-title]');
        let programsByCollege = {};
        try { programsByCollege = JSON.parse(respondentCourse?.dataset.programsByCollege || '{}'); } catch { programsByCollege = {}; }
        const syncPrograms = (selectedCourse = '') => {
            if (!respondentCourse) return;
            const courses = programsByCollege[respondentCollege?.value || ''] || [];
            respondentCourse.replaceChildren(new Option(courses.length ? 'Select course / program' : 'Select a college first', ''));
            courses.forEach((course) => respondentCourse.add(new Option(course, course, false, course === selectedCourse)));
            if (selectedCourse && !courses.includes(selectedCourse)) {
                // Preserve a legacy value already saved on this respondent.
                respondentCourse.add(new Option(selectedCourse, selectedCourse, true, true));
            }
            respondentCourse.disabled = !courses.length && !selectedCourse;
        };

        const syncRespondentType = () => {
            const selected = respondentType?.value || '';
            if (respondentInfoTitle) {
                respondentInfoTitle.textContent = selected === 'Student'
                    ? 'Student Information'
                    : (selected === 'Employee' ? 'Employee Information' : 'Student / Employee Information');
            }
            form.querySelectorAll('[data-update-respondent-types]').forEach((field) => {
                field.hidden = !field.dataset.updateRespondentTypes.split(',').includes(selected);
                if (field.hidden) {
                    const input = field.querySelector('input');
                    if (input) input.value = '';
                }
            });
            window.DARISOtherSpecify?.syncAll(overlay);
        };
        const syncUpdateType = () => {
            const isRespondentUpdate = type?.value === 'additional_details';
            const isOther = type?.value === 'other';
            overlay.classList.toggle('is-respondent-update', isRespondentUpdate);
            if (otherWrap) otherWrap.hidden = !isOther;
            if (other) {
                other.disabled = !isOther;
                other.required = isOther;
                if (!isOther) other.value = '';
            }
            if (respondentFields) respondentFields.hidden = !isRespondentUpdate;
            if (standardFields) standardFields.hidden = isRespondentUpdate;
            if (respondentId) respondentId.required = isRespondentUpdate;
            if (details) details.required = !isRespondentUpdate;
            if (submitLabel) submitLabel.textContent = isRespondentUpdate ? 'Save Changes' : 'Add Case Update';
            if (submitButton) submitButton.dataset.swalConfirm = isRespondentUpdate
                ? 'Update this respondent’s details? They will be applied immediately.'
                : 'Submit this case update for head approval?';
        };
        const clearRespondentFields = () => {
            if (respondentType) respondentType.value = '';
            for (const name of [
                'respondent_name', 'respondent_type_other', 'respondent_age', 'respondent_gender',
                'respondent_student_no', 'respondent_employee_no', 'respondent_college', 'respondent_position',
                'respondent_department', 'respondent_affiliation', 'respondent_contact', 'respondent_email',
                'respondent_address', 'respondent_details', 'respondent_course', 'respondent_section'
            ]) setValue(form, name, '');
            if (linkedAccount) linkedAccount.value = '';
            if (studentResults) studentResults.replaceChildren();
            syncPrograms();
            syncRespondentType();
        };
        const fillRespondent = () => {
            const option = respondentId?.selectedOptions?.[0];
            let respondent = null;
            try {
                respondent = option?.dataset.respondent ? JSON.parse(option.dataset.respondent) : null;
            } catch {
                throw new Error('The selected respondent details could not be loaded.');
            }
            if (!respondent) {
                clearRespondentFields();
                return;
            }
            const fields = {
                respondent_name: 'full_name',
                respondent_type_other: 'respondent_type_other',
                respondent_age: 'age',
                respondent_gender: 'gender',
                respondent_student_no: 'student_no',
                respondent_employee_no: 'employee_no',
                respondent_college: 'college',
                respondent_position: 'position',
                respondent_department: 'office_department',
                respondent_affiliation: 'affiliation',
                respondent_contact: 'contact_info',
                respondent_email: 'email',
                respondent_address: 'address',
                respondent_details: 'details'
            };
            if (respondentType) respondentType.value = respondent.respondent_type || '';
            syncRespondentType();
            for (const [name, key] of Object.entries(fields)) setValue(form, name, respondent[key]);
            const [course = '', section = ''] = String(respondent.course_year || '').split('|').map((part) => part.trim());
            syncPrograms(course);
            setValue(form, 'respondent_section', section);
        };
        const renderStudentResults = (accounts) => {
            if (!studentResults) return;
            studentResults.replaceChildren();
            if (!accounts.length) {
                const empty = document.createElement('div');
                empty.className = 'find-hint';
                empty.textContent = 'No student account found for this Student Number.';
                studentResults.appendChild(empty);
                return;
            }
            for (const account of accounts) {
                const card = document.createElement('div');
                card.className = 'find-student-card';
                const meta = document.createElement('div');
                meta.className = 'find-student-meta';
                const name = document.createElement('strong');
                name.textContent = account.full_name || 'Unnamed Student';
                const details = document.createElement('span');
                details.textContent = [account.student_number, account.college, account.course].filter(Boolean).join(' · ');
                meta.append(name, details);
                const select = document.createElement('button');
                select.type = 'button';
                select.className = 'btn btn-secondary btn-find-student';
                select.textContent = 'Select Student';
                select.addEventListener('click', () => {
                    setValue(form, 'respondent_name', account.full_name);
                    setValue(form, 'respondent_student_no', account.student_number);
                    setValue(form, 'respondent_college', account.college);
                    syncPrograms(account.course);
                    setValue(form, 'respondent_section', account.section);
                    setValue(form, 'respondent_contact', account.phone_number);
                    setValue(form, 'respondent_email', account.email);
                    setValue(form, 'respondent_address', account.address);
                    if (account.gender === 'Male' || account.gender === 'Female') setValue(form, 'respondent_gender', account.gender);
                    if (Number.isFinite(account.age) && account.age > 0) setValue(form, 'respondent_age', String(account.age));
                    if (linkedAccount) linkedAccount.value = String(account.account_id);
                    const selected = document.createElement('div');
                    selected.className = 'find-hint';
                    selected.textContent = `Selected student account: ${account.full_name || ''} (${account.student_number}). The fields remain editable.`;
                    studentResults.replaceChildren(selected);
                });
                card.append(meta, select);
                studentResults.appendChild(card);
            }
        };

        type?.addEventListener('change', syncUpdateType);
        respondentType?.addEventListener('change', syncRespondentType);
        respondentCollege?.addEventListener('change', () => syncPrograms());
        respondentId?.addEventListener('change', () => {
            if (linkedAccount) linkedAccount.value = '';
            studentResults?.replaceChildren();
            fillRespondent();
        });
        studentNumber?.addEventListener('input', () => {
            if (linkedAccount) linkedAccount.value = '';
            studentResults?.replaceChildren();
        });
        findButton?.addEventListener('click', async () => {
            const query = studentNumber?.value.trim() || '';
            if (!studentResults) return;
            studentResults.replaceChildren();
            if (!query) {
                const hint = document.createElement('div');
                hint.className = 'find-hint';
                hint.textContent = 'Enter a student number to search first.';
                studentResults.appendChild(hint);
                return;
            }
            const url = findButton.dataset.studentLookupUrl || document.body.dataset.studentLookupUrl;
            if (!url) {
                window.DARISAlert?.toast('error', 'Student Lookup Unavailable', 'The student account lookup could not be loaded.');
                return;
            }
            try {
                const response = await fetch(`${url}?student_number=${encodeURIComponent(query)}`, {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || 'Student lookup failed.');
                renderStudentResults(result.accounts || []);
            } catch (error) {
                window.DARISAlert?.toast('error', 'Student Lookup Failed', error.message || 'Unable to search for student accounts.');
            }
        });
        syncRespondentType();
        syncPrograms(respondentCourse?.value || '');
        syncUpdateType();
        fillRespondent();
    };

    const confirmAction = async (submitter) => {
        const prompt = submitter.dataset.swalConfirm;
        if (!prompt) return true;
        const result = window.DARISAlert?.fire
            ? await window.DARISAlert.fire({
                icon: 'question',
                title: submitter.textContent.trim() || 'Confirm this action?',
                text: prompt,
                showCancelButton: true,
                confirmButtonText: 'Continue',
                cancelButtonText: 'Cancel',
                reverseButtons: true
            })
            : await window.Swal?.fire({
                icon: 'question',
                title: submitter.textContent.trim() || 'Confirm this action?',
                text: prompt,
                showCancelButton: true,
                confirmButtonText: 'Continue',
                cancelButtonText: 'Cancel',
                reverseButtons: true
            });
        return Boolean(result?.isConfirmed);
    };

    const submitAction = async (form, submitter) => {
        if (!form.reportValidity()) return;
        const action = submitter.name === 'case_action'
            ? submitter.value
            : form.querySelector('[name="case_action"]')?.value || '';
        if (action === 'forward_to_respondents' && !form.querySelector('[name="respondent_ids[]"]:checked')) {
            window.DARISAlert?.toast('warning', 'Verified Student Required', 'Only students who have verified their case invitation can receive case information.');
            return;
        }
        if (!(await confirmAction(submitter))) return;

        submitter.disabled = true;
        try {
            const data = new FormData(form);
            if (submitter.name) data.set(submitter.name, submitter.value);
            if (new URL(form.action, location.href).pathname.includes('/cases/show')) data.set('_case_table_action', '1');
            const response = await fetch(form.action, {
                method: (form.method || 'POST').toUpperCase(),
                body: data,
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const result = await response.json().catch(() => null);
            if (!response.ok || !result?.success) {
                const errorMessages = Array.isArray(result?.errors) ? result.errors.join(' ') : '';
                throw new Error(errorMessages || result?.message || 'The case action could not be completed.');
            }
            closeOverlay(form.closest('.case-modal-overlay'));
            await window.DARISCaseTableRefresh?.();
            window.DARISAlert?.toast('success', submitter.dataset.sicmsSuccessTitle || 'Action Completed', result.message || 'The case was updated.');
        } catch (error) {
            window.DARISAlert?.toast('error', 'Unable to Complete Action', error.message || 'Please try again.');
        } finally {
            submitter.disabled = false;
        }
    };

    // Archive/unarchive share the on-page outcome form with Resolve.  Build a
    // small action-only form so that Resolve's required outcome field cannot
    // block an archive request from the coordinator Actions menu.
    const submitSimpleAction = (entry) => {
        const form = document.createElement('form');
        form.method = entry.form.method || 'POST';
        form.action = entry.form.action;
        entry.form.querySelectorAll('input[type="hidden"]').forEach((input) => form.append(input.cloneNode(true)));
        const submitter = entry.submitter.cloneNode(true);
        form.append(submitter);
        void submitAction(form, submitter);
    };

    // Capture menu-item clicks before the floating Actions-menu handler moves
    // the menu back into its table row. Resolve/Escalate (and every other
    // coordinator action with fields) can then reliably open its form popup.
    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;
        const trigger = event.target.closest('.case-actions-trigger[data-case-action-source]');
        if (trigger) {
            const menu = trigger.parentElement?.querySelector('.case-actions-menu');
            if (menu?.dataset.loadedCaseId !== new URL(trigger.dataset.caseActionSource, location.href).searchParams.get('id')) {
                void hydrateMenu(trigger);
            }
            return;
        }

        const closeButton = event.target.closest('[data-close-modal], [data-coordinator-close-modal]');
        if (closeButton) {
            closeOverlay(closeButton.closest('.case-modal-overlay'));
            return;
        }
        if (event.target.classList.contains('case-modal-overlay') && event.target === activeOverlay) {
            closeOverlay(activeOverlay);
            return;
        }

        const item = event.target.closest('[data-original-action-index]');
        if (!item) return;
        const menu = item.closest('.case-actions-menu');
        const entry = menus.get(menu)?.entries[Number(item.dataset.originalActionIndex)];
        const sourceDocument = menus.get(menu)?.sourceDocument;
        if (!entry || !sourceDocument) return;
        try {
            if (entry.kind === 'modal') cloneOriginalModal(entry, sourceDocument);
            else if (entry.action === 'resolve' || entry.action === 'escalate') {
                openDecisionModal(entry);
            // Reopen/Unresolve shares the on-page resolution form, including
            // its required outcome textarea. That field applies only when
            // resolving, so submit the action-only request for this table action.
            } else if (['archive', 'unarchive', 'reopen', 'withdraw_escalation'].includes(entry.action)) {
                submitSimpleAction(entry);
            }
            else {
                const hasInputs = [...entry.form.querySelectorAll('input, select, textarea')].some((field) =>
                    !['hidden', 'submit', 'button'].includes(field.type) && !field.disabled && field.getClientRects().length
                );
                if (!hasInputs && entry.submitter.dataset.swalConfirm) {
                    const form = entry.form.cloneNode(true);
                    const submitter = entry.submitter.cloneNode(true);
                    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((button) => button.remove());
                    form.appendChild(submitter);
                    void submitAction(form, submitter);
                } else {
                    openFormModal(entry);
                }
            }
        } catch (error) {
            window.DARISAlert?.toast('error', 'Unable to Open Action', error.message || 'The original case form could not be opened.');
        }
    }, true);

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !activeOverlay?.contains(form)) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        const submitter = event.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
        if (submitter) void submitAction(form, submitter);
    }, true);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && activeOverlay) closeOverlay(activeOverlay);
    });
})();
