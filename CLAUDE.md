# MOMOD: konteks proyek untuk asisten AI

File ini dibaca oleh asisten AI (Claude Code, Cursor, Copilot, ChatGPT) sebelum menulis kode.
Kalau AI yang kamu pakai tidak membaca file ini otomatis, tempel isinya di awal percakapan.

## Tentang proyek
- MOMOD adalah sistem manajemen inventaris dan POS untuk Toko Bangunan XYZ (studi kasus fiktif).
- Proyek UAS mata kuliah Pemrograman Berorientasi Objek (PBO). Penilaian utama: konsep OOP terlihat jelas di kelas buatan sendiri, dan fitur berjalan.
- Tim 3 orang: Lead (Williams), Dev A (Gilbert), Dev B (Ruben). Setiap orang harus bisa menjelaskan kodenya sendiri baris per baris ke dosen.
- Acuan lengkap: Google Doc tim (PRD, SRS, Panduan Teknis). Kalau ada yang bertentangan, Panduan Teknis yang dipakai.

## Stack
- Laravel versi stabil terbaru, PHP 8.3, MySQL 8.
- Bootstrap 5, Bootstrap Icons, dan Chart.js lewat CDN. Tanpa Vite, tanpa npm build.
- Paket tambahan hanya: barryvdh/laravel-dompdf, maatwebsite/excel, Sanctum (Tahap 2).
- Bahasa: nama class, method, variabel, dan kolom dalam bahasa Inggris. Teks yang dilihat pengguna (label, pesan sukses, pesan error) dalam Bahasa Indonesia.

## Aturan coding (wajib)
Pakai yang dasar:
- Route::resource dan controller biasa
- Validasi dengan $request->validate([...]) di controller
- Eloquent, relasi belongsTo dan hasMany (belongsToMany hanya untuk barang–supplier), with(), when(), paginate(10)->withQueryString()
- Blade: @extends('layouts.app'), @section('content'), komponen di resources/views/components
- DB::transaction() saat menyimpan transaksi
- Pesan ke pengguna lewat ->with('success', '...') atau ->with('error', '...')

Jangan pakai (terlalu advance untuk mata kuliah ini):
- Repository pattern, service container binding manual, trait atau scope generik buatan sendiri
- Event, listener, queue, job, WebSocket
- Livewire, Inertia, Vue, React, Alpine
- FormRequest class (cukup $request->validate)
- Paket Composer atau npm lain tanpa persetujuan Lead

## Aturan bisnis yang tidak boleh dilanggar
- Stok barang HANYA berubah lewat kelas transaksi di app/Services/Stock (PurchaseTransaction, SaleTransaction, AdjustmentTransaction, OpnameTransaction). Controller tidak boleh mengubah $item->stock langsung. Form barang tidak punya input stok.
- Setiap perubahan stok dicatat di tabel stock_movements lewat StockMovement::record(). Kelas transaksi sudah melakukannya.
- Stok tidak boleh negatif. Transaksi yang tersimpan tidak bisa diedit atau dihapus, kecuali hapus pembelian (khusus master), refund penjualan (khusus master, konfirmasi password sendiri), hapus penyesuaian (khusus master), dan hapus stock opname (khusus master; draft langsung dihapus). Semuanya lewat StockReversal, yang mencatat kartu stok dengan type void ("Pembatalan") dan kode BATAL-<kode dokumen>.
- BR-19 (kunci periode setelah stock opname): transaksi bertanggal sebelum atau sama dengan finalisasi stock opname terakhir tidak bisa dibuat, dihapus, atau di-refund. Koreksinya lewat penyesuaian stok bertanggal hari ini. Cek lewat app/Support/PeriodLock (lockedUntil, isLocked, ensureOpen). Stock opname final hanya bisa dihapus kalau itu opname terakhir dan barangnya belum ada mutasi sesudahnya (StockOpname::canBeDeleted()).
- HPP memakai rata-rata tertimbang (HppCalculator::newAverage), hanya berubah saat pembelian.
- Stok minimum: items.min_stock satu-satunya batas untuk status Aman/Menipis/Habis, dashboard, dan laporan. items.min_stock_mode = manual (angka diisi master) atau auto. Mode auto mengisi min_stock lewat app/Services/ReorderPointCalculator: ceil(rata-rata terjual per hari × (lama tunggu + hari pengaman)). Rata-rata dari penjualan 7, 15, atau 30 hari terakhir sesuai store_settings.sales_period_days (pembagi = hari sejak penjualan pertama kalau lebih pendek dari periode). Barang yang belum pernah terjual atau penjualan pertamanya kurang dari 14 hari lalu (periode 7 hari: kurang dari 7 hari) tidak diubah. Periode, lama tunggu, hari pengaman, dan opsi "Ubah semua barang ke mode Otomatis" (ReorderPointCalculator::enableAutoForAll) diatur master lewat tombol "Pengaturan otomatis" di halaman Stok Barang (route stocks.reorder-settings); setelah disimpan, barang auto langsung dihitung ulang. Juga dihitung ulang setiap hari oleh php artisan stock:reorder-points.
- Setiap baris transaksi menyimpan harga dan cost_price saat itu.
- Jumlah dan stok bertipe decimal 2 angka di belakang koma. Uang decimal(15,2).
- Kode dokumen dibuat sistem: BRG-0001, PB-/PJ-/PY-/SO-YYYYMMDD-001 lewat CodeGenerator.
- Penjualan tanpa data customer. Pembayaran: cash (ada kembalian), qris dan card (nomor referensi tidak wajib dan tidak ditampilkan di POS, kembalian 0).
- Role: master (pemilik toko, akses penuh) dan admin (karyawan). Halaman khusus master memakai middleware role:master. Di view cek dengan auth()->user()->isMaster(). Login memakai username dan password (bukan email). Akun seeder: username master dan admin, password "password". Rincian per fitur ada di tabel Hak akses di bawah.

