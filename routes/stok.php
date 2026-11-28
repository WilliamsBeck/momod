<?php

// Route modul Stok. Setiap orang hanya menambah route di blok miliknya.

use App\Http\Controllers\OpnameController;
use Illuminate\Support\Facades\Route;

// ===== Williams (Lead): stock opname =====
// Tanpa edit dan destroy. Finalisasi hanya untuk admin.
Route::resource('opnames', OpnameController::class)->only(['index', 'create', 'store', 'show', 'update']);
Route::post('opnames/{opname}/finalize', [OpnameController::class, 'finalize'])
    ->middleware('role:admin')
    ->name('opnames.finalize');

// ===== Gilbert (Dev A): stok barang dan kartu stok =====

// ===== Ruben (Dev B): penyesuaian stok dan alasan =====
