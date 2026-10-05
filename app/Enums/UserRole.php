<?php

namespace App\Enums;

/**
 * Role akun. Sejak F4 hanya dua: hak pengurus TIDAK disimpan di sini,
 * tapi diturunkan dari Data BPH (tabel `pengurus`) pada periode aktif.
 */
enum UserRole: string
{
    case Admin = 'admin';
    case Mahasiswa = 'mahasiswa';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Mahasiswa => 'Mahasiswa',
        };
    }
}
