<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Kepsek = 'kepsek';
    case Guru = 'guru';
    case Siswa = 'siswa';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin/Tata Usaha',
            self::Kepsek => 'Kepala Sekolah',
            self::Guru => 'Guru',
            self::Siswa => 'Siswa/Orang Tua',
        };
    }
}
