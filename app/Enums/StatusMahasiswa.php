<?php

namespace App\Enums;

enum StatusMahasiswa: string
{
    case Aktif = 'aktif';
    case Cuti = 'cuti';
    case Lulus = 'lulus';
    case Nonaktif = 'nonaktif';

    /**
     * Label "Keterangan" seperti di desain admin.
     */
    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Anggota Aktif',
            self::Cuti => 'Cuti',
            self::Lulus => 'Lulus',
            self::Nonaktif => 'Nonaktif',
        };
    }

    /**
     * Varian komponen <x-ui.badge>.
     */
    public function badge(): string
    {
        return match ($this) {
            self::Aktif => 'success',
            self::Cuti => 'soft',
            self::Lulus, self::Nonaktif => 'neutral',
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
