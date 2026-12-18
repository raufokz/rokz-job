<?php

namespace App\Services;

use App\Models\User;

class AuthRedirectService
{
    public static function redirectUrl(User $user): string
    {
        $userTypeStr = is_string($user->user_type) ? $user->user_type : $user->user_type->value;

        return match ($userTypeStr) {
            'candidate' => route('candidate.dashboard'),
            'employer' => route('employer.dashboard'),
            'admin' => url('/admin'),
            default => route('home'),
        };
    }
}
