<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Http;

/** Google OAuth configuration and ID-token verification. */
class GoogleAuth {
    private static $config;

    public static function config() {
        if (self::$config !== null) {
            return self::$config;
        }

        self::$config = config('services.google', []);
        return self::$config;
    }

    /*
    | True only when both halves of the client credential are real. Placeholders
    | left behind by setup are treated as "not configured" so the auth pages can
    | show instructions instead of failing a token exchange.
    */
    public static function isConfigured() {
        $config = self::config();
        return self::looksReal($config['client_id'] ?? '')
            && self::looksReal($config['client_secret'] ?? '');
    }

    private static function looksReal($value) {
        $value = trim((string) $value);
        return $value !== '' && !str_starts_with($value, 'YOUR_');
    }

    /*
    |--------------------------------------------------------------------------
    | Email domains
    |--------------------------------------------------------------------------
    | Two distinct questions, deliberately kept separate:
    |
    |   googleDomains()  - the ONLY domains a Google identity can ever carry.
    |                      Derived from config, so it cannot drift from the
    |                      `hd` claim Google returns.
    |
    |   localDomains()   - non-Google domains kept for local testing and manual
    |                      account provisioning. A Google account can never
    |                      have one of these, so they are rejected at sign-in
    |                      but still accepted on the account form.
    |
    | accountDomains() is the union, used wherever a DARIS account is created
    | or an email is validated on a form.
    */

    public static function googleDomains() {
        $config = self::config();
        $domains = self::normalizeDomains($config['hosted_domains'] ?? []);

        $single = trim((string) ($config['hosted_domain'] ?? ''));
        if ($single !== '') {
            $domains[] = strtolower($single);
        }

        // Optional, ignored local-config override for consumer-account testing.
        $testingDomains = self::normalizeDomains($config['testing_google_domains'] ?? []);
        return array_values(array_unique(array_merge($domains, $testingDomains)));
    }

    public static function testingGoogleDomains() {
        return self::normalizeDomains(self::config()['testing_google_domains'] ?? []);
    }

    public static function localDomains() {
        return self::normalizeDomains(self::config()['local_domains'] ?? []);
    }

    public static function accountDomains() {
        return array_values(array_unique(array_merge(self::googleDomains(), self::localDomains())));
    }

    /*
    | Returns the domain of a well-formed address, or '' when the address is
    | not usable. Deliberately strict: an auth gate must reject anything it
    | cannot parse rather than guess. Extracting from the LAST '@' alone would
    | let "a@b@evil@clsu2.edu.ph" resolve to a permitted domain.
    */
    public static function emailDomain($email) {
        $email = strtolower(trim((string) $email));
        if ($email === '' || substr_count($email, '@') !== 1) {
            return '';
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return '';
        }
        return substr($email, strpos($email, '@') + 1);
    }

    /* True only for a domain Google could actually have issued. */
    public static function isGoogleEmail($email) {
        $domain = self::emailDomain($email);
        return $domain !== '' && in_array($domain, self::googleDomains(), true);
    }

    /* True for Google domains plus the local-development domains. */
    public static function isAllowedAccountEmail($email) {
        $domain = self::emailDomain($email);
        return $domain !== '' && in_array($domain, self::accountDomains(), true);
    }

    /* Verifies the Workspace tenant `hd` claim against the same domain list. */
    public static function isAllowedHostedDomain($hostedDomain) {
        $hostedDomain = strtolower(trim((string) $hostedDomain));
        return $hostedDomain !== '' && in_array($hostedDomain, self::googleDomains(), true);
    }

    /*
    | Builds the user-facing allowlist message from the array itself, so the
    | text can no longer disagree with the domains actually enforced.
    */
    public static function domainMessage(array $domains) {
        $at = array_map(static function ($domain) {
            return '@' . $domain;
        }, array_values($domains));

        if (count($at) === 0) {
            return 'No email address is allowed at this time.';
        }
        if (count($at) === 1) {
            $list = $at[0];
        } elseif (count($at) === 2) {
            $list = $at[0] . ' and ' . $at[1];
        } else {
            $last = array_pop($at);
            $list = implode(', ', $at) . ', and ' . $last;
        }

        return 'Only ' . $list . ' email addresses are allowed.';
    }

    private static function normalizeDomains($domains) {
        $domains = is_array($domains) ? $domains : [$domains];
        $out = [];
        foreach ($domains as $domain) {
            $domain = strtolower(trim((string) $domain));
            if ($domain !== '') {
                $out[] = $domain;
            }
        }
        return array_values(array_unique($out));
    }

    /* ----------------------------------------------------------------------
    | Roles
    |----------------------------------------------------------------------
    | The canonical staff list. Several controllers carry their own copies and
    | some still include legacy space-separated aliases; GoogleAuth deliberately
    | holds only the canonical current keys.
    */

