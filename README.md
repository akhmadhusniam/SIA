# SIMS: Sistem Informasi Administrasi Sekolah (SD)

Laravel 12, Blade, MariaDB. Modul: data master, jadwal, absensi siswa dan guru, nilai dan rapor, SPP dan surat tunggakan, pengeluaran, buku kas, PPDB, surat, inventaris, pengumuman.

## Menjalankan (XAMPP)

1. Nyalakan Apache dan MySQL, lalu buat database `sia` dan `sia_test`.
2. `composer install`, salin `.env.example` ke `.env`, lalu `php artisan key:generate`.
3. Sesuaikan `MYSQLDUMP_PATH` di `.env` jika XAMPP tidak di `C:/xampp`. Identitas sekolah diisi lewat menu Pengaturan.
4. `php artisan migrate --seed`. Data demo hanya dibuat jika `APP_ENV=local`; password admin tampil di terminal.
5. Buka http://localhost/SIA

Tes: `php artisan test` (memakai database `sia_test`, yang dikosongkan setiap kali).

### Memasang lewat `database/sia.sql`

Pengganti langkah 4, jika ingin langsung memakai data contoh (150 siswa beserta absensi, nilai, tagihan, jadwal, buku kas, inventaris, pendaftar PPDB, kokurikuler, pengumuman, hari libur, dan jurnal mengajar):

1. Di phpMyAdmin, buka tab Import, pilih `database/sia.sql`, lalu jalankan. Atau di Command Prompt, dari folder proyek:

       C:\xampp\mysql\bin\mysql.exe -u root < database\sia.sql

2. `php artisan migrate`, untuk menambahkan tabel yang lebih baru dari berkas SQL. Jangan memakai `--seed`, karena datanya sudah ada.
3. Masuk sebagai `admin` dengan password `password`, lalu ganti passwordnya. Akun contoh lain (`kepsek`, `1001`, `1002`, `26101`) memakai password yang sama.

Database `sia` dibuat otomatis jika belum ada. Jika tabelnya sudah ada, impor berhenti dengan galat dan data lama tidak ditimpa.

Sudah memasang versi sebelumnya? `php artisan db:seed --class=ModulDemoSeeder` mengisi data contoh modul yang masih kosong; modul yang sudah berisi dilewati.

## Hak akses

| Peran | Akses |
|---|---|
| Admin/TU | Semua data dan akun |
| Kepala sekolah | Melihat semua laporan, tanpa mengubah |
| Guru | Absensi dan nilai kelas yang diajar di tahun ajaran aktif; jurnal mengajar miliknya sendiri; nilai hanya semester aktif selama rapor belum terbit; melihat dan menerbitkan rapor hanya untuk wali kelas |
| Siswa/orang tua | Rapor yang sudah terbit, absensi, tagihan, dan kuitansi milik sendiri |

Aturan per kelas dan per siswa ada di `app/Providers/AppServiceProvider.php`; aturan per menu di `routes/web.php`.

## Cadangan dan pemulihan

Menu Pengaturan > Buat dan unduh cadangan, atau `php artisan sims:cadangkan`. Hasilnya di `storage/app/private/cadangan` (14 berkas terakhir).
Salin ke luar komputer ini, karena berkas di disk yang sama ikut hilang jika disk rusak.

Cadangan otomatis setiap hari pukul 12.00 (jalankan sekali di Command Prompt):

    schtasks /Create /SC DAILY /ST 12:00 /TN "Cadangan SIMS" /TR "C:\xampp\php\php.exe C:\xampp\htdocs\SIA\artisan sims:cadangkan"

Memulihkan (**menimpa data sekarang**): ekstrak zip, impor `database.sql` ke database `sia` lewat phpMyAdmin, lalu salin folder `surat`, `logo`, `ppdb`, dan `izin` ke `storage/app/private`.

## PPDB

Tambahkan tahun ajaran baru (tidak perlu diaktifkan), lalu buka pendaftaran di menu PPDB. Orang tua mengisi formulir di `/ppdb/daftar` tanpa login; agama dan nama ibu kandung wajib diisi.
Pendaftar yang diterima diberi NIS saat daftar ulang dan menjadi siswa. Lakukan daftar ulang setelah tahun ajaran lama selesai,
karena siswa baru langsung dihitung sebagai siswa aktif.

Akta dan kartu keluarga disimpan di `storage/app/private/ppdb` dan ikut terhapus saat pendaftarnya dihapus.

## Tunggakan dan pengumuman

