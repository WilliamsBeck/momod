<?php

namespace App\Services\Payment;

use App\Contracts\PaymentMethodInterface;

// Pembayaran QRIS dan kartu: dianggap pas (uang diterima = grand total), tidak ada kembalian.
// Nomor referensi tidak wajib. Kalau ada, disimpan dan dicetak di struk.
class NonCashPayment implements PaymentMethodInterface
{
    public function validate(float $grandTotal, float $paid, ?string $reference): void
    {
        // Tidak ada syarat tambahan. Method ini tetap ada karena wajib menurut PaymentMethodInterface.
    }

    public function change(float $grandTotal, float $paid): float
    {
        return 0;
    }
}
