<?php

namespace Tests\Feature;

use App\Models\AdjustmentReason;
use App\Models\Category;
use App\Models\Item;
use App\Models\StockAdjustment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Menguji Laporan Kerugian: hanya alasan is_loss, filter tanggal penyesuaian,
// agregasi per alasan dan per barang, grand total, serta unduhan PDF.
class LossReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-05-15 10:00:00'));
    }

    private function createUser(string $role = 'master'): User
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

    private function createReason(string $name, bool $isLoss = true): AdjustmentReason
    {
        return AdjustmentReason::create([
            'name' => $name,
            'direction' => 'out',
            'is_loss' => $isLoss,
        ]);
    }

    // Membuat satu dokumen penyesuaian stok beserta baris barangnya.
    private function createAdjustment(User $user, AdjustmentReason $reason, array $lines, $date = null): StockAdjustment
    {
        $adjustment = StockAdjustment::create([
            'code' => 'PY-' . strtoupper(uniqid()),
            'user_id' => $user->id,
            'adjustment_date' => $date ? Carbon::parse($date) : Carbon::now(),
            'note' => 'Penyesuaian uji',
        ]);

        foreach ($lines as $line) {
            $adjustment->items()->create([
                'item_id' => $line['item_id'],
                'adjustment_reason_id' => $reason->id,   // alasan ada di setiap baris
                'quantity' => $line['quantity'],
                'cost_price' => $line['cost_price'],
            ]);
        }

        return $adjustment;
    }

    public function test_master_dapat_membuka_laporan_kerugian(): void
    {
        $master = $this->createUser('master');

        $response = $this->actingAs($master)->get('/reports/losses');

        $response->assertOk();
        $response->assertSee('Laporan Kerugian');
        $response->assertSee('Kerugian per alasan');
        $response->assertSee('Kerugian per barang');
        $response->assertSee('Grand total kerugian');
        $response->assertSee('Unduh PDF');
    }

    public function test_guest_diarahkan_ke_halaman_login(): void
    {
        $this->get('/reports/losses')->assertRedirect('/login');
    }

    public function test_admin_tidak_boleh_membuka_laporan(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)->get('/reports/losses')->assertForbidden();
    }

    public function test_hanya_alasan_bertanda_is_loss_yang_dihitung(): void
    {
        $master = $this->createUser();
        $item = $this->createItem();

        $loss = $this->createReason('Rusak', true);
        $notLoss = $this->createReason('Retur ke supplier', false);

        $this->createAdjustment($master, $loss, [['item_id' => $item->id, 'quantity' => 3, 'cost_price' => 5000]]);
        $this->createAdjustment($master, $notLoss, [['item_id' => $item->id, 'quantity' => 10, 'cost_price' => 5000]]);

        $response = $this->actingAs($master)->get('/reports/losses');

        $this->assertSame(15000.0, $response->viewData('grandTotal'));
        $this->assertCount(1, $response->viewData('reasons'));
    }

    public function test_jumlah_kejadian_menghitung_dokumen_unik_per_alasan(): void
    {
        $master = $this->createUser();
        $itemA = $this->createItem();
        $itemB = $this->createItem();
        $reason = $this->createReason('Rusak', true);

        // Dokumen pertama berisi dua baris barang: tetap dihitung satu kejadian.
        $this->createAdjustment($master, $reason, [
            ['item_id' => $itemA->id, 'quantity' => 2, 'cost_price' => 5000],
            ['item_id' => $itemB->id, 'quantity' => 1, 'cost_price' => 10000],
        ]);
        // Dokumen kedua: kejadian kedua.
        $this->createAdjustment($master, $reason, [
            ['item_id' => $itemA->id, 'quantity' => 3, 'cost_price' => 5000],
        ]);

        $reasons = $this->actingAs($master)->get('/reports/losses')->viewData('reasons');

        $this->assertCount(1, $reasons);
        $this->assertSame(2, $reasons->first()['incidents']);
        $this->assertSame(35000.0, $reasons->first()['value']);
    }

    public function test_per_barang_menggabungkan_beberapa_dokumen(): void
    {
        $master = $this->createUser();
        $item = $this->createItem();
        $reason = $this->createReason('Hilang', true);

        $this->createAdjustment($master, $reason, [['item_id' => $item->id, 'quantity' => 2, 'cost_price' => 5000]]);
        $this->createAdjustment($master, $reason, [['item_id' => $item->id, 'quantity' => 3, 'cost_price' => 5000]]);

        $response = $this->actingAs($master)->get('/reports/losses');
        $items = $response->viewData('items');

        $this->assertCount(1, $items);
        $this->assertSame(5.0, $items->first()['quantity']);
        $this->assertSame(25000.0, $items->first()['value']);
    }

    public function test_grand_total_sama_dengan_total_per_alasan_dan_per_barang(): void
    {
        $master = $this->createUser();
        $itemA = $this->createItem();
        $itemB = $this->createItem();

        $rusak = $this->createReason('Rusak', true);
        $hilang = $this->createReason('Hilang', true);

        $this->createAdjustment($master, $rusak, [['item_id' => $itemA->id, 'quantity' => 2, 'cost_price' => 5000]]);
        $this->createAdjustment($master, $hilang, [['item_id' => $itemB->id, 'quantity' => 1, 'cost_price' => 12000]]);

        $response = $this->actingAs($master)->get('/reports/losses');

        $grandTotal = $response->viewData('grandTotal');

        $this->assertSame(22000.0, $grandTotal);
        $this->assertSame($grandTotal, $response->viewData('items')->sum('value'));
        $this->assertSame($grandTotal, $response->viewData('reasons')->sum('value'));
    }

    public function test_filter_memakai_tanggal_penyesuaian_bukan_created_at(): void
    {
        $master = $this->createUser();
        $itemLama = $this->createItem();
        $itemBaru = $this->createItem();
        $reason = $this->createReason('Rusak', true);

        // Tanggal penyesuaian bulan lalu, baris dibuat sekarang: tidak boleh ikut.
        $this->createAdjustment(
            $master,
            $reason,
            [['item_id' => $itemLama->id, 'quantity' => 1, 'cost_price' => 5000]],
            Carbon::parse('2026-04-20 09:00:00')
        );

        // Tanggal penyesuaian hari ini, tapi created_at diubah ke bulan lalu: tetap ikut.
        $baru = $this->createAdjustment(
            $master,
            $reason,
            [['item_id' => $itemBaru->id, 'quantity' => 2, 'cost_price' => 7000]],
            Carbon::parse('2026-05-15 09:00:00')
        );
        StockAdjustment::whereKey($baru->id)->update(['created_at' => Carbon::parse('2026-04-01 09:00:00')]);

        $response = $this->actingAs($master)->get('/reports/losses');

        $this->assertSame(14000.0, $response->viewData('grandTotal'));
        $this->assertSame([$itemBaru->code], $response->viewData('items')->pluck('code')->all());
    }

    public function test_filter_tanggal_kustom_termasuk_penyesuaian_jam_terakhir(): void
    {
        $master = $this->createUser();
        $item = $this->createItem();
        $reason = $this->createReason('Rusak', true);

        $this->createAdjustment(
            $master,
            $reason,
            [['item_id' => $item->id, 'quantity' => 1, 'cost_price' => 5000]],
            Carbon::parse('2026-05-10 23:30:00')
        );
        $this->createAdjustment(
            $master,
            $reason,
            [['item_id' => $item->id, 'quantity' => 4, 'cost_price' => 5000]],
            Carbon::parse('2026-05-11 00:30:00')
        );

        $response = $this->actingAs($master)->get('/reports/losses?date_from=2026-05-10&date_to=2026-05-10');

        $this->assertSame(5000.0, $response->viewData('grandTotal'));
    }

    public function test_validasi_rentang_tanggal(): void
    {
        $master = $this->createUser();

        $this->actingAs($master)
            ->from('/reports/losses')
            ->get('/reports/losses?date_from=2026-05-10&date_to=2026-05-01')
            ->assertSessionHasErrors('date_to');

        $this->actingAs($master)
            ->from('/reports/losses')
            ->get('/reports/losses?date_to=bukan-tanggal')
            ->assertSessionHasErrors('date_to');
    }

    public function test_data_kosong_tetap_tampil_dengan_total_nol(): void
    {
        $master = $this->createUser();

        $response = $this->actingAs($master)->get('/reports/losses');

        $response->assertOk();
        $response->assertSee('Tidak ada kerugian pada periode ini.');
        $this->assertSame(0.0, $response->viewData('grandTotal'));
    }

    public function test_unduh_pdf(): void
    {
        $master = $this->createUser();
        $item = $this->createItem();
        $reason = $this->createReason('Rusak', true);

        $this->createAdjustment($master, $reason, [['item_id' => $item->id, 'quantity' => 3, 'cost_price' => 5000]]);

        $response = $this->actingAs($master)->get('/reports/losses?export=pdf');

        $response->assertOk();
        $response->assertDownload();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }
}
