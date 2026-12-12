<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Supplier;
use App\Models\User;
use App\Notifications\LowStockNotification;
use App\Services\Stock\StockTransactionFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Tests\TestCase;

class LowStockNotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $master;
    private User $admin;
    private User $inactive;
    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->master = User::factory()->create(['role' => 'master']);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->inactive = User::factory()->create(['role' => 'admin', 'is_active' => false]);

        $category = Category::create(['name' => 'Semen & Pasir']);
        $this->item = Item::create([
            'code' => 'BRG-0001', 'name' => 'Semen Gresik 50kg', 'category_id' => $category->id, 'unit' => 'sak',
            'stock' => 20, 'min_stock' => 10, 'buy_price' => 60000, 'avg_cost' => 60000, 'sell_price' => 65000,
        ]);
    }

    private function sell(float $quantity): void
    {
        StockTransactionFactory::make('sale', $this->master, [
            'lines' => [['item_id' => $this->item->id, 'quantity' => $quantity, 'price' => 65000]],
            'payment_method' => 'cash',
            'paid_amount' => 10000000,
        ])->process();
    }

    private function buy(float $quantity): void
    {
        $supplier = Supplier::firstOrCreate(['name' => 'PT Semen Jaya'], ['phone' => '0211234567']);

        StockTransactionFactory::make('purchase', $this->master, [
            'supplier_id' => $supplier->id,
            'lines' => [['item_id' => $this->item->id, 'quantity' => $quantity, 'price' => 60000]],
        ])->process();
    }

    private function unreadFor(User $user)
    {
        return $user->fresh()->unreadNotifications()->get();
    }

    public function test_penjualan_sampai_menipis_mengirim_notifikasi_ke_user_aktif(): void
    {
        $this->sell(17);   // stok 20 -> 3, minimum 10

        foreach ([$this->master, $this->admin] as $user) {
            $notifications = $this->unreadFor($user);
            $this->assertCount(1, $notifications);
            $this->assertSame(LowStockNotification::class, $notifications[0]->type);
            $this->assertSame('menipis', $notifications[0]->data['level']);
            $this->assertSame($this->item->id, $notifications[0]->data['item_id']);
            $this->assertSame('Stok Semen Gresik 50kg menipis: sisa 3 sak (minimum 10)', $notifications[0]->data['message']);
        }

        // User nonaktif tidak dikirimi
        $this->assertCount(0, $this->unreadFor($this->inactive));
    }

    public function test_stok_masih_aman_tidak_ada_notifikasi(): void
    {
        $this->sell(5);   // stok 15, minimum 10

        $this->assertSame(0, DatabaseNotification::count());
    }

    public function test_penjualan_kedua_tidak_mengirim_notifikasi_lagi_selama_belum_dibaca(): void
    {
        $this->sell(12);   // stok 8, menipis
        $this->sell(2);    // stok 6, masih menipis

        $this->assertCount(1, $this->unreadFor($this->master));
        $this->assertSame(2, DatabaseNotification::count());   // satu untuk master, satu untuk admin

        // Setelah dibaca, penjualan berikutnya mengirim notifikasi baru lagi
        $this->master->unreadNotifications->markAsRead();
        $this->sell(1);
        $this->assertCount(1, $this->unreadFor($this->master));
        $this->assertCount(1, $this->unreadFor($this->admin));   // admin belum membaca, tetap satu
    }

    public function test_stok_habis_mengganti_notifikasi_menipis(): void
    {
        $this->sell(15);   // stok 5, menipis
        $this->sell(5);    // stok 0, habis

        $notifications = $this->unreadFor($this->master);
        $this->assertCount(1, $notifications);
        $this->assertSame('habis', $notifications[0]->data['level']);
        $this->assertSame('Stok Semen Gresik 50kg habis', $notifications[0]->data['message']);

        // Notifikasi menipis yang lama sudah ditandai dibaca
        $old = $this->master->notifications()->whereNotNull('read_at')->get();
        $this->assertCount(1, $old);
        $this->assertSame('menipis', $old[0]->data['level']);
    }

    public function test_pembelian_yang_membuat_stok_aman_menandai_notifikasi_dibaca(): void
    {
        $this->sell(17);   // stok 3, menipis
        $this->assertCount(1, $this->unreadFor($this->admin));

        $this->buy(30);    // stok 33, aman

        $this->assertCount(0, $this->unreadFor($this->master));
        $this->assertCount(0, $this->unreadFor($this->admin));
        $this->assertSame(2, DatabaseNotification::whereNotNull('read_at')->count());
    }

    public function test_mengubah_stok_minimum_di_atas_stok_mengirim_notifikasi(): void
    {
        // Stok 20, minimum diubah jadi 25 tanpa ada transaksi
        $this->actingAs($this->master)
            ->patch("/stocks/{$this->item->id}/min-stock", ['min_stock_mode' => 'manual', 'min_stock' => 25])
            ->assertSessionHas('success');

        $notifications = $this->unreadFor($this->admin);
        $this->assertCount(1, $notifications);
        $this->assertSame('menipis', $notifications[0]->data['level']);

        // Minimum diturunkan lagi: stok aman, notifikasi ditandai dibaca
        $this->actingAs($this->master)
            ->patch("/stocks/{$this->item->id}/min-stock", ['min_stock_mode' => 'manual', 'min_stock' => 5]);
        $this->assertCount(0, $this->unreadFor($this->admin));
    }

    public function test_json_unread_hanya_berisi_notifikasi_milik_user_login(): void
    {
        $this->sell(17);

        // Notifikasi master dibaca, notifikasi admin belum
        $this->master->unreadNotifications->markAsRead();

        $this->actingAs($this->master)
            ->getJson('/notifications/unread')
            ->assertOk()
            ->assertJson(['count' => 0, 'items' => []]);

        $adminNotification = $this->admin->notifications()->first();

        $this->actingAs($this->admin)
            ->getJson('/notifications/unread')
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.id', $adminNotification->id)
            ->assertJsonPath('items.0.level', 'menipis')
            ->assertJsonPath('items.0.item_id', $this->item->id)
            ->assertJsonPath('items.0.message', 'Stok Semen Gresik 50kg menipis: sisa 3 sak (minimum 10)');
    }

    public function test_klik_notifikasi_menandai_dibaca_dan_membuka_kartu_stok(): void
    {
        $this->sell(17);
        $notification = $this->admin->notifications()->first();

        $this->actingAs($this->admin)
            ->post("/notifications/{$notification->id}/read")
            ->assertRedirect(route('stock-cards.index', ['item_id' => $this->item->id]));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_user_tidak_bisa_menandai_notifikasi_milik_user_lain(): void
    {
        $this->sell(17);
        $masterNotification = $this->master->notifications()->first();

        $this->actingAs($this->admin)
            ->post("/notifications/{$masterNotification->id}/read")
            ->assertNotFound();

        $this->assertNull($masterNotification->fresh()->read_at);
    }

    public function test_tandai_semua_dibaca_hanya_milik_sendiri(): void
    {
        $this->sell(17);

        $this->actingAs($this->admin)
            ->from('/notifications')
            ->post('/notifications/read-all')
            ->assertRedirect('/notifications')
            ->assertSessionHas('success', 'Semua notifikasi ditandai sudah dibaca.');

        $this->assertCount(0, $this->unreadFor($this->admin));
        $this->assertCount(1, $this->unreadFor($this->master));
    }

    public function test_halaman_notifikasi_dan_lonceng_di_topbar(): void
    {
        $this->sell(17);

        $this->actingAs($this->admin)
            ->get('/notifications')
            ->assertOk()
            ->assertSee('Stok Semen Gresik 50kg menipis: sisa 3 sak (minimum 10)')
            ->assertSee('Belum dibaca (1)')
            ->assertSee('id="notif-bell"', false)
            ->assertSee('id="notif-count"', false);

        // Filter belum dibaca setelah semua dibaca: kosong
        $this->admin->unreadNotifications->markAsRead();
        $this->actingAs($this->admin)
            ->get('/notifications?filter=unread')
            ->assertOk()
            ->assertSee('Tidak ada notifikasi yang belum dibaca.');
    }

    public function test_transaksi_gagal_tidak_meninggalkan_notifikasi(): void
    {
        // Baris pertama membuat stok menipis, baris kedua gagal karena stoknya kurang: semua dibatalkan
        $other = Item::create([
            'code' => 'BRG-0002', 'name' => 'Pasir', 'category_id' => $this->item->category_id, 'unit' => 'm3',
            'stock' => 1, 'min_stock' => 0, 'buy_price' => 1, 'avg_cost' => 1, 'sell_price' => 1,
        ]);

        try {
            StockTransactionFactory::make('sale', $this->master, [
                'lines' => [
                    ['item_id' => $this->item->id, 'quantity' => 17, 'price' => 65000],
                    ['item_id' => $other->id, 'quantity' => 5, 'price' => 1],
                ],
                'payment_method' => 'cash',
                'paid_amount' => 10000000,
            ])->process();
            $this->fail('Transaksi seharusnya gagal.');
        } catch (\App\Exceptions\InsufficientStockException) {
            // diharapkan
        }

        $this->assertEquals(20, $this->item->fresh()->stock);
        $this->assertSame(0, DatabaseNotification::count());
    }
}
