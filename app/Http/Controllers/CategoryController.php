<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    // Daftar kategori + jumlah barangnya, bisa dicari pakai ?q=
    public function index(Request $request)
    {
        $categories = Category::withCount('items')
            ->when($request->q, fn ($query, $q) => $query->where('name', 'like', "%{$q}%"))
            // ?status=active / inactive, kosong = semua
            ->when($request->status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($request->status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('categories.index', compact('categories'));
    }

    public function create()
    {
        return view('categories.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100|unique:categories,name',
            'description' => 'nullable|string|max:255',
        ]);

        Category::create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
        ]);

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function show(Category $category)
    {
        $items = $category->items()->orderBy('name')->paginate(10);

        return view('categories.show', compact('category', 'items'));
    }

    public function edit(Category $category)
    {
        return view('categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            // abaikan kategori ini sendiri waktu cek nama kembar
            'name' => "required|string|max:100|unique:categories,name,{$category->id}",
            'description' => 'nullable|string|max:255',
        ]);

        $category->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            // kalau switch Aktif tidak terkirim, pakai nilai lama
            'is_active' => $request->boolean('is_active', $category->is_active),
        ]);

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    // Tidak bisa dihapus kalau masih dipakai barang
    public function destroy(Category $category)
    {
        if ($category->items()->exists()) {
            return back()->with('error', 'Kategori masih dipakai oleh barang. Nonaktifkan saja supaya tidak muncul di pilihan transaksi.');
        }

        $category->delete();

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil dihapus.');
    }
}
