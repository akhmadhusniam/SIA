<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kokurikuler extends Model
{
    /** 8 dimensi profil lulusan (Permendikdasmen 10/2025). */
    public const DIMENSI = [
        'keimanan' => 'Keimanan dan ketakwaan kepada Tuhan YME',
        'kewargaan' => 'Kewargaan',
        'penalaran' => 'Penalaran kritis',
        'kreativitas' => 'Kreativitas',
        'kolaborasi' => 'Kolaborasi',
        'kemandirian' => 'Kemandirian',
        'kesehatan' => 'Kesehatan',
        'komunikasi' => 'Komunikasi',
    ];

    // shortcut: predikat perkembangan seperti P5, ganti jika dinas menetapkan format rapor kokurikuler yang lain.
    public const PREDIKAT = ['BB' => 'Belum berkembang', 'MB' => 'Mulai berkembang', 'BSH' => 'Berkembang sesuai harapan', 'SB' => 'Sangat berkembang'];

    protected $table = 'kokurikuler';

    protected $fillable = ['kelas_id', 'semester', 'judul', 'deskripsi', 'dimensi'];

    protected function casts(): array
    {
        return ['dimensi' => 'array'];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function nilai(): HasMany
    {
        return $this->hasMany(KokurikulerSiswa::class);
    }
}
