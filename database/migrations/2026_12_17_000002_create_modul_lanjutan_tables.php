<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal', function (Blueprint $table) {
            $table->id();
            // Kelas, mapel, dan guru diambil dari pengajaran; mapel yang dihapus dari kelas ikut hilang dari jadwal.
            $table->foreignId('pengajaran_id')->constrained('pengajaran')->cascadeOnDelete();
            $table->unsignedTinyInteger('hari'); // 1 = Senin
            $table->time('mulai');
            $table->time('selesai');
            $table->timestamps();
            $table->index(['hari', 'mulai']);
        });

        Schema::create('absensi_guru', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('guru')->restrictOnDelete();
            $table->date('tanggal')->index();
            $table->enum('status', ['H', 'S', 'I', 'A', 'D']);
            $table->string('keterangan')->nullable();
            $table->foreignId('dicatat_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['guru_id', 'tanggal']);
        });

        Schema::create('pendaftar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->restrictOnDelete();
            $table->string('nama');
            $table->string('nisn', 10)->nullable();
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->string('tempat_lahir');
            $table->date('tanggal_lahir');
            $table->string('alamat', 500);
            $table->string('asal_sekolah')->nullable();
            $table->string('nama_wali');
            $table->string('telepon_wali', 20);
            $table->enum('status', ['baru', 'diterima', 'ditolak'])->default('baru')->index();
            $table->foreignId('siswa_id')->nullable()->unique()->constrained('siswa')->restrictOnDelete(); // terisi setelah daftar ulang
            $table->timestamps();
            $table->unique(['tahun_ajaran_id', 'nama', 'tanggal_lahir']);
        });

        Schema::create('inventaris', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama')->index();
            $table->string('lokasi', 100);
            $table->unsignedInteger('baik')->default(0);
            $table->unsignedInteger('rusak_ringan')->default(0);
            $table->unsignedInteger('rusak_berat')->default(0);
            $table->unsignedSmallInteger('tahun_perolehan')->nullable();
            $table->string('sumber_dana', 50)->nullable();
            $table->timestamps();
        });

        Schema::create('pengeluaran', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->index();
            $table->string('kategori', 30);
            $table->string('sumber_dana', 30);
            $table->string('uraian');
            $table->string('penerima')->nullable();
            $table->unsignedInteger('jumlah');
            $table->foreignId('dicatat_oleh')->constrained('users')->restrictOnDelete();
            // Sama seperti pembayaran: tidak dihapus, hanya dibatalkan dengan alasan.
            $table->timestamp('dibatalkan_at')->nullable();
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('alasan_batal')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['pengeluaran', 'inventaris', 'pendaftar', 'absensi_guru', 'jadwal'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
