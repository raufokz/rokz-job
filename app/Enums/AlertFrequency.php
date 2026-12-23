<?php

namespace App\Enums;

/** How often a job alert is emailed. Never more than daily (spec §14). */
enum AlertFrequency: string
{
    case DAILY = 'daily';
    case WEEKLY = 'weekly';

    public function label(): string
    {
        return match ($this) {
            self::DAILY => __('Every day'),
            self::WEEKLY => __('Once a week'),
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::DAILY => __('Each morning there is a new job'),
            self::WEEKLY => __('On Monday mornings'),
        };
    }
}
