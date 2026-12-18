<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengeluaran extends Model
{
    public const KATEGORI = ['Honor', 'ATK', 'Listrik, air, internet', 'Pemeliharaan', 'Kegiatan siswa', 'Buku dan alat belajar', 'Lainnya'];

    public const SUMBER_DANA = ['BOS', 'SPP/Komite', 'Lainnya'];

    /** Komponen penggunaan dana BOSP reguler untuk SD menurut juknis; dua komponen khusus SMK tidak dipakai. */
    public const KOMPONEN_BOS = [
        'Penerimaan peserta didik baru', 'Pengembangan perpustakaan', 'Kegiatan pembelajaran dan ekstrakurikuler',
        'Asesmen dan evaluasi pembelajaran', 'Administrasi kegiatan sekolah', 'Pengembangan profesi guru dan tenaga kependidikan',
        'Langganan daya dan jasa', 'Pemeliharaan sarana dan prasarana', 'Penyediaan alat multimedia pembelajaran', 'Pembayaran honor',
    ];

    protected $table = 'pengeluaran';

    protected $fillable = [
        'tanggal', 'kategori', 'komponen_bos', 'sumber_dana', 'metode', 'uraian', 'penerima', 'jumlah', 'dicatat_oleh', 'dibatalkan_at', 'dibatalkan_oleh', 'alasan_batal',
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
