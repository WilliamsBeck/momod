<?php

namespace App\Http\Controllers;

use App\Models\StockAdjustmentItem;
use App\Services\Export\PdfExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

// Laporan Kerugian: nilai barang keluar dari penyesuaian stok yang alasannya bertanda is_loss.
// Nilai kerugian = quantity x cost_price. Quantity selalu positif (arah diatur direction alasan di baris itu).
class LossReportController extends Controller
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

        // Dasar query: baris penyesuaian dengan alasan kerugian pada rentang tanggal penyesuaian.
        $base = StockAdjustmentItem::query()
            ->join('stock_adjustments', 'stock_adjustments.id', '=', 'stock_adjustment_items.stock_adjustment_id')
            // Alasan ada di setiap baris, bukan di dokumen
            ->join('adjustment_reasons', 'adjustment_reasons.id', '=', 'stock_adjustment_items.adjustment_reason_id')
            ->join('items', 'items.id', '=', 'stock_adjustment_items.item_id')
            ->where('adjustment_reasons.is_loss', true)
            ->whereBetween('stock_adjustments.adjustment_date', [$from, $to]);

        // Tabel 1: per alasan. Satu dokumen penyesuaian dihitung satu kejadian.
        $reasons = (clone $base)
            ->groupBy('adjustment_reasons.id', 'adjustment_reasons.name')
            ->select('adjustment_reasons.name')
            ->selectRaw('count(distinct stock_adjustments.id) as incidents')
            ->selectRaw('sum(stock_adjustment_items.quantity * stock_adjustment_items.cost_price) as value')
            ->orderBy('adjustment_reasons.name')
            ->get()
            ->map(fn ($row) => [
                'name' => $row->name,
                'incidents' => (int) $row->incidents,
                'value' => (float) $row->value,
            ]);

        // Tabel 2: per barang, digabung dari semua penyesuaian pada periode ini.
        $items = (clone $base)
            ->groupBy('stock_adjustment_items.item_id', 'items.code', 'items.name', 'items.unit')
            ->select('items.code', 'items.name', 'items.unit')
            ->selectRaw('sum(stock_adjustment_items.quantity) as quantity')
            ->selectRaw('sum(stock_adjustment_items.quantity * stock_adjustment_items.cost_price) as value')
            ->orderBy('items.name')
            ->get()
            ->map(fn ($row) => [
                'code' => $row->code,
                'name' => $row->name,
                'unit' => $row->unit,
                'quantity' => (float) $row->quantity,
                'value' => (float) $row->value,
            ]);

        $grandTotal = (float) $items->sum('value');

        $period = $from->format('d/m/Y') . ' - ' . $to->format('d/m/Y');
        $dateFrom = $from->toDateString();
        $dateTo = $to->toDateString();

        // Tambah ?export=pdf pada url untuk mengunduh PDF.
        if ($request->export === 'pdf') {
            return $this->pdf($reasons, $items, $grandTotal, $period);
        }

        return view('reports.losses', compact('reasons', 'items', 'grandTotal', 'period', 'dateFrom', 'dateTo'));
    }

    // PdfExporter hanya mendukung satu tabel, jadi dua bagian digabung
    // dengan baris judul bagian (pola yang sama dipakai laporan stok).
    private function pdf($reasons, $items, float $grandTotal, string $period)
    {
        $rows = [];

        $rows[] = ['Kerugian per alasan', '', ''];
        foreach ($reasons as $row) {
            $rows[] = [
                $row['name'],
                number_format($row['incidents'], 0, ',', '.'),
                $this->rupiah($row['value']),
            ];
        }

        $rows[] = ['', '', ''];
        $rows[] = ['Kerugian per barang', '', ''];

        foreach ($items as $row) {
            $rows[] = [
                $row['code'] . ' - ' . $row['name'],
                number_format($row['quantity'], 2, ',', '.') . ' ' . $row['unit'],
                $this->rupiah($row['value']),
            ];
        }

        $exporter = new PdfExporter($period, [
            'Grand total kerugian' => $this->rupiah($grandTotal),
        ]);

        return $exporter->download(
            'Laporan Kerugian',
            ['Keterangan', 'Jumlah', 'Nilai kerugian'],
            $rows
        );
    }

    private function rupiah(float $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}
