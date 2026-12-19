<?php

namespace App\Enums;

enum UserStatus: string
{
    case Active = 'active';
    case Disabled = 'disabled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Đang hoạt động',
            self::Disabled => 'Đã vô hiệu',
        };
    }
}
