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
    Schema::create('penjualans', function (Blueprint $table) {
        $table->id();
        $table->string('kode_transaksi')->unique(); // Contoh: TRX-001
        $table->date('tgl_transaksi')->default(now());
        $table->string('nama_pembeli')->default('Umum'); // Default Umum
        $table->decimal('total_harga', 15, 2); // Total belanjaan sebelum diskon
        $table->integer('diskon')->default(0); // Diskon (dalam Rupiah atau Persen, kita buat Rupiah dulu agar mudah)
        $table->decimal('grand_total', 15, 2); // Total yang harus dibayar
        $table->foreignId('user_id')->constrained('users'); // Kasir
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penjualans');
    }
};
