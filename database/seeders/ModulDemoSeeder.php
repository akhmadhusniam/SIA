<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\AbsensiGuru;
use App\Models\CatatanSiswa;
use App\Models\Guru;
use App\Models\HariLibur;
use App\Models\Inventaris;
use App\Models\Izin;
use App\Models\Jadwal;
use App\Models\JurnalMengajar;
use App\Models\Kelas;
use App\Models\Kokurikuler;
use App\Models\Pendaftar;
use App\Models\Penerimaan;
use App\Models\Pengaturan;
use App\Models\Pengeluaran;
use App\Models\PindahKas;
use App\Models\Siswa;
use App\Models\Tabungan;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Data fiktif untuk jadwal, absensi guru, inventaris, buku kas, PPDB, kokurikuler, hari libur, jurnal mengajar, izin orang tua, catatan prestasi/pelanggaran, dan tabungan. Modul yang sudah berisi dilewati, jadi aman diulang. */
class ModulDemoSeeder extends Seeder
{
    private const JAM = [['07:30', '08:40'], ['08:40', '09:50'], ['10:10', '11:20']];

    public function run(): void
    {
        $tahun = TahunAjaran::where('aktif', true)->firstOrFail();
        $admin = User::where('role', Role::Admin)->firstOrFail();

        DB::transaction(function () use ($tahun, $admin) {
            Jadwal::exists() || $this->jadwal($tahun);
            AbsensiGuru::exists() || $this->absensiGuru($admin);
            Inventaris::exists() || $this->inventaris();
            Penerimaan::exists() || Pengeluaran::exists() || PindahKas::exists() || $this->kas($admin);
            Pendaftar::exists() || $this->ppdb($tahun);
            Kokurikuler::exists() || $this->kokurikuler($tahun);
            HariLibur::exists() || $this->hariLibur($tahun);
            JurnalMengajar::exists() || $this->jurnal(); // setelah jadwal dan hari libur
            Izin::exists() || $this->izin($tahun);
            CatatanSiswa::exists() || $this->catatanSiswa($tahun, $admin);
            Tabungan::exists() || $this->tabungan($admin);
        });
    }

    /** Setoran mingguan selama tiga bulan untuk 30 siswa aktif pertama, dengan sesekali penarikan. Tanggal yang belum tiba dilewati. */
    private function tabungan(User $admin): void
    {
        $awal = today()->startOfMonth()->subMonths(2);
        foreach (Siswa::where('status', 'aktif')->orderBy('id')->limit(30)->pluck('id') as $i => $id) {
            for ($minggu = 0, $saldo = 0; $minggu < 13; $minggu++) {
                $tanggal = $awal->copy()->addWeeks($minggu)->next('Monday');
                if ($tanggal->gt(today())) {
                    break;
                }
                $jumlah = [2000, 5000, 10000][($i + $minggu) % 3];
                $tarik = $minggu === 8 && $i % 5 === 0; // setelah delapan setoran, jadi saldonya pasti ada
                $jumlah = $tarik ? intdiv($saldo, 2) : $jumlah;
                Tabungan::create(['siswa_id' => $id, 'tanggal' => $tanggal->toDateString(), 'jenis' => $tarik ? 'tarik' : 'setor',
                    'jumlah' => $jumlah, 'keterangan' => $tarik ? 'Untuk membeli buku' : null, 'dicatat_oleh' => $admin->id]);
                $saldo += $tarik ? -$jumlah : $jumlah;
            }
        }
    }

    /** Beberapa prestasi dan pelanggaran di awal tahun ajaran, untuk siswa pertama di tiap kelas. */
    private function catatanSiswa(TahunAjaran $tahun, User $admin): void
    {
        $contoh = [
            ['prestasi', 'Juara 1 lomba mewarnai antarsekolah', 'Kecamatan', null],
            ['pelanggaran', 'Bertengkar dengan teman saat istirahat', null, 'Dinasihati wali kelas, keduanya berdamai'],
            ['prestasi', 'Juara 2 lomba membaca puisi', 'Kabupaten/Kota', null],
            ['prestasi', 'Siswa teladan bulan ini', 'Sekolah', null],
        ];
        $mulai = \Illuminate\Support\Carbon::parse($tahun->rentang(1)[0]);
        foreach (Kelas::with('siswa')->where('tahun_ajaran_id', $tahun->id)->orderBy('nama')->get() as $i => $kelas) {
            [$jenis, $uraian, $tingkat, $tindak] = $contoh[$i % count($contoh)];
            $tanggal = $mulai->copy()->addDays(20 + $i * 3);
            if ($s = $kelas->siswa->first() and $tanggal->lte(today())) {
                CatatanSiswa::create(['siswa_id' => $s->id, 'kelas_id' => $kelas->id, 'tanggal' => $tanggal->toDateString(), 'jenis' => $jenis, 'uraian' => $uraian,
                    'tingkat' => $tingkat, 'tindak_lanjut' => $tindak, 'dicatat_oleh' => $admin->id]);
            }
        }
    }

