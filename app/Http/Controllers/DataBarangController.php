<?php

namespace App\Http\Controllers;

use App\Models\DataBarang;
use Illuminate\Http\Request;

class DataBarangController extends Controller
{
    public function index()
    {
        // Ambil semua data barang dari database
        $dataBarang = DataBarang::all();

        // Kirim ke tampilan barcode.blad.php
        return view('barcode', compact('dataBarang'));
    }
}
