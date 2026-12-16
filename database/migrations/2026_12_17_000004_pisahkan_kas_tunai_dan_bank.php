<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sama dengan pembayaran.metode. Tanpa default: baris lama terisi nilai pertama (tunai), baris baru wajib memilih.
        foreach (['penerimaan', 'pengeluaran'] as $tabel) {
            Schema::table($tabel, fn (Blueprint $table) => $table->enum('metode', ['tunai', 'transfer'])->after('sumber_dana'));
        }

        // Setor = tunai ke bank, tarik = bank ke tunai. Bukan pemasukan maupun pengeluaran.
        Schema::create('pindah_kas', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->index();
            $table->enum('arah', ['setor', 'tarik']);
            $table->string('sumber_dana', 30);
            $table->unsignedInteger('jumlah');
            $table->string('keterangan')->nullable();
            $table->foreignId('dicatat_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamp('dibatalkan_at')->nullable();
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('alasan_batal')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pindah_kas');
        foreach (['penerimaan', 'pengeluaran'] as $tabel) {
            Schema::table($tabel, fn (Blueprint $table) => $table->dropColumn('metode'));
        }
    }
};
