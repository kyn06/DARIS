{{-- Case actions once the SDRU Head approved the reformation: the case is read-only, only (manual) archiving remains. --}}
@php
    $lockedCompletedAt = !empty($case['reformation_completed_at']) ? strtotime($case['reformation_completed_at']) : null;
    $lockedArchiveDays = \App\Models\CaseRecord::REFORMATION_AUTO_ARCHIVE_DAYS;
    $lockedCanArchive = $lockedCanArchive ?? true; // SDRU staff cannot archive
@endphp
<div class="reformation-action-state" data-reformation-locked>
    <i class="bi bi-patch-check-fill"></i>
    <div>
        <strong>Reformation completed</strong>
        <span>
            {!! $lockedCompletedAt ? 'Approved on ' . h(date('M d, Y', $lockedCompletedAt)) . '. ' : '' !!}This case is read-only: details, sessions, reports, and history stay available.
            {!! $lockedCompletedAt ? 'It is archived automatically on ' . h(date('M d, Y', strtotime(date('Y-m-d', $lockedCompletedAt) . ' +' . $lockedArchiveDays . ' days'))) . '.' : '' !!}
        </span>
    </div>
</div>
@if ($lockedCanArchive)
<div class="case-action-group">
    <h3 class="case-action-label">Case Management</h3>
    <form class="action-form" method="POST" action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" data-ajax-target="{{ $caseRefreshTargets }}">
        @darisCsrf
        <textarea name="remarks" aria-label="Archive remarks" placeholder="Archive remarks (optional)"></textarea>
        <button class="btn btn-archive" type="submit" name="case_action" value="archive" style="width:100%"
            data-swal-confirm="Archive this case now? It will be moved to Archived Cases before the automatic archive date.">Archive Case</button>
    </form>
</div>
@endif
