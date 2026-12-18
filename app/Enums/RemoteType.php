<?php

namespace App\Enums;

enum RemoteType: string
{
    case ONSITE = 'onsite';
    case HYBRID = 'hybrid';
    case REMOTE = 'remote';

    public function label(): string
    {
        return match ($this) {
            self::ONSITE => __('On-site'),
            self::HYBRID => __('Hybrid'),
            self::REMOTE => __('Remote'),
        };
    }
}
