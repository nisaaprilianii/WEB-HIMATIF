<?php

namespace App\Enums;

enum StatusBerita: string
{
    case Draft = 'draft';
    case Terbit = 'terbit';

    /**
     * Label mengikuti desain admin ("Draft" / "Published").
     */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Terbit => 'Published',
        };
    }
}
