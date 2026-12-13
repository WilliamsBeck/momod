# MOMOD

Aplikasi web inventaris dan kasir (POS) untuk toko bahan bangunan, dibuat untuk tugas UAS mata kuliah Pemrograman Berorientasi Objek.

Demo: https://momod.online

## Fitur

- Login dengan dua peran: master (pemilik) dan admin (karyawan)
- Dashboard omzet, laba kotor, nilai stok, dan grafik penjualan 30 hari
- Data master: barang, kategori, supplier, satuan, pengguna
- Pembelian dari supplier dengan perhitungan HPP rata-rata
- Kasir (POS) dengan pembayaran tunai, QRIS, kartu, dan cetak struk
- Penyesuaian stok dan stock opname
- Kartu stok per barang
- Stok minimum otomatis dan notifikasi stok menipis
- Laporan penjualan, pembelian, stok, HPP, laba kotor, dan kerugian, bisa diunduh PDF

## Teknologi

Laravel 13, PHP 8.3, MySQL 8, Bootstrap 5, Chart.js, DomPDF

## Instalasi

```
git clone https://github.com/WilliamsBeck/momod.git
cd momod
composer install
cp .env.example .env
php artisan key:generate
```

Atur koneksi database di `.env` (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`), lalu jalankan:

```
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

Seeder sudah mengisi data barang dan transaksi contoh.

## Akun

| Username | Password | Peran |
|---|---|---|
| master | password | Master |
| admin | password | Admin |

## Tim

- Williams (Lead)
- Gilbert
- Ruben
