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

    // Master yang memfinalisasi, lewat kolom finalized_by
    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    // Hasil hitung fisik per barang pada sesi ini
    public function items(): HasMany
    {
        return $this->hasMany(StockOpnameItem::class);
    }

    // Total nilai stok sistem, nilai fisik, dan nilai selisih (jumlah x HPP).
    // Draft memakai HPP barang saat ini, yang final memakai HPP yang tersimpan saat finalisasi.
    // Baris draft yang jumlah fisiknya belum diisi tidak ikut dihitung di nilai fisik dan selisih.
    // Pastikan relasi items.item sudah di-load.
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
