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

    /** Semua uang masuk dan keluar yang tidak dibatalkan. Pembayaran siswa diringkas per hari. */
    public static function mutasi(): Builder
    {
        return DB::query()->fromSub(
            DB::table('penerimaan')->whereNull('dibatalkan_at')
                ->selectRaw("tanggal, 1 as urutan, id, 'penerimaan' as jenis, sumber_dana, uraian, jumlah as masuk, 0 as keluar")
                ->unionAll(DB::table('pembayaran')->whereNull('dibatalkan_at')->groupBy('tanggal')
                    ->selectRaw("tanggal, 2, 0, 'pembayaran', ?, concat('Pembayaran siswa (', count(*), ' transaksi)'), sum(jumlah), 0", [self::DANA_SISWA]))
                ->unionAll(DB::table('pengeluaran')->whereNull('dibatalkan_at')
                    ->selectRaw("tanggal, 3, id, 'pengeluaran', sumber_dana, uraian, 0, jumlah")),
            'mutasi',
        );
    }

    /** Saldo awal, masuk, keluar, dan akhir setiap sumber dana pada rentang tanggal. */
    public static function ringkasan(string $dari, string $sampai): Collection
    {
        $baris = self::mutasi()->where('tanggal', '<=', $sampai)->groupBy('sumber_dana')->selectRaw(
            'sumber_dana, sum(case when tanggal < ? then masuk - keluar else 0 end) as awal, sum(case when tanggal >= ? then masuk else 0 end) as masuk, sum(case when tanggal >= ? then keluar else 0 end) as keluar',
            [$dari, $dari, $dari],
        )->get()->keyBy('sumber_dana');

        return collect(Pengeluaran::SUMBER_DANA)->mapWithKeys(function (string $sumber) use ($baris) {
            $b = $baris->get($sumber);
            [$awal, $masuk, $keluar] = [(int) $b?->awal, (int) $b?->masuk, (int) $b?->keluar];

            return [$sumber => ['awal' => $awal, 'masuk' => $masuk, 'keluar' => $keluar, 'akhir' => $awal + $masuk - $keluar]];
        });
    }
}
