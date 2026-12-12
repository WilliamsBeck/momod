<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Identitas toko yang tampil di sidebar, halaman login, struk, dan kop PDF.
// Tabelnya hanya berisi satu baris, diubah master lewat Pengaturan > Identitas Toko.
class StoreSetting extends Model
{
    protected $fillable = [
        'name',
        'address',
        'phone',
        'receipt_footer',
    ];

    // Identitas toko yang sedang berlaku.
    // Kalau master belum pernah menyimpan, dipakai nilai awal dari config/store.php (diisi lewat .env).
    // Objek baru itu belum tersimpan; baru masuk database saat master menekan Simpan.
    public static function current(): self
    {
        return static::first() ?? new static(config('store'));
    }
}
