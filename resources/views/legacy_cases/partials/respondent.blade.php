{{-- Kept for existing includes; Migrated Cases rows use person-row.blade.php (keyed fields). --}}
@include('legacy_cases.partials.person-row', ['kind' => 'respondent', 'key' => $key ?? null, 'person' => $person ?? []])
