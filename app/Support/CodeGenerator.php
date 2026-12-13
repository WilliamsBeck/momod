<?php

namespace App\Support;

use App\Models\Item;
use App\Models\StockMovement;
use Illuminate\Support\Str;

class CodeGenerator
{
    // next('PB', Purchase::class) menghasilkan PB-20261125-001.
    // Nomor urut = nomor terbesar hari ini + 1, jadi mulai dari 001 lagi setiap hari.
    // Nomor dokumen yang sudah dihapus atau di-refund tidak pernah dipakai ulang:
    // kodenya masih tercatat di kartu stok (stock_movements.reference_code, termasuk BATAL-...).
    public static function next(string $prefix, string $modelClass): string
    {
        $tanggal = now()->format('Ymd');
        $awalan  = "{$prefix}-{$tanggal}-";

        // Kode dokumen yang masih ada, ditambah kode di kartu stok
        $kode = $modelClass::where('code', 'like', "{$awalan}%")->pluck('code')
            ->merge(StockMovement::where('reference_code', 'like', "%{$awalan}%")->pluck('reference_code'));

        // Ambil angka setelah tanda - terakhir, misalnya "BATAL-PB-20261125-002" menjadi 2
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
