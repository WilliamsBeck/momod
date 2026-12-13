<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = [
        'name',
        'description',
        'is_active',   // false = nonaktif, tidak muncul di pilihan form transaksi
    ];

    // Nilai awal sama dengan default kolom di database, supaya model yang baru dibuat
    // (sebelum dibaca ulang dari database) sudah bernilai aktif, bukan null
    protected $attributes = [
        'is_active' => true,
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    public function stockOpnames(): HasMany
    {
        return $this->hasMany(StockOpname::class);
    }
}
