<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Hak akses laporan: penjualan, pembelian, dan stok untuk master dan admin;
// laba kotor, kerugian, dan hasil opname khusus master. Laporan stok untuk admin tanpa HPP dan nilai.
class ReportAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $master;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->master = User::create(['name' => 'Master Toko', 'username' => 'master', 'email' => 'master@example.test', 'password' => 'password', 'role' => 'master']);
        $this->admin = User::create(['name' => 'Admin Toko', 'username' => 'admin', 'email' => 'admin@example.test', 'password' => 'password', 'role' => 'admin']);

        $category = Category::create(['name' => 'Semen & Pasir']);
        Item::create([
            'code' => 'BRG-0001', 'name' => 'Semen Portland 50 kg', 'category_id' => $category->id, 'unit' => 'sak',
            'stock' => 10, 'avg_cost' => 62000, 'buy_price' => 62000, 'sell_price' => 70000,
        ]);
    }

    public function test_admin_membuka_laporan_umum(): void
    {
        foreach (['/reports', '/reports/stock', '/reports/sales', '/reports/purchases'] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
    }

    public function test_admin_ditolak_di_laporan_khusus_master(): void
    {
        foreach (['/reports/opnames', '/reports/hpp', '/reports/profit', '/reports/gross-profit', '/reports/losses'] as $url) {
            $this->actingAs($this->admin)->get($url)->assertForbidden();
            $this->actingAs($this->master)->get($url)->assertOk();
        }
    }

    public function test_menu_laporan_admin_tanpa_kartu_khusus_master(): void
    {
        $response = $this->actingAs($this->admin)->get('/reports');

        $this->assertSame(['Penjualan', 'Pembelian', 'Stok'], array_column($response->viewData('cards'), 'title'));
        $response->assertDontSee('Laba Kotor')->assertDontSee('Kerugian')->assertDontSee('Hasil Opname')->assertDontSee('HPP')->assertDontSee('Omzet')
            ->assertSee('Ringkasan bulan ini')->assertSee('Nota penjualan');

        $master = $this->actingAs($this->master)->get('/reports');
        $this->assertCount(7, $master->viewData('cards'));
        $master->assertSee('HPP')->assertSee('Omzet')->assertSee('Laba kotor')->assertSee('Kerugian');
    }

    public function test_sidebar_menampilkan_laporan_untuk_admin(): void
    {
        $this->actingAs($this->admin)->get('/dashboard')
            ->assertSee('href="' . url('reports') . '"', false);
    }

    public function test_laporan_stok_admin_tanpa_hpp_dan_nilai(): void
    {
        $this->actingAs($this->admin)->get('/reports/stock')
            ->assertSee('Semen Portland 50 kg')
            ->assertSee('10,00')
            ->assertDontSee('HPP')
            ->assertDontSee('Nilai stok')
            ->assertDontSee('Subtotal')
            ->assertDontSee('Total nilai stok')
            ->assertDontSee('Rp 62.000')
            ->assertDontSee('Rp 620.000');

        $this->actingAs($this->master)->get('/reports/stock')
            ->assertSee('HPP')
            ->assertSee('Rp 62.000')
            ->assertSee('Total nilai stok')
            ->assertSee('Rp 620.000');
    }

    public function test_pdf_laporan_stok_bisa_diunduh_admin_dan_master(): void
    {
        foreach ([$this->admin, $this->master] as $user) {
            $response = $this->actingAs($user)->get('/reports/stock?export=pdf');
            $response->assertOk()->assertDownload();
            $this->assertStringStartsWith('%PDF', $response->getContent());
        }
    }
}
