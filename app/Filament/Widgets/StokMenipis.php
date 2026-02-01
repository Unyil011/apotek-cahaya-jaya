<?php

namespace App\Filament\Widgets;

use App\Models\DataBarang;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Filament\Tables\Columns\TextColumn;

class StokMenipis extends BaseWidget
{
    protected static ?string $heading = '⚠️ Peringatan Stok Menipis ';
    
    protected static ?int $sort = 4;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                // Mengambil data barang dengan jumlah_stok <= 10
                DataBarang::query()->where('jumlah_stok', '<=', 10)->orderBy('jumlah_stok', 'asc')
            )
            ->columns([
                TextColumn::make('kode_barang')
                    ->label('Kode Barang'),

                TextColumn::make('nama_barang')
                    ->label('Nama Barang'),

                // Mengambil nama dari relasi supplier
                TextColumn::make('supplier.nama_supplier')
                    ->label('Nama Supplier')
                    ->placeholder('Tidak ada supplier'),

                TextColumn::make('jumlah_stok')
                    ->label('Sisa Stok')
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state <= 5 => 'danger',
                        default => 'warning',
                    })
                    ->suffix(' Pcs'),
            ])
            ->actions([
            ]);
    }
}