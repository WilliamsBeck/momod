# Pola CRUD data master

Acuan untuk semua halaman data master (kategori, supplier, alasan penyesuaian, pengguna).
Contoh lengkap: CRUD Kategori (Williams). File-filenya:

| File | Isi |
|---|---|
| `app/Http/Controllers/CategoryController.php` | 7 method resource |
| `routes/master.php` | `Route::resource(...)` di blok nama pemilik |
| `resources/views/categories/index.blade.php` | Tabel, pencarian, pagination |
| `resources/views/categories/_form.blade.php` | Isi form, dipakai create dan edit |
| `resources/views/categories/create.blade.php` | Bungkus form tambah (POST) |
| `resources/views/categories/edit.blade.php` | Bungkus form ubah (PUT) |
| `resources/views/categories/show.blade.php` | Detail dan data terkait |

Data master **tidak memakai service**. Controller langsung memakai model, karena tidak ada stok yang berubah.

## 1. Buat controller

```
php artisan make:controller SupplierController --resource --model=Supplier
```

## 2. Daftarkan route

Di `routes/master.php`, tulis di blok nama kamu sendiri:

```php
use App\Http\Controllers\SupplierController;

// ===== Ruben (Dev B): supplier =====
Route::resource('suppliers', SupplierController::class);
```

Satu baris ini membuat 7 route: `suppliers.index`, `.create`, `.store`, `.show`, `.edit`, `.update`, `.destroy`. Cek dengan `php artisan route:list --path=suppliers`.

## 3. Controller

### index: daftar, pencarian, pagination

```php
public function index(Request $request)
{
    $categories = Category::withCount('items')
        ->when($request->q, fn ($query, $q) => $query->where('name', 'like', "%{$q}%"))
        ->orderBy('name')
        ->paginate(10)
        ->withQueryString();

    return view('categories.index', compact('categories'));
}
```

- `withCount('items')`: menambah kolom `items_count` (jumlah barang) tanpa query tambahan per baris.
- `when($request->q, ...)`: filter hanya dijalankan kalau `?q=` diisi.
- `paginate(10)->withQueryString()`: 10 data per halaman, dan link halaman ikut membawa `?q=`.

### store dan update: validasi lalu simpan

```php
public function store(Request $request)
{
    $data = $request->validate([
        'name' => 'required|string|max:100|unique:categories,name',
        'description' => 'nullable|string|max:255',
    ]);

    // Kiri = nama kolom di tabel categories, kanan = isian dari form
    Category::create([
        'name' => $data['name'],
        'description' => $data['description'] ?? null,
    ]);

    return redirect()->route('categories.index')->with('success', 'Kategori berhasil ditambahkan.');
}

public function update(Request $request, Category $category)
{
    $data = $request->validate([
        // ",{$category->id}" = abaikan kategori ini sendiri saat cek nama kembar
        'name' => "required|string|max:100|unique:categories,name,{$category->id}",
        'description' => 'nullable|string|max:255',
    ]);

    // Kiri = nama kolom di tabel categories, kanan = isian dari form
    $category->update([
        'name' => $data['name'],
        'description' => $data['description'] ?? null,
    ]);

    return redirect()->route('categories.index')->with('success', 'Kategori berhasil diperbarui.');
}
```

- Panjang `max:` disamakan dengan ukuran kolom di `docs/database.md`.
- `$request->validate()` mengembalikan array berisi **hanya** input yang disebut di aturannya, misalnya `['name' => 'Semen & Pasir', 'description' => '...']`. Input lain dari form tidak ikut.
- Setiap kolom **ditulis satu per satu** saat `create()` dan `update()`: kiri nama kolom tabel, kanan isian dari `$data`. Tujuannya supaya alurnya terlihat jelas: input form mana masuk ke kolom mana. (Laravel sebenarnya juga bisa `Category::create($data)` langsung kalau nama input sama dengan nama kolom, tapi di tim kita ditulis lengkap.)
- `?? null` dipakai untuk kolom yang boleh kosong, supaya tidak error kalau input itu tidak terkirim.
- Kolom yang ditulis di `create()`/`update()` juga harus ada di `$fillable` model. Kalau tidak, Laravel mengabaikannya.
- Kalau validasi gagal, Laravel otomatis kembali ke form, isian lama tetap ada, dan pesan error tampil di bawah input (lewat `x-input`). Pesannya sudah Bahasa Indonesia dari `lang/id/validation.php`.

### destroy: cek dulu sebelum hapus

```php
public function destroy(Category $category)
{
    if ($category->items()->exists()) {
        return back()->with('error', 'Kategori masih dipakai oleh barang.');
    }

    $category->delete();

    return redirect()->route('categories.index')->with('success', 'Kategori berhasil dihapus.');
}
```

Foreign key di database memakai aturan restrict, jadi data yang masih dipakai memang tidak bisa dihapus. Cek `exists()` di atas membuat pengguna mendapat pesan yang jelas, bukan halaman error.

