<?php

namespace App\Services;

use App\Models\Item;
use App\Models\SaleItem;
use App\Models\StoreSetting;
use Illuminate\Support\Carbon;

// Stok minimum otomatis dari riwayat penjualan (titik pesan ulang).
// batas = ceil( rata-rata terjual per hari x (lama tunggu + hari pengaman) )
// Rata-rata diambil dari penjualan 7, 15, atau 30 hari terakhir, sesuai pilihan master (store_settings.sales_period_days).
// Artinya: stok minimum cukup untuk berjualan selama menunggu barang dari supplier, ditambah cadangan.
// Hasilnya disimpan ke items.min_stock, jadi status Aman/Menipis/Habis tetap memakai satu kolom yang sama.
class ReorderPointCalculator
{
    // Pilihan periode referensi penjualan (hari)
    public const PERIODS = [7, 15, 30];

    // Penjualan pertama minimal 14 hari lalu, kalau kurang datanya dianggap belum cukup.
    // Untuk periode 7 hari cukup 7 hari (lihat minHistoryDays()).
    public const MIN_HISTORY_DAYS = 14;

    // Teks explain() kalau data belum cukup
    public const NOT_ENOUGH_DATA = 'Data penjualan belum cukup, memakai angka manual';

    // Rata-rata terjual per hari, atau null kalau data belum cukup
    // (belum pernah terjual, atau penjualan pertamanya kurang dari 14 hari lalu).
    // $store boleh dikirim supaya pengaturan tidak dibaca ulang untuk setiap barang.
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

        // Jumlah hari dari tanggal penjualan pertama sampai hari ini (jam diabaikan)
        $daysSinceFirstSale = (int) Carbon::parse($firstSale)->startOfDay()->diffInDays(today());

        if ($daysSinceFirstSale < self::minHistoryDays($period)) {
            return null;
        }

        $sold = (float) SaleItem::where('item_id', $item->id)
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.sale_date', '>=', now()->subDays($period))
            ->sum('sale_items.quantity');

        // Contoh periode 30: barang yang baru dijual 20 hari dibagi 20, bukan 30, supaya rata-ratanya tidak terlalu kecil
        $days = min($period, $daysSinceFirstSale);

        return $sold / $days;
    }

    // Lama riwayat minimal: 14 hari, tetapi tidak lebih dari periodenya (periode 7 hari cukup 7 hari)
    public static function minHistoryDays(int $period): int
    {
        return min(self::MIN_HISTORY_DAYS, $period);
    }

    // Batas stok minimum hasil rumus, dibulatkan ke atas. Null kalau data belum cukup.
    public static function suggest(Item $item): ?float
    {
        $store = StoreSetting::current();
        $average = self::averageDailySales($item, $store);

        if ($average === null) {
            return null;
        }

        return self::formula($average, $store);
    }

    // Penjelasan rumus untuk ditampilkan di halaman Stok Barang
    public static function explain(Item $item): string
    {
        $store = StoreSetting::current();
        $average = self::averageDailySales($item, $store);

        if ($average === null) {
            return self::NOT_ENOUGH_DATA;
        }

        return self::describe($average, $store);
    }

    // Hitung ulang semua barang mode otomatis yang datanya cukup.
    // Barang mode manual dan barang yang datanya belum cukup tidak diubah.
    // Mengembalikan jumlah barang yang stok minimumnya berubah.
    public static function recalculateAll(): int
    {
        $changed = 0;

        // Barang nonaktif dilewati
        foreach (Item::where('min_stock_mode', 'auto')->where('is_active', true)->get() as $item) {
            $suggestion = self::suggest($item);

            if ($suggestion !== null && $suggestion != $item->min_stock) {
                $item->update(['min_stock' => $suggestion]);
                LowStockNotifier::check($item);   // batas berubah, status menipis bisa ikut berubah
                $changed++;
            }
        }

        return $changed;
    }

    // Opsi "Ubah semua barang ke mode Otomatis": barang mode manual yang datanya cukup dijadikan mode otomatis
    // dan stok minimumnya langsung dihitung. Barang yang datanya belum cukup tetap manual.
    // Mengembalikan ['switched' => jumlah yang dijadikan otomatis, 'skipped' => jumlah yang tetap manual].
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

    // Rumusnya, dipakai suggest() dan halaman Stok Barang.
    // round(..., 6) dulu supaya sisa pembagian desimal (misalnya 40.0000001) tidak ikut dibulatkan jadi 41.
    public static function formula(float $average, StoreSetting $store): float
    {
        return (float) ceil(round($average * ($store->lead_time_days + $store->safety_days), 6));
    }

    // Teks rumus lengkap, misalnya "8/hari × (3 + 2) hari = 40"
    public static function describe(float $average, StoreSetting $store): string
    {
        return self::number($average) . '/hari × (' . $store->lead_time_days . ' + ' . $store->safety_days . ') hari = '
            . self::number(self::formula($average, $store));
    }

    // Angka untuk teks penjelasan: 8 ditulis "8", 2.5 ditulis "2,5", 0.2333 ditulis "0,23"
    private static function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');
    }
}
