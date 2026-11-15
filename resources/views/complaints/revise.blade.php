<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Revise Complaint | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261115a">
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=20261019a">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @include('layouts.theme-init')
    <link rel="stylesheet" href="{{ asset('css/person-fields.css') }}?v=20261016e">
    <link rel="stylesheet" href="{{ asset('css/searchable-select.css') }}?v=20261016a">
    <script>window.DARIS_PROGRAMS_BY_COLLEGE = {!! json_encode(\App\Helpers\Courses::byCollege(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};</script>
    <script src="{{ asset('js/person-fields.js') }}?v=2"></script>
    <script src="{{ asset('js/searchable-select.js') }}?v=20261016a"></script>
    <style>
        body { align-items: stretch; background: var(--bg-page, #f4f7f2); color: var(--text-primary, #172017); justify-content: flex-start; padding: 0; }
        .revision-wrap { margin: 0 auto; max-width: 1080px; padding: clamp(16px, 3vw, 26px); width: 100%; }
        .revision-back-row { margin: 0 0 16px; }
        .revision-back { min-height: 44px; }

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

                <div class="revision-back-row">
                    <a class="btn btn-primary revision-back" href="{{ route('complaints.case_details') }}?id={!! (int) $case['complaint_id'] !!}">
                        <i class="bi bi-arrow-left" aria-hidden="true"></i>
                        <span>Back to case details</span>
                    </a>
                </div>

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

                <form id="revisionForm" method="post" action="{{ route('complaints.revise_submit') }}?id={!! (int) $case['complaint_id'] !!}" enctype="multipart/form-data" data-sicms-validate>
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
                                    {!! editable('incident_date', $allowed) ? '' : 'disabled' !!}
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
                                    {!! editable('incident_time', $allowed) ? '' : 'disabled' !!}
                                    {!! editable('incident_time', $allowed) ? 'required' : '' !!}
                                >
                                {!! field_error_html($fieldErrors, 'incident_time') !!}
                            </div>
                            <div class="field full">
                                <label>Incident Location <span class="required">*</span></label>
                                <input
                                    name="incident_location"
                                    value="{{ $old['incident_location'] ?? $case['incident_location'] ?? '' }}"
                                    {!! editable('incident_location', $allowed) ? '' : 'disabled' !!}
                                    {!! editable('incident_location', $allowed) ? 'required' : '' !!}
                                >
                                {!! field_error_html($fieldErrors, 'incident_location') !!}
                            </div>
                        </div>
                    </section>

                    @foreach (['respondents' => 'respondent', 'witnesses' => 'witness'] as $peopleField => $peopleKind)
                        <section class="revision-card {!! field_class($peopleField, $allowed) !!}" id="{{ $peopleKind }}Section">
                            <div class="field-head">
                                <h2>{{ $peopleKind === 'witness' ? 'Witness' : 'Respondent' }} Information</h2>
                                @if (editable($peopleField, $allowed))
                                    <span class="needs-badge">Needs Revision</span>
                                @endif
                            </div>
                            @if (editable($peopleField, $allowed))
                                @include('complaints.partials.people-' . $peopleField, ['old' => $peopleOld, 'storedPeople' => $storedPeople])
                            @else
                                @include('complaints.partials.people-readonly', ['kind' => $peopleKind, 'rows' => $peopleKind === 'witness' ? $witnesses : $respondents])
                            @endif
                        </section>
                    @endforeach

                    <section class="revision-card {!! field_class('evidence', $allowed) !!}">

                        <div class="field-head">

                            <h2>Supporting Evidence</h2>

                            @if (editable('evidence', $allowed))
                                <span class="needs-badge">
                                    Needs Revision
                                </span>
                            @endif

                        </div>

                        @php
                            $removeFiles = array_map('intval', (array) ($old['remove_evidence'] ?? []));
                            $removeLinks = array_map('intval', (array) ($old['remove_evidence_link'] ?? []));
                        @endphp
                        @if (editable('evidence', $allowed))

                            @if ($evidence || $evidenceLinks)
                                <div class="existing-evidence">
                                    @foreach ($evidence as $file)
                                        <div class="evidence-row">
                                            <span><i class="bi bi-paperclip" aria-hidden="true"></i> {{ $file['original_filename'] }} ({{ number_format($file['file_size'] / 1024, 1) }} KB)</span>
                                            <label class="remove-evidence">
                                                <input type="checkbox" name="remove_evidence[]" value="{{ (int) $file['evidence_id'] }}" @checked(in_array((int) $file['evidence_id'], $removeFiles, true))>
                                                <span>Remove</span>
                                            </label>
                                        </div>
                                    @endforeach
                                    @foreach ($evidenceLinks as $link)
                                        <div class="evidence-row">
                                            <x-evidence-links :links="[$link]" />
                                            <label class="remove-evidence">
                                                <input type="checkbox" name="remove_evidence_link[]" value="{{ (int) $link['link_id'] }}" @checked(in_array((int) $link['link_id'], $removeLinks, true))>
                                                <span>Remove</span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <x-forms.evidence-field label="Add More Files" :links="$old['evidence_links'] ?? []"
                                help="Keep at least one file or link. Files must be attached again if the form is returned with errors; links are kept." />

                        @else

                            <div class="field">
                                <label>Files and Links</label>
                                @if (!$evidence && !$evidenceLinks)
                                    <p class="muted">No evidence recorded.</p>
                                @endif
                                <ul>
                                    @foreach ($evidence as $file)
                                        <li>{{ $file['original_filename'] }}</li>
                                    @endforeach
                                </ul>
                                <x-evidence-links :links="$evidenceLinks" />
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
        window.DARISPeople.init(document.getElementById('revisionForm'));
    </script>

</body>

</html>
