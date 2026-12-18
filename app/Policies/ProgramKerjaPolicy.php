<?php

namespace App\Policies;

use App\Enums\VisibilitasProgramKerja;
use App\Models\ProgramKerja;
use App\Models\User;
use App\Enums\Jabatan;
use App\Enums\StatusKepanitiaan;

/**
 * Admin selalu lolos lewat Gate::before (lihat App\Support\HakAkses).
 */
class ProgramKerjaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('lihat-program-kerja');
    }

    public function view(User $user, ProgramKerja $pk): bool
    {
        return ProgramKerja::query()->dapatDilihatOleh($user)->whereKey($pk->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('kelola-program-kerja');
    }

    public function update(User $user, ProgramKerja $pk): bool
    {
        return $this->kelola($user, $pk);
    }

    public function delete(User $user, ProgramKerja $pk): bool
    {
        return $this->kelola($user, $pk) && $pk->visibilitas !== VisibilitasProgramKerja::Terbit;
    }

    /**
     * Publish / Batal Publish: sama dengan hak mengedit program kerja tersebut.
     * (Untuk membatasi, mis. hanya Sekum/Ketua/Wakil: ganti isinya dengan `$user->can('terbitkan-program-kerja')`.)
     */
    public function terbitkan(User $user, ProgramKerja $pk): bool
    {
        return $this->kelola($user, $pk);
    }

    /**
     * Mengisi/mengubah/membagikan daftar kepanitiaan: Sekum, atau Sekdep untuk proker departemennya. Admin lolos lewat Gate::before.
     */
    public function kelolaKepanitiaan(User $user, ProgramKerja $pk): bool
    {
        $pengurus = $user->pengurusAktif();

        return $pengurus !== null && (
            $pengurus->jabatan === Jabatan::SekretarisUmum
            || ($pengurus->jabatan === Jabatan::SekretarisDepartemen
                && $pk->departemen_id !== null
                && $pk->departemen_id === $pengurus->departemen_id)
        );
    }

    /**
     * Melihat/mengekspor: pengelola kapan saja; BPH lain setelah dibagikan.
     */
    public function lihatKepanitiaan(User $user, ProgramKerja $pk): bool
    {
        return $this->kelolaKepanitiaan($user, $pk)
            || ($this->view($user, $pk) && $pk->kepanitiaan?->status === StatusKepanitiaan::Dibagikan);
    }

    private function kelola(User $user, ProgramKerja $pk): bool
    {
        if (! $user->can('kelola-program-kerja')) {
            return false;
        }

        return ProgramKerja::kelolaSemua($user)
            || ($pk->departemen_id !== null && $pk->departemen_id === ProgramKerja::departemenTerkunci($user));
    }
}
