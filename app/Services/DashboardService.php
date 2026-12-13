<?php

namespace App\Services;

use App\Models\Item;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockAdjustmentItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

// Semua angka di dashboard. Satu method satu angka,
// biar gampang dites dan bisa dipakai laporan lain
class DashboardService
{
    // Barang aktif saja
    public function totalItems(): int
    {
        return Item::where('is_active', true)->count();
    }

    // Menipis = stok <= minimum
    // Yang 0 ikut dihitung karena tetap harus dibeli
    public function lowStockCount(): int
    {
        return Item::where('is_active', true)->whereColumn('stock', '<=', 'min_stock')->count();
    }

    // Habis = stok <= 0 (bagian dari menipis, ditampilkan terpisah)
    public function outOfStockCount(): int
    {
        return Item::where('is_active', true)->where('stock', '<=', 0)->count();
    }

    public function todaySalesCount(): int
    {
        return $this->salesCountOn(Carbon::today());
    }

    public function yesterdaySalesCount(): int
    {
        return $this->salesCountOn(Carbon::yesterday());
    }

    public function salesCountOn(Carbon $date): int
    {
        return Sale::whereDate('sale_date', $date)->count();
    }

    // Omzet pakai grand_total, bukan paid_amount,
    // karena paid_amount tunai masih termasuk kembalian
    public function todayRevenue(): float
    {
        return $this->revenueOn(Carbon::today());
    }

    public function yesterdayRevenue(): float
    {
        return $this->revenueOn(Carbon::yesterday());
    }

    public function revenueOn(Carbon $date): float
    {
        return (float) Sale::whereDate('sale_date', $date)->sum('grand_total');
    }

    // % perubahan = (sekarang - sebelumnya) / sebelumnya x 100
    // Pembanding 0 = null ("belum ada data")
    public static function percentChange(float $current, float $previous): ?float
    {
        if ($previous == 0) {
            return null;
        }

        return round(($current - $previous) / abs($previous) * 100, 1);
    }

    // Nilai persediaan = stok x HPP rata-rata,
    // sama dengan halaman Stok dan Laporan Stok
    public function stockValue(): float
    {
        return (float) Item::query()
            ->where('is_active', true)
            ->selectRaw('coalesce(sum(stock * avg_cost), 0) as total')
            ->value('total');
    }

    // Kerugian = barang keluar lewat alasan is_loss
    // quantity selalu positif, jadi nilainya quantity x cost_price
    public function monthLoss(): float
    {
        return $this->lossBetween(...$this->currentMonth());
    }

    // Pembanding: bulan lalu di rentang tanggal yang sama
    public function lastMonthLoss(): float
    {
        return $this->lossBetween(...$this->sameRangeLastMonth());
    }

    public function lossBetween(Carbon $start, Carbon $end): float
    {
        return (float) StockAdjustmentItem::query()
            ->join('stock_adjustments', 'stock_adjustments.id', '=', 'stock_adjustment_items.stock_adjustment_id')
            // alasan ada di tiap baris, bukan di dokumen
            ->join('adjustment_reasons', 'adjustment_reasons.id', '=', 'stock_adjustment_items.adjustment_reason_id')
            ->where('adjustment_reasons.is_loss', true)
            ->whereBetween('stock_adjustments.adjustment_date', [$start, $end])
            ->selectRaw('coalesce(sum(stock_adjustment_items.quantity * stock_adjustment_items.cost_price), 0) as total')
            ->value('total');
    }

    // Laba kotor = (harga jual - HPP) x jumlah - diskon
    // Diskon ada di header sales, jadi query sendiri
    public function monthGrossProfit(): float
    {
        return $this->grossProfitBetween(...$this->currentMonth());
    }

    // Pembanding: bulan lalu di rentang tanggal yang sama
    public function lastMonthGrossProfit(): float
    {
        return $this->grossProfitBetween(...$this->sameRangeLastMonth());
    }

    public function grossProfitBetween(Carbon $start, Carbon $end): float
    {
        $margin = (float) SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->whereBetween('sales.sale_date', [$start, $end])
            ->selectRaw('coalesce(sum((sale_items.price - sale_items.cost_price) * sale_items.quantity), 0) as total')
            ->value('total');

        $discount = (float) Sale::whereBetween('sale_date', [$start, $end])->sum('discount');

        return $margin - $discount;
    }

    // Omzet & laba kotor 30 hari terakhir (per sale_date)
    // Hari kosong tetap diisi 0 biar grafiknya selalu 30 titik
    // Rumus laba sama dengan monthGrossProfit()
    // Setiap baris: ['date' => '2026-11-04', 'label' => '4 Nov', 'revenue' => 1250000.0, 'gross_profit' => 310000.0]
    public function salesLast30Days(): array
    {
        $today = Carbon::today();
        $range = [$today->copy()->subDays(29)->startOfDay(), $today->copy()->endOfDay()];

        // omzet & diskon per hari
        $sales = Sale::query()
            ->whereBetween('sale_date', $range)
            ->selectRaw('date(sale_date) as day, sum(grand_total) as revenue, sum(discount) as discount')
            ->groupByRaw('date(sale_date)')
            ->get()
            ->keyBy('day');

        // (harga jual - HPP) per hari
        $margins = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->whereBetween('sales.sale_date', $range)
            ->selectRaw('date(sales.sale_date) as day, sum((sale_items.price - sale_items.cost_price) * sale_items.quantity) as margin')
            ->groupByRaw('date(sales.sale_date)')
            ->get()
            ->keyBy('day');

        $days = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = $today->copy()->subDays($i);
            $sale = $sales->get($date->toDateString());
            $margin = $margins->get($date->toDateString());

            $days[] = [
                'date' => $date->toDateString(),
                'label' => $date->locale('id')->translatedFormat('j M'),   // 4 Nov, 3 Des
                'revenue' => (float) ($sale->revenue ?? 0),
                'gross_profit' => (float) ($margin->margin ?? 0) - (float) ($sale->discount ?? 0),
            ];
        }

        return $days;
    }

    // Barang terlaris sepanjang waktu
    public function topSellingItems(int $limit = 5): Collection
    {
        return SaleItem::query()
            ->join('items', 'items.id', '=', 'sale_items.item_id')
            ->select('sale_items.item_id', 'items.code', 'items.name', 'items.unit')
            ->selectRaw('sum(sale_items.quantity) as total_qty, sum(sale_items.subtotal) as total_sales')
            ->groupBy('sale_items.item_id', 'items.code', 'items.name', 'items.unit')
            ->orderByDesc('total_qty')
            ->orderBy('items.name')
            ->limit($limit)
            ->get();
    }

    // Perlu dibeli lagi, yang paling jauh di bawah minimum duluan
    public function lowStockItems(int $limit = 5): Collection
    {
        return Item::query()
            ->with('category')
            ->where('is_active', true)
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderByRaw('stock - min_stock')
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    // Awal & akhir bulan ini
    private function currentMonth(): array
    {
        return [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()];
    }

    // Tgl 1 s/d tanggal yang sama bulan lalu (misal 1-15 April kalau sekarang 15 Mei),
    // biar setengah bulan tidak dibandingkan dengan sebulan penuh
    private function sameRangeLastMonth(): array
    {
        $end = Carbon::now()->subMonthNoOverflow()->endOfDay();

        return [$end->copy()->startOfMonth(), $end];
    }
}
