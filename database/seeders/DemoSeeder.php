<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Absensi;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\Siswa;
use App\Models\Surat;
use App\Models\Tagihan;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/** Data fiktif untuk mencoba aplikasi. Semua akun demo memakai password "password". */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstWhere('username', 'admin');
        $tahun = TahunAjaran::aktif();
        $mapel = Mapel::orderBy('urutan')->get();

        User::factory()->create(['name' => 'Kepala Sekolah Demo', 'username' => 'kepsek', 'role' => Role::Kepsek]);
        $guruPjok = $this->punyaAkun(Guru::factory()->create(['nip' => '1002']), Role::Guru);

        foreach (range(1, 6) as $tingkat) {
            $wali = Guru::factory()->create($tingkat === 1 ? ['nip' => '1001'] : []);
            if ($tingkat === 1) {
                $this->punyaAkun($wali, Role::Guru);
            }
            $kelas = Kelas::create(['tahun_ajaran_id' => $tahun->id, 'nama' => "{$tingkat}A", 'tingkat' => $tingkat, 'wali_guru_id' => $wali->id]);
            $kelas->pengajaran()->createMany($mapel->map(fn ($m) => ['mapel_id' => $m->id, 'guru_id' => $m->kode === 'PJOK' ? $guruPjok->id : $wali->id]));

            $siswa = Siswa::factory(8)->sequence(fn ($s) => ['nis' => sprintf('26%d%02d', $tingkat, $s->index + 1)])->create();
            $kelas->siswa()->attach($siswa, ['tahun_ajaran_id' => $tahun->id]);

            foreach ($siswa as $i => $s) {
                if ($tingkat === 1 && $i === 0) {
                    $this->punyaAkun($s, Role::Siswa);
                }
                self::isiRiwayat($s, $tahun, $mapel, $admin);
            }
        }

        Surat::catat(['arah' => 'masuk', 'nomor_surat' => '421/105/DISDIK', 'tanggal' => today()->toDateString(), 'pihak' => 'Dinas Pendidikan', 'perihal' => 'Undangan rapat koordinasi']);
        Surat::catat(['arah' => 'keluar', 'tanggal' => today()->toDateString(), 'pihak' => 'Orang tua/wali siswa', 'perihal' => 'Pemberitahuan pembagian rapor']);
        $this->call(ModulDemoSeeder::class);

        $this->command?->info('Akun demo (password "password"): kepsek, 1001 (wali 1A), 1002 (guru PJOK), 26101 (siswa 1A)');
    }

    /** Absensi 10 hari terakhir, nilai semester aktif, dan SPP 3 bulan. Data yang sudah ada tidak diubah. */
    public static function isiRiwayat(Siswa $siswa, TahunAjaran $tahun, Collection $mapel, User $admin): void
    {
        foreach (range(1, 10) as $mundur) {
            $hari = today()->subDays($mundur);
            if (! $hari->isSunday()) {
                Absensi::firstOrCreate(
                    ['siswa_id' => $siswa->id, 'tanggal' => $hari->toDateString()],
                    ['status' => fake()->randomElement([...array_fill(0, 17, 'H'), 'S', 'I', 'A']), 'dicatat_oleh' => $admin->id],
                );
            }
        }

        foreach ($mapel as $m) {
            Nilai::firstOrCreate(
                ['siswa_id' => $siswa->id, 'mapel_id' => $m->id, 'tahun_ajaran_id' => $tahun->id, 'semester' => $tahun->semester_aktif],
                ['harian' => rand(68, 98), 'sts' => rand(65, 98), 'sas' => rand(65, 98), 'capaian' => "Memahami materi {$m->nama} dengan baik."],
            );
        }

        foreach ([2, 1, 0] as $mundur) {
            $bulan = today()->startOfMonth()->subMonths($mundur);
            $tagihan = Tagihan::firstOrCreate(
                ['siswa_id' => $siswa->id, 'jenis' => 'SPP', 'periode' => $bulan->format('Y-m')],
                ['nominal' => 150000, 'jatuh_tempo' => $bulan->copy()->day(10)],
            );
            if ($tagihan->wasRecentlyCreated && rand(1, 10) <= 7) {
                $tagihan->pembayaran()->create([
                    'tanggal' => min(today(), $bulan->copy()->day(rand(1, 10))),
                    'jumlah' => fake()->randomElement([150000, 150000, 75000]),
                    'metode' => fake()->randomElement(['tunai', 'transfer']),
                    'dicatat_oleh' => $admin->id,
                ]);
            }
        }
    }

    private function punyaAkun(Guru|Siswa $pemilik, Role $role): Guru|Siswa
    {
        $pemilik->user()->associate(User::factory()->create([...$pemilik->atributAkun(), 'role' => $role]))->save();

        return $pemilik;
    }
}
