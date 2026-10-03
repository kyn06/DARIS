{{-- Read-only list of stored respondents or witnesses ($kind, $rows). --}}
@php $isWitness = ($kind ?? 'respondent') === 'witness'; @endphp
<div class="people-readonly">
    @forelse ($rows as $row)
        @php $unknown = ($row['identity_status'] ?? 'known') === 'unknown'; @endphp
        <div class="people-readonly-item">
            <strong>{{ person_display_name($row, $isWitness ? 'witness' : 'respondent') }}</strong>
            <span class="muted">
                {{ $unknown ? 'Identity not known' : other_label($row[$isWitness ? 'person_type' : 'respondent_type'] ?? '', $row[$isWitness ? 'person_type_other' : 'respondent_type_other'] ?? null) }}
                · {{ $unknown ? 'Observed sex' : 'Sex' }}: {{ \App\Helpers\Sex::display($row['gender'] ?? '', $unknown ? 'Unknown' : 'Not provided') }}
            </span>
            @if (trim((string) ($row['identifying_description'] ?? '')) !== '')
                <div class="muted">{{ $unknown ? 'Identifying description' : 'Original identifying description' }}: {!! nl2br(e($row['identifying_description'])) !!}</div>
            @endif
            @if ($isWitness && trim((string) ($row['statement'] ?? '')) !== '')
                <div class="muted">Statement: {!! nl2br(e($row['statement'])) !!}</div>
            @endif
        </div>
    @empty
        <p class="muted">{{ $isWitness ? 'No witness reported.' : 'No respondent recorded.' }}</p>
    @endforelse
</div>
