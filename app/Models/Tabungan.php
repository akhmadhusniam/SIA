<?php

namespace App\Models;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Saldo selalu dihitung dari transaksi yang tidak dibatalkan, seperti buku kas. */
class Tabungan extends Model
{
    public const JENIS = ['setor' => 'Setor', 'tarik' => 'Tarik'];

    /** Saldo per siswa untuk selectSub; kolom luar harus siswa.id. */
    public const SQL_SALDO = "(select coalesce(sum(if(t.jenis = 'setor', t.jumlah, -t.jumlah)), 0) from tabungan t where t.siswa_id = siswa.id and t.dibatalkan_at is null)";

    protected $table = 'tabungan';

    protected $fillable = ['siswa_id', 'tanggal', 'jenis', 'jumlah', 'keterangan', 'dicatat_oleh', 'dibatalkan_at', 'dibatalkan_oleh', 'alasan_batal'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'dibatalkan_at' => 'datetime'];
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    public static function saldo(int $siswaId): int
    {
        return (int) self::where('siswa_id', $siswaId)->whereNull('dibatalkan_at')->sum(DB::raw("if(jenis = 'setor', jumlah, -jumlah)"));
    }

    /**
     * Pembungkus setiap perubahan tabungan satu siswa. Baris siswa dikunci supaya dua petugas tidak menarik saldo yang sama,
     * lalu perubahan dibatalkan jika saldo akhir suatu hari menjadi minus, termasuk karena penarikan bertanggal mundur.
     */
    public static function ubah(int $siswaId, Closure $ubah): mixed
    {
        return DB::transaction(function () use ($siswaId, $ubah) {
            Siswa::whereKey($siswaId)->lockForUpdate()->firstOrFail();
            $hasil = $ubah();
            $saldo = 0;
            $harian = self::where('siswa_id', $siswaId)->whereNull('dibatalkan_at')->groupBy('tanggal')->orderBy('tanggal')->toBase()
                ->selectRaw("tanggal, sum(if(jenis = 'setor', jumlah, -jumlah)) as selisih")->pluck('selisih', 'tanggal');
            foreach ($harian as $tanggal => $selisih) {
                if (($saldo += (int) $selisih) < 0) {
                    throw ValidationException::withMessages(['saldo' => 'Saldo tabungan tidak cukup: akan minus Rp '.number_format(-$saldo, 0, ',', '.')
                        .' pada '.Carbon::parse($tanggal)->translatedFormat('j F Y').'.']);
                }
            }

            return $hasil;
        });
    }
}
