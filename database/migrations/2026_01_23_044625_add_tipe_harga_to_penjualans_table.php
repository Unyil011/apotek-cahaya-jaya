<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::table('penjualans', function (Blueprint $table) {
        // Menambahkan kolom tipe_harga setelah tgl_transaksi
        $table->string('tipe_harga')->default('umum')->after('tgl_transaksi');
    });
}

public function down(): void
{
    Schema::table('penjualans', function (Blueprint $table) {
        $table->dropColumn('tipe_harga');
    });
}

};
