<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends Model
{
    protected $fillable = [
        'name',
    ];

    // Barang yang memakai satuan ini.
    // Bukan lewat id: items.unit berisi teks nama satuan, jadi dihubungkan items.unit = units.name.
    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'unit', 'name');
    }
}
