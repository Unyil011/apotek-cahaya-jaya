<?php

namespace App\Filament\Pages;

use App\Models\DataBarang;
use App\Models\DetailPenjualan;
use App\Models\Penjualan;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Notifications\Actions\Action;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\Support\Htmlable;

class Kasir extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-computer-desktop';
    protected static ?string $navigationLabel = 'Penjualan (POS)';
    protected static ?string $title = 'Halaman Penjualan';
    protected static string $view = 'filament.pages.kasir';

    public ?array $data = [];

    public function mount(): void
    {
        $this->resetForm();
    }

    public function resetForm(): void
    {
        $this->data = [
            'kode_transaksi' => 'TRX-' . date('YmdHis'),
            'tgl_transaksi' => now()->toDateTimeString(), 
            'nama_pembeli' => 'Umum',
            'tipe_harga' => 'umum',
            'nomor_hp' => null,
            'alamat' => null,
            'detailPenjualans' => [
                ['data_barang_id' => null, 'jumlah' => 1, 'harga_satuan' => 0, 'subtotal' => 0]
            ],
            'diskon' => 0,
            'total_harga' => 0,
            'grand_total' => 0,
            'uang_bayar' => 0,
            'kembalian' => 0,
        ];
        $this->form->fill($this->data);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Grid::make(12)->schema([
                    // --- SISI KIRI: KERANJANG BELANJA ---
                    Grid::make(1)->schema([
                        Section::make('Daftar Belanja')
                            ->schema([
                                Repeater::make('detailPenjualans')
                                    ->label('')
                                    ->schema([
                                        Grid::make(12)->schema([
                                            Select::make('data_barang_id')
                                                ->label('Nama Barang')
                                                ->options(DataBarang::query()->where('jumlah_stok', '>', 0)->pluck('nama_barang', 'id'))
                                                ->searchable()->preload()->required()
                                                ->live() 
                                                ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                                ->columnSpan(9)
                                                ->afterStateUpdated(function ($state, $set) {
                                                    $tipe = $this->data['tipe_harga'] ?? 'umum';
                                                    if ($state) {
                                                        $barang = DataBarang::find($state);
                                                        if ($barang) {
                                                            $harga = match ($tipe) {
                                                                'perawat' => $barang->harga_jual_2,
                                                                'apotek' => $barang->harga_jual_3,
                                                                default => $barang->harga_jual,
                                                            };
                                                            $set('harga_satuan', number_format($harga, 0, ',', '.'));
                                                        }
                                                    }
                                                    $this->updateTotals();
                                                }),

                                            TextInput::make('jumlah')
                                                ->label('Qty')
                                                ->numeric()->default(1)
                                                ->live(onBlur: true)
                                                ->columnSpan(3)
                                                ->afterStateUpdated(fn () => $this->updateTotals()),

                                            TextInput::make('harga_satuan')
                                                ->label('Harga Satuan')->prefix('Rp')->readOnly()->columnSpan(6),
                                            TextInput::make('subtotal')
                                                ->label('Subtotal')->prefix('Rp')->readOnly()->columnSpan(6),
                                        ])
                                    ])
                                    ->live()
                                    ->afterStateUpdated(fn () => $this->updateTotals())
                                    ->deleteAction(fn ($action) => $action->after(fn () => $this->updateTotals())),
                            ]),
                    ])->columnSpan(6),

                    // --- SISI KANAN: PEMBAYARAN ---
                    Grid::make(1)->schema([
                        Section::make('Informasi Pembayaran')
                            ->schema([
                                Grid::make(2)->schema([
                                    Select::make('tipe_harga')
                                        ->label('Pembeli')
                                        ->options([
                                            'umum' => 'Umum',
                                            'perawat' => 'Perawat',
                                            'apotek' => 'Apotek',
                                        ])
                                        ->default('umum')
                                        ->required()
                                        ->live()
                                        ->afterStateUpdated(fn () => $this->refreshPrices()),

                                    TextInput::make('kode_transaksi')
                                        ->label('No. Resi')
                                        ->disabled()
                                        ->dehydrated(),

                                    DateTimePicker::make('tgl_transaksi')
                                        ->label('Waktu')
                                        ->required()
                                        ->native(false)
                                        ->displayFormat('d/m/Y H:i')
                                        ->format('Y-m-d H:i:s'), 
                                    
                                    TextInput::make('nama_pembeli')
                                        ->label('Nama Pembeli')
                                        ->required()
                                        ->autocomplete(false),
                                    
                                    TextInput::make('nomor_hp')
                                        ->label('Nomor HP.')
                                        ->autocomplete(false),
                                    
                                    Textarea::make('alamat')
                                        ->label('Alamat')
                                        ->rows(1)
                                        ->autocomplete(false),

                                    Grid::make(2)->schema([
                                        TextInput::make('total_harga')->label('Total Harga')->prefix('Rp')->readOnly(),
                                        TextInput::make('diskon')
                                            ->label('Diskon (%)')->suffix('%')->numeric()->live(debounce: 500)
                                            ->afterStateUpdated(fn () => $this->updateTotals()),
                                        TextInput::make('grand_total')
                                            ->label('TOTAL BAYAR')
                                            ->prefix('Rp')->readOnly()->columnSpanFull()
                                            ->extraInputAttributes(['style' => 'font-size: 1.5rem; height: 3.5rem; font-weight: 800; color: #ffffff; background-color: #16a34a; text-align: right; border-radius: 8px;']),
                                        
                                        Placeholder::make('quick_cash')
                                            ->label('Pilihan Uang')
                                            ->columnSpanFull()
                                            ->content(fn () => view('filament.pages.components.quick-cash-buttons')),
                                        
                                        TextInput::make('uang_bayar')
                                            ->label('Uang Bayar')->prefix('Rp')->numeric()->live(onBlur: true)
                                            ->afterStateUpdated(fn () => $this->updateTotals()),
                                        TextInput::make('kembalian')
                                            ->label('Kembalian')->prefix('Rp')->readOnly()
                                            ->extraInputAttributes(['style' => 'font-weight: bold; color: #1d4ed8; font-size: 1.1rem;']),
                                    ])->columnSpanFull(), 
                                ]),
                            ]),
                    ])->columnSpan(6),
                ]),
            ])
            ->statePath('data');
    }

    public function refreshPrices(): void
    {
        $formState = $this->form->getRawState();
        $items = $formState['detailPenjualans'] ?? [];
        $tipe = $formState['tipe_harga'] ?? 'umum';

        foreach ($items as $key => $item) {
            if (!empty($item['data_barang_id'])) {
                $barang = DataBarang::find($item['data_barang_id']);
                if ($barang) {
                    $hargaBaru = match ($tipe) {
                        'perawat' => $barang->harga_jual_2,
                        'apotek' => $barang->harga_jual_3,
                        default => $barang->harga_jual,
                    };
                    $items[$key]['harga_satuan'] = number_format($hargaBaru, 0, ',', '.');
                }
            }
        }
        $this->data['tipe_harga'] = $tipe;
        $this->data['detailPenjualans'] = $items;
        $this->form->fill($this->data);
        $this->updateTotals();
    }

    public function setQuickCash($amount): void
    {
        $this->data['uang_bayar'] = (int) $amount;
        $this->updateTotals();
    }

    public function setUangPas(): void
    {
        $grandTotalRaw = $this->data['grand_total'] ?? '0';
        $grandTotalNumeric = (int) str_replace(['.', ','], '', (string) $grandTotalRaw);
        $this->data['uang_bayar'] = $grandTotalNumeric;
        $this->updateTotals();
    }

    public function updateTotals(): void
    {
        $formState = $this->form->getRawState();
        $items = $formState['detailPenjualans'] ?? [];
        $tipe = $formState['tipe_harga'] ?? 'umum';

        $totalKotor = 0;

        foreach ($items as $key => $item) {
            $qty = (int) ($item['jumlah'] ?? 0);
            $hargaRaw = $item['harga_satuan'] ?? '0';
            $harga = (int) str_replace(['.', ','], '', (string) $hargaRaw);
            
            if ($harga === 0 && !empty($item['data_barang_id'])) {
                $barang = DataBarang::find($item['data_barang_id']);
                if ($barang) {
                    $harga = match ($tipe) {
                        'perawat' => $barang->harga_jual_2,
                        'apotek' => $barang->harga_jual_3,
                        default => $barang->harga_jual,
                    };
                }
            }
            $subtotal = $harga * $qty;
            $totalKotor += $subtotal;

            $items[$key]['harga_satuan'] = number_format($harga, 0, ',', '.');
            $items[$key]['subtotal'] = number_format($subtotal, 0, ',', '.');
        }

        $diskonPersen = (int) ($this->data['diskon'] ?? 0);
        $potongan = $totalKotor * ($diskonPersen / 100);
        $grandTotal = (int) ($totalKotor - $potongan);

        $this->data['detailPenjualans'] = $items;
        $this->data['total_harga'] = number_format($totalKotor, 0, ',', '.');
        $this->data['grand_total'] = number_format($grandTotal, 0, ',', '.');

        $bayarRaw = $this->data['uang_bayar'] ?? 0;
        $bayar = (int) str_replace(['.', ','], '', (string) $bayarRaw);
        
        $kembali = $bayar - $grandTotal;
        $this->data['kembalian'] = number_format(max(0, $kembali), 0, ',', '.');
        
        $this->form->fill($this->data);
    }

    public function submit(): void
    {
        $formState = $this->form->getState();
        
        // 1. KITA TAMPUNG HASIL TRANSAKSINYA KE VARIABEL $penjualanBaru
        $penjualanBaru = DB::transaction(function () use ($formState) {
            $penjualan = Penjualan::create([
                'kode_transaksi' => $formState['kode_transaksi'],
                'tgl_transaksi' => $formState['tgl_transaksi'],
                'tipe_harga' => $formState['tipe_harga'] ?? 'umum',
                'nama_pembeli' => $formState['nama_pembeli'],
                'nomor_hp' => $formState['nomor_hp'] ?? null,
                'alamat' => $formState['alamat'] ?? null,
                'total_harga' => (int) str_replace('.', '', $formState['total_harga']),
                'diskon' => $formState['diskon'],
                'grand_total' => (int) str_replace('.', '', $formState['grand_total']),
                'uang_bayar' => (int) ($formState['uang_bayar'] ?? 0),
                'kembalian' => (int) str_replace('.', '', $formState['kembalian'] ?? 0),
                'user_id' => auth()->id(),
            ]);

            foreach ($formState['detailPenjualans'] as $item) {
                if ($item['data_barang_id']) {
                    $harga = (int) str_replace('.', '', $item['harga_satuan']);
                    $jumlah = (int) $item['jumlah'];

                    DetailPenjualan::create([
                        'penjualan_id' => $penjualan->id,
                        'data_barang_id' => $item['data_barang_id'],
                        'jumlah' => $jumlah,
                        'harga_satuan' => $harga,
                        'subtotal' => $harga * $jumlah,
                    ]);
                    DataBarang::find($item['data_barang_id'])->decrement('jumlah_stok', $jumlah);
                }
            }

            // PENTING: Kembalikan data penjualan agar bisa dibaca di luar transaction
            return $penjualan;
        });

        // 2. TAMPILKAN NOTIFIKASI DENGAN TOMBOL PRINT
        Notification::make()
            ->title('Transaksi Berhasil!')
            ->success()
            ->body('Apakah mau cetak struk?')
            ->persistent()
            ->actions([
                // Tombol Cetak
                Action::make('cetak')
                    ->label('🖨️ Cetak Struk')
                    ->button()
                    ->url(route('cetak.struk', $penjualanBaru->id)) // Arahkan ke ID yg baru dibuat
                    ->openUrlInNewTab() // Buka tab baru
                    ->close(),
                
                // Tombol Batal
                Action::make('tutup')
                    ->label('Tidak')
                    ->color('gray')
                    ->close(),
            ])
            ->send();

        // 3. Reset Form
        $this->resetForm();
    }


      public function getHeading(): string | Htmlable
    {
        return '';
    }
}