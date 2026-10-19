<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

/**
 * "Back" buttons on record pages that return to the page the record was
 * opened from (Audit Logs, Case Management, a notification, ...) instead of a
 * fixed list page.
 *
 * The origin is remembered per record in the session, so it survives the page
 * reloading itself after an action (approve / reject / update), when the
 * referrer is the record page itself. Only same-host referrers are trusted;
 * the fallback is Case Management.
 */
trait RemembersBackLink
{
    private const BACK_LINK_LABELS = [
        '/cases' => 'Back to Case Management',
        '/audit-logs' => 'Back to Audit Logs',
        '/dashboard' => 'Back to Dashboard',
        '/notifications' => 'Back to Notifications',
        '/archived-cases' => 'Back to Archived Cases',
        '/hearings' => 'Back to Hearings',
        '/reports' => 'Back to Reports',
        '/messages' => 'Back to Messages',
    ];

    /**
     * @param  string  $sessionKey  per-record key, e.g. "case_back_url.12"
     * @param  string  $selfPattern  regex for paths that belong to the record
     *                               itself (its page, sub-pages, edit forms) and
     *                               must never become the back target
     * @return array{0: string, 1: string} [url, label]
     */
    protected function rememberedBackLink(Request $request, string $sessionKey, string $selfPattern): array
    {
        $referer = (string) $request->headers->get('referer', '');
        $parts = $referer !== '' ? parse_url($referer) : false;
        if ($parts && ($parts['host'] ?? '') === $request->getHost() && !$request->ajax()) {
            $path = rtrim((string) ($parts['path'] ?? ''), '/');
            $isSelf = (bool) preg_match($selfPattern, $path);
            $isAuthPage = (bool) preg_match('#/(login|logout|register|forgot[-_]password|reset[-_]password|activate)(\.php)?$#', $path);
            if (!$isSelf && !$isAuthPage) {
                session()->put($sessionKey, $referer);
            }
        }

        $backUrl = (string) session($sessionKey, '');
        if ($backUrl === '') {
            return [route('cases.index'), 'Back to Case Management'];
        }

        $backPath = rtrim((string) parse_url($backUrl, PHP_URL_PATH), '/');
        foreach (self::BACK_LINK_LABELS as $suffix => $label) {
            if (str_ends_with($backPath, $suffix)) {
                return [$backUrl, $label];
            }
        }

        return [$backUrl, 'Back'];
    }
}
