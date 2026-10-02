<?php

namespace Database\Factories;

use App\Models\Departemen;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Departemen>
 */
class DepartemenFactory extends Factory
{
    public function definition(): array
    {
        return [
            'kode' => strtoupper(fake()->unique()->lexify('???')),
            'nama' => 'Departemen ' . fake()->words(2, true),
            'deskripsi' => fake()->sentence(),
            'urutan' => fake()->numberBetween(1, 10),
        ];
    }
}
