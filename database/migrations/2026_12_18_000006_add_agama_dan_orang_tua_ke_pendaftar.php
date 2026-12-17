<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nullable untuk pendaftar lama; formulir baru mewajibkan agama dan nama ibu.
        Schema::table('pendaftar', function (Blueprint $table) {
            $table->string('agama', 40)->nullable()->after('jenis_kelamin');
            $table->string('nama_ayah')->nullable()->after('asal_sekolah');
            $table->string('nama_ibu')->nullable()->after('nama_ayah');
        });
    }

    public function down(): void
    {
        Schema::table('pendaftar', fn (Blueprint $table) => $table->dropColumn(['agama', 'nama_ayah', 'nama_ibu']));
    }
};
