<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Pengurus = 'pengurus';
    case Mahasiswa = 'mahasiswa';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Pengurus => 'Pengurus',
            self::Mahasiswa => 'Mahasiswa',
        };
    }

    /**
     * Role yang boleh masuk ke dashboard admin.
     */
    public function bisaAksesDashboard(): bool
    {
        return in_array($this, [self::Admin, self::Pengurus], true);
    }
}
