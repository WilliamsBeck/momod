<?php

// Route modul Transaksi. Setiap orang hanya menambah route di blok miliknya.

use App\Http\Controllers\PurchaseController;
use Illuminate\Support\Facades\Route;

// ===== Williams (Lead): pembelian =====
// Hanya index, create, store, show: pembelian yang tersimpan tidak bisa diubah atau dihapus.
Route::resource('purchases', PurchaseController::class)->only(['index', 'create', 'store', 'show']);

// ===== Gilbert (Dev A): POS =====

// ===== Ruben (Dev B): riwayat penjualan dan struk =====
