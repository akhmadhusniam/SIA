<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('absensi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->restrictOnDelete();
            $table->date('tanggal')->index();
            $table->enum('status', ['H', 'S', 'I', 'A']);
            $table->string('keterangan')->nullable();
            $table->foreignId('dicatat_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['siswa_id', 'tanggal']);
        });

        // Terikat ke siswa + tahun ajaran, bukan kelas, supaya nilai ikut saat siswa pindah kelas.
        Schema::create('nilai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->restrictOnDelete();
            $table->foreignId('mapel_id')->constrained('mapel')->restrictOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->restrictOnDelete();
            $table->unsignedTinyInteger('semester');
            $table->decimal('harian', 5, 2)->nullable();
            $table->decimal('sts', 5, 2)->nullable();
            $table->decimal('sas', 5, 2)->nullable();
            $table->string('capaian', 500)->nullable();
            $table->timestamps();
            $table->unique(['siswa_id', 'tahun_ajaran_id', 'semester', 'mapel_id']);
        });

        Schema::create('catatan_rapor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->restrictOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->restrictOnDelete();
            $table->unsignedTinyInteger('semester');
            $table->string('catatan', 1000);
            $table->timestamps();
            $table->unique(['siswa_id', 'tahun_ajaran_id', 'semester']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catatan_rapor');
        Schema::dropIfExists('nilai');
        Schema::dropIfExists('absensi');
    }
};
