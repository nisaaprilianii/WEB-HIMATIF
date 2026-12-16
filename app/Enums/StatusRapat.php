<?php

namespace App\Enums;

enum StatusRapat: string
{
    case Dijadwalkan = 'dijadwalkan';
    case Segera = 'segera';
    case Berlangsung = 'berlangsung';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Dijadwalkan => 'Dijadwalkan',
            self::Segera => 'Segera',
            self::Berlangsung => 'Berlangsung',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Dijadwalkan => 'info',
            self::Segera => 'soft',
            self::Berlangsung => 'warning',
            self::Selesai => 'success',
            self::Dibatalkan => 'neutral',
        };
    }

    /**
     * Status rapat yang masih "hidup" (belum selesai dan tidak dibatalkan).
     *
     * @return list<string>
     */
    public static function belumSelesai(): array
    {
        return [self::Dijadwalkan->value, self::Segera->value, self::Berlangsung->value];
    }

    /**
     * @return array<string, string> [value => label] untuk <select>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn(self $s) => [$s->value => $s->label()])->all();
    }
}