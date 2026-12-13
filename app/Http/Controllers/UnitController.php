<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Kelola Satuan (khusus master). Dibuka dari tombol "Kelola Satuan" di halaman Barang.
// Polanya sama dengan CategoryController, tanpa halaman detail.
class UnitController extends Controller
{
    // Daftar satuan, dengan pencarian ?q= dan jumlah barang yang memakai setiap satuan
    public function index(Request $request)
    {
        $units = Unit::withCount('items')
            ->when($request->q, fn ($query, $q) => $query->where('name', 'like', "%{$q}%"))
            // Filter status: ?status=active atau ?status=inactive, kosong = semua
            ->when($request->status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($request->status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('units.index', compact('units'));
    }

    // Form tambah
    public function create()
    {
        return view('units.create');
    }

    // Simpan data dari form tambah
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

    // Form ubah
    public function edit(Unit $unit)
    {
        return view('units.edit', compact('unit'));
    }

    // Simpan perubahan. Barang yang memakai nama lama ikut diganti ke nama baru.
    public function update(Request $request, Unit $unit)
    {
        $data = $request->validate([
            // ",{$unit->id}" = abaikan satuan ini sendiri saat cek nama kembar
            'name' => "required|string|max:20|unique:units,name,{$unit->id}",
        ]);

        // Dua tabel berubah bersama, jadi dibungkus transaksi database: berhasil semua atau batal semua
        DB::transaction(function () use ($unit, $data) {
            Item::where('unit', $unit->name)->update(['unit' => $data['name']]);

            $unit->update([
                'name' => $data['name'],
            ]);
        });

        return redirect()->route('units.index')->with('success', 'Satuan berhasil diperbarui.');
    }

    // Hapus, kecuali kalau masih dipakai barang
    public function destroy(Unit $unit)
    {
        if ($unit->items()->exists()) {
            return back()->with('error', 'Satuan masih dipakai barang, tidak bisa dihapus. Nonaktifkan saja supaya tidak muncul di pilihan transaksi.');
        }

        $unit->delete();

        return redirect()->route('units.index')->with('success', 'Satuan berhasil dihapus.');
    }

    // Nonaktifkan atau aktifkan lagi. Satuan nonaktif tidak muncul di pilihan form barang.
    public function toggleActive(Unit $unit)
    {
        $unit->update(['is_active' => ! $unit->is_active]);

        $status = $unit->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Satuan {$unit->name} berhasil {$status}.");
    }
}
