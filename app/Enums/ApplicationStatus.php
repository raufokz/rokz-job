<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case APPLIED = 'applied';
    case VIEWED = 'viewed';
    case SCREENING = 'screening';
    case SHORTLISTED = 'shortlisted';
    case INTERVIEW = 'interview';
    case OFFERED = 'offered';
    case HIRED = 'hired';
    case REJECTED = 'rejected';
    case WITHDRAWN = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::APPLIED => __('Applied'),
            self::VIEWED => __('Seen by employer'),
            self::SCREENING => __('Under review'),
            self::SHORTLISTED => __('Shortlisted'),
            self::INTERVIEW => __('Interviewing'),
            self::OFFERED => __('Job Offer'),
            self::HIRED => __('Hired'),
            self::REJECTED => __('Not selected'),
            self::WITHDRAWN => __('Withdrawn'),
        };
    }
}
