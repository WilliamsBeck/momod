<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\Stock\StockTransactionFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Pengaturan > Identitas Toko: master mengubah nama, alamat, telepon, dan penutup struk dari aplikasi.
// Sebelum pernah disimpan, nilai awal dari config/store.php yang dipakai.
class StoreSettingTest extends TestCase
{
    use RefreshDatabase;

    private User $master;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'store.name' => 'Toko Awal',
            'store.address' => 'Alamat Awal',
            'store.phone' => '0800',
            'store.receipt_footer' => 'Penutup Awal',
        ]);

        $this->master = User::create(['name' => 'Master', 'username' => 'master', 'password' => 'password', 'role' => 'master']);
        $this->admin = User::create(['name' => 'Admin', 'username' => 'admin', 'password' => 'password', 'role' => 'admin']);
    }

    private function save(array $data = [])
    {
        return $this->actingAs($this->master)->put('/store-settings', array_merge([
            'name' => 'UD Maju Bangunan',
            'address' => 'Jl. Merdeka No. 10, Medan',
            'phone' => '061-555-1234',
            'receipt_footer' => 'Barang yang sudah dibeli tidak dapat ditukar',
            'lead_time_days' => 3,
            'safety_days' => 2,
        ], $data));
    }

    private function receipt()
    {
        $category = Category::create(['name' => 'Semen & Pasir']);
        $item = Item::create([
            'code' => 'BRG-0001', 'name' => 'Semen Portland 50 kg', 'category_id' => $category->id, 'unit' => 'sak',
            'stock' => 10, 'avg_cost' => 62000, 'buy_price' => 62000, 'sell_price' => 70000,
        ]);
        $sale = StockTransactionFactory::make('sale', $this->admin, [
            'lines' => [['item_id' => $item->id, 'quantity' => 1, 'price' => 70000]],
            'payment_method' => 'qris',
        ])->process();

        return $this->actingAs($this->admin)->get(route('sales.receipt', $sale));
    }

    public function test_belum_disimpan_memakai_nilai_awal_config(): void
    {
        $this->assertDatabaseCount('store_settings', 0);

        $this->actingAs($this->master)->get('/store-settings')
            ->assertOk()
            ->assertSee('value="Toko Awal"', false)
            ->assertSee('Alamat Awal');
    }

    public function test_master_menyimpan_dan_tampil_di_sidebar_login_struk(): void
    {
        $this->save()->assertRedirect('/store-settings')->assertSessionHas('success', 'Identitas toko berhasil disimpan.');
        $this->assertDatabaseCount('store_settings', 1);

        // Simpan kedua mengubah baris yang sama, tidak menambah baris
        $this->save(['name' => 'UD Maju Jaya']);
        $this->assertDatabaseCount('store_settings', 1);
        $this->assertSame('UD Maju Jaya', StoreSetting::current()->name);

        $this->actingAs($this->master)->get('/dashboard')
            ->assertSee('<div class="brand-sub">UD Maju Jaya</div>', false);

        $this->post('/logout');
        $this->get('/login')->assertSee('UD Maju Jaya')->assertDontSee('Toko Awal');

        $this->receipt()->assertSeeInOrder([
            'UD Maju Jaya', 'Jl. Merdeka No. 10, Medan', 'Telp. 061-555-1234', 'Barang yang sudah dibeli tidak dapat ditukar',
        ])->assertDontSee('Toko Awal');
    }

    public function test_kop_pdf_memakai_data_tersimpan(): void
    {
        $this->save();

        $html = view('reports.pdf', [
            'title' => 'Laporan Uji', 'period' => null, 'headings' => ['Kode'], 'rows' => [], 'summary' => [], 'printedAt' => now(),
        ])->render();

        $this->assertStringContainsString('UD Maju Bangunan', $html);
        $this->assertStringContainsString('Jl. Merdeka No. 10, Medan · Telp. 061-555-1234', $html);
    }

    public function test_alamat_telepon_penutup_kosong_tidak_ditampilkan(): void
    {
        $this->save(['address' => '', 'phone' => '', 'receipt_footer' => ''])->assertSessionHasNoErrors();

        $this->receipt()->assertSee('UD Maju Bangunan')->assertDontSee('Telp.')->assertDontSee('Alamat Awal');

        $html = view('reports.pdf', [
            'title' => 'Laporan Uji', 'period' => null, 'headings' => ['Kode'], 'rows' => [], 'summary' => [], 'printedAt' => now(),
        ])->render();
        $this->assertStringNotContainsString('Telp.', $html);
    }

    public function test_nama_toko_wajib(): void
    {
        $this->save(['name' => ''])->assertSessionHasErrors('name');
        $this->assertDatabaseCount('store_settings', 0);
    }

    public function test_khusus_master(): void
    {
        $this->actingAs($this->admin)->get('/store-settings')->assertForbidden();
        $this->actingAs($this->admin)->put('/store-settings', ['name' => 'Coba'])->assertForbidden();

        $this->actingAs($this->admin)->get('/dashboard')->assertDontSee(url('store-settings'));
        $this->actingAs($this->master)->get('/dashboard')->assertSee(url('store-settings'));
    }
}
