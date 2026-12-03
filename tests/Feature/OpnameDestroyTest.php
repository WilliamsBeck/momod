<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\StockOpname;
use App\Models\User;
use App\Services\Stock\StockTransactionFactory;
use App\Support\CodeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Menguji hapus stock opname (draft langsung, final dibalik dulu, BR-19 untuk yang sudah ada transaksi sesudahnya)
// dan total nilai sistem, fisik, selisih.
class OpnameDestroyTest extends TestCase
{
    use RefreshDatabase;

    private User $master;
    private User $admin;
    private Item $cement;
    private Item $sand;

    protected function setUp(): void
    {
        parent::setUp();

        $this->master = User::create(['name' => 'Master Toko', 'username' => 'master', 'email' => 'master@example.test', 'password' => 'password', 'role' => 'master']);
        $this->admin = User::create(['name' => 'Admin Toko', 'username' => 'admin', 'email' => 'admin@example.test', 'password' => 'password', 'role' => 'admin']);
        $category = Category::create(['name' => 'Semen & Pasir']);

        $this->cement = Item::create([
            'code' => 'BRG-0001', 'name' => 'Semen Portland 50 kg', 'category_id' => $category->id, 'unit' => 'sak',
            'stock' => 10, 'avg_cost' => 60000, 'buy_price' => 60000, 'sell_price' => 70000,
        ]);
        $this->sand = Item::create([
            'code' => 'BRG-0002', 'name' => 'Pasir Bangka', 'category_id' => $category->id, 'unit' => 'karung',
            'stock' => 20, 'avg_cost' => 10000, 'buy_price' => 10000, 'sell_price' => 15000,
        ]);
    }

    // Draft dengan jumlah fisik: semen 8 (kurang 2), pasir 23 (lebih 3)
    private function draft(?float $sandPhysical = 23): StockOpname
    {
        $opname = StockOpname::create([
            'code' => CodeGenerator::next('SO', StockOpname::class),
            'user_id' => $this->master->id,
            'status' => 'draft',
        ]);
        $opname->items()->create(['item_id' => $this->cement->id, 'system_qty' => 10, 'physical_qty' => 8]);
        $opname->items()->create(['item_id' => $this->sand->id, 'system_qty' => 20, 'physical_qty' => $sandPhysical]);

        return $opname;
    }

    private function finalize(StockOpname $opname): void
    {
        StockTransactionFactory::make('opname', $this->master, ['stock_opname_id' => $opname->id])->process();
    }

    public function test_draft_langsung_dihapus_tanpa_mengubah_stok(): void
    {
        $opname = $this->draft();

        $this->actingAs($this->master)
            ->delete("/opnames/{$opname->id}")
            ->assertRedirect('/opnames')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('stock_opnames', ['id' => $opname->id]);
        $this->assertDatabaseMissing('stock_opname_items', ['stock_opname_id' => $opname->id]);
        $this->assertEquals(10, $this->cement->fresh()->stock);
        $this->assertDatabaseMissing('stock_movements', ['type' => 'void']);
    }

    public function test_opname_final_selisihnya_dibalik_lalu_dihapus(): void
    {
        $opname = $this->draft();
        $this->finalize($opname);
        $this->assertEquals(8, $this->cement->fresh()->stock);
        $this->assertEquals(23, $this->sand->fresh()->stock);

        $this->actingAs($this->master)
            ->delete("/opnames/{$opname->id}")
            ->assertRedirect('/opnames')
            ->assertSessionHas('success');

        $this->assertEquals(10, $this->cement->fresh()->stock);
        $this->assertEquals(20, $this->sand->fresh()->stock);
        $this->assertDatabaseMissing('stock_opnames', ['id' => $opname->id]);
        $this->assertDatabaseHas('stock_movements', ['type' => 'void', 'reference_code' => 'BATAL-' . $opname->code, 'item_id' => $this->sand->id]);
    }

    public function test_hapus_opname_final_ditolak_kalau_stok_lebihnya_sudah_terpakai(): void
    {
        $opname = $this->draft();
        $this->finalize($opname);

        // Pasir 23 terjual 22, tinggal 1. Membatalkan selisih +3 butuh stok 3.
        $this->sand->update(['stock' => 1]);

        $this->actingAs($this->master)
            ->from("/opnames/{$opname->id}")
            ->delete("/opnames/{$opname->id}")
            ->assertRedirect("/opnames/{$opname->id}")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('stock_opnames', ['id' => $opname->id]);
        $this->assertEquals(8, $this->cement->fresh()->stock);   // semua batal, semen tidak ikut berubah
    }