Tagihan > Cetak surat tunggakan membuat satu surat per siswa untuk tagihan yang lewat jatuh tempo, mengikuti saringan kelas dan nama.
Surat ini tidak dicatat di agenda surat keluar dan tidak bernomor.

Di daftar tagihan, admin bisa menekan "Ingatkan via WA" pada tagihan yang belum lunas. WhatsApp (aplikasi atau WhatsApp Web) terbuka dengan pesan pengingat
yang sudah terisi ke nomor telepon wali; pesan baru terkirim setelah petugas menekan kirim. Tombol tidak muncul jika telepon wali kosong atau bukan nomor HP.
Untuk siswa yang punya lebih dari satu tagihan belum lunas, buka profilnya (nama siswa di daftar tagihan bisa diklik) lalu tekan
"Ingatkan semua tagihan via WA": satu pesan berisi semua tagihan beserta totalnya.
Dengan cara yang sama, di halaman absensi harian siswa yang tersimpan Alpa diberi tombol "Kabari wali via WA" untuk guru dan admin yang mengisi absensi.
Siswa yang alpa 3 kali atau lebih dalam 30 hari terakhir ditandai di Beranda: admin dan kepala sekolah melihatnya di "Perlu perhatian", dan wali kelas
melihat siswa perwaliannya beserta tombol "Hubungi wali via WA". Batasnya diatur di `Absensi::BATAS_ALPA` dan `Absensi::RENTANG_ALPA`.

Orang tua mengajukan izin atau sakit dari Beranda akun siswa: jenis, rentang tanggal (paling lama 7 hari ke belakang dan 14 hari per pengajuan), dan alasan, serta surat dokter atau bukti lain jika ada
(PDF/JPG/PNG, maksimal 5 MB, disimpan di `storage/app/private/izin` dan hanya bisa dibuka orang tua itu, wali kelas, admin, dan kepala sekolah).
Pengajuan yang belum diputuskan bisa dibatalkan orang tua. Setelah mengajukan, orang tua bisa menekan "Kabari wali kelas via WA" untuk mengirim
pesan berisi rincian izinnya ke nomor wali kelas (tombol tidak muncul jika telepon wali kelas kosong atau bukan nomor HP). Wali kelas melihatnya di Beranda, lalu menyetujui atau menolaknya, dengan catatan opsional,
di halaman Absensi kelas itu; admin juga bisa, dan pengajuan yang menunggu tampil di "Perlu perhatian" Beranda admin dan kepala sekolah. Jika disetujui, absensi Alpa pada rentang itu berubah menjadi Sakit/Izin, dan tanggal yang belum diabsen
langsung terisi Sakit/Izin di formulir absensi sampai guru menyimpannya. Absensi Hadir tidak diubah. Batasnya diatur di `Izin::MUNDUR` dan `Izin::LAMA`.

Pengumuman ditulis admin di menu Pengumuman. Lima yang terbaru tampil di Beranda semua pengguna.

Beranda akun siswa/orang tua dibuka dengan ringkasan: kehadiran anak hari ini, jumlah tagihan yang belum lunas beserta berapa yang lewat jatuh tempo,
dan tautan ke rapor terbaru yang sudah terbit.

## Jurnal mengajar

Guru mencatat materi yang diajarkan di Akademik > Jurnal Mengajar: satu jurnal untuk satu mata pelajaran di satu kelas per hari, dengan catatan opsional.
Jadwal mengajar di Beranda guru menandai jam yang jurnalnya sudah terisi dan bertautan langsung ke formulirnya. Admin dan kepala sekolah melihat
jurnal semua guru, menyaringnya per guru, kelas, dan bulan, lalu mengekspornya ke Excel, tetapi tidak mengubahnya.
Di atas daftarnya ada rekap keterisian per guru: pertemuan terjadwal pada hari efektif bulan itu sampai hari ini, yang sudah berjurnal, dan persentasenya.

## Hari libur

Admin mencatat libur nasional, libur semester, dan libur sekolah lain di Akademik > Hari Libur, sebagai rentang tanggal. Pada hari libur, Beranda tidak
mengingatkan absensi siswa dan guru yang belum diisi, dan halaman absensi memberi tahu bahwa tanggal itu libur. Absensi tetap bisa diisi jika perlu.
Hari Minggu tidak perlu dicatat: Beranda memang tidak mengingatkan absensi pada hari Minggu.

