<?php

namespace App\Policies;

use App\Enums\JenisRapat;
use App\Enums\StatusBeritaAcara;
use App\Models\Rapat;
use App\Models\User;
use App\Enums\StatusRapat;

/**
 * Admin selalu lolos lewat Gate::before (lihat App\Support\HakAkses).
 */
class RapatPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('lihat-rapat');
    }

    /**
     * Rapat yang relevan bagi user, ATAU rapat yang berita acaranya sudah dikirim
     * (terbaca seluruh pengurus, jadi halaman rapatnya ikut bisa dibuka).
     */
    public function view(User $user, Rapat $rapat): bool
    {
        return Rapat::query()->dapatDilihatOleh($user)->whereKey($rapat->getKey())->exists()
            || $this->beritaAcaraTerkirim($user, $rapat);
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

    /**
     * Menulis/mengirim/menarik berita acara.
     */
    public function tulisBeritaAcara(User $user, Rapat $rapat): bool
    {
        return $rapat->bisaMenulisBeritaAcara($user) && $rapat->bisaDibuatBeritaAcara();
    }

    /**
     * Membaca berita acara: penulis (termasuk draft) atau pengurus aktif bila sudah terkirim.
     */
    public function lihatBeritaAcara(User $user, Rapat $rapat): bool
    {
        return $rapat->bisaMenulisBeritaAcara($user) || $this->beritaAcaraTerkirim($user, $rapat);
    }

    private function beritaAcaraTerkirim(User $user, Rapat $rapat): bool
    {
        return $user->pengurusAktif() !== null
            && $rapat->beritaAcara?->status === StatusBeritaAcara::Terkirim;
    }

    private function kelola(User $user, Rapat $rapat): bool
    {
        if (! $user->can('kelola-rapat')) {
            return false;
        }

        // Admin & Sekretaris Umum: semua rapat.
        if (Rapat::kelolaSemua($user)) {
            return true;
        }

        // Sekretaris Departemen: Rapat Departemen di departemennya, atau rapat apa pun yang ia buat sendiri.
        $milikDepartemen = $rapat->jenis === JenisRapat::Departemen
            && $rapat->departemen_id === $user->pengurusAktif()?->departemen_id;

        $dibuatSendiri = $rapat->dibuat_oleh !== null && (int) $rapat->dibuat_oleh === (int) $user->id;

        return $milikDepartemen || $dibuatSendiri;
    }

    /**
     * Menampilkan QR dan mencatat kehadiran manual: sama dengan penulis berita acara
     * (Sekdep penyelenggara, Sekum, admin). Tidak untuk rapat yang dibatalkan.
     */
    public function kelolaAbsensi(User $user, Rapat $rapat): bool
    {
        return $rapat->status !== StatusRapat::Dibatalkan && $rapat->bisaMenulisBeritaAcara($user);
    }

    /**
     * Melihat rekap kehadiran satu rapat: pengelola absensi, atau Ketua/Wakil/Sekum periode yang sama.
     */
    public function lihatAbsensi(User $user, Rapat $rapat): bool
    {
        return $this->kelolaAbsensi($user, $rapat)
            || ($user->can('lihat-rekap-absensi') && $user->pengurusAktif()?->periode_id === $rapat->periode_id);
    }
}
