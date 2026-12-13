<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Kelola Satuan (master), dibuka dari halaman Barang
// Mirip CategoryController, tanpa halaman detail
class UnitController extends Controller
{
    // Daftar satuan + jumlah barang yang memakainya
    public function index(Request $request)
    {
        $units = Unit::withCount('items')
            ->when($request->q, fn ($query, $q) => $query->where('name', 'like', "%{$q}%"))
            // ?status=active / inactive, kosong = semua
            ->when($request->status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($request->status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('units.index', compact('units'));
    }

    public function create()
    {
        return view('units.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:20|unique:units,name',
        ]);

        Unit::create([
            'name' => $data['name'],
        ]);

        return redirect()->route('units.index')->with('success', 'Satuan berhasil ditambahkan.');
    }

    public function edit(Unit $unit)
    {
        return view('units.edit', compact('unit'));
    }

    // Ganti nama satuan, barang yang pakai nama lama ikut diganti
    public function update(Request $request, Unit $unit)
    {
        $data = $request->validate([
            // abaikan satuan ini sendiri waktu cek nama kembar
            'name' => "required|string|max:20|unique:units,name,{$unit->id}",
        ]);

        // dua tabel berubah, bungkus dalam transaksi
        DB::transaction(function () use ($request, $unit, $data) {
            Item::where('unit', $unit->name)->update(['unit' => $data['name']]);

            $unit->update([
                'name' => $data['name'],
                // kalau switch Aktif tidak terkirim, pakai nilai lama
                'is_active' => $request->boolean('is_active', $unit->is_active),
            ]);
        });

        return redirect()->route('units.index')->with('success', 'Satuan berhasil diperbarui.');
    }

    // Tidak bisa dihapus kalau masih dipakai barang
    public function destroy(Unit $unit)
    {
        if ($unit->items()->exists()) {
            return back()->with('error', 'Satuan masih dipakai barang, tidak bisa dihapus. Nonaktifkan saja supaya tidak muncul di pilihan transaksi.');
        }

        $unit->delete();

        return redirect()->route('units.index')->with('success', 'Satuan berhasil dihapus.');
    }
}
