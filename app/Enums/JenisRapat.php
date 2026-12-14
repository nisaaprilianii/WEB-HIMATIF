<?php

namespace App\Enums;

enum JenisRapat: string
{
    case Inti = 'inti';
    case Pleno = 'pleno';
    case Departemen = 'departemen';
    case Divisi = 'divisi';

    public function label(): string
    {
        return match ($this) {
            self::Inti => 'Rapat Pengurus Inti',
            self::Pleno => 'Rapat Pleno',
            self::Departemen => 'Rapat Departemen',
            self::Divisi => 'Rapat Divisi',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Inti => 'info',
            self::Pleno => 'success',
            self::Departemen => 'warning',
            self::Divisi => 'neutral',
        };
    }

    public function butuhDepartemen(): bool
    {
        return in_array($this, [self::Departemen, self::Divisi], true);
    }

    public function butuhDivisi(): bool
    {
        return $this === self::Divisi;
    }

    /**
     * @return array<string, string> [value => label] untuk <select>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn(self $j) => [$j->value => $j->label()])->all();
    }
}