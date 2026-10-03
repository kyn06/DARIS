<?php

namespace App\Helpers;

/**
 * Evidence links: web addresses (a Facebook post, a Google Drive file, ...)
 * given as evidence references beside uploaded files. Only http(s) addresses
 * with a real host are accepted, so a stored link is always safe to render as
 * <a href>. An address typed without "https://" gets it added.
 */
class EvidenceLinks
{
    public const MAX_LINKS = 10;
    public const MAX_LENGTH = 2048;

    /**
     * Cleans the posted evidence_links[] values.
     *
     * @return array{urls: string[], errors: string[]}
     */
    public static function fromInput($input): array
    {
        $urls = [];
        $errors = [];
        foreach ((array) $input as $value) {
            if (!is_scalar($value)) continue;
            $value = trim((string) $value);
            if ($value === '') continue;

            $url = self::normalize($value);
            if ($url === null) {
                $errors[] = '"' . mb_strimwidth($value, 0, 80, '...') . '" is not a valid evidence link. Use a full web address such as https://drive.google.com/...';
                continue;
            }
            $urls[strtolower($url)] = $url;
        }
        $urls = array_values($urls);
        if (count($urls) > self::MAX_LINKS) {
            $errors[] = 'You can add up to ' . self::MAX_LINKS . ' evidence links.';
        }

        return ['urls' => $urls, 'errors' => $errors];
    }

    /** The URL to store, or null when the value is not an acceptable http(s) link. */
    public static function normalize(string $value): ?string
    {
        $value = trim($value);
        if ($value === '' || mb_strlen($value) > self::MAX_LENGTH || preg_match('/[\s\x00-\x1F\x7F<>"]/u', $value)) return null;
        if (!preg_match('~^[a-z][a-z0-9+.-]*://~i', $value)) {
            // "facebook.com/post/1" or "www.example.org" without a scheme.
            if (!preg_match('~^[a-z0-9][a-z0-9.-]*\.[a-z]{2,}(?:[:/?#]|$)~i', $value)) return null;
            $value = 'https://' . $value;
        }
        if (filter_var($value, FILTER_VALIDATE_URL) === false) return null;

        $parts = parse_url($value);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true)) return null;
        // A real public host name; no user:password@ (often used to disguise where a link goes).
        if ($host === '' || isset($parts['user']) || isset($parts['pass']) || !str_contains($host, '.') || str_ends_with($host, '.')) return null;

        return $value;
    }

    /** "facebook.com" for display beside the link. */
    public static function host(string $url): string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return str_starts_with($host, 'www.') ? substr($host, 4) : $host;
    }
}
