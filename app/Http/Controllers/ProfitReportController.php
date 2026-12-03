<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\Export\PdfExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

// Laporan Laba Kotor per barang untuk rentang tanggal.
// Omzet dan HPP memakai harga/HPP saat transaksi (sale_items), bukan harga barang sekarang.
// Diskon disimpan di header sales, jadi hanya dikurangkan sekali pada laba kotor bersih.
class ProfitReportController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'date_from' => 'nullable|date|before_or_equal:today',
            'date_to' => 'nullable|date|after_or_equal:date_from|before_or_equal:today',
        ], [], [
            'date_from' => 'tanggal awal',
            'date_to' => 'tanggal akhir',
        ]);

        // Default periode: awal bulan berjalan sampai hari ini.
        $to = Carbon::parse($data['date_to'] ?? now()->toDateString())->endOfDay();
        $from = Carbon::parse($data['date_from'] ?? $to->copy()->startOfMonth()->toDateString())->startOfDay();

        // Satu baris per barang, digabung dari semua nota pada periode ini.
        $items = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('items', 'items.id', '=', 'sale_items.item_id')
            ->whereBetween('sales.sale_date', [$from, $to])
            ->groupBy('sale_items.item_id', 'items.code', 'items.name', 'items.unit')
            ->select('sale_items.item_id', 'items.code', 'items.name', 'items.unit')
            ->selectRaw('sum(sale_items.quantity) as quantity')
            ->selectRaw('sum(sale_items.quantity * sale_items.price) as revenue')
            ->selectRaw('sum(sale_items.quantity * sale_items.cost_price) as cost')
            ->orderBy('items.name')
            ->get()
            ->map(function ($row) {
                $revenue = (float) $row->revenue;
                $cost = (float) $row->cost;
                $profit = $revenue - $cost;

                return [
                    'code' => $row->code,
                    'name' => $row->name,
                    'unit' => $row->unit,
                    'quantity' => (float) $row->quantity,
                    'revenue' => $revenue,
                    'cost' => $cost,
                    'profit' => $profit,
                    // Omzet 0 tidak mungkin terjadi pada baris penjualan, tapi tetap dijaga.
                    'margin' => $revenue > 0 ? ($profit / $revenue) * 100 : 0.0,
                ];
            });

        $totalRevenue = (float) $items->sum('revenue');
        $totalCost = (float) $items->sum('cost');
        $totalProfit = (float) $items->sum('profit');

        // Diskon hanya ada di header nota, jadi diambil sekali untuk seluruh periode.
        $totalDiscount = (float) Sale::whereBetween('sale_date', [$from, $to])->sum('discount');

        $totals = [
            'revenue' => $totalRevenue,
            'cost' => $totalCost,
            'discount' => $totalDiscount,
            'profit' => $totalProfit,
            'net' => $totalProfit - $totalDiscount,
        ];

        $period = $from->format('d/m/Y') . ' - ' . $to->format('d/m/Y');
        $dateFrom = $from->toDateString();
        $dateTo = $to->toDateString();

        // Tambah ?export=pdf pada url untuk mengunduh PDF.
        if ($request->export === 'pdf') {
            return $this->pdf($items, $totals, $period);
        }

        return view('reports.profit', compact('items', 'totals', 'period', 'dateFrom', 'dateTo'));
    }

    private function pdf($items, array $totals, string $period)
    {
        $rows = $items->map(fn ($row) => [
            $row['code'],
            $row['name'],
            number_format($row['quantity'], 2, ',', '.') . ' ' . $row['unit'],
            $this->rupiah($row['revenue']),
            $this->rupiah($row['cost']),
            $this->rupiah($row['profit']),
            number_format($row['margin'], 2, ',', '.') . '%',
        ])->all();

        $exporter = new PdfExporter($period, [
            'Total omzet' => $this->rupiah($totals['revenue']),
            'Total HPP' => $this->rupiah($totals['cost']),
            'Total diskon' => $this->rupiah($totals['discount']),
            'Laba kotor bersih' => $this->rupiah($totals['net']),
        ]);

        return $exporter->download(
            'Laporan Laba Kotor',
            ['Kode', 'Barang', 'Terjual', 'Omzet', 'HPP', 'Laba kotor', 'Margin'],
            $rows
        );
    }

    private function rupiah(float $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}
