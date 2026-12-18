<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Izin extends Model
{
    /** Kode sama dengan Absensi::STATUS. */
    public const JENIS = ['S' => 'Sakit', 'I' => 'Izin'];

    public const STATUS = ['menunggu' => 'Menunggu persetujuan', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'];

    /** Batas pengajuan: paling lama sekian hari ke belakang, dan paling panjang sekian hari. */
    public const MUNDUR = 7;

    public const LAMA = 14;

    protected $table = 'izin';

    protected $fillable = ['siswa_id', 'jenis', 'mulai', 'selesai', 'alasan', 'status', 'diajukan_oleh', 'diputus_oleh', 'diputus_at', 'catatan'];

    protected function casts(): array
    {
        return ['mulai' => 'date', 'selesai' => 'date', 'diputus_at' => 'datetime'];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputus_oleh');
    }

    /** Pengajuan yang menunggu, atau yang disetujui dan berlaku pada tanggal ini. */
    public function scopeTerkaitTanggal(Builder $query, string $tanggal): void
    {
        $query->where(fn ($q) => $q->where('status', 'menunggu')
            ->orWhere(fn ($q) => $q->where('status', 'disetujui')->where('mulai', '<=', $tanggal)->where('selesai', '>=', $tanggal)));
    }

    public function berlakuPada(string $tanggal): bool
    {
        return $this->mulai->toDateString() <= $tanggal && $this->selesai->toDateString() >= $tanggal;
    }

    public function rentang(): string
    {
        return $this->mulai->eq($this->selesai) ? $this->mulai->translatedFormat('d M Y')
            : $this->mulai->translatedFormat('d M Y').' s.d. '.$this->selesai->translatedFormat('d M Y');
    }
}
