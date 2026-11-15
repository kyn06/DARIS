<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Hearing | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261115a">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { align-items: stretch; justify-content: flex-start; background: var(--bg-page, #f5f7f4); color: var(--text-primary, #172017); padding: 0; }
        .header { background: var(--bg-sidebar, #123c1b); color: #fff; display: flex; justify-content: space-between; padding: 22px 30px; }
        .header h1 { font-size: 24px; }
        .header a { background: var(--surface-primary, #fff); border-radius: 8px; color: var(--text-secondary, #123c1b); padding: 10px 14px; text-decoration: none; }
        .wrap { max-width: 820px; margin: 0 auto; padding: 24px; width: 100%; }
        .panel { background: var(--surface-primary, #fff); border: 1px solid var(--border-primary, #dce5da); border-radius: 8px; padding: 20px; }
        .alert { background: var(--status-danger-bg, #fff5f5); border: 1px solid rgba(180,35,24,.5); border-radius: 8px; color: var(--status-danger-text, #b42318); font-size: 14px; margin-bottom: 18px; padding: 12px 14px; }
        .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .field { display: flex; flex-direction: column; gap: 6px; }
        .field.full { grid-column: 1 / -1; }
        label { color: var(--text-muted, #536052); font-size: 13px; font-weight: 500; }
        input, select, textarea { border: 1px solid var(--input-border, #b9c7b7); border-radius: 8px; font-family: inherit; font-size: 14px; padding: 10px 12px; width: 100%; background: var(--input-bg, #fff); color: var(--text-primary, #172017); }
        textarea { min-height: 110px; resize: vertical; }
        .actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 16px; }
        .btn { border: 0; border-radius: 8px; cursor: pointer; font-family: inherit; font-size: 14px; padding: 11px 16px; text-decoration: none; }
        .btn-secondary { background: rgba(26, 157, 0, 0.08); color: var(--text-secondary, #123c1b); }
        .btn-primary { background: var(--accent, #1A9D00); color: #fff; }
        @media (max-width: 760px) { .grid { grid-template-columns: 1fr; } .header { flex-direction: column; gap: 14px; } }
    </style>
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=20261019a">
    <link rel="stylesheet" href="{{ asset('css/hearings.css') }}?v=20261016d">
</head>

<body>
    <div class="dashboard-shell">
        @include('layouts.sidebar')
        <div class="app-content">
            @include('layouts.topbar', ['pageTitle' => 'Edit Hearing'])

    <main class="wrap hearing-form-page">
        <div class="hearing-form-toolbar">
            <a class="btn btn-primary" href="{{ route('hearings.index') }}"><i class="bi bi-arrow-left"></i> Back to Hearings</a>
        </div>
        @if (!empty($errors))
            <div class="alert">
                @foreach ($errors as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <form class="panel hearing-form-panel" method="POST" action="{{ route('hearings.edit') }}?id={!! (int) $hearing['hearing_id'] !!}" data-sicms-validate>
            @darisCsrf
            <div class="hearing-form-heading">
                <span><i class="bi bi-calendar2-week"></i></span>
                <div><h2>Hearing Details</h2><p>{{ $hearing['case_number'] }}</p></div>
                <span class="status hearing-current-status">{{ $hearing['status'] }}</span>
            </div>
            <div class="grid hearing-form-grid">
                <div class="field full">
                    <label for="complaint_id">Case <span class="required">*</span></label>
                    <select id="complaint_id" name="complaint_id" required>
                        @foreach ($cases as $case)
                            <option value="{!! (int) $case['complaint_id'] !!}" {!! ((int) $selectedComplaintId === (int) $case['complaint_id']) ? 'selected' : '' !!}>
                                {{ $case['case_number'] . ' - ' . $case['complainant_name'] . ' (' . $case['status'] . ')' }}                            </option>
                        @endforeach
                    </select>
                    {!! field_error_html($fieldErrors, 'complaint_id') !!}                </div>
                <div class="field">
                    <label for="hearing_datetime">Date and Time <span class="required">*</span></label>
                    <input id="hearing_datetime" type="datetime-local" name="hearing_datetime" value="{{ $selectedDatetime }}" required {!! strtotime($selectedDatetime) > time() ? ' data-sicms-past="0"' : '' !!}>
                    {!! field_error_html($fieldErrors, 'hearing_datetime') !!}                </div>
                <div class="field">
                    <label for="venue">Venue <span class="required">*</span></label>
                    <input id="venue" name="venue" value="{{ $old['venue'] ?? $hearing['venue'] }}" required>
                    {!! field_error_html($fieldErrors, 'venue') !!}                </div>
                <div class="field full">
                    <label for="google_meet_link">Google Meet Link</label>
                    <input id="google_meet_link" type="url" name="google_meet_link" value="{{ $old['google_meet_link'] ?? $hearing['google_meet_link'] }}">
                    {!! field_error_html($fieldErrors, 'google_meet_link') !!}                </div>
                <div class="field full">
                    <label for="remarks">Remarks</label>
                    <textarea id="remarks" name="remarks">{{ $old['remarks'] ?? $hearing['remarks'] }}</textarea>
                </div>
            </div>
            <div class="actions">
                <button class="btn btn-primary" type="submit" data-confirm-title="Reschedule Hearing?" data-confirm="The updated hearing schedule will replace the current details." data-confirm-button="Yes, Reschedule Hearing" data-sicms-processing-label="Rescheduling Hearing..." data-sicms-processing-modal="true"><i class="bi bi-check2"></i> Save Changes</button>
                <a class="btn btn-secondary" href="{{ route('hearings.index') }}"><i class="bi bi-x"></i> Cancel</a>
            </div>
        </form>
    </main>
        </div>
    </div>
<script>
document.querySelector('.hearing-form-panel button[type="submit"]')?.addEventListener('click', event => {
    const form = event.currentTarget.form;
    const schedule = form?.querySelector('[name="hearing_datetime"]');
    const venue = form?.querySelector('[name="venue"]');
    const missing = !schedule?.value ? schedule : !venue?.value.trim() ? venue : null;
    if (missing) {
        event.preventDefault();
        const text = missing === schedule ? 'Please provide the new hearing date and time.' : 'Please provide the hearing venue.';
        window.DARISAlert?.toast('warning', 'Hearing Schedule Incomplete', text);
        missing.scrollIntoView({ behavior: 'smooth', block: 'center' });
        window.setTimeout(() => missing.focus(), 180);
        return;
    }
    const formatted = new Date(schedule.value).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' });
    event.currentTarget.dataset.confirm = `The current hearing schedule will change to ${formatted}.`;
});
</script>
</body>

</html>
