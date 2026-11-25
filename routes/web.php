<?php

use Illuminate\Support\Facades\Route;

// SEMENTARA: halaman utama diarahkan ke Barang. Ganti ke dashboard atau login setelah fiturnya jadi.
Route::redirect('/', '/items');

// Route per modul. Middleware login dipasang setelah fitur login dibuat.
require __DIR__.'/master.php';
require __DIR__.'/transaksi.php';

// SEMENTARA: halaman uji layout dan komponen. Hapus setelah halaman modul pertama jadi.
Route::get('/coba', fn () => view('coba'));
