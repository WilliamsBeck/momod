# Lapisan OOP inti MOMOD

Salinan Panduan Teknis bagian 4. Kode kelas inti harus mengikuti file ini.

# 4. Lapisan OOP inti

Ini bagian yang paling dinilai dosen (30%). Semua konsep OOP wajib ada di kelas buatan sendiri berikut, dan kodenya sengaja dibuat sederhana. Kode di bawah adalah kerangka acuan: boleh disesuaikan, asal alurnya sama.

Karena tiap modul punya tabel sendiri, nama kelas transaksi diberi akhiran Transaction supaya tidak bentrok dengan nama model. Contoh: kelas PurchaseTransaction menyimpan data ke model Purchase.

| Konsep OOP | Dipakai di |
|---|---|
| Interface | StockTransactionInterface, ExporterInterface, PaymentMethodInterface |
| Abstract class | AbstractStockTransaction |
| Inheritance | PurchaseTransaction, SaleTransaction, AdjustmentTransaction, OpnameTransaction extends AbstractStockTransaction |
| Polymorphism (overriding) | Tiap turunan punya createHeader(), createLine(), dan apply() sendiri; CashPayment dan NonCashPayment punya change() berbeda; PdfExporter dan ExcelExporter punya download() berbeda |
| Encapsulation | Properti private di AbstractStockTransaction, diakses lewat getter protected |
| Constructor | Semua kelas transaksi menerima user, daftar barang, dan catatan lewat constructor |
| Static method | CodeGenerator::next(), HppCalculator::newAverage(), HppCalculator::reverseAverage(), StockReversal::run(), PeriodLock::ensureOpen(), StockMovement::record(), StockTransactionFactory::make(), PaymentFactory::make() |
| Exception | InsufficientStockException, InvalidOpnameException, ditangkap dengan try-catch di controller |
| Namespace | App\Contracts, App\Services\Stock, App\Services\Payment, App\Support, App\Exceptions |

## 4.1 Interface dan abstract class (Lead)

```php
namespace App\Contracts;

use Illuminate\Database\Eloquent\Model;

interface StockTransactionInterface
{
    public function process(): Model;
}
```

```php
namespace App\Services\Stock;

abstract class AbstractStockTransaction implements StockTransactionInterface
{
    private User $user;
    private array $lines;   // [['item_id' => 1, 'quantity' => 10, 'price' => 65000], ...]
    private ?string $note;

    public function __construct(User $user, array $lines, ?string $note = null)
    {
        $this->user  = $user;
        $this->lines = $lines;
        $this->note  = $note;
    }

    // Alur simpan yang sama untuk semua modul
    public function process(): Model
    {
        $this->validate();

        return DB::transaction(function () {
            $document = $this->createHeader();          // tiap modul menyimpan ke tabelnya sendiri

            foreach ($this->lines as $line) {
                $item   = Item::findOrFail($line['item_id']);
                $before = $item->stock;

                $this->apply($item, $line);              // cara mengubah stok berbeda di tiap modul
                $item->save();

                $this->createLine($document, $item, $line);
                StockMovement::record($item, $this->user, $this->type(), $document->code, $before);
                LowStockNotifier::check($item);
            }

            $this->afterLines($document);
            return $document;
        });
    }

    abstract protected function type(): string;
    abstract protected function createHeader(): Model;
    abstract protected function createLine(Model $document, Item $item, array $line): void;
    abstract protected function apply(Item $item, array $line): void;

    protected function validate(): void
    {
        if (count($this->lines) === 0) {
            throw new InvalidArgumentException('Minimal harus ada 1 barang.');
        }
    }

    // Hook opsional, misalnya untuk menghitung total dokumen
    protected function afterLines(Model $document): void
    {
    }

    protected function getLines(): array   { return $this->lines; }
    protected function getUser(): User     { return $this->user; }
    protected function getNote(): ?string  { return $this->note; }
}
```

Method static di model StockMovement (dibuat Lead):

