<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

// Satuan awal, sama dengan daftar yang dulu ada di ItemController (konstanta UNITS).
// Harus jalan sebelum ItemSeeder, karena barang memakai nama satuan ini.
class UnitSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            'sak', 'karung', 'dus', 'box', 'pak', 'roll', 'ikat', 'bal',      // kemasan
            'buah', 'pcs', 'unit', 'set', 'pasang', 'lembar', 'lusin',        // jumlah
            'meter', 'cm', 'batang', 'lonjor',                                // panjang
            'kg', 'gram', 'ons', 'ton',                                       // berat
            'm²', 'm³', 'kubik', 'rit', 'truk',                               // luas dan volume
            'liter', 'ml', 'galon', 'pail', 'kaleng', 'botol', 'tube',        // cairan
        ];

        foreach ($units as $name) {
            Unit::create(['name' => $name]);
        }
    }
}