    const STAFF_ROLES = [
        'admin',
        'sdr-staff',
        'sdru-staff',
        'coordinator',
        'reformation-coordinator',
        'head-of-sdru',
        'sdru-head',
    ];

    /* Roles allowed to be created automatically on first Google sign-in. */
    const SELF_PROVISION_ROLES = ['student', 'respondent'];

    public static function isStaffRole($role) {
        return in_array(strtolower(trim((string) $role)), self::STAFF_ROLES, true);
    }

    /*
    | Fail-closed: only an explicitly listed self-service role may be created
    | from an unknown Google identity. An unrecognised role is treated as staff
    | and must be provisioned by a Head, never auto-created.
    */
    public static function canAutoProvision($role) {
        return in_array(strtolower(trim((string) $role)), self::SELF_PROVISION_ROLES, true);
    }

    /* ----------------------------------------------------------------------
    | ID token verification
    |----------------------------------------------------------------------
    | An ID token is a signed assertion about who signed in. Decoding its
    | payload is NOT verification: base64 is encoding, not a security control,
    | so anyone able to POST to the callback can mint a token claiming any
    | `sub`, `email`, or `email_verified`. The RS256 signature is therefore
    | checked against Google's published JWKS before any claim is trusted.
    */

    const ID_TOKEN_ISSUERS = [
        'https://accounts.google.com',
        'accounts.google.com',
    ];

    private static $jwksCache = null;

    /**
     * Verifies an ID token end to end and returns only the claims that are
     * proven to have come from Google for this application.
     *
     * @return array{ok:bool,error:string,payload:array,email:string,sub:string,hosted_domain:string}
     */
    public static function verifyIdToken($idToken, $expectedNonce = null) {
        $fail = static function ($message) {
            return [
                'ok'            => false,
                'error'         => $message,
                'payload'       => [],
                'email'         => '',
                'sub'           => '',
                'hosted_domain' => '',
            ];
        };

        $idToken = trim((string) $idToken);
        if ($idToken === '') {
            return $fail('Google did not return an identity token.');
        }

        $segments = explode('.', $idToken);
        if (count($segments) !== 3) {
            return $fail('Google identity token was malformed.');
        }

        list($encodedHeader, $encodedPayload, $encodedSignature) = $segments;

        $header = json_decode(self::base64UrlDecode($encodedHeader), true);
        if (!is_array($header)) {
            return $fail('Google identity token header could not be read.');
        }

        // Pin the algorithm. Without this an attacker may submit alg=none, or
        // downgrade to HS256 and sign it with the public key as an HMAC secret,
        // either of which turns the signature check into a no-op.
        if (strtoupper(trim((string) ($header['alg'] ?? ''))) !== 'RS256') {
            return $fail('Google identity token used an unexpected signing algorithm.');
        }

        $keyId = trim((string) ($header['kid'] ?? ''));
        if ($keyId === '') {
            return $fail('Google identity token did not identify a signing key.');
        }

        $key = self::findJwk($keyId);
        if ($key === null) {
            return $fail('Google identity token was signed with an unknown key.');
        }

        $publicKey = self::jwkToPem($key);
        if ($publicKey === null) {
            return $fail('Google signing key could not be read.');
        }

        $signature = self::base64UrlDecode($encodedSignature);
        $signedData = $encodedHeader . '.' . $encodedPayload;

        if ($signature === ''
            || !function_exists('openssl_verify')
            || openssl_verify($signedData, $signature, $publicKey, OPENSSL_ALGO_SHA256) !== 1) {
            return $fail('Google identity token signature is invalid.');
        }

        $payload = json_decode(self::base64UrlDecode($encodedPayload), true);
        if (!is_array($payload)) {
            return $fail('Google identity token claims could not be read.');
        }

        $now = time();

        if (!in_array((string) ($payload['iss'] ?? ''), self::ID_TOKEN_ISSUERS, true)) {
            return $fail('Google identity token came from an untrusted issuer.');
        }

        $clientId = trim((string) (self::config()['client_id'] ?? ''));
        $audience = (string) ($payload['aud'] ?? '');
        if ($clientId === '' || $audience === '' || !hash_equals($clientId, $audience)) {
            return $fail('Google identity token was not issued for this application.');
        }

        if ((int) ($payload['exp'] ?? 0) < $now) {
            return $fail('Google identity token has expired.');
        }

        if (($payload['iat'] ?? null) !== null && (int) $payload['iat'] > $now + 60) {
            return $fail('Google identity token is not valid yet.');
        }

        $subject = trim((string) ($payload['sub'] ?? ''));
        if ($subject === '') {
            return $fail('Google identity token did not include a subject.');
        }

        $expectedNonce = (string) $expectedNonce;
        if ($expectedNonce !== '') {
            $tokenNonce = (string) ($payload['nonce'] ?? '');
            if ($tokenNonce === '' || !hash_equals($expectedNonce, $tokenNonce)) {
                return $fail('Google identity token failed replay protection.');
            }
        }

        if (($payload['email_verified'] ?? false) !== true) {
            return $fail('Google account email is not verified.');
        }

        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return $fail('Google account did not expose a valid email address.');
        }

