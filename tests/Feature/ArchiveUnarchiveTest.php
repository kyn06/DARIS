<?php

namespace Tests\Feature;

use App\Models\CaseRecord;
use App\Models\User;
use App\Support\FieldEncryption;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Archive / Unarchive: the Head archives directly, a discipline coordinator through Head approval,
 * SDRU staff not at all; unarchiving restores the status the case had when it was archived.
 *
 *   DARIS_MYSQL_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_dev php artisan test --filter=ArchiveUnarchiveTest
 */
class ArchiveUnarchiveTest extends TestCase
{
    use DatabaseTransactions;

    private array $a = [];

    protected function setUp(): void
    {
        parent::setUp();
        if (!getenv('DARIS_MYSQL_TESTS') || DB::connection()->getDriverName() !== 'mysql' || !in_array(DB::connection()->getDatabaseName(), ['daris_dev', 'daris_dev_enc_test'], true)) {
            $this->markTestSkipped('Set DARIS_MYSQL_TESTS=1 with DB_CONNECTION=mysql DB_DATABASE=daris_dev to run.');
        }
        config(['mail.default' => 'array']);
        URL::forceRootUrl('http://localhost');
        foreach (['head' => 'head-of-sdru', 'staff' => 'sdru-staff', 'coordinator' => 'coordinator', 'student' => 'student'] as $key => $role) {
            $this->a[$key] = User::findOrFail(DB::table('accounts')->insertGetId([
                'first_name' => 'Arc', 'last_name' => ucfirst($key), 'address' => 'Test', 'role' => $role, 'status' => 'active',
                'email' => 'arc-test-' . $key . '-' . bin2hex(random_bytes(3)) . '@example.test',
            ]));
        }
    }

    /** A case already in $status (fixture); transitions under test go through the case actions. */
    private function caseIn(string $status): int
    {
        return (int) DB::table('complaints')->insertGetId([
            'case_number' => 'ARC-' . bin2hex(random_bytes(4)), 'complaint_title' => 'Archive test', 'submitted_by_account_id' => $this->a['student']->account_id,
            'complainant_name' => 'Arc Student', 'complainant_type' => 'Student', 'incident_datetime' => now()->subDays(10), 'incident_location' => 'Library',
            'complaint_details' => 'Archive test.', 'status' => $status, 'case_source' => 'Online Submission', 'outcome' => $status === 'Resolved' ? 'Warning.' : null,
            'assigned_coordinator_account_id' => $this->a['coordinator']->account_id, 'reformation_completed_at' => $status === 'Reformation Completed' ? now()->subDay() : null,
            'submitted_at' => now()->subDays(10), 'updated_at' => now(),
        ]);
    }

    private function act(string $who, int $id, array $post)
    {
        return $this->actingAs($this->a[$who])->post(route('cases.show') . '?id=' . $id, $post);
    }

    private function caseStatus(int $id): string
    {
        return (string) CaseRecord::findCase($id)['status'];
    }

    public function test_unarchive_restores_the_status_the_case_was_archived_from(): void
    {
        foreach (['Rejected', 'Resolved', 'Reformation Completed', 'Escalated'] as $from) {
            $id = $this->caseIn($from);
            for ($cycle = 1; $cycle <= 2; $cycle++) {
                $this->act('head', $id, ['case_action' => 'archive']);
                $this->assertSame('Archived', $this->caseStatus($id), "$from archived (cycle $cycle)");
                $this->act('head', $id, ['case_action' => 'unarchive']);
                $this->assertSame($from, $this->caseStatus($id), "$from restored (cycle $cycle)");
            }
        }
    }

    public function test_activity_recorded_while_archived_does_not_change_the_restored_status(): void
    {
        $id = $this->caseIn('Rejected');
        $this->act('head', $id, ['case_action' => 'archive']);
        CaseRecord::recordCaseActivity($id, 'Respondent Account Activated', 'Activated while the case was archived.', $this->a['student']->account_id);
        $this->act('head', $id, ['case_action' => 'unarchive']);
        $this->assertSame('Rejected', $this->caseStatus($id));
        $this->assertDatabaseHas('case_history', ['complaint_id' => $id, 'action' => 'Unarchived Case', 'previous_status' => 'Archived', 'new_status' => 'Rejected']);
    }

    public function test_staff_cannot_archive_or_unarchive_and_sees_no_buttons(): void
    {
        $resolved = $this->caseIn('Resolved');
        $this->act('staff', $resolved, ['case_action' => 'archive']);
        $this->assertSame('Resolved', $this->caseStatus($resolved));
        $this->assertSame(['Your role cannot perform this case action.'], session('case_errors'));
        // Forged AJAX archive request (the archive button posts with X-Requested-With) is refused too.
        $this->actingAs($this->a['staff'])->post(route('cases.show') . '?id=' . $resolved, ['case_action' => 'archive'], ['X-Requested-With' => 'XMLHttpRequest']);
        $this->assertSame('Resolved', $this->caseStatus($resolved));

        $archived = $this->caseIn('Resolved');
        $this->act('head', $archived, ['case_action' => 'archive']);
        $this->act('staff', $archived, ['case_action' => 'unarchive']);
        $this->assertSame('Archived', $this->caseStatus($archived));

        $completed = $this->caseIn('Reformation Completed');
        foreach ([$resolved, $archived, $completed] as $id) {
            $html = $this->actingAs($this->a['staff'])->get(route('cases.show') . '?id=' . $id)->assertOk()->getContent();
            $this->assertStringNotContainsString('value="archive"', $html);
            $this->assertStringNotContainsString('value="unarchive"', $html);
            if ($id !== $completed) { // a completed reformation is read-only for everyone
                $this->assertStringContainsString('id="openUpdateModal"', $html, 'Add Case Update stays available to staff.');
                $this->assertStringContainsString('value="classify"', $html, 'Classification stays available to staff.');
            }
        }
        $this->actingAs($this->a['staff'])->get(route('cases.show') . '?id=' . $completed)->assertSee('Reformation completed');
        $this->actingAs($this->a['head'])->get(route('cases.show') . '?id=' . $completed)->assertSee('value="archive"', false);
        // The Head keeps both.
        $this->actingAs($this->a['head'])->get(route('cases.show') . '?id=' . $archived)->assertSee('value="unarchive"', false);
        $this->actingAs($this->a['head'])->get(route('cases.show') . '?id=' . $resolved)->assertSee('value="archive"', false);
    }

