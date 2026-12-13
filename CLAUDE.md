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
- BR-19 (kunci periode setelah stock opname): transaksi bertanggal sebelum atau sama dengan finalisasi stock opname terakhir tidak bisa dibuat, dihapus, atau di-refund. Koreksinya lewat penyesuaian stok bertanggal hari ini. Tanggal pembelian dan penyesuaian dari form memakai jam saat disimpan, jadi yang bertanggal hari ini selalu boleh walaupun ada opname final hari ini (aturan validasi after_or_equal hari pertama yang terbuka). Cek lewat app/Support/PeriodLock (lockedUntil, isLocked, ensureOpen). Stock opname final hanya bisa dihapus kalau itu opname terakhir dan barangnya belum ada mutasi sesudahnya (StockOpname::canBeDeleted()).
- HPP memakai rata-rata tertimbang (HppCalculator::newAverage), hanya berubah saat pembelian.
- Stok minimum: items.min_stock satu-satunya batas untuk status Aman/Menipis/Habis, dashboard, dan laporan. Tidak ada di form barang: barang baru mulai 0 mode manual, hanya diatur master di halaman Stok Barang. items.min_stock_mode = manual (angka diisi master) atau auto. Mode auto mengisi min_stock lewat app/Services/ReorderPointCalculator: ceil(rata-rata terjual per hari × (lama tunggu + hari pengaman)). Rata-rata dari penjualan 7, 15, atau 30 hari terakhir sesuai store_settings.sales_period_days (pembagi = hari sejak penjualan pertama kalau lebih pendek dari periode). Barang yang belum pernah terjual atau penjualan pertamanya kurang dari 14 hari lalu (periode 7 hari: kurang dari 7 hari) tidak diubah. Periode, lama tunggu, hari pengaman, dan opsi "Ubah semua barang ke mode Otomatis" (ReorderPointCalculator::enableAutoForAll) diatur master lewat tombol "Pengaturan otomatis" di halaman Stok Barang (route stocks.reorder-settings); setelah disimpan, barang auto langsung dihitung ulang. Juga dihitung ulang setiap hari oleh php artisan stock:reorder-points.
- Notifikasi stok menipis: app/Services/LowStockNotifier::check($item) dipanggil setiap stok berubah (AbstractStockTransaction, StockReversal) dan setiap stok minimum berubah (StockController, ItemController, ReorderPointCalculator). Level habis kalau stok <= 0, menipis kalau stok <= min_stock. Dikirim ke semua user aktif lewat app/Notifications/LowStockNotification (channel database, tanpa antrean, ikut DB::transaction). Tidak dikirim ulang selama notifikasi barang dan level yang sama belum dibaca. Kalau stok aman lagi atau levelnya berubah, notifikasi lama ditandai dibaca. Lonceng di topbar (notifications/_bell) mengambil notifications/unread setiap 10 detik dan menampilkan toast untuk notifikasi baru.
- Setiap baris transaksi menyimpan harga dan cost_price saat itu.
- Jumlah dan stok bertipe decimal 2 angka di belakang koma. Uang decimal(15,2).
- Kode dokumen dibuat sistem: BRG-0001, PB-/PJ-/PY-/SO-YYYYMMDD-001 lewat CodeGenerator. Nomor urut = nomor terbesar hari ini + 1, diambil dari kode dokumen dan dari stock_movements.reference_code, jadi nomor dokumen yang sudah dihapus atau di-refund tidak pernah dipakai ulang.
- Penjualan tanpa data customer. Pembayaran: cash (ada kembalian), qris dan card (nomor referensi tidak wajib dan tidak ditampilkan di POS, kembalian 0).
- Role: master (pemilik toko, akses penuh) dan admin (karyawan). Halaman khusus master memakai middleware role:master. Di view cek dengan auth()->user()->isMaster(). Login memakai username dan password (bukan email), maksimal 5 percobaan per menit (throttle:5,1). User yang dinonaktifkan saat masih login langsung dikeluarkan oleh middleware active (EnsureUserIsActive) di grup route auth. Akun seeder: username master dan admin, password "password". Rincian per fitur ada di tabel Hak akses di bawah.

