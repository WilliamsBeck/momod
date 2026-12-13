<?php

namespace Tests\Feature;

use App\Models\AdjustmentReason;
use App\Models\Category;
use App\Models\Item;
use App\Models\Sale;
use App\Models\StockOpname;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\Stock\StockTransactionFactory;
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

    // Isian lengkap form ubah barang, saklar Aktif diisi lewat $isActive
    private function itemForm(Item $item, Supplier $supplier, string $isActive): array
    {
        return [
            'name' => $item->name,
            'category_id' => $item->category_id,
            'supplier_ids' => [$supplier->id],
            'unit' => $item->unit,
            'buy_price' => $item->buy_price,
            'sell_price' => $item->sell_price,
            'min_stock' => $item->min_stock,
            'is_active' => $isActive,
        ];
    }

    public function test_barang_yang_masih_punya_stok_tidak_bisa_dinonaktifkan(): void
    {
        Unit::create(['name' => 'sak']);
        $supplier = $this->supplier();
        $item = $this->item(['stock' => 5]);
        $item->suppliers()->attach($supplier);

        $this->actingAs($this->master())
            ->put(route('items.update', $item), $this->itemForm($item, $supplier, '0'))
            ->assertSessionHasErrors(['is_active' => 'Barang masih punya stok 5,00 sak. Habiskan atau sesuaikan stoknya dulu sebelum dinonaktifkan.']);

        $this->assertTrue($item->fresh()->is_active);
    }

    public function test_barang_dengan_stok_nol_bisa_dinonaktifkan_lewat_form_ubah(): void
    {
        Unit::create(['name' => 'sak']);
        $supplier = $this->supplier();
        $item = $this->item(['stock' => 0]);
        $item->suppliers()->attach($supplier);

        $this->actingAs($this->master())
            ->put(route('items.update', $item), $this->itemForm($item, $supplier, '0'))
            ->assertSessionHasNoErrors();

        $this->assertFalse($item->fresh()->is_active);
    }

    public function test_saklar_aktif_hanya_ada_di_form_ubah(): void
    {
        $category = Category::create(['name' => 'Cat']);
        $master = $this->master();

        $this->actingAs($master)->get(route('categories.create'))->assertDontSee('name="is_active"', false);
        $this->actingAs($master)->get(route('categories.edit', $category))->assertSee('name="is_active"', false);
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
            ->put(route('categories.update', $category), ['name' => 'Cat', 'is_active' => '0'])
            ->assertSessionHasNoErrors();
        $this->assertFalse($category->fresh()->is_active);

        $this->actingAs($master)
            ->put(route('categories.update', $category), ['name' => 'Cat', 'is_active' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertTrue($category->fresh()->is_active);
    }

    public function test_ubah_tanpa_saklar_tidak_mengubah_status_aktif(): void
    {
        $category = Category::create(['name' => 'Cat', 'is_active' => false]);

        $this->actingAs($this->master())
            ->put(route('categories.update', $category), ['name' => 'Cat Baru']);

        $this->assertFalse($category->fresh()->is_active);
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

    public function test_barang_nonaktif_ditolak_di_penyesuaian_stok(): void
    {
        $item = $this->item(['name' => 'Semen Lama', 'stock' => 3, 'is_active' => false]);
        $reason = AdjustmentReason::create(['name' => 'Rusak', 'direction' => 'out', 'is_loss' => true]);

        $this->actingAs($this->master())
            ->post(route('adjustments.store'), [
                'adjustment_date' => now()->toDateString(),
                'note' => 'Tes',
                'lines' => [['item_id' => $item->id, 'adjustment_reason_id' => $reason->id, 'quantity' => 1]],
            ])
            ->assertSessionHas('error', 'Barang Semen Lama sudah dinonaktifkan.');

        $this->assertEquals(3, $item->fresh()->stock);
    }

    public function test_tombol_hapus_ada_di_form_ubah_bukan_di_daftar(): void
    {
        $category = Category::create(['name' => 'Cat']);
        $master = $this->master();
        $deleteAction = 'action="' . route('categories.destroy', $category) . '"';

        $this->actingAs($master)->get(route('categories.edit', $category))
            ->assertSee($deleteAction, false)
            ->assertSee('form="delete-form"', false);
        $this->actingAs($master)->get(route('categories.index'))->assertDontSee($deleteAction, false);
    }

    // Siapkan barang dengan satuan dan supplier supaya form ubah barang bisa disimpan
    private function itemWithSupplier(array $attributes): array
    {
        Unit::create(['name' => 'sak']);
        $supplier = $this->supplier();
        $item = $this->item($attributes);
        $item->suppliers()->attach($supplier);

        return [$item, $supplier];
    }

    public function test_refund_penjualan_mengaktifkan_lagi_barang_nonaktif(): void
    {
        $master = $this->master();
        [$item, $supplier] = $this->itemWithSupplier(['stock' => 5]);

        // Terjual habis, lalu dinonaktifkan lewat form ubah
        $sale = StockTransactionFactory::make('sale', $master, [
            'lines' => [['item_id' => $item->id, 'quantity' => 5, 'price' => 65000]],
            'payment_method' => 'qris',
        ])->process();
        $this->actingAs($master)->put(route('items.update', $item), $this->itemForm($item->fresh(), $supplier, '0'));
        $this->assertFalse($item->fresh()->is_active);

        // Refund: stok kembali 5, barang otomatis aktif lagi
        $this->actingAs($master)
            ->post(route('sales.refund', $sale), ['password' => 'password', 'reason' => 'Batal beli'])
            ->assertSessionHas('success');

        $item->refresh();
        $this->assertEquals(5, $item->stock);
        $this->assertTrue($item->is_active);
    }

    public function test_finalisasi_opname_mengaktifkan_lagi_barang_nonaktif(): void
    {
        $master = $this->master();
        [$item, $supplier] = $this->itemWithSupplier(['stock' => 0]);

        // Draft opname dibuat saat barang masih aktif
        $this->actingAs($master)->post(route('opnames.store'), ['category_id' => $item->category_id]);
        $opname = StockOpname::firstOrFail();

        // Barang (stok 0) dinonaktifkan, lalu jumlah fisik 7 diisi dan opname difinalisasi
        $this->actingAs($master)->put(route('items.update', $item), $this->itemForm($item, $supplier, '0'));
        $this->assertFalse($item->fresh()->is_active);

        $row = $opname->items()->first();
        $this->actingAs($master)->put(route('opnames.update', $opname), ['physical_qty' => [$row->id => 7]]);
        $this->actingAs($master)->post(route('opnames.finalize', $opname))->assertSessionHas('success');

        $item->refresh();
        $this->assertEquals(7, $item->stock);
        $this->assertTrue($item->is_active);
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
