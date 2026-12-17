<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HariLibur extends Model
{
    protected $table = 'hari_libur';

    protected $fillable = ['mulai', 'selesai', 'keterangan'];

    protected function casts(): array
    {
        return ['mulai' => 'date', 'selesai' => 'date'];
    }

    /** Libur yang mencakup tanggal (Y-m-d) ini, jika ada. */
    public static function pada(string $tanggal): ?self
    {
        return self::where('mulai', '<=', $tanggal)->where('selesai', '>=', $tanggal)->orderBy('mulai')->first();
    }
}
