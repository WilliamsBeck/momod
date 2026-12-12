<?php

namespace App\Console\Commands;

use App\Services\ReorderPointCalculator;
use Illuminate\Console\Command;

// php artisan stock:reorder-points
// Hitung ulang stok minimum semua barang mode otomatis. Dijadwalkan harian di routes/console.php.
class RecalculateReorderPoints extends Command
{
    protected $signature = 'stock:reorder-points';

    protected $description = 'Hitung ulang stok minimum barang mode otomatis dari riwayat penjualan';

    public function handle(): int
    {
        $changed = ReorderPointCalculator::recalculateAll();

        $this->info("{$changed} barang diperbarui.");

        return self::SUCCESS;
    }
}
