<?php

namespace App\Support;

use App\Models\Item;

class CodeGenerator
{
    // next('PB', Purchase::class) menghasilkan PB-20261125-001
    // Urutan dihitung dari jumlah dokumen hari ini, jadi otomatis mulai dari 001 lagi setiap hari.
    public static function next(string $prefix, string $modelClass): string
    {
        $tanggal = now()->format('Ymd');
        $urutan  = $modelClass::where('code', 'like', "{$prefix}-{$tanggal}-%")->count() + 1;
        return sprintf('%s-%s-%03d', $prefix, $tanggal, $urutan);
    }

    // itemCode() menghasilkan BRG-0001
    public static function itemCode(): string
    {
        $urutan = (Item::max('id') ?? 0) + 1;
        return sprintf('BRG-%04d', $urutan);
    }
}
