<?php

// Nilai AWAL identitas toko, dibaca dari .env.
// Yang tampil di sidebar, login, struk, dan PDF diambil lewat StoreSetting::current():
// selama master belum menyimpan Pengaturan > Identitas Toko, nilai di bawah ini yang dipakai.
// Setelah disimpan, nilai di tabel store_settings yang dipakai dan .env tidak berpengaruh lagi.
return [

    'name' => env('STORE_NAME', 'CV. XYZ Bangunan'),

    'address' => env('STORE_ADDRESS', 'Jl. Contoh No. 1, Kota'),

    'phone' => env('STORE_PHONE', '0812-0000-0000'),

    // Kalimat penutup di bagian paling bawah struk penjualan
    'receipt_footer' => env('STORE_RECEIPT_FOOTER', 'Terima kasih atas kunjungan Anda'),

    // Stok minimum otomatis (lihat ReorderPointCalculator):
    // lama tunggu barang dari supplier dan stok pengaman, dalam hari
    'lead_time_days' => (int) env('STORE_LEAD_TIME_DAYS', 3),

    'safety_days' => (int) env('STORE_SAFETY_DAYS', 2),

    // Rata-rata penjualan diambil dari berapa hari terakhir: 7, 15, atau 30
    'sales_period_days' => (int) env('STORE_SALES_PERIOD_DAYS', 30),

];
