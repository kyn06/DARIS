{{-- Typed Year & Section (e.g. "BSIT 4-2", "DVM 6-1"); rules in App\Helpers\Courses. --}}
@props(['name', 'value' => '', 'required' => false, 'placeholder' => null])
<input type="text" name="{{ $name }}" value="{{ $value }}"
    maxlength="{{ \App\Helpers\Courses::SECTION_MAX_LENGTH }}"
    placeholder="{{ $placeholder ?? \App\Helpers\Courses::SECTION_PLACEHOLDER }}"
    pattern="{{ \App\Helpers\Courses::SECTION_HTML_PATTERN }}"
    title="{{ \App\Helpers\Courses::SECTION_HINT }}"
    autocomplete="off" spellcheck="false" data-year-section
    {{ $attributes }} @required($required)>
