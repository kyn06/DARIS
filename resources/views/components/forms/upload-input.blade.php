{{--
    A plain file input with the actual upload rules shown beside it
    (FileUploadService: allowed types, size per file, files per submission).
    Used by the case-update, progress, reformation-report and counter-statement
    uploads; the complaint forms use <x-forms.evidence-field>.

    id, name, label  the input and its label
    multiple         allow several files (name should then end with [])
    required         the input is required
    labelClass       class of the <label> (default "case-modal-label")
--}}
@props(['id', 'name', 'label', 'multiple' => false, 'required' => false, 'labelClass' => 'case-modal-label'])
@php $service = \App\Services\FileUploadService::class; @endphp
<label class="{{ $labelClass }}" for="{{ $id }}">{{ $label }}</label>
<p class="upload-limits" id="{{ $id }}-limits" style="color:var(--text-muted,#657064);font-size:12px;line-height:1.45;margin:0 0 6px">
    Allowed file types: <strong>{{ $service::typesLabel() }}</strong>. Maximum size: <strong>{{ $service::MAX_MB }} MB per file</strong>@if ($multiple) (up to {{ $service::MAX_FILES }} files)@endif.
</p>
<input {{ $attributes->merge(['id' => $id, 'type' => 'file', 'name' => $name]) }} accept="{{ $service::acceptAttribute() }}" aria-describedby="{{ $id }}-limits"
    data-sicms-size-mb="{{ $service::MAX_MB }}" data-sicms-accept-ext="{{ $service::acceptAttribute() }}"
    @if ($multiple) multiple data-sicms-max-files="{{ $service::MAX_FILES }}" data-sicms-total-mb="{{ $service::maxTotalMb() }}" @endif
    @required($required)>
