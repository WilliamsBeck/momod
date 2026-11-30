<?php

namespace Tests\Feature;

use App\Exceptions\InsufficientStockException;
use App\Models\Category;
use App\Models\Item;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Stock\SaleTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class SaleTransactionTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(): User
    {
        // role dan is_active tidak diisi: migration memberi default admin (karyawan) dan true.
        return User::create([
            'name' => 'Kasir Test',
            'email' => 'kasir-' . uniqid() . '@example.test',
            'password' => 'password',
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
            'name' => 'Semen Test',
            'category_id' => $category->id,
            'unit' => 'sak',
            'stock' => 10,
            'min_stock' => 1,
            'buy_price' => 50000,
            'avg_cost' => 50000,
            'sell_price' => 65000,
        ], $attributes));
    }

    private function processSale(User $user, array $lines, float $discount, string $method, float $paid, ?string $reference = null): Sale
    {
        return (new SaleTransaction($user, $lines, $discount, $method, $paid, $reference))->process();
    }

    public function test_transaksi_cash_berhasil_dan_stok_berkurang(): void
    {
        $user = $this->createUser();
        $item = $this->createItem(['stock' => 10]);

        $sale = $this->processSale(
            $user,
            [['item_id' => $item->id, 'quantity' => 2, 'price' => 65000]],
            0,
            'cash',
            130000
        );

        $this->assertInstanceOf(Sale::class, $sale);
        $this->assertSame(8.0, (float) $item->fresh()->stock);

        $freshUser = $user->fresh();
        $this->assertSame('admin', $freshUser->role);
        $this->assertTrue($freshUser->is_active);
    }

    public function test_sale_dan_sale_item_tersimpan_dengan_benar(): void
    {
        $user = $this->createUser();
        $item = $this->createItem(['stock' => 10]);

        $sale = $this->processSale(
            $user,
            [['item_id' => $item->id, 'quantity' => 2, 'price' => 65000]],
            0,
            'cash',
            130000
        );

        $this->assertSame(1, Sale::count());
        $this->assertStringStartsWith('PJ-', $sale->code);
        $this->assertSame($user->id, $sale->user_id);
        $this->assertSame(130000.0, (float) $sale->subtotal);
        $this->assertSame(0.0, (float) $sale->discount);
        $this->assertSame(130000.0, (float) $sale->grand_total);
        $this->assertSame('cash', $sale->payment_method);
        $this->assertSame(130000.0, (float) $sale->paid_amount);
        $this->assertSame(0.0, (float) $sale->change_amount);
        $this->assertNull($sale->payment_reference);

        $this->assertSame(1, $sale->items()->count());

        $saleItem = $sale->items()->first();
        $this->assertSame($item->id, $saleItem->item_id);
        $this->assertSame(2.0, (float) $saleItem->quantity);
        $this->assertSame(65000.0, (float) $saleItem->price);
        $this->assertSame(50000.0, (float) $saleItem->cost_price);
        $this->assertSame(130000.0, (float) $saleItem->subtotal);
    }

    public function test_stock_movement_tercatat_dengan_tipe_sale_dan_qty_out(): void
    {
        $user = $this->createUser();
        $item = $this->createItem(['stock' => 10]);

        $sale = $this->processSale(
            $user,
            [['item_id' => $item->id, 'quantity' => 2, 'price' => 65000]],
            0,
            'cash',
            130000
        );

        $movement = StockMovement::first();

        $this->assertNotNull($movement);
        $this->assertSame('sale', $movement->type);
        $this->assertSame($sale->code, $movement->reference_code);
        $this->assertSame(0.0, (float) $movement->qty_in);
        $this->assertSame(2.0, (float) $movement->qty_out);
        $this->assertSame(10.0, (float) $movement->stock_before);
        $this->assertSame(8.0, (float) $movement->stock_after);
    }

    public function test_cost_price_menggunakan_avg_cost(): void
    {
        $user = $this->createUser();
        $item = $this->createItem([
            'stock' => 10,
            'avg_cost' => 45000,
            'sell_price' => 65000,
        ]);

        $sale = $this->processSale(
            $user,
            [['item_id' => $item->id, 'quantity' => 1, 'price' => 65000]],
            0,
            'cash',
            65000
        );

        $saleItem = $sale->items()->first();
        $movement = StockMovement::first();

        $this->assertSame(45000.0, (float) $saleItem->cost_price);
        $this->assertSame(45000.0, (float) $movement->cost_price);
    }

    public function test_cash_uang_pas_menghasilkan_kembalian_nol(): void
    {
        $user = $this->createUser();
        $item = $this->createItem(['stock' => 10]);

        $sale = $this->processSale(
            $user,
            [['item_id' => $item->id, 'quantity' => 2, 'price' => 65000]],
            0,
            'cash',
            130000
        );

        $this->assertSame(0.0, (float) $sale->change_amount);
    }

    public function test_cash_uang_lebih_menghasilkan_kembalian_yang_benar(): void
    {
        $user = $this->createUser();
        $item = $this->createItem(['stock' => 10]);

        $sale = $this->processSale(
            $user,
            [['item_id' => $item->id, 'quantity' => 2, 'price' => 65000]],
            0,
            'cash',
            150000
        );

        $this->assertSame(20000.0, (float) $sale->change_amount);
    }

    public function test_diskon_mengurangi_grand_total(): void
    {
        $user = $this->createUser();
        $item = $this->createItem(['stock' => 10]);

        $sale = $this->processSale(
            $user,
            [['item_id' => $item->id, 'quantity' => 2, 'price' => 65000]],
            5000,
            'cash',
            125000
        );

        $this->assertSame(130000.0, (float) $sale->subtotal);
        $this->assertSame(5000.0, (float) $sale->discount);
        $this->assertSame(125000.0, (float) $sale->grand_total);
    }

    public function test_qris_dengan_reference_valid_berhasil_dan_change_nol(): void
    {
        $user = $this->createUser();
        $item = $this->createItem(['stock' => 10]);

        $sale = $this->processSale(
            $user,
            [['item_id' => $item->id, 'quantity' => 2, 'price' => 65000]],
            0,
            'qris',
            0,
            'QRIS-2026-001'
        );

        $this->assertSame(130000.0, (float) $sale->grand_total);
        $this->assertSame(130000.0, (float) $sale->paid_amount);
        $this->assertSame(0.0, (float) $sale->change_amount);
        $this->assertSame('QRIS-2026-001', $sale->payment_reference);
    }

    public function test_cash_kurang_dari_grand_total_ditolak(): void
    {
        $user = $this->createUser();
        $item = $this->createItem(['stock' => 10]);

        try {
            $this->processSale(
                $user,
                [['item_id' => $item->id, 'quantity' => 2, 'price' => 65000]],
                0,
                'cash',
                129999
            );

            $this->fail('Pembayaran cash kurang seharusnya ditolak.');
        } catch (InvalidArgumentException $e) {
            $this->assertSame('Uang yang diterima kurang dari total.', $e->getMessage());
        }

        $this->assertSame(0, Sale::count());
        $this->assertSame(0, SaleItem::count());
        $this->assertSame(0, StockMovement::count());
        $this->assertSame(10.0, (float) $item->fresh()->stock);
    }

    public function test_non_cash_tanpa_reference_ditolak(): void
    {
        $user = $this->createUser();
        $item = $this->createItem(['stock' => 10]);

        try {
            $this->processSale(
                $user,
                [['item_id' => $item->id, 'quantity' => 2, 'price' => 65000]],
                0,
                'card',
                0,
                null
            );

            $this->fail('Pembayaran non-cash tanpa reference seharusnya ditolak.');
        } catch (InvalidArgumentException $e) {
            $this->assertSame('Nomor referensi pembayaran wajib diisi.', $e->getMessage());
        }

        $this->assertSame(0, Sale::count());
        $this->assertSame(0, SaleItem::count());
        $this->assertSame(0, StockMovement::count());
        $this->assertSame(10.0, (float) $item->fresh()->stock);
    }

    public function test_stok_tidak_cukup_melempar_insufficient_stock_exception(): void
    {
        $user = $this->createUser();
        $item = $this->createItem(['stock' => 1]);

        try {
            $this->processSale(
                $user,
                [['item_id' => $item->id, 'quantity' => 2, 'price' => 65000]],
                0,
                'cash',
                130000
            );

            $this->fail('Stok kurang seharusnya melempar InsufficientStockException.');
        } catch (InsufficientStockException $e) {
            $this->assertStringContainsString('Semen Test', $e->getMessage());
        }

        $this->assertSame(0, Sale::count());
        $this->assertSame(0, StockMovement::count());
        $this->assertSame(1.0, (float) $item->fresh()->stock);
    }

    public function test_diskon_melebihi_subtotal_ditolak(): void
    {
        $user = $this->createUser();
        $item = $this->createItem(['stock' => 10]);

        try {
            $this->processSale(
                $user,
                [['item_id' => $item->id, 'quantity' => 2, 'price' => 65000]],
                130001,
                'cash',
                130001
            );

            $this->fail('Diskon melebihi subtotal seharusnya ditolak.');
        } catch (InvalidArgumentException $e) {
            $this->assertSame('Diskon tidak boleh melebihi subtotal.', $e->getMessage());
        }

        $this->assertSame(0, Sale::count());
        $this->assertSame(0, SaleItem::count());
        $this->assertSame(0, StockMovement::count());
        $this->assertSame(10.0, (float) $item->fresh()->stock);
    }

    public function test_transaksi_gagal_tidak_meninggalkan_data_penjualan_atau_perubahan_stok(): void
    {
        $user = $this->createUser();
        $itemCukup = $this->createItem(['stock' => 10]);
        $itemKurang = $this->createItem(['stock' => 1]);

        try {
            $this->processSale(
                $user,
                [
                    ['item_id' => $itemCukup->id, 'quantity' => 1, 'price' => 65000],
                    ['item_id' => $itemKurang->id, 'quantity' => 2, 'price' => 65000],
                ],
                0,
                'cash',
                195000
            );

            $this->fail('Transaksi dengan satu baris stok kurang seharusnya gagal.');
        } catch (InsufficientStockException $e) {
            $this->assertStringContainsString('Semen Test', $e->getMessage());
        }

        $this->assertSame(0, Sale::count());
        $this->assertSame(0, SaleItem::count());
        $this->assertSame(0, StockMovement::count());
        $this->assertSame(10.0, (float) $itemCukup->fresh()->stock);
        $this->assertSame(1.0, (float) $itemKurang->fresh()->stock);
    }
}
