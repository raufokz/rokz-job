<?php

namespace App\Enums;

/** Why a moderator rejected a job. OTHER needs a written note. */
enum RejectionReason: string
{
    case INCOMPLETE = 'incomplete';
    case MISLEADING_PAY = 'misleading_pay';
    case ASKS_FOR_MONEY = 'asks_for_money';
    case DUPLICATE = 'duplicate';
    case SPAM = 'spam';
    case DISCRIMINATORY = 'discriminatory';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::INCOMPLETE => __('Incomplete description'),
            self::MISLEADING_PAY => __('Misleading or unrealistic pay'),
            self::ASKS_FOR_MONEY => __('Asks candidates for money'),
            self::DUPLICATE => __('Duplicate of an existing job'),
            self::SPAM => __('Not a real job or spam'),
            self::DISCRIMINATORY => __('Discriminatory requirement'),
            self::OTHER => __('Other'),
        };
    }

    public function needsNote(): bool
    {
        return $this === self::OTHER;
    }

    /** @return array<string, string> value => label, for selects */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $r) => [$r->value => $r->label()])->all();
    }
}
