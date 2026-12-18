<?php

namespace App\Enums;

enum StatusProgramKerja: string
{
    case Rencana = 'rencana';
    case Berjalan = 'berjalan';
    case Selesai = 'selesai';
    case Batal = 'batal';

    public function label(): string
    {
        return match ($this) {
            self::Rencana => 'Rencana',
            self::Berjalan => 'Berjalan',
            self::Selesai => 'Selesai',
            self::Batal => 'Dibatalkan',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Rencana => 'info',
            self::Berjalan => 'warning',
            self::Selesai => 'success',
            self::Batal => 'neutral',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn(self $s) => [$s->value => $s->label()])->all();
    }
}