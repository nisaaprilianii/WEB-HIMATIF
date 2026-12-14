<?php

namespace App\Enums;

enum StatusRapat: string
{
    case Dijadwalkan = 'dijadwalkan';
    case Berlangsung = 'berlangsung';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Dijadwalkan => 'Dijadwalkan',
            self::Berlangsung => 'Berlangsung',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Dijadwalkan => 'info',
            self::Berlangsung => 'warning',
            self::Selesai => 'success',
            self::Dibatalkan => 'neutral',
        };
    }

    /**
     * @return array<string, string> [value => label] untuk <select>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn(self $s) => [$s->value => $s->label()])->all();
    }
}