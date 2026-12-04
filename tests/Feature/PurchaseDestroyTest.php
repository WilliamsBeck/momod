<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Stock\StockTransactionFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Menguji hapus pembelian: khusus master, stok dan HPP kembali, dan ditolak kalau stok sudah terpakai.
class PurchaseDestroyTest extends TestCase
{
    use RefreshDatabase;

    private User $master;
    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->master = User::create(['name' => 'Master Toko', 'username' => 'master', 'email' => 'master@example.test', 'password' => 'password', 'role' => 'master']);
        $category = Category::create(['name' => 'Semen & Pasir']);

        // Stok awal 20 dengan HPP 65.000
        $this->item = Item::create([
            'code' => 'BRG-0001', 'name' => 'Semen Portland 50 kg', 'category_id' => $category->id, 'unit' => 'sak',
            'stock' => 20, 'avg_cost' => 65000, 'buy_price' => 65000, 'sell_price' => 75000,
        ]);
    }

    // Beli 30 @ 67.000 lewat kelas transaksi asli: stok jadi 50, HPP 66.200
    private function purchase(): Purchase
    {
        $supplier = Supplier::create(['name' => 'PT Semen Jaya', 'phone' => '0211234567']);

        return StockTransactionFactory::make('purchase', $this->master, [
            'supplier_id' => $supplier->id,
            'lines' => [['item_id' => $this->item->id, 'quantity' => 30, 'price' => 67000]],
        ])->process();
    }

    public function test_master_menghapus_pembelian_stok_dan_hpp_kembali(): void
    {
        $purchase = $this->purchase();
        $this->assertEquals(50, $this->item->fresh()->stock);

        $this->actingAs($this->master)
            ->delete("/purchases/{$purchase->id}")
            ->assertRedirect('/purchases')
            ->assertSessionHas('success');

        $item = $this->item->fresh();
        $this->assertEquals(20, $item->stock);
        $this->assertEquals(65000, $item->avg_cost);
        $this->assertDatabaseMissing('purchases', ['id' => $purchase->id]);
        $this->assertDatabaseMissing('purchase_items', ['purchase_id' => $purchase->id]);
        $this->assertDatabaseHas('stock_movements', ['type' => 'void', 'reference_code' => 'BATAL-' . $purchase->code]);
    }

    public function test_admin_tidak_bisa_menghapus_pembelian(): void
    {
        $purchase = $this->purchase();
        $admin = User::create(['name' => 'Admin Toko', 'username' => 'admin', 'email' => 'admin@example.test', 'password' => 'password', 'role' => 'admin']);

        $this->actingAs($admin)->delete("/purchases/{$purchase->id}")->assertForbidden();
        $this->assertDatabaseHas('purchases', ['id' => $purchase->id]);
    }

    public function test_pembelian_ditolak_kalau_stok_sudah_terpakai(): void
    {
        $purchase = $this->purchase();

        // Terjual 25, sisa 25: tidak cukup untuk membatalkan 30
        StockTransactionFactory::make('sale', $this->master, [
            'lines' => [['item_id' => $this->item->id, 'quantity' => 25, 'price' => 75000]],
            'payment_method' => 'cash',
            'paid_amount' => 25 * 75000,
        ])->process();

        $this->actingAs($this->master)
            ->from("/purchases/{$purchase->id}")
            ->delete("/purchases/{$purchase->id}")
            ->assertRedirect("/purchases/{$purchase->id}")
            ->assertSessionHas('error', 'Pembelian tidak bisa dihapus karena stok barangnya sudah terpakai.');

        $this->assertDatabaseHas('purchases', ['id' => $purchase->id]);
        $this->assertEquals(25, $this->item->fresh()->stock);
        $this->assertSame(0, StockMovement::where('type', 'void')->count());
    }
}
