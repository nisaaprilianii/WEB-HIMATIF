<?php

namespace Database\Factories;

use App\Models\Periode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Periode>
 */
class PeriodeFactory extends Factory
{
    public function definition(): array
    {
        $tahun = fake()->unique()->numberBetween(2015, 2035);

        return [
            'nama' => $tahun . ' - ' . ($tahun + 1),
            'tanggal_mulai' => "{$tahun}-09-01",
            'tanggal_selesai' => ($tahun + 1) . '-08-31',
            'sejarah' => fake()->paragraph(),
            'visi' => fake()->sentence(15),
            'misi' => fake()->sentences(3),
        ];
    }

    public function aktif(): static
    {
        return $this->state(fn() => ['is_aktif' => true]);
    }
}
