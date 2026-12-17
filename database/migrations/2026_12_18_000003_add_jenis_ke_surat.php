<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat', function (Blueprint $table) {
            $table->string('jenis', 10)->nullable()->after('siswa_id'); // surat keterangan siswa: aktif atau pindah
        });
        DB::table('surat')->whereNotNull('siswa_id')->update(['jenis' => 'aktif']);
    }

    public function down(): void
    {
        Schema::table('surat', fn (Blueprint $table) => $table->dropColumn('jenis'));
    }
};
