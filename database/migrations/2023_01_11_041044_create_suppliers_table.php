<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            
            // Identitas
            $table->string('nama_supplier'); 
            $table->string('nama_kontak')->nullable(); 
            $table->string('nomor_hp')->nullable(); 
            $table->text('alamat')->nullable();
            
            // Keuangan
            $table->string('nama_bank')->nullable(); 
            $table->string('nomor_rekening')->nullable();
            $table->string('atas_nama_rekening')->nullable(); 
            
            // PERUBAHAN PENTING: Kita pakai Integer (Angka) agar bisa dihitung matematika
            // 0 = Cash, 30 = 30 Hari, dst.
            $table->integer('lama_tempo')->default(0); 
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suppliers');
    }
};