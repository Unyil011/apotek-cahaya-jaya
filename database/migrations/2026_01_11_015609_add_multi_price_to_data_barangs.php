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
        Schema::table('data_barangs', function (Blueprint $table) {
            $table->float('margin_1')->default(0)->after('harga_beli'); // Margin Umum
            $table->float('margin_2')->default(0)->after('margin_1');   // Margin Perawat
            $table->float('margin_3')->default(0)->after('margin_2');   // Margin Apotek

            $table->bigInteger('harga_jual_2')->default(0)->after('harga_jual'); 
            $table->bigInteger('harga_jual_3')->default(0)->after('harga_jual_2'); 
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('data_barangs', function (Blueprint $table) {
            $table->dropColumn([
                'margin_1', 
                'margin_2', 
                'margin_3',
                'harga_jual_2', 
                'harga_jual_3'
            ]);
        });
    }
};