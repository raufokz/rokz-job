<?php

namespace App\Enums;

enum JobReportReason: string
{
    case ASKS_FOR_MONEY = 'asks_for_money';
    case SCAM = 'scam';
    case NO_LONGER_OPEN = 'no_longer_open';
    case WRONG_DETAILS = 'wrong_details';
    case DISCRIMINATORY = 'discriminatory';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::ASKS_FOR_MONEY => __('Asks for money or a fee'),
            self::SCAM => __('Looks like a scam or a fake company'),
            self::NO_LONGER_OPEN => __('The job is filled or no longer open'),
            self::WRONG_DETAILS => __('Wrong details (pay, location, type)'),
            self::DISCRIMINATORY => __('Discriminatory'),
            self::OTHER => __('Something else'),
        };
    }

    public function needsDescription(): bool
    {
        return $this === self::OTHER;
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $r) => [$r->value => $r->label()])->all();
    }
}
