{{--
    Identity details of a respondent/witness on case pages ($person row, $kind).
    Unknown persons show their identifying description; persons identified
    later keep the original description, shown as such.
--}}
@php
    $unknown = ($person['identity_status'] ?? 'known') === 'unknown';
    $description = trim((string) ($person['identifying_description'] ?? ''));
    $identifiedAt = $person['identified_at'] ?? null;
    $identifiedBy = !empty($person['identified_by_account_id']) ? \App\Models\User::findRow((int) $person['identified_by_account_id']) : null;
@endphp
@if ($unknown || $description !== '' || $identifiedAt)
    <div class="person-identity-box {{ $unknown ? 'is-unknown' : 'is-identified' }}">
        @if ($unknown)
            <div class="person-identity-title"><i class="bi bi-incognito"></i> Unidentified {{ $kind === 'witness' ? 'witness' : 'respondent' }}</div>
            <div class="person-identity-text">{!! $description !== '' ? nl2br(e($description)) : '<span class="muted">No identifying description was provided.</span>' !!}</div>
        @else
            @if ($identifiedAt)
                <div class="person-identity-title"><i class="bi bi-person-check"></i> Identified {{ date('M d, Y', strtotime($identifiedAt)) }}{{ $identifiedBy ? ' by ' . trim(($identifiedBy['first_name'] ?? '') . ' ' . ($identifiedBy['last_name'] ?? '')) : '' }}</div>
            @endif
            @if ($description !== '')
                <div class="person-identity-text"><span class="muted">Original identifying description:</span> {!! nl2br(e($description)) !!}</div>
            @endif
        @endif
    </div>
@endif
