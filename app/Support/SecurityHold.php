<?php

namespace App\Support;

use App\Models\AppSetting;

/**
 * "Hold" switch for the website's anti-abuse protections.
 *
 * While on hold, these are paused (nothing is removed; switching the hold
 * off brings every one of them back exactly as before):
 *  - rate limits on forms, OTP, logins, checkout and editor saves
 *  - bot checks on the review form (honeypot, math question, reCAPTCHA)
 *  - security response headers (CSP, HSTS, frame/referrer policies)
 *
 * Always on, whatever the switch: admin login, hashed passwords, CSRF,
 * buyer-only PDFs, server-side prices and payment verification.
 *
 *   php artisan security:hold on | off | status
 */
class SecurityHold
{
    public const KEY = 'security_hold';

    public static function on(): bool
    {
        try {
            return AppSetting::bool(self::KEY);
        } catch (\Throwable) {
            return false; // no database yet (install, some tests): protections stay on
        }
    }
}
