<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Route;

class ReportController extends Controller
{
    // Kartu menu laporan: [judul, ikon Bootstrap Icons, keterangan, nama route, khusus master].
    // Begitu route dengan nama itu dibuat di routes/laporan.php, kartunya otomatis aktif.
    // Kartu khusus master tidak ditampilkan untuk admin (route-nya juga dijaga role:master).
    private const CARDS = [
        ['Penjualan', 'bi-receipt', 'Daftar transaksi penjualan dan total pendapatan per periode.', 'reports.sales', false],
        ['Pembelian', 'bi-bag', 'Daftar pembelian dari supplier dan total pengeluaran per periode.', 'reports.purchases', false],
        ['Laba Kotor', 'bi-graph-up-arrow', 'Penjualan dikurangi HPP barang yang terjual per periode.', 'reports.gross-profit', true],
        ['Kerugian', 'bi-exclamation-triangle', 'Nilai barang rusak, hilang, dan kedaluwarsa dari penyesuaian stok.', 'reports.losses', true],
        ['Stok', 'bi-boxes', 'Posisi stok per kategori, saat ini atau per tanggal tertentu.', 'reports.stock', false],
        ['Hasil Opname', 'bi-clipboard-check', 'Selisih hitung fisik dan nilai selisih dari setiap stock opname.', 'reports.opnames', true],
    ];

    public function index()
    {
        $isMaster = auth()->user()->isMaster();

        // Admin hanya mendapat kartu yang bukan khusus master
        $visibleCards = array_filter(self::CARDS, fn ($card) => $isMaster || ! $card[4]);

        // Tambahkan url, atau null kalau route-nya belum dibuat (kartu tampil abu-abu)
        $cards = array_map(function ($card) {
            [$title, $icon, $description, $routeName] = $card;

            return [
                'title' => $title,
                'icon' => $icon,
                'description' => $description,
                'url' => Route::has($routeName) ? route($routeName) : null,
            ];
        }, array_values($visibleCards));

        return view('reports.index', compact('cards'));
    }
}
