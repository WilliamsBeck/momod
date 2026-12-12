<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // Urutan penting: kategori harus ada sebelum barang (ItemSeeder mencari kategori berdasarkan nama).
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            CategorySeeder::class,
            SupplierSeeder::class,
            AdjustmentReasonSeeder::class,
            UnitSeeder::class,               // satuan harus ada sebelum barang
            ItemSeeder::class,
            DummyTransactionSeeder::class,   // transaksi contoh 30 hari terakhir, butuh user, supplier, dan barang
            FeatureDemoSeeder::class,        // contoh stok minimum otomatis dan notifikasi, butuh riwayat penjualan
        ]);
    }
}
