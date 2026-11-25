<?php

// Route modul Transaksi. Setiap orang hanya menambah route di blok miliknya.

use App\Http\Controllers\PurchaseController;
use Illuminate\Support\Facades\Route;

// ===== Williams (Lead): pembelian =====
// Hanya index, create, store, show: pembelian yang tersimpan tidak bisa diubah atau dihapus.
Route::resource('purchases', PurchaseController::class)->only(['index', 'create', 'store', 'show']);

// ===== Gilbert (Dev A): POS =====
Route::get('pos', [\App\Http\Controllers\PosController::class, 'index'])->name('pos.index');
Route::post('pos', [\App\Http\Controllers\PosController::class, 'store'])->name('pos.store');

// ===== Ruben (Dev B): riwayat penjualan dan struk =====
