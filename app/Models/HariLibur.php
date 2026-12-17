<?php

namespace App\Models;

use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class HariLibur extends Model
{
    protected $table = 'hari_libur';

    protected $fillable = ['mulai', 'selesai', 'keterangan'];

    protected function casts(): array
    {
        return ['mulai' => 'date', 'selesai' => 'date'];
    }

    /** Libur yang mencakup tanggal (Y-m-d) ini, jika ada. */
    public static function pada(string $tanggal): ?self
    {
        return self::where('mulai', '<=', $tanggal)->where('selesai', '>=', $tanggal)->orderBy('mulai')->first();
    }

    /** @return Collection<int, string> Tanggal (Y-m-d) Senin-Sabtu dalam rentang yang tidak jatuh pada hari libur. */
    public static function hariEfektif(string $mulai, string $selesai): Collection
    {
        $libur = self::where('mulai', '<=', $selesai)->where('selesai', '>=', $mulai)->get();

        return collect(CarbonPeriod::create($mulai, $selesai))
            ->filter(fn ($t) => isset(Jadwal::HARI[$t->dayOfWeekIso]) && ! $libur->contains(fn (self $l) => $t->between($l->mulai, $l->selesai)))
            ->map(fn ($t) => $t->toDateString())->values();
    }

    /** @return Collection<int, string> Hari efektif yang sudah lewat (sampai hari ini) tetapi tidak ada di daftar tanggal tercatat. */
    public static function belumDicatat(Collection $efektif, Collection $tercatat): Collection
    {
        return $efektif->filter(fn ($t) => $t <= today()->toDateString())->diff($tercatat)->values();
    }
}
