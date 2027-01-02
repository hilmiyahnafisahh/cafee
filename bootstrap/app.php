<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\LogoutInactiveUser;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo(fn ($request) => AuthController::homeFor($request->user()));

        // Reset kata sandi mengeluarkan sesi lama; akun nonaktif langsung keluar.
        $middleware->authenticateSessions();
        $middleware->web(append: [LogoutInactiveUser::class]);
        $middleware->append(SecurityHeaders::class);

        $middleware->alias([
            'role' => EnsureRole::class,
        ]);

        // Webhook Midtrans diverifikasi lewat signature, bukan CSRF.
        $middleware->validateCsrfTokens(except: ['webhook/midtrans']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
