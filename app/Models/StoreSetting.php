<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Identitas toko yang tampil di sidebar, halaman login, struk, dan kop PDF,
// ditambah lama tunggu dan stok pengaman untuk stok minimum otomatis.
// Tabelnya hanya berisi satu baris, diubah master lewat Pengaturan > Identitas Toko.
class StoreSetting extends Model
{
    protected $fillable = [
        'name',
        'address',
        'phone',
        'receipt_footer',
        'lead_time_days',
        'safety_days',
        'sales_period_days',
    ];

    protected $casts = [
        'lead_time_days' => 'integer',
        'safety_days' => 'integer',
        'sales_period_days' => 'integer',
    ];

    // Identitas toko yang sedang berlaku.
    // Kalau master belum pernah menyimpan, dipakai nilai awal dari config/store.php (diisi lewat .env).
    // Objek baru itu belum tersimpan; baru masuk database saat master menekan Simpan.
    public static function current(): self
    {
        return static::first() ?? new static(config('store'));
    }
}
