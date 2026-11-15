<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hearing Management | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261115a">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=20261019a">
    <link rel="stylesheet" href="{{ asset('css/hearings.css') }}?v=20261016d">
    <style>
        body { align-items: stretch; justify-content: flex-start; background: var(--bg-page, #f5f7f4); color: var(--text-primary, #172017); padding: 0; }
        .page { min-height: 100vh; width: 100%; }
        .header { align-items: center; background: var(--bg-sidebar, #123c1b); color: #fff; display: flex; justify-content: space-between; gap: 16px; padding: 22px 30px; }
        .header h1 { font-size: 24px; margin-bottom: 4px; }
        .header p { color: rgba(255,255,255,0.8); font-size: 13px; }
        .actions { display: flex; gap: 10px; }
        .actions a, .btn { border: 0; border-radius: 8px; cursor: pointer; font-family: inherit; font-size: 14px; text-decoration: none; }
        .hearing-toolbar .actions a { background: linear-gradient(135deg, var(--accent, #1A9D00) 0%, #128000 100%) !important; color: #fff !important; padding: 10px 18px; font-weight: 600; box-shadow: 0 2px 8px rgba(26,157,0,0.18); transition: transform .12s, box-shadow .12s; }
        .hearing-toolbar .actions a:hover { transform: translateY(-1px); box-shadow: 0 4px 14px rgba(26,157,0,0.28); }
        .wrap { max-width: 1180px; margin: 0 auto; padding: 24px; }
        .panel { background: var(--surface-primary, #fff); border: 1px solid var(--border-primary, #dce5da); border-radius: 8px; padding: 18px; }
        .alert { border-radius: 8px; font-size: 14px; margin-bottom: 18px; padding: 12px 14px; }
        .alert-success { background: rgba(26, 157, 0, 0.08); border: 1px solid rgba(26, 157, 0, 0.35); color: var(--status-success-text, #137500); }
        .alert-error { background: var(--status-danger-bg, #fff5f5); border: 1px solid rgba(180, 35, 24, 0.4); color: var(--status-danger-text, #b42318); }
        table { border-collapse: collapse; width: 100%; }
        th, td { border-bottom: 1px solid var(--divider, #e4ece2); font-size: 14px; padding: 12px 10px; text-align: left; vertical-align: top; }
        th { color: var(--text-muted, #536052); font-weight: 600; }
        .status { background: var(--surface-accent, #edf4eb); border-radius: 999px; color: var(--text-primary, #123c1b); display: inline-block; font-size: 12px; padding: 5px 10px; }
        .btn-edit { background: linear-gradient(135deg, var(--accent, #1A9D00) 0%, #128000 100%) !important; color: #fff !important; display: inline-block; padding: 9px 12px; }
        .btn-cancel { background: var(--status-danger-bg, #b42318); color: #fff; padding: 9px 12px; }
        .btn-complete { background: var(--accent, #1A9D00); color: #fff; padding: 9px 12px; }
        .row-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .empty { color: var(--text-muted, #536052); padding: 18px 0; text-align: center; }
        @media (max-width: 900px) { .header { align-items: flex-start; flex-direction: column; } table { display: block; overflow-x: auto; white-space: nowrap; } }
    </style>
</head>

<body>
    <div class="dashboard-shell">
        @include('layouts.sidebar')
        <div class="app-content">
            @include('layouts.topbar', ['pageTitle' => 'Hearing Management'])

        <main class="wrap hearings-page">
            <div class="hearing-toolbar">
                <div><h2>Hearing Schedule</h2><p>{!! count($hearings) !!} hearing record{!! count($hearings) === 1 ? '' : 's' !!}</p></div>
                <div class="actions">
                    <a class="btn btn-primary" href="{{ route('hearings.create') }}"><i class="bi bi-calendar-plus"></i> Schedule Hearing</a>
                    <a class="btn btn-primary" href="{{ route('cases.index') }}"><i class="bi bi-folder2-open"></i> View Cases</a>
                </div>
            </div>
            @if ($message)<div class="alert alert-success">{{ $message }}</div>@endif
            @if (!empty($errors))
                <div class="alert alert-error">
                    @foreach ($errors as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif

            <section class="hearing-summary" aria-label="Hearing summary">
                @foreach ([
                    ['label' => 'Scheduled', 'value' => $scheduledCount, 'icon' => 'bi-calendar-event'],
                    ['label' => 'Hearings Today', 'value' => $todayCount, 'icon' => 'bi-calendar-day'],
                    ['label' => 'Completed', 'value' => $completedCount, 'icon' => 'bi-check2-circle'],
                    ['label' => 'Cancelled', 'value' => $cancelledCount, 'icon' => 'bi-calendar-x'],
                ] as $item)
                    <article class="hearing-summary-card">
                        <div><span>{{ $item['label'] }}</span><strong data-hearing-summary="{!! strtolower(str_replace(['hearings ', ' '], ['', '-'], $item['label'])) !!}">{!! (int) $item['value'] !!}</strong></div>
                        <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                    </article>
                @endforeach
            </section>

            <section class="hearing-calendar-layout">
                <section class="panel hearing-calendar-panel">
                    <div class="hearing-panel-heading hearing-calendar-heading">
                        <div><h2>Calendar</h2><p>{{ $calFirstDay->format('F Y') }}</p></div>
                        <div class="cal-nav">
                            <a class="btn btn-secondary" href="{{ route('hearings.index') }}{{ $calFilterParams(date('Y-m', strtotime($calMonth . '-01 -1 month'))) }}" title="Previous month"><i class="bi bi-chevron-left"></i></a>
                            <a class="btn btn-secondary" href="{{ route('hearings.index') }}{{ $calFilterParams(date('Y-m')) }}">Today</a>
                            <a class="btn btn-secondary" href="{{ route('hearings.index') }}{{ $calFilterParams(date('Y-m', strtotime($calMonth . '-01 +1 month'))) }}" title="Next month"><i class="bi bi-chevron-right"></i></a>
                        </div>
                    </div>
                    <div class="cal-grid">
                        @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $calDow)
                            <div class="cal-dow">{!! $calDow !!}</div>
                        @endforeach
                        @for ($calBlank = 1; $calBlank < $calStartWeekday; $calBlank++)
                            <div class="cal-cell is-empty"></div>
                        @endfor
                        @php
for ($calDay = 1; $calDay <= $calDaysInMonth; $calDay++):
                            $calIsToday = $calMonth === date('Y-m') && $calDay === (int) date('j');
                            $calItems = $hearingsByDay[$calDay] ?? [];
@endphp
                            <div class="cal-cell{!! $calIsToday ? ' is-today' : '' !!}">
                                <div class="cal-daynum">{!! $calDay !!}</div>
                                @foreach (array_slice($calItems, 0, 2) as $calHearing)
                                    <a class="cal-chip{!! $calHearing['status'] === 'Cancelled' ? ' is-cancelled' : '' !!}" href="{{ route('hearings.edit') }}?id={!! (int) $calHearing['hearing_id'] !!}" title="{{ date('M d, h:i A', strtotime($calHearing['hearing_datetime'])) . ' - ' . $calHearing['case_number'] }}">
                                        @if (!empty($calHearing['google_meet_link']))<i class="bi bi-camera-video"></i>@endif
                                        {{ date('g:i', strtotime($calHearing['hearing_datetime'])) }} {{ $calHearing['case_number'] }}                                    </a>
                                @endforeach
                                @if (count($calItems) > 2)
                                    <span class="cal-more">+{!! count($calItems) - 2 !!} more</span>
                                @endif
                            </div>
                        @endfor
                    </div>
                </section>
                <aside class="panel hearing-sync-panel">
                    <div class="hearing-panel-heading">
                        <div><h2>Google Calendar</h2><p>{!! $calendar['connected'] ? h($calendar['email'] ?? 'Connected') : 'Not connected' !!}</p></div>
                    </div>
                    @if (!$calendar['connected'])
                        <div class="cal-sync-empty"><i class="bi bi-google"></i><span>Connect the office calendar in <a href="{{ route('settings.index') }}">Settings</a> to sync hearings automatically.</span></div>
                    @elseif (empty($calendar['upcoming']))
                        <div class="cal-sync-empty"><i class="bi bi-calendar2-check"></i><span>No upcoming synced events.</span></div>
                    @else
                        <ul class="cal-sync-list">
                            @foreach ($calendar['upcoming'] as $calSynced)
                                <li>
                                    <a href="{{ $calSynced['link'] }}" target="_blank" rel="noopener">
                                        <strong>{{ $calSynced['summary'] }}</strong>
                                        <span>{!! $calSynced['start'] ? h(date('M d, h:i A', strtotime($calSynced['start']))) : 'All day' !!}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </aside>
            </section>

            <section class="panel hearing-table-panel">
                <div class="hearing-panel-heading">
                    <div><h2>All Hearings</h2><p>Case hearing activity and status</p></div>
                </div>
                <form id="hearingFilters" method="GET" action="{{ route('hearings.index') }}" style="display:grid;grid-template-columns:minmax(220px,2fr) repeat(2,minmax(150px,1fr)) auto;gap:12px;margin-bottom:16px;align-items:end">
                    <div class="field"><label for="hearing_search">Search</label><div class="sicms-search"><i class="bi bi-search sicms-search-icon" aria-hidden="true"></i><input id="hearing_search" name="search" type="search" placeholder="Case number, student, or venue"></div></div>
                    <div class="field"><label for="hearing_status">Status</label><select id="hearing_status" name="status"><option value="">All Statuses</option><option>Scheduled</option><option>Completed</option><option>Cancelled</option></select></div>
                    <div class="field"><label for="hearing_year">Year</label><select id="hearing_year" name="year"><option value="">All Years</option>@for ($year=(int)date('Y');$year>=2020;$year--)<option>{!! $year !!}</option>@endfor</select></div>
                    <button class="btn btn-secondary" id="resetHearingFilters" type="button">Reset</button>
                </form>
                @if (empty($hearings))
                    <div class="empty hearing-empty"><i class="bi bi-calendar2-x"></i><strong>No hearings found</strong><span>Scheduled hearings will appear here.</span></div>
                @else
                    <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Case Number</th>
                                <th>Complainant</th>
                                <th>Date and Time</th>
                                <th>Venue</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="hearingTableBody">
                            @foreach ($hearings as $hearing)
                                <tr>
                                    <td><a class="hearing-case-link" href="{{ route('cases.show') }}?id={!! (int) $hearing['complaint_id'] !!}">{{ $hearing['case_number'] }}</a></td>
                                    <td><div class="hearing-student"><span class="hearing-avatar" aria-hidden="true">{{ strtoupper(substr($hearing['complainant_name'], 0, 1)) }}</span><strong>{{ $hearing['complainant_name'] }}</strong></div></td>
                                    <td class="hearing-date"><strong>{{ date('M d, Y', strtotime($hearing['hearing_datetime'])) }}</strong><span>{{ date('h:i A', strtotime($hearing['hearing_datetime'])) }}</span></td>
                                    <td>
                                        <div class="hearing-venue"><i class="bi bi-geo-alt"></i><span>{{ $hearing['venue'] }}</span></div>
                                        @if (!empty($hearing['google_meet_link']))
                                            <a class="meet-link" href="{{ $hearing['google_meet_link'] }}" target="_blank" rel="noopener"><i class="bi bi-camera-video"></i> Google Meet</a>
                                        @endif
                                    </td>
                                    <td><span class="status">{{ $hearing['status'] }}</span></td>
                                    <td>
                                        <div class="row-actions">
                                            <a class="btn btn-edit" href="{{ route('hearings.edit') }}?id={!! (int) $hearing['hearing_id'] !!}"><i class="bi bi-pencil"></i> Edit</a>
                                            @if ($hearing['status'] === 'Scheduled')
                                                <form method="POST" action="{{ route('hearings.index') }}" data-confirm-title="Cancel hearing?" data-confirm="This scheduled hearing will be cancelled. Participants may need to be informed of the cancellation." data-confirm-button="Yes, cancel hearing" data-confirm-icon="warning">
                                                    @darisCsrf
                                                    <input type="hidden" name="hearing_id" value="{!! (int) $hearing['hearing_id'] !!}">
                                                    <button class="btn btn-cancel" type="submit" name="hearing_action" value="cancel" data-sicms-processing-label="Cancelling Hearing..." data-sicms-processing-modal="true"><i class="bi bi-x-circle"></i> Cancel</button>
                                                </form>
                                                <form method="POST" action="{{ route('hearings.index') }}">
                                                    @darisCsrf
                                                    <input type="hidden" name="hearing_id" value="{!! (int) $hearing['hearing_id'] !!}">
                                                    <button class="btn btn-complete" type="submit" data-swal-hearing-complete name="hearing_action" value="complete" data-sicms-processing-label="Completing Hearing..." data-sicms-processing-modal="true"><i class="bi bi-check2-circle"></i> Complete</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>
                @endif
            </section>
        </main>
        </div>
    </div>
    <script>
    (()=>{const form=document.getElementById('hearingFilters'),body=document.getElementById('hearingTableBody');if(!form||!body)return;const csrf='{{ \App\Helpers\Security::csrfToken() }}',esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));let timer,request;async function load(){request?.abort();request=new AbortController();form.setAttribute('aria-busy','true');const p=new URLSearchParams(new FormData(form));p.set('ajax','1');try{const r=await fetch(`{{ route('hearings.index') }}?${p}`,{headers:{'X-Requested-With':'XMLHttpRequest'},signal:request.signal});const d=await r.json();if(!d.success)throw Error(d.message);body.innerHTML=d.hearings.length?d.hearings.map(h=>{const actions=h.status==='Scheduled'?`<form method="POST" action="{{ route('hearings.index') }}" data-confirm-title="Cancel Hearing?" data-confirm="This scheduled hearing will be cancelled." data-confirm-button="Yes, Cancel Hearing" data-confirm-icon="warning"><input type="hidden" name="csrf_token" value="${csrf}"><input type="hidden" name="hearing_id" value="${+h.hearing_id}"><button class="btn btn-cancel" data-sicms-processing-label="Cancelling Hearing..." data-sicms-processing-modal="true" name="hearing_action" value="cancel">Cancel</button></form><form method="POST" action="{{ route('hearings.index') }}"><input type="hidden" name="csrf_token" value="${csrf}"><input type="hidden" name="hearing_id" value="${+h.hearing_id}"><button class="btn btn-complete" data-swal-hearing-complete data-sicms-processing-label="Completing Hearing..." data-sicms-processing-modal="true" name="hearing_action" value="complete">Complete</button></form>`:'';return `<tr><td><a class="hearing-case-link" href="{{ route('cases.show') }}?id=${+h.complaint_id}">${esc(h.case_number)}</a></td><td><strong>${esc(h.complainant_name)}</strong></td><td>${esc(new Date(h.hearing_datetime.replace(' ','T')).toLocaleString())}</td><td>${esc(h.venue)}</td><td><span class="status">${esc(h.status)}</span></td><td><div class="row-actions"><a class="btn btn-edit" href="{{ route('hearings.edit') }}?id=${+h.hearing_id}"><i class="bi bi-pencil"></i> Edit</a>${actions}</div></td></tr>`}).join(''):'<tr><td colspan="6" class="empty">No hearings found.</td></tr>';Object.entries(d.summary).forEach(([k,v])=>{const n=document.querySelector(`[data-hearing-summary="${k}"]`);if(n)n.textContent=v});history.replaceState(null,'',form.action)}catch(error){if(error.name!=='AbortError')console.error(error)}finally{form.removeAttribute('aria-busy')}}form.addEventListener('submit',e=>{e.preventDefault();load()});form.querySelectorAll('select').forEach(x=>x.addEventListener('change',load));form.elements.search.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(load,300)});document.getElementById('resetHearingFilters').addEventListener('click',()=>{[...form.elements].forEach(control=>{if(control.name)control.value=''});load()});[...form.elements].forEach(control=>{if(control.name)control.value=''});history.replaceState(null,'',form.action);load()})();
    </script>
    <script>
        @if ($message)
        document.addEventListener('DOMContentLoaded', () => {
            const message = {!! json_encode((string) $message) !!};
            const title = message.toLowerCase().includes('cancel') ? 'Hearing Cancelled'
                : message.toLowerCase().includes('complet') ? 'Hearing Completed'
                : message.toLowerCase().includes('approval') ? 'Hearing Request Submitted'
                : 'Hearing Scheduled';
            (window.DARISAlert?.toast('success', title, message) || Swal.fire({ toast: true, position: 'top', icon: 'success', title, text: message, timer: 4800, showConfirmButton: false, showCloseButton: true, backdrop: false }));
        }, { once: true });
        @elseif (!empty($errors))
        document.addEventListener('DOMContentLoaded', () => {
            const text = {!! json_encode(implode(' ', array_map('strval', $errors))) !!};
            (window.DARISAlert?.toast('error', 'Unable to Update Hearing', text, { timer: 7000 }) || Swal.fire({ toast: true, position: 'top', icon: 'error', title: 'Unable to Update Hearing', text, timer: 7000, showConfirmButton: false, showCloseButton: true, backdrop: false }));
        }, { once: true });
        @endif

        document.addEventListener('click', (event) => {
            const button = event.target.closest('button[data-swal-hearing-complete]');
            if (!button) return;
            event.preventDefault();
            const options = {
                icon: 'question',
                title: 'Record this hearing as completed?',
                text: 'The scheduled hearing will be marked as completed in the case record.',
                showCancelButton: true,
                confirmButtonText: 'Complete Hearing',
                cancelButtonText: 'Cancel',
                reverseButtons: true,
                allowOutsideClick: false
            };
            (window.DARISAlert?.fire(options) || Swal.fire(options)).then((result) => {
                if (result.isConfirmed) button.form.requestSubmit(button);
            });
        });
    </script>
</body>

</html>
