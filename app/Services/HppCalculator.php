<?php

namespace App\Services;

class HppCalculator
{
    // BR-14: HPP rata-rata tertimbang, dipanggil setiap pembelian (di PurchaseTransaction::apply()).
    // HPP baru = (stok lama x HPP lama + jumlah masuk x harga beli) / (stok lama + jumlah masuk)
    // Kalau stok lama 0 atau kurang, tidak ada yang dirata-rata, jadi HPP = harga beli.
    public static function newAverage(float $stock, float $avgCost, float $qtyIn, float $price): float
    {
        if ($stock <= 0) {
            return round($price, 2);
        }
        return round(($stock * $avgCost + $qtyIn * $price) / ($stock + $qtyIn), 2);
    }
}