```php
public static function record(Item $item, User $user, string $type, string $code, float $before): void
{
    static::create([
        'item_id'        => $item->id,
        'user_id'        => $user->id,
        'type'           => $type,
        'reference_code' => $code,
        'qty_in'         => max($item->stock - $before, 0),
        'qty_out'        => max($before - $item->stock, 0),
        'stock_before'   => $before,
        'stock_after'    => $item->stock,
        'cost_price'     => $item->avg_cost,
    ]);
}
```

Saat setup, Lead juga membuat LowStockNotifier kosong (public static function check(Item $item): void {}) supaya kode di atas sudah jalan. Isinya nanti dikerjakan Dev B.

## 4.2 Kelas turunan

PurchaseTransaction (Lead): menambah stok, memperbarui harga beli terakhir dan HPP.

```php
class PurchaseTransaction extends AbstractStockTransaction
{
    private int $supplierId;
    private ?string $supplierInvoice;   // nomor nota dari supplier, boleh kosong
    private ?string $purchaseDate;      // tanggal dari form, kosong = waktu sekarang

    public function __construct(User $user, array $lines, int $supplierId, ?string $note = null,
                                ?string $supplierInvoice = null, ?string $purchaseDate = null)
    {
        parent::__construct($user, $lines, $note);
        $this->supplierId      = $supplierId;
        $this->supplierInvoice = $supplierInvoice;
        $this->purchaseDate    = $purchaseDate;
    }

    protected function type(): string { return 'purchase'; }

    protected function createHeader(): Model
    {
        return Purchase::create([
            'code'          => CodeGenerator::next('PB', Purchase::class),
            'supplier_id'      => $this->supplierId,
            'user_id'          => $this->getUser()->id,
            'purchase_date'    => $this->purchaseDate ?? now(),
            'supplier_invoice' => $this->supplierInvoice,
            'total'            => 0,
            'note'             => $this->getNote(),
        ]);
    }

    protected function apply(Item $item, array $line): void
    {
        $item->avg_cost  = HppCalculator::newAverage($item->stock, $item->avg_cost, $line['quantity'], $line['price']);
        $item->buy_price = $line['price'];
        $item->stock    += $line['quantity'];
    }

    protected function createLine(Model $purchase, Item $item, array $line): void
    {
        $purchase->items()->create([
            'item_id'  => $item->id,
            'quantity' => $line['quantity'],
            'price'    => $line['price'],
            'subtotal' => $line['quantity'] * $line['price'],
        ]);
    }

    protected function afterLines(Model $purchase): void
    {
        $purchase->update(['total' => $purchase->items()->sum('subtotal')]);
    }
}
```

SaleTransaction (Dev A): dipanggil dari halaman POS. Mengurangi stok, menghitung diskon, grand total, dan kembalian.

```php
class SaleTransaction extends AbstractStockTransaction
{
    private float $discount;
    private string $method;          // cash, qris, card
    private float $paid;
    private ?string $reference;

    public function __construct(User $user, array $lines, float $discount, string $method, float $paid, ?string $reference = null)
    {
        parent::__construct($user, $lines);
        $this->discount  = $discount;
        $this->method    = $method;
        $this->paid      = $paid;
        $this->reference = $reference;
    }

    protected function type(): string { return 'sale'; }

    private function subtotal(): float
    {
        return collect($this->getLines())->sum(fn ($l) => $l['quantity'] * $l['price']);
    }

    protected function validate(): void
    {
        parent::validate();
        foreach ($this->getLines() as $line) {
            $item = Item::findOrFail($line['item_id']);
            if ($line['quantity'] > $item->stock) {
                throw new InsufficientStockException($item->name, $item->stock);
            }
        }
        $grandTotal = $this->subtotal() - $this->discount;
        if ($grandTotal < 0) {
            throw new InvalidArgumentException('Diskon tidak boleh melebihi subtotal.');
        }
        PaymentFactory::make($this->method)->validate($grandTotal, $this->paid, $this->reference);
    }

    protected function createHeader(): Model
    {
        $grandTotal = $this->subtotal() - $this->discount;
        $payment    = PaymentFactory::make($this->method);

        return Sale::create([
            'code'              => CodeGenerator::next('PJ', Sale::class),
            'user_id'           => $this->getUser()->id,
            'sale_date'         => now(),
            'subtotal'          => $this->subtotal(),
            'discount'          => $this->discount,
            'grand_total'       => $grandTotal,
            'payment_method'    => $this->method,
            'paid_amount'       => $this->method === 'cash' ? $this->paid : $grandTotal,
            'change_amount'     => $payment->change($grandTotal, $this->paid),
            'payment_reference' => $this->reference,
        ]);
    }

    protected function apply(Item $item, array $line): void
    {
        $item->stock -= $line['quantity'];
    }

    protected function createLine(Model $sale, Item $item, array $line): void
    {
        $sale->items()->create([
            'item_id'    => $item->id,
            'quantity'   => $line['quantity'],
            'price'      => $line['price'],
            'cost_price' => $item->avg_cost,
            'subtotal'   => $line['quantity'] * $line['price'],
        ]);
    }
}
```

