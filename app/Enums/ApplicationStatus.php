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

    /** The same stage in the employer's words. */
    public function employerLabel(): string
    {
        return match ($this) {
            self::APPLIED => __('New'),
            self::VIEWED => __('Opened'),
            self::INTERVIEW => __('Interview'),
            self::OFFERED => __('Offer made'),
            self::REJECTED => __('Rejected'),
            default => $this->label(),
        };
    }

    /** Still in play: the candidate can withdraw it. */
    public function isOpen(): bool
    {
        return ! in_array($this, [self::HIRED, self::REJECTED, self::WITHDRAWN], true);
    }

    /** x-ui.badge variant. */
    public function badge(): string
    {
        return match ($this) {
            self::SHORTLISTED, self::INTERVIEW => 'primary',
            self::OFFERED, self::HIRED => 'success',
            default => 'neutral',
        };
    }

    /**
     * The candidate's filters: fewer than the nine statuses, in the order things happen.
     *
     * @return array<string, array{label: string, statuses: list<self>}>
     */
    public static function groups(): array
    {
        return [
            'review' => ['label' => __('In review'), 'statuses' => [self::APPLIED, self::VIEWED, self::SCREENING]],
            'shortlisted' => ['label' => __('Shortlisted'), 'statuses' => [self::SHORTLISTED]],
            'interview' => ['label' => __('Interview'), 'statuses' => [self::INTERVIEW]],
            'offer' => ['label' => __('Offer'), 'statuses' => [self::OFFERED, self::HIRED]],
            'closed' => ['label' => __('Closed'), 'statuses' => [self::REJECTED, self::WITHDRAWN]],
        ];
    }
}
