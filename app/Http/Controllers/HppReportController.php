<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockMovement;
use App\Services\Export\PdfExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

// Laporan HPP (Harga Pokok Penjualan) format akuntansi untuk rentang tanggal:
//   Persediaan awal + Pembelian bersih ± Penyesuaian stok ± Selisih stock opname
//   = Barang tersedia untuk dijual, dikurangi Persediaan akhir = HPP.
// Semua angka diambil dari kartu stok (stock_movements). Setiap baris kartu stok menyimpan
// stok sebelum, stok sesudah, dan HPP rata-rata sesudah transaksi, jadi nilai persediaan
// (stok x HPP rata-rata) bisa dihitung pada tanggal berapa pun.
class HppReportController extends Controller
{
    // Komponen nilai persediaan per barang. 'sale' adalah barang keluar karena terjual (= HPP).
    private const PARTS = ['purchase', 'adjustment', 'opname', 'sale'];

    // Pembatalan (kode BATAL-...) dimasukkan ke komponen dokumen aslinya,
    // misalnya refund penjualan mengurangi HPP dan hapus pembelian mengurangi pembelian.
    private const VOID_PARTS = ['PB' => 'purchase', 'PJ' => 'sale', 'PY' => 'adjustment', 'SO' => 'opname'];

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

        $items = $this->items($from, $to);

        $totals = ['opening' => 0.0, 'purchase' => 0.0, 'adjustment' => 0.0, 'opname' => 0.0, 'available' => 0.0, 'closing' => 0.0, 'hpp' => 0.0];
        foreach ($items as $row) {
            foreach ($totals as $key => $value) {
                $totals[$key] += $row[$key];
            }
        }

        $period = $from->format('d/m/Y') . ' - ' . $to->format('d/m/Y');
        $dateFrom = $from->toDateString();
        $dateTo = $to->toDateString();

        // Tambah ?export=pdf pada url untuk mengunduh PDF.
        if ($request->export === 'pdf') {
            return $this->pdf($items, $totals, $period);
        }

        return view('reports.hpp', compact('items', 'totals', 'period', 'dateFrom', 'dateTo'));
    }

    // Satu baris per barang yang punya persediaan atau mutasi pada periode ini.
    private function items(Carbon $from, Carbon $to): array
    {
        $movements = StockMovement::where('created_at', '<=', $to)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $rows = [];
        $lastCost = [];   // HPP rata-rata terakhir per barang, untuk menghitung nilai sebelum mutasi

        foreach ($movements as $movement) {
            $itemId = $movement->item_id;
            $rows[$itemId] ??= ['opening' => 0.0, 'purchase' => 0.0, 'adjustment' => 0.0, 'opname' => 0.0, 'sale' => 0.0, 'closing' => 0.0];

            // Nilai persediaan barang ini sesudah mutasi
            $valueAfter = $movement->stock_after * $movement->cost_price;

            if ($movement->created_at < $from) {
                // Sebelum periode: hanya posisi terakhirnya yang dipakai sebagai persediaan awal
                $rows[$itemId]['opening'] = $valueAfter;
            } else {
                // Di dalam periode: perubahan nilai masuk ke komponennya
                $valueBefore = $movement->stock_before * ($lastCost[$itemId] ?? $movement->cost_price);
                $rows[$itemId][$this->part($movement)] += $valueAfter - $valueBefore;
            }

            $rows[$itemId]['closing'] = $valueAfter;
            $lastCost[$itemId] = $movement->cost_price;
        }

        $names = Item::whereIn('id', array_keys($rows))->get()->keyBy('id');

        $result = [];
        foreach ($rows as $itemId => $row) {
            $available = $row['opening'] + $row['purchase'] + $row['adjustment'] + $row['opname'];

            // Barang yang semua angkanya 0 (tanpa persediaan dan tanpa mutasi di periode ini) tidak ditampilkan
            if (max(array_map('abs', $row)) < 0.5) {
                continue;
            }

            $result[] = [
                'code' => $names[$itemId]->code ?? '-',
                'name' => $names[$itemId]->name ?? '-',
                'opening' => $row['opening'],
                'purchase' => $row['purchase'],
                'adjustment' => $row['adjustment'],
                'opname' => $row['opname'],
                'available' => $available,
                'closing' => $row['closing'],
                // HPP = barang tersedia untuk dijual - persediaan akhir (sama dengan nilai barang yang terjual)
                'hpp' => $available - $row['closing'],
            ];
        }

        usort($result, fn ($a, $b) => strcmp($a['name'], $b['name']));

        return $result;
    }

    // Komponen untuk satu baris kartu stok: purchase, sale, adjustment, atau opname
    private function part(StockMovement $movement): string
    {
        if ($movement->type !== 'void') {
            return in_array($movement->type, self::PARTS) ? $movement->type : 'adjustment';
        }

        // Kode pembatalan: BATAL-PB-..., BATAL-PJ-..., BATAL-PY-..., BATAL-SO-...
        $prefix = substr($movement->reference_code, 6, 2);

        return self::VOID_PARTS[$prefix] ?? 'adjustment';
    }

    private function pdf(array $items, array $totals, string $period)
    {
        $rows = array_map(fn ($row) => [
            $row['code'],
            $row['name'],
            $this->rupiah($row['opening']),
            $this->rupiah($row['purchase']),
            $this->rupiah($row['adjustment'] + $row['opname']),
            $this->rupiah($row['closing']),
            $this->rupiah($row['hpp']),
        ], $items);

        $exporter = new PdfExporter($period, [
            'Persediaan awal' => $this->rupiah($totals['opening']),
            'Pembelian bersih' => $this->rupiah($totals['purchase']),
            'Penyesuaian stok' => $this->rupiah($totals['adjustment']),
            'Selisih stock opname' => $this->rupiah($totals['opname']),
            'Barang tersedia untuk dijual' => $this->rupiah($totals['available']),
            'Persediaan akhir' => $this->rupiah($totals['closing']),
            'HPP' => $this->rupiah($totals['hpp']),
        ]);

        return $exporter->download(
            'Laporan HPP',
            ['Kode', 'Barang', 'Persediaan awal', 'Pembelian', 'Penyesuaian dan opname', 'Persediaan akhir', 'HPP'],
            $rows
        );
    }

    private function rupiah(float $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}
