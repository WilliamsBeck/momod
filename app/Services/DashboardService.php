<?php

namespace App\Services;

use App\Models\Item;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockAdjustmentItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

// Semua angka ringkasan Dashboard. Satu method menghitung satu hal saja,
// supaya mudah diuji dan bisa dipakai ulang oleh laporan lain.
class DashboardService
{
    public function totalItems(): int
    {
        return Item::count();
    }

    // Barang menipis = stok sudah menyentuh atau turun di bawah batas minimum.
    // Barang dengan stok 0 ikut dihitung karena tetap harus dibeli lagi.
    public function lowStockCount(): int
    {
        return Item::whereColumn('stock', '<=', 'min_stock')->count();
    }

    public function todaySalesCount(): int
    {
        return Sale::whereDate('sale_date', Carbon::today())->count();
    }

    // Omzet memakai grand_total (subtotal dikurangi diskon), bukan paid_amount,
    // karena paid_amount pada pembayaran tunai bisa berisi uang kembalian.
    public function todayRevenue(): float
    {
        return (float) Sale::whereDate('sale_date', Carbon::today())->sum('grand_total');
    }

    // Nilai persediaan saat ini. Rumusnya sama dengan modul Stok dan Laporan Stok:
    // stok sekarang dikali HPP rata-rata sekarang.
    public function stockValue(): float
    {
        return (float) Item::query()
            ->selectRaw('coalesce(sum(stock * avg_cost), 0) as total')
            ->value('total');
    }

    // Kerugian = nilai barang keluar lewat alasan penyesuaian bertanda is_loss.
    // quantity selalu positif (arah masuk/keluar diatur oleh direction alasan di baris itu),
    // jadi nilainya tetap quantity x cost_price.
    public function monthLoss(): float
    {
        [$start, $end] = $this->currentMonth();

        return (float) StockAdjustmentItem::query()
            ->join('stock_adjustments', 'stock_adjustments.id', '=', 'stock_adjustment_items.stock_adjustment_id')
            // Alasan ada di setiap baris penyesuaian, bukan di dokumen
            ->join('adjustment_reasons', 'adjustment_reasons.id', '=', 'stock_adjustment_items.adjustment_reason_id')
            ->where('adjustment_reasons.is_loss', true)
            ->whereBetween('stock_adjustments.adjustment_date', [$start, $end])
            ->selectRaw('coalesce(sum(stock_adjustment_items.quantity * stock_adjustment_items.cost_price), 0) as total')
            ->value('total');
    }

    // Laba kotor = (harga jual - HPP) x jumlah barang, dikurangi diskon nota.
    // Diskon disimpan di header sales, jadi dikurangi sekali per nota lewat query terpisah.
    public function monthGrossProfit(): float
    {
        [$start, $end] = $this->currentMonth();

        $margin = (float) SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->whereBetween('sales.sale_date', [$start, $end])
            ->selectRaw('coalesce(sum((sale_items.price - sale_items.cost_price) * sale_items.quantity), 0) as total')
            ->value('total');

        $discount = (float) Sale::whereBetween('sale_date', [$start, $end])->sum('discount');

        return $margin - $discount;
    }

    // Omzet dan laba kotor 30 hari kalender terakhir (29 hari lalu sampai hari ini), berdasarkan sale_date.
    // Hari tanpa penjualan tetap dikembalikan dengan nilai 0 supaya grafik selalu punya 30 titik.
    // Rumus laba kotor sama dengan monthGrossProfit(): (harga jual - HPP) x jumlah, dikurangi diskon nota.
    // Setiap baris: ['date' => '2026-11-04', 'label' => '4 Nov', 'revenue' => 1250000.0, 'gross_profit' => 310000.0]
    public function salesLast30Days(): array
    {
        $today = Carbon::today();
        $range = [$today->copy()->subDays(29)->startOfDay(), $today->copy()->endOfDay()];

        // Omzet dan diskon per hari dari header nota
        $sales = Sale::query()
            ->whereBetween('sale_date', $range)
            ->selectRaw('date(sale_date) as day, sum(grand_total) as revenue, sum(discount) as discount')
            ->groupByRaw('date(sale_date)')
            ->get()
            ->keyBy('day');

        // Selisih harga jual dan HPP per hari dari baris nota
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

    // Barang terlaris dari seluruh riwayat penjualan, diurutkan dari jumlah terjual terbanyak.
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

    // Barang yang perlu segera dibeli lagi: yang paling jauh di bawah minimum tampil lebih dulu.
    public function lowStockItems(int $limit = 5): Collection
    {
        return Item::query()
            ->with('category')
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderByRaw('stock - min_stock')
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    // Awal dan akhir bulan berjalan, dipakai perhitungan kerugian dan laba kotor.
    private function currentMonth(): array
    {
        return [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()];
    }
}
