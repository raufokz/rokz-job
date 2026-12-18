<?php

namespace App\Enums;

enum JobStatus: string
{
    case DRAFT = 'draft';
    case PENDING = 'pending';
    case CHANGES_REQUESTED = 'changes_requested';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case PAUSED = 'paused';
    case CLOSED = 'closed';
    case EXPIRED = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => __('Draft'),
            self::PENDING => __('Waiting for review'),
            self::CHANGES_REQUESTED => __('Changes requested'),
            self::APPROVED => __('Active'),
            self::REJECTED => __('Rejected'),
            self::PAUSED => __('Paused'),
            self::CLOSED => __('Closed'),
            self::EXPIRED => __('Expired'),
        };
    }

    /** Badge variant for x-ui.badge. */
    public function badge(): string
    {
        return match ($this) {
            self::APPROVED => 'success',
            self::PENDING => 'primary',
            self::CHANGES_REQUESTED, self::PAUSED => 'warn',
            self::REJECTED => 'danger',
            self::DRAFT, self::CLOSED, self::EXPIRED => 'neutral',
        };
    }

    /** States an employer can still edit and (re)submit. */
    public function isEditable(): bool
    {
        return in_array($this, [self::DRAFT, self::CHANGES_REQUESTED, self::REJECTED], true);
    }
}
