<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents; // <--- Import Baru
use Maatwebsite\Excel\Events\AfterSheet;   // <--- Import Baru
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class PenjualanExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithEvents
{
    use Exportable;

    protected $records;
    protected $totalOmzet; // Variabel penampung total

    public function __construct(Collection $records)
    {
        $this->records = $records;
        // Hitung Total Pendapatan dari data yang difilter
        $this->totalOmzet = $records->sum('grand_total');
    }

    public function collection()
    {
        return $this->records;
    }

    public function headings(): array
    {
        return [
            'No. Resi',         
            'Pembeli',        
            'Nama Pembeli',   
            'Nama Barang',    
            'Jumlah',           
            'Total Harga',     
            'Waktu Transaksi', 
            'Kasir', 
        ];
    }

    public function map($penjualan): array
    {
        // Gabungkan detail barang dengan Enter (\n)
        $listNamaBarang = $penjualan->detailPenjualans->map(fn($d) => "- " . ($d->dataBarang->nama_barang ?? 'Item Terhapus'))->implode("\n");
        $listJumlah = $penjualan->detailPenjualans->map(fn($d) => $d->jumlah . " Pcs")->implode("\n");

        return [
            $penjualan->kode_transaksi,
            ucfirst($penjualan->tipe_harga ?? 'Umum'),
            $penjualan->nama_pembeli,
            $listNamaBarang,
            $listJumlah,
            'Rp ' . number_format($penjualan->grand_total, 0, ',', '.'), // Kolom F
            Carbon::parse($penjualan->tgl_transaksi)->format('d/m/Y H:i'),
            $penjualan->user->name ?? '-',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Wrap Text untuk kolom Barang & Jumlah
        $sheet->getStyle('D')->getAlignment()->setWrapText(true);
        $sheet->getStyle('E')->getAlignment()->setWrapText(true);
        $sheet->getStyle('A:H')->getAlignment()->setVertical(Alignment::VERTICAL_TOP);

        return [
            1 => ['font' => ['bold' => true]],
        ];
    }

    /**
     * LOGIKA BARIS TOTAL ADA DI SINI
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                // 1. Cari tahu baris terakhir (Jumlah Data + 1 Header + 1 Baris Baru)
                $barisTotal = $this->records->count() + 2;

                // 2. Tulis Label "TOTAL PENDAPATAN" di Kolom E (Jumlah)
                $event->sheet->setCellValue('E' . $barisTotal, 'TOTAL PENDAPATAN:');

                // 3. Tulis Angka Total di Kolom F (Total Harga)
                $event->sheet->setCellValue('F' . $barisTotal, 'Rp ' . number_format($this->totalOmzet, 0, ',', '.'));

                // 4. Kasih Styling (Tebal & Warna Kuning)
                $styleArray = [
                    'font' => [
                        'bold' => true,
                        'size' => 12,
                        'color' => ['rgb' => '000000'],
                    ],
                    'fill' => [
                        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                        'startColor' => ['argb' => 'FFFF00'], // Warna Kuning
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_RIGHT,
                    ]
                ];

                // Terapkan style dari kolom A sampai H di baris total
                $event->sheet->getStyle('A' . $barisTotal . ':H' . $barisTotal)->applyFromArray($styleArray);
                
                // Khusus kolom F (Angka), ratakan kanan
                $event->sheet->getStyle('F' . $barisTotal)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            },
        ];
    }
}