<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penjualans', function (Blueprint $table) {
            // Kita ubah dari DATE menjadi DATETIME agar bisa simpan JAM
            $table->dateTime('tgl_transaksi')->change();
        });
    }

    public function down(): void
    {
        Schema::table('penjualans', function (Blueprint $table) {
            $table->date('tgl_transaksi')->change();
        });
    }
};