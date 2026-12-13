<?php

namespace App\Services;

class HppCalculator
{
    // BR-14: HPP rata-rata tertimbang, dipanggil tiap pembelian
    // HPP baru = (stok lama x HPP lama + jumlah masuk x harga beli) / (stok lama + jumlah masuk)
    // Stok lama <= 0: HPP = harga beli
    public static function newAverage(float $stock, float $avgCost, float $qtyIn, float $price): float
    {
        if ($stock <= 0) {
            return round($price, 2);
        }
        return round(($stock * $avgCost + $qtyIn * $price) / ($stock + $qtyIn), 2);
    }

    // Kebalikan newAverage(), untuk pembelian yang dihapus
    // HPP baru = (stok lama x HPP lama - jumlah dibatalkan x harga beli) / (stok lama - jumlah dibatalkan)
    // Sisa stok 0: HPP lama dibiarkan
    // Hasil minus (barangnya sudah terjual sebagian): rumus mundurnya
    // tidak masuk akal, HPP lama juga dibiarkan
    public static function reverseAverage(float $stock, float $avgCost, float $qtyOut, float $price): float
    {
        $remaining = $stock - $qtyOut;
        if ($remaining <= 0) {
            return round($avgCost, 2);
        }

        $average = ($stock * $avgCost - $qtyOut * $price) / $remaining;

        return $average < 0 ? round($avgCost, 2) : round($average, 2);
    }
}
