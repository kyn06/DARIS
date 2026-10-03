<?php

namespace App\Models;

use App\Models\Concerns\QueriesRows;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Supporting configuration for the Legacy Cases module.
 *
 * Digitized/historical cases are stored in the existing `complaints` table
 * (flagged case_source = 'Legacy' and dated by original_case_date), so this
 * class provides shared config and permission helpers plus thin wrappers over
 * CaseRecord. It does not maintain a duplicate case table.
 */
class LegacyCase extends Model
{
    use QueriesRows;

    protected $table = 'complaints';
    protected $primaryKey = 'complaint_id';
    protected $guarded = [];

    public const SOURCE_ONLINE = 'Online Submission';
    public const SOURCE_LEGACY = 'Legacy';

    // Roles that may VIEW the Legacy Cases module.
    public const VIEW_ROLES = ['sdr-staff', 'sdru-staff', 'admin', 'head-of-sdru', 'sdru-head', 'coordinator', 'reformation-coordinator'];

    // Only SDRU staff encode and revise migrated records. Heads review them.
    public const EDIT_ROLES = ['sdr-staff', 'sdru-staff'];

    // Roles that may ADD / DIGITIZE new legacy cases (staff only).
    public const ADD_ROLES = ['sdr-staff', 'sdru-staff'];

    public const REVIEW_PENDING = 'Pending Review';
    public const REVIEW_RETURNED = 'Returned for Revision';
    public const REVIEW_APPROVED = 'Approved';
    public const PENDING_APPROVAL = self::REVIEW_PENDING;

    // Roles that may approve a digitized case before it becomes active.
    public const APPROVE_ROLES = ['head-of-sdru', 'sdru-head'];

    public const CREATE_ACTION = 'legacy_case_create';

    protected static function booted(): void
    {
        static::addGlobalScope('legacy', fn (Builder $query) => $query->where('case_source', self::SOURCE_LEGACY));
    }

    public static function statuses(): array
    {
        return ['Under Investigation', 'Resolved', 'Escalated', 'Archived'];
    }

    /** Statuses a staff member may pick; the approval state is system-managed. */
    public static function selectableStatuses(): array
    {
        return self::statuses();
    }

    public static function canView($user): bool
    {
        return in_array(self::roleKey(self::roleOf($user)), self::VIEW_ROLES, true);
    }

    /** Heads/staff can view every migrated case; coordinators only their assignments. */
    public static function canAccessCase($user, array $case): bool
    {
        $role = self::roleKey(self::roleOf($user));
        if (in_array($role, ['admin', 'sdr-staff', 'sdru-staff', 'head-of-sdru', 'sdru-head'], true)) return true;

        $accountId = (int) (is_array($user) ? ($user['account_id'] ?? 0) : ($user->account_id ?? 0));
        if ($role === 'coordinator') {
            return $accountId > 0 && (int) ($case['assigned_coordinator_account_id'] ?? 0) === $accountId;
        }
        if ($role === 'reformation-coordinator') {
            return $accountId > 0 && (int) ($case['assigned_reformation_coordinator_account_id'] ?? 0) === $accountId;
        }

        return false;
    }

    public static function canEdit($user): bool
    {
        return in_array(self::roleKey(self::roleOf($user)), self::EDIT_ROLES, true);
    }

    public static function canAdd($user): bool
    {
        return in_array(self::roleKey(self::roleOf($user)), self::ADD_ROLES, true);
    }

    public static function canApprove($user): bool
    {
        return in_array(self::roleKey(self::roleOf($user)), self::APPROVE_ROLES, true);
    }

    public static function roleKey($role): string
    {
        return strtolower(str_replace(['_', ' '], '-', (string) $role));
    }

    private static function roleOf($user): string
    {
        return (string) (is_array($user) ? ($user['role'] ?? '') : ($user->role ?? ''));
    }

    public static function listCases(array $filters): array
    {
        return CaseRecord::listLegacyCases($filters);
    }

    public static function findCase($complaintId): ?array
    {
        return CaseRecord::findLegacyCase((int) $complaintId);
    }

    public static function classifications(): array
    {
        return CaseRecord::legacyClassifications();
    }

    public static function statusCounts(array $filters = []): array
    {
        $sql = "SELECT status, COUNT(*) AS total FROM complaints WHERE case_source = 'Legacy'";
        $params = [];
        if (!empty($filters['year'])) {
            $sql .= ' AND YEAR(COALESCE(original_case_date, submitted_at)) = ?';
            $params[] = (int) $filters['year'];
        }
        $sql .= ' GROUP BY status';

        return static::selectRows($sql, $params);
    }
}
