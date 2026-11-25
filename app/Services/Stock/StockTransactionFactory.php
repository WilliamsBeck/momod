<?php

namespace App\Services\Stock;

use App\Contracts\StockTransactionInterface;
use App\Models\AdjustmentReason;
use App\Models\User;
use InvalidArgumentException;

// Membuat objek transaksi yang sesuai jenisnya. Controller cukup memanggil:
// StockTransactionFactory::make('purchase', $request->user(), $data)->process();
//
// PurchaseTransaction, SaleTransaction, dan AdjustmentTransaction ada di namespace yang sama
// (App\Services\Stock), jadi tidak perlu baris use. Selama kelasnya belum dibuat, memanggil
// make() dengan jenis itu akan error "Class not found". Opname tidak lewat factory ini:
// OpnameTransaction dipakai langsung oleh controller saat admin memfinalisasi draft.
class StockTransactionFactory
{
    public static function make(string $type, User $user, array $data): StockTransactionInterface
    {
        return match ($type) {
            'purchase'   => new PurchaseTransaction($user, $data['lines'], $data['supplier_id'], $data['note'] ?? null,
                                $data['supplier_invoice'] ?? null, $data['purchase_date'] ?? null),
            'sale'       => new SaleTransaction($user, $data['lines'], $data['discount'] ?? 0,
                                $data['payment_method'], $data['paid_amount'] ?? 0, $data['payment_reference'] ?? null),
            'adjustment' => new AdjustmentTransaction($user, $data['lines'],
                                AdjustmentReason::findOrFail($data['adjustment_reason_id']),
                                $data['note'] ?? null, $data['evidence_image'] ?? null),
            default      => throw new InvalidArgumentException("Jenis transaksi tidak dikenal: {$type}"),
        };
    }
}
