{{--
    The official SDRU decision on a submission (Returned for Revision / Rejected),
    as shown to the complainant or respondent. Only official remarks appear here.

    $decision    ['action', 'date', 'remarks', 'fields' (keys), 'next_step']
    $fieldLabels (optional) field key => label for the items to correct
    $actionUrl   (optional) link to make the correction, with $actionLabel
--}}
@php $returned = ($decision['action'] ?? '') === 'Returned for Revision'; @endphp
<section class="panel sdru-decision {{ $returned ? 'is-returned' : 'is-rejected' }}" id="sdru-decision" role="status">
    <h2><i class="bi {{ $returned ? 'bi-arrow-return-left' : 'bi-x-circle' }}" aria-hidden="true"></i> SDRU Decision: {{ $decision['action'] }}</h2>
    <div class="sdru-decision-meta">{{ date('M d, Y h:i A', strtotime($decision['date'])) }}</div>
    <div class="sdru-decision-label">Official remarks from the SDRU</div>
    <p class="sdru-decision-remarks">{!! $decision['remarks'] !== '' ? nl2br(e($decision['remarks'])) : '<em>No official remarks were recorded for this decision.</em>' !!}</p>
    @if (!empty($decision['fields']))
        <div class="sdru-decision-label">What must be corrected before resubmission</div>
        <ul class="sdru-decision-fields">
            @foreach ($decision['fields'] as $field)<li>{{ $fieldLabels[$field] ?? ucwords(str_replace('_', ' ', $field)) }}</li>@endforeach
        </ul>
    @endif
    <div class="sdru-decision-label">Next step</div>
    <p class="sdru-decision-next">{{ $decision['next_step'] }}</p>
    @if (!empty($actionUrl))
        <a class="btn btn-primary" href="{{ $actionUrl }}"><i class="bi bi-pencil-square" aria-hidden="true"></i> {{ $actionLabel ?? 'Revise' }}</a>
    @endif
</section>
@once
<style>
    .sdru-decision { border-left: 4px solid var(--status-warning-text, #b7791f); }
    .sdru-decision.is-rejected { border-left-color: var(--status-danger-text, #a92c23); }
    .sdru-decision-meta { color: var(--text-muted, #657064); font-size: 12px; margin: -6px 0 10px; }
    .sdru-decision-label { color: var(--text-secondary, #2f4a2c); font-size: 11px; font-weight: 800; letter-spacing: .04em; margin-top: 10px; text-transform: uppercase; }
    .sdru-decision-remarks, .sdru-decision-next { color: var(--text-primary, #172017); font-size: 14px; line-height: 1.55; margin: 4px 0 0; white-space: normal; }
    .sdru-decision-fields { margin: 4px 0 0 18px; font-size: 14px; }
    .sdru-decision .btn { margin-top: 12px; }
</style>
@endonce
