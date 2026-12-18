<?php

namespace App\Support;

use Illuminate\Support\Facades\RateLimiter;

/**
 * CLAUDE.md: search is limited to 60 a minute per IP. Page loads of /jobs go through the
 * route's throttle:search middleware; Livewire filter changes call hit() here. Both use the
 * key ThrottleRequests builds for the named limiter, so they share one budget.
 */
final class SearchRateLimit
{
    public const LIMITER = 'search';

    public static function limiterKey(string $ip): string
    {
        return 'search:'.$ip;
    }

    /** False once this IP has used its budget for the minute. */
    public static function hit(string $ip): bool
    {
        $key = md5(self::LIMITER.self::limiterKey($ip));
        $max = (int) config('rokz.search.per_minute');

        if (RateLimiter::tooManyAttempts($key, $max)) {
            return false;
        }

        RateLimiter::hit($key, 60);

        return true;
    }
}
