{{--
    One respondent or witness on a complaint form (online, staff-assisted and
    revision forms all use this). Fields are posted under the item's own key,
    e.g. respondent_name[3], so one person's fields stay together even when
    hidden fields are disabled. public/js/person-fields.js drives the toggles.

    $kind     'respondent' | 'witness'
    $key      the item's key, or null for the <template> copy (__KEY__ is replaced by JS)
    $old      posted / stored values in form shape (see RevisesComplaints::peopleAsFormInput)
    $stored   (optional) the stored DB row, for identification details
    $defaultIdentity  'known' | 'unknown' for a new item
--}}
@php
    $kind = $kind ?? 'respondent';
    $isWitness = $kind === 'witness';
    $noun = $isWitness ? 'witness' : 'respondent';
    $key = $key ?? null;
    $old = $old ?? [];
    $isTemplate = $key === null;
    $fieldKey = $isTemplate ? '__KEY__' : $key;
    $value = fn (string $field) => $isTemplate ? '' : (string) ($old[$kind . '_' . $field][$key] ?? '');
    $name = fn (string $field) => $kind . '_' . $field . '[' . $fieldKey . ']';
    $id = fn (string $field) => $kind . '-' . $field . '-' . $fieldKey;

    $identity = $value('identity') === 'unknown' ? 'unknown' : ($isTemplate ? ($defaultIdentity ?? 'known') : 'known');
    if (!$isTemplate && $value('identity') === '' && trim($value('name')) === '' && trim($value('description')) !== '') $identity = 'unknown';
    $known = $identity === 'known';
    $type = $value('type');
    if (!in_array($type, \App\Services\ComplaintIntake::PERSON_TYPES, true)) $type = $isWitness ? 'Student' : '';
    $college = $value('college');
    $course = \App\Helpers\Courses::canonical($value('course'));
    $stored = $stored ?? null;
    $identified = $stored && !empty($stored['identified_at']);
    $originalDescription = $identified ? trim((string) ($stored['identifying_description'] ?? '')) : '';
    $typeAttrs = function (string $types) use ($kind, $type, $known) {
        return 'data-' . $kind . '-types="' . e($types) . '"' . ($known && type_visible($types, $type) ? '' : ' hidden');
    };
    $off = fn (string $types) => ($known && type_visible($types, $type)) ? '' : 'disabled';
