<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\DetailPenjualan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Filament\Widgets\Concerns\InteractsWithPageFilters; // <--- WAJIB ADA

class ProductTerlaris extends ChartWidget
{
    use InteractsWithPageFilters; // <--- AKTIFKAN KONEKSI FILTER

    protected static ?string $heading = 'Top 10 Produk Terlaris';
    protected static ?int $sort = 3;
    protected static ?string $maxHeight = '300px';

    protected function getData(): array
    {
        // AMBIL DATA DARI FILTER DASHBOARD (Bukan dari request URL lagi)
        $filter = $this->filters['tipe_filter'] ?? 'harian';
        $tanggalInput = $this->filters['tanggal'] ?? now();
        $bulan = $this->filters['bulan'] ?? now()->month;
        $tahun = $this->filters['tahun'] ?? now()->year;

        $query = DetailPenjualan::query()
            ->join('penjualans', 'detail_penjualans.penjualan_id', '=', 'penjualans.id')
            ->join('data_barangs', 'detail_penjualans.data_barang_id', '=', 'data_barangs.id')
            ->select('data_barangs.nama_barang', DB::raw('SUM(detail_penjualans.jumlah) as total_qty'))
            ->groupBy('data_barangs.id', 'data_barangs.nama_barang');

        // TERAPKAN LOGIKA FILTER BERDASARKAN INPUT USER
        if ($filter === 'harian') {
            $query->whereDate('penjualans.tgl_transaksi', Carbon::parse($tanggalInput));
        } 
        elseif ($filter === 'mingguan') {
            $date = Carbon::parse($tanggalInput);
            $start = $date->copy()->startOfWeek();
            $end = $date->copy()->endOfWeek();
            $query->whereBetween('penjualans.tgl_transaksi', [$start, $end]);
        }
        elseif ($filter === 'bulanan') {
            $query->whereMonth('penjualans.tgl_transaksi', $bulan)
                  ->whereYear('penjualans.tgl_transaksi', $tahun);
        } 
        elseif ($filter === 'tahunan') {
            $query->whereYear('penjualans.tgl_transaksi', $tahun);
        }

        $results = $query->orderByDesc('total_qty')->limit(10)->get();

        return [
            'datasets' => [[
                'label' => 'Jumlah Terjual (Pcs)',
                'data' => $results->pluck('total_qty')->toArray(),
                'backgroundColor' => '#F59E0B',
                'borderColor' => '#F59E0B',
            ]],
            'labels' => $results->pluck('nama_barang')->toArray(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}