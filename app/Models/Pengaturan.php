<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Identitas sekolah yang diisi lewat web; menimpa nilai bawaan di config/sekolah.php. */
class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $primaryKey = 'kunci';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['kunci', 'nilai'];
}