@endphp
<div class="dynamic-item person-item {{ $kind }}-item" data-person-item="{{ $kind }}" data-key="{{ $fieldKey }}">
    <input type="hidden" name="{{ $name('id') }}" value="{{ $value('id') }}">

    @if ($isWitness)
        <input type="hidden" name="{{ $name('identity') }}" value="{{ $identity }}" data-person-identity-value>
        <div class="person-card-header witness-card-header">Witness Information</div>
    @else
        <div class="field full person-identity">
            <span class="person-identity-label">Respondent Identity</span>
            <div class="radio-group">
                <label class="radio-item"><input type="radio" name="{{ $name('identity') }}" value="known" data-person-identity @checked($known)> Known respondent</label>
                <label class="radio-item"><input type="radio" name="{{ $name('identity') }}" value="unknown" data-person-identity @checked(!$known) @disabled($identified) @if ($identified) data-locked-disabled="1" @endif> Unknown respondent (identity not known)</label>
            </div>
        </div>
    @endif

    @if ($identified)
        <div class="person-identified-note">
            <i class="bi bi-person-check"></i>
            Identified by SDRU on {{ date('M d, Y', strtotime($stored['identified_at'])) }}.
            @if ($originalDescription !== '')
                <div class="person-original-description"><strong>Original identifying description:</strong> {!! nl2br(e($originalDescription)) !!}</div>
            @endif
        </div>
    @endif

    {{-- Unknown (unidentified) person --}}
    <div class="form-grid" data-identity-section="unknown" @if ($known) hidden @endif>
        <div class="field full">
            <label for="{{ $id('description') }}">Identifying Description <span class="optional">(optional)</span></label>
            <textarea id="{{ $id('description') }}" name="{{ $name('description') }}" rows="4" maxlength="{{ \App\Services\ComplaintIntake::DESCRIPTION_MAX_LENGTH }}"
                placeholder="Describe what is known: appearance, height or build, clothing, hair, distinguishing marks, where they were seen, group or vehicle, other observations."
                @disabled($known)>{{ $value('description') }}</textarea>
        </div>
        <div class="field">
            <label for="{{ $id('observed_sex') }}">Observed Sex <span class="optional">(optional)</span></label>
            <select id="{{ $id('observed_sex') }}" name="{{ $name('observed_sex') }}" @disabled($known)>
                @foreach (\App\Helpers\Sex::OBSERVED_OPTIONS as $optionValue => $optionLabel)
                    <option value="{{ $optionValue }}" @selected($value('observed_sex') === $optionValue)>{{ $optionLabel }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Known person --}}
    <div class="form-grid" data-identity-section="known" @if (!$known) hidden @endif>
        <div class="field full">
            <label for="{{ $id('type') }}">{{ $isWitness ? 'Witness' : 'Respondent' }} Type <span class="required">*</span></label>
            <select id="{{ $id('type') }}" name="{{ $name('type') }}" data-person-type data-required="1" @required($known) @disabled(!$known)>
                <option value="">Select {{ $isWitness ? 'Witness' : 'Respondent' }} Type</option>
                @foreach (\App\Services\ComplaintIntake::PERSON_TYPES as $typeOption)
                    <option value="{{ $typeOption }}" @selected($type === $typeOption)>{{ $typeOption }}</option>
                @endforeach
            </select>
        </div>
        @php
            $typeLabel = ($isWitness ? 'Witness' : 'Respondent') . ' Type';
            $storedTypeColumn = $isWitness ? 'person_type' : 'respondent_type';
            // A record saved as "Other" before specifications were required may keep a blank one.
            $typeOtherRequired = !($stored && ($stored[$storedTypeColumn] ?? '') === 'Other' && trim((string) ($stored[$storedTypeColumn . '_other'] ?? '')) === '');
        @endphp
        @if ($isWitness)
            <x-forms.other-specify class="full" data-witness-types="Other" :name="$name('type_other')" :label="$typeLabel" :value="$value('type_other')"
                :input-id="$id('type_other')" :shown="$known && $type === 'Other'" :required="$typeOtherRequired" placeholder="e.g. Contractor, visitor from another school" />
        @else
            <x-forms.other-specify class="full" data-respondent-types="Other" :name="$name('type_other')" :label="$typeLabel" :value="$value('type_other')"
                :input-id="$id('type_other')" :shown="$known && $type === 'Other'" :required="$typeOtherRequired" placeholder="e.g. Contractor, visitor from another school" />
        @endif
        <div class="field">
            <label for="{{ $id('name') }}">Full Name <span class="required">*</span></label>
            <input id="{{ $id('name') }}" name="{{ $name('name') }}" value="{{ $value('name') }}" data-required="1" @required($known) @disabled(!$known)>
        </div>
        <div class="field">
            <label for="{{ $id('age') }}">Age <span class="optional">(if applicable)</span></label>
            <input id="{{ $id('age') }}" type="number" name="{{ $name('age') }}" min="1" max="120" value="{{ $value('age') }}" @disabled(!$known)>
        </div>
        <div class="field">
            <label for="{{ $id('gender') }}">Sex <span class="optional">(if applicable)</span></label>
            <x-forms.sex-select :name="$name('gender')" :value="$value('gender')" :id="$id('gender')" :disabled="!$known" />
        </div>
        <div class="field" {!! $typeAttrs('Student') !!}>
            <label for="{{ $id('student_no') }}">Student Number <span class="optional">(if applicable)</span></label>
            <input id="{{ $id('student_no') }}" name="{{ $name('student_no') }}" value="{{ $value('student_no') }}" {!! \App\Helpers\StudentNumber::inputAttributes($value('student_no')) !!} {{ $off('Student') }}>
        </div>
        <div class="field" {!! $typeAttrs('Student') !!}>
            <label for="{{ $id('college') }}">College <span class="optional">(if applicable)</span></label>
            <select id="{{ $id('college') }}" name="{{ $name('college') }}" data-college-select {{ $off('Student') }}>
                <option value="">Select College</option>
                @foreach (\App\Helpers\Colleges::all() as $collegeOption)
                    <option value="{{ $collegeOption }}" @selected($college === $collegeOption)>{{ $collegeOption }}</option>
                @endforeach
            </select>
        </div>
        <div class="field" {!! $typeAttrs('Student') !!}>
                <label for="{{ $id('course') }}">Course/Program <span class="optional">(if applicable)</span></label>
            <select id="{{ $id('course') }}" name="{{ $name('course') }}" data-course-select {{ ($off('Student') || $college === '') ? 'disabled' : '' }}>
                <option value="">{{ $college === '' ? 'Select a college first' : 'Select Course/Program' }}</option>
                @foreach (\App\Helpers\Courses::forCollege($college) as $courseOption)
                    <option value="{{ $courseOption }}" @selected($course === $courseOption)>{{ $courseOption }}</option>
                @endforeach
            </select>
        </div>
        <div class="field" {!! $typeAttrs('Student') !!}>
                <label for="{{ $id('section') }}">Year &amp; Section <span class="optional">(if applicable)</span></label>
            <x-forms.year-section-input :name="$name('section')" :value="$value('section')" :id="$id('section')" :disabled="(bool) $off('Student')" />
        </div>
        <div class="field" {!! $typeAttrs('Employee') !!}>
                <label for="{{ $id('employee_no') }}">Employee Number <span class="optional">(if applicable)</span></label>
            <input id="{{ $id('employee_no') }}" name="{{ $name('employee_no') }}" value="{{ $value('employee_no') }}" {!! \App\Helpers\EmployeeNumber::inputAttributes($value('employee_no')) !!} {{ $off('Employee') }}>
        </div>
        <div class="field" {!! $typeAttrs('Employee') !!}>
                <label for="{{ $id('position') }}">Position <span class="optional">(if applicable)</span></label>
            <input id="{{ $id('position') }}" name="{{ $name('position') }}" value="{{ $value('position') }}" placeholder="Example: Instructor, Administrative Assistant, Security Officer" {{ $off('Employee') }}>
        </div>
        <div class="field" {!! $typeAttrs('Employee') !!}>
                <label for="{{ $id('department') }}">College/Office/Department <span class="optional">(if applicable)</span></label>
            <x-forms.affiliation-select :id="$id('department')" :name="$name('department')" :value="$value('department')" :disabled="(bool) $off('Employee')" />
        </div>
        <div class="field" {!! $typeAttrs('Other') !!}>
                <label for="{{ $id('affiliation') }}">Affiliation/Organization <span class="optional">(if applicable)</span></label>
            <input id="{{ $id('affiliation') }}" name="{{ $name('affiliation') }}" value="{{ $value('affiliation') }}" {{ $off('Other') }}>
        </div>
        <div class="field">
                <label for="{{ $id('contact') }}">Contact Number <span class="optional">(if applicable)</span></label>
            <input id="{{ $id('contact') }}" name="{{ $name('contact') }}" value="{{ $value('contact') }}" @disabled(!$known)>
        </div>
        <div class="field">
                <label for="{{ $id('email') }}">Email <span class="optional">(if applicable)</span></label>
            <input id="{{ $id('email') }}" type="email" name="{{ $name('email') }}" value="{{ $value('email') }}" @disabled(!$known)>
        </div>
        <div class="field">
                <label for="{{ $id('address') }}">Address <span class="optional">(if applicable)</span></label>
            <input id="{{ $id('address') }}" name="{{ $name('address') }}" value="{{ $value('address') }}" placeholder="Example: Barangay, City/Municipality" @disabled(!$known)>
        </div>
        @unless ($isWitness)
            <div class="field full">
                <label for="{{ $id('details') }}">Other Details <span class="optional">(optional)</span></label>
                <textarea id="{{ $id('details') }}" name="{{ $name('details') }}" rows="3" placeholder="Example: relationship to the complainant, social media accounts, or other relevant details." @disabled(!$known)>{{ $value('details') }}</textarea>
            </div>
        @endunless
    </div>

    @if ($isWitness)
        <div class="form-grid person-statement">
            <div class="field full">
                <label for="{{ $id('statement') }}">Witness Statement <span class="optional">(optional)</span></label>
                <textarea id="{{ $id('statement') }}" name="{{ $name('statement') }}" rows="4" placeholder="Explain what the witness saw or heard during the incident.">{{ $value('statement') }}</textarea>
            </div>
        </div>
    @endif

    <div class="dynamic-actions">
        <button type="button" class="btn-remove" data-remove-item><i class="bi bi-trash"></i> Remove</button>
    </div>
</div>
