<?php

namespace App\Enums;

enum ChildRelation: string
{
    case Biological = 'biological';
    case Adopted = 'adopted';
    case Step = 'step';
    case Foster = 'foster';

    public function label(): string
    {
        return match ($this) {
            self::Biological => 'Con ruột',
            self::Adopted => 'Con nuôi',
            self::Step => 'Con riêng của vợ/chồng',
            self::Foster => 'Con nuôi dưỡng',
        };
    }
}
