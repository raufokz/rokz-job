<?php

namespace App\Enums;

enum UserType: string
{
    case CANDIDATE = 'candidate';
    case EMPLOYER = 'employer';
    case ADMIN = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::CANDIDATE => __('Candidate'),
            self::EMPLOYER => __('Employer'),
            self::ADMIN => __('Admin'),
        };
    }
}
