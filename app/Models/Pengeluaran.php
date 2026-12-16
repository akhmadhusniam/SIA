<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengeluaran extends Model
{
    public const KATEGORI = ['Honor', 'ATK', 'Listrik, air, internet', 'Pemeliharaan', 'Kegiatan siswa', 'Buku dan alat belajar', 'Lainnya'];

    public const SUMBER_DANA = ['BOS', 'SPP/Komite', 'Lainnya'];

    protected $table = 'pengeluaran';

    protected $fillable = [
        'tanggal', 'kategori', 'sumber_dana', 'metode', 'uraian', 'penerima', 'jumlah', 'dicatat_oleh', 'dibatalkan_at', 'dibatalkan_oleh', 'alasan_batal',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'dibatalkan_at' => 'datetime'];
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}
