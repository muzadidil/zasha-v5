<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Webhook endpoints — external callers tidak punya session/CSRF token
        $middleware->validateCsrfTokens(except: [
            'webhook/tokopay',
        ]);

        // Redirect berdasarkan guard yang gagal auth. Tanpa ini, semua
        // unauthenticated request lempar ke /muzadidil/login (default
        // Filament panel) — pelanggan & mitra ikut kena.
        $middleware->redirectGuestsTo(function ($request) {
            // Filament panel admin
            if ($request->is('muzadidil*')) {
                return route('filament.muzadidil.auth.login');
            }
            // Area mitra
            if ($request->is('mitra*')) {
                return route('mitra.login');
            }
            // Default: pelanggan
            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
