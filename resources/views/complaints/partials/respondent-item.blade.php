@php
$index = $index ?? null;
$old = $old ?? [];

    $program = \App\Helpers\Courses::split(is_int($index) ? ($old['respondent_course_year'][$index] ?? '') : '');
    $course = \App\Helpers\Courses::canonical(is_int($index) ? ($old['respondent_course'][$index] ?? $program['course']) : '');
    $section = is_int($index) ? ($old['respondent_section'][$index] ?? $program['section']) : '';
    $courseYear = \App\Helpers\Courses::combine($course, $section);
    $value = function ($key) use ($index, $old) {
        return is_int($index) ? ($old['respondent_' . $key][$index] ?? '') : '';
    };
    $respondentType = $value('type') ?: '';
@endphp

    <div class="dynamic-item respondent-item">
        <div class="form-grid">
            <div class="field full">
                <label>Respondent Type <span class="required">*</span></label>
                <select name="respondent_type[]" aria-label="Respondent type" required>
                    <option value="">Select Respondent Type</option>
                    <option value="Student" {!! selected_if($respondentType, 'Student') !!}>Student</option>
                    <option value="Employee" {!! selected_if($respondentType, 'Employee') !!}>Employee</option>
                    <option value="Private Individual" {!! selected_if($respondentType, 'Private Individual') !!}>Private Individual</option>
                    <option value="Other" {!! selected_if($respondentType, 'Other') !!}>Other</option>
                </select>
            </div>
            <div class="field">
                <label>Full Name <span class="required">*</span></label>
                <input name="respondent_name[]" aria-label="Respondent full name" value="{{ $value('name') }}" required>
            </div>
            <div class="field">
                <label>Age <span class="optional">if applicable</span></label>
                <input type="number" name="respondent_age[]" aria-label="Respondent age" min="1" max="120" value="{{ $value('age') }}">
            </div>
            <div class="field">
                <label>Gender <span class="optional">if applicable</span></label>
                <select name="respondent_gender[]" aria-label="Respondent gender">
                    <option value="">Select Gender</option>
                    <option value="Male" {!! $value('gender') === 'Male' ? 'selected' : '' !!}>Male</option>
                    <option value="Female" {!! $value('gender') === 'Female' ? 'selected' : '' !!}>Female</option>
                </select>
            </div>
            <div class="field" data-respondent-types="Student" {!! type_field_hidden('Student', $respondentType) !!}>
                <label>Student Number <span class="optional">if applicable</span></label>
                <input name="respondent_student_no[]" aria-label="Respondent student number" value="{{ $value('student_no') }}" {!! type_field_disabled('Student', $respondentType) !!}>
            </div>
            <div class="field" data-respondent-types="Student" {!! type_field_hidden('Student', $respondentType) !!}>
                <label>College <span class="optional">if applicable</span></label>
                <select name="respondent_college[]" aria-label="Respondent college" {!! type_field_disabled('Student', $respondentType) !!}>
                    <option value="">Select College</option>
                    @foreach (\App\Helpers\Colleges::all() as $collegeOption)
                        <option value="{{ $collegeOption }}" {!! selected_if($value('college'), $collegeOption) !!}>{{ $collegeOption }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" data-respondent-types="Student" {!! type_field_hidden('Student', $respondentType) !!}>
                <label>Course/Program <span class="optional">if applicable</span></label>
                <select name="respondent_course[]" aria-label="Respondent course" disabled>
                    <option value="">Select a college first</option>
                </select>
            </div>
            <div class="field" data-respondent-types="Student" {!! type_field_hidden('Student', $respondentType) !!}>
                <label>Section <span class="optional">if applicable</span></label>
                <select name="respondent_section[]" aria-label="Respondent section" {!! type_field_disabled('Student', $respondentType) !!}>
                    <option value="">Select Section</option>
                    @foreach (\App\Helpers\Courses::sections() as $year => $sections)
                        <optgroup label="{{ $year }}">
                            @foreach ($sections as $sectionOption)
                                <option value="{{ $sectionOption }}" {!! selected_if($section, $sectionOption) !!}>{{ $sectionOption }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <input type="hidden" name="respondent_course_year[]" value="{{ $courseYear }}">
            </div>
            <div class="field" data-respondent-types="Employee" {!! type_field_hidden('Employee', $respondentType) !!}>
                <label>Employee Number <span class="optional">if applicable</span></label>
                <input name="respondent_employee_no[]" aria-label="Respondent employee number" value="{{ $value('employee_no') }}" {!! type_field_disabled('Employee', $respondentType) !!}>
            </div>
            <div class="field" data-respondent-types="Employee" {!! type_field_hidden('Employee', $respondentType) !!}>
                <label>Position <span class="optional">if applicable</span></label>
                <input name="respondent_position[]" aria-label="Respondent position" value="{{ $value('position') }}" placeholder="Example: Instructor, Administrative Assistant, Security Officer" {!! type_field_disabled('Employee', $respondentType) !!}>
            </div>
            <div class="field" data-respondent-types="Employee" {!! type_field_hidden('Employee', $respondentType) !!}>
                <label>College/Office/Department <span class="optional">if applicable</span></label>
                <input name="respondent_department[]" aria-label="Respondent college office or department" value="{{ $value('department') }}" {!! type_field_disabled('Employee', $respondentType) !!}>
            </div>
            <div class="field" data-respondent-types="Other" {!! type_field_hidden('Other', $respondentType) !!}>
                <label>Affiliation/Organization <span class="optional">if applicable</span></label>
                <input name="respondent_affiliation[]" aria-label="Respondent affiliation or organization" value="{{ $value('affiliation') }}" {!! type_field_disabled('Other', $respondentType) !!}>
            </div>
            <div class="field">
                <label>Contact Number <span class="optional">if applicable</span></label>
                <input name="respondent_contact[]" aria-label="Respondent contact number" value="{{ $value('contact') }}">
            </div>
            <div class="field">
                <label>Email <span class="optional">if applicable</span></label>
                <input type="email" name="respondent_email[]" aria-label="Respondent email" value="{{ $value('email') }}">
            </div>
            <div class="field">
                <label>Address <span class="optional">if applicable</span></label>
                <input name="respondent_address[]" aria-label="Respondent address" value="{{ $value('address') }}" placeholder="Example: Barangay, City/Municipality">
            </div>
            <div class="field">
                <label>Details</label>
                <input name="respondent_details[]" aria-label="Respondent details" value="{{ $value('details') }}" placeholder="Example: relationship, social media, or other relevant details.">
            </div>
        </div>
        <div class="dynamic-actions">
            <button type="button" class="btn-remove" data-remove-item><i class="bi bi-trash"></i> Remove</button>
        </div>
    </div>
    