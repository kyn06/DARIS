<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Digitize Migrated Case | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/cases.css') }}">
    <link rel="stylesheet" href="{{ asset('css/complaint-form.css') }}">
    <link rel="stylesheet" href="{{ asset('css/legacy_cases.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=8">
</head>

<body>
    <div class="dashboard-shell">
        @include('layouts.sidebar')
        <div class="case-shell app-content">
            @include('layouts.topbar', ['pageTitle' => 'Digitize Migrated Case'])

        <main class="case-wrap">
            @if ($errors)
                <div class="alert alert-danger">
                    <ul>
                        @foreach ($errors as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form id="legacyCreateForm" method="POST" action="{{ route('legacy_cases.index') }}" enctype="multipart/form-data">
                @darisCsrf
                <input type="hidden" name="legacy_action" value="create">
                <input type="hidden" id="draftVersion" value="{!! (int) ($draft['version'] ?? 0) !!}">

                <section class="form-section optional-ask-section">
                    <h2>Available Case Records</h2>
                    <p class="optional-hint">Some historical records may be incomplete. Select what this case has so we only show the parts you need to fill in.</p>
                    @php
                        // A restored draft or a failed save keeps its answers, so restored rows stay visible and are submitted.
                        // Evidence stays "No": uploaded files cannot be restored.
                        $hasRecords = fn (string $key, string $rowField) => isset($old[$key])
                            ? $old[$key] === 'yes'
                            : collect((array) ($old[$rowField] ?? []))->filter(fn ($value) => trim((string) $value) !== '')->isNotEmpty();
                    @endphp
                    <div class="optional-ask-grid">
                        <div class="optional-ask">
                            <span class="optional-ask-label">Does this case have a respondent?</span>
                            <label class="radio-inline"><input type="radio" name="has_respondents" value="no" @checked(!$hasRecords('has_respondents', 'respondent_name'))> No</label>
                            <label class="radio-inline"><input type="radio" name="has_respondents" value="yes" @checked($hasRecords('has_respondents', 'respondent_name'))> Yes</label>
                        </div>
                        <div class="optional-ask">
                            <span class="optional-ask-label">Does this case have a witness?</span>
                            <label class="radio-inline"><input type="radio" name="has_witnesses" value="no" @checked(!$hasRecords('has_witnesses', 'witness_name'))> No</label>
                            <label class="radio-inline"><input type="radio" name="has_witnesses" value="yes" @checked($hasRecords('has_witnesses', 'witness_name'))> Yes</label>
                        </div>
                        <div class="optional-ask">
                            <span class="optional-ask-label">Does this case have supporting evidence?</span>
                            <label class="radio-inline"><input type="radio" name="has_evidence" value="no" checked> No</label>
                            <label class="radio-inline"><input type="radio" name="has_evidence" value="yes"> Yes</label>
                        </div>
                        <div class="optional-ask">
                            <span class="optional-ask-label">Does this case have hearing records?</span>
                            <label class="radio-inline"><input type="radio" name="has_hearings" value="no" @checked(!$hasRecords('has_hearings', 'hearing_datetime'))> No</label>
                            <label class="radio-inline"><input type="radio" name="has_hearings" value="yes" @checked($hasRecords('has_hearings', 'hearing_datetime'))> Yes</label>
                        </div>
                    </div>
                </section>

                <section class="form-section">
                    <h2>Case Identification</h2>
                    <div class="form-grid">
                        <div class="field">
                            <label>Original Case Number <span class="required">*</span></label>
                            <input name="case_number" value="{{ ov($old, 'case_number') }}" required maxlength="50">
                        </div>
                        <div class="field">
                            <label>Original Case Date <span class="optional">(optional)</span></label>
                            <input type="date" name="original_case_date" value="{{ ov($old, 'original_case_date') }}" placeholder="Defaults to today if unknown">
                        </div>
                        <div class="field">
                            <label>Source Document</label>
                            <input name="legacy_entry_source" value="{{ ov($old, 'legacy_entry_source') }}" placeholder="e.g. Physical case folder">
                        </div>
                        <div class="field">
                            <label>Case Classification <span class="required">*</span></label>
                            <select name="case_classification" id="caseClassification" required>
                                <option value="">Select Classification</option>
                                @foreach ($classifications as $classification)
                                    <option value="{{ $classification }}" {!! selected_if(ov($old, 'case_classification'), $classification) !!}>{{ $classification }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field" id="customClassificationField" hidden>
                            <label>Specify Classification <span class="required">*</span></label>
                            <input name="custom_classification" id="customClassification" value="{{ ov($old, 'custom_classification') }}" maxlength="150">
                        </div>
                        <div class="field">
                            <label>Historical Case Status</label>
                            <select name="status">
                                @foreach ($statuses as $status)
                                    <option value="{{ $status }}" {!! selected_if(ov($old, 'status', 'Under Investigation'), $status) !!}>{{ $status }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label>Incident Date &amp; Time</label>
                            <input type="datetime-local" name="incident_datetime" value="{{ ov($old, 'incident_datetime') }}">
                        </div>
                        <div class="field">
                            <label>Incident Location</label>
                            <input name="incident_location" value="{{ ov($old, 'incident_location') }}">
                        </div>
                        <div class="field full">
                            <label>Case Description <span class="optional">(optional)</span></label>
                            <textarea name="complaint_details">{{ ov($old, 'complaint_details') }}</textarea>
                        </div>
                    </div>
                </section>

                <section class="form-section">
                    <h2>Complainant Information</h2>
                    <div class="form-grid">
                        <div class="field">
                            <label>Complainant Type</label>
                            <select name="complainant_type" id="complainantType">
                                <option value="Student" {!! selected_if($complainantType, 'Student') !!}>Student</option>
                                <option value="Employee" {!! selected_if($complainantType, 'Employee') !!}>Employee</option>
                                <option value="Private Individual" {!! selected_if($complainantType, 'Private Individual') !!}>Private Individual</option>
                                <option value="Others" {!! selected_if($complainantType, 'Others') !!}>Others</option>
                            </select>
                        </div>
                        <x-forms.other-specify for="#complainantType" values="Others" name="complainant_type_other" label="Complainant Type" input-id="complainantTypeOther"
                            :value="ov($old, 'complainant_type_other')" :shown="$complainantType === 'Others'" />
                        <div class="field">
                            <label>Complainant Name <span class="required">*</span></label>
                            <input name="complainant_name" value="{{ ov($old, 'complainant_name') }}" required>
                        </div>
                        <div class="field">
                            <label>Sex</label>
                            <x-forms.sex-select name="complainant_gender" :value="ov($old, 'complainant_gender')" />
                        </div>
                        <div class="field">
                            <label>Email</label>
                            <input name="complainant_email" value="{{ ov($old, 'complainant_email') }}">
                        </div>
                        <div class="field">
                            <label>Contact Number</label>
                            <input name="complainant_contact" value="{{ ov($old, 'complainant_contact') }}">
                        </div>
                        <div class="field complainant-student">
                            <label>Student Number</label>
                            <input name="complainant_student_no" value="{{ ov($old, 'complainant_student_no') }}">
                        </div>
                        <div class="field complainant-student">
                            <label>College</label>
                            <select name="complainant_college">
                                <option value="">Select College</option>
                                @foreach ($colleges as $college)
                                    <option value="{{ $college }}" {!! selected_if(ov($old, 'complainant_college'), $college) !!}>{{ $college }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field complainant-student">
                            <label>Course</label>
                            <select name="complainant_course" id="complainantCourse">
                                <option value="">Select Course</option>
                                @foreach (\App\Helpers\Courses::all() as $course)
                                    <option value="{{ $course }}" {!! selected_if(ov($old, 'complainant_course'), $course) !!}>{{ $course }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field complainant-student">
                            <label>Year &amp; Section</label>
                            <x-forms.year-section-input name="complainant_section" :value="ov($old, 'complainant_section')" id="complainantSection" />
                            <input type="hidden" name="complainant_course_year" value="{{ ov($old, 'complainant_course_year') }}">
                        </div>
                        <div class="field complainant-employee">
                            <label>Employee Number</label>
                            <input name="complainant_employee_no" value="{{ ov($old, 'complainant_employee_no') }}">
                        </div>
                        <div class="field complainant-employee">
                            <label>Department</label>
                            <input name="complainant_department" value="{{ ov($old, 'complainant_department') }}">
                        </div>
                        <div class="field complainant-employee">
                            <label>Position</label>
                            <input name="complainant_position" value="{{ ov($old, 'complainant_position') }}">
                        </div>
                        <div class="field complainant-others">
                            <label>Affiliation</label>
                            <input name="complainant_affiliation" value="{{ ov($old, 'complainant_affiliation') }}">
                        </div>
                        <div class="field complainant-others">
                            <label>Purpose</label>
                            <input name="complainant_purpose" value="{{ ov($old, 'complainant_purpose') }}">
                        </div>
                        <div class="field complainant-individual">
                            <label>Relationship</label>
                            <input name="complainant_relationship" value="{{ ov($old, 'complainant_relationship') }}">
                        </div>
                    </div>
                </section>

                <section class="form-section" data-has="has_respondents" hidden>
                    <h2>Respondents</h2>
                    <div id="respondentList" data-legacy-list="respondent">
                        @foreach (legacy_people_rows('respondent', $old, []) as [$rowKey, $rowPerson, $rowStored])
                            @include('legacy_cases.partials.person-row', ['kind' => 'respondent', 'key' => $rowKey, 'person' => $rowPerson, 'stored' => $rowStored])
                        @endforeach
                    </div>
                    <template id="legacy-respondent-template">@include('legacy_cases.partials.person-row', ['kind' => 'respondent', 'key' => null])</template>
                    <button type="button" class="btn btn-secondary" data-legacy-add="respondent">Add Respondent</button>
                </section>

                <section class="form-section" data-has="has_witnesses" hidden>
                    <h2>Witnesses</h2>
                    <div id="witnessList" data-legacy-list="witness">
                        @foreach (legacy_people_rows('witness', $old, []) as [$rowKey, $rowPerson, $rowStored])
                            @include('legacy_cases.partials.person-row', ['kind' => 'witness', 'key' => $rowKey, 'person' => $rowPerson, 'stored' => $rowStored])
                        @endforeach
                    </div>
                    <template id="legacy-witness-template">@include('legacy_cases.partials.person-row', ['kind' => 'witness', 'key' => null])</template>
                    <button type="button" class="btn btn-secondary" data-legacy-add="witness">Add Witness</button>
                </section>

                <section class="form-section" data-has="has_evidence" hidden>
                    <h2>Evidence / Attachments</h2>
                    <div id="evidenceList" class="evidence-list"></div>
                    <div class="evidence-file-row">
                        <input type="file" name="evidence[]" id="evidenceInput" multiple accept=".pdf,.jpg,.jpeg,.png,.docx" data-sicms-size-mb="5" data-sicms-accept-ext="pdf,jpg,jpeg,png,docx">
                        <span id="evidenceFileNames"></span>
                        <button type="button" class="btn btn-secondary add-evidence" id="addEvidenceBtn">Add Evidence File</button>
                    </div>
                </section>

                <section class="form-section" data-has="has_hearings" hidden>
                    <h2>Hearings</h2>
                    <div id="hearingList"></div>
                    <button type="button" class="btn btn-secondary add-item" data-template="hearing">Add Hearing</button>
                </section>

                <section class="form-section">
                    <h2>Outcome &amp; Resolution</h2>
                    <div class="form-grid">
                        <div class="field">
                            <label>Case Outcome</label>
                            <input name="legacy_outcome" value="{{ ov($old, 'legacy_outcome') }}">
                        </div>
                        <div class="field">
                            <label>Resolution Date</label>
                            <input type="date" name="resolution_date" value="{{ ov($old, 'resolution_date') }}">
                        </div>
                        <div class="field full">
                            <label>Action Taken</label>
                            <textarea name="action_taken">{{ ov($old, 'action_taken') }}</textarea>
                        </div>
                        <div class="field full">
                            <label>Remarks / Notes</label>
                            <textarea name="remarks_notes">{{ ov($old, 'remarks_notes') }}</textarea>
                        </div>
                    </div>
                </section>

                <div class="form-actions">
                    <a class="btn btn-secondary" href="{{ route('cases.index') }}">Cancel</a>
                    <span id="draftSaveStatus" class="muted" role="status" aria-live="polite">{!! $draft ? 'Draft restored. Last saved: ' . h(date('h:i A', strtotime($draft['updated_at']))) : 'Changes save automatically.' !!}</span>
                    <button class="btn btn-primary" id="openReview" type="button">Submit Migrated Case</button>
                </div>
            </form>

            <div id="reviewModal" class="legacy-review" hidden role="dialog" aria-modal="true" aria-labelledby="reviewTitle">
                <div class="legacy-review-card">
                    <div class="review-heading"><div><span class="review-kicker">Final Check</span><h2 id="reviewTitle">Review Migrated Case</h2><p>Confirm that the digitized record matches the available historical documents.</p></div></div>
                    <div id="reviewContent" class="review-content"></div>
                    <label class="review-confirm"><input type="checkbox" id="reviewConfirmed"> I have reviewed the migrated case information and confirm that the encoded information accurately reflects the available legacy case records.</label>
                    <div class="form-actions">
                        <button class="btn btn-secondary" type="button" id="backToEdit">Back to Edit</button>
                        <button class="btn btn-primary" type="button" id="finalSubmit" disabled>Submit Migrated Case</button>
                    </div>
                </div>
            </div>
        </main>
        </div>
    </div>

    <script>window.DARIS_PROGRAMS_BY_COLLEGE = {!! json_encode(\App\Helpers\Courses::byCollege(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};</script>
    <script src="{{ asset('js/legacy-people.js') }}?v=2"></script>
    <script>
        const legacyForm = document.getElementById('legacyCreateForm');
        const coursesByCollege = {!! json_encode(\App\Helpers\Courses::byCollege(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!};
        const sectionsByYear = {!! json_encode($migratedSections, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!};
        const restoredDraft = {!! json_encode($old, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!};
        const templates = {
            hearing: {!! json_encode(view('legacy_cases.partials.hearing', ['migratedSections' => $migratedSections])->render()) !!}        };

        const respondentList = document.getElementById('respondentList');
        const witnessList = document.getElementById('witnessList');
        const hearingList = document.getElementById('hearingList');

        document.querySelectorAll('.add-item').forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = btn.dataset.template === 'respondent' ? respondentList
                    : btn.dataset.template === 'witness' ? witnessList : hearingList;
                const wrapper = document.createElement('div');
                wrapper.innerHTML = templates[btn.dataset.template];
                // Keep a reference: after appendChild the wrapper no longer holds the item.
                const item = wrapper.firstElementChild;
                target.appendChild(item);
                bindTypeVisibility(item);
            });
        });

        function bindTypeVisibility(item) {
            item.querySelectorAll('[data-types]').forEach((field) => {
                const typeSelect = findTypeSelect(item);
                const apply = () => {
                    const types = field.dataset.types.split(' ');
                    const visible = types.includes(typeSelect.value);
                    field.style.display = visible ? '' : 'none';
                    const controls = field.querySelectorAll('input, select, textarea');
                    controls.forEach((ctrl) => {
                        ctrl.disabled = !visible;
                        if (!visible) ctrl.value = '';
                    });
                    if (field.querySelector('input[type="hidden"]')) field.querySelector('input[type="hidden"]').disabled = false;
                };
                typeSelect.addEventListener('change', apply);
                if (typeSelect.value) apply();
            });
            item.querySelector('.remove-item')?.addEventListener('click', () => item.remove());
            bindStudentDependencies(item);
        }

        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.remove-item');
            if (btn) btn.closest('.dynamic-item')?.remove();
        });

        function findTypeSelect(item) {
            return item.querySelector('select[name="respondent_type[]"], select[name="witness_type[]"]');
        }

        const evidenceInput = document.getElementById('evidenceInput');
        const evidenceFileNames = document.getElementById('evidenceFileNames');
        const evidenceList = document.getElementById('evidenceList');
        let evidenceCount = 0;

        function renderEvidence() {
            const files = Array.from(evidenceInput.files);
            evidenceList.replaceChildren();
            evidenceFileNames.textContent = files.map((f) => f.name).join(', ');
            files.forEach((file, index) => {
                const row = document.createElement('div');
                row.className = 'evidence-item';
                row.innerHTML = `
                    <span class="evidence-name">${file.name}</span>
                    <input type="hidden" name="evidence_doc_type[${index}]" value="">
                    <select data-idx="${index}" class="evidence-doc-type">
                        <option value="">Document type</option>
                        <option value="supporting">Supporting</option>
                        <option value="resolution">Resolution</option>
                    </select>
                `;
                evidenceList.appendChild(row);
            });
        }

        evidenceList.addEventListener('change', (e) => {
            if (e.target.classList.contains('evidence-doc-type')) {
                const row = e.target.closest('.evidence-item');
                const idx = e.target.dataset.idx;
                row.querySelector('input[type="hidden"]').value = e.target.value;
            }
        });

        document.getElementById('addEvidenceBtn').addEventListener('click', (e) => {
            e.preventDefault();
            evidenceInput.click();
        });
        evidenceInput.addEventListener('change', renderEvidence);
        renderEvidence();

        const complainantType = document.getElementById('complainantType');
        const courseSelect = document.getElementById('complainantCourse');
        const sectionSelect = document.getElementById('complainantSection');
        const courseYearInput = document.querySelector('input[name="complainant_course_year"]');

        function syncCourseYear() {
            if (courseSelect.value && sectionSelect.value) courseYearInput.value = courseSelect.value + ' | ' + sectionSelect.value;
        }
        courseSelect.addEventListener('change', syncCourseYear);
        sectionSelect.addEventListener('change', syncCourseYear);

        function applyComplainantType() {
            const type = complainantType.value;
            document.querySelectorAll('.complainant-student, .complainant-employee, .complainant-others, .complainant-individual').forEach((f) => {
                const show = f.classList.contains('complainant-' + type.toLowerCase());
                f.style.display = show ? '' : 'none';
                f.querySelectorAll('input, select, textarea').forEach((ctrl) => {
                    if (ctrl.name === 'complainant_course_year') return;
                    ctrl.disabled = !show;
                    if (!show) ctrl.value = '';
                });
            });
        }
        complainantType.addEventListener('change', applyComplainantType);
        applyComplainantType();

        function replaceOptions(select, values, placeholder, selected = '') {
            select.replaceChildren(new Option(placeholder, ''));
            values.forEach((value) => select.add(new Option(value, value, false, value === selected)));
            select.disabled = values.length === 0;
        }
        function replaceSectionOptions(select, selected = '') {
            select.replaceChildren(new Option('Select Section', ''));
            Object.entries(sectionsByYear).forEach(([year, sections]) => {
                const group = document.createElement('optgroup');
                group.label = year;
                sections.forEach(value => group.appendChild(new Option(value, value, false, value === selected)));
                select.appendChild(group);
            });
            select.disabled = false;
        }

        function bindStudentDependencies(scope) {
            const college = scope.querySelector('select[name="respondent_college[]"],select[name="witness_college[]"],select[name="complainant_college"]');
            const program = scope.querySelector('select[name="respondent_course[]"],select[name="witness_course[]"],select[name="complainant_course"]');
            // Year & Section is typed, so only the program list depends on the college.
            if (!college || !program || college.dataset.dependentBound) return;
            college.dataset.dependentBound = '1';
            const initialProgram = program.value;
            const applyCollege = (keep = false) => {
                replaceOptions(program, coursesByCollege[college.value] || [], 'Select Program', keep ? initialProgram : '');
            };
            college.addEventListener('change', () => applyCollege(false));
            applyCollege(true);
        }
        bindStudentDependencies(legacyForm);

        function restoreDynamic(kind, list, template, key) {
            const count = Array.isArray(restoredDraft[key]) ? restoredDraft[key].length : 0;
            for (let index = 0; index < count; index++) {
                const wrapper = document.createElement('div');
                wrapper.innerHTML = template;
                const item = wrapper.firstElementChild;
                list.appendChild(item);
                item.querySelectorAll('[name]').forEach((control) => {
                    const name = control.name.replace(/\[\]$/, '');
                    const values = restoredDraft[name];
                    if (Array.isArray(values) && values[index] !== undefined) control.value = values[index];
                });
                bindTypeVisibility(item);
            }
        }
        window.DARISLegacyPeople.init(legacyForm);
        restoreDynamic('hearing', hearingList, templates.hearing, 'hearing_datetime');

        const classification = document.getElementById('caseClassification');
        const customClassificationField = document.getElementById('customClassificationField');
        const customClassification = document.getElementById('customClassification');
        function syncClassification() {
            const other = classification.value === 'Other';
            customClassificationField.hidden = !other;
            customClassification.required = other;
            if (!other) customClassification.value = '';
        }
        classification.addEventListener('change', syncClassification);
        syncClassification();

        function syncOptionalSections() {
            document.querySelectorAll('[data-has]').forEach((section) => {
                const key = section.dataset.has;
                const selected = document.querySelector(`input[name="${key}"]:checked`);
                const show = selected && selected.value === 'yes';
                section.hidden = !show;
            });
        }
        document.querySelectorAll('[name="has_respondents"],[name="has_witnesses"],[name="has_evidence"],[name="has_hearings"]')
            .forEach((radio) => radio.addEventListener('change', syncOptionalSections));
        syncOptionalSections();

        let draftVersion = Number(document.getElementById('draftVersion').value || 0);
        let dirty = false;
        let saving = false;
        let saveTimer;
        let submitCommitted = false;
        const saveStatus = document.getElementById('draftSaveStatus');

        async function saveDraft() {
            if (!dirty || saving || submitCommitted) return true;
            saving = true;
            saveStatus.textContent = 'Saving...';
            const body = new FormData(legacyForm);
            body.set('legacy_action', 'autosave_draft');
            body.set('draft_version', String(draftVersion));
            body.delete('evidence[]');
            try {
                const response = await fetch(legacyForm.action, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || 'Save failed');
                draftVersion = Number(result.version);
                dirty = false;
                saveStatus.textContent = 'Saved · Last saved: ' + new Date().toLocaleTimeString([], {hour: '2-digit', minute: '2-digit'});
                return true;
            } catch (error) {
                saveStatus.textContent = error.message || 'Unable to save';
                saveStatus.classList.add('is-error');
                return false;
            } finally {
                saving = false;
                if (dirty) scheduleSave();
            }
        }
        function scheduleSave() {
            clearTimeout(saveTimer);
            saveTimer = setTimeout(saveDraft, 900);
        }
        legacyForm.addEventListener('input', () => { dirty = true; saveStatus.classList.remove('is-error'); scheduleSave(); });
        legacyForm.addEventListener('change', () => { dirty = true; scheduleSave(); });
        window.addEventListener('beforeunload', (event) => {
            if (!submitCommitted && (dirty || saving)) { event.preventDefault(); event.returnValue = ''; }
        });

        const reviewModal = document.getElementById('reviewModal');
        const reviewContent = document.getElementById('reviewContent');
        document.getElementById('openReview').addEventListener('click', async () => {
            if (!legacyForm.reportValidity()) return;
            await saveDraft();
            reviewContent.innerHTML = buildMigratedReview(legacyForm);
            reviewModal.hidden = false;
            document.body.style.overflow = 'hidden';
        });
        /* Each respondent/witness is reviewed as one entry, with only their own details. */
        function reviewPeople(title, kind, escape) {
            const section = document.querySelector(`[data-legacy-list="${kind}"]`)?.closest('[data-has]');
            if (section?.hidden) return '';
            const people = window.DARISLegacyPeople.summarize(kind);
            if (!people.length) return '';
            return `<section class="review-group"><h3>${escape(title)}</h3><div class="review-group-grid">${people.map((person) => `<div class="review-row" data-review-person="${kind}"><strong>${escape(person.title)}</strong><span>${person.details.map(([label, text]) => `${escape(label)}: ${escape(text)}`).join('<br>')}</span></div>`).join('')}</div></section>`;
        }
        function escapeHtml(value) { const node = document.createElement('div'); node.textContent = String(value); return node.innerHTML; }
        function buildMigratedReview(form) {
            const groups = [
                ['Case Information', key => ['case_number','original_case_date','legacy_entry_source','status'].includes(key)],
                ['Classification & Incident', key => key === 'case_classification' || key === 'custom_classification' || key.startsWith('incident_') || key === 'complaint_details'],
                ['Complainant Information', key => key.startsWith('complainant_')],
                ['Respondents', () => false],
                ['Witnesses', () => false],
                ['Hearings', key => key.startsWith('hearing_')],
                ['Evidence & Attachments', key => key.startsWith('evidence')],
                ['Outcome & Other Information', key => ['legacy_outcome','resolution_date','action_taken','remarks_notes'].includes(key)]
            ];
            const entries = {};
            new FormData(form).forEach((value, rawKey) => {
                const key = rawKey.replace(/\[\]$/, '');
                if (['csrf_token','legacy_action','complainant_course_year'].includes(key) || key.startsWith('has_') || (value instanceof File && !value.name) || String(value).trim() === '') return;
                const display = value instanceof File ? value.name : String(value);
                (entries[key] ||= []).push(display);
            });
            const pretty = key => ({status:'Historical Case Status',case_number:'Original Case Number',legacy_entry_source:'Source Document',complaint_details:'Case Description',legacy_outcome:'Case Outcome'}[key] || key.replaceAll('_',' ').replace(/\b\w/g,c=>c.toUpperCase()));
            return groups.map(([title, matches]) => {
                if (title === 'Respondents' || title === 'Witnesses') return reviewPeople(title, title === 'Respondents' ? 'respondent' : 'witness', escapeHtml);
                const rows = Object.entries(entries).filter(([key]) => matches(key));
                if (!rows.length) return '';
                return `<section class="review-group"><h3>${escapeHtml(title)}</h3><div class="review-group-grid">${rows.map(([key,values]) => `<div class="review-row"><strong>${escapeHtml(pretty(key))}</strong><span>${values.map(escapeHtml).join('<br>')}</span></div>`).join('')}</div></section>`;
            }).join('');
        }
        document.getElementById('backToEdit').addEventListener('click', () => { reviewModal.hidden = true; document.body.style.overflow = ''; });
        const confirmation = document.getElementById('reviewConfirmed');
        const finalSubmit = document.getElementById('finalSubmit');
        confirmation.addEventListener('change', () => finalSubmit.disabled = !confirmation.checked);
        finalSubmit.addEventListener('click', async () => {
            if (!confirmation.checked) return;
            if (submitCommitted) return;
            const options = { icon:'question', title:'Submit this migrated case?', text:'The record will be sent to the Head of SDRU for review.', showCancelButton:true, confirmButtonText:'Submit Migrated Case', cancelButtonText:'Continue Reviewing', reverseButtons:true, confirmButtonColor:'#1a8c2b' };
            const result = await (window.DARISAlert?.fire(options) || window.Swal.fire(options));
            if (!result.isConfirmed) return;
            submitCommitted = true;
            finalSubmit.disabled = true;
            document.getElementById('backToEdit').disabled = true;
            finalSubmit.innerHTML = '<span class="sicms-processing-spinner" aria-hidden="true"></span> Submitting...';
            window.DARISAlert?.processing('Submitting Migrated Case...');
            legacyForm.submit();
        });
    </script>
    @if ($errors)
    <script>window.addEventListener('DOMContentLoaded',()=>window.DARISAlert?.toast('error','Unable to Submit Migrated Case',{!! json_encode(implode(' ', array_map('strval', $errors)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},{timer:7000}));</script>
    @endif
</body>

</html>
