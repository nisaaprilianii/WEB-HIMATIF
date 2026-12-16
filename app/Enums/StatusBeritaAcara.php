<?php

namespace App\Enums;

enum StatusBeritaAcara: string
{
    case Draft = 'draft';
    case Terkirim = 'terkirim';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Terkirim => 'Terkirim',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'warning',
            self::Terkirim => 'success',
        };
    }
}