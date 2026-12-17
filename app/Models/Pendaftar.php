<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pendaftar extends Model
{
    public const STATUS = ['baru' => 'Menunggu keputusan', 'diterima' => 'Diterima', 'ditolak' => 'Tidak diterima'];

    /** Kolom berkas => label. Isinya path di disk privat. */
    public const BERKAS = ['akta' => 'Akta kelahiran', 'kk' => 'Kartu keluarga'];

    protected $table = 'pendaftar';

    protected $fillable = [
        'tahun_ajaran_id', 'nama', 'nisn', 'jenis_kelamin', 'agama', 'tempat_lahir', 'tanggal_lahir', 'alamat',
        'asal_sekolah', 'nama_ayah', 'pekerjaan_ayah', 'nama_ibu', 'pekerjaan_ibu', 'nama_wali', 'telepon_wali', 'akta', 'kk', 'status', 'siswa_id',
    ];

    protected function casts(): array
    {
        return ['tanggal_lahir' => 'date'];
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    protected function nomor(): Attribute
    {
        return Attribute::get(fn () => sprintf('PPDB-%04d', $this->id));
    }

    /** Tahun ajaran yang sedang menerima pendaftaran, atau null jika ditutup. */
    public static function tahunDibuka(): ?TahunAjaran
    {
        return config('sekolah.ppdb') ? TahunAjaran::find(config('sekolah.ppdb')) : null;
    }
}
