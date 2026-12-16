<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahun_ajaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun_mulai')->unique();
            $table->unsignedTinyInteger('semester_aktif')->default(1);
            $table->boolean('aktif')->default(false);
            $table->timestamps();
        });

        Schema::create('guru', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('nip', 30)->nullable()->unique();
            $table->string('nama');
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->string('telepon', 20)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('nis', 20)->unique();
            $table->string('nisn', 10)->nullable()->unique();
            $table->string('nama')->index();
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->string('tempat_lahir');
            $table->date('tanggal_lahir');
            $table->string('alamat', 500);
            $table->string('nama_wali');
            $table->string('telepon_wali', 20)->nullable();
            $table->enum('status', ['aktif', 'lulus', 'pindah', 'keluar'])->default('aktif')->index();
            $table->timestamps();
        });

        Schema::create('mapel', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama');
            $table->unsignedTinyInteger('kkm')->default(70);
            $table->unsignedTinyInteger('urutan')->default(1);
            $table->timestamps();
        });

        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->restrictOnDelete();
            $table->string('nama', 20);
            $table->unsignedTinyInteger('tingkat');
            $table->foreignId('wali_guru_id')->nullable()->constrained('guru')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['tahun_ajaran_id', 'nama']);
            $table->unique(['id', 'tahun_ajaran_id']); // target FK gabungan dari kelas_siswa
        });

        Schema::create('kelas_siswa', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('kelas_id');
            $table->unsignedBigInteger('tahun_ajaran_id');
            $table->foreignId('siswa_id')->constrained('siswa')->restrictOnDelete();
            // FK gabungan + unique: satu siswa hanya di satu kelas per tahun ajaran.
            $table->foreign(['kelas_id', 'tahun_ajaran_id'])->references(['id', 'tahun_ajaran_id'])->on('kelas')->restrictOnDelete();
            $table->unique(['siswa_id', 'tahun_ajaran_id']);
        });

        Schema::create('pengajaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('mapel_id')->constrained('mapel')->restrictOnDelete();
            $table->foreignId('guru_id')->constrained('guru')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['kelas_id', 'mapel_id']);
        });
    }

    public function down(): void
    {
        foreach (['pengajaran', 'kelas_siswa', 'kelas', 'mapel', 'siswa', 'guru', 'tahun_ajaran'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
