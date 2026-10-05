<?php

namespace Database\Factories;

use App\Enums\StatusSertifikat;
use App\Models\Mahasiswa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mahasiswa>
 */
class MahasiswaFactory extends Factory
{
    public function definition(): array
    {
        $angkatan = fake()->numberBetween(2021, 2025);

        return [
            'nim' => substr((string) $angkatan, 2) . fake()->unique()->numerify('##########'),
            'nama' => fake('id_ID')->name(),
            'angkatan' => $angkatan,
            'kelas' => 'TIF RP ' . substr((string) $angkatan, 2) . fake()->randomElement(['A', 'B', 'C']),
            'email' => fake()->unique()->safeEmail(),
            'whatsapp' => fake('id_ID')->numerify('08##########'),
        ];
    }

    /**
     * Sertifikat PEKMAT sudah disetujui → keterangan "Anggota Aktif".
     */
    public function anggotaAktif(): static
    {
        return $this->state([
            'sertifikat_pekmat' => 'sertifikat-pekmat/contoh.pdf',
            'sertifikat_status' => StatusSertifikat::Disetujui,
            'sertifikat_diverifikasi_at' => now(),
        ]);
    }

    /**
     * Sertifikat sudah diunggah mahasiswa, belum diperiksa admin.
     */
    public function sertifikatMenunggu(): static
    {
        return $this->state([
            'sertifikat_pekmat' => 'sertifikat-pekmat/contoh.pdf',
            'sertifikat_status' => StatusSertifikat::Menunggu,
        ]);
    }
}
