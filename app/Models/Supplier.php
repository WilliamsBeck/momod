<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    // Kolom yang boleh diisi lewat Supplier::create() dan update()
    // is_active false = nonaktif, tidak muncul di pilihan form pembelian dan barang
    protected $fillable = ['name', 'phone', 'email', 'address', 'is_active'];

    // Nilai awal sama dengan default kolom di database, supaya model yang baru dibuat
    // (sebelum dibaca ulang dari database) sudah bernilai aktif, bukan null
    protected $attributes = [
        'is_active' => true,
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // Barang yang bisa dipasok supplier ini (banyak-ke-banyak, lewat tabel item_supplier).
    // Satu barang juga bisa punya banyak supplier.
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class)->withTimestamps();
    }

    // Satu supplier punya banyak pembelian
    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }
}
