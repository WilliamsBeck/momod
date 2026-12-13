<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Identitas toko (sidebar, login, struk, kop PDF) + pengaturan stok minimum otomatis
// Isinya cuma satu baris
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

    // Pengaturan yang berlaku sekarang
    // Kalau belum pernah disimpan, pakai nilai dari config/store.php (.env)
    public static function current(): self
    {
        return static::first() ?? new static(config('store'));
    }
}
