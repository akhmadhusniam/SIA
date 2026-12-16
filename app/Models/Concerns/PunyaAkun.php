<?php

namespace App\Models\Concerns;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Untuk guru dan siswa: akun login mengikuti nama, nomor induk, dan status aktif pemiliknya. */
trait PunyaAkun
{
    abstract public function atributAkun(): array;

    abstract public function roleAkun(): Role;

    public static function bootPunyaAkun(): void
    {
        static::updated(fn (self $model) => $model->user?->update($model->atributAkun()));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Membuat akun atau mereset password. Password acak hanya dikembalikan sekali di sini. */
    public function terbitkanAkun(): string
    {
        $password = Str::password(8, symbols: false);
        $data = [...$this->atributAkun(), 'password' => $password, 'harus_ganti_password' => true];

        DB::transaction(function () use ($data) {
            if ($this->user) {
                $this->user->update($data);
            } else {
                $this->user()->associate(User::create([...$data, 'role' => $this->roleAkun()]))->save();
            }
        });

        return $password;
    }

    /** Gagal lewat foreign key jika sudah punya riwayat; transaksi membatalkan semuanya. */
    public function hapusBesertaAkun(): void
    {
        DB::transaction(function () {
            $user = $this->user;
            $this->delete();
            $user?->delete();
        });
    }
}
