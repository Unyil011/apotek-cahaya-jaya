<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class Penjualan extends Model
{
    // Mengizinkan semua kolom diisi (termasuk uang_bayar dan kembalian)
    protected $guarded = [];

    // 🔥 PENTING: Casts memastikan data tanggal diproses sebagai objek Carbon
    protected $casts = [
        'tgl_transaksi' => 'datetime',
        'created_at' => 'datetime',
        'total_harga' => 'integer', 
        'grand_total' => 'integer',
        'uang_bayar' => 'integer',
        'kembalian' => 'integer',
    ];

    public function detailPenjualans(): HasMany
    {
        return $this->hasMany(DetailPenjualan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            // 1. Format Kode Transaksi yang lebih profesional (TRX-YYYYMMDD-STAMP)
            if (empty($model->kode_transaksi)) {
                $model->kode_transaksi = 'TRX-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
            }
            
            // 2. Otomatis ambil ID Kasir yang sedang login
            if (empty($model->user_id)) {
                $model->user_id = Auth::id();
            }

            // 3. Pastikan tgl_transaksi terisi waktu sekarang jika kosong
            if (empty($model->tgl_transaksi)) {
                $model->tgl_transaksi = now();
            }
        });
    }
}