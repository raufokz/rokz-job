<?php

namespace App\Enums;

enum SalaryPeriod: string
{
    case HOUR = 'hour';
    case DAY = 'day';
    case MONTH = 'month';
    case YEAR = 'year';
}
