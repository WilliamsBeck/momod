<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    protected $fillable = [
        'code',
        'name',
        'category_id',
        'unit',
        'stock',
        'min_stock',
        'min_stock_mode',   // manual / auto
        'buy_price',
        'avg_cost',
        'sell_price',
        'image_path',
        'is_active',        // nonaktif = hilang dari POS, pembelian, penyesuaian, opname baru
    ];

    // Default aktif, biar model baru (belum di-refresh) tidak bernilai null
    protected $attributes = [
        'is_active' => true,
    ];

    protected $casts = [
        'stock' => 'float',
        'min_stock' => 'float',
        'min_stock_mode' => 'string',
        'buy_price' => 'float',
        'avg_cost' => 'float',
        'sell_price' => 'float',
        'is_active' => 'boolean',
    ];

    // Habis / Menipis / Aman (untuk badge)
    public function stockStatus(): string
    {
        if ($this->stock <= 0) {
            return 'Habis';
        }

        if ($this->stock <= $this->min_stock) {
            return 'Menipis';
        }

        return 'Aman';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    // many-to-many lewat item_supplier
    public function suppliers(): BelongsToMany
    {
        return $this->belongsToMany(Supplier::class)->withTimestamps();
    }

    public function purchaseItems(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function stockAdjustmentItems(): HasMany
    {
        return $this->hasMany(StockAdjustmentItem::class);
    }

    public function stockOpnameItems(): HasMany
    {
        return $this->hasMany(StockOpnameItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
