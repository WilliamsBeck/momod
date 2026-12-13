<?php

namespace Tests\Feature;

use App\Models\AdjustmentReason;
use App\Models\Category;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockOpname;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Stock\StockTransactionFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Perbaikan temuan audit: nomor dokumen, tanggal pembelian, hak akses, user nonaktif, login
class AuditFixesTest extends TestCase
{
    use RefreshDatabase;

    private User $master;
    private User $admin;
    private Item $item;
    private Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-13 09:00:00'));

        $this->master = User::create(['name' => 'Master Toko', 'username' => 'master', 'password' => 'password', 'role' => 'master']);
        $this->admin = User::create(['name' => 'Admin Toko', 'username' => 'admin', 'password' => 'password', 'role' => 'admin']);

        $category = Category::create(['name' => 'Semen & Pasir']);
        $this->item = Item::create([
            'code' => 'BRG-0001', 'name' => 'Semen Portland 50 kg', 'category_id' => $category->id, 'unit' => 'sak',
            'stock' => 50, 'avg_cost' => 60000, 'buy_price' => 60000, 'sell_price' => 70000,
        ]);
        $this->supplier = Supplier::create(['name' => 'PT Semen Jaya', 'phone' => '0211234567']);
        $this->item->suppliers()->attach($this->supplier->id);
    }

    private function sell(): Sale
    {
        return StockTransactionFactory::make('sale', $this->master, [
            'lines' => [['item_id' => $this->item->id, 'quantity' => 1, 'price' => 70000]],
            'payment_method' => 'qris',
        ])->process();
    }

    private function buy(): Purchase
    {
        return StockTransactionFactory::make('purchase', $this->master, [
            'supplier_id' => $this->supplier->id,
            'lines' => [['item_id' => $this->item->id, 'quantity' => 5, 'price' => 60000]],
        ])->process();
    }

    public function test_nomor_penjualan_yang_di_refund_tidak_dipakai_ulang(): void
    {
        $first = $this->sell();    // PJ-20261213-001
        $this->sell();             // PJ-20261213-002

        $this->actingAs($this->master)
            ->post(route('sales.refund', $first), ['password' => 'password', 'reason' => 'Salah input'])
            ->assertSessionHas('success');

        // Dulu: urutan dari count() = 2, jadi nomor 002 dipakai lagi dan bentrok (error 500)
        $this->actingAs($this->master)
            ->post(route('pos.store'), [
                'lines' => [['item_id' => $this->item->id, 'quantity' => 1]],
                'discount' => 0,
                'payment_method' => 'cash',
                'paid' => 100000,
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('sales', ['code' => 'PJ-20261213-003']);
    }

    public function test_nomor_pembelian_yang_dihapus_tidak_dipakai_ulang(): void
    {
        $first = $this->buy();     // PB-20261213-001
        $this->buy();              // PB-20261213-002

        $this->actingAs($this->master)->delete(route('purchases.destroy', $first))->assertSessionHas('success');

        $this->actingAs($this->master)
            ->post(route('purchases.store'), [
                'supplier_id' => $this->supplier->id,
                'purchase_date' => '2026-12-13',
                'lines' => [['item_id' => $this->item->id, 'quantity' => 2, 'price' => 60000]],
            ])
            ->assertSessionHasNoErrors();

        // 001 sudah dihapus tapi tetap tercatat di kartu stok, jadi nomor berikutnya 003
        $this->assertDatabaseHas('purchases', ['code' => 'PB-20261213-003']);
        $this->assertSame(2, Purchase::count());
    }

    public function test_pembelian_hari_ini_boleh_setelah_opname_final_hari_ini(): void
    {
        // Opname difinalisasi hari ini pukul 08.00, sekarang 09.00
        StockOpname::create([
            'code' => 'SO-20261213-001', 'user_id' => $this->master->id, 'status' => 'final',
            'finalized_by' => $this->master->id, 'finalized_at' => '2026-12-13 08:00:00',
        ]);

        $post = fn (string $date) => $this->actingAs($this->master)->post(route('purchases.store'), [
            'supplier_id' => $this->supplier->id,
            'purchase_date' => $date,
            'lines' => [['item_id' => $this->item->id, 'quantity' => 2, 'price' => 60000]],
        ]);

        $post('2026-12-12')->assertSessionHasErrors('purchase_date');
        $post('2026-12-13')->assertSessionHasNoErrors();

        // Tanggal dari form memakai jam simpan, jadi tercatat setelah opname
        $this->assertSame('2026-12-13 09:00:00', Purchase::first()->purchase_date->format('Y-m-d H:i:s'));
        $this->assertEquals(52, $this->item->fresh()->stock);
    }

    public function test_jumlah_pembelian_maksimal_dua_angka_desimal(): void
    {
        $this->actingAs($this->master)
            ->post(route('purchases.store'), [
                'supplier_id' => $this->supplier->id,
                'purchase_date' => '2026-12-13',
                'lines' => [['item_id' => $this->item->id, 'quantity' => 1.555, 'price' => 60000]],
            ])
            ->assertSessionHasErrors(['lines.0.quantity' => 'Jumlah maksimal 2 angka di belakang koma.']);
    }

    public function test_admin_tidak_melihat_hpp_di_detail_penyesuaian_dan_opname(): void
    {
        $reason = AdjustmentReason::create(['name' => 'Rusak', 'direction' => 'out', 'is_loss' => true]);
        $adjustment = StockTransactionFactory::make('adjustment', $this->master, [
            'note' => 'Pecah',
            'lines' => [['item_id' => $this->item->id, 'adjustment_reason_id' => $reason->id, 'quantity' => 1]],
        ])->process();

        $opname = StockOpname::create(['code' => 'SO-20261213-001', 'user_id' => $this->master->id, 'status' => 'draft']);
        $opname->items()->create(['item_id' => $this->item->id, 'system_qty' => 49, 'physical_qty' => 48]);
        StockTransactionFactory::make('opname', $this->master, ['stock_opname_id' => $opname->id])->process();

        $this->actingAs($this->admin)->get(route('adjustments.show', $adjustment))->assertOk()->assertDontSee('HPP')->assertSee('Rusak');
        $this->actingAs($this->admin)->get(route('opnames.show', $opname))->assertOk()->assertDontSee('HPP')->assertSee('Selisih');

        $this->actingAs($this->master)->get(route('adjustments.show', $adjustment))->assertSee('HPP');
        $this->actingAs($this->master)->get(route('opnames.show', $opname))->assertSee('HPP');
    }

    public function test_user_yang_dinonaktifkan_saat_login_langsung_keluar(): void
    {
        $this->actingAs($this->admin)->get('/dashboard')->assertOk();

        $this->admin->update(['is_active' => false]);

        $this->actingAs($this->admin)
            ->get('/dashboard')
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['username' => 'Akun Anda dinonaktifkan.']);
        $this->assertGuest();
    }

    public function test_halaman_coba_sudah_dihapus(): void
    {
        $this->actingAs($this->master)->get('/coba')->assertNotFound();
    }

    public function test_percobaan_login_keenam_dalam_semenit_ditolak(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->post('/login', ['username' => 'master', 'password' => 'salah'])
                ->assertSessionHasErrors(['username' => 'Username atau password salah, atau akun nonaktif.']);
        }

        // Percobaan ke-6 ditolak walaupun password benar
        $this->post('/login', ['username' => 'master', 'password' => 'password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['username' => 'Terlalu banyak percobaan login. Coba lagi dalam 1 menit.']);
        $this->assertGuest();
    }
}
