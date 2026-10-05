<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Complaint | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <style>
        body {
            align-items: stretch;
            justify-content: flex-start;
            background: var(--bg-page, #f5f7f4);
            color: var(--text-primary, #172017);
            padding: 0;
        }

        .complaint-page {
            width: 100%;
            min-height: 100vh;
        }

        .complaint-header {
            background: var(--bg-sidebar, #123c1b);
            color: #fff;
            padding: 22px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .complaint-header h1 {
            font-size: 24px;
            margin-bottom: 4px;
        }

        .complaint-header p {
            font-size: 13px;
            color: rgba(255,255,255,0.8);
        }

        .header-actions {
            display: flex;
            gap: 10px;
        }

        .header-actions a,
        .btn-secondary,
        .btn-add,
        .btn-remove {
            border: 0;
            border-radius: 8px;
            cursor: pointer;
            font-family: inherit;
            font-size: 14px;
            text-decoration: none;
        }

        .header-actions a,
        .btn-secondary {
            color: var(--text-secondary, #123c1b);
            background: var(--surface-primary, #fff);
            padding: 10px 14px;
        }

        .complaint-wrap {
            max-width: 100%;
            margin: 0 auto;
            padding: 24px;
        }

        .alert {
            border-radius: 8px;
            padding: 14px 16px;
            margin-bottom: 18px;
            font-size: 14px;
        }

        .alert-error {
            border: 1px solid rgba(180, 35, 24, 0.5);
            background: var(--status-danger-bg, #fff5f5);
            color: var(--status-danger-text, #b42318);
        }

        .alert-success {
            border: 1px solid rgba(26, 157, 0, 0.35);
            background: rgba(26, 157, 0, 0.08);
            color: var(--status-success-text, #137500);
        }

        .complaint-form {
            display: flex;
            flex-direction: column;
            gap: 18px;
            max-width: 100%;
        }

        .form-section {
            background: var(--surface-primary, #fff);
            border: 1px solid var(--border-primary, #dce5da);
            border-radius: 8px;
            padding: 20px;
        }

        .form-section h2 {
            font-size: 18px;
            color: var(--text-primary, #172017);
            margin-bottom: 16px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .field.full {
            grid-column: 1 / -1;
        }

        [data-complainant-types][hidden],
        [data-respondent-types][hidden],
        [data-witness-types][hidden],
        #evidenceUploadField[hidden] { display: none !important; }

        label {
            font-size: 13px;
            color: var(--text-muted, #536052);
            font-weight: 500;
        }

        input,
        select,
        textarea {
            width: 100%;
            border: 1px solid var(--input-border, #b9c7b7);
            border-radius: 8px;
            padding: 11px 12px;
            font-family: inherit;
            font-size: 14px;
            color: var(--text-primary, #172017);
            background: var(--input-bg, #fff);
        }

        textarea {
            min-height: 120px;
            resize: vertical;
        }

        .dynamic-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .unknown-toggle {
            align-items: center;
            color: var(--text-muted, #4a5544);
            cursor: pointer;
            display: flex;
            font-size: 13px;
            gap: 8px;
            margin: 6px 0 2px;
        }

        .unknown-toggle input {
            accent-color: var(--accent, #1f6f43);
            height: 16px;
            width: 16px;
        }

        .unknown-toggle span {
            user-select: none;
        }

        .required-note {
            color: var(--warning, #8a6d3b);
            font-size: 12px;
        }

        .unknown-notice {
            background: var(--surface-secondary, #f7faf6);
            border: 1px dashed var(--input-border, #b9c7b7);
            border-radius: 8px;
            color: var(--text-muted, #536052);
            font-size: 13px;
            margin: 10px 0 2px;
            padding: 10px 12px;
        }

        .dynamic-item {
            border: 1px solid var(--border-primary, #dce5da);
            border-radius: 8px;
            padding: 14px;
            background: var(--surface-secondary, #fbfdfb);
        }

        .dynamic-actions,
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 14px;
        }

        .btn-add {
            background: rgba(26, 157, 0, 0.08);
            color: var(--text-secondary, #123c1b);
            padding: 10px 14px;
        }

        .btn-remove {
            background: var(--status-danger-bg, #fff5f5);
            color: var(--status-danger-text, #b42318);
            padding: 9px 12px;
        }

        .btn-submit {
            background: var(--accent, #1A9D00);
            color: #fff;
            border: 0;
            border-radius: 8px;
            cursor: pointer;
            font-family: inherit;
            font-size: 15px;
            font-weight: 600;
            padding: 12px 20px;
        }

        .file-note {
            color: var(--text-muted, #536052);
            font-size: 12px;
            margin-top: 6px;
        }

        .radio-group {
            display: flex;
            gap: 18px;
        }

        .radio-item {
            align-items: center;
            display: inline-flex;
            gap: 7px;
            font-size: 14px;
        }

        .radio-item input {
            accent-color: var(--accent, #1f6f43);
            height: 16px;
            width: 16px;
        }

        @media (max-width: 760px) {
            .complaint-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }
        }
        .draft-toolbar { align-items:center; background:var(--surface-secondary, #f7faf6); border:1px solid var(--border-primary, #dce7d9); border-radius:8px; display:flex; flex-wrap:wrap; gap:10px; justify-content:space-between; margin-bottom:14px; padding:10px 12px; }
        .draft-status { color:var(--text-muted, #617060); font-size:12px; }
        .draft-status.is-error { color:var(--status-danger-text, #a92c23); }
        .draft-evidence-note { color:var(--text-muted, #657064); font-size:12px; margin:7px 0 0; }
        .profile-locked-note p { background: var(--surface-inset, #eef6ee); border: 1px solid var(--border-primary, #d7e5d3); border-radius: 8px; color: var(--text-secondary, #2f4a2c); font-size: 13px; line-height: 1.5; margin: 0; padding: 9px 12px; }
        .profile-locked-note a { color: var(--accent, #146d20); font-weight: 700; white-space: nowrap; }
        .profile-locked-note .profile-locked-missing { background: var(--status-warning-bg, #fff4d6); border-color: var(--status-warning-border, #f0d48a); color: var(--status-warning-text, #8a5a00); margin-top: 8px; }
        .field.is-profile-locked input, .field.is-profile-locked select { background: var(--surface-secondary, #f3f6f2) !important; color: var(--text-secondary, #2f4a2c) !important; cursor: not-allowed; }
    </style>
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=10">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261006a">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/complaint-form.css') }}?v=4">
    <link rel="stylesheet" href="{{ asset('css/person-fields.css') }}?v=1">
    <script>window.DARIS_PROGRAMS_BY_COLLEGE = {!! json_encode(\App\Helpers\Courses::byCollege(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};</script>
    <script src="{{ asset('js/person-fields.js') }}?v=2"></script>

    <style>
        .submission-modal-backdrop { position: fixed; inset: 0; z-index: 9999; display: none; align-items: center; justify-content: center; padding: 20px; background: rgba(3,9,5,.72); backdrop-filter: blur(3px); }
        .submission-modal-backdrop.show { display: flex; }
        .submission-modal { position: relative; width: min(460px,100%); background: var(--surface-elevated); border: 1px solid var(--border-primary); border-radius: 18px; color: var(--text-primary); padding: 34px 30px 28px; text-align: center; box-shadow: 0 24px 70px rgba(0,0,0,.28); animation: submissionPop .18s ease-out; }
        @keyframes submissionPop { from { opacity: 0; transform: translateY(10px) scale(.97); } to { opacity: 1; transform: none; } }
        .submission-modal-close { position: absolute; top: 10px; right: 14px; border: 0; border-radius: 8px; background: transparent; font-size: 28px; color: var(--text-muted); cursor: pointer; }
        .submission-modal-close:hover, .submission-modal-close:focus-visible { background: var(--surface-accent); color: var(--danger); outline: 2px solid var(--accent); outline-offset: 2px; }
        .submission-modal-icon { width: 64px; height: 64px; margin: 0 auto 16px; border-radius: 50%; display: grid; place-items: center; background: var(--status-success-bg, var(--surface-accent)); color: var(--status-success-text, var(--success)); font-size: 30px; }
        .submission-modal.error .submission-modal-icon { background: var(--status-danger-bg, color-mix(in srgb, var(--danger) 12%, var(--surface-primary))); color: var(--status-danger-text, var(--danger)); }
        .submission-modal h2 { margin: 0 0 9px; color: var(--text-primary); font-size: 22px; }
        .submission-modal p { margin: 0 auto; max-width: 380px; color: var(--text-muted); line-height: 1.6; font-size: 14px; white-space: pre-line; }
        .submission-case-number { margin: 18px auto 0; width: fit-content; padding: 9px 14px; border: 1px solid var(--border-primary); border-radius: 9px; background: var(--surface-soft); color: var(--text-primary); font-weight: 700; }
        .submission-modal-actions { display: flex; gap: 10px; justify-content: center; margin-top: 22px; flex-wrap: wrap; }
        .submission-modal-actions .btn { min-width: 120px; }
        html[data-theme="dark"] .submission-modal p { color: var(--text-muted) !important; }
    </style>
</head>

<body>
    <div class="dashboard-shell">
        @include('layouts.sidebar')
        <div class="complaint-page app-content">
        <div class="submission-modal-backdrop" id="submissionModal" aria-hidden="true">
            <div class="submission-modal" role="dialog" aria-modal="true" aria-labelledby="submissionModalTitle">
                <button type="button" class="submission-modal-close" id="submissionModalClose" aria-label="Close">&times;</button>
                <div class="submission-modal-icon" id="submissionModalIcon"><i class="bi bi-check-lg"></i></div>
                <h2 id="submissionModalTitle">Complaint Submitted Successfully</h2>
                <p id="submissionModalMessage">Your complaint has been successfully submitted to SDRU. You can track its status through Complaint Cases.</p>
                <div class="submission-case-number" id="submissionCaseNumber" hidden></div>
                <div class="submission-modal-actions">
                    <button type="button" class="btn btn-primary" id="submissionModalOkay">Okay</button>
                    <a class="btn btn-primary" id="submissionTrack" href="{{ route('complaints.my_cases') }}" hidden>Track My Cases</a>
                    <a class="btn btn-secondary" id="submissionDashboard" href="{{ route('dashboard') }}" hidden>Back to Dashboard</a>
                </div>
            </div>
        </div>

            @include('layouts.topbar', ['pageTitle' => 'Submit Complaint'])

        <main class="complaint-wrap complaint-submission-page">
            @if (!empty($errors))
                <div class="alert alert-error">
                    @foreach ($errors as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            @if ($success)
                <section class="submission-success" aria-live="polite">
                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    <div><h2>Complaint Submitted Successfully</h2><p>Your complaint has been successfully submitted to SDRU. You can track its status through Complaint Cases.</p><div class="success-meta"><span>Case Number <strong>{{ $successCaseNumber }}</strong></span><span>Current Status <strong>{{ \App\Models\CaseRecord::LABEL_COMPLAINANT_SUBMITTED }}</strong></span></div><a class="btn btn-primary" href="{{ route('complaints.my_cases') }}"><i class="bi bi-folder-check"></i> Track My Cases</a></div>
                </section>
            @endif

            <form class="complaint-form" id="complaintForm" action="{{ route('complaints.create') }}" method="POST" enctype="multipart/form-data" data-sicms-validate data-no-ajax="true" novalidate>
                {!! \App\Helpers\Security::csrfField() !!}
                <input type="hidden" name="submission_token" value="{{ $submissionToken }}">
                <div class="draft-toolbar">
                    <span class="draft-status" id="complaintDraftStatus" role="status" aria-live="polite">{!! $restoringDraft ? 'Draft restored. Changes will save automatically.' : 'Draft not saved yet.' !!}</span>
                    <button type="button" class="btn btn-secondary" id="saveComplaintDraft"><i class="bi bi-save"></i> Save as Draft</button>
                </div>
                <section class="form-section" id="complainantSection">
                    <div class="complaint-section-heading"><span><i class="bi bi-person-badge"></i></span><div><h2>Complainant Information</h2><p id="complainantHelp">Student or private-individual details</p></div></div>
                    <div class="form-grid">
                        <div class="field full">
                            <label for="complainant_type">Complainant Type <span class="required">*</span></label>
                            <select id="complainant_type" name="complainant_type" required>
                                <option value="">Select Complainant Type</option>
                                <option value="Student" {!! $complainantType === 'Student' ? 'selected' : '' !!}>Student</option>
                                <option value="Employee" {!! $complainantType === 'Employee' ? 'selected' : '' !!}>Employee</option>
                                <option value="Private Individual" {!! $complainantType === 'Private Individual' ? 'selected' : '' !!}>Private Individual</option>
                                <option value="Others" {!! $complainantType === 'Others' ? 'selected' : '' !!}>Others</option>
                            </select>
                            {!! field_error_html($fieldErrors, 'complainant_type') !!}
                        </div>
                        <div class="field full profile-locked-note" data-complainant-types="Student" {!! type_field_hidden('Student', $complainantType) !!}>
                            <p><i class="bi bi-info-circle" aria-hidden="true"></i> Your details below come from your Settings and cannot be changed on this form.
                                If anything is wrong or missing, <a href="{{ route('settings.index') }}" data-settings-link><i class="bi bi-pencil-square" aria-hidden="true"></i> Update in Settings</a>.
                                Your draft is kept, and this form shows your updated details when you come back.</p>
                            @if (!empty($studentProfile['missing']))
                                <p class="profile-locked-missing" role="alert"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> Missing in Settings: {{ implode(', ', $studentProfile['missing']) }}.</p>
                            @endif
                        </div>
                            <x-forms.other-specify class="full" data-complainant-types="Others" name="complainant_type_other" label="Complainant Type" input-id="complainant_type_other"
                                :value="$old['complainant_type_other'] ?? ''" :shown="$complainantType === 'Others'" placeholder="e.g. Alumni association officer, contractor, visiting researcher" />
                            {!! field_error_html($fieldErrors, 'complainant_type_other') !!}
                        <div class="field">
                            <label for="complainant_name">Full Name <span class="required">*</span></label>
                            <input id="complainant_name" name="complainant_name" value="{{ $complainantName }}" required>
                            {!! field_error_html($fieldErrors, 'complainant_name') !!}
                        </div>
                        <div class="field">
                            <label for="complainant_gender">Sex</label>
                            <x-forms.sex-select id="complainant_gender" name="complainant_gender" :value="\App\Helpers\Sex::normalize($complainantGender)" />
                            {!! field_error_html($fieldErrors, 'complainant_gender') !!}
                        </div>
                        <div class="field">
                            <label for="complainant_age">Age <span class="required">*</span></label>
                            <input id="complainant_age" name="complainant_age" type="number" min="1" max="120" value="{{ $complainantAge }}" required>
                            {!! field_error_html($fieldErrors, 'complainant_age') !!}
                        </div>
                        <div class="field" data-complainant-types="Student" {!! type_field_hidden('Student', $complainantType) !!}>
                            <label for="complainant_student_no">Student Number <span class="required">*</span></label>
                            <input id="complainant_student_no" name="complainant_student_no" value="{{ $complainantStudentNo }}" required {!! type_field_disabled('Student', $complainantType) !!}>
                            {!! field_error_html($fieldErrors, 'complainant_student_no') !!}
                        </div>
                        <div class="field">
                            <label for="complainant_email">Email <span class="required">*</span></label>
                            <input id="complainant_email" type="email" name="complainant_email" value="{{ $old['complainant_email'] ?? $user['email'] }}" required>
                            {!! field_error_html($fieldErrors, 'complainant_email') !!}
                        </div>
                        <div class="field">
                            <label for="complainant_contact">Contact Number <span class="required">*</span></label>
                            <input id="complainant_contact" name="complainant_contact" value="{{ $complainantContact }}" required data-sicms-phone>
                            {!! field_error_html($fieldErrors, 'complainant_contact') !!}
                        </div>
                        <div class="field" data-complainant-types="Student" {!! type_field_hidden('Student', $complainantType) !!}>
                            <label for="complainant_college">College <span class="required">*</span></label>
                            <select id="complainant_college" name="complainant_college" required {!! type_field_disabled('Student', $complainantType) !!}>
                                <option value="">Select College</option>
                                @foreach (\App\Helpers\Colleges::all() as $college)
                                    <option value="{{ $college }}" {!! $complainantCollege === $college ? 'selected' : '' !!}>{{ $college }}</option>
                                @endforeach
                            </select>
                            {!! field_error_html($fieldErrors, 'complainant_college') !!}
                        </div>
                        <div class="field" data-complainant-types="Student" {!! type_field_hidden('Student', $complainantType) !!}>
                            <label for="complainant_course">Course/Program <span class="required">*</span></label>
                            <select id="complainant_course" name="complainant_course" required {!! type_field_disabled('Student', $complainantType) !!} {!! $complainantCollege === '' ? 'disabled' : '' !!}>
                                <option value="">{!! $complainantCollege === '' ? 'Select a college first' : 'Select Course/Program' !!}</option>
                                @foreach (\App\Helpers\Courses::forCollege($complainantCollege) as $course)
                                    <option value="{{ $course }}" {!! $complainantCourse === $course ? 'selected' : '' !!}>{{ $course }}</option>
                                @endforeach
                            </select>
                            {!! field_error_html($fieldErrors, 'complainant_course') !!}
                        </div>
                        <div class="field" data-complainant-types="Student" {!! type_field_hidden('Student', $complainantType) !!}>
                            <label for="complainant_section">Year &amp; Section <span class="required">*</span></label>
                            <x-forms.year-section-input id="complainant_section" name="complainant_section" :value="$complainantSection" :required="true" :disabled="!type_visible('Student', $complainantType)" />
                            {!! field_error_html($fieldErrors, 'complainant_section') !!}
                        </div>
                        <div class="field" data-complainant-types="Private Individual" {!! type_field_hidden('Private Individual', $complainantType) !!}>
                            <label for="complainant_relationship">Relationship to CLSU <span class="optional">(Optional)</span></label>
                            <select id="complainant_relationship" name="complainant_relationship" {!! type_field_disabled('Private Individual', $complainantType) !!}>
                                <option value="">Select Relationship</option>
                                @foreach (['Parent', 'Guardian', 'Visitor', 'Alumni', 'Community Member', 'Other'] as $relationship)
                                    <option value="{{ $relationship }}" {!! (($old['complainant_relationship'] ?? '') === $relationship) ? 'selected' : '' !!}>{{ $relationship }}</option>
                                @endforeach
                            </select>
                            {!! field_error_html($fieldErrors, 'complainant_relationship') !!}
                        </div>
                            <x-forms.other-specify for="#complainant_relationship" values="Other" name="complainant_relationship_other" label="Relationship to CLSU" input-id="complainant_relationship_other"
                                :value="$old['complainant_relationship_other'] ?? ''" :shown="$complainantType === 'Private Individual' && ($old['complainant_relationship'] ?? '') === 'Other'" placeholder="e.g. Neighbor of the university, former employee" />
                            {!! field_error_html($fieldErrors, 'complainant_relationship_other') !!}
                        <div class="field" data-complainant-types="Employee" {!! type_field_hidden('Employee', $complainantType) !!}>
                            <label for="complainant_employee_no">Employee Number <span class="required">*</span></label>
                            <input id="complainant_employee_no" name="complainant_employee_no" value="{!! old_value($old, 'complainant_employee_no') !!}" required {!! type_field_disabled('Employee', $complainantType) !!}>
                            {!! field_error_html($fieldErrors, 'complainant_employee_no') !!}
                        </div>
                        <div class="field" data-complainant-types="Employee" {!! type_field_hidden('Employee', $complainantType) !!}>
                            <label for="complainant_department">College / Office / Department <span class="required">*</span></label>
                            <input id="complainant_department" name="complainant_department" value="{!! old_value($old, 'complainant_department') !!}" required {!! type_field_disabled('Employee', $complainantType) !!}>
                            {!! field_error_html($fieldErrors, 'complainant_department') !!}
                        </div>
                        <div class="field" data-complainant-types="Employee" {!! type_field_hidden('Employee', $complainantType) !!}>
                            <label for="complainant_position">Position <span class="required">*</span></label>
                            <input id="complainant_position" name="complainant_position" value="{!! old_value($old, 'complainant_position') !!}" required {!! type_field_disabled('Employee', $complainantType) !!}>
                            {!! field_error_html($fieldErrors, 'complainant_position') !!}
                        </div>
                        <div class="field" data-complainant-types="Others" {!! type_field_hidden('Others', $complainantType) !!}>
                            <label for="complainant_affiliation">Affiliation / Organization <span class="optional">(Optional)</span></label>
                            <input id="complainant_affiliation" name="complainant_affiliation" value="{!! old_value($old, 'complainant_affiliation') !!}" {!! type_field_disabled('Others', $complainantType) !!}>
                        </div>
                        <div class="field" data-complainant-types="Others" {!! type_field_hidden('Others', $complainantType) !!}>
                            <label for="complainant_purpose">Relationship or Purpose <span class="optional">(Optional)</span></label>
                            <input id="complainant_purpose" name="complainant_purpose" value="{!! old_value($old, 'complainant_purpose') !!}" {!! type_field_disabled('Others', $complainantType) !!}>
                        </div>
                    </div>
                </section>

                <section class="form-section" id="complaintInformationSection">
                    <div class="complaint-section-heading"><span><i class="bi bi-file-earmark-text"></i></span><div><h2>Complaint Information</h2><p>Incident and complaint details</p></div></div>
                    <div class="form-grid">
                        <div class="field">
                            <label for="incident_date">Date of Incident <span class="required">*</span></label>
                            <input id="incident_date" type="date" value="{!! $oldIncident ? h(date('Y-m-d', $oldIncident)) : '' !!}" required max="{{ date('Y-m-d') }}" data-sicms-future="0">
                            {!! field_error_html($fieldErrors, 'incident_datetime') !!}
                        </div>
                        <div class="field">
                            <label for="incident_time">Time of Incident <span class="required">*</span></label>
                            <input id="incident_time" type="time" value="{!! $oldIncident ? h(date('H:i', $oldIncident)) : '' !!}" required>
                            <input id="incident_datetime" type="hidden" name="incident_datetime" value="{!! old_value($old, 'incident_datetime') !!}">
                        </div>
                        <div class="field full">
                            <label for="incident_location">Incident Location <span class="required">*</span></label>
                            <input id="incident_location" name="incident_location" value="{!! old_value($old, 'incident_location') !!}" placeholder="Example: College of Engineering, 2nd Floor, Room 204 / Near the Carabao Gate" required>
                            {!! field_error_html($fieldErrors, 'incident_location') !!}
                        </div>
                        <div class="field full">
                            <label for="complaint_details">Complaint Details <span class="required">*</span></label>
                            <textarea id="complaint_details" name="complaint_details" maxlength="5000" aria-describedby="complaintCounter" placeholder="Explain how the incident started, what happened during the incident, who was involved, and how the incident ended." required>{!! old_value($old, 'complaint_details') !!}</textarea>
                            {!! field_error_html($fieldErrors, 'complaint_details') !!}
                            <div class="character-counter" id="complaintCounter"><span id="complaintCharacterCount">0</span> / 5000 characters</div>
                        </div>
                    </div>
                </section>

                <section class="form-section" id="respondentSection">
                    <div class="complaint-section-heading"><span><i class="bi bi-people"></i></span><div><h2>Respondent Information</h2><p class="required-note">At least one respondent &mdash; known or unknown</p></div></div>
                    @include('complaints.partials.people-respondents', ['old' => $old])
                </section>

                <section class="form-section" id="witnessSection">
                    <div class="complaint-section-heading"><span><i class="bi bi-person-lines-fill"></i></span><div><h2>Witness Information</h2><p class="required-note">Choose No Witness, Known Witness or Unknown Witness</p></div></div>
                    @include('complaints.partials.people-witnesses', ['old' => $old])
                </section>

                <section class="form-section">
                    <div class="complaint-section-heading"><span><i class="bi bi-paperclip"></i></span><div><h2>Supporting Evidence</h2><p>Optional. Photos, documents, screenshots, or links to evidence posted online</p></div></div>
                    <div class="field">
                        <label>Do you have supporting evidence to submit?</label>
                        <div class="radio-group">
                            <label class="radio-item"><input type="radio" name="has_evidence" value="yes" required {!! ($old['has_evidence'] ?? '') === 'yes' ? 'checked' : '' !!}> Yes</label>
                            <label class="radio-item"><input type="radio" name="has_evidence" value="no" {!! ($old['has_evidence'] ?? '') === 'no' ? 'checked' : '' !!}> No</label>
                        </div>
                    </div>
                    <div id="evidenceUploadField" hidden>
                        <x-forms.evidence-field label="Evidence Files" :links="$old['evidence_links'] ?? []" :disabled="true"
                            help=""/>
                        <p class="draft-evidence-note"><i class="bi bi-info-circle"></i> Selected files are not included in auto-save (links are). Please attach files again before submitting.</p>
                    </div>
                </section>

                <div class="complaint-validation-notice" id="complaintValidationNotice" role="alert" hidden>Please complete the required fields before reviewing your complaint.</div>
                <div class="form-actions">
                    <div class="submission-progress hidden" id="submissionProgress"><span></span> Submitting Complaint...</div>
                    <button type="submit" class="btn-submit" id="reviewButton"><i class="bi bi-send-check"></i> Submit Complaint</button>
                    <a class="btn-secondary" href="{{ route('dashboard') }}"><i class="bi bi-x"></i> Cancel</a>
                </div>
            </form>

            <dialog class="review-dialog review-complaint-modal" id="reviewDialog" aria-labelledby="reviewTitle">
                <div class="review-dialog-header"><div><h2 id="reviewTitle">Review Complaint</h2><p>Carefully verify each section before submitting your complaint to SDRU.</p></div><button type="button" class="dialog-close" id="closeReview" aria-label="Close review"><i class="bi bi-x-lg"></i></button></div>
                <div class="review-content" id="reviewContent"></div>
                <div class="review-confirmation">
                    <label class="certification"><input id="certification" type="checkbox"> <span>I have reviewed my complaint and confirm that the information and evidence provided are complete and accurate.</span></label>
                </div>
                <div class="review-actions"><button class="btn btn-primary" id="confirmSubmit" type="button" disabled><i class="bi bi-send-check"></i> Submit Complaint</button><button class="btn btn-secondary" id="editComplaint" type="button">Continue Editing</button></div>
            </dialog>
        </main>
        </div>

        @php
$profileGateMode = 'auto';
        $blurTarget = '.complaint-page.app-content';
        $profileGateSettingsUrl = route('settings.index');
@endphp
@include('layouts.profile-gate')
    </div>

    <script>
        const complaintForm = document.getElementById('complaintForm');
        complaintForm.insertBefore(document.getElementById('complaintInformationSection'), document.getElementById('complainantSection'));
        const complaintDetails = document.getElementById('complaint_details');
        const complaintCharacterCount = document.getElementById('complaintCharacterCount');
        const incidentDate = document.getElementById('incident_date');
        const incidentTime = document.getElementById('incident_time');
        const incidentDatetime = document.getElementById('incident_datetime');
        const evidenceField = document.querySelector('#evidenceUploadField [data-evidence-field]');
        const reviewDialog = document.getElementById('reviewDialog');
        const reviewContent = document.getElementById('reviewContent');
        const certification = document.getElementById('certification');
        const confirmSubmit = document.getElementById('confirmSubmit');
        const reviewButton = document.getElementById('reviewButton');
        const complaintValidationNotice = document.getElementById('complaintValidationNotice');
        const complaintDraftStatus = document.getElementById('complaintDraftStatus');
        const saveComplaintDraftButton = document.getElementById('saveComplaintDraft');
        let complaintDraftVersion = {{ (int) ($complaintDraft['version'] ?? 0) }};
        let complaintDraftDirty = false;
        let complaintDraftSaving = false;
        let complaintDraftPending = false;
        let complaintDraftTimer = null;
        let complaintFinalizing = false;

        function complaintDraftPayload() {
            const payload = {};
            Array.from(complaintForm.elements).forEach(control => {
                if (!control.name || control.disabled || control.type === 'file' || ['csrf_token', 'submission_token'].includes(control.name) || control.id === 'certification') return;
                if ((control.type === 'checkbox' || control.type === 'radio') && !control.checked) return;
                const keyed = control.name.match(/^([^\[\]]+)\[([^\[\]]*)\]$/);
                if (!keyed) {
                    payload[control.name] = control.value;
                } else if (keyed[2] === '') {
                    if (!Array.isArray(payload[keyed[1]])) payload[keyed[1]] = [];
                    payload[keyed[1]].push(control.value);
                } else {
                    if (!payload[keyed[1]] || Array.isArray(payload[keyed[1]])) payload[keyed[1]] = {};
                    payload[keyed[1]][keyed[2]] = control.value;
                }
            });
            return payload;
        }

        function setComplaintDraftStatus(message, isError = false) {
            complaintDraftStatus.textContent = message;
            complaintDraftStatus.classList.toggle('is-error', isError);
        }

        async function saveComplaintDraft(manual = false) {
            clearTimeout(complaintDraftTimer);
            if (complaintFinalizing || (!complaintDraftDirty && !manual)) return;
            if (complaintDraftSaving) { complaintDraftPending = true; return; }
            complaintDraftSaving = true;
            saveComplaintDraftButton.disabled = true;
            setComplaintDraftStatus('Saving draft…');
            const body = new FormData();
            body.set('csrf_token', complaintForm.elements.csrf_token.value);
            body.set('submission_token', complaintForm.elements.submission_token.value);
            body.set('draft_action', 'save');
            body.set('version', String(complaintDraftVersion));
            body.set('payload', JSON.stringify(complaintDraftPayload()));
            try {
                const response = await fetch({!! json_encode(route('complaints.draft')) !!}, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || 'Draft could not be saved.');
                complaintDraftVersion = result.version;
                complaintDraftDirty = false;
                setComplaintDraftStatus('Draft saved ' + new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }) + '.');
            } catch (error) {
                setComplaintDraftStatus(error.message || 'Draft could not be saved. Your changes remain on this page.', true);
            } finally {
                complaintDraftSaving = false;
                saveComplaintDraftButton.disabled = false;
                if (complaintDraftPending) { complaintDraftPending = false; complaintDraftDirty = true; saveComplaintDraft(); }
            }
        }

        function queueComplaintDraft() {
            if (complaintFinalizing) return;
            complaintDraftDirty = true;
            if (complaintDraftSaving) complaintDraftPending = true;
            setComplaintDraftStatus('Unsaved changes');
            clearTimeout(complaintDraftTimer);
            complaintDraftTimer = setTimeout(() => saveComplaintDraft(false), 4000);
        }

        complaintForm.addEventListener('input', queueComplaintDraft);
        complaintForm.addEventListener('change', queueComplaintDraft);
        saveComplaintDraftButton.addEventListener('click', () => { complaintDraftDirty = true; saveComplaintDraft(true); });
        window.addEventListener('beforeunload', event => {
            if (!complaintFinalizing && (complaintDraftDirty || complaintDraftSaving)) { event.preventDefault(); event.returnValue = ''; }
        });
        const submissionProgress = document.getElementById('submissionProgress');
        const complainantTypeInput = document.getElementById('complainant_type');
        const complainantNameInput = document.getElementById('complainant_name');
        const complainantGenderInput = document.getElementById('complainant_gender');
        const complainantEmailInput = document.getElementById('complainant_email');
        const complainantContactInput = document.getElementById('complainant_contact');
        const programsByCollege = {!! json_encode(\App\Helpers\Courses::byCollege(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
        const studentAccountName = {!! json_encode(trim($user['first_name'] . ' ' . $user['last_name'])) !!};
        const studentAccountEmail = {!! json_encode($user['email']) !!};
        const studentAccountGender = {!! json_encode(trim($user['gender'] ?? '')) !!};
        const studentAccountStudentNo = {!! json_encode($user['student_number'] ?? '') !!};
        const studentAccountCollege = {!! json_encode($user['college'] ?? '') !!};
        const studentAccountCourse = {!! json_encode($user['course'] ?? '') !!};
        const studentAccountSection = {!! json_encode($user['section'] ?? '') !!};
        const studentAccountPhone = {!! json_encode($user['phone_number'] ?? '') !!};
        const studentAccountBirthday = {!! json_encode($user['birthday'] ?? '') !!};
        let studentAccountAge = '';
        if (/^\d{4}-\d{2}-\d{2}$/.test(studentAccountBirthday)) {
            const parts = studentAccountBirthday.split('-').map(Number);
            const birth = new Date(parts[0], parts[1] - 1, parts[2]);
            const now = new Date();
            if (birth <= now) {
                studentAccountAge = now.getFullYear() - birth.getFullYear();
                const monthDifference = now.getMonth() - birth.getMonth();
                if (monthDifference < 0 || (monthDifference === 0 && now.getDate() < birth.getDate())) studentAccountAge--;
            }
        }
        const complainantAgeInput = document.getElementById('complainant_age');
        let activeComplainantType = complainantTypeInput.value;
        const complainantIdentityCache = {};
        let confirmed = false;

        const populatePrograms = (collegeSelect, courseSelect, preserveSelection = false) =>
            window.DARISPeople.populatePrograms(collegeSelect, courseSelect, preserveSelection);
        window.DARISPeople.init(complaintForm);

        function syncComplainantPrograms(preserveSelection = false) {
            populatePrograms(
                document.getElementById('complainant_college'),
                document.getElementById('complainant_course'),
                preserveSelection
            );
        }

        function composeIncidentDatetime() {
            // The date/time picker shows 12-hour time ("02:30 PM"); submit it as "HH:MM" so the server can read it.
            const incidentTime24 = window.DARISDateTime ? window.DARISDateTime.time24(incidentTime.value) : incidentTime.value;
            incidentDatetime.value = incidentDate.value && incidentTime24 ? `${incidentDate.value}T${incidentTime24}` : '';
        }

        function restoreIncidentFields() {
            const savedIncident = String(incidentDatetime.value || '').trim();
            const match = savedIncident.match(/^(\d{4}-\d{2}-\d{2})[T ](\d{2}:\d{2})/);
            if (!match) return;
            if (!incidentDate.value) incidentDate.value = match[1];
            if (!incidentTime.value) incidentTime.value = match[2];
        }

        function composeCourseSections() {
            // Kept for the existing call sites; "Course | Year & Section" is built on the server.
        }

        function yearLevelFromSection(section) {
            const match = String(section || '').toUpperCase().trim().match(/^(?:[A-Z]{2,10}(?: [A-Z]{2,6})? ?)?([1-6]) ?-? ?[A-Z0-9]{1,4}$/);
            const labels = {'1':'First Year','2':'Second Year','3':'Third Year','4':'Fourth Year','5':'Fifth Year','6':'Sixth Year'};
            return match ? labels[match[1]] : '';
        }

        // A student complainant's own details: the values saved in Settings, locked on this form.
        // (The server replaces them with the saved values anyway.)
        const studentProfileValues = {!! json_encode($studentProfile['values'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
        function lockStudentProfile(lock) {
            Object.keys(studentProfileValues).forEach((id) => {
                const control = document.getElementById(id);
                if (!control) return;
                if (lock) {
                    if (id === 'complainant_course') syncComplainantPrograms(false);
                    control.value = studentProfileValues[id];
                    if (control.value !== studentProfileValues[id] && control.tagName === 'SELECT' && studentProfileValues[id]) {
                        control.add(new Option(studentProfileValues[id], studentProfileValues[id], true, true));
                    }
                }
                if (control.tagName === 'SELECT') {
                    if (lock) control.disabled = true;
                    else if (!control.closest('[data-complainant-types]')) control.disabled = false;
                } else {
                    control.readOnly = lock;
                }
                control.closest('.field')?.classList.toggle('is-profile-locked', lock);
            });
        }

        function updateComplainantFields(initial = false) {
            const selectedType = complainantTypeInput.value;
            const isStudent = selectedType === 'Student';
            if (!initial && activeComplainantType && activeComplainantType !== 'Student') {
                complainantIdentityCache[activeComplainantType] = {name: complainantNameInput.value, email: complainantEmailInput.value, contact: complainantContactInput.value};
            }
            document.querySelectorAll('[data-complainant-types]').forEach(field => {
                const visible = field.dataset.complainantTypes.split(',').includes(selectedType);
                field.hidden = !visible;
                field.querySelectorAll('input, select').forEach(control => {
                    if (control.dataset.typeRequired === undefined) control.dataset.typeRequired = (control.required || control.dataset.required === '1') ? '1' : '0';
                    control.disabled = !visible;
                    control.required = visible && control.dataset.typeRequired === '1';
                });
            });
            if (isStudent) {
                complainantNameInput.value = studentAccountName;
                complainantEmailInput.value = studentAccountEmail;
                complainantNameInput.readOnly = true;
                complainantEmailInput.readOnly = true;
                if (!initial) complainantGenderInput.value = studentAccountGender;
                [
                    ['complainant_student_no', studentAccountStudentNo],
                    ['complainant_college', studentAccountCollege],
                    ['complainant_course', studentAccountCourse],
                    ['complainant_section', studentAccountSection],
                    ['complainant_contact', studentAccountPhone],
                ].forEach(([id, value]) => {
                    if (!value) return;
                    const control = document.getElementById(id);
                    if (control && !control.value.trim()) control.value = value;
                });
                if (studentAccountAge && !complainantAgeInput.value.trim()) complainantAgeInput.value = studentAccountAge;
            } else {
                complainantNameInput.readOnly = false;
                complainantEmailInput.readOnly = false;
                if (!initial) {
                    const cached = complainantIdentityCache[selectedType] || {};
                    complainantNameInput.value = cached.name || '';
                    complainantEmailInput.value = cached.email || '';
                    complainantContactInput.value = cached.contact || '';
                }
            }
            activeComplainantType = selectedType;
            document.getElementById('complainantHelp').textContent = isStudent ? 'Authenticated student information' : selectedType === 'Employee' ? 'Employee and department information' : 'Personal contact information';
            if (isStudent) syncComplainantPrograms(true);
            lockStudentProfile(isStudent);
            composeCourseSections();
        }

        function hasEvidence() {
            const yes = document.querySelector('input[name="has_evidence"][value="yes"]');
            return !!(yes && yes.checked);
        }

        function validateEvidence() {
            return window.DARISEvidence ? window.DARISEvidence.validate(evidenceField) : true;
        }

        function updateEvidenceField() {
            const show = hasEvidence();
            document.getElementById('evidenceUploadField').hidden = !show;
            if (!window.DARISEvidence) return;
            window.DARISEvidence.init(evidenceField);
            if (!show) window.DARISEvidence.clearFiles(evidenceField);
            window.DARISEvidence.setEnabled(evidenceField, show);
            window.DARISEvidence.setRequired(evidenceField, show);
        }

        function valueOf(id, fallback = 'Not provided') {
            const control = document.getElementById(id);
            if (!control) return fallback;
            const value = control.tagName === 'SELECT' ? control.options[control.selectedIndex]?.text : control.value;
            return String(value || '').trim() || fallback;
        }

        /* "Others: <specified>" when an Other/Others choice has a specification. */
        function withSpecified(choiceId, specifyId) {
            const choice = valueOf(choiceId);
            const specify = document.getElementById(specifyId);
            const specified = specify && !specify.disabled ? specify.value.trim() : '';
            return ['Other', 'Others'].includes(document.getElementById(choiceId)?.value) && specified ? `${choice}: ${specified}` : choice;
        }

        function addReviewGroup(title, rows) {
            const section = document.createElement('section');
            const heading = document.createElement('h3');
            heading.textContent = title;
            section.appendChild(heading);
            rows.forEach(([label, value]) => {
                const row = document.createElement('div');
                row.className = 'review-row';
                const name = document.createElement('span');
                name.textContent = label;
                const content = document.createElement('strong');
                content.textContent = value;
                row.append(name, content);
                section.appendChild(row);
            });
            reviewContent.appendChild(section);
        }

        function buildReview() {
            composeCourseSections();
            reviewContent.replaceChildren();
            addReviewGroup('Complainant Information', [
                ['Complainant Type', withSpecified('complainant_type', 'complainant_type_other')],
                ['Full Name', valueOf('complainant_name')],
                ['Sex', document.getElementById('complainant_gender').value || 'Not provided'],
                ['Age', valueOf('complainant_age')],
                ...(complainantTypeInput.value === 'Student' ? [
                    ['Student Number', valueOf('complainant_student_no')],
                    ['College', valueOf('complainant_college')],
                    ['Course', valueOf('complainant_course')],
                    ['Year Level', yearLevelFromSection(document.getElementById('complainant_section').value) || 'Not provided'],
                    ['Year & Section', valueOf('complainant_section')],
                ] : complainantTypeInput.value === 'Employee' ? [
                    ['Employee Number', valueOf('complainant_employee_no')],
                    ['College / Office / Department', valueOf('complainant_department')],
                    ['Position', valueOf('complainant_position')],
                ] : complainantTypeInput.value === 'Private Individual' ? [
                    ['Relationship to CLSU', withSpecified('complainant_relationship', 'complainant_relationship_other')],
                ] : [
                    ['Affiliation / Organization', valueOf('complainant_affiliation')],
                    ['Relationship or Purpose', valueOf('complainant_purpose')],
                ]),
                ['Email', valueOf('complainant_email')],
                ['Contact', valueOf('complainant_contact')],
            ]);
            addReviewGroup('Incident and Complaint Details', [
                ['Incident Date and Time', `${valueOf('incident_date')} ${valueOf('incident_time')}`],
                ['Incident Location', valueOf('incident_location')],
                ['Complaint Statement', valueOf('complaint_details')],
            ]);
            addReviewGroup('Respondent Information', [
                ['Respondents', window.DARISPeople.summarize('respondent').join('\n') || 'None provided'],
            ]);
            addReviewGroup('Witness Information', [
                ['Witnesses', window.DARISPeople.summarize('witness').join('\n') || 'None provided'],
            ]);
            addReviewGroup('Statements and Other Information', [
                ['Additional Details / Statements', window.DARISPeople.statements().join('\n') || 'None provided'],
            ]);
            const evidence = hasEvidence() && window.DARISEvidence ? window.DARISEvidence.describe(evidenceField) : { files: [], links: [] };
            addReviewGroup('Evidence and Attachments', hasEvidence() ? [
                ['Evidence Files', evidence.files.join('\n') || 'No files attached'],
                ['Evidence Links', evidence.links.join('\n') || 'No links added'],
            ] : [['Supporting Evidence', 'No evidence attached']]);
        }

        complaintDetails.addEventListener('input', () => { complaintCharacterCount.textContent = complaintDetails.value.length; });
        incidentDate.addEventListener('change', composeIncidentDatetime);
        incidentTime.addEventListener('change', composeIncidentDatetime);
        complainantTypeInput.addEventListener('change', () => updateComplainantFields(false));
        document.getElementById('complainant_college').addEventListener('change', () => syncComplainantPrograms(false));
        document.querySelectorAll('input[name="has_evidence"]').forEach(radio => {
            radio.addEventListener('change', updateEvidenceField);
        });
        // evidence-field.js is deferred: set the field up once it has loaded.
        if (window.DARISEvidence) updateEvidenceField(); else window.addEventListener('DOMContentLoaded', updateEvidenceField);
        certification.addEventListener('change', () => {
            confirmSubmit.disabled = !certification.checked;
        });
        document.getElementById('closeReview').addEventListener('click', () => reviewDialog.close());
        document.getElementById('editComplaint').addEventListener('click', () => reviewDialog.close());

        complaintForm.addEventListener('submit', event => {
            composeIncidentDatetime();
            composeCourseSections();
            validateEvidence();
            if (window.SICMSValidation && !SICMSValidation.run(complaintForm)) {
                event.preventDefault();
                complaintValidationNotice.hidden = false;
                return;
            }
            if (!complaintForm.checkValidity()) {
                event.preventDefault();
                complaintValidationNotice.hidden = false;
                return;
            }
            complaintValidationNotice.hidden = true;
            if (!confirmed) {
                event.preventDefault();
                certification.checked = false;
                confirmSubmit.disabled = true;
                buildReview();
                reviewDialog.showModal();
                return;
            }
            complaintFinalizing = true;
            clearTimeout(complaintDraftTimer);
            reviewButton.disabled = true;
            confirmSubmit.disabled = true;
            submissionProgress.classList.remove('hidden');
        });

        complaintForm.addEventListener('input', () => {
            complaintValidationNotice.hidden = true;
        });

        confirmSubmit.addEventListener('click', () => {
            if (!certification.checked || confirmSubmit.disabled) return;
            confirmSubmit.disabled = true;
            confirmSubmit.innerHTML = '<span class="sicms-processing-spinner" aria-hidden="true"></span> Submitting Complaint...';
            confirmed = true;
            complaintForm.requestSubmit(reviewButton);
        });

        complaintCharacterCount.textContent = complaintDetails.value.length;
        restoreIncidentFields();
        composeIncidentDatetime();
        composeCourseSections();
        updateComplainantFields(true);


        const submissionModalBackdrop = document.getElementById('submissionModal');
        const submissionModal = submissionModalBackdrop?.querySelector('.submission-modal');
        const submissionModalIcon = document.getElementById('submissionModalIcon');
        const submissionModalTitle = document.getElementById('submissionModalTitle');
        const submissionModalMessage = document.getElementById('submissionModalMessage');
        const submissionCaseNumber = document.getElementById('submissionCaseNumber');
        const submissionModalOkay = document.getElementById('submissionModalOkay');
        const submissionModalClose = document.getElementById('submissionModalClose');
        const submissionTrack = document.getElementById('submissionTrack');
        const submissionDashboard = document.getElementById('submissionDashboard');

        function closeSubmissionModal() {
            submissionModalBackdrop?.classList.remove('show');
            submissionModalBackdrop?.setAttribute('aria-hidden', 'true');
        }

        function showSubmissionModal(type, title, message, caseNumber = '') {
            if (!submissionModalBackdrop) return;
            submissionModal.classList.toggle('error', type === 'error');
            submissionModalIcon.innerHTML = type === 'error' ? '<i class="bi bi-exclamation-lg"></i>' : '<i class="bi bi-check-lg"></i>';
            submissionModalTitle.textContent = title;
            submissionModalMessage.textContent = message;
            submissionCaseNumber.hidden = !caseNumber;
            submissionCaseNumber.textContent = caseNumber ? 'Case Number: ' + caseNumber : '';
            submissionTrack.hidden = type !== 'success';
            submissionDashboard.hidden = type !== 'success';
            submissionModalBackdrop.classList.add('show');
            submissionModalBackdrop.setAttribute('aria-hidden', 'false');
        }

        submissionModalOkay?.addEventListener('click', closeSubmissionModal);
        submissionModalClose?.addEventListener('click', closeSubmissionModal);
        submissionModalBackdrop?.addEventListener('click', event => {
            if (event.target === submissionModalBackdrop) closeSubmissionModal();
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') closeSubmissionModal();
        });

        @if ($success)
        showSubmissionModal('success', 'Complaint Submitted Successfully', 'Your complaint has been successfully submitted to SDRU. You can track its status through Complaint Cases.', {!! json_encode($successCaseNumber) !!});
        @elseif (!empty($errors))
        showSubmissionModal('error', 'Unable to Submit Complaint', {!! json_encode(implode("\n", $errors)) !!});
        @endif

        @if ($complaintDraft && !$restoringDraft && !$success)
        window.addEventListener('DOMContentLoaded', async () => {
            if (!window.Swal) return;
            const choice = await Swal.fire({
                icon: 'info',
                title: 'Continue your saved complaint?',
                text: 'A draft from {{ date('M d, Y h:i A', strtotime($complaintDraft['updated_at'])) }} is available. Uploaded evidence is not stored with drafts.',
                showCancelButton: true,
                confirmButtonText: 'Continue Draft',
                cancelButtonText: 'Start New',
                reverseButtons: true,
                allowOutsideClick: false,
                backdrop: false
            });
            if (choice.isConfirmed) {
                location.replace('{{ route('complaints.create') }}?draft=continue');
                return;
            }
            const discard = await Swal.fire({
                icon: 'warning',
                title: 'Discard saved draft?',
                text: 'This cannot be undone.',
                showCancelButton: true,
                confirmButtonText: 'Discard Draft',
                cancelButtonText: 'Keep Draft',
                reverseButtons: true,
                backdrop: false
            });
            if (!discard.isConfirmed) return;
            const body = new FormData();
            body.set('csrf_token', complaintForm.elements.csrf_token.value);
            body.set('draft_action', 'discard');
            const response = await fetch({!! json_encode(route('complaints.draft')) !!}, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
            if (response.ok) {
                complaintDraftVersion = 0;
                setComplaintDraftStatus('Draft discarded. Starting a new complaint.');
            } else {
                setComplaintDraftStatus('The saved draft could not be discarded. Please refresh and try again.', true);
            }
        });
        @endif

    </script>
</body>

</html>
