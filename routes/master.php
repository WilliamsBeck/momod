<?php

// Route modul Data Master. Setiap orang hanya menambah route di blok miliknya.

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ItemController;
use Illuminate\Support\Facades\Route;

// ===== Williams (Lead): kategori, barang =====
Route::resource('categories', CategoryController::class);
Route::resource('items', ItemController::class);

// ===== Ruben (Dev B): supplier =====

// Alasan penyesuaian bukan Data Master: route-nya di routes/stok.php (blok Ruben), bersama Penyesuaian Stok.
