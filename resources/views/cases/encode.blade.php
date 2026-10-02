<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Encode Complaint | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=7">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/complaint-form.css') }}?v=4">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { align-items: stretch; justify-content: flex-start; background: var(--bg-page, #f5f7f4); color: var(--text-primary, #172017); padding: 0; }
        .complaint-page { width: 100%; min-height: 100vh; }
        .complaint-wrap { max-width: 100%; margin: 0 auto; padding: 24px; }
        .alert { border-radius: 8px; padding: 14px 16px; margin-bottom: 18px; font-size: 14px; }
        .alert-error { border: 1px solid rgba(180, 35, 24, 0.5); background: var(--status-danger-bg, #fff5f5); color: var(--status-danger-text, #b42318); }
        .alert-warning { border: 1px solid #f1d9a0; background: #fff8e6; color: #6b4800; }
        .complaint-form { display: flex; flex-direction: column; gap: 18px; max-width: 100%; }
        .form-section { background: var(--surface-primary, #fff); border: 1px solid var(--border-primary, #dce5da); border-radius: 8px; padding: 20px; }
        .form-section h2 { font-size: 18px; color: var(--text-primary, #172017); margin-bottom: 16px; }
        .form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .field { display: flex; flex-direction: column; gap: 6px; }
        .field.full { grid-column: 1 / -1; }
        [data-complainant-types][hidden], [data-respondent-types][hidden], [data-witness-types][hidden],
        [data-intake-show][hidden], #evidenceUploadField[hidden] { display: none !important; }
        label { font-size: 13px; color: var(--text-muted, #536052); font-weight: 500; }
        input, select, textarea { width: 100%; border: 1px solid var(--input-border, #b9c7b7); border-radius: 8px; padding: 11px 12px; font-family: inherit; font-size: 14px; color: var(--text-primary, #172017); background: var(--input-bg, #fff); }
        input[type="checkbox"], input[type="radio"] { width: 16px; height: 16px; padding: 0; accent-color: var(--accent, #1f6f43); }
        textarea { min-height: 120px; resize: vertical; }
        .dynamic-list { display: flex; flex-direction: column; gap: 12px; }
        .dynamic-item { border: 1px solid var(--border-primary, #dce5da); border-radius: 8px; padding: 14px; background: var(--surface-secondary, #fbfdfb); }
        .dynamic-actions, .form-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 14px; flex-wrap: wrap; }
        .btn-add, .btn-remove, .btn-secondary { border: 0; border-radius: 8px; cursor: pointer; font-family: inherit; font-size: 14px; text-decoration: none; }
        .btn-add { background: rgba(26, 157, 0, 0.08); color: var(--text-secondary, #123c1b); padding: 10px 14px; }
        .btn-remove { background: var(--status-danger-bg, #fff5f5); color: var(--status-danger-text, #b42318); padding: 9px 12px; }
        .btn-secondary { color: var(--text-secondary, #123c1b); background: var(--surface-primary, #fff); border: 1px solid var(--border-primary, #dce5da); padding: 10px 14px; }
        .btn-submit { background: var(--accent, #1A9D00); color: #fff; border: 0; border-radius: 8px; cursor: pointer; font-family: inherit; font-size: 15px; font-weight: 600; padding: 12px 20px; }
        .unknown-toggle, .check-row { align-items: flex-start; color: var(--text-muted, #4a5544); cursor: pointer; display: flex; font-size: 13px; gap: 8px; margin: 6px 0 2px; }
        .unknown-notice { background: var(--surface-secondary, #f7faf6); border: 1px dashed var(--input-border, #b9c7b7); border-radius: 8px; color: var(--text-muted, #536052); font-size: 13px; margin: 10px 0 2px; padding: 10px 12px; }
        .required-note, .hint { color: var(--text-muted, #657064); font-size: 12px; }
        .radio-group { display: flex; gap: 18px; }
        .radio-item { align-items: center; display: inline-flex; gap: 7px; font-size: 14px; }
        .file-note { color: var(--text-muted, #536052); font-size: 12px; margin-top: 6px; }
        .intake-banner { align-items: flex-start; background: var(--surface-secondary, #f2f6f1); border: 1px solid var(--border-primary, #dce5da); border-radius: 8px; display: flex; font-size: 13px; gap: 10px; padding: 12px 14px; }
        .intake-banner i { color: var(--accent, #1A9D00); font-size: 18px; }
        .duplicate-list { margin: 8px 0 0 18px; }
        @media (max-width: 760px) { .form-grid { grid-template-columns: 1fr; } .complaint-wrap { padding: 16px; } }
    </style>
</head>

<body>
    <div class="dashboard-shell">
        @include('layouts.sidebar')
        <div class="complaint-page app-content">
            @include('layouts.topbar', ['pageTitle' => 'Encode Complaint'])

            <main class="complaint-wrap complaint-submission-page">
                <div class="intake-banner" style="margin-bottom:18px">
                    <i class="bi bi-person-workspace" aria-hidden="true"></i>
                    <div>Use this form for a <strong>new</strong> complaint received at the SDRU office (walk-in, letter, email, referral) from a complainant who did not file it in DARIS.
                        The complainant does not need an account. The complaint goes to the SDRU Head for verification and then follows the regular case workflow.
                        For historical records, use <a href="{{ route('legacy_cases.create') }}">Digitize Migrated Case</a> instead.</div>
                </div>

                @if (!empty($errors))
                    <div class="alert alert-error" role="alert">
                        @foreach ($errors as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                        @if ($fieldErrors)<div>Please correct the highlighted fields.</div>@endif
                    </div>
                @elseif ($fieldErrors)
                    <div class="alert alert-error" role="alert">Please correct the highlighted fields.</div>
                @endif

                <form class="complaint-form" id="encodeForm" action="{{ route('cases.encode') }}" method="POST" enctype="multipart/form-data"
                    data-sicms-validate data-no-ajax="true" novalidate
                    data-confirm="Submit this complaint to the SDRU Head for verification?" data-confirm-title="Encode Complaint" data-confirm-button="Submit Complaint">
                    @darisCsrf
                    <input type="hidden" name="submission_token" value="{{ $submissionToken }}">

                    @if ($possibleDuplicates)
                        <section class="alert alert-warning">
                            <strong><i class="bi bi-exclamation-triangle"></i> Possible duplicate</strong>
                            <ul class="duplicate-list">
                                @foreach ($possibleDuplicates as $duplicate)
                                    <li><a href="{{ case_show_url($duplicate) }}" target="_blank" rel="noopener">{{ $duplicate['case_number'] }}</a> · {{ $duplicate['status'] }} · {{ $duplicate['case_source'] ?: 'Online Submission' }} · {{ date('M d, Y', strtotime($duplicate['submitted_at'])) }}</li>
                                @endforeach
                            </ul>
                            <label class="check-row"><input type="checkbox" name="confirm_not_duplicate" value="1"> <span>I reviewed the case(s) above and this is a separate complaint.</span></label>
                        </section>
                    @endif

                    <section class="form-section" id="intakeSection">
                        <div class="complaint-section-heading"><span><i class="bi bi-inbox"></i></span><div><h2>Intake Details</h2><p>How and when SDRU received the complaint</p></div></div>
                        <div class="form-grid">
                            <div class="field">
                                <label for="complaint_source">Complaint Source <span class="required">*</span></label>
                                <select id="complaint_source" name="complaint_source" required>
                                    <option value="">Select how it was received</option>
                                    @foreach ($sourceOptions as $option)
                                        <option value="{{ $option }}" {!! selected_if($old['complaint_source'] ?? '', $option) !!}>{{ $option }}</option>
                                    @endforeach
                                </select>
                                {!! field_error_html($fieldErrors, 'complaint_source') !!}
                            </div>
                            <div class="field" data-intake-show="parent">
                                <label for="delivery_channel">Delivered By Parent/Guardian Via <span class="required">*</span></label>
                                <select id="delivery_channel" name="delivery_channel" required>
                                    <option value="">Select</option>
                                    @foreach ($deliveryChannels as $channel)
                                        <option value="{{ $channel }}" {!! selected_if($old['delivery_channel'] ?? '', $channel) !!}>{{ $channel }}</option>
                                    @endforeach
                                </select>
                                {!! field_error_html($fieldErrors, 'delivery_channel') !!}
                            </div>
                            <div class="field" data-intake-show="other">
                                <label for="intake_channel_other">Specify Source <span class="required">*</span></label>
                                <input id="intake_channel_other" name="intake_channel_other" maxlength="255" value="{!! old_value($old, 'intake_channel_other') !!}" placeholder="Example: Phone call to the SDRU office" required>
                                {!! field_error_html($fieldErrors, 'intake_channel_other') !!}
                            </div>
                            <div class="field" data-intake-show="referral">
                                <label for="referring_office">Referring Office / Person <span class="required">*</span></label>
                                <input id="referring_office" name="referring_office" maxlength="255" value="{!! old_value($old, 'referring_office') !!}" placeholder="Example: Office of the College Dean, CEn" required>
                                {!! field_error_html($fieldErrors, 'referring_office') !!}
                            </div>
                            <div class="field">
                                <label for="received_date">Date Received by SDRU <span class="required">*</span></label>
                                <input id="received_date" name="received_date" type="date" max="{{ date('Y-m-d') }}" value="{!! old_value($old, 'received_date', date('Y-m-d')) !!}" required data-sicms-future="0">
                                {!! field_error_html($fieldErrors, 'received_date') !!}
                            </div>
                            <div class="field">
                                <label for="received_time">Time Received <span class="optional">Optional</span></label>
                                <input id="received_time" name="received_time" type="time" value="{!! old_value($old, 'received_time') !!}">
                            </div>
                            <div class="field full" data-intake-show="behalf-toggle">
                                <label class="check-row"><input type="checkbox" id="reported_on_behalf" name="reported_on_behalf" value="1" {!! !empty($old['reported_on_behalf']) ? 'checked' : '' !!}>
                                    <span>Someone else reported this on the complainant's behalf</span></label>
                            </div>
                            <div class="field" data-intake-show="behalf">
                                <label for="reporter_name">Reporter's Full Name <span class="required">*</span></label>
                                <input id="reporter_name" name="reporter_name" maxlength="255" value="{!! old_value($old, 'reporter_name') !!}" required>
                                {!! field_error_html($fieldErrors, 'reporter_name') !!}
                            </div>
                            <div class="field" data-intake-show="behalf">
                                <label for="reporter_relationship">Relationship to Complainant <span class="required">*</span></label>
                                <select id="reporter_relationship" name="reporter_relationship" required>
                                    <option value="">Select</option>
                                    @foreach ($reporterRelationships as $relationship)
                                        <option value="{{ $relationship }}" {!! selected_if($old['reporter_relationship'] ?? '', $relationship) !!}>{{ $relationship }}</option>
                                    @endforeach
                                </select>
                                {!! field_error_html($fieldErrors, 'reporter_relationship') !!}
                            </div>
                            <div class="field" data-intake-show="behalf">
                                <label for="reporter_contact">Reporter's Contact Number <span class="optional">Optional</span></label>
                                <input id="reporter_contact" name="reporter_contact" value="{!! old_value($old, 'reporter_contact') !!}" data-sicms-phone>
                                {!! field_error_html($fieldErrors, 'reporter_contact') !!}
                            </div>
                        </div>
                    </section>

                    <section class="form-section" id="complainantSection">
                        <div class="complaint-section-heading"><span><i class="bi bi-person-badge"></i></span><div><h2>Complainant Information</h2><p>The person filing the complaint (not the SDRU staff member encoding it)</p></div></div>
                        @php $complainantType = $old['complainant_type'] ?? ''; $complainantCollege = (string) ($old['complainant_college'] ?? ''); @endphp
                        <div class="form-grid">
                            <div class="field full">
                                <label for="complainant_type">Complainant Type <span class="required">*</span></label>
                                <select id="complainant_type" name="complainant_type" required>
                                    <option value="">Select Complainant Type</option>
                                    @foreach (['Student', 'Employee', 'Private Individual', 'Others'] as $type)
                                        <option value="{{ $type }}" {!! selected_if($complainantType, $type) !!}>{{ $type }}</option>
                                    @endforeach
                                </select>
                                {!! field_error_html($fieldErrors, 'complainant_type') !!}
                            </div>
                            <div class="field">
                                <label for="complainant_name">Full Name <span class="required">*</span></label>
                                <input id="complainant_name" name="complainant_name" value="{!! old_value($old, 'complainant_name') !!}" required>
                                {!! field_error_html($fieldErrors, 'complainant_name') !!}
                            </div>
                            <div class="field">
                                <label for="complainant_gender">Gender</label>
                                <select id="complainant_gender" name="complainant_gender">
                                    <option value="">Select Gender</option>
                                    <option value="Male" {!! selected_if($old['complainant_gender'] ?? '', 'Male') !!}>Male</option>
                                    <option value="Female" {!! selected_if($old['complainant_gender'] ?? '', 'Female') !!}>Female</option>
                                </select>
                                {!! field_error_html($fieldErrors, 'complainant_gender') !!}
                            </div>
                            <div class="field">
                                <label for="complainant_age">Age <span class="required">*</span></label>
                                <input id="complainant_age" name="complainant_age" type="number" min="1" max="120" value="{!! old_value($old, 'complainant_age') !!}" required>
                                {!! field_error_html($fieldErrors, 'complainant_age') !!}
                            </div>
                            <div class="field" data-complainant-types="Student" {!! type_field_hidden('Student', $complainantType) !!}>
                                <label for="complainant_student_no">Student Number <span class="required">*</span></label>
                                <input id="complainant_student_no" name="complainant_student_no" value="{!! old_value($old, 'complainant_student_no') !!}" required {!! type_field_disabled('Student', $complainantType) !!}>
                                {!! field_error_html($fieldErrors, 'complainant_student_no') !!}
                            </div>
                            <div class="field">
                                <label for="complainant_email">Email <span class="optional">email or contact number required</span></label>
                                <input id="complainant_email" type="email" name="complainant_email" value="{!! old_value($old, 'complainant_email') !!}">
                                <span class="hint">Used to verify the complainant if they later link a DARIS account.</span>
                                {!! field_error_html($fieldErrors, 'complainant_email') !!}
                            </div>
                            <div class="field">
                                <label for="complainant_contact">Contact Number <span class="optional">email or contact number required</span></label>
                                <input id="complainant_contact" name="complainant_contact" value="{!! old_value($old, 'complainant_contact') !!}" data-sicms-phone>
                                {!! field_error_html($fieldErrors, 'complainant_contact') !!}
                            </div>
                            <div class="field" data-complainant-types="Student" {!! type_field_hidden('Student', $complainantType) !!}>
                                <label for="complainant_college">College <span class="required">*</span></label>
                                <select id="complainant_college" name="complainant_college" required {!! type_field_disabled('Student', $complainantType) !!}>
                                    <option value="">Select College</option>
                                    @foreach (\App\Helpers\Colleges::all() as $college)
                                        <option value="{{ $college }}" {!! selected_if($complainantCollege, $college) !!}>{{ $college }}</option>
                                    @endforeach
                                </select>
                                {!! field_error_html($fieldErrors, 'complainant_college') !!}
                            </div>
                            <div class="field" data-complainant-types="Student" {!! type_field_hidden('Student', $complainantType) !!}>
                                <label for="complainant_course">Course/Program <span class="required">*</span></label>
                                <select id="complainant_course" name="complainant_course" required {!! type_field_disabled('Student', $complainantType) !!} {!! $complainantCollege === '' ? 'disabled' : '' !!}>
                                    <option value="">{!! $complainantCollege === '' ? 'Select a college first' : 'Select Course/Program' !!}</option>
                                    @foreach (\App\Helpers\Courses::forCollege($complainantCollege) as $course)
                                        <option value="{{ $course }}" {!! selected_if(\App\Helpers\Courses::canonical($old['complainant_course'] ?? ''), $course) !!}>{{ $course }}</option>
                                    @endforeach
                                </select>
                                {!! field_error_html($fieldErrors, 'complainant_course') !!}
                            </div>
                            <div class="field" data-complainant-types="Student" {!! type_field_hidden('Student', $complainantType) !!}>
                                <label for="complainant_section">Section <span class="required">*</span></label>
                                <select id="complainant_section" name="complainant_section" required {!! type_field_disabled('Student', $complainantType) !!}>
                                    <option value="">Select Section</option>
                                    @foreach (\App\Helpers\Courses::sections() as $year => $sections)
                                        <optgroup label="{{ $year }}">
                                            @foreach ($sections as $section)
                                                <option value="{{ $section }}" {!! selected_if($old['complainant_section'] ?? '', $section) !!}>{{ $section }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                                {!! field_error_html($fieldErrors, 'complainant_section') !!}
                                <input id="complainant_course_year" type="hidden" name="complainant_course_year" value="{!! old_value($old, 'complainant_course_year') !!}">
                            </div>
                            <div class="field" data-complainant-types="Private Individual" {!! type_field_hidden('Private Individual', $complainantType) !!}>
                                <label for="complainant_relationship">Relationship to CLSU <span class="optional">Optional</span></label>
                                <select id="complainant_relationship" name="complainant_relationship" {!! type_field_disabled('Private Individual', $complainantType) !!}>
                                    <option value="">Select Relationship</option>
                                    @foreach (['Parent', 'Guardian', 'Visitor', 'Alumni', 'Community Member', 'Other'] as $relationship)
                                        <option value="{{ $relationship }}" {!! selected_if($old['complainant_relationship'] ?? '', $relationship) !!}>{{ $relationship }}</option>
                                    @endforeach
                                </select>
                                {!! field_error_html($fieldErrors, 'complainant_relationship') !!}
                            </div>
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
                                <label for="complainant_affiliation">Affiliation / Organization <span class="optional">Optional</span></label>
                                <input id="complainant_affiliation" name="complainant_affiliation" value="{!! old_value($old, 'complainant_affiliation') !!}" {!! type_field_disabled('Others', $complainantType) !!}>
                            </div>
                            <div class="field" data-complainant-types="Others" {!! type_field_hidden('Others', $complainantType) !!}>
                                <label for="complainant_purpose">Relationship or Purpose <span class="optional">Optional</span></label>
                                <input id="complainant_purpose" name="complainant_purpose" value="{!! old_value($old, 'complainant_purpose') !!}" {!! type_field_disabled('Others', $complainantType) !!}>
                            </div>
                        </div>
                    </section>

                    <section class="form-section" id="complaintInformationSection">
                        <div class="complaint-section-heading"><span><i class="bi bi-file-earmark-text"></i></span><div><h2>Complaint Information</h2><p>Incident and complaint details, as stated by the complainant</p></div></div>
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
                                <input id="incident_location" name="incident_location" value="{!! old_value($old, 'incident_location') !!}" required>
                                {!! field_error_html($fieldErrors, 'incident_location') !!}
                            </div>
                            <div class="field full">
                                <label for="complaint_details">Complaint Details <span class="required">*</span></label>
                                <textarea id="complaint_details" name="complaint_details" maxlength="5000" placeholder="Record the complainant's account: how the incident started, what happened, who was involved, and how it ended." required>{!! old_value($old, 'complaint_details') !!}</textarea>
                                {!! field_error_html($fieldErrors, 'complaint_details') !!}
                            </div>
                        </div>
                    </section>

                    <section class="form-section">
                        <div class="complaint-section-heading"><span><i class="bi bi-people"></i></span><div><h2>Respondent Information</h2><p class="required-note">Required unless the complainant does not know the respondent</p></div></div>
                        <label class="unknown-toggle"><input id="respondent_unknown" type="checkbox" name="respondent_unknown" value="1" {!! !empty($old['respondent_unknown']) ? 'checked' : '' !!}> <span>The complainant does not know the respondent</span></label>
                        <div id="respondent-information-fields">
                            <div id="respondent-list" class="dynamic-list">
                                @for ($index = 0; $index < count($old['respondent_name'] ?? []); $index++)
                                    @include('complaints.partials.respondent-item', ['index' => $index, 'old' => $old])
                                @endfor
                            </div>
                            <template id="respondent-item-template">@include('complaints.partials.respondent-item', ['index' => null, 'old' => []])</template>
                            <div class="dynamic-actions"><button type="button" class="btn-add" data-add-person="respondent"><i class="bi bi-person-plus"></i> Add Respondent</button></div>
                        </div>
                    </section>

                    <section class="form-section">
                        <div class="complaint-section-heading"><span><i class="bi bi-person-lines-fill"></i></span><div><h2>Witness Information</h2><p class="required-note">Required unless there is no known witness</p></div></div>
                        <label class="unknown-toggle"><input id="witness_none" type="checkbox" name="witness_none" value="1" {!! !empty($old['witness_none']) ? 'checked' : '' !!}> <span>There is no witness / the complainant does not know the witness</span></label>
                        <div id="witness-information-fields">
                            <div id="witness-list" class="dynamic-list">
                                @for ($index = 0; $index < count($old['witness_name'] ?? []); $index++)
                                    @include('complaints.partials.witness-item', ['index' => $index, 'old' => $old])
                                @endfor
                            </div>
                            <template id="witness-item-template">@include('complaints.partials.witness-item', ['index' => null, 'old' => []])</template>
                            <div class="dynamic-actions"><button type="button" class="btn-add" data-add-person="witness"><i class="bi bi-person-plus"></i> Add Witness</button></div>
                        </div>
                    </section>

                    <section class="form-section">
                        <div class="complaint-section-heading"><span><i class="bi bi-paperclip"></i></span><div><h2>Supporting Evidence and Intake Documents</h2><p>PDF, DOCX, JPG, JPEG, or PNG up to 5MB each</p></div></div>
                        <div class="field">
                            <label>Did the complainant submit supporting evidence?</label>
                            <div class="radio-group">
                                <label class="radio-item"><input type="radio" name="has_evidence" value="yes" required {!! ($old['has_evidence'] ?? '') === 'yes' ? 'checked' : '' !!}> Yes</label>
                                <label class="radio-item"><input type="radio" name="has_evidence" value="no" {!! ($old['has_evidence'] ?? '') === 'no' ? 'checked' : '' !!}> No</label>
                            </div>
                        </div>
                        <div class="field" id="evidenceUploadField" hidden style="margin-top:12px">
                            <label for="evidence">Evidence Files</label>
                            <input id="evidence" type="file" name="evidence[]" accept=".pdf,.jpg,.jpeg,.png,.docx" multiple required data-sicms-size-mb="5" data-sicms-accept-ext=".pdf,.jpg,.jpeg,.png,.docx">
                            <p class="file-note">Scan or photograph paper evidence. Files must be attached again if the form is returned with errors.</p>
                        </div>
                        <div class="field" style="margin-top:12px">
                            <label for="intake_documents">Scanned Letter / Signed Intake Form <span class="optional">Optional</span></label>
                            <input id="intake_documents" type="file" name="intake_documents[]" accept=".pdf,.jpg,.jpeg,.png,.docx" multiple data-sicms-size-mb="5" data-sicms-accept-ext=".pdf,.jpg,.jpeg,.png,.docx">
                            <p class="file-note">For example, the complainant's letter, the email printout, the referral memo, or the signed walk-in intake form.</p>
                        </div>
                    </section>

                    <section class="form-section">
                        <div class="complaint-section-heading"><span><i class="bi bi-shield-check"></i></span><div><h2>Staff Confirmation</h2><p>Required before the complaint is submitted for verification</p></div></div>
                        <label class="check-row"><input type="checkbox" name="confirm_read_back" value="1" required {!! !empty($old['confirm_read_back']) ? 'checked' : '' !!}>
                            <span>The encoded details were read back to and confirmed by the complainant, or they match the letter, email, or referral received.</span></label>
                        <label class="check-row"><input type="checkbox" name="confirm_privacy_notice" value="1" required {!! !empty($old['confirm_privacy_notice']) ? 'checked' : '' !!}>
                            <span>The complainant was informed how DARIS will collect, use, and protect their personal information.</span></label>
                        <p class="hint" style="margin-top:8px">You are recorded as the encoding staff member. The complainant is recorded separately and is not given a DARIS account automatically.</p>
                    </section>

                    <div class="form-actions">
                        <a class="btn-secondary" href="{{ route('cases.index') }}"><i class="bi bi-x"></i> Cancel</a>
                        <button type="submit" class="btn-submit"><i class="bi bi-send-check"></i> Submit for Verification</button>
                    </div>
                </form>
            </main>
        </div>
    </div>

    <script>
    (() => {
        const form = document.getElementById('encodeForm');
        const programsByCollege = {!! json_encode(\App\Helpers\Courses::byCollege(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
        const source = document.getElementById('complaint_source');
        const delivery = document.getElementById('delivery_channel');
        const onBehalf = document.getElementById('reported_on_behalf');
        const relationship = document.getElementById('reporter_relationship');

        const setGroup = (key, visible) => {
            form.querySelectorAll(`[data-intake-show="${key}"]`).forEach(field => {
                field.hidden = !visible;
                field.querySelectorAll('input, select').forEach(control => { control.disabled = !visible; });
            });
        };

        const updateIntake = () => {
            const byParent = source.value === 'Parent/Guardian';
            const channel = byParent ? delivery.value : source.value;
            setGroup('parent', byParent);
            setGroup('other', channel === 'Other');
            setGroup('referral', channel === 'Referral');
            setGroup('behalf-toggle', !byParent);
            setGroup('behalf', byParent || onBehalf.checked);
            // A parent/guardian report is always on the complainant's behalf.
            Array.from(relationship.options).forEach(option => {
                option.hidden = byParent && option.value !== '' && !['Parent', 'Guardian'].includes(option.value);
            });
            if (byParent && !['', 'Parent', 'Guardian'].includes(relationship.value)) relationship.value = '';
        };

        const updateComplainant = () => {
            const type = document.getElementById('complainant_type').value;
            form.querySelectorAll('[data-complainant-types]').forEach(field => {
                const visible = field.dataset.complainantTypes.split(',').includes(type);
                field.hidden = !visible;
                field.querySelectorAll('input, select').forEach(control => {
                    if (control.dataset.typeRequired === undefined) control.dataset.typeRequired = control.required ? '1' : '0';
                    control.disabled = !visible;
                    control.required = visible && control.dataset.typeRequired === '1';
                });
            });
            if (type === 'Student') populatePrograms(document.getElementById('complainant_college'), document.getElementById('complainant_course'), true);
        };

        const populatePrograms = (collegeSelect, courseSelect, preserve) => {
            if (!collegeSelect || !courseSelect) return;
            const previous = preserve ? courseSelect.value : '';
            const programs = programsByCollege[collegeSelect.value] || [];
            courseSelect.replaceChildren(new Option(programs.length ? 'Select Course/Program' : 'Select a college first', ''));
            programs.forEach(program => courseSelect.add(new Option(program, program)));
            courseSelect.disabled = collegeSelect.disabled || programs.length === 0;
            if (previous && programs.includes(previous)) courseSelect.value = previous;
        };

        const composeDerivedFields = () => {
            const date = document.getElementById('incident_date').value;
            const time = document.getElementById('incident_time').value;
            document.getElementById('incident_datetime').value = date && time ? `${date}T${time}` : '';
            const course = document.getElementById('complainant_course').value;
            const section = document.getElementById('complainant_section').value;
            document.getElementById('complainant_course_year').value = course && section ? `${course} | ${section}` : '';
            form.querySelectorAll('.respondent-item').forEach(item => {
                const itemCourse = item.querySelector('[name="respondent_course[]"]')?.value || '';
                const itemSection = item.querySelector('[name="respondent_section[]"]')?.value || '';
                const combined = item.querySelector('[name="respondent_course_year[]"]');
                if (combined) combined.value = itemCourse && itemSection ? `${itemCourse} | ${itemSection}` : '';
            });
        };

        const updatePersonFields = (item, kind) => {
            const type = item.querySelector(`[name="${kind}_type[]"]`)?.value || '';
            if (!type) return;
            item.querySelectorAll(`[data-${kind}-types]`).forEach(field => {
                const visible = field.dataset[kind + 'Types'].split(',').includes(type);
                field.hidden = !visible;
                field.querySelectorAll('input, select').forEach(control => { control.disabled = !visible; });
            });
            populatePrograms(item.querySelector(`[name="${kind}_college[]"]`), item.querySelector(`[name="${kind}_course[]"]`), true);
        };

        const toggleNone = (kind) => {
            const checkbox = document.getElementById(kind === 'respondent' ? 'respondent_unknown' : 'witness_none');
            const container = document.getElementById(`${kind}-information-fields`);
            container.hidden = checkbox.checked;
            container.querySelectorAll('input, select, textarea, button').forEach(control => { control.disabled = checkbox.checked; });
            if (!checkbox.checked) container.querySelectorAll(`.${kind}-item`).forEach(item => updatePersonFields(item, kind));
        };

        const addPerson = (kind) => {
            const list = document.getElementById(`${kind}-list`);
            list.appendChild(document.getElementById(`${kind}-item-template`).content.cloneNode(true));
            const items = list.querySelectorAll(`.${kind}-item`);
            updatePersonFields(items[items.length - 1], kind);
        };

        const updateEvidence = () => {
            const field = document.getElementById('evidenceUploadField');
            const show = !!form.querySelector('input[name="has_evidence"][value="yes"]:checked');
            field.hidden = !show;
            document.getElementById('evidence').disabled = !show;
        };

        source.addEventListener('change', updateIntake);
        delivery.addEventListener('change', updateIntake);
        onBehalf.addEventListener('change', updateIntake);
        document.getElementById('complainant_type').addEventListener('change', updateComplainant);
        document.getElementById('complainant_college').addEventListener('change', event => {
            populatePrograms(event.target, document.getElementById('complainant_course'), false);
            document.getElementById('complainant_section').value = '';
        });
        ['respondent', 'witness'].forEach(kind => {
            const list = document.getElementById(`${kind}-list`);
            list.addEventListener('change', event => {
                const item = event.target.closest(`.${kind}-item`);
                if (!item) return;
                if (event.target.matches(`[name="${kind}_type[]"]`)) updatePersonFields(item, kind);
                if (event.target.matches(`[name="${kind}_college[]"]`)) populatePrograms(event.target, item.querySelector(`[name="${kind}_course[]"]`), false);
            });
            document.getElementById(kind === 'respondent' ? 'respondent_unknown' : 'witness_none').addEventListener('change', () => toggleNone(kind));
            list.querySelectorAll(`.${kind}-item`).forEach(item => updatePersonFields(item, kind));
            if (!list.querySelector('.dynamic-item')) addPerson(kind);
            toggleNone(kind);
        });
        form.addEventListener('click', event => {
            const add = event.target.closest('[data-add-person]');
            if (add) addPerson(add.dataset.addPerson);
            const remove = event.target.closest('.btn-remove');
            if (remove) remove.closest('.dynamic-item')?.remove();
        });
        form.querySelectorAll('input[name="has_evidence"]').forEach(radio => radio.addEventListener('change', updateEvidence));
        form.addEventListener('input', composeDerivedFields);
        form.addEventListener('change', composeDerivedFields);

        updateIntake();
        updateComplainant();
        updateEvidence();
        composeDerivedFields();
    })();
    </script>
</body>

</html>
