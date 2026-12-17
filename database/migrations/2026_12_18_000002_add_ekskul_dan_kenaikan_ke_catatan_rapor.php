<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catatan_rapor', function (Blueprint $table) {
            $table->string('ekstrakurikuler', 500)->nullable()->after('catatan');
            $table->boolean('naik')->nullable()->after('ekstrakurikuler'); // hanya rapor semester 2, kelas 1-5
        });
    }

    public function down(): void
    {
        Schema::table('catatan_rapor', fn (Blueprint $table) => $table->dropColumn(['ekstrakurikuler', 'naik']));
    }
};
