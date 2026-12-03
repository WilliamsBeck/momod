<?php

namespace Tests\Unit;

use App\Contracts\PaymentMethodInterface;
use App\Services\Payment\CashPayment;
use App\Services\Payment\NonCashPayment;
use App\Services\Payment\PaymentFactory;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PaymentMethodTest extends TestCase
{
    // Pembayaran pas: tidak ada kembalian.
    public function test_cash_menerima_pembayaran_sama_dengan_grand_total(): void
    {
        $payment = new CashPayment();

        $payment->validate(100000.0, 100000.0, null);

        $this->assertEqualsWithDelta(0.0, $payment->change(100000.0, 100000.0), 0.001);
    }

    // Pembayaran lebih: kembalian dihitung dari selisih.
    public function test_cash_menerima_pembayaran_lebih_dan_menghitung_kembalian(): void
    {
        $payment = new CashPayment();

        $payment->validate(100000.0, 150000.0, null);

        $this->assertEqualsWithDelta(50000.0, $payment->change(100000.0, 150000.0), 0.001);
    }

    // Uang kurang dari grand total harus ditolak.
    public function test_cash_menolak_pembayaran_kurang(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Uang yang diterima kurang dari total.');

        (new CashPayment())->validate(100000.0, 99999.0, null);
    }

    // QRIS tidak wajib nomor referensi: tanpa referensi tetap diterima, kembalian 0.
    public function test_qris_menerima_tanpa_referensi(): void
    {
        $payment = new NonCashPayment();

        $payment->validate(100000.0, 100000.0, null);

        $this->assertEqualsWithDelta(0.0, $payment->change(100000.0, 100000.0), 0.001);
    }

    // Kartu juga tidak wajib nomor referensi, teks kosong pun diterima.
    public function test_card_menerima_referensi_kosong(): void
    {
        $payment = new NonCashPayment();

        $payment->validate(100000.0, 100000.0, '');

        $this->assertEqualsWithDelta(0.0, $payment->change(100000.0, 100000.0), 0.001);
    }

    // QRIS dengan referensi valid tidak menghasilkan kembalian.
    public function test_qris_menerima_referensi_dan_kembalian_nol(): void
    {
        $payment = new NonCashPayment();

        $payment->validate(100000.0, 100000.0, 'QRIS-2026-001');

        $this->assertEqualsWithDelta(0.0, $payment->change(100000.0, 100000.0), 0.001);
    }

    // Kartu dengan referensi valid tidak menghasilkan kembalian.
    public function test_card_menerima_referensi_dan_kembalian_nol(): void
    {
        $payment = new NonCashPayment();

        $payment->validate(100000.0, 100000.0, 'CARD-2026-001');

        $this->assertEqualsWithDelta(0.0, $payment->change(100000.0, 100000.0), 0.001);
    }

    // Factory harus mengembalikan kelas yang sesuai untuk tiap metode.
    public function test_payment_factory_menghasilkan_objek_yang_sesuai(): void
    {
        $cash = PaymentFactory::make('cash');
        $qris = PaymentFactory::make('qris');
        $card = PaymentFactory::make('card');

        $this->assertInstanceOf(CashPayment::class, $cash);
        $this->assertInstanceOf(PaymentMethodInterface::class, $cash);

        $this->assertInstanceOf(NonCashPayment::class, $qris);
        $this->assertInstanceOf(PaymentMethodInterface::class, $qris);

        $this->assertInstanceOf(NonCashPayment::class, $card);
        $this->assertInstanceOf(PaymentMethodInterface::class, $card);
    }

    // Metode di luar cash, qris, dan card harus ditolak.
    public function test_payment_factory_menolak_metode_tidak_dikenal(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Metode pembayaran tidak dikenal: transfer');

        PaymentFactory::make('transfer');
    }
}
