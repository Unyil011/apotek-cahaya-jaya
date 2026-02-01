<?php

namespace App\Filament\Resources\PenjualanResource\Pages;

use App\Filament\Resources\PenjualanResource;
use App\Models\DataBarang;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreatePenjualan extends CreateRecord
{
    protected static string $resource = PenjualanResource::class;
    
    protected static ?string $title = 'Kasir - Transaksi Baru';

    protected function afterCreate(): void
    {
        $penjualan = $this->getRecord();

        // Loop setiap barang yang dibeli
        foreach ($penjualan->detailPenjualans as $detail) {
            $barang = DataBarang::find($detail->data_barang_id);
            if ($barang) {
                // Kurangi stok
                $barang->jumlah_stok -= $detail->jumlah;
                $barang->save();
            }
        }
    }
    
    // Redirect kembali ke halaman Index setelah simpan
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}