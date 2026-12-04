<?php

namespace Tests\Feature;

use App\Models\AdjustmentReason;
use App\Models\Category;
use App\Models\Item;
use App\Models\StockOpname;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Stock\StockTransactionFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// BR-19 di transaksi: pembelian, penjualan, dan penyesuaian yang tanggalnya sudah dikunci stock opname
// tidak bisa dihapus atau di-refund, dan dokumen baru tidak boleh bertanggal sebelum kunci.
class PeriodLockRulesTest extends TestCase
{
    use RefreshDatabase;

    private User $master;
    private User $admin;
    private Item $item;
    private Supplier $supplier;
    private AdjustmentReason $damaged;

    protected function setUp(): void
    {
        parent::setUp();

        // Transaksi dibuat tanggal 20/11, opname difinalisasi 26/11 19:30, hari ini 03/12
        $this->travelTo(Carbon::parse('2026-11-20 10:00:00'));

        $this->master = User::create(['name' => 'Master Toko', 'username' => 'master', 'email' => 'master@example.test', 'password' => 'rahasia-master', 'role' => 'master']);
        $this->admin = User::create(['name' => 'Admin Toko', 'username' => 'admin', 'email' => 'admin@example.test', 'password' => 'rahasia-admin', 'role' => 'admin']);

        $category = Category::create(['name' => 'Semen & Pasir']);
        $this->item = Item::create([
            'code' => 'BRG-0001', 'name' => 'Semen Portland 50 kg', 'category_id' => $category->id, 'unit' => 'sak',
            'stock' => 10, 'avg_cost' => 62000, 'buy_price' => 62000, 'sell_price' => 70000,
        ]);
        $this->supplier = Supplier::create(['name' => 'PT Semen Jaya', 'phone' => '0211234567']);
        $this->item->suppliers()->attach($this->supplier->id);
        $this->damaged = AdjustmentReason::create(['name' => 'Rusak', 'direction' => 'out', 'is_loss' => true]);
    }

    private function lockAt(string $finalizedAt): void
    {
        StockOpname::create([
            'code' => 'SO-20261126-001', 'user_id' => $this->master->id, 'status' => 'final',
            'finalized_by' => $this->master->id, 'finalized_at' => $finalizedAt,
        ]);
        $this->travelTo(Carbon::parse('2026-12-03 09:00:00'));
    }

    public function test_hapus_pembelian_terkunci_ditolak(): void
    {
        $purchase = StockTransactionFactory::make('purchase', $this->master, [
            'supplier_id' => $this->supplier->id,
            'lines' => [['item_id' => $this->item->id, 'quantity' => 5, 'price' => 62000]],
        ])->process();
        $this->lockAt('2026-11-26 19:30:00');

        $this->actingAs($this->master)
            ->get("/purchases/{$purchase->id}")
            ->assertSee('Terkunci (opname 26/11/2026)')
            ->assertDontSee('Hapus data ini?');

        $this->actingAs($this->master)
            ->from("/purchases/{$purchase->id}")
            ->delete("/purchases/{$purchase->id}")
            ->assertSessionHas('error', 'Pembelian tanggal 20/11/2026 sudah terkunci oleh stock opname 26/11/2026. Buat penyesuaian stok untuk koreksi.');

        $this->assertDatabaseHas('purchases', ['id' => $purchase->id]);
        $this->assertEquals(15, $this->item->fresh()->stock);
    }

    public function test_refund_penjualan_terkunci_ditolak_sebelum_cek_password(): void
    {
        $sale = StockTransactionFactory::make('sale', $this->admin, [
            'lines' => [['item_id' => $this->item->id, 'quantity' => 3, 'price' => 70000]],
            'payment_method' => 'qris',
        ])->process();
        $this->lockAt('2026-11-26 19:30:00');

        $this->actingAs($this->master)
            ->get("/sales/{$sale->id}")
            ->assertSee('Terkunci (opname 26/11/2026)');

        // Refund khusus master, jadi admin tidak melihat tombol maupun badge kunci
        $this->actingAs($this->admin)
            ->get("/sales/{$sale->id}")
            ->assertDontSee('Terkunci (opname 26/11/2026)');

        // Password salah pun pesannya tetap soal kunci, karena kunci dicek lebih dulu
        $this->actingAs($this->master)
            ->post("/sales/{$sale->id}/refund", ['password' => 'salah'])
            ->assertSessionHas('error', 'Penjualan tanggal 20/11/2026 sudah terkunci oleh stock opname 26/11/2026. Buat penyesuaian stok untuk koreksi.');

        $this->assertDatabaseHas('sales', ['id' => $sale->id]);
        $this->assertEquals(7, $this->item->fresh()->stock);
    }

