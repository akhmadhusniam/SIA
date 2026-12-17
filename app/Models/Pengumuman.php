<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengumuman extends Model
{
    /** Jumlah pengumuman yang tampil di Beranda. */
    public const DI_BERANDA = 5;

    protected $table = 'pengumuman';

    protected $fillable = ['judul', 'isi'];
}
