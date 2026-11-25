<?php

namespace App\Services\Payment;

use App\Contracts\PaymentMethodInterface;
use InvalidArgumentException;

// Membuat objek metode pembayaran sesuai pilihan kasir.
class PaymentFactory
{
    public static function make(string $method): PaymentMethodInterface
    {
        return match ($method) {
            'cash'         => new CashPayment(),
            'qris', 'card' => new NonCashPayment(),
            default        => throw new InvalidArgumentException("Metode pembayaran tidak dikenal: {$method}"),
        };
    }
}
