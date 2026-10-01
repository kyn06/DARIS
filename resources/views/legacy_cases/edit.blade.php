<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Migrated Case | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/cases.css') }}">
    <link rel="stylesheet" href="{{ asset('css/complaint-form.css') }}">
    <link rel="stylesheet" href="{{ asset('css/legacy_cases.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=7">
</head>

<body>
    <div class="dashboard-shell">
        @include('layouts.sidebar')
        <div class="case-shell app-content">
            @include('layouts.topbar', ['pageTitle' => 'Edit Migrated Case ' . $case['case_number']])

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

            @if (($case['migration_review_status'] ?? '') === 'Pending Review')
                <div class="alert alert-error">This migrated case is pending Head of SDRU review.</div>
            @elseif ($isReturnedRevision)
                <div class="alert alert-error">
                    <strong>Returned for Revision</strong>
                    @if ($revisionFeedback)
                        <div><strong>Information to revise:</strong> {{ implode(', ', $revisionFeedback['sections']) }}</div>
                        <div><strong>Head's instructions:</strong> {!! nl2br(h($revisionFeedback['instructions'])) !!}</div>
                    @endif
                    <div>Changes save automatically. Review and resubmit when the corrections are complete.</div>
                </div>
            @endif

            <form id="legacyEditForm" method="POST" action="{{ route('legacy_cases.index') }}" enctype="multipart/form-data" {!! $isReturnedRevision ? '' : 'data-sicms-validate' !!}>
                @darisCsrf
                <input type="hidden" name="legacy_action" value="update">
                <input type="hidden" name="complaint_id" value="{!! (int) $case['complaint_id'] !!}">

                <section class="form-section optional-ask-section">
                    <h2>Available Case Records</h2>
                    <p class="optional-hint">Select what this case has. Changing a section to "No" will remove its saved entries.</p>
                    <div class="optional-ask-grid">
                        <div class="optional-ask">
                            <span class="optional-ask-label">Does this case have a respondent?</span>
                            <label class="radio-inline"><input type="radio" name="has_respondents" value="no" {!! empty($respondents) ? 'checked' : '' !!}> No</label>
                            <label class="radio-inline"><input type="radio" name="has_respondents" value="yes" {!! !empty($respondents) ? 'checked' : '' !!}> Yes</label>
                        </div>
                        <div class="optional-ask">
                            <span class="optional-ask-label">Does this case have a witness?</span>
                            <label class="radio-inline"><input type="radio" name="has_witnesses" value="no" {!! empty($witnesses) ? 'checked' : '' !!}> No</label>
                            <label class="radio-inline"><input type="radio" name="has_witnesses" value="yes" {!! !empty($witnesses) ? 'checked' : '' !!}> Yes</label>
                        </div>
                        <div class="optional-ask">
                            <span class="optional-ask-label">Does this case have supporting evidence?</span>
                            <label class="radio-inline"><input type="radio" name="has_evidence" value="no" {!! empty($evidence) ? 'checked' : '' !!}> No</label>
                            <label class="radio-inline"><input type="radio" name="has_evidence" value="yes" {!! !empty($evidence) ? 'checked' : '' !!}> Yes</label>
                        </div>
                        <div class="optional-ask">
                            <span class="optional-ask-label">Does this case have hearing records?</span>
                            <label class="radio-inline"><input type="radio" name="has_hearings" value="no" {!! empty($hearings) ? 'checked' : '' !!}> No</label>
                            <label class="radio-inline"><input type="radio" name="has_hearings" value="yes" {!! !empty($hearings) ? 'checked' : '' !!}> Yes</label>
                        </div>
                    </div>
                </section>

                <section class="form-section">
                    <h2>Case Identification</h2>
                    <div class="form-grid">
                        <div class="field">
                            <label>Original Case Number <span class="required">*</span></label>
                            <input name="case_number" value="{!! val($case, $old, 'case_number') !!}" required maxlength="50">
                        </div>
                        <div class="field">
                            <label>Original Case Date <span class="optional">(optional)</span></label>
                            <input type="date" name="original_case_date" value="{!! val($case, $old, 'original_case_date') !!}">
                        </div>
                        <div class="field">
                            <label>Source Document</label>
                            <input name="legacy_entry_source" value="{!! val($case, $old, 'legacy_entry_source') !!}">
                        </div>
                        <div class="field">
                            <label>Case Classification <span class="required">*</span></label>
                            <select name="case_classification" id="caseClassification" required>
                                <option value="">Select Classification</option>
                                @foreach ($classifications as $classification)
                                    <option value="{{ $classification }}" {!! selected_if($classificationChoice, $classification) !!}>{{ $classification }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field" id="customClassificationField" {!! $classificationChoice === 'Other' ? '' : 'hidden' !!}>
                            <label>Specify Classification <span class="required">*</span></label>
                            <input name="custom_classification" id="customClassification" value="{{ $customClassificationValue }}" maxlength="150" {!! $classificationChoice === 'Other' ? 'required' : '' !!}>
                        </div>
                        <div class="field">
                            <label>Historical Case Status</label>
                            <select name="status">
                                @foreach ($statuses as $status)
                                    <option value="{{ $status }}" {!! selected_if($case['status'], $status) !!}>{{ $status }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label>Incident Date &amp; Time</label>
                            <input type="datetime-local" name="incident_datetime" value="{{ $case['incident_datetime'] }}">
                        </div>
                        <div class="field">
                            <label>Incident Location</label>
                            <input name="incident_location" value="{!! val($case, $old, 'incident_location') !!}">
                        </div>
                        <div class="field full">
                            <label>Case Description <span class="optional">(optional)</span></label>
                            <textarea name="complaint_details">{!! val($case, $old, 'complaint_details') !!}</textarea>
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
                        <div class="field">
                            <label>Complainant Name <span class="required">*</span></label>
                            <input name="complainant_name" value="{!! val($case, $old, 'complainant_name') !!}" required>
                        </div>
                        <div class="field">
                            <label>Gender</label>
                            <select name="complainant_gender">
                                <option value="">Select</option>
                                <option value="Male" {!! selected_if($case['complainant_gender'], 'Male') !!}>Male</option>
                                <option value="Female" {!! selected_if($case['complainant_gender'], 'Female') !!}>Female</option>
                            </select>
                        </div>
                        <div class="field"><label>Email</label><input name="complainant_email" value="{!! val($case, $old, 'complainant_email') !!}"></div>
                        <div class="field"><label>Contact Number</label><input name="complainant_contact" value="{!! val($case, $old, 'complainant_contact') !!}"></div>
                        <div class="field complainant-student"><label>Student Number</label><input name="complainant_student_no" value="{!! val($case, $old, 'complainant_student_no') !!}"></div>
                        <div class="field complainant-student">
                            <label>College</label>
                            <select name="complainant_college">
                                <option value="">Select College</option>
                                @foreach ($colleges as $college)
                                    <option value="{{ $college }}" {!! selected_if($case['complainant_college'], $college) !!}>{{ $college }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field complainant-student">
                            <label>Course</label>
                            <select name="complainant_course">
                                <option value="">Select Course</option>
                                @foreach (\App\Helpers\Courses::all() as $course)
                                    <option value="{{ $course }}" {!! selected_if($case['complainant_course'], $course) !!}>{{ $course }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field complainant-student">
                            <label>Section</label>
                            <select name="complainant_section">
                                <option value="">Select Section</option>
                                @foreach ($migratedSections as $year => $sections)
                                    <optgroup label="{{ $year }}">
                                        @foreach ($sections as $section)
                                            <option value="{{ $section }}" {!! selected_if($case['complainant_section'], $section) !!}>{{ $section }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            <input type="hidden" name="complainant_course_year" value="{!! val($case, $old, 'complainant_course_year') !!}">
                        </div>
                        <div class="field complainant-employee"><label>Employee Number</label><input name="complainant_employee_no" value="{!! val($case, $old, 'complainant_employee_no') !!}"></div>
                        <div class="field complainant-employee"><label>Department</label><input name="complainant_department" value="{!! val($case, $old, 'complainant_department') !!}"></div>
                        <div class="field complainant-employee"><label>Position</label><input name="complainant_position" value="{!! val($case, $old, 'complainant_position') !!}"></div>
                        <div class="field complainant-others"><label>Affiliation</label><input name="complainant_affiliation" value="{!! val($case, $old, 'complainant_affiliation') !!}"></div>
                        <div class="field complainant-others"><label>Purpose</label><input name="complainant_purpose" value="{!! val($case, $old, 'complainant_purpose') !!}"></div>
                        <div class="field complainant-individual"><label>Relationship</label><input name="complainant_relationship" value="{!! val($case, $old, 'complainant_relationship') !!}"></div>
                    </div>
                </section>

                <section class="form-section" data-has="has_respondents" hidden>
                    <h2>Respondents</h2>
                    <div id="respondentList">
                        @foreach ($respondents as $index => $respondent)
                            <div class="dynamic-item respondent-item">
                                <div class="form-grid">
                                    <div class="field">
                                        <label>Respondent Type <span class="required">*</span></label>
                                        <select name="respondent_type[]" required>
                                            <option value="Student" {!! selected_if($respondent['respondent_type'], 'Student') !!}>Student</option>
                                            <option value="Employee" {!! selected_if($respondent['respondent_type'], 'Employee') !!}>Employee</option>
                                            <option value="Private Individual" {!! selected_if($respondent['respondent_type'], 'Private Individual') !!}>Private Individual</option>
                                            <option value="Other" {!! selected_if($respondent['respondent_type'], 'Other') !!}>Other</option>
                                        </select>
                                    </div>
                                    <div class="field"><label>Full Name <span class="required">*</span></label><input name="respondent_name[]" value="{{ $respondent['full_name'] }}" required></div>
                                    <div class="field"><label>Gender</label><select name="respondent_gender[]"><option value="">Select Gender</option><option value="Male" {!! selected_if($respondent['gender'], 'Male') !!}>Male</option><option value="Female" {!! selected_if($respondent['gender'], 'Female') !!}>Female</option></select></div>
                                    <div class="field" data-types="Student"><label>Student No.</label><input name="respondent_student_no[]" value="{{ $respondent['student_no'] }}"></div>
                                    <div class="field" data-types="Student">
                                        <label>College</label>
                                        <select name="respondent_college[]">
                                            <option value="">Select College</option>
                                            @foreach ($colleges as $college)
                                                <option value="{{ $college }}" {!! selected_if($respondent['college'], $college) !!}>{{ $college }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="field" data-types="Student">
                                        <label>Course</label>
                                        <select name="respondent_course[]">
                                            <option value="">Select Course</option>
                                            @foreach (\App\Helpers\Courses::all() as $course)
                                                <option value="{{ $course }}" {!! selected_if(\App\Helpers\Courses::split($respondent['course_year'])['course'], $course) !!}>{{ $course }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="field" data-types="Student">
                                        <label>Section</label>
                                        <select name="respondent_section[]">
                                            <option value="">Select Section</option>
                                            @foreach ($migratedSections as $year => $sections)
                                                <optgroup label="{{ $year }}">
                                                    @foreach ($sections as $section)
                                                        <option value="{{ $section }}" {!! selected_if(\App\Helpers\Courses::split($respondent['course_year'])['section'], $section) !!}>{{ $section }}</option>
                                                    @endforeach
                                                </optgroup>
                                            @endforeach
                                        </select>
                                        <input type="hidden" name="respondent_course_year[]" value="{{ $respondent['course_year'] }}">
                                    </div>
                                    <div class="field" data-types="Employee"><label>Employee No.</label><input name="respondent_employee_no[]" value="{{ $respondent['employee_no'] }}"></div>
                                    <div class="field" data-types="Employee"><label>Department</label><input name="respondent_department[]" value="{{ $respondent['office_department'] }}"></div>
                                    <div class="field" data-types="Employee"><label>Position</label><input name="respondent_position[]" value="{{ $respondent['position'] }}"></div>
                                    <div class="field" data-types="Private Individual Other"><label>Affiliation</label><input name="respondent_affiliation[]" value="{{ $respondent['affiliation'] }}"></div>
                                    <div class="field"><label>Contact Info</label><input name="respondent_contact[]" value="{{ $respondent['contact_info'] }}"></div>
                                    <div class="field full"><label>Details</label><textarea name="respondent_details[]">{{ $respondent['details'] }}</textarea></div>
                                </div>
                                <button type="button" class="btn btn-danger btn-sm remove-item">Remove</button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-secondary add-respondent">Add Respondent</button>
                </section>

                <section class="form-section" data-has="has_witnesses" hidden>
                    <h2>Witnesses</h2>
                    <div id="witnessList">
                        @foreach ($witnesses as $index => $witness)
                            <div class="dynamic-item witness-item">
                                <div class="form-grid">
                                    <div class="field">
                                        <label>Person Type</label>
                                        <select name="witness_type[]">
                                            <option value="Student" {!! selected_if($witness['person_type'], 'Student') !!}>Student</option>
                                            <option value="Employee" {!! selected_if($witness['person_type'], 'Employee') !!}>Employee</option>
                                            <option value="Private Individual" {!! selected_if($witness['person_type'], 'Private Individual') !!}>Private Individual</option>
                                            <option value="Other" {!! selected_if($witness['person_type'], 'Other') !!}>Other</option>
                                        </select>
                                    </div>
                                    <div class="field"><label>Full Name</label><input name="witness_name[]" value="{{ $witness['full_name'] }}"></div>
                                    <div class="field"><label>Contact</label><input name="witness_contact[]" value="{{ $witness['contact_info'] }}"></div>
                                    <div class="field full"><label>Statement</label><textarea name="witness_statement[]">{{ $witness['statement'] }}</textarea></div>
                                </div>
                                <button type="button" class="btn btn-danger btn-sm remove-item">Remove</button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-secondary add-witness">Add Witness</button>
                </section>

                <section class="form-section" data-has="has_evidence" hidden>
                    <h2>Existing Evidence</h2>
                    <div class="evidence-manage-list">
                        @foreach ($evidence as $file)
                            <div class="evidence-manage-item">
                                <label>
                                    <input type="checkbox" name="remove_evidence[]" value="{!! (int) $file['evidence_id'] !!}">
                                    Remove
                                </label>
                                <span>{{ $file['original_filename'] }}</span>
                                <span class="muted">({{ ucfirst($file['doc_type'] ?: 'supporting') }})</span>
                            </div>
                        @endforeach
                        @if (empty($evidence))
                            <p class="muted">No existing evidence.</p>
                        @endif
                    </div>
                    <h2 style="margin-top:18px">Add New Evidence</h2>
                    <div id="newEvidenceList"></div>
                    <button type="button" class="btn btn-secondary" id="addEvidenceBtn">Add Evidence File</button>
                    <input type="file" name="evidence[]" id="evidenceInput" multiple accept=".pdf,.jpg,.jpeg,.png,.docx" data-sicms-size-mb="5" data-sicms-accept-ext="pdf,jpg,jpeg,png,docx" style="display:none">
                </section>

                <section class="form-section" data-has="has_hearings" hidden>
                    <h2>Hearings</h2>
                    <div id="hearingList">
                        @foreach ($hearings as $index => $hearing)
                            <div class="dynamic-item hearing-item">
                                <div class="form-grid">
                                    <div class="field"><label>Hearing Date</label><input type="datetime-local" name="hearing_datetime[]" value="{{ date('Y-m-d\TH:i', strtotime($hearing['hearing_datetime'])) }}"></div>
                                    <div class="field"><label>Venue</label><input name="hearing_venue[]" value="{{ $hearing['venue'] }}"></div>
                                    <div class="field">
                                        <label>Status</label>
                                        <select name="hearing_status[]">
                                            <option value="Scheduled" {!! selected_if($hearing['status'], 'Scheduled') !!}>Scheduled</option>
                                            <option value="Completed" {!! selected_if($hearing['status'], 'Completed') !!}>Completed</option>
                                            <option value="Cancelled" {!! selected_if($hearing['status'], 'Cancelled') !!}>Cancelled</option>
                                        </select>
                                    </div>
                                    <div class="field full"><label>Remarks</label><textarea name="hearing_remarks[]">{{ $hearing['remarks'] }}</textarea></div>
                                </div>
                                <button type="button" class="btn btn-danger btn-sm remove-item">Remove</button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-secondary add-hearing">Add Hearing</button>
                </section>

                <section class="form-section">
                    <h2>Outcome &amp; Resolution</h2>
                    <div class="form-grid">
                        <div class="field"><label>Legacy Outcome</label><input name="legacy_outcome" value="{!! val($case, $old, 'legacy_outcome') !!}"></div>
                        <div class="field"><label>Resolution Date</label><input type="date" name="resolution_date" value="{!! val($case, $old, 'resolution_date') !!}"></div>
                        <div class="field full"><label>Action Taken</label><textarea name="action_taken">{!! val($case, $old, 'action_taken') !!}</textarea></div>
                        <div class="field full"><label>Remarks / Notes</label><textarea name="remarks_notes">{!! val($case, $old, 'remarks_notes') !!}</textarea></div>
                        <div class="field full"><label>Update Remarks (recorded in timeline)</label><textarea name="update_remarks"></textarea></div>
                    </div>
                </section>

                <div class="form-actions">
                    <a class="btn btn-secondary" href="{{ route('legacy_cases.show') }}?id={!! (int) $case['complaint_id'] !!}">Cancel</a>
                    @if ($isReturnedRevision)<span id="revisionSaveStatus" class="muted" role="status">Changes save automatically.</span>@endif
                    <button class="btn btn-primary" type="submit" data-sicms-processing-label="Submitting Migrated Case..." data-sicms-processing-modal="true">{!! $isReturnedRevision ? 'Submit Migrated Case' : 'Save Changes' !!}</button>
                </div>
            </form>
            @if ($isReturnedRevision)
            <div id="revisionReviewModal" class="legacy-review" hidden role="dialog" aria-modal="true" aria-labelledby="revisionReviewTitle">
                <div class="legacy-review-card">
                    <div class="review-heading"><div><span class="review-kicker">Revision Final Check</span><h2 id="revisionReviewTitle">Review Migrated Case</h2><p>Confirm that the requested corrections are complete before resubmitting.</p></div></div>
                    <div id="revisionReviewContent" class="review-content"></div>
                    <label class="review-confirm"><input type="checkbox" id="revisionConfirmed"> I have reviewed the migrated case information and confirm that the encoded information accurately reflects the available legacy case records.</label>
                    <div class="form-actions"><button class="btn btn-secondary" type="button" id="revisionBack">Back to Edit</button><button class="btn btn-primary" type="button" id="revisionFinal" disabled>Submit Migrated Case</button></div>
                </div>
            </div>
            @endif
        </main>
        </div>
    </div>

    <script>
        const editCoursesByCollege = {!! json_encode(\App\Helpers\Courses::byCollege(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!};
        const editSectionsByYear = {!! json_encode($migratedSections, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!};
        const respondentList = document.getElementById('respondentList');
        const witnessList = document.getElementById('witnessList');
        const hearingList = document.getElementById('hearingList');

        const blankRespondent = () => {
            const div = document.createElement('div');
            div.className = 'dynamic-item respondent-item';
            div.innerHTML = `<div class="form-grid">
                <div class="field"><label>Respondent Type *</label><select name="respondent_type[]"><option value="">Select Type</option><option value="Student">Student</option><option value="Employee">Employee</option><option value="Private Individual">Private Individual</option><option value="Other">Other</option></select></div>
                <div class="field"><label>Full Name *</label><input name="respondent_name[]" required></div>
                <div class="field"><label>Gender</label><select name="respondent_gender[]"><option value="">Select Gender</option><option value="Male">Male</option><option value="Female">Female</option></select></div>
                <div class="field"><label>Contact</label><input name="respondent_contact[]"></div>
                <div class="field full"><label>Details</label><textarea name="respondent_details[]"></textarea></div>
            </div><button type="button" class="btn btn-danger btn-sm remove-item">Remove</button>`;
            div.querySelector('.remove-item').addEventListener('click', () => div.remove());
            return div;
        };

        const blankWitness = () => {
            const div = document.createElement('div');
            div.className = 'dynamic-item witness-item';
            div.innerHTML = `<div class="form-grid">
                <div class="field"><label>Person Type</label><select name="witness_type[]"><option value="Student">Student</option><option value="Employee">Employee</option><option value="Private Individual">Private Individual</option><option value="Other">Other</option></select></div>
                <div class="field"><label>Full Name</label><input name="witness_name[]"></div>
                <div class="field"><label>Contact</label><input name="witness_contact[]"></div>
                <div class="field full"><label>Statement</label><textarea name="witness_statement[]"></textarea></div>
            </div><button type="button" class="btn btn-danger btn-sm remove-item">Remove</button>`;
            div.querySelector('.remove-item').addEventListener('click', () => div.remove());
            return div;
        };

        const blankHearing = () => {
            const div = document.createElement('div');
            div.className = 'dynamic-item hearing-item';
            div.innerHTML = `<div class="form-grid">
                <div class="field"><label>Hearing Date</label><input type="datetime-local" name="hearing_datetime[]"></div>
                <div class="field"><label>Venue</label><input name="hearing_venue[]"></div>
                <div class="field"><label>Status</label><select name="hearing_status[]"><option value="Scheduled">Scheduled</option><option value="Completed">Completed</option><option value="Cancelled">Cancelled</option></select></div>
                <div class="field full"><label>Remarks</label><textarea name="hearing_remarks[]"></textarea></div>
            </div><button type="button" class="btn btn-danger btn-sm remove-item">Remove</button>`;
            div.querySelector('.remove-item').addEventListener('click', () => div.remove());
            return div;
        };

        document.querySelectorAll('.remove-item').forEach((btn) => btn.addEventListener('click', () => btn.closest('.dynamic-item').remove()));
        document.querySelector('.add-respondent').addEventListener('click', () => respondentList.appendChild(blankRespondent()));
        document.querySelector('.add-witness').addEventListener('click', () => witnessList.appendChild(blankWitness()));
        document.querySelector('.add-hearing').addEventListener('click', () => hearingList.appendChild(blankHearing()));

        const evidenceInput = document.getElementById('evidenceInput');
        const newEvidenceList = document.getElementById('newEvidenceList');
        document.getElementById('addEvidenceBtn').addEventListener('click', (e) => { e.preventDefault(); evidenceInput.click(); });
        evidenceInput.addEventListener('change', () => {
            newEvidenceList.replaceChildren();
            Array.from(evidenceInput.files).forEach((file, index) => {
                const row = document.createElement('div');
                row.className = 'evidence-manage-item';
                row.innerHTML = `<span>${file.name}</span>
                    <select name="evidence_doc_type[${index}]">
                        <option value="">Document type</option>
                        <option value="supporting">Supporting</option>
                        <option value="resolution">Resolution</option>
                    </select>`;
                newEvidenceList.appendChild(row);
            });
        });

        const complainantType = document.getElementById('complainantType');
        const applyComplainantType = () => {
            const type = complainantType.value;
            document.querySelectorAll('.complainant-student, .complainant-employee, .complainant-others, .complainant-individual').forEach((f) => {
                const show = f.classList.contains('complainant-' + type.toLowerCase());
                f.style.display = show ? '' : 'none';
                f.querySelectorAll('input, select, textarea').forEach((ctrl) => {
                    ctrl.disabled = !show;
                });
            });
        };
        complainantType.addEventListener('change', applyComplainantType);
        applyComplainantType();

        function editReplaceOptions(select, values, placeholder, selected = '') {
            select.replaceChildren(new Option(placeholder, ''));
            values.forEach(value => select.add(new Option(value, value, false, value === selected)));
            select.disabled = values.length === 0;
        }
        function editReplaceSections(select, selected = '') {
            select.replaceChildren(new Option('Select Section', ''));
            Object.entries(editSectionsByYear).forEach(([year, sections]) => {
                const group = document.createElement('optgroup');
                group.label = year;
                sections.forEach(value => group.appendChild(new Option(value, value, false, value === selected)));
                select.appendChild(group);
            });
            select.disabled = false;
        }
        function bindEditDependencies(scope) {
            const college = scope.querySelector('select[name="complainant_college"],select[name="respondent_college[]"],select[name="witness_college[]"]');
            const program = scope.querySelector('select[name="complainant_course"],select[name="respondent_course[]"],select[name="witness_course[]"]');
            const section = scope.querySelector('select[name="complainant_section"],select[name="respondent_section[]"],select[name="witness_section[]"]');
            if (!college || !program || !section || college.dataset.dependentBound) return;
            college.dataset.dependentBound = '1';
            const initialProgram = program.value, initialSection = section.value;
            const collegeChanged = (keep = false) => {
                editReplaceOptions(program, editCoursesByCollege[college.value] || [], 'Select Program', keep ? initialProgram : '');
                if (keep && initialProgram) editReplaceSections(section, initialSection); else editReplaceOptions(section, [], 'Select Section');
            };
            college.addEventListener('change', () => collegeChanged(false));
            program.addEventListener('change', () => program.value ? editReplaceSections(section) : editReplaceOptions(section, [], 'Select Section'));
            collegeChanged(true);
        }
        bindEditDependencies(document.getElementById('legacyEditForm'));
        document.querySelectorAll('#respondentList .dynamic-item,#witnessList .dynamic-item').forEach(bindEditDependencies);

        const classificationSelect = document.getElementById('caseClassification');
        const customClassificationField = document.getElementById('customClassificationField');
        const customClassificationInput = document.getElementById('customClassification');
        classificationSelect.addEventListener('change', () => {
            const isOther = classificationSelect.value === 'Other';
            customClassificationField.hidden = !isOther;
            customClassificationInput.required = isOther;
            if (!isOther) customClassificationInput.value = '';
        });

        function syncOptionalSections() {
            document.querySelectorAll('[data-has]').forEach((section) => {
                const key = section.dataset.has;
                const selected = document.querySelector(`input[name="${key}"]:checked`);
                section.hidden = !(selected && selected.value === 'yes');
            });
        }
        function sectionHasContent(key) {
            if (key === 'has_evidence') return document.querySelector('#newEvidenceList .evidence-manage-item') !== null
                || document.querySelector('[data-has="has_evidence"] input[type="checkbox"]') !== null;
            const section = document.querySelector(`[data-has="${key}"]`);
            return section ? section.querySelectorAll('.dynamic-item').length > 0 : false;
        }
        document.querySelectorAll('[name="has_respondents"],[name="has_witnesses"],[name="has_evidence"],[name="has_hearings"]')
            .forEach((radio) => radio.addEventListener('change', async (event) => {
                if (radio.value === 'no' && sectionHasContent(radio.name)) {
                    const ok = window.SICMSConfirm
                        ? await window.SICMSConfirm({
                            title: 'Remove saved entries?',
                            text: 'Switching this section to "No" will remove its saved entries when you save the case.',
                            confirmText: 'Yes, remove entries',
                            icon: 'warning'
                        })
                        : false;
                    if (!ok) {
                        document.querySelector(`input[name="${radio.name}"][value="yes"]`).checked = true;
                    }
                }
                syncOptionalSections();
            }));
        syncOptionalSections();

        @if ($isReturnedRevision)
        const revisionForm = document.getElementById('legacyEditForm');
        const revisionStatus = document.getElementById('revisionSaveStatus');
        let revisionDirty = false;
        let revisionSaving = false;
        let revisionSubmitting = false;
        let revisionTimer;
        async function saveRevision() {
            if (!revisionDirty || revisionSaving || revisionSubmitting) return;
            revisionSaving = true;
            revisionStatus.textContent = 'Saving...';
            const body = new FormData(revisionForm);
            body.set('legacy_action', 'autosave_revision');
            body.delete('evidence[]');
            try {
                const response = await fetch(revisionForm.action, {method:'POST', body, headers:{'X-Requested-With':'XMLHttpRequest'}});
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || 'Unable to save');
                revisionDirty = false;
                revisionStatus.textContent = 'Saved · Last saved: ' + new Date().toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'});
            } catch (error) {
                revisionStatus.textContent = error.message;
                revisionStatus.classList.add('is-error');
            } finally { revisionSaving = false; }
        }
        revisionForm.addEventListener('input', () => { revisionDirty = true; clearTimeout(revisionTimer); revisionTimer = setTimeout(saveRevision, 900); });
        revisionForm.addEventListener('change', () => { revisionDirty = true; clearTimeout(revisionTimer); revisionTimer = setTimeout(saveRevision, 900); });
        const revisionModal = document.getElementById('revisionReviewModal');
        const revisionReviewContent = document.getElementById('revisionReviewContent');
        let revisionFinalAllowed = false;
        function revisionEscape(value) { const node = document.createElement('div'); node.textContent = String(value); return node.innerHTML; }
        function buildRevisionReview(form) {
            const groups = [
                ['Case Information', key => ['case_number','original_case_date','legacy_entry_source','status'].includes(key)],
                ['Classification & Incident', key => key === 'case_classification' || key === 'custom_classification' || key.startsWith('incident_') || key === 'complaint_details'],
                ['Complainant Information', key => key.startsWith('complainant_')],
                ['Respondents', key => key.startsWith('respondent_')],
                ['Witnesses', key => key.startsWith('witness_')],
                ['Hearings', key => key.startsWith('hearing_')],
                ['Evidence & Attachments', key => key.startsWith('evidence') || key === 'remove_evidence'],
                ['Outcome & Other Information', key => ['legacy_outcome','resolution_date','action_taken','remarks_notes','update_remarks'].includes(key)]
            ];
            const entries = {};
            new FormData(form).forEach((value, rawKey) => {
                const key = rawKey.replace(/\[\]$/, '');
                if (['csrf_token','legacy_action','complaint_id','complainant_course_year'].includes(key) || key.startsWith('has_') || (value instanceof File && !value.name) || String(value).trim() === '') return;
                (entries[key] ||= []).push(value instanceof File ? value.name : String(value));
            });
            const pretty = key => ({status:'Historical Case Status',case_number:'Original Case Number',legacy_entry_source:'Source Document',complaint_details:'Case Description',legacy_outcome:'Case Outcome',remove_evidence:'Evidence Marked for Removal'}[key] || key.replaceAll('_',' ').replace(/\b\w/g,c=>c.toUpperCase()));
            return groups.map(([title,matches]) => {
                const rows = Object.entries(entries).filter(([key]) => matches(key));
                if (!rows.length) return '';
                return `<section class="review-group"><h3>${revisionEscape(title)}</h3><div class="review-group-grid">${rows.map(([key,values]) => `<div class="review-row"><strong>${revisionEscape(pretty(key))}</strong><span>${values.map(revisionEscape).join('<br>')}</span></div>`).join('')}</div></section>`;
            }).join('');
        }
        revisionForm.addEventListener('submit', async (event) => {
            if (revisionFinalAllowed) { revisionSubmitting = true; return; }
            event.preventDefault();
            if (!revisionForm.reportValidity()) return;
            await saveRevision();
            revisionReviewContent.innerHTML = buildRevisionReview(revisionForm);
            revisionModal.hidden = false;
            document.body.style.overflow = 'hidden';
        });
        document.getElementById('revisionBack').addEventListener('click', () => { revisionModal.hidden = true; document.body.style.overflow=''; });
        const revisionConfirmed = document.getElementById('revisionConfirmed');
        const revisionFinal = document.getElementById('revisionFinal');
        revisionConfirmed.addEventListener('change', () => revisionFinal.disabled = !revisionConfirmed.checked);
        revisionFinal.addEventListener('click', async () => {
            if (revisionSubmitting || !revisionConfirmed.checked) return;
            const options = { icon:'question', title:'Resubmit this migrated case?', text:'The revised record will be sent back to the Head of SDRU.', showCancelButton:true, confirmButtonText:'Submit Migrated Case', cancelButtonText:'Continue Reviewing', reverseButtons:true, confirmButtonColor:'#1a8c2b' };
            const result = await (window.DARISAlert?.fire(options) || window.Swal.fire(options));
            if (!result.isConfirmed) return;
            revisionFinalAllowed = true;
            revisionSubmitting = true;
            revisionFinal.disabled = true;
            document.getElementById('revisionBack').disabled = true;
            revisionFinal.innerHTML = '<span class="sicms-processing-spinner" aria-hidden="true"></span> Submitting...';
            window.DARISAlert?.processing('Submitting Migrated Case...');
            revisionForm.submit();
        });
        window.addEventListener('beforeunload', (event) => { if (!revisionSubmitting && (revisionDirty || revisionSaving)) { event.preventDefault(); event.returnValue=''; } });
        @endif
    </script>
    @if ($errors)
    <script>window.addEventListener('DOMContentLoaded',()=>window.DARISAlert?.toast('error','Unable to Submit Migrated Case',{!! json_encode(implode(' ', array_map('strval', $errors)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},{timer:7000}));</script>
    @endif
</body>

</html>
