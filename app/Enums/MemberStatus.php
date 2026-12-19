<?php

namespace App\Enums;

enum MemberStatus: string
{
    case Living = 'living';
    case Deceased = 'deceased';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Living => 'Còn sống',
            self::Deceased => 'Đã mất',
            self::Unknown => 'Chưa rõ',
        };
    }
}
