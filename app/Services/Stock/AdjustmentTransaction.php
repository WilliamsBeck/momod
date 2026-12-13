<?php

namespace App\Services\Stock;

use App\Exceptions\InsufficientStockException;
use App\Models\AdjustmentReason;
use App\Models\Item;
use App\Models\StockAdjustment;
use App\Models\User;
use App\Support\CodeGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

// Penyesuaian stok. Alasan ada di tiap baris:
// lines = [['item_id' => 1, 'adjustment_reason_id' => 2, 'quantity' => 3], ...]
// Arah stok ikut alasannya
class AdjustmentTransaction extends AbstractStockTransaction
{
    private ?string $evidencePath;
    private ?string $adjustmentDate;    // Y-m-d, kosong = sekarang
    private array $reasons = [];        // cache alasan [id => AdjustmentReason]

    public function __construct(User $user, array $lines, ?string $note, ?string $evidencePath = null, ?string $adjustmentDate = null)
    {
        parent::__construct($user, $lines, $note);
        $this->evidencePath   = $evidencePath;
        $this->adjustmentDate = $adjustmentDate;
    }

    protected function type(): string { return 'adjustment'; }

    protected function validate(): void
    {
        parent::validate();
        if (empty($this->getNote())) {
            throw new InvalidArgumentException('Catatan penyesuaian wajib diisi.');
        }

        // Stok dihitung berjalan per barang, karena barang yang sama
        // bisa muncul di beberapa baris
        $remaining = [];
        foreach ($this->getLines() as $line) {
            $item = Item::findOrFail($line['item_id']);
            $remaining[$item->id] ??= $item->stock;
            $remaining[$item->id] += $this->delta($line);

            if ($remaining[$item->id] < 0) {
                throw new InsufficientStockException($item->name, $item->stock);
            }
        }
    }

    protected function createHeader(): Model
    {
        // tanggal dari form + jam simpan
        $date = $this->adjustmentDate
            ? Carbon::parse($this->adjustmentDate)->setTimeFrom(now())
            : now();

        return StockAdjustment::create([
            'code'            => CodeGenerator::next('PY', StockAdjustment::class),
            'user_id'         => $this->getUser()->id,
            'adjustment_date' => $date,
            'note'            => $this->getNote(),
            'evidence_image'  => $this->evidencePath,
        ]);
    }

    protected function apply(Item $item, array $line): void
    {
        $item->stock += $this->delta($line);
    }

    protected function createLine(Model $adjustment, Item $item, array $line): void
    {
        $adjustment->items()->create([
            'item_id'              => $item->id,
            'adjustment_reason_id' => $line['adjustment_reason_id'],
            'quantity'             => $line['quantity'],
            'cost_price'           => $item->avg_cost,
        ]);
    }

    // plus kalau alasannya menambah, minus kalau mengurangi
    private function delta(array $line): float
    {
        $reason = $this->reason($line['adjustment_reason_id']);

        return $reason->direction === 'in' ? $line['quantity'] : -$line['quantity'];
    }

    // ambil dari database sekali, sisanya dari cache
    private function reason(int $id): AdjustmentReason
    {
        return $this->reasons[$id] ??= AdjustmentReason::findOrFail($id);
    }
}
