<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

// Kartu stok satu barang: pergerakan masuk, keluar, saldo, dan petugas.
// Halaman ini hanya membaca data.
class StockCardController extends Controller
{
    // Label tipe movement untuk tampilan.
    private const TYPE_LABELS = [
        'purchase' => 'Pembelian',
        'sale' => 'Penjualan',
        'adjustment' => 'Penyesuaian',
        'opname' => 'Stock Opname',
        'void' => 'Pembatalan',   // hapus pembelian atau refund penjualan (StockReversal)
    ];

    public function index(Request $request)
    {
        $data = $request->validate([
            'item_id' => 'nullable|exists:items,id',
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
        ]);

        // Daftar barang untuk dropdown. Hanya kolom yang dipakai di tampilan.
        // Semua barang tetap tampil (termasuk nonaktif), karena riwayatnya tetap perlu dilihat
        $items = Item::orderBy('name')->get(['id', 'code', 'name', 'unit', 'is_active']);

        $item = isset($data['item_id'])
            ? Item::with('category')->find($data['item_id'])
            : null;

        $from = isset($data['from']) ? Carbon::parse($data['from'])->startOfDay() : null;
        $to = isset($data['to']) ? Carbon::parse($data['to'])->endOfDay() : null;

        $movements = null;
        $opening = 0.0;
        $closing = 0.0;
        $totalIn = 0.0;
        $totalOut = 0.0;

        if ($item) {
            // Saldo awal = stock_after movement terakhir sebelum tanggal mulai.
            // Urutan created_at lalu id sama dengan posisi historis di halaman /stocks.
            if ($from) {
                $opening = (float) (StockMovement::where('item_id', $item->id)
                    ->where('created_at', '<', $from)
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->value('stock_after') ?? 0);
            }

            // Saldo akhir = stock_after movement terakhir sampai akhir tanggal selesai.
            // Jika tanggal selesai kosong, ambil movement terakhir keseluruhan.
            $closingQuery = StockMovement::where('item_id', $item->id);
            if ($to) {
                $closingQuery->where('created_at', '<=', $to);
            }
            $closing = (float) ($closingQuery
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->value('stock_after') ?? 0);

            // Query movement dalam rentang tanggal, dipakai untuk total dan tabel.
            $range = StockMovement::where('item_id', $item->id)
                ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
                ->when($to, fn ($q) => $q->where('created_at', '<=', $to));

            $totalIn = (float) (clone $range)->sum('qty_in');
            $totalOut = (float) (clone $range)->sum('qty_out');

            $movements = (clone $range)
                ->with('user')
                ->orderBy('created_at')
                ->orderBy('id')
                ->paginate(15)
                ->withQueryString();
        }

        $typeLabels = self::TYPE_LABELS;

        return view('stock-cards.index', compact(
            'items',
            'item',
            'movements',
            'from',
            'to',
            'opening',
            'closing',
            'totalIn',
            'totalOut',
            'typeLabels'
        ));
    }
}
