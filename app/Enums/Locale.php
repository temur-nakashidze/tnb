<?php

namespace App\Enums;

enum Locale: string
{
    case English = 'en';
    case Georgian = 'ka';

    public function label(): string
    {
        return match ($this) {
            self::English => 'English',
            self::Georgian => 'ქართული',
        };
    }
}
