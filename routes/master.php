<?php

// Route modul Data Master. Setiap orang hanya menambah route di blok miliknya.

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

// ===== Williams (Lead): kategori, barang =====
Route::resource('categories', CategoryController::class);
Route::resource('items', ItemController::class);

// ===== Ruben (Dev B): supplier =====
Route::resource('suppliers', SupplierController::class);

// ===== Gilbert (Dev A): alasan penyesuaian =====
