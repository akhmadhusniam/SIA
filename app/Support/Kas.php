<?php

namespace App\Support;

use App\Models\Pengeluaran;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Saldo selalu dihitung dari transaksi, tidak disimpan, jadi pembatalan langsung ikut terhitung. */
class Kas
{
    /** Sumber dana untuk semua pembayaran siswa; harus salah satu dari Pengeluaran::SUMBER_DANA. */
    public const DANA_SISWA = 'SPP/Komite';

    /** Nilai kolom metode. */
    public const METODE = ['tunai' => 'Kas tunai', 'transfer' => 'Bank'];

    /** Tempat uang berada. Rekening mengikuti sumber dana, lihat tempat(). */
    public const TEMPAT = ['tunai' => 'Kas tunai', 'bos' => 'Rekening BOS', 'komite' => 'Rekening Komite'];

    /** Rekening BOS hanya berisi dana BOS; dana lain di bank ada di rekening komite. Aturan yang sama dipakai di mutasi(). */
    public static function tempat(string $metode, string $sumberDana): string
    {
        return match (true) {
            $metode === 'tunai' => 'tunai',
            $sumberDana === 'BOS' => 'bos',
            default => 'komite',
        };
    }

    /**
     * Semua uang masuk dan keluar yang tidak dibatalkan. Pembayaran siswa diringkas per hari dan metode.
     * Setor dan tarik (jenis "pindah") muncul dua kali: keluar dari satu tempat dan masuk ke tempat lain.
     */
    public static function mutasi(): Builder
    {
        $pindah = fn () => DB::table('pindah_kas')->whereNull('dibatalkan_at');
        $uraian = "if(arah = 'setor', 'Setor ke bank', 'Tarik dari bank')";

        $gabungan = DB::query()->fromSub(
            DB::table('penerimaan')->whereNull('dibatalkan_at')
                ->selectRaw("tanggal, 1 as urutan, id, 'penerimaan' as jenis, sumber_dana, metode, uraian, jumlah as masuk, 0 as keluar")
                ->unionAll(DB::table('pembayaran')->whereNull('dibatalkan_at')->groupBy('tanggal', 'metode')
                    ->selectRaw("tanggal, 2, 0, 'pembayaran', ?, metode, concat('Pembayaran siswa (', count(*), ' transaksi)'), sum(jumlah), 0", [self::DANA_SISWA]))
                ->unionAll(DB::table('pengeluaran')->whereNull('dibatalkan_at')
                    ->selectRaw("tanggal, 3, id, 'pengeluaran', sumber_dana, metode, uraian, 0, jumlah"))
                ->unionAll($pindah()->selectRaw("tanggal, 4, id, 'pindah', sumber_dana, if(arah = 'setor', 'tunai', 'transfer'), {$uraian}, 0, jumlah"))
                ->unionAll($pindah()->selectRaw("tanggal, 4, id, 'pindah', sumber_dana, if(arah = 'setor', 'transfer', 'tunai'), {$uraian}, jumlah, 0")),
            'gabungan',
        )->selectRaw("gabungan.*, case when metode = 'tunai' then 'tunai' when sumber_dana = 'BOS' then 'bos' else 'komite' end as tempat");

        return DB::query()->fromSub($gabungan, 'mutasi');
    }

    /** Per sumber dana: saldo awal, masuk, dan keluar pada rentang tanggal, lalu saldo akhir beserta tempatnya. */
    public static function ringkasan(string $dari, string $sampai): Collection
    {
        $baris = self::mutasi()->where('tanggal', '<=', $sampai)->groupBy('sumber_dana')->selectRaw(
            "sumber_dana, sum(case when tanggal < ? then masuk - keluar else 0 end) as awal,
            sum(case when tanggal >= ? and jenis <> 'pindah' then masuk else 0 end) as masuk,
            sum(case when tanggal >= ? and jenis <> 'pindah' then keluar else 0 end) as keluar,
            sum(case when metode = 'tunai' then masuk - keluar else 0 end) as tunai,
            sum(case when metode = 'transfer' then masuk - keluar else 0 end) as transfer",
            [$dari, $dari, $dari],
        )->get()->keyBy('sumber_dana');

        return collect(Pengeluaran::SUMBER_DANA)->mapWithKeys(function (string $sumber) use ($baris) {
            $b = $baris->get($sumber);
            [$awal, $masuk, $keluar] = [(int) $b?->awal, (int) $b?->masuk, (int) $b?->keluar];

            return [$sumber => [
                'awal' => $awal, 'masuk' => $masuk, 'keluar' => $keluar,
                'tunai' => (int) $b?->tunai, 'transfer' => (int) $b?->transfer, 'akhir' => $awal + $masuk - $keluar,
            ]];
        });
    }

    /** Saldo akhir dari ringkasan() dikelompokkan menurut tempat uangnya. */
    public static function perTempat(Collection $ringkasan): array
    {
        $saldo = array_fill_keys(array_keys(self::TEMPAT), 0);
        foreach ($ringkasan as $sumber => $r) {
            foreach (array_keys(self::METODE) as $metode) {
                $saldo[self::tempat($metode, $sumber)] += $r[$metode];
            }
        }

        return $saldo;
    }
}
