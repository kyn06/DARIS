{{--
    Message slot under one sign-in / Create Account field (filled by the server
    here, or by public/js/inline-validation.js). $fieldErrors: field => [messages].
--}}
@php $messages = (array) ($fieldErrors[$field] ?? []); @endphp
<p class="auth-error" id="{{ $field }}-error" data-field-error aria-live="polite" @if (!$messages) hidden @endif>
    @if ($messages)<i class="bi bi-exclamation-circle" aria-hidden="true"></i><span>{{ implode(' ', $messages) }}</span>@endif
</p>
