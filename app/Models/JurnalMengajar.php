<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class JurnalMengajar extends Model
{
    protected $table = 'jurnal_mengajar';

    protected $fillable = ['pengajaran_id', 'guru_id', 'tanggal', 'materi', 'catatan'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function pengajaran(): BelongsTo
    {
        return $this->belongsTo(Pengajaran::class);
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    /**
     * Per guru (kunci guru_id): pertemuan terjadwal pada hari efektif bulan itu sampai hari ini ('wajib'), dan yang sudah berjurnal ('terisi').
     * Mapel yang dua kali sehari di satu kelas dihitung satu pertemuan, sama seperti jurnalnya.
     * shortcut: memakai guru mapel saat ini; jika guru mapel berganti di tengah bulan, pertemuan sebelum pergantian ikut dihitung untuk guru baru.
     *
     * @return Collection<int, array{wajib: int, terisi: int}>
     */
    public static function keterisian(Carbon $awal): Collection
    {
        $hari = HariLibur::hariEfektif($awal->toDateString(), min($awal->copy()->endOfMonth(), today())->toDateString());
        $perHari = Jadwal::with('pengajaran')->whereRelation('pengajaran.kelas.tahunAjaran', 'aktif', true)->get()
            ->groupBy('hari')->map(fn ($j) => $j->pluck('pengajaran')->unique('id'));
        $wajib = $hari->flatMap(fn ($t) => ($perHari[Carbon::parse($t)->dayOfWeekIso] ?? collect())
            ->map(fn (Pengajaran $p) => [$p->guru_id, "{$p->id} {$t}"]));
        $terisi = self::whereIn('tanggal', $hari)->get(['pengajaran_id', 'tanggal'])
            ->map(fn (self $j) => "{$j->pengajaran_id} {$j->tanggal->toDateString()}")->flip();

        return $wajib->groupBy(0)->map(fn (Collection $baris) => [
            'wajib' => $baris->count(),
            'terisi' => $baris->filter(fn ($b) => isset($terisi[$b[1]]))->count(),
        ]);
    }
}
