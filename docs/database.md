# Skema Database MOMOD

Salinan SRS bagian 7. Ini sumber kebenaran untuk migration dan model. Nama kolom, tipe, dan properti harus sama persis.

## 7.1 Ringkasan tabel

| No | Tabel | Isi | Modul |
|---|---|---|---|
| 1 | users | Akun pengguna dan perannya | Akses |
| 2 | categories | Kategori barang | Data master |
| 3 | suppliers | Pemasok barang | Data master |
| 4 | adjustment_reasons | Alasan penyesuaian stok | Data master |
| 5 | items | Data barang, stok, harga, HPP | Data master |
| 6 | purchases | Dokumen pembelian dari supplier | Pembelian |
| 7 | purchase_items | Baris barang pada pembelian | Pembelian |
| 8 | sales | Dokumen penjualan POS dan pembayarannya | Penjualan |
| 9 | sale_items | Baris barang pada penjualan | Penjualan |
| 10 | stock_adjustments | Dokumen penyesuaian stok | Penyesuaian |
| 11 | stock_adjustment_items | Baris barang pada penyesuaian | Penyesuaian |
| 12 | stock_opnames | Sesi stock opname (draft atau final) | Stock opname |
| 13 | stock_opname_items | Hasil hitung fisik per barang | Stock opname |
| 14 | stock_movements | Kartu stok: setiap perubahan stok | Semua modul transaksi |
| 15 | item_supplier | Supplier mana saja yang bisa memasok tiap barang | Data master |
| 16 | units | Daftar satuan barang (pilihan di form barang) | Data master |
| 17 | store_settings | Identitas toko (nama, alamat, telepon, penutup struk) dan pengaturan stok minimum otomatis (satu baris) | Pengaturan, Stok |

Tabel bawaan Laravel yang ikut dibuat tetapi tidak dihitung: notifications, sessions, cache, jobs, password_reset_tokens. Tabel notifications dipakai untuk notifikasi stok menipis (lihat 7.20). Semua tabel memakai engine InnoDB dengan charset utf8mb4.

## 7.2 Relasi antar tabel

| Tabel induk | Tabel anak | Jenis relasi | Keterangan |
|---|---|---|---|
| categories | items | Satu ke banyak | Satu kategori punya banyak barang |
| suppliers | items | Banyak ke banyak, lewat item_supplier | Satu barang bisa punya banyak supplier, satu supplier memasok banyak barang |
| suppliers | purchases | Satu ke banyak | Riwayat pembelian per supplier |
| users | purchases, sales, stock_adjustments, stock_opnames, stock_movements | Satu ke banyak | Petugas yang mencatat |
| purchases | purchase_items | Satu ke banyak | Dokumen dan baris barangnya |
| sales | sale_items | Satu ke banyak | Dokumen dan baris barangnya |
| adjustment_reasons | stock_adjustment_items | Satu ke banyak | Alasan setiap baris penyesuaian |
| stock_adjustments | stock_adjustment_items | Satu ke banyak | Dokumen dan baris barangnya |
| stock_opnames | stock_opname_items | Satu ke banyak | Sesi dan hasil hitung per barang |
| categories | stock_opnames | Satu ke banyak (opsional) | Kosong berarti opname semua barang |
| units | items | Satu ke banyak, lewat nama (units.name = items.unit) | Bukan foreign key: items.unit menyimpan teks nama satuan |
| items | purchase_items, sale_items, stock_adjustment_items, stock_opname_items, stock_movements | Satu ke banyak | Barang yang terlibat di setiap baris |

## 7.3 Tabel users

Akun yang bisa login ke MOMOD. Login memakai username dan password. Kolom username, role, dan is_active ditambahkan ke tabel bawaan Laravel.

