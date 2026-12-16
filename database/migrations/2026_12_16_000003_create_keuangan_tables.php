<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tagihan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->restrictOnDelete();
            $table->string('jenis', 50);
            $table->char('periode', 7); // YYYY-MM
            $table->unsignedInteger('nominal');
            $table->date('jatuh_tempo')->index();
            $table->timestamps();
            $table->unique(['siswa_id', 'jenis', 'periode']); // pembuatan tagihan massal aman diulang
        });

        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tagihan_id')->constrained('tagihan')->restrictOnDelete();
            $table->date('tanggal')->index();
            $table->unsignedInteger('jumlah');
            $table->enum('metode', ['tunai', 'transfer']);
            $table->foreignId('dicatat_oleh')->constrained('users')->restrictOnDelete();
            // Pembayaran tidak pernah dihapus, hanya dibatalkan dengan alasan.
            $table->timestamp('dibatalkan_at')->nullable();
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('alasan_batal')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
        Schema::dropIfExists('tagihan');
    }
};
