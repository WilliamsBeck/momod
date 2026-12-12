<?php

namespace Tests\Feature;

use App\Models\AdjustmentReason;
use App\Models\Category;
use App\Models\Item;
use App\Models\Sale;
use App\Models\StockAdjustment;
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
            'username' => $role . '_' . uniqid(),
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

    public function test_sales_last_30_days_berisi_omzet_dan_laba_kotor_tiga_puluh_hari(): void
    {
        $user = $this->createUser();
        $item = $this->createItem();
        $line = fn (float $price) => [['item_id' => $item->id, 'quantity' => 1, 'price' => $price, 'cost_price' => 50000]];

        $this->createSale($user, $line(70000));                                     // hari ini, laba 20.000
        $this->createSale($user, $line(80000), 5000);                               // hari ini, laba 30.000 - diskon 5.000
        $this->createSale($user, $line(100000), 0, Carbon::now()->subDays(29));     // hari pertama grafik, laba 50.000
        $this->createSale($user, $line(999000), 0, Carbon::now()->subDays(30));     // di luar rentang

        $days = $this->service->salesLast30Days();

        $this->assertCount(30, $days);
        $this->assertSame('16 Apr', $days[0]['label']);       // 29 hari sebelum 15/05
        $this->assertSame('15 Mei', $days[29]['label']);      // hari ini, nama bulan bahasa Indonesia
        $this->assertSame(145000.0, $days[29]['revenue']);    // grand_total: 70.000 + 75.000
        $this->assertSame(45000.0, $days[29]['gross_profit']); // 20.000 + 30.000 - 5.000
        $this->assertSame(100000.0, $days[0]['revenue']);
        $this->assertSame(50000.0, $days[0]['gross_profit']);
        $this->assertSame(0.0, $days[10]['revenue']);          // hari tanpa penjualan tetap 0
        $this->assertSame(0.0, $days[10]['gross_profit']);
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

    public function test_percent_change_menghitung_persen_dan_null_kalau_pembanding_nol(): void
    {
        $this->assertSame(25.0, DashboardService::percentChange(125000, 100000));   // naik 25%
        $this->assertSame(-50.0, DashboardService::percentChange(50000, 100000));   // turun 50%
        $this->assertSame(0.0, DashboardService::percentChange(100000, 100000));
        $this->assertSame(33.3, DashboardService::percentChange(4, 3));             // dibulatkan 1 angka
        $this->assertNull(DashboardService::percentChange(70000, 0));               // tidak ada pembanding
    }

    public function test_omzet_dan_nota_kemarin_untuk_pembanding_hari_ini(): void
    {
        $user = $this->createUser();
        $item = $this->createItem();
        $line = fn (float $price) => [['item_id' => $item->id, 'quantity' => 1, 'price' => $price, 'cost_price' => 50000]];

        $this->createSale($user, $line(80000));                                  // hari ini
        $this->createSale($user, $line(60000), 0, Carbon::yesterday());          // kemarin
        $this->createSale($user, $line(40000), 0, Carbon::yesterday()->setTime(18, 0));
        $this->createSale($user, $line(99000), 0, Carbon::today()->subDays(2));  // dua hari lalu, tidak dihitung

        $this->assertSame(100000.0, $this->service->yesterdayRevenue());
        $this->assertSame(2, $this->service->yesterdaySalesCount());
        $this->assertSame(-20.0, DashboardService::percentChange($this->service->todayRevenue(), $this->service->yesterdayRevenue()));
    }

    public function test_laba_kotor_bulan_lalu_memakai_rentang_tanggal_yang_sama(): void
    {
        $user = $this->createUser();
        $item = $this->createItem();
        $line = fn (float $price) => [['item_id' => $item->id, 'quantity' => 1, 'price' => $price, 'cost_price' => 50000]];

        // Hari ini 15 Mei: pembandingnya 1 sampai 15 April
        $this->createSale($user, $line(60000), 0, Carbon::parse('2026-04-10 09:00'));   // laba 10.000, dihitung
        $this->createSale($user, $line(90000), 0, Carbon::parse('2026-04-20 09:00'));   // sesudah 15 April, tidak dihitung
        $this->createSale($user, $line(80000), 0, Carbon::parse('2026-03-31 09:00'));   // Maret, tidak dihitung

        $this->assertSame(10000.0, $this->service->lastMonthGrossProfit());
    }

    public function test_kerugian_bulan_lalu_memakai_rentang_tanggal_yang_sama(): void
    {
        $item = $this->createItem(['avg_cost' => 5000]);
        $loss = AdjustmentReason::create(['name' => 'Rusak', 'direction' => 'out', 'is_loss' => true]);

        $this->createAdjustment($loss, $item, 2, Carbon::parse('2026-04-05 10:00'));   // 10.000, dihitung
        $this->createAdjustment($loss, $item, 7, Carbon::parse('2026-04-25 10:00'));   // sesudah 15 April
        $this->createAdjustment($loss, $item, 1);                                      // bulan ini

        $this->assertSame(10000.0, $this->service->lastMonthLoss());
        $this->assertSame(5000.0, $this->service->monthLoss());
    }

    public function test_out_of_stock_count_hanya_stok_nol_atau_kurang(): void
    {
        $this->createItem(['stock' => 0, 'min_stock' => 2]);
        $this->createItem(['stock' => 1, 'min_stock' => 2]);
        $this->createItem(['stock' => 9, 'min_stock' => 2]);

        $this->assertSame(1, $this->service->outOfStockCount());
        $this->assertSame(2, $this->service->lowStockCount());
    }
}
