<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Components\Card;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Grid;
use Filament\Tables;
use Filament\Forms\Form;
use App\Models\DataBarang;
use App\Models\Supplier; 
use Filament\Tables\Table;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use App\Filament\Resources\DataBarangResource\Pages;
use Illuminate\Support\Carbon;
use Filament\Tables\Filters\SelectFilter;

// --- IMPORT BARU UNTUK EXPORT EXCEL ---
use App\Exports\DataBarangExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Collection;

class DataBarangResource extends Resource
{
    protected static ?string $model = DataBarang::class;
    protected static ?string $navigationIcon = 'heroicon-o-table-cells';
    protected static ?string $navigationLabel = 'Data Barang';
    protected static ?string $pluralModelLabel = 'Data Barang';
    protected static ?string $modelLabel = 'Barang';
    protected static ?string $navigationGroup = 'Manajemen Barang';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Card::make()
                    ->schema([
                        // --- BAGIAN 1: IDENTITAS BARANG ---
                        Grid::make(2)->schema([
                            Forms\Components\TextInput::make('kode_barang')
                                ->placeholder('Masukan kode barang....')
                                ->label('Kode Barang')
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->autocomplete(false),

                            Forms\Components\TextInput::make('nama_barang')
                                ->label('Nama Barang')
                                ->placeholder('Masukan Nama barang....')
                                ->required()
                                ->maxLength(100)
                                ->autocomplete(false),

                            Forms\Components\Select::make('jenis_barang')
                                ->label('Jenis Barang')
                                ->options([
                                    'satuan' => 'Satuan',
                                    'box' => 'Box',
                                ])
                                ->required()
                                ->reactive(),

                            Forms\Components\TextInput::make('jumlah_box')
                                ->label('Jumlah Box')
                                ->numeric()
                                ->minValue(1)
                                ->visible(fn($get) => $get('jenis_barang') === 'box')
                                ->reactive()
                                ->dehydrated(false)
                                ->afterStateUpdated(function ($state, callable $set, $get) {
                                    $isiPerBox = (int) ($get('isi_per_box') ?? 1);
                                    $jumlahBox = (int) ($state ?? 0);
                                    $set('jumlah_stok', $jumlahBox * $isiPerBox);
                                }),

                            Forms\Components\TextInput::make('isi_per_box')
                                ->label('Isi per Box')
                                ->numeric()
                                ->minValue(1)
                                ->visible(fn ($get) => $get('jenis_barang') === 'box')
                                ->helperText('Wajib diisi jika jenis barang adalah box.')
                                ->reactive()
                                ->afterStateUpdated(function ($state, callable $set, $get) {
                                    $jumlahBox = (int) ($get('jumlah_box') ?? 0);
                                    $isi = (int) ($state ?? 1);
                                    $set('jumlah_stok', $jumlahBox * $isi);
                                }),

                            Forms\Components\Select::make('jenis_kemasan')
                                ->label('Jenis Kemasan')
                                ->options([
                                    'satuan' => 'Satuan',
                                    'strip' => 'Strip',
                                    'salep' => 'Tube',
                                    'botol' => 'Botol',
                                    'kaleng' => 'Kaleng',
                                    'krim' => 'Krim',
                                    'bebas' => 'Bebas',
                                ])
                                ->required(),

                            Forms\Components\TextInput::make('jumlah_stok')
                                ->label('Total Stok (Satuan Terkecil)')
                                ->numeric()
                                ->default(0)
                                ->required(),

                            Forms\Components\DatePicker::make('tgl_kadaluarsa')
                                ->label('Tanggal Kadaluarsa')
                                ->placeholder('Pilih tanggal...')
                                ->native(false)
                                ->displayFormat('d/m/Y')
                                ->closeOnDateSelection(),
                            
                            Forms\Components\Select::make('supplier_id')
                                ->label('Supplier / Reseler')
                                ->relationship('supplier', 'nama_supplier')
                                ->searchable()
                                ->preload()
                                ->createOptionForm([
                                    Forms\Components\TextInput::make('nama_supplier')->required(),
                                    Forms\Components\TextInput::make('lama_tempo')->numeric()->default(0)->label('Tempo (Hari)'),
                                ]),
                        ]),

                        // --- BAGIAN 2: MANAJEMEN HARGA ---
                        Section::make('Manajemen Harga & Margin')
                            ->description('Masukkan Modal dan Persentase Margin, Harga Jual akan terhitung otomatis.')
                            ->schema([
                                Forms\Components\TextInput::make('harga_beli')
                                    ->label('Harga Beli (Modal)')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                        $beli = (int) $state;
                                        $set('harga_jual', $beli + ($beli * ((float)$get('margin_1') / 100)));
                                        $set('harga_jual_2', $beli + ($beli * ((float)$get('margin_2') / 100)));
                                        $set('harga_jual_3', $beli + ($beli * ((float)$get('margin_3') / 100)));
                                    })
                                    ->columnSpanFull(),

                                Grid::make(2)->schema([
                                    Forms\Components\TextInput::make('margin_1')
                                        ->label('Margin Umum (%)')
                                        ->suffix('%')
                                        ->numeric()
                                        ->default(0)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                            $beli = (int) $get('harga_beli');
                                            $set('harga_jual', $beli + ($beli * ((float)$state / 100)));
                                        }),
                                    Forms\Components\TextInput::make('harga_jual')->label('Harga Umum')->numeric()->prefix('Rp')->readOnly(),
                                ]),

