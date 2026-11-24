{{-- Dipakai create dan edit. Di create, $category tidak ada, jadi pakai ?? '' --}}
<x-input name="name" label="Nama kategori" :value="$category->name ?? ''" required maxlength="100" />
<x-input name="description" label="Keterangan" :value="$category->description ?? ''" maxlength="255" />

<div class="d-flex gap-2">
    <button type="submit" class="btn btn-primary">Simpan</button>
    <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary">Batal</a>
</div>
