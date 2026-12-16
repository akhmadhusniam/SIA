<?php

return [
    'nama' => env('SEKOLAH_NAMA', 'Nama Sekolah'),
    'kode' => env('SEKOLAH_KODE', 'SD'),
    'alamat' => env('SEKOLAH_ALAMAT', ''),
    'kota' => env('SEKOLAH_KOTA', ''),
    'telepon' => env('SEKOLAH_TELEPON', ''),
    'kepala' => env('SEKOLAH_KEPALA', ''),
    'kepala_nip' => env('SEKOLAH_KEPALA_NIP', '-'),

    // Diisi lewat web (tabel pengaturan): path logo, dan id tahun ajaran yang menerima pendaftaran.
    'logo' => null,
    'ppdb' => null,

    'mysqldump' => env('MYSQLDUMP_PATH', 'mysqldump'),

    // Bobot nilai akhir rapor dalam persen; jumlahnya harus 100.
    'bobot' => ['harian' => 50, 'sts' => 25, 'sas' => 25],
];
