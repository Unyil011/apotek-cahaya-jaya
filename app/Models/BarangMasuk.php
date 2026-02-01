<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BarangMasuk extends Model
{
    // Tabel Header
    protected $fillable = [
        'supplier_id', 
        'user_id', 
        'no_faktur', 
        'tgl_faktur', 
        'tgl_jatuh_tempo', 
        'status_pembayaran', 
        'total_faktur'
    ];

    protected $casts = [
        'tgl_faktur' => 'date',
        'tgl_jatuh_tempo' => 'date',
    ];

    // Relasi ke Supplier
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    // Relasi ke User
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Relasi ke Detail Barang (Items)
    public function items(): HasMany
    {
        return $this->hasMany(BarangMasukItem::class);
    }
}