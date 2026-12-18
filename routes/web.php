<?php

use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\AbsensiGuruController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CariController;
use App\Http\Controllers\CatatanSiswaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\HariLiburController;
use App\Http\Controllers\ImporSiswaController;
use App\Http\Controllers\InventarisController;
use App\Http\Controllers\IzinController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\JurnalController;
use App\Http\Controllers\KasController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\KokurikulerController;
use App\Http\Controllers\LaporanBosController;
use App\Http\Controllers\LogKeuanganController;
use App\Http\Controllers\MapelController;
use App\Http\Controllers\NilaiController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PengeluaranController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\PindahKasController;
use App\Http\Controllers\PpdbController;
use App\Http\Controllers\RaporController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\SuratController;
use App\Http\Controllers\TabunganController;
use App\Http\Controllers\TagihanController;
use App\Http\Controllers\TahunAjaranController;
use Illuminate\Support\Facades\Route;

// Inflector bahasa Inggris mengubah "kelas" menjadi "kela".
Route::singularResourceParameters(false);
Route::pattern('semester', '[12]');
Route::pattern('tagihan', '[0-9]+');

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'form'])->name('login');
    Route::post('login', [AuthController::class, 'login']);
});

// Halaman umum PPDB, tanpa login.
Route::get('ppdb/daftar', [PpdbController::class, 'daftar'])->name('ppdb.daftar');
Route::post('ppdb/daftar', [PpdbController::class, 'store'])->middleware('throttle:10,1');
Route::get('ppdb/status', [PpdbController::class, 'status'])->name('ppdb.status');
Route::post('ppdb/status', [PpdbController::class, 'cekStatus'])->middleware('throttle:10,1');

