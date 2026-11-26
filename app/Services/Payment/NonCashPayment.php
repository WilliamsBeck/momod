<?php

namespace App\Services\Payment;

use App\Contracts\PaymentMethodInterface;
use InvalidArgumentException;

// Pembayaran QRIS dan kartu: wajib nomor referensi, tidak ada kembalian.
class NonCashPayment implements PaymentMethodInterface
{
    public function validate(float $grandTotal, float $paid, ?string $reference): void
    {
        if (empty($reference)) {
            throw new InvalidArgumentException('Nomor referensi pembayaran wajib diisi.');
        }
    }

    public function change(float $grandTotal, float $paid): float
    {
        return 0;
    }
}
