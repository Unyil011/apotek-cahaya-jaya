<?php

namespace App\Http\Controllers;

use App\Models\DataBarang;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;

class BarcodePrintController extends Controller
{
    // Print semua data
    public function printAll()
    {
        $dataBarang = DataBarang::all();
        $pdf = Pdf::loadView('barcode', ['dataBarang' => $dataBarang])
                  ->setPaper('a4', 'portrait');
        return $pdf->stream('barcode_semua.pdf');
    }

    // Print data yang dipilih (selected)
    public function printSelected(Collection $records)
    {
        $pdf = Pdf::loadView('barcode', ['dataBarang' => $records])
                  ->setPaper('a4', 'portrait');
        return response()->streamDownload(fn() => print($pdf->output()), 'barcode_selected.pdf');
    }
}
