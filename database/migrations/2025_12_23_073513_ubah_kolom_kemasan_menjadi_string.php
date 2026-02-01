<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB; // Tambahkan ini agar bisa panggil SQL mentah

return new class extends Migration
{
    public function up(): void
    {
        // Kita gunakan DB::statement untuk memaksa MySQL mengubah tipe kolom
        DB::statement("ALTER TABLE data_barangs MODIFY COLUMN jenis_barang VARCHAR(255) DEFAULT 'satuan'");
        DB::statement("ALTER TABLE data_barangs MODIFY COLUMN jenis_kemasan VARCHAR(255) DEFAULT 'bebas'");
    }

    public function down(): void
    {
        // Jika ingin kembali ke enum (opsional)
        DB::statement("ALTER TABLE data_barangs MODIFY COLUMN jenis_barang ENUM('satuan', 'box') DEFAULT 'satuan'");
        DB::statement("ALTER TABLE data_barangs MODIFY COLUMN jenis_kemasan ENUM('botol', 'strip', 'salep', 'krim', 'bebas') DEFAULT 'bebas'");
    }
};