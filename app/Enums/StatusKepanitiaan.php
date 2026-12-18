<?php

namespace App\Enums;

enum StatusKepanitiaan: string
{
    case Draft = 'draft';
    case Dibagikan = 'dibagikan';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Dibagikan => 'Dibagikan ke BPH',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Dibagikan => 'success',
        };
    }
}