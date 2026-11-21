<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $fillable = [
        'item_id',
        'user_id',
        'type',
        'reference_code',
        'qty_in',
        'qty_out',
        'stock_before',
        'stock_after',
        'cost_price',
    ];

    protected $casts = [
        'qty_in' => 'float',
        'qty_out' => 'float',
        'stock_before' => 'float',
        'stock_after' => 'float',
        'cost_price' => 'float',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(Item $item, User $user, string $type, string $code, float $before): void
    {
        static::create([
            'item_id'        => $item->id,
            'user_id'        => $user->id,
            'type'           => $type,
            'reference_code' => $code,
            'qty_in'         => max($item->stock - $before, 0),
            'qty_out'        => max($before - $item->stock, 0),
            'stock_before'   => $before,
            'stock_after'    => $item->stock,
            'cost_price'     => $item->avg_cost,
        ]);
    }
}
