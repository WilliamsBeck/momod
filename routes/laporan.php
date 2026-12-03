<?php

// Route modul Laporan. Semua route di file ini khusus master (lihat routes/web.php).
// Setiap orang hanya menambah route di blok miliknya.
// Nama route laporan dipakai kartu menu di /reports, lihat daftar CARDS di ReportController.

use App\Http\Controllers\LossReportController;
use App\Http\Controllers\OpnameReportController;
use App\Http\Controllers\ProfitReportController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockReportController;
use App\Http\Controllers\PurchaseReportController;
use App\Http\Controllers\SalesReportController;
use Illuminate\Support\Facades\Route;

// Halaman menu laporan
Route::get('reports', [ReportController::class, 'index'])->name('reports.index');

// ===== Williams (Lead): laporan stok dan opname =====
// Tambah ?export=pdf pada url untuk mengunduh PDF
Route::get('reports/stock', [StockReportController::class, 'index'])->name('reports.stock');
Route::get('reports/opnames', [OpnameReportController::class, 'index'])->name('reports.opnames');

// ===== Gilbert (Dev A): laporan laba kotor dan kerugian =====
// Tambah ?export=pdf pada url untuk mengunduh PDF
Route::get('reports/profit', [ProfitReportController::class, 'index'])->name('reports.profit');
// Alias: kartu "Laba Kotor" di /reports memakai nama route reports.gross-profit.
// Controller dan action sama, hanya alamatnya berbeda.
Route::get('reports/gross-profit', [ProfitReportController::class, 'index'])->name('reports.gross-profit');
Route::get('reports/losses', [LossReportController::class, 'index'])->name('reports.losses');

// ===== Ruben (Dev B): laporan penjualan dan pembelian =====
Route::get('/reports/sales', [SalesReportController::class, 'index'])
    ->name('reports.sales')
    ->middleware('role:master');

Route::get('/reports/purchases', [PurchaseReportController::class, 'index'])
    ->name('reports.purchases')
    ->middleware('role:master');
