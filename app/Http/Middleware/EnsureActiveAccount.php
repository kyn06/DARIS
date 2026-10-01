<?php

namespace App\Http\Middleware;

use App\Helpers\Security;
use App\Models\LoginSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signed-in gate for every protected page: the account must still exist and be
 * active, and this device's login session must not have been revoked from
 * Settings > Login Sessions (or by a password reset).
 */
class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (!$user || $user->status !== 'active' || LoginSession::isRevoked($request->session()->getId())) {
            Security::destroySession();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Authentication required.'], 401);
            }

            return redirect()->route('auth.login')->with('error', $user && $user->status !== 'active'
                ? 'Your account is deactivated. Please contact the SDRU office.'
                : null);
        }

        return $next($request);
    }
}
