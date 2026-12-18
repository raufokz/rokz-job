<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

trait ThrottlesByIp
{
    /**
     * Count one attempt for this IP, or fail validation on $field once $max is reached.
     *
     * @throws ValidationException
     */
    protected function throttleByIp(string $action, int $max, int $decaySeconds, string $field): void
    {
        $key = $action.':'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $max)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            throw ValidationException::withMessages([
                $field => trans_choice(
                    '{1} Too many attempts from your network. Try again in 1 minute.|[2,*] Too many attempts from your network. Try again in :minutes minutes.',
                    $minutes,
                    ['minutes' => $minutes],
                ),
            ]);
        }

        RateLimiter::hit($key, $decaySeconds);
    }
}
