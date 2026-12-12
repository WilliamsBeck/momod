<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\DashboardService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;

class ReportController extends Controller
{
    // Kartu menu laporan: [grup, judul, ikon Bootstrap Icons, keterangan, nama route, khusus master].
    // Begitu route dengan nama itu dibuat di routes/laporan.php, kartunya otomatis aktif.
    // Kartu khusus master tidak ditampilkan untuk admin (route-nya juga dijaga role:master).
    private const CARDS = [
        ['Transaksi', 'Penjualan', 'bi-receipt', 'Daftar transaksi penjualan dan total pendapatan per periode.', 'reports.sales', false],
        ['Transaksi', 'Pembelian', 'bi-bag', 'Daftar pembelian dari supplier dan total pengeluaran per periode.', 'reports.purchases', false],
        ['Stok', 'Stok', 'bi-boxes', 'Posisi stok per kategori, saat ini atau per tanggal tertentu.', 'reports.stock', false],
        ['Stok', 'Hasil Opname', 'bi-clipboard-check', 'Selisih hitung fisik dan nilai selisih dari setiap stock opname.', 'reports.opnames', true],
        ['Keuangan', 'HPP', 'bi-calculator', 'Persediaan awal ditambah pembelian, dikurangi persediaan akhir, per periode.', 'reports.hpp', true],
        ['Keuangan', 'Laba Kotor', 'bi-graph-up-arrow', 'Penjualan dikurangi HPP barang yang terjual per periode.', 'reports.gross-profit', true],
        ['Keuangan', 'Kerugian', 'bi-exclamation-triangle', 'Nilai barang rusak, hilang, dan kedaluwarsa dari penyesuaian stok.', 'reports.losses', true],
    ];

    public function index()
    {
        $isMaster = auth()->user()->isMaster();

        // Admin hanya mendapat kartu yang bukan khusus master
        $visibleCards = array_filter(self::CARDS, fn ($card) => $isMaster || ! $card[5]);

        // Tambahkan url, atau null kalau route-nya belum dibuat (kartu tampil abu-abu)
        $cards = array_map(function ($card) {
            [$group, $title, $icon, $description, $routeName] = $card;

            return [
                'group' => $group,
                'title' => $title,
                'icon' => $icon,
                'description' => $description,
                'url' => Route::has($routeName) ? route($routeName) : null,
            ];
        }, array_values($visibleCards));

        // Kartu dikelompokkan per grup untuk tampilan (Transaksi, Stok, Keuangan)
        $groups = collect($cards)->groupBy('group');

        $summary = $this->monthSummary($isMaster);

        return view('reports.index', compact('cards', 'groups', 'summary'));
    }

    // Ringkasan bulan berjalan di atas menu laporan (kartu x-stat-card).
    // Master melihat angka keuangan, admin hanya jumlah dokumen.
    private function monthSummary(bool $isMaster): array
    {
        $start = Carbon::now()->startOfMonth();
        $end = Carbon::now()->endOfMonth();

        $salesCount = Sale::whereBetween('sale_date', [$start, $end])->count();
        $purchaseCount = Purchase::whereBetween('purchase_date', [$start, $end])->count();

        if (! $isMaster) {
            return [
                ['label' => 'Nota penjualan', 'value' => number_format($salesCount, 0, ',', '.') . ' nota', 'icon' => 'receipt', 'tone' => 'violet'],
                ['label' => 'Dokumen pembelian', 'value' => number_format($purchaseCount, 0, ',', '.') . ' dokumen', 'icon' => 'bag', 'tone' => 'blue'],
            ];
        }

        $dashboard = new DashboardService();

        $revenue = (float) Sale::whereBetween('sale_date', [$start, $end])->sum('grand_total');
        $purchaseTotal = (float) Purchase::whereBetween('purchase_date', [$start, $end])->sum('total');
        $hpp = (float) SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->whereBetween('sales.sale_date', [$start, $end])
            ->sum(DB::raw('sale_items.quantity * sale_items.cost_price'));

        return [
            ['label' => 'Omzet', 'value' => $this->rupiah($revenue), 'note' => number_format($salesCount, 0, ',', '.') . ' nota', 'icon' => 'cash-stack', 'tone' => 'blue'],
            ['label' => 'Pembelian', 'value' => $this->rupiah($purchaseTotal), 'note' => number_format($purchaseCount, 0, ',', '.') . ' dokumen', 'icon' => 'bag', 'tone' => 'violet'],
            ['label' => 'HPP', 'value' => $this->rupiah($hpp), 'icon' => 'calculator', 'tone' => 'teal'],
            ['label' => 'Laba kotor', 'value' => $this->rupiah($dashboard->monthGrossProfit()), 'icon' => 'graph-up-arrow', 'tone' => 'green'],
            ['label' => 'Kerugian', 'value' => $this->rupiah($dashboard->monthLoss()), 'icon' => 'graph-down-arrow', 'tone' => 'red'],
        ];
    }

    private function rupiah(float $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}
