<?php

// Route modul Transaksi. Setiap orang hanya menambah route di blok miliknya.

use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\SaleController;
use Illuminate\Support\Facades\Route;

// ===== Williams (Lead): pembelian =====
// Pembelian yang tersimpan tidak bisa diubah. Hapus hanya untuk master (stok dibatalkan lewat StockReversal).
Route::resource('purchases', PurchaseController::class)->only(['index', 'create', 'store', 'show']);
Route::delete('purchases/{purchase}', [PurchaseController::class, 'destroy'])
    ->name('purchases.destroy')
    ->middleware('role:master');

// ===== Gilbert (Dev A): POS =====
Route::get('pos', [\App\Http\Controllers\PosController::class, 'index'])->name('pos.index');
Route::post('pos', [\App\Http\Controllers\PosController::class, 'store'])->name('pos.store');

// ===== Ruben (Dev B): riwayat penjualan dan struk =====
Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
Route::get('/sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
Route::get('/sales/{sale}/receipt', [SaleController::class, 'receipt'])->name('sales.receipt');
// Refund khusus master, dikonfirmasi dengan password master yang sedang login. Admin yang mengakses langsung mendapat 403.
// throttle:5,1 = maksimal 5 percobaan per menit, supaya password tidak bisa ditebak terus-menerus.
Route::post('/sales/{sale}/refund', [SaleController::class, 'refund'])
    ->name('sales.refund')
    ->middleware(['role:master', 'throttle:5,1']);