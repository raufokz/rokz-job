<?php

namespace App\Enums;

enum LanguageLevel: string
{
    case BASIC = 'basic';
    case CONVERSATIONAL = 'conversational';
    case FLUENT = 'fluent';
    case NATIVE = 'native';

    public function label(): string
    {
        return match ($this) {
            self::BASIC => __('Basic'),
            self::CONVERSATIONAL => __('Conversational'),
            self::FLUENT => __('Fluent'),
            self::NATIVE => __('Native'),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $v) => [$v->value => $v->label()])->all();
    }
}
