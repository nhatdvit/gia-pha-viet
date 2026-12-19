<?php

namespace App\Enums;

enum FundType: string
{
    case Income = 'income';
    case Expense = 'expense';

    public function label(): string
    {
        return $this === self::Income ? 'Thu' : 'Chi';
    }

    public function opposite(): self
    {
        return $this === self::Income ? self::Expense : self::Income;
    }

    public function prefix(): string
    {
        return $this === self::Income ? 'PT' : 'PC';
    }
}
