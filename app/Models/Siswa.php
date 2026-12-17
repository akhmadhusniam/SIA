<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\PunyaAkun;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Siswa extends Model
{
    use HasFactory, PunyaAkun;

    /** Pilihan agama mengikuti Dapodik. */
    public const AGAMA = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Khonghucu', 'Kepercayaan terhadap Tuhan YME'];

    public const STATUS = ['aktif' => 'Aktif', 'lulus' => 'Lulus', 'pindah' => 'Pindah', 'keluar' => 'Keluar'];

    protected $table = 'siswa';

    protected $fillable = [
        'nis', 'nisn', 'nama', 'jenis_kelamin', 'agama', 'tempat_lahir', 'tanggal_lahir',
        'alamat', 'nama_ayah', 'pekerjaan_ayah', 'nama_ibu', 'pekerjaan_ibu', 'nama_wali', 'telepon_wali', 'status',
    ];

    protected function casts(): array
    {
        return ['tanggal_lahir' => 'date'];
    }

    public function atributAkun(): array
    {
        return ['name' => $this->nama, 'username' => $this->nis, 'aktif' => $this->status === 'aktif'];
    }

    public function roleAkun(): Role
    {
        return Role::Siswa;
    }

    public function kelas(): BelongsToMany
    {
        return $this->belongsToMany(Kelas::class, 'kelas_siswa');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class);
    }

    public function nilai(): HasMany
    {
        return $this->hasMany(Nilai::class);
    }

    public function tagihan(): HasMany
    {
        return $this->hasMany(Tagihan::class);
    }

    public function scopeCari(Builder $query, ?string $q): void
    {
        $query->when($q, fn ($w) => $w->where(fn ($x) => $x->where('nama', 'like', "%{$q}%")->orWhere('nis', 'like', "{$q}%")));
    }

    public function kelasPada(TahunAjaran $tahun): ?Kelas
    {
        return $this->kelas()->where('kelas.tahun_ajaran_id', $tahun->id)->first();
    }

    /** Telepon wali dalam format wa.me (628...), atau null jika bukan nomor HP Indonesia. */
    public function nomorWhatsapp(): ?string
    {
        $n = preg_replace('/\D/', '', (string) $this->telepon_wali);
        $n = match (true) {
            str_starts_with($n, '62') => $n,
            str_starts_with($n, '0') => '62'.substr($n, 1),
            str_starts_with($n, '8') => '62'.$n,
            default => '',
        };

        return preg_match('/^628\d{7,11}$/', $n) ? $n : null;
    }

    /** Tautan wa.me ke wali berisi pesan yang sudah terisi; null jika nomor wali tidak bisa dipakai. */
    public function tautanWhatsapp(string $pesan): ?string
    {
        $nomor = $this->nomorWhatsapp();

        return $nomor ? "https://wa.me/{$nomor}?text=".rawurlencode($pesan."\n\nTerima kasih.\n".config('sekolah.nama')) : null;
    }
}
