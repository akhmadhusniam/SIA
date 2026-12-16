<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Jadwal extends Model
{
    public const HARI = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    protected $table = 'jadwal';

    protected $fillable = ['pengajaran_id', 'hari', 'mulai', 'selesai'];

    public function pengajaran(): BelongsTo
    {
        return $this->belongsTo(Pengajaran::class);
    }

    public function jam(): string
    {
        return substr($this->mulai, 0, 5).'-'.substr($this->selesai, 0, 5);
    }

    /**
     * Dipanggil di dalam transaksi setelah jadwal atau guru mapel berubah; exception membatalkan perubahan.
     * Bentrok berarti jam bertumpuk pada hari yang sama, untuk kelas yang sama atau guru yang sama.
     */
    public static function pastikanTidakBentrok(Kelas $kelas): void
    {
        $bentrok = DB::table('jadwal as a')
            ->join('pengajaran as pa', 'pa.id', '=', 'a.pengajaran_id')
            ->join('jadwal as b', fn ($j) => $j->on('b.hari', '=', 'a.hari')->on('b.id', '<>', 'a.id')
                ->on('b.mulai', '<', 'a.selesai')->on('b.selesai', '>', 'a.mulai'))
            ->join('pengajaran as pb', 'pb.id', '=', 'b.pengajaran_id')
            ->join('kelas as kb', 'kb.id', '=', 'pb.kelas_id')
            ->join('mapel as mb', 'mb.id', '=', 'pb.mapel_id')
            ->join('guru as gb', 'gb.id', '=', 'pb.guru_id')
            ->where('pa.kelas_id', $kelas->id)
            ->where('kb.tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->where(fn ($q) => $q->whereColumn('pa.kelas_id', 'pb.kelas_id')->orWhereColumn('pa.guru_id', 'pb.guru_id'))
            ->orderByDesc('a.id')
            ->first(['a.hari', 'b.mulai', 'b.selesai', 'kb.id as kelas_id', 'kb.nama as kelas', 'mb.nama as mapel', 'gb.nama as guru']);

        if ($bentrok) {
            $siapa = $bentrok->kelas_id === $kelas->id ? "kelas {$bentrok->kelas}" : $bentrok->guru;
            throw ValidationException::withMessages(['mulai' => sprintf(
                'Jadwal bentrok: %s sudah terisi %s di kelas %s, %s %s-%s.', $siapa, $bentrok->mapel, $bentrok->kelas,
                self::HARI[$bentrok->hari], substr($bentrok->mulai, 0, 5), substr($bentrok->selesai, 0, 5),
            )]);
        }
    }
}
