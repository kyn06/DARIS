<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Hearing | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261016d">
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
            @include('layouts.topbar', ['pageTitle' => 'Schedule Hearing'])

    <main class="wrap hearing-form-page">
        <div class="hearing-form-toolbar">
            <a class="btn btn-primary" href="{{ route('hearings.index') }}"><i class="bi bi-arrow-left"></i> Back to Hearings</a>
        </div>
        @if (!empty($errors))
            <div class="alert">
                @foreach ($errors as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <form class="panel hearing-form-panel" method="POST" action="{{ route('hearings.create') }}" data-sicms-validate>
            @darisCsrf
            <div class="hearing-form-heading">
                <span><i class="bi bi-calendar-plus"></i></span>
                <div><h2>Hearing Details</h2><p>New hearing schedule</p></div>
            </div>
            <div class="grid hearing-form-grid">
                <div class="field full">
                    <label for="complaint_id">Case <span class="required">*</span></label>
                    <select id="complaint_id" name="complaint_id" required>
                        <option value="">Select a case</option>
                        @foreach ($cases as $case)
                            <option value="{!! (int) $case['complaint_id'] !!}" {!! (($old['complaint_id'] ?? '') == $case['complaint_id']) ? 'selected' : '' !!}>
                                {{ $case['case_number'] . ' - ' . $case['complainant_name'] . ' (' . $case['status'] . ')' }}                            </option>
                        @endforeach
                    </select>
                    {!! field_error_html($fieldErrors, 'complaint_id') !!}                </div>
                <div class="field">
                    <label for="hearing_datetime">Date and Time <span class="required">*</span></label>
                    <input id="hearing_datetime" type="datetime-local" name="hearing_datetime" value="{{ $old['hearing_datetime'] ?? '' }}" required min="{{ date('Y-m-d\TH:i') }}" data-sicms-past="0">
                    {!! field_error_html($fieldErrors, 'hearing_datetime') !!}                </div>
                <div class="field">
                    <label for="venue">Venue <span class="required">*</span></label>
                    <input id="venue" name="venue" value="{{ $old['venue'] ?? '' }}" required>
                    {!! field_error_html($fieldErrors, 'venue') !!}                </div>
                <div class="field full">
                    <label for="google_meet_link">Google Meet Link</label>
                    <div class="meet-field-row">
                        <input id="google_meet_link" type="url" name="google_meet_link" value="{{ $old['google_meet_link'] ?? '' }}" placeholder="Paste a link or generate one below">
                        <input type="hidden" name="google_event_id" id="google_event_id" value="{{ $old['google_event_id'] ?? '' }}">
                        <button type="button" class="btn btn-secondary" id="generateMeetBtn"><i class="bi bi-camera-video"></i> Generate Meet Link</button>
                    </div>
                    <span class="meet-field-hint" id="meetFieldHint"></span>
                    {!! field_error_html($fieldErrors, 'google_meet_link') !!}                </div>
                <div class="field full">
                    <label for="remarks">Remarks</label>
                    <textarea id="remarks" name="remarks">{{ $old['remarks'] ?? '' }}</textarea>
                </div>
            </div>
            <div class="actions">
                <button class="btn btn-primary" type="submit" data-confirm-title="Schedule Hearing?" data-confirm="The hearing will be scheduled using the selected date and time." data-confirm-button="Yes, Schedule Hearing" data-sicms-processing-label="Scheduling Hearing..." data-sicms-processing-modal="true"><i class="bi bi-calendar-check"></i> Schedule Hearing</button>
                <a class="btn btn-secondary" href="{{ route('hearings.index') }}"><i class="bi bi-x"></i> Cancel</a>
            </div>
        </form>
    </main>
        </div>
    </div>
    <script>
    (()=>{const btn=document.getElementById('generateMeetBtn');if(!btn)return;const form=btn.closest('form'),hint=document.getElementById('meetFieldHint'),link=document.getElementById('google_meet_link'),eventId=document.getElementById('google_event_id');btn.addEventListener('click',async()=>{if(!form)return;hint.textContent='';btn.disabled=true;btn.innerHTML='<i class="bi bi-hourglass-split"></i> Creating...';try{const res=await fetch({!! json_encode(route('hearings.create_meet')) !!},{method:'POST',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},body:new URLSearchParams(new FormData(form))});const data=await res.json();if(!data.success)throw new Error(data.message||'Could not create Meet link.');link.value=data.meet_link||'';eventId.value=data.google_event_id||'';hint.textContent=data.meet_access_restricted?'Meet link generated with restricted access. The connected Google Calendar host must join first; participants must request to join.':'Link attached to the calendar event. Host-first access only applies to Google Meet links.';hint.className='meet-field-hint ok';}catch(err){hint.textContent=err.message;hint.className='meet-field-hint err';}finally{btn.disabled=false;btn.innerHTML='<i class="bi bi-camera-video"></i> Generate Meet Link';}});})();
    </script>
    <script>
    document.querySelector('.hearing-form-panel button[type="submit"]')?.addEventListener('click', event => {
        const form = event.currentTarget.form;
        const schedule = form?.querySelector('[name="hearing_datetime"]');
        const caseField = form?.querySelector('[name="complaint_id"]');
        const venue = form?.querySelector('[name="venue"]');
        const missing = !caseField?.value ? caseField : !schedule?.value ? schedule : !venue?.value.trim() ? venue : null;
        if (missing) {
            event.preventDefault();
            const text = missing === schedule ? 'Please provide the hearing date and time before scheduling.' : missing === caseField ? 'Please select a case before scheduling the hearing.' : 'Please provide the hearing venue before scheduling.';
            window.DARISAlert?.toast('warning', 'Hearing Schedule Incomplete', text);
            missing.scrollIntoView({ behavior: 'smooth', block: 'center' });
            window.setTimeout(() => missing.focus(), 180);
            return;
        }
        const formatted = new Date(schedule.value).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' });
        event.currentTarget.dataset.confirm = `Schedule this hearing for ${formatted}?`;
    });
    </script>
</body>

</html>