## Hak akses
| Fitur | Master | Admin |
|---|---|---|
| Dashboard | Semua kartu dan grafik omzet/laba kotor | Kartu stok dan jumlah nota, tanpa angka keuangan dan grafik |
| Data Master (barang, kategori, supplier) | Ya | Ya |
| Kelola Satuan, Kelola Alasan, Pengguna, Identitas Toko | Ya | Tidak |
| POS dan riwayat penjualan | Ya | Ya |
| Refund penjualan | Ya, konfirmasi dengan password sendiri | Tidak (route role:master, 403) |
| Pembelian | Buat dan hapus | Buat saja |
| Stok Barang, Kartu Stok | Ya, termasuk ubah stok minimum dan mode Manual/Otomatis (tombol pensil) dan Pengaturan otomatis (periode penjualan, lama tunggu, stok pengaman, ubah semua ke Otomatis) | Ya, stok minimum dan mode hanya dilihat |
| Penyesuaian Stok | Buat dan hapus | Buat saja |
| Stock Opname | Buat, isi, finalisasi, hapus | Buat dan isi jumlah fisik |
| Laporan penjualan dan pembelian | Ya | Ya |
| Laporan stok | Ya, dengan HPP dan nilai stok | Ya, tanpa HPP, nilai, subtotal, dan total nilai |
| Laporan laba kotor, kerugian, hasil opname | Ya | Tidak (route role:master, 403) |

## Database (17 tabel)
users, categories, suppliers, adjustment_reasons, units, items,
purchases + purchase_items, sales + sale_items,
stock_adjustments + stock_adjustment_items, stock_opnames + stock_opname_items,
stock_movements, item_supplier (penghubung barang dan supplier, banyak ke banyak),
store_settings (satu baris: identitas toko diubah di Pengaturan > Identitas Toko, pengaturan stok minimum otomatis diubah di Stok Barang).
items.unit menyimpan teks nama satuan dari tabel units (bukan id).
Detail kolom, tipe, dan properti ada di `docs/database.md` (salinan SRS bagian 7). Baca file itu sebelum membuat migration, model, seeder, atau query. Jangan menambah atau mengganti nama kolom tanpa Lead.

## Lapisan OOP inti (milik Lead, jangan diubah tanpa Lead)
Kode lengkapnya ada di `docs/oop.md` (salinan Panduan Teknis bagian 4). Baca file itu sebelum menulis kelas transaksi, payment, atau exporter.
- app/Contracts: StockTransactionInterface, ExporterInterface (Lead), PaymentMethodInterface (Dev A)
- app/Services/Stock/AbstractStockTransaction: template process() yang memanggil validate(), createHeader(), apply(), createLine(), afterLines()
- Turunan: PurchaseTransaction, OpnameTransaction (Lead), SaleTransaction (Dev A), AdjustmentTransaction (Dev B)
- StockTransactionFactory::make($type, $user, $data)
- StockReversal::run($user, $code, $changes): membatalkan pengaruh transaksi ke stok (lihat docs/oop.md bagian 4.5)
- app/Support/CodeGenerator, app/Support/PeriodLock (BR-19, lihat docs/oop.md bagian 4.6), app/Services/HppCalculator, app/Services/ReorderPointCalculator (stok minimum otomatis)
- app/Exceptions: InsufficientStockException, InvalidOpnameException
Kelas turunan baru cukup meng-override method abstract. Jangan menyalin ulang logika process().

