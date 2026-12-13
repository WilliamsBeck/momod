<?php

namespace App\Services;

use App\Models\Item;
use App\Models\SaleItem;
use App\Models\StoreSetting;
use Illuminate\Support\Carbon;

// Stok minimum otomatis (reorder point) dari riwayat penjualan
// batas = ceil( rata-rata terjual per hari x (lama tunggu + hari pengaman) )
// Rata-rata dari penjualan 7/15/30 hari terakhir (store_settings.sales_period_days)
// Intinya: cukup buat jualan selama nunggu barang datang, plus cadangan
// Hasilnya disimpan ke items.min_stock
class ReorderPointCalculator
{
    public const PERIODS = [7, 15, 30];

    // Penjualan pertama minimal 14 hari lalu, kurang dari itu dianggap belum cukup
    // (periode 7 hari cukup 7 hari)
    public const MIN_HISTORY_DAYS = 14;

    public const NOT_ENOUGH_DATA = 'Data penjualan belum cukup, memakai angka manual';

    // Rata-rata terjual per hari, null kalau data belum cukup
    // $store dikirim biar pengaturan tidak dibaca ulang tiap barang
    public static function averageDailySales(Item $item, ?StoreSetting $store = null): ?float
    {
        $store ??= StoreSetting::current();
        $period = $store->sales_period_days;

        $firstSale = SaleItem::where('item_id', $item->id)
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->min('sales.sale_date');

        if ($firstSale === null) {
            return null;
        }

        // hari sejak penjualan pertama
        $daysSinceFirstSale = (int) Carbon::parse($firstSale)->startOfDay()->diffInDays(today());

        if ($daysSinceFirstSale < self::minHistoryDays($period)) {
            return null;
        }

        $sold = (float) SaleItem::where('item_id', $item->id)
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.sale_date', '>=', now()->subDays($period))
            ->sum('sale_items.quantity');

        // misal periode 30 tapi baru jualan 20 hari: bagi 20, bukan 30
        $days = min($period, $daysSinceFirstSale);

        return $sold / $days;
    }

    // Minimal 14 hari, tapi tidak lebih dari periodenya
    public static function minHistoryDays(int $period): int
    {
        return min(self::MIN_HISTORY_DAYS, $period);
    }

    // Hasil rumus (dibulatkan ke atas), null kalau data belum cukup
    public static function suggest(Item $item): ?float
    {
        $store = StoreSetting::current();
        $average = self::averageDailySales($item, $store);

        if ($average === null) {
            return null;
        }

        return self::formula($average, $store);
    }

    // Teks rumus untuk halaman Stok Barang
    public static function explain(Item $item): string
    {
        $store = StoreSetting::current();
        $average = self::averageDailySales($item, $store);

        if ($average === null) {
            return self::NOT_ENOUGH_DATA;
        }

        return self::describe($average, $store);
    }

    // Hitung ulang barang mode otomatis yang datanya cukup
    // Return: jumlah barang yang berubah
    public static function recalculateAll(): int
    {
        $changed = 0;

        // Barang nonaktif dilewati
        foreach (Item::where('min_stock_mode', 'auto')->where('is_active', true)->get() as $item) {
            $suggestion = self::suggest($item);

            if ($suggestion !== null && $suggestion != $item->min_stock) {
                $item->update(['min_stock' => $suggestion]);
                LowStockNotifier::check($item);   // batas berubah, cek ulang notifikasi
                $changed++;
            }
        }

        return $changed;
    }

    // Opsi "ubah semua ke Otomatis": barang manual yang datanya cukup jadi otomatis
    // Yang datanya belum cukup tetap manual
    // Return: ['switched' => ..., 'skipped' => ...]
    public static function enableAutoForAll(): array
    {
        $switched = 0;
        $skipped = 0;

        // Barang nonaktif dilewati
        foreach (Item::where('min_stock_mode', 'manual')->where('is_active', true)->get() as $item) {
            $suggestion = self::suggest($item);

            if ($suggestion === null) {
                $skipped++;
                continue;
            }

            $item->update(['min_stock_mode' => 'auto', 'min_stock' => $suggestion]);
            LowStockNotifier::check($item);
            $switched++;
        }

        return ['switched' => $switched, 'skipped' => $skipped];
    }

    // Rumusnya
    // round(.., 6) dulu, kalau tidak 40.0000001 jadi 41
    public static function formula(float $average, StoreSetting $store): float
    {
        return (float) ceil(round($average * ($store->lead_time_days + $store->safety_days), 6));
    }

    // misal "8/hari × (3 + 2) hari = 40"
    public static function describe(float $average, StoreSetting $store): string
    {
        return self::number($average) . '/hari × (' . $store->lead_time_days . ' + ' . $store->safety_days . ') hari = '
            . self::number(self::formula($average, $store));
    }

    // 8 -> "8", 2.5 -> "2,5", 0.2333 -> "0,23"
    private static function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');
    }
}
