<?php

namespace App\Support;

/** Tautan wa.me: WhatsApp terbuka dengan pesan yang sudah terisi, dan baru terkirim setelah pengguna menekan kirim. */
class WhatsApp
{
    /** Nomor HP Indonesia dalam format wa.me (628...), atau null jika bukan nomor HP. */
    public static function nomor(?string $telepon): ?string
    {
        $n = preg_replace('/\D/', '', (string) $telepon);
        $n = match (true) {
            str_starts_with($n, '62') => $n,
            str_starts_with($n, '0') => '62'.substr($n, 1),
            str_starts_with($n, '8') => '62'.$n,
            default => '',
        };

        return preg_match('/^628\d{7,11}$/', $n) ? $n : null;
    }

    /** Tautan berisi pesan dengan penutup nama sekolah, atau nama pengirim lain; null jika nomor tidak bisa dipakai. */
    public static function tautan(?string $telepon, string $pesan, ?string $penutup = null): ?string
    {
        $nomor = self::nomor($telepon);

        return $nomor ? "https://wa.me/{$nomor}?text=".rawurlencode($pesan."\n\nTerima kasih.\n".($penutup ?? config('sekolah.nama'))) : null;
    }
}
