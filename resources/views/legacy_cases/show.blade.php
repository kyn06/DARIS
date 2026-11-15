<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Migrated Case Details | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261115a">
    <link rel="stylesheet" href="{{ asset('css/cases.css') }}">
    <link rel="stylesheet" href="{{ asset('css/legacy_cases.css') }}?v=20261016e">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        .legacy-show-page {
            min-height: 100vh;
            width: 100%;
        }

        .case-wrap {
            max-width: 1180px;
            margin: 0 auto;
            padding: 24px;
        }

        .grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 18px;
        }

        .panel {
            background: var(--surface-primary, #fff);
            border: 1px solid var(--border-primary, #dce5da);
            border-radius: 8px;
            padding: 18px;
            margin-bottom: 18px;
        }

        .panel h2 {
            color: var(--text-primary, #172017);
            font-size: 18px;
            margin-bottom: 14px;
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .detail {
            border-bottom: 1px solid var(--divider, #edf4eb);
            padding-bottom: 10px;
        }

        .detail.full {
            grid-column: 1 / -1;
        }

        .label {
            color: var(--text-muted, #536052);
            font-size: 12px;
            margin-bottom: 4px;
        }

        .value {
            color: var(--text-primary, #172017);
            font-size: 14px;
            line-height: 1.5;
        }

        .status {
            background: var(--surface-accent, #edf4eb);
            border-radius: 999px;
            color: var(--text-secondary, #123c1b);
            display: inline-block;
            font-size: 12px;
            padding: 5px 10px;
        }

        .alert {
            border-radius: 8px;
            font-size: 14px;
            margin-bottom: 18px;
            padding: 12px 14px;
        }

        .alert-success {
            background: rgba(26, 157, 0, 0.08);
            border: 1px solid rgba(26, 157, 0, 0.35);
            color: var(--status-success-text, #137500);
        }

        .alert-error {
            background: var(--status-danger-bg, #fff5f5);
            border: 1px solid rgba(180, 35, 24, 0.5);
            color: var(--status-danger-text, #b42318);
        }

        .action-form {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 14px;
        }

        select,
        textarea,
        input:not([type="checkbox"]):not([type="radio"]):not([type="file"]) {
            border: 1px solid var(--input-border, #b9c7b7);
            border-radius: 8px;
            font-family: inherit;
            font-size: 14px;
            padding: 10px 12px;
            width: 100%;
            background: var(--input-bg, #fff);
            color: var(--text-primary, #172017);
        }

        input[type="checkbox"],
        input[type="radio"] {
            accent-color: var(--bg-sidebar, #123c1b);
            flex: 0 0 auto;
            height: 16px;
            margin: 0;
            padding: 0;
            width: 16px;
        }

        textarea {
            min-height: 68px;
            resize: vertical;
        }

        .btn {
            border: 0;
            border-radius: 8px;
            color: #fff;
            cursor: pointer;
            display: inline-block;
            font-family: inherit;
            font-size: 13px;
            padding: 10px;
            text-align: center;
            text-decoration: none;
        }

        .btn-primary { background: var(--bg-sidebar, #123c1b); }
        .btn-secondary { background: rgba(26, 157, 0, 0.08); color: var(--text-secondary, #123c1b); }
        .btn-danger { background: var(--status-danger-text, #b42318); }
        .list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .list-item {
            border: 1px solid var(--divider, #edf4eb);
            border-radius: 8px;
            padding: 12px;
        }

        .timeline-item {
            border-left: 3px solid var(--accent, #1A9D00);
            padding: 0 0 16px 12px;
        }

        .timeline-item:last-child {
            padding-bottom: 0;
        }

        .timeline-scroll {
            max-height: 560px;
            overflow-y: auto;
        }

        .muted {
            color: var(--text-muted, #536052);
            font-size: 13px;
        }

        .inline-form {
            display: grid;
            gap: 10px;
            margin-bottom: 12px;
        }

        @media (max-width: 900px) {
            .grid,
            .details-grid {
                grid-template-columns: 1fr;
            }
        }
        .legacy-readonly-mode .case-detail-view form,
        .legacy-readonly-mode .case-detail-view button,
        .legacy-readonly-mode .case-detail-view .legacy-review,
        .legacy-readonly-mode .case-detail-view a[href*="legacy-cases/edit"] { display:none !important; }
        .case-section-nav { display:flex; gap:8px; overflow-x:auto; padding:10px 0 18px; position:sticky; top:0; z-index:5; background:var(--bg-page, #f5f7f4); }
        .case-section-tab { background:var(--surface-primary, #fff); border:1px solid var(--border-primary, #dce5da); border-radius:8px; color:var(--text-secondary, #123c1b); cursor:pointer; font:inherit; font-size:13px; font-weight:600; min-height:42px; padding:9px 16px; white-space:nowrap; }
        .case-section-tab:hover { background:rgba(26, 157, 0, .08); }
        .case-section-tab.active { background:var(--bg-sidebar, #123c1b); border-color:var(--bg-sidebar, #123c1b); color:#fff; }
        .case-section-tab:focus-visible { outline:3px solid rgba(26, 157, 0, .3); outline-offset:2px; }
        .legacy-readonly-mode .case-detail-view [data-case-tab-nav] button { display:inline-block !important; }
        .case-detail-view [data-case-tab][hidden], .case-detail-view > .grid[hidden], .case-detail-view > .grid > [hidden] { display:none !important; }
        .case-tab-empty { background:var(--surface-primary, #fff); border:1px solid var(--border-primary, #dce5da); border-radius:10px; color:var(--text-muted, #637162); margin:0 0 16px; padding:20px; text-align:center; }
        .readonly-notice { background:var(--surface-accent, #eef8ec); border:1px solid var(--border-primary, #dce5da); border-radius:8px; color:var(--text-secondary, #123c1b); font-size:12.5px; margin-bottom:14px; padding:9px 12px; }
    </style>
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=20261019a">
</head>

<body class="{{ $readOnlyDetails ? 'legacy-readonly-mode' : '' }}">
    <div class="dashboard-shell">
        @include('layouts.sidebar')
        <div class="legacy-show-page app-content">
            @include('layouts.topbar', ['pageTitle' => 'Migrated Case ' . $case['case_number']])

            <main class="case-wrap case-detail-view">
                <div style="margin-bottom:14px">
                    <a class="btn btn-secondary" href="{{ $caseBackUrl ?? route('cases.index') }}"><i class="bi bi-arrow-left"></i> {{ $caseBackLabel ?? 'Back to Case Management' }}</a>
                    @if ($canEdit && (!$awaitingApproval || ($case['migration_review_status'] ?? '') === 'Returned for Revision'))
                        <a class="btn btn-primary" href="{{ route('legacy_cases.edit') }}?id={!! (int) $case['complaint_id'] !!}"><i class="bi bi-pencil"></i> Edit Migrated Case</a>
                    @endif
                </div>
                @if ($readOnlyDetails)
                    <div class="readonly-notice" role="status"><i class="bi bi-eye"></i> Read-only migrated case details. Workflow controls and editable forms are hidden.</div>
                @endif

                @if ($awaitingApproval)
                    <div class="alert alert-warning">
                        <strong>{!! ($case['migration_review_status'] ?? '') === 'Returned for Revision' ? 'Returned for Revision.' : 'Pending Review.' !!}</strong>
                        {!! ($case['migration_review_status'] ?? '') === 'Returned for Revision' ? 'Review the requested corrections below before editing and resubmitting this migrated case.' : 'This migrated case has been sent to the Head of SDRU for review.' !!}                        @if ($revisionFeedback)
                            <div><strong>Information to revise:</strong> {{ implode(', ', $revisionFeedback['sections']) }}</div>
                            <div><strong>Head's instructions:</strong> {!! nl2br(h($revisionFeedback['instructions'])) !!}</div>
                        @endif
                    </div>
                @elseif ($approvalNotice)
                    <div class="alert alert-success" data-inline-alert>Approved by the SDRU head on {{ date('M d, Y h:i A', strtotime($approvalNotice['reviewed_at'])) }}.</div>
                @endif

                @if ($canApprove && $creationApproval && ($creationApproval['status'] ?? '') === 'Pending')
                    <section class="panel" id="legacy-approval">
                        <h2>Head Review — Migrated Case</h2>
                        <div class="case-summary-item"><div class="label">Requested by</div><div class="value">{{ person_name($case['submitted_by_first_name'] ?? '', $case['submitted_by_last_name'] ?? '') }}</div></div>
                        <form id="legacyApprovalForm" class="action-form" method="POST" action="{{ route('legacy_cases.show') }}?id={!! (int) $case['complaint_id'] !!}" data-sicms-validate>
                            @darisCsrf
                            <input type="hidden" name="legacy_action" value="approval_decision">
                            <input type="hidden" name="approval_id" value="{!! (int) $creationApproval['approval_id'] !!}">
                            <div style="display:flex;gap:8px;flex-wrap:wrap">
                                <button class="btn btn-primary" type="submit" name="approval_decision" value="approve" data-confirm-title="Approve this migrated case?" data-confirm="This approves the migration record without changing its historical case status." data-confirm-button="Yes, Approve" data-sicms-processing-label="Approving..."><i class="bi bi-check2-circle"></i> Approve Migrated Case</button>
                                <button class="btn btn-secondary" type="button" id="openRevisionRequest"><i class="bi bi-arrow-counterclockwise"></i> Return for Revision</button>
                            </div>
                        </form>
                    </section>
                    <div id="revisionRequestModal" class="legacy-review" hidden role="dialog" aria-modal="true" aria-labelledby="revisionRequestTitle">
                                <div class="legacy-review-card revision-request-card">
                                    <div class="review-heading"><div><span class="review-kicker">Head of SDRU Review</span><h2 id="revisionRequestTitle">Return Migrated Case for Revision</h2><p>Select every area that needs correction and provide clear instructions for SDRU Staff.</p></div><button type="button" class="review-close" id="closeRevisionRequest" aria-label="Close">&times;</button></div>
                                    <fieldset class="revision-section-picker">
                                        <legend>Information needing revision <span class="required">*</span></legend>
                                        @foreach (['Case Information', 'Complainant Information', 'Respondents', 'Witnesses', 'Incident Details', 'Classification', 'College / Program / Section', 'Hearings', 'Actions / Outcome', 'Attachments / Evidence', 'Other Information'] as $section)
                                            <label><input type="checkbox" form="legacyApprovalForm" name="revision_sections[]" value="{{ $section }}"> <span>{{ $section }}</span></label>
                                        @endforeach
                                    </fieldset>
                                    <div class="field revision-instruction-field"><label for="reviewRemarks">Revision Instruction / Reason <span class="required">*</span></label><textarea id="reviewRemarks" form="legacyApprovalForm" name="review_remarks" rows="5" placeholder="Explain what must be corrected and what information is expected."></textarea></div>
                                    <div class="form-actions"><button class="btn btn-secondary" type="button" id="cancelRevisionRequest">Cancel</button><button class="btn btn-primary" type="submit" form="legacyApprovalForm" name="approval_decision" value="reject" id="submitRevisionRequest" data-sicms-success-title="Returned for Revision"><i class="bi bi-send"></i> Return for Revision</button></div>
                                </div>
                            </div>
                @endif

                <header class="case-heading">
                    <div><h1>{{ $case['case_number'] }}</h1><p>Historical / digitized record</p></div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap"><span class="status">Historical: {{ $case['status'] }}</span><span class="status">Migration Review: {{ $case['migration_review_status'] ?: 'Not Required' }}</span></div>
                </header>
                <nav class="case-section-nav" aria-label="Case detail views" data-case-tab-nav>
                    <button class="case-section-tab active" type="button" data-case-tab-target="overview" aria-pressed="true">Overview</button>
                    <button class="case-section-tab" type="button" data-case-tab-target="complaint" aria-pressed="false">Complaint</button>
                    <button class="case-section-tab" type="button" data-case-tab-target="respondent" aria-pressed="false">Respondent</button>
                    <button class="case-section-tab" type="button" data-case-tab-target="witness" aria-pressed="false">Witness</button>
                    <button class="case-section-tab" type="button" data-case-tab-target="updates" aria-pressed="false">Updates</button>
                    <button class="case-section-tab" type="button" data-case-tab-target="timeline" aria-pressed="false">Timeline</button>
                </nav>
                <p class="case-tab-empty" data-case-tab-empty role="status" hidden>No details are available for this view.</p>

                @if ($message)
                    <div class="alert alert-success">{{ $message }}</div>
                @endif
                @if ($errors)
                    <div class="alert alert-error">
                        @foreach ($errors as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <div class="grid migrated-detail-grid">
                    <div>
                        <section class="panel" id="legacy-overview" data-case-tab="overview">
                            <h2>Case Overview</h2>
                            <div class="details-grid">
                                <div class="detail">
                                    <div class="label">Original Case Number</div>
                                    <div class="value">{{ $case['case_number'] }}</div>
                                </div>
                                <div class="detail">
                                    <div class="label">Original Case Date</div>
                                    <div class="value">{{ date('M d, Y', strtotime($case['original_case_date'])) }}</div>
                                </div>
                                <div class="detail">
                                    <div class="label">Case Classification</div>
                                    <div class="value">{{ $case['case_classification'] }}</div>
                                </div>
                                <div class="detail">
                                    <div class="label">Historical Case Status</div>
                                    <div class="value"><span class="status status-{{ status_class($case['status']) }}">{{ $case['status'] }}</span></div>
                                </div>
                                <div class="detail">
                                    <div class="label">Migration Review Status</div>
                                    <div class="value"><span class="status">{{ $case['migration_review_status'] ?: 'Not Required' }}</span></div>
                                </div>
                                <div class="detail">
                                    <div class="label">Source Document</div>
                                    <div class="value">{{ $case['legacy_entry_source'] ?: 'Not indicated' }}</div>
                                </div>
                                <div class="detail">
                                    <div class="label">Digitized On</div>
                                    <div class="value">{{ date('M d, Y h:i A', strtotime($case['created_at'])) }}</div>
                                </div>
                                <div class="detail">
                                    <div class="label">Incident Date</div>
                                    <div class="value">{{ $case['incident_datetime'] ? date('M d, Y h:i A', strtotime($case['incident_datetime'])) : 'Not provided' }}</div>
                                </div>
                                <div class="detail">
                                    <div class="label">Incident Location</div>
                                    <div class="value">{{ $case['incident_location'] ?: 'Not provided' }}</div>
                                </div>
                                <div class="detail full">
                                    <div class="label">Case Description</div>
                                    <div class="value">{!! nl2br(h($case['complaint_details'])) !!}</div>
                                </div>
                            </div>
                        </section>

                        <section class="panel" id="legacy-people" data-case-tab="complaint">
                            <h2>People Involved &mdash; Complainant</h2>
                            <div class="details-grid">
                                <div class="detail">
                                    <div class="label">Name</div>
                                    <div class="value">{{ $case['complainant_name'] }}</div>
                                </div>
                                <div class="detail">
                                    <div class="label">Type</div>
                                    <div class="value">{{ other_label($case['complainant_type'] ?? 'Student', $case['complainant_type_other'] ?? null) }}</div>
                                </div>
                                <div class="detail">
                                    <div class="label">Sex</div>
                                    <div class="value">{{ $case['complainant_gender'] ?: 'Not provided' }}</div>
                                </div>
                                @if (($case['complainant_type'] ?? 'Student') === 'Student')
                                    <div class="detail">
                                        <div class="label">Student Number</div>
                                        <div class="value">{{ $case['complainant_student_no'] }}</div>
                                    </div>
                                    <div class="detail">
                                        <div class="label">College</div>
                                        <div class="value">{{ $case['complainant_college'] }}</div>
                                    </div>
                                    <div class="detail">
                                        <div class="label">Course and Section</div>
                                        <div class="value">{{ trim(($case['complainant_course'] ?? '') . ' ' . (($case['complainant_year_level'] ?? '') ?: \App\Helpers\Courses::yearLevel($case['complainant_section'] ?? '')) . ' ' . ($case['complainant_section'] ?? '')) ?: $case['complainant_course_year'] }}</div>
                                    </div>
                                @elseif (($case['complainant_type'] ?? '') === 'Employee')
                                    <div class="detail">
                                        <div class="label">Employee Number</div>
                                        <div class="value">{{ $case['complainant_employee_no'] }}</div>
                                    </div>
                                    <div class="detail">
                                        <div class="label">Department</div>
                                        <div class="value">{{ $case['complainant_department'] }}</div>
                                    </div>
                                    <div class="detail">
                                        <div class="label">Position</div>
                                        <div class="value">{{ $case['complainant_position'] }}</div>
                                    </div>
                                @elseif (($case['complainant_type'] ?? '') === 'Private Individual')
                                    <div class="detail">
                                        <div class="label">Relationship</div>
                                        <div class="value">{{ other_label($case['complainant_relationship'] ?? '', $case['complainant_relationship_other'] ?? null) }}</div>
                                    </div>
                                @elseif (($case['complainant_type'] ?? '') === 'Others')
                                    <div class="detail">
                                        <div class="label">Affiliation</div>
                                        <div class="value">{{ $case['complainant_affiliation'] }}</div>
                                    </div>
                                    <div class="detail">
                                        <div class="label">Purpose</div>
                                        <div class="value">{{ $case['complainant_purpose'] }}</div>
                                    </div>
                                @endif
                                <div class="detail">
                                    <div class="label">Email</div>
                                    <div class="value">{{ $case['complainant_email'] }}</div>
                                </div>
                                <div class="detail">
                                    <div class="label">Contact</div>
                                    <div class="value">{{ $case['complainant_contact'] }}</div>
                                </div>
                            </div>
                        </section>

                        <section class="panel" data-case-tab="respondent">
                            <h2>Respondents</h2>
                            <div class="list">
                                @if (empty($respondents))
                                    <div class="muted">No respondents recorded.</div>
                                @endif
                                @foreach ($respondents as $respondent)
                                    @php $rtype = $respondent['respondent_type'] ?? 'Student'; @endphp
                                    <div class="list-item">
                                        <strong>{{ $respondent['full_name'] }} <span class="muted">({{ other_label($rtype, $respondent['respondent_type_other'] ?? null) }})</span></strong>
                                        @if (!empty($respondent['student_no']))<div class="muted">Student Number: {{ $respondent['student_no'] }}</div>@endif
                                        @if (!empty($respondent['employee_no']))<div class="muted">Employee Number: {{ $respondent['employee_no'] }}</div>@endif
                                        @if (!empty($respondent['college']))<div class="muted">College: {{ $respondent['college'] }}</div>@endif
                                        @if (!empty($respondent['course_year']))<div class="muted">Course and Section: {{ $respondent['course_year'] }}</div>@endif
                                        @if (!empty($respondent['office_department']))<div class="muted">Department: {{ $respondent['office_department'] }}</div>@endif
                                        @if (!empty($respondent['position']))<div class="muted">Position: {{ $respondent['position'] }}</div>@endif
                                        @if (!empty($respondent['affiliation']))<div class="muted">Affiliation: {{ $respondent['affiliation'] }}</div>@endif
                                        @if (!empty($respondent['contact_info']))<div class="muted">Contact: {{ $respondent['contact_info'] }}</div>@endif
                                        @if (!empty($respondent['details']))<div class="value">{{ $respondent['details'] }}</div>@endif
                                    </div>
                                @endforeach
                            </div>
                        </section>

                        <section class="panel" data-case-tab="witness">
                            <h2>Witnesses</h2>
                            <div class="list">
                                @if (empty($witnesses))
                                    <div class="muted">No witnesses recorded.</div>
                                @endif
                                @foreach ($witnesses as $witness)
                                    @php $wtype = $witness['person_type'] ?? 'Private Individual'; @endphp
                                    <div class="list-item">
                                        <strong>{{ $witness['full_name'] }} <span class="muted">({{ other_label($wtype, $witness['person_type_other'] ?? null) }})</span></strong>
                                        @if (!empty($witness['student_no']))<div class="muted">Student Number: {{ $witness['student_no'] }}</div>@endif
                                        @if (!empty($witness['contact_info']))<div class="muted">Contact: {{ $witness['contact_info'] }}</div>@endif
                                        @if (!empty($witness['statement']))<div class="value" style="white-space:pre-line">{{ $witness['statement'] }}</div>@endif
                                    </div>
                                @endforeach
                            </div>
                        </section>

                        <section class="panel" id="legacy-evidence" data-case-tab="complaint">
                            <h2>Evidence Attachments</h2>
                            <div class="list">
                                @if (empty($evidence) && empty($evidenceLinks))
                                    <div class="muted">No evidence uploaded.</div>
                                @endif
                                @foreach ($evidenceLinks as $link)
                                    <div class="list-item">
                                        <x-evidence-links :links="[$link]" />
                                        <div class="muted">Evidence link &middot; added {{ date('M d, Y', strtotime($link['added_at'])) }}</div>
                                    </div>
                                @endforeach
                                @foreach ($evidence as $file)
                                    <div class="list-item">
                                        <strong>{{ $file['original_filename'] }}</strong>
                                        <div class="muted">{{ ucfirst($file['doc_type'] ?: 'supporting') }} &middot; {{ number_format($file['file_size'] / 1024, 1) }} KB &middot; {{ date('M d, Y', strtotime($file['uploaded_at'])) }}</div>
                                        <div style="display:flex;gap:8px;margin-top:8px">
                                            <a class="btn btn-secondary" target="_blank" href="{{ route('complaints.attachment') }}?id={!! (int) $file['evidence_id'] !!}&amp;mode=view">View</a>
                                            <a class="btn btn-secondary" href="{{ route('complaints.attachment') }}?id={!! (int) $file['evidence_id'] !!}&amp;mode=download">Download</a>
                                        </div>
                                    </div>
                                @endforeach

                                @if ($canEdit && !$awaitingApproval)
                                    <form class="inline-form" method="POST" enctype="multipart/form-data" action="{{ route('legacy_cases.show') }}?id={!! (int) $case['complaint_id'] !!}" data-sicms-validate>
                                        @darisCsrf
                                        <input type="hidden" name="legacy_action" value="add_evidence">
                                        <label class="label" for="legacyEvidenceSingle">Upload additional document</label>
                                        <p class="muted" id="legacyEvidenceSingleLimits" style="font-size:12px;margin:0 0 6px">Allowed file types: {{ \App\Services\FileUploadService::typesLabel() }}. Maximum size: {{ \App\Services\FileUploadService::MAX_MB }} MB.</p>
                                        <input type="file" id="legacyEvidenceSingle" name="evidence_single" required accept="{{ \App\Services\FileUploadService::acceptAttribute() }}" aria-describedby="legacyEvidenceSingleLimits"
                                            data-sicms-size-mb="{{ \App\Services\FileUploadService::MAX_MB }}" data-sicms-accept-ext="{{ \App\Services\FileUploadService::acceptAttribute() }}">
                                        <select name="doc_type">
                                            <option value="supporting">Supporting</option>
                                            <option value="resolution">Resolution</option>
                                        </select>
                                        <button class="btn btn-primary" type="submit" data-sicms-processing-label="Uploading Document..." data-sicms-processing-modal="true">Upload Document</button>
                                    </form>
                                @endif
                            </div>
                        </section>

                        <section class="panel" data-case-tab="updates">
                            <h2>Outcome &amp; Resolution</h2>
                            <div class="details-grid">
                                <div class="detail">
                                    <div class="label">Case Outcome</div>
                                    <div class="value">{{ $case['legacy_outcome'] ?: 'Not indicated' }}</div>
                                </div>
                                <div class="detail">
                                    <div class="label">Resolution Date</div>
                                    <div class="value">{{ $case['resolution_date'] ? date('M d, Y', strtotime($case['resolution_date'])) : 'Not indicated' }}</div>
                                </div>
                                <div class="detail full">
                                    <div class="label">Action Taken</div>
                                    <div class="value">{!! nl2br(h($case['action_taken'] ?: 'Not indicated')) !!}</div>
                                </div>
                                <div class="detail full">
                                    <div class="label">Remarks / Notes</div>
                                    <div class="value">{!! nl2br(h($case['remarks_notes'] ?: 'Not indicated')) !!}</div>
                                </div>
                            </div>
                        </section>

                        <section class="panel" id="legacy-hearings" data-case-tab="timeline">
                            <h2>Hearings</h2>
                            <div class="list">
                                @if (empty($hearings))
                                    <div class="muted">No hearings recorded for this case.</div>
                                @endif
                                @foreach ($hearings as $hearing)
                                    <div class="list-item">
                                        <strong>{{ date('M d, Y - h:i A', strtotime($hearing['hearing_datetime'])) }}</strong>
                                        <div class="muted">{{ $hearing['status'] }} &middot; {{ $hearing['venue'] }}</div>
                                        @if (!empty($hearing['remarks']))<div class="value">{!! nl2br(h($hearing['remarks'])) !!}</div>@endif
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    </div>

                </div>
            </main>
        </div>
    </div>
<script>
(() => {
    const nav = document.querySelector('[data-case-tab-nav]');
    if (!nav) return;

    const buttons = Array.from(nav.querySelectorAll('[data-case-tab-target]'));
    const grid = document.querySelector('.case-detail-view > .grid');
    const emptyState = document.querySelector('[data-case-tab-empty]');
    let activeTab = 'overview';

    const entries = () => Array.from(document.querySelectorAll('[data-case-tab]')).map((element) => ({
        element,
        tab: element.dataset.caseTab,
        unavailable: element.dataset.caseTabUnavailable === 'true'
    }));

    const selectTab = (tab, focusButton = false) => {
        activeTab = tab;
        const tabEntries = entries();
        let visibleCount = 0;

        tabEntries.forEach(({ element, tab: entryTab }) => {
            if (element.dataset.caseTabUnavailable === undefined) {
                element.dataset.caseTabUnavailable = String(element.hidden);
            }
            const visible = entryTab === tab && element.dataset.caseTabUnavailable !== 'true';
            element.hidden = !visible;
            if (visible) visibleCount++;
        });

        buttons.forEach((button) => {
            const selected = button.dataset.caseTabTarget === tab;
            button.classList.toggle('active', selected);
            button.setAttribute('aria-pressed', String(selected));
            if (selected && focusButton) button.focus();
        });

        if (grid) {
            let visibleColumns = 0;
            Array.from(grid.children).forEach((column) => {
                const hasVisibleCard = tabEntries.some(({ element, tab: entryTab }) =>
                    entryTab === tab && !element.hidden && column.contains(element));
                column.hidden = !hasVisibleCard;
                if (hasVisibleCard) visibleColumns++;
            });
            grid.classList.toggle('case-grid-single-column', visibleColumns === 1);
            grid.hidden = visibleColumns === 0;
        }

        if (emptyState) emptyState.hidden = visibleCount > 0;
    };

    buttons.forEach((button, index) => {
        button.addEventListener('click', () => selectTab(button.dataset.caseTabTarget));
        button.addEventListener('keydown', (event) => {
            if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
            event.preventDefault();
            const next = event.key === 'Home' ? 0
                : event.key === 'End' ? buttons.length - 1
                : (index + (event.key === 'ArrowRight' ? 1 : buttons.length - 1)) % buttons.length;
            selectTab(buttons[next].dataset.caseTabTarget, true);
        });
    });

    selectTab(activeTab);
})();
</script>
@if (($_GET['submitted'] ?? '') === '1')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const options = { title: 'Migrated Case Submitted Successfully', text: 'The migrated case has been submitted successfully and will be sent to the Head of SDRU for review and approval.', icon: 'success', confirmButtonText: 'View Migrated Case' };
    (window.DARISAlert?.fire(options) || window.Swal?.fire(options));
});
</script>
@endif
@if ($canApprove && $creationApproval && ($creationApproval['status'] ?? '') === 'Pending')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('#legacy-approval form');
    if (!form) return;
    const modal = document.getElementById('revisionRequestModal');
    const openButton = document.getElementById('openRevisionRequest');
    const submitButton = document.getElementById('submitRevisionRequest');
    const sectionBoxes = modal.querySelectorAll('input[name="revision_sections[]"]');
    const remarksField = modal.querySelector('#reviewRemarks');
    let submitting = false;
    const closeModal = () => { modal.hidden = true; document.body.style.overflow = ''; };
    openButton.addEventListener('click', () => { modal.hidden = false; document.body.style.overflow = 'hidden'; modal.querySelector('input,textarea')?.focus(); });
    document.getElementById('closeRevisionRequest').addEventListener('click', closeModal);
    document.getElementById('cancelRevisionRequest').addEventListener('click', closeModal);
    modal.addEventListener('click', event => { if (event.target === modal) closeModal(); });
    submitButton.addEventListener('click', async (event) => {
        if (submitting) { event.preventDefault(); return; }
        const selected = sectionBoxes.length ? [...sectionBoxes].filter(box => box.checked) : [];
        const instructions = remarksField.value.trim();
        event.preventDefault();
        if (!selected.length || !instructions) {
            window.DARISAlert?.toast('warning', 'Revision Details Required', 'Select at least one section and provide revision instructions.');
            if (!selected.length) sectionBoxes[0]?.focus(); else remarksField.focus();
            return;
        }
        const options = { icon:'warning', title:'Return this migrated case for revision?', text:'SDRU Staff will see the selected sections and your instructions.', showCancelButton:true, confirmButtonText:'Return for Revision', cancelButtonText:'Continue Reviewing', reverseButtons:true, confirmButtonColor:'#c0392b' };
        const result = await (window.DARISAlert?.fire(options) || window.Swal.fire(options));
        if (!result.isConfirmed) return;
        submitting = true;
        submitButton.disabled = true;
        openButton.disabled = true;
        submitButton.innerHTML = '<span class="sicms-processing-spinner" aria-hidden="true"></span> Returning...';
        window.DARISAlert?.processing('Returning Migrated Case...');
        form.requestSubmit(submitButton);
    });
});
</script>
@endif
@if ($errors)
<script>window.addEventListener('DOMContentLoaded',()=>window.DARISAlert?.toast('error','Unable to Complete Migrated Case Review',{!! json_encode(implode(' ', array_map('strval', $errors)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},{timer:7000}));</script>
@endif
@if ($message && ($_GET['submitted'] ?? '') !== '1')
<script>window.addEventListener('DOMContentLoaded',()=>{if(window.__sicmsAjaxRendered)return;window.DARISAlert?.toast('success','Migrated Case Updated',{!! json_encode((string) $message, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!})});</script>
@endif
</body>

</html>
