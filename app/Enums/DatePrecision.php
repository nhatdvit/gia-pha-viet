<?php

namespace App\Enums;

enum DatePrecision: string
{
    case Day = 'day';
    case Month = 'month';
    case Year = 'year';
    case Unknown = 'unknown';
}
