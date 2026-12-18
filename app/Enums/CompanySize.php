<?php

namespace App\Enums;

enum CompanySize: string
{
    case MICRO = '1-10';
    case SMALL = '11-50';
    case MEDIUM = '51-200';
    case LARGE = '201-500';
    case XLARGE = '501-1000';
    case ENTERPRISE = '1000+';

    public function label(): string
    {
        return __(':size employees', ['size' => $this->value]);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
