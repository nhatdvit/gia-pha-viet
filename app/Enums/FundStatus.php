<?php

namespace App\Enums;

enum FundStatus: string
{
    case Draft = 'draft';
    case Confirmed = 'confirmed';

    public function label(): string
    {
        return $this === self::Draft ? 'Nháp' : 'Đã xác nhận';
    }
}
