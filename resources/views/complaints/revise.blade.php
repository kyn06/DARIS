<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Revise Complaint | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=7">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @include('layouts.theme-init')
    <style>
        body { align-items: stretch; background: var(--bg-page, #f4f7f2); color: var(--text-primary, #172017); justify-content: flex-start; padding: 0; }
        .revision-wrap { margin: 0 auto; max-width: 1080px; padding: clamp(16px, 3vw, 26px); width: 100%; }

        .revision-remarks { background: var(--surface-secondary, #f7faf6); border: 1px solid var(--border-primary, #dce7d9); border-left: 4px solid var(--accent, #1A9D00); border-radius: var(--sicms-radius, 8px); margin-bottom: var(--sicms-space-4, 18px); padding: 14px 16px; }
        .revision-remarks h3 { color: var(--text-primary, #172017); font-size: 12px; letter-spacing: .05em; margin: 0 0 6px; text-transform: uppercase; }
        .revision-remarks p { color: var(--text-muted, #5f6f5c); font-size: 13px; line-height: 1.6; margin: 0; }

        .revision-card { background: var(--surface-primary, #fff); border: 1px solid var(--border-primary, #dce7d9); border-radius: var(--sicms-radius, 8px); box-shadow: var(--sicms-shadow, 0 4px 16px rgba(18,60,27,.07)); margin-bottom: var(--sicms-space-4, 18px); padding: clamp(16px, 2.5vw, 22px); }
        .revision-card.needs-revision { border-color: var(--status-warning-border, #e0c169); }
        .field-head { align-items: center; border-bottom: 1px solid var(--divider, #dbe7d8); display: flex; gap: 12px; justify-content: space-between; margin-bottom: var(--sicms-space-4, 18px); padding-bottom: 12px; }
        .field-head h2 { color: var(--text-primary, #172017); font-size: 16px; font-weight: 800; margin: 0; }
        .needs-badge { background: var(--status-warning-bg, #fff5d8); border: 1px solid var(--status-warning-border, #e0c169); border-radius: 999px; color: var(--status-warning-text, #825e00); font-size: 10px; font-weight: 800; letter-spacing: .04em; padding: 4px 9px; text-transform: uppercase; white-space: nowrap; }

        .field label { color: var(--text-primary, #172017); display: block; font-size: 12px; font-weight: 700; margin-bottom: 6px; }
        .optional { color: var(--text-muted, #5f6f5c); font-size: 11px; font-weight: 500; }
        .field input, .field select, .field textarea { background: var(--input-bg, #fbfdfb); border: 1px solid var(--input-border, #b9cbb6); border-radius: var(--sicms-radius, 8px); color: var(--text-primary, #172017); font: inherit; font-size: 13px; min-height: var(--sicms-control-height, 42px); padding: 10px 12px; width: 100%; }
        .field input:focus, .field select:focus, .field textarea:focus { border-color: var(--accent, #1A9D00); box-shadow: 0 0 0 3px rgba(26,157,0,.14); outline: none; }
        .field input[readonly], .field input:disabled, .field select:disabled, .field textarea[readonly] { background: var(--surface-secondary, #f7faf6); color: var(--text-muted, #5f6f5c); cursor: not-allowed; }
        .field textarea { min-height: 120px; resize: vertical; }

        .unknown-toggle { align-items: center; background: var(--surface-secondary, #f7faf6); border: 1px solid var(--border-primary, #dce7d9); border-radius: var(--sicms-radius, 8px); color: var(--text-primary, #172017); cursor: pointer; display: flex; font-size: 12px; font-weight: 600; gap: 9px; margin-bottom: var(--sicms-space-3, 14px); padding: 10px 12px; }
        .unknown-toggle input { accent-color: var(--accent, #1A9D00); height: 16px; width: 16px; }

        .repeat-list { display: grid; gap: 12px; }
        .repeat-item { background: var(--surface-secondary, #f7faf6); border: 1px solid var(--border-primary, #dce7d9); border-radius: var(--sicms-radius, 8px); padding: 14px; position: relative; }
        .remove-person { background: transparent; border: 1px solid var(--status-danger-border, #f0b7b2); border-radius: 6px; color: var(--status-danger-text, #a92c23); cursor: pointer; font-size: 11px; font-weight: 700; margin-bottom: 12px; padding: 6px 10px; }
        .remove-person:hover { background: var(--status-danger-bg, #fff0ef); }
        .add-person { margin-top: 14px; width: 100%; }

        .existing-evidence { background: var(--surface-inset, #edf6ee); border: 1px solid var(--border-primary, #dce7d9); border-radius: var(--sicms-radius, 8px); display: grid; gap: 6px; margin-bottom: 12px; padding: 10px 12px; }
        .evidence-row { align-items: center; display: flex; flex-wrap: wrap; gap: 10px; justify-content: space-between; }
        .evidence-row a { color: var(--accent, #146d20); font-size: 12px; font-weight: 700; overflow-wrap: anywhere; text-decoration: none; }
        .remove-evidence { background: transparent; border: 1px solid var(--status-danger-border, #f0b7b2); border-radius: 6px; color: var(--status-danger-text, #a92c23); cursor: pointer; font-size: 11px; font-weight: 700; padding: 5px 9px; }
        .remove-evidence:hover { background: var(--status-danger-bg, #fff0ef); }

        .confirm-row { background: var(--surface-secondary, #f7faf6); border: 1px solid var(--border-primary, #dce7d9); border-radius: var(--sicms-radius, 8px); color: var(--text-muted, #5f6f5c); font-size: 12px; line-height: 1.6; margin-bottom: var(--sicms-space-3, 14px); padding: 12px 14px; }
        .submit-row { border-top: 1px solid var(--divider, #dbe7d8); margin-top: var(--sicms-space-3, 14px); padding-top: var(--sicms-space-4, 18px); }
        .submit-row .btn { justify-content: center; width: 100%; }

        html[data-theme="dark"] .revision-remarks { border-left-color: var(--warning); }
        html[data-theme="dark"] .field-head h2 { color: var(--text-primary) !important; }
        html[data-theme="dark"] .revision-card { box-shadow: var(--sicms-shadow) !important; }
    </style>
</head>

<body>
    <div class="dashboard-shell">
        @include('layouts.sidebar')

        <div class="app-content">
            @include('layouts.topbar', ['pageTitle' => 'Revise Complaint'])

            <main class="revision-wrap">

                @if ($errors)
                    <div class="alert alert-danger">
                        <ul>
                            @foreach ($errors as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (!empty($revision['remarks']))
                    <div class="revision-remarks">
                        <h3>SDRU Remarks</h3>
                        <p>{!! nl2br(h($revision['remarks'])) !!}</p>
                    </div>
                @endif

                <form id="revisionForm" method="post" enctype="multipart/form-data" data-sicms-validate>
                    {!! \App\Helpers\Security::csrfField() !!}
                    <input type="hidden" name="revision_fields" value="{{ implode(',', $allowed) }}">

                    <section class="revision-card {!! field_class('complaint_details', $allowed) !!}">
                        <div class="field-head">
                            <h2>Complaint Details</h2>
                            @if (editable('complaint_details', $allowed))
                                <span class="needs-badge">Needs Revision</span>
                            @endif
                        </div>
                        <div class="field">
                            <label>Complaint Description <span class="required">*</span></label>
                            <textarea
                                name="complaint_details"
                                rows="6"
                                {!! editable('complaint_details', $allowed) ? '' : 'readonly' !!}
                                {!! editable('complaint_details', $allowed) ? 'required' : '' !!}
                            >{{ $old['complaint_details'] ?? $case['complaint_details'] ?? '' }}</textarea>
                            {!! field_error_html($fieldErrors, 'complaint_details') !!}
                        </div>
                    </section>

                    <section class="revision-card {!! field_class('incident_date', $allowed) !!} {!! field_class('incident_time', $allowed) !!} {!! field_class('incident_location', $allowed) !!}">
                        <div class="field-head">
                            <h2>Incident Information</h2>
                            @if (editable('incident_date', $allowed) || editable('incident_time', $allowed) || editable('incident_location', $allowed))
                                <span class="needs-badge">Needs Revision</span>
                            @endif
                        </div>
                        <div class="form-grid">
                            <div class="field">
                                <label>Incident Date <span class="required">*</span></label>
                                <input
                                    type="date"
                                    name="incident_date"
                                    value="{{ $old['incident_date'] ?? $oldDate }}"
                                    {!! editable('incident_date', $allowed) ? '' : 'readonly' !!}
                                    {!! editable('incident_date', $allowed) ? 'required' : '' !!}
                                    {!! editable('incident_date', $allowed) ? ' max="' . h(date('Y-m-d')) . '" data-sicms-future="0"' : '' !!}
                                >
                                {!! field_error_html($fieldErrors, 'incident_date') !!}
                            </div>
                            <div class="field">
                                <label>Incident Time <span class="required">*</span></label>
                                <input
                                    type="time"
                                    name="incident_time"
                                    value="{{ $old['incident_time'] ?? $oldTime }}"
                                    {!! editable('incident_time', $allowed) ? '' : 'readonly' !!}
                                    {!! editable('incident_time', $allowed) ? 'required' : '' !!}
                                >
                                {!! field_error_html($fieldErrors, 'incident_time') !!}
                            </div>
                            <div class="field full">
                                <label>Incident Location <span class="required">*</span></label>
                                <input
                                    name="incident_location"
                                    value="{{ $old['incident_location'] ?? $case['incident_location'] ?? '' }}"
                                    {!! editable('incident_location', $allowed) ? '' : 'readonly' !!}
                                    {!! editable('incident_location', $allowed) ? 'required' : '' !!}
                                >
                                {!! field_error_html($fieldErrors, 'incident_location') !!}
                            </div>
                        </div>
                    </section>

                    <section class="revision-card {!! field_class('respondents', $allowed) !!}">

                        <div class="field-head">

                            <h2>Respondent Information</h2>

                            @if (editable('respondents', $allowed))
                                <span class="needs-badge">
                                    Needs Revision
                                </span>
                            @endif

                        </div>

                        @if (editable('respondents', $allowed))

                            <label class="unknown-toggle">

                                <input
                                    type="checkbox"
                                    name="respondent_unknown"
                                    value="1"
                                    onchange="toggleUnknown('respondents', this)"
                                    {!! !empty($old['respondent_unknown']) ? 'checked' : '' !!}
                                >

                                <span>I don't know the respondent</span>

                            </label>

                        @endif

                        <div class="repeat-list" id="respondents">

                            @foreach ($respondents as $i => $person)
                                @php
$personType = trim((string) ($person['respondent_type'] ?? ''));
                                if (!in_array($personType, ['Student', 'Employee', 'Private Individual', 'Other'], true)) $personType = 'Student';
                                $program = \App\Helpers\Courses::split($person['course_year'] ?? '');
                                $rCourse = \App\Helpers\Courses::canonical($person['course'] ?? $program['course']);
                                $rSection = trim((string) ($person['section'] ?? $program['section']));
@endphp

                                <div class="repeat-item respondent-repeat-item">

                                    <div class="form-grid">

                                        <div class="field full">
                                            <label>Respondent Type <span class="required">*</span></label>
                                            <select
                                                name="respondent_type[]"
                                                {!! editable('respondents', $allowed) ? '' : 'disabled' !!}
                                                {!! editable('respondents', $allowed) ? 'required' : '' !!}
                                            >
                                                <option value="">Select Respondent Type</option>
                                                <option value="Student" {!! $personType === 'Student' ? 'selected' : '' !!}>Student</option>
                                                <option value="Employee" {!! $personType === 'Employee' ? 'selected' : '' !!}>Employee</option>
                                                <option value="Private Individual" {!! $personType === 'Private Individual' ? 'selected' : '' !!}>Private Individual</option>
                                                <option value="Other" {!! $personType === 'Other' ? 'selected' : '' !!}>Other</option>
                                            </select>
                                        </div>

                                        <div class="field">
                                            <label>Full Name <span class="required">*</span></label>
                                            <input
                                                name="respondent_name[]"
                                                value="{{ $person['full_name'] ?? '' }}"
                                                {!! editable('respondents', $allowed) ? 'required' : 'readonly' !!}
                                            >
                                        </div>

                                        <div class="field">
                                            <label>Age <span class="optional">if applicable</span></label>
                                            <input
                                                type="number"
                                                name="respondent_age[]"
                                                min="1"
                                                max="120"
                                                value="{{ $person['age'] ?? '' }}"
                                                {!! editable('respondents', $allowed) ? '' : 'readonly' !!}
                                            >
                                        </div>

                                        <div class="field">
                                            <label>Gender <span class="optional">if applicable</span></label>
                                            <select
                                                name="respondent_gender[]"
                                                {!! editable('respondents', $allowed) ? '' : 'disabled' !!}
                                            >
                                                <option value="">Select Gender</option>
                                                <option value="Male" {!! ($person['gender'] ?? '') === 'Male' ? 'selected' : '' !!}>Male</option>
                                                <option value="Female" {!! ($person['gender'] ?? '') === 'Female' ? 'selected' : '' !!}>Female</option>
                                            </select>
                                        </div>

                                        <div class="field" data-respondent-types="Student" {!! $personType === 'Student' ? '' : 'hidden' !!}>
                                            <label>Student Number <span class="optional">if applicable</span></label>
                                            <input
                                                name="respondent_student_no[]"
                                                value="{{ $person['student_no'] ?? '' }}"
                                                {!! editable('respondents', $allowed) ? '' : 'readonly' !!}
                                                {!! $personType === 'Student' ? '' : 'disabled' !!}
                                            >
                                        </div>

                                        <div class="field" data-respondent-types="Student" {!! $personType === 'Student' ? '' : 'hidden' !!}>
                                            <label>College <span class="optional">if applicable</span></label>
                                            <select
                                                name="respondent_college[]"
                                                {!! editable('respondents', $allowed) ? '' : 'disabled' !!}
                                                {!! $personType === 'Student' ? '' : 'disabled' !!}
                                            >
                                                <option value="">Select College</option>
                                                @foreach (\App\Helpers\Colleges::all() as $college)
                                                    <option value="{{ $college }}" {!! ($person['college'] ?? '') === $college ? 'selected' : '' !!}>{{ $college }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="field" data-respondent-types="Student" {!! $personType === 'Student' ? '' : 'hidden' !!}>
                                            <label>Course/Program <span class="optional">if applicable</span></label>
                                            <select
                                                name="respondent_course[]"
                                                {!! editable('respondents', $allowed) ? '' : 'disabled' !!}
                                                {!! $personType === 'Student' ? '' : 'disabled' !!}
                                            >
                                                <option value="">{!! empty($person['college']) ? 'Select a college first' : 'Select Course/Program' !!}</option>
                                                @foreach (\App\Helpers\Courses::forCollege($person['college'] ?? '') as $course)
                                                    <option value="{{ $course }}" {!! $rCourse === $course ? 'selected' : '' !!}>{{ $course }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="field" data-respondent-types="Student" {!! $personType === 'Student' ? '' : 'hidden' !!}>
                                            <label>Section <span class="optional">if applicable</span></label>
                                            <input
                                                name="respondent_section[]"
                                                value="{{ $rSection }}"
                                                {!! editable('respondents', $allowed) ? '' : 'readonly' !!}
                                                {!! $personType === 'Student' ? '' : 'disabled' !!}
                                            >
                                            <input type="hidden" name="respondent_course_year[]" value="{{ $person['course_year'] ?? '' }}">
                                        </div>

                                        <div class="field" data-respondent-types="Employee" {!! $personType === 'Employee' ? '' : 'hidden' !!}>
                                            <label>Employee Number <span class="optional">if applicable</span></label>
                                            <input
                                                name="respondent_employee_no[]"
                                                value="{{ $person['employee_no'] ?? '' }}"
                                                {!! editable('respondents', $allowed) ? '' : 'readonly' !!}
                                                {!! $personType === 'Employee' ? '' : 'disabled' !!}
                                            >
                                        </div>

                                        <div class="field" data-respondent-types="Employee" {!! $personType === 'Employee' ? '' : 'hidden' !!}>
                                            <label>Position <span class="optional">if applicable</span></label>
                                            <input
                                                name="respondent_position[]"
                                                value="{{ $person['position'] ?? '' }}"
                                                placeholder="Example: Instructor, Administrative Assistant, Security Officer"
                                                {!! editable('respondents', $allowed) ? '' : 'readonly' !!}
                                                {!! $personType === 'Employee' ? '' : 'disabled' !!}
                                            >
                                        </div>

                                        <div class="field" data-respondent-types="Employee" {!! $personType === 'Employee' ? '' : 'hidden' !!}>
                                            <label>College/Office/Department <span class="optional">if applicable</span></label>
                                            <input
                                                name="respondent_department[]"
                                                value="{{ $person['office_department'] ?? '' }}"
                                                {!! editable('respondents', $allowed) ? '' : 'readonly' !!}
                                                {!! $personType === 'Employee' ? '' : 'disabled' !!}
                                            >
                                        </div>

                                        <div class="field" data-respondent-types="Other" {!! $personType === 'Other' ? '' : 'hidden' !!}>
                                            <label>Affiliation/Organization <span class="optional">if applicable</span></label>
                                            <input
                                                name="respondent_affiliation[]"
                                                value="{{ $person['affiliation'] ?? '' }}"
                                                {!! editable('respondents', $allowed) ? '' : 'readonly' !!}
                                                {!! $personType === 'Other' ? '' : 'disabled' !!}
                                            >
                                        </div>

                                        <div class="field">
                                            <label>Contact Number <span class="optional">if applicable</span></label>
                                            <input
                                                name="respondent_contact[]"
                                                value="{{ $person['contact_info'] ?? '' }}"
                                                {!! editable('respondents', $allowed) ? '' : 'readonly' !!}
                                            >
                                        </div>

                                        <div class="field">
                                            <label>Email <span class="optional">if applicable</span></label>
                                            <input
                                                type="email"
                                                name="respondent_email[]"
                                                value="{{ $person['email'] ?? '' }}"
                                                {!! editable('respondents', $allowed) ? '' : 'readonly' !!}
                                            >
                                        </div>

                                        <div class="field">
                                            <label>Address <span class="optional">if applicable</span></label>
                                            <input
                                                name="respondent_address[]"
                                                value="{{ $person['address'] ?? '' }}"
                                                placeholder="Example: Barangay, City/Municipality"
                                                {!! editable('respondents', $allowed) ? '' : 'readonly' !!}
                                            >
                                        </div>

                                        <div class="field">
                                            <label>Details</label>
                                            <input
                                                name="respondent_details[]"
                                                value="{{ $person['details'] ?? '' }}"
                                                placeholder="Example: relationship, social media, or other relevant details."
                                                {!! editable('respondents', $allowed) ? '' : 'readonly' !!}
                                            >
                                        </div>

                                    </div>

                                    @if (editable('respondents', $allowed))

                                        <button
                                            class="btn btn-secondary remove-person"
                                            type="button"
                                        >
                                            Remove Respondent
                                        </button>

                                    @endif

                                </div>

                            @endforeach

                        </div>

                        @if (editable('respondents', $allowed))

                            <button
                                class="btn btn-secondary add-person"
                                data-list="respondents"
                                type="button"
                            >
                                Add Respondent
                            </button>

                        @endif

                    </section>

                    <section class="revision-card {!! field_class('witnesses', $allowed) !!}">

                        <div class="field-head">

                            <h2>Witness Information</h2>

                            @if (editable('witnesses', $allowed))
                                <span class="needs-badge">
                                    Needs Revision
                                </span>
                            @endif

                        </div>

                        @if (editable('witnesses', $allowed))

                            <label class="unknown-toggle">

                                <input
                                    type="checkbox"
                                    name="witness_none"
                                    value="1"
                                    onchange="toggleUnknown('witnesses', this)"
                                    {!! !empty($old['witness_none']) ? 'checked' : '' !!}
                                >

                                <span>There is no witness / I don't know the witness</span>

                            </label>

                        @endif

                        <div class="repeat-list" id="witnesses">

                            @foreach ($witnesses as $person)

                                @php
$personType = ($person['person_type'] ?? '') ?: 'Student';
                                $program = \App\Helpers\Courses::split($person['course_year'] ?? '');
                                $witnessCourse = \App\Helpers\Courses::canonical($person['course'] ?? $program['course']);
                                $witnessSection = trim((string) ($person['section'] ?? $program['section']));
@endphp

                                <div class="repeat-item witness-repeat-item">

                                    <div class="form-grid">

                                        <div class="field full">

                                            <label>Witness Type <span class="required">*</span></label>

                                            <select
                                                name="witness_type[]"
                                                {!! editable('witnesses', $allowed) ? 'required' : 'disabled' !!}
                                            >
                                                <option value="">Select Witness Type</option>
                                                <option value="Student" {!! $personType === 'Student' ? 'selected' : '' !!}>Student</option>
                                                <option value="Employee" {!! $personType === 'Employee' ? 'selected' : '' !!}>Employee</option>
                                                <option value="Private Individual" {!! $personType === 'Private Individual' ? 'selected' : '' !!}>Private Individual</option>
                                                <option value="Other" {!! $personType === 'Other' ? 'selected' : '' !!}>Other</option>
                                            </select>

                                        </div>

                                        <div class="field">

                                            <label>Full Name <span class="required">*</span></label>

                                            <input
                                                name="witness_name[]"
                                                value="{{ $person['full_name'] ?? '' }}"
                                                {!! editable('witnesses', $allowed) ? 'required' : 'readonly' !!}
                                            >

                                        </div>

                                        <div class="field">

                                            <label>Age <span class="optional">if applicable</span></label>

                                            <input
                                                type="number"
                                                name="witness_age[]"
                                                min="1"
                                                max="120"
                                                value="{{ $person['age'] ?? '' }}"
                                                {!! editable('witnesses', $allowed) ? '' : 'readonly' !!}
                                            >

                                        </div>

                                        <div class="field">

                                            <label>Gender <span class="optional">if applicable</span></label>

                                            <select
                                                name="witness_gender[]"
                                                {!! editable('witnesses', $allowed) ? '' : 'disabled' !!}
                                            >
                                                <option value="">Select Gender</option>
                                                <option value="Male" {!! ($person['gender'] ?? '') === 'Male' ? 'selected' : '' !!}>Male</option>
                                                <option value="Female" {!! ($person['gender'] ?? '') === 'Female' ? 'selected' : '' !!}>Female</option>
                                            </select>

                                        </div>

                                        <div class="field" data-witness-types="Student" {!! $personType === 'Student' ? '' : 'hidden' !!}>

                                            <label>Student Number <span class="optional">if applicable</span></label>

                                            <input
                                                name="witness_student_no[]"
                                                value="{{ $person['student_no'] ?? '' }}"
                                                {!! editable('witnesses', $allowed) ? '' : 'readonly' !!}
                                                {!! $personType === 'Student' ? '' : 'disabled' !!}
                                            >

                                        </div>

                                        <div class="field" data-witness-types="Student" {!! $personType === 'Student' ? '' : 'hidden' !!}>

                                            <label>College <span class="optional">if applicable</span></label>

                                            <select
                                                name="witness_college[]"
                                                {!! editable('witnesses', $allowed) ? '' : 'disabled' !!}
                                                {!! $personType === 'Student' ? '' : 'disabled' !!}
                                            >
                                                <option value="">Select College</option>
                                                @foreach (\App\Helpers\Colleges::all() as $college)
                                                    <option value="{{ $college }}" {!! ($person['college'] ?? '') === $college ? 'selected' : '' !!}>{{ $college }}</option>
                                                @endforeach
                                            </select>

                                        </div>

                                        <div class="field" data-witness-types="Student" {!! $personType === 'Student' ? '' : 'hidden' !!}>

                                            <label>Course/Program <span class="optional">if applicable</span></label>

                                            <select
                                                name="witness_course[]"
                                                {!! editable('witnesses', $allowed) ? '' : 'disabled' !!}
                                                {!! $personType === 'Student' ? '' : 'disabled' !!}
                                            >
                                                <option value="">{!! empty($person['college']) ? 'Select a college first' : 'Select Course/Program' !!}</option>
                                                @foreach (\App\Helpers\Courses::forCollege($person['college'] ?? '') as $course)
                                                    <option value="{{ $course }}" {!! $witnessCourse === $course ? 'selected' : '' !!}>{{ $course }}</option>
                                                @endforeach
                                            </select>

                                        </div>

                                        <div class="field" data-witness-types="Student" {!! $personType === 'Student' ? '' : 'hidden' !!}>

                                            <label>Section <span class="optional">if applicable</span></label>

                                            <input
                                                name="witness_section[]"
                                                value="{{ $witnessSection }}"
                                                {!! editable('witnesses', $allowed) ? '' : 'readonly' !!}
                                                {!! $personType === 'Student' ? '' : 'disabled' !!}
                                            >

                                        </div>

                                        <div class="field" data-witness-types="Employee" {!! $personType === 'Employee' ? '' : 'hidden' !!}>

                                            <label>Employee Number <span class="optional">if applicable</span></label>

                                            <input
                                                name="witness_employee_no[]"
                                                value="{{ $person['employee_no'] ?? '' }}"
                                                {!! editable('witnesses', $allowed) ? '' : 'readonly' !!}
                                                {!! $personType === 'Employee' ? '' : 'disabled' !!}
                                            >

                                        </div>

                                        <div class="field" data-witness-types="Employee" {!! $personType === 'Employee' ? '' : 'hidden' !!}>

                                            <label>Position <span class="optional">if applicable</span></label>

                                            <input
                                                name="witness_position[]"
                                                value="{{ $person['position'] ?? '' }}"
                                                placeholder="Example: Instructor, Administrative Assistant, Security Officer"
                                                {!! editable('witnesses', $allowed) ? '' : 'readonly' !!}
                                                {!! $personType === 'Employee' ? '' : 'disabled' !!}
                                            >

                                        </div>

                                        <div class="field" data-witness-types="Employee" {!! $personType === 'Employee' ? '' : 'hidden' !!}>

                                            <label>College/Office or Department <span class="optional">if applicable</span></label>

                                            <input
                                                name="witness_department[]"
                                                value="{{ $person['office_department'] ?? '' }}"
                                                {!! editable('witnesses', $allowed) ? '' : 'readonly' !!}
                                                {!! $personType === 'Employee' ? '' : 'disabled' !!}
                                            >

                                        </div>

                                        <div class="field" data-witness-types="Other" {!! $personType === 'Other' ? '' : 'hidden' !!}>

                                            <label>Affiliation/Organization <span class="optional">if applicable</span></label>

                                            <input
                                                name="witness_affiliation[]"
                                                value="{{ $person['affiliation'] ?? '' }}"
                                                {!! editable('witnesses', $allowed) ? '' : 'readonly' !!}
                                                {!! $personType === 'Other' ? '' : 'disabled' !!}
                                            >

                                        </div>

                                        <div class="field">

                                            <label>Contact Number <span class="optional">if applicable</span></label>

                                            <input
                                                name="witness_contact[]"
                                                value="{{ $person['contact_info'] ?? '' }}"
                                                {!! editable('witnesses', $allowed) ? '' : 'readonly' !!}
                                            >

                                        </div>

                                        <div class="field">

                                            <label>Email <span class="optional">if applicable</span></label>

                                            <input
                                                type="email"
                                                name="witness_email[]"
                                                value="{{ $person['email'] ?? '' }}"
                                                {!! editable('witnesses', $allowed) ? '' : 'readonly' !!}
                                            >

                                        </div>

                                        <div class="field">

                                            <label>Address <span class="optional">if applicable</span></label>

                                            <input
                                                name="witness_address[]"
                                                value="{{ $person['address'] ?? '' }}"
                                                placeholder="Example: Barangay, City/Municipality"
                                                {!! editable('witnesses', $allowed) ? '' : 'readonly' !!}
                                            >

                                        </div>

                                        <div class="field">

                                            <label>Statement</label>

                                            <input
                                                name="witness_statement[]"
                                                value="{{ $person['statement'] ?? '' }}"
                                                placeholder="Example: explain what the witness saw/heard during the incident."
                                                {!! editable('witnesses', $allowed) ? '' : 'readonly' !!}
                                            >

                                        </div>

                                    </div>

                                    @if (editable('witnesses', $allowed))

                                        <button
                                            class="btn btn-secondary remove-person"
                                            type="button"
                                        >
                                            Remove Witness
                                        </button>

                                    @endif

                                </div>

                            @endforeach

                        </div>

                        @if (editable('witnesses', $allowed))

                            <button
                                class="btn btn-secondary add-person"
                                data-list="witnesses"
                                type="button"
                            >
                                Add Witness
                            </button>

                        @endif

                    </section>

                    <section class="revision-card {!! field_class('evidence', $allowed) !!}">

                        <div class="field-head">

                            <h2>Supporting Evidence</h2>

                            @if (editable('evidence', $allowed))
                                <span class="needs-badge">
                                    Needs Revision
                                </span>
                            @endif

                        </div>

                        @if (editable('evidence', $allowed))

                            <div class="existing-evidence">

                                @foreach ($evidence as $file)

                                    <div class="evidence-row">

                                        <span>
                                            {{ $file['original_filename'] }} ({{ number_format($file['file_size'] / 1024, 1) }} KB)
                                        </span>

                                        <label class="remove-evidence">

                                            <input
                                                type="checkbox"
                                                name="remove_evidence[]"
                                                value="{{ (int) $file['evidence_id'] }}"
                                            >

                                            <span>Remove</span>

                                        </label>

                                    </div>

                                @endforeach

                            </div>

                            <div class="field">

                                <label>Add More Files</label>

                                <input
                                    type="file"
                                    name="evidence[]"
                                    accept=".pdf,.jpg,.jpeg,.png,.docx"
                                    multiple
                                >

                            </div>

                        @else

                            <div class="field">

                                <label>Files</label>

                                <ul>

                                    @foreach ($evidence as $file)

                                        <li>{{ $file['original_filename'] }}</li>

                                    @endforeach

                                </ul>

                            </div>

                        @endif

                    </section>

                    <section class="revision-card">

                        <label class="confirm-row">

                            <input
                                type="checkbox"
                                name="revision_confirmation"
                                value="1"
                                required
                            >

                            <span>
                                I have reviewed the SDRU remarks and updated
                                all required sections.
                            </span>

                        </label>

                        <div class="submit-row">

                            <button
                                class="btn btn-primary"
                                id="submitRevision"
                                type="submit"
                                data-confirm-title="Submit revised complaint?"
                                data-confirm="Your revised complaint will be sent back to SDRU for verification."
                                data-confirm-button="Yes, submit revision"
                                data-sicms-processing-label="Submitting revision..."
                            >
                                <i class="bi bi-send-check"></i>
                                Submit Revised Complaint
                            </button>

                        </div>

                    </section>

                </form>

            </main>

        </div>

    </div>

    <script>
        const form = document.getElementById('revisionForm');
        const submit = document.getElementById('submitRevision');
        const colleges = {!! json_encode(\App\Helpers\Colleges::all(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
        const programsByCollege = {!! json_encode(\App\Helpers\Courses::byCollege(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};

        const personFieldSets = {
            respondents: [
                ['type', 'Respondent Type', 'required', 'respondentType'],
                ['name', 'Full Name', 'required', 'text'],
                ['age', 'Age', '', 'number'],
                ['gender', 'Gender', '', 'select'],
                ['student_no', 'Student Number', '', 'text', 'Student'],
                ['college', 'College', '', 'collegeSelect', 'Student'],
                ['course', 'Course/Program', '', 'courseSelect', 'Student'],
                ['section', 'Section', '', 'text', 'Student'],
                ['employee_no', 'Employee Number', '', 'text', 'Employee'],
                ['position', 'Position', '', 'text', 'Employee'],
                ['department', 'College/Office/Department', '', 'text', 'Employee'],
                ['affiliation', 'Affiliation/Organization', '', 'text', 'Other'],
                ['contact', 'Contact Number', '', 'text'],
                ['email', 'Email', '', 'email'],
                ['address', 'Address', '', 'text'],
                ['details', 'Details', '']
            ],

            witnesses: [
                ['type', 'Witness Type', 'required', 'witnessType'],
                ['name', 'Full Name', 'required', 'text'],
                ['age', 'Age', '', 'number'],
                ['gender', 'Gender', '', 'select'],
                ['student_no', 'Student Number', '', 'text', 'Student'],
                ['college', 'College', '', 'collegeSelect', 'Student'],
                ['course', 'Course/Program', '', 'courseSelect', 'Student'],
                ['section', 'Section', '', 'text', 'Student'],
                ['employee_no', 'Employee Number', '', 'text', 'Employee'],
                ['position', 'Position', '', 'text', 'Employee'],
                ['department', 'College/Office or Department', '', 'text', 'Employee'],
                ['affiliation', 'Affiliation/Organization', '', 'text', 'Other'],
                ['contact', 'Contact Number', '', 'text'],
                ['email', 'Email', '', 'email'],
                ['address', 'Address', '', 'text'],
                ['statement', 'Statement', '']
            ]
        };

        const personRemoveLabels = {
            respondents: 'Remove Respondent',
            witnesses: 'Remove Witness'
        };

        function buildPersonItem(type) {
            const fields = personFieldSets[type] || [];
            const isWitness = type === 'witnesses';
            const prefix = isWitness ? 'witness' : 'respondent';

            return `
                <div class="repeat-item ${isWitness ? 'witness-repeat-item' : ''}">
                    <div class="form-grid">
                        ${fields
                            .map(([key, label, rule, controlType, typeNames]) => {
                                const typeAttr = typeNames
                                    ? (isWitness ? ` data-witness-types="${typeNames}"` : ` data-respondent-types="${typeNames}"`)
                                    : '';
                                let control;

                                if (controlType === 'select') {
                                    control = `
                                        <select name="${prefix}_${key}[]">
                                            <option value="">Select Gender</option>
                                            <option value="Male">Male</option>
                                            <option value="Female">Female</option>
                                        </select>
                                    `;
                                } else if (controlType === 'respondentType') {
                                    control = `
                                        <select name="respondent_type[]" required>
                                            <option value="">Select Respondent Type</option>
                                            <option value="Student">Student</option>
                                            <option value="Employee">Employee</option>
                                            <option value="Private Individual">Private Individual</option>
                                            <option value="Other">Other</option>
                                        </select>
                                    `;
                                } else if (controlType === 'witnessType') {
                                    control = `
                                        <select name="witness_type[]" required>
                                            <option value="">Select Witness Type</option>
                                            <option value="Student" selected>Student</option>
                                            <option value="Employee">Employee</option>
                                            <option value="Private Individual">Private Individual</option>
                                            <option value="Other">Other</option>
                                        </select>
                                    `;
                                } else if (controlType === 'collegeSelect') {
                                    control = `<select name="${prefix}_college[]"><option value="">Select College</option>${colleges.map(college => `<option value="${college}">${college}</option>`).join('')}</select>`;
                                } else if (controlType === 'courseSelect') {
                                    control = `<select name="${prefix}_course[]" disabled><option value="">Select a college first</option></select>`;
                                } else {
                                    const inputType = ['number', 'date', 'email'].includes(controlType) ? controlType : 'text';
                                    const placeholder = (type === 'respondents' && key === 'details')
                                        ? ' placeholder="Example: relationship, social media, or other relevant details."'
                                        : (type === 'witnesses' && key === 'statement')
                                            ? ' placeholder="Example: explain what the witness saw/heard during the incident."'
                                            : (key === 'address')
                                                ? ' placeholder="Example: Barangay, City/Municipality"'
                                                : (key === 'position')
                                                    ? ' placeholder="Example: Instructor, Administrative Assistant, Security Officer"'
                                                    : '';
                                    const constraints = inputType === 'number'
                                        ? ' min="1" max="120"'
                                        : inputType === 'date'
                                            ? ` max="${new Date().toISOString().slice(0, 10)}"`
                                            : '';
                                    control = `<input type="${inputType}" name="${prefix}_${key}[]"${placeholder}${constraints} ${rule === 'required' ? 'required' : ''}>`;
                                }

                                return `
                                    <div class="field${key === 'type' ? ' full' : ''}"${typeAttr}>
                                        <label>${label}</label>
                                        ${control}
                                    </div>
                                `;
                            })
                            .join('')}

                        <button
                            class="btn btn-secondary remove-person"
                            type="button"
                        >
                            ${personRemoveLabels[type]}
                        </button>
                    </div>
                </div>
            `;
        }

        document.querySelectorAll('.add-person').forEach(button => {
            button.addEventListener('click', () => {
                const list = document.getElementById(button.dataset.list);
                const template = list.querySelector('.repeat-item');

                let item;

                if (template) {
                    item = template.cloneNode(true);

                    item.querySelectorAll('input, select').forEach(control => {
                        control.value = '';
                    });
                } else {
                    item = document.createElement('div');
                    item.innerHTML = buildPersonItem(button.dataset.list);
                    item = item.firstElementChild;
                }

                list.appendChild(item);

                if (button.dataset.list === 'witnesses') {
                    updateWitnessFields(item);
                } else if (button.dataset.list === 'respondents') {
                    updateRespondentFields(item);
                }
            });
        });

        function updateWitnessFields(item) {
            if (!item) return;
            const typeSelect = item.querySelector('[name="witness_type[]"]');
            const type = (typeSelect && typeSelect.value) ? typeSelect.value : 'Student';
            const requiredByType = {
                Student: [],
                Employee: [],
                'Private Individual': [],
                Other: []
            };
            const requiredNames = requiredByType[type] || [];
            item.querySelectorAll('[data-witness-types]').forEach(field => {
                const visible = field.dataset.witnessTypes.split(',').includes(type);
                field.hidden = !visible;
                field.querySelectorAll('input, select').forEach(control => {
                    if (control.dataset.reviseTypeRequired === undefined) {
                        control.dataset.reviseTypeRequired = control.required ? '1' : '0';
                    }
                    control.disabled = !visible;
                    control.required = visible && requiredNames.includes(control.name);
                });
            });
            syncWitnessPrograms(item, true);
        }

        function syncWitnessPrograms(item, preserveSelection = false) {
            const college = item?.querySelector('[name="witness_college[]"]');
            const course = item?.querySelector('[name="witness_course[]"]');
            if (!college || !course) return;
            const previous = preserveSelection ? course.value : '';
            const programs = programsByCollege[college.value] || [];
            course.replaceChildren(new Option(programs.length ? 'Select Course/Program' : 'Select a college first', ''));
            programs.forEach(program => course.add(new Option(program, program)));
            course.disabled = college.disabled || programs.length === 0;
            if (previous && programs.includes(previous)) course.value = previous;
            if (!preserveSelection) {
                const section = item.querySelector('[name="witness_section[]"]');
                if (section) section.value = '';
            }
        }

        document.querySelectorAll('#witnesses').forEach(list => {
            list.addEventListener('change', event => {
                if (event.target.matches('[name="witness_type[]"]')) {
                    updateWitnessFields(event.target.closest('.repeat-item'));
                } else if (event.target.matches('[name="witness_college[]"]')) {
                    syncWitnessPrograms(event.target.closest('.repeat-item'), false);
                } else if (event.target.matches('[name="witness_course[]"]')) {
                    const section = event.target.closest('.repeat-item')?.querySelector('[name="witness_section[]"]');
                    if (section) section.value = '';
                }
            });
        });

        document.querySelectorAll('#witnesses .repeat-item').forEach(updateWitnessFields);

        function updateRespondentFields(item) {
            if (!item) return;
            const typeSelect = item.querySelector('[name="respondent_type[]"]');
            const type = (typeSelect && typeSelect.value) ? typeSelect.value : 'Student';
            const requiredByType = {
                Student: [],
                Employee: [],
                'Private Individual': [],
                Other: []
            };
            const requiredNames = requiredByType[type] || [];
            item.querySelectorAll('[data-respondent-types]').forEach(field => {
                const visible = field.dataset.respondentTypes.split(',').includes(type);
                field.hidden = !visible;
                field.querySelectorAll('input, select').forEach(control => {
                    if (control.dataset.reviseTypeRequired === undefined) {
                        control.dataset.reviseTypeRequired = control.required ? '1' : '0';
                    }
                    control.disabled = !visible;
                    control.required = visible && requiredNames.includes(control.name);
                });
            });
            syncRespondentPrograms(item, true);
        }

        function syncRespondentPrograms(item, preserveSelection = false) {
            const college = item?.querySelector('[name="respondent_college[]"]');
            const course = item?.querySelector('[name="respondent_course[]"]');
            if (!college || !course) return;
            const previous = preserveSelection ? course.value : '';
            const programs = programsByCollege[college.value] || [];
            course.replaceChildren(new Option(programs.length ? 'Select Course/Program' : 'Select a college first', ''));
            programs.forEach(program => course.add(new Option(program, program)));
            course.disabled = college.disabled || programs.length === 0;
            if (previous && programs.includes(previous)) course.value = previous;
            if (!preserveSelection) {
                const section = item.querySelector('[name="respondent_section[]"]');
                const combined = item.querySelector('[name="respondent_course_year[]"]');
                if (section) section.value = '';
                if (combined) combined.value = '';
            }
        }

        document.querySelectorAll('#respondents').forEach(list => {
            list.addEventListener('change', event => {
                if (event.target.matches('[name="respondent_type[]"]')) {
                    updateRespondentFields(event.target.closest('.repeat-item'));
                } else if (event.target.matches('[name="respondent_college[]"]')) {
                    syncRespondentPrograms(event.target.closest('.repeat-item'), false);
                }
            });
        });

        document.querySelectorAll('#respondents .repeat-item').forEach(updateRespondentFields);

        document.addEventListener('click', event => {
            const button = event.target.closest('.remove-person');

            if (!button) {
                return;
            }

            button.closest('.repeat-item').remove();
        });

        function toggleUnknown(kind, checkbox) {
            const section = checkbox.closest('.revision-card');
            const list = section.querySelector('.repeat-list');
            const addButton = section.querySelector('.add-person');
            const controls = section.querySelectorAll('.repeat-item input, .repeat-item select, .repeat-item button');

            [list, addButton].filter(Boolean).forEach(element => {
                element.hidden = checkbox.checked;
            });

            controls.forEach(control => {
                control.disabled = checkbox.checked;
            });

            if (!checkbox.checked) {
                list.querySelectorAll('.respondent-repeat-item').forEach(updateRespondentFields);
                list.querySelectorAll('.witness-repeat-item').forEach(updateWitnessFields);
            }
        }

        document.querySelectorAll('.unknown-toggle input').forEach(checkbox => {
            toggleUnknown(checkbox.name === 'respondent_unknown' ? 'respondents' : 'witnesses', checkbox);
        });

    </script>

</body>

</html>
