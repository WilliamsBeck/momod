<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockMovement;
use App\Services\Export\PdfExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

// Laporan Stok: posisi stok dan nilai persediaan per kategori.
// Tanpa tanggal = posisi saat ini (items.stock dan items.avg_cost).
// Dengan tanggal = posisi di akhir hari itu, diambil dari kartu stok (stock_movements).
// Master dan admin boleh membuka. Untuk admin, HPP dan semua nilai Rupiah tidak ditampilkan (halaman dan PDF).
class StockReportController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'date' => 'nullable|date|before_or_equal:today',
        ], [], ['date' => 'tanggal']);

        $date = $request->filled('date') ? Carbon::parse($request->date)->endOfDay() : null;

        $groups = $this->groups($date);
        $grandTotal = array_sum(array_column($groups, 'subtotal'));
        $period = $date
            ? 'Posisi per ' . $date->format('d/m/Y')
            : 'Posisi saat ini (' . now()->format('d/m/Y H:i') . ')';

        if ($request->export === 'pdf') {
            return $this->pdf($groups, $grandTotal, $period);
        }

        return view('reports.stock', compact('groups', 'grandTotal', 'period'));
    }

    // Barang dikelompokkan per kategori:
    // [['name' => 'Semen', 'rows' => [...], 'subtotal' => 1500000], ...]
    private function groups(?Carbon $date): array
    {
        $items = Item::with('category')->orderBy('name')->get()->sortBy('category.name');

        // Pergerakan terakhir setiap barang sampai akhir hari tanggal itu.
        // Diurutkan dari yang lama, lalu keyBy('item_id') menyimpan yang terakhir untuk setiap barang.
        $lastMovements = $date
            ? StockMovement::where('created_at', '<=', $date)->orderBy('created_at')->orderBy('id')->get()->keyBy('item_id')
            : collect();

        $groups = [];
        foreach ($items->groupBy('category.name') as $categoryName => $categoryItems) {
            $rows = [];
            foreach ($categoryItems as $item) {
                if ($date) {
                    $movement = $lastMovements->get($item->id);
                    $stock = $movement->stock_after ?? 0;   // belum ada pergerakan = stok 0
                    $cost = $movement->cost_price ?? null;  // HPP belum ada
                } else {
                    $stock = $item->stock;
                    $cost = $item->avg_cost;
                }

                $rows[] = [
                    'code' => $item->code,
                    'name' => $item->name,
                    'stock' => $stock,
                    'unit' => $item->unit,
                    'cost' => $cost,
                    'value' => $stock * ($cost ?? 0),
                ];
            }

            $groups[] = [
                'name' => $categoryName,
                'rows' => $rows,
                'subtotal' => array_sum(array_column($rows, 'value')),
            ];
        }

        return $groups;
    }

    // PDF memakai tabel umum PdfExporter, jadi nama kategori dan subtotal ditulis sebagai baris biasa
    private function pdf(array $groups, float $grandTotal, string $period)
    {
        // Admin: hanya kode, barang, stok, dan satuan, tanpa HPP, nilai, subtotal, dan total
        if (! auth()->user()->isMaster()) {
            $rows = [];
            foreach ($groups as $group) {
                $rows[] = [$group['name'], '', '', ''];
                foreach ($group['rows'] as $row) {
                    $rows[] = [$row['code'], $row['name'], number_format($row['stock'], 2, ',', '.'), $row['unit']];
                }
            }

            return (new PdfExporter($period))->download('Laporan Stok', ['Kode', 'Barang', 'Stok', 'Satuan'], $rows);
        }

        $rows = [];
        foreach ($groups as $group) {
            $rows[] = [$group['name'], '', '', '', '', ''];
            foreach ($group['rows'] as $row) {
                $rows[] = [
                    $row['code'],
                    $row['name'],
                    number_format($row['stock'], 2, ',', '.'),
                    $row['unit'],
                    $row['cost'] === null ? '-' : $this->rupiah($row['cost']),
                    $this->rupiah($row['value']),
                ];
            }
            $rows[] = ['', 'Subtotal ' . $group['name'], '', '', '', $this->rupiah($group['subtotal'])];
        }

        $exporter = new PdfExporter($period, ['Total nilai stok' => $this->rupiah($grandTotal)]);

        return $exporter->download('Laporan Stok', ['Kode', 'Barang', 'Stok', 'Satuan', 'HPP', 'Nilai stok'], $rows);
    }

    private function rupiah(float $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}
