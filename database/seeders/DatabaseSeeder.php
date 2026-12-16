<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Mapel;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /** Data awal untuk semua lingkungan; data demo hanya di APP_ENV=local. */
    public function run(): void
    {
        $lokal = app()->isLocal();
        $password = $lokal ? 'password' : Str::password(12, symbols: false);
        User::create(['name' => 'Administrator', 'username' => 'admin', 'password' => $password, 'role' => Role::Admin, 'harus_ganti_password' => ! $lokal]);
        $this->command?->warn("Akun admin: username admin, password {$password}");

        $mapel = [
            'PAI' => 'Pendidikan Agama dan Budi Pekerti', 'PP' => 'Pendidikan Pancasila', 'BIN' => 'Bahasa Indonesia', 'MTK' => 'Matematika',
            'IPAS' => 'Ilmu Pengetahuan Alam dan Sosial', 'SENI' => 'Seni Budaya', 'PJOK' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan', 'BIG' => 'Bahasa Inggris',
        ];
        foreach (array_keys($mapel) as $i => $kode) {
            Mapel::create(['kode' => $kode, 'nama' => $mapel[$kode], 'kkm' => 70, 'urutan' => $i + 1]);
        }

        $semester = now()->month >= 7 ? 1 : 2;
        TahunAjaran::create(['tahun_mulai' => now()->year - ($semester - 1), 'semester_aktif' => $semester, 'aktif' => true]);

        if ($lokal) {
            $this->call(DemoSeeder::class);
        }
    }
}
