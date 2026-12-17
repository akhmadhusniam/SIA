<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jurnal_mengajar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajaran_id')->constrained('pengajaran')->restrictOnDelete();
            // Guru yang mengisi; guru mapel di pengajaran bisa berganti di tengah tahun.
            $table->foreignId('guru_id')->constrained('guru')->restrictOnDelete();
            $table->date('tanggal')->index();
            $table->string('materi');
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->unique(['pengajaran_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jurnal_mengajar');
    }
};
