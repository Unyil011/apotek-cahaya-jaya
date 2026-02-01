<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. TABEL HEADER (FAKTUR PEMBELIAN)
        // Menyimpan data umum: Siapa suppliernya, kapan tanggalnya, total bayarnya.
        Schema::create('barang_masuks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users');
            
            $table->string('no_faktur')->nullable(); // Boleh kosong
            $table->date('tgl_faktur');
            $table->date('tgl_jatuh_tempo')->nullable();
            $table->string('status_pembayaran')->default('belum_lunas');
            
            $table->bigInteger('total_faktur')->default(0); // Total Rupiah 1 Nota
            $table->timestamps();
        });

        // 2. TABEL DETAIL (ITEM BARANG)
        // Menyimpan rincian barang apa saja yang dibeli dalam 1 faktur
        Schema::create('barang_masuk_items', function (Blueprint $table) {
            $table->id();
            
            // Penghubung ke Tabel Header di atas
            $table->foreignId('barang_masuk_id')->constrained('barang_masuks')->cascadeOnDelete();
            
            // Penghubung ke Data Barang
            $table->foreignId('data_barang_id')->constrained('data_barangs')->cascadeOnDelete();
            
            $table->integer('jumlah'); // Quantity
            $table->bigInteger('harga_beli'); // Harga beli satuan saat itu
            $table->bigInteger('total_per_baris'); // jumlah * harga_beli
            $table->date('expired_date')->nullable();
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barang_masuk_items');
        Schema::dropIfExists('barang_masuks');
    }
};