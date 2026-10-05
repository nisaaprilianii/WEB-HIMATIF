<?php

namespace App\Enums;

/**
 * Status verifikasi sertifikat PEKMAT.
 * Hanya "disetujui" yang membuat mahasiswa berketerangan "Anggota Aktif".
 */
enum StatusSertifikat: string
{
    case Menunggu = 'menunggu';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu Verifikasi',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
        };
    }

    /**
     * Varian komponen <x-ui.badge>.
     */
    public function badge(): string
    {
        return match ($this) {
            self::Menunggu => 'soft',
            self::Disetujui => 'success',
            self::Ditolak => 'neutral',
        };
    }
}
