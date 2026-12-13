<?php

namespace App\Services\Stock;

use App\Exceptions\InsufficientStockException;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\HppCalculator;
use App\Services\LowStockNotifier;
use Illuminate\Support\Facades\DB;

// Membatalkan pengaruh sebuah transaksi ke stok: dipakai saat pembelian dihapus dan penjualan di-refund.
// Bukan turunan AbstractStockTransaction, karena tidak membuat dokumen baru (tanpa header dan baris).
// Setiap perubahan tetap tercatat di kartu stok dengan type 'void' dan kode BATAL-<kode dokumen>.
//
// Contoh membatalkan pembelian PB-20261201-001 (stok dikurangi, HPP dihitung mundur):
//   StockReversal::run($user, 'PB-20261201-001', [
//       ['item_id' => 1, 'delta' => -30, 'price' => 67000],
//   ]);
// Contoh refund penjualan PJ-20261201-001 (stok dikembalikan):
//   StockReversal::run($user, 'PJ-20261201-001', [
//       ['item_id' => 1, 'delta' => 2],
//   ]);
class StockReversal
{
    public static function run(User $user, string $code, array $changes): void
    {
        // Satu barang gagal = semua batal, stok tidak setengah berubah
        DB::transaction(function () use ($user, $code, $changes) {
            foreach ($changes as $change) {
                $item   = Item::findOrFail($change['item_id']);
                $before = $item->stock;
                $after  = round($before + $change['delta'], 2);

                // Stok tidak boleh negatif. Pesan ini ditangkap controller.
                if ($after < 0) {
                    throw new InsufficientStockException($item->name, $before);
                }

                // Membatalkan pembelian: HPP dihitung mundur dengan harga beli baris itu
                if (isset($change['price']) && $change['delta'] < 0) {
                    $item->avg_cost = HppCalculator::reverseAverage($before, $item->avg_cost, -$change['delta'], $change['price']);
                }

                $item->stock = $after;

                // Barang nonaktif harus stok 0. Kalau stoknya bertambah lagi, barang otomatis aktif supaya stoknya tetap kelihatan.
                if (! $item->is_active && $item->stock > 0) {
                    $item->is_active = true;
                }

                $item->save();

                StockMovement::record($item, $user, 'void', 'BATAL-' . $code, $before);
                LowStockNotifier::check($item);
            }
        });
    }
}
