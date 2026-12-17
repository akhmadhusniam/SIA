<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class Surat extends Model
{
    private const ROMAWI = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    protected $table = 'surat';

    protected $fillable = ['arah', 'tahun', 'nomor_agenda', 'nomor_surat', 'tanggal', 'pihak', 'perihal', 'keperluan', 'siswa_id', 'jenis', 'berkas'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    /** Memberi nomor agenda berikutnya per arah per tahun; surat keluar juga mendapat nomor surat otomatis. */
    public static function catat(array $data): self
    {
        return DB::transaction(function () use ($data) {
            $tanggal = Carbon::parse($data['tanggal']);
            $nomor = 1 + (int) self::where('arah', $data['arah'])->where('tahun', $tanggal->year)->lockForUpdate()->max('nomor_agenda');

            return self::create([
                ...$data,
                'tahun' => $tanggal->year,
                'nomor_agenda' => $nomor,
                'nomor_surat' => $data['arah'] === 'masuk'
                    ? $data['nomor_surat']
                    : sprintf('%03d/%s/%s/%d', $nomor, config('sekolah.kode'), self::ROMAWI[$tanggal->month], $tanggal->year),
            ]);
        }, 3);
    }
}
