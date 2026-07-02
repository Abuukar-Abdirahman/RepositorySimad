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
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
        ]);

        // Behind an HTTPS reverse proxy / tunnel (e.g. Cloudflare Tunnel, ngrok)
        // trust the X-Forwarded-* headers so generated asset/links use https and
        // assets are not blocked as mixed content. Has no effect on direct local
        // requests (no forwarded headers), so http://localhost still works.
        $middleware->trustProxies(at: '*');

        // Send guests on protected (admin) routes to the Filament login page.
        // Without this, the default 'auth' redirect targets a route named
        // "login" (which doesn't exist here) and throws a 500 — which made
        // file downloads on those routes save as "download.html".
        $middleware->redirectGuestsTo(fn () => route('filament.admin.auth.login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
