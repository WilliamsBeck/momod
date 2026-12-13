<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdjustmentReason extends Model
{
    protected $fillable = [
        'name',
        'direction',
        'is_loss',
    ];

    protected $casts = [
        'is_loss' => 'boolean',
    ];

    // Baris penyesuaian yang pakai alasan ini
    public function stockAdjustmentItems(): HasMany
    {
        return $this->hasMany(StockAdjustmentItem::class);
    }
}
