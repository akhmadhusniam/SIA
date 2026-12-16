<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pendaftar', function (Blueprint $table) {
            $table->string('akta')->nullable()->after('telepon_wali');
            $table->string('kk')->nullable()->after('akta');
        });

        // Uang masuk selain pembayaran siswa: saldo awal, dana BOS, hibah.
        Schema::create('penerimaan', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->index();
            $table->string('sumber_dana', 30);
            $table->string('uraian');
            $table->unsignedInteger('jumlah');
            $table->foreignId('dicatat_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamp('dibatalkan_at')->nullable();
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('alasan_batal')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penerimaan');
        Schema::table('pendaftar', fn (Blueprint $table) => $table->dropColumn(['akta', 'kk']));
    }
};
