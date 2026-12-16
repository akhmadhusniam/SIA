<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan', function (Blueprint $table) {
            $table->string('kunci', 30)->primary();
            $table->string('nilai')->nullable();
        });

        Schema::table('kelas', function (Blueprint $table) {
            $table->timestamp('rapor_terbit_1')->nullable();
            $table->timestamp('rapor_terbit_2')->nullable();
        });

        Schema::table('surat', function (Blueprint $table) {
            $table->string('berkas')->nullable(); // path di disk privat
        });
    }

    public function down(): void
    {
        Schema::table('surat', fn (Blueprint $table) => $table->dropColumn('berkas'));
        Schema::table('kelas', fn (Blueprint $table) => $table->dropColumn(['rapor_terbit_1', 'rapor_terbit_2']));
        Schema::dropIfExists('pengaturan');
    }
};