Rekap absensi bulanan siswa dan guru menampilkan jumlah hari efektif (Senin-Sabtu di luar hari libur) serta tanggal hari efektif yang belum ada
absensinya sama sekali, masing-masing bertautan ke halaman pengisiannya.
Ekspor Excel rekap absensi siswa menyertakan kolom hari efektif.

Di rekap absensi siswa, "Cetak daftar hadir" membuat daftar hadir bulanan satu kelas di A4 mendatar: satu kolom per tanggal (tanda ✓ untuk hadir,
S/I/A untuk lainnya), hari Minggu dan hari libur berarsir, jumlah per siswa, serta tanda tangan kepala sekolah dan wali kelas. Satu kelas sampai 28 siswa
muat di satu halaman. Untuk bulan yang belum berjalan, lembar ini tercetak kosong dan bisa diisi tangan.

## Profil siswa

Admin dan kepala sekolah bisa mencari siswa dan guru dari kotak cari di menu samping (tekan / untuk langsung mengetik), menurut nama, NIS, atau NIP.
Jika hasilnya hanya satu, profilnya langsung terbuka.

Di menu Siswa, nama siswa membuka profilnya: identitas, orang tua dan tombol WhatsApp ke wali, kelas di tahun ajaran aktif, absensi semester berjalan,
dan tagihan yang belum lunas. Surat keterangan, surat pindah, akun, dan hapus siswa ada di halaman ini. Bisa dibuka admin dan kepala sekolah;
kepala sekolah hanya melihat.

Di menu Guru, nama guru membuka profilnya: kelas perwalian dan mata pelajaran yang diajar tahun ini beserta jam per minggu, kehadiran dan
keterisian jurnal bulan ini, serta tombol WhatsApp ke nomornya. Akun dan hapus guru ada di halaman ini.

## Tabungan siswa

Keuangan > Tabungan Siswa mencatat setoran dan penarikan tabungan per siswa. Uang tabungan adalah titipan siswa, jadi dicatat terpisah dari
Buku Kas dan tidak ikut saldo dana sekolah; simpan uangnya terpisah juga. Seperti transaksi kas, catatan tidak dihapus tetapi dibatalkan dengan alasan,
dan penarikan atau pembatalan yang membuat saldo minus pada tanggal mana pun ditolak. Hanya admin yang mencatat; kepala sekolah melihat,
dan orang tua melihat saldo serta 10 transaksi terakhir di Beranda. Siswa yang sudah lulus atau pindah tetap tampil di daftar selama saldonya
belum diambil, dan hanya bisa menarik. Semua transaksi tabungan ikut tercatat di Log Aktivitas.
Untuk setoran yang dikumpulkan per kelas, saring daftar tabungan menurut kelas lalu tekan "Setoran sekelas": isi jumlah tiap siswa dalam satu tabel
(yang tidak menabung dikosongkan) dan simpan sekaligus. Halaman itu memperingatkan jika kelas tersebut sudah punya setoran pada tanggal yang sama.

## Prestasi dan pelanggaran

Akademik > Catatan Siswa mencatat prestasi (beserta tingkatnya, dari sekolah sampai internasional) dan pelanggaran (beserta tindak lanjut) per kelas.
Yang bisa mencatat sama dengan yang bisa mengisi absensi: guru yang mengajar di kelas itu pada tahun ajaran aktif, dan admin. Kepala sekolah hanya melihat.
Catatan hanya bisa dihapus oleh yang mencatatnya selama tahun ajarannya aktif, atau oleh admin. Semua catatan tampil di profil siswa;
buku induk dan Beranda orang tua hanya memuat prestasi.

## Kartu pelajar

Admin mencetak kartu pelajar dari halaman kelas ("Cetak kartu pelajar", semua siswa aktif di kelas itu) atau dari profil siswa ("Kartu pelajar").
Ukurannya 85,6 × 54 mm seperti KTP, 10 kartu per lembar A4. Cetak dengan skala 100%, tempel pas foto 2 × 3, lalu gunting mengikuti garis tepi.
Logo dan nama kepala sekolah diambil dari Pengaturan.

## Buku induk

Siswa > Buku induk menampilkan identitas, riwayat kelas dan keputusan kenaikan, nilai akhir dan ketidakhadiran per semester, serta keterangan
keluar (lulus atau pindah). Bisa dibuka admin dan kepala sekolah, lalu dicetak. Untuk siswa yang sudah keluar, pilih statusnya di saringan.

## Siswa pindah

