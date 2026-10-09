<?php

namespace Database\Factories;

use App\Enums\StatusAspirasi;
use App\Models\Aspirasi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Aspirasi>
 */
class AspirasiFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'nim' => (string) fake()->unique()->numerify('2403######'),
            'kelas' => 'TIF RP 24A',
            'jenis' => fake()->randomElement(array_keys(config('himatif.jenis_aspirasi'))),
            'judul' => fake()->sentence(4),
            'isi' => fake()->paragraph(),
            'status' => StatusAspirasi::Baru,
        ];
    }
}
