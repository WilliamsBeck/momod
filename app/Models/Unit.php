<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends Model
{
    protected $fillable = [
        'name',
        'is_active',   // false = nonaktif, tidak muncul di pilihan form barang
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // Barang yang memakai satuan ini.
    // Bukan lewat id: items.unit berisi teks nama satuan, jadi dihubungkan items.unit = units.name.
    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'unit', 'name');
    }
}
