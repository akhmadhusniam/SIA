<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kegiatan kokurikuler per kelas per semester, dinilai per dimensi profil lulusan.
        Schema::create('kokurikuler', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->unsignedTinyInteger('semester');
            $table->string('judul', 150);
            $table->string('deskripsi', 1000);
            $table->json('dimensi');
            $table->timestamps();
        });

        Schema::create('kokurikuler_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kokurikuler_id')->constrained('kokurikuler')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->restrictOnDelete();
            $table->json('capaian'); // {dimensi: predikat}
            $table->string('catatan', 500)->nullable();
            $table->timestamps();
            $table->unique(['kokurikuler_id', 'siswa_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kokurikuler_siswa');
        Schema::dropIfExists('kokurikuler');
    }
};