AdjustmentTransaction (Dev B): alasan ada di setiap baris, bukan di dokumen. Satu dokumen bisa berisi beberapa alasan (misalnya Rusak dan Hilang). Arah setiap baris diambil dari alasannya, dan stok dicek berjalan per barang.

```php
class AdjustmentTransaction extends AbstractStockTransaction
{
    private ?string $evidencePath;
    private ?string $adjustmentDate;    // tanggal dari form (Y-m-d), kosong = waktu sekarang
    private array $reasons = [];        // alasan yang sudah diambil dari database, [id => AdjustmentReason]

    public function __construct(User $user, array $lines, ?string $note, ?string $evidencePath = null, ?string $adjustmentDate = null)
    {
        parent::__construct($user, $lines, $note);
        $this->evidencePath   = $evidencePath;
        $this->adjustmentDate = $adjustmentDate;
    }

    protected function type(): string { return 'adjustment'; }

    protected function validate(): void
    {
        parent::validate();
        if (empty($this->getNote())) {
            throw new InvalidArgumentException('Catatan penyesuaian wajib diisi.');
        }

        // Stok dihitung berjalan per barang, karena satu barang boleh muncul di beberapa baris
        // dengan alasan berbeda (misalnya Rusak 2 dan Hilang 1).
        $remaining = [];
        foreach ($this->getLines() as $line) {
            $item = Item::findOrFail($line['item_id']);
            $remaining[$item->id] ??= $item->stock;
            $remaining[$item->id] += $this->delta($line);

            if ($remaining[$item->id] < 0) {
                throw new InsufficientStockException($item->name, $item->stock);
            }
        }
    }

    protected function createHeader(): Model
    {
        // Tanggal dari form memakai jam saat disimpan, supaya urutannya tetap jelas
        $date = $this->adjustmentDate
            ? Carbon::parse($this->adjustmentDate)->setTimeFrom(now())
            : now();

        return StockAdjustment::create([
            'code'            => CodeGenerator::next('PY', StockAdjustment::class),
            'user_id'         => $this->getUser()->id,
            'adjustment_date' => $date,
            'note'            => $this->getNote(),
            'evidence_image'  => $this->evidencePath,
        ]);
    }

    protected function apply(Item $item, array $line): void
    {
        $item->stock += $this->delta($line);
    }

    protected function createLine(Model $adjustment, Item $item, array $line): void
    {
        $adjustment->items()->create([
            'item_id'              => $item->id,
            'adjustment_reason_id' => $line['adjustment_reason_id'],
            'quantity'             => $line['quantity'],
            'cost_price'           => $item->avg_cost,
        ]);
    }

    // Perubahan stok satu baris: plus kalau alasannya menambah, minus kalau mengurangi
    private function delta(array $line): float
    {
        $reason = $this->reason($line['adjustment_reason_id']);

        return $reason->direction === 'in' ? $line['quantity'] : -$line['quantity'];
    }

    // Ambil alasan sekali saja dari database, lalu simpan untuk baris berikutnya
    private function reason(int $id): AdjustmentReason
    {
        return $this->reasons[$id] ??= AdjustmentReason::findOrFail($id);
    }
}
```

