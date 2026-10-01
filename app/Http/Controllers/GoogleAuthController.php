<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Helpers\GoogleAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    public function handle(Request $request)
    {
        $clientId = (string) config('services.google.client_id');
        $clientSecret = (string) config('services.google.client_secret');
        $redirect = config('services.google.redirect') ?: route('google.signin');

        if ($request->filled('code')) {
            $state = $request->session()->pull('google_oauth_state');
            $nonce = $request->session()->pull('google_oauth_nonce');
            abort_unless($state && hash_equals($state, (string) $request->query('state')), 403, 'Invalid Google sign-in state.');
            if ($clientSecret === '') {
                return redirect()->route('login')->with('error', 'Google sign-in is not configured.');
            }

            $tokenResponse = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'code' => $request->query('code'), 'client_id' => $clientId,
                'client_secret' => $clientSecret, 'redirect_uri' => $redirect,
                'grant_type' => 'authorization_code',
            ]);
            $idToken = $tokenResponse->json('id_token');
            if (!$tokenResponse->successful() || !$idToken) {
                return redirect()->route('login')->with('error', 'Google sign-in could not be completed.');
            }

            $verified = GoogleAuth::verifyIdToken($idToken, $nonce);
            $identity = $verified['payload'] ?? [];
            $email = strtolower(trim((string) ($verified['email'] ?? '')));
            $domain = strtolower((string) Str::afterLast($email, '@'));
            $allowedDomains = config('services.google.hosted_domains', []);
            $valid = ($verified['ok'] ?? false)
                && in_array($domain, $allowedDomains, true)
                && ($verified['hosted_domain'] ?? null) === $domain;

            if (!$valid || empty($verified['sub'])) {
                return redirect()->route('login')->with('error', 'This Google account is not allowed to sign in.');
            }

            $user = User::query()->where('google_sub', $verified['sub'])->first();
            if (!$user) {
                $user = User::query()->whereRaw('LOWER(TRIM(email)) = ?', [$email])->first();
                if ($user && empty($user->google_sub)) {
                    $user->google_sub = $verified['sub'];
                    $user->google_linked_at = now();
                    $user->auth_provider = 'google';
                    $user->save();
                } else {
                    $user = null;
                }
            }
            if (!$user || $user->status !== 'active') {
                return redirect()->route('login')->with('error', 'No active DARIS account is linked to this Google account.');
            }

            Auth::login($user);
            $request->session()->regenerate();
            return redirect()->route('dashboard')->with('success', 'Signed in successfully.');
        }

        if ($clientId === '' || $clientSecret === '') {
            return redirect()->route('login')->with('error', 'Google sign-in is not configured.');
        }
        $state = Str::random(40);
        $nonce = Str::random(40);
        $request->session()->put(['google_oauth_state' => $state, 'google_oauth_nonce' => $nonce]);
        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => $clientId, 'redirect_uri' => $redirect,
            'response_type' => 'code', 'scope' => 'openid email profile',
            'state' => $state, 'nonce' => $nonce, 'prompt' => 'select_account',
        ]));
    }
}
