<?php

namespace App\Http\Controllers;

use App\Helpers\Security;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;
use App\Support\Chatbot;

class LoginController extends Controller
{
    public function show(Request $request): Response|View
    {
        $view = response()->view('auth.login', [
            'justLoggedOut' => $request->boolean('logged_out'),
            'email' => old('email', ''),
            'errorMessage' => session('error'),
        ]);

        return Security::noStoreHeaders($view);
    }

    public function login(Request $request): RedirectResponse|JsonResponse
    {
        if ($request->isJson()) {
            abort_unless($request->isMethod('POST'), 405);
            $message = trim((string) $request->input('message', ''));
            return response()->json(['success' => true] + ($message === ''
                ? ['answer' => 'Please type a question so I can help you.', 'suggestions' => Chatbot::defaultSuggestions()]
                : Chatbot::respond(mb_substr($message, 0, 1000))));
        }
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);
        $email = strtolower(trim($credentials['email']));
        $key = Security::loginAttemptKey($email, $request);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));
            return back()->withInput($request->only('email'))->with('error', "Too many failed login attempts. Please try again in {$minutes} minute(s).");
        }

        if (Auth::attempt(['email' => $email, 'password' => $credentials['password'], 'status' => 'active'])) {
            RateLimiter::clear($key);
            $request->session()->regenerate();
            return redirect()->route('dashboard')->with('success', 'Signed in successfully.');
        }

        RateLimiter::hit($key, 900);
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));
            $message = "Too many failed login attempts. Please try again in {$minutes} minute(s).";
        } else {
            $message = 'Invalid email or password.';
        }

        return back()->withInput($request->only('email'))->with('error', $message);
    }

    public function logout(Request $request): RedirectResponse
    {
        Security::destroySession();
        return redirect()->route('login', ['logged_out' => 1]);
    }

}
