<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidOpnameException;
use App\Models\Category;
use App\Models\Item;
use App\Models\StockOpname;
use App\Services\Stock\StockReversal;
use App\Services\Stock\StockTransactionFactory;
use App\Support\CodeGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

// Alur stock opname:
// 1. store()    : buat draft, stok sistem dicatat saat itu (system_qty)
// 2. update()   : isi jumlah fisik, boleh disimpan berkali-kali (masih draft)
// 3. finalize() : master finalisasi lewat OpnameTransaction, stok = jumlah fisik
// 4. destroy()  : hapus (master). Kalau sudah final, selisihnya dibalik lewat StockReversal
class OpnameController extends Controller
{
    public function index()
    {
        $opnames = StockOpname::with('category', 'user')
            ->withCount('items')
            ->latest()
            ->paginate(10);

        return view('opnames.index', compact('opnames'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('opnames.create', compact('categories'));
    }

    // Draft + satu baris per barang yang dihitung
    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => 'nullable|exists:categories,id',   // kosong = semua barang
            'note' => 'nullable|string',
        ]);

        // barang aktif saja
        $items = Item::where('is_active', true)
            ->when($data['category_id'] ?? null, fn ($query, $categoryId) => $query->where('category_id', $categoryId))
            ->orderBy('name')
            ->get();

        if ($items->isEmpty()) {
            return back()->withInput()->with('error', 'Tidak ada barang di kategori ini.');
        }

        // header dan baris disimpan dalam satu transaksi
        $opname = DB::transaction(function () use ($request, $data, $items) {
            $opname = StockOpname::create([
                'code' => CodeGenerator::next('SO', StockOpname::class),
                'user_id' => $request->user()->id,
                'category_id' => $data['category_id'] ?? null,
                'status' => 'draft',
                'note' => $data['note'] ?? null,
            ]);

            foreach ($items as $item) {
                $opname->items()->create([
                    'item_id' => $item->id,
                    'system_qty' => $item->stock,
                ]);
            }

            return $opname;
        });

        return redirect()->route('opnames.show', $opname)
            ->with('success', "Draft opname {$opname->code} dibuat. Isi jumlah fisik setiap barang.");
    }

    // draft = form isi jumlah fisik, final = read only
    public function show(StockOpname $opname)
    {
        $opname->load('category', 'user', 'finalizer', 'items.item');

        return view('opnames.show', compact('opname'));
    }

    // Simpan jumlah fisik, stok belum berubah
    public function update(Request $request, StockOpname $opname)
    {
        if ($opname->status === 'final') {
            return back()->with('error', 'Opname ini sudah final dan tidak bisa diubah.');
        }

        $data = $request->validate([
            'physical_qty' => 'array',
            'physical_qty.*' => 'nullable|numeric|min:0',
        ]);

        // physical_qty = [id baris => jumlah fisik]
        foreach ($opname->items as $row) {
            $row->update([
                'physical_qty' => $data['physical_qty'][$row->id] ?? null,
            ]);
        }

        return redirect()->route('opnames.show', $opname)->with('success', 'Jumlah fisik tersimpan. Status masih draft.');
    }

    // Finalisasi, khusus master
    public function finalize(Request $request, StockOpname $opname)
    {
        try {
            StockTransactionFactory::make('opname', $request->user(), ['stock_opname_id' => $opname->id])->process();
        } catch (InvalidOpnameException | InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('opnames.show', $opname)
            ->with('success', "Opname {$opname->code} sudah final. Stok barang disamakan dengan jumlah fisik.");
    }

    // Hapus opname (master). Draft belum ubah stok, jadi langsung hapus.
    // Yang sudah final, selisihnya dibalik dulu (delta = -selisih)
    public function destroy(Request $request, StockOpname $opname)
    {
        // BR-19: cuma boleh kalau ini opname terakhir dan belum ada mutasi sesudahnya
        if (! $opname->canBeDeleted()) {
            return back()->with('error', 'Stock opname tidak bisa dihapus karena sudah ada transaksi setelahnya. Buat opname baru atau penyesuaian stok untuk koreksi.');
        }

        $opname->load('items');

        // yang selisihnya 0 skip
        $changes = $opname->status === 'final'
            ? $opname->items->filter(fn ($row) => $row->difference != 0)->map(fn ($row) => [
                'item_id' => $row->item_id,
                'delta'   => -$row->difference,
            ])->values()->all()
            : [];

        try {
            // Balik stok + hapus dokumen dalam satu transaksi
            DB::transaction(function () use ($request, $opname, $changes) {
                if ($changes) {
                    StockReversal::run($request->user(), $opname->code, $changes);
                }

                $opname->items()->delete();   // baris dulu, kalau tidak ketahan foreign key
                $opname->delete();
            });
        } catch (InsufficientStockException $e) {
            return back()->with('error', 'Opname tidak bisa dihapus karena stok barangnya sudah terpakai. ' . $e->getMessage());
        }

        $message = $changes
            ? "Opname {$opname->code} berhasil dihapus. Selisih stoknya sudah dibatalkan."
            : "Opname {$opname->code} berhasil dihapus.";

        return redirect()->route('opnames.index')->with('success', $message);
    }
}