| Kolom | Tipe data | Properti | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto increment | Primary key |
| name | VARCHAR(255) | NOT NULL | Nama pengguna |
| username | VARCHAR(30) | NOT NULL, UNIQUE | Dipakai untuk login. 3 sampai 30 huruf (besar atau kecil), tanpa angka, spasi, atau simbol |
| email | VARCHAR(255) | NULL, UNIQUE | Opsional, tidak dipakai untuk login |
| email_verified_at | TIMESTAMP | NULL | Bawaan Laravel, tidak dipakai |
| password | VARCHAR(255) | NOT NULL | Hash bcrypt |
| role | VARCHAR(20) | NOT NULL, DEFAULT admin | Isi: master (pemilik toko, akses penuh) atau admin (karyawan) |
| is_active | BOOLEAN | NOT NULL, DEFAULT true | User nonaktif tidak bisa login |
| remember_token | VARCHAR(100) | NULL | Bawaan Laravel |
| created_at, updated_at | TIMESTAMP | NULL | Diisi otomatis oleh Laravel |

## 7.4 Tabel categories

Pengelompokan barang, misalnya Semen & Pasir atau Besi & Baja.

| Kolom | Tipe data | Properti | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto increment | Primary key |
| name | VARCHAR(100) | NOT NULL, UNIQUE | Nama kategori |
| is_active | BOOLEAN | NOT NULL, DEFAULT true | false = nonaktif (pengganti hapus kalau sudah dipakai transaksi). Kategori nonaktif tidak muncul di pilihan form barang. Laporan, kartu stok, dan riwayat tetap menampilkannya |
| description | VARCHAR(255) | NULL | Keterangan singkat |
| created_at, updated_at | TIMESTAMP | NULL | Diisi otomatis oleh Laravel |

## 7.5 Tabel suppliers

Pemasok tempat toko membeli barang.

| Kolom | Tipe data | Properti | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto increment | Primary key |
| name | VARCHAR(150) | NOT NULL | Nama supplier |
| is_active | BOOLEAN | NOT NULL, DEFAULT true | false = nonaktif (pengganti hapus kalau sudah dipakai transaksi). Supplier nonaktif tidak muncul di pilihan form pembelian dan barang. Laporan, kartu stok, dan riwayat tetap menampilkannya |
| phone | VARCHAR(30) | NOT NULL | Nomor telepon atau WhatsApp |
| email | VARCHAR(150) | NULL | Email supplier |
| address | TEXT | NULL | Alamat |
| created_at, updated_at | TIMESTAMP | NULL | Diisi otomatis oleh Laravel |

## 7.6 Tabel adjustment_reasons

Daftar alasan penyesuaian stok. Data awal: Rusak, Hilang, Kedaluwarsa, Retur ke supplier, Koreksi tambah, Koreksi kurang.

| Kolom | Tipe data | Properti | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto increment | Primary key |
| name | VARCHAR(100) | NOT NULL, UNIQUE | Nama alasan |
| direction | VARCHAR(3) | NOT NULL | Isi: in (menambah stok) atau out (mengurangi stok) |
| is_loss | BOOLEAN | NOT NULL, DEFAULT false | true jika dihitung sebagai kerugian |
| created_at, updated_at | TIMESTAMP | NULL | Diisi otomatis oleh Laravel |

## 7.7 Tabel items

Data barang. Kolom stock dan avg_cost hanya diubah oleh kelas transaksi, tidak lewat form barang.

| Kolom | Tipe data | Properti | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto increment | Primary key |
| code | VARCHAR(20) | NOT NULL, UNIQUE | Kode otomatis BRG-0001 |
| name | VARCHAR(150) | NOT NULL | Nama barang |
| is_active | BOOLEAN | NOT NULL, DEFAULT true | false = nonaktif (pengganti hapus kalau sudah dipakai transaksi). Barang nonaktif tidak muncul di POS, pembelian, penyesuaian, dan opname baru. Hanya bisa dinonaktifkan kalau stok 0, dan otomatis aktif lagi kalau stoknya bertambah (refund, hapus penyesuaian, hapus atau finalisasi opname). Laporan, kartu stok, dan riwayat tetap menampilkannya |
| category_id | BIGINT UNSIGNED | NOT NULL, FK ke categories.id | Kategori barang |
| unit | VARCHAR(20) | NOT NULL | Nama satuan terkecil dari tabel units, misalnya sak, batang, kg, meter |
| stock | DECIMAL(12,2) | NOT NULL, DEFAULT 0 | Stok saat ini |
| min_stock | DECIMAL(12,2) | NOT NULL, DEFAULT 0 | Batas stok menipis, satu-satunya batas untuk status Aman/Menipis/Habis. Tidak ada di form barang: barang baru mulai 0 mode manual, diatur master di halaman Stok Barang |
| min_stock_mode | VARCHAR(10) | NOT NULL, DEFAULT manual | Isi: manual (min_stock diisi master) atau auto (min_stock dihitung ReorderPointCalculator dari riwayat penjualan) |
| buy_price | DECIMAL(15,2) | NOT NULL, DEFAULT 0 | Harga beli terakhir (BR-12) |
| avg_cost | DECIMAL(15,2) | NOT NULL, DEFAULT 0 | HPP rata-rata tertimbang (BR-14) |
| sell_price | DECIMAL(15,2) | NOT NULL | Harga jual, minimal sama dengan buy_price |
| image_path | VARCHAR(255) | NULL | Lokasi file gambar di storage |
| created_at, updated_at | TIMESTAMP | NULL | Diisi otomatis oleh Laravel |

