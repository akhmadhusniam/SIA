<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogKeuangan extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'log_keuangan';

    protected $fillable = ['user_id', 'aksi', 'uraian', 'jumlah'];

    /** Dipanggil di dalam transaksi perubahannya, supaya log ikut batal jika perubahannya gagal. */
    public static function catat(string $aksi, string $uraian, ?int $jumlah = null): void
    {
        self::create(['user_id' => auth()->id(), 'aksi' => $aksi, 'uraian' => $uraian, 'jumlah' => $jumlah]);
    }
}