OpnameTransaction (Lead): tidak membuat dokumen baru. Draft opname sudah ada (dibuat controller saat admin atau master mengisi jumlah fisik), kelas ini memfinalkannya. Finalisasi hanya untuk master. Perbedaannya cukup di createHeader(), createLine(), dan afterLines().

Total nilai di detail opname dan Laporan Hasil Opname dihitung oleh StockOpname::valueSummary(): nilai stok sistem (system_qty x HPP), nilai fisik (physical_qty x HPP), dan nilai selisih. Draft memakai avg_cost barang saat ini, yang final memakai cost_price yang tersimpan saat finalisasi.

```php
class OpnameTransaction extends AbstractStockTransaction
{
    private StockOpname $draft;

    public function __construct(User $master, StockOpname $draft)
    {
        $lines = $draft->items->map(fn ($row) => [
            'item_id'      => $row->item_id,
            'system_qty'   => $row->system_qty,
            'physical_qty' => $row->physical_qty,
        ])->all();

        parent::__construct($master, $lines, $draft->note);
        $this->draft = $draft;
    }

    protected function type(): string { return 'opname'; }

    protected function validate(): void
    {
        parent::validate();
        if ($this->draft->status === 'final') {
            throw new InvalidOpnameException('Opname ini sudah final dan tidak bisa diubah.');
        }
        foreach ($this->getLines() as $line) {
            if ($line['physical_qty'] === null) {
                throw new InvalidOpnameException('Masih ada barang yang jumlah fisiknya belum diisi.');
            }
        }
        // BR-16: tolak jika ada perubahan stok lain setelah draft dibuat
        $adaPerubahan = StockMovement::whereIn('item_id', array_column($this->getLines(), 'item_id'))
            ->where('created_at', '>', $this->draft->created_at)
            ->exists();
        if ($adaPerubahan) {
            throw new InvalidOpnameException('Ada transaksi baru setelah opname dibuat. Hitung ulang barangnya.');
        }
    }

    protected function createHeader(): Model
    {
        return $this->draft;   // dokumennya sudah ada
    }

    protected function apply(Item $item, array $line): void
    {
        $item->stock = $line['physical_qty'];
    }

    protected function createLine(Model $opname, Item $item, array $line): void
    {
        $opname->items()->where('item_id', $item->id)->update([
            'difference' => $line['physical_qty'] - $line['system_qty'],
            'cost_price' => $item->avg_cost,
        ]);
    }

    protected function afterLines(Model $opname): void
    {
        $opname->update([
            'status'       => 'final',
            'finalized_by' => $this->getUser()->id,
            'finalized_at' => now(),
        ]);
    }
}
```

## 4.3 Kelas pendukung

Pembayaran (Dev A): contoh polymorphism yang sederhana. Cash punya kembalian, QRIS dan kartu tidak.

```php
interface PaymentMethodInterface
{
    public function validate(float $grandTotal, float $paid, ?string $reference): void;
    public function change(float $grandTotal, float $paid): float;
}

class CashPayment implements PaymentMethodInterface
{
    public function validate(float $grandTotal, float $paid, ?string $reference): void
    {
        if ($paid < $grandTotal) {
            throw new InvalidArgumentException('Uang yang diterima kurang dari total.');
        }
    }

    public function change(float $grandTotal, float $paid): float
    {
        return $paid - $grandTotal;
    }
}

class NonCashPayment implements PaymentMethodInterface   // QRIS dan kartu, nomor referensi tidak wajib
{
    public function validate(float $grandTotal, float $paid, ?string $reference): void
    {
        // Tidak ada syarat tambahan: dianggap dibayar pas
    }

    public function change(float $grandTotal, float $paid): float
    {
        return 0;
    }
}

class PaymentFactory
{
    public static function make(string $method): PaymentMethodInterface
    {
        return match ($method) {
            'cash'         => new CashPayment(),
            'qris', 'card' => new NonCashPayment(),
            default        => throw new InvalidArgumentException("Metode pembayaran tidak dikenal: {$method}"),
        };
    }
}
```

