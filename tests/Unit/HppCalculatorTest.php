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

    // Kebalikan contoh pertama: stok 50 dengan HPP 66.200, pembelian 30 @ 67.000 dibatalkan
    // (50 x 66.200 - 30 x 67.000) / 20 = 1.300.000 / 20 = 65.000, kembali ke HPP sebelum pembelian
    public function test_hpp_mundur_kembali_ke_sebelum_pembelian(): void
    {
        $this->assertEquals(65000, HppCalculator::reverseAverage(50, 66200, 30, 67000));
    }

    // Beli lalu batal mundur harus menghasilkan HPP awal lagi
    public function test_hpp_mundur_adalah_kebalikan_hpp_maju(): void
    {
        $after = HppCalculator::newAverage(12, 48000, 8, 53000);

        $this->assertEquals(48000, HppCalculator::reverseAverage(20, $after, 8, 53000));
    }

    // Semua stok berasal dari pembelian yang dibatalkan: sisa 0, HPP dibiarkan
    public function test_hpp_mundur_sisa_stok_nol_hpp_dibiarkan(): void
    {
        $this->assertEquals(70000, HppCalculator::reverseAverage(10, 70000, 10, 70000));
    }

    // Hasil rumus minus (nilai stok sudah berkurang): HPP dibiarkan, tidak boleh minus
    public function test_hpp_mundur_tidak_pernah_minus(): void
    {
        $this->assertEquals(550, HppCalculator::reverseAverage(12, 550, 10, 1000));
    }
}