### show, create, edit

Cukup mengirim data ke view. Lihat `CategoryController.php`.

## 4. View

### index

```blade
@extends('layouts.app')

@section('title', 'Kategori')

@section('content')
    <x-page-header title="Kategori" subtitle="Kelompok barang di toko" :create-url="route('categories.create')" />

    <div class="card">
        <div class="card-header ...">
            <span>Daftar kategori</span>
            <form method="GET" action="{{ route('categories.index') }}" class="d-flex gap-2">
                <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama kategori">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Cari</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                ...
                @forelse ($categories as $category)
                    <tr>
                        ...
                        <td class="text-end text-nowrap">
                            <a href="{{ route('categories.show', $category) }}" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('categories.edit', $category) }}" class="btn btn-sm btn-outline-secondary" title="Ubah"><i class="bi bi-pencil"></i></a>
                            <x-delete-button :action="route('categories.destroy', $category)" label="" />
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada kategori.</td></tr>
                @endforelse
            </table>
        </div>

        @if ($categories->hasPages())
            <div class="card-body border-top">{{ $categories->links() }}</div>
        @endif
    </div>
@endsection
```

- `@forelse ... @empty`: menampilkan pesan kalau data kosong.
- `{{ $categories->links() }}`: tombol halaman (tampilan Bootstrap 5 sudah diatur di `AppServiceProvider`).
- Pesan sukses atau error dari controller tampil otomatis di layout lewat `<x-alert />`. Tidak perlu ditulis lagi.

### _form, create, edit: satu form untuk dua halaman

`_form.blade.php` hanya berisi input dan tombol:

```blade
<x-input name="name" label="Nama kategori" :value="$category->name ?? ''" required maxlength="100" />
<x-input name="description" label="Keterangan" :value="$category->description ?? ''" maxlength="255" />

<div class="d-flex gap-2">
    <button type="submit" class="btn btn-primary">Simpan</button>
    <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary">Batal</a>
</div>
```

`$category->name ?? ''`: di halaman tambah `$category` tidak ada, jadi nilainya kosong. Di halaman ubah terisi data lama.

`create.blade.php` dan `edit.blade.php` hanya berbeda di tag `<form>`:

```blade
{{-- create --}}
<form method="POST" action="{{ route('categories.store') }}">
    @csrf
    @include('categories._form')
</form>

{{-- edit --}}
<form method="POST" action="{{ route('categories.update', $category) }}">
    @csrf
    @method('PUT')
    @include('categories._form')
</form>
```

## 5. Untuk CRUD Supplier (Ruben)

Kolom dari `docs/database.md` bagian 7.5:

| Kolom | Aturan validasi |
|---|---|
| `name` | `required\|string\|max:150` (tidak perlu unique) |
| `phone` | `required\|string\|max:30` |
| `email` | `nullable\|email\|max:150` |
| `address` | `nullable\|string` |

Yang berbeda dari kategori:

1. **Pencarian**: boleh mencari di `name` atau `phone`:
   ```php
   ->when($request->q, fn ($query, $q) => $query->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%"))
   ```
2. **Hapus**: supplier dipakai oleh barang **dan** pembelian, jadi cek keduanya:
   ```php
   if ($supplier->items()->exists() || $supplier->purchases()->exists()) {
       return back()->with('error', 'Supplier masih dipakai oleh barang atau pembelian.');
   }
   ```
3. **Alamat** sebaiknya `textarea`. Komponen `x-input` hanya untuk `<input>`, jadi tulis langsung di `_form`:
   ```blade
   <div class="mb-3">
       <label for="address" class="form-label">Alamat</label>
       <textarea name="address" id="address" rows="3" class="form-control @error('address') is-invalid @enderror">{{ old('address', $supplier->address ?? '') }}</textarea>
       @error('address')
           <div class="invalid-feedback">{{ $message }}</div>
       @enderror
   </div>
   ```
4. **show**: tampilkan riwayat pembelian supplier, misalnya `$supplier->purchases()->latest('purchase_date')->paginate(10)`.

## 6. Cek sebelum commit

```
php artisan route:list --path=suppliers
php artisan view:cache
```

Lalu tes di browser (`http://momod.test/suppliers`):

- [ ] Daftar tampil, urut nama, 10 per halaman
- [ ] Pencarian `?q=` bekerja, dan pindah halaman tidak menghilangkan pencarian
- [ ] Tambah: kirim kosong muncul pesan error Bahasa Indonesia, isi benar muncul alert hijau
- [ ] Ubah: data lama terisi di form, simpan muncul alert hijau
- [ ] Hapus data yang masih dipakai: muncul alert merah, data tidak terhapus
- [ ] Hapus data yang tidak dipakai: muncul konfirmasi, lalu alert hijau
- [ ] Detail tampil dengan data terkaitnya
