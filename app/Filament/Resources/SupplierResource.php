<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SupplierResource\Pages;
use App\Models\Supplier;
use Filament\Forms;
use Filament\Forms\Components\Card;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;

class SupplierResource extends Resource
{
    protected static ?string $model = Supplier::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';
    
    protected static ?string $navigationLabel = 'Data Supplier';
    protected static ?string $modelLabel = 'Supplier';
    protected static ?string $pluralModelLabel = 'Data Supplier';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Grid::make(12)->schema([
                    // --- SISI KIRI: IDENTITAS SUPPLIER ---
                    Grid::make(1)->columnSpan(8)->schema([
                        Section::make('Identitas Supplier')
                            ->schema([
                                Forms\Components\TextInput::make('nama_supplier')
                                    ->label('Nama Perusahaan / Supplier')
                                    ->placeholder('Contoh: PT. Kimia Farma / Bpk. Budi')
                                    ->required()
                                    ->autocomplete('off')
                                    ->maxLength(255),
                                
                                Grid::make(2)->schema([
                                    Forms\Components\TextInput::make('nama_kontak')
                                        ->label('Nama Kontak (Sales)')
                                        ->placeholder('Nama orang yang bisa dihubungi')
                                        ->autocomplete('off')
                                        ->maxLength(255),
                                    
                                    Forms\Components\TextInput::make('nomor_hp')
                                        ->label('Nomor HP / WhatsApp')
                                        ->tel()
                                        ->autocomplete('off')
                                        ->placeholder('08xxxxxxxxxx'),
                                ]),

                                Forms\Components\Textarea::make('alamat')
                                    ->label('Alamat Lengkap')
                                    ->rows(3)
                                    ->autocomplete('off')
                                    ->columnSpanFull(),
                                
                                // --- PERBAIKAN: MENGGUNAKAN INPUT ANGKA UNTUK TEMPO ---
                                Forms\Components\TextInput::make('lama_tempo')
                                    ->label('Tempo Pembayaran Standar (Hari)')
                                    ->numeric() // Wajib Angka
                                    ->default(0)
                                    ->suffix('Hari')
                                    ->helperText('Isi 0 untuk Tunai/Cash. Isi 30 untuk 30 Hari.')
                                    ->required(),
                            ]),
                    ]),

                    // --- SISI KANAN: DATA KEUANGAN (BANK) ---
                    Grid::make(1)->columnSpan(4)->schema([
                        Section::make('Info Rekening')
                            ->description('Data untuk transfer pembayaran.')
                            ->schema([
                                Forms\Components\TextInput::make('nama_bank')
                                    ->label('Nama Bank')
                                    ->autocomplete('off')
                                    ->placeholder('BCA / BRI / Mandiri'),
                                
                                Forms\Components\TextInput::make('nomor_rekening')
                                    ->label('No. Rekening')
                                    ->autocomplete('off')
                                    ->numeric(),
                                
                                Forms\Components\TextInput::make('atas_nama_rekening')
                                    ->label('Atas Nama')
                                    ->autocomplete('off')
                                    ->placeholder('A.n Pemilik Rekening'),
                            ]),
                    ]),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama_supplier')
                    ->label('Nama Supplier')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                
                TextColumn::make('nama_kontak')
                    ->label('Kontak Sales')
                    ->searchable(),
                
                TextColumn::make('nomor_hp')
                    ->label('WhatsApp')
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->color('success')
                    ->copyable()
                    ->copyMessage('Nomor HP disalin!'),

                TextColumn::make('nama_bank')
                    ->label('Bank')
                    ->badge()
                    ->color('info')
                    ->separator('/')
                    ->formatStateUsing(fn ($record) => $record->nama_bank . ($record->nomor_rekening ? ' - ' . $record->nomor_rekening : '')),
                
                // --- PERBAIKAN TAMPILAN TABEL UNTUK TEMPO ANGKA ---
                TextColumn::make('lama_tempo')
                    ->label('Tempo')
                    ->formatStateUsing(fn ($state) => $state == 0 ? 'Cash / Tunai' : $state . ' Hari')
                    ->badge()
                    ->color(fn ($state) => $state == 0 ? 'success' : 'warning'),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSuppliers::route('/'),
            'create' => Pages\CreateSupplier::route('/create'),
            'edit' => Pages\EditSupplier::route('/{record}/edit'),
        ];
    }

    // jangan beri akses kasir euy
    public static function canViewAny(): bool
{
    return auth()->user()->isAdmin();
} 

}