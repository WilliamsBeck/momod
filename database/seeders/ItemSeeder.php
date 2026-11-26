<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use App\Models\Supplier;
use App\Support\CodeGenerator;
use Illuminate\Database\Seeder;
use RuntimeException;

class ItemSeeder extends Seeder
{
    // Membaca database/data/items.csv.
    // Kolom: nama,kategori,supplier,satuan,harga_beli,harga_jual,stok_minimum
    // Kolom supplier boleh berisi lebih dari satu nama, dipisah tanda |
    // contoh: CV Sumber Bangunan Jaya|PT Baja Kokoh Sentosa
    // Harus dijalankan setelah CategorySeeder dan SupplierSeeder.
    public function run(): void
    {
        // ['Semen & Pasir' => 1, 'Besi & Baja' => 2, ...]
        $categoryIds = Category::pluck('id', 'name');
        // ['CV Sumber Bangunan Jaya' => 1, ...]
        $supplierIds = Supplier::pluck('id', 'name');

        $file = fopen(database_path('data/items.csv'), 'r');
        fgetcsv($file); // lewati baris judul kolom

        while (($row = fgetcsv($file)) !== false) {
            [$name, $categoryName, $supplierNames, $unit, $buyPrice, $sellPrice, $minStock] = $row;

            if (! isset($categoryIds[$categoryName])) {
                throw new RuntimeException("Kategori '{$categoryName}' untuk barang '{$name}' tidak ada di CategorySeeder.");
            }

            // "A|B" -> [id A, id B]
            $itemSupplierIds = [];
            foreach (explode('|', $supplierNames) as $supplierName) {
                if (! isset($supplierIds[$supplierName])) {
                    throw new RuntimeException("Supplier '{$supplierName}' untuk barang '{$name}' tidak ada di SupplierSeeder.");
                }
                $itemSupplierIds[] = $supplierIds[$supplierName];
            }

            $item = Item::create([
                'code' => CodeGenerator::itemCode(),
                'name' => $name,
                'category_id' => $categoryIds[$categoryName],
                'unit' => $unit,
                'stock' => 0,                 // stok awal 0, bertambah lewat pembelian
                'min_stock' => $minStock,
                'buy_price' => $buyPrice,
                'avg_cost' => $buyPrice,      // HPP awal = harga beli
                'sell_price' => $sellPrice,
            ]);

            // Simpan supplier barang ini ke tabel item_supplier
            $item->suppliers()->attach($itemSupplierIds);
        }

        fclose($file);
    }
}
