<?php

namespace App\Services\Stock;

use App\Contracts\StockTransactionInterface;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\LowStockNotifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

abstract class AbstractStockTransaction implements StockTransactionInterface
{
    private User $user;
    private array $lines;   // [['item_id' => 1, 'quantity' => 10, 'price' => 65000], ...]
    private ?string $note;

    public function __construct(User $user, array $lines, ?string $note = null)
    {
        $this->user  = $user;
        $this->lines = $lines;
        $this->note  = $note;
    }

    // Alur simpan yang sama untuk semua modul
    public function process(): Model
    {
        $this->validate();

        return DB::transaction(function () {
            $document = $this->createHeader();          // tiap modul menyimpan ke tabelnya sendiri

            foreach ($this->lines as $line) {
                $item   = Item::findOrFail($line['item_id']);
                $before = $item->stock;

                $this->apply($item, $line);              // cara mengubah stok berbeda di tiap modul

                // Barang nonaktif harus stok 0. Kalau stoknya bertambah lagi, barang otomatis aktif supaya stoknya tetap kelihatan.
                if (! $item->is_active && $item->stock > 0) {
                    $item->is_active = true;
                }

                $item->save();

                $this->createLine($document, $item, $line);
                StockMovement::record($item, $this->user, $this->type(), $document->code, $before);
                LowStockNotifier::check($item);
            }

            $this->afterLines($document);
            return $document;
        });
    }

    abstract protected function type(): string;
    abstract protected function createHeader(): Model;
    abstract protected function createLine(Model $document, Item $item, array $line): void;
    abstract protected function apply(Item $item, array $line): void;

    protected function validate(): void
    {
        if (count($this->lines) === 0) {
            throw new InvalidArgumentException('Minimal harus ada 1 barang.');
        }
    }

    // Hook opsional, misalnya untuk menghitung total dokumen
    protected function afterLines(Model $document): void
    {
    }

    protected function getLines(): array   { return $this->lines; }
    protected function getUser(): User     { return $this->user; }
    protected function getNote(): ?string  { return $this->note; }
}
