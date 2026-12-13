<?php

namespace App\Services\Payment;

use App\Contracts\PaymentMethodInterface;
use InvalidArgumentException;

// Tunai: uang harus cukup, sisanya kembalian
class CashPayment implements PaymentMethodInterface
{
    public function validate(float $grandTotal, float $paid, ?string $reference): void
    {
        if ($paid < $grandTotal) {
            throw new InvalidArgumentException('Uang yang diterima kurang dari total.');
        }
    }

    public function change(float $grandTotal, float $paid): float
    {
        return $paid - $grandTotal;
    }
}
