<?php

// Route modul Data Master. Setiap orang hanya menambah route di blok miliknya.

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// ===== Williams (Lead): kategori, barang =====
Route::resource('categories', CategoryController::class);
Route::resource('items', ItemController::class);
// Kelola Satuan: khusus master, tanpa menu sidebar (dibuka dari halaman Barang)
Route::resource('units', UnitController::class)
    ->except('show')
    ->middleware('role:master');

// ===== Ruben (Dev B): supplier, pengguna =====
Route::resource('suppliers', SupplierController::class);
Route::resource('users', UserController::class)
    ->except('show')
    ->middleware('role:master');

// Alasan penyesuaian bukan Data Master: route-nya di routes/stok.php (blok Ruben), bersama Penyesuaian Stok.
