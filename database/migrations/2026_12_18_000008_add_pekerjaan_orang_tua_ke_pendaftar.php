<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pendaftar', function (Blueprint $table) {
            $table->string('pekerjaan_ayah', 100)->nullable()->after('nama_ayah');
            $table->string('pekerjaan_ibu', 100)->nullable()->after('nama_ibu');
        });
    }

    public function down(): void
    {
        Schema::table('pendaftar', fn (Blueprint $table) => $table->dropColumn(['pekerjaan_ayah', 'pekerjaan_ibu']));
    }
};
