<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

// Halaman Stok Barang: posisi stok saat ini atau per tanggal, HPP, dan nilai stok.
// Stok dan HPP tidak pernah diubah dari sini. Yang boleh diubah hanya stok minimum (khusus master).
class StockController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'status' => 'nullable|in:out,low,safe',
            'date' => 'nullable|date',
            'q' => 'nullable|string|max:150',
        ]);

        // Akhir hari dipakai supaya movement yang tercatat pada tanggal itu ikut dihitung.
        $date = isset($data['date']) ? Carbon::parse($data['date'])->endOfDay() : null;

        // Query dasar berisi semua filter. Dipakai dua kali: untuk tabel dan untuk total nilai stok.
        $query = Item::query()
            ->when($data['category_id'] ?? null, fn ($q, $categoryId) => $q->where('category_id', $categoryId))
            ->when($data['supplier_id'] ?? null, fn ($q, $supplierId) => $q->whereHas('suppliers', fn ($q) => $q->where('suppliers.id', $supplierId)))
            ->when($data['q'] ?? null, function ($q, $term) {
                // Dibungkus where(function) supaya orWhere tidak bercampur dengan filter lain.
                $q->where(function ($q) use ($term) {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('code', 'like', "%{$term}%");
                });
            });

        if ($date) {
            // Posisi historis = stock_after movement terakhir sampai akhir tanggal.
            // Urutan created_at lalu id menentukan movement terakhir kalau waktunya sama.
            $positionSql = '(select sm.stock_after from stock_movements sm'
                . ' where sm.item_id = items.id and sm.created_at <= ?'
                . ' order by sm.created_at desc, sm.id desc limit 1)';

            // HPP historis = cost_price dari movement terakhir yang sama.
            $costSql = '(select sm.cost_price from stock_movements sm'
                . ' where sm.item_id = items.id and sm.created_at <= ?'
                . ' order by sm.created_at desc, sm.id desc limit 1)';

            $position = "coalesce({$positionSql}, 0)";

            // Filter status memakai posisi historis, bukan items.stock.
            if (($data['status'] ?? null) === 'out') {
                $query->whereRaw("{$position} <= 0", [$date]);
            } elseif (($data['status'] ?? null) === 'low') {
                $query->whereRaw("{$position} > 0 and {$position} <= items.min_stock", [$date, $date]);
            } elseif (($data['status'] ?? null) === 'safe') {
                $query->whereRaw("{$position} > items.min_stock", [$date]);
            }

            $items = (clone $query)
                ->with('category')
                ->select('items.*')
                ->selectRaw("{$position} as position_stock", [$date])
                ->selectRaw("coalesce({$costSql}, 0) as position_cost_price", [$date])
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString();

            // Total nilai stok seluruh hasil filter, bukan hanya halaman yang sedang tampil.
            $totalValue = (clone $query)
                ->selectRaw("coalesce(sum(({$position}) * (coalesce({$costSql}, 0))), 0) as total", [$date, $date])
                ->value('total');
        } else {
            // Tanpa tanggal: stok dan HPP saat ini.
            if (($data['status'] ?? null) === 'out') {
                $query->where('stock', '<=', 0);
            } elseif (($data['status'] ?? null) === 'low') {
                $query->where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock');
            } elseif (($data['status'] ?? null) === 'safe') {
                $query->whereColumn('stock', '>', 'min_stock');
            }

            $items = (clone $query)
                ->with('category')
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString();

            $totalValue = (clone $query)
                ->selectRaw('coalesce(sum(stock * avg_cost), 0) as total')
                ->value('total');
        }

        // Siapkan angka yang ditampilkan. Nilai ini hanya untuk tampilan, tidak disimpan.
        $items->getCollection()->transform(function (Item $item) use ($date) {
            if ($date) {
                $item->display_stock = (float) $item->position_stock;
                $item->display_hpp = (float) $item->position_cost_price;
                $item->display_status = $this->statusFromStock($item->display_stock, (float) $item->min_stock);
            } else {
                $item->display_stock = (float) $item->stock;
                $item->display_hpp = (float) $item->avg_cost;
                $item->display_status = $item->stockStatus();
            }

            $item->display_value = $item->display_stock * $item->display_hpp;

            return $item;
        });

        $categories = Category::orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();

        return view('stocks.index', compact('items', 'categories', 'suppliers', 'date', 'totalValue'));
    }

    // Ubah stok minimum satu barang dari tabel Stok Barang (khusus master).
    // Stok minimum bukan stok, jadi boleh diubah langsung tanpa kelas transaksi.
    public function updateMinStock(Request $request, Item $item)
    {
        $data = $request->validate([
            'min_stock' => 'required|numeric|min:0',
        ], [], [
            'min_stock' => 'stok minimum',
        ]);

        $item->update([
            'min_stock' => $data['min_stock'],
        ]);

        // back() = kembali ke alamat sebelumnya, termasuk filter dan halaman tabelnya
        return back()->with('success', "Stok minimum {$item->name} disimpan.");
    }

    // Aturan sama persis dengan Item::stockStatus(), dipakai untuk stok historis.
    private function statusFromStock(float $stock, float $minStock): string
    {
        if ($stock <= 0) {
            return 'Habis';
        }

        if ($stock <= $minStock) {
            return 'Menipis';
        }

        return 'Aman';
    }
}
