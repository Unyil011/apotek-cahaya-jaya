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
    Schema::create('detail_penjualans', function (Blueprint $table) {
        $table->id();
        // Relasi ke tabel Penjualan (Header)
        $table->foreignId('penjualan_id')->constrained('penjualans')->cascadeOnDelete();
        
        // Relasi ke Barang
        $table->foreignId('data_barang_id')->constrained('data_barangs');
        
        $table->integer('jumlah'); // Qty
        $table->decimal('harga_satuan', 15, 2); // Harga saat itu
        $table->decimal('subtotal', 15, 2); // Qty * Harga Satuan
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detail_penjualans');
    }
};
