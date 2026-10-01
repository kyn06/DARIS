@php
$index = $index ?? null;
$old = $old ?? [];
@endphp

    <div class="dynamic-item respondent-item">
        <div class="form-grid">
            <div class="field">
                <label>Respondent Type <span class="required">*</span></label>
                <select name="respondent_type[]" aria-label="Respondent type" required>
                    <option value="">Select Type</option>
                    <option value="Student">Student</option>
                    <option value="Employee">Employee</option>
                    <option value="Private Individual">Private Individual</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div class="field">
                <label>Full Name <span class="required">*</span></label>
                <input name="respondent_name[]" value="" required>
            </div>
            <div class="field">
                <label>Gender</label>
                <select name="respondent_gender[]">
                    <option value="">Select Gender</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                </select>
            </div>
            <div class="field" data-types="Student">
                <label>Student No.</label>
                <input name="respondent_student_no[]" value="">
            </div>
            <div class="field" data-types="Student">
                <label>College</label>
                <select name="respondent_college[]">
                    <option value="">Select College</option>
                    @foreach (\App\Helpers\Colleges::all() as $college)
                        <option value="{{ $college }}">{{ $college }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" data-types="Student">
                <label>Course</label>
                <select name="respondent_course[]">
                    <option value="">Select Course</option>
                    @foreach (\App\Helpers\Courses::all() as $course)
                        <option value="{{ $course }}">{{ $course }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" data-types="Student">
                <label>Section</label>
                <select name="respondent_section[]">
                    <option value="">Select Section</option>
                    @foreach ($migratedSections as $year => $sections)
                        <optgroup label="{{ $year }}">
                            @foreach ($sections as $section)
                                <option value="{{ $section }}">{{ $section }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <input type="hidden" name="respondent_course_year[]" value="">
            </div>
            <div class="field" data-types="Employee">
                <label>Employee No.</label>
                <input name="respondent_employee_no[]" value="">
            </div>
            <div class="field" data-types="Employee">
                <label>Department</label>
                <input name="respondent_department[]" value="">
            </div>
            <div class="field" data-types="Employee">
                <label>Position</label>
                <input name="respondent_position[]" value="">
            </div>
            <div class="field" data-types="Private Individual Other">
                <label>Affiliation</label>
                <input name="respondent_affiliation[]" value="">
            </div>
            <div class="field">
                <label>Contact Info</label>
                <input name="respondent_contact[]" value="">
            </div>
            <div class="field full">
                <label>Details / Relation to Case</label>
                <textarea name="respondent_details[]"></textarea>
            </div>
        </div>
        <button type="button" class="btn btn-danger btn-sm remove-item">Remove</button>
    </div>
    