<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Menguji Kelola Satuan: hanya master, ganti nama ikut mengubah barang, satuan terpakai tidak bisa dihapus,
// dan form barang hanya menerima satuan yang ada di tabel units.
class UnitTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role): User
    {
        return User::create([
            'name' => ucfirst($role) . ' Toko',
            'username' => $role,
            'email' => $role . '@example.test',
            'password' => 'password',
            'role' => $role,
        ]);
    }

    private function createItem(string $unit): Item
    {
        $category = Category::create(['name' => 'Semen & Pasir']);

        return Item::create([
            'code' => 'BRG-0001',
            'name' => 'Semen Portland 50 kg',
            'category_id' => $category->id,
            'unit' => $unit,
            'buy_price' => 62000,
            'avg_cost' => 62000,
            'sell_price' => 70000,
        ]);
    }

    public function test_admin_cannot_open_units_page(): void
    {
        $this->actingAs($this->createUser('admin'))->get('/units')->assertForbidden();
    }

    public function test_master_can_add_unit(): void
    {
        $this->actingAs($this->createUser('master'))
            ->post('/units', ['name' => 'sak'])
            ->assertRedirect('/units');

        $this->assertDatabaseHas('units', ['name' => 'sak']);
    }

    public function test_renaming_unit_also_updates_items(): void
    {
        $unit = Unit::create(['name' => 'sak']);
        $item = $this->createItem('sak');

        $this->actingAs($this->createUser('master'))
            ->put("/units/{$unit->id}", ['name' => 'zak'])
            ->assertRedirect('/units');

        $this->assertSame('zak', $item->fresh()->unit);
        $this->assertSame('zak', $unit->fresh()->name);
    }

    public function test_unit_used_by_item_cannot_be_deleted(): void
    {
        $unit = Unit::create(['name' => 'sak']);
        $this->createItem('sak');

        $this->actingAs($this->createUser('master'))
            ->delete("/units/{$unit->id}")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('units', ['name' => 'sak']);
    }

    public function test_unused_unit_can_be_deleted(): void
    {
        $unit = Unit::create(['name' => 'ton']);

        $this->actingAs($this->createUser('master'))
            ->delete("/units/{$unit->id}")
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('units', ['name' => 'ton']);
    }

    public function test_item_form_only_accepts_units_from_table(): void
    {
        Unit::create(['name' => 'sak']);
        $category = Category::create(['name' => 'Semen & Pasir']);
        $supplier = Supplier::create(['name' => 'PT Semen Jaya', 'phone' => '0211234567']);

        $data = [
            'name' => 'Semen Portland 40 kg',
            'category_id' => $category->id,
            'supplier_ids' => [$supplier->id],
            'buy_price' => 52000,
            'sell_price' => 60000,
        ];

        $master = $this->createUser('master');

        $this->actingAs($master)->post('/items', $data + ['unit' => 'drum'])->assertSessionHasErrors('unit');
        $this->actingAs($master)->post('/items', $data + ['unit' => 'sak'])->assertSessionHasNoErrors();

        // Stok minimum tidak ada di form barang: barang baru mulai 0 mode manual
        $this->assertDatabaseHas('items', ['name' => 'Semen Portland 40 kg', 'unit' => 'sak', 'min_stock' => 0, 'min_stock_mode' => 'manual']);
    }
}
