<?php

namespace App\Policies;

use App\Enums\JenisRapat;
use App\Models\Rapat;
use App\Models\User;

/**
 * Admin selalu lolos lewat Gate::before (lihat App\Support\HakAkses).
 */
class RapatPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('lihat-rapat');
    }

    public function view(User $user, Rapat $rapat): bool
    {
        return Rapat::query()->dapatDilihatOleh($user)->whereKey($rapat->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('kelola-rapat');
    }

    public function update(User $user, Rapat $rapat): bool
    {
        return $this->kelola($user, $rapat);
    }

    public function delete(User $user, Rapat $rapat): bool
    {
        return $this->kelola($user, $rapat);
    }

    private function kelola(User $user, Rapat $rapat): bool
    {
        if (! $user->can('kelola-rapat')) {
            return false;
        }

        if (Rapat::kelolaSemua($user)) {
            return true;
        }

        // Kadep/Sekdep: hanya rapat departemen/divisi di departemennya sendiri.
        return in_array($rapat->jenis, [JenisRapat::Departemen, JenisRapat::Divisi], true)
            && $rapat->departemen_id === $user->pengurusAktif()?->departemen_id;
    }
}