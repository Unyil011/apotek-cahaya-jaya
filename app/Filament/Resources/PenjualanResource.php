<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PenjualanResource\Pages;
use App\Models\Penjualan;
use App\Models\DataBarang;
use Filament\Resources\Resource;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Infolists\Infolist;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\Grid;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
// IMPORT PENTING UNTUK EXPORT
use App\Exports\PenjualanExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Collection;

class PenjualanResource extends Resource
{
    protected static ?string $model = Penjualan::class;
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $navigationLabel = 'Laporan Penjualan';
    protected static ?string $pluralModelLabel = 'Riwayat Transaksi';
    protected static ?string $modelLabel = 'Transaksi';
    protected static ?string $navigationGroup = 'Manajemen Barang';

    // --- BAGIAN INPUT TRANSAKSI (FORM) ---
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Pembayaran')
                    ->schema([
                        Forms\Components\TextInput::make('grand_total')
                            ->label('Total Harus Dibayar')->numeric()->prefix('Rp')->disabled()->dehydrated()->live(),
                        Forms\Components\TextInput::make('uang_bayar')
                            ->label('Uang Bayar')->numeric()->required()->prefix('Rp')->live(onBlur: true)
                            ->afterStateUpdated(function ($state, $set, $get) {
                                $total = (int) $get('grand_total') ?? 0;
                                $bayar = (int) $state ?? 0;
                                $set('kembalian', $bayar - $total);
                            })
                            ->suffixAction(
                                Forms\Components\Actions\Action::make('setUangPas')
                                    ->label('UANG PAS')->icon('heroicon-m-banknotes')->color('success')
                                    ->action(function ($set, $get) {
                                        $total = $get('grand_total') ?? 0;
                                        $set('uang_bayar', $total);
                                        $set('kembalian', 0);
                                    })
                            ),
                        Forms\Components\TextInput::make('kembalian')
                            ->label('Kembalian')->numeric()->readOnly()->prefix('Rp')->placeholder('0')->dehydrated(),
                    ])->columns(3)
            ]);
    }

    // --- BAGIAN DETAIL (INFOLIST) ---
    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Section::make('INFORMASI NOTA')->schema([
                    Grid::make(3)->schema([
                        TextEntry::make('kode_transaksi')->label('No. Resi')->weight('bold')->color('primary'),
                        TextEntry::make('tgl_transaksi')->label('Waktu Transaksi')->dateTime('d M Y H:i'),
                        TextEntry::make('user.name')->label('Kasir'),
                    ]),
                    Grid::make(4)->schema([
                        TextEntry::make('tipe_harga')->label('Pembeli')->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'umum' => 'gray', 'perawat' => 'info', 'apotek' => 'warning', default => 'primary',
                            })
                            ->formatStateUsing(fn (string $state): string => ucfirst($state)),
                        TextEntry::make('nama_pembeli')->label('Pelanggan'),
                        TextEntry::make('nomor_hp')->label('No. HP')->default('-'),
                        TextEntry::make('alamat')->label('Alamat')->default('-'),
                    ])->extraAttributes(['class' => 'mt-4 pt-4 border-t border-dashed border-gray-300']),
                ]),
                Section::make('DAFTAR BARANG BELANJA')->schema([
                    ViewEntry::make('detailPenjualans')->label('')->view('filament.infolists.components.tabel-struk'),
                ]),
                Section::make()->schema([
                    Grid::make(3)->schema([
                        TextEntry::make('total_harga')->label('Total Harga')->money('IDR'),
                        TextEntry::make('diskon')->label('Diskon')->suffix('%'),
                        TextEntry::make('grand_total')->label('TOTAL BAYAR')->money('IDR')->weight('black')->color('success')->size('lg'),
                    ]),
                ]),
            ]);
    }

    // --- BAGIAN TABEL (FILTER & EXPORT DISINI) ---
    public static function table(Table $table): Table
    {
        return $table
            ->query(Penjualan::query()->with(['user'])) 
            ->columns([
                Tables\Columns\TextColumn::make('kode_transaksi')->label('No. Resi')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('tgl_transaksi')->label('Tanggal & Jam')->dateTime('d M Y H:i')->sortable(),
                Tables\Columns\TextColumn::make('tipe_harga')->label('Pembeli')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'umum' => 'gray', 'perawat' => 'info', 'apotek' => 'warning', default => 'primary',
                    })
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))->sortable(),
                Tables\Columns\TextColumn::make('nama_pembeli')->label('Nama Pembeli')->searchable(),
                Tables\Columns\TextColumn::make('grand_total')->label('Total Bayar')->money('IDR', locale: 'id_ID')->weight('bold')->color('success'),
                Tables\Columns\TextColumn::make('uang_bayar')->label('Uang Bayar')->money('IDR'),
                Tables\Columns\TextColumn::make('user.name')->label('Kasir'),
            ])
            ->defaultSort('tgl_transaksi', 'desc')

            // 1. FILTER CANGGIH (HARIAN / MINGGUAN / BULANAN)
            ->filters([
                Tables\Filters\Filter::make('periode')
                    ->form([
                        Forms\Components\Select::make('jenis')->label('Jenis Laporan')
                            ->options(['harian' => 'Harian', 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan', 'tahunan' => 'Tahunan'])
                            ->default('harian')->live(),
                        Forms\Components\DatePicker::make('tanggal')->label('Pilih Tanggal')->default(now())
                            ->visible(fn (Forms\Get $get) => in_array($get('jenis'), ['harian', 'mingguan'])),
                        Forms\Components\Select::make('bulan')
                            ->options([1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'])
                            ->default(now()->month)->visible(fn (Forms\Get $get) => $get('jenis') === 'bulanan'),
                        Forms\Components\Select::make('tahun')
                            ->options(array_combine(range(now()->year, 2020), range(now()->year, 2020)))
                            ->default(now()->year)->visible(fn (Forms\Get $get) => in_array($get('jenis'), ['bulanan', 'tahunan'])),
                    ])
                    ->query(function ($query, array $data) {
                        $jenis = $data['jenis'] ?? null;
                        if ($jenis === 'harian' && !empty($data['tanggal'])) $query->whereDate('tgl_transaksi', $data['tanggal']);
                        if ($jenis === 'mingguan' && !empty($data['tanggal'])) {
                            $start = \Carbon\Carbon::parse($data['tanggal'])->startOfWeek();
                            $end = \Carbon\Carbon::parse($data['tanggal'])->endOfWeek();
                            $query->whereBetween('tgl_transaksi', [$start, $end]);
                        }
                        if ($jenis === 'bulanan' && !empty($data['bulan']) && !empty($data['tahun'])) $query->whereMonth('tgl_transaksi', $data['bulan'])->whereYear('tgl_transaksi', $data['tahun']);
                        if ($jenis === 'tahunan' && !empty($data['tahun'])) $query->whereYear('tgl_transaksi', $data['tahun']);
                    })
                    ->indicateUsing(function (array $data): ?string {
                        return $data['jenis'] ? 'Periode: ' . ucfirst($data['jenis']) : null;
                    })
            ])

            ->actions([
                // 1. TOMBOL DETAIL (Ikon Mata)
                Tables\Actions\ViewAction::make()
                    ->label('Detail')
                    ->iconButton(), // Tampil Ikon Saja

                // 2. TOMBOL CETAK (Ikon Printer) - BARU
                Tables\Actions\Action::make('cetak')
                    ->label('Cetak Struk')
                    ->icon('heroicon-o-printer')
                    ->color('info')
                    ->iconButton() // Tampil Ikon Saja
                    ->url(fn (Penjualan $record) => route('cetak.struk', $record->id))
                    ->openUrlInNewTab(), // Buka tab baru (sesuai request)

                // 3. TOMBOL RETURN (Ikon Panah Putar)
                Tables\Actions\DeleteAction::make()
                    ->label('Return')
                    ->icon('heroicon-o-arrow-path')
                    ->color('danger')
                    ->iconButton() // Tampil Ikon Saja
                    ->modalHeading('Return Transaksi Penjualan')
                    ->modalDescription('Apakah Anda yakin? Stok barang akan DIKEMBALIKAN ke data barang dan transaksi ini akan dihapus permanen.')
                    ->before(function (Penjualan $record) {
                        foreach ($record->detailPenjualans as $item) {
                            $barang = DataBarang::find($item->data_barang_id);
                            if ($barang) $barang->increment('jumlah_stok', $item->jumlah);
                        }
                    })
                    ->after(fn () => Notification::make()->title('Barang Berhasil Di-Return')->success()->send()),
            ])

            // 2. TOMBOL EXPORT EXCEL (BULK ACTION)
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\BulkAction::make('export_excel')
                        ->label('Export Excel')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('success')
                        ->action(function (Collection $records) {
                            return Excel::download(new PenjualanExport($records), 'Laporan-Penjualan-' . now()->format('Y-m-d_Hi') . '.xlsx');
                        })
                        ->deselectRecordsAfterCompletion()
                ]),
            ]);
    }

    public static function getPages(): array { return ['index' => Pages\ListPenjualans::route('/')]; }
}