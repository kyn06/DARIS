{{--
    Respondent editor shared by the online, staff-assisted and revision forms.
    $old           posted / stored values in form shape
    $storedPeople  (optional) ['respondent' => [respondent_id => row]] for identification details
--}}
@php
    $old = $old ?? [];
    $storedRows = $storedPeople['respondent'] ?? [];
    $respondentKeys = [];
    foreach (['identity', 'id', 'name', 'description'] as $field) {
        foreach (array_keys((array) ($old['respondent_' . $field] ?? [])) as $itemKey) $respondentKeys[(string) $itemKey] = $itemKey;
    }
    // Drafts and old forms that only sent "I don't know the respondent".
    $legacyUnknown = !$respondentKeys && !empty($old['respondent_unknown']);
@endphp
<div class="people-editor" data-people-editor="respondent">
    <p class="people-help">Add each respondent. If you do not know who a respondent is, choose <strong>Unknown respondent</strong> and describe them instead &mdash; a name is not required.</p>
    <div id="respondent-list" class="dynamic-list" data-person-list="respondent">
        @foreach ($respondentKeys as $itemKey)
            @include('complaints.partials.person-item', ['kind' => 'respondent', 'key' => $itemKey, 'old' => $old,
                'stored' => $storedRows[(int) ($old['respondent_id'][$itemKey] ?? 0)] ?? null])
        @endforeach
        @if ($legacyUnknown)
            @include('complaints.partials.person-item', ['kind' => 'respondent', 'key' => 0, 'old' => ['respondent_identity' => [0 => 'unknown']]])
        @endif
    </div>
    <template id="respondent-item-template">@include('complaints.partials.person-item', ['kind' => 'respondent', 'key' => null, 'old' => []])</template>
    <div class="dynamic-actions">
        <button type="button" class="btn-add" data-add-person="respondent" data-identity="known"><i class="bi bi-person-plus"></i> Add Respondent</button>
        <button type="button" class="btn-add" data-add-person="respondent" data-identity="unknown"><i class="bi bi-incognito"></i> Add Unknown Respondent</button>
    </div>
</div>
