<?php

use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureTermsAccepted;
use App\Http\Middleware\PreventResponseCaching;
use App\Http\Middleware\RequireRole;
use App\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken as FrameworkValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(replace: [FrameworkValidateCsrfToken::class => ValidateCsrfToken::class]);
        $middleware->web(append: [PreventResponseCaching::class]);

        $middleware->alias([
            'active' => EnsureActiveAccount::class,
            'role' => RequireRole::class,
            'terms' => EnsureTermsAccepted::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('auth.login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A stale or missing CSRF token is answered the way the original system
        // did: 403, with a JSON message for the AJAX form handler.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419 && !($e->getPrevious() instanceof TokenMismatchException)) {
                return null;
            }
            $message = 'Your session expired or this page is outdated. Please refresh the page and try again.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $message], 403);
            }

            return response('Invalid or missing CSRF token.', 403);
        });
    })->create();
