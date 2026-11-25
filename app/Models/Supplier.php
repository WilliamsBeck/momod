<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    // Kolom yang boleh diisi lewat Supplier::create() dan update()
    protected $fillable = ['name', 'phone', 'email', 'address'];

    // Satu supplier punya banyak barang (supplier utama barang)
    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    // Satu supplier punya banyak pembelian
    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }
}
