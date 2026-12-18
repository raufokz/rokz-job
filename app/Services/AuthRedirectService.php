<?php

namespace App\Services;

use App\Enums\UserType;
use App\Models\User;

class AuthRedirectService
{
    /** Where a user lands after signing in or registering. */
    public static function redirectUrl(User $user): string
    {
        return match ($user->user_type) {
            UserType::CANDIDATE => route('candidate.dashboard'),
            UserType::EMPLOYER => route('employer.dashboard'),
            UserType::ADMIN => url('/admin'),
            default => route('home'),
        };
    }
}