Siswa > Surat pindah membuat surat keterangan pindah sekolah bernomor, tercatat di agenda surat keluar. Jika dicentang, status siswa sekaligus
menjadi Pindah dan akunnya nonaktif. Surat yang sudah dibuat dicetak ulang dari menu Surat.

Siswa pindahan dari sekolah lain: tambahkan siswanya, masukkan ke kelas, lalu Siswa > Surat pindah masuk. Surat menyebut sekolah asal dan kelasnya,
dan sekolah asal tercantum di buku induk.

## Buku kas

Saldo dihitung per sumber dana dan per tempat (kas tunai, Rekening BOS, Rekening Komite) dari pembayaran siswa, pengeluaran, dan penerimaan lain. Saat mulai
memakai, catat saldo awal tiap sumber dana sebagai penerimaan di menu Buku Kas, bertanggal hari pertama pencatatan: satu catatan untuk
uang tunai, satu untuk uang di bank.

Pengeluaran, pindah kas, dan pembatalan uang masuk ditolak jika membuat saldo minus, dihitung per sumber dana dan per tempat sejak tanggal
transaksinya. Jadi saldo awal harus dicatat sebelum pengeluaran pertama.

Uang yang disetor ke bank, ditarik dari bank, atau dipindah antar-rekening dicatat di Buku Kas > Setor, tarik, pindah, bukan sebagai
penerimaan atau pengeluaran. Pindah antar-rekening juga memindahkan saldo ke sumber dana tujuan.

Rekening mengikuti sumber dana: BOS di Rekening BOS, SPP/Komite dan Lainnya di Rekening Komite. Aturannya di `app/Support/Kas.php`.

## Laporan BOS dan log aktivitas

Pengeluaran dana BOS wajib diberi komponen penggunaan BOS (daftarnya di `Pengeluaran::KOMPONEN_BOS`). Keuangan > Laporan BOS menampilkan saldo awal,
penerimaan, penggunaan, dan saldo akhir dana BOS, penggunaan per komponen beserta persentasenya, dan penerimaan BOS, untuk rentang tanggal
yang dipilih (bawaannya 1 Januari sampai hari ini). Bisa dicetak dan diekspor ke Excel. Pengeluaran BOS yang tercatat sebelum ada komponen
tampil di laporan ini untuk dipilihkan komponennya; yang berkategori Honor, Listrik/air/internet, dan Pemeliharaan sudah terisi otomatis.

Keuangan > Log Aktivitas menampilkan per bulan siapa yang mencatat dan membatalkan pembayaran, pengeluaran, penerimaan, dan perpindahan uang,
serta yang membuat, mengubah nominal atau jatuh tempo, dan menghapus tagihan, juga perubahan komponen BOS. Bisa dibuka admin dan kepala sekolah,
diekspor ke Excel, dan tidak bisa diubah dari aplikasi. Waktu di log adalah saat dikerjakan; tanggal transaksinya tercantum di uraian.
Perubahan tagihan baru tercatat sejak fitur ini dipasang.

## Akhir semester dan akhir tahun

1. Wali kelas memeriksa kelengkapan nilai di menu Rapor (Leger merekap nilai dan ketidakhadiran sekelas, bisa diekspor ke Excel), mengisi catatan dan ekstrakurikuler di rapor tiap siswa, lalu menerbitkan rapor. "Cetak sekelas" mencetak rapor semua siswa, satu siswa per halaman.
   Di rapor semester 2 kelas 1-5, wali kelas juga menetapkan naik atau tinggal kelas.
   Kegiatan kokurikuler (8 dimensi profil lulusan) dibuat dan dinilai wali kelas di menu Kokurikuler, lalu tercetak sebagai halaman tambahan rapor.
2. Ganti semester aktif di menu Tahun Ajaran.
3. Akhir tahun: luluskan kelas 6 dari halaman kelasnya, aktifkan tahun ajaran baru, buat kelasnya, lalu tambahkan siswa dengan memilih kelas asal. Siswa yang tinggal kelas ditandai dan tidak ikut "Pilih semua".

## Memulai data sungguhan

`APP_ENV=production` dan `APP_DEBUG=false` di `.env`, lalu `php artisan migrate:fresh --seed` (**menghapus semua data**).
Urutan pengisian: guru, kelas (wali kelas), siswa (bisa lewat Siswa > Impor Excel, sekaligus mengisi kelasnya, memakai template atau langsung berkas Daftar Peserta Didik hasil ekspor Dapodik; kolom Agama, nama dan pekerjaan ayah, serta nama dan pekerjaan ibu tidak wajib), buat akun, tagihan.
