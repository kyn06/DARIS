@php
$index = $index ?? null;
$old = $old ?? [];
@endphp

    <div class="dynamic-item witness-item">
        <div class="form-grid">
            <div class="field">
                <label>Person Type</label>
                <select name="witness_type[]">
                    <option value="Student">Student</option>
                    <option value="Employee">Employee</option>
                    <option value="Private Individual">Private Individual</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div class="field">
                <label>Full Name</label>
                <input name="witness_name[]" value="">
            </div>
            <div class="field" data-types="Student">
                <label>Student No.</label>
                <input name="witness_student_no[]" value="">
            </div>
            <div class="field" data-types="Student">
                <label>College</label>
                <select name="witness_college[]">
                    <option value="">Select College</option>
                    @foreach (\App\Helpers\Colleges::all() as $college)
                        <option value="{{ $college }}">{{ $college }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" data-types="Student">
                <label>Course</label>
                <select name="witness_course[]">
                    <option value="">Select Course</option>
                    @foreach (\App\Helpers\Courses::all() as $course)
                        <option value="{{ $course }}">{{ $course }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" data-types="Student">
                <label>Section</label>
                <select name="witness_section[]">
                    <option value="">Select Section</option>
                    @foreach ($migratedSections as $year => $sections)
                        <optgroup label="{{ $year }}">
                            @foreach ($sections as $section)
                                <option value="{{ $section }}">{{ $section }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <input type="hidden" name="witness_course_year[]" value="">
            </div>
            <div class="field">
                <label>Contact Info</label>
                <input name="witness_contact[]" value="">
            </div>
            <div class="field full">
                <label>Statement</label>
                <textarea name="witness_statement[]"></textarea>
            </div>
        </div>
        <button type="button" class="btn btn-danger btn-sm remove-item">Remove</button>
    </div>
    