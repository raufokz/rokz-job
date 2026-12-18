<?php

namespace App\Enums;

enum SalaryPeriod: string
{
    case HOUR = 'hour';
    case DAY = 'day';
    case MONTH = 'month';
    case YEAR = 'year';

    public function label(): string
    {
        return match ($this) {
            self::HOUR => __('per hour'),
            self::DAY => __('per day'),
            self::MONTH => __('per month'),
            self::YEAR => __('per year'),
        };
    }
}
