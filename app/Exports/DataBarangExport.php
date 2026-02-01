<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Illuminate\Support\Collection;

class DataBarangExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected $records;

    public function __construct(Collection $records)
    {
        $this->records = $records;
    }

    public function collection()
    {
        return $this->records;
    }

    // 1. JUDUL KOLOM (HEADER)
    public function headings(): array
    {
        return [
            'Kode Barang',
            'Nama Barang',
            'Jenis',
            'Kemasan',
            'Stok Total',
            'Harga Beli',
            'Harga Umum',
            'Harga Perawat',
            'Harga Apotek',
            'Nama Supplier',       
            'Tgl Kadaluarsa',      
        ];
    }

    // 2. ISI DATA PER BARIS
    public function map($row): array
    {
        return [
            $row->kode_barang,
            $row->nama_barang,
            $row->jenis_barang,
            $row->jenis_kemasan,
            $row->jumlah_stok,
            $row->harga_beli,
            $row->harga_jual,
            $row->harga_jual_2,
            $row->harga_jual_3,
            $row->supplier ? $row->supplier->nama_supplier : '-',
            $row->tgl_kadaluarsa,
        ];
    }

    // 3. STYLE (BOLD HEADER)
    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}