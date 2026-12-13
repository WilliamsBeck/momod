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

// Pembelian tidak punya edit. Hapus hanya untuk master, lewat StockReversal supaya stok dan HPP ikut dibatalkan.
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
        // Hanya supplier dan barang yang aktif yang bisa dipilih
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        // with('suppliers'): daftar supplier tiap barang dipakai komponen untuk menyaring dropdown barang
        $items = Item::with('suppliers')->where('is_active', true)->orderBy('name')->get();

        return view('purchases.create', compact('suppliers', 'items'));
    }

    // Simpan pembelian. Stok, harga beli, HPP, dan kartu stok diurus PurchaseTransaction.
    public function store(Request $request)
    {
        // BR-19: tanggal pembelian harus setelah finalisasi stock opname terakhir.
        // Jam pembelian memakai jam simpan, jadi pembelian bertanggal hari ini selalu boleh
        // (pasti setelah opname). Tanggal lain harus setelah hari finalisasi opname. Sama seperti penyesuaian.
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
            // Pasangan barang dan supplier yang dipilih harus tercatat di tabel item_supplier
            // (exists:tabel,kolom,kolom_syarat,nilai_syarat)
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

        // Barang nonaktif tidak boleh dibeli lagi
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

    // Detail pembelian dan baris barangnya
    public function show(Purchase $purchase)
    {
        $purchase->load('supplier', 'user', 'items.item');

        return view('purchases.show', compact('purchase'));
    }

    // Hapus pembelian (khusus master). Stok setiap barang dikurangi lagi dan HPP dihitung mundur.
    // Kalau stoknya sudah terpakai (misalnya sudah terjual), pembelian tidak bisa dihapus.
    public function destroy(Request $request, Purchase $purchase)
    {
        $purchase->load('items');

        // Setiap baris pembelian dibalik: jumlah jadi minus, harga beli dipakai untuk HPP mundur
        $changes = $purchase->items->map(fn ($line) => [
            'item_id' => $line->item_id,
            'delta'   => -$line->quantity,
            'price'   => $line->price,
        ])->all();

        try {
            // BR-19: pembelian yang tanggalnya sudah dikunci stock opname tidak bisa dihapus
            PeriodLock::ensureOpen($purchase->purchase_date, 'Pembelian');

            // Pembatalan stok dan penghapusan dokumen berhasil semua atau batal semua
            DB::transaction(function () use ($request, $purchase, $changes) {
                StockReversal::run($request->user(), $purchase->code, $changes);

                $purchase->items()->delete();   // baris dulu, karena foreign key menahan header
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
