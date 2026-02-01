<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\Penjualan;
use Illuminate\Support\Carbon;
use Filament\Widgets\Concerns\InteractsWithPageFilters; // <--- WAJIB

class IncomeChart extends ChartWidget
{
    use InteractsWithPageFilters; // <--- WAJIB

    protected static ?string $heading = 'Grafik Pendapatan';
    protected static ?int $sort = 2;

    protected function getData(): array
    {
        // AMBIL DATA DARI FILTER DI ATAS
        $filter = $this->filters['tipe_filter'] ?? 'harian';
        $tanggalInput = $this->filters['tanggal'] ?? now();
        $bulan = $this->filters['bulan'] ?? now()->month;
        $tahun = $this->filters['tahun'] ?? now()->year;

        $data = [];
        $labels = [];
        $query = Penjualan::query();

        // LOGIKA FILTER
        if ($filter === 'harian') {
            $selectedDate = Carbon::parse($tanggalInput);
            $penjualan = $query->whereDate('tgl_transaksi', $selectedDate)->get();
            for ($jam = 0; $jam < 24; $jam++) {
                $labels[] = str_pad($jam, 2, '0', STR_PAD_LEFT) . ':00';
                $total = $penjualan->filter(fn ($row) => Carbon::parse($row->tgl_transaksi)->hour == $jam)->sum('grand_total');
                $data[] = $total;
            }
        } 
        elseif ($filter === 'mingguan') {
            $date = Carbon::parse($tanggalInput);
            $start = $date->copy()->startOfWeek();
            $end = $date->copy()->endOfWeek();
            $penjualan = $query->whereBetween('tgl_transaksi', [$start, $end])->get();
            for ($i = 0; $i < 7; $i++) {
                $day = $start->copy()->addDays($i);
                $labels[] = $day->isoFormat('dddd');
                $total = $penjualan->filter(fn ($row) => Carbon::parse($row->tgl_transaksi)->isSameDay($day))->sum('grand_total');
                $data[] = $total;
            }
        }
        elseif ($filter === 'bulanan') {
            $penjualan = $query->whereMonth('tgl_transaksi', $bulan)->whereYear('tgl_transaksi', $tahun)->get();
            $days = Carbon::createFromDate($tahun, $bulan)->daysInMonth;
            for ($d = 1; $d <= $days; $d++) {
                $labels[] = (string)$d;
                $total = $penjualan->filter(fn ($row) => Carbon::parse($row->tgl_transaksi)->day == $d)->sum('grand_total');
                $data[] = $total;
            }
        }
        elseif ($filter === 'tahunan') {
            $penjualan = $query->whereYear('tgl_transaksi', $tahun)->get();
            for ($m = 1; $m <= 12; $m++) {
                $labels[] = Carbon::create()->month($m)->isoFormat('MMM');
                $total = $penjualan->filter(fn ($row) => Carbon::parse($row->tgl_transaksi)->month == $m)->sum('grand_total');
                $data[] = $total;
            }
        }

        return [
            'datasets' => [[
                'label' => 'Pendapatan (Rp)',
                'data' => $data,
                'borderColor' => '#3b82f6',
                'backgroundColor' => 'rgba(59, 130, 246, 0.1)',
                'fill' => 'start',
                'tension' => 0.4,
            ]],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}