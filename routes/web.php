<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// Halaman utama diarahkan ke dashboard.
Route::redirect('/', '/dashboard');

// Login: hanya untuk yang belum login (guest). Yang sudah login dilempar ke halaman utama.
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

// Logout: hanya untuk yang sudah login
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// Semua halaman modul wajib login. Yang belum login otomatis dilempar ke /login.
Route::middleware('auth')->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    require __DIR__.'/master.php';
    require __DIR__.'/transaksi.php';
    require __DIR__.'/stok.php';

    // Laporan hanya untuk master (pemilik toko)
    Route::middleware('role:master')->group(function () {
        require __DIR__.'/laporan.php';
    });
});

// SEMENTARA: halaman uji layout dan komponen. Hapus setelah halaman modul pertama jadi.
Route::get('/coba', fn () => view('coba'));
