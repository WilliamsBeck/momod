<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Stock\StockTransactionFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Menguji rekap per supplier di Laporan Pembelian: jumlah transaksi, total, persentase, urutan, dan PDF.
class PurchaseReportTest extends TestCase
{
    use RefreshDatabase;

    private User $master;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-03 10:00:00'));
        $this->master = User::create(['name' => 'Master Toko', 'username' => 'master', 'email' => 'master@example.test', 'password' => 'password', 'role' => 'master']);
    }

    private function buy(Supplier $supplier, Item $item, float $quantity, float $price): void
    {
        StockTransactionFactory::make('purchase', $this->master, [
            'supplier_id' => $supplier->id,
            'lines' => [['item_id' => $item->id, 'quantity' => $quantity, 'price' => $price]],
        ])->process();
    }

    public function test_rekap_per_supplier_urut_dari_total_terbesar(): void
    {
        $category = Category::create(['name' => 'Semen & Pasir']);
        $item = Item::create([
            'code' => 'BRG-0001', 'name' => 'Semen Portland 50 kg', 'category_id' => $category->id, 'unit' => 'sak',
            'stock' => 0, 'avg_cost' => 0, 'buy_price' => 60000, 'sell_price' => 70000,
        ]);
        $small = Supplier::create(['name' => 'CV Kecil', 'phone' => '021111']);
        $big = Supplier::create(['name' => 'PT Besar', 'phone' => '021222']);

        $this->buy($small, $item, 1, 100000);    // 100.000
        $this->buy($big, $item, 2, 100000);      // 200.000
        $this->buy($big, $item, 1, 100000);      // 100.000, total PT Besar 300.000

        $response = $this->actingAs($this->master)->get('/reports/purchases');
        $recap = $response->viewData('summary')['per_supplier'];

        $this->assertSame(['PT Besar', 'CV Kecil'], $recap->pluck('name')->all());
        $this->assertSame(2, $recap[0]['count']);
        $this->assertEquals(300000, $recap[0]['total']);
        $this->assertEquals(75, $recap[0]['percent']);
        $this->assertEquals(25, $recap[1]['percent']);

        $response->assertSee('Rekap per supplier')->assertSee('75,0%')->assertSee('25,0%');

        $pdf = $this->actingAs($this->master)->get('/reports/purchases?export=pdf');
        $pdf->assertOk()->assertDownload();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_tanpa_pembelian_rekap_kosong(): void
    {
        $response = $this->actingAs($this->master)->get('/reports/purchases');

        $response->assertOk();
        $this->assertCount(0, $response->viewData('summary')['per_supplier']);
    }
}
