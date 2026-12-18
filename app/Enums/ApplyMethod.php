<?php

namespace App\Enums;

enum ApplyMethod: string
{
    case INTERNAL = 'internal';
    case EXTERNAL_URL = 'external_url';
    case EMAIL = 'email';
}
