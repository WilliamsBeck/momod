<?php

namespace App\Http\Controllers;

use App\Models\StoreSetting;
use App\Services\ReorderPointCalculator;
use Illuminate\Http\Request;

// Pengaturan > Identitas Toko (khusus master): nama, alamat, telepon, penutup struk,
// serta lama tunggu dan stok pengaman untuk stok minimum otomatis.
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
            'lead_time_days' => 'required|integer|min:1|max:90',
            'safety_days'    => 'required|integer|min:0|max:60',
        ], [], [
            'name'           => 'nama toko',
            'address'        => 'alamat',
            'phone'          => 'telepon',
            'receipt_footer' => 'penutup struk',
            'lead_time_days' => 'lama tunggu barang dari supplier (hari)',
            'safety_days'    => 'stok pengaman (hari)',
        ]);

        // Baris pertama diubah. Kalau belum ada, save() membuat baris baru.
        $store = StoreSetting::current();
        $store->fill($data);
        $store->save();

        // Lama tunggu atau pengaman bisa berubah, jadi barang mode otomatis langsung dihitung ulang
        $changed = ReorderPointCalculator::recalculateAll();

        $message = 'Identitas toko berhasil disimpan.';
        if ($changed > 0) {
            $message .= " Stok minimum {$changed} barang mode otomatis diperbarui.";
        }

        return redirect()->route('store-settings.edit')->with('success', $message);
    }
}
