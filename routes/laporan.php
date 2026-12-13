<?php

// Route laporan (sudah di dalam grup auth)
// - master & admin: menu laporan, stok (admin tanpa HPP), penjualan, pembelian
// - khusus master: hasil opname, HPP, laba kotor, kerugian
// Nama route dipakai kartu menu di ReportController::CARDS

use App\Http\Controllers\HppReportController;
use App\Http\Controllers\LossReportController;
use App\Http\Controllers\OpnameReportController;
use App\Http\Controllers\ProfitReportController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockReportController;
use App\Http\Controllers\PurchaseReportController;
use App\Http\Controllers\SalesReportController;
use Illuminate\Support\Facades\Route;

Route::get('reports', [ReportController::class, 'index'])->name('reports.index');

// --- Williams: laporan stok dan opname ---
Route::get('reports/stock', [StockReportController::class, 'index'])->name('reports.stock');
Route::middleware('role:master')->group(function () {
    Route::get('reports/opnames', [OpnameReportController::class, 'index'])->name('reports.opnames');
    // HPP format akuntansi
    Route::get('reports/hpp', [HppReportController::class, 'index'])->name('reports.hpp');
});

// --- Gilbert: laporan laba kotor dan kerugian (khusus master) ---
Route::middleware('role:master')->group(function () {
    Route::get('reports/profit', [ProfitReportController::class, 'index'])->name('reports.profit');
    // alias untuk kartu "Laba Kotor" (reports.gross-profit),
    // controller-nya sama
    Route::get('reports/gross-profit', [ProfitReportController::class, 'index'])->name('reports.gross-profit');
    Route::get('reports/losses', [LossReportController::class, 'index'])->name('reports.losses');
});

// --- Ruben: laporan penjualan dan pembelian ---
Route::get('/reports/sales', [SalesReportController::class, 'index'])->name('reports.sales');
Route::get('/reports/purchases', [PurchaseReportController::class, 'index'])->name('reports.purchases');
