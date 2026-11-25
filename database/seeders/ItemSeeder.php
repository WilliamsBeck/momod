<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use App\Support\CodeGenerator;
use Illuminate\Database\Seeder;
use RuntimeException;

class ItemSeeder extends Seeder
{
    // Membaca database/data/items.csv.
    // Kolom: nama,kategori,satuan,harga_beli,harga_jual,stok_minimum
    public function run(): void
    {
        // ['Semen & Pasir' => 1, 'Besi & Baja' => 2, ...]
        $categoryIds = Category::pluck('id', 'name');

        $file = fopen(database_path('data/items.csv'), 'r');
        fgetcsv($file); // lewati baris judul kolom

        while (($row = fgetcsv($file)) !== false) {
            [$name, $categoryName, $unit, $buyPrice, $sellPrice, $minStock] = $row;

            if (! isset($categoryIds[$categoryName])) {
                throw new RuntimeException("Kategori '{$categoryName}' untuk barang '{$name}' tidak ada di CategorySeeder.");
            }

            Item::create([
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
        }

        fclose($file);
    }
}
