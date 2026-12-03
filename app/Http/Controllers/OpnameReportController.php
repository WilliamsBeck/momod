<?php

namespace App\Http\Controllers;

use App\Models\StockOpname;
use App\Services\Export\PdfExporter;
use Illuminate\Http\Request;

// Laporan Hasil Opname: nilai stok sistem, nilai fisik, dan selisihnya untuk satu sesi opname yang sudah final.
// Kalau belum memilih sesi, yang ditampilkan sesi final terbaru.
class OpnameReportController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'opname' => 'nullable|exists:stock_opnames,id',
        ], [], ['opname' => 'sesi opname']);

        // Pilihan di dropdown: hanya sesi final, terbaru di atas
        $opnames = StockOpname::with('category')
            ->where('status', 'final')
            ->latest('finalized_at')
            ->get();

        $opname = $request->filled('opname')
            ? $opnames->firstWhere('id', $request->opname)
            : $opnames->first();

        if ($request->filled('opname') && ! $opname) {
            return redirect()->route('reports.opnames')->with('error', 'Sesi opname itu belum final.');
        }

        $rows = [];
        $summary = ['system' => 0, 'physical' => 0, 'plus' => 0, 'minus' => 0, 'total' => 0];

        if ($opname) {
            $opname->load('items.item', 'user', 'finalizer');

            // Total nilai stok sistem dan nilai fisik (jumlah x HPP tersimpan), dihitung di model
            $values = $opname->valueSummary();
            $summary['system'] = $values['system'];
            $summary['physical'] = $values['physical'];

            foreach ($opname->items->sortBy('item.name') as $line) {
                $value = $line->difference * $line->cost_price;

                $rows[] = [
                    'code' => $line->item->code,
                    'name' => $line->item->name,
                    'unit' => $line->item->unit,
                    'system' => $line->system_qty,
                    'physical' => $line->physical_qty,
                    'difference' => $line->difference,
                    'cost' => $line->cost_price,
                    'value' => $value,
                ];

                // Nilai selisih plus (barang lebih) dan minus (barang kurang) dijumlah terpisah
                if ($value > 0) {
                    $summary['plus'] += $value;
                } else {
                    $summary['minus'] += $value;
                }
                $summary['total'] += $value;
            }
        }

        if ($request->export === 'pdf' && $opname) {
            return $this->pdf($opname, $rows, $summary);
        }

        return view('reports.opnames', compact('opnames', 'opname', 'rows', 'summary'));
    }

    private function pdf(StockOpname $opname, array $rows, array $summary)
    {
        $pdfRows = array_map(fn ($row) => [
            $row['code'],
            $row['name'],
            number_format($row['system'], 2, ',', '.'),
            number_format($row['physical'], 2, ',', '.'),
            ($row['difference'] > 0 ? '+' : '') . number_format($row['difference'], 2, ',', '.'),
            $this->rupiah($row['cost']),
            $this->rupiah($row['value']),
        ], $rows);

        $period = $opname->code . ', ' . ($opname->category->name ?? 'Semua barang')
            . ', final ' . $opname->finalized_at->format('d/m/Y');

        $exporter = new PdfExporter($period, [
            'Total nilai stok sistem' => $this->rupiah($summary['system']),
            'Total nilai fisik' => $this->rupiah($summary['physical']),
            'Nilai selisih plus' => $this->rupiah($summary['plus']),
            'Nilai selisih minus' => $this->rupiah($summary['minus']),
            'Total nilai selisih' => $this->rupiah($summary['total']),
        ]);

        return $exporter->download(
            'Laporan Hasil Opname ' . $opname->code,
            ['Kode', 'Barang', 'Stok sistem', 'Jumlah fisik', 'Selisih', 'HPP', 'Nilai selisih'],
            $pdfRows
        );
    }

    private function rupiah(float $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}
