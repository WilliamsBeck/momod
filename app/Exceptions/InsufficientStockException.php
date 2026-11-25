<?php

namespace App\Exceptions;

use Exception;

// Dilempar kelas transaksi kalau jumlah yang dikeluarkan melebihi stok.
// Ditangkap controller dengan try-catch, lalu pesannya ditampilkan ke pengguna.
class InsufficientStockException extends Exception
{
    public function __construct(string $itemName, float $sisa)
    {
        parent::__construct("Stok {$itemName} tidak cukup (sisa {$sisa}).");
    }
}
