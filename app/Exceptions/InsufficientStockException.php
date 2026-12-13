<?php

namespace App\Exceptions;

use Exception;

// Dilempar kalau barang yang keluar lebih banyak dari stoknya
// ditangkap controller (try-catch) dan pesannya ditampilkan
class InsufficientStockException extends Exception
{
    public function __construct(string $itemName, float $sisa)
    {
        parent::__construct("Stok {$itemName} tidak cukup (sisa {$sisa}).");
    }
}
