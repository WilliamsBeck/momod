<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\Export\PdfExporter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class PurchaseReportController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'date_from' => 'nullable|date',
            'date_to'   => 'nullable|date|after_or_equal:date_from',
            'supplier'  => 'nullable|exists:suppliers,id',
        ], [], [
            'date_from' => 'tanggal awal',
            'date_to'   => 'tanggal akhir',
            'supplier'  => 'supplier',
        ]);

        // Kalau tanggal tidak diisi, laporan memakai bulan ini
        $dateFrom = $request->input('date_from') ?: now()->startOfMonth()->toDateString();
        $dateTo   = $request->input('date_to') ?: now()->endOfMonth()->toDateString();

        $purchases = Purchase::query()
            ->with('supplier')
            ->withCount('items')
            ->whereDate('purchase_date', '>=', $dateFrom)
            ->whereDate('purchase_date', '<=', $dateTo)
            ->when($request->input('supplier'), function ($query, $supplierId) {
                $query->where('supplier_id', $supplierId);
            })
            ->orderBy('purchase_date')
            ->orderBy('id')
            ->get();

        $summary = [
            'count' => $purchases->count(),
            'total' => $purchases->sum('total'),
        ];

        if ($request->input('export') === 'pdf') {
            return $this->exportPdf($purchases, $summary, $dateFrom, $dateTo);
        }

        return view('reports.purchases', [
            'purchases' => $purchases,
            'summary'   => $summary,
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'dateFrom'  => $dateFrom,
            'dateTo'    => $dateTo,
        ]);
    }

    private function exportPdf(Collection $purchases, array $summary, string $dateFrom, string $dateTo)
    {
        $title    = 'Laporan Pembelian ' . $this->formatDate($dateFrom) . ' - ' . $this->formatDate($dateTo);
        $headings = ['Tanggal', 'Kode', 'Supplier', 'No. nota', 'Jumlah barang', 'Total'];

        $rows = $purchases->map(function ($purchase) {
            return [
                $this->formatDate($purchase->purchase_date),
                $purchase->code,
                $purchase->supplier->name,
                $purchase->supplier_invoice ?? '-',
                (string) $purchase->items_count,
                $this->rupiah($purchase->total),
            ];
        })->all();

        // Ringkasan ditambahkan sebagai baris di akhir tabel
        $rows[] = ['Ringkasan', '', '', '', '', ''];
        $rows[] = ['Jumlah transaksi', '', '', '', '', (string) $summary['count']];
        $rows[] = ['Total pembelian', '', '', '', '', $this->rupiah($summary['total'])];

        $exporter = new PdfExporter();

        return $exporter->download($title, $headings, $rows);
    }

    private function formatDate($value): string
    {
        return Carbon::parse($value)->format('d/m/Y');
    }

    private function rupiah($value): string
    {
        return 'Rp ' . number_format($value, 0, ',', '.');
    }
}
