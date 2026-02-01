<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BarangMasukResource\Pages;
use App\Models\BarangMasuk;
use App\Models\DataBarang;
use App\Models\Supplier;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Grid;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Forms\Components\Component;
// IMPORT PENTING
use Filament\Infolists\Infolist;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\Section as InfoSection;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\Grid as InfoGrid;
use Filament\Notifications\Notification; // Tambahan untuk notifikasi

class BarangMasukResource extends Resource
{
    protected static ?string $model = BarangMasuk::class;
    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';
    protected static ?string $navigationLabel = 'Barang Masuk';
    protected static ?string $pluralModelLabel = 'Barang Masuk';
    protected static ?string $navigationGroup = 'Manajemen Barang';

    // FUNGSI HITUNG TOTAL (TIDAK BERUBAH)
    public static function hitungTotal(Get $get, Set $set, Component $component = null, $fieldYangBerubah = null, $valueBaru = null)
    {
        $items = $get('../../items');
        if ($component && $fieldYangBerubah) {
            $statePath = $component->getStatePath(); 
            $parts = explode('.', $statePath);
            $uuid = $parts[count($parts) - 2]; 

            if (isset($items[$uuid])) {
                $items[$uuid][$fieldYangBerubah] = $valueBaru;
                if ($fieldYangBerubah == 'harga_beli' || $fieldYangBerubah == 'jumlah') {
                    $qty = (int) ($items[$uuid]['jumlah'] ?? 1);
                    $prc = (int) ($items[$uuid]['harga_beli'] ?? 0);
                    $items[$uuid]['total_per_baris'] = $qty * $prc; 
                }
            }
        }
        $grandTotal = collect($items)->sum(fn ($item) => (int)($item['jumlah'] ?? 0) * (int)($item['harga_beli'] ?? 0));
        $set('../../total_faktur', $grandTotal);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Grid::make(12)->schema([ 
                    Section::make('Informasi Faktur')->columnSpan(6)->columns(2)->schema([
                        TextInput::make('total_faktur')->label('Grand Total')->prefix('Rp')->readOnly()->numeric()->default(0)
                            ->extraInputAttributes(['style' => 'font-weight: bold; font-size: 1.5rem; color: green; text-align: center; background-color: #f0fdf4;'])->columnSpan(2),
                        Select::make('supplier_id')->label('Supplier')->placeholder('Pilih Supplier')->relationship('supplier', 'nama_supplier')
                            ->required()->searchable()->preload()->live() 
                            ->afterStateUpdated(function ($state, callable $set) {
                                $set('items', []); $set('total_faktur', 0);
                                if ($state) { $supplier = Supplier::find($state); if ($supplier && $supplier->lama_tempo > 0) $set('tgl_jatuh_tempo', now()->addDays($supplier->lama_tempo)); }
                            }),
                        TextInput::make('no_faktur')->label('No. Faktur (Opsional)')->placeholder('INV-001')->autocomplete('off'),
                        DatePicker::make('tgl_faktur')->label('Tanggal Faktur')->default(now())->required(),
                        DatePicker::make('tgl_jatuh_tempo')->label('Jatuh Tempo')->default(now())->required(),
                        Select::make('status_pembayaran')->options(['lunas' => 'Lunas', 'belum_lunas' => 'Belum Lunas (Hutang)'])->default('belum_lunas')->required()->columnSpan(2), 
                    ]),   
                
                    Section::make('Daftar Barang')->columnSpan(6)->schema([
                        Repeater::make('items')->relationship()->schema([
                            Select::make('data_barang_id')->label('Nama Barang')->placeholder('Pilih Barang')
                                ->options(fn (Get $get) => DataBarang::where('supplier_id', $get('../../supplier_id'))->pluck('nama_barang', 'id'))
                                ->searchable()->required()->disableOptionsWhenSelectedInSiblingRepeaterItems()->reactive() 
                                ->afterStateUpdated(function ($state, Set $set, Get $get, Component $component) {
                                    $barang = DataBarang::find($state);
                                    if ($barang) {
                                        $harga = $barang->harga_beli; $jumlah = (int) ($get('jumlah') ?? 1);
                                        $set('harga_beli', $harga); $set('total_per_baris', $jumlah * $harga);
                                        self::hitungTotal($get, $set, $component, 'harga_beli', $harga);
                                    }
                                })->columnSpanFull(), 
                            DatePicker::make('expired_date')->label('Expired')->required(), 
                            TextInput::make('jumlah')->numeric()->default(1)->minValue(1)->required()->reactive()
                                ->afterStateUpdated(function ($state, Set $set, Get $get, Component $component) {
                                    $harga = (int) $get('harga_beli'); $set('total_per_baris', (int)$state * $harga);
                                    self::hitungTotal($get, $set, $component, 'jumlah', $state);
                                }),
                            TextInput::make('harga_beli')->label('Harga Beli')->numeric()->prefix('Rp')->autocomplete('off')->required()->reactive()
                                ->afterStateUpdated(function ($state, Set $set, Get $get, Component $component) {
                                    $jumlah = (int) $get('jumlah'); $set('total_per_baris', (int)$state * $jumlah);
                                    self::hitungTotal($get, $set, $component, 'harga_beli', $state);
                                }),
                            TextInput::make('total_per_baris')->label('Subtotal')->numeric()->prefix('Rp')->readOnly(),
                        ])->columns(2)->addActionLabel('Tambah Barang Lain')->live()
                        ->afterStateUpdated(fn (Get $get, Set $set) => self::hitungTotal($get, $set)),
                    ]),
                ]), 
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tgl_faktur')->date('d M Y')->sortable()->label('Tgl Faktur'),
                TextColumn::make('no_faktur')->searchable()->placeholder('-'),
                TextColumn::make('supplier.nama_supplier')->searchable()->sortable(),
                TextColumn::make('items_count')->counts('items')->label('Jml Item')->alignCenter(),
                TextColumn::make('total_faktur')->money('IDR', locale: 'id_ID')->weight('bold')->label('Total Belanja'),
                TextColumn::make('status_pembayaran')->badge()
                    ->color(fn (string $state): string => match ($state) { 'lunas' => 'success', 'belum_lunas' => 'danger', }),
            ])
            ->actions([
                // --- TOMBOL LUNASI (BARU) ---
                Tables\Actions\Action::make('pelunasan')
                    ->label('Lunasi')
                    ->icon('heroicon-o-check-circle') // Ikon Centang
                    ->color('success') // Warna Hijau
                    ->visible(fn (BarangMasuk $record) => $record->status_pembayaran === 'belum_lunas') // Hanya muncul jika Belum Lunas
                    ->requiresConfirmation()
                    ->modalHeading('Konfirmasi Pelunasan')
                    ->modalDescription('Apakah Anda yakin ingin mengubah status transaksi ini menjadi Lunas?')
                    ->modalSubmitActionLabel('Ya, Lunasi')
                    ->action(function (BarangMasuk $record) {
                        $record->update(['status_pembayaran' => 'lunas']);
                        Notification::make()->title('Status berhasil diubah menjadi Lunas')->success()->send();
                    }),
                // -----------------------------

                Tables\Actions\ViewAction::make()->label('Detail')->modalHeading('Rincian Barang Masuk')->modalWidth('4xl'),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([ Tables\Actions\DeleteBulkAction::make() ]);
    }

    // --- BAGIAN DETAIL (TIDAK BERUBAH) ---
    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                InfoSection::make('Informasi Transaksi')->schema([
                    InfoGrid::make(3)->schema([
                        TextEntry::make('no_faktur')->label('No. Faktur')->placeholder('-'),
                        TextEntry::make('tgl_faktur')->date('d F Y')->label('Tanggal Faktur'),
                        TextEntry::make('supplier.nama_supplier')->label('Supplier')->weight('bold'),
                    ]),
                    InfoGrid::make(3)->schema([
                        TextEntry::make('status_pembayaran')->badge()->color(fn (string $state) => match ($state) { 'lunas' => 'success', 'belum_lunas' => 'danger' }),
                        TextEntry::make('tgl_jatuh_tempo')->date('d F Y')->label('Jatuh Tempo'),
                        TextEntry::make('created_at')->dateTime('d M Y H:i')->label('Dibuat Pada'),
                    ]),
                ]),

                InfoSection::make('Rincian Barang')->schema([
                    InfoGrid::make(12)
                        ->extraAttributes(['class' => 'border-b pb-2 mb-2 font-bold text-sm text-gray-500'])
                        ->schema([
                            TextEntry::make('h1')->default('Nama Barang')->label('')->columnSpan(4),
                            TextEntry::make('h2')->default('Expired')->label('')->columnSpan(2),
                            TextEntry::make('h3')->default('Qty')->label('')->alignCenter()->columnSpan(1),
                            TextEntry::make('h4')->default('Harga Satuan')->label('')->alignRight()->columnSpan(2),
                            TextEntry::make('h5')->default('Subtotal')->label('')->alignRight()->columnSpan(3),
                        ]),

                    RepeatableEntry::make('items')->label('')->contained(false)->schema([
                        InfoGrid::make(12)->schema([
                            TextEntry::make('dataBarang.nama_barang')->hiddenLabel()->columnSpan(4), 
                            TextEntry::make('expired_date')->date('d/m/Y')->hiddenLabel()->columnSpan(2),
                            TextEntry::make('jumlah')->hiddenLabel()->alignCenter()->columnSpan(1),
                            TextEntry::make('harga_beli')->money('IDR')->hiddenLabel()->alignRight()->columnSpan(2),
                            TextEntry::make('subtotal')
                                ->state(fn ($record) => $record->jumlah * $record->harga_beli)
                                ->money('IDR')->weight('bold')->hiddenLabel()->alignRight()->columnSpan(3),
                        ]),
                    ])
                ]),

                InfoSection::make()->schema([
                    TextEntry::make('total_faktur')->label('GRAND TOTAL')->money('IDR')->size(TextEntry\TextEntrySize::Large)->weight('bold')->alignRight()->color('success'),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBarangMasuks::route('/'),
            'create' => Pages\CreateBarangMasuk::route('/create'),
            'edit' => Pages\EditBarangMasuk::route('/{record}/edit'),
        ];
    }


    // tong di bere akses kasir euy
    public static function canViewAny(): bool
{
    return auth()->user()->isAdmin();
}
}