<?php

namespace App\Actions\Account;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Asks for the password again before a sensitive change. 5 wrong tries a minute, as at login. */
class ConfirmPassword
{
    /** @throws ValidationException on $field */
    public function handle(User $user, #[\SensitiveParameter] string $password, string $field): void
    {
        $key = 'confirm-password:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([$field => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)])]);
        }

        if (! Hash::check($password, $user->password)) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([$field => __('That is not your current password.')]);
        }

        RateLimiter::clear($key);
    }
}
