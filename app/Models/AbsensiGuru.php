<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AbsensiGuru extends Model
{
    public const STATUS = Absensi::STATUS + ['D' => 'Dinas luar'];

    protected $table = 'absensi_guru';

    protected $fillable = ['guru_id', 'tanggal', 'status', 'keterangan', 'dicatat_oleh'];
}
