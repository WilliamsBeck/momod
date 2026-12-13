<?php

namespace App\Services\Stock;

use App\Exceptions\InsufficientStockException;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\HppCalculator;
use App\Services\LowStockNotifier;
use Illuminate\Support\Facades\DB;

// Membalik efek transaksi ke stok (hapus pembelian, refund, hapus penyesuaian/opname)
// Bukan turunan AbstractStockTransaction karena tidak bikin dokumen baru
// Tetap tercatat di kartu stok sebagai type 'void', kode BATAL-<kode dokumen>
//
// Contoh hapus pembelian (stok dikurangi, HPP mundur):
// StockReversal::run($user, 'PB-20261201-001', [
// ['item_id' => 1, 'delta' => -30, 'price' => 67000],
// ]);
// Contoh refund:
// StockReversal::run($user, 'PJ-20261201-001', [
// ['item_id' => 1, 'delta' => 2],
// ]);
class StockReversal
{
    public static function run(User $user, string $code, array $changes): void
    {
        // satu gagal, semua batal
        DB::transaction(function () use ($user, $code, $changes) {
            foreach ($changes as $change) {
                $item   = Item::findOrFail($change['item_id']);
                $before = $item->stock;
                $after  = round($before + $change['delta'], 2);

                // stok tidak boleh minus
                if ($after < 0) {
                    throw new InsufficientStockException($item->name, $before);
                }

                // hapus pembelian: HPP dihitung mundur
                if (isset($change['price']) && $change['delta'] < 0) {
                    $item->avg_cost = HppCalculator::reverseAverage($before, $item->avg_cost, -$change['delta'], $change['price']);
                }

                $item->stock = $after;

                // Barang nonaktif yang stoknya nambah lagi otomatis aktif, biar stoknya tetap kelihatan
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
