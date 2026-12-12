<?php

namespace App\Services;

use App\Models\Item;
use App\Models\SaleItem;
use App\Models\StoreSetting;
use Illuminate\Support\Carbon;

// Stok minimum otomatis dari riwayat penjualan (titik pesan ulang).
// batas = ceil( rata-rata terjual per hari x (lama tunggu + hari pengaman) )
// Artinya: stok minimum cukup untuk berjualan selama menunggu barang dari supplier, ditambah cadangan.
// Hasilnya disimpan ke items.min_stock, jadi status Aman/Menipis/Habis tetap memakai satu kolom yang sama.
class ReorderPointCalculator
{
    // Rata-rata dihitung dari penjualan 30 hari terakhir
    public const PERIOD_DAYS = 30;

    // Penjualan pertama minimal 14 hari lalu, kalau kurang datanya dianggap belum cukup
    public const MIN_HISTORY_DAYS = 14;

    // Teks explain() kalau data belum cukup
    public const NOT_ENOUGH_DATA = 'Data penjualan belum cukup, memakai angka manual';

    // Rata-rata terjual per hari, atau null kalau data belum cukup
    // (belum pernah terjual, atau penjualan pertamanya kurang dari 14 hari lalu).
    public static function averageDailySales(Item $item): ?float
    {
        $firstSale = SaleItem::where('item_id', $item->id)
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->min('sales.sale_date');

        if ($firstSale === null) {
            return null;
        }

        // Jumlah hari dari tanggal penjualan pertama sampai hari ini (jam diabaikan)
        $daysSinceFirstSale = (int) Carbon::parse($firstSale)->startOfDay()->diffInDays(today());

        if ($daysSinceFirstSale < self::MIN_HISTORY_DAYS) {
            return null;
        }

        $sold = (float) SaleItem::where('item_id', $item->id)
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.sale_date', '>=', now()->subDays(self::PERIOD_DAYS))
            ->sum('sale_items.quantity');

        // Barang yang baru dijual 20 hari dibagi 20, bukan 30, supaya rata-ratanya tidak terlalu kecil
        $days = min(self::PERIOD_DAYS, $daysSinceFirstSale);

        return $sold / $days;
    }

    // Batas stok minimum hasil rumus, dibulatkan ke atas. Null kalau data belum cukup.
    public static function suggest(Item $item): ?float
    {
        $average = self::averageDailySales($item);

        if ($average === null) {
            return null;
        }

        return self::formula($average, StoreSetting::current());
    }

    // Penjelasan rumus untuk ditampilkan di halaman Stok Barang
    public static function explain(Item $item): string
    {
        $average = self::averageDailySales($item);

        if ($average === null) {
            return self::NOT_ENOUGH_DATA;
        }

        $store = StoreSetting::current();

        return self::number($average) . '/hari × (' . $store->lead_time_days . ' + ' . $store->safety_days . ') hari = '
            . self::number(self::formula($average, $store));
    }

    // Hitung ulang semua barang mode otomatis yang datanya cukup.
    // Barang mode manual dan barang yang datanya belum cukup tidak diubah.
    // Mengembalikan jumlah barang yang stok minimumnya berubah.
    public static function recalculateAll(): int
    {
        $changed = 0;

        foreach (Item::where('min_stock_mode', 'auto')->get() as $item) {
            $suggestion = self::suggest($item);

            if ($suggestion !== null && $suggestion != $item->min_stock) {
                $item->update(['min_stock' => $suggestion]);
                $changed++;
            }
        }

        return $changed;
    }

    // Rumusnya, dipakai suggest() dan explain().
    // round(..., 6) dulu supaya sisa pembagian desimal (misalnya 40.0000001) tidak ikut dibulatkan jadi 41.
    private static function formula(float $average, StoreSetting $store): float
    {
        return (float) ceil(round($average * ($store->lead_time_days + $store->safety_days), 6));
    }

    // Angka untuk teks penjelasan: 8 ditulis "8", 2.5 ditulis "2,5", 0.2333 ditulis "0,23"
    private static function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');
    }
}
