<?php

namespace App\Http\Controllers\Concerns\CaseActions;

/**
 * The values a case-page action works with, as CaseController::handleAction() has
 * resolved them before dispatching (for an approved request: the requester's values).
 */
final class CaseActionContext
{
    public function __construct(
        public readonly int $complaintId,
        public readonly mixed $action,
        public readonly mixed $remarks,
        public readonly mixed $case,
        public readonly mixed $caseLabel,
        public readonly mixed $caseStatus,
        public readonly int $actorAccountId,
        public readonly int $caseActorAccountId,
        public readonly bool $approvalExecution,
        public readonly mixed $approvalFiles,
    ) {
    }
}
