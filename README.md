# MOMOD

Sistem manajemen inventaris dan POS untuk Toko Bangunan XYZ (proyek UAS Pemrograman Berorientasi Objek).

## Menjalankan

```
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

## Login

Login memakai **username** dan password, bukan email. Akun bawaan dari seeder:

| Username | Password | Peran |
|---|---|---|
| master | password | Master (pemilik toko, akses penuh) |
| admin | password | Admin (karyawan) |

Pengguna lain dibuat master lewat Pengaturan > Pengguna. Username 3 sampai 30 huruf (besar atau kecil), tanpa angka, spasi, atau simbol; email opsional.

## Identitas toko

Nama toko, alamat, telepon, dan penutup struk diubah master lewat **Pengaturan > Identitas Toko**. Sebelum pernah disimpan, nilai awal diambil dari `STORE_NAME`, `STORE_ADDRESS`, `STORE_PHONE`, dan `STORE_RECEIPT_FOOTER` di `.env`.

## Stok minimum otomatis

Setiap barang punya stok minimum (`items.min_stock`). Angka ini yang menentukan status Aman, Menipis, atau Habis di semua halaman. Di halaman **Stok Barang**, master mengatur mode per barang lewat tombol pensil di kolom Stok minimum:

- **Manual**: angka diisi sendiri.
- **Otomatis**: angka dihitung dari riwayat penjualan (ditandai badge Otomatis).

Arahkan kursor ke angka stok minimum untuk melihat rumus atau saran otomatisnya.

Rumus mode Otomatis:

```
stok minimum = dibulatkan ke atas( rata-rata terjual per hari × (lama tunggu + stok pengaman) )
```

Tombol **Pengaturan otomatis** di atas tabel (khusus master) berisi:

- **Referensi penjualan**: rata-rata dihitung dari penjualan 7, 15, atau 30 hari terakhir. 7 hari mengikuti tren terbaru, 30 hari lebih stabil. Kalau barang baru dijual lebih singkat dari periode itu, pembaginya jumlah hari sejak penjualan pertama.
- **Lama tunggu barang dari supplier** dan **stok pengaman**, dalam hari.
- Opsi **Ubah semua barang ke mode Otomatis**: semua barang Manual yang datanya cukup diubah ke Otomatis saat disimpan.

Nilai awal sebelum pernah disimpan: `STORE_SALES_PERIOD_DAYS=30`, `STORE_LEAD_TIME_DAYS=3`, dan `STORE_SAFETY_DAYS=2` di `.env`.

Kalau barang belum pernah terjual, atau penjualan pertamanya kurang dari 14 hari lalu (periode 7 hari: kurang dari 7 hari), datanya dianggap belum cukup dan angka manual terakhir tetap dipakai.

Contoh: terjual 240 sak dalam 30 hari = 8 sak/hari. Dengan lama tunggu 3 dan pengaman 2: 8 × (3 + 2) = 40 sak.

Barang mode Otomatis dihitung ulang:

- setiap hari pukul 00.30 oleh perintah `php artisan stock:reorder-points` (jadwal hanya berjalan kalau `php artisan schedule:work` aktif, atau cron menjalankan `php artisan schedule:run` setiap menit),
- setelah master menyimpan **Pengaturan otomatis**.

Perintah bisa juga dijalankan langsung:

```
php artisan stock:reorder-points
```

## Notifikasi stok menipis

Setiap kali stok barang berubah (penjualan, pembelian, penyesuaian, stock opname, hapus atau refund transaksi) atau stok minimumnya diubah, sistem mengecek status barang itu:

- **Habis**: stok 0 atau kurang.
- **Menipis**: stok sama dengan atau di bawah stok minimum.

Kalau habis atau menipis, semua user aktif (master dan admin) mendapat notifikasi, misalnya "Stok Semen Gresik 50kg menipis: sisa 3 sak (minimum 10)". Notifikasi yang sama tidak dikirim berulang di setiap transaksi selama yang lama belum dibaca. Kalau stok sudah aman lagi, misalnya setelah pembelian, notifikasinya otomatis ditandai dibaca.

Cara melihatnya:

- **Lonceng** di kanan atas, dengan angka merah jumlah yang belum dibaca. Klik salah satu notifikasi untuk membuka kartu stok barangnya.
- **Toast** di pojok kanan bawah setiap ada notifikasi baru.
- Halaman **Notifikasi** (link "Lihat semua" di lonceng, url /notifications) untuk semua riwayat notifikasi.

Browser menanyakan notifikasi baru ke server setiap 10 detik, jadi notifikasi dari user lain muncul paling lambat sekitar 10 detik kemudian. Saat tab browser tidak sedang dibuka, pengecekan berhenti sementara dan langsung jalan lagi begitu tab dibuka. Tidak perlu queue worker atau WebSocket.

## Data contoh

`php artisan migrate:fresh --seed` mengisi transaksi 30 hari terakhir (DummyTransactionSeeder) dan contoh fitur (FeatureDemoSeeder):

- Barang kategori Semen & Pasir dan Besi & Baja memakai stok minimum mode Otomatis. Barang lain tetap Manual, dengan saran otomatis saat kursor diarahkan ke angkanya.
- Gerinda Tangan 4 inch: barang baru mode Otomatis yang belum pernah terjual, jadi masih memakai angka manual.
- Penjualan seminggu terakhir lebih ramai, jadi mengganti referensi penjualan 7, 15, atau 30 hari di Pengaturan otomatis memberi angka berbeda.
- Lonceng berisi notifikasi menipis dan satu notifikasi habis (Palu Kambing). Notifikasi barang yang dibeli ulang di pertengahan bulan sudah berstatus dibaca.

---

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
