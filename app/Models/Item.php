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
        'min_stock_mode',   // 'manual' atau 'auto' (dihitung ReorderPointCalculator)
        'buy_price',
        'avg_cost',
        'sell_price',
        'image_path',
        'is_active',        // false = nonaktif, tidak muncul di POS, pembelian, penyesuaian, dan opname baru
    ];

    // Nilai awal sama dengan default kolom di database, supaya model yang baru dibuat
    // (sebelum dibaca ulang dari database) sudah bernilai aktif, bukan null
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

    // Status stok untuk badge di tampilan: Habis, Menipis, atau Aman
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

    // Supplier yang bisa memasok barang ini (banyak-ke-banyak, lewat tabel item_supplier)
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
