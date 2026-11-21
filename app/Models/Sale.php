<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    protected $fillable = [
        'code',
        'user_id',
        'sale_date',
        'subtotal',
        'discount',
        'grand_total',
        'payment_method',
        'paid_amount',
        'change_amount',
        'payment_reference',
    ];

    protected $casts = [
        'sale_date' => 'datetime',
        'subtotal' => 'float',
        'discount' => 'float',
        'grand_total' => 'float',
        'paid_amount' => 'float',
        'change_amount' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Baris barang pada dokumen penjualan ini
    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }
}
