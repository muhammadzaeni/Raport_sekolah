<?php

use App\Http\Middleware\CheckInactivityTimeout;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'inactivity.timeout' => CheckInactivityTimeout::class,
        ]);
        $middleware->web(append: [
            CheckInactivityTimeout::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $redirectExpiredSession = function (Request $request) {
            Auth::logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesi Anda telah berakhir. Silakan login kembali.',
                    'redirect' => route('login'),
                ], 401);
            }

            return redirect()
                ->route('login')
                ->withErrors(['username' => 'Sesi Anda telah berakhir. Silakan login kembali.']);
        };

        $exceptions->render(function (TokenMismatchException $e, Request $request) use ($redirectExpiredSession) {
            return $redirectExpiredSession($request);
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($redirectExpiredSession) {
            if ($e->getStatusCode() === 419) {
                return $redirectExpiredSession($request);
            }

            return null;
        });
    })->create();
