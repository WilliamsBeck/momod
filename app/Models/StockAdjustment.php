<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockAdjustment extends Model
{
    // Alasan tidak ada di dokumen, tetapi di setiap baris (stock_adjustment_items.adjustment_reason_id)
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

    // Baris barang pada dokumen penyesuaian ini
    public function items(): HasMany
    {
        return $this->hasMany(StockAdjustmentItem::class);
    }

    // Ringkasan alasan untuk daftar, misalnya "Rusak (2), Hilang (1)".
    // Angka dalam kurung = jumlah baris barang dengan alasan itu. Butuh items.adjustmentReason sudah di-load.
    public function reasonSummary(): string
    {
        return $this->items
            ->groupBy(fn ($line) => $line->adjustmentReason->name)
            ->map(fn ($lines, $name) => "{$name} ({$lines->count()})")
            ->implode(', ');
    }
}