Supplier barang tidak disimpan di tabel items, tetapi di tabel item_supplier (lihat 7.17).

## 7.8 Tabel purchases

Dokumen pembelian barang dari supplier.

| Kolom | Tipe data | Properti | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto increment | Primary key |
| code | VARCHAR(30) | NOT NULL, UNIQUE | Kode PB-YYYYMMDD-001. Nomor urut tidak pernah dipakai ulang walaupun dokumennya dihapus atau di-refund (lihat CodeGenerator) |
| supplier_id | BIGINT UNSIGNED | NOT NULL, FK ke suppliers.id | Supplier |
| user_id | BIGINT UNSIGNED | NOT NULL, FK ke users.id | Petugas yang mencatat |
| purchase_date | DATETIME | NOT NULL | Tanggal pembelian dari form, jamnya memakai jam saat disimpan (sama seperti adjustment_date) |
| supplier_invoice | VARCHAR(50) | NULL | Nomor nota dari supplier |
| total | DECIMAL(15,2) | NOT NULL, DEFAULT 0 | Jumlah semua subtotal |
| note | TEXT | NULL | Catatan |
| created_at, updated_at | TIMESTAMP | NULL | Diisi otomatis oleh Laravel |

## 7.9 Tabel purchase_items

Baris barang pada satu dokumen pembelian.

| Kolom | Tipe data | Properti | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto increment | Primary key |
| purchase_id | BIGINT UNSIGNED | NOT NULL, FK ke purchases.id | Dokumen pembelian |
| item_id | BIGINT UNSIGNED | NOT NULL, FK ke items.id | Barang |
| quantity | DECIMAL(12,2) | NOT NULL | Jumlah beli, lebih dari 0 |
| price | DECIMAL(15,2) | NOT NULL | Harga beli per satuan saat itu |
| subtotal | DECIMAL(15,2) | NOT NULL | quantity x price |
| created_at, updated_at | TIMESTAMP | NULL | Diisi otomatis oleh Laravel |

## 7.10 Tabel sales

Dokumen penjualan dari halaman POS, termasuk pembayarannya. Tidak menyimpan data customer.

| Kolom | Tipe data | Properti | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto increment | Primary key |
| code | VARCHAR(30) | NOT NULL, UNIQUE | Kode PJ-YYYYMMDD-001. Nomor urut tidak pernah dipakai ulang walaupun dokumennya dihapus atau di-refund (lihat CodeGenerator) |
| user_id | BIGINT UNSIGNED | NOT NULL, FK ke users.id | Kasir |
| sale_date | DATETIME | NOT NULL | Tanggal dan jam penjualan |
| subtotal | DECIMAL(15,2) | NOT NULL | Jumlah semua baris |
| discount | DECIMAL(15,2) | NOT NULL, DEFAULT 0 | Diskon per transaksi dalam Rupiah |
| grand_total | DECIMAL(15,2) | NOT NULL | subtotal dikurangi discount, tidak boleh negatif |
| payment_method | VARCHAR(10) | NOT NULL | Isi: cash, qris, atau card |
| paid_amount | DECIMAL(15,2) | NOT NULL | Uang diterima (cash) atau sama dengan grand_total |
| change_amount | DECIMAL(15,2) | NOT NULL, DEFAULT 0 | Kembalian, hanya untuk cash |
| payment_reference | VARCHAR(50) | NULL | Wajib untuk qris dan card |
| created_at, updated_at | TIMESTAMP | NULL | Diisi otomatis oleh Laravel |

