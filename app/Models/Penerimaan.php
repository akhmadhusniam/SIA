<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Penerimaan extends Model
{
    protected $table = 'penerimaan';

    protected $fillable = ['tanggal', 'sumber_dana', 'metode', 'uraian', 'jumlah', 'dicatat_oleh', 'dibatalkan_at', 'dibatalkan_oleh', 'alasan_batal'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'dibatalkan_at' => 'datetime'];
    }
}
