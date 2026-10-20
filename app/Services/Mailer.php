<?php

namespace App\Services;

use App\Models\CaseRecord;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Outbound DARIS email.
 *
 * Messages are delivered through Laravel's configured mailer (SMTP settings in
 * .env). Delivery is bounded by a per-request time budget so a slow SMTP
 * server can never stall a page that fans notifications out to many people,
 * and every attempt is appended to storage/app/outbound_emails/<date>.log.
 */
class Mailer
{
    private static ?float $requestDeadline = null;

    public static function applicationUrl($path = ''): string
    {
        $path = trim((string) $path);
        if ($path !== '' && preg_match('#^https?://#i', $path)) {
            return $path;
        }

        $baseUrl = rtrim((string) (config('daris.mail_public_url') ?: config('app.url')), '/');

        return $path === '' ? $baseUrl : $baseUrl . '/' . ltrim($path, '/');
    }

    public static function send($to, $subject, $htmlBody): bool
    {
        $to = trim((string) $to);
        $subject = trim((string) $subject);

        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            self::log($to, $subject, false, 'Invalid recipient email address.');
            return false;
        }

        $mailer = (string) config('mail.default');
        if ($mailer === 'smtp' && (trim((string) config('mail.mailers.smtp.username')) === ''
            || (string) config('mail.mailers.smtp.password') === ''
            || trim((string) config('mail.from.address')) === '')) {
            self::log($to, $subject, false, 'SMTP is not configured. Set MAIL_USERNAME, MAIL_PASSWORD and MAIL_FROM_ADDRESS in .env.');
            return false;
        }

        $timeout = max(1, min(15, (int) config('daris.mail_timeout', 4)));
        $budget = max($timeout, min(30, (int) config('daris.mail_request_budget', 8)));
        self::$requestDeadline ??= microtime(true) + $budget;
        if (self::$requestDeadline - microtime(true) <= 0.1) {
            self::log($to, $subject, false, 'Email skipped because the request mail time budget was exhausted.');
            return false;
        }

        $appName = 'DARIS - Discipline and Reformation Information System';
        $body = '<!DOCTYPE html><html><body style="margin:0;padding:24px;font-family:Verdana,Arial,sans-serif;background:#f5f7f4;color:#172017">'
            . '<div style="max-width:560px;margin:0 auto;background:#fff;border:1px solid #dce5da;border-radius:12px;padding:24px">'
            . '<div style="font-size:18px;font-weight:bold;color:#167a22;margin-bottom:14px">DARIS</div>'
            . $htmlBody
            . '<hr style="border:none;border-top:1px solid #edf3ec;margin:20px 0">'
            . '<div style="color:#71806e;font-size:12px">This is an automated message from ' . e($appName) . '.</div>'
            . '</div></body></html>';

