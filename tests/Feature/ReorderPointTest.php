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

// Stok minimum otomatis di halaman Stok Barang (mode per barang, ubah semua, dan pengaturan lama tunggu/pengaman).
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

    public function test_admin_ditolak_ubah_pengaturan_otomatis(): void
    {
        $this->actingAs($this->admin)
            ->put('/stocks/reorder-settings', ['sales_period_days' => 30, 'lead_time_days' => 7, 'safety_days' => 3])
            ->assertForbidden();

        $this->assertSame(3, StoreSetting::current()->lead_time_days);
        $this->assertEquals(5, $this->cement->fresh()->min_stock);
    }

    public function test_simpan_pengaturan_menghitung_ulang_barang_otomatis_saja(): void
    {
        $this->actingAs($this->master)
            ->from('/stocks?status=low')
            ->put(route('stocks.reorder-settings'), ['sales_period_days' => 30, 'lead_time_days' => 7, 'safety_days' => 3])
            ->assertRedirect('/stocks?status=low')
            ->assertSessionHas('success', 'Pengaturan stok minimum otomatis disimpan. 1 barang mode Otomatis diperbarui.');

        $this->assertSame(7, StoreSetting::current()->lead_time_days);
        $this->assertSame(3, StoreSetting::current()->safety_days);
        $this->assertEquals(80, $this->cement->fresh()->min_stock);   // 8 x (7 + 3)
        $this->assertEquals(3, $this->sand->fresh()->min_stock);      // manual tetap
    }

    public function test_validasi_lama_tunggu_dan_pengaman(): void
    {
        $save = fn (array $data) => $this->actingAs($this->master)
            ->put('/stocks/reorder-settings', array_merge(['sales_period_days' => 30, 'lead_time_days' => 3, 'safety_days' => 2], $data));

        $save(['lead_time_days' => 0])->assertSessionHasErrors('lead_time_days');
        $save(['lead_time_days' => 91])->assertSessionHasErrors('lead_time_days');
        $save(['lead_time_days' => 2.5])->assertSessionHasErrors('lead_time_days');
        $save(['safety_days' => -1])->assertSessionHasErrors('safety_days');
        $save(['safety_days' => 61])->assertSessionHasErrors('safety_days');
        $save(['sales_period_days' => 10])->assertSessionHasErrors('sales_period_days');
        $save(['sales_period_days' => 7, 'lead_time_days' => 90, 'safety_days' => 0])->assertSessionHasNoErrors();
        $this->assertSame(7, StoreSetting::current()->sales_period_days);
    }

    public function test_identitas_toko_tidak_lagi_mengatur_lama_tunggu(): void
    {
        $this->actingAs($this->master)->get('/store-settings')->assertDontSee('lead_time_days');

        // Field yang dikirim ke Identitas Toko diabaikan, angkanya tetap
        $this->actingAs($this->master)->put('/store-settings', ['name' => 'Toko Uji', 'lead_time_days' => 30])
            ->assertSessionHasNoErrors();
        $this->assertSame(3, StoreSetting::current()->lead_time_days);
        $this->assertEquals(5, $this->cement->fresh()->min_stock);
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
            ->assertSee('Pengaturan otomatis')
            ->assertSee('penjualan 30 hari terakhir, lama tunggu 3 hari, stok pengaman 2 hari')
            ->assertSee('id="reorder-settings-modal"', false)
            ->assertSee('Ubah semua barang ke mode Otomatis')   // opsi di dalam modal pengaturan
            ->assertSee('name="sales_period_days"', false)
            ->assertDontSee('Hitung ulang')
            // Rumus tidak lagi ditulis di bawah angka, hanya di tooltip (title)
            ->assertSee('title="8/hari × (3 + 2) hari = 40"', false)
            ->assertSee('title="Saran otomatis: 2/hari × (3 + 2) hari = 10"', false)
            ->assertDontSee('<div class="small text-muted">8/hari', false)
            ->assertSee('data-formula="2/hari × (3 + 2) hari = 10"', false)
            ->assertSee('id="min-stock-modal"', false)
            ->assertSee('name="min_stock_mode"', false);

        // Admin melihat badge dan penjelasan, tanpa tombol ubah, modal, maupun tombol di atas
        $this->actingAs($this->admin)->get('/stocks')
            ->assertOk()
            ->assertSee('Otomatis')
            ->assertSee('penjualan 30 hari terakhir, lama tunggu 3 hari, stok pengaman 2 hari')
            ->assertDontSee('Ubah semua barang ke mode Otomatis')
            ->assertDontSee('Pengaturan otomatis')
            ->assertDontSee('id="min-stock-modal"', false)
            ->assertDontSee('id="reorder-settings-modal"', false)
            ->assertDontSee('name="min_stock_mode"', false);
    }

    public function test_opsi_ubah_semua_ke_otomatis_di_pengaturan(): void
    {
        $brick = Item::create([
            'code' => 'BRG-0003', 'name' => 'Bata Merah', 'category_id' => $this->cement->category_id, 'unit' => 'buah',
            'stock' => 500, 'min_stock' => 100, 'min_stock_mode' => 'manual', 'buy_price' => 1, 'sell_price' => 1,
        ]);
        $settings = ['sales_period_days' => 30, 'lead_time_days' => 3, 'safety_days' => 2];

        // Tanpa centang: barang manual tetap manual
        $this->actingAs($this->master)->put('/stocks/reorder-settings', $settings + ['apply_to_all' => 0]);
        $this->assertSame('manual', $this->sand->fresh()->min_stock_mode);

        // Dengan centang: pasir (data cukup) jadi otomatis, bata (belum pernah terjual) tetap manual
        $this->actingAs($this->master)
            ->from('/stocks')
            ->put('/stocks/reorder-settings', $settings + ['apply_to_all' => 1])
            ->assertRedirect('/stocks')
            ->assertSessionHas('success', 'Pengaturan stok minimum otomatis disimpan. 1 barang diubah ke Otomatis. '
                . '1 barang tetap Manual karena data penjualannya belum cukup. 0 barang mode Otomatis diperbarui.');   // semen sudah dihitung saat simpan pertama

        $this->assertSame('auto', $this->sand->fresh()->min_stock_mode);
        $this->assertEquals(10, $this->sand->fresh()->min_stock);       // 2 per hari x 5
        $this->assertEquals(40, $this->cement->fresh()->min_stock);     // yang sudah otomatis tetap dihitung
        $this->assertSame('manual', $brick->fresh()->min_stock_mode);
        $this->assertEquals(100, $brick->fresh()->min_stock);

        // Tombol lama di atas tabel sudah tidak ada
        $this->actingAs($this->master)->post('/stocks/auto-min-stock')->assertNotFound();
    }
}
