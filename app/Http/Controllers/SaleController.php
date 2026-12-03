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
    // Label metode bayar untuk ditampilkan ke pengguna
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

    // Refund: penjualan dibatalkan, stok dikembalikan, lalu penjualan dihapus.
    // Boleh dilakukan master dan admin, tetapi harus memasukkan password salah satu master yang aktif.
    public function refund(Request $request, Sale $sale)
    {
        // BR-19: penjualan yang tanggalnya sudah dikunci stock opname tidak bisa di-refund.
        // Dicek sebelum password, supaya tidak perlu meminta password master untuk hal yang pasti ditolak.
        try {
            PeriodLock::ensureOpen($sale->sale_date, 'Penjualan');
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $data = $request->validate([
            'password' => 'required|string',
            'reason'   => 'nullable|string|max:255',
        ], [], [
            'password' => 'password master',
            'reason'   => 'alasan',
        ]);

        // Hash::check membandingkan password yang diketik dengan hash password di database
        $masters = User::where('role', 'master')->where('is_active', true)->get();
        $approvedBy = $masters->first(fn (User $master) => Hash::check($data['password'], $master->password));

        if (! $approvedBy) {
            return back()->with('error', 'Password master salah.');
        }

        $sale->load('items');

        // Setiap baris penjualan dibalik: barang kembali masuk ke stok, HPP tidak berubah
        $changes = $sale->items->map(fn ($line) => [
            'item_id' => $line->item_id,
            'delta'   => $line->quantity,
        ])->all();

        // Pengembalian stok dan penghapusan dokumen berhasil semua atau batal semua
        DB::transaction(function () use ($request, $sale, $changes) {
            StockReversal::run($request->user(), $sale->code, $changes);

            $sale->items()->delete();   // baris dulu, karena foreign key menahan header
            $sale->delete();
        });

        // Tabel sales tidak punya kolom alasan, jadi siapa dan kenapa refund dicatat di log Laravel (storage/logs)
        Log::info("Refund {$sale->code}", [
            'oleh'      => $request->user()->email,
            'disetujui' => $approvedBy->email,
            'alasan'    => $data['reason'] ?? '-',
        ]);

        return redirect()->route('sales.index')->with('success', "Penjualan {$sale->code} berhasil di-refund.");
    }

    // Halaman struk: tanpa layout utama, siap dicetak
    public function receipt(Sale $sale)
    {
        $sale->load(['user', 'items.item']);

        return view('sales.receipt', [
            'sale'    => $sale,
            'methods' => self::METHODS,
        ]);
    }
}
