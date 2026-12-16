<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class TahunAjaran extends Model
{
    protected $table = 'tahun_ajaran';

    protected $fillable = ['tahun_mulai', 'semester_aktif', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    protected function nama(): Attribute
    {
        return Attribute::get(fn () => $this->tahun_mulai.'/'.($this->tahun_mulai + 1));
    }

    public static function aktif(): ?self
    {
        return self::where('aktif', true)->first();
    }

    public function aktifkan(int $semester): void
    {
        DB::transaction(function () use ($semester) {
            self::where('aktif', true)->update(['aktif' => false]);
            self::whereKey($this->id)->update(['aktif' => true, 'semester_aktif' => $semester]);
        });
    }

    /** @return array{string, string} Semester 1: Juli-Desember, semester 2: Januari-Juni. */
    public function rentang(int $semester): array
    {
        $tahun = $this->tahun_mulai;

        return $semester === 1 ? ["$tahun-07-01", "$tahun-12-31"] : [($tahun + 1).'-01-01', ($tahun + 1).'-06-30'];
    }
}
