<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat', function (Blueprint $table) {
            $table->id();
            $table->enum('arah', ['masuk', 'keluar']);
            $table->unsignedSmallInteger('tahun');
            $table->unsignedInteger('nomor_agenda');
            $table->string('nomor_surat', 100);
            $table->date('tanggal');
            $table->string('pihak'); // pengirim (masuk) atau tujuan (keluar)
            $table->string('perihal');
            $table->string('keperluan')->nullable(); // khusus surat keterangan
            $table->foreignId('siswa_id')->nullable()->constrained('siswa')->restrictOnDelete(); // khusus surat keterangan
            $table->timestamps();
            $table->unique(['arah', 'tahun', 'nomor_agenda']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat');
    }
};
