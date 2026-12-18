<?php

namespace App\Enums;

enum JobReportStatus: string
{
    case PENDING = 'pending';
    case INVESTIGATING = 'investigating';
    case RESOLVED = 'resolved';
    case DISMISSED = 'dismissed';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => __('New'),
            self::INVESTIGATING => __('Investigating'),
            self::RESOLVED => __('Resolved'),
            self::DISMISSED => __('Dismissed'),
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::PENDING, self::INVESTIGATING], true);
    }
}
