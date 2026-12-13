<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockAdjustment extends Model
{
    // Alasan ada di tiap baris (stock_adjustment_items), bukan di sini
    protected $fillable = [
        'code',
        'user_id',
        'adjustment_date',
        'note',
        'evidence_image',
    ];

    protected $casts = [
        'adjustment_date' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockAdjustmentItem::class);
    }

    // Ringkasan buat daftar, misal "Rusak (2), Hilang (1)"
    // Angka = jumlah baris. Perlu items.adjustmentReason sudah di-load
    public function reasonSummary(): string
    {
        return $this->items
            ->groupBy(fn ($line) => $line->adjustmentReason->name)
            ->map(fn ($lines, $name) => "{$name} ({$lines->count()})")
            ->implode(', ');
    }
}
