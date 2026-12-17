<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KokurikulerSiswa extends Model
{
    protected $table = 'kokurikuler_siswa';

    protected $fillable = ['kokurikuler_id', 'siswa_id', 'capaian', 'catatan'];

    protected function casts(): array
    {
        return ['capaian' => 'array'];
    }
}
