<?php

namespace Tests\Unit;

use App\Services\HppCalculator;
use PHPUnit\Framework\TestCase;

class HppCalculatorTest extends TestCase
{
    // Stok 20 dengan HPP 65.000, lalu beli 30 @ 67.000
    // (20 x 65.000 + 30 x 67.000) / 50 = 3.310.000 / 50 = 66.200
    public function test_hpp_dirata_rata_tertimbang(): void
    {
        $this->assertEquals(66200, HppCalculator::newAverage(20, 65000, 30, 67000));
    }

    // Stok 0, lalu beli 10 @ 70.000: tidak ada stok lama, jadi HPP = harga beli
    public function test_stok_kosong_hpp_sama_dengan_harga_beli(): void
    {
        $this->assertEquals(70000, HppCalculator::newAverage(0, 0, 10, 70000));
    }
}
