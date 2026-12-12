<?php

namespace App\Http\Controllers;

use App\Models\StoreSetting;
use Illuminate\Http\Request;

// Pengaturan > Identitas Toko (khusus master): nama, alamat, telepon, dan penutup struk.
// Lama tunggu dan stok pengaman (kolom di tabel yang sama) diatur dari halaman Stok Barang.
class StoreSettingController extends Controller
{
    public function edit()
    {
        $store = StoreSetting::current();

        return view('store-settings.edit', compact('store'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name'           => 'required|string|max:100',
            'address'        => 'nullable|string|max:255',
            'phone'          => 'nullable|string|max:30',
            'receipt_footer' => 'nullable|string|max:150',
        ], [], [
            'name'           => 'nama toko',
            'address'        => 'alamat',
            'phone'          => 'telepon',
            'receipt_footer' => 'penutup struk',
        ]);

        // Baris pertama diubah. Kalau belum ada, save() membuat baris baru.
        $store = StoreSetting::current();
        $store->fill($data);
        $store->save();

        return redirect()->route('store-settings.edit')
            ->with('success', 'Identitas toko berhasil disimpan.');
    }
}
