<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BarangMasukItem extends Model
{
    // Tabel Detail
    protected $fillable = [
        'barang_masuk_id', 
        'data_barang_id', 
        'jumlah', 
        'harga_beli', 
        'total_per_baris', 
        'expired_date'
    ];
    
    protected $casts = [
        'expired_date' => 'date',
    ];

    // Relasi balik ke Header
    public function barangMasuk(): BelongsTo
    {
        return $this->belongsTo(BarangMasuk::class);
    }

    // Relasi ke Data Barang (Stok Master)
    public function dataBarang(): BelongsTo
    {
        return $this->belongsTo(DataBarang::class);
    }

    // --- LOGIKA OTOMATIS (AUTO STOCK UPDATE) ---
    protected static function boot()
    {
        parent::boot();

        // 1. Saat Item Baru Disimpan -> Tambah Stok
        static::created(function ($item) {
            $barang = $item->dataBarang;
            if ($barang) {
                // Tambah stok
                $barang->increment('jumlah_stok', $item->jumlah);
                
                // Update harga beli master (opsional, agar harga modal selalu update)
                $barang->update(['harga_beli' => $item->harga_beli]);
                
                // Sinkronisasi tanggal kadaluarsa terdekat
                $barang->syncNearestExpiredDate();
            }
        });

        // 2. Saat Item Dihapus -> Kurangi Stok (Rollback)
        static::deleted(function ($item) {
            $barang = $item->dataBarang;
            if ($barang) {
                $barang->decrement('jumlah_stok', $item->jumlah);
                $barang->syncNearestExpiredDate();
            }
        });
    }
}