## Modul Master Data vs modul Stok
- Halaman Master Data (Barang, Kategori, Supplier) hanya berisi data dasar. Jangan menampilkan stok saat ini, status stok, HPP, atau nilai stok di sana.
- Semua informasi stok tampil di modul Stok: Stok Barang (/stocks), Kartu Stok (/stock-cards), Penyesuaian Stok, Stock Opname.
- Alasan Penyesuaian tidak punya menu sendiri. Dikelola dari tombol "Kelola Alasan" di halaman Penyesuaian Stok (url /adjustment-reasons), dan menu Penyesuaian Stok tetap aktif saat halaman itu dibuka.
- Satuan juga tidak punya menu sendiri. Dikelola master dari tombol "Kelola Satuan" di halaman Barang (url /units), dan menu Barang tetap aktif saat halaman itu dibuka.
- Kolom items.stock dan items.avg_cost tetap ada di database dan hanya diubah oleh kelas transaksi. items.min_stock dan items.min_stock_mode diubah master di halaman Stok Barang atau oleh ReorderPointCalculator.

## Pemilik file
Hanya ubah file milik sendiri. Kalau perlu perubahan di file orang lain, minta pemiliknya.
- Lead (Williams): app/Contracts (kecuali PaymentMethodInterface), app/Services/Stock (kecuali Adjustment dan Sale), app/Support, app/Exceptions, HppCalculator, ReorderPointCalculator, app/Console/Commands, RoleMiddleware, database/migrations, app/Models, database/seeders (data dasar), database/data, layouts, components (kecuali transaction-lines, search, sort-link), auth, categories, items, units (Kelola Satuan), store-settings (Identitas Toko), purchases, opnames, users, ReportController dan views reports (menu laporan dan template PDF), laporan stok dan opname, routes/web.php
- Dev A (Gilbert): SaleTransaction, PaymentMethodInterface, app/Services/Payment, LowStockNotifier, LowStockAlert, DummyTransactionSeeder, views pos, notifications, stocks (Stok Barang), stock-cards (Kartu Stok), StockController, StockCardController, laporan laba kotor dan kerugian
- Dev B (Ruben): AdjustmentTransaction, app/Services/Export, DashboardService, components transaction-lines, search, dan sort-link, views suppliers, sales (riwayat dan struk), adjustments, adjustment-reasons, dashboard, cetak nota, laporan penjualan dan pembelian
- File route: routes/master.php (Data Master), routes/transaksi.php (pembelian, POS, riwayat penjualan dan struk), routes/stok.php (stok barang, kartu stok, penyesuaian, opname), routes/laporan.php (semua laporan; penjualan, pembelian, dan stok untuk semua user, laba kotor, kerugian, dan hasil opname khusus master; nama route laporan lihat ReportController). Setiap orang hanya menambah route modulnya sendiri di blok yang diberi komentar nama pemilik.

## Cara kerja dengan AI
1. Satu sesi AI = satu kartu Trello. Kerja selalu di branch nama sendiri: williams, gilbert, atau ruben.
2. Minta AI menjelaskan rencana (file apa saja yang dibuat atau diubah) sebelum menulis kode.
3. AI hanya boleh menyentuh file yang disebut di prompt.
4. Setelah kode jadi: jalankan, tes manual sesuai "Selesai jika" di kartu, baru commit.
5. Minta AI menjelaskan kodenya dengan bahasa sederhana sampai kamu paham. Kode yang tidak bisa kamu jelaskan jangan di-commit.
6. Jangan tempel isi file .env, password, atau token ke AI.

## Perintah yang sering dipakai
- php artisan serve
- php artisan migrate:fresh --seed
- php artisan test
- php artisan stock:reorder-points (hitung ulang stok minimum mode otomatis; terjadwal harian 00.30, aktif kalau php artisan schedule:work berjalan)
- git checkout <nama-kamu> lalu git pull origin main (setiap mulai kerja, supaya dapat kode terbaru tim)
- git push origin <nama-kamu>, lalu buka Pull Request ke main di GitHub

## Aturan Git
- Branch: main (gabungan, protected) dan satu branch per orang: williams, gilbert, ruben.
- Jangan commit langsung ke main. Semua perubahan masuk lewat Pull Request dari branch nama sendiri.
- Setelah PR di-merge, anggota lain menjalankan git pull origin main di branch masing-masing.
