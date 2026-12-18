<?php

namespace App\Enums;

enum ApplyMethod: string
{
    case INTERNAL = 'internal';
    case EXTERNAL_URL = 'external_url';
    case EMAIL = 'email';

    public function label(): string
    {
        return match ($this) {
            self::INTERNAL => __('On ROKZ (recommended)'),
            self::EXTERNAL_URL => __('On our own website'),
            self::EMAIL => __('By email'),
        };
    }
}
