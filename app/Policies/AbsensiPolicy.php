<?php

namespace App\Policies;

use App\Enums\StatusIzin;
use App\Models\Absensi;
use App\Models\User;

/**
 * Admin selalu lolos lewat Gate::before (lihat App\Support\HakAkses).
 */
class AbsensiPolicy
{
    private function milikSendiri(User $user, Absensi $absensi): bool
    {
        return $absensi->pengurus?->mahasiswa?->user_id === $user->id;
    }

    /**
     * Verifikator (Divisi PPO) memproses pengajuan yang menunggu, kecuali pengajuannya sendiri.
     */
    public function verifikasiIzin(User $user, Absensi $absensi): bool
    {
        return $user->can('verifikasi-izin')
            && $absensi->izin_status === StatusIzin::Menunggu
            && ! $this->milikSendiri($user, $absensi);
    }

    /**
     * File bukti: pengaju dan verifikator saja (sensitif, mis. surat dokter).
     */
    public function lihatBukti(User $user, Absensi $absensi): bool
    {
        return $absensi->bukti !== null
            && ($this->milikSendiri($user, $absensi) || $user->can('verifikasi-izin'));
    }
}