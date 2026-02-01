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
    Schema::table('data_barangs', function (Blueprint $table) {
        // Menambah kolom tgl_kadaluarsa jika belum ada
        if (!Schema::hasColumn('data_barangs', 'tgl_kadaluarsa')) {
            $table->date('tgl_kadaluarsa')->nullable()->after('jumlah_stok');
        }
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('data_barangs', function (Blueprint $table) {
            //
        });
    }
};