    /** Dua pengajuan menunggu dari siswa kelas pertama yang punya akun, supaya tampil di Beranda wali kelasnya. */
    private function izin(TahunAjaran $tahun): void
    {
        $siswa = Siswa::whereNotNull('user_id')->whereRelation('kelas', 'kelas.tahun_ajaran_id', $tahun->id)->orderBy('siswa.id')->limit(2)->get();
        foreach ($siswa as $i => $s) {
            $s->izin()->create(['jenis' => $i ? 'I' : 'S', 'mulai' => today()->addDays($i)->toDateString(), 'selesai' => today()->addDays($i + 1)->toDateString(),
                'alasan' => $i ? 'Acara keluarga di luar kota' : 'Demam, sudah diperiksa dokter', 'diajukan_oleh' => $s->user_id]);
        }
    }

    /** Guru PJOK mengajar semua kelas, jadi tiap kelas mendapat hari PJOK yang berbeda. Mapel lain diajar wali kelas secara bergiliran. */
    private function jadwal(TahunAjaran $tahun): void
    {
        foreach (Kelas::with('pengajaran.mapel')->where('tahun_ajaran_id', $tahun->id)->orderBy('nama')->get() as $i => $kelas) {
            [$pjok, $lain] = $kelas->pengajaran->sortBy('mapel.urutan')->partition(fn ($p) => $p->mapel->kode === 'PJOK');
            $giliran = $lain->values();
            $n = 0;
            foreach (array_keys(Jadwal::HARI) as $hari) {
                foreach (self::JAM as $jam => [$mulai, $selesai]) {
                    $pengajaran = $jam === 0 && $hari === $i % 6 + 1 ? $pjok->first() : $giliran[$n++ % $giliran->count()];
                    Jadwal::create(['pengajaran_id' => $pengajaran->id, 'hari' => $hari, 'mulai' => $mulai, 'selesai' => $selesai]);
                }
            }
            Jadwal::pastikanTidakBentrok($kelas);
        }
    }

    private function absensiGuru(User $admin): void
    {
        $keterangan = ['S' => 'Surat dokter', 'I' => 'Keperluan keluarga', 'D' => 'Rapat KKG'];
        foreach (Guru::where('aktif', true)->get() as $guru) {
            foreach (range(1, 10) as $mundur) {
                $hari = today()->subDays($mundur);
                if (! $hari->isSunday()) {
                    $status = fake()->randomElement([...array_fill(0, 17, 'H'), 'S', 'I', 'D']);
                    AbsensiGuru::create([
                        'guru_id' => $guru->id, 'tanggal' => $hari->toDateString(), 'status' => $status,
                        'keterangan' => $keterangan[$status] ?? null, 'dicatat_oleh' => $admin->id,
                    ]);
                }
            }
        }
    }

    private function inventaris(): void
    {
        foreach ([
            // kode, nama, lokasi, baik, rusak ringan, rusak berat, umur (tahun), sumber dana
            ['MJ-001', 'Meja siswa', 'Ruang kelas', 72, 6, 2, 5, 'BOS'],
            ['KR-001', 'Kursi siswa', 'Ruang kelas', 145, 9, 6, 5, 'BOS'],
            ['PT-001', 'Papan tulis', 'Ruang kelas', 6, 0, 0, 4, 'BOS'],
            ['LM-001', 'Lemari arsip', 'Ruang TU', 3, 1, 0, 7, 'SPP/Komite'],
            ['KP-001', 'Komputer', 'Ruang TU', 2, 0, 1, 3, 'BOS'],
            ['PR-001', 'Printer', 'Ruang TU', 1, 1, 0, 2, 'BOS'],
            ['LP-001', 'Laptop', 'Ruang guru', 4, 0, 0, 2, 'BOS'],
            ['PY-001', 'Proyektor', 'Ruang guru', 2, 1, 0, 3, 'SPP/Komite'],
            ['RB-001', 'Rak buku', 'Perpustakaan', 8, 0, 0, 6, 'SPP/Komite'],
            ['BL-001', 'Bola voli', 'Gudang olahraga', 5, 2, 1, 1, 'BOS'],
            ['PS-001', 'Pengeras suara', 'Gudang olahraga', 1, 0, 0, 4, 'Sumbangan alumni'],
        ] as [$kode, $nama, $lokasi, $baik, $ringan, $berat, $umur, $sumber]) {
            Inventaris::create([
                'kode' => $kode, 'nama' => $nama, 'lokasi' => $lokasi, 'baik' => $baik, 'rusak_ringan' => $ringan, 'rusak_berat' => $berat,
                'tahun_perolehan' => now()->year - $umur, 'sumber_dana' => $sumber,
            ]);
        }
    }

