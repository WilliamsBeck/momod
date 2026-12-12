<?php

namespace Database\Seeders;

use App\Models\AdjustmentReason;
use App\Models\Category;
use App\Models\Item;
use App\Models\StockOpname;
use App\Models\User;
use App\Services\Stock\StockTransactionFactory;
use App\Support\CodeGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

// Data transaksi contoh selama 30 hari terakhir, supaya laporan, kartu stok, dan dashboard punya isi.
//
// Aturan penting:
// - Semua transaksi lewat kelas transaksi asli (StockTransactionFactory::make()->process()),
//   jadi stok, HPP, dan kartu stok terhitung persis seperti dari aplikasi.
// - Transaksi dibuat berurutan dari yang paling lama, supaya saldo kartu stok benar.
// - Carbon::setTestNow(tanggal) = "anggap sekarang adalah tanggal itu". Karena kelas transaksi
//   memakai now(), kode dokumen (PB-/PJ-/PY-/SO-), tanggal dokumen, dan created_at kartu stok
//   otomatis memakai tanggal simulasi. Di akhir, waktu dikembalikan normal.
// - mt_srand(2026) membuat angka acaknya selalu sama, jadi data semua anggota tim sama.
class DummyTransactionSeeder extends Seeder
{
    private Carbon $today;
    private User $master;   // pencatat pembelian dan opname
    private User $admin;    // pencatat penjualan dan penyesuaian

    public function run(): void
    {
        mt_srand(2026);

        $this->today = Carbon::today();
        $this->master = User::where('username', 'master')->firstOrFail();
        $this->admin = User::where('username', 'admin')->firstOrFail();

        // 30 hari lalu: isi stok semua barang
        $this->purchaseAllItems();

        // 29 hari lalu sampai kemarin: penjualan harian, ditambah pembelian ulang, penyesuaian, dan opname di hari tertentu.
        // Riwayat hampir 30 hari ini dipakai juga oleh stok minimum otomatis (referensi 7, 15, atau 30 hari).
        for ($daysAgo = 29; $daysAgo >= 1; $daysAgo--) {
            if ($daysAgo === 15) {
                $this->restockLowItems($daysAgo);
            }

            $this->dailySales($daysAgo);

            if ($daysAgo === 10) {
                $this->adjustment($daysAgo, ['Rusak', 'Rusak'], 'Sobek atau pecah saat bongkar muat');
            }
            if ($daysAgo === 7) {
                $this->opname($daysAgo, 'Cat & Pelapis');
            }
            if ($daysAgo === 4) {
                $this->adjustment($daysAgo, ['Hilang', 'Rusak'], 'Hasil cek gudang mingguan');
            }
        }

        // Kemarin malam: penjualan besar yang membuat beberapa barang menipis
        $this->makeSomeItemsLow(1);

        Carbon::setTestNow();   // kembalikan waktu normal
    }

    // Pindahkan "waktu sekarang" ke tanggal simulasi
    private function at(int $daysAgo, string $time): void
    {
        Carbon::setTestNow($this->today->copy()->subDays($daysAgo)->setTimeFromTimeString($time));
    }

    // Satu pembelian per supplier. Setiap barang dibeli dari supplier pertamanya, 20 s.d. 100 satuan.
    private function purchaseAllItems(): void
    {
        $groups = Item::with('suppliers')->orderBy('id')->get()
            ->groupBy(fn ($item) => $item->suppliers->first()->id);

        $hour = 8;
        foreach ($groups as $supplierId => $items) {
            $this->at(30, sprintf('%02d:00', $hour++));

            $lines = $items->map(fn ($item) => [
                'item_id' => $item->id,
                'quantity' => mt_rand(20, 100),
                'price' => $item->buy_price,
            ])->values()->all();

            StockTransactionFactory::make('purchase', $this->master, [
                'supplier_id' => $supplierId,
                'lines' => $lines,
                'supplier_invoice' => 'INV-' . mt_rand(10000, 99999),
                'note' => 'Stok awal',
            ])->process();
        }
    }

    // Pembelian ulang di pertengahan bulan: barang yang stoknya menipis atau habis dibeli lagi.
    // Notifikasi stok menipis barang-barang itu otomatis ditandai dibaca (stok aman lagi).
    private function restockLowItems(int $daysAgo): void
    {
        $groups = Item::with('suppliers')->whereColumn('stock', '<=', 'min_stock')->orderBy('id')->get()
            ->groupBy(fn ($item) => $item->suppliers->first()->id);

        $hour = 8;
        foreach ($groups as $supplierId => $items) {
            $this->at($daysAgo, sprintf('%02d:00', $hour++));

            $lines = $items->map(fn ($item) => [
                'item_id' => $item->id,
                'quantity' => (int) $item->min_stock + mt_rand(20, 60),   // cukup sampai di atas stok minimum
                'price' => $item->buy_price,
            ])->values()->all();

            StockTransactionFactory::make('purchase', $this->master, [
                'supplier_id' => $supplierId,
                'lines' => $lines,
                'supplier_invoice' => 'INV-' . mt_rand(10000, 99999),
                'note' => 'Pembelian ulang barang menipis',
            ])->process();
        }
    }

