<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Menguji ubah stok minimum dari halaman Stok Barang.
class MinStockTest extends TestCase
{
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $category = Category::create(['name' => 'Semen & Pasir']);
        $this->item = Item::create([
            'code' => 'BRG-0001', 'name' => 'Semen Portland 50 kg', 'category_id' => $category->id, 'unit' => 'sak',
            'stock' => 10, 'min_stock' => 5, 'avg_cost' => 62000, 'buy_price' => 62000, 'sell_price' => 70000,
        ]);
    }

    private function user(string $role): User
    {
        return User::create(['name' => $role, 'username' => $role, 'email' => "{$role}@example.test", 'password' => 'password', 'role' => $role]);
    }

    public function test_master_mengubah_stok_minimum_dan_kembali_dengan_filter(): void
    {
        $this->actingAs($this->user('master'))
            ->from('/stocks?status=low&page=2')
            ->patch("/stocks/{$this->item->id}/min-stock", ['min_stock_mode' => 'manual', 'min_stock' => 12.5])
            ->assertRedirect('/stocks?status=low&page=2')
            ->assertSessionHas('success');

        $this->assertEquals(12.5, $this->item->fresh()->min_stock);
        $this->assertEquals(10, $this->item->fresh()->stock);   // stok tidak ikut berubah
    }

    public function test_stok_minimum_negatif_ditolak(): void
    {
        $this->actingAs($this->user('master'))
            ->patch("/stocks/{$this->item->id}/min-stock", ['min_stock_mode' => 'manual', 'min_stock' => -1])
            ->assertSessionHasErrors('min_stock');

        $this->assertEquals(5, $this->item->fresh()->min_stock);
    }

    public function test_admin_tidak_bisa_mengubah_dan_hanya_melihat_angka(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)
            ->patch("/stocks/{$this->item->id}/min-stock", ['min_stock_mode' => 'manual', 'min_stock' => 1])
            ->assertForbidden();

        $this->actingAs($admin)->get('/stocks')->assertOk()->assertDontSee('name="min_stock"', false)->assertDontSee('name="min_stock_mode"', false);
    }
}
