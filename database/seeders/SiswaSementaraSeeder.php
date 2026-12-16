<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Mengisi tiap kelas tahun ajaran aktif sampai 25 siswa fiktif (NIS berawalan TMP), lengkap dengan absensi, nilai, dan SPP. Aman diulang. */
class SiswaSementaraSeeder extends Seeder
{
    private const PER_KELAS = 25;

    public function run(): void
    {
        $tahun = TahunAjaran::where('aktif', true)->firstOrFail();

        DB::transaction(function () use ($tahun) {
            $nomor = (int) substr((string) Siswa::where('nis', 'like', 'TMP%')->max('nis'), 3);

            foreach (Kelas::withCount('siswa')->where('tahun_ajaran_id', $tahun->id)->orderBy('nama')->get() as $kelas) {
                $lahir = $tahun->tahun_mulai - 6 - $kelas->tingkat; // kelas 1 berumur sekitar 7 tahun
                for ($i = $kelas->siswa_count; $i < self::PER_KELAS; $i++) {
                    $siswa = Siswa::factory()->create([
                        'nis' => sprintf('TMP%04d', ++$nomor),
                        'nisn' => null,
                        'tanggal_lahir' => fake()->dateTimeBetween("$lahir-01-01", "$lahir-12-31")->format('Y-m-d'),
                    ]);
                    $kelas->siswa()->attach($siswa, ['tahun_ajaran_id' => $tahun->id]);
                }
            }

            $mapel = Mapel::all();
            $admin = User::where('role', Role::Admin)->firstOrFail();
            Siswa::where('nis', 'like', 'TMP%')->whereRelation('kelas', 'kelas.tahun_ajaran_id', $tahun->id)->get()
                ->each(fn (Siswa $s) => DemoSeeder::isiRiwayat($s, $tahun, $mapel, $admin));
        });
    }
}
