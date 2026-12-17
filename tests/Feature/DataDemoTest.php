<?php

namespace Tests\Feature;

use App\Support\Kas;
use Database\Seeders\DemoSeeder;
use Database\Seeders\ModulDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DataDemoTest extends TestCase
{
    use RefreshDatabase;

    private const TABEL = ['jadwal', 'absensi_guru', 'inventaris', 'penerimaan', 'pengeluaran', 'pindah_kas', 'pendaftar', 'kokurikuler', 'kokurikuler_siswa', 'hari_libur', 'jurnal_mengajar'];

    public function test_data_demo_aman_diulang_dan_saldo_tidak_pernah_minus(): void
    {
        $this->travelTo('2026-12-01 08:00'); // tanggal 1: sebagian besar transaksi bulan ini belum tiba
        $this->seed();
        $this->seed(DemoSeeder::class); // ikut memanggil ModulDemoSeeder

        $hitung = fn () => array_map(fn ($tabel) => DB::table($tabel)->count(), array_combine(self::TABEL, self::TABEL));
        $jumlah = $hitung();
        $this->assertNotContains(0, $jumlah);
        $this->seed(ModulDemoSeeder::class);
        $this->assertSame($jumlah, $hitung());

        $saldo = [];
        foreach (Kas::mutasi()->orderBy('tanggal')->orderBy('urutan')->get() as $m) {
            $this->assertLessThanOrEqual('2026-12-01', $m->tanggal);
            $kunci = "{$m->sumber_dana} {$m->metode}";
            $saldo[$kunci] = ($saldo[$kunci] ?? 0) + $m->masuk - $m->keluar;
            $this->assertGreaterThanOrEqual(0, $saldo[$kunci], "{$kunci} minus pada {$m->tanggal}");
        }
    }
}