Factory transaksi, kode dokumen, HPP, dan exception (Lead):

```php
class StockTransactionFactory
{
    public static function make(string $type, User $user, array $data): StockTransactionInterface
    {
        return match ($type) {
            'purchase'   => new PurchaseTransaction($user, $data['lines'], $data['supplier_id'], $data['note'] ?? null,
                                $data['supplier_invoice'] ?? null, $data['purchase_date'] ?? null),
            'sale'       => new SaleTransaction($user, $data['lines'], $data['discount'] ?? 0,
                                $data['payment_method'], $data['paid_amount'] ?? 0, $data['payment_reference'] ?? null),
            'adjustment' => new AdjustmentTransaction($user, $data['lines'], $data['note'] ?? null,
                                $data['evidence_image'] ?? null, $data['adjustment_date'] ?? null),
            'opname'     => new OpnameTransaction($user,
                                StockOpname::with('items')->findOrFail($data['stock_opname_id'])),
            default      => throw new InvalidArgumentException("Jenis transaksi tidak dikenal: {$type}"),
        };
    }
}
```

```php
class CodeGenerator
{
    // next('PB', Purchase::class) menghasilkan PB-20261125-001
    public static function next(string $prefix, string $modelClass): string
    {
        $tanggal = now()->format('Ymd');
        $urutan  = $modelClass::where('code', 'like', "{$prefix}-{$tanggal}-%")->count() + 1;
        return sprintf('%s-%s-%03d', $prefix, $tanggal, $urutan);
    }

    // itemCode() menghasilkan BRG-0001
    public static function itemCode(): string
    {
        $urutan = (Item::max('id') ?? 0) + 1;
        return sprintf('BRG-%04d', $urutan);
    }
}
```

```php
class HppCalculator
{
    // BR-14: HPP rata-rata tertimbang, dipanggil setiap pembelian
    public static function newAverage(float $stock, float $avgCost, float $qtyIn, float $price): float
    {
        if ($stock <= 0) {
            return round($price, 2);
        }
        return round(($stock * $avgCost + $qtyIn * $price) / ($stock + $qtyIn), 2);
    }
}
```

```php
class InsufficientStockException extends Exception
{
    public function __construct(string $itemName, float $sisa)
    {
        parent::__construct("Stok {$itemName} tidak cukup (sisa {$sisa}).");
    }
}
```

InvalidOpnameException cukup class InvalidOpnameException extends Exception {}.

```php
namespace App\Contracts;

interface ExporterInterface
{
    public function download(string $title, array $headings, array $rows);
}
```

## 4.4 Cara memakai di controller

Contoh untuk POS (Dev A). Pembelian dan Penyesuaian sama polanya, hanya jenis dan aturan validasinya yang berbeda.

```php
public function store(Request $request)
{
    $data = $request->validate([
        'lines'             => 'required|array|min:1',
        'lines.*.item_id'   => 'required|distinct|exists:items,id',
        'lines.*.quantity'  => 'required|numeric|gt:0',
        'lines.*.price'     => 'required|numeric|min:0',
        'discount'          => 'nullable|numeric|min:0',
        'payment_method'    => 'required|in:cash,qris,card',
        'paid_amount'       => 'required_if:payment_method,cash|nullable|numeric|min:0',
        'payment_reference' => 'nullable|string|max:50',
    ]);

    try {
        $sale = StockTransactionFactory::make('sale', $request->user(), $data)->process();
        return redirect()->route('sales.receipt', $sale)->with('success', 'Penjualan tersimpan.');
    } catch (InsufficientStockException | InvalidArgumentException $e) {
        return back()->withInput()->with('error', $e->getMessage());
    }
}
```

## 4.5 Pembatalan transaksi

