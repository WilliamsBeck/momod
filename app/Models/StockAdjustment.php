<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockAdjustment extends Model
{
    protected $fillable = [
        'code',
        'adjustment_reason_id',
        'user_id',
        'adjustment_date',
        'note',
        'evidence_image',
    ];

    protected $casts = [
        'adjustment_date' => 'datetime',
    ];

    public function adjustmentReason(): BelongsTo
    {
        return $this->belongsTo(AdjustmentReason::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Baris barang pada dokumen penyesuaian ini
    public function items(): HasMany
    {
        return $this->hasMany(StockAdjustmentItem::class);
    }
}