## 7.11 Tabel sale_items

Baris barang pada satu penjualan. cost_price dipakai untuk menghitung HPP dan laba kotor.

| Kolom | Tipe data | Properti | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto increment | Primary key |
| sale_id | BIGINT UNSIGNED | NOT NULL, FK ke sales.id | Dokumen penjualan |
| item_id | BIGINT UNSIGNED | NOT NULL, FK ke items.id | Barang |
| quantity | DECIMAL(12,2) | NOT NULL | Jumlah jual, tidak melebihi stok |
| price | DECIMAL(15,2) | NOT NULL | Harga jual per satuan saat itu |
| cost_price | DECIMAL(15,2) | NOT NULL | HPP per satuan saat itu (BR-15) |
| subtotal | DECIMAL(15,2) | NOT NULL | quantity x price |
| created_at, updated_at | TIMESTAMP | NULL | Diisi otomatis oleh Laravel |

## 7.12 Tabel stock_adjustments

Dokumen penyesuaian stok di luar jual beli. Alasan tidak disimpan di dokumen, tetapi di setiap baris (7.13), jadi satu dokumen bisa berisi beberapa alasan.

| Kolom | Tipe data | Properti | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto increment | Primary key |
| code | VARCHAR(30) | NOT NULL, UNIQUE | Kode PY-YYYYMMDD-001. Nomor urut tidak pernah dipakai ulang walaupun dokumennya dihapus atau di-refund (lihat CodeGenerator) |
| user_id | BIGINT UNSIGNED | NOT NULL, FK ke users.id | Petugas |
| adjustment_date | DATETIME | NOT NULL | Tanggal penyesuaian (dipilih di form, jamnya jam simpan) |
| note | TEXT | NOT NULL | Catatan wajib (BR-10) |
| evidence_image | VARCHAR(255) | NULL | Lokasi foto bukti |
| created_at, updated_at | TIMESTAMP | NULL | Diisi otomatis oleh Laravel |

## 7.13 Tabel stock_adjustment_items

Baris barang pada satu penyesuaian. Arah (tambah atau kurang) diambil dari alasan di baris itu. Nilai kerugian = quantity x cost_price untuk baris yang alasannya is_loss.

| Kolom | Tipe data | Properti | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto increment | Primary key |
| stock_adjustment_id | BIGINT UNSIGNED | NOT NULL, FK ke stock_adjustments.id | Dokumen penyesuaian |
| item_id | BIGINT UNSIGNED | NOT NULL, FK ke items.id | Barang |
| adjustment_reason_id | BIGINT UNSIGNED | NOT NULL, FK ke adjustment_reasons.id | Alasan baris ini |
| quantity | DECIMAL(12,2) | NOT NULL | Jumlah yang ditambah atau dikurangi, lebih dari 0 |
| cost_price | DECIMAL(15,2) | NOT NULL | HPP per satuan saat itu |
| created_at, updated_at | TIMESTAMP | NULL | Diisi otomatis oleh Laravel |

## 7.14 Tabel stock_opnames

Sesi stock opname. Dibuat sebagai draft, lalu difinalisasi master.

| Kolom | Tipe data | Properti | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto increment | Primary key |
| code | VARCHAR(30) | NOT NULL, UNIQUE | Kode SO-YYYYMMDD-001. Nomor urut tidak pernah dipakai ulang walaupun dokumennya dihapus atau di-refund (lihat CodeGenerator) |
| user_id | BIGINT UNSIGNED | NOT NULL, FK ke users.id | Pembuat sesi |
| category_id | BIGINT UNSIGNED | NULL, FK ke categories.id | Kosong berarti semua barang |
| status | VARCHAR(10) | NOT NULL, DEFAULT draft | Isi: draft atau final |
| finalized_by | BIGINT UNSIGNED | NULL, FK ke users.id | Master yang memfinalisasi |
| finalized_at | DATETIME | NULL | Waktu finalisasi |
| note | TEXT | NULL | Catatan |
| created_at, updated_at | TIMESTAMP | NULL | Diisi otomatis oleh Laravel |