        return [
            'ok'            => true,
            'error'         => '',
            'payload'       => $payload,
            'email'         => $email,
            'sub'           => $subject,
            'hosted_domain' => strtolower(trim((string) ($payload['hd'] ?? ''))),
        ];
    }

    public static function base64UrlDecode($value) {
        $value = strtr(trim((string) $value), '-_', '+/');
        $padding = strlen($value) % 4;
        if ($padding !== 0) {
            $value .= str_repeat('=', 4 - $padding);
        }
        $decoded = base64_decode($value, true);
        return $decoded === false ? '' : $decoded;
    }

    /* ----------------------------------------------------------------------
    | JWKS retrieval
    |----------------------------------------------------------------------
    | Google publishes its signing keys and rotates them. The set is cached on
    | disk to avoid a network round trip on every sign-in; the short TTL keeps
    | a rotation from being missed for long.
    */

    private static function findJwk($keyId) {
        foreach (self::jwks() as $key) {
            if (!is_array($key) || ($key['kty'] ?? '') !== 'RSA') {
                continue;
            }
            if (hash_equals((string) ($key['kid'] ?? ''), $keyId)) {
                return $key;
            }
        }

        return null;
    }

    private static function jwks() {
        if (self::$jwksCache !== null) {
            return self::$jwksCache;
        }

        $directory = storage_path('framework/cache/daris-jwks');
        $cacheFile = $directory . DIRECTORY_SEPARATOR . 'google_certs.json';
        $ttl = 21600;

        if (is_readable($cacheFile) && (time() - (int) @filemtime($cacheFile)) < $ttl) {
            $cached = json_decode((string) @file_get_contents($cacheFile), true);
            if (is_array($cached) && !empty($cached['keys']) && is_array($cached['keys'])) {
                self::$jwksCache = $cached['keys'];
                return self::$jwksCache;
            }
        }

        $json = self::fetchJwks();
        $decoded = is_string($json) ? json_decode($json, true) : null;

        if (!is_array($decoded) || empty($decoded['keys']) || !is_array($decoded['keys'])) {
            // A cold or unreachable cache must not accept an unverified token.
            return self::$jwksCache = [];
        }

        if (!is_dir($directory)) {
            @mkdir($directory, 0700, true);
        }
        @file_put_contents($cacheFile, $json, LOCK_EX);

        return self::$jwksCache = $decoded['keys'];
    }

private static function fetchJwks() {
        $config = self::config();
        $verifySsl = !isset($config['verify_ssl']) || (bool) $config['verify_ssl'];
        try {
            $response = Http::withOptions(['verify' => $verifySsl])->timeout(8)->connectTimeout(5)->get('https://www.googleapis.com/oauth2/v3/certs');
            return $response->successful() ? $response->body() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private static function jwkToPem(array $key) {
        $modulus = self::base64UrlDecode($key['n'] ?? '');
        $exponent = self::base64UrlDecode($key['e'] ?? '');

        if ($modulus === '' || $exponent === '') {
            return null;
        }

        $rsaPublicKey = self::derEncode("\x30", self::derInteger($modulus) . self::derInteger($exponent));
        $algorithm = self::derEncode("\x30", "\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01" . "\x05\x00");
        $bitString = self::derEncode("\x03", "\x00" . $rsaPublicKey);
        $der = self::derEncode("\x30", $algorithm . $bitString);

        return "-----BEGIN PUBLIC KEY-----\n"
             . chunk_split(base64_encode($der), 64, "\n")
             . "-----END PUBLIC KEY-----\n";
    }

    /* DER INTEGER is signed, so a leading zero byte keeps big values positive. */
    private static function derInteger($bytes) {
        $bytes = ltrim($bytes, "\x00");
        if ($bytes === '') {
            $bytes = "\x00";
        }
        if ((ord($bytes[0]) & 0x80) !== 0) {
            $bytes = "\x00" . $bytes;
        }
        return self::derEncode("\x02", $bytes);
    }

    private static function derEncode($tag, $content) {
        return $tag . self::derLength(strlen($content)) . $content;
    }

    private static function derLength($length) {
        if ($length < 128) {
            return chr($length);
        }

        $bytes = '';
        while ($length > 0) {
            $bytes = chr($length & 0xFF) . $bytes;
            $length = $length >> 8;
        }

        return chr(0x80 | strlen($bytes)) . $bytes;
    }

    /* Test seam: lets a caller load a config array without touching disk. */
    public static function useConfig(array $config) {
        self::$config = $config;
        self::$jwksCache = null;
    }
}
