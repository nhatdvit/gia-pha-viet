<?php

namespace App\Enums;

enum EventType: string
{
    case AncestorMemorial = 'ancestor_memorial';
    case MemberMemorial = 'member_memorial';
    case Meeting = 'meeting';
    case Longevity = 'longevity';
    case Education = 'education';
    case Community = 'community';

    public function label(): string
    {
        return match ($this) {
            self::AncestorMemorial => 'Giỗ tổ',
            self::MemberMemorial => 'Giỗ thành viên',
            self::Meeting => 'Họp họ',
            self::Longevity => 'Mừng thọ',
            self::Education => 'Khuyến học',
            self::Community => 'Hoạt động chung',
        };
    }

    /** Màu riêng của từng loại trên lịch. */
    public function color(): string
    {
        return match ($this) {
            self::AncestorMemorial => '#7a1f2b',
            self::MemberMemorial => '#6d4c8f',
            self::Meeting => '#2f5fa7',
            self::Longevity => '#d1578f',
            self::Education => '#2e7d5b',
            self::Community => '#0f8b8d',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::AncestorMemorial, self::MemberMemorial => 'bi-flower1',
            self::Meeting => 'bi-people',
            self::Longevity => 'bi-gift',
            self::Education => 'bi-mortarboard',
            self::Community => 'bi-balloon-heart',
        };
    }
}
