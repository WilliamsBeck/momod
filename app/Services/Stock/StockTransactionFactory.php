<?php

namespace App\Services\Stock;

use App\Contracts\StockTransactionInterface;
use App\Models\StockOpname;
use App\Models\User;
use InvalidArgumentException;

// Membuat objek transaksi yang sesuai jenisnya. Controller cukup memanggil:
// StockTransactionFactory::make('purchase', $request->user(), $data)->process();
//
// Kelas-kelas transaksi ada di namespace yang sama (App\Services\Stock), jadi tidak perlu baris use.
// Untuk opname, $data cukup berisi id draft: ['stock_opname_id' => 5].
class StockTransactionFactory
{
    public static function make(string $type, User $user, array $data): StockTransactionInterface
    {
        return match ($type) {
            'purchase'   => new PurchaseTransaction($user, $data['lines'], $data['supplier_id'], $data['note'] ?? null,
                                $data['supplier_invoice'] ?? null, $data['purchase_date'] ?? null),
            'sale'       => new SaleTransaction($user, $data['lines'], $data['discount'] ?? 0,
                                $data['payment_method'], $data['paid_amount'] ?? 0, $data['payment_reference'] ?? null),
            // Alasan ada di setiap baris: lines.*.adjustment_reason_id
            'adjustment' => new AdjustmentTransaction($user, $data['lines'], $data['note'] ?? null,
                                $data['evidence_image'] ?? null, $data['adjustment_date'] ?? null),
            'opname'     => new OpnameTransaction($user,
                                StockOpname::with('items')->findOrFail($data['stock_opname_id'])),
            default      => throw new InvalidArgumentException("Jenis transaksi tidak dikenal: {$type}"),
        };
    }
}
