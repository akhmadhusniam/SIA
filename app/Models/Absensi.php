<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    public const STATUS = ['H' => 'Hadir', 'S' => 'Sakit', 'I' => 'Izin', 'A' => 'Alpa'];

    /** Siswa yang alpa sebanyak ini atau lebih dalam RENTANG_ALPA hari terakhir ditandai di Beranda. */
    public const BATAS_ALPA = 3;

    public const RENTANG_ALPA = 30;

    protected $table = 'absensi';

    protected $fillable = ['siswa_id', 'tanggal', 'status', 'keterangan', 'dicatat_oleh'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    /** Pesan ke wali tentang siswa yang sering alpa; $siswa dari scope Siswa::seringAlpa (punya alpa dan alpa_terakhir). */
    public static function tautanSeringAlpa(Siswa $siswa, Kelas $kelas): ?string
    {
        return $siswa->tautanWhatsapp("Yth. Bapak/Ibu {$siswa->nama_wali},\n\nKami memberitahukan bahwa ananda {$siswa->nama} (kelas {$kelas->nama}) tercatat tidak hadir tanpa keterangan sebanyak {$siswa->alpa} hari dalam "
            .self::RENTANG_ALPA.' hari terakhir, terakhir pada '.\Illuminate\Support\Carbon::parse($siswa->alpa_terakhir)->translatedFormat('l, d F Y').'. Mohon perhatian Bapak/Ibu, dan kami tunggu kabarnya.');
    }

    /** Kabar ke wali lewat WhatsApp bahwa siswa alpa pada tanggal ini. */
    public function tautanWhatsapp(Siswa $siswa, Kelas $kelas): ?string
    {
        return $siswa->tautanWhatsapp("Yth. Bapak/Ibu {$siswa->nama_wali},\n\nKami memberitahukan bahwa ananda {$siswa->nama} (kelas {$kelas->nama}) tidak hadir di sekolah tanpa keterangan pada hari "
            .$this->tanggal->translatedFormat('l, d F Y').'. Mohon sampaikan alasan ketidakhadirannya kepada wali kelas.');
    }
}
