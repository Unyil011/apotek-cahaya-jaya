<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_barangs', function (Blueprint $table) {
            $table->id();
            $table->string('kode_barang')->unique();
            $table->string('nama_barang');
            $table->enum('jenis_barang', ['satuan', 'box'])->default('satuan');
            $table->enum('jenis_kemasan', ['botol', 'strip', 'salep', 'krim', 'bebas'])->default('bebas');
            $table->integer('isi_per_box')->nullable(); // diisi hanya jika jenis box
            $table->bigInteger('harga_beli'); // manual input harga beli
            $table->bigInteger('harga_jual'); // manual input harga jual
            $table->integer('jumlah_stok')->default(0); // stok dihitung dalam satuan terkecil (strip/satuan)
            $table->date('tgl_kadaluarsa');
            $table->foreignId('supplier_id')
                ->nullable() 
                ->constrained('suppliers') 
                ->onDelete('set null'); 
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_barangs');
    }
};
