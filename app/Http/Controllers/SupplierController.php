<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $suppliers = Supplier::query()
            ->withCount(['items', 'purchases'])
            ->when($request->q, function ($query, $q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%");
                });
            })
            // ?status=active / inactive, kosong = semua
            ->when($request->status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($request->status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('suppliers.index', compact('suppliers'));
    }

    public function create()
    {
        return view('suppliers.create');
    }

    public function store(Request $request)
    {
        Supplier::create($this->validated($request));

        return redirect()->route('suppliers.index')
            ->with('success', 'Supplier berhasil ditambahkan.');
    }

    public function show(Supplier $supplier)
    {
        $purchases = $supplier->purchases()
            ->with('user')
            ->latest('purchase_date')
            ->paginate(10);

        return view('suppliers.show', compact('supplier', 'purchases'));
    }

    public function edit(Supplier $supplier)
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $data = $this->validated($request);
        // kalau switch Aktif tidak terkirim, pakai nilai lama
        $data['is_active'] = $request->boolean('is_active', $supplier->is_active);

        $supplier->update($data);

        return redirect()->route('suppliers.index')
            ->with('success', 'Data supplier berhasil diperbarui.');
    }

    public function destroy(Supplier $supplier)
    {
        // BR-08: sudah dipakai barang/pembelian, tidak boleh dihapus
        if ($supplier->items()->exists() || $supplier->purchases()->exists()) {
            return back()->with('error', 'Supplier tidak bisa dihapus karena sudah dipakai pada barang atau pembelian. Nonaktifkan saja supaya tidak muncul di pilihan transaksi.');
        }

        $supplier->delete();

        return redirect()->route('suppliers.index')
            ->with('success', 'Supplier berhasil dihapus.');
    }

    // Validasi dipakai store() dan update()
    private function validated(Request $request): array
    {
        return $request->validate([
            'name'    => 'required|string|max:150',
            'phone'   => 'required|string|max:30',
            'email'   => 'nullable|email|max:150',
            'address' => 'nullable|string',
        ], [], [
            'name'    => 'nama supplier',
            'phone'   => 'nomor telepon',
            'email'   => 'email',
            'address' => 'alamat',
        ]);
    }
}
