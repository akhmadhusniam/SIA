<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class GuruFactory extends Factory
{
    public function definition(): array
    {
        $jk = fake()->randomElement(['L', 'P']);

        return [
            'nip' => fake()->unique()->numerify('19##############'),
            'nama' => fake()->firstName($jk === 'L' ? 'male' : 'female').' '.fake()->lastName().', S.Pd.',
            'jenis_kelamin' => $jk,
            'telepon' => fake()->numerify('08##########'),
            'aktif' => true,
        ];
    }
}
