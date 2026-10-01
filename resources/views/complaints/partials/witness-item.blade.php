@php
$index = $index ?? null;
$old = $old ?? [];

    $value = function ($key) use ($index, $old) {
        return is_int($index) ? ($old['witness_' . $key][$index] ?? '') : '';
    };
    $witnessType = $value('type') ?: 'Student';
    $witnessCollege = (string) $value('college');
    $witnessCourse = \App\Helpers\Courses::canonical($value('course'));
@endphp

    <div class="dynamic-item witness-item">
        <div class="form-grid">
            <div class="field full">
                <label>Witness Type <span class="required">*</span></label>
                <select name="witness_type[]" aria-label="Witness type" required>
                    <option value="">Select Witness Type</option>
                    <option value="Student" {!! selected_if($witnessType, 'Student') !!}>Student</option>
                    <option value="Employee" {!! selected_if($witnessType, 'Employee') !!}>Employee</option>
                    <option value="Private Individual" {!! selected_if($witnessType, 'Private Individual') !!}>Private Individual</option>
                    <option value="Other" {!! selected_if($witnessType, 'Other') !!}>Other</option>
                </select>
            </div>
            <div class="field">
                <label>Full Name <span class="required">*</span></label>
                <input name="witness_name[]" aria-label="Witness full name" value="{{ $value('name') }}" required>
            </div>
            <div class="field">
                <label>Age <span class="optional">if applicable</span></label>
                <input type="number" name="witness_age[]" aria-label="Witness age" min="1" max="120" value="{{ $value('age') }}">
            </div>
            <div class="field">
                <label>Gender <span class="optional">if applicable</span></label>
                <select name="witness_gender[]" aria-label="Witness gender">
                    <option value="">Select Gender</option>
                    <option value="Male" {!! $value('gender') === 'Male' ? 'selected' : '' !!}>Male</option>
                    <option value="Female" {!! $value('gender') === 'Female' ? 'selected' : '' !!}>Female</option>
                </select>
            </div>
            <div class="field" data-witness-types="Student" {!! type_field_hidden('Student', $witnessType) !!}>
                <label>Student Number <span class="optional">if applicable</span></label>
                <input name="witness_student_no[]" aria-label="Witness student number" value="{{ $value('student_no') }}" {!! type_field_disabled('Student', $witnessType) !!}>
            </div>
            <div class="field" data-witness-types="Student" {!! type_field_hidden('Student', $witnessType) !!}>
                <label>College <span class="optional">if applicable</span></label>
                <select name="witness_college[]" aria-label="Witness college" {!! type_field_disabled('Student', $witnessType) !!}>
                    <option value="">Select College</option>
                    @foreach (\App\Helpers\Colleges::all() as $collegeOption)
                        <option value="{{ $collegeOption }}" {!! selected_if($value('college'), $collegeOption) !!}>{{ $collegeOption }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" data-witness-types="Student" {!! type_field_hidden('Student', $witnessType) !!}>
                <label>Course/Program <span class="optional">if applicable</span></label>
                <select name="witness_course[]" aria-label="Witness course" {!! type_field_disabled('Student', $witnessType) !!} {!! $witnessCollege === '' ? 'disabled' : '' !!}>
                    <option value="">{!! $witnessCollege === '' ? 'Select a college first' : 'Select Course/Program' !!}</option>
                    @foreach (\App\Helpers\Courses::forCollege($witnessCollege) as $courseOption)
                        <option value="{{ $courseOption }}" {!! selected_if($witnessCourse, $courseOption) !!}>{{ $courseOption }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" data-witness-types="Student" {!! type_field_hidden('Student', $witnessType) !!}>
                <label>Section <span class="optional">if applicable</span></label>
                <select name="witness_section[]" aria-label="Witness section" {!! type_field_disabled('Student', $witnessType) !!}>
                    <option value="">Select Section</option>
                    @foreach (\App\Helpers\Courses::sections() as $year => $sections)
                        <optgroup label="{{ $year }}">
                            @foreach ($sections as $sectionOption)
                                <option value="{{ $sectionOption }}" {!! selected_if($value('section'), $sectionOption) !!}>{{ $sectionOption }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
            <div class="field" data-witness-types="Employee" {!! type_field_hidden('Employee', $witnessType) !!}>
                <label>Employee Number <span class="optional">if applicable</span></label>
                <input name="witness_employee_no[]" aria-label="Witness employee number" value="{{ $value('employee_no') }}" {!! type_field_disabled('Employee', $witnessType) !!}>
            </div>
            <div class="field" data-witness-types="Employee" {!! type_field_hidden('Employee', $witnessType) !!}>
                <label>Position <span class="optional">if applicable</span></label>
                <input name="witness_position[]" aria-label="Witness position" value="{{ $value('position') }}" placeholder="Example: Instructor, Administrative Assistant, Security Officer" {!! type_field_disabled('Employee', $witnessType) !!}>
            </div>
            <div class="field" data-witness-types="Employee" {!! type_field_hidden('Employee', $witnessType) !!}>
                <label>College/Office or Department <span class="optional">if applicable</span></label>
                <input name="witness_department[]" aria-label="Witness college or office or department" value="{{ $value('department') }}" {!! type_field_disabled('Employee', $witnessType) !!}>
            </div>
            <div class="field" data-witness-types="Other" {!! type_field_hidden('Other', $witnessType) !!}>
                <label>Affiliation/Organization <span class="optional">if applicable</span></label>
                <input name="witness_affiliation[]" aria-label="Witness affiliation or organization" value="{{ $value('affiliation') }}" {!! type_field_disabled('Other', $witnessType) !!}>
            </div>
            <div class="field">
                <label>Contact Number <span class="optional">if applicable</span></label>
                <input name="witness_contact[]" aria-label="Witness contact number" value="{{ $value('contact') }}">
            </div>
            <div class="field">
                <label>Email <span class="optional">if applicable</span></label>
                <input type="email" name="witness_email[]" aria-label="Witness email" value="{{ $value('email') }}">
            </div>
            <div class="field">
                <label>Address <span class="optional">if applicable</span></label>
                <input name="witness_address[]" aria-label="Witness address" value="{{ $value('address') }}" placeholder="Example: Barangay, City/Municipality">
            </div>
            <div class="field">
                <label>Statement</label>
                <input name="witness_statement[]" aria-label="Witness statement" value="{{ $value('statement') }}" placeholder="Example: explain what the witness saw/heard during the incident.">
            </div>
        </div>
        <div class="dynamic-actions">
            <button type="button" class="btn-remove" data-remove-item><i class="bi bi-trash"></i> Remove</button>
        </div>
    </div>
    