<?php

namespace Tests\Feature;

use App\Models\AdjustmentReason;
use App\Models\Category;
use App\Models\Item;
use App\Models\Sale;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Perhitungan DashboardService diuji terpisah dari halaman, supaya rumusnya
// bisa dipastikan benar tanpa bergantung pada tampilan.
class DashboardServiceTest extends TestCase
{
    use RefreshDatabase;

    private DashboardService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new DashboardService();

        // Waktu dikunci supaya "hari ini" dan "bulan ini" tidak berubah saat tes berjalan.
        $this->travelTo(Carbon::parse('2026-05-15 10:00:00'));
    }

    private function createUser(string $role = 'admin'): User
    {
        return User::create([
            'name' => ucfirst($role) . ' Uji',
            'email' => $role . '-' . uniqid() . '@example.test',
            'password' => 'password',
            'role' => $role,
        ]);
    }

    private function createItem(array $attributes = []): Item
    {
        $category = Category::create([
            'name' => 'Kategori ' . uniqid(),
            'description' => null,
        ]);

        return Item::create(array_merge([
            'code' => 'BRG-' . strtoupper(uniqid()),
            'name' => 'Barang ' . uniqid(),
            'category_id' => $category->id,
            'unit' => 'sak',
            'stock' => 10,
            'min_stock' => 2,
            'buy_price' => 50000,
            'avg_cost' => 50000,
            'sell_price' => 65000,
        ], $attributes));
    }

    // Membuat satu nota penjualan lengkap dengan baris barangnya.
    private function createSale(User $user, array $lines, float $discount = 0, ?Carbon $date = null): Sale
    {
        $subtotal = array_sum(array_map(fn ($line) => $line['quantity'] * $line['price'], $lines));

        $sale = Sale::create([
            'code' => 'PJ-' . strtoupper(uniqid()),
            'user_id' => $user->id,
            'sale_date' => $date ?? Carbon::now(),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'grand_total' => $subtotal - $discount,
            'payment_method' => 'cash',
            'paid_amount' => $subtotal - $discount,
            'change_amount' => 0,
        ]);

        foreach ($lines as $line) {
            $sale->items()->create([
                'item_id' => $line['item_id'],
                'quantity' => $line['quantity'],
                'price' => $line['price'],
                'cost_price' => $line['cost_price'],
                'subtotal' => $line['quantity'] * $line['price'],
            ]);
        }

        return $sale;
    }

    private function createAdjustment(AdjustmentReason $reason, Item $item, float $quantity, ?Carbon $date = null): void
    {
        $adjustment = StockAdjustment::create([
            'code' => 'PY-' . strtoupper(uniqid()),
            'user_id' => $this->createUser()->id,
            'adjustment_date' => $date ?? Carbon::now(),
            'note' => 'Penyesuaian uji',
        ]);

        $adjustment->items()->create([
            'item_id' => $item->id,
            'adjustment_reason_id' => $reason->id,   // alasan ada di setiap baris
            'quantity' => $quantity,
            'cost_price' => $item->avg_cost,
        ]);
    }

    // created_at tidak termasuk fillable, jadi tanggalnya diubah lewat query builder.
    private function createMovement(array $attributes, ?Carbon $date = null): StockMovement
    {
        $movement = StockMovement::create(array_merge([
            'item_id' => $this->createItem()->id,
            'user_id' => $this->createUser()->id,
            'type' => 'purchase',
            'reference_code' => 'PB-UJI',
            'qty_in' => 0,
            'qty_out' => 0,
            'stock_before' => 0,
            'stock_after' => 0,
            'cost_price' => 50000,
        ], $attributes));

        if ($date) {
            StockMovement::whereKey($movement->id)->update(['created_at' => $date]);
        }

        return $movement;
    }

    public function test_total_items_menghitung_semua_barang(): void
    {
        $this->createItem();
        $this->createItem();
        $this->createItem();

        $this->assertSame(3, $this->service->totalItems());
    }

    public function test_low_stock_count_menghitung_stok_di_bawah_atau_sama_dengan_minimum(): void
    {
        $this->createItem(['stock' => 0, 'min_stock' => 2]);   // habis
        $this->createItem(['stock' => 2, 'min_stock' => 2]);   // pas di batas
        $this->createItem(['stock' => 5, 'min_stock' => 2]);   // aman

        $this->assertSame(2, $this->service->lowStockCount());
    }

    public function test_today_sales_count_hanya_menghitung_nota_hari_ini(): void
    {
        $user = $this->createUser();
        $item = $this->createItem();

        $this->createSale($user, [['item_id' => $item->id, 'quantity' => 1, 'price' => 65000, 'cost_price' => 50000]]);
        $this->createSale($user, [['item_id' => $item->id, 'quantity' => 1, 'price' => 65000, 'cost_price' => 50000]], 0, Carbon::yesterday());

        $this->assertSame(1, $this->service->todaySalesCount());
    }

    public function test_today_revenue_memakai_grand_total_hari_ini(): void
    {
        $user = $this->createUser();
        $item = $this->createItem();

        // 2 x 70.000 = 140.000, diskon 4.000, jadi yang diterima 136.000.
        $this->createSale($user, [['item_id' => $item->id, 'quantity' => 2, 'price' => 70000, 'cost_price' => 50000]], 4000);
        $this->createSale($user, [['item_id' => $item->id, 'quantity' => 1, 'price' => 99000, 'cost_price' => 50000]], 0, Carbon::yesterday());

        $this->assertSame(136000.0, $this->service->todayRevenue());
    }

    public function test_stock_value_adalah_stok_dikali_hpp_rata_rata(): void
    {
        $this->createItem(['stock' => 2, 'avg_cost' => 50000]);   // 100.000
        $this->createItem(['stock' => 1, 'avg_cost' => 30000]);   //  30.000

        $this->assertSame(130000.0, $this->service->stockValue());
    }

    public function test_month_loss_hanya_menghitung_alasan_is_loss_bulan_ini(): void
    {
        $item = $this->createItem(['avg_cost' => 5000]);

        $loss = AdjustmentReason::create(['name' => 'Rusak', 'direction' => 'out', 'is_loss' => true]);
        $notLoss = AdjustmentReason::create(['name' => 'Retur ke supplier', 'direction' => 'out', 'is_loss' => false]);

        $this->createAdjustment($loss, $item, 3);                       // 3 x 5.000 = 15.000
        $this->createAdjustment($notLoss, $item, 2);                    // bukan kerugian, tidak dihitung
        $this->createAdjustment($loss, $item, 10, Carbon::now()->subMonth()); // bulan lalu, tidak dihitung

        $this->assertSame(15000.0, $this->service->monthLoss());
    }

    public function test_month_gross_profit_mengurangi_diskon_sekali_per_nota(): void
    {
        $user = $this->createUser();
        $item = $this->createItem();

        // (2 x (70.000 - 50.000)) + (1 x (30.000 - 20.000)) = 50.000, diskon 5.000 = 45.000.
        $this->createSale($user, [
            ['item_id' => $item->id, 'quantity' => 2, 'price' => 70000, 'cost_price' => 50000],
            ['item_id' => $item->id, 'quantity' => 1, 'price' => 30000, 'cost_price' => 20000],
        ], 5000);

        // Bulan lalu tidak ikut dihitung.
        $this->createSale($user, [
            ['item_id' => $item->id, 'quantity' => 5, 'price' => 70000, 'cost_price' => 10000],
        ], 0, Carbon::now()->subMonth());

        $this->assertSame(45000.0, $this->service->monthGrossProfit());
    }

    public function test_movements_last_7_days_selalu_tujuh_hari_dan_hari_kosong_nol(): void
    {
        $this->createMovement(['qty_in' => 5], Carbon::now());                  // hari ini
        $this->createMovement(['qty_out' => 2], Carbon::now()->subDays(3));     // 3 hari lalu
        $this->createMovement(['qty_in' => 100], Carbon::now()->subDays(8));    // di luar rentang

        $days = $this->service->movementsLast7Days();

        $this->assertCount(7, $days);
        $this->assertSame('09/05', $days[0]['label']);   // 6 hari lalu
        $this->assertSame('15/05', $days[6]['label']);   // hari ini
        $this->assertSame(5.0, $days[6]['qty_in']);
        $this->assertSame(0.0, $days[6]['qty_out']);
        $this->assertSame(2.0, $days[3]['qty_out']);     // 12/05
        $this->assertSame(0.0, $days[0]['qty_in']);      // hari tanpa pergerakan tetap 0
        $this->assertSame(0.0, $days[0]['qty_out']);
    }

    public function test_top_selling_items_mengambil_lima_dengan_jumlah_terbanyak(): void
    {
        $user = $this->createUser();

        // Enam barang dengan jumlah terjual 6, 5, 4, 3, 2, dan 1.
        $items = [];
        foreach ([6, 5, 4, 3, 2, 1] as $index => $quantity) {
            $items[$index] = $this->createItem(['name' => 'Terlaris ' . $index]);

            $this->createSale($user, [[
                'item_id' => $items[$index]->id,
                'quantity' => $quantity,
                'price' => 10000,
                'cost_price' => 6000,
            ]]);
        }

        $top = $this->service->topSellingItems(5);

        $this->assertCount(5, $top);
        $this->assertSame($items[0]->code, $top[0]->code);
        $this->assertSame(6.0, (float) $top[0]->total_qty);
        $this->assertSame(60000.0, (float) $top[0]->total_sales);
        $this->assertSame(2.0, (float) $top[4]->total_qty);   // barang dengan jumlah 1 tidak ikut
    }

    public function test_low_stock_items_mengambil_lima_yang_paling_jauh_di_bawah_minimum(): void
    {
        $palingMenipis = $this->createItem(['stock' => 0, 'min_stock' => 5]);

        $this->createItem(['stock' => 1, 'min_stock' => 4]);
        $this->createItem(['stock' => 2, 'min_stock' => 3]);
        $this->createItem(['stock' => 3, 'min_stock' => 4]);
        $this->createItem(['stock' => 4, 'min_stock' => 5]);
        $this->createItem(['stock' => 10, 'min_stock' => 2]);   // aman, tidak boleh masuk

        $low = $this->service->lowStockItems(5);

        $this->assertCount(5, $low);
        $this->assertSame($palingMenipis->code, $low->first()->code);
        $this->assertSame(0.0, (float) $low->first()->stock);
        $this->assertTrue($low->first()->relationLoaded('category'));
    }
}
