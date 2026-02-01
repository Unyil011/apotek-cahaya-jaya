<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DataBarangController;
use App\Http\Controllers\BarcodePrintController;
use App\Models\Penjualan;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// buat nampilin halaman barcode
Route::get('/barcode', [DataBarangController::class, 'index'])->name('barcode.index');

// print all barcode
Route::get('/barcode/print/all', [BarcodePrintController::class, 'printAll'])->name('barcode.printAll');

// RUTE CETAK STRUK (Wajib ada agar tidak error RouteNotFound)
Route::get('/cetak-struk/{id}', function ($id) {
    $penjualan = Penjualan::with(['user', 'detailPenjualans.dataBarang'])->findOrFail($id);
    return view('cetak-struk', compact('penjualan'));
})->name('cetak.struk');
