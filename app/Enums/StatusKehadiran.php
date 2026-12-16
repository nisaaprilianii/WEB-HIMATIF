<?php

namespace App\Enums;

enum StatusKehadiran: string
{
    case Hadir = 'hadir';
    case Terlambat = 'terlambat';
    case Izin = 'izin';
    case Sakit = 'sakit';
    case Alpa = 'alpa';

    public function label(): string
    {
        return match ($this) {
            self::Hadir => 'Hadir',
            self::Terlambat => 'Terlambat',
            self::Izin => 'Izin',
            self::Sakit => 'Sakit',
            self::Alpa => 'Alpa',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Hadir => 'success',
            self::Terlambat => 'warning',
            self::Izin, self::Sakit => 'info',
            self::Alpa => 'solid',
        };
    }

    public function dihitungHadir(): bool
    {
        return in_array($this, [self::Hadir, self::Terlambat], true);
    }

    /**
     * @return array<string, string> [value => label] untuk <select>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn(self $s) => [$s->value => $s->label()])->all();
    }
}