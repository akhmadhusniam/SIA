<?php

namespace Database\Factories;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => fake()->unique()->numerify('u#######'),
            'password' => 'password',
            'role' => Role::Siswa,
            'aktif' => true,
            'harus_ganti_password' => false,
        ];
    }
}
