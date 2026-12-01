<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Route;

class ReportController extends Controller
{
    // Kartu menu laporan: [judul, ikon Bootstrap Icons, keterangan, nama route].
    // Begitu route dengan nama itu dibuat di routes/laporan.php, kartunya otomatis aktif.
    private const CARDS = [
        ['Penjualan', 'bi-receipt', 'Daftar transaksi penjualan dan total pendapatan per periode.', 'reports.sales'],
        ['Pembelian', 'bi-bag', 'Daftar pembelian dari supplier dan total pengeluaran per periode.', 'reports.purchases'],
        ['Laba Kotor', 'bi-graph-up-arrow', 'Penjualan dikurangi HPP barang yang terjual per periode.', 'reports.gross-profit'],
        ['Kerugian', 'bi-exclamation-triangle', 'Nilai barang rusak, hilang, dan kedaluwarsa dari penyesuaian stok.', 'reports.losses'],
        ['Stok', 'bi-boxes', 'Posisi stok, stok menipis, dan nilai persediaan saat ini.', 'reports.stock'],
        ['Hasil Opname', 'bi-clipboard-check', 'Selisih hitung fisik dan nilai selisih dari setiap stock opname.', 'reports.opnames'],
    ];

    public function index()
    {
        // Tambahkan url, atau null kalau route-nya belum dibuat (kartu tampil abu-abu)
        $cards = array_map(function ($card) {
            [$title, $icon, $description, $routeName] = $card;

            return [
                'title' => $title,
                'icon' => $icon,
                'description' => $description,
                'url' => Route::has($routeName) ? route($routeName) : null,
            ];
        }, self::CARDS);

        return view('reports.index', compact('cards'));
    }
}
