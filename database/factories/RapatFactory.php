<?php

namespace Database\Factories;

use App\Enums\JenisRapat;
use App\Enums\StatusRapat;
use App\Models\Departemen;
use App\Models\Divisi;
use App\Models\Periode;
use App\Models\Rapat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rapat>
 */
class RapatFactory extends Factory
{
    public function definition(): array
    {
        return [
            'periode_id' => Periode::aktif()?->id ?? Periode::factory(),
            'jenis' => JenisRapat::Pleno,
            'judul' => 'Rapat ' . fake()->words(3, true),
            'tanggal' => fake()->dateTimeBetween('+1 day', '+30 days')->format('Y-m-d'),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'lokasi' => 'Ruang Himpunan',
            'status' => StatusRapat::Dijadwalkan,
        ];
    }

    public function inti(): static
    {
        return $this->state(['jenis' => JenisRapat::Inti]);
    }

    public function untukDepartemen(Departemen $departemen): static
    {
        return $this->state(['jenis' => JenisRapat::Departemen, 'departemen_id' => $departemen->id]);
    }

    public function untukDivisi(Divisi $divisi): static
    {
        return $this->state([
            'jenis' => JenisRapat::Divisi,
            'departemen_id' => $divisi->departemen_id,
            'divisi_id' => $divisi->id,
        ]);
    }
}