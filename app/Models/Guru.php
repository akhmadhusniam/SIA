<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\PunyaAkun;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guru extends Model
{
    use HasFactory, PunyaAkun;

    protected $table = 'guru';

    protected $fillable = ['nip', 'nama', 'jenis_kelamin', 'telepon', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(AbsensiGuru::class);
    }

    public function atributAkun(): array
    {
        // Guru honorer tanpa NIP memakai "guru<id>".
        return ['name' => $this->nama, 'username' => $this->nip ?? "guru{$this->id}", 'aktif' => $this->aktif];
    }

    public function roleAkun(): Role
    {
        return Role::Guru;
    }
}
