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
            'agama' => fake()->randomElement(['Islam', 'Islam', 'Islam', 'Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha']),
            'tempat_lahir' => fake()->city(),
            'tanggal_lahir' => fake()->dateTimeBetween('-12 years', '-6 years')->format('Y-m-d'),
            'alamat' => fake()->streetAddress(),
            'nama_ayah' => $ayah = fake()->name('male'),
            'pekerjaan_ayah' => fake()->randomElement(['Wiraswasta', 'Petani', 'Karyawan swasta', 'PNS', 'Pedagang', 'Buruh', 'Sopir']),
            'nama_ibu' => fake()->name('female'),
            'pekerjaan_ibu' => fake()->randomElement(['Mengurus rumah tangga', 'Mengurus rumah tangga', 'Pedagang', 'Guru', 'Karyawan swasta', 'Penjahit']),
            'nama_wali' => $ayah,
            'telepon_wali' => fake()->numerify('08##########'),
            'status' => 'aktif',
        ];
    }
}
