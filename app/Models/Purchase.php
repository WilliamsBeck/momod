<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    protected $fillable = [
        'code',
        'supplier_id',
        'user_id',
        'purchase_date',
        'supplier_invoice',
        'total',
        'note',
    ];

    protected $casts = [
        'purchase_date' => 'datetime',
        'total' => 'float',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Baris barang pada dokumen pembelian ini
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }
}
