<?php

namespace App\Support;

use App\Models\Item;
use App\Models\StockMovement;
use Illuminate\Support\Str;

class CodeGenerator
{
    // next('PB', Purchase::class) menghasilkan PB-20261125-001
    // Nomor urut = nomor terbesar hari ini + 1 (reset tiap hari)
    // Nomor yang sudah dihapus/refund tidak dipakai lagi karena
    // kodenya masih ada di kartu stok (reference_code)
    public static function next(string $prefix, string $modelClass): string
    {
        $tanggal = now()->format('Ymd');
        $awalan  = "{$prefix}-{$tanggal}-";

        // kode dokumen + kode di kartu stok
        $kode = $modelClass::where('code', 'like', "{$awalan}%")->pluck('code')
            ->merge(StockMovement::where('reference_code', 'like', "%{$awalan}%")->pluck('reference_code'));

        // angka setelah "-" terakhir, "BATAL-PB-20261125-002" -> 2
        $terbesar = $kode->map(fn ($k) => (int) Str::afterLast($k, '-'))->max() ?? 0;

        return sprintf('%s-%s-%03d', $prefix, $tanggal, $terbesar + 1);
    }

    // itemCode() menghasilkan BRG-0001
    public static function itemCode(): string
    {
        $urutan = (Item::max('id') ?? 0) + 1;
        return sprintf('BRG-%04d', $urutan);
    }
}
