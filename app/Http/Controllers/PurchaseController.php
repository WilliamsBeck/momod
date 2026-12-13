<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\Stock\StockReversal;
use App\Services\Stock\StockTransactionFactory;
use App\Support\PeriodLock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

// Pembelian tidak bisa diedit. Hapus khusus master, stok dan HPP dibalik lewat StockReversal
class PurchaseController extends Controller
{
    // Filter: tanggal dari/sampai dan supplier
    public function index(Request $request)
    {
        $purchases = Purchase::with('supplier', 'user')
            ->withCount('items')
            ->when($request->from, fn ($query, $from) => $query->whereDate('purchase_date', '>=', $from))
            ->when($request->to, fn ($query, $to) => $query->whereDate('purchase_date', '<=', $to))
            ->when($request->supplier_id, fn ($query, $supplierId) => $query->where('supplier_id', $supplierId))
            ->latest('purchase_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $suppliers = Supplier::orderBy('name')->get();

        return view('purchases.index', compact('purchases', 'suppliers'));
    }

    public function create()
    {
        // supplier & barang aktif saja
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        // suppliers dipakai buat menyaring dropdown barang per supplier
        $items = Item::with('suppliers')->where('is_active', true)->orderBy('name')->get();

        return view('purchases.create', compact('suppliers', 'items'));
    }

    // Stok, harga beli, HPP, dan kartu stok diurus PurchaseTransaction
    public function store(Request $request)
    {
        // BR-19: tanggal harus setelah opname terakhir difinalisasi
        // Jamnya pakai jam simpan, jadi tanggal hari ini pasti lolos (sama dengan penyesuaian)
        $dateRule = 'required|date|before_or_equal:today';
        $lockedUntil = PeriodLock::lockedUntil();
        if ($lockedUntil) {
            $firstOpenDate = $lockedUntil->copy()->addDay()->startOfDay()->min(today());
            $dateRule .= '|after_or_equal:' . $firstOpenDate->toDateString();
        }

        $data = $request->validate([
            'supplier_id'       => ['required', Rule::exists('suppliers', 'id')->where('is_active', true)],
            'supplier_invoice'  => 'nullable|string|max:50',
            'purchase_date'     => $dateRule,
            'note'              => 'nullable|string',
            'lines'             => 'required|array|min:1',
            // barang harus terdaftar di supplier tsb (item_supplier)
            'lines.*.item_id'   => "required|distinct|exists:item_supplier,item_id,supplier_id,{$request->supplier_id}",
            'lines.*.quantity'  => 'required|numeric|decimal:0,2|gt:0',
            'lines.*.price'     => 'required|numeric|min:0',
        ], [
            'supplier_id.exists'     => 'Supplier yang dipilih tidak ada atau sudah dinonaktifkan.',
            'lines.*.item_id.exists' => 'Barang ini bukan dari supplier yang dipilih.',
            'lines.*.quantity.decimal' => 'Jumlah maksimal 2 angka di belakang koma.',
            'purchase_date.after_or_equal' => 'Tanggal pembelian sudah terkunci oleh stock opname '
                . $lockedUntil?->format('d/m/Y') . '. Pilih tanggal setelahnya, atau buat penyesuaian stok untuk koreksi.',
        ]);

        $inactive = Item::whereIn('id', collect($data['lines'])->pluck('item_id'))->where('is_active', false)->first();
        if ($inactive) {
            return back()->withInput()->with('error', "Barang {$inactive->name} sudah dinonaktifkan.");
        }

        try {
            $purchase = StockTransactionFactory::make('purchase', $request->user(), $data)->process();
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('purchases.show', $purchase)
            ->with('success', "Pembelian {$purchase->code} berhasil disimpan.");
    }

    public function show(Purchase $purchase)
    {
        $purchase->load('supplier', 'user', 'items.item');

        return view('purchases.show', compact('purchase'));
    }

    // Hapus pembelian (master): stok dikurangi lagi, HPP dihitung mundur
    // Kalau barangnya sudah terlanjur terjual, tidak bisa dihapus
    public function destroy(Request $request, Purchase $purchase)
    {
        $purchase->load('items');

        // jumlah jadi minus, harga beli dipakai buat HPP mundur
        $changes = $purchase->items->map(fn ($line) => [
            'item_id' => $line->item_id,
            'delta'   => -$line->quantity,
            'price'   => $line->price,
        ])->all();

        try {
            // BR-19: sudah terkunci opname
            PeriodLock::ensureOpen($purchase->purchase_date, 'Pembelian');

            // Balik stok + hapus dokumen dalam satu transaksi
            DB::transaction(function () use ($request, $purchase, $changes) {
                StockReversal::run($request->user(), $purchase->code, $changes);

                $purchase->items()->delete();   // baris dulu, kalau tidak ketahan foreign key
                $purchase->delete();
            });
        } catch (InsufficientStockException $e) {
            return back()->with('error', 'Pembelian tidak bisa dihapus karena stok barangnya sudah terpakai.');
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('purchases.index')
            ->with('success', "Pembelian {$purchase->code} berhasil dihapus. Stok dan HPP sudah dikembalikan.");
    }
}
