<?php

namespace App\Enums;

enum JenisRapat: string
{
    case Bph = 'bph';
    case Departemen = 'departemen';

    public function label(): string
    {
        return match ($this) {
            self::Bph => 'Rapat Seluruh BPH',
            self::Departemen => 'Rapat Departemen',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Bph => 'success',
            self::Departemen => 'warning',
        };
    }

    public function butuhDepartemen(): bool
    {
        return $this === self::Departemen;
    }

    /**
     * @return array<string, string> [value => label] untuk <select>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn(self $j) => [$j->value => $j->label()])->all();
    }
}