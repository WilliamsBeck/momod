<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// SEMENTARA: halaman uji layout dan komponen. Hapus setelah halaman modul pertama jadi.
Route::get('/coba', fn () => view('coba'));
