<?php

namespace App\Services\Stock;

use App\Exceptions\InvalidOpnameException;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

// Finalisasi stock opname. Dokumennya sudah ada (draft dari controller),
// kelas ini cuma memfinalkan
// Stok disamakan dengan jumlah fisik
class OpnameTransaction extends AbstractStockTransaction
{
    private StockOpname $draft;

    // $master = yang finalisasi
    public function __construct(User $master, StockOpname $draft)
    {
        $lines = $draft->items->map(fn ($row) => [
            'item_id'      => $row->item_id,
            'system_qty'   => $row->system_qty,
            'physical_qty' => $row->physical_qty,
        ])->all();

        parent::__construct($master, $lines, $draft->note);
        $this->draft = $draft;
    }

    protected function type(): string { return 'opname'; }

    protected function validate(): void
    {
        parent::validate();
        if ($this->draft->status === 'final') {
            throw new InvalidOpnameException('Opname ini sudah final dan tidak bisa diubah.');
        }
        foreach ($this->getLines() as $line) {
            if ($line['physical_qty'] === null) {
                throw new InvalidOpnameException('Masih ada barang yang jumlah fisiknya belum diisi.');
            }
        }
        // BR-16: tolak kalau stok sempat berubah setelah draft dibuat
        $adaPerubahan = StockMovement::whereIn('item_id', array_column($this->getLines(), 'item_id'))
            ->where('created_at', '>', $this->draft->created_at)
            ->exists();
        if ($adaPerubahan) {
            throw new InvalidOpnameException('Ada transaksi baru setelah opname dibuat. Hitung ulang barangnya.');
        }
    }

    protected function createHeader(): Model
    {
        return $this->draft;
    }

    protected function apply(Item $item, array $line): void
    {
        $item->stock = $line['physical_qty'];
    }

    protected function createLine(Model $opname, Item $item, array $line): void
    {
        $opname->items()->where('item_id', $item->id)->update([
            'difference' => $line['physical_qty'] - $line['system_qty'],
            'cost_price' => $item->avg_cost,
        ]);
    }

    protected function afterLines(Model $opname): void
    {
        $opname->update([
            'status'       => 'final',
            'finalized_by' => $this->getUser()->id,
            'finalized_at' => now(),
        ]);
    }
}
