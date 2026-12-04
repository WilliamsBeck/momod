<?php

namespace Tests\Feature;

use App\Exceptions\InsufficientStockException;
use App\Models\Category;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Stock\StockReversal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Menguji StockReversal: stok berubah sebesar delta, kartu stok tercatat sebagai void, HPP mundur, dan stok tidak boleh minus.
class StockReversalTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Master Toko',
            'username' => 'master', 'email' => 'master@example.test',
            'password' => 'password',
            'role' => 'master',
        ]);
    }

    private function createItem(float $stock, float $avgCost): Item
    {
        $category = Category::create(['name' => 'Semen & Pasir']);

        return Item::create([
            'code' => 'BRG-0001',
            'name' => 'Semen Portland 50 kg',
            'category_id' => $category->id,
            'unit' => 'sak',
            'stock' => $stock,
            'avg_cost' => $avgCost,
            'buy_price' => 67000,
            'sell_price' => 75000,
        ]);
    }

    public function test_batal_pembelian_mengurangi_stok_dan_hpp_mundur(): void
    {
        $item = $this->createItem(50, 66200);

        StockReversal::run($this->user, 'PB-20261201-001', [
            ['item_id' => $item->id, 'delta' => -30, 'price' => 67000],
        ]);

        $item->refresh();
        $this->assertEquals(20, $item->stock);
        $this->assertEquals(65000, $item->avg_cost);

        $movement = StockMovement::where('item_id', $item->id)->first();
        $this->assertSame('void', $movement->type);
        $this->assertSame('BATAL-PB-20261201-001', $movement->reference_code);
        $this->assertEquals(50, $movement->stock_before);
        $this->assertEquals(20, $movement->stock_after);
        $this->assertEquals(30, $movement->qty_out);
    }

    public function test_refund_menambah_stok_tanpa_mengubah_hpp(): void
    {
        $item = $this->createItem(10, 62000);

        StockReversal::run($this->user, 'PJ-20261201-001', [
            ['item_id' => $item->id, 'delta' => 2],
        ]);

        $item->refresh();
        $this->assertEquals(12, $item->stock);
        $this->assertEquals(62000, $item->avg_cost);
        $this->assertEquals(2, StockMovement::where('item_id', $item->id)->value('qty_in'));
    }

    public function test_stok_minus_ditolak_dan_tidak_ada_yang_berubah(): void
    {
        $item = $this->createItem(5, 62000);

        try {
            StockReversal::run($this->user, 'PB-20261201-001', [
                ['item_id' => $item->id, 'delta' => -10, 'price' => 62000],
            ]);
            $this->fail('Stok minus seharusnya ditolak.');
        } catch (InsufficientStockException $e) {
            $this->assertStringContainsString('tidak cukup', $e->getMessage());
        }

        $this->assertEquals(5, $item->fresh()->stock);
        $this->assertSame(0, StockMovement::count());
    }
}
