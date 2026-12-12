<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Stok minimum otomatis di halaman Stok Barang dan Identitas Toko.
// Barang "Semen" terjual 240 sak dalam 30 hari (8 per hari); default lama tunggu 3 + pengaman 2 = 40.
class ReorderPointTest extends TestCase
{
    use RefreshDatabase;

    private User $master;
    private User $admin;
    private Item $cement;
    private Item $sand;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-12 10:00:00'));
        config(['store.lead_time_days' => 3, 'store.safety_days' => 2]);

        $this->master = User::create(['name' => 'Master', 'username' => 'master', 'password' => 'password', 'role' => 'master']);
        $this->admin = User::create(['name' => 'Admin', 'username' => 'admin', 'password' => 'password', 'role' => 'admin']);

        $category = Category::create(['name' => 'Semen & Pasir']);
        $this->cement = Item::create([
            'code' => 'BRG-0001', 'name' => 'Semen Portland 50 kg', 'category_id' => $category->id, 'unit' => 'sak',
            'stock' => 100, 'min_stock' => 5, 'min_stock_mode' => 'auto', 'avg_cost' => 62000, 'buy_price' => 62000, 'sell_price' => 70000,
        ]);
        // Pasir juga laku, tapi modenya manual
        $this->sand = Item::create([
            'code' => 'BRG-0002', 'name' => 'Pasir Beton', 'category_id' => $category->id, 'unit' => 'm3',
            'stock' => 20, 'min_stock' => 3, 'min_stock_mode' => 'manual', 'avg_cost' => 200000, 'buy_price' => 200000, 'sell_price' => 250000,
        ]);

        $sale = Sale::create([
            'code' => 'PJ-UJI-1', 'user_id' => $this->admin->id, 'sale_date' => now()->subDays(30),
            'subtotal' => 0, 'grand_total' => 0, 'payment_method' => 'cash', 'paid_amount' => 0,
        ]);
        foreach ([[$this->cement, 240], [$this->sand, 60]] as [$item, $quantity]) {
            SaleItem::create([
                'sale_id' => $sale->id, 'item_id' => $item->id, 'quantity' => $quantity,
                'price' => 1, 'cost_price' => 1, 'subtotal' => $quantity,
            ]);
        }
    }

    public function test_admin_ditolak_hitung_ulang(): void
    {
        $this->actingAs($this->admin)->post('/stocks/reorder-points')->assertForbidden();
        $this->assertEquals(5, $this->cement->fresh()->min_stock);
    }

    public function test_master_hitung_ulang_barang_manual_tidak_berubah(): void
    {
        $this->actingAs($this->master)
            ->from('/stocks?status=low')
            ->post(route('stocks.reorder-points'))
            ->assertRedirect('/stocks?status=low')
            ->assertSessionHas('success', '1 barang diperbarui.');

        $this->assertEquals(40, $this->cement->fresh()->min_stock);
        $this->assertEquals(3, $this->sand->fresh()->min_stock);
    }

    public function test_ubah_pengaturan_toko_menghitung_ulang_barang_otomatis(): void
    {
        $this->actingAs($this->master)->put('/store-settings', [
            'name' => 'Toko Uji', 'lead_time_days' => 7, 'safety_days' => 3,
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame(7, StoreSetting::current()->lead_time_days);
        $this->assertEquals(80, $this->cement->fresh()->min_stock);   // 8 x (7 + 3)
        $this->assertEquals(3, $this->sand->fresh()->min_stock);      // manual tetap
    }

    public function test_validasi_lama_tunggu_dan_pengaman(): void
    {
        $save = fn (array $data) => $this->actingAs($this->master)
            ->put('/store-settings', array_merge(['name' => 'Toko Uji', 'lead_time_days' => 3, 'safety_days' => 2], $data));

        $save(['lead_time_days' => 0])->assertSessionHasErrors('lead_time_days');
        $save(['lead_time_days' => 91])->assertSessionHasErrors('lead_time_days');
        $save(['lead_time_days' => 2.5])->assertSessionHasErrors('lead_time_days');
        $save(['safety_days' => -1])->assertSessionHasErrors('safety_days');
        $save(['safety_days' => 61])->assertSessionHasErrors('safety_days');
        $save(['lead_time_days' => 90, 'safety_days' => 0])->assertSessionHasNoErrors();
    }

    public function test_pilih_mode_otomatis_langsung_dihitung_dan_angka_form_diabaikan(): void
    {
        $this->actingAs($this->master)
            ->patch("/stocks/{$this->sand->id}/min-stock", ['min_stock_mode' => 'auto', 'min_stock' => 999])
            ->assertSessionHas('success', 'Stok minimum Pasir Beton dihitung otomatis: 10,00 m3.');

        // 60 / 30 = 2 per hari x 5 = 10
        $this->assertSame('auto', $this->sand->fresh()->min_stock_mode);
        $this->assertEquals(10, $this->sand->fresh()->min_stock);
    }

    public function test_mode_otomatis_tanpa_data_cukup_memakai_angka_lama(): void
    {
        $brick = Item::create([
            'code' => 'BRG-0003', 'name' => 'Bata Merah', 'category_id' => $this->cement->category_id, 'unit' => 'buah',
            'stock' => 500, 'min_stock' => 100, 'buy_price' => 1, 'sell_price' => 1,
        ]);

        $this->actingAs($this->master)
            ->patch("/stocks/{$brick->id}/min-stock", ['min_stock_mode' => 'auto', 'min_stock' => 5])
            ->assertSessionHas('success', 'Mode otomatis Bata Merah disimpan, tetapi data penjualan belum cukup. Stok minimum tetap 100,00 buah sampai datanya cukup.');

        $this->assertSame('auto', $brick->fresh()->min_stock_mode);
        $this->assertEquals(100, $brick->fresh()->min_stock);
    }

    public function test_mode_manual_angka_wajib(): void
    {
        $this->actingAs($this->master)
            ->patch("/stocks/{$this->cement->id}/min-stock", ['min_stock_mode' => 'manual', 'min_stock' => ''])
            ->assertSessionHasErrors(['min_stock' => 'Stok minimum wajib diisi untuk mode manual.']);

        $this->actingAs($this->master)
            ->patch("/stocks/{$this->cement->id}/min-stock", ['min_stock_mode' => 'lain', 'min_stock' => 1])
            ->assertSessionHasErrors('min_stock_mode');
    }

    public function test_halaman_stok_menampilkan_mode_dan_penjelasan(): void
    {
        $this->actingAs($this->master)->get('/stocks')
            ->assertOk()
            ->assertSee('Hitung ulang stok minimum')
            ->assertSee('8/hari × (3 + 2) hari = 40')
            ->assertSee('Saran: 2/hari × (3 + 2) hari = 10')   // pasir: manual, tetap diberi saran
            ->assertSee('name="min_stock_mode"', false);

        // Admin melihat badge dan penjelasan, tanpa form dan tanpa tombol hitung ulang
        $this->actingAs($this->admin)->get('/stocks')
            ->assertOk()
            ->assertSee('Otomatis')
            ->assertSee('Manual')
            ->assertSee('8/hari × (3 + 2) hari = 40')
            ->assertDontSee('Hitung ulang stok minimum')
            ->assertDontSee('name="min_stock_mode"', false);
    }
}
