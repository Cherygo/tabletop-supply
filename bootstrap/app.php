<?php

use App\Http\Controllers\ReadinessController;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\EncryptHistoryMiddleware;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Avoid session middleware: an unavailable database must yield 503 here.
        then: fn () => Route::get('/ready', ReadinessController::class)->name('readiness'),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trust configured proxy addresses for client IP and scheme only.
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
        $middleware->web(append: [HandleInertiaRequests::class, EncryptHistoryMiddleware::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('account'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            if ($exception instanceof AuthenticationException && $request->isMethod('GET') && $request->header('X-Inertia') && $response->isRedirect()) {
                // A repeated sign-in response can leave a stale protected URL in Inertia history.
                // Reload this entry so Laravel's document redirect replaces it with /login
                // without adding another history entry or losing the intended destination.
                return Inertia::location($request->fullUrl());
            }

            return $response;
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
