<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    // Daftar kategori, dengan pencarian ?q= dan jumlah barang per kategori
    public function index(Request $request)
    {
        $categories = Category::withCount('items')
            ->when($request->q, fn ($query, $q) => $query->where('name', 'like', "%{$q}%"))
            // Filter status: ?status=active atau ?status=inactive, kosong = semua
            ->when($request->status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($request->status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('categories.index', compact('categories'));
    }

    // Form tambah
    public function create()
    {
        return view('categories.create');
    }

    // Simpan data dari form tambah
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100|unique:categories,name',
            'description' => 'nullable|string|max:255',
        ]);

        // Kiri = nama kolom di tabel categories, kanan = isian dari form
        Category::create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
        ]);

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    // Detail kategori dan barang-barangnya
    public function show(Category $category)
    {
        $items = $category->items()->orderBy('name')->paginate(10);

        return view('categories.show', compact('category', 'items'));
    }

    // Form ubah
    public function edit(Category $category)
    {
        return view('categories.edit', compact('category'));
    }

    // Simpan data dari form ubah
    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            // ",{$category->id}" = abaikan kategori ini sendiri saat cek nama kembar
            'name' => "required|string|max:100|unique:categories,name,{$category->id}",
            'description' => 'nullable|string|max:255',
        ]);

        // Kiri = nama kolom di tabel categories, kanan = isian dari form
        $category->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
        ]);

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    // Hapus, kecuali kalau masih dipakai barang
    public function destroy(Category $category)
    {
        if ($category->items()->exists()) {
            return back()->with('error', 'Kategori masih dipakai oleh barang. Nonaktifkan saja supaya tidak muncul di pilihan transaksi.');
        }

        $category->delete();

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil dihapus.');
    }

    // Nonaktifkan atau aktifkan lagi. Kategori nonaktif tidak muncul di pilihan form barang.
    public function toggleActive(Category $category)
    {
        $category->update(['is_active' => ! $category->is_active]);

        $status = $category->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Kategori {$category->name} berhasil {$status}.");
    }
}
