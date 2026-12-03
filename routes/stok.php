<?php

// Route modul Stok. Setiap orang hanya menambah route di blok miliknya.

use App\Http\Controllers\OpnameController;
use App\Http\Controllers\AdjustmentController;
use App\Http\Controllers\AdjustmentReasonController;
use Illuminate\Support\Facades\Route;

// ===== Williams (Lead): stock opname =====
// Tanpa edit dan destroy. Finalisasi hanya untuk master.
Route::resource('opnames', OpnameController::class)->only(['index', 'create', 'store', 'show', 'update']);
Route::post('opnames/{opname}/finalize', [OpnameController::class, 'finalize'])
    ->middleware('role:master')
    ->name('opnames.finalize');

// ===== Gilbert (Dev A): stok barang dan kartu stok =====
Route::get('stocks', [\App\Http\Controllers\StockController::class, 'index'])->name('stocks.index');
Route::get('stock-cards', [\App\Http\Controllers\StockCardController::class, 'index'])->name('stock-cards.index');

// ===== Ruben (Dev B): penyesuaian stok dan alasan =====
Route::resource('adjustments', AdjustmentController::class)
    ->only(['index', 'create', 'store', 'show']);

Route::resource('adjustment-reasons', AdjustmentReasonController::class)
    ->except('show')
    ->middleware('role:master');