    public function test_coordinator_archive_and_unarchive_need_head_approval(): void
    {
        $id = $this->caseIn('Rejected');
        foreach (['archive' => 'Archived', 'unarchive' => 'Rejected'] as $action => $after) {
            $this->act('coordinator', $id, ['case_action' => $action]);
            $this->assertNotSame($after, $this->caseStatus($id), "$action waits for approval");
            $approvalId = (int) DB::table('case_approvals')->where('complaint_id', $id)->where('action_type', $action)->where('status', 'Pending')->value('approval_id');
            $this->assertGreaterThan(0, $approvalId);
            $this->act('head', $id, ['case_action' => 'approval_decision', 'approval_id' => $approvalId, 'approval_decision' => 'approve']);
            $this->assertSame($after, $this->caseStatus($id));
        }
    }

    public function test_archived_cases_are_separate_role_scoped_and_read_only(): void
    {
        $visibleId = $this->caseIn('Resolved');
        $hiddenId = $this->caseIn('Resolved');
        $otherCoordinator = User::findOrFail(DB::table('accounts')->insertGetId([
            'first_name' => 'Other', 'last_name' => 'Coordinator', 'address' => 'Test', 'role' => 'coordinator', 'status' => 'active',
            'email' => 'arc-test-other-coordinator-' . bin2hex(random_bytes(3)) . '@example.test',
        ]));
        DB::table('complaints')->where('complaint_id', $hiddenId)->update(['assigned_coordinator_account_id' => $otherCoordinator->account_id]);
        $this->act('head', $visibleId, ['case_action' => 'archive']);
        $this->act('head', $hiddenId, ['case_action' => 'archive']);
        DB::table('complaints')->where('complaint_id', $visibleId)
            ->update(['complainant_name' => FieldEncryption::encrypt('Visible Complainant')]);
        CaseRecord::createRespondent($visibleId, [
            'respondent_type' => 'Student',
            'full_name' => FieldEncryption::encrypt('Visible Respondent'),
        ]);

        $visibleNumber = (string) DB::table('complaints')->where('complaint_id', $visibleId)->value('case_number');
        $hiddenNumber = (string) DB::table('complaints')->where('complaint_id', $hiddenId)->value('case_number');

        $this->actingAs($this->a['head'])->get(route('cases.index'))
            ->assertOk()
            ->assertDontSee($visibleNumber);
        $this->actingAs($this->a['head'])->get(route('archived_cases.index'))
            ->assertOk()
            ->assertSee($visibleNumber)
            ->assertSee('Original Case Status')
            ->assertSee('Resolved')
            ->assertSee('Visible Complainant')
            ->assertSee('Visible Respondent')
            ->assertDontSee('enc:v1:')
            ->assertDontSee('status-archived')
            ->assertSee('View Details')
            ->assertDontSee('case-actions-trigger')
            ->assertDontSee('value="unarchive"', false)
            ->assertSee('readonly=1');
        $this->actingAs($this->a['staff'])->get(route('archived_cases.index'))
            ->assertOk()
            ->assertSee($visibleNumber)
            ->assertDontSee('value="unarchive"', false);
        $this->actingAs($this->a['coordinator'])->get(route('archived_cases.index'))
            ->assertOk()
            ->assertSee($visibleNumber)
            ->assertDontSee($hiddenNumber);
        $this->actingAs($this->a['student'])->get(route('archived_cases.index'))->assertForbidden();
    }

    public function test_archived_search_filters_sorting_and_server_pagination_compose(): void
    {
        $ids = [];
        for ($index = 0; $index < 12; $index++) {
            $id = $this->caseIn('Resolved');
            DB::table('complaints')->where('complaint_id', $id)->update([
                'case_number' => sprintf('ARC-PAGE-%02d', $index),
                'complainant_name' => $index === 4 ? 'Searchable Complainant' : 'Archive Person ' . $index,
                'case_classification' => 'Test Classification',
                'status' => 'Archived',
                'updated_at' => now()->subDays($index),
            ]);
            $ids[] = $id;
        }

        $this->actingAs($this->a['head'])
            ->get(route('archived_cases.index', [
                'search' => 'Searchable Complainant',
                'classification' => 'Test Classification',
                'date_from' => now()->subDays(5)->toDateString(),
                'date_to' => now()->toDateString(),
                'sort' => 'case_number',
                'direction' => 'asc',
                'per_page' => 10,
            ]))
            ->assertOk()
            ->assertSee('ARC-PAGE-04')
            ->assertDontSee('ARC-PAGE-03');

        $this->actingAs($this->a['head'])
            ->get(route('archived_cases.index', ['per_page' => 10]))
            ->assertOk()
            ->assertSee('ARC-PAGE-00')
            ->assertSee('Next')
            ->assertSee('per_page=10');
    }
}
