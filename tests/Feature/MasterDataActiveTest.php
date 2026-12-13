<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Nonaktifkan data master sebagai pengganti hapus
class MasterDataActiveTest extends TestCase
{
    use RefreshDatabase;

    private function master(): User
    {
        return User::create([
            'name' => 'Master Test',
            'username' => 'mastertest',
            'password' => 'password',
            'role' => 'master',
        ]);
    }

    private function supplier(string $name = 'Supplier Test'): Supplier
    {
        return Supplier::create(['name' => $name, 'phone' => '0812']);
    }

    private function item(array $attributes = []): Item
    {
        $category = Category::create(['name' => 'Kategori ' . uniqid()]);

        return Item::create(array_merge([
            'code' => 'BRG-' . strtoupper(uniqid()),
            'name' => 'Semen Test',
            'category_id' => $category->id,
            'unit' => 'sak',
            'stock' => 0,
            'min_stock' => 0,
            'buy_price' => 50000,
            'avg_cost' => 50000,
            'sell_price' => 65000,
        ], $attributes));
    }

    public function test_barang_yang_masih_punya_stok_tidak_bisa_dinonaktifkan(): void
    {
        $item = $this->item(['stock' => 5]);

        $this->actingAs($this->master())
            ->patch(route('items.toggle-active', $item))
            ->assertSessionHas('error', 'Barang masih punya stok 5,00 sak. Habiskan atau sesuaikan stoknya dulu sebelum dinonaktifkan.');

        $this->assertTrue($item->fresh()->is_active);
    }

    public function test_barang_dengan_stok_nol_bisa_dinonaktifkan(): void
    {
        $item = $this->item(['stock' => 0]);

        $this->actingAs($this->master())
            ->patch(route('items.toggle-active', $item))
            ->assertSessionHas('success', 'Barang Semen Test berhasil dinonaktifkan.');

        $this->assertFalse($item->fresh()->is_active);
    }

    public function test_barang_nonaktif_tidak_muncul_di_form_pembelian(): void
    {
        $supplier = $this->supplier();
        $active = $this->item(['name' => 'Semen Aktif']);
        $inactive = $this->item(['name' => 'Semen Lama', 'is_active' => false]);
        $active->suppliers()->attach($supplier);
        $inactive->suppliers()->attach($supplier);

        $this->actingAs($this->master())
            ->get(route('purchases.create'))
            ->assertOk()
            ->assertSee('Semen Aktif')
            ->assertDontSee('Semen Lama');
    }

    public function test_barang_nonaktif_ditolak_di_pos(): void
    {
        $item = $this->item(['name' => 'Semen Lama', 'stock' => 10, 'is_active' => false]);

        $this->actingAs($this->master())
            ->post(route('pos.store'), [
                'lines' => [['item_id' => $item->id, 'quantity' => 1]],
                'discount' => 0,
                'payment_method' => 'cash',
                'paid' => 100000,
            ])
            ->assertSessionHasErrors(['lines' => 'Barang Semen Lama sudah dinonaktifkan.']);

        $this->assertSame(0, Sale::count());
        $this->assertEquals(10, $item->fresh()->stock);
    }

    public function test_kategori_bisa_dinonaktifkan_lalu_diaktifkan_lagi(): void
    {
        $category = Category::create(['name' => 'Cat']);
        $master = $this->master();

        $this->actingAs($master)
            ->patch(route('categories.toggle-active', $category))
            ->assertSessionHas('success', 'Kategori Cat berhasil dinonaktifkan.');
        $this->assertFalse($category->fresh()->is_active);

        $this->actingAs($master)
            ->patch(route('categories.toggle-active', $category))
            ->assertSessionHas('success', 'Kategori Cat berhasil diaktifkan.');
        $this->assertTrue($category->fresh()->is_active);
    }

    public function test_supplier_nonaktif_tidak_muncul_di_form_pembelian(): void
    {
        $this->supplier('Toko Aktif');
        $this->supplier('Toko Tutup')->update(['is_active' => false]);

        $this->actingAs($this->master())
            ->get(route('purchases.create'))
            ->assertOk()
            ->assertSee('Toko Aktif')
            ->assertDontSee('Toko Tutup');
    }

    public function test_user_tidak_bisa_menonaktifkan_dirinya_sendiri(): void
    {
        $master = $this->master();

        $this->actingAs($master)
            ->patch(route('users.toggle-active', $master))
            ->assertSessionHas('error', 'Anda tidak bisa menonaktifkan akun Anda sendiri.');

        $this->assertTrue($master->fresh()->is_active);
    }

    public function test_admin_tidak_bisa_menonaktifkan_satuan(): void
    {
        $admin = User::create(['name' => 'Admin', 'username' => 'admintest', 'password' => 'password', 'role' => 'admin']);
        $unit = Unit::create(['name' => 'sak']);

        $this->actingAs($admin)
            ->patch(route('units.toggle-active', $unit))
            ->assertForbidden();
    }

    public function test_filter_status_di_daftar_kategori(): void
    {
        Category::create(['name' => 'Kategori Aktif']);
        Category::create(['name' => 'Kategori Lama', 'is_active' => false]);

        $this->actingAs($this->master())
            ->get(route('categories.index', ['status' => 'inactive']))
            ->assertSee('Kategori Lama')
            ->assertDontSee('Kategori Aktif');
    }
}
