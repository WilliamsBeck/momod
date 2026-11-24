<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\Supplier;
use App\Support\CodeGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ItemController extends Controller
{
    // Pilihan satuan di dropdown, dikelompokkan supaya mudah dicari.
    // Untuk menambah satuan, cukup tambahkan di daftar ini.
    private const UNITS = [
        'Kemasan' => ['sak', 'karung', 'dus', 'box', 'pak', 'roll', 'ikat', 'bal'],
        'Jumlah' => ['buah', 'pcs', 'unit', 'set', 'pasang', 'lembar', 'lusin'],
        'Panjang' => ['meter', 'cm', 'batang', 'lonjor'],
        'Berat' => ['kg', 'gram', 'ons', 'ton'],
        'Luas dan volume' => ['m²', 'm³', 'kubik', 'rit', 'truk'],
        'Cairan' => ['liter', 'ml', 'galon', 'pail', 'kaleng', 'botol', 'tube'],
    ];

    // Daftar barang, dengan pencarian ?q= pada nama dan kode
    public function index(Request $request)
    {
        $items = Item::with('category')
            ->when($request->q, function ($query, $q) {
                // Dibungkus where(function) supaya orWhere tidak bercampur dengan filter lain nanti
                $query->where(function ($query) use ($q) {
                    $query->where('name', 'like', "%{$q}%")
                        ->orWhere('code', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('items.index', compact('items'));
    }

    // Form tambah
    public function create()
    {
        $categories = Category::orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();
        $units = self::UNITS;

        return view('items.create', compact('categories', 'suppliers', 'units'));
    }

    // Simpan barang baru. Stok tidak diisi di sini (mulai dari 0, berubah lewat transaksi).
    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        $data['code'] = CodeGenerator::itemCode();

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('items', 'public');
        }
        unset($data['image']);

        Item::create($data);

        return redirect()->route('items.index')->with('success', 'Barang berhasil ditambahkan.');
    }

    // Detail barang
    public function show(Item $item)
    {
        $item->load('category', 'supplier');

        return view('items.show', compact('item'));
    }

    // Form ubah
    public function edit(Item $item)
    {
        $categories = Category::orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();
        $units = self::UNITS;

        return view('items.edit', compact('item', 'categories', 'suppliers', 'units'));
    }

    // Simpan perubahan. Kode dan stok tidak bisa diubah dari form.
    public function update(Request $request, Item $item)
    {
        $data = $request->validate($this->rules());

        if ($request->hasFile('image')) {
            // Hapus gambar lama dulu, baru simpan yang baru
            if ($item->image_path) {
                Storage::disk('public')->delete($item->image_path);
            }
            $data['image_path'] = $request->file('image')->store('items', 'public');
        }
        unset($data['image']);

        $item->update($data);

        return redirect()->route('items.index')->with('success', 'Barang berhasil diperbarui.');
    }

    // Hapus, kecuali kalau barang sudah pernah dipakai transaksi
    public function destroy(Item $item)
    {
        if ($item->stockMovements()->exists()) {
            return back()->with('error', 'Barang sudah punya riwayat stok, tidak bisa dihapus.');
        }

        if ($item->image_path) {
            Storage::disk('public')->delete($item->image_path);
        }

        $item->delete();

        return redirect()->route('items.index')->with('success', 'Barang berhasil dihapus.');
    }

    // Aturan validasi yang sama untuk store dan update
    private function rules(): array
    {
        return [
            'name' => 'required|string|max:150',
            'category_id' => 'required|exists:categories,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            // in: = satuan harus salah satu dari daftar UNITS
            'unit' => 'required|in:' . implode(',', $this->unitList()),
            'buy_price' => 'required|numeric|min:0',
            'sell_price' => 'required|numeric|gte:buy_price',
            'min_stock' => 'required|numeric|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ];
    }

    // Semua satuan dalam satu daftar (tanpa kelompok), dipakai untuk validasi
    private function unitList(): array
    {
        $list = [];
        foreach (self::UNITS as $group) {
            $list = array_merge($list, $group);
        }

        return $list;
    }
}
