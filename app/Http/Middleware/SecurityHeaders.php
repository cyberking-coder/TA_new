<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds a defence-in-depth header set to every HTTP response.
 *
 * - X-Content-Type-Options         : stops MIME-sniffing
 * - X-Frame-Options                : clickjacking shield (also covered by CSP frame-ancestors)
 * - Referrer-Policy                : strict-origin-when-cross-origin (admin: no-referrer)
 * - Permissions-Policy             : disables sensor APIs the site doesn't use
 * - X-Permitted-Cross-Domain-Policies: locks down Flash/PDF reader cross-domain loads
 * - Cross-Origin-Opener-Policy     : isolates the browsing context from attacker tabs
 * - Cross-Origin-Resource-Policy   : limits resource hotlinking on admin + study
 * - Strict-Transport-Security      : forces HTTPS for a year (prod + already-TLS only)
 * - Content-Security-Policy        : source allow-list; admin and study pages get no-referrer
 *                                    and no-store to further limit leakage
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if (\App\Support\SecurityHold::on()) {
            return $response; // security on hold: no extra headers
        }

        $adminPath = config('app.admin_path');
        $isAdmin  = $request->is($adminPath, $adminPath.'/*');
        $isStudy  = $request->is('study', 'study/*');

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        // Admin + buyer-only pages: stricter — never leak referrer, never cache.
        if ($isAdmin || $isStudy) {
            $response->headers->set('Referrer-Policy', 'no-referrer');
            $response->headers->set('Cross-Origin-Resource-Policy', 'same-site');
            if (! $response->headers->has('Cache-Control')) {
                $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
                $response->headers->set('Pragma', 'no-cache');
                $response->headers->set('Expires', '0');
            }
        } else {
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }

        $response->headers->set(
            'Permissions-Policy',
            'camera=(), microphone=(), geolocation=(), payment=(self "https://secure.ccavenue.com"), '
            .'usb=(), magnetometer=(), gyroscope=(), accelerometer=(), ambient-light-sensor=(), '
            .'autoplay=(self), fullscreen=(self), picture-in-picture=(self), '
            .'interest-cohort=()'
        );

        // HSTS only when the request actually arrived over TLS, so that a
        // misconfigured proxy never pins a visitor to HTTPS against a server
        // that can't serve it.
        if (app()->environment('production') && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        }

        // Content-Security-Policy. Public pages only; admin has Livewire /
        // inline scripts that the CSP would need a per-request nonce for.
        if (! $response->headers->has('Content-Security-Policy') && ! $isAdmin) {
            $response->headers->set(
                'Content-Security-Policy',
                "default-src 'self'; "
                ."img-src 'self' data: blob: https:; "
                ."style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
                ."font-src 'self' data: https://fonts.gstatic.com; "
                ."script-src 'self' 'unsafe-inline' https://www.google.com https://www.gstatic.com https://www.googletagmanager.com; "
                ."script-src-attr 'none'; "
                ."frame-src https://www.google.com https://www.youtube-nocookie.com; "
                ."connect-src 'self' https:; "
                ."object-src 'none'; "
                ."base-uri 'self'; "
                ."form-action 'self' https://secure.ccavenue.com https://ccavenue.com; "
                ."frame-ancestors 'self'; "
                ."upgrade-insecure-requests"
            );
        }

        return $response;
    }
}
