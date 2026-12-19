<?php

namespace App\Enums;

enum FamilyKind: string
{
    case Marriage = 'marriage';
    case Partnership = 'partnership';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Marriage => 'Kết hôn',
            self::Partnership => 'Chung sống',
            self::Unknown => 'Chưa rõ',
        };
    }
}