                                Grid::make(2)->schema([
                                    Forms\Components\TextInput::make('margin_2')
                                        ->label('Margin Perawat (%)')
                                        ->suffix('%')
                                        ->numeric()
                                        ->default(0)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                            $beli = (int) $get('harga_beli');
                                            $set('harga_jual_2', $beli + ($beli * ((float)$state / 100)));
                                        }),
                                    Forms\Components\TextInput::make('harga_jual_2')->label('Harga Perawat')->numeric()->prefix('Rp')->readOnly(),
                                ]),

                                Grid::make(2)->schema([
                                    Forms\Components\TextInput::make('margin_3')
                                        ->label('Margin Apotek (%)')
                                        ->suffix('%')
                                        ->numeric()
                                        ->default(0)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                            $beli = (int) $get('harga_beli');
                                            $set('harga_jual_3', $beli + ($beli * ((float)$state / 100)));
                                        }),
                                    Forms\Components\TextInput::make('harga_jual_3')->label('Harga Apotek')->numeric()->prefix('Rp')->readOnly(),
                                ]),
                            ]),
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nomor_urut')
                    ->label('No.')
                    ->getStateUsing(static function (\stdClass $rowLoop, \Filament\Tables\Contracts\HasTable $livewire) {
                        return (string) (
                            $rowLoop->iteration +
                            ((int) $livewire->tableRecordsPerPage * ($livewire->getPage() - 1))
                        );
                    }),
                TextColumn::make('kode_barang')->label('Kode Brg')->searchable(),
                TextColumn::make('nama_barang')->label('Nama Brg')->searchable()->sortable(),
                TextColumn::make('jenis_barang')->label('Jenis Brg'),
                TextColumn::make('jenis_kemasan')->label('Kemasan'),
                TextColumn::make('jumlah_stok')
                    ->label('Jumlah Stok')
                    ->getStateUsing(function (DataBarang $record) {
                        $totalStok = (int) ($record->jumlah_stok ?? 0);
                        $isiPerBox = (int) ($record->isi_per_box ?? 0);

                        if ($record->jenis_barang === 'box' && $isiPerBox > 0) {
                            $box = intdiv($totalStok, $isiPerBox);
                            $sisa = $totalStok % $isiPerBox;
                            return "{$box} Box {$sisa} " . ($record->jenis_kemasan ?? '');
                        }
                        return "{$totalStok} " . ($record->jenis_kemasan ?? '');
                    })
                    ->sortable()
                    ->alignCenter(),
                TextColumn::make('harga_beli')->label('Hrg Beli')->numeric()->prefix('Rp'),
                TextColumn::make('harga_jual')->label('Hrg Umum')->numeric()->prefix('Rp'),
                TextColumn::make('harga_jual_2')->label('Hrg Perawat')->numeric()->prefix('Rp'),
                TextColumn::make('harga_jual_3')->label('Hrg Apotek')->numeric()->prefix('Rp'),
                
                TextColumn::make('supplier.nama_supplier')
                    ->label('Supplier')
                    ->searchable()
                    ->sortable()
                    ->placeholder('-'),
                
                TextColumn::make('tgl_kadaluarsa') 
                    ->label('Tgl Kadaluarsa')
                    ->date('d M Y')
                    ->sortable()
                    ->color(fn ($state): string => 
                        ($state && Carbon::parse($state)->isBefore(now()->addMonth())) 
                            ? 'danger' 
                            : 'success'
                    )
                    ->weight(fn ($state) => 
                        ($state && Carbon::parse($state)->isBefore(now()->addMonth())) 
                            ? 'bold' : 'normal'
                    ),
                
                TextColumn::make('barcode_gambar')
                    ->label('Barcode')
                    ->html()
                    ->getStateUsing(function ($record) {
                        $dns1d = new \Milon\Barcode\DNS1D();
                        $dns1d->setStorPath(storage_path('framework/barcodes/'));
                        $kode = (string) ($record->kode_barang ?? $record->id); 
                        return $dns1d->getBarcodeHTML($kode, 'C128', 1, 40);
                    }),
            ])
            ->filters([
                SelectFilter::make('supplier_id')
                    ->label('Filter Supplier')
                    ->relationship('supplier', 'nama_supplier')
                    ->searchable()
                    ->preload(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                // Tombol Hapus Satuan: Disembunyikan jika user adalah Kasir
                Tables\Actions\DeleteAction::make()
                    ->hidden(fn () => auth()->user()->isKasir()),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    // Tombol Hapus Masal: Hanya muncul jika user adalah Admin
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn () => auth()->user()->isAdmin()),
                    
                    // Tombol Print Barcode (Boleh untuk Kasir)
                    Tables\Actions\BulkAction::make('printSelected')
                        ->label('Print Barcode')
                        ->icon('heroicon-o-printer')
                        ->action(function (\Illuminate\Support\Collection $records) {
                            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('barcode', ['dataBarang' => $records])
                                ->setPaper('a4', 'portrait');
                            return response()->streamDownload(fn() => print($pdf->output()), 'barcode_selected.pdf');
                        }),

                    // Tombol Export Excel (Boleh untuk Kasir)
                    Tables\Actions\BulkAction::make('export_excel')
                        ->label('Export Excel')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('success')
                        ->action(function (Collection $records) {
                            return Excel::download(
                                new DataBarangExport($records), 
                                'Data-Barang-' . now()->format('Y-m-d_Hi') . '.xlsx'
                            );
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDataBarangs::route('/'),
            'create' => Pages\CreateDataBarang::route('/create'),
            'edit' => Pages\EditDataBarang::route('/{record}/edit'),
        ];
    }
}