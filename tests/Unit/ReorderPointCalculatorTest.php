<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Item;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\ReorderPointCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Rumus stok minimum otomatis: ceil( rata-rata terjual per hari x (lama tunggu + hari pengaman) ).
// Hari ini dibekukan di 12/12/2026 supaya umur penjualan selalu sama.
class ReorderPointCalculatorTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Item $item;
    private int $saleNumber = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-12 10:00:00'));
        config(['store.lead_time_days' => 3, 'store.safety_days' => 2, 'store.sales_period_days' => 30]);

        $this->user = User::create(['name' => 'Admin', 'username' => 'admin', 'password' => 'password', 'role' => 'admin']);
        $category = Category::create(['name' => 'Semen & Pasir']);
        $this->item = Item::create([
            'code' => 'BRG-0001', 'name' => 'Semen Portland 50 kg', 'category_id' => $category->id, 'unit' => 'sak',
            'stock' => 100, 'min_stock' => 5, 'avg_cost' => 62000, 'buy_price' => 62000, 'sell_price' => 70000,
        ]);
    }

    // Catat penjualan langsung ke tabel, dengan tanggal mundur sekian hari dari hari ini
    private function sold(float $quantity, int $daysAgo): void
    {
        $this->saleNumber++;
        $sale = Sale::create([
            'code' => 'PJ-UJI-' . $this->saleNumber, 'user_id' => $this->user->id, 'sale_date' => now()->subDays($daysAgo),
            'subtotal' => 0, 'grand_total' => 0, 'payment_method' => 'cash', 'paid_amount' => 0,
        ]);
        SaleItem::create([
            'sale_id' => $sale->id, 'item_id' => $this->item->id, 'quantity' => $quantity,
            'price' => 70000, 'cost_price' => 62000, 'subtotal' => $quantity * 70000,
        ]);
    }

    public function test_rata_rata_dari_penjualan_30_hari_terakhir(): void
    {
        $this->sold(100, 45);   // di luar 30 hari: tidak dihitung, hanya membuktikan barang sudah lama dijual
        $this->sold(90, 25);
        $this->sold(150, 3);

        // (90 + 150) / 30 = 8 per hari, 8 x (3 + 2) = 40
        $this->assertEquals(8, ReorderPointCalculator::averageDailySales($this->item));
        $this->assertEquals(40, ReorderPointCalculator::suggest($this->item));
        $this->assertSame('8/hari × (3 + 2) hari = 40', ReorderPointCalculator::explain($this->item));
    }

    public function test_pembagi_memakai_hari_sejak_penjualan_pertama(): void
    {
        $this->sold(30, 20);
        $this->sold(20, 1);

        // Baru 20 hari dijual: 50 / 20 = 2,5 per hari (bukan 50 / 30)
        $this->assertEquals(2.5, ReorderPointCalculator::averageDailySales($this->item));
        // 2,5 x 5 = 12,5, dibulatkan ke atas jadi 13
        $this->assertEquals(13, ReorderPointCalculator::suggest($this->item));
        $this->assertSame('2,5/hari × (3 + 2) hari = 13', ReorderPointCalculator::explain($this->item));
    }

    public function test_hasil_selalu_dibulatkan_ke_atas(): void
    {
        $this->sold(7, 40);
        $this->sold(7, 10);

        // 7 / 30 = 0,2333 per hari, x 5 = 1,17, dibulatkan ke atas jadi 2
        $this->assertEquals(2, ReorderPointCalculator::suggest($this->item));
    }

    public function test_belum_pernah_terjual_data_belum_cukup(): void
    {
        $this->assertNull(ReorderPointCalculator::averageDailySales($this->item));
        $this->assertNull(ReorderPointCalculator::suggest($this->item));
        $this->assertSame('Data penjualan belum cukup, memakai angka manual', ReorderPointCalculator::explain($this->item));
    }

    public function test_baru_terjual_10_hari_data_belum_cukup(): void
    {
        $this->sold(50, 10);

        $this->assertNull(ReorderPointCalculator::suggest($this->item));
        $this->assertSame('Data penjualan belum cukup, memakai angka manual', ReorderPointCalculator::explain($this->item));
    }

    public function test_tepat_14_hari_sudah_cukup(): void
    {
        $this->sold(28, 14);

        // 28 / 14 = 2 per hari, x 5 = 10
        $this->assertEquals(10, ReorderPointCalculator::suggest($this->item));
    }

    public function test_lama_tunggu_dan_pengaman_diambil_dari_pengaturan_toko(): void
    {
        $this->sold(240, 30);   // 240 / 30 = 8 per hari

        // Belum disimpan: nilai awal dari config (3 + 2)
        $this->assertEquals(40, ReorderPointCalculator::suggest($this->item));

        StoreSetting::create(['name' => 'Toko Uji', 'lead_time_days' => 7, 'safety_days' => 3]);

        // 8 x (7 + 3) = 80
        $this->assertEquals(80, ReorderPointCalculator::suggest($this->item));
        $this->assertSame('8/hari × (7 + 3) hari = 80', ReorderPointCalculator::explain($this->item));
    }

    public function test_hitung_ulang_hanya_barang_otomatis_yang_datanya_cukup(): void
    {
        $this->sold(240, 30);   // 240 / 30 = 8 per hari
        $this->item->update(['min_stock_mode' => 'auto']);

        $category = $this->item->category_id;
        $manual = Item::create([
            'code' => 'BRG-0002', 'name' => 'Pasir', 'category_id' => $category, 'unit' => 'm3',
            'stock' => 10, 'min_stock' => 3, 'min_stock_mode' => 'manual', 'buy_price' => 1, 'sell_price' => 1,
        ]);
        $newAuto = Item::create([
            'code' => 'BRG-0003', 'name' => 'Bata', 'category_id' => $category, 'unit' => 'buah',
            'stock' => 10, 'min_stock' => 7, 'min_stock_mode' => 'auto', 'buy_price' => 1, 'sell_price' => 1,
        ]);

        $this->assertSame(1, ReorderPointCalculator::recalculateAll());
        $this->assertEquals(40, $this->item->fresh()->min_stock);
        $this->assertEquals(3, $manual->fresh()->min_stock);   // mode manual tidak disentuh
        $this->assertEquals(7, $newAuto->fresh()->min_stock);  // belum pernah terjual: angka lama dipakai

        // Dijalankan lagi tanpa perubahan: tidak ada yang berubah
        $this->assertSame(0, ReorderPointCalculator::recalculateAll());
    }

    public function test_perintah_artisan_mencetak_jumlah_barang(): void
    {
        $this->sold(240, 30);   // 240 / 30 = 8 per hari
        $this->item->update(['min_stock_mode' => 'auto']);

        $this->artisan('stock:reorder-points')->expectsOutput('1 barang diperbarui.')->assertSuccessful();
        $this->assertEquals(40, $this->item->fresh()->min_stock);
    }

    public function test_referensi_penjualan_7_dan_15_hari(): void
    {
        $this->sold(100, 25);   // hanya masuk periode 30 hari
        $this->sold(30, 12);    // masuk periode 15 dan 30 hari
        $this->sold(14, 5);     // masuk semua periode

        // 30 hari: (100 + 30 + 14) / 25 hari sejak penjualan pertama = 5,76 per hari
        $this->assertEqualsWithDelta(5.76, ReorderPointCalculator::averageDailySales($this->item), 0.0001);

        // 15 hari: (30 + 14) / 15 = 2,93 per hari, x 5 = 14,67, dibulatkan jadi 15
        StoreSetting::create(['name' => 'Toko Uji', 'sales_period_days' => 15, 'lead_time_days' => 3, 'safety_days' => 2]);
        $this->assertEqualsWithDelta(44 / 15, ReorderPointCalculator::averageDailySales($this->item), 0.0001);
        $this->assertEquals(15, ReorderPointCalculator::suggest($this->item));

        // 7 hari: 14 / 7 = 2 per hari, x 5 = 10
        StoreSetting::first()->update(['sales_period_days' => 7]);
        $this->assertEquals(2, ReorderPointCalculator::averageDailySales($this->item));
        $this->assertEquals(10, ReorderPointCalculator::suggest($this->item));
    }

    public function test_periode_7_hari_cukup_riwayat_7_hari(): void
    {
        $this->sold(21, 8);

        // Periode 30: baru 8 hari, kurang dari 14, data belum cukup
        $this->assertNull(ReorderPointCalculator::suggest($this->item));

        // Periode 7: riwayat minimal 7 hari, jadi sudah cukup. Tidak ada penjualan dalam 7 hari terakhir: 0 per hari
        StoreSetting::create(['name' => 'Toko Uji', 'sales_period_days' => 7, 'lead_time_days' => 3, 'safety_days' => 2]);
        $this->assertEquals(0, ReorderPointCalculator::suggest($this->item));
    }
}