Transaksi yang boleh dibatalkan: pembelian dihapus (khusus master), penjualan di-refund (khusus master, dikonfirmasi dengan password master yang sedang login), penyesuaian stok dihapus (khusus master), dan stock opname dihapus (khusus master). Draft opname belum mengubah stok, jadi langsung dihapus tanpa StockReversal. Semua pembatalan ini tunduk pada kunci periode BR-19 (bagian 4.6).

Pembatalan tidak menghapus jejak di kartu stok. Kelas StockReversal mengubah stok ke arah sebaliknya, lalu mencatat baris baru di stock_movements dengan type `void` (tampil sebagai "Pembatalan") dan kode `BATAL-<kode dokumen>`. Setelah itu controller menghapus dokumen dan barisnya.

StockReversal bukan turunan AbstractStockTransaction, karena tidak membuat dokumen baru. Isinya satu static method:

```php
namespace App\Services\Stock;

class StockReversal
{
    // $changes: [['item_id' => 1, 'delta' => -30, 'price' => 67000], ...]
    // delta minus = stok berkurang (misalnya hapus pembelian), plus = stok bertambah (misalnya refund penjualan).
    // price hanya diisi saat membatalkan pembelian, untuk menghitung HPP mundur.
    public static function run(User $user, string $code, array $changes): void
    {
        DB::transaction(function () use ($user, $code, $changes) {
            foreach ($changes as $change) {
                $item   = Item::findOrFail($change['item_id']);
                $before = $item->stock;
                $after  = round($before + $change['delta'], 2);

                if ($after < 0) {
                    throw new InsufficientStockException($item->name, $before);
                }

                if (isset($change['price']) && $change['delta'] < 0) {
                    $item->avg_cost = HppCalculator::reverseAverage($before, $item->avg_cost, -$change['delta'], $change['price']);
                }

                $item->stock = $after;
                $item->save();

                StockMovement::record($item, $user, 'void', 'BATAL-' . $code, $before);
            }
        });
    }
}
```

HPP mundur adalah kebalikan dari HppCalculator::newAverage():

```
HPP baru = (stok lama x HPP lama - jumlah dibatalkan x harga beli) / (stok lama - jumlah dibatalkan)
```

Contoh: stok 50 dengan HPP 66.200, pembelian 30 @ 67.000 dibatalkan. (50 x 66.200 - 30 x 67.000) / 20 = 65.000, sama dengan HPP sebelum pembelian itu. Kalau sisa stok 0, atau hasil rumusnya minus, HPP lama dibiarkan.

Contoh pemakaian di controller:

```php
// PurchaseController@destroy: stok dikurangi, HPP dihitung mundur
DB::transaction(function () use ($request, $purchase) {
    StockReversal::run($request->user(), $purchase->code, $purchase->items->map(fn ($line) => [
        'item_id' => $line->item_id,
        'delta'   => -$line->quantity,
        'price'   => $line->price,
    ])->all());

    $purchase->items()->delete();
    $purchase->delete();
});

// SaleController@refund (khusus master, route role:master): password dicek dengan
// Hash::check($request->password, $request->user()->password). Stok dikembalikan, HPP tidak berubah.
StockReversal::run($request->user(), $sale->code, $sale->items->map(fn ($line) => [
    'item_id' => $line->item_id,
    'delta'   => $line->quantity,
])->all());

// AdjustmentController@destroy: setiap baris dibalik sesuai arah alasannya, mulai dari baris terakhir.
// Alasan yang menambah stok jadi delta minus, yang mengurangi jadi delta plus. HPP tidak berubah.
StockReversal::run($request->user(), $adjustment->code, $adjustment->items->reverse()->map(fn ($line) => [
    'item_id' => $line->item_id,
    'delta'   => $line->adjustmentReason->direction === 'in' ? -$line->quantity : $line->quantity,
])->values()->all());
// lalu baris, dokumen, dan foto buktinya dihapus

// OpnameController@destroy (opname final): selisih setiap barang dibalik, barang tanpa selisih dilewati
StockReversal::run($request->user(), $opname->code, $opname->items->filter(fn ($row) => $row->difference != 0)->map(fn ($row) => [
    'item_id' => $row->item_id,
    'delta'   => -$row->difference,
])->values()->all());
```

