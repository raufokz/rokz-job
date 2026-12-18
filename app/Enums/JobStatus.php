<?php

namespace App\Enums;

enum JobStatus: string
{
    case DRAFT = 'draft';
    case PENDING = 'pending';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case PAUSED = 'paused';
    case CLOSED = 'closed';
    case EXPIRED = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => __('Draft'),
            self::PENDING => __('Pending Review'),
            self::APPROVED => __('Active'),
            self::REJECTED => __('Rejected'),
            self::PAUSED => __('Paused'),
            self::CLOSED => __('Closed'),
            self::EXPIRED => __('Expired'),
        };
    }
}
