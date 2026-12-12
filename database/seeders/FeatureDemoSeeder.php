<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use App\Models\Supplier;
use App\Models\User;
use App\Services\LowStockNotifier;
use App\Services\ReorderPointCalculator;
use App\Services\Stock\StockTransactionFactory;
use App\Support\CodeGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

// Data contoh untuk fitur stok minimum otomatis dan notifikasi stok menipis.
// Dijalankan setelah DummyTransactionSeeder, karena butuh riwayat penjualan 30 hari terakhir.
//
// Hasilnya di halaman Stok Barang dan lonceng notifikasi:
// - Barang kategori Semen & Pasir dan Besi & Baja memakai mode Otomatis (angkanya dari penjualan).
// - Barang kategori lain tetap Manual, arahkan kursor ke angkanya untuk melihat saran otomatis.
// - Gerinda Tangan 4 inch: barang baru mode Otomatis yang belum pernah terjual, jadi "Penjualan belum cukup".
// - Hari ini satu barang terjual habis, jadi ada notifikasi level habis selain yang menipis.
class FeatureDemoSeeder extends Seeder
{
    // Waktu asli saat seeder mulai, patokan untuk "beberapa menit lalu"
    private Carbon $startedAt;

    public function run(): void
    {
        $this->startedAt = Carbon::now();

        $master = User::where('username', 'master')->firstOrFail();
        $admin = User::where('username', 'admin')->firstOrFail();

        $this->switchToAuto(['Semen & Pasir', 'Besi & Baja']);
        $this->newItemWithoutSales($master);
        $this->sellOut($admin);

        Carbon::setTestNow();   // kembalikan waktu normal
    }

    // Barang di kategori ini yang data penjualannya cukup diubah ke mode Otomatis
    private function switchToAuto(array $categoryNames): void
    {
        $categoryIds = Category::whereIn('name', $categoryNames)->pluck('id');

        foreach (Item::whereIn('category_id', $categoryIds)->get() as $item) {
            $suggestion = ReorderPointCalculator::suggest($item);

            if ($suggestion === null) {
                continue;   // data belum cukup, tetap manual
            }

            $item->update(['min_stock_mode' => 'auto', 'min_stock' => $suggestion]);
            LowStockNotifier::check($item);   // batas baru bisa membuat barang ini menipis
        }
    }

    // Barang baru mode Otomatis, dibeli hari ini dan belum pernah terjual
    private function newItemWithoutSales(User $master): void
    {
        Carbon::setTestNow($this->startedAt->copy()->subMinutes(45));

        $supplier = Supplier::where('name', 'CV Sumber Bangunan Jaya')->firstOrFail();

        $item = Item::create([
            'code' => CodeGenerator::itemCode(),
            'name' => 'Gerinda Tangan 4 inch',
            'category_id' => Category::where('name', 'Alat')->firstOrFail()->id,
            'unit' => 'buah',
            'stock' => 0,
            'min_stock' => 3,              // angka manual awal, dipakai sampai data penjualannya cukup
            'min_stock_mode' => 'auto',
            'buy_price' => 350000,
            'avg_cost' => 350000,
            'sell_price' => 420000,
        ]);
        $item->suppliers()->attach($supplier->id);

        StockTransactionFactory::make('purchase', $master, [
            'supplier_id' => $supplier->id,
            'lines' => [['item_id' => $item->id, 'quantity' => 8, 'price' => 350000]],
            'supplier_invoice' => 'INV-' . mt_rand(10000, 99999),
            'note' => 'Barang baru',
        ])->process();
    }

    // Penjualan hari ini yang menghabiskan stok satu barang, supaya ada notifikasi level habis
    private function sellOut(User $admin): void
    {
        Carbon::setTestNow($this->startedAt->copy()->subMinutes(20));

        $item = Item::where('name', 'Palu Kambing')->firstOrFail();

        StockTransactionFactory::make('sale', $admin, [
            'lines' => [['item_id' => $item->id, 'quantity' => (float) $item->stock, 'price' => $item->sell_price]],
            'discount' => 0,
            'payment_method' => 'cash',
            'paid_amount' => $item->stock * $item->sell_price,
        ])->process();
    }
}