Kalau stok tidak cukup untuk dibatalkan (misalnya barang pembelian, tambahan penyesuaian, atau kelebihan opname itu sudah terjual), StockReversal melempar InsufficientStockException dan semua perubahan dibatalkan.

## 4.6 Kunci periode setelah stock opname (BR-19)

Stok yang sudah dihitung fisik dan difinalisasi dianggap benar. Karena itu transaksi bertanggal sebelum atau sama dengan finalisasi stock opname terakhir tidak bisa dibuat, dihapus, atau di-refund. Kalau ternyata ada kesalahan di periode itu, koreksinya lewat penyesuaian stok bertanggal hari ini, bukan dengan mengubah transaksi lama.

Aturannya dipusatkan di satu kelas dengan static method, app/Support/PeriodLock:

```php
namespace App\Support;

class PeriodLock
{
    // Waktu finalisasi stock opname final yang paling baru, atau null kalau belum ada
    public static function lockedUntil(): ?Carbon
    {
        $finalizedAt = StockOpname::where('status', 'final')->max('finalized_at');

        return $finalizedAt ? Carbon::parse($finalizedAt) : null;
    }

    public static function isLocked(Carbon $date): bool
    {
        $lockedUntil = self::lockedUntil();

        return $lockedUntil !== null && $date->lessThanOrEqualTo($lockedUntil);
    }

    public static function ensureOpen(Carbon $date, string $label): void
    {
        if (self::isLocked($date)) {
            throw new InvalidArgumentException(
                "{$label} tanggal {$date->format('d/m/Y')} sudah terkunci oleh stock opname "
                . self::lockedUntil()->format('d/m/Y') . '. Buat penyesuaian stok untuk koreksi.'
            );
        }
    }
}
```

Tempat pemakaiannya:

| Tempat | Cara |
|---|---|
| PurchaseController@destroy | PeriodLock::ensureOpen($purchase->purchase_date, 'Pembelian') sebelum StockReversal, InvalidArgumentException ditangkap jadi pesan error |
| SaleController@refund | PeriodLock::ensureOpen($sale->sale_date, 'Penjualan') sebelum mengecek password master yang sedang login |
| AdjustmentController@destroy | PeriodLock::ensureOpen($adjustment->adjustment_date, 'Penyesuaian') |
| PurchaseController@store | aturan validasi after:lockedUntil() untuk purchase_date |
| AdjustmentController@store | aturan validasi after_or_equal: hari setelah kunci. Penyesuaian bertanggal hari ini selalu boleh, karena jamnya jam simpan (pasti setelah opname) |
| Detail pembelian, penjualan, penyesuaian | kalau isLocked(), tombol Hapus atau Refund diganti komponen x-locked-badge "Terkunci (opname dd/mm/yyyy)" |

Stock opname sendiri punya syarat hapus di model, StockOpname::canBeDeleted():

```php
public function canBeDeleted(): bool
{
    if ($this->status !== 'final') {
        return true;   // draft belum mengubah stok
    }

    // (a) tidak ada opname final yang lebih baru
    $hasNewerOpname = static::where('status', 'final')
        ->where('finalized_at', '>', $this->finalized_at)
        ->exists();
    if ($hasNewerOpname) {
        return false;
    }

    // (b) barang-barang opname ini belum punya mutasi stok setelah finalisasi
    return ! StockMovement::whereIn('item_id', $this->items()->select('item_id'))
        ->where('created_at', '>', $this->finalized_at)
        ->exists();
}
```

OpnameController@destroy menolak dengan pesan "Stock opname tidak bisa dihapus karena sudah ada transaksi setelahnya. Buat opname baru atau penyesuaian stok untuk koreksi." kalau canBeDeleted() false. Di detail opname, tombol Hapus hanya tampil kalau canBeDeleted() true; kalau tidak, tampil badge "Terkunci, sudah ada transaksi setelah opname ini".
