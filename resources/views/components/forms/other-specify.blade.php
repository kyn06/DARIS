{{--
    "Specify [Field]" input shown only when its controlling choice is Other/Others.

    for       CSS selector of the controlling select/radios, resolved inside the
              nearest [data-other-scope] (or the form). Omit it when another
              script already shows/hides the field (e.g. type-specific fields).
    values    comma-separated choices that show the field (default "Other,Others")
    shown     initial visibility (server-side render)
    required  whether a value is required while shown (false for an unchanged
              historical record saved before specifications were required)
    textarea  render a textarea instead of a text input
    keepEnabled  for list-style fields (name="x[]"): while hidden the input is
              cleared and not required instead of disabled, so every row still
              posts one value and the lists stay aligned
--}}
@props(['name', 'label', 'value' => '', 'for' => null, 'values' => 'Other,Others', 'shown' => false,
        'required' => true, 'textarea' => false, 'inputId' => null, 'placeholder' => null, 'keepEnabled' => false])
@php
    $inputId = $inputId ?? ('specify-' . trim(preg_replace('/[^A-Za-z0-9_-]+/', '-', $name), '-') . (str_ends_with($name, '[]') ? '-' . bin2hex(random_bytes(3)) : ''));
    $placeholder = $placeholder ?? 'Specify ' . strtolower($label);
@endphp
<div {{ $attributes->class(['field', 'other-specify-field']) }} data-other-specify-field
    @if ($for) data-other-for="{{ $for }}" data-other-values="{{ $values }}" @endif
    @if ($keepEnabled) data-other-keep-enabled="1" @endif
    @unless ($shown) hidden @endunless>
    <label for="{{ $inputId }}">Specify {{ $label }} @if ($required)<span class="required">*</span>@endif</label>
    @if ($textarea)
        <textarea id="{{ $inputId }}" name="{{ $name }}" rows="3" maxlength="{{ \App\Helpers\OtherOption::MAX_LENGTH }}" placeholder="{{ $placeholder }}"
            @if ($required) data-required="1" @endif @required($required && $shown) @disabled(!$shown && !$keepEnabled)>{{ $value }}</textarea>
    @else
        <input type="text" id="{{ $inputId }}" name="{{ $name }}" value="{{ $value }}" maxlength="{{ \App\Helpers\OtherOption::MAX_LENGTH }}" placeholder="{{ $placeholder }}"
            autocomplete="off" @if ($required) data-required="1" @endif @required($required && $shown) @disabled(!$shown && !$keepEnabled)>
    @endif
</div>
