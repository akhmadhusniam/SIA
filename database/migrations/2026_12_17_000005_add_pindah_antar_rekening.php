<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pindah_kas', function (Blueprint $table) {
            $table->enum('arah', ['setor', 'tarik', 'antar'])->change();
            $table->string('ke_sumber_dana', 30)->nullable()->after('sumber_dana'); // hanya untuk arah "antar"
        });
    }

    public function down(): void
    {
        Schema::table('pindah_kas', function (Blueprint $table) {
            $table->enum('arah', ['setor', 'tarik'])->change();
            $table->dropColumn('ke_sumber_dana');
        });
    }
};