## Hak akses
| Fitur | Master | Admin |
|---|---|---|
| Dashboard | Semua kartu dan grafik omzet/laba kotor | Kartu stok dan jumlah nota, tanpa angka keuangan dan grafik |
| Data Master (barang, kategori, supplier) | Ya | Ya |
| Kelola Satuan, Kelola Alasan, Pengguna, Identitas Toko | Ya | Tidak |
| POS dan riwayat penjualan | Ya | Ya |
| Refund penjualan | Ya, konfirmasi dengan password sendiri | Tidak (route role:master, 403) |
| Pembelian | Buat dan hapus | Buat saja |
| Notifikasi stok menipis (lonceng dan halaman Notifikasi) | Ya | Ya |
| Stok Barang, Kartu Stok | Ya, termasuk ubah stok minimum dan mode Manual/Otomatis (tombol pensil) dan Pengaturan otomatis (periode penjualan, lama tunggu, stok pengaman, ubah semua ke Otomatis) | Ya, stok minimum dan mode hanya dilihat |
| Penyesuaian Stok | Buat dan hapus | Buat saja, detail tanpa HPP dan nilai Rupiah |
| Stock Opname | Buat, isi, finalisasi, hapus | Buat dan isi jumlah fisik, detail tanpa HPP dan nilai Rupiah |
| Laporan penjualan dan pembelian | Ya | Ya |
| Laporan stok | Ya, dengan HPP dan nilai stok | Ya, tanpa HPP, nilai, subtotal, dan total nilai |
| Laporan HPP, laba kotor, kerugian, hasil opname | Ya | Tidak (route role:master, 403) |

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

## Aturan tampilan
- Warna hanya dari variabel di public/css/app.css (--accent, --accent-hover, --accent-soft, --bg, --surface, --border, --text, --muted, warna stat-icon). Jangan menambah warna baru. Jarak, radius, dan bayangan memakai --radius, --radius-lg (kartu 16px), --shadow-sm, --shadow, --shadow-lg, --gap. Latar biru gradasi (kartu Omzet, Perlu perhatian, panel login) memakai --accent-gradient, dengan tombol putih transparan .btn-glass.
- Format angka dan tanggal selalu lewat app/Support/Format (alias Format di Blade): Format::rupiah($v) "Rp 125.000", Format::angka($v) "1.234" (hitungan bulat), Format::qty($v, $unit) "3,00 sak", Format::tanggal($d) "12/12/2026", Format::tanggalJam($d) "12/12/2026 15:40", Format::tanggalPanjang($d) "Sabtu, 12 Desember 2026", Format::waktuRelatif($d) "5 menit yang lalu", Format::persen($v) "+12,5%". Jangan number_format atau ->format() langsung di view (kecuali halaman laporan di resources/views/reports dan sales/receipt).
- Halaman laporan (resources/views/reports) sengaja tetap memakai tampilan lama: filter di kartu sendiri dengan isian kecil, tanpa x-filter-bar.
- Menu laporan (/reports): di atas Ringkasan bulan ini memakai x-stat-card (master: omzet, pembelian, HPP, laba kotor, kerugian; admin: jumlah nota dan dokumen pembelian), lalu Daftar laporan berupa tiga kartu grup Transaksi, Stok, Keuangan (grup pertama di daftar CARDS ReportController) berisi baris laporan yang bisa diklik.
- Laporan HPP (reports.hpp, khusus master) memakai format akuntansi dari kartu stok: persediaan awal + pembelian bersih ± penyesuaian ± selisih opname - persediaan akhir = HPP. Pembatalan BATAL-PB/PJ/PY/SO masuk ke komponen dokumen aslinya.
- Halaman daftar: x-page-header, lalu x-filter-bar (isian form-control-sm, pencarian diberi autofocus), lalu kartu berisi .table-responsive > table.table.table-hover, baris kosong x-empty-state, bawah tabel x-pagination.
- Kolom angka dan Rupiah memakai class text-end (otomatis rata kanan dan tabular-nums). Nama barang di tabel memakai class fw-semibold.
- Kolom Aksi selalu paling kanan (th class text-end) dan memakai x-row-actions: urutan Lihat, Ubah, Hapus, berupa tombol ikon kecil dengan tooltip. Aksi tambahan (Cetak struk, Kartu Stok) masuk slot x-row-actions sebagai tombol btn-icon-sm.
- Status apa pun (stok, opname, mode, metode bayar, peran, aktif, tipe kartu stok, notifikasi) memakai x-status-badge. Warna dan teks diatur di peta dalam komponen itu, jangan menulis class badge sendiri.
- Form: label di atas, class form-label required untuk isian wajib (tanda * merah), teks bantuan .form-text sebelum pesan error. Form pendek satu kartu dengan tombol di card-footer, form panjang dibagi beberapa kartu bersubjudul (card-header + span.card-subtitle). Tombol bawah selalu x-form-actions (Batal lalu Simpan, rata kanan). Bungkus form dengan class form-page supaya lebarnya terbatas.
- Halaman detail: x-page-header dengan breadcrumb dan tombol Kembali di kiri tombol aksi, kartu "Informasi ..." berisi div.info-grid dengan x-info-item, tabel baris, lalu ringkasan total di card-footer dengan div.totals > div.totals-row (baris akhir is-total).
- Konfirmasi tidak memakai confirm() browser. Tambahkan atribut data-confirm="pesan" di form (opsional data-confirm-title, data-confirm-button, data-confirm-variant). x-delete-button sudah memakainya.
- Semua form POST otomatis mengunci tombolnya dan menampilkan "Menyimpan..." (script di layouts/app). Ganti teksnya dengan data-loading-text di tombol, atau matikan dengan atribut data-no-lock di form (POS dan lonceng notifikasi).
- Pesan sukses x-alert hilang sendiri setelah 4 detik, pesan error tetap sampai ditutup.
- Sidebar: logo MOMOD dan nama toko di atas. Dashboard, Pembelian, dan Laporan link langsung, lainnya grup dropdown (Data Master, Penjualan, Stok, Pengaturan khusus master). Menu baru ditambah di array $menu pada layouts/app.blade.php.
- Topbar: tombol menu (HP), judul halaman dari @section('title'), lonceng notifikasi, dan menu user.
- Dashboard: sambutan tanpa latar dengan tombol Transaksi POS (btn-primary), kartu angka x-stat-card dengan perbandingan (DashboardService::percentChange), grafik garis dan 5 barang menipis di kiri, lalu kartu Perlu perhatian dan barang terlaris di kanan.

