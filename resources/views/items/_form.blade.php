{{--
    Dipakai create dan edit. Di create, $item tidak ada, jadi pakai ?? ''.
    Sengaja TIDAK ada input stok: stok hanya berubah lewat transaksi (pembelian, penjualan, penyesuaian, opname).
--}}
<x-input name="name" label="Nama barang" :value="$item->name ?? ''" required maxlength="150" />

<div class="row">
    <div class="col-md-6 mb-3">
        <label for="category_id" class="form-label">Kategori</label>
        <select name="category_id" id="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
            <option value="">Pilih kategori</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $item->category_id ?? '') == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        @error('category_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6 mb-3">
        @php
            // Supplier yang dicentang: isian lama (validasi gagal), supplier barang ini (edit), atau kosong (tambah)
            $checkedSuppliers = old('supplier_ids', isset($item) ? $item->suppliers->pluck('id')->all() : []);
        @endphp
        <label class="form-label">Supplier <span class="text-muted small">(boleh lebih dari satu)</span></label>
        <div class="border rounded p-2 @error('supplier_ids') border-danger @enderror">
            @foreach ($suppliers as $supplier)
                <div class="form-check">
                    <input type="checkbox" name="supplier_ids[]" value="{{ $supplier->id }}" id="supplier_{{ $supplier->id }}" class="form-check-input"
                           @checked(in_array($supplier->id, $checkedSuppliers))>
                    <label for="supplier_{{ $supplier->id }}" class="form-check-label">{{ $supplier->name }}</label>
                </div>
            @endforeach
        </div>
        @error('supplier_ids')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        @php $selectedUnit = old('unit', $item->unit ?? ''); @endphp
        <label for="unit" class="form-label">Satuan</label>
        <select name="unit" id="unit" class="form-select @error('unit') is-invalid @enderror" required>
            <option value="">Pilih satuan</option>
            {{-- $units berisi kelompok => daftar satuan (UNITS di ItemController) --}}
            @foreach ($units as $group => $groupUnits)
                <optgroup label="{{ $group }}">
                    @foreach ($groupUnits as $unit)
                        <option value="{{ $unit }}" @selected($selectedUnit === $unit)>{{ $unit }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
        @error('unit')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6">
        <x-input name="min_stock" label="Stok minimum" type="number" :value="$item->min_stock ?? 0" required min="0" step="0.01" />
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <x-input name="buy_price" label="Harga beli (Rp)" type="number" :value="$item->buy_price ?? 0" required min="0" step="0.01" />
    </div>
    <div class="col-md-6">
        <x-input name="sell_price" label="Harga jual (Rp)" type="number" :value="$item->sell_price ?? ''" required min="0" step="0.01" />
    </div>
</div>

{{-- empty() aman dipakai walaupun $item tidak ada (halaman tambah) --}}
@if (! empty($item->image_path))
    <div class="mb-2">
        <img src="{{ asset('storage/' . $item->image_path) }}" alt="{{ $item->name }}" width="96" height="96" class="rounded object-fit-cover border">
    </div>
@endif
<x-input name="image" :label="(empty($item->image_path) ? 'Gambar' : 'Ganti gambar') . ' (JPG atau PNG, maks. 2 MB)'" type="file" accept=".jpg,.jpeg,.png" />

<div class="d-flex gap-2">
    <button type="submit" class="btn btn-primary">Simpan</button>
    <a href="{{ route('items.index') }}" class="btn btn-outline-secondary">Batal</a>
</div>
