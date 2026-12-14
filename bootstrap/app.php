<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
        ]);

        // Trust ONLY the local nginx (same host) as a proxy, so that a direct
        // request to php-fpm from the public internet can't spoof the client
        // IP or forwarding headers. If you ever move behind Cloudflare, add
        // their IPv4 + IPv6 ranges here (or the comma-separated list in the
        // TRUSTED_PROXIES env var).
        $trusted = env('TRUSTED_PROXIES', '127.0.0.1,::1');
        $middleware->trustProxies(
            at: $trusted === '*' ? '*' : array_filter(array_map('trim', explode(',', $trusted))),
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
