<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use App\Services\Stock\StockTransactionFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Identitas perusahaan tidak ditulis langsung di view. Selama Pengaturan > Identitas Toko belum disimpan,
// nilai awal dari config/store.php yang dipakai: nilai config diganti di tes, lalu dicek muncul di sidebar, login, struk, dan PDF.
// Data yang disimpan master dari aplikasi dites di StoreSettingTest.
class StoreIdentityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'store.name' => 'PT Uji Jaya',
            'store.address' => 'Jl. Uji No. 9, Bandung',
            'store.phone' => '0811-1111-1111',
            'store.receipt_footer' => 'Barang yang sudah dibeli tidak dapat ditukar',
        ]);
    }

    public function test_nama_perusahaan_di_login_dan_sidebar(): void
    {
        $this->get('/login')->assertSee('PT Uji Jaya');

        $master = User::create(['name' => 'Master Toko', 'username' => 'master', 'email' => 'master@example.test', 'password' => 'password', 'role' => 'master']);
        $this->actingAs($master)->get('/dashboard')
            ->assertSee('<div class="brand-sub">PT Uji Jaya</div>', false);
    }

    public function test_struk_berisi_nama_alamat_telepon_dan_penutup(): void
    {
        $admin = User::create(['name' => 'Admin Toko', 'username' => 'admin', 'email' => 'admin@example.test', 'password' => 'password', 'role' => 'admin']);
        $category = Category::create(['name' => 'Semen & Pasir']);
        $item = Item::create([
            'code' => 'BRG-0001', 'name' => 'Semen Portland 50 kg', 'category_id' => $category->id, 'unit' => 'sak',
            'stock' => 10, 'avg_cost' => 62000, 'buy_price' => 62000, 'sell_price' => 70000,
        ]);
        $sale = StockTransactionFactory::make('sale', $admin, [
            'lines' => [['item_id' => $item->id, 'quantity' => 1, 'price' => 70000]],
            'payment_method' => 'qris',
        ])->process();

        $this->actingAs($admin)->get(route('sales.receipt', $sale))
            ->assertOk()
            ->assertSeeInOrder([
                'PT Uji Jaya',
                'Jl. Uji No. 9, Bandung',
                'Telp. 0811-1111-1111',
                $sale->code,
                'Barang yang sudah dibeli tidak dapat ditukar',
            ])
            ->assertDontSee('XYZ');
    }

    public function test_kop_pdf_laporan_berisi_identitas_perusahaan(): void
    {
        // Template PDF dirender sebagai view biasa supaya isinya bisa dicek sebagai teks
        $html = view('reports.pdf', [
            'title' => 'Laporan Uji',
            'period' => null,
            'headings' => ['Kode'],
            'rows' => [],
            'summary' => [],
            'printedAt' => now(),
        ])->render();

        $this->assertStringContainsString('PT Uji Jaya', $html);
        $this->assertStringContainsString('Jl. Uji No. 9, Bandung', $html);
        $this->assertStringContainsString('Telp. 0811-1111-1111', $html);
        $this->assertStringNotContainsString('XYZ', $html);
    }
}
