<?php

namespace App\Support;

use App\Enums\Jabatan;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Peta izin satu pintu. Modul baru cukup menambah baris di IZIN,
 * lalu memakai middleware `can:nama-izin` atau @can('nama-izin') di Blade.
 *
 * Admin (aktif) selalu boleh semuanya lewat Gate::before.
 */
class HakAkses
{
    /**
     * Izin => jabatan BPH (periode aktif) yang boleh. [] = hanya admin.
     *
     * @var array<string, list<Jabatan>>
     */
    public const IZIN = [
        'kelola-organisasi' => [Jabatan::SekretarisUmum],
        'kelola-bph' => [Jabatan::Ketua, Jabatan::WakilKetua, Jabatan::SekretarisUmum],
        'kelola-rapat' => [
            Jabatan::Ketua, Jabatan::WakilKetua, Jabatan::SekretarisUmum,
            Jabatan::KepalaDepartemen, Jabatan::SekretarisDepartemen,
        ],
        'kelola-mahasiswa' => [],   // data pribadi → admin saja
        'kelola-pengguna' => [],    // role & password → admin saja
        'kelola-berita' => [],
        'kelola-materi' => [],
        'kelola-aspirasi' => [],
        'lihat-identitas-aspirasi' => [],
    ];

    public static function daftarkan(): void
    {
        Gate::before(fn(User $user) => $user->isAdmin() && $user->isAktif() ? true : null);

        Gate::define('akses-dashboard', fn(User $user) => $user->bisaAksesDashboard());
        
        Gate::define('lihat-rapat', fn(User $user) => $user->isAktif() && $user->pengurusAktif() !== null);

        foreach (self::IZIN as $izin => $jabatans) {
            Gate::define($izin, fn(User $user) => $user->isAktif()
                && in_array($user->pengurusAktif()?->jabatan, $jabatans, true));
        }
    }
}
