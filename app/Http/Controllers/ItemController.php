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
    // Pilihan satuan di dropdown diambil dari tabel units (dikelola di halaman Kelola Satuan).

    // Daftar barang, dengan pencarian ?q= pada nama dan kode
    public function index(Request $request)
    {
        $items = Item::with('category', 'suppliers')
            ->when($request->q, function ($query, $q) {
                // Dibungkus where(function) supaya orWhere tidak bercampur dengan filter lain nanti
                $query->where(function ($query) use ($q) {
                    $query->where('name', 'like', "%{$q}%")
                        ->orWhere('code', 'like', "%{$q}%");
                });
            })
            // Filter status: ?status=active atau ?status=inactive, kosong = semua
            ->when($request->status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($request->status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('items.index', compact('items'));
    }

    // Form tambah
    public function create()
    {
        // Barang baru hanya boleh memakai kategori, supplier, dan satuan yang aktif
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $units = Unit::where('is_active', true)->orderBy('name')->get();

        return view('items.create', compact('categories', 'suppliers', 'units'));
    }

    // Simpan barang baru. Stok tidak diisi di sini (mulai dari 0, berubah lewat transaksi).
    public function store(Request $request)
    {
        $data = $request->validate($this->rules(), $this->messages());

        // Gambar tidak wajib. Kalau ada, simpan file-nya dan catat lokasinya.
        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('items', 'public');
        }

        // Kiri = nama kolom di tabel items, kanan = isian dari form atau dibuat sistem.
        // stock dan avg_cost tidak ditulis: mulai dari 0 dan hanya diubah oleh kelas transaksi.
        $item = Item::create([
            'code' => CodeGenerator::itemCode(),        // dibuat sistem
            'name' => $data['name'],
            'category_id' => $data['category_id'],
            'unit' => $data['unit'],
            'min_stock' => $data['min_stock'],
            'buy_price' => $data['buy_price'],
            'sell_price' => $data['sell_price'],
            'image_path' => $imagePath,                 // lokasi file, bukan file-nya
        ]);

        // Simpan daftar supplier barang ini ke tabel item_supplier
        $item->suppliers()->sync($data['supplier_ids']);

        return redirect()->route('items.index')->with('success', 'Barang berhasil ditambahkan.');
    }

    // Detail barang
    public function show(Item $item)
    {
        $item->load('category', 'suppliers');

        return view('items.show', compact('item'));
    }

    // Form ubah
    public function edit(Item $item)
    {
        // Pilihan = data aktif, ditambah data nonaktif yang sedang dipakai barang ini
        // (supaya tidak hilang dari form; di tampilan diberi label "(nonaktif)").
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

    // Simpan perubahan. Kode dan stok tidak bisa diubah dari form.
    public function update(Request $request, Item $item)
    {
        $data = $request->validate($this->rules($item), $this->messages());

        // Kalau tidak ada gambar baru, tetap pakai gambar lama
        $imagePath = $item->image_path;
        if ($request->hasFile('image')) {
            // Hapus gambar lama dulu, baru simpan yang baru
            if ($item->image_path) {
                Storage::disk('public')->delete($item->image_path);
            }
            $imagePath = $request->file('image')->store('items', 'public');
        }

        // Kiri = nama kolom di tabel items, kanan = isian dari form.
        // code, stock, dan avg_cost tidak ditulis, jadi tidak ikut berubah.
        $item->update([
            'name' => $data['name'],
            'category_id' => $data['category_id'],
            'unit' => $data['unit'],
            'min_stock' => $data['min_stock'],
            'buy_price' => $data['buy_price'],
            'sell_price' => $data['sell_price'],
            'image_path' => $imagePath,
        ]);

        // Stok minimum diubah dari form barang: cek ulang notifikasi stok menipis
        if ($item->wasChanged('min_stock')) {
            LowStockNotifier::check($item);
        }

        // sync() = samakan isi item_supplier dengan pilihan di form:
        // supplier yang baru dicentang ditambah, yang tidak dicentang lagi dihapus.
        $item->suppliers()->sync($data['supplier_ids']);

        return redirect()->route('items.index')->with('success', 'Barang berhasil diperbarui.');
    }

    // Hapus, kecuali kalau barang sudah pernah dipakai transaksi
    public function destroy(Item $item)
    {
        if ($item->stockMovements()->exists()) {
            return back()->with('error', 'Barang sudah punya riwayat stok, tidak bisa dihapus. Nonaktifkan saja supaya tidak muncul di pilihan transaksi.');
        }

        if ($item->image_path) {
            Storage::disk('public')->delete($item->image_path);
        }

        // Lepas dulu hubungan dengan supplier, karena foreign key item_supplier menahan penghapusan barang
        $item->suppliers()->detach();
        $item->delete();

        return redirect()->route('items.index')->with('success', 'Barang berhasil dihapus.');
    }

    // Nonaktifkan atau aktifkan lagi. Barang nonaktif tidak muncul di POS, pembelian, penyesuaian, dan opname baru.
    public function toggleActive(Item $item)
    {
        // Barang yang masih punya stok tidak boleh dinonaktifkan, supaya stoknya tidak "tersembunyi"
        if ($item->is_active && $item->stock != 0) {
            return back()->with('error', 'Barang masih punya stok ' . Format::qty($item->stock, $item->unit)
                . '. Habiskan atau sesuaikan stoknya dulu sebelum dinonaktifkan.');
        }

        $item->update(['is_active' => ! $item->is_active]);

        // Barang nonaktif tidak dikirimi notifikasi stok menipis; yang belum dibaca ditandai dibaca
        LowStockNotifier::check($item);

        $status = $item->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Barang {$item->name} berhasil {$status}.");
    }

    // Aturan validasi yang sama untuk store dan update.
    // Kategori, supplier, dan satuan harus aktif. Saat ubah barang ($item terisi),
    // pilihan nonaktif yang sudah dipakai barang itu tetap boleh (tidak dipaksa diganti).
    private function rules(?Item $item = null): array
    {
        $supplierIds = $item ? $item->suppliers()->pluck('suppliers.id')->all() : [];

        return [
            'name' => 'required|string|max:150',
            'category_id' => [
                'required',
                Rule::exists('categories', 'id')->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $item?->category_id)),
            ],
            // Minimal satu supplier, supaya barang bisa dibeli di modul Pembelian
            'supplier_ids' => 'required|array|min:1',
            'supplier_ids.*' => [
                Rule::exists('suppliers', 'id')->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $supplierIds)),
            ],
            // Satuan harus ada di tabel units (kolom name)
            'unit' => [
                'required',
                Rule::exists('units', 'name')->where(fn ($query) => $query->where('is_active', true)->orWhere('name', $item?->unit)),
            ],
            'buy_price' => 'required|numeric|min:0',
            'sell_price' => 'required|numeric|gte:buy_price',
            'min_stock' => 'required|numeric|min:0',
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
