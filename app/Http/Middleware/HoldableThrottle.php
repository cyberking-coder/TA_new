<?php

namespace App\Http\Middleware;

use App\Support\SecurityHold;
use Closure;
use Illuminate\Routing\Middleware\ThrottleRequests;

/** The normal "throttle" middleware, paused while security is on hold. */
class HoldableThrottle extends ThrottleRequests
{
    public function handle($request, Closure $next, $maxAttempts = 60, $decayMinutes = 1, $prefix = '')
    {
        if (SecurityHold::on()) {
            return $next($request);
        }
        return parent::handle($request, $next, $maxAttempts, $decayMinutes, $prefix);
    }
}
