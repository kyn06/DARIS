<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signed-in users must acknowledge the current Terms of Service / Privacy
 * Notice once (config('daris.terms_version')) before using DARIS. Applies to
 * every role and sign-in method, since all of them land on these protected
 * routes. The acknowledgment is a blocking modal on the login page.
 */
class EnsureTermsAccepted
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!self::required(Auth::user()?->getAttributes() ?? [])) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'message' => 'Please acknowledge the Terms of Service and Privacy Notice to continue.'], 403);
        }

        if ($request->isMethod('GET')) {
            $request->session()->put('terms_intended_url', $request->fullUrl());
        }

        return redirect()->route('auth.login');
    }

    /** Whether this account still has to acknowledge the current version. */
    public static function required(array $attributes): bool
    {
        // Until the acknowledgment migration has run, the column is absent and sign-in works as before.
        // An empty version turns the acknowledgment off (used by the test suite).
        $version = (string) config('daris.terms_version');

        return $version !== ''
            && $attributes !== []
            && array_key_exists('terms_accepted_version', $attributes)
            && (string) $attributes['terms_accepted_version'] !== $version;
    }
}
