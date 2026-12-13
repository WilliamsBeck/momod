{{--
    Dipakai create dan edit. Di create, $item tidak ada, jadi pakai ?? ''.
    Sengaja TIDAK ada input stok: stok hanya berubah lewat transaksi (pembelian, penjualan, penyesuaian, opname).
--}}
<div class="card mb-3">
    <div class="card-header">
        Informasi barang
        <span class="card-subtitle">Nama, kelompok, satuan, dan pemasok barang</span>
    </div>
    <div class="card-body">
        <x-input name="name" label="Nama barang" :value="$item->name ?? ''" required maxlength="150" />

        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="category_id" class="form-label required">Kategori</label>
                <select name="category_id" id="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $item->category_id ?? '') == $category->id)>{{ $category->name }}{{ $category->is_active ? '' : ' (nonaktif)' }}</option>
                    @endforeach
                </select>
                @error('category_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6 mb-3">
                @php $selectedUnit = old('unit', $item->unit ?? ''); @endphp
                <label for="unit" class="form-label required">Satuan</label>
                <select name="unit" id="unit" class="form-select @error('unit') is-invalid @enderror" required>
                    <option value="">Pilih satuan</option>
                    {{-- $units = isi tabel units. Yang disimpan ke items.unit adalah nama satuannya. --}}
                    @foreach ($units as $unit)
                        <option value="{{ $unit->name }}" @selected($selectedUnit === $unit->name)>{{ $unit->name }}{{ $unit->is_active ? '' : ' (nonaktif)' }}</option>
                    @endforeach
                </select>
                @error('unit')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        @php
            // Supplier yang dicentang: isian lama (validasi gagal), supplier barang ini (edit), atau kosong (tambah)
            $checkedSuppliers = old('supplier_ids', isset($item) ? $item->suppliers->pluck('id')->all() : []);
        @endphp
        <label class="form-label required">Supplier</label>
        <div class="check-grid @error('supplier_ids') is-invalid @enderror">
            @foreach ($suppliers as $supplier)
                <div class="form-check">
                    <input type="checkbox" name="supplier_ids[]" value="{{ $supplier->id }}" id="supplier_{{ $supplier->id }}" class="form-check-input"
                           @checked(in_array($supplier->id, $checkedSuppliers))>
                    <label for="supplier_{{ $supplier->id }}" class="form-check-label">{{ $supplier->name }}{{ $supplier->is_active ? '' : ' (nonaktif)' }}</label>
                </div>
            @endforeach
        </div>
        <div class="form-text">Boleh lebih dari satu.</div>
        @error('supplier_ids')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror

        {{-- Saklar Aktif hanya di form ubah. Barang baru selalu aktif. --}}
        @isset($item)
            <div class="mt-3">
                <x-active-switch :checked="$item->is_active"
                                 help="Barang nonaktif tidak muncul di POS, pembelian, penyesuaian, dan stock opname baru. Hanya bisa dinonaktifkan kalau stoknya 0. Barang otomatis aktif lagi kalau stoknya bertambah (refund, hapus penyesuaian, atau opname)." />
            </div>
        @endisset
    </div>
</div>

<div class="card mb-3">
    <div class="card-header">
        Harga dan stok minimum
        <span class="card-subtitle">Harga beli terakhir ikut berubah setiap ada pembelian</span>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4">
                <x-input name="buy_price" label="Harga beli (Rp)" type="number" :value="$item->buy_price ?? 0" required min="0" step="0.01" />
            </div>
            <div class="col-md-4">
                <x-input name="sell_price" label="Harga jual (Rp)" type="number" :value="$item->sell_price ?? ''" required min="0" step="0.01" />
            </div>
            <div class="col-md-4">
                <x-input name="min_stock" label="Stok minimum" type="number" :value="$item->min_stock ?? 0" required min="0" step="0.01"
                         help="Batas status Menipis. Bisa dibuat otomatis di Stok Barang." />
            </div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header">
        Gambar
        <span class="card-subtitle">Opsional, JPG atau PNG, maksimal 2 MB</span>
    </div>
    <div class="card-body">
        {{-- empty() aman dipakai walaupun $item tidak ada (halaman tambah) --}}
        @if (! empty($item->image_path))
            <div class="mb-2">
                <img src="{{ asset('storage/' . $item->image_path) }}" alt="{{ $item->name }}" width="96" height="96" class="rounded object-fit-cover border">
            </div>
        @endif
        <x-input name="image" :label="empty($item->image_path) ? 'Pilih gambar' : 'Ganti gambar'" type="file" accept=".jpg,.jpeg,.png" />
    </div>
</div>
