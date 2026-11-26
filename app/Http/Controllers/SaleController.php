<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use Illuminate\Http\Request;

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
