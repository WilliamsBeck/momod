<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Menguji Laporan Laba Kotor: akses role, perhitungan per barang,
// ringkasan diskon, filter tanggal, dan unduhan PDF.
class ProfitReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Waktu dikunci supaya "hari ini" dan "bulan ini" tidak berubah saat tes berjalan.
        $this->travelTo(Carbon::parse('2026-05-15 10:00:00'));
    }

    private function createUser(string $role): User
    {
        return User::create([
            'name' => ucfirst($role) . ' Uji',
            'username' => $role . '_' . uniqid(),
            'email' => $role . '-' . uniqid() . '@example.test',
            'password' => 'password',
            'role' => $role,
        ]);
    }

    private function createItem(): Item
    {
        $category = Category::create([
            'name' => 'Kategori ' . uniqid(),
            'description' => null,
        ]);

        return Item::create([
            'code' => 'BRG-' . strtoupper(uniqid()),
            'name' => 'Barang ' . uniqid(),
            'category_id' => $category->id,
            'unit' => 'sak',
            'stock' => 10,
            'min_stock' => 2,
            'buy_price' => 50000,
            'avg_cost' => 50000,
            'sell_price' => 65000,
        ]);
    }

    // Membuat satu nota penjualan lengkap dengan baris barangnya.
    private function createSale(User $user, array $lines, float $discount = 0, $date = null): Sale
    {
        $subtotal = array_sum(array_map(fn ($line) => $line['quantity'] * $line['price'], $lines));

        $sale = Sale::create([
            'code' => 'PJ-' . strtoupper(uniqid()),
            'user_id' => $user->id,
            'sale_date' => $date ? Carbon::parse($date) : Carbon::now(),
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

    public function test_master_dapat_membuka_laporan_laba_kotor(): void
    {
        $master = $this->createUser('master');

        $response = $this->actingAs($master)->get('/reports/profit');

        $response->assertOk();
        $response->assertSee('Laporan Laba Kotor');
        $response->assertSee('Total omzet');
        $response->assertSee('Total HPP');
        $response->assertSee('Total diskon');
        $response->assertSee('Laba kotor bersih');
        $response->assertSee('Unduh PDF');
    }

    public function test_guest_diarahkan_ke_halaman_login(): void
    {
        $this->get('/reports/profit')->assertRedirect('/login');
    }

    public function test_admin_tidak_boleh_membuka_laporan(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)->get('/reports/profit')->assertForbidden();
    }

    public function test_menghitung_omzet_hpp_laba_dan_margin_per_barang(): void
    {
        $master = $this->createUser('master');
        $item = $this->createItem();

        // Barang sama terjual di dua nota: total 3 unit.
        $this->createSale($master, [['item_id' => $item->id, 'quantity' => 2, 'price' => 70000, 'cost_price' => 50000]]);
        $this->createSale($master, [['item_id' => $item->id, 'quantity' => 1, 'price' => 70000, 'cost_price' => 50000]]);

        $response = $this->actingAs($master)->get('/reports/profit');
        $row = $response->viewData('items')->first();

        $this->assertSame(3.0, $row['quantity']);
        $this->assertSame(210000.0, $row['revenue']);
        $this->assertSame(150000.0, $row['cost']);
        $this->assertSame(60000.0, $row['profit']);
        $this->assertEqualsWithDelta(28.5714, $row['margin'], 0.001);
    }

    public function test_default_periode_adalah_awal_bulan_ini_sampai_hari_ini(): void
    {
        $master = $this->createUser('master');
        $item = $this->createItem();

        $this->createSale($master, [['item_id' => $item->id, 'quantity' => 1, 'price' => 70000, 'cost_price' => 50000]]);
        $this->createSale(
            $master,
            [['item_id' => $item->id, 'quantity' => 5, 'price' => 100000, 'cost_price' => 50000]],
            0,
            Carbon::parse('2026-04-20 10:00:00')
        );

        $response = $this->actingAs($master)->get('/reports/profit');

        $this->assertSame(70000.0, $response->viewData('totals')['revenue']);
        $response->assertSee('01/05/2026 - 15/05/2026');
    }

    public function test_filter_tanggal_kustom_termasuk_transaksi_jam_terakhir(): void
    {
        $master = $this->createUser('master');
        $item = $this->createItem();

        // Jam 23.30 pada tanggal akhir harus tetap ikut (endOfDay).
        $this->createSale(
            $master,
            [['item_id' => $item->id, 'quantity' => 1, 'price' => 70000, 'cost_price' => 50000]],
            0,
            Carbon::parse('2026-05-10 23:30:00')
        );
        // Sehari setelahnya tidak boleh ikut.
        $this->createSale(
            $master,
            [['item_id' => $item->id, 'quantity' => 4, 'price' => 70000, 'cost_price' => 50000]],
            0,
            Carbon::parse('2026-05-11 00:30:00')
        );

        $response = $this->actingAs($master)->get('/reports/profit?date_from=2026-05-10&date_to=2026-05-10');

        $this->assertSame(70000.0, $response->viewData('totals')['revenue']);
    }

    public function test_diskon_hanya_dikurangkan_sekali_pada_laba_kotor_bersih(): void
    {
        $master = $this->createUser('master');
        $itemA = $this->createItem();
        $itemB = $this->createItem();

        // Laba per barang: (2 x 10.000) + (1 x 10.000) = 30.000, diskon nota 5.000.
        $this->createSale($master, [
            ['item_id' => $itemA->id, 'quantity' => 2, 'price' => 60000, 'cost_price' => 50000],
            ['item_id' => $itemB->id, 'quantity' => 1, 'price' => 80000, 'cost_price' => 70000],
        ], 5000);

        $totals = $this->actingAs($master)->get('/reports/profit')->viewData('totals');

        $this->assertSame(30000.0, $totals['profit']);
        $this->assertSame(5000.0, $totals['discount']);
        $this->assertSame(25000.0, $totals['net']);
    }

    public function test_validasi_rentang_tanggal(): void
    {
        $master = $this->createUser('master');

        $this->actingAs($master)
            ->from('/reports/profit')
            ->get('/reports/profit?date_from=2026-05-10&date_to=2026-05-01')
            ->assertSessionHasErrors('date_to');

        $this->actingAs($master)
            ->from('/reports/profit')
            ->get('/reports/profit?date_from=bukan-tanggal')
            ->assertSessionHasErrors('date_from');
    }

    public function test_data_kosong_tetap_tampil_dengan_total_nol(): void
    {
        $master = $this->createUser('master');

        $response = $this->actingAs($master)->get('/reports/profit');

        $response->assertOk();
        $response->assertSee('Belum ada penjualan pada periode ini.');
        $this->assertSame(0.0, $response->viewData('totals')['net']);
    }

    public function test_unduh_pdf(): void
    {
        $master = $this->createUser('master');
        $item = $this->createItem();

        $this->createSale($master, [['item_id' => $item->id, 'quantity' => 2, 'price' => 70000, 'cost_price' => 50000]]);

        $response = $this->actingAs($master)->get('/reports/profit?export=pdf');

        $response->assertOk();
        $response->assertDownload();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_alias_reports_gross_profit_memakai_controller_dan_action_yang_sama(): void
    {
        $master = $this->createUser('master');
        $routes = app('router')->getRoutes();

        $this->assertSame('/reports/profit', route('reports.profit', [], false));
        $this->assertSame('/reports/gross-profit', route('reports.gross-profit', [], false));
        $this->assertSame(
            $routes->getByName('reports.profit')->getActionName(),
            $routes->getByName('reports.gross-profit')->getActionName()
        );

        // Alias tetap menampilkan laporan yang sama, bukan halaman kosong.
        $this->actingAs($master)
            ->get('/reports/gross-profit')
            ->assertOk()
            ->assertSee('Laporan Laba Kotor');
    }
}
