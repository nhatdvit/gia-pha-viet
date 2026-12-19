<?php

namespace App\Enums;

enum PrivacyLevel: string
{
    case Clan = 'clan';
    case Private = 'private';

    public function label(): string
    {
        return match ($this) {
            self::Clan => 'Chia sẻ thông tin liên hệ với cả họ',
            self::Private => 'Riêng tư (chỉ quản trị và bản thân)',
        };
    }
}
