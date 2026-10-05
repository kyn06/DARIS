{{--
    The one Supporting Evidence field: multiple files (photos, documents,
    scanned letters, referral memos, signed intake forms, ...) plus optional
    Evidence Links. The limits shown come from FileUploadService, the same
    rules the server enforces. public/js/evidence-field.js drives it.

    id         id of the file input (default "evidence")
    name       file input name (default "evidence[]")
    label      label of the file input
    help       (optional) extra guidance under the limits
    links      link values to show (posted values after a failed submit, or a restored draft)
    withLinks  show the Evidence Links list (default true)
    docTypes   per-file Supporting / Resolution document type (Migrated Cases)
    disabled   render the controls disabled (the page enables them)
--}}
@props([
    'id' => 'evidence',
    'name' => 'evidence[]',
    'label' => 'Evidence Files',
    'help' => null,
    'links' => [],
    'withLinks' => true,
    'docTypes' => false,
    'disabled' => false,
])
@php
    $limitsId = $id . '-limits';
    $links = array_values(array_filter(array_map(fn ($link) => is_scalar($link) ? trim((string) $link) : '', (array) $links), fn ($link) => $link !== ''));
    $maxLinks = \App\Helpers\EvidenceLinks::MAX_LINKS;
@endphp
@once
    <link rel="stylesheet" href="{{ asset('css/evidence-field.css') }}?v=2">
@endonce
<div class="evidence-field" data-evidence-field @if ($docTypes) data-evidence-doc-types @endif>
    <div class="field evidence-files">
        <label for="{{ $id }}">{{ $label }} <span class="optional">(optional)</span></label>
        <p class="evidence-limits" id="{{ $limitsId }}">
            <i class="bi bi-info-circle" aria-hidden="true"></i>
            <span>Allowed file types: <strong>{{ \App\Services\FileUploadService::typesLabel() }}</strong>.
                Maximum size: <strong>{{ \App\Services\FileUploadService::MAX_MB }} MB per file</strong>
                (up to {{ \App\Services\FileUploadService::MAX_FILES }} files, {{ \App\Services\FileUploadService::maxTotalMb() }} MB in total).</span>
        </p>
        <input id="{{ $id }}" type="file" name="{{ $name }}" multiple data-evidence-input
            accept="{{ \App\Services\FileUploadService::acceptAttribute() }}"
            data-sicms-size-mb="{{ \App\Services\FileUploadService::MAX_MB }}"
            data-sicms-accept-ext="{{ \App\Services\FileUploadService::acceptAttribute() }}"
            data-sicms-max-files="{{ \App\Services\FileUploadService::MAX_FILES }}"
            data-sicms-total-mb="{{ \App\Services\FileUploadService::maxTotalMb() }}"
            aria-describedby="{{ $limitsId }}" @disabled($disabled)>
        @if ($help)
            <p class="file-note">{{ $help }}</p>
        @endif
        <ul class="evidence-selected" data-evidence-selected aria-label="Selected files"></ul>
        <div class="field-error evidence-error" data-evidence-error role="alert"></div>
    </div>

    @if ($withLinks)
        <div class="field evidence-links" data-evidence-links data-max-links="{{ $maxLinks }}">
            <label for="{{ $id }}-link-0">Evidence Links <span class="optional">(optional)</span></label>
            <p class="file-note">Links to evidence posted online, such as a Facebook post or a Google Drive file (up to {{ $maxLinks }}).
                Make sure the SDRU can open the link; for Google Drive, share it with "Anyone with the link".</p>
            <div class="evidence-link-list" data-evidence-link-list>
                @foreach ($links ?: [''] as $index => $link)
                    <div class="evidence-link-row" data-evidence-link-row>
                        <input id="{{ $id }}-link-{{ $index }}" type="text" name="evidence_links[]" value="{{ $link }}" inputmode="url" autocomplete="off"
                            maxlength="{{ \App\Helpers\EvidenceLinks::MAX_LENGTH }}" placeholder="https://www.facebook.com/... or https://drive.google.com/..."
                            aria-label="Evidence link" data-evidence-link @disabled($disabled)>
                        <button type="button" class="evidence-link-remove" data-evidence-link-remove aria-label="Remove this link" @disabled($disabled)><i class="bi bi-x-lg"></i></button>
                    </div>
                @endforeach
            </div>
            <template data-evidence-link-template>
                <div class="evidence-link-row" data-evidence-link-row>
                    <input type="text" name="evidence_links[]" inputmode="url" autocomplete="off" maxlength="{{ \App\Helpers\EvidenceLinks::MAX_LENGTH }}"
                        placeholder="https://www.facebook.com/... or https://drive.google.com/..." aria-label="Evidence link" data-evidence-link>
                    <button type="button" class="evidence-link-remove" data-evidence-link-remove aria-label="Remove this link"><i class="bi bi-x-lg"></i></button>
                </div>
            </template>
            <button type="button" class="evidence-link-add" data-evidence-link-add @disabled($disabled)><i class="bi bi-link-45deg"></i> Add Another Link</button>
            <div class="field-error evidence-error" data-evidence-link-error role="alert"></div>
        </div>
    @endif
</div>
