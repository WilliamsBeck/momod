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

// ===== Williams (Lead): notifikasi stok menipis =====
// Untuk master dan admin. Setiap user hanya melihat dan mengubah notifikasinya sendiri.
Route::get('notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
Route::get('notifications/unread', [\App\Http\Controllers\NotificationController::class, 'unread'])->name('notifications.unread');
Route::post('notifications/read-all', [\App\Http\Controllers\NotificationController::class, 'readAll'])->name('notifications.read-all');
Route::post('notifications/{id}/read', [\App\Http\Controllers\NotificationController::class, 'read'])->name('notifications.read');

// ===== Gilbert (Dev A): stok barang dan kartu stok =====
Route::get('stocks', [\App\Http\Controllers\StockController::class, 'index'])->name('stocks.index');
// Ubah stok minimum langsung dari tabel Stok Barang (khusus master)
Route::patch('stocks/{item}/min-stock', [\App\Http\Controllers\StockController::class, 'updateMinStock'])
    ->name('stocks.min-stock')
    ->middleware('role:master');
// Pengaturan stok minimum otomatis (periode, lama tunggu, pengaman, opsi ubah semua ke Otomatis), khusus master
Route::put('stocks/reorder-settings', [\App\Http\Controllers\StockController::class, 'updateReorderSettings'])
    ->name('stocks.reorder-settings')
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
