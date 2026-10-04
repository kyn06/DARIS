<?php

namespace App\Http\Controllers;

use App\Helpers\Security;
use App\Models\AuditLog;
use App\Models\CaseApproval;
use App\Models\CaseRecord;
use App\Models\CounterStatement;
use App\Models\LegacyCase;
use App\Models\ReformationReport;
use App\Services\FileUploadService;
use App\Services\GoogleDriveService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves case evidence and reformation reports after a per-file access check.
 * Every access is audited; inline JPG/PNG evidence is stamped with the viewer's
 * name and the time (when the GD extension is available).
 */
class AttachmentController extends Controller
{
    private const INLINE_TYPES = ['application/pdf', 'image/jpeg', 'image/png'];

    public function show(Request $request): Response
    {
        $user = $request->user()->getAttributes();
        $mode = $request->query('mode', 'view') === 'download' ? 'download' : 'view';
        $file = CaseRecord::findEvidence((int) $request->query('id', 0));
        if (!$file || !$this->canAccess($user, $file)) {
            return response('Access denied.', 403);
        }

        $disposition = $mode === 'download' || !in_array($file['mime_type'], self::INLINE_TYPES, true) ? 'attachment' : 'inline';
        $filename = preg_replace('/[^A-Za-z0-9._ -]/', '_', basename($file['original_filename'])) ?: 'attachment';

        if (($file['storage_provider'] ?? 'local') === 'google_drive' && !empty($file['drive_file_id'])) {
            $contents = (new GoogleDriveService(null, (int) ($user['account_id'] ?? 0)))->download($file['drive_file_id']);
            if ($contents === null) {
                return response('Attachment not found in Google Drive.', 404);
            }
            AuditLog::record($user, 'Attachment Access', ucfirst($disposition) . ' access to ' . $filename . ' for ' . $file['case_number'] . '.');

            return $this->fileResponse($contents, $file['mime_type'], $filename, $disposition);
        }

        $absolutePath = $this->evidencePath((string) $file['file_path']);
        if ($absolutePath === null) {
            return response('Attachment not found.', 404);
        }

        AuditLog::record($user, 'Attachment Access', ucfirst($disposition) . ' access to ' . $filename . ' for ' . $file['case_number'] . '.');

        if ($disposition === 'inline' && in_array($file['mime_type'], ['image/jpeg', 'image/png'], true)) {
            $stamped = $this->stampedImage($user, $absolutePath, $file['mime_type']);
            if ($stamped !== null) {
                return $this->fileResponse($stamped, $file['mime_type'], $filename, $disposition);
            }
        }

        return $this->fileResponse((string) file_get_contents($absolutePath), $file['mime_type'], $filename, $disposition);
    }

    public function reformationReport(Request $request): Response
    {
        $user = $request->user()->getAttributes();
        $mode = $request->query('mode', 'view') === 'download' ? 'download' : 'view';
        $report = ReformationReport::findReport((int) $request->query('id', 0));
        if (!$report || !$this->canAccessReformationReport($user, $report)) {
            return response('Access denied.', 403);
        }

        $absolutePath = $this->evidencePath((string) $report['file_path']);
        if ($absolutePath === null) {
            return response('Report not found.', 404);
        }

        $disposition = $mode === 'download' || !in_array($report['mime_type'], self::INLINE_TYPES, true) ? 'attachment' : 'inline';
        $filename = preg_replace('/[^A-Za-z0-9._ -]/', '_', basename($report['original_filename'])) ?: 'attachment';
        AuditLog::record($user, 'Report Access', ucfirst($disposition) . ' access to ' . $filename . ' for ' . $report['case_number'] . '.');

        return $this->fileResponse((string) file_get_contents($absolutePath), $report['mime_type'], $filename, $disposition);
    }

    /** Absolute path of a stored evidence file, only if it is inside the evidence folder. */
    private function evidencePath(string $relativePath): ?string
    {
        $storageRoot = realpath(FileUploadService::storagePath('storage/evidence'));
        $absolutePath = realpath(FileUploadService::storagePath($relativePath));
        if (!$storageRoot || !$absolutePath || !str_starts_with($absolutePath, $storageRoot . DIRECTORY_SEPARATOR) || !is_file($absolutePath)) {
            return null;
        }

        return $absolutePath;
    }

