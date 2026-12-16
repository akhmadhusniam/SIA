<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inventaris extends Model
{
    protected $table = 'inventaris';

    protected $fillable = ['kode', 'nama', 'lokasi', 'baik', 'rusak_ringan', 'rusak_berat', 'tahun_perolehan', 'sumber_dana'];
}
