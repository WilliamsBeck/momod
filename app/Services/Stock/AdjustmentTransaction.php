<?php

namespace App\Services\Stock;

use App\Exceptions\InsufficientStockException;
use App\Models\AdjustmentReason;
use App\Models\Item;
use App\Models\StockAdjustment;
use App\Models\User;
use App\Support\CodeGenerator;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class AdjustmentTransaction extends AbstractStockTransaction
{
    private AdjustmentReason $reason;
    private ?string $evidencePath;

    public function __construct(User $user, array $lines, AdjustmentReason $reason, ?string $note, ?string $evidencePath = null)
    {
        parent::__construct($user, $lines, $note);
        $this->reason       = $reason;
        $this->evidencePath = $evidencePath;
    }

    protected function type(): string { return 'adjustment'; }

    protected function validate(): void
    {
        parent::validate();
        if (empty($this->getNote())) {
            throw new InvalidArgumentException('Catatan penyesuaian wajib diisi.');
        }
        if ($this->reason->direction === 'out') {
            foreach ($this->getLines() as $line) {
                $item = Item::findOrFail($line['item_id']);
                if ($line['quantity'] > $item->stock) {
                    throw new InsufficientStockException($item->name, $item->stock);
                }
            }
        }
    }

    protected function createHeader(): Model
    {
        return StockAdjustment::create([
            'code'                 => CodeGenerator::next('PY', StockAdjustment::class),
            'adjustment_reason_id' => $this->reason->id,
            'user_id'              => $this->getUser()->id,
            'adjustment_date'      => now(),
            'note'                 => $this->getNote(),
            'evidence_image'       => $this->evidencePath,
        ]);
    }

    protected function apply(Item $item, array $line): void
    {
        if ($this->reason->direction === 'in') {
            $item->stock += $line['quantity'];
        } else {
            $item->stock -= $line['quantity'];
        }
    }

    protected function createLine(Model $adjustment, Item $item, array $line): void
    {
        $adjustment->items()->create([
            'item_id'    => $item->id,
            'quantity'   => $line['quantity'],
            'cost_price' => $item->avg_cost,
        ]);
    }
}