    public function test_hapus_penyesuaian_terkunci_ditolak(): void
    {
        $adjustment = StockTransactionFactory::make('adjustment', $this->admin, [
            'note' => 'Sobek',
            'lines' => [['item_id' => $this->item->id, 'adjustment_reason_id' => $this->damaged->id, 'quantity' => 1]],
        ])->process();
        $this->lockAt('2026-11-26 19:30:00');

        $this->actingAs($this->master)
            ->get("/adjustments/{$adjustment->id}")
            ->assertSee('Terkunci (opname 26/11/2026)')
            ->assertDontSee('Hapus data ini?');

        $this->actingAs($this->master)
            ->delete("/adjustments/{$adjustment->id}")
            ->assertSessionHas('error', 'Penyesuaian tanggal 20/11/2026 sudah terkunci oleh stock opname 26/11/2026. Buat penyesuaian stok untuk koreksi.');

        $this->assertDatabaseHas('stock_adjustments', ['id' => $adjustment->id]);
    }

    public function test_dokumen_sesudah_opname_masih_bisa_dihapus(): void
    {
        $this->lockAt('2026-11-26 19:30:00');
        $purchase = StockTransactionFactory::make('purchase', $this->master, [
            'supplier_id' => $this->supplier->id,
            'lines' => [['item_id' => $this->item->id, 'quantity' => 5, 'price' => 62000]],
        ])->process();   // tanggal 03/12, setelah kunci

        $this->actingAs($this->master)
            ->get("/purchases/{$purchase->id}")
            ->assertDontSee('Terkunci')
            ->assertSee('Hapus data ini?');

        $this->actingAs($this->master)->delete("/purchases/{$purchase->id}")->assertSessionHas('success');
        $this->assertDatabaseMissing('purchases', ['id' => $purchase->id]);
    }

    public function test_pembelian_baru_tidak_boleh_bertanggal_sebelum_kunci(): void
    {
        $this->lockAt('2026-11-26 19:30:00');

        $post = fn (string $date) => $this->actingAs($this->master)->post('/purchases', [
            'supplier_id' => $this->supplier->id,
            'purchase_date' => $date,
            'lines' => [['item_id' => $this->item->id, 'quantity' => 5, 'price' => 62000]],
        ]);

        $post('2026-11-26')->assertSessionHasErrors([
            'purchase_date' => 'Tanggal pembelian sudah terkunci oleh stock opname 26/11/2026. Pilih tanggal setelahnya, atau buat penyesuaian stok untuk koreksi.',
        ]);
        $post('2026-11-27')->assertSessionHasNoErrors();
    }

    public function test_penyesuaian_baru_hari_ini_boleh_meski_opname_hari_ini(): void
    {
        // Opname difinalisasi hari ini pukul 08.00, sekarang 09.00
        $this->lockAt('2026-12-03 08:00:00');

        $post = fn (string $date) => $this->actingAs($this->admin)->post('/adjustments', [
            'adjustment_date' => $date,
            'note' => 'Koreksi',
            'lines' => [['item_id' => $this->item->id, 'adjustment_reason_id' => $this->damaged->id, 'quantity' => 1]],
        ]);

        $post('2026-12-02')->assertSessionHasErrors([
            'adjustment_date' => 'Tanggal penyesuaian sudah terkunci oleh stock opname 03/12/2026. Pakai tanggal hari ini untuk koreksi.',
        ]);
        $post('2026-12-03')->assertSessionHasNoErrors();
        $this->assertEquals(9, $this->item->fresh()->stock);
    }
}
