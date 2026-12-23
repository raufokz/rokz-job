<?php

namespace App\Enums;

/** The CV layouts. All are one column of plain text, which screening software reads in order. */
enum ResumeTemplate: string
{
    case CLASSIC = 'classic';
    case MODERN = 'modern';
    case COMPACT = 'compact';

    public function label(): string
    {
        return match ($this) {
            self::CLASSIC => __('Classic'),
            self::MODERN => __('Modern'),
            self::COMPACT => __('Compact'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::CLASSIC => __('Centred name and serif text. Suits banks, teaching and government work.'),
            self::MODERN => __('Clean sans text with blue headings. Suits most office and tech jobs.'),
            self::COMPACT => __('Smaller text and spacing. Fits a long career on fewer pages.'),
        };
    }
}
