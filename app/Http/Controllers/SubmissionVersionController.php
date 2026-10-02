<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CaseRecord;
use App\Models\SubmissionVersion;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * "View Previous Versions" for SDRU personnel: every recorded version of a
 * case's complaint and counter-statements, read-only, with an objective
 * comparison between any two versions of the same submission.
 */
class SubmissionVersionController extends Controller
{
    public function index(Request $request): View|Response
    {
        $user = $request->user()->getAttributes();
        $case = CaseRecord::findCase((int) $request->query('id', 0));
        if (!$case || !SubmissionVersion::canView($user, $case)) {
            return response('Access denied.', 403);
        }
        $complaintId = (int) $case['complaint_id'];

        $subjects = [['type' => SubmissionVersion::COMPLAINT, 'id' => $complaintId, 'title' => 'Complaint', 'versions' => SubmissionVersion::forSubject(SubmissionVersion::COMPLAINT, $complaintId)]];
        foreach (DB::table('counter_statements as cs')->leftJoin('complaint_respondents as r', 'r.respondent_id', '=', 'cs.respondent_id')
                     ->where('cs.complaint_id', $complaintId)->orderBy('cs.counter_statement_id')->get(['cs.counter_statement_id', 'r.full_name']) as $statement) {
            $versions = SubmissionVersion::forSubject(SubmissionVersion::COUNTER_STATEMENT, (int) $statement->counter_statement_id);
            if ($versions) $subjects[] = ['type' => SubmissionVersion::COUNTER_STATEMENT, 'id' => (int) $statement->counter_statement_id,
                'title' => 'Counter-statement of ' . ($statement->full_name ?: 'respondent'), 'versions' => $versions];
        }

        // Comparison of two versions of one submission (?type=&subject=&from=&to=).
        $comparison = null;
        $type = (string) $request->query('type', '');
        $subjectId = (int) $request->query('subject', 0);
        foreach ($subjects as $subject) {
            if ($subject['type'] !== $type || $subject['id'] !== $subjectId) continue;
            $byNumber = array_column($subject['versions'], null, 'version_no');
            $from = $byNumber[(int) $request->query('from', 0)] ?? null;
            $to = $byNumber[(int) $request->query('to', 0)] ?? null;
            if ($from && $to && $from['version_no'] !== $to['version_no']) {
                [$from, $to] = $from['version_no'] < $to['version_no'] ? [$from, $to] : [$to, $from];
                $comparison = ['subject' => $subject, 'from' => $from, 'to' => $to, 'rows' => SubmissionVersion::compare($from['snapshot'], $to['snapshot'])];
            }
        }

        AuditLog::record($user, 'Submission History Viewed', 'Viewed the submission history of ' . $case['case_number'] . '.');

        return view('cases.versions', ['user' => $user, 'case' => $case, 'subjects' => $subjects, 'comparison' => $comparison]);
    }
}
