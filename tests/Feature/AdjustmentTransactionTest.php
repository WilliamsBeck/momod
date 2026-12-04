<?php

namespace Tests\Feature;

use App\Exceptions\InsufficientStockException;
use App\Models\AdjustmentReason;
use App\Models\Category;
use App\Models\Item;
use App\Models\StockAdjustment;
use App\Models\User;
use App\Services\Stock\StockTransactionFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// Menguji penyesuaian dengan alasan per baris: arah dari alasan, stok berjalan per barang, form, dan hapus (khusus master).
class AdjustmentTransactionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Item $item;
    private AdjustmentReason $damaged;
    private AdjustmentReason $lost;
    private AdjustmentReason $found;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create(['name' => 'Admin Toko', 'username' => 'admin', 'email' => 'admin@example.test', 'password' => 'password', 'role' => 'admin']);
        $category = Category::create(['name' => 'Semen & Pasir']);
        $this->item = Item::create([
            'code' => 'BRG-0001', 'name' => 'Semen Portland 50 kg', 'category_id' => $category->id, 'unit' => 'sak',
            'stock' => 10, 'avg_cost' => 62000, 'buy_price' => 62000, 'sell_price' => 70000,
        ]);

        $this->damaged = AdjustmentReason::create(['name' => 'Rusak', 'direction' => 'out', 'is_loss' => true]);
        $this->lost = AdjustmentReason::create(['name' => 'Hilang', 'direction' => 'out', 'is_loss' => true]);
        $this->found = AdjustmentReason::create(['name' => 'Ditemukan', 'direction' => 'in', 'is_loss' => false]);
    }

    private function adjust(array $lines): StockAdjustment
    {
        return StockTransactionFactory::make('adjustment', $this->admin, ['note' => 'Cek gudang', 'lines' => $lines])->process();
    }

    public function test_satu_dokumen_beberapa_alasan_arah_dari_setiap_baris(): void
    {
        $adjustment = $this->adjust([
            ['item_id' => $this->item->id, 'adjustment_reason_id' => $this->damaged->id, 'quantity' => 2],
            ['item_id' => $this->item->id, 'adjustment_reason_id' => $this->lost->id, 'quantity' => 1],
            ['item_id' => $this->item->id, 'adjustment_reason_id' => $this->found->id, 'quantity' => 4],
        ]);

        $this->assertEquals(11, $this->item->fresh()->stock);   // 10 - 2 - 1 + 4
        $this->assertDatabaseHas('stock_adjustment_items', ['stock_adjustment_id' => $adjustment->id, 'adjustment_reason_id' => $this->lost->id]);

        $adjustment->load('items.adjustmentReason');
        $this->assertSame('Rusak (1), Hilang (1), Ditemukan (1)', $adjustment->reasonSummary());
    }

    public function test_pengurangan_dihitung_berjalan_per_barang(): void
    {
        // Masing-masing 6 masih di bawah stok 10, tetapi jumlahnya 12, jadi harus ditolak
        $this->expectException(InsufficientStockException::class);

        $this->adjust([
            ['item_id' => $this->item->id, 'adjustment_reason_id' => $this->damaged->id, 'quantity' => 6],
            ['item_id' => $this->item->id, 'adjustment_reason_id' => $this->lost->id, 'quantity' => 6],
        ]);
    }

    public function test_form_menyimpan_tanggal_dan_alasan_per_baris(): void
    {
        $this->actingAs($this->admin)
            ->post('/adjustments', [
                'adjustment_date' => now()->subDays(2)->toDateString(),
                'note' => 'Cek gudang',
                'lines' => [
                    ['item_id' => $this->item->id, 'adjustment_reason_id' => $this->damaged->id, 'quantity' => 3],
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $adjustment = StockAdjustment::first();
        $this->assertSame(now()->subDays(2)->toDateString(), $adjustment->adjustment_date->toDateString());
        $this->assertEquals(7, $this->item->fresh()->stock);
    }

    public function test_form_menolak_baris_tanpa_alasan(): void
    {
        $this->actingAs($this->admin)
            ->post('/adjustments', [
                'adjustment_date' => now()->toDateString(),
                'note' => 'Cek gudang',
                'lines' => [['item_id' => $this->item->id, 'quantity' => 3]],
            ])
            ->assertSessionHasErrors('lines.0.adjustment_reason_id');

        $this->assertEquals(10, $this->item->fresh()->stock);
    }

    private function master(): User
    {
        return User::create(['name' => 'Pemilik', 'username' => 'master', 'email' => 'master@example.test', 'password' => 'password', 'role' => 'master']);
    }

    public function test_master_menghapus_penyesuaian_stok_dikembalikan_dan_foto_dihapus(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('evidence/bukti.jpg', 'isi');

        $adjustment = StockTransactionFactory::make('adjustment', $this->admin, [
            'note' => 'Cek gudang',
            'evidence_image' => 'evidence/bukti.jpg',
            'lines' => [
                ['item_id' => $this->item->id, 'adjustment_reason_id' => $this->damaged->id, 'quantity' => 3],
                ['item_id' => $this->item->id, 'adjustment_reason_id' => $this->found->id, 'quantity' => 5],
            ],
        ])->process();
        $this->assertEquals(12, $this->item->fresh()->stock);   // 10 - 3 + 5

        $this->actingAs($this->master())
            ->delete("/adjustments/{$adjustment->id}")
            ->assertRedirect('/adjustments')
            ->assertSessionHas('success');

        $this->assertEquals(10, $this->item->fresh()->stock);
        $this->assertDatabaseMissing('stock_adjustments', ['id' => $adjustment->id]);
        $this->assertDatabaseMissing('stock_adjustment_items', ['stock_adjustment_id' => $adjustment->id]);
        $this->assertDatabaseHas('stock_movements', ['type' => 'void', 'reference_code' => 'BATAL-' . $adjustment->code]);
        Storage::disk('public')->assertMissing('evidence/bukti.jpg');
    }

    public function test_hapus_ditolak_kalau_stok_tambahan_sudah_terpakai(): void
    {
        $adjustment = $this->adjust([
            ['item_id' => $this->item->id, 'adjustment_reason_id' => $this->found->id, 'quantity' => 5],
        ]);
        $this->adjust([
            ['item_id' => $this->item->id, 'adjustment_reason_id' => $this->damaged->id, 'quantity' => 13],
        ]);   // stok tinggal 2, padahal pembatalan perlu mengurangi 5

        $this->actingAs($this->master())
            ->from("/adjustments/{$adjustment->id}")
            ->delete("/adjustments/{$adjustment->id}")
            ->assertRedirect("/adjustments/{$adjustment->id}")
            ->assertSessionHas('error');

        $this->assertEquals(2, $this->item->fresh()->stock);
        $this->assertDatabaseHas('stock_adjustments', ['id' => $adjustment->id]);
    }

    public function test_admin_tidak_boleh_menghapus_penyesuaian(): void
    {
        $adjustment = $this->adjust([
            ['item_id' => $this->item->id, 'adjustment_reason_id' => $this->damaged->id, 'quantity' => 1],
        ]);

        $this->actingAs($this->admin)->delete("/adjustments/{$adjustment->id}")->assertForbidden();
        $this->actingAs($this->admin)->get("/adjustments/{$adjustment->id}")->assertDontSee('Hapus data ini?');

        $this->assertEquals(9, $this->item->fresh()->stock);
    }
}
