<?php

// Route modul Data Master

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\StoreSettingController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// --- Williams: kategori, barang ---
Route::resource('categories', CategoryController::class);
Route::resource('items', ItemController::class);
// Satuan: khusus master, dibuka dari halaman Barang
Route::resource('units', UnitController::class)
    ->except('show')
    ->middleware('role:master');
// Identitas toko: khusus master, cuma satu data jadi langsung halaman edit
Route::middleware('role:master')->group(function () {
    Route::get('store-settings', [StoreSettingController::class, 'edit'])->name('store-settings.edit');
    Route::put('store-settings', [StoreSettingController::class, 'update'])->name('store-settings.update');
});

// --- Ruben: supplier, pengguna ---
Route::resource('suppliers', SupplierController::class);
Route::resource('users', UserController::class)
    ->except('show')
    ->middleware('role:master');

// Route alasan penyesuaian ada di routes/stok.php
