<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Encode Complaint | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=20261016d">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261016d">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/complaint-form.css') }}?v=20261016d">
    <link rel="stylesheet" href="{{ asset('css/person-fields.css') }}?v=20261016d">
    <link rel="stylesheet" href="{{ asset('css/searchable-select.css') }}?v=20261016a">
    <script>window.DARIS_PROGRAMS_BY_COLLEGE = {!! json_encode(\App\Helpers\Courses::byCollege(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};</script>
    <script src="{{ asset('js/person-fields.js') }}?v=2"></script>
    <script src="{{ asset('js/searchable-select.js') }}?v=20261016a"></script>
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
        .draft-toolbar { align-items: center; background: var(--surface-secondary, #f7faf6); border: 1px solid var(--border-primary, #dce7d9); border-radius: 8px; display: flex; flex-wrap: wrap; gap: 10px; justify-content: space-between; margin-bottom: 14px; padding: 8px 12px; }
        .draft-status { color: var(--text-muted, #617060); font-size: 12px; }
        .draft-status.is-error { color: var(--status-danger-text, #a92c23); }
        .draft-save { padding: 6px 12px !important; font-size: 13px !important; }
        .draft-banner { align-items: center; background: var(--status-info-bg, #eef5ff); border: 1px solid var(--status-info-border, #c9dcf5); border-radius: 8px; color: var(--text-primary, #172017); display: flex; flex-wrap: wrap; font-size: 13px; gap: 10px; justify-content: space-between; margin-bottom: 12px; padding: 10px 12px; }
        .draft-banner-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .draft-evidence-note { background: var(--status-warning-bg, #fff4d6); border: 1px solid var(--status-warning-border, #f0d48a); border-radius: 8px; color: var(--status-warning-text, #8a5a00); font-size: 13px; margin: 0 0 14px; padding: 9px 12px; }
        /* A server message for a whole section (respondents, witnesses, evidence, staff confirmation). */
        .section-error {
            border-left: 3px solid var(--sicms-danger);
            font-size: 12px;
            margin: 10px 0 0;
            min-height: 0;
            padding: 4px 0 4px 10px;
        }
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

                @php
                    // Section messages are shown in their section; the summary counts every highlighted item and lists only
                    // messages that belong to no section (for example an outdated form or a possible duplicate).
                    $sectionErrors = $sectionErrors ?? [];
                    $sectionMessages = $sectionErrors ? array_merge(...array_values($sectionErrors)) : [];
                    $generalErrors = array_values(array_diff($errors ?? [], $sectionMessages));
                    $problemCount = count($fieldErrors) + count($sectionMessages);
                @endphp
                @if ($generalErrors || $problemCount)
                    <div class="alert alert-error" role="alert" id="encodeErrorSummary">
                        @foreach ($generalErrors as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                        @if ($problemCount)<div>Please correct {{ $problemCount }} highlighted {{ $problemCount === 1 ? 'item' : 'items' }} below.</div>@endif
                    </div>
                @endif

                <form class="complaint-form" id="encodeForm" action="{{ route('cases.encode') }}" method="POST" enctype="multipart/form-data"
                    data-sicms-validate data-no-ajax="true" novalidate
                    data-confirm="Submit this complaint to the SDRU Head for verification?" data-confirm-title="Encode Complaint" data-confirm-button="Submit Complaint">
                    @darisCsrf
                    <input type="hidden" name="submission_token" value="{{ $submissionToken }}">

                    @if ($encodeDraft && !$restoringDraft)
                        <div class="draft-banner" id="encodeDraftBanner" role="status">
                            <span><i class="bi bi-journal-text" aria-hidden="true"></i> You have an unfinished complaint saved {{ date('M j, Y g:i A', strtotime($encodeDraft['updated_at'])) }}.</span>
                            <span class="draft-banner-actions">
                                <a class="btn-secondary" href="{{ route('cases.encode') }}?draft=continue"><i class="bi bi-arrow-counterclockwise"></i> Continue Draft</a>
                                <button type="button" class="btn-secondary" id="discardEncodeDraft"><i class="bi bi-trash"></i> Discard</button>
                            </span>
                        </div>
                    @endif
                    <div class="draft-toolbar">
                        <span class="draft-status" id="encodeDraftStatus" role="status" aria-live="polite">{{ $restoringDraft ? 'Draft restored. Changes save automatically.' : 'Changes save automatically as a draft.' }}</span>
                        <button type="button" class="btn-secondary draft-save" id="saveEncodeDraft"><i class="bi bi-cloud-arrow-up"></i> Save Draft</button>
                    </div>
                    @if ($restoringDraft)
                        <p class="draft-evidence-note" role="note"><i class="bi bi-paperclip" aria-hidden="true"></i> Drafts do not keep uploaded evidence files. Please attach the files again before submitting; evidence links were kept.</p>
                    @endif

                    @if ($possibleDuplicates)
                        <section class="alert alert-warning">
                            <strong><i class="bi bi-exclamation-triangle"></i> Possible duplicate</strong>
                            <ul class="duplicate-list">
                                @foreach ($possibleDuplicates as $duplicate)
                                    <li><a href="{{ case_show_url($duplicate) }}" target="_blank" rel="noopener">{{ $duplicate['case_number'] }}</a> Â· {{ case_status_label($duplicate['status']) }} Â· {{ $duplicate['case_source'] ?: 'Online Submission' }} Â· {{ date('M d, Y', strtotime($duplicate['submitted_at'])) }}</li>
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
                                <label for="intake_channel_other">Specify Complaint Source <span class="required">*</span></label>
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
                            <x-forms.other-specify for="#reporter_relationship" values="Other" name="reporter_relationship_other" label="Relationship to Complainant"
                                input-id="reporter_relationship_other" :value="$old['reporter_relationship_other'] ?? ''"
                                :shown="($old['reporter_relationship'] ?? '') === 'Other'" placeholder="e.g. Sibling, aunt, roommate, class adviser" />
                            {!! field_error_html($fieldErrors, 'reporter_relationship_other') !!}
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
                            <x-forms.other-specify class="full" data-complainant-types="Others" name="complainant_type_other" label="Complainant Type" input-id="complainant_type_other"
                                :value="$old['complainant_type_other'] ?? ''" :shown="$complainantType === 'Others'" placeholder="e.g. Alumni association officer, contractor, visiting researcher" />
                            {!! field_error_html($fieldErrors, 'complainant_type_other') !!}
                            <div class="field">
                                <label for="complainant_name">Full Name <span class="required">*</span></label>
                                <input id="complainant_name" name="complainant_name" value="{!! old_value($old, 'complainant_name') !!}" required>
                                {!! field_error_html($fieldErrors, 'complainant_name') !!}
                            </div>
                            <div class="field">
                                <label for="complainant_gender">Sex</label>
                                <x-forms.sex-select id="complainant_gender" name="complainant_gender" :value="$old['complainant_gender'] ?? ''" />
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
                                <label for="complainant_email">Email <span class="optional">(required)</span></label>
                                <input id="complainant_email" type="email" name="complainant_email" value="{!! old_value($old, 'complainant_email') !!}">
                                <span class="hint">Used to verify the complainant if they later link a DARIS account.</span>
                                {!! field_error_html($fieldErrors, 'complainant_email') !!}
                            </div>
                            <div class="field">
                                <label for="complainant_contact">Contact Number <span class="optional">(required)</span></label>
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
                                <label for="complainant_section">Year &amp; Section <span class="required">*</span></label>
                                <x-forms.year-section-input id="complainant_section" name="complainant_section" :value="$old['complainant_section'] ?? ''" :required="true" :disabled="!type_visible('Student', $complainantType)" />
                                {!! field_error_html($fieldErrors, 'complainant_section') !!}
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
                                <x-forms.affiliation-select id="complainant_department" name="complainant_department" :value="$old['complainant_department'] ?? ''" :allow-legacy="false" :required="true" :disabled="type_field_disabled('Employee', $complainantType) !== ''" />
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

                    <section class="form-section" id="respondentSection">
                        <div class="complaint-section-heading"><span><i class="bi bi-people"></i></span><div><h2>Respondent Information</h2><p class="required-note">At least one respondent &mdash; known or unknown</p></div></div>
                        @include('complaints.partials.people-respondents', ['old' => $old])
                        @if (!empty($sectionErrors['respondents']))<div class="field-error section-error" role="alert" data-section-error>@foreach ($sectionErrors['respondents'] as $sectionMessage)<div>{{ $sectionMessage }}</div>@endforeach</div>@endif
                    </section>

                    <section class="form-section" id="witnessSection">
                        <div class="complaint-section-heading"><span><i class="bi bi-person-lines-fill"></i></span><div><h2>Witness Information</h2><p class="required-note">Choose No Witness, Known Witness or Unknown Witness</p></div></div>
                        @include('complaints.partials.people-witnesses', ['old' => $old])
                        @if (!empty($sectionErrors['witnesses']))<div class="field-error section-error" role="alert" data-section-error>@foreach ($sectionErrors['witnesses'] as $sectionMessage)<div>{{ $sectionMessage }}</div>@endforeach</div>@endif
                    </section>

                    <section class="form-section">
                        <div class="complaint-section-heading"><span><i class="bi bi-paperclip"></i></span><div><h2>Supporting Evidence</h2><p>Optional. Photos, documents, scanned letters, referral memos, signed intake forms, or links</p></div></div>
                        <div class="field">
                            <label>Did the complainant submit supporting evidence or documents?</label>
                            <div class="radio-group">
                                <label class="radio-item"><input type="radio" name="has_evidence" value="yes" required {!! ($old['has_evidence'] ?? '') === 'yes' ? 'checked' : '' !!}> Yes</label>
                                <label class="radio-item"><input type="radio" name="has_evidence" value="no" {!! ($old['has_evidence'] ?? '') === 'no' ? 'checked' : '' !!}> No</label>
                            </div>
                        </div>
                        @if (!empty($sectionErrors['evidence']))<div class="field-error section-error" role="alert" data-section-error>@foreach ($sectionErrors['evidence'] as $sectionMessage)<div>{{ $sectionMessage }}</div>@endforeach</div>@endif
                        <div id="evidenceUploadField" hidden style="margin-top:12px">
                            <x-forms.evidence-field label="Supporting Evidence Files" :links="$old['evidence_links'] ?? []" :disabled="true"
                                help="Include every item received: photos or scans of paper evidence, the complainant's letter, the email printout, the referral memo, or the signed walk-in intake form. Files must be attached again if the form is returned with errors; links are kept." />
                        </div>
                    </section>

                    <section class="form-section">
                        <div class="complaint-section-heading"><span><i class="bi bi-shield-check"></i></span><div><h2>Staff Confirmation</h2><p>Required before the complaint is submitted for verification</p></div></div>
                        <label class="check-row"><input type="checkbox" name="confirm_read_back" value="1" required {!! !empty($old['confirm_read_back']) ? 'checked' : '' !!}>
                            <span>The encoded details were read back to and confirmed by the complainant, or they match the letter, email, or referral received.</span></label>
                        <label class="check-row"><input type="checkbox" name="confirm_privacy_notice" value="1" required {!! !empty($old['confirm_privacy_notice']) ? 'checked' : '' !!}>
                            <span>The complainant was informed how DARIS will collect, use, and protect their personal information.</span></label>
                        @if (!empty($sectionErrors['confirmation']))<div class="field-error section-error" role="alert" data-section-error>@foreach ($sectionErrors['confirmation'] as $sectionMessage)<div>{{ $sectionMessage }}</div>@endforeach</div>@endif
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
        const source = document.getElementById('complaint_source');
        const delivery = document.getElementById('delivery_channel');
        const onBehalf = document.getElementById('reported_on_behalf');
        const relationship = document.getElementById('reporter_relationship');

        const setGroup = (key, visible) => {
            form.querySelectorAll(`[data-intake-show="${key}"]`).forEach(field => {
                field.hidden = !visible;
                field.querySelectorAll('input, select').forEach(control => {
                    // Remember which controls are required, so hidden ones are neither submitted nor required.
                    if (control.dataset.groupRequired === undefined) control.dataset.groupRequired = control.required ? '1' : '0';
                    control.disabled = !visible;
                    control.required = visible && control.dataset.groupRequired === '1';
                });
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
                    if (control.dataset.typeRequired === undefined) control.dataset.typeRequired = (control.required || control.dataset.required === '1') ? '1' : '0';
                    control.disabled = !visible;
                    control.required = visible && control.dataset.typeRequired === '1';
                });
            });
            if (type === 'Student') populatePrograms(document.getElementById('complainant_college'), document.getElementById('complainant_course'), true);
        };

        const populatePrograms = (collegeSelect, courseSelect, preserve) => window.DARISPeople.populatePrograms(collegeSelect, courseSelect, preserve);

        const composeDerivedFields = () => {
            const date = document.getElementById('incident_date').value;
            // The date/time picker shows 12-hour time ("02:30 PM"); submit it as "HH:MM" so the server can read it.
            const rawTime = document.getElementById('incident_time').value;
            const time = window.DARISDateTime ? window.DARISDateTime.time24(rawTime) : rawTime;
            document.getElementById('incident_datetime').value = date && time ? `${date}T${time}` : '';
        };

        const evidenceField = document.querySelector('#evidenceUploadField [data-evidence-field]');
        const updateEvidence = () => {
            const show = !!form.querySelector('input[name="has_evidence"][value="yes"]:checked');
            document.getElementById('evidenceUploadField').hidden = !show;
            if (!window.DARISEvidence) return;
            window.DARISEvidence.init(evidenceField);
            if (!show) window.DARISEvidence.clearFiles(evidenceField);
            window.DARISEvidence.setEnabled(evidenceField, show);
            window.DARISEvidence.setRequired(evidenceField, show);
        };

        source.addEventListener('change', updateIntake);
        delivery.addEventListener('change', updateIntake);
        onBehalf.addEventListener('change', updateIntake);
        document.getElementById('complainant_type').addEventListener('change', updateComplainant);
        document.getElementById('complainant_college').addEventListener('change', event => {
            populatePrograms(event.target, document.getElementById('complainant_course'), false);
        });
        window.DARISPeople.init(form);
        form.querySelectorAll('input[name="has_evidence"]').forEach(radio => radio.addEventListener('change', updateEvidence));
        form.addEventListener('input', composeDerivedFields);
        form.addEventListener('change', composeDerivedFields);

        updateIntake();
        updateComplainant();
        // evidence-field.js is deferred: set the field up once it has loaded.
        if (window.DARISEvidence) updateEvidence(); else window.addEventListener('DOMContentLoaded', updateEvidence);
        composeDerivedFields();

        // ---- Validation feedback ------------------------------------------------------------------
        // A staff-assisted complaint needs a contact number or an email (the same rule the server applies).
        const contactInput = document.getElementById('complainant_contact');
        const emailInput = document.getElementById('complainant_email');
        const syncReachable = () => {
            if (!contactInput || !emailInput) return;
            const missing = !contactInput.value.trim() && !emailInput.value.trim();
            contactInput.setCustomValidity(missing ? 'Record at least a contact number or an email so SDRU can reach the complainant.' : '');
        };
        contactInput?.addEventListener('input', syncReachable);
        emailInput?.addEventListener('input', () => {
            syncReachable();
            // Re-check the contact field so its message clears once an email is entered.
            if (contactInput?.closest('.field')?.classList.contains('is-invalid')) contactInput.dispatchEvent(new Event('change', { bubbles: true }));
        });
        syncReachable();

        const visibleInvalidFields = () => {
            const marked = [...form.querySelectorAll('.field.is-invalid, input.is-invalid, select.is-invalid, textarea.is-invalid, [data-section-error]')]
                .filter(element => element.offsetParent !== null);
            return marked.filter(element => !marked.some(other => other !== element && other.contains(element)));
        };
        const revealAndFocus = (target) => {
            target.closest('details:not([open])')?.setAttribute('open', '');
            const area = target.closest('.field, .form-section') || target;
            area.scrollIntoView({ block: 'center' });
            area.querySelector('input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled])')?.focus({ preventScroll: true });
        };

        // Browser-side check failed: say how many fields need attention and bring the first one into view.
        form.addEventListener('submit', () => {
            syncReachable();
            setTimeout(() => {
                const invalid = visibleInvalidFields();
                let summary = document.getElementById('encodeClientSummary');
                if (!invalid.length) { summary?.remove(); return; }
                if (!summary) {
                    summary = document.createElement('div');
                    summary.id = 'encodeClientSummary';
                    summary.className = 'alert alert-error';
                    summary.setAttribute('role', 'alert');
                    form.before(summary);
                }
                summary.textContent = `Please correct ${invalid.length} highlighted ${invalid.length === 1 ? 'field' : 'fields'} below.`;
                revealAndFocus(invalid[0]);
            });
        });

        // Returned by the server: highlight each field with a message, then show the first problem.
        const serverMessages = [...form.querySelectorAll('.field-error')].filter(error => error.textContent.trim() && error.offsetParent !== null);
        serverMessages.forEach(error => {
            const field = error.closest('.field');
            if (!field || error.hasAttribute('data-section-error')) return;
            field.classList.add('is-invalid');
            field.querySelectorAll('input:not([type="hidden"]), select, textarea').forEach(control => control.setAttribute('aria-invalid', 'true'));
        });
        // A section message (respondents, witnesses, evidence, confirmation) clears once that section is edited.
        form.querySelectorAll('[data-section-error]').forEach(message => {
            const section = message.closest('.form-section');
            const clear = () => message.remove();
            section?.addEventListener('input', clear, { once: true });
            section?.addEventListener('change', clear, { once: true });
        });
        if (serverMessages.length) setTimeout(() => revealAndFocus(serverMessages[0]), 400);

        // ---- Draft: manual Save Draft + auto-save (no files), stopped once the complaint is submitted.
        const draftStatus = document.getElementById('encodeDraftStatus');
        const saveDraftButton = document.getElementById('saveEncodeDraft');
        let draftVersion = {{ (int) ($restoringDraft ? ($encodeDraft['version'] ?? 0) : ($encodeDraft['version'] ?? 0)) }};
        let draftDirty = false, draftSaving = false, draftPending = false, draftTimer = null, draftFinal = false;
        const setDraftStatus = (text, error = false) => { draftStatus.textContent = text; draftStatus.classList.toggle('is-error', error); };
        function draftPayload() {
            const payload = {};
            Array.from(form.elements).forEach((control) => {
                if (!control.name || control.disabled || control.type === 'file' || ['csrf_token', '_token', 'submission_token'].includes(control.name)) return;
                if ((control.type === 'checkbox' || control.type === 'radio') && !control.checked) return;
                const keyed = control.name.match(/^([^\[\]]+)\[([^\[\]]*)\]$/);
                if (!keyed) payload[control.name] = control.value;
                else if (keyed[2] === '') (Array.isArray(payload[keyed[1]]) ? payload[keyed[1]] : (payload[keyed[1]] = [])).push(control.value);
                else ((payload[keyed[1]] && !Array.isArray(payload[keyed[1]])) ? payload[keyed[1]] : (payload[keyed[1]] = {}))[keyed[2]] = control.value;
            });
            return payload;
        }
        async function saveDraft(manual = false) {
            clearTimeout(draftTimer);
            if (draftFinal || (!draftDirty && !manual)) return;
            if (draftSaving) { draftPending = true; return; }
            draftSaving = true;
            saveDraftButton.disabled = true;
            setDraftStatus('Saving draftâ€¦');
            const body = new FormData();
            body.set('csrf_token', form.querySelector('[name=csrf_token], [name=_token]')?.value || '');
            body.set('_token', form.querySelector('[name=_token], [name=csrf_token]')?.value || '');
            body.set('submission_token', form.elements.submission_token.value);
            body.set('draft_action', 'save');
            body.set('version', String(draftVersion));
            body.set('payload', JSON.stringify(draftPayload()));
            draftDirty = false;
            try {
                const response = await fetch({!! json_encode(route('cases.encode_draft')) !!}, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || 'Draft could not be saved.');
                draftVersion = result.version;
                setDraftStatus('Draft saved ' + new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }) + '. Evidence files are not saved in drafts.');
            } catch (error) {
                draftDirty = true;
                setDraftStatus(error.message || 'Draft could not be saved. Your changes remain on this page.', true);
            } finally {
                draftSaving = false;
                saveDraftButton.disabled = false;
                if (draftPending) { draftPending = false; saveDraft(); }
            }
        }
        const scheduleDraft = (event) => {
            if (draftFinal || event.target.type === 'file') return;
            draftDirty = true;
            clearTimeout(draftTimer);
            draftTimer = setTimeout(saveDraft, 2000);
        };
        form.addEventListener('input', scheduleDraft);
        form.addEventListener('change', scheduleDraft);
        saveDraftButton.addEventListener('click', () => saveDraft(true));
        // Final submission: no more draft saves (the server also refuses them once the form is submitted).
        const finishDrafts = () => { draftFinal = true; clearTimeout(draftTimer); saveDraftButton.disabled = true; };
        form.addEventListener('submit', (event) => { if (!event.defaultPrevented) finishDrafts(); });
        const nativeSubmit = form.submit.bind(form);
        form.submit = () => { finishDrafts(); nativeSubmit(); };
        document.getElementById('discardEncodeDraft')?.addEventListener('click', async () => {
            const body = new FormData();
            body.set('csrf_token', form.querySelector('[name=csrf_token], [name=_token]')?.value || '');
            body.set('_token', form.querySelector('[name=_token], [name=csrf_token]')?.value || '');
            body.set('draft_action', 'discard');
            const response = await fetch({!! json_encode(route('cases.encode_draft')) !!}, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
            if (response.ok) { document.getElementById('encodeDraftBanner')?.remove(); draftVersion = 0; setDraftStatus('Saved draft discarded.'); }
        });
    })();
    </script>
</body>

</html>
