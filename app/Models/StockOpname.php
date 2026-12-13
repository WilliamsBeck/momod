<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockOpname extends Model
{
    protected $fillable = [
        'code',
        'user_id',
        'category_id',
        'status',
        'finalized_by',
        'finalized_at',
        'note',
    ];

    protected $casts = [
        'finalized_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    // yang finalisasi (finalized_by)
    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockOpnameItem::class);
    }

    // BR-19: draft selalu boleh dihapus. Yang final cuma boleh kalau
    // (a) belum ada opname final yang lebih baru, dan
    // (b) barangnya belum ada mutasi setelah finalisasi
    // Kalau sudah ada, membalik selisihnya bikin kartu stok kacau
    public function canBeDeleted(): bool
    {
        if ($this->status !== 'final') {
            return true;
        }

        $hasNewerOpname = static::where('status', 'final')
            ->where('finalized_at', '>', $this->finalized_at)
            ->exists();

        if ($hasNewerOpname) {
            return false;
        }

        return ! StockMovement::whereIn('item_id', $this->items()->select('item_id'))
            ->where('created_at', '>', $this->finalized_at)
            ->exists();
    }

    // Nilai sistem, fisik, dan selisih (jumlah x HPP)
    // Draft pakai HPP sekarang, final pakai HPP saat finalisasi
    // Baris yang fisiknya belum diisi tidak dihitung
    // Butuh items.item sudah di-load
    public function valueSummary(): array
    {
        $summary = ['system' => 0, 'physical' => 0, 'difference' => 0];

        foreach ($this->items as $row) {
            $cost = $this->status === 'final' ? $row->cost_price : $row->item->avg_cost;

            $summary['system'] += $row->system_qty * $cost;

            if ($row->physical_qty !== null) {
                $summary['physical'] += $row->physical_qty * $cost;
                $summary['difference'] += ($row->physical_qty - $row->system_qty) * $cost;
            }
        }

        return $summary;
    }
}
