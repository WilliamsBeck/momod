<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Services\Export\PdfExporter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class SalesReportController extends Controller
{
    // Label metode bayar untuk ditampilkan ke pengguna
    private const METHODS = [
        'cash' => 'Tunai',
        'qris' => 'QRIS',
        'card' => 'Kartu',
    ];

    public function index(Request $request)
    {
        $request->validate([
            'date_from'      => 'nullable|date',
            'date_to'        => 'nullable|date|after_or_equal:date_from',
            'payment_method' => 'nullable|in:cash,qris,card',
        ], [], [
            'date_from'      => 'tanggal awal',
            'date_to'        => 'tanggal akhir',
            'payment_method' => 'metode bayar',
        ]);

        // Kalau tanggal tidak diisi, laporan memakai bulan ini
        $dateFrom = $request->input('date_from') ?: now()->startOfMonth()->toDateString();
        $dateTo   = $request->input('date_to') ?: now()->endOfMonth()->toDateString();
        $method   = $request->input('payment_method');

        $sales = Sale::query()
            ->with('user')
            ->whereDate('sale_date', '>=', $dateFrom)
            ->whereDate('sale_date', '<=', $dateTo)
            ->when($method, function ($query, $method) {
                $query->where('payment_method', $method);
            })
            ->orderBy('sale_date')
            ->orderBy('id')
            ->get();

        $summary = $this->summary($sales);

        if ($request->input('export') === 'pdf') {
            return $this->exportPdf($sales, $summary, $dateFrom, $dateTo);
        }

        return view('reports.sales', [
            'sales'    => $sales,
            'summary'  => $summary,
            'methods'  => self::METHODS,
            'dateFrom' => $dateFrom,
            'dateTo'   => $dateTo,
        ]);
    }

    // Jumlah transaksi, total omzet, dan rekap per metode bayar
    private function summary(Collection $sales): array
    {
        $perMethod = [];
        foreach (self::METHODS as $key => $label) {
            $group = $sales->where('payment_method', $key);

            $perMethod[$key] = [
                'label' => $label,
                'count' => $group->count(),
                'total' => $group->sum('grand_total'),
            ];
        }

        return [
            'count'      => $sales->count(),
            'total'      => $sales->sum('grand_total'),
            'per_method' => $perMethod,
        ];
    }

    private function exportPdf(Collection $sales, array $summary, string $dateFrom, string $dateTo)
    {
        $title    = 'Laporan Penjualan ' . $this->formatDate($dateFrom) . ' - ' . $this->formatDate($dateTo);
        $headings = ['Tanggal', 'Kode', 'Kasir', 'Subtotal', 'Diskon', 'Grand total', 'Metode'];

        $rows = $sales->map(function ($sale) {
            return [
                $this->formatDate($sale->sale_date),
                $sale->code,
                $sale->user->name,
                $this->rupiah($sale->subtotal),
                $this->rupiah($sale->discount),
                $this->rupiah($sale->grand_total),
                self::METHODS[$sale->payment_method] ?? $sale->payment_method,
            ];
        })->all();

        // Ringkasan ditambahkan sebagai baris di akhir tabel
        $rows[] = ['Ringkasan', '', '', '', '', '', ''];
        $rows[] = ['Jumlah transaksi', '', '', '', '', (string) $summary['count'], ''];
        $rows[] = ['Total omzet', '', '', '', '', $this->rupiah($summary['total']), ''];
        foreach ($summary['per_method'] as $row) {
            $rows[] = ['Rekap ' . $row['label'] . ' (' . $row['count'] . ' transaksi)', '', '', '', '', $this->rupiah($row['total']), ''];
        }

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
