<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Path surat dokter atau bukti lain di disk local (storage/app/private/izin).
        Schema::table('izin', fn (Blueprint $table) => $table->string('bukti')->nullable()->after('alasan'));
    }

    public function down(): void
    {
        Schema::table('izin', fn (Blueprint $table) => $table->dropColumn('bukti'));
    }
};
