<?php

// Route modul Stok. Setiap orang hanya menambah route di blok miliknya.

use App\Http\Controllers\OpnameController;
use App\Http\Controllers\AdjustmentController;
use App\Http\Controllers\AdjustmentReasonController;
use Illuminate\Support\Facades\Route;

// ===== Williams (Lead): stock opname =====
// Tanpa edit. Finalisasi dan hapus hanya untuk master.
Route::resource('opnames', OpnameController::class)->only(['index', 'create', 'store', 'show', 'update']);
Route::post('opnames/{opname}/finalize', [OpnameController::class, 'finalize'])
    ->middleware('role:master')
    ->name('opnames.finalize');
Route::delete('opnames/{opname}', [OpnameController::class, 'destroy'])
    ->middleware('role:master')
    ->name('opnames.destroy');

// ===== Gilbert (Dev A): stok barang dan kartu stok =====
Route::get('stocks', [\App\Http\Controllers\StockController::class, 'index'])->name('stocks.index');
// Ubah stok minimum langsung dari tabel Stok Barang (khusus master)
Route::patch('stocks/{item}/min-stock', [\App\Http\Controllers\StockController::class, 'updateMinStock'])
    ->name('stocks.min-stock')
    ->middleware('role:master');
// Hitung ulang stok minimum semua barang mode otomatis (khusus master)
Route::post('stocks/reorder-points', [\App\Http\Controllers\StockController::class, 'recalculateMinStock'])
    ->name('stocks.reorder-points')
    ->middleware('role:master');
Route::get('stock-cards', [\App\Http\Controllers\StockCardController::class, 'index'])->name('stock-cards.index');

// ===== Ruben (Dev B): penyesuaian stok dan alasan =====
Route::resource('adjustments', AdjustmentController::class)
    ->only(['index', 'create', 'store', 'show']);
// Hapus penyesuaian khusus master: stok dikembalikan lewat StockReversal
Route::delete('adjustments/{adjustment}', [AdjustmentController::class, 'destroy'])
    ->name('adjustments.destroy')
    ->middleware('role:master');

Route::resource('adjustment-reasons', AdjustmentReasonController::class)
    ->except('show')
    ->middleware('role:master');