        try {
            Mail::html($body, function ($message) use ($to, $subject) {
                $message->to($to)->subject($subject);
                $message->getHeaders()->addTextHeader('X-Mailer', 'DARIS');
            });
            self::log($to, $subject, true);
            return true;
        } catch (Throwable $exception) {
            self::log($to, $subject, false, $exception->getMessage());
            return false;
        }
    }

    private static function log($to, $subject, $delivered, $error = null): void
    {
        $logDir = storage_path('app/outbound_emails');
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }

        $entry = ['time' => now()->format('Y-m-d H:i:s'), 'to' => $to, 'subject' => $subject, 'delivered' => (bool) $delivered];
        if ($error !== null) {
            $entry['error'] = $error;
        }

        @file_put_contents($logDir . DIRECTORY_SEPARATOR . now()->format('Y-m-d') . '.log',
            json_encode($entry, JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    public static function invitationEmailBody($fullName, $activationUrl, $caseNumber, bool $isResend = false): string
    {
        $validHours = CaseRecord::INVITATION_VALID_HOURS;
        $expiresAt = now()->addHours($validHours)->format('M d, Y \a\t h:i A');

        return '<p>Dear ' . e($fullName) . ',</p>'
            . ($isResend
                ? '<p>Here is a new secure invitation link for the case where you are named as a respondent. Any earlier invitation link no longer works.</p>'
                : '<p>You have been invited to access a DARIS case where you are named as a respondent.</p>')
            . '<p>Open the secure invitation below, then sign in to your existing Student account or create a Student account. The case will only be linked after DARIS verifies your invitation and account email.</p>'
            . '<p><a href="' . e($activationUrl) . '" style="background:#1a9d00;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none;display:inline-block">Open Case Invitation</a></p>'
            . '<p>This one-time link is specific to this case and respondent record.</p>'
            . '<p style="background:#fff8e1;border-left:4px solid #b8860b;padding:10px 12px"><strong>This link expires in ' . $validHours
            . ' hours, on ' . e($expiresAt) . '.</strong> If it expires before you use it, contact the SDRU office or your assigned '
            . 'coordinator to have a new link sent.</p>'
            . '<p style="color:#71806e;font-size:13px">If the button does not work, copy this link into your browser:<br>'
            . e($activationUrl) . '</p>';
    }

    public static function googleSignInLabel(): string
    {
        return 'Sign in with Google';
    }

    public static function emailVerificationCodeEmailBody(string $fullName, string $code, int $validMinutes = 10): string
    {
        $name = trim($fullName);
        $greeting = $name !== '' ? 'Hello ' . e($name) . ',' : 'Hello,';

        return '<p>' . $greeting . '</p>'
            . '<p>Thanks for creating a DARIS account. Enter this code on the email verification screen to verify your address:</p>'
            . '<p style="font-size:28px;font-weight:bold;letter-spacing:8px;text-align:center;color:#123c1b;background:#eaf7e8;padding:16px;border-radius:8px">' . e($code) . '</p>'
            . '<p>This one-time code expires in ' . (int) $validMinutes . ' minutes.</p>'
            . '<p>If you did not create a DARIS account, you can ignore this email.</p>'
            . '<p>DARIS staff will never ask you to share this code.</p>';
    }

    public static function passwordResetEmailBody($fullName, $resetUrl, $validMinutes = 60): string
    {
        $name = trim((string) $fullName);
        $greeting = $name !== '' ? 'Dear ' . e($name) . ',' : 'Hello,';

        return '<p>' . $greeting . '</p>'
            . '<p>Someone asked to reset the password on your DARIS account. To set a new password, click the button below.</p>'
            . '<p><a href="' . e($resetUrl) . '" style="background:#1a9d00;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none;display:inline-block">Set a New Password</a></p>'
            . '<p>The link can be used once and expires in ' . (int) $validMinutes . ' minutes.</p>'
            . '<p>If you did not ask for this, nothing has changed: your current password still works, and you can ignore this email.</p>'
            . '<p style="color:#71806e;font-size:13px">If the button does not work, copy this link into your browser:<br>'
            . e($resetUrl) . '</p>';
    }

    public static function googleSignInCodeEmailBody(string $fullName, string $code, int $validMinutes = 10): string
    {
        $name = trim($fullName);
        $greeting = $name !== '' ? 'Hello ' . e($name) . ',' : 'Hello,';

        return '<p>' . $greeting . '</p>'
            . '<p>Use this one-time code to finish signing in to DARIS with Google:</p>'
            . '<p style="font-size:28px;font-weight:bold;letter-spacing:8px;text-align:center;color:#123c1b;background:#eaf7e8;padding:16px;border-radius:8px">' . e($code) . '</p>'
            . '<p>This code expires in ' . (int) $validMinutes . ' minutes and can be used once. DARIS will not ask you to share this code with anyone.</p>'
            . '<p>If you did not try to sign in, you can ignore this email.</p>';
    }

    public static function noticeEmailBody($greeting, $messageText, $actionUrl, $actionLabel): string
    {
        return '<p>' . e($greeting) . ',</p>'
            . '<p>' . nl2br(e($messageText)) . '</p>'
            . ($actionUrl
                ? '<p><a href="' . e($actionUrl) . '" style="background:#1a9d00;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none;display:inline-block">' . e($actionLabel) . '</a></p>'
                : '')
            . '<p style="color:#71806e;font-size:13px">Please log in to DARIS to view the update. Do not reply to this email.</p>';
    }

    /** Sent to the assigned coordinator once a respondent verifies their case invitation. No respondent or complaint details. */
    public static function respondentLinkedEmailBody(string $caseNumber, string $caseUrl): string
    {
        return '<p>Good day,</p>'
            . '<p>The Respondent for Case #' . e($caseNumber) . ' has successfully accepted the invitation and linked their account to the Discipline and Reformation Information System (DARIS).</p>'
            . '<p>You may now proceed with the appropriate action:</p>'
            . '<ul style="padding-left:20px">'
            . '<li><strong>Continue Investigation</strong> &ndash; Continue handling the complaint case.</li>'
            . '<li><strong>Forward Case</strong> &ndash; Forward the case through the existing authorized workflow, if applicable.</li>'
            . '</ul>'
            . '<p><a href="' . e($caseUrl) . '" style="background:#1a9d00;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none;display:inline-block">View Case Details</a></p>'
            . '<p>Thank you.</p>'
            . '<p>Student Discipline and Reformation Unit (SDRU)<br>Discipline and Reformation Information System (DARIS)</p>'
            . '<p style="color:#71806e;font-size:13px">If the button does not work, copy this link into your browser:<br>'
            . e($caseUrl) . '</p>';
    }

    public static function respondentNoticeEmailBody($fullName, $caseNumber): string
    {
        return '<p>Dear ' . e($fullName) . ',</p>'
            . '<p>You have been named as a <strong>respondent</strong> on case '
            . '<strong>' . e($caseNumber) . '</strong> in the Discipline and Reformation Information System (DARIS).</p>'
            . '<p>Please watch your email for further instructions from the SDRU office regarding this case. You may be asked to file a counter-statement, provide additional information, or attend a hearing.</p>'
            . '<p style="color:#71806e;font-size:13px">This is an automated message from DARIS — Discipline and Reformation Information System. Do not reply to this email.</p>';
    }
}
