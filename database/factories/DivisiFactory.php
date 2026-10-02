<?php

namespace Database\Factories;

use App\Models\Departemen;
use App\Models\Divisi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Divisi>
 */
class DivisiFactory extends Factory
{
    public function definition(): array
    {
        return [
            'departemen_id' => Departemen::factory(),
            'nama' => 'Divisi ' . fake()->unique()->word(),
            'urutan' => 0,
        ];
    }
}
