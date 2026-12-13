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
// 1. store()    : buat draft. Stok sistem setiap barang dicatat saat itu (system_qty).
// 2. update()   : admin/master mengisi jumlah fisik, bisa disimpan berkali-kali. Status tetap draft.
// 3. finalize() : master memfinalkan lewat OpnameTransaction. Stok disamakan dengan jumlah fisik.
// 4. destroy()  : master menghapus. Kalau sudah final, selisihnya dibatalkan lewat StockReversal.
class OpnameController extends Controller
{
    // Daftar sesi opname
    public function index()
    {
        $opnames = StockOpname::with('category', 'user')
            ->withCount('items')
            ->latest()
            ->paginate(10);

        return view('opnames.index', compact('opnames'));
    }

    // Form mulai opname baru
    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('opnames.create', compact('categories'));
    }

    // Buat draft opname dan satu baris untuk setiap barang yang dihitung
    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => 'nullable|exists:categories,id',   // kosong = semua barang
            'note' => 'nullable|string',
        ]);

        // Hanya barang aktif yang dihitung di opname baru
        $items = Item::where('is_active', true)
            ->when($data['category_id'] ?? null, fn ($query, $categoryId) => $query->where('category_id', $categoryId))
            ->orderBy('name')
            ->get();

        if ($items->isEmpty()) {
            return back()->withInput()->with('error', 'Tidak ada barang di kategori ini.');
        }

        // Header dan semua barisnya disimpan sekaligus: kalau satu gagal, semua dibatalkan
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
                    'system_qty' => $item->stock,   // stok sistem saat draft dibuat
                ]);
            }

            return $opname;
        });

        return redirect()->route('opnames.show', $opname)
            ->with('success', "Draft opname {$opname->code} dibuat. Isi jumlah fisik setiap barang.");
    }

    // Detail: draft = form isi jumlah fisik, final = hanya dibaca
    public function show(StockOpname $opname)
    {
        $opname->load('category', 'user', 'finalizer', 'items.item');

        return view('opnames.show', compact('opname'));
    }

    // Simpan jumlah fisik. Status tetap draft, stok belum berubah.
    public function update(Request $request, StockOpname $opname)
    {
        if ($opname->status === 'final') {
            return back()->with('error', 'Opname ini sudah final dan tidak bisa diubah.');
        }

        $data = $request->validate([
            'physical_qty' => 'array',
            'physical_qty.*' => 'nullable|numeric|min:0',
        ]);

        // physical_qty berbentuk [id baris opname => jumlah fisik]
        foreach ($opname->items as $row) {
            $row->update([
                'physical_qty' => $data['physical_qty'][$row->id] ?? null,
            ]);
        }

        return redirect()->route('opnames.show', $opname)->with('success', 'Jumlah fisik tersimpan. Status masih draft.');
    }

    // Finalisasi (khusus master, lihat middleware role:master di routes/stok.php)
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

    // Hapus opname (khusus master). Draft belum mengubah stok, jadi langsung dihapus.
    // Yang sudah final, selisihnya dibalik dulu lewat StockReversal (delta = -selisih per barang).
    public function destroy(Request $request, StockOpname $opname)
    {
        // BR-19: opname final hanya boleh dihapus kalau itu yang terakhir dan belum ada mutasi sesudahnya
        if (! $opname->canBeDeleted()) {
            return back()->with('error', 'Stock opname tidak bisa dihapus karena sudah ada transaksi setelahnya. Buat opname baru atau penyesuaian stok untuk koreksi.');
        }

        $opname->load('items');

        // Barang tanpa selisih tidak mengubah stok, jadi tidak perlu dibalik
        $changes = $opname->status === 'final'
            ? $opname->items->filter(fn ($row) => $row->difference != 0)->map(fn ($row) => [
                'item_id' => $row->item_id,
                'delta'   => -$row->difference,
            ])->values()->all()
            : [];

        try {
            // Pembatalan stok dan penghapusan dokumen berhasil semua atau batal semua
            DB::transaction(function () use ($request, $opname, $changes) {
                if ($changes) {
                    StockReversal::run($request->user(), $opname->code, $changes);
                }

                $opname->items()->delete();   // baris dulu, karena foreign key menahan header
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
