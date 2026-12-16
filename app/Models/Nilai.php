<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Nilai extends Model
{
    protected $table = 'nilai';

    protected $fillable = ['siswa_id', 'mapel_id', 'tahun_ajaran_id', 'semester', 'harian', 'sts', 'sas', 'capaian'];

    protected function casts(): array
    {
        return ['harian' => 'float', 'sts' => 'float', 'sas' => 'float'];
    }

    /** Nilai akhir berbobot, atau null selama ada komponen yang belum diisi. */
    protected function akhir(): Attribute
    {
        return Attribute::get(function (): ?int {
            $total = 0;
            foreach (config('sekolah.bobot') as $komponen => $bobot) {
                if ($this->$komponen === null) {
                    return null;
                }
                $total += $this->$komponen * $bobot;
            }

            return (int) round($total / 100);
        });
    }
}
