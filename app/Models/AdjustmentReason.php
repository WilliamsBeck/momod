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

    public function stockAdjustments(): HasMany
    {
        return $this->hasMany(StockAdjustment::class);
    }
}
