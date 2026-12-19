<?php

namespace App\Enums;

enum EndReason: string
{
    case Divorce = 'divorce';
    case Death = 'death';
    case Separation = 'separation';

    public function label(): string
    {
        return match ($this) {
            self::Divorce => 'Ly hôn',
            self::Death => 'Góa (một bên mất)',
            self::Separation => 'Ly thân',
        };
    }
}