    /** Tiga bulan, sama dengan rentang SPP di DemoSeeder. Transaksi yang tanggalnya belum tiba dilewati. */
    private function kas(User $admin): void
    {
        $catat = function (string $model, int $mundur, int $hari, array $data) use ($admin) {
            $tanggal = today()->startOfMonth()->subMonths($mundur)->day($hari);
            if ($tanggal->lte(today())) {
                $model::create([...$data, 'tanggal' => $tanggal->toDateString(), 'dicatat_oleh' => $admin->id]);
            }
        };

        foreach ([
            [2, 1, 'BOS', 'transfer', 'Saldo awal', 45000000],
            [2, 1, 'BOS', 'tunai', 'Saldo awal', 2000000],
            [2, 1, 'SPP/Komite', 'transfer', 'Saldo awal', 12000000],
            [2, 1, 'SPP/Komite', 'tunai', 'Saldo awal', 1500000],
            [1, 5, 'BOS', 'transfer', 'Pencairan dana BOS', 30000000],
            [1, 12, 'Lainnya', 'transfer', 'Sumbangan alumni', 3000000],
        ] as [$mundur, $hari, $sumber, $metode, $uraian, $jumlah]) {
            $catat(Penerimaan::class, $mundur, $hari, ['sumber_dana' => $sumber, 'metode' => $metode, 'uraian' => $uraian, 'jumlah' => $jumlah]);
        }

        $pengeluaran = [
            [2, 15, 'Buku dan alat belajar', 'BOS', 'transfer', 'Buku paket kelas 1 dan 4', 'Toko buku', 5200000],
            [1, 14, 'Pemeliharaan', 'SPP/Komite', 'transfer', 'Perbaikan atap ruang kelas', 'Tukang bangunan', 2750000],
        ];
        foreach ([2, 1, 0] as $mundur) {
            array_push($pengeluaran,
                [$mundur, 2, 'Honor', 'BOS', 'transfer', 'Honor guru honorer', 'Guru honorer', 4500000],
                [$mundur, 3, 'Listrik, air, internet', 'BOS', 'transfer', 'Tagihan listrik dan internet', null, 650000],
                [$mundur, 5, 'ATK', 'BOS', 'tunai', 'Kertas, tinta, dan spidol', 'Toko ATK', 350000],
                [$mundur, 8, 'Kegiatan siswa', 'SPP/Komite', 'tunai', 'Konsumsi latihan pramuka', null, 400000],
            );
        }
        $komponen = ['Buku dan alat belajar' => 'Pengembangan perpustakaan', 'Honor' => 'Pembayaran honor', 'Listrik, air, internet' => 'Langganan daya dan jasa', 'ATK' => 'Administrasi kegiatan sekolah'];
        foreach ($pengeluaran as [$mundur, $hari, $kategori, $sumber, $metode, $uraian, $penerima, $jumlah]) {
            $catat(Pengeluaran::class, $mundur, $hari, [
                'kategori' => $kategori, 'komponen_bos' => $sumber === 'BOS' ? $komponen[$kategori] : null, 'sumber_dana' => $sumber, 'metode' => $metode, 'uraian' => $uraian, 'penerima' => $penerima, 'jumlah' => $jumlah,
            ]);
        }
        // Contoh catatan yang dibatalkan.
        $catat(Pengeluaran::class, 1, 5, [
            'kategori' => 'ATK', 'komponen_bos' => 'Administrasi kegiatan sekolah', 'sumber_dana' => 'BOS', 'metode' => 'tunai', 'uraian' => 'Kertas, tinta, dan spidol', 'penerima' => 'Toko ATK', 'jumlah' => 350000,
            'dibatalkan_at' => now(), 'dibatalkan_oleh' => $admin->id, 'alasan_batal' => 'Tercatat dua kali',
        ]);

        foreach ([
            [1, 4, 'tarik', 'BOS', null, 1000000, 'Untuk belanja ATK'],
            [1, 11, 'setor', 'SPP/Komite', null, 1000000, 'Setoran SPP tunai'],
            [1, 17, 'antar', 'SPP/Komite', 'BOS', 1250000, 'Pengembalian talangan pembelian buku'],
        ] as [$mundur, $hari, $arah, $sumber, $tujuan, $jumlah, $keterangan]) {
            $catat(PindahKas::class, $mundur, $hari, ['arah' => $arah, 'sumber_dana' => $sumber, 'ke_sumber_dana' => $tujuan, 'jumlah' => $jumlah, 'keterangan' => $keterangan]);
        }
    }

