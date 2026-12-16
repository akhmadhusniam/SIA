<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class SiswaFactory extends Factory
{
    public function definition(): array
    {
        $jk = fake()->randomElement(['L', 'P']);

        return [
            'nis' => fake()->unique()->numerify('2#####'),
            'nisn' => fake()->unique()->numerify('01########'),
            'nama' => fake()->firstName($jk === 'L' ? 'male' : 'female').' '.fake()->lastName(),
            'jenis_kelamin' => $jk,
            'tempat_lahir' => fake()->city(),
            'tanggal_lahir' => fake()->dateTimeBetween('-12 years', '-6 years')->format('Y-m-d'),
            'alamat' => fake()->streetAddress(),
            'nama_wali' => fake()->name(),
            'telepon_wali' => fake()->numerify('08##########'),
            'status' => 'aktif',
        ];
    }
}
