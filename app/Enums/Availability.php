<?php

namespace App\Enums;

enum Availability: string
{
    case IMMEDIATE = 'immediate';
    case ONE_MONTH = '1_month';
    case TWO_MONTHS = '2_months';
    case NOT_LOOKING = 'not_looking';

    public function label(): string
    {
        return match ($this) {
            self::IMMEDIATE => __('Can start now'),
            self::ONE_MONTH => __('Within a month'),
            self::TWO_MONTHS => __('Within two months'),
            self::NOT_LOOKING => __('Not looking right now'),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $v) => [$v->value => $v->label()])->all();
    }
}
