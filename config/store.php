<?php

// Identitas perusahaan di satu tempat. Dipakai sidebar, halaman login, struk penjualan, dan kop PDF laporan.
// Nilainya dibaca dari .env, jadi bisa diganti tanpa mengubah kode. Di view: config('store.name').
// Setelah mengubah .env, jalankan php artisan config:clear.
return [

    'name' => env('STORE_NAME', 'CV. XYZ Bangunan'),

    'address' => env('STORE_ADDRESS', 'Jl. Contoh No. 1, Kota'),

    'phone' => env('STORE_PHONE', '0812-0000-0000'),

    // Kalimat penutup di bagian paling bawah struk penjualan
    'receipt_footer' => env('STORE_RECEIPT_FOOTER', 'Terima kasih atas kunjungan Anda'),

];
