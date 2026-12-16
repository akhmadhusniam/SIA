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
     * Perpindahan muncul dua kali, keluar dari asal dan masuk ke tujuan: jenis "pindah" (setor dan tarik) tetap dalam
     * satu sumber dana, jenis "antar" (antar-rekening) juga berpindah sumber dana.
     */
    public static function mutasi(): Builder
    {
        $pindah = fn () => DB::table('pindah_kas')->whereNull('dibatalkan_at');
        $jenis = "if(arah = 'antar', 'antar', 'pindah')";
        $uraian = "case arah when 'setor' then 'Setor ke bank' when 'tarik' then 'Tarik dari bank' else concat('Pindah antar-rekening, ', sumber_dana, ' ke ', ke_sumber_dana) end";

        $gabungan = DB::query()->fromSub(
            DB::table('penerimaan')->whereNull('dibatalkan_at')
                ->selectRaw("tanggal, 1 as urutan, id, 'penerimaan' as jenis, sumber_dana, metode, uraian, jumlah as masuk, 0 as keluar")
                ->unionAll(DB::table('pembayaran')->whereNull('dibatalkan_at')->groupBy('tanggal', 'metode')
                    ->selectRaw("tanggal, 2, 0, 'pembayaran', ?, metode, concat('Pembayaran siswa (', count(*), ' transaksi)'), sum(jumlah), 0", [self::DANA_SISWA]))
                ->unionAll(DB::table('pengeluaran')->whereNull('dibatalkan_at')
                    ->selectRaw("tanggal, 3, id, 'pengeluaran', sumber_dana, metode, uraian, 0, jumlah"))
                ->unionAll($pindah()->selectRaw("tanggal, 4, id, {$jenis}, sumber_dana, if(arah = 'setor', 'tunai', 'transfer'), {$uraian}, 0, jumlah"))
                ->unionAll($pindah()->selectRaw("tanggal, 4, id, {$jenis}, coalesce(ke_sumber_dana, sumber_dana), if(arah = 'tarik', 'tunai', 'transfer'), {$uraian}, jumlah, 0")),
            'gabungan',
        )->selectRaw("gabungan.*, case when metode = 'tunai' then 'tunai' when sumber_dana = 'BOS' then 'bos' else 'komite' end as tempat");

        return DB::query()->fromSub($gabungan, 'mutasi');
    }

    /** Per sumber dana: saldo awal, masuk, keluar, dan pindah antar-rekening (bersih) pada rentang tanggal, lalu saldo akhir beserta tempatnya. */
    public static function ringkasan(string $dari, string $sampai): Collection
    {
        $baris = self::mutasi()->where('tanggal', '<=', $sampai)->groupBy('sumber_dana')->selectRaw(
            "sumber_dana, sum(case when tanggal < ? then masuk - keluar else 0 end) as awal,
            sum(case when tanggal >= ? and jenis not in ('pindah', 'antar') then masuk else 0 end) as masuk,
            sum(case when tanggal >= ? and jenis not in ('pindah', 'antar') then keluar else 0 end) as keluar,
            sum(case when tanggal >= ? and jenis = 'antar' then masuk - keluar else 0 end) as pindah,
            sum(case when metode = 'tunai' then masuk - keluar else 0 end) as tunai,
            sum(case when metode = 'transfer' then masuk - keluar else 0 end) as transfer",
            [$dari, $dari, $dari, $dari],
        )->get()->keyBy('sumber_dana');

        return collect(Pengeluaran::SUMBER_DANA)->mapWithKeys(function (string $sumber) use ($baris) {
            $b = $baris->get($sumber);
            [$awal, $masuk, $keluar, $pindah] = [(int) $b?->awal, (int) $b?->masuk, (int) $b?->keluar, (int) $b?->pindah];

            return [$sumber => [
                'awal' => $awal, 'masuk' => $masuk, 'keluar' => $keluar, 'pindah' => $pindah,
                'tunai' => (int) $b?->tunai, 'transfer' => (int) $b?->transfer, 'akhir' => $awal + $masuk - $keluar + $pindah,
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
