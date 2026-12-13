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

    // Nilai awal sama dengan default kolom di database, supaya model yang baru dibuat
    // (sebelum dibaca ulang dari database) sudah bernilai aktif, bukan null
    protected $attributes = [
        'is_active' => true,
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
