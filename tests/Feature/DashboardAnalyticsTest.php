<?php

namespace Tests\Feature;

use App\Helpers\Security;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Regression: dashboard/report analytics must account for every case status,
 * including Pending Verification (staff-assisted intake), so /dashboard and the
 * reports never fail with "Undefined array key".
 *
 * Runs against the local MySQL development database inside a rolled-back
 * transaction (opt-in, like StaffAssistedComplaintTest):
 *
 *   DARIS_MYSQL_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_dev php artisan test --filter=DashboardAnalyticsTest
 */
class DashboardAnalyticsTest extends TestCase
{
    use DatabaseTransactions;

    private const STATUSES = ['Pending Verification', 'Verified', 'Under Investigation', 'Returned for Revision', 'Rejected', 'Resolved',
        'For Reformation', 'Reformation in Progress', 'Awaiting Reformation Approval', 'Reformation Completed', 'Escalated', 'Archived'];

    protected function setUp(): void
    {
        parent::setUp();
        if (!getenv('DARIS_MYSQL_TESTS') || DB::connection()->getDriverName() !== 'mysql' || !in_array(DB::connection()->getDatabaseName(), ['daris_dev', 'daris_dev_enc_test'], true)) {
            $this->markTestSkipped('Set DARIS_MYSQL_TESTS=1 with DB_CONNECTION=mysql DB_DATABASE=daris_dev to run.');
        }
        config(['mail.default' => 'array']);
        URL::forceRootUrl('http://localhost');
    }

    private function account(string $role): User
    {
        $id = DB::table('accounts')->insertGetId([
            'first_name' => 'Dash', 'last_name' => 'Test', 'address' => 'Test', 'role' => $role, 'status' => 'active',
            'email' => 'dash-test-' . $role . '-' . bin2hex(random_bytes(3)) . '@example.test',
        ]);

        return User::findOrFail($id);
    }

    private function complaint(string $status, string $source, ?int $submittedBy, ?int $encodedBy = null): int
    {
        $now = now()->format('Y-m-d H:i:s');

        return (int) DB::table('complaints')->insertGetId([
            'case_number' => 'TEST-' . bin2hex(random_bytes(5)),
            'complaint_title' => 'Analytics test', 'submitted_by_account_id' => $submittedBy, 'encoded_by_account_id' => $encodedBy,
            'complainant_name' => 'Analytics Person', 'complainant_type' => 'Private Individual', 'complainant_gender' => 'Female',
            'case_classification' => 'Unclassified', 'incident_datetime' => $now, 'status' => $status, 'case_source' => $source,
            'submitted_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    private static function statusCounts(array $data): array
    {
        return array_column($data['casesByStatus'], 'total', 'label');
    }

    public function test_dashboard_analytics_count_pending_verification_without_double_counting(): void
    {
        $staff = $this->account('sdru-staff');
        $student = $this->account('student');
        $filters = Report::normalizeFilters([]);
        $before = Report::getDashboardData($filters, false);

        $this->complaint('Submitted', 'Staff-Assisted', null, (int) $staff->account_id);
        $this->complaint('Under Investigation', 'Online Submission', (int) $student->account_id);
        $after = Report::getDashboardData($filters, false);

        // Every status is present in the chart, in order, even when its count is zero.
        $this->assertSame(self::STATUSES, array_column($after['casesByStatus'], 'label'));

        $delta = fn (string $key) => $after['summary'][$key] - $before['summary'][$key];
        $this->assertSame(2, $delta('total_cases'));
        $this->assertSame(1, $delta('pending_verification_cases'));
        $this->assertSame(1, $delta('under_investigation_cases'));
        $this->assertSame(2, $delta('pending_cases'), 'Pending Verification and Under Investigation are both pending.');
        $this->assertSame(1, $delta('ongoing_cases'), 'An unverified staff-assisted complaint is not yet ongoing.');
        // The new staff-assisted case lands in the Pending Verification bucket only.
        foreach (self::STATUSES as $status) {
            $expected = ['Pending Verification' => 1, 'Under Investigation' => 1][$status] ?? 0;
            $this->assertSame($expected, self::statusCounts($after)[$status] - self::statusCounts($before)[$status], $status);
        }

        // The source filter splits staff-assisted and online complaints without overlap.
        $staffOnly = Report::getDashboardData(Report::normalizeFilters(['case_source' => 'Staff-Assisted']), false);
        $onlineOnly = Report::getDashboardData(Report::normalizeFilters(['case_source' => 'Online Submission']), false);
        $this->assertSame(self::countWhere('Submitted', 'Staff-Assisted'), $staffOnly['summary']['pending_verification_cases']);
        $this->assertSame(self::countWhere('Submitted', 'Online Submission'), $onlineOnly['summary']['pending_verification_cases']);
        $this->assertSame(self::countWhere('Under Investigation', 'Online Submission'), $onlineOnly['summary']['under_investigation_cases']);
        $this->assertSame(0, $staffOnly['summary']['under_investigation_cases'] - self::countWhere('Under Investigation', 'Staff-Assisted'));
    }

    public function test_yearly_report_includes_pending_verification(): void
    {
        $before = Report::getYearlyData(Report::normalizeFilters([]), false)['yearly'];
        $this->complaint('Submitted', 'Staff-Assisted', null, (int) $this->account('sdru-staff')->account_id);
        $after = Report::getYearlyData(Report::normalizeFilters([]), false)['yearly'];

        $this->assertSame(1, $after['summary']['pending_verification_cases'] - $before['summary']['pending_verification_cases']);
        $this->assertSame(1, $after['summary']['pending_cases'] - $before['summary']['pending_cases']);
        $this->assertContains('Pending Verification', $after['statusByYear']['columns']);
        $this->assertSame(1, $after['statusByYear']['grand']['Pending Verification'] - ($before['statusByYear']['grand']['Pending Verification'] ?? 0));
    }

    public function test_dashboard_and_reports_load_for_every_role_with_a_pending_verification_case(): void
    {
        $staff = $this->account('sdru-staff');
        $this->complaint('Submitted', 'Staff-Assisted', null, (int) $staff->account_id);

        foreach (['sdru-staff', 'head-of-sdru', 'coordinator', 'reformation-coordinator', 'student', 'employee', 'private-individual', 'respondent'] as $role) {
            $this->actingAs($role === 'sdru-staff' ? $staff : $this->account($role))
                ->get(route('dashboard'))->assertOk();
            $this->getJson(route('dashboard') . '?ajax=1')->assertOk();
        }

        $this->actingAs($this->account('head-of-sdru'));
        $this->get(route('reports.index'))->assertOk()->assertSee('Pending Verification');
        $this->get(route('reports.index') . '?report=yearly')->assertOk();
        $token = Security::csrfToken();
        foreach (['', 'report=yearly&'] as $mode) {
            foreach (['excel', 'pdf'] as $type) {
                $this->get(route('reports.index') . '?' . $mode . 'export=' . $type . '&csrf_token=' . $token)->assertOk();
            }
        }
    }

    private static function countWhere(string $status, string $source): int
    {
        return (int) DB::table('complaints')->where('status', $status)->where('case_source', $source)->count();
    }
}
