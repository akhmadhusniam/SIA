<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Tagihan extends Model
{
    private const SQL_TERBAYAR = '(select coalesce(sum(p.jumlah), 0) from pembayaran p where p.tagihan_id = tagihan.id and p.dibatalkan_at is null)';

    protected $table = 'tagihan';

    protected $fillable = ['siswa_id', 'jenis', 'periode', 'nominal', 'jatuh_tempo'];

    protected function casts(): array
    {
        return ['jatuh_tempo' => 'date', 'terbayar' => 'integer'];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class);
    }

    /** Menambahkan kolom `terbayar`, yang dibutuhkan atribut `sisa`. */
    public function scopeDenganTerbayar(Builder $query): void
    {
        $query->select('tagihan.*')->selectRaw(self::SQL_TERBAYAR.' as terbayar');
    }

    public function scopeBelumLunas(Builder $query): void
    {
        $query->whereRaw('tagihan.nominal > '.self::SQL_TERBAYAR);
    }

    public function scopeLunas(Builder $query): void
    {
        $query->whereRaw('tagihan.nominal <= '.self::SQL_TERBAYAR);
    }

    /** Total sisa tagihan dari query yang diberikan. */
    public static function totalSisa(Builder $query): int
    {
        return (int) $query->toBase()->selectRaw('coalesce(sum(tagihan.nominal - '.self::SQL_TERBAYAR.'), 0) as sisa')->value('sisa');
    }

    /**
     * Dipakai di dalam transaksi: mengunci baris supaya dua petugas tidak mencatat pelunasan yang sama.
     * Dua query, karena total terbayar harus dibaca setelah kunci didapat, bukan dari snapshot sebelumnya.
     */
    public static function kunci(int $id): self
    {
        self::whereKey($id)->lockForUpdate()->firstOrFail();

        return self::denganTerbayar()->whereKey($id)->firstOrFail();
    }

    protected function sisa(): Attribute
    {
        return Attribute::get(fn () => $this->nominal - $this->terbayar);
    }

    /** Tautan wa.me berisi pesan pengingat ke wali; null jika nomor wali tidak bisa dipakai. Butuh relasi siswa dan kolom terbayar. */
    public function tautanWhatsapp(): ?string
    {
        $nomor = $this->siswa->nomorWhatsapp();
        if (! $nomor) {
            return null;
        }
        $pesan = "Yth. Bapak/Ibu {$this->siswa->nama_wali},\n\nKami mengingatkan bahwa tagihan {$this->jenis} bulan "
            .Carbon::createFromFormat('!Y-m', $this->periode)->translatedFormat('F Y')." atas nama {$this->siswa->nama} sebesar Rp "
            .number_format($this->sisa, 0, ',', '.').', jatuh tempo '.$this->jatuh_tempo->translatedFormat('d F Y').', belum lunas. '
            ."Mohon abaikan pesan ini jika sudah membayar.\n\nTerima kasih.\n".config('sekolah.nama');

        return "https://wa.me/{$nomor}?text=".rawurlencode($pesan);
    }
}
