<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PindahKas extends Model
{
    public const ARAH = ['setor' => 'Setor ke bank', 'tarik' => 'Tarik dari bank'];

    protected $table = 'pindah_kas';

    protected $fillable = ['tanggal', 'arah', 'sumber_dana', 'jumlah', 'keterangan', 'dicatat_oleh', 'dibatalkan_at', 'dibatalkan_oleh', 'alasan_batal'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'dibatalkan_at' => 'datetime'];
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}
