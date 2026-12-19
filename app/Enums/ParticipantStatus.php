<?php

namespace App\Enums;

enum ParticipantStatus: string
{
    case Going = 'going';
    case Maybe = 'maybe';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::Going => 'Sẽ tham gia',
            self::Maybe => 'Có thể',
            self::Declined => 'Không tham gia',
        };
    }
}
