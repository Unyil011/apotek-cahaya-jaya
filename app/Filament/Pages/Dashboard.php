<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Grid;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Illuminate\Contracts\Support\Htmlable;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    // Navigasi Sidebar
    protected static ?string $navigationLabel = 'Dashboard';
    protected static ?string $navigationIcon = 'heroicon-o-home';

    // Menghilangkan judul di header agar bersih
    public function getHeading(): string | Htmlable
    {
        return ''; 
    }

    public function filtersForm(Form $form): Form
    {
        return $form
            ->schema([
                // Menggunakan Grid tanpa Section agar transparan dan menyatu dengan background
                Grid::make([
                    'default' => 1,
                    'sm' => 2,
                    'md' => 3,
                    'lg' => 4,
                ])
                ->schema([
                    // Filter Tipe
                    Select::make('tipe_filter')
                        ->label('') // Hilangkan label teks
                        ->placeholder('Periode')
                        ->prefixIcon('heroicon-m-funnel') // Ikon Corong
                        ->options([
                            'harian' => 'Harian',
                            'mingguan' => 'Mingguan',
                            'bulanan' => 'Bulanan',
                            'tahunan' => 'Tahunan',
                        ])
                        ->default('harian')
                        ->selectablePlaceholder(false)
                        ->live(),

                    // Filter Tanggal (Hanya muncul di Harian/Mingguan)
                    DatePicker::make('tanggal')
                        ->label('')
                        ->placeholder('Pilih Tanggal')
                        ->prefixIcon('heroicon-m-calendar') // Ikon Kalender
                        ->default(now())
                        ->hidden(fn (Get $get) => in_array($get('tipe_filter'), ['bulanan', 'tahunan'])),

                    // Filter Bulan (Hanya muncul di Bulanan)
                    Select::make('bulan')
                        ->label('')
                        ->placeholder('Pilih Bulan')
                        ->prefixIcon('heroicon-m-calendar-days')
                        ->options([
                            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                        ])
                        ->default(now()->month)
                        ->visible(fn (Get $get) => $get('tipe_filter') === 'bulanan'),

                    // Filter Tahun (Muncul di Bulanan & Tahunan)
                    Select::make('tahun')
                        ->label('')
                        ->placeholder('Pilih Tahun')
                        ->prefixIcon('heroicon-m-clock') // Ikon Jam/Waktu
                        ->options(array_combine(range(now()->year, 2020), range(now()->year, 2020)))
                        ->default(now()->year)
                        ->visible(fn (Get $get) => in_array($get('tipe_filter'), ['bulanan', 'tahunan'])),
                ])
            ]);
    }
}