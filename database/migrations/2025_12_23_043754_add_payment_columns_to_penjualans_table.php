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
        // Menambahkan kolom setelah grand_total
        $table->integer('uang_bayar')->default(0)->after('grand_total');
        $table->integer('kembalian')->default(0)->after('uang_bayar');
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('penjualans', function (Blueprint $table) {
            //
        });
    }
};
