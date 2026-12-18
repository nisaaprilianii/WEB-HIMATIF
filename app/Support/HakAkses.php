<?php

namespace App\Support;

use App\Enums\Jabatan;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use App\Models\Divisi;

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
        'kelola-rapat' => [Jabatan::SekretarisUmum, Jabatan::SekretarisDepartemen],
        'kelola-mahasiswa' => [],   // data pribadi → admin saja
        'kelola-pengguna' => [],    // role & password → admin saja
        'kelola-berita' => [],
        'kelola-materi' => [],
        'kelola-aspirasi' => [],
        'lihat-identitas-aspirasi' => [],
        'lihat-rekap-absensi' => [Jabatan::Ketua, Jabatan::WakilKetua, Jabatan::SekretarisUmum],
        'kelola-program-kerja' => [Jabatan::SekretarisUmum, Jabatan::Ketua, Jabatan::WakilKetua, Jabatan::KepalaDepartemen, Jabatan::SekretarisDepartemen],
        'terbitkan-program-kerja' => [Jabatan::SekretarisUmum, Jabatan::Ketua, Jabatan::WakilKetua],
    ];

    public static function daftarkan(): void
    {
        Gate::before(fn(User $user) => $user->isAdmin() && $user->isAktif() ? true : null);

        Gate::define('akses-dashboard', fn(User $user) => $user->bisaAksesDashboard());

        Gate::define('lihat-rapat', fn(User $user) => $user->isAktif() && $user->pengurusAktif() !== null);

        Gate::define('lihat-program-kerja', fn(User $user) => $user->isAktif() && $user->pengurusAktif() !== null);

        foreach (self::IZIN as $izin => $jabatans) {
            Gate::define($izin, fn(User $user) => $user->isAktif()
                && in_array($user->pengurusAktif()?->jabatan, $jabatans, true));
        }

        // Verifikator izin: anggota Divisi PPO (atau Kadiv saja, sesuai config); admin lolos lewat Gate::before.
        Gate::define('verifikasi-izin', fn(User $user) => $user->isAktif() && self::verifikatorIzin($user));

        // Rekap kehadiran: Sekum, Sekdep, anggota Divisi PPO; admin lolos lewat Gate::before.
        Gate::define('lihat-rekap-kehadiran', fn(User $user) => $user->isAktif() && (
            in_array($user->pengurusAktif()?->jabatan, [Jabatan::SekretarisUmum, Jabatan::SekretarisDepartemen], true)
            || self::verifikatorIzin($user)
        ));
    }

    public static function verifikatorIzin(User $user): bool
    {
        $pengurus = $user->pengurusAktif();

        if (! $pengurus || ! $pengurus->divisi_id) {
            return false;
        }

        $jabatanBoleh = config('himatif.izin.verifikator_jabatan');

        if (is_array($jabatanBoleh) && ! in_array($pengurus->jabatan->value, $jabatanBoleh, true)) {
            return false;
        }

        return Divisi::query()
            ->whereKey($pengurus->divisi_id)
            ->where('nama', config('himatif.izin.verifikator_divisi'))
            ->exists();
    }

    /**
     * Rekap kehadiran semua departemen (admin, Sekum, Divisi PPO). Selain itu (Sekdep) hanya departemennya.
     */
    public static function rekapSemuaDepartemen(User $user): bool
    {
        return ($user->isAdmin() && $user->isAktif())
            || $user->pengurusAktif()?->jabatan === Jabatan::SekretarisUmum
            || self::verifikatorIzin($user);
    }
}
