<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kelas extends Model
{
    protected $table = 'kelas';

    protected $fillable = ['tahun_ajaran_id', 'nama', 'tingkat', 'wali_guru_id', 'rapor_terbit_1', 'rapor_terbit_2'];

    protected function casts(): array
    {
        return ['rapor_terbit_1' => 'datetime', 'rapor_terbit_2' => 'datetime'];
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function wali(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'wali_guru_id');
    }

    public function siswa(): BelongsToMany
    {
        return $this->belongsToMany(Siswa::class, 'kelas_siswa')->orderBy('siswa.nama');
    }

    public function pengajaran(): HasMany
    {
        return $this->hasMany(Pengajaran::class);
    }

    public function raporTerbit(int $semester): bool
    {
        return $this->{"rapor_terbit_{$semester}"} !== null;
    }

    public function diajarOleh(?Guru $guru): bool
    {
        return $guru && ($this->wali_guru_id === $guru->id || $this->pengajaran()->where('guru_id', $guru->id)->exists());
    }

    /** Kelas yang boleh dilihat user; guru hanya kelas yang diajar pada tahun ajaran aktif. */
    public function scopeUntuk(Builder $query, User $user): void
    {
        $query->with('tahunAjaran')->orderByDesc('tahun_ajaran_id')->orderBy('nama');

        if (! $user->lihatSemua()) {
            $guruId = $user->guru?->id;
            $query->whereRelation('tahunAjaran', 'aktif', true)
                ->where(fn ($q) => $q->where('wali_guru_id', $guruId)->orWhereRelation('pengajaran', 'guru_id', $guruId));
        }
    }
}
