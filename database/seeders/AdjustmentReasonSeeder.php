<?php

namespace Database\Seeders;

use App\Models\AdjustmentReason;
use Illuminate\Database\Seeder;

class AdjustmentReasonSeeder extends Seeder
{
    // direction: in = menambah stok, out = mengurangi stok. is_loss: true = dihitung kerugian.
    public function run(): void
    {
        $reasons = [
            ['name' => 'Rusak', 'direction' => 'out', 'is_loss' => true],
            ['name' => 'Hilang', 'direction' => 'out', 'is_loss' => true],
            ['name' => 'Kedaluwarsa', 'direction' => 'out', 'is_loss' => true],
            ['name' => 'Retur ke supplier', 'direction' => 'out', 'is_loss' => false],
            ['name' => 'Koreksi tambah', 'direction' => 'in', 'is_loss' => false],
            ['name' => 'Koreksi kurang', 'direction' => 'out', 'is_loss' => false],
        ];

        foreach ($reasons as $reason) {
            AdjustmentReason::create($reason);
        }
    }
}
