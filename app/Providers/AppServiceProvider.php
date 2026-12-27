<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // "throttle" rate limits can be paused with: php artisan security:hold on
        $this->app->bind(\Illuminate\Routing\Middleware\ThrottleRequests::class, \App\Http\Middleware\HoldableThrottle::class);
    }

    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
            if ($host = parse_url((string) config('app.url'), PHP_URL_HOST)) {
                URL::forceRootUrl('https://'.$host);
            }
        }

        RateLimiter::for('public-form', function (Request $request) {
            return [
                Limit::perMinute(10)->by($request->ip()),
                Limit::perHour(60)->by($request->ip()),
            ];
        });

        RateLimiter::for('otp-send', function (Request $request) {
            $mobile = (string) $request->input('mobile', $request->ip());
            return [
                Limit::perMinute(1)->by($mobile),
                Limit::perHour(3)->by($mobile),
            ];
        });

        RateLimiter::for('review-submit', function (Request $request) {
            return Limit::perHour(3)->by($request->ip().'|'.$request->route('slug'));
        });

        RateLimiter::for('login', function (Request $request) {
            return [
                Limit::perMinute(5)->by($request->ip()),
                Limit::perMinute(5)->by((string) $request->input('email')),
            ];
        });

        // Buyer study login: 5/min and 20/hour per IP, 5/hour per order_ref.
        // Tight because we don't want anyone running a dictionary attack against
        // a specific order reference or scraping the shop with random refs.
        RateLimiter::for('buyer-login', function (Request $request) {
            return [
                Limit::perMinute(5)->by($request->ip()),
                Limit::perHour(20)->by($request->ip()),
                Limit::perHour(5)->by((string) $request->input('order_ref')),
            ];
        });

        // Buyer forgot-password: cheap for the sender, expensive for email
        // deliverability. Hard-capped per IP + per order_ref.
        RateLimiter::for('buyer-forgot', function (Request $request) {
            return [
                Limit::perMinute(3)->by($request->ip()),
                Limit::perHour(10)->by($request->ip()),
                Limit::perHour(3)->by((string) $request->input('order_ref')),
            ];
        });

        // Buyer password-reset submit: slow enough that token guessing is
        // unrealistic, even with the 48-hour validity window.
        RateLimiter::for('buyer-reset', function (Request $request) {
            return [
                Limit::perMinute(5)->by($request->ip()),
                Limit::perHour(20)->by($request->ip()),
            ];
        });

        // Admin login (Filament). Filament's login route sits under /admin so
        // key by IP + the attempted email to defeat both IP-rotation and
        // targeted account attacks.
        // Applied to every panel request, so signed-in admins are exempt and
        // guests only get a loose per-IP cap on page loads. Credential
        // attempts are separately limited by Filament's Login page.
        RateLimiter::for('admin-login', function (Request $request) {
            if ($request->user()) {
                return Limit::none();
            }
            return [
                Limit::perMinute(30)->by('admin-guest:'.$request->ip()),
                Limit::perHour(300)->by('admin-guest-h:'.$request->ip()),
            ];
        });
    }
}
