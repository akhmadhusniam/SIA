<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pengajuan izin/sakit dari akun siswa (orang tua), diputuskan wali kelas atau admin.
        Schema::create('izin', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->restrictOnDelete();
            $table->enum('jenis', ['S', 'I']); // sama dengan absensi.status
            $table->date('mulai');
            $table->date('selesai');
            $table->string('alasan');
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->foreignId('diajukan_oleh')->constrained('users')->restrictOnDelete();
            $table->foreignId('diputus_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('diputus_at')->nullable();
            $table->string('catatan')->nullable();
            $table->timestamps();
            $table->index(['siswa_id', 'mulai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('izin');
    }
};