    // 3 s.d. 8 penjualan per hari, masing-masing 1 s.d. 4 barang dengan jumlah kecil.
    // Seminggu terakhir lebih ramai (6 s.d. 10 penjualan), supaya referensi 7 hari dan 30 hari memberi hasil berbeda.
    private function dailySales(int $daysAgo): void
    {
        $count = $daysAgo <= 7 ? mt_rand(6, 10) : mt_rand(3, 8);
        $minutes = 8 * 60;   // mulai jam 08.00

        for ($i = 0; $i < $count; $i++) {
            $minutes += mt_rand(30, 70);
            $this->at($daysAgo, sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60));

            // Hanya barang yang stoknya masih cukup
            $available = Item::where('stock', '>=', 3)->get()->shuffle()->take(mt_rand(1, 4));
            if ($available->isEmpty()) {
                return;
            }

            $lines = $available->map(fn ($item) => [
                'item_id' => $item->id,
                'quantity' => mt_rand(1, 3),
                'price' => $item->sell_price,
            ])->values()->all();

            $this->sell($lines);
        }
    }

    // Satu penjualan dengan metode bayar acak
    private function sell(array $lines): void
    {
        $total = array_sum(array_map(fn ($line) => $line['quantity'] * $line['price'], $lines));
        $method = ['cash', 'qris', 'card'][mt_rand(0, 2)];

        $paid = 0;
        $reference = null;
        if ($method === 'cash') {
            // Dibayar pas, atau dibulatkan ke atas ke kelipatan Rp 10.000
            $paid = mt_rand(0, 1) ? $total : ceil($total / 10000) * 10000;
        } else {
            $reference = ($method === 'qris' ? 'QRIS-' : 'EDC-') . mt_rand(100000, 999999);
        }

        StockTransactionFactory::make('sale', $this->admin, [
            'lines' => $lines,
            'discount' => 0,
            'payment_method' => $method,
            'paid_amount' => $paid,
            'payment_reference' => $reference,
        ])->process();
    }

    // Satu dokumen penyesuaian. Setiap alasan di $reasonNames jadi satu baris untuk barang acak yang berbeda,
    // misalnya ['Hilang', 'Rusak'] = barang A hilang dan barang B rusak, masing-masing 1 atau 2 satuan.
    private function adjustment(int $daysAgo, array $reasonNames, string $note): void
    {
        $this->at($daysAgo, '18:00');

        $items = Item::where('stock', '>=', 5)->get()->shuffle()->take(count($reasonNames))->values();

        $lines = [];
        foreach ($reasonNames as $index => $reasonName) {
            $lines[] = [
                'item_id' => $items[$index]->id,
                'adjustment_reason_id' => AdjustmentReason::where('name', $reasonName)->firstOrFail()->id,
                'quantity' => mt_rand(1, 2),
            ];
        }

        StockTransactionFactory::make('adjustment', $this->admin, [
            'note' => $note,
            'lines' => $lines,
        ])->process();
    }

    // Stock opname satu kategori: dua barang berselisih sedikit, lalu difinalisasi master
    private function opname(int $daysAgo, string $categoryName): void
    {
        $category = Category::where('name', $categoryName)->firstOrFail();

        // Draft dibuat seperti di OpnameController@store, jumlah fisik langsung diisi
        $this->at($daysAgo, '19:00');
        $draft = StockOpname::create([
            'code' => CodeGenerator::next('SO', StockOpname::class),
            'user_id' => $this->master->id,
            'category_id' => $category->id,
            'status' => 'draft',
            'note' => 'Opname rutin bulanan',
        ]);

        $items = Item::where('category_id', $category->id)->orderBy('name')->get();
        $differences = [-1, 1];   // satu barang kurang 1, satu barang lebih 1
        foreach ($items as $index => $item) {
            $physical = $item->stock;
            if (isset($differences[$index]) && $item->stock >= 2) {
                $physical = $item->stock + $differences[$index];
            }

            $draft->items()->create([
                'item_id' => $item->id,
                'system_qty' => $item->stock,
                'physical_qty' => $physical,
            ]);
        }

        // Finalisasi setengah jam kemudian, tanpa transaksi lain di antaranya (aturan BR-16)
        $this->at($daysAgo, '19:30');
        StockTransactionFactory::make('opname', $this->master, ['stock_opname_id' => $draft->id])->process();
    }

    // Satu penjualan besar yang membuat 5 barang turun ke bawah stok minimum
    private function makeSomeItemsLow(int $daysAgo): void
    {
        $this->at($daysAgo, '20:00');

        $items = Item::whereColumn('stock', '>', 'min_stock')
            ->where('min_stock', '>=', 2)
            ->get()->shuffle()->take(5);

        $lines = $items->map(function ($item) {
            $target = mt_rand(1, (int) floor($item->min_stock));   // sisa stok, di bawah atau sama dengan minimum

            return [
                'item_id' => $item->id,
                'quantity' => $item->stock - $target,
                'price' => $item->sell_price,
            ];
        })->values()->all();

        $this->sell($lines);
    }
}