## Komponen Blade (resources/views/components)
| Komponen | Kegunaan |
|---|---|
| page-header | Judul, subjudul, breadcrumb (array label => url, null untuk halaman ini), slot tombol, create-url dan create-label |
| filter-bar | Kartu filter GET dengan tombol Terapkan dan Reset, slot after untuk teks bantuan |
| row-actions | Tombol Lihat, Ubah, Hapus di kolom Aksi (prop show, edit, delete, delete-message) |
| delete-button | Form hapus dengan modal konfirmasi (prop action, label, small, message) |
| active-switch | Saklar Aktif di form ubah data master, dengan input hidden 0 (prop checked, label, help) |
| confirm-modal | Modal konfirmasi bersama, sudah dipasang di layouts/app |
| status-badge | Badge status dari satu peta warna (prop status, label) |
| empty-state | Tampilan daftar kosong, di dalam tabel pakai prop colspan |
| pagination | Info "Menampilkan x sampai y dari z data" dan tombol halaman |
| info-item | Pasangan label dan nilai di halaman detail (prop label, wide) |
| form-actions | Tombol Batal dan Simpan di bawah form (prop cancel-url, submit-label, delete-form = id form hapus untuk tombol Hapus di kiri) |
| delete-form | Form hapus tanpa tombol dengan modal konfirmasi, ditaruh setelah form ubah (prop id, action, message) |
| input | Isian form dengan label, tanda wajib, help, dan pesan error |
| alert | Pesan sukses dan error dari session |
| locked-badge | Tanda dokumen terkunci BR-19 |
| stat-card | Kartu angka di dashboard (prop icon, tone, label, value, note, status, change, compare, inverse, primary untuk kartu biru, col untuk class kolom) |
| transaction-lines | Tabel baris barang di form pembelian (milik Dev B) |