    /** Satu kegiatan per kelas pada semester aktif, dengan predikat acak per siswa. */
    private function kokurikuler(TahunAjaran $tahun): void
    {
        $kegiatan = [
            ['Bank sampah kelas', 'Siswa memilah sampah kelas setiap hari dan mencatat hasilnya bersama.', ['kolaborasi', 'kemandirian', 'kesehatan']],
            ['Pentas cerita rakyat', 'Siswa berlatih dan menampilkan cerita rakyat daerah di depan orang tua.', ['kreativitas', 'komunikasi', 'kewargaan']],
        ];
        foreach (Kelas::with('siswa')->where('tahun_ajaran_id', $tahun->id)->orderBy('nama')->get() as $i => $kelas) {
            [$judul, $deskripsi, $dimensi] = $kegiatan[$i % 2];
            $k = Kokurikuler::create(['kelas_id' => $kelas->id, 'semester' => $tahun->semester_aktif, 'judul' => $judul, 'deskripsi' => $deskripsi, 'dimensi' => $dimensi]);
            foreach ($kelas->siswa as $s) {
                $k->nilai()->create([
                    'siswa_id' => $s->id,
                    'capaian' => array_combine($dimensi, fake()->randomElements(['MB', 'BSH', 'BSH', 'SB'], count($dimensi), true)),
                    'catatan' => fake()->randomElement(['Aktif bekerja sama dengan teman.', 'Mulai berani menyampaikan pendapat.', 'Tekun menyelesaikan tugasnya.', null]),
                ]);
            }
        }
    }

    /** Pendaftar kelas 1 untuk tahun ajaran berikutnya; pendaftaran online dibuka jika belum pernah diatur. */
    private function ppdb(TahunAjaran $tahun): void
    {
        $berikutnya = TahunAjaran::firstOrCreate(['tahun_mulai' => $tahun->tahun_mulai + 1]);
        Pengaturan::firstOrCreate(['kunci' => 'ppdb'], ['nilai' => $berikutnya->id]);
        $lahir = $berikutnya->tahun_mulai - 7;

        foreach (['diterima', 'diterima', 'diterima', 'ditolak', 'baru', 'baru', 'baru', 'baru'] as $status) {
            Pendaftar::create([
                ...Arr::except(Siswa::factory()->raw(), ['nis', 'status']),
                'nisn' => null,
                'tahun_ajaran_id' => $berikutnya->id,
                'tanggal_lahir' => fake()->dateTimeBetween("$lahir-01-01", "$lahir-12-31")->format('Y-m-d'),
                'asal_sekolah' => fake()->randomElement(['TK Pertiwi', 'TK Harapan Bunda', 'RA Al-Hidayah', null]),
                'status' => $status,
            ]);
        }
    }

    private function hariLibur(TahunAjaran $tahun): void
    {
        $y = $tahun->tahun_mulai;
        foreach ([["$y-08-17", "$y-08-17", 'Hari Kemerdekaan RI'], ["$y-12-21", ($y + 1).'-01-02', 'Libur semester 1'], [($y + 1).'-06-22', ($y + 1).'-07-11', 'Libur kenaikan kelas']] as [$mulai, $selesai, $keterangan]) {
            HariLibur::create(compact('mulai', 'selesai', 'keterangan'));
        }
    }

    /** Jurnal untuk setiap jam pelajaran pada 10 hari efektif terakhir; mapel yang dua kali sehari cukup satu jurnal. */
    private function jurnal(): void
    {
        $jadwal = Jadwal::with('pengajaran.mapel')->whereRelation('pengajaran.kelas.tahunAjaran', 'aktif', true)->orderBy('mulai')->get()->groupBy('hari');
        $ke = [];
        foreach (HariLibur::hariEfektif(today()->subDays(20)->toDateString(), today()->toDateString())->take(-10) as $tanggal) {
            foreach ($jadwal[Carbon::parse($tanggal)->dayOfWeekIso] ?? [] as $j) {
                $p = $j->pengajaran;
                if (JurnalMengajar::where(['pengajaran_id' => $p->id, 'tanggal' => $tanggal])->exists()) {
                    continue;
                }
                $ke[$p->id] = ($ke[$p->id] ?? 0) + 1;
                JurnalMengajar::create(['pengajaran_id' => $p->id, 'guru_id' => $p->guru_id, 'tanggal' => $tanggal, 'materi' => "{$p->mapel->nama}: pertemuan ke-{$ke[$p->id]}"]);
            }
        }
    }
}
