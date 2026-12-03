<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Menguji halaman Dashboard: akses per role, angka yang tampil, grafik, dan tabel.
class DashboardPageTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role): User
    {
        return User::create([
            'name' => ucfirst($role) . ' Toko',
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

    private function createTodaySale(User $user, Item $item, float $quantity, float $price): Sale
    {
        $sale = Sale::create([
            'code' => 'PJ-' . strtoupper(uniqid()),
            'user_id' => $user->id,
            'sale_date' => Carbon::now(),
            'subtotal' => $quantity * $price,
            'discount' => 0,
            'grand_total' => $quantity * $price,
            'payment_method' => 'cash',
            'paid_amount' => $quantity * $price,
            'change_amount' => 0,
        ]);

        $sale->items()->create([
            'item_id' => $item->id,
            'quantity' => $quantity,
            'price' => $price,
            'cost_price' => $item->avg_cost,
            'subtotal' => $quantity * $price,
        ]);

        return $sale;
    }

    public function test_guest_diarahkan_ke_halaman_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_admin_melihat_statistik_umum_tanpa_angka_keuangan(): void
    {
        $admin = $this->createUser('admin');
        $item = $this->createItem(['stock' => 0, 'min_stock' => 2]);
        $this->createTodaySale($admin, $item, 1, 70000);

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Jumlah barang');
        $response->assertSee('Barang menipis');
        $response->assertSee('Nota penjualan hari ini');

        // Angka keuangan tidak boleh tampil untuk admin.
        $response->assertDontSee('Omzet hari ini');
        $response->assertDontSee('Nilai stok');
        $response->assertDontSee('Kerugian bulan ini');
        $response->assertDontSee('Laba kotor bulan ini');
        $response->assertDontSee('Rp 100.000');
    }

    public function test_master_melihat_seluruh_statistik_keuangan(): void
    {
        $master = $this->createUser('master');
        $item = $this->createItem(['stock' => 2, 'min_stock' => 2, 'avg_cost' => 50000]);
        $this->createTodaySale($master, $item, 1, 70000);

        $response = $this->actingAs($master)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Jumlah barang');
        $response->assertSee('Barang menipis');
        $response->assertSee('Nota penjualan hari ini');
        $response->assertSee('Omzet hari ini');
        $response->assertSee('Nilai stok');
        $response->assertSee('Kerugian bulan ini');
        $response->assertSee('Laba kotor bulan ini');

        // Format Rupiah: omzet 70.000 dan nilai stok 2 x 50.000 = 100.000.
        $response->assertSee('Rp 70.000');
        $response->assertSee('Rp 100.000');
    }

    public function test_grafik_chart_js_tampil_untuk_admin_dan_master(): void
    {
        foreach (['admin', 'master'] as $role) {
            $user = $this->createUser($role);

            $response = $this->actingAs($user)->get('/dashboard');

            $response->assertOk();
            $response->assertSee('sales-chart', false);
            $response->assertSee('chart.umd.min.js', false);
            $response->assertSee('Penjualan 30 hari terakhir');
            $this->assertCount(30, $response->viewData('salesChart'));
        }
    }

    public function test_grafik_admin_tanpa_omzet_master_dengan_omzet(): void
    {
        $admin = $this->createUser('admin');
        $master = $this->createUser('master');
        $this->createTodaySale($admin, $this->createItem(), 1, 70000);

        // Admin: data grafik tidak berisi revenue, ringkasan hanya jumlah nota
        $adminChart = $this->actingAs($admin)->get('/dashboard')->viewData('salesChart');
        $this->assertArrayNotHasKey('revenue', $adminChart[29]);
        $this->assertSame(1, $adminChart[29]['count']);
        $this->actingAs($admin)->get('/dashboard')
            ->assertDontSee('"revenue"', false)
            ->assertDontSee('Omzet <strong>', false);

        // Master: omzet ada di data grafik dan ringkasan kepala kartu
        $response = $this->actingAs($master)->get('/dashboard');
        $this->assertSame(70000.0, $response->viewData('salesChart')[29]['revenue']);
        $response->assertSee('"revenue"', false);
        $response->assertSeeInOrder(['Penjualan 30 hari terakhir', '1</strong> nota', 'Omzet <strong>Rp 70.000'], false);
    }

    public function test_tabel_barang_menipis_menautkan_ke_kartu_stok(): void
    {
        $admin = $this->createUser('admin');
        $item = $this->createItem(['stock' => 1, 'min_stock' => 3]);

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk();
        $response->assertSee($item->name);
        $response->assertSee(route('stock-cards.index', ['item_id' => $item->id]), false);
    }

    public function test_tabel_barang_terlaris_menampilkan_barang_yang_terjual(): void
    {
        $admin = $this->createUser('admin');
        $item = $this->createItem(['name' => 'Semen Terlaris Uji', 'stock' => 10, 'min_stock' => 2]);
        $this->createTodaySale($admin, $item, 3, 65000);

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('5 barang terlaris');
        $response->assertSee('Semen Terlaris Uji');
        $response->assertSee('Rp 195.000');   // 3 x 65.000
    }

    public function test_halaman_utama_diarahkan_ke_dashboard(): void
    {
        $this->get('/')->assertRedirect('/dashboard');
    }

    public function test_login_berhasil_diarahkan_ke_dashboard(): void
    {
        $user = $this->createUser('admin');

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }
}
