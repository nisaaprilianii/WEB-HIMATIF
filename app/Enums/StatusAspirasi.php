<?php

namespace App\Enums;

enum StatusAspirasi: string
{
    case Baru = 'baru';
    case Diproses = 'diproses';
    case Selesai = 'selesai';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Baru => 'Baru',
            self::Diproses => 'Diproses',
            self::Selesai => 'Selesai',
            self::Ditolak => 'Ditolak',
        };
    }

    /**
     * Varian komponen <x-ui.badge>.
     */
    public function badge(): string
    {
        return match ($this) {
            self::Baru => 'warning',
            self::Diproses => 'info',
            self::Selesai => 'success',
            self::Ditolak => 'neutral',
        };
    }

    /**
     * Status akhir wajib disertai tanggapan, supaya pengirim tahu alasannya.
     */
    public function wajibTanggapan(): bool
    {
        return in_array($this, [self::Selesai, self::Ditolak], true);
    }

    /**
     * @return array<string, string> [value => label] untuk <select>.
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn(self $s) => [$s->value => $s->label()])->all();
    }
}
