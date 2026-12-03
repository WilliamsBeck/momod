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

    // Kebalikan newAverage(), dipakai saat pembelian dibatalkan (StockReversal).
    // HPP baru = (stok lama x HPP lama - jumlah dibatalkan x harga beli) / (stok lama - jumlah dibatalkan)
    // Kalau sisa stok 0, tidak ada yang dirata-rata, jadi HPP lama dibiarkan.
    // Kalau hasilnya minus (nilai stok sudah turun karena penjualan setelah pembelian itu),
    // rumus mundur tidak masuk akal lagi, jadi HPP lama juga dibiarkan.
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
