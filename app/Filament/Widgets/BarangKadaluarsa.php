<?php

namespace App\Filament\Widgets;

use App\Models\DataBarang;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Carbon;

class BarangKadaluarsa extends BaseWidget
{
    // Judul Tabel
    protected static ?string $heading = '🚨 Peringatan Kadaluarsa (Kurang dari 2 Minggu)';
    
    // Urutan tampil (setelah tabel stok menipis)
    protected static ?int $sort = 5;

    // Lebar tabel penuh
    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                // Menggunakan kolom 'tgl_kadaluarsa' sesuai database Anda
                DataBarang::query()
                    ->whereNotNull('tgl_kadaluarsa')
                    ->where('tgl_kadaluarsa', '>=', now()->toDateString())
                    ->where('tgl_kadaluarsa', '<=', now()->addDays(14)->toDateString())
                    ->orderBy('tgl_kadaluarsa', 'asc')
            )
            ->columns([
                TextColumn::make('kode_barang')
                    ->label('Kode'),

                TextColumn::make('nama_barang')
                    ->label('Nama Barang'),

                // Menampilkan Tanggal Kadaluarsa
                TextColumn::make('tgl_kadaluarsa')
                    ->label('Tgl Kadaluarsa')
                    ->date('d M Y') 
                    ->color('danger')
                    ->weight('bold'),

                // Menghitung sisa hari secara otomatis
                TextColumn::make('sisa_waktu')
                    ->label('Sisa Waktu')
                    ->getStateUsing(function ($record) {
                        $diff = now()->diffInDays(Carbon::parse($record->tgl_kadaluarsa), false);
                        return $diff <= 0 ? 'Kadaluarsa Hari Ini' : $diff . ' Hari Lagi';
                    })
                    ->badge()
                    ->color('danger'),
                
                // Menampilkan stok agar Anda tahu berapa banyak barang yang harus segera dijual/retur
                TextColumn::make('jumlah_stok')
                    ->label('Stok Tersisa')
                    ->suffix(' Pcs'),
            ])
            ->actions([
            ]);
    }
}