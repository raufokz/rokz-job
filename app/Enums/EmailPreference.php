<?php

namespace App\Enums;

use App\Models\User;

/**
 * Emails a user can turn off. Security emails (password, email address) and decisions on
 * a company or job are not here: those always go out.
 */
enum EmailPreference: string
{
    case JOB_ALERTS = 'job_alerts';
    case APPLICATION_UPDATES = 'application_updates';
    case NEW_APPLICANTS = 'new_applicants';

    /** @return list<self> */
    public static function for(User $user): array
    {
        return match (true) {
            $user->isCandidate() => [self::APPLICATION_UPDATES, self::JOB_ALERTS],
            $user->isEmployer() => [self::NEW_APPLICANTS],
            default => [],
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::JOB_ALERTS => __('Job alerts'),
            self::APPLICATION_UPDATES => __('My applications'),
            self::NEW_APPLICANTS => __('New applicants'),
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::JOB_ALERTS => __('New jobs that match your alerts, one email a day at most.'),
            self::APPLICATION_UPDATES => __('When an application is sent, and when an employer moves it forward or turns it down.'),
            self::NEW_APPLICANTS => __('When someone applies to one of your company’s jobs.'),
        };
    }
}
