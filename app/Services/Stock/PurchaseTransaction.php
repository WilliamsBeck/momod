<?php

namespace App\Services\Stock;

use App\Models\Item;
use App\Models\Purchase;
use App\Models\User;
use App\Services\HppCalculator;
use App\Support\CodeGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

// Pembelian dari supplier: menambah stok, memperbarui harga beli terakhir dan HPP.
// Alur simpannya (process()) diwarisi dari AbstractStockTransaction.
class PurchaseTransaction extends AbstractStockTransaction
{
    private int $supplierId;
    private ?string $supplierInvoice;   // nomor nota dari supplier, boleh kosong
    private ?string $purchaseDate;      // tanggal dari form, kosong = waktu sekarang

    public function __construct(User $user, array $lines, int $supplierId, ?string $note = null,
                                ?string $supplierInvoice = null, ?string $purchaseDate = null)
    {
        parent::__construct($user, $lines, $note);
        $this->supplierId      = $supplierId;
        $this->supplierInvoice = $supplierInvoice;
        $this->purchaseDate    = $purchaseDate;
    }

    protected function type(): string { return 'purchase'; }

    protected function createHeader(): Model
    {
        // Tanggal dari form memakai jam saat disimpan (sama seperti penyesuaian stok),
        // supaya pembelian hari ini tetap tercatat setelah stock opname yang difinalisasi hari ini
        $date = $this->purchaseDate
            ? Carbon::parse($this->purchaseDate)->setTimeFrom(now())
            : now();

        return Purchase::create([
            'code'             => CodeGenerator::next('PB', Purchase::class),
            'supplier_id'      => $this->supplierId,
            'user_id'          => $this->getUser()->id,
            'purchase_date'    => $date,
            'supplier_invoice' => $this->supplierInvoice,
            'total'            => 0,
            'note'             => $this->getNote(),
        ]);
    }

    protected function apply(Item $item, array $line): void
    {
        // Urutan penting: HPP dihitung dengan stok SEBELUM ditambah
        $item->avg_cost  = HppCalculator::newAverage($item->stock, $item->avg_cost, $line['quantity'], $line['price']);
        $item->buy_price = $line['price'];
        $item->stock    += $line['quantity'];
    }

    protected function createLine(Model $purchase, Item $item, array $line): void
    {
        $purchase->items()->create([
            'item_id'  => $item->id,
            'quantity' => $line['quantity'],
            'price'    => $line['price'],
            'subtotal' => $line['quantity'] * $line['price'],
        ]);
    }

    protected function afterLines(Model $purchase): void
    {
        $purchase->update(['total' => $purchase->items()->sum('subtotal')]);
    }
}
