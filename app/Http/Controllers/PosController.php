<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Models\Item;
use App\Services\Stock\SaleTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class PosController extends Controller
{
    // Halaman POS: hanya menampilkan barang yang stoknya masih ada.
    public function index(Request $request)
    {
        $q = $request->query('q');
        $q = is_string($q) ? trim($q) : '';

        // Semua barang berstok dipakai untuk memulihkan keranjang setelah validasi gagal.
        // Daftar yang ditampilkan tetap disaring sesuai kata kunci pencarian.
        $allItems = Item::query()
            ->with('category')
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->orderBy('name')
            ->get();

        // Tombol pil filter kategori: hanya kategori yang punya barang berstok, urut nama.
        // Penyaringan per kategori dilakukan JavaScript di halaman, tanpa reload.
        $categories = $allItems->pluck('category')->unique('id')->sortBy('name')->values();

        $items = $q === ''
            ? $allItems
            : $allItems->filter(function (Item $item) use ($q) {
                return Str::contains($item->name, $q, true) || Str::contains($item->code, $q, true);
            })->values();

        return view('pos.index', compact('items', 'allItems', 'categories', 'q'));
    }

    // Simpan penjualan. Harga selalu diambil ulang dari database, bukan dari request browser.
    public function store(Request $request)
    {
        $requestedMethod = $request->input('payment_method');
        $requestedMethod = is_string($requestedMethod) ? $requestedMethod : '';

        $data = $request->validate([
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_id' => ['required', 'integer', 'distinct', 'exists:items,id'],
            'lines.*.quantity' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
            'discount' => ['required', 'numeric', 'min:0'],
            'payment_method' => ['required', Rule::in(['cash', 'qris', 'card'])],
            'paid' => [Rule::requiredIf($requestedMethod === 'cash'), 'nullable', 'numeric', 'min:0'],
            // Nomor referensi QRIS/kartu tidak wajib (input-nya tidak ditampilkan di POS)
            'reference' => ['nullable', 'string', 'max:50'],
        ], [
            'lines.required' => 'Tambahkan minimal satu barang ke keranjang.',
            'lines.array' => 'Data keranjang tidak valid.',
            'lines.min' => 'Tambahkan minimal satu barang ke keranjang.',
            'lines.*.item_id.required' => 'Barang pada keranjang tidak lengkap.',
            'lines.*.item_id.integer' => 'Barang pada keranjang tidak valid.',
            'lines.*.item_id.distinct' => 'Barang yang sama tidak boleh muncul dua kali.',
            'lines.*.item_id.exists' => 'Barang yang dipilih tidak ditemukan.',
            'lines.*.quantity.required' => 'Jumlah barang wajib diisi.',
            'lines.*.quantity.numeric' => 'Jumlah barang harus berupa angka.',
            'lines.*.quantity.decimal' => 'Jumlah maksimal 2 angka di belakang koma.',
            'lines.*.quantity.gt' => 'Jumlah barang harus lebih dari 0.',
            'discount.required' => 'Diskon wajib diisi. Isi 0 kalau tidak ada diskon.',
            'discount.numeric' => 'Diskon harus berupa angka.',
            'discount.min' => 'Diskon tidak boleh negatif.',
            'payment_method.required' => 'Pilih metode pembayaran.',
            'payment_method.in' => 'Metode pembayaran tidak dikenal.',
            'paid.required' => 'Uang yang diterima wajib diisi untuk pembayaran tunai.',
            'paid.numeric' => 'Uang yang diterima harus berupa angka.',
            'paid.min' => 'Uang yang diterima tidak boleh negatif.',
            'reference.string' => 'Nomor referensi tidak valid.',
            'reference.max' => 'Nomor referensi maksimal 50 karakter.',
        ]);

        // Ambil ulang barang dari database. Harga dari form/JavaScript tidak dipercaya.
        $catalog = Item::whereIn('id', collect($data['lines'])->pluck('item_id'))
            ->get()
            ->keyBy('id');

        $lines = collect($data['lines'])->map(function (array $line) use ($catalog) {
            $item = $catalog->get((int) $line['item_id']);

            if (! $item) {
                throw ValidationException::withMessages([
                    'lines' => 'Barang yang dipilih tidak ditemukan. Muat ulang halaman POS.',
                ]);
            }

            if (! $item->is_active) {
                throw ValidationException::withMessages([
                    'lines' => "Barang {$item->name} sudah dinonaktifkan.",
                ]);
            }

            return [
                'item_id' => $item->id,
                'quantity' => (float) $line['quantity'],
                'price' => (float) $item->sell_price,
            ];
        })->all();

        $method = $data['payment_method'];
        $paid = $method === 'cash' ? (float) $data['paid'] : 0.0;
        $reference = $method === 'cash' ? null : ($data['reference'] ?? null);

        try {
            $sale = (new SaleTransaction(
                $request->user(),
                $lines,
                (float) $data['discount'],
                $method,
                $paid,
                $reference
            ))->process();
        } catch (InsufficientStockException | InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('pos.index')
            ->with('success', "Transaksi {$sale->code} berhasil. Total Rp " . number_format($sale->grand_total, 0, ',', '.') . '.')
            ->with('sale_id', $sale->id);
    }
}
