<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
{
    Schema::table('penjualans', function (Blueprint $table) {
        $table->string('nomor_hp')->nullable()->after('nama_pembeli'); // Boleh kosong
        $table->text('alamat')->nullable()->after('nomor_hp');        // Boleh kosong
    });
}

public function down(): void
{
    Schema::table('penjualans', function (Blueprint $table) {
        $table->dropColumn(['nomor_hp', 'alamat']);
    });
}
};
