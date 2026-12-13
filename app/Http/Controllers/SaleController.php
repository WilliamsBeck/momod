<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\User;
use App\Services\Stock\StockReversal;
use App\Support\PeriodLock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class SaleController extends Controller
{
    // Label metode bayar
    private const METHODS = [
        'cash' => 'Tunai',
        'qris' => 'QRIS',
        'card' => 'Kartu',
    ];

    public function index(Request $request)
    {
        $request->validate([
            'q'              => 'nullable|string|max:30',
            'date_from'      => 'nullable|date',
            'date_to'        => 'nullable|date|after_or_equal:date_from',
            'payment_method' => 'nullable|in:cash,qris,card',
        ], [], [
            'q'              => 'kode penjualan',
            'date_from'      => 'tanggal awal',
            'date_to'        => 'tanggal akhir',
            'payment_method' => 'metode bayar',
        ]);

        $sales = Sale::query()
            ->with('user')
            ->withCount('items')
            ->when($request->input('q'), function ($query, $q) {
                $query->where('code', 'like', "%{$q}%");
            })
            ->when($request->input('date_from'), function ($query, $date) {
                $query->whereDate('sale_date', '>=', $date);
            })
            ->when($request->input('date_to'), function ($query, $date) {
                $query->whereDate('sale_date', '<=', $date);
            })
            ->when($request->input('payment_method'), function ($query, $method) {
                $query->where('payment_method', $method);
            })
            ->latest('sale_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('sales.index', [
            'sales'   => $sales,
            'methods' => self::METHODS,
        ]);
    }

    public function show(Sale $sale)
    {
        $sale->load(['user', 'items.item']);

        return view('sales.show', [
            'sale'    => $sale,
            'methods' => self::METHODS,
        ]);
    }

    // Refund: stok dikembalikan lalu penjualannya dihapus
    // Khusus master dan harus konfirmasi password sendiri
    public function refund(Request $request, Sale $sale)
    {
        // BR-19: sudah terkunci opname, tidak bisa refund
        // Dicek sebelum password, percuma minta password kalau pasti ditolak
        try {
            PeriodLock::ensureOpen($sale->sale_date, 'Penjualan');
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $data = $request->validate([
            'password' => 'required|string',
            'reason'   => 'nullable|string|max:255',
        ], [], [
            'password' => 'password',
            'reason'   => 'alasan',
        ]);

        // Cek password master yang sedang login
        if (! Hash::check($data['password'], $request->user()->password)) {
            return back()->with('error', 'Password salah.');
        }

        $sale->load('items');

        // Barang masuk lagi ke stok, HPP tidak berubah
        $changes = $sale->items->map(fn ($line) => [
            'item_id' => $line->item_id,
            'delta'   => $line->quantity,
        ])->all();

        // Balik stok + hapus dokumen dalam satu transaksi
        DB::transaction(function () use ($request, $sale, $changes) {
            StockReversal::run($request->user(), $sale->code, $changes);

            $sale->items()->delete();   // baris dulu, kalau tidak ketahan foreign key
            $sale->delete();
        });

        // Tidak ada kolom alasan di sales, jadi siapa yang refund dicatat di storage/logs
        Log::info("Refund {$sale->code}", [
            'oleh'   => $request->user()->username,
            'alasan' => $data['reason'] ?? '-',
        ]);

        return redirect()->route('sales.index')->with('success', "Penjualan {$sale->code} berhasil di-refund.");
    }

    // Struk, tanpa layout utama
    public function receipt(Sale $sale)
    {
        $sale->load(['user', 'items.item']);

        return view('sales.receipt', [
            'sale'    => $sale,
            'methods' => self::METHODS,
        ]);
    }
}