## 7.15 Tabel stock_opname_items

Hasil hitung fisik per barang dalam satu sesi opname.

| Kolom | Tipe data | Properti | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto increment | Primary key |
| stock_opname_id | BIGINT UNSIGNED | NOT NULL, FK ke stock_opnames.id | Sesi opname |
| item_id | BIGINT UNSIGNED | NOT NULL, FK ke items.id | Barang |
| system_qty | DECIMAL(12,2) | NOT NULL | Stok sistem saat draft dibuat |
| physical_qty | DECIMAL(12,2) | NULL | Hasil hitung fisik, diisi admin atau master |
| difference | DECIMAL(12,2) | NULL | physical_qty dikurangi system_qty, diisi saat final |
| cost_price | DECIMAL(15,2) | NULL | HPP per satuan saat final |
| created_at, updated_at | TIMESTAMP | NULL | Diisi otomatis oleh Laravel |

## 7.16 Tabel stock_movements

Kartu stok. Satu baris untuk setiap perubahan stok dari modul mana pun (BR-18). Hanya ditambah, tidak pernah diubah atau dihapus.

| Kolom | Tipe data | Properti | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto increment | Primary key |
| item_id | BIGINT UNSIGNED | NOT NULL, FK ke items.id | Barang |
| user_id | BIGINT UNSIGNED | NOT NULL, FK ke users.id | Petugas |
| type | VARCHAR(20) | NOT NULL | Isi: purchase, sale, adjustment, opname, atau void (pembatalan: hapus pembelian, refund penjualan, hapus penyesuaian, atau hapus opname final) |
| reference_code | VARCHAR(30) | NOT NULL | Kode dokumen sumber, misalnya PJ-20261125-001 |
| qty_in | DECIMAL(12,2) | NOT NULL, DEFAULT 0 | Jumlah masuk |
| qty_out | DECIMAL(12,2) | NOT NULL, DEFAULT 0 | Jumlah keluar |
| stock_before | DECIMAL(12,2) | NOT NULL | Stok sebelum perubahan |
| stock_after | DECIMAL(12,2) | NOT NULL | Stok sesudah perubahan (saldo) |
| cost_price | DECIMAL(15,2) | NOT NULL | HPP per satuan saat itu |
| created_at, updated_at | TIMESTAMP | NULL | Diisi otomatis oleh Laravel |

Indeks tambahan: stock_movements(item_id, created_at) untuk kartu stok dan grafik dashboard, serta kolom tanggal di setiap tabel dokumen untuk filter laporan. Foreign key memakai aturan bawaan (restrict), karena data yang sudah dipakai transaksi tidak boleh dihapus (BR-08).

## 7.17 Tabel item_supplier

Tabel penghubung barang dan supplier (banyak ke banyak). Barang hanya bisa dibeli dari supplier yang tercatat di sini.

| Kolom | Tipe data | Properti | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto increment | Primary key |
| item_id | BIGINT UNSIGNED | NOT NULL, FK ke items.id | Barang |
| supplier_id | BIGINT UNSIGNED | NOT NULL, FK ke suppliers.id | Supplier yang bisa memasok barang itu |
| created_at, updated_at | TIMESTAMP | NULL | Diisi otomatis oleh Laravel |

Pasangan (item_id, supplier_id) bersifat UNIQUE.

## 7.18 Tabel units

Daftar satuan yang bisa dipilih di form barang. Dikelola master lewat tombol "Kelola Satuan" di halaman Barang (url /units).

| Kolom | Tipe data | Properti | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto increment | Primary key |
| name | VARCHAR(20) | NOT NULL, UNIQUE | Nama satuan, misalnya sak, kg, batang |
| is_active | BOOLEAN | NOT NULL, DEFAULT true | false = nonaktif (pengganti hapus kalau sudah dipakai transaksi). Satuan nonaktif tidak muncul di pilihan form barang. Laporan, kartu stok, dan riwayat tetap menampilkannya |
| created_at, updated_at | TIMESTAMP | NULL | Diisi otomatis oleh Laravel |

