{{-- Kept for existing includes; see person-item.blade.php. --}}
@include('complaints.partials.person-item', ['kind' => 'witness', 'key' => $key ?? $index ?? null, 'old' => $old ?? []])
