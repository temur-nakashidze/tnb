<?php

namespace App\Enums;

enum Currency: string
{
    case Eur = 'EUR';

    public function symbol(): string
    {
        return match ($this) {
            self::Eur => '€',
        };
    }

    public function decimals(): int
    {
        return match ($this) {
            self::Eur => 2,
        };
    }

    public function isActive(): bool
    {
        return match ($this) {
            self::Eur => true,
        };
    }
}
