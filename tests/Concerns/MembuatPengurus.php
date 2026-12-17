<?php

namespace Tests\Concerns;

use App\Enums\Jabatan;
use App\Models\Departemen;
use App\Models\Mahasiswa;
use App\Models\Pengurus;
use App\Models\Periode;
use App\Models\User;

trait MembuatPengurus
{
    protected function buatPengurus(Jabatan $jabatan, ?Departemen $departemen = null, ?string $nama = null): User
    {
        $user = User::factory()->create();
        $mahasiswa = Mahasiswa::factory()->create(array_filter(['nama' => $nama]));
        $mahasiswa->forceFill(['user_id' => $user->id])->save();

        $pengurus = new Pengurus([
            'periode_id' => Periode::aktif()->id,
            'jabatan' => $jabatan,
            'departemen_id' => $departemen?->id,
            'is_aktif' => true,
        ]);
        $pengurus->mahasiswa_id = $mahasiswa->id;
        $pengurus->save();

        return $user;
    }
}