<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Menguji Laporan HPP format akuntansi:
// persediaan awal + pembelian bersih ± penyesuaian ± opname - persediaan akhir = HPP.
class HppReportTest extends TestCase
{
    use RefreshDatabase;

    private User $master;
    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-05-15 10:00:00'));

        $this->master = User::create(['name' => 'Master', 'username' => 'master', 'password' => 'password', 'role' => 'master']);
        $category = Category::create(['name' => 'Semen']);
        $this->item = Item::create([
            'code' => 'BRG-0001', 'name' => 'Semen Uji', 'category_id' => $category->id, 'unit' => 'sak',
            'stock' => 0, 'min_stock' => 0, 'buy_price' => 5000, 'avg_cost' => 0, 'sell_price' => 8000,
        ]);

        // Kartu stok contoh (HPP rata-rata sesudah transaksi ada di cost_price):
        $this->movement('2026-04-20 09:00', 'purchase', 'PB-20260420-001', 0, 10, 5000);   // persediaan awal 10 x 5.000
        $this->movement('2026-05-02 09:00', 'purchase', 'PB-20260502-001', 10, 20, 6000);  // beli 10 x 7.000, rata-rata jadi 6.000
        $this->movement('2026-05-05 09:00', 'sale', 'PJ-20260505-001', 20, 15, 6000);      // terjual 5
        $this->movement('2026-05-06 09:00', 'adjustment', 'PY-20260506-001', 15, 14, 6000); // rusak 1
        $this->movement('2026-05-07 09:00', 'void', 'BATAL-PJ-20260505-001', 14, 16, 6000); // refund 2
        $this->movement('2026-05-08 09:00', 'opname', 'SO-20260508-001', 16, 17, 6000);     // lebih 1 saat dihitung
        $this->movement('2026-05-10 09:00', 'sale', 'PJ-20260510-001', 17, 15, 6000);      // di luar periode uji
    }

    private function movement(string $date, string $type, string $code, float $before, float $after, float $cost): void
    {
        $movement = StockMovement::create([
            'item_id' => $this->item->id,
            'user_id' => $this->master->id,
            'type' => $type,
            'reference_code' => $code,
            'qty_in' => max($after - $before, 0),
            'qty_out' => max($before - $after, 0),
            'stock_before' => $before,
            'stock_after' => $after,
            'cost_price' => $cost,
        ]);
        $movement->created_at = Carbon::parse($date);
        $movement->save();
    }

    public function test_perhitungan_hpp_format_akuntansi(): void
    {
        $response = $this->actingAs($this->master)->get('/reports/hpp?date_from=2026-05-01&date_to=2026-05-09');

        $response->assertOk()->assertSee('Harga Pokok Penjualan (HPP)')->assertSee('Semen Uji');

        $totals = $response->viewData('totals');
        $this->assertEqualsWithDelta(50000, $totals['opening'], 0.01);    // 10 x 5.000
        $this->assertEqualsWithDelta(70000, $totals['purchase'], 0.01);   // 10 x 7.000
        $this->assertEqualsWithDelta(-6000, $totals['adjustment'], 0.01); // rusak 1 x 6.000
        $this->assertEqualsWithDelta(6000, $totals['opname'], 0.01);      // lebih 1 x 6.000
        $this->assertEqualsWithDelta(120000, $totals['available'], 0.01);
        $this->assertEqualsWithDelta(102000, $totals['closing'], 0.01);   // 17 x 6.000
        // Terjual 5 dikurangi refund 2 = 3 x 6.000
        $this->assertEqualsWithDelta(18000, $totals['hpp'], 0.01);
    }

    public function test_periode_default_awal_bulan_sampai_hari_ini(): void
    {
        $response = $this->actingAs($this->master)->get('/reports/hpp');

        $this->assertSame('01/05/2026 - 15/05/2026', $response->viewData('period'));
        // Penjualan 10 Mei ikut dihitung: terjual 5 + 2, refund 2, jadi 5 x 6.000
        $this->assertEqualsWithDelta(30000, $response->viewData('totals')['hpp'], 0.01);
        $this->assertEqualsWithDelta(90000, $response->viewData('totals')['closing'], 0.01);
    }

    public function test_unduh_pdf(): void
    {
        $this->actingAs($this->master)->get('/reports/hpp?export=pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_ditolak(): void
    {
        $admin = User::create(['name' => 'Admin', 'username' => 'admin', 'password' => 'password', 'role' => 'admin']);

        $this->actingAs($admin)->get('/reports/hpp')->assertForbidden();
    }

    public function test_barang_yang_habis_karena_penyesuaian_tetap_tampil(): void
    {
        $category = Category::first();
        $broken = Item::create([
            'code' => 'BRG-0002', 'name' => 'Baja Rusak', 'category_id' => $category->id, 'unit' => 'batang',
            'stock' => 0, 'min_stock' => 0, 'buy_price' => 88000, 'avg_cost' => 88000, 'sell_price' => 99000,
        ]);
        $this->item = $broken;
        $this->movement('2026-04-01 09:00', 'purchase', 'PB-20260401-001', 0, 2, 88000);
        $this->movement('2026-05-03 09:00', 'adjustment', 'PY-20260503-001', 2, 0, 88000);   // semua rusak

        $response = $this->actingAs($this->master)->get('/reports/hpp?date_from=2026-05-01&date_to=2026-05-09');

        // Persediaan awal 176.000 lalu dikurangi penyesuaian -176.000, jadi barang ini tetap muncul di rincian
        $row = collect($response->viewData('items'))->firstWhere('code', 'BRG-0002');
        $this->assertNotNull($row);
        $this->assertEqualsWithDelta(176000, $row['opening'], 0.01);
        $this->assertEqualsWithDelta(-176000, $row['adjustment'], 0.01);
        $this->assertEqualsWithDelta(0, $row['hpp'], 0.01);
    }
}
