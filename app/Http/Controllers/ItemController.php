<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\Supplier;
use App\Models\Unit;
use App\Services\LowStockNotifier;
use App\Support\CodeGenerator;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ItemController extends Controller
{
    // Pilihan satuan diambil dari tabel units

    // Cari pakai ?q= (nama atau kode)
    public function index(Request $request)
    {
        $items = Item::with('category', 'suppliers')
            ->when($request->q, function ($query, $q) {
                // dibungkus biar orWhere tidak campur dengan filter lain
                $query->where(function ($query) use ($q) {
                    $query->where('name', 'like', "%{$q}%")
                        ->orWhere('code', 'like', "%{$q}%");
                });
            })
            // ?status=active / inactive, kosong = semua
            ->when($request->status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($request->status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('items.index', compact('items'));
    }

    public function create()
    {
        // barang baru hanya boleh pakai kategori/supplier/satuan yang aktif
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $units = Unit::where('is_active', true)->orderBy('name')->get();

        return view('items.create', compact('categories', 'suppliers', 'units'));
    }

    // Stok tidak diisi di sini, mulai 0 dan cuma berubah lewat transaksi
    public function store(Request $request)
    {
        $data = $request->validate($this->rules(), $this->messages());

        // gambar opsional
        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('items', 'public');
        }

        $item = Item::create([
            'code' => CodeGenerator::itemCode(),        // otomatis
            'name' => $data['name'],
            'category_id' => $data['category_id'],
            'unit' => $data['unit'],
            // min_stock diatur master dari halaman Stok Barang, bukan di sini
            'min_stock' => 0,
            'min_stock_mode' => 'manual',
            'buy_price' => $data['buy_price'],
            'sell_price' => $data['sell_price'],
            'image_path' => $imagePath,
        ]);

        $item->suppliers()->sync($data['supplier_ids']);

        return redirect()->route('items.index')->with('success', 'Barang berhasil ditambahkan.');
    }

    public function show(Item $item)
    {
        $item->load('category', 'suppliers');

        return view('items.show', compact('item'));
    }

    public function edit(Item $item)
    {
        // Pilihan = yang aktif + yang nonaktif tapi masih dipakai barang ini
        // (biar tidak hilang dari form, di view diberi label "(nonaktif)")
        $supplierIds = $item->suppliers()->pluck('suppliers.id');

        $categories = Category::where('is_active', true)
            ->orWhere('id', $item->category_id)
            ->orderBy('name')
            ->get();
        $suppliers = Supplier::where('is_active', true)
            ->orWhereIn('id', $supplierIds)
            ->orderBy('name')
            ->get();
        $units = Unit::where('is_active', true)
            ->orWhere('name', $item->unit)
            ->orderBy('name')
            ->get();

        return view('items.edit', compact('item', 'categories', 'suppliers', 'units'));
    }

    // Kode dan stok tidak bisa diubah dari form
    public function update(Request $request, Item $item)
    {
        $data = $request->validate($this->rules($item), $this->messages());

        // kalau switch Aktif tidak terkirim, pakai nilai lama
        $isActive = $request->boolean('is_active', $item->is_active);

        // Barang yang masih ada stoknya tidak boleh dinonaktifkan, nanti stoknya "hilang"
        if ($item->is_active && ! $isActive && $item->stock != 0) {
            return back()->withInput()->withErrors([
                'is_active' => 'Barang masih punya stok ' . Format::qty($item->stock, $item->unit)
                    . '. Habiskan atau sesuaikan stoknya dulu sebelum dinonaktifkan.',
            ]);
        }

        $imagePath = $item->image_path;
        if ($request->hasFile('image')) {
            // ganti gambar: hapus yang lama
            if ($item->image_path) {
                Storage::disk('public')->delete($item->image_path);
            }
            $imagePath = $request->file('image')->store('items', 'public');
        }

        // code, stock, avg_cost, min_stock sengaja tidak ikut diupdate
        $item->update([
            'name' => $data['name'],
            'category_id' => $data['category_id'],
            'unit' => $data['unit'],
            'buy_price' => $data['buy_price'],
            'sell_price' => $data['sell_price'],
            'image_path' => $imagePath,
            'is_active' => $isActive,
        ]);

        // Status aktif berubah, cek ulang notifikasi stok menipis
        if ($item->wasChanged('is_active')) {
            LowStockNotifier::check($item);
        }

        $item->suppliers()->sync($data['supplier_ids']);

        return redirect()->route('items.index')->with('success', 'Barang berhasil diperbarui.');
    }

    // Barang yang sudah pernah dipakai transaksi tidak bisa dihapus
    public function destroy(Item $item)
    {
        if ($item->stockMovements()->exists()) {
            return back()->with('error', 'Barang sudah punya riwayat stok, tidak bisa dihapus. Nonaktifkan saja supaya tidak muncul di pilihan transaksi.');
        }

        if ($item->image_path) {
            Storage::disk('public')->delete($item->image_path);
        }

        // lepas relasi supplier dulu (foreign key item_supplier)
        $item->suppliers()->detach();
        $item->delete();

        return redirect()->route('items.index')->with('success', 'Barang berhasil dihapus.');
    }

    // Validasi untuk store dan update
    // Kategori, supplier, satuan harus aktif. Waktu edit ($item ada), pilihan nonaktif
    // yang sudah terpasang di barang itu tetap boleh
    private function rules(?Item $item = null): array
    {
        $supplierIds = $item ? $item->suppliers()->pluck('suppliers.id')->all() : [];

        return [
            'name' => 'required|string|max:150',
            'category_id' => [
                'required',
                Rule::exists('categories', 'id')->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $item?->category_id)),
            ],
            // minimal 1 supplier, biar barangnya bisa dibeli
            'supplier_ids' => 'required|array|min:1',
            'supplier_ids.*' => [
                Rule::exists('suppliers', 'id')->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $supplierIds)),
            ],
            'unit' => [
                'required',
                Rule::exists('units', 'name')->where(fn ($query) => $query->where('is_active', true)->orWhere('name', $item?->unit)),
            ],
            'buy_price' => 'required|numeric|min:0',
            'sell_price' => 'required|numeric|gte:buy_price',
            'image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ];
    }

    private function messages(): array
    {
        return [
            'category_id.exists' => 'Kategori yang dipilih tidak ada atau sudah dinonaktifkan.',
            'supplier_ids.*.exists' => 'Supplier yang dipilih tidak ada atau sudah dinonaktifkan.',
            'unit.exists' => 'Satuan yang dipilih tidak ada atau sudah dinonaktifkan.',
        ];
    }
}
