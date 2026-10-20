{{--
    One respondent or witness row on the Migrated Cases create/edit forms.

    Every field is posted under the row's own key (e.g. respondent_student_no[n3]),
    so a person's details stay on their row even when type-specific fields are
    hidden and disabled (not submitted). public/js/legacy-people.js drives it.

    $kind    'respondent' | 'witness'
    $key     row key, or null for the <template> copy (__KEY__ is replaced by JS)
    $person  form values: type, type_other, name, gender, student_no, college, course,
             section, employee_no, department, position, affiliation, contact, details|statement
    $stored  (optional) the stored DB row, for the historical "Other" rule
--}}
@php
    $kind = $kind ?? 'respondent';
    $isWitness = $kind === 'witness';
    $isTemplate = ($key ?? null) === null;
    $rowKey = $isTemplate ? '__KEY__' : $key;
    $person = $isTemplate ? [] : ($person ?? []);
    $v = fn (string $field) => (string) ($person[$field] ?? '');
    $name = fn (string $field) => $kind . '_' . $field . '[' . $rowKey . ']';
    $type = $v('type');
    if (!in_array($type, \App\Services\ComplaintIntake::PERSON_TYPES, true)) $type = $isWitness ? 'Student' : '';
    $college = $v('college');
    $course = \App\Helpers\Courses::canonical($v('course'));
    // Type-specific groups: "|" separates types ("Private Individual" contains a space).
    $shows = fn (string $types) => in_array($type, explode('|', $types), true);
    $group = fn (string $types) => 'data-legacy-types="' . e($types) . '"' . ($shows($types) ? '' : ' hidden');
    $off = fn (string $types) => $shows($types) ? '' : 'disabled';
    $stored = $stored ?? null;
    $storedTypeColumn = $isWitness ? 'person_type' : 'respondent_type';
    $typeOtherRequired = !($stored && ($stored[$storedTypeColumn] ?? '') === 'Other' && trim((string) ($stored[$storedTypeColumn . '_other'] ?? '')) === '');
    $typeLabel = $isWitness ? 'Person Type' : 'Respondent Type';
@endphp
<div class="dynamic-item {{ $kind }}-item" data-legacy-person="{{ $kind }}" data-key="{{ $rowKey }}">
    <div class="form-grid">
        <div class="field">
            <label>{{ $typeLabel }} @unless ($isWitness)<span class="required">*</span>@endunless</label>
            <select name="{{ $name('type') }}" data-legacy-type aria-label="{{ $typeLabel }}" @unless ($isWitness) required @endunless>
                @unless ($isWitness)<option value="">Select Type</option>@endunless
                @foreach (\App\Services\ComplaintIntake::PERSON_TYPES as $option)
                    <option value="{{ $option }}" @selected($type === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </div>
        <x-forms.other-specify for="[data-legacy-type]" values="Other" :name="$name('type_other')" :label="$typeLabel" :value="$v('type_other')"
            :shown="$type === 'Other'" :required="$typeOtherRequired" :input-id="$kind . '-type-other-' . $rowKey" />
        <div class="field">
            <label>Full Name @unless ($isWitness)<span class="required">*</span>@endunless</label>
            <input name="{{ $name('name') }}" value="{{ $v('name') }}" data-legacy-name @unless ($isWitness) required @endunless>
        </div>
        <div class="field">
            <label>Sex</label>
            <x-forms.sex-select :name="$name('gender')" :value="$v('gender')" />
        </div>
        <div class="field" {!! $group('Student') !!}>
            <label>Student No.</label>
            <input name="{{ $name('student_no') }}" value="{{ $v('student_no') }}" {!! \App\Helpers\StudentNumber::inputAttributes($v('student_no')) !!} {{ $off('Student') }}>
        </div>
        <div class="field" {!! $group('Student') !!}>
            <label>College</label>
            <select name="{{ $name('college') }}" data-legacy-college {{ $off('Student') }}>
                <option value="">Select College</option>
                @foreach (\App\Helpers\Colleges::all() as $collegeOption)
                    <option value="{{ $collegeOption }}" @selected($college === $collegeOption)>{{ $collegeOption }}</option>
                @endforeach
            </select>
        </div>
        <div class="field" {!! $group('Student') !!}>
            <label>Course</label>
            <select name="{{ $name('course') }}" data-legacy-course {{ $off('Student') }}>
                <option value="">{{ $college === '' ? 'Select a college first' : 'Select Program' }}</option>
                @foreach (\App\Helpers\Courses::forCollege($college) as $courseOption)
                    <option value="{{ $courseOption }}" @selected($course === $courseOption)>{{ $courseOption }}</option>
                @endforeach
                @if ($course !== '' && !in_array($course, \App\Helpers\Courses::forCollege($college), true))
                    {{-- A recorded program outside the selected college's list is kept, not dropped. --}}
                    <option value="{{ $course }}" selected>{{ $course }}</option>
                @endif
            </select>
        </div>
        <div class="field" {!! $group('Student') !!}>
            <label>Year &amp; Section</label>
            <x-forms.year-section-input :name="$name('section')" :value="$v('section')" :disabled="!$shows('Student')" />
        </div>
        <div class="field" {!! $group('Employee') !!}>
            <label>Employee No.</label>
            <input name="{{ $name('employee_no') }}" value="{{ $v('employee_no') }}" {!! \App\Helpers\EmployeeNumber::inputAttributes($v('employee_no')) !!} {{ $off('Employee') }}>
        </div>
        <div class="field" {!! $group('Employee') !!}>
            <label>Department</label>
            <x-forms.affiliation-select :name="$name('department')" :value="$v('department')" :disabled="(bool) $off('Employee')" aria-label="College/Office/Department" />
        </div>
        <div class="field" {!! $group('Employee') !!}>
            <label>Position</label>
            <input name="{{ $name('position') }}" value="{{ $v('position') }}" {{ $off('Employee') }}>
        </div>
        <div class="field" {!! $group('Private Individual|Other') !!}>
            <label>Affiliation</label>
            <input name="{{ $name('affiliation') }}" value="{{ $v('affiliation') }}" {{ $off('Private Individual|Other') }}>
        </div>
        <div class="field">
            <label>Contact Info</label>
            <input name="{{ $name('contact') }}" value="{{ $v('contact') }}">
        </div>
        <div class="field full">
            @if ($isWitness)
                <label for="{{ $kind }}-statement-{{ $rowKey }}">Witness Statement</label>
                <textarea id="{{ $kind }}-statement-{{ $rowKey }}" name="{{ $name('statement') }}" rows="4" placeholder="What the witness saw or heard, as recorded in the case file.">{{ $v('statement') }}</textarea>
            @else
                <label>Details / Relation to Case</label>
                <textarea name="{{ $name('details') }}">{{ $v('details') }}</textarea>
            @endif
        </div>
    </div>
    <button type="button" class="btn btn-danger btn-sm remove-item" data-legacy-remove>Remove</button>
</div>