items.unit tetap menyimpan teks nama satuan, bukan id. Satuan yang masih dipakai barang tidak bisa dihapus. Kalau nama satuan diubah, items.unit yang memakai nama lama ikut diganti.

## 7.19 Tabel store_settings

Identitas toko yang tampil di sidebar, halaman login, struk penjualan, dan kop PDF laporan, diubah master lewat Pengaturan > Identitas Toko (url /store-settings). Kolom lead_time_days, safety_days, dan sales_period_days diubah master lewat tombol Pengaturan otomatis di halaman Stok Barang. Tabel ini hanya berisi satu baris.

| Kolom | Tipe data | Properti | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto increment | Primary key |
| name | VARCHAR(100) | NOT NULL | Nama toko |
| address | VARCHAR(255) | NULL | Alamat; kosong berarti tidak ditampilkan |
| phone | VARCHAR(30) | NULL | Telepon; kosong berarti tidak ditampilkan |
| receipt_footer | VARCHAR(150) | NULL | Kalimat penutup di bawah struk |
| lead_time_days | SMALLINT UNSIGNED | NOT NULL, DEFAULT 3 | Lama tunggu barang dari supplier (hari), 1 sampai 90. Untuk stok minimum otomatis |
| safety_days | SMALLINT UNSIGNED | NOT NULL, DEFAULT 2 | Stok pengaman (hari), 0 sampai 60. Untuk stok minimum otomatis |
| sales_period_days | TINYINT UNSIGNED | NOT NULL, DEFAULT 30 | Referensi penjualan untuk rata-rata per hari: 7, 15, atau 30 hari terakhir |
| created_at, updated_at | TIMESTAMP | NULL | Diisi otomatis oleh Laravel |

Dibaca lewat StoreSetting::current(). Selama tabel masih kosong, dipakai nilai awal dari config/store.php (STORE_NAME, STORE_ADDRESS, STORE_PHONE, STORE_RECEIPT_FOOTER, STORE_LEAD_TIME_DAYS, STORE_SAFETY_DAYS, STORE_SALES_PERIOD_DAYS di .env). Baris pertama baru dibuat saat master menyimpan form.

## 7.20 Tabel notifications (bawaan Laravel)

Dipakai untuk notifikasi stok menipis dan habis. Dibuat oleh migration bawaan Laravel, tidak termasuk 17 tabel di atas. Diisi oleh LowStockNotifier lewat kelas App\Notifications\LowStockNotification (channel database, tanpa antrean). Satu baris = satu notifikasi untuk satu user.

| Kolom | Tipe data | Properti | Keterangan |
|---|---|---|---|
| id | CHAR(36) | PK, UUID | Dibuat otomatis oleh Laravel |
| type | VARCHAR(255) | NOT NULL | Nama kelas notifikasi: App\Notifications\LowStockNotification |
| notifiable_type | VARCHAR(255) | NOT NULL | Selalu App\Models\User |
| notifiable_id | BIGINT UNSIGNED | NOT NULL | Id user penerima |
| data | TEXT | NOT NULL | JSON: item_id, item_code, item_name, unit, stock, min_stock, level (menipis atau habis), message |
| read_at | TIMESTAMP | NULL | Kapan dibaca. NULL berarti belum dibaca |
| created_at, updated_at | TIMESTAMP | NULL | Diisi otomatis oleh Laravel |

Aturan pengisian:
- Dikirim ke semua user aktif (is_active = 1) saat stok barang <= 0 (level habis) atau stok <= min_stock (level menipis).
- User yang masih punya notifikasi belum dibaca untuk barang dan level yang sama tidak dikirimi lagi.
- Kalau level berubah (menipis menjadi habis) atau stok kembali aman, notifikasi lama barang itu diisi read_at.
- Isi data disimpan saat notifikasi dibuat, jadi angka stok di pesan tidak ikut berubah.
