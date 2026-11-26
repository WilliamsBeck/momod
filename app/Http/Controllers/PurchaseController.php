<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\Stock\StockTransactionFactory;
use Illuminate\Http\Request;
use InvalidArgumentException;

// Pembelian tidak punya edit dan hapus: transaksi yang tersimpan tidak boleh diubah (aturan CLAUDE.md).
class PurchaseController extends Controller
{
    // Daftar pembelian, filter tanggal (dari/sampai) dan supplier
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

    // Form pembelian baru
    public function create()
    {
        $suppliers = Supplier::orderBy('name')->get();
        // with('suppliers'): daftar supplier tiap barang dipakai komponen untuk menyaring dropdown barang
        $items = Item::with('suppliers')->orderBy('name')->get();

        return view('purchases.create', compact('suppliers', 'items'));
    }

    // Simpan pembelian. Stok, harga beli, HPP, dan kartu stok diurus PurchaseTransaction.
    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_id'       => 'required|exists:suppliers,id',
            'supplier_invoice'  => 'nullable|string|max:50',
            'purchase_date'     => 'required|date|before_or_equal:today',
            'note'              => 'nullable|string',
            'lines'             => 'required|array|min:1',
            // Pasangan barang dan supplier yang dipilih harus tercatat di tabel item_supplier
            // (exists:tabel,kolom,kolom_syarat,nilai_syarat)
            'lines.*.item_id'   => "required|distinct|exists:item_supplier,item_id,supplier_id,{$request->supplier_id}",
            'lines.*.quantity'  => 'required|numeric|gt:0',
            'lines.*.price'     => 'required|numeric|min:0',
        ], [
            'lines.*.item_id.exists' => 'Barang ini bukan dari supplier yang dipilih.',
        ]);

        try {
            $purchase = StockTransactionFactory::make('purchase', $request->user(), $data)->process();
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('purchases.show', $purchase)
            ->with('success', "Pembelian {$purchase->code} berhasil disimpan.");
    }

    // Detail pembelian dan baris barangnya
    public function show(Purchase $purchase)
    {
        $purchase->load('supplier', 'user', 'items.item');

        return view('purchases.show', compact('purchase'));
    }
}
