<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory;

    protected $fillable = ['name', 'username', 'password', 'role', 'aktif', 'harus_ganti_password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
            'aktif' => 'boolean',
            'harus_ganti_password' => 'boolean',
        ];
    }

    public function guru(): HasOne
    {
        return $this->hasOne(Guru::class);
    }

    public function siswa(): HasOne
    {
        return $this->hasOne(Siswa::class);
    }

    /** Admin dan kepala sekolah boleh melihat seluruh data sekolah. */
    public function lihatSemua(): bool
    {
        return in_array($this->role, [Role::Admin, Role::Kepsek], true);
    }
}
