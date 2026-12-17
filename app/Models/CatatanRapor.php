<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatatanRapor extends Model
{
    protected $table = 'catatan_rapor';

    protected $fillable = ['siswa_id', 'tahun_ajaran_id', 'semester', 'catatan', 'ekstrakurikuler', 'naik'];

    protected function casts(): array
    {
        return ['naik' => 'boolean'];
    }
}
