@php
$index = $index ?? null;
$old = $old ?? [];
@endphp

    <div class="dynamic-item hearing-item">
        <div class="form-grid">
            <div class="field">
                <label>Hearing Date &amp; Time</label>
                <input type="datetime-local" name="hearing_datetime[]">
            </div>
            <div class="field">
                <label>Venue</label>
                <input name="hearing_venue[]" value="">
            </div>
            <div class="field">
                <label>Status</label>
                <select name="hearing_status[]">
                    <option value="Scheduled">Scheduled</option>
                    <option value="Completed">Completed</option>
                    <option value="Cancelled">Cancelled</option>
                </select>
            </div>
            <div class="field full">
                <label>Remarks</label>
                <textarea name="hearing_remarks[]"></textarea>
            </div>
        </div>
        <button type="button" class="btn btn-danger btn-sm remove-item">Remove</button>
    </div>
    