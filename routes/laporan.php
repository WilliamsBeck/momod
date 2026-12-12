<?php

// Route modul Laporan. Semua route di sini sudah di dalam grup auth (lihat routes/web.php).
// - Untuk master dan admin: menu laporan, laporan stok (admin tanpa HPP dan nilai), penjualan, dan pembelian.
// - Khusus master (role:master): hasil opname, HPP, laba kotor, dan kerugian.
// Setiap orang hanya menambah route di blok miliknya.
// Nama route laporan dipakai kartu menu di /reports, lihat daftar CARDS di ReportController.

use App\Http\Controllers\HppReportController;
use App\Http\Controllers\LossReportController;
use App\Http\Controllers\OpnameReportController;
use App\Http\Controllers\ProfitReportController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockReportController;
use App\Http\Controllers\PurchaseReportController;
use App\Http\Controllers\SalesReportController;
use Illuminate\Support\Facades\Route;

// Halaman menu laporan (kartu khusus master disembunyikan untuk admin)
Route::get('reports', [ReportController::class, 'index'])->name('reports.index');

// ===== Williams (Lead): laporan stok dan opname =====
// Tambah ?export=pdf pada url untuk mengunduh PDF
Route::get('reports/stock', [StockReportController::class, 'index'])->name('reports.stock');
Route::middleware('role:master')->group(function () {
    Route::get('reports/opnames', [OpnameReportController::class, 'index'])->name('reports.opnames');
    // Laporan HPP format akuntansi (persediaan awal + pembelian - persediaan akhir)
    Route::get('reports/hpp', [HppReportController::class, 'index'])->name('reports.hpp');
});

// ===== Gilbert (Dev A): laporan laba kotor dan kerugian (khusus master) =====
// Tambah ?export=pdf pada url untuk mengunduh PDF
Route::middleware('role:master')->group(function () {
    Route::get('reports/profit', [ProfitReportController::class, 'index'])->name('reports.profit');
    // Alias: kartu "Laba Kotor" di /reports memakai nama route reports.gross-profit.
    // Controller dan action sama, hanya alamatnya berbeda.
    Route::get('reports/gross-profit', [ProfitReportController::class, 'index'])->name('reports.gross-profit');
    Route::get('reports/losses', [LossReportController::class, 'index'])->name('reports.losses');
});

// ===== Ruben (Dev B): laporan penjualan dan pembelian =====
Route::get('/reports/sales', [SalesReportController::class, 'index'])->name('reports.sales');
Route::get('/reports/purchases', [PurchaseReportController::class, 'index'])->name('reports.purchases');
