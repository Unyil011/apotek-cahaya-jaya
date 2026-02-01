<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
{
    Schema::table('data_barangs', function (Blueprint $table) {
        // Mengubah enum menjadi string agar bisa menampung 'kaleng', 'satuan', dll
        $table->string('jenis_kemasan')->default('bebas')->change();
        $table->string('jenis_barang')->default('satuan')->change();
    });
}

public function down(): void
{
    Schema::table('data_barangs', function (Blueprint $table) {
        $table->enum('jenis_barang', ['satuan', 'box'])->default('satuan')->change();
        $table->enum('jenis_kemasan', ['botol', 'strip', 'salep', 'krim', 'bebas'])->default('bebas')->change();
    });
}
};
