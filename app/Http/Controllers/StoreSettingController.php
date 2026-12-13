<?php

namespace App\Http\Controllers;

use App\Models\StoreSetting;
use Illuminate\Http\Request;

// Identitas Toko (master): nama, alamat, telepon, penutup struk
// Lama tunggu & stok pengaman diatur dari halaman Stok Barang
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

        // Tabelnya cuma 1 baris, kalau belum ada save() bikin baru
        $store = StoreSetting::current();
        $store->fill($data);
        $store->save();

        return redirect()->route('store-settings.edit')
            ->with('success', 'Identitas toko berhasil disimpan.');
    }
}
