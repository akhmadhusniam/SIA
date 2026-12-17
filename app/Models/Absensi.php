<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    public const STATUS = ['H' => 'Hadir', 'S' => 'Sakit', 'I' => 'Izin', 'A' => 'Alpa'];

    protected $table = 'absensi';

    protected $fillable = ['siswa_id', 'tanggal', 'status', 'keterangan', 'dicatat_oleh'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    /** Kabar ke wali lewat WhatsApp bahwa siswa alpa pada tanggal ini. */
    public function tautanWhatsapp(Siswa $siswa, Kelas $kelas): ?string
    {
        return $siswa->tautanWhatsapp("Yth. Bapak/Ibu {$siswa->nama_wali},\n\nKami memberitahukan bahwa ananda {$siswa->nama} (kelas {$kelas->nama}) tidak hadir di sekolah tanpa keterangan pada hari "
            .$this->tanggal->translatedFormat('l, d F Y').'. Mohon sampaikan alasan ketidakhadirannya kepada wali kelas.');
    }
}
