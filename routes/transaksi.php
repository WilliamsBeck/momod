<?php

// Route modul Transaksi

use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\SaleController;
use Illuminate\Support\Facades\Route;

// --- Williams: pembelian ---
// Pembelian tidak bisa diedit, hapus khusus master
Route::resource('purchases', PurchaseController::class)->only(['index', 'create', 'store', 'show']);
Route::delete('purchases/{purchase}', [PurchaseController::class, 'destroy'])
    ->name('purchases.destroy')
    ->middleware('role:master');

// --- Gilbert: POS ---
Route::get('pos', [\App\Http\Controllers\PosController::class, 'index'])->name('pos.index');
Route::post('pos', [\App\Http\Controllers\PosController::class, 'store'])->name('pos.store');

// --- Ruben: riwayat penjualan dan struk ---
Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
Route::get('/sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
Route::get('/sales/{sale}/receipt', [SaleController::class, 'receipt'])->name('sales.receipt');
// Refund khusus master + konfirmasi password
// throttle:5,1 = maks 5x per menit, biar password tidak bisa ditebak terus
Route::post('/sales/{sale}/refund', [SaleController::class, 'refund'])
    ->name('sales.refund')
    ->middleware(['role:master', 'throttle:5,1']);