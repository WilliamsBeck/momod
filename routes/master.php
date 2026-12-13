<?php

// Route modul Data Master. Setiap orang hanya menambah route di blok miliknya.

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\StoreSettingController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// ===== Williams (Lead): kategori, barang =====
// toggle-active = nonaktifkan atau aktifkan lagi (pengganti hapus untuk data yang sudah dipakai)
Route::patch('categories/{category}/toggle-active', [CategoryController::class, 'toggleActive'])->name('categories.toggle-active');
Route::resource('categories', CategoryController::class);
Route::patch('items/{item}/toggle-active', [ItemController::class, 'toggleActive'])->name('items.toggle-active');
Route::resource('items', ItemController::class);
// Kelola Satuan: khusus master, tanpa menu sidebar (dibuka dari halaman Barang)
Route::patch('units/{unit}/toggle-active', [UnitController::class, 'toggleActive'])
    ->name('units.toggle-active')
    ->middleware('role:master');
Route::resource('units', UnitController::class)
    ->except('show')
    ->middleware('role:master');
// Pengaturan > Identitas Toko: khusus master, hanya satu data jadi cukup halaman ubah
Route::middleware('role:master')->group(function () {
    Route::get('store-settings', [StoreSettingController::class, 'edit'])->name('store-settings.edit');
    Route::put('store-settings', [StoreSettingController::class, 'update'])->name('store-settings.update');
});

// ===== Ruben (Dev B): supplier, pengguna =====
Route::patch('suppliers/{supplier}/toggle-active', [SupplierController::class, 'toggleActive'])->name('suppliers.toggle-active');
Route::resource('suppliers', SupplierController::class);
Route::patch('users/{user}/toggle-active', [UserController::class, 'toggleActive'])
    ->name('users.toggle-active')
    ->middleware('role:master');
Route::resource('users', UserController::class)
    ->except('show')
    ->middleware('role:master');

// Alasan penyesuaian bukan Data Master: route-nya di routes/stok.php (blok Ruben), bersama Penyesuaian Stok.
