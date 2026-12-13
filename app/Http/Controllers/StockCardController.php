<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

// Kartu stok satu barang: masuk, keluar, saldo, dan petugasnya
// Read only
class StockCardController extends Controller
{
    private const TYPE_LABELS = [
        'purchase' => 'Pembelian',
        'sale' => 'Penjualan',
        'adjustment' => 'Penyesuaian',
        'opname' => 'Stock Opname',
        'void' => 'Pembatalan',   // hapus pembelian / refund (StockReversal)
    ];

    public function index(Request $request)
    {
        $data = $request->validate([
            'item_id' => 'nullable|exists:items,id',
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
        ]);

        // Dropdown barang
        // Barang nonaktif tetap ada karena riwayatnya masih perlu dilihat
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
            // Saldo awal = stock_after terakhir sebelum tanggal mulai
            // Urut created_at lalu id, sama dengan halaman /stocks
            if ($from) {
                $opening = (float) (StockMovement::where('item_id', $item->id)
                    ->where('created_at', '<', $from)
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->value('stock_after') ?? 0);
            }

            // Saldo akhir = stock_after terakhir sampai tanggal selesai
            // Tanggal selesai kosong = ambil yang paling terakhir
            $closingQuery = StockMovement::where('item_id', $item->id);
            if ($to) {
                $closingQuery->where('created_at', '<=', $to);
            }
            $closing = (float) ($closingQuery
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->value('stock_after') ?? 0);

            // Movement di rentang tanggal (untuk total dan tabel)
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
