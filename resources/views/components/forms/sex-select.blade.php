{{--
    The standard Sex field (Male / Female). A value recorded before this
    standard (e.g. "Prefer not to say") stays selected as "previously
    recorded" so saving the form unchanged never converts or erases it.
--}}
@props(['name', 'value' => '', 'placeholder' => 'Select Sex', 'required' => false])
@php
    $value = trim((string) $value);
    $legacyValue = \App\Helpers\Sex::isLegacy($value) ? $value : null;
@endphp
<select name="{{ $name }}" {{ $attributes }} @required($required)>
    <option value="">{{ $placeholder }}</option>
    @foreach (\App\Helpers\Sex::OPTIONS as $option)
        <option value="{{ $option }}" @selected($value === $option)>{{ $option }}</option>
    @endforeach
    @if ($legacyValue !== null)
        <option value="{{ $legacyValue }}" selected>{{ $legacyValue }} (previously recorded)</option>
    @endif
</select>
