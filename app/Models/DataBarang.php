<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\BarangMasukItem; // PENTING: Arahkan ke Item, bukan Header
use App\Models\Supplier; 

class DataBarang extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode_barang',
        'nama_barang',
        'supplier_id',
        'jenis_barang',
        'jenis_kemasan',
        'isi_per_box',
        'harga_beli',
        'harga_jual',
        'harga_jual_2',  
        'harga_jual_3',  
        'jumlah_stok',
        'tgl_kadaluarsa', 
        'barcode',
        'margin_1',      
        'margin_2',      
        'margin_3',      
    ];

    protected $casts = [
        'harga_beli' => 'integer',
        'harga_jual' => 'integer',
        'jumlah_stok' => 'integer',
        'isi_per_box' => 'integer',
        'tgl_kadaluarsa' => 'date',
        'margin_1' => 'float',
        'margin_2' => 'float',
        'margin_3' => 'float',
        'harga_jual_2' => 'integer',
        'harga_jual_3' => 'integer',
    ];

    /**
     * Relasi ke Barang Masuk ITEM (Detail)
     * Karena stok ada di tabel detail, bukan di header faktur.
     */
    public function barangMasukItems(): HasMany
    {
        return $this->hasMany(BarangMasukItem::class, 'data_barang_id');
    }

    /**
     * Relasi ke Supplier
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    /**
     * FUNGSI SINKRONISASI TANGGAL KADALUARSA
     */
    public function syncNearestExpiredDate()
    {
        // Update: Menggunakan 'barangMasukItems' dan kolom 'jumlah'
        $nearestDate = $this->barangMasukItems()
            ->where('jumlah', '>', 0) // Cek stok item yang masih ada
            ->min('expired_date');    // Ambil tanggal expired paling dekat

        if ($nearestDate) {
            $this->updateQuietly(['tgl_kadaluarsa' => $nearestDate]);
        }
    }

    /**
     * LOGIKA HITUNG HARGA OTOMATIS (BACKEND)
     */
    public function calculateSellingPrices()
    {
        $beli = (int) $this->harga_beli;

        // Rumus: Modal + (Modal * Persen / 100)
        $this->harga_jual = $beli + ($beli * ($this->margin_1 / 100));
        $this->harga_jual_2 = $beli + ($beli * ($this->margin_2 / 100));
        $this->harga_jual_3 = $beli + ($beli * ($this->margin_3 / 100));
    }

    protected static function boot()
    {
        parent::boot();

        // Buat barcode otomatis saat created
        static::created(function ($barang) {
            if (empty($barang->barcode)) {
                $barang->barcode = 'BRG-' . str_pad($barang->id, 5, '0', STR_PAD_LEFT);
                $barang->saveQuietly();
            }
        });

        // Hitung harga otomatis saat saving
        static::saving(function ($barang) {
            $barang->calculateSellingPrices();
        });

        // Sinkronisasi stok/kadaluarsa saat data disimpan
        static::saved(function ($barang) {
            // Cek apakah ada riwayat stok masuk
            if ($barang->barangMasukItems()->exists()) {
                $barang->syncNearestExpiredDate();
            }
        });
    }
}