<?php

namespace App\Http\Middleware;

use App\Helpers\Security;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Role-based access: `role:coordinator,head-of-sdru`. Roles are compared in
 * their normalised dashed form, so "Head of SDRU", "head_of_sdru" and
 * "head-of-sdru" are the same role. The groups below mirror the role lists the
 * original controllers checked.
 */
class RequireRole
{
    public const GROUPS = [
        // Case Management, Reports, Legacy Cases
        'staff' => ['admin', 'sdr-staff', 'sdru-staff', 'coordinator', 'reformation-coordinator', 'head-of-sdru', 'sdru-head'],
        // Hearings
        'hearing-staff' => ['admin', 'sdr-staff', 'sdru-staff', 'coordinator', 'head-of-sdru', 'sdru-head'],
        // Encoding staff-assisted complaints (SDRU staff only)
        'intake' => ['admin', 'sdr-staff', 'sdru-staff'],
        // Claim codes / link requests on staff-assisted complaints
        'intake-manage' => ['admin', 'sdr-staff', 'sdru-staff', 'head-of-sdru', 'sdru-head'],
        // Users, Audit Logs, backups
        'head' => ['head-of-sdru', 'sdru-head'],
        // Complainant / respondent portal
        'student' => ['student', 'employee', 'private-individual'],
    ];

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $allowed = [];
        foreach ($roles as $role) {
            array_push($allowed, ...(self::GROUPS[$role] ?? [$role]));
        }

        $roleKey = Security::normalizeRole($request->user()?->role);
        if (!in_array($roleKey, $allowed, true)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
            }
            abort(403, 'You do not have permission to access this page.');
        }

        return $next($request);
    }
}
