# MOMOD

Sistem manajemen inventaris dan POS untuk Toko Bangunan XYZ (proyek UAS Pemrograman Berorientasi Objek).

Versi online: https://momod.online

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

## Tim

- Williams (Lead)
- Gilbert
- Ruben
