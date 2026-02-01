<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama_supplier',
        'nama_kontak',
        'nomor_hp',
        'alamat',
        'nama_bank',
        'nomor_rekening',
        'atas_nama_rekening',
        'lama_tempo', 
    ];
}