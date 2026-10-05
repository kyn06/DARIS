<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureTermsAccepted;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Records the one-time Terms of Service / Privacy Notice acknowledgment (modal on the login page). */
class TermsAcknowledgmentController extends Controller
{
    public function accept(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (!EnsureTermsAccepted::required($user->getAttributes())) {
            return $this->continue($request);
        }

        if ((string) $request->input('terms_agreement', '') !== '1') {
            return redirect()->route('auth.login')
                ->with('terms_error', 'Please confirm that you have read and agree to the Terms of Service and Privacy Notice.');
        }

        $version = (string) config('daris.terms_version');
        $acceptance = ['terms_accepted_version' => $version, 'terms_accepted_at' => now()->format('Y-m-d H:i:s')];
        DB::table('accounts')->where('account_id', (int) $user->account_id)->update($acceptance);
        $user->forceFill($acceptance)->syncOriginal();
        AuditLog::record($user->getAttributes(), 'Terms Acknowledged', 'Acknowledged the Terms of Service and Privacy Notice (version ' . $version . ').');

        return $this->continue($request);
    }

    /** Back to the page the user was headed to (only ever a URL of this app, saved by EnsureTermsAccepted). */
    private function continue(Request $request): RedirectResponse
    {
        $intended = (string) $request->session()->pull('terms_intended_url', '');

        return $intended !== '' && str_starts_with($intended, url('/'))
            ? redirect()->to($intended)
            : redirect()->route('dashboard');
    }
}
