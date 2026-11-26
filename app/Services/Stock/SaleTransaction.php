<?php

namespace App\Services\Stock;

use App\Exceptions\InsufficientStockException;
use App\Models\Item;
use App\Models\Sale;
use App\Models\User;
use App\Services\Payment\PaymentFactory;
use App\Support\CodeGenerator;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

// Penjualan dari halaman POS: mengurangi stok, menghitung diskon, grand total, dan kembalian.
// Alur simpannya (process()) diwarisi dari AbstractStockTransaction.
class SaleTransaction extends AbstractStockTransaction
{
    private float $discount;
    private string $method;          // cash, qris, card
    private float $paid;
    private ?string $reference;

    public function __construct(User $user, array $lines, float $discount, string $method, float $paid, ?string $reference = null)
    {
        parent::__construct($user, $lines);
        $this->discount  = $discount;
        $this->method    = $method;
        $this->paid      = $paid;
        $this->reference = $reference;
    }

    protected function type(): string { return 'sale'; }

    private function subtotal(): float
    {
        return collect($this->getLines())->sum(fn ($l) => $l['quantity'] * $l['price']);
    }

    protected function validate(): void
    {
        parent::validate();

        foreach ($this->getLines() as $line) {
            $item = Item::findOrFail($line['item_id']);
            if ($line['quantity'] > $item->stock) {
                throw new InsufficientStockException($item->name, $item->stock);
            }
        }

        $grandTotal = $this->subtotal() - $this->discount;
        if ($grandTotal < 0) {
            throw new InvalidArgumentException('Diskon tidak boleh melebihi subtotal.');
        }

        PaymentFactory::make($this->method)->validate($grandTotal, $this->paid, $this->reference);
    }

    protected function createHeader(): Model
    {
        $grandTotal = $this->subtotal() - $this->discount;
        $payment    = PaymentFactory::make($this->method);

        return Sale::create([
            'code'              => CodeGenerator::next('PJ', Sale::class),
            'user_id'           => $this->getUser()->id,
            'sale_date'         => now(),
            'subtotal'          => $this->subtotal(),
            'discount'          => $this->discount,
            'grand_total'       => $grandTotal,
            'payment_method'    => $this->method,
            'paid_amount'       => $this->method === 'cash' ? $this->paid : $grandTotal,
            'change_amount'     => $payment->change($grandTotal, $this->paid),
            'payment_reference' => $this->reference,
        ]);
    }

    protected function apply(Item $item, array $line): void
    {
        $item->stock -= $line['quantity'];
    }

    protected function createLine(Model $sale, Item $item, array $line): void
    {
        $sale->items()->create([
            'item_id'    => $item->id,
            'quantity'   => $line['quantity'],
            'price'      => $line['price'],
            'cost_price' => $item->avg_cost,
            'subtotal'   => $line['quantity'] * $line['price'],
        ]);
    }
}
