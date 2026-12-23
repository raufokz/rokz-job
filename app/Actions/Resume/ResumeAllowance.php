<?php

namespace App\Actions\Resume;

use App\Models\User;
use Illuminate\Validation\ValidationException;

/** How many CVs a candidate can keep, built and uploaded together. */
class ResumeAllowance
{
    public static function full(User $candidate): bool
    {
        return $candidate->resumes()->count() >= (int) config('rokz.cvs.max_per_candidate');
    }

    public static function ensureRoom(User $candidate, string $field): void
    {
        if (self::full($candidate)) {
            throw ValidationException::withMessages([$field => __('You can keep up to :max CVs. Delete one to add another.', ['max' => (int) config('rokz.cvs.max_per_candidate')])]);
        }
    }
}
