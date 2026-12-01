<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockOpname extends Model
{
    protected $fillable = [
        'code',
        'user_id',
        'category_id',
        'status',
        'finalized_by',
        'finalized_at',
        'note',
    ];

    protected $casts = [
        'finalized_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    // Master yang memfinalisasi, lewat kolom finalized_by
    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    // Hasil hitung fisik per barang pada sesi ini
    public function items(): HasMany
    {
        return $this->hasMany(StockOpnameItem::class);
    }
}
