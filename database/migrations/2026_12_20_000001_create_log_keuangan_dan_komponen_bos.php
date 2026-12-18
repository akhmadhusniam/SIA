<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hanya untuk perubahan yang tidak meninggalkan jejak sendiri (tagihan, komponen BOS).
        // Transaksi kas sudah mencatat petugas dan pembatalnya di barisnya masing-masing.
        Schema::create('log_keuangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('aksi', 50);
            $table->text('uraian');
            $table->unsignedInteger('jumlah')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::table('pengeluaran', fn (Blueprint $table) => $table->string('komponen_bos', 60)->nullable()->after('kategori'));

        // Hanya kategori yang komponennya pasti; sisanya dikelompokkan admin di Laporan BOS.
        foreach (['Honor' => 'Pembayaran honor', 'Listrik, air, internet' => 'Langganan daya dan jasa', 'Pemeliharaan' => 'Pemeliharaan sarana dan prasarana'] as $kategori => $komponen) {
            DB::table('pengeluaran')->where(['sumber_dana' => 'BOS', 'kategori' => $kategori])->update(['komponen_bos' => $komponen]);
        }
    }

    public function down(): void
    {
        Schema::table('pengeluaran', fn (Blueprint $table) => $table->dropColumn('komponen_bos'));
        Schema::dropIfExists('log_keuangan');
    }
};
