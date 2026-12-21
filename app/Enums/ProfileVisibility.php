<?php

namespace App\Enums;

enum ProfileVisibility: string
{
    case PRIVATE = 'private';
    case EMPLOYERS_APPLIED = 'employers_applied';
    case ALL_EMPLOYERS = 'all_employers';

    public function label(): string
    {
        return match ($this) {
            self::PRIVATE => __('Only me'),
            self::EMPLOYERS_APPLIED => __('Companies I apply to'),
            self::ALL_EMPLOYERS => __('All approved employers'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::PRIVATE => __('Employers see only the CV you send with an application.'),
            self::EMPLOYERS_APPLIED => __('A company sees your profile once you apply to one of its jobs.'),
            self::ALL_EMPLOYERS => __('Approved employers may find your profile when searching for candidates. Blocked companies never can.'),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $v) => [$v->value => $v->label()])->all();
    }
}
