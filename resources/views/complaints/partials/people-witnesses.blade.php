{{--
    Witness editor shared by the online, staff-assisted and revision forms:
    No Witness / Known Witness / Unknown Witness, with one item per witness.
    $old           posted / stored values in form shape
    $storedPeople  (optional) ['witness' => [witness_id => row]] for identification details
--}}
@php
    $old = $old ?? [];
    $storedRows = $storedPeople['witness'] ?? [];
    $witnessKeys = [];
    foreach (['identity', 'id', 'name', 'description'] as $field) {
        foreach (array_keys((array) ($old['witness_' . $field] ?? [])) as $itemKey) $witnessKeys[(string) $itemKey] = $itemKey;
    }
    $mode = \App\Services\ComplaintIntake::witnessMode($old);
    if (!isset($old['witness_mode']) && empty($old['witness_none']) && !$witnessKeys) $mode = '';
@endphp
<div class="people-editor" data-people-editor="witness">
    <div class="field full">
        <label>Was there a witness? <span class="required">*</span></label>
        <div class="radio-group witness-mode" data-witness-mode-group>
            <label class="radio-item"><input type="radio" name="witness_mode" value="none" required @checked($mode === 'none')> No Witness</label>
            <label class="radio-item"><input type="radio" name="witness_mode" value="known" @checked($mode === 'known')> Known Witness</label>
            <label class="radio-item"><input type="radio" name="witness_mode" value="unknown" @checked($mode === 'unknown')> Unknown Witness</label>
        </div>
        <p class="people-help" data-witness-help>
            <strong>Known Witness</strong>: you know who they are. <strong>Unknown Witness</strong>: someone saw the incident but you do not know who they are &mdash; describe them instead.
        </p>
    </div>
    <div data-witness-entries @if (!in_array($mode, ['known', 'unknown'], true)) hidden @endif>
        <div id="witness-list" class="dynamic-list" data-person-list="witness">
            @foreach ($witnessKeys as $itemKey)
                @include('complaints.partials.person-item', ['kind' => 'witness', 'key' => $itemKey, 'old' => $old,
                    'stored' => $storedRows[(int) ($old['witness_id'][$itemKey] ?? 0)] ?? null])
            @endforeach
        </div>
        <template id="witness-item-template">@include('complaints.partials.person-item', ['kind' => 'witness', 'key' => null, 'old' => []])</template>
        <div class="dynamic-actions">
            <button type="button" class="btn-add" data-add-person="witness" data-identity="known"><i class="bi bi-person-plus"></i> Add Witness</button>
            <button type="button" class="btn-add" data-add-person="witness" data-identity="unknown"><i class="bi bi-incognito"></i> Add Unknown Witness</button>
        </div>
    </div>
</div>
