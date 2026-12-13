<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// Halaman utama diarahkan ke dashboard.
Route::redirect('/', '/dashboard');

// Login: hanya untuk yang belum login (guest). Yang sudah login dilempar ke halaman utama.
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
    // Maksimal 5 percobaan login per menit, supaya password tidak bisa ditebak terus-menerus
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1');
});

// Logout: hanya untuk yang sudah login
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// Semua halaman modul wajib login. Yang belum login otomatis dilempar ke /login.
// active = user yang dinonaktifkan saat masih login langsung dikeluarkan.
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    require __DIR__.'/master.php';
    require __DIR__.'/transaksi.php';
    require __DIR__.'/stok.php';

    // Laporan: sebagian untuk semua user yang login, sebagian khusus master (diatur di routes/laporan.php)
    require __DIR__.'/laporan.php';
});
