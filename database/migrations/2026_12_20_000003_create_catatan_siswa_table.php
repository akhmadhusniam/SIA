<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Terikat ke kelas supaya tahun ajarannya ikut tercatat walau siswa naik kelas.
        Schema::create('catatan_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->restrictOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->date('tanggal');
            $table->enum('jenis', ['prestasi', 'pelanggaran']);
            $table->string('uraian');
            $table->string('tingkat', 20)->nullable(); // hanya prestasi
            $table->string('tindak_lanjut')->nullable(); // hanya pelanggaran
            $table->foreignId('dicatat_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['siswa_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catatan_siswa');
    }
};
