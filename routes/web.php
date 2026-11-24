<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Route per modul. Middleware login dipasang setelah fitur login dibuat.
require __DIR__.'/master.php';

// SEMENTARA: halaman uji layout dan komponen. Hapus setelah halaman modul pertama jadi.
Route::get('/coba', fn () => view('coba'));
