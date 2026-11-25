<?php

namespace App\Contracts;

// Kontrak metode pembayaran. Cash dan non-cash punya aturan validasi dan kembalian sendiri.
interface PaymentMethodInterface
{
    public function validate(float $grandTotal, float $paid, ?string $reference): void;

    public function change(float $grandTotal, float $paid): float;
}
