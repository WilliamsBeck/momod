<?php

namespace App\Contracts;

// Cash dan non-cash punya aturan validasi & kembalian masing-masing
interface PaymentMethodInterface
{
    public function validate(float $grandTotal, float $paid, ?string $reference): void;

    public function change(float $grandTotal, float $paid): float;
}
