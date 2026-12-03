<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Sale;
use App\Models\User;
use App\Services\Stock\StockTransactionFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Menguji refund penjualan: butuh password master aktif, stok kembali, dan penjualan terhapus.
class SaleRefundTest extends TestCase
{
    use RefreshDatabase;

    private User $master;
    private User $admin;
    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->master = User::create(['name' => 'Master Toko', 'email' => 'master@example.test', 'password' => 'rahasia-master', 'role' => 'master']);
        $this->admin = User::create(['name' => 'Admin Toko', 'email' => 'admin@example.test', 'password' => 'rahasia-admin', 'role' => 'admin']);

        $category = Category::create(['name' => 'Semen & Pasir']);
        $this->item = Item::create([
            'code' => 'BRG-0001', 'name' => 'Semen Portland 50 kg', 'category_id' => $category->id, 'unit' => 'sak',
            'stock' => 10, 'avg_cost' => 62000, 'buy_price' => 62000, 'sell_price' => 70000,
        ]);
    }

    // Admin menjual 3 sak lewat kelas transaksi asli: stok jadi 7
    private function sell(): Sale
    {
        return StockTransactionFactory::make('sale', $this->admin, [
            'lines' => [['item_id' => $this->item->id, 'quantity' => 3, 'price' => 70000]],
            'payment_method' => 'qris',
        ])->process();
    }

    public function test_admin_refund_dengan_password_master_stok_kembali(): void
    {
        $sale = $this->sell();
        $this->assertEquals(7, $this->item->fresh()->stock);

        $this->actingAs($this->admin)
            ->post("/sales/{$sale->id}/refund", ['password' => 'rahasia-master', 'reason' => 'Barang salah ambil'])
            ->assertRedirect('/sales')
            ->assertSessionHas('success', "Penjualan {$sale->code} berhasil di-refund.");

        $this->assertEquals(10, $this->item->fresh()->stock);
        $this->assertDatabaseMissing('sales', ['id' => $sale->id]);
        $this->assertDatabaseMissing('sale_items', ['sale_id' => $sale->id]);
        $this->assertDatabaseHas('stock_movements', ['type' => 'void', 'reference_code' => 'BATAL-' . $sale->code, 'qty_in' => 3]);
    }

    public function test_password_admin_ditolak(): void
    {
        $sale = $this->sell();

        $this->actingAs($this->admin)
            ->post("/sales/{$sale->id}/refund", ['password' => 'rahasia-admin'])
            ->assertSessionHas('error', 'Password master salah.');

        $this->assertDatabaseHas('sales', ['id' => $sale->id]);
        $this->assertEquals(7, $this->item->fresh()->stock);
    }

    public function test_password_master_nonaktif_ditolak(): void
    {
        $sale = $this->sell();
        $this->master->update(['is_active' => false]);

        $this->actingAs($this->admin)
            ->post("/sales/{$sale->id}/refund", ['password' => 'rahasia-master'])
            ->assertSessionHas('error', 'Password master salah.');

        $this->assertDatabaseHas('sales', ['id' => $sale->id]);
    }

    public function test_halaman_detail_menampilkan_tombol_refund(): void
    {
        $sale = $this->sell();

        $this->actingAs($this->admin)
            ->get("/sales/{$sale->id}")
            ->assertOk()
            ->assertSee('Password master')
            ->assertDontSee('No. referensi');   // QRIS tanpa referensi: baris referensi tidak tampil
    }
}