Route::middleware(['auth', 'auth.session', 'akun'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('password', [AuthController::class, 'editPassword'])->name('password.edit');
    Route::put('password', [AuthController::class, 'updatePassword'])->name('password.update');
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('logo', [PengaturanController::class, 'logo'])->name('logo');
    Route::get('jadwal', [JadwalController::class, 'index'])->name('jadwal.index');

    Route::middleware('role:admin')->group(function () {
        Route::get('siswa/impor', [ImporSiswaController::class, 'form'])->name('siswa.impor');
        Route::post('siswa/impor', [ImporSiswaController::class, 'store']);
        Route::get('siswa/impor/template', [ImporSiswaController::class, 'template'])->name('siswa.impor.template');
        Route::resource('siswa', SiswaController::class)->except('index', 'show');
        Route::resource('guru', GuruController::class)->except('index', 'show');
        Route::resource('mapel', MapelController::class)->except('create', 'show');
        Route::resource('tahun-ajaran', TahunAjaranController::class)->only('index', 'store', 'destroy');
        Route::put('tahun-ajaran/{tahun_ajaran}/aktif', [TahunAjaranController::class, 'aktifkan'])->name('tahun-ajaran.aktif');
        Route::resource('kelas', KelasController::class)->only('store', 'update', 'destroy');
        Route::post('kelas/{kelas}/siswa', [KelasController::class, 'tambahSiswa'])->name('kelas.siswa.store');
        Route::delete('kelas/{kelas}/siswa/{siswa}', [KelasController::class, 'keluarkanSiswa'])->name('kelas.siswa.destroy');

        Route::post('kelas/{kelas}/lulus', [KelasController::class, 'luluskan'])->name('kelas.lulus');
        Route::get('kelas/{kelas}/kartu', [KelasController::class, 'kartu'])->name('kelas.kartu');

        Route::resource('pengumuman', PengumumanController::class)->except('create', 'show');
        Route::resource('hari-libur', HariLiburController::class)->only('index', 'store', 'destroy');

        Route::get('pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::put('pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
        Route::post('pengaturan/cadangan', [PengaturanController::class, 'cadangan'])->name('pengaturan.cadangan');

        Route::post('kelas/{kelas}/jadwal', [JadwalController::class, 'store'])->name('jadwal.store');
        Route::delete('jadwal/{jadwal}', [JadwalController::class, 'destroy'])->name('jadwal.destroy');
        Route::put('absensi-guru', [AbsensiGuruController::class, 'store'])->name('absensi-guru.store');
        Route::resource('inventaris', InventarisController::class)->except('index', 'show');
        Route::post('pengeluaran', [PengeluaranController::class, 'store'])->name('pengeluaran.store');
        Route::put('pengeluaran/{pengeluaran}/batal', [PengeluaranController::class, 'batal'])->name('pengeluaran.batal');
        Route::put('pengeluaran/{pengeluaran}/komponen', [PengeluaranController::class, 'komponen'])->name('pengeluaran.komponen');
        Route::post('kas', [KasController::class, 'store'])->name('kas.store');
        Route::post('kas/pindah', [PindahKasController::class, 'store']);
        Route::put('kas/pindah/{pindahKas}/batal', [PindahKasController::class, 'batal'])->name('kas.pindah.batal');
        Route::put('kas/{penerimaan}/batal', [KasController::class, 'batal'])->name('kas.batal');
        Route::put('ppdb/buka', [PpdbController::class, 'buka'])->name('ppdb.buka');
        Route::put('ppdb/{pendaftar}', [PpdbController::class, 'update'])->name('ppdb.update');
        Route::delete('ppdb/{pendaftar}', [PpdbController::class, 'destroy'])->name('ppdb.destroy');
        Route::post('ppdb/{pendaftar}/daftar-ulang', [PpdbController::class, 'daftarUlang'])->name('ppdb.daftar-ulang');

        Route::get('akun', [AkunController::class, 'index'])->name('akun.index');
        Route::post('akun', [AkunController::class, 'store'])->name('akun.store');
        Route::put('akun/{user}/reset', [AkunController::class, 'reset'])->name('akun.reset');
        Route::put('akun/{user}/toggle', [AkunController::class, 'toggle'])->name('akun.toggle');
        Route::post('guru/{guru}/akun', [AkunController::class, 'guru'])->name('guru.akun');
        Route::post('siswa/{siswa}/akun', [AkunController::class, 'siswa'])->name('siswa.akun');
        Route::post('kelas/{kelas}/akun', [AkunController::class, 'kelas'])->name('kelas.akun');

        Route::resource('tagihan', TagihanController::class)->only('store', 'update', 'destroy');
        Route::post('tagihan/{tagihan}/pembayaran', [PembayaranController::class, 'store'])->name('pembayaran.store');
        Route::put('pembayaran/{pembayaran}/batal', [PembayaranController::class, 'batal'])->name('pembayaran.batal');
        Route::post('tabungan/{siswa}', [TabunganController::class, 'store'])->name('tabungan.store');
        Route::get('tabungan/kelas/{kelas}', [TabunganController::class, 'formKelas'])->name('tabungan.kelas');
        Route::post('tabungan/kelas/{kelas}', [TabunganController::class, 'simpanKelas']);
        Route::put('tabungan/transaksi/{tabungan}/batal', [TabunganController::class, 'batal'])->name('tabungan.batal');

        Route::resource('surat', SuratController::class)->only('create', 'store', 'edit', 'update');
        Route::get('siswa/{siswa}/keterangan', [SuratController::class, 'keterangan'])->name('surat.keterangan');
        Route::post('siswa/{siswa}/keterangan', [SuratController::class, 'simpanKeterangan']);
        Route::get('siswa/{siswa}/pindah', [SuratController::class, 'pindah'])->name('surat.pindah');
        Route::post('siswa/{siswa}/pindah', [SuratController::class, 'simpanPindah']);
        Route::get('siswa/{siswa}/pindah-masuk', [SuratController::class, 'pindahMasuk'])->name('surat.pindah-masuk');
        Route::post('siswa/{siswa}/pindah-masuk', [SuratController::class, 'simpanPindahMasuk']);
    });

    Route::middleware('role:admin,kepsek')->group(function () {
        Route::get('siswa', [SiswaController::class, 'index'])->name('siswa.index');
        Route::get('siswa/{siswa}/induk', [SiswaController::class, 'induk'])->name('siswa.induk');
        Route::get('siswa/{siswa}', [SiswaController::class, 'show'])->name('siswa.show');
        Route::get('cari', CariController::class)->name('cari');
        Route::get('guru', [GuruController::class, 'index'])->name('guru.index');
        Route::get('guru/{guru}', [GuruController::class, 'show'])->name('guru.show');
        Route::resource('kelas', KelasController::class)->only('index', 'show');
        Route::resource('tagihan', TagihanController::class)->only('index', 'show');
        Route::get('absensi-guru', [AbsensiGuruController::class, 'index'])->name('absensi-guru.index');
        Route::get('absensi-guru/rekap', [AbsensiGuruController::class, 'rekap'])->name('absensi-guru.rekap');
        Route::get('ppdb', [PpdbController::class, 'index'])->name('ppdb.index');
        Route::get('ppdb/{pendaftar}/berkas/{jenis}', [PpdbController::class, 'berkas'])->name('ppdb.berkas');
        Route::get('kas', [KasController::class, 'index'])->name('kas.index');
        Route::get('kas/pindah', [PindahKasController::class, 'index'])->name('kas.pindah');
        Route::get('inventaris', [InventarisController::class, 'index'])->name('inventaris.index');
        Route::get('pengeluaran', [PengeluaranController::class, 'index'])->name('pengeluaran.index');
        Route::get('pembayaran', [PembayaranController::class, 'index'])->name('pembayaran.index');
        Route::get('laporan-bos', LaporanBosController::class)->name('laporan-bos.index');
        Route::get('tabungan', [TabunganController::class, 'index'])->name('tabungan.index');
        Route::get('tabungan/{siswa}', [TabunganController::class, 'show'])->name('tabungan.show');
        Route::get('log-keuangan', LogKeuanganController::class)->name('log-keuangan.index');
        Route::get('surat', [SuratController::class, 'index'])->name('surat.index');
        Route::get('surat/{surat}/cetak', [SuratController::class, 'cetak'])->name('surat.cetak');
        Route::get('surat/{surat}/berkas', [SuratController::class, 'berkas'])->name('surat.berkas');
    });

    Route::middleware('role:admin,kepsek,guru')->group(function () {
        Route::get('absensi', [AbsensiController::class, 'index'])->name('absensi.index');
        Route::get('absensi/rekap', [AbsensiController::class, 'rekap'])->name('absensi.rekap');
        Route::put('absensi/{kelas}', [AbsensiController::class, 'store'])->name('absensi.store');
        Route::get('catatan-siswa', [CatatanSiswaController::class, 'index'])->name('catatan-siswa.index');
        Route::post('catatan-siswa/{kelas}', [CatatanSiswaController::class, 'store'])->name('catatan-siswa.store'); // dijaga Gate catat-siswa
        Route::delete('catatan-siswa/{catatan}', [CatatanSiswaController::class, 'destroy'])->name('catatan-siswa.destroy');
        Route::put('izin/{izin}/putus', [IzinController::class, 'putus'])->name('izin.putus'); // wali kelas atau admin, dijaga Gate putus-izin
        Route::get('nilai', [NilaiController::class, 'index'])->name('nilai.index');
        Route::get('nilai/{pengajaran}/{semester}', [NilaiController::class, 'edit'])->name('nilai.edit');
        Route::put('nilai/{pengajaran}/{semester}', [NilaiController::class, 'update'])->name('nilai.update');
        Route::get('rapor', [RaporController::class, 'index'])->name('rapor.index');
        Route::get('rapor/kelas/{kelas}/{semester}', [RaporController::class, 'kelas'])->name('rapor.kelas');
        Route::get('rapor/kelas/{kelas}/{semester}/leger', [RaporController::class, 'leger'])->name('rapor.leger');
        Route::put('rapor/kelas/{kelas}/{semester}/terbit', [RaporController::class, 'terbit'])->name('rapor.terbit');
        Route::put('rapor/{siswa}/{tahunAjaran}/{semester}', [RaporController::class, 'catatan'])->name('rapor.catatan');
        // Hak ubah diperiksa Gate kelola-kokurikuler di controller.
        Route::resource('kokurikuler', KokurikulerController::class)->only('index', 'store', 'show', 'update', 'destroy');
        Route::put('kokurikuler/{kokurikuler}/nilai', [KokurikulerController::class, 'nilai'])->name('kokurikuler.nilai');
        Route::get('jurnal', [JurnalController::class, 'index'])->name('jurnal.index');
        Route::put('jurnal', [JurnalController::class, 'store'])->middleware('role:guru')->name('jurnal.store');
        Route::delete('jurnal/{jurnal}', [JurnalController::class, 'destroy'])->middleware('role:guru')->name('jurnal.destroy');
    });

    Route::middleware('role:siswa')->group(function () {
        Route::post('izin', [IzinController::class, 'store'])->name('izin.store')->middleware('throttle:10,1');
        Route::delete('izin/{izin}', [IzinController::class, 'destroy'])->name('izin.destroy');
    });

    // Siswa hanya melihat miliknya sendiri; dijaga Gate di controller.
    Route::get('rapor/{siswa}/{tahunAjaran}/{semester}', [RaporController::class, 'show'])->name('rapor.show');
    Route::get('kuitansi/{pembayaran}', [PembayaranController::class, 'kuitansi'])->name('pembayaran.kuitansi');
    Route::get('izin/{izin}/bukti', [IzinController::class, 'bukti'])->name('izin.bukti'); // dijaga Gate lihat-izin
});
