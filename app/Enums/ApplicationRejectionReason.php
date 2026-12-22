<?php

namespace App\Enums;

/** Why an employer turned an application down. The candidate reads the label, so it stays polite. */
enum ApplicationRejectionReason: string
{
    case EXPERIENCE = 'experience';
    case SKILLS = 'skills';
    case SALARY = 'salary';
    case LOCATION = 'location';
    case FILLED = 'filled';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::EXPERIENCE => __('Looking for different experience'),
            self::SKILLS => __('Looking for different skills'),
            self::SALARY => __('Salary expectations do not match'),
            self::LOCATION => __('Location does not match'),
            self::FILLED => __('The position has been filled'),
            self::OTHER => __('Other'),
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $r) => [$r->value => $r->label()])->all();
    }
}