    private function fileResponse(string $contents, string $mimeType, string $filename, string $disposition): Response
    {
        return response($contents, 200, [
            'Content-Type' => $mimeType,
            'Content-Length' => (string) strlen($contents),
            'Content-Disposition' => $disposition . '; filename="' . addcslashes($filename, '"\\') . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /** JPG/PNG with a "Viewed by <name> (<id>) | <time>" strip, or null when it cannot be stamped. */
    private function stampedImage(array $user, string $absolutePath, string $mimeType): ?string
    {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagecreatetruecolor')) {
            return null;
        }

        $contents = @file_get_contents($absolutePath);
        $source = $contents === false ? false : @imagecreatefromstring($contents);
        if ($source === false) {
            return null;
        }

        $width = (int) imagesx($source);
        $height = (int) imagesy($source);
        if ($width < 80 || $height < 80) {
            imagedestroy($source);
            return null;
        }

        $image = imagecreatetruecolor($width, $height);
        if (!$image) {
            imagedestroy($source);
            return null;
        }
        imagecopy($image, $source, 0, 0, 0, 0, $width, $height);
        imagedestroy($source);

        $name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
        if ($name === '') {
            $name = (string) ($user['email'] ?? 'User');
        }
        $stamp = sprintf('Viewed by %s (%s) | %s | DARIS', $name, (string) ($user['account_id'] ?? '-'), now()->format('M d, Y h:i A'));

        $maxTextWidth = $width - 16;
        $font = 5;
        while ($font > 2 && imagefontwidth($font) * strlen($stamp) > $maxTextWidth) {
            $font--;
        }
        while (strlen($stamp) > 3 && imagefontwidth($font) * strlen($stamp) > $maxTextWidth) {
            $stamp = substr($stamp, 0, -4) . '...';
        }

        $stripHeight = max(imagefontheight($font) + 8, (int) round($height * 0.05));
        imagefilledrectangle($image, 0, $height - $stripHeight, $width, $height, (int) imagecolorallocate($image, 236, 241, 235));
        $textColor = (int) imagecolorallocate($image, 35, 48, 36);
        $x = max(8, (int) (($width - imagefontwidth($font) * strlen($stamp)) / 2));
        $y = $height - $stripHeight + max(3, (int) (($stripHeight - imagefontheight($font)) / 2));
        imagestring($image, $font, $x, $y, $stamp, $textColor);

        ob_start();
        $encoded = $mimeType === 'image/png' ? @imagepng($image) : @imagejpeg($image, null, 90);
        imagedestroy($image);
        $data = (string) ob_get_clean();

        return $encoded && $data !== '' ? $data : null;
    }

    private function canAccess(array $user, array $file): bool
    {
        $role = Security::normalizeRole($user['role'] ?? '');
        $accountId = (int) $user['account_id'];

        if (($file['case_source'] ?? '') === 'Legacy') {
            return LegacyCase::canAccessCase($user, $file);
        }
        // Evidence removed from a later version is kept only for the submission history.
        if (!empty($file['removed_at'])) {
            return \App\Models\SubmissionVersion::canView($user, $file);
        }
        if ($role === 'student') {
            if (!empty($file['counter_statement_id'])) {
                $owner = CounterStatement::respondentAccountId((int) $file['counter_statement_id']);
                return $owner && (int) $owner['respondent_account_id'] === $accountId;
            }
            if (!empty($file['update_id'])) {
                return false;
            }
            return (int) $file['submitted_by_account_id'] === $accountId;
        }
        if ($role === 'coordinator') return (int) $file['assigned_coordinator_account_id'] === $accountId;
        if ($role === 'reformation-coordinator') return (int) $file['assigned_reformation_coordinator_account_id'] === $accountId;
        if ($role === 'respondent') {
            if (empty($file['counter_statement_id'])) return false;
            $owner = CounterStatement::respondentAccountId((int) $file['counter_statement_id']);
            return $owner && (int) $owner['respondent_account_id'] === $accountId;
        }

        return in_array($role, ['admin', 'sdr-staff', 'sdru-staff', 'head-of-sdru', 'sdru-head'], true);
    }

    private function canAccessReformationReport(array $user, array $report): bool
    {
        $role = Security::normalizeRole($user['role'] ?? '');
        if ($role === 'reformation-coordinator') return (int) $report['assigned_reformation_coordinator_account_id'] === (int) $user['account_id'];
        if ($role === 'admin') return true;
        if (in_array($role, ['head-of-sdru', 'sdru-head'], true)) {
            foreach (CaseApproval::forCase((int) $report['complaint_id']) as $approval) {
                if (in_array($approval['action_type'] ?? '', ['reformation_report_submit', 'reformation_completed'], true)
                    && in_array($approval['status'] ?? '', ['Pending', 'Approved'], true)) {
                    return true;
                }
                // A participant's report: only after THAT participant's report was forwarded to the Head.
                if (($approval['action_type'] ?? '') === \App\Models\ReformationParticipant::REPORT_REVIEW_ACTION
                    && !empty($report['participant_id']) && (int) ($approval['participant_id'] ?? 0) === (int) $report['participant_id']
                    && in_array($approval['status'] ?? '', ['Pending', 'Approved', 'Rejected'], true)) {
                    return true;
                }
            }
        }

        return false;
    }
}
