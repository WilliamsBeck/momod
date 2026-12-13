<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\StoreSetting;
use App\Models\Supplier;
use App\Services\LowStockNotifier;
use App\Services\ReorderPointCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

// Stok Barang: posisi stok sekarang atau per tanggal, HPP, dan nilai stok
// Stok & HPP tidak diubah dari sini, yang bisa diubah cuma stok minimum (master)
// Mode otomatis dihitung ReorderPointCalculator
class StockController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'status' => 'nullable|in:out,low,safe',
            // active (default) / inactive / all
            'active' => 'nullable|in:active,inactive,all',
            'date' => 'nullable|date',
            'q' => 'nullable|string|max:150',
        ]);

        // pakai akhir hari biar movement di tanggal itu ikut
        $date = isset($data['date']) ? Carbon::parse($data['date'])->endOfDay() : null;

        $active = $data['active'] ?? 'active';

        // Query dasar dipakai dua kali (tabel dan total nilai stok),
        // jadi totalnya ikut filter
        $query = Item::query()
            ->when($active === 'active', fn ($q) => $q->where('is_active', true))
            ->when($active === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($data['category_id'] ?? null, fn ($q, $categoryId) => $q->where('category_id', $categoryId))
            ->when($data['supplier_id'] ?? null, fn ($q, $supplierId) => $q->whereHas('suppliers', fn ($q) => $q->where('suppliers.id', $supplierId)))
            ->when($data['q'] ?? null, function ($q, $term) {
                // dibungkus biar orWhere tidak campur dengan filter lain
                $q->where(function ($q) use ($term) {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('code', 'like', "%{$term}%");
                });
            });

        if ($date) {
            // Stok per tanggal = stock_after terakhir sampai akhir hari itu
            // Kalau jamnya sama, id yang menentukan
            $positionSql = '(select sm.stock_after from stock_movements sm'
                . ' where sm.item_id = items.id and sm.created_at <= ?'
                . ' order by sm.created_at desc, sm.id desc limit 1)';

            // HPP-nya dari movement yang sama
            $costSql = '(select sm.cost_price from stock_movements sm'
                . ' where sm.item_id = items.id and sm.created_at <= ?'
                . ' order by sm.created_at desc, sm.id desc limit 1)';

            $position = "coalesce({$positionSql}, 0)";

            // filter status pakai stok per tanggal, bukan items.stock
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

            // total semua hasil filter, bukan cuma halaman ini
            $totalValue = (clone $query)
                ->selectRaw("coalesce(sum(({$position}) * (coalesce({$costSql}, 0))), 0) as total", [$date, $date])
                ->value('total');
        } else {
            // Tanpa tanggal: stok sekarang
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

        // baca pengaturan sekali saja
        $store = StoreSetting::current();

        // Angka untuk tampilan saja, tidak disimpan
        $items->getCollection()->transform(function (Item $item) use ($date, $store) {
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

            // saran stok minimum + teks rumusnya (null kalau data belum cukup)
            $average = ReorderPointCalculator::averageDailySales($item, $store);
            $item->min_stock_suggestion = $average === null ? null : ReorderPointCalculator::formula($average, $store);
            $item->min_stock_formula = $average === null ? null : ReorderPointCalculator::describe($average, $store);

            return $item;
        });

        $categories = Category::orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();

        return view('stocks.index', compact('items', 'categories', 'suppliers', 'date', 'totalValue', 'store', 'active'));
    }

    // Ubah mode & stok minimum satu barang (master)
    // Ini bukan stok, jadi boleh langsung tanpa kelas transaksi
    public function updateMinStock(Request $request, Item $item)
    {
        $data = $request->validate([
            'min_stock_mode' => 'required|in:manual,auto',
            // angka wajib di mode manual saja
            'min_stock' => 'required_if:min_stock_mode,manual|nullable|numeric|min:0',
        ], [
            'min_stock.required_if' => 'Stok minimum wajib diisi untuk mode manual.',
        ], [
            'min_stock_mode' => 'mode stok minimum',
            'min_stock' => 'stok minimum',
        ]);

        // Manual
        if ($data['min_stock_mode'] === 'manual') {
            $item->update(['min_stock_mode' => 'manual', 'min_stock' => $data['min_stock']]);
            LowStockNotifier::check($item);   // batasnya berubah, cek ulang notifikasi

            return back()->with('success', "Stok minimum {$item->name} disimpan.");
        }

        // Otomatis
        $suggestion = ReorderPointCalculator::suggest($item);

        if ($suggestion === null) {
            // data belum cukup: mode tetap disimpan, angka lama dipakai dulu
            $item->update(['min_stock_mode' => 'auto']);

            return back()->with('success', "Mode otomatis {$item->name} disimpan, tetapi data penjualan belum cukup. "
                . 'Stok minimum tetap ' . $this->quantity($item->min_stock, $item->unit) . ' sampai datanya cukup.');
        }

        $item->update(['min_stock_mode' => 'auto', 'min_stock' => $suggestion]);
        LowStockNotifier::check($item);

        return back()->with('success', "Stok minimum {$item->name} dihitung otomatis: " . $this->quantity($suggestion, $item->unit) . '.');
    }

    // Pengaturan otomatis (master): periode penjualan, lama tunggu, stok pengaman
    // Disimpan di store_settings, lalu barang mode otomatis langsung dihitung ulang
    // Opsi "ubah semua ke Otomatis": barang manual yang datanya cukup ikut diubah
    public function updateReorderSettings(Request $request)
    {
        $data = $request->validate([
            'sales_period_days' => 'required|in:' . implode(',', ReorderPointCalculator::PERIODS),
            'lead_time_days' => 'required|integer|min:1|max:90',
            'safety_days' => 'required|integer|min:0|max:60',
        ], [], [
            'sales_period_days' => 'referensi penjualan',
            'lead_time_days' => 'lama tunggu barang dari supplier (hari)',
            'safety_days' => 'stok pengaman (hari)',
        ]);

        // Tabelnya 1 baris, kalau belum ada save() bikin baru (nama toko dari .env)
        $store = StoreSetting::current();
        $store->fill($data);
        $store->save();

        $message = 'Pengaturan stok minimum otomatis disimpan.';

        if ($request->boolean('apply_to_all')) {
            $result = ReorderPointCalculator::enableAutoForAll();
            $message .= " {$result['switched']} barang diubah ke Otomatis.";
            if ($result['skipped'] > 0) {
                $message .= " {$result['skipped']} barang tetap Manual karena data penjualannya belum cukup.";
            }
        }

        $changed = ReorderPointCalculator::recalculateAll();
        $message .= " {$changed} barang mode Otomatis diperbarui.";

        return back()->with('success', $message);
    }

    private function quantity(float $value, string $unit): string
    {
        return number_format($value, 2, ',', '.') . ' ' . $unit;
    }

    // Sama dengan Item::stockStatus(), tapi untuk stok per tanggal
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
