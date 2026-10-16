{{--
    The standard College/Office/Department field (choices: App\Helpers\Affiliations).
    A searchable grouped select (public/js/searchable-select.js adds the search
    panel). A value recorded before the list existed stays selected as
    "previously recorded" so saving the form unchanged never converts or erases it.
    allowLegacy=false on forms that create a new record (registration, activation,
    a new staff-encoded complaint): an unlisted posted value is shown as no selection.
--}}
@props(['name', 'value' => '', 'placeholder' => \App\Helpers\Affiliations::PLACEHOLDER, 'required' => false, 'disabled' => false, 'allowLegacy' => true])
@php
    $value = trim((string) $value);
    $legacyValue = $allowLegacy && \App\Helpers\Affiliations::isLegacy($value) ? $value : null;
@endphp
<select name="{{ $name }}" {{ $attributes }} data-searchable data-search-placeholder="Search colleges and offices"
    data-search-empty="No college or office matches your search." @required($required) @disabled($disabled)>
    <option value="">{{ $placeholder }}</option>
    @if ($legacyValue !== null)
        <optgroup label="Previously recorded">
            <option value="{{ $legacyValue }}" selected>{{ $legacyValue }} (previously recorded)</option>
        </optgroup>
    @endif
    @foreach (\App\Helpers\Affiliations::groups() as $group => $options)
        <optgroup label="{{ $group }}">
            @foreach ($options as $option)
                <option value="{{ $option['value'] }}" data-keywords="{{ $option['keywords'] }}" @selected($value === $option['value'])>{{ $option['label'] }}</option>
            @endforeach
        </optgroup>
    @endforeach
</select>
