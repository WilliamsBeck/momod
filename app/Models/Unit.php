<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends Model
{
    protected $fillable = [
        'name',
        'is_active',   // nonaktif = tidak muncul di form barang
    ];

    // Default aktif, biar model baru (belum di-refresh) tidak bernilai null
    protected $attributes = [
        'is_active' => true,
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // Barang yang pakai satuan ini
    // Bukan lewat id, items.unit isinya nama satuan (items.unit = units.name)
    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'unit', 'name');
    }
}
