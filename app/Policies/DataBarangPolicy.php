<?php

namespace App\Policies;

use App\Models\DataBarang;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class DataBarangPolicy
{
    /**
     * Admin dan Kasir bisa melihat daftar barang (Cek Stok).
     */
    public function viewAny(User $user): bool
    {
        return true; 
    }

    /**
     * Admin dan Kasir bisa melihat detail satu barang.
     */
    public function view(User $user, DataBarang $dataBarang): bool
    {
        return true;
    }

    /**
     * Hanya Admin yang bisa tambah barang.
     */
    public function create(User $user): bool
    {
        return $user->role === 'admin';
    }

    /**
     * Hanya Admin yang bisa edit barang.
     */
    public function update(User $user, DataBarang $dataBarang): bool
    {
        return $user->role === 'admin';
    }

    /**
     * Hanya Admin yang bisa hapus barang.
     */
    public function delete(User $user, DataBarang $dataBarang): bool
    {
        return $user->role === 'admin';
    }

    /**
     * Fungsi opsional lainnya (Admin Only)
     */
    public function restore(User $user, DataBarang $dataBarang): bool
    {
        return $user->role === 'admin';
    }

    public function forceDelete(User $user, DataBarang $dataBarang): bool
    {
        return $user->role === 'admin';
    }
}