    public function test_admin_tidak_boleh_menghapus_opname(): void
    {
        $opname = $this->draft();

        $this->actingAs($this->admin)->delete("/opnames/{$opname->id}")->assertForbidden();
        $this->assertDatabaseHas('stock_opnames', ['id' => $opname->id]);
    }

    public function test_total_nilai_draft_memakai_hpp_saat_ini_dan_lewati_fisik_kosong(): void
    {
        $opname = $this->draft(null);   // pasir belum dihitung
        $opname->load('items.item');

        $values = $opname->valueSummary();

        $this->assertEquals(10 * 60000 + 20 * 10000, $values['system']);   // 800.000
        $this->assertEquals(8 * 60000, $values['physical']);               // 480.000, pasir tidak ikut
        $this->assertEquals(-2 * 60000, $values['difference']);            // -120.000
    }

    public function test_total_nilai_final_memakai_hpp_tersimpan(): void
    {
        $opname = $this->draft();
        $this->finalize($opname);
        $this->cement->update(['avg_cost' => 99000]);   // HPP berubah setelah final, tidak boleh dipakai

        $response = $this->actingAs($this->master)->get("/reports/opnames?opname={$opname->id}");
        $summary = $response->viewData('summary');

        $this->assertEquals(10 * 60000 + 20 * 10000, $summary['system']);   // 800.000
        $this->assertEquals(8 * 60000 + 23 * 10000, $summary['physical']);  // 710.000
        $this->assertEquals(-90000, $summary['total']);

        $this->actingAs($this->master)->get("/opnames/{$opname->id}")
            ->assertSee('Total nilai stok sistem')
            ->assertSee('Rp 800.000')
            ->assertSee('Rp 710.000');
    }
    public function test_opname_final_tidak_bisa_dihapus_kalau_ada_mutasi_sesudahnya(): void
    {
        $this->travelTo(Carbon::parse('2026-11-26 19:00:00'));
        $opname = $this->draft();
        $this->finalize($opname);

        // Satu jam kemudian pasir terjual: ada mutasi setelah opname
        $this->travelTo(Carbon::parse('2026-11-26 20:30:00'));
        StockTransactionFactory::make('sale', $this->admin, [
            'lines' => [['item_id' => $this->sand->id, 'quantity' => 1, 'price' => 15000]],
            'payment_method' => 'qris',
        ])->process();

        $this->assertFalse($opname->fresh()->canBeDeleted());

        $this->actingAs($this->master)
            ->get("/opnames/{$opname->id}")
            ->assertSee('Terkunci, sudah ada transaksi setelah opname ini')
            ->assertDontSee('Hapus data ini?');

        $this->actingAs($this->master)
            ->from("/opnames/{$opname->id}")
            ->delete("/opnames/{$opname->id}")
            ->assertSessionHas('error', 'Stock opname tidak bisa dihapus karena sudah ada transaksi setelahnya. Buat opname baru atau penyesuaian stok untuk koreksi.');

        $this->assertDatabaseHas('stock_opnames', ['id' => $opname->id]);
        $this->assertEquals(8, $this->cement->fresh()->stock);
    }

    public function test_opname_final_lama_tidak_bisa_dihapus_kalau_ada_opname_final_lebih_baru(): void
    {
        $this->travelTo(Carbon::parse('2026-11-20 19:00:00'));
        $old = $this->draft();
        $this->finalize($old);

        // Opname kedua hanya untuk semen, jadi pasir tidak punya mutasi baru
        $this->travelTo(Carbon::parse('2026-11-26 19:00:00'));
        $new = StockOpname::create([
            'code' => CodeGenerator::next('SO', StockOpname::class),
            'user_id' => $this->master->id,
            'status' => 'draft',
        ]);
        $new->items()->create(['item_id' => $this->cement->id, 'system_qty' => 8, 'physical_qty' => 8]);
        $this->finalize($new);

        $this->assertFalse($old->fresh()->canBeDeleted());
        $this->assertTrue($new->fresh()->canBeDeleted());   // yang terakhir dan tanpa mutasi sesudahnya

        $this->actingAs($this->master)->delete("/opnames/{$old->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('stock_opnames', ['id' => $old->id]);
    }

    public function test_draft_selalu_bisa_dihapus(): void
    {
        $this->assertTrue($this->draft()->canBeDeleted());
    }
}
