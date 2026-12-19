<?php

namespace App\Enums;

enum EventRecurrence: string
{
    case None = 'none';
    case YearlyLunar = 'yearly_lunar';
    case YearlySolar = 'yearly_solar';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Một lần',
            self::YearlyLunar => 'Hằng năm (âm lịch)',
            self::YearlySolar => 'Hằng năm (dương lịch)',
        };
    }
}
