{{--
    The standard College/Office/Department field (choices: App\Helpers\Affiliations),
    picked in two searchable steps:
      1. College / Institute / Office: the 9 colleges, then the office categories;
      2. a dependent dropdown: the college's departments (optional), or the
         category's specific offices / institutes (required).

    The named <select> below is still the real field: it carries the id, name,
    required/disabled state and every other attribute, holds the submitted value
    (one value, same column as before) and is what other scripts read and set.
    It is visually hidden; public/js/affiliation-picker.js keeps it and the two
    visible dropdowns in sync (including values set by scripts and cloned rows).

    A value recorded before the list existed stays selected as "previously
    recorded" so saving the form unchanged never converts or erases it.
    allowLegacy=false on forms that create a new record (registration, activation,
    a new staff-encoded complaint): an unlisted posted value is shown as no selection.
    requireDepartment=true (account registration): a college alone is not a
    complete answer; the field stays empty until one of its departments is chosen.
--}}
@props(['name', 'value' => '', 'placeholder' => \App\Helpers\Affiliations::PLACEHOLDER, 'required' => false, 'disabled' => false, 'allowLegacy' => true, 'requireDepartment' => false])
@php
    $value = trim((string) $value);
    $legacyValue = $allowLegacy && \App\Helpers\Affiliations::isLegacy($value) ? $value : null;
    $picker = \App\Helpers\Affiliations::picker();
    $located = \App\Helpers\Affiliations::locate($value) ?? ['main' => $legacyValue !== null ? '__legacy__' : '', 'sub' => ''];
    if ($requireDepartment) {
        foreach ($picker['sub'] as $key => $entry) {
            if ($entry['kind'] === 'department') $picker['sub'][$key]['placeholder'] = 'Select Department';
        }
    }
    $subChoice = $picker['sub'][$located['main']] ?? null;
    $visibleClass = trim((string) $attributes->get('class'));
    $mainGroups = collect($picker['main'])->groupBy('group');
@endphp
@once
    <link rel="stylesheet" href="{{ asset('css/searchable-select.css') }}?v=20261016a">
    <script src="{{ asset('js/searchable-select.js') }}?v=20261016a" defer></script>
    <script src="{{ asset('js/affiliation-picker.js') }}?v=2" defer></script>
    <style>
        /* Both dropdowns on one row; they wrap onto two rows only when the field is narrow. */
        .affiliation-picker { align-items: flex-start; display: flex; flex-wrap: wrap; gap: 8px; min-width: 0; position: relative; }
        .affiliation-picker > [data-affiliation-main],
        .affiliation-picker > .affiliation-sub { flex: 1 1 200px; min-width: 0; }
        .affiliation-picker > select.affiliation-value {
            border: 0 !important; clip-path: inset(50%); height: 1px !important; left: 0; margin: 0 !important;
            min-height: 0 !important; opacity: 0; overflow: hidden; padding: 0 !important; pointer-events: none;
            position: absolute; top: 0; white-space: nowrap; width: 1px !important;
        }
        .affiliation-picker .affiliation-sub { display: block; min-width: 0; }
        .affiliation-picker .affiliation-sub > select { width: 100%; }
        .affiliation-picker .affiliation-sub[hidden] { display: none !important; }
        /* Kept for screen readers; the placeholder ("Select Department (optional)") names it on screen. */
        .affiliation-picker .affiliation-sub-label {
            clip-path: inset(50%); height: 1px; overflow: hidden; position: absolute; white-space: nowrap; width: 1px;
        }
        .affiliation-picker select[aria-invalid="true"] { border-color: var(--sicms-danger, #c62828) !important; }
    </style>
@endonce
<div class="affiliation-picker" data-affiliation-picker data-affiliation-map="{{ json_encode($picker['sub']) }}" @if ($requireDepartment) data-require-department @endif>
    <select name="{{ $name }}" {{ $attributes->class(['affiliation-value']) }} data-affiliation-value tabindex="-1" aria-hidden="true" @required($required) @disabled($disabled)>
        <option value="">{{ $placeholder }}</option>
        @if ($legacyValue !== null)
            <option value="{{ $legacyValue }}" selected>{{ $legacyValue }} (previously recorded)</option>
        @endif
        @foreach (\App\Helpers\Affiliations::all() as $option)
            <option value="{{ $option }}" @selected($value === $option)>{{ \App\Helpers\Affiliations::label($option) }}</option>
        @endforeach
    </select>

    <select class="{{ $visibleClass }}" data-affiliation-main data-searchable aria-label="College, institute, or office"
        data-search-placeholder="Search colleges, institutes, and offices" data-search-empty="No college or office matches your search." @disabled($disabled)>
        <option value="">{{ $placeholder }}</option>
        @if ($legacyValue !== null)
            <optgroup label="Previously recorded">
                <option value="__legacy__" selected>{{ $legacyValue }} (previously recorded)</option>
            </optgroup>
        @endif
        @foreach ($mainGroups as $group => $options)
            <optgroup label="{{ $group }}">
                @foreach ($options as $option)
                    <option value="{{ $option['value'] }}" data-keywords="{{ $option['keywords'] }}" @selected($located['main'] === $option['value'])>{{ $option['label'] }}</option>
                @endforeach
            </optgroup>
        @endforeach
    </select>

    <div class="affiliation-sub" data-affiliation-sub-wrap @if (!$subChoice) hidden @endif>
        <span class="affiliation-sub-label" data-affiliation-sub-label>{{ $subChoice['label'] ?? 'Department' }}</span>
        <select class="{{ $visibleClass }}" data-affiliation-sub data-searchable aria-label="{{ $subChoice['label'] ?? 'Department' }}"
            data-search-placeholder="Search" data-search-empty="Nothing matches your search." @disabled($disabled || !$subChoice)
            @required($subChoice && ($subChoice['kind'] === 'office' || $requireDepartment))>
            <option value="">{{ $subChoice['placeholder'] ?? ($requireDepartment ? 'Select Department' : 'Select Department (optional)') }}</option>
            @foreach ($subChoice['options'] ?? [] as $option)
                <option value="{{ $option['value'] }}" data-keywords="{{ $option['keywords'] }}" @selected($located['sub'] === $option['value'])>{{ $option['label'] }}</option>
            @endforeach
        </select>
    </div>
</div>
