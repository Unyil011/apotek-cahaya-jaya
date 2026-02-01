<?php

namespace App\Filament\Widgets;

use App\Models\Penjualan;
use App\Models\DataBarang;
use App\Models\DetailPenjualan;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Filament\Widgets\Concerns\InteractsWithPageFilters; 
use Illuminate\Support\Carbon;

class StatsOverview extends BaseWidget
{
    use InteractsWithPageFilters;

    protected function getStats(): array
    {
        // 1. Ambil data dari filter Dashboard
        $filter = $this->filters['tipe_filter'] ?? 'harian';
        $tanggalInput = $this->filters['tanggal'] ?? now();
        $bulan = $this->filters['bulan'] ?? now()->month;
        $tahun = $this->filters['tahun'] ?? now()->year;

        // 2. Query untuk Omset (Tabel Penjualans)
        $queryOmset = Penjualan::query();

        // 3. Query untuk Barang Terjual (Tabel Detail Penjualans)
        // Kita join ke tabel penjualans supaya bisa memfilter berdasarkan tgl_transaksi
        $queryTerjual = DetailPenjualan::query()
            ->join('penjualans', 'detail_penjualans.penjualan_id', '=', 'penjualans.id');

        // 4. Terapkan logika filter waktu ke kedua query
        if ($filter === 'harian') {
            $date = Carbon::parse($tanggalInput);
            $queryOmset->whereDate('tgl_transaksi', $date);
            $queryTerjual->whereDate('penjualans.tgl_transaksi', $date);
            $label = 'Hari Ini';
        } 
        elseif ($filter === 'mingguan') {
            $date = Carbon::parse($tanggalInput);
            $start = $date->startOfWeek()->toDateString();
            $end = $date->endOfWeek()->toDateString();
            
            $queryOmset->whereBetween('tgl_transaksi', [$start, $end]);
            $queryTerjual->whereBetween('penjualans.tgl_transaksi', [$start, $end]);
            $label = 'Minggu Ini';
        }
        elseif ($filter === 'bulanan') {
            $queryOmset->whereMonth('tgl_transaksi', $bulan)->whereYear('tgl_transaksi', $tahun);
            $queryTerjual->whereMonth('penjualans.tgl_transaksi', $bulan)->whereYear('penjualans.tgl_transaksi', $tahun);
            $label = 'Bulan Ini';
        } 
        elseif ($filter === 'tahunan') {
            $queryOmset->whereYear('tgl_transaksi', $tahun);
            $queryTerjual->whereYear('penjualans.tgl_transaksi', $tahun);
            $label = 'Tahun ' . $tahun;
        }

        // 5. Hitung nilai akhir
        $totalOmset = $queryOmset->sum('grand_total'); // Kolom grand_total di penjualans
        $totalItem = $queryTerjual->sum('detail_penjualans.jumlah') ?? 0; // Kolom jumlah di detail_penjualans

        return [
            Stat::make('Omset ' . $label, 'Rp ' . number_format($totalOmset, 0, ',', '.'))
                ->description('Total pendapatan kotor')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),

            Stat::make('Barang Terjual ' . $label, $totalItem . ' Pcs')
                ->description('Total item keluar')
                ->descriptionIcon('heroicon-m-shopping-cart')
                ->color('info'),

            Stat::make('Total Produk', DataBarang::count() . ' Jenis')
                ->description('Jumlah obat terdaftar')
                ->descriptionIcon('heroicon-m-beaker')
                ->color('warning'),
        ];
    }
}