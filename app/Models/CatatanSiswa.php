<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatatanSiswa extends Model
{
    public const JENIS = ['prestasi' => 'Prestasi', 'pelanggaran' => 'Pelanggaran'];

    public const TINGKAT = ['Sekolah', 'Kecamatan', 'Kabupaten/Kota', 'Provinsi', 'Nasional', 'Internasional'];

    protected $table = 'catatan_siswa';

    protected $fillable = ['siswa_id', 'kelas_id', 'tanggal', 'jenis', 'uraian', 'tingkat', 'tindak_lanjut', 'dicatat_oleh'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}
