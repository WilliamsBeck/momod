<?php

namespace App\Services\Payment;

use App\Contracts\PaymentMethodInterface;

// QRIS/kartu: dianggap pas, tanpa kembalian
// Nomor referensi opsional, kalau ada dicetak di struk
class NonCashPayment implements PaymentMethodInterface
{
    public function validate(float $grandTotal, float $paid, ?string $reference): void
    {
        // tidak ada syarat tambahan, tapi wajib ada karena interface
    }

    public function change(float $grandTotal, float $paid): float
    {
        return 0;
    }
}