## Modul Master Data vs modul Stok
- Halaman Master Data (Barang, Kategori, Supplier) hanya berisi data dasar. Jangan menampilkan stok saat ini, status stok, HPP, atau nilai stok di sana.
- Semua informasi stok tampil di modul Stok: Stok Barang (/stocks), Kartu Stok (/stock-cards), Penyesuaian Stok, Stock Opname.
- Alasan Penyesuaian tidak punya menu sendiri. Dikelola dari tombol "Kelola Alasan" di halaman Penyesuaian Stok (url /adjustment-reasons), dan menu Penyesuaian Stok tetap aktif saat halaman itu dibuka.
- Satuan juga tidak punya menu sendiri. Dikelola master dari tombol "Kelola Satuan" di halaman Barang (url /units), dan menu Barang tetap aktif saat halaman itu dibuka.
- Nonaktifkan sebagai pengganti hapus: kategori, supplier, barang, satuan, dan pengguna punya kolom is_active. Hapus hanya untuk data yang belum pernah dipakai; selebihnya nonaktifkan lewat saklar Aktif (x-active-switch) di form ubah, disimpan oleh method update. Form tambah tidak punya saklar (data baru selalu aktif). Daftar menampilkan kolom Status dan filter Status. Tombol Hapus data master juga hanya ada di form ubah (kiri bawah, lewat x-form-actions prop delete-form dan x-delete-form), tidak di tabel daftar. Barang hanya bisa dinonaktifkan kalau stoknya 0, dan otomatis aktif lagi kalau stoknya bertambah lewat transaksi atau pembatalan (refund, hapus penyesuaian, hapus atau finalisasi opname), diatur di AbstractStockTransaction::process dan StockReversal::run. Pengguna tidak bisa menonaktifkan dirinya sendiri. Mengaktifkan lagi selalu boleh.
- Data nonaktif tidak muncul di form transaksi dan form baru (form barang, pembelian, POS, penyesuaian, stock opname baru) dan ditolak saat disimpan. Di form ubah barang, kategori, supplier, atau satuan nonaktif yang sedang dipakai tetap tampil dengan label "(nonaktif)". Cukup where('is_active', true) langsung di query, tanpa scope atau trait.
- Data nonaktif tetap tampil di laporan, Kartu Stok (label "(nonaktif)"), dan riwayat transaksi. Stok Barang memakai filter Status barang (bawaan Aktif). Dashboard, notifikasi stok menipis, dan stok minimum otomatis hanya menghitung barang aktif.
- Kolom items.stock dan items.avg_cost tetap ada di database dan hanya diubah oleh kelas transaksi. items.min_stock dan items.min_stock_mode diubah master di halaman Stok Barang atau oleh ReorderPointCalculator.

## Pemilik file
Hanya ubah file milik sendiri. Kalau perlu perubahan di file orang lain, minta pemiliknya.
- Lead (Williams): app/Contracts (kecuali PaymentMethodInterface), app/Services/Stock (kecuali Adjustment dan Sale), app/Support, app/Exceptions, HppCalculator, RoleMiddleware dan EnsureUserIsActive, ReorderPointCalculator, LowStockNotifier, app/Notifications, NotificationController dan views notifications, app/Console/Commands, database/migrations, app/Models, database/seeders (data dasar dan FeatureDemoSeeder), database/data, layouts, components (kecuali transaction-lines, search, sort-link), auth, categories, items, units (Kelola Satuan), store-settings (Identitas Toko), purchases, opnames, users, ReportController dan views reports (menu laporan dengan ringkasan bulan ini dan template PDF), laporan stok, opname, dan HPP (HppReportController), routes/web.php
- Dev A (Gilbert): SaleTransaction, PaymentMethodInterface, app/Services/Payment, DummyTransactionSeeder, views pos, stocks (Stok Barang), stock-cards (Kartu Stok), StockController, StockCardController, laporan laba kotor dan kerugian
- Dev B (Ruben): AdjustmentTransaction, app/Services/Export, DashboardService, components transaction-lines, search, dan sort-link, views suppliers, sales (riwayat dan struk), adjustments, adjustment-reasons, dashboard, cetak nota, laporan penjualan dan pembelian
- File route: routes/master.php (Data Master), routes/transaksi.php (pembelian, POS, riwayat penjualan dan struk), routes/stok.php (stok barang, kartu stok, penyesuaian, opname, notifikasi), routes/laporan.php (semua laporan; penjualan, pembelian, dan stok untuk semua user, HPP, laba kotor, kerugian, dan hasil opname khusus master; nama route laporan lihat ReportController). Setiap orang hanya menambah route modulnya sendiri di blok yang diberi komentar nama pemilik.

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
