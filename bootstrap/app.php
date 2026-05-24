<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Webhook endpoints — external callers tidak punya session/CSRF token
        $middleware->validateCsrfTokens(except: [
            'webhook/tokopay',
            'webhook/muzadrama/*',
        ]);

        // Redirect berdasarkan host atau path. Multi-domain aware:
        // - Production: deteksi area via Host header (mitra.zasha.online vs zasha.online)
        // - Local single-domain: fallback ke path (/mitra/*, /muzadidil/*)
        $middleware->redirectGuestsTo(function ($request) {
            $mitraDomain = config('app.mitra_domain');

            // Production: subdomain mitra → mitra login
            if ($mitraDomain && $request->getHost() === $mitraDomain) {
                return route('mitra.login');
            }

            // Filament panel admin (subpath di kedua mode)
            if ($request->is('muzadidil*')) {
                return route('filament.muzadidil.auth.login');
            }

            // Local fallback: path /mitra/* → mitra login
